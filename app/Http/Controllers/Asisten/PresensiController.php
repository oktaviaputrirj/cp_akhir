<?php

namespace App\Http\Controllers\Asisten;

use App\Http\Controllers\Concerns\ResolvesKelas;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Pertemuan;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PresensiController extends Controller
{
    use ResolvesKelas;

    public function index(Request $request)
    {
        $daftar = $this->kelasSaya($request);
        $kelas = $this->kelasTerpilih($request, $daftar);
        $pertemuanList = $kelas ? $kelas->pertemuan()->with(['modul', 'tahap'])->get() : collect();
        $pertemuan = null;
        if ($pertemuanList->isNotEmpty()) {
            $pertemuan = ($request->query('pertemuan') ? $pertemuanList->firstWhere('id', (int) $request->query('pertemuan')) : null)
                ?? $pertemuanList->first(fn ($p) => $p->tokenAktif())
                ?? $pertemuanList->filter(fn ($p) => $p->tanggal && $p->tanggal->lte(today()))->last()
                ?? $pertemuanList->first();
        }

        $mahasiswa = $kelas ? $kelas->mahasiswa()->orderBy('name')->get() : collect();
        $presensi = $pertemuan ? Presensi::where('pertemuan_id', $pertemuan->id)->get()->keyBy('user_id') : collect();
        $hitung = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0];
        foreach ($mahasiswa as $m) {
            $hitung[$presensi->get($m->id)?->status ?? 'alpha']++;
        }

        $maksPertemuan = Pertemuan::MAX_PER_KELAS;
        $bisaTambahPertemuan = $kelas && $pertemuanList->count() < $maksPertemuan;
        $nomorBerikutnya = $pertemuanList->isNotEmpty() ? ((int) $pertemuanList->max('nomor') + 1) : 1;

        return view('asisten.presensi', compact(
            'daftar',
            'kelas',
            'pertemuanList',
            'pertemuan',
            'mahasiswa',
            'presensi',
            'hitung',
            'maksPertemuan',
            'bisaTambahPertemuan',
            'nomorBerikutnya'
        ));
    }

    public function token(Request $request)
    {
        $pertemuan = $this->pertemuanMilikku($request, (int) $request->input('pertemuan_id'));

        if ($request->boolean('tutup')) {
            $pertemuan->update(['token' => null, 'token_expires_at' => null]);
            ActivityLog::catat($request->user(), 'presensi', 'Kode Check-In Ditutup', 'Kode check-in pertemuan '.$pertemuan->nomor.' ditutup untuk '.$pertemuan->kelas->label().'.', $pertemuan->kelas_id);

            return redirect()->route('asisten.presensi', ['kelas' => $pertemuan->kelas_id, 'pertemuan' => $pertemuan->id])->with('success', "Sesi check-in mandiri pertemuan {$pertemuan->nomor} telah ditutup.");
        }

        $abjad = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        do {
            $kode = collect(range(1, 6))->map(fn () => $abjad[random_int(0, strlen($abjad) - 1)])->implode('');
        } while (Pertemuan::where('token', $kode)->where('token_expires_at', '>', now())->exists());

        $pertemuan->update(['token' => $kode, 'token_expires_at' => now()->addMinutes(config('lab.token_menit'))]);

        // Reset presensi pertemuan ini saat kode check-in baru dibuat agar mahasiswa tidak otomatis hadir
        Presensi::where('pertemuan_id', $pertemuan->id)->delete();

        ActivityLog::catat($request->user(), 'presensi', 'Kode Check-In Dibuat', 'Kode check-in pertemuan '.$pertemuan->nomor.' dibuat untuk '.$pertemuan->kelas->label().'.', $pertemuan->kelas_id);

        return redirect()->route('asisten.presensi', ['kelas' => $pertemuan->kelas_id, 'pertemuan' => $pertemuan->id])->with('success', "Kode check-in ({$kode}) aktif selama ".config('lab.token_menit').' menit. Data kehadiran sesi ini direset agar praktikan dapat check-in mandiri.');
    }

    public function simpan(Request $request)
    {
        $pertemuan = $this->pertemuanMilikku($request, (int) $request->input('pertemuan_id'));
        $request->validate(['status' => ['required', 'array'], 'status.*' => ['in:hadir,izin,sakit,alpha'], 'catatan' => ['nullable', 'array'], 'catatan.*' => ['nullable', 'string', 'max:255']]);

        $anggota = $pertemuan->kelas->mahasiswa()->pluck('users.id');
        $disimpan = 0;
        foreach ($request->input('status') as $uid => $status) {
            if (! $anggota->contains((int) $uid)) {
                continue;
            }
            $catatan = trim((string) ($request->input('catatan')[$uid] ?? '')) ?: null;
            $ada = Presensi::where('pertemuan_id', $pertemuan->id)->where('user_id', $uid)->first();
            Presensi::updateOrCreate(['pertemuan_id' => $pertemuan->id, 'user_id' => (int) $uid], [
                'status' => $status, 'catatan' => $catatan, 'verifikator_id' => $request->user()->id,
                'checkin_at' => $status === 'hadir' ? ($ada?->checkin_at ?? now()) : null,
            ]);
            $disimpan++;
        }
        ActivityLog::catat($request->user(), 'presensi', 'Presensi Pertemuan '.$pertemuan->nomor.' Disimpan', $disimpan.' data kehadiran '.$pertemuan->kelas->label().' berhasil diverifikasi dan disimpan ke sistem.', $pertemuan->kelas_id);

        return redirect()->route('asisten.presensi', ['kelas' => $pertemuan->kelas_id, 'pertemuan' => $pertemuan->id])->with('success', "Presensi pertemuan {$pertemuan->nomor} tersimpan ($disimpan praktikan).");
    }

    public function storePertemuan(Request $request)
    {
        $daftar = $this->kelasSaya($request);
        $kelasId = (int) $request->input('kelas_id');
        $kelas = $daftar->firstWhere('id', $kelasId);

        $data = $request->validate([
            'kelas_id' => ['required', 'integer', Rule::in($daftar->pluck('id'))],
            'tanggal' => ['required', 'date'],
            'materi' => ['nullable', 'string', 'max:255'],
        ], [
            'kelas_id.required' => 'Kelas praktikum wajib dipilih.',
            'kelas_id.in' => 'Anda tidak memiliki akses ke kelas ini.',
            'tanggal.required' => 'Tanggal pelaksanaan pertemuan wajib diisi.',
            'tanggal.date' => 'Format tanggal pelaksanaan tidak valid.',
        ]);

        if ($kelas->pertemuan()->count() >= Pertemuan::MAX_PER_KELAS) {
            return back()->withInput()->with('error', 'Maksimal '.Pertemuan::MAX_PER_KELAS.' pertemuan per kelas telah tercapai.');
        }

        $pertemuan = DB::transaction(function () use ($kelas, $data) {
            $nomor = ((int) Pertemuan::where('kelas_id', $kelas->id)->max('nomor')) + 1;
            $materi = trim((string) ($data['materi'] ?? ''));

            return Pertemuan::create([
                'kelas_id' => $kelas->id,
                'nomor' => $nomor,
                'tanggal' => $data['tanggal'],
                'materi' => $materi !== '' ? $materi : "Pertemuan {$nomor}",
            ]);
        });

        ActivityLog::catat(
            $request->user(),
            'presensi',
            'Sesi Pertemuan Ditambahkan',
            "Sesi pertemuan {$pertemuan->nomor} ({$pertemuan->tanggal->format('d/m/Y')}) berhasil ditambahkan ke {$kelas->label()}.",
            $kelas->id
        );

        return redirect()->route('asisten.presensi', ['kelas' => $kelas->id, 'pertemuan' => $pertemuan->id])
            ->with('success', "Sesi Pertemuan {$pertemuan->nomor} ({$pertemuan->tanggal->translatedFormat('d M Y')}) berhasil ditambahkan.");
    }

    public function updatePertemuan(Request $request, Pertemuan $pertemuan)
    {
        abort_unless($request->user()->kelasAsisten()->where('kelas.id', $pertemuan->kelas_id)->exists(), 403, 'Pertemuan ini bukan milik kelas yang Anda ampu.');

        $data = $request->validate([
            'nomor' => ['required', 'integer', 'min:1', 'max:'.Pertemuan::MAX_PER_KELAS],
            'tanggal' => ['required', 'date'],
            'materi' => ['nullable', 'string', 'max:255'],
        ], [
            'nomor.required' => 'Nomor sesi pertemuan wajib diisi.',
            'nomor.integer' => 'Nomor sesi pertemuan harus berupa angka.',
            'nomor.max' => 'Nomor pertemuan maksimal '.Pertemuan::MAX_PER_KELAS.'.',
            'tanggal.required' => 'Tanggal pelaksanaan pertemuan wajib diisi.',
            'tanggal.date' => 'Format tanggal pelaksanaan tidak valid.',
        ]);

        $duplikat = Pertemuan::where('kelas_id', $pertemuan->kelas_id)
            ->where('nomor', (int) $data['nomor'])
            ->where('id', '!=', $pertemuan->id)
            ->exists();
        if ($duplikat) {
            return back()->withInput()->with('error', "Nomor pertemuan {$data['nomor']} sudah digunakan pada kelas ini.");
        }

        $materi = trim((string) ($data['materi'] ?? ''));
        $pertemuan->update([
            'nomor' => (int) $data['nomor'],
            'tanggal' => $data['tanggal'],
            'materi' => $materi !== '' ? $materi : "Pertemuan {$data['nomor']}",
        ]);

        ActivityLog::catat(
            $request->user(),
            'presensi',
            'Sesi Pertemuan Diperbarui',
            "Sesi pertemuan {$pertemuan->nomor} diperbarui pada {$pertemuan->kelas->label()}.",
            $pertemuan->kelas_id
        );

        return redirect()->route('asisten.presensi', ['kelas' => $pertemuan->kelas_id, 'pertemuan' => $pertemuan->id])
            ->with('success', "Sesi Pertemuan {$pertemuan->nomor} berhasil diperbarui.");
    }

    public function destroyPertemuan(Request $request, Pertemuan $pertemuan)
    {
        abort_unless($request->user()->kelasAsisten()->where('kelas.id', $pertemuan->kelas_id)->exists(), 403, 'Pertemuan ini bukan milik kelas yang Anda ampu.');

        $kelasId = $pertemuan->kelas_id;
        $nomor = $pertemuan->nomor;

        if ($pertemuan->materi_file_path && Storage::disk('local')->exists($pertemuan->materi_file_path)) {
            Storage::disk('local')->delete($pertemuan->materi_file_path);
        }

        $pertemuan->presensi()->delete();
        $pertemuan->delete();

        ActivityLog::catat(
            $request->user(),
            'presensi',
            'Sesi Pertemuan Dihapus',
            "Sesi pertemuan {$nomor} berhasil dihapus dari sistem.",
            $kelasId
        );

        return redirect()->route('asisten.presensi', ['kelas' => $kelasId])
            ->with('success', "Sesi Pertemuan {$nomor} berhasil dihapus.");
    }

    public function downloadMateri(Request $request, Pertemuan $pertemuan)
    {
        abort_unless($request->user()->kelasAsisten()->where('kelas.id', $pertemuan->kelas_id)->exists(), 403);
        abort_unless($pertemuan->materi_file_path && Storage::disk('local')->exists($pertemuan->materi_file_path), 404);

        return Storage::disk('local')->download(
            $pertemuan->materi_file_path,
            $pertemuan->materi_file_name ?: ('Materi-Pertemuan-'.$pertemuan->nomor.'.'.pathinfo($pertemuan->materi_file_path, PATHINFO_EXTENSION))
        );
    }

    private function syncTahap(Pertemuan $pertemuan, array $tahapItems): void
    {
        $pertemuan->tahap()->delete();
        $urutan = 1;
        foreach ($tahapItems as $item) {
            $judul = trim((string) ($item['judul'] ?? ''));
            if ($judul === '') {
                continue;
            }
            $deskripsi = trim((string) ($item['deskripsi'] ?? ''));
            $pertemuan->tahap()->create([
                'urutan' => $urutan++,
                'judul' => $judul,
                'deskripsi' => $deskripsi !== '' ? $deskripsi : null,
            ]);
        }
    }

    private function pertemuanMilikku(Request $request, int $id): Pertemuan
    {
        $p = Pertemuan::with('kelas.mataPraktikum')->findOrFail($id);
        abort_unless($request->user()->kelasAsisten()->where('kelas.id', $p->kelas_id)->exists(), 403, 'Pertemuan ini bukan milik kelas yang Anda ampu.');

        return $p;
    }
}
