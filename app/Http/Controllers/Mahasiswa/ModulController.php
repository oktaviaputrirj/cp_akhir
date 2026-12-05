<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Concerns\ResolvesKelas;
use App\Http\Controllers\Controller;
use App\Models\Modul;
use App\Models\ModulLampiran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ModulController extends Controller
{
    use ResolvesKelas;

    public function index(Request $request)
    {
        $daftar = $this->kelasSaya($request);
        $kelas = $this->kelasTerpilih($request, $daftar);

        $modulList = collect();
        if ($kelas) {
            $modulList = Modul::with(['creator', 'lampiran'])
                ->where(function ($q) use ($kelas) {
                    $q->where('kelas_id', $kelas->id)
                        ->orWhere(fn ($sub) => $sub->whereNull('kelas_id')->where('mata_praktikum_id', $kelas->mata_praktikum_id));
                })
                ->get()
                ->filter(fn (Modul $m) => $m->isPublished())
                ->sortByDesc(fn (Modul $m) => [
                    ($m->published_at ?? $m->created_at)?->timestamp ?? 0,
                    $m->id,
                ])
                ->values();
        }

        return view('mahasiswa.modul', compact('daftar', 'kelas', 'modulList'));
    }

    public function berkas(Request $request, Modul $modul)
    {
        $this->pastikanAkses($request, $modul);
        $first = $modul->lampiran()->first();
        $path = $first?->file_path ?? $modul->file_path;
        $name = $first?->file_name ?? $modul->file_name ?? ('Modul-'.$modul->nomor.'.'.pathinfo((string) $path, PATHINFO_EXTENSION));
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $name);
    }

    public function previewLampiran(Request $request, ModulLampiran $lampiran)
    {
        $lampiran->load('modul');
        $this->pastikanAkses($request, $lampiran->modul);
        abort_unless($lampiran->isPreviewable(), 404, 'Format lampiran ini tidak mendukung preview.');
        abort_unless($lampiran->file_path && Storage::disk('local')->exists($lampiran->file_path), 404);

        $fullPath = Storage::disk('local')->path($lampiran->file_path);
        $mime = $lampiran->mime_type ?: (Storage::disk('local')->mimeType($lampiran->file_path) ?: 'application/octet-stream');

        return response()->file($fullPath, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.addslashes($lampiran->file_name).'"',
        ]);
    }

    public function downloadLampiran(Request $request, ModulLampiran $lampiran)
    {
        $lampiran->load('modul');
        $this->pastikanAkses($request, $lampiran->modul);
        abort_unless($lampiran->file_path && Storage::disk('local')->exists($lampiran->file_path), 404);

        return Storage::disk('local')->download($lampiran->file_path, $lampiran->file_name);
    }

    private function pastikanAkses(Request $request, Modul $modul): void
    {
        $daftar = $this->kelasSaya($request);
        $boleh = $modul->kelas_id
            ? $daftar->contains('id', $modul->kelas_id)
            : $daftar->contains('mata_praktikum_id', $modul->mata_praktikum_id);

        abort_unless($boleh, 403, 'Anda tidak memiliki akses ke modul ini.');
        abort_unless($modul->isPublished(), 403, 'Modul ini belum dipublikasikan.');
    }
}
