<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Pengumpulan;
use App\Models\Tugas;
use App\Services\MahasiswaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TugasController extends Controller
{
    private const EKSTENSI = ['pdf' => ['pdf'], 'sql' => ['sql'], 'zip' => ['zip', 'rar']];

    public function index(Request $request, MahasiswaService $svc)
    {
        $user = $request->user();
        $semua = $svc->tugasUser($user);
        $kelas = $user->kelasDiikuti()->with('mataPraktikum')->get();

        $kelasId = (int) $request->query('kelas', 0);
        $status = $request->query('status', 'semua');
        $daftar = $kelasId ? $semua->where('tugas.kelas_id', $kelasId) : $semua;

        $hitung = ['semua' => $daftar->count(), 'belum' => $daftar->where('status.kode', 'belum')->count(), 'selesai' => $daftar->whereIn('status.kode', ['terkumpul', 'dinilai'])->count()];
        $tampil = match ($status) {
            'belum' => $daftar->whereIn('status.kode', ['belum', 'lewat']),
            'selesai' => $daftar->whereIn('status.kode', ['terkumpul', 'dinilai']),
            default => $daftar,
        };
        $tampil = $tampil->sortBy(fn ($x) => [in_array($x->status['kode'], ['belum', 'lewat']) ? 0 : 1, $x->tugas->deadline->timestamp * (in_array($x->status['kode'], ['belum', 'lewat']) ? 1 : -1)])->values();
        $pertama = $semua->firstWhere('status.kode', 'belum');

        return view('mahasiswa.tugas.index', compact('tampil', 'hitung', 'kelas', 'kelasId', 'status', 'pertama'));
    }

    public function kumpul(Request $request, Tugas $tugas)
    {
        $this->pastikanAnggota($request, $tugas);
        $tugas->load(['kelas.mataPraktikum', 'kelas.asisten', 'kelas.asistens' => fn ($q) => $q->orderBy('name')]);
        $pengumpulan = Pengumpulan::where('tugas_id', $tugas->id)->where('user_id', $request->user()->id)->first();

        return view('mahasiswa.tugas.kumpul', compact('tugas', 'pengumpulan'));
    }

    public function simpan(Request $request, Tugas $tugas)
    {
        $this->pastikanAnggota($request, $tugas);
        $user = $request->user();
        $ada = Pengumpulan::where('tugas_id', $tugas->id)->where('user_id', $user->id)->first();
        if ($ada && $ada->nilai !== null) {
            return back()->with('error', 'Tugas sudah dinilai sehingga tidak dapat dikumpulkan ulang.');
        }

        $ekstensi = collect($tugas->allowed_formats)->flatMap(fn ($f) => self::EKSTENSI[$f] ?? [$f])->all();
        $data = $request->validate([
            'file' => ['required', 'file', 'max:'.($tugas->max_size_mb * 1024), function ($attr, $file, $fail) use ($ekstensi) {
                if (! in_array(strtolower($file->getClientOriginalExtension()), $ekstensi, true)) {
                    $fail('Format berkas harus: '.strtoupper(implode(', ', $ekstensi)).'.');
                }
            }],
            'repo_link' => ['nullable', 'url', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'pernyataan' => ['accepted'],
        ], [
            'file.required' => 'Berkas tugas wajib diunggah.',
            'file.max' => 'Ukuran berkas maksimal '.$tugas->max_size_mb.' MB.',
            'repo_link.url' => 'Tautan repository harus berupa URL yang valid.',
            'pernyataan.accepted' => 'Anda harus menyetujui pernyataan keaslian tugas.',
        ]);

        $file = $request->file('file');
        // Use public disk for easier access and ensure the directory exists
        $disk = 'public';
        $nama = ($user->identifier ?? $user->id).'_'.Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)).'.'.strtolower($file->getClientOriginalExtension());
        // Store the file and get relative path
        $path = $file->storeAs('pengumpulan/'.$tugas->id, $nama, $disk);
        // Delete previous file if path changed
        if ($ada && $ada->file_path !== $path) {
            Storage::disk($disk)->delete($ada->file_path);
        }
        // Save record with public path (same as stored)
        Pengumpulan::updateOrCreate(['tugas_id' => $tugas->id, 'user_id' => $user->id], [
            'file_path' => $path,
            'file_name' => $nama,
            'repo_link' => $data['repo_link'] ?? null,
            'catatan' => $data['notes'] ?? null,
            'submitted_at' => now(),
            'nilai' => null,
            'feedback' => null,
            'dinilai_at' => null,
            'penilai_id' => null,
        ]);
        ActivityLog::catat($user, 'tugas', 'Tugas Dikumpulkan', $user->name.' mengumpulkan "'.$tugas->judul.'".', $tugas->kelas_id);

        return redirect()->route('mahasiswa.tugas')->with('success', 'Tugas "'.$tugas->judul.'" berhasil dikumpulkan.');
    }

    public function berkas(Request $request, Tugas $tugas)
    {
        $this->pastikanAnggota($request, $tugas);
        $p = Pengumpulan::where('tugas_id', $tugas->id)->where('user_id', $request->user()->id)->firstOrFail();

        return Storage::disk('public')->download($p->file_path, $p->file_name);
    }

    public function lampiran(Request $request, Tugas $tugas)
    {
        $this->pastikanAnggota($request, $tugas);
        abort_unless($tugas->lampiran_path && Storage::disk('local')->exists($tugas->lampiran_path), 404);

        return Storage::disk('local')->download($tugas->lampiran_path, 'Modul-'.Str::slug($tugas->judul).'.'.pathinfo($tugas->lampiran_path, PATHINFO_EXTENSION));
    }

    private function pastikanAnggota(Request $request, Tugas $tugas): void
    {
        abort_unless($request->user()->kelasDiikuti()->where('kelas.id', $tugas->kelas_id)->exists(), 403, 'Tugas ini bukan milik kelas Anda.');
        abort_unless($tugas->isPublished(), 403, 'Tugas ini belum dipublikasikan.');
    }
}
