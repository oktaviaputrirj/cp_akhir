<?php

namespace App\Http\Controllers\Laboran;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Kelas;
use App\Models\MataPraktikum;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PraktikumController extends Controller
{
    public function index(Request $request)
    {
        $mataPraktikumId = (int) $request->query('mata_praktikum', 0);
        $semester = trim((string) $request->query('semester', ''));
        $q = trim((string) $request->query('q', ''));

        $mataPraktikumList = MataPraktikum::withCount('kelas')
            ->orderBy('kode')
            ->get();

        $semesterList = Kelas::query()
            ->select('semester')
            ->distinct()
            ->orderBy('semester', 'desc')
            ->pluck('semester');

        $kelasList = Kelas::with(['mataPraktikum', 'dosen', 'asisten', 'asistens' => fn ($aq) => $aq->orderBy('name')])
            ->withCount('mahasiswa')
            ->when($mataPraktikumId, fn ($query) => $query->where('mata_praktikum_id', $mataPraktikumId))
            ->when($semester !== '', fn ($query) => $query->where('semester', $semester))
            ->when($q !== '', function ($query) use ($q) {
                $like = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
                $query->where(function ($sub) use ($q, $like) {
                    $sub->where('nama', $like, "%{$q}%")
                        ->orWhere('ruang', $like, "%{$q}%")
                        ->orWhereHas('mataPraktikum', fn ($mp) => $mp->where('nama', $like, "%{$q}%")->orWhere('kode', $like, "%{$q}%"));
                });
            })
            ->orderBy('semester', 'desc')
            ->orderBy('hari')
            ->orderBy('jam_mulai')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'mata_praktikum' => $mataPraktikumList->count(),
            'kelas' => Kelas::count(),
            'terjadwal_asisten' => Kelas::whereHas('asistens')->count(),
            'belum_asisten' => Kelas::whereDoesntHave('asistens')->count(),
        ];

        return view('laboran.praktikum.index', compact(
            'mataPraktikumList',
            'semesterList',
            'kelasList',
            'stats',
            'mataPraktikumId',
            'semester',
            'q'
        ));
    }

    public function storeMataPraktikum(Request $request)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', 'unique:mata_praktikum,kode'],
            'nama' => ['required', 'string', 'max:255'],
        ], [
            'kode.required' => 'Kode mata praktikum wajib diisi.',
            'kode.unique' => 'Kode mata praktikum sudah terdaftar.',
            'nama.required' => 'Nama mata praktikum wajib diisi.',
        ]);

        $mp = MataPraktikum::create([
            'kode' => strtoupper(trim($data['kode'])),
            'nama' => trim($data['nama']),
        ]);

        ActivityLog::catat($request->user(), 'data', 'Mata Praktikum Ditambahkan', "Menambahkan mata praktikum {$mp->kode} - {$mp->nama}.");

        return redirect()->route('laboran.praktikum.index')->with('success', "Mata praktikum \"{$mp->nama}\" berhasil ditambahkan.");
    }

    public function updateMataPraktikum(Request $request, MataPraktikum $mataPraktikum)
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('mata_praktikum', 'kode')->ignore($mataPraktikum->id)],
            'nama' => ['required', 'string', 'max:255'],
        ], [
            'kode.required' => 'Kode mata praktikum wajib diisi.',
            'kode.unique' => 'Kode mata praktikum sudah digunakan.',
            'nama.required' => 'Nama mata praktikum wajib diisi.',
        ]);

        $mataPraktikum->update([
            'kode' => strtoupper(trim($data['kode'])),
            'nama' => trim($data['nama']),
        ]);

        ActivityLog::catat($request->user(), 'data', 'Mata Praktikum Diperbarui', "Memperbarui mata praktikum {$mataPraktikum->kode} - {$mataPraktikum->nama}.");

        return redirect()->route('laboran.praktikum.index')->with('success', "Mata praktikum \"{$mataPraktikum->nama}\" berhasil diperbarui.");
    }

    public function destroyMataPraktikum(Request $request, MataPraktikum $mataPraktikum)
    {
        $nama = $mataPraktikum->nama;
        $kode = $mataPraktikum->kode;
        $mataPraktikum->delete();

        ActivityLog::catat($request->user(), 'data', 'Mata Praktikum Dihapus', "Menghapus mata praktikum {$kode} - {$nama}.");

        return redirect()->route('laboran.praktikum.index')->with('success', "Mata praktikum \"{$nama}\" dan kelas terkait berhasil dihapus.");
    }

    public function create()
    {
        return view('laboran.praktikum.form', $this->formData(null));
    }

    public function store(Request $request)
    {
        $data = $this->validateKelas($request);
        $kelas = Kelas::create($data);
        if (! empty($data['asisten_id'])) {
            $kelas->asistens()->syncWithoutDetaching([(int) $data['asisten_id']]);
            $kelas->syncPrimaryAsisten();
        }
        $kelas->load('mataPraktikum');

        ActivityLog::catat($request->user(), 'data', 'Kelas Praktikum Ditambahkan', "Menambahkan {$kelas->label()} ({$kelas->jadwalLabel()}, {$kelas->ruang}).", $kelas->id);

        return redirect()->route('laboran.praktikum.index')->with('success', "Kelas \"{$kelas->label()}\" berhasil ditambahkan.");
    }

    public function edit(Kelas $kelas)
    {
        return view('laboran.praktikum.form', $this->formData($kelas));
    }

    public function update(Request $request, Kelas $kelas)
    {
        $data = $this->validateKelas($request, $kelas);
        $kelas->update($data);
        if (! empty($data['asisten_id'])) {
            $kelas->asistens()->syncWithoutDetaching([(int) $data['asisten_id']]);
        } else {
            $kelas->asistens()->detach();
        }
        $kelas->syncPrimaryAsisten();
        $kelas->load('mataPraktikum');

        ActivityLog::catat($request->user(), 'data', 'Kelas Praktikum Diperbarui', "Memperbarui {$kelas->label()} ({$kelas->jadwalLabel()}, {$kelas->ruang}).", $kelas->id);

        return redirect()->route('laboran.praktikum.index')->with('success', "Kelas \"{$kelas->label()}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, Kelas $kelas)
    {
        $kelas->load('mataPraktikum');
        $label = $kelas->label();
        $kelas->delete();

        ActivityLog::catat($request->user(), 'data', 'Kelas Praktikum Dihapus', "Menghapus kelas {$label}.");

        return redirect()->route('laboran.praktikum.index')->with('success', "Kelas \"{$label}\" berhasil dihapus.");
    }

    private function formData(?Kelas $kelas): array
    {
        return [
            'kelas' => $kelas,
            'mataPraktikumList' => MataPraktikum::orderBy('kode')->get(),
            'dosenList' => User::where('role', 'dosen')->orderBy('name')->get(),
            'asistenList' => User::where('role', 'asisten')->whereIn('status', ['active', 'aktif'])->orderBy('name')->get(),
            'hariOptions' => Kelas::HARI,
            'ruangOptions' => config('lab.ruang'),
            'defaultSemester' => config('lab.semester'),
        ];
    }

    private function validateKelas(Request $request, ?Kelas $kelas = null): array
    {
        $request->merge([
            'jam_mulai' => $request->input('jam_mulai') ? substr((string) $request->input('jam_mulai'), 0, 5) : null,
            'jam_selesai' => $request->input('jam_selesai') ? substr((string) $request->input('jam_selesai'), 0, 5) : null,
        ]);

        $uniqueKelas = Rule::unique('kelas', 'nama')
            ->where(fn ($query) => $query
                ->where('mata_praktikum_id', $request->input('mata_praktikum_id'))
                ->where('semester', $request->input('semester')));

        if ($kelas) {
            $uniqueKelas->ignore($kelas->id);
        }

        return $request->validate([
            'mata_praktikum_id' => ['required', 'exists:mata_praktikum,id'],
            'nama' => ['required', 'string', 'max:20', $uniqueKelas],
            'dosen_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'dosen')),
            ],
            'asisten_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'asisten')->whereIn('status', ['active', 'aktif'])),
            ],
            'hari' => ['required', 'integer', 'between:1,7'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'ruang' => ['required', 'string', 'max:60'],
            'semester' => ['required', 'string', 'max:30'],
        ], [
            'mata_praktikum_id.required' => 'Mata praktikum wajib dipilih.',
            'nama.required' => 'Nama kelas wajib diisi.',
            'nama.unique' => 'Kombinasi mata praktikum, nama kelas, dan semester sudah ada.',
            'jam_selesai.after' => 'Jam selesai harus lebih besar dari jam mulai.',
            'hari.required' => 'Hari wajib dipilih.',
            'ruang.required' => 'Ruang laboratorium wajib dipilih.',
            'semester.required' => 'Semester wajib diisi.',
        ]);
    }
}
