<?php

namespace App\Http\Controllers\Asisten;

use App\Http\Controllers\Concerns\ResolvesKelas;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Kelas;
use App\Models\User;
use App\Services\NilaiService;
use App\Support\Xlsx;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class DataController extends Controller
{
    use ResolvesKelas;

    public function index(Request $request, NilaiService $nilai)
    {
        $daftar = $this->kelasSaya($request);
        $tab = in_array($request->query('tab'), ['praktikan', 'asisten', 'kelas', 'jadwal'], true) ? $request->query('tab') : 'praktikan';
        $kelasId = (int) $request->query('kelas', 0);
        if ($kelasId) {
            abort_unless($daftar->contains('id', $kelasId), 403);
        }
        $ids = $kelasId ? [$kelasId] : $daftar->pluck('id')->all();
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $like = \Illuminate\Support\Facades\DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
        $praktikan = User::where('role', 'mahasiswa')->whereHas('kelasDiikuti', fn ($k) => $k->whereIn('kelas.id', $ids))
            ->when($q, fn ($x) => $x->where(fn ($w) => $w->where('name', $like, "%$q%")->orWhere('identifier', $like, "%$q%")))
            ->when($status === 'aktif', fn ($x) => $x->whereIn('status', ['active', 'aktif']))
            ->when($status === 'cuti', fn ($x) => $x->where('status', 'cuti'))
            ->with(['kelasDiikuti' => fn ($k) => $k->whereIn('kelas.id', $daftar->pluck('id'))->with('mataPraktikum')])
            ->orderBy('name')->paginate(10)->withQueryString();
        $praktikan->getCollection()->transform(function (User $u) use ($nilai) {
            $k = $u->kelasDiikuti->first();
            $u->kehadiran_persen = $k ? $nilai->kehadiran($k, $u)['persen'] : null;

            return $u;
        });

        $jumlah = [
            'praktikan' => User::where('role', 'mahasiswa')->whereHas('kelasDiikuti', fn ($k) => $k->whereIn('kelas.id', $daftar->pluck('id')))->count(),
            'asisten' => User::where('role', 'asisten')->count(),
            'kelas' => $daftar->count(),
        ];
        $asistenList = $tab === 'asisten' ? User::where('role', 'asisten')->withCount('kelasAsisten')->orderBy('name')->get() : collect();
        $kelasList = $daftar->each(fn ($k) => $k->jumlah_mhs = $k->mahasiswa()->count());

        return view('asisten.kelola-data', compact('daftar', 'tab', 'kelasId', 'q', 'status', 'praktikan', 'jumlah', 'asistenList', 'kelasList'));
    }

    public function create(Request $request)
    {
        return view('asisten.tambah-praktikan', ['daftar' => $this->kelasSaya($request), 'praktikan' => null, 'kelasTerpilih' => null]);
    }

    public function store(Request $request)
    {
        $daftar = $this->kelasSaya($request);
        $data = $request->validate([
            'nim' => ['required', 'string', 'max:30'],
            'kelas' => ['required', 'integer', Rule::in($daftar->pluck('id'))],
        ], [
            'nim.required' => 'NIM mahasiswa wajib diisi.',
            'kelas.required' => 'Kelas praktikum wajib dipilih.',
            'kelas.in' => 'Anda hanya dapat menambahkan praktikan ke kelas yang Anda ampu.',
        ]);

        $nim = trim($data['nim']);
        $user = User::where('identifier', $nim)->first();

        if (! $user) {
            return back()
                ->withInput()
                ->withErrors(['nim' => "Akun mahasiswa dengan NIM {$nim} belum ditemukan. Mahasiswa harus melakukan registrasi akun terlebih dahulu."]);
        }

        if ($user->role !== 'mahasiswa') {
            return back()
                ->withInput()
                ->withErrors(['nim' => 'NIM/ID tersebut dipakai oleh akun non-mahasiswa.']);
        }

        $kelas = $daftar->firstWhere('id', (int) $data['kelas']);
        if ($kelas->mahasiswa()->where('users.id', $user->id)->exists()) {
            return back()
                ->withInput()
                ->withErrors(['nim' => "{$user->name} ({$user->identifier}) sudah terdaftar pada {$kelas->label()}."]);
        }

        $kelas->mahasiswa()->syncWithoutDetaching([$user->id]);
        ActivityLog::catat($request->user(), 'data', 'Mahasiswa Ditambahkan ke Kelas', "{$user->name} ({$user->identifier}) ditambahkan ke {$kelas->label()}.", $kelas->id);

        return redirect()->route('asisten.kelola-data', ['kelas' => $kelas->id])
            ->with('success', "{$user->name} ({$user->identifier}) berhasil ditambahkan ke {$kelas->label()}.");
    }

    public function edit(Request $request, User $user)
    {
        $daftar = $this->kelasSaya($request);
        $this->pastikanMilikku($user, $daftar);

        return view('asisten.tambah-praktikan', ['daftar' => $daftar, 'praktikan' => $user, 'kelasTerpilih' => $user->kelasDiikuti()->whereIn('kelas.id', $daftar->pluck('id'))->first()?->id]);
    }

    public function update(Request $request, User $user)
    {
        $daftar = $this->kelasSaya($request);
        $this->pastikanMilikku($user, $daftar);
        $data = $request->validate([
            'angkatan' => ['nullable', 'integer', 'between:2015,2035'],
            'name' => ['required', 'string', 'max:120'],
            'whatsapp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+]{8,20}$/'],
            'email' => ['required', 'email', 'max:120', Rule::unique('users', 'email')->ignore($user->id)],
            'status' => ['required', Rule::in(['aktif', 'cuti'])],
            'kelas' => ['required', 'integer', Rule::in($daftar->pluck('id'))],
        ]);
        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['whatsapp'] ?? $user->phone,
            'angkatan' => $data['angkatan'] ?? $user->angkatan,
            'status' => $data['status'],
        ]);
        if ($request->boolean('reset_password')) {
            $user->update(['password' => $user->identifier]);
        }
        $user->kelasDiikuti()->syncWithoutDetaching([(int) $data['kelas']]);
        ActivityLog::catat($request->user(), 'data', 'Data Praktikan Diperbarui', 'Data '.$user->name.' diperbarui.', (int) $data['kelas']);

        return redirect()->route('asisten.kelola-data')->with('success', 'Data '.$user->name.' berhasil diperbarui.'.($request->boolean('reset_password') ? ' Password direset menjadi NIM.' : ''));
    }

    /** Mengeluarkan praktikan dari kelas yang diampu (akun dan riwayat nilai tidak dihapus). */
    public function destroy(Request $request, User $user)
    {
        $daftar = $this->kelasSaya($request);
        $this->pastikanMilikku($user, $daftar);
        $kelasId = (int) $request->input('kelas', 0);
        $ids = $kelasId && $daftar->contains('id', $kelasId) ? [$kelasId] : $daftar->pluck('id')->all();
        $user->kelasDiikuti()->detach($ids);
        ActivityLog::catat($request->user(), 'data', 'Praktikan Dikeluarkan dari Kelas', $user->name.' dikeluarkan dari kelas.', $ids[0] ?? null);

        return back()->with('success', $user->name.' dikeluarkan dari kelas.');
    }

    public function import(Request $request)
    {
        $daftar = $this->kelasSaya($request);
        $request->validate(['berkas' => ['required', 'file', 'max:2048', 'extensions:csv,xlsx,txt'], 'kelas' => ['required', 'integer', Rule::in($daftar->pluck('id'))]], ['berkas.extensions' => 'Format berkas harus CSV atau XLSX.', 'berkas.required' => 'Pilih berkas CSV/XLSX terlebih dahulu.']);
        $file = $request->file('berkas');
        $rows = strtolower($file->getClientOriginalExtension()) === 'xlsx' ? Xlsx::read($file->getRealPath()) : array_map('str_getcsv', file($file->getRealPath(), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
        $kelas = $daftar->firstWhere('id', (int) $request->input('kelas'));

        $baru = $masuk = $lewat = 0;
        foreach ($rows as $i => $r) {
            [$nim, $nama, $email, $wa, $angkatan] = array_pad(array_map('trim', $r), 5, '');
            if ($i === 0 && preg_match('/nim/i', $nim)) {
                continue; // baris judul
            }
            if (! $nim || ! $nama) { $lewat++; continue; }
            $user = User::where('identifier', $nim)->first();
            if ($user && $user->role !== 'mahasiswa') { $lewat++; continue; }
            if (! $user) {
                $email = $email ?: $nim.'@student.trunojoyo.ac.id';
                if (User::where('email', $email)->exists()) { $lewat++; continue; }
                $user = User::create(['name' => $nama, 'email' => $email, 'email_verified_at' => now(), 'password' => $nim, 'role' => 'mahasiswa', 'identifier' => $nim, 'phone' => $wa ?: null, 'angkatan' => (int) $angkatan ?: null, 'status' => 'aktif']);
                $baru++;
            }
            $kelas->mahasiswa()->syncWithoutDetaching([$user->id]);
            $masuk++;
        }
        ActivityLog::catat($request->user(), 'data', 'Import Data Praktikan', "$masuk praktikan diproses ($baru akun baru) ke ".$kelas->label().'.', $kelas->id);

        return redirect()->route('asisten.kelola-data', ['kelas' => $kelas->id])->with('success', "Import selesai: $masuk praktikan diproses, $baru akun baru, $lewat baris dilewati.");
    }

    private function pastikanMilikku(User $user, $daftar): void
    {
        abort_unless($user->role === 'mahasiswa' && $user->kelasDiikuti()->whereIn('kelas.id', $daftar->pluck('id'))->exists(), 403, 'Praktikan ini bukan anggota kelas yang Anda ampu.');
    }
}
