<?php

namespace App\Http\Controllers\Asisten;

use App\Http\Controllers\Concerns\ResolvesKelas;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Modul;
use App\Models\Pertemuan;
use App\Models\Tugas;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TugasController extends Controller
{
    use ResolvesKelas;

    public function index(Request $request)
    {
        $daftar = $this->kelasSaya($request);
        $kelas = $this->kelasTerpilih($request, $daftar);
        $tugas = $kelas ? $kelas->tugas()->with(['modul', 'pertemuan'])->withCount(['pengumpulan', 'pengumpulan as dinilai_count' => fn ($q) => $q->whereNotNull('nilai')])->orderBy('created_at')->get() : collect();
        $total = $kelas ? $kelas->mahasiswa()->count() : 0;
        $nomor = $tugas->pluck('id')->flip();

        $semuaKelas = $daftar->pluck('id');
        $stat = [
            'aktif' => \App\Models\Tugas::whereIn('kelas_id', $semuaKelas)->count(),
            'menunggu' => \App\Models\Pengumpulan::whereNull('nilai')->whereHas('tugas', fn ($q) => $q->whereIn('kelas_id', $semuaKelas))->count(),
            'dinilai' => \App\Models\Pengumpulan::whereNotNull('nilai')->whereHas('tugas', fn ($q) => $q->whereIn('kelas_id', $semuaKelas))->count(),
            'terkumpul' => \App\Models\Pengumpulan::whereHas('tugas', fn ($q) => $q->whereIn('kelas_id', $semuaKelas))->count(),
        ];

        return view('asisten.tugas.index', compact('daftar', 'kelas', 'tugas', 'total', 'nomor', 'stat'));
    }

    public function create(Request $request)
    {
        $daftar = $this->kelasSaya($request);

        return view('asisten.tugas.create', compact('daftar'));
    }

    public function store(Request $request)
    {
        $daftar = $this->kelasSaya($request);
        $data = $request->validate([
            'kelas' => ['required', 'integer', Rule::in($daftar->pluck('id'))],
            'pertemuan_id' => ['nullable', 'integer', 'exists:pertemuan,id'],
            'modul' => ['nullable', 'integer', 'exists:modul,id'],
            'judul' => ['required', 'string', 'max:200'],
            'deadline' => ['required', 'date', 'after:now'],
            'publikasi' => ['nullable', Rule::in(['langsung', 'terjadwal'])],
            'published_at' => ['required_if:publikasi,terjadwal', 'nullable', 'date'],
            'max_size' => ['required', 'integer', Rule::in([5, 10, 20])],
            'format' => ['required', 'array', 'min:1'], 'format.*' => ['in:pdf,sql,zip'],
            'deskripsi' => ['required', 'string', 'max:5000'],
            'modul_file' => ['nullable', 'file', 'mimes:pdf,zip', 'max:20480'],
        ], [
            'deadline.after' => 'Tenggat harus berada di masa depan.',
            'published_at.required_if' => 'Waktu publikasi wajib diisi jika memilih publikasi terjadwal.',
            'format.required' => 'Pilih minimal satu format berkas.',
            'modul_file.mimes' => 'Lampiran modul harus PDF atau ZIP.',
        ]);

        if (($data['publikasi'] ?? 'langsung') === 'terjadwal' && ! empty($data['published_at']) && Carbon::parse($data['published_at'])->gt(Carbon::parse($data['deadline']))) {
            return back()->withInput()->withErrors(['published_at' => 'Waktu publikasi tugas tidak boleh melewati tenggat pengumpulan.']);
        }

        $kelas = $daftar->firstWhere('id', (int) $data['kelas']);
        $pertemuanId = ! empty($data['pertemuan_id']) ? (int) $data['pertemuan_id'] : null;
        $modulId = ! empty($data['modul']) ? (int) $data['modul'] : null;

        if ($pertemuanId) {
            $pertemuan = Pertemuan::where('id', $pertemuanId)->where('kelas_id', $kelas->id)->first();
            abort_unless($pertemuan !== null, 422, 'Pertemuan tidak sesuai dengan kelas yang dipilih.');
            $modulId ??= $pertemuan->modul_id;
        } elseif ($modulId) {
            $modul = Modul::find($modulId);
            abort_unless(
                $modul && ($modul->kelas_id ? $modul->kelas_id === $kelas->id : $modul->mata_praktikum_id === $kelas->mata_praktikum_id),
                422,
                'Modul tidak sesuai dengan kelas yang dipilih.'
            );
        }

        $publishedAt = ($data['publikasi'] ?? 'langsung') === 'terjadwal' && ! empty($data['published_at'])
            ? Carbon::parse($data['published_at'])
            : null;

        $tugas = Tugas::create([
            'kelas_id' => $kelas->id,
            'modul_id' => $modulId,
            'pertemuan_id' => $pertemuanId,
            'judul' => $data['judul'],
            'deskripsi' => $data['deskripsi'],
            'deadline' => $data['deadline'],
            'published_at' => $publishedAt,
            'max_size_mb' => $data['max_size'],
            'allowed_formats' => array_values($data['format']),
            'lampiran_path' => $request->file('modul_file')?->store('lampiran-tugas', 'local'),
            'created_by' => $request->user()->id,
        ]);
        ActivityLog::catat($request->user(), 'tugas', 'Tugas Modul Baru Diterbitkan', '"'.$tugas->judul.'" berhasil diterbitkan untuk '.$kelas->label().'.', $kelas->id);

        return redirect()->route('asisten.tugas', ['kelas' => $kelas->id])->with('success', 'Tugas "'.$tugas->judul.'" berhasil diterbitkan.');
    }
}
