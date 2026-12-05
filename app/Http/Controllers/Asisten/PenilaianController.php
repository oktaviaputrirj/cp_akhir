<?php

namespace App\Http\Controllers\Asisten;

use App\Http\Controllers\Concerns\ResolvesKelas;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\NilaiKomponen;
use App\Models\Pengumpulan;
use App\Models\Tugas;
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PenilaianController extends Controller
{
    use ResolvesKelas;

    /** Menyusun daftar komponen yang dapat dinilai pada sebuah kelas. */
    private function opsiKomponen($kelas): array
    {
        $opsi = [];
        foreach ($kelas->tugas()->orderBy('created_at')->get() as $i => $t) {
            $opsi['tugas:'.$t->id] = 'Tugas '.($i + 1).': '.$t->judul;
        }

        return $opsi + config('lab.komponen_manual');
    }

    private function muat(Request $request): array
    {
        $daftar = $this->kelasSaya($request);
        $kelas = $this->kelasTerpilih($request, $daftar);
        $opsi = $kelas ? $this->opsiKomponen($kelas) : [];
        $komponen = $request->query('komponen', $request->input('komponen'));
        if (! $komponen || ! isset($opsi[$komponen])) {
            // Default: tugas dengan berkas belum dinilai terbanyak, lalu tugas pertama.
            $komponen = $kelas ? ($kelas->tugas()->withCount(['pengumpulan as menunggu' => fn ($q) => $q->whereNull('nilai')])->orderByDesc('menunggu')->first()?->id ? 'tugas:'.$kelas->tugas()->withCount(['pengumpulan as menunggu' => fn ($q) => $q->whereNull('nilai')])->orderByDesc('menunggu')->first()->id : array_key_first($opsi)) : null;
        }

        return [$daftar, $kelas, $opsi, $komponen];
    }

    public function index(Request $request)
    {
        [$daftar, $kelas, $opsi, $komponen] = $this->muat($request);
        $baris = collect();
        $tugas = null;
        if ($kelas && $komponen) {
            $mahasiswa = $kelas->mahasiswa()->orderBy('name')->get();
            if (str_starts_with($komponen, 'tugas:')) {
                $tugas = Tugas::where('kelas_id', $kelas->id)->findOrFail((int) substr($komponen, 6));
                $subs = Pengumpulan::where('tugas_id', $tugas->id)->get()->keyBy('user_id');
                $baris = $mahasiswa->filter(fn ($m) => $subs->has($m->id))->map(fn ($m) => (object) ['user' => $m, 'sub' => $subs[$m->id], 'nilai' => $subs[$m->id]->nilai, 'feedback' => $subs[$m->id]->feedback])->values();
            } else {
                $nk = NilaiKomponen::where('kelas_id', $kelas->id)->where('komponen', $komponen)->get()->keyBy('user_id');
                $baris = $mahasiswa->map(fn ($m) => (object) ['user' => $m, 'sub' => null, 'nilai' => $nk->get($m->id)?->nilai, 'feedback' => $nk->get($m->id)?->feedback])->values();
            }
        }
        $dinilai = $baris->whereNotNull('nilai')->count();
        $bobot = $komponen && str_starts_with($komponen, 'tugas:') ? config('lab.bobot.tugas') : ($komponen ? config('lab.bobot.'.$komponen) : null);

        return view('asisten.penilaian', compact('daftar', 'kelas', 'opsi', 'komponen', 'baris', 'tugas', 'dinilai', 'bobot'));
    }

    public function simpan(Request $request)
    {
        [$daftar, $kelas, $opsi, $komponen] = $this->muat($request);
        abort_unless($kelas && $komponen && isset($opsi[$komponen]), 422);
        $data = $request->validate(['nilai' => ['nullable', 'array'], 'nilai.*' => ['nullable', 'numeric', 'between:0,100'], 'feedback' => ['nullable', 'array'], 'feedback.*' => ['nullable', 'string', 'max:1000']],
            ['nilai.*.between' => 'Nilai harus di antara 0 dan 100.', 'nilai.*.numeric' => 'Nilai harus berupa angka.']);
        $anggota = $kelas->mahasiswa()->pluck('users.id');
        $jumlah = 0;

        foreach (($data['nilai'] ?? []) as $uid => $nilai) {
            if (! $anggota->contains((int) $uid)) {
                continue;
            }
            $nilai = ($nilai === null || $nilai === '') ? null : round((float) $nilai, 2);
            $feedback = trim((string) ($data['feedback'][$uid] ?? '')) ?: null;
            if (str_starts_with($komponen, 'tugas:')) {
                $sub = Pengumpulan::where('tugas_id', (int) substr($komponen, 6))->where('user_id', $uid)->first();
                if (! $sub) {
                    continue;
                }
                $sub->update(['nilai' => $nilai, 'feedback' => $feedback, 'dinilai_at' => $nilai === null ? null : now(), 'penilai_id' => $request->user()->id]);
            } else {
                if ($nilai === null && ! $feedback) {
                    NilaiKomponen::where(['kelas_id' => $kelas->id, 'user_id' => $uid, 'komponen' => $komponen])->delete();
                    continue;
                }
                NilaiKomponen::updateOrCreate(['kelas_id' => $kelas->id, 'user_id' => (int) $uid, 'komponen' => $komponen], ['nilai' => $nilai, 'feedback' => $feedback, 'penilai_id' => $request->user()->id]);
            }
            $jumlah++;
        }
        ActivityLog::catat($request->user(), 'penilaian', 'Input Nilai Praktikan Diperbarui', $jumlah.' nilai "'.$opsi[$komponen].'" pada '.$kelas->label().' disimpan.', $kelas->id);

        return redirect()->route('asisten.penilaian', ['kelas' => $kelas->id, 'komponen' => $komponen])->with('success', "$jumlah nilai berhasil disimpan.");
    }

    public function export(Request $request)
    {
        [$daftar, $kelas, $opsi, $komponen] = $this->muat($request);
        abort_unless($kelas && $komponen, 404);
        $rows = [['NIM', 'Nama', 'Nilai', 'Feedback']];
        foreach ($this->barisUntukExport($kelas, $komponen) as $r) {
            $rows[] = [$r->user->identifier, $r->user->name, $r->nilai, $r->feedback];
        }
        $nama = 'Nilai-'.Str::slug($kelas->label().'-'.$opsi[$komponen]).'.xlsx';

        return response(Xlsx::write($rows, 'Nilai'), 200, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Content-Disposition' => 'attachment; filename="'.$nama.'"']);
    }

    private function barisUntukExport($kelas, string $komponen)
    {
        $mahasiswa = $kelas->mahasiswa()->orderBy('name')->get();
        if (str_starts_with($komponen, 'tugas:')) {
            $subs = Pengumpulan::where('tugas_id', (int) substr($komponen, 6))->get()->keyBy('user_id');

            return $mahasiswa->map(fn ($m) => (object) ['user' => $m, 'nilai' => $subs->get($m->id)?->nilai, 'feedback' => $subs->get($m->id)?->feedback]);
        }
        $nk = NilaiKomponen::where('kelas_id', $kelas->id)->where('komponen', $komponen)->get()->keyBy('user_id');

        return $mahasiswa->map(fn ($m) => (object) ['user' => $m, 'nilai' => $nk->get($m->id)?->nilai, 'feedback' => $nk->get($m->id)?->feedback]);
    }

    public function berkas(Request $request, Pengumpulan $pengumpulan)
    {
        $pengumpulan->load('tugas');
        abort_unless($request->user()->kelasAsisten()->where('kelas.id', $pengumpulan->tugas->kelas_id)->exists(), 403);

        $disk = Storage::disk('public')->exists($pengumpulan->file_path) ? 'public' : 'local';

        return Storage::disk($disk)->download($pengumpulan->file_path, $pengumpulan->file_name);
    }
}
