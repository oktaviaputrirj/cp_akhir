<?php

namespace App\Http\Controllers\Asisten;

use App\Http\Controllers\Concerns\ResolvesKelas;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Modul;
use App\Models\ModulLampiran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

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
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get();
        }

        return view('asisten.modul.index', compact('daftar', 'kelas', 'modulList'));
    }

    public function create(Request $request)
    {
        $daftar = $this->kelasSaya($request);
        $kelas = $this->kelasTerpilih($request, $daftar);

        $nomorBerikutnya = $kelas
            ? ((int) Modul::where('kelas_id', $kelas->id)->max('nomor') + 1)
            : 1;

        return view('asisten.modul.form', [
            'daftar' => $daftar,
            'kelas' => $kelas,
            'modul' => null,
            'nomorBerikutnya' => $nomorBerikutnya,
        ]);
    }

    public function store(Request $request)
    {
        $daftar = $this->kelasSaya($request);
        $data = $this->validateModul($request, $daftar);
        $kelas = $daftar->firstWhere('id', (int) $data['kelas_id']);

        $nomor = ! empty($data['nomor'])
            ? (int) $data['nomor']
            : ((int) Modul::where('kelas_id', $kelas->id)->max('nomor') + 1);

        $publishedAt = ($data['publikasi'] ?? 'langsung') === 'terjadwal' && ! empty($data['published_at'])
            ? Carbon::parse($data['published_at'])
            : null;

        $modul = DB::transaction(function () use ($request, $kelas, $data, $nomor, $publishedAt) {
            $modul = Modul::create([
                'mata_praktikum_id' => $kelas->mata_praktikum_id,
                'kelas_id' => $kelas->id,
                'pertemuan_id' => null,
                'nomor' => $nomor,
                'judul' => trim($data['judul']),
                'deskripsi' => ! empty($data['deskripsi']) ? trim($data['deskripsi']) : null,
                'tahapan' => null,
                'published_at' => $publishedAt,
                'created_by' => $request->user()->id,
            ]);

            $this->simpanLampiran($request, $modul);

            return $modul;
        });

        ActivityLog::catat($request->user(), 'data', 'Modul Praktikum Dibuat', "Modul \"{$modul->label()}\" ditambahkan pada {$kelas->label()}.", $kelas->id);

        return redirect()->route('asisten.modul', ['kelas' => $kelas->id])
            ->with('success', "Modul \"{$modul->label()}\" berhasil disimpan.");
    }

    public function edit(Request $request, Modul $modul)
    {
        $daftar = $this->kelasSaya($request);
        $this->pastikanAkses($modul, $daftar);
        $modul->load('lampiran');
        $kelas = $modul->kelas_id ? $daftar->firstWhere('id', $modul->kelas_id) : $daftar->firstWhere('mata_praktikum_id', $modul->mata_praktikum_id);

        return view('asisten.modul.form', [
            'daftar' => $daftar,
            'kelas' => $kelas,
            'modul' => $modul,
            'nomorBerikutnya' => $modul->nomor,
        ]);
    }

    public function update(Request $request, Modul $modul)
    {
        $daftar = $this->kelasSaya($request);
        $this->pastikanAkses($modul, $daftar);
        $data = $this->validateModul($request, $daftar);
        $kelas = $daftar->firstWhere('id', (int) $data['kelas_id']);

        $publishedAt = ($data['publikasi'] ?? 'langsung') === 'terjadwal' && ! empty($data['published_at'])
            ? Carbon::parse($data['published_at'])
            : null;

        DB::transaction(function () use ($request, $modul, $kelas, $data, $publishedAt) {
            $modul->update([
                'mata_praktikum_id' => $kelas->mata_praktikum_id,
                'kelas_id' => $kelas->id,
                'pertemuan_id' => null,
                'nomor' => ! empty($data['nomor']) ? (int) $data['nomor'] : $modul->nomor,
                'judul' => trim($data['judul']),
                'deskripsi' => ! empty($data['deskripsi']) ? trim($data['deskripsi']) : null,
                'tahapan' => null,
                'published_at' => $publishedAt,
            ]);

            if (! empty($data['hapus_lampiran'])) {
                $toDelete = $modul->lampiran()->whereIn('id', $data['hapus_lampiran'])->get();
                foreach ($toDelete as $item) {
                    if ($item->file_path && Storage::disk('local')->exists($item->file_path)) {
                        Storage::disk('local')->delete($item->file_path);
                    }
                    $item->delete();
                }
            }

            $this->simpanLampiran($request, $modul);
        });

        ActivityLog::catat($request->user(), 'data', 'Modul Praktikum Diperbarui', "Modul \"{$modul->label()}\" diperbarui pada {$kelas->label()}.", $kelas->id);

        return redirect()->route('asisten.modul', ['kelas' => $kelas->id])
            ->with('success', "Modul \"{$modul->label()}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Modul $modul)
    {
        $daftar = $this->kelasSaya($request);
        $this->pastikanAkses($modul, $daftar);
        $modul->load('lampiran');
        $kelasId = $modul->kelas_id;
        $label = $modul->label();

        foreach ($modul->lampiran as $item) {
            if ($item->file_path && Storage::disk('local')->exists($item->file_path)) {
                Storage::disk('local')->delete($item->file_path);
            }
        }
        if ($modul->file_path && Storage::disk('local')->exists($modul->file_path)) {
            Storage::disk('local')->delete($modul->file_path);
        }
        $modul->delete();

        ActivityLog::catat($request->user(), 'data', 'Modul Praktikum Dihapus', "Modul \"{$label}\" dihapus.", $kelasId);

        return redirect()->route('asisten.modul', $kelasId ? ['kelas' => $kelasId] : [])
            ->with('success', "Modul \"{$label}\" berhasil dihapus.");
    }

    public function berkas(Request $request, Modul $modul)
    {
        $daftar = $this->kelasSaya($request);
        $this->pastikanAkses($modul, $daftar);
        $first = $modul->lampiran()->first();
        $path = $first?->file_path ?? $modul->file_path;
        $name = $first?->file_name ?? $modul->file_name ?? ('Modul-'.$modul->nomor.'.'.pathinfo((string) $path, PATHINFO_EXTENSION));
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, $name);
    }

    public function downloadLampiran(Request $request, ModulLampiran $lampiran)
    {
        $lampiran->load('modul');
        $daftar = $this->kelasSaya($request);
        $this->pastikanAkses($lampiran->modul, $daftar);
        abort_unless($lampiran->file_path && Storage::disk('local')->exists($lampiran->file_path), 404);

        return Storage::disk('local')->download($lampiran->file_path, $lampiran->file_name);
    }

    public function destroyLampiran(Request $request, ModulLampiran $lampiran)
    {
        $lampiran->load('modul');
        $daftar = $this->kelasSaya($request);
        $this->pastikanAkses($lampiran->modul, $daftar);

        if ($lampiran->file_path && Storage::disk('local')->exists($lampiran->file_path)) {
            Storage::disk('local')->delete($lampiran->file_path);
        }
        $lampiran->delete();

        return back()->with('success', 'Lampiran berhasil dihapus.');
    }

    private function pastikanAkses(Modul $modul, $daftar): void
    {
        $boleh = $modul->kelas_id
            ? $daftar->contains('id', $modul->kelas_id)
            : $daftar->contains('mata_praktikum_id', $modul->mata_praktikum_id);
        abort_unless($boleh, 403, 'Anda tidak memiliki akses ke modul ini.');
    }

    private function validateModul(Request $request, $daftar): array
    {
        $allowedMimes = 'pdf,png,jpg,jpeg,gif,webp,doc,docx,ppt,pptx,xls,xlsx,txt,zip,rar';

        return $request->validate([
            'kelas_id' => ['required', 'integer', Rule::in($daftar->pluck('id'))],
            'nomor' => ['nullable', 'integer', 'min:1', 'max:50'],
            'judul' => ['required', 'string', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'publikasi' => ['nullable', Rule::in(['langsung', 'terjadwal'])],
            'published_at' => ['required_if:publikasi,terjadwal', 'nullable', 'date'],
            'files' => ['nullable', 'array'],
            'files.*' => ['file', "mimes:{$allowedMimes}", 'max:20480'],
            'file' => ['nullable', 'file', "mimes:{$allowedMimes}", 'max:20480'],
            'hapus_lampiran' => ['nullable', 'array'],
            'hapus_lampiran.*' => ['integer'],
        ], [
            'kelas_id.required' => 'Kelas praktikum wajib dipilih.',
            'kelas_id.in' => 'Anda tidak memiliki akses ke kelas ini.',
            'judul.required' => 'Judul modul wajib diisi.',
            'published_at.required_if' => 'Waktu publikasi wajib diisi jika memilih publikasi terjadwal.',
            'files.*.mimes' => 'Format lampiran yang didukung: PDF, gambar, Office, TXT, ZIP/RAR.',
            'files.*.max' => 'Ukuran setiap lampiran maksimal 20 MB.',
            'file.mimes' => 'Format lampiran yang didukung: PDF, gambar, Office, TXT, ZIP/RAR.',
            'file.max' => 'Ukuran lampiran maksimal 20 MB.',
        ]);
    }

    private function simpanLampiran(Request $request, Modul $modul): void
    {
        $uploaded = $request->file('files', []);
        if (! is_array($uploaded)) {
            $uploaded = [$uploaded];
        }
        if ($request->hasFile('file')) {
            $uploaded[] = $request->file('file');
        }

        foreach ($uploaded as $file) {
            if (! $file) {
                continue;
            }
            $path = $file->store('modul-praktikum', 'local');
            $modul->lampiran()->create([
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'file_size' => $file->getSize(),
            ]);
        }
    }
}
