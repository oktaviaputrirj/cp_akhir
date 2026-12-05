<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Concerns\ResolvesKelas;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Pertemuan;
use App\Models\Presensi;
use App\Services\NilaiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PresensiController extends Controller
{
    use ResolvesKelas;

    public function index(Request $request, NilaiService $nilai)
    {
        $user = $request->user();
        $daftar = $this->kelasSaya($request);
        $kelas = $this->kelasTerpilih($request, $daftar);

        // Cari sesi yang tokennya sedang dibuka dan mahasiswa belum check-in hadir
        $sesiAktif = Pertemuan::with(['kelas.mataPraktikum', 'kelas.asisten', 'kelas.asistens' => fn ($q) => $q->orderBy('name'), 'modul'])
            ->whereIn('kelas_id', $daftar->pluck('id'))
            ->whereNotNull('token')
            ->where('token_expires_at', '>', now())
            ->whereDoesntHave('presensi', fn ($q) => $q->where('user_id', $user->id)->where('status', 'hadir')->whereNotNull('checkin_at'))
            ->first();

        // Cari sesi aktif yang sudah berhasil di-checkin mahasiswa
        $sesiSelesai = Pertemuan::with(['kelas.mataPraktikum', 'modul'])
            ->whereIn('kelas_id', $daftar->pluck('id'))
            ->whereNotNull('token')
            ->where('token_expires_at', '>', now())
            ->whereHas('presensi', fn ($q) => $q->where('user_id', $user->id)->where('status', 'hadir')->whereNotNull('checkin_at'))
            ->first();

        $riwayat = collect();
        $ringkas = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpha' => 0, 'total' => 0, 'persen' => 0];
        if ($kelas) {
            // Tampilkan semua sesi pertemuan kelas agar sesi yang di-checkin selalu terlihat
            $pertemuan = $kelas->pertemuan()->with(['modul', 'tahap'])->orderBy('nomor')->get();

            $presensi = Presensi::with('verifikator')
                ->where('user_id', $user->id)
                ->whereIn('pertemuan_id', $pertemuan->pluck('id'))
                ->get()
                ->keyBy('pertemuan_id');

            $riwayat = $pertemuan->map(fn ($p) => (object) ['pertemuan' => $p, 'presensi' => $presensi->get($p->id)]);

            foreach (['hadir', 'izin', 'sakit'] as $s) {
                $ringkas[$s] = $presensi->where('status', $s)->count();
            }
            $ringkas['alpha'] = $pertemuan->count() - $ringkas['hadir'] - $ringkas['izin'] - $ringkas['sakit'];
            $ringkas['total'] = $pertemuan->count();
            $ringkas['persen'] = $ringkas['total'] ? round($ringkas['hadir'] / $ringkas['total'] * 100, 1) : 0;
        }

        return view('mahasiswa.presensi', compact('daftar', 'kelas', 'sesiAktif', 'sesiSelesai', 'riwayat', 'ringkas'));
    }

    public function checkin(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'min:4', 'max:10'],
        ], [
            'token.required' => 'Kode token check-in wajib diisi.',
            'token.min' => 'Kode token check-in minimal 6 karakter.',
        ]);

        $user = $request->user();
        $token = strtoupper(trim($data['token']));

        // Cari sesi pertemuan yang memiliki token aktif ini
        $pertemuan = Pertemuan::with(['kelas.mataPraktikum', 'kelas.asisten'])
            ->where('token', $token)
            ->where('token_expires_at', '>', now())
            ->first();

        if (! $pertemuan) {
            // Cek apakah token pernah dibuat tapi sudah kedaluwarsa
            $expired = Pertemuan::where('token', $token)->first();
            if ($expired && $expired->token_expires_at && $expired->token_expires_at->isPast()) {
                return back()->withInput()->with('error', "Kode check-in \"{$token}\" sudah kedaluwarsa. Silakan minta asisten lab untuk membuat kode baru.");
            }

            return back()->withInput()->with('error', 'Kode check-in tidak valid. Pastikan 6 karakter kode yang dimasukkan sesuai dengan yang diberikan asisten.');
        }

        // Cek apakah mahasiswa terdaftar di kelas praktikum ini
        $terdaftar = $user->kelasDiikuti()->where('kelas.id', $pertemuan->kelas_id)->exists()
            || $user->kelasDiikuti()->where('kelas_id', $pertemuan->kelas_id)->exists();

        if (! $terdaftar) {
            return back()->withInput()->with('error', "Anda tidak terdaftar sebagai praktikan di {$pertemuan->kelas->label()}.");
        }

        // Cek apakah mahasiswa sudah melakukan presensi HADIR pada sesi ini
        $sudah = Presensi::where('pertemuan_id', $pertemuan->id)
            ->where('user_id', $user->id)
            ->where('status', 'hadir')
            ->whereNotNull('checkin_at')
            ->first();

        if ($sudah) {
            $waktu = $sudah->checkin_at ? $sudah->checkin_at->format('H.i').' WIB' : 'sebelumnya';
            return back()->with('info', "Anda sudah tercatat presensi (Hadir) pada Pertemuan {$pertemuan->nomor} ({$pertemuan->kelas->label()}) pada pukul {$waktu}.");
        }

        // Catat atau perbarui presensi menjadi hadir
        Presensi::updateOrCreate(
            ['pertemuan_id' => $pertemuan->id, 'user_id' => $user->id],
            [
                'status' => 'hadir',
                'checkin_at' => now(),
                'verifikator_id' => $pertemuan->kelas->asisten_id,
                'catatan' => 'Check-in mandiri via token '.$token,
            ]
        );

        ActivityLog::catat(
            $user,
            'presensi',
            'Check-In Presensi Mandiri',
            "{$user->name} ({$user->identifier}) berhasil check-in pada Pertemuan {$pertemuan->nomor} ({$pertemuan->kelas->label()}).",
            $pertemuan->kelas_id
        );

        return redirect()->route('mahasiswa.presensi', ['kelas' => $pertemuan->kelas_id])
            ->with('success', "Check-in berhasil! Kehadiran Anda pada Pertemuan {$pertemuan->nomor} ({$pertemuan->kelas->label()}) telah tercatat.");
    }

    public function downloadMateri(Request $request, Pertemuan $pertemuan)
    {
        abort_unless($request->user()->kelasDiikuti()->where('kelas.id', $pertemuan->kelas_id)->exists(), 403, 'Anda tidak memiliki akses ke kelas ini.');
        abort_unless($pertemuan->materiTersedia(), 403, 'Materi pertemuan ini belum dipublikasikan.');
        abort_unless($pertemuan->materi_file_path && Storage::disk('local')->exists($pertemuan->materi_file_path), 404);

        return Storage::disk('local')->download(
            $pertemuan->materi_file_path,
            $pertemuan->materi_file_name ?: ('Materi-Pertemuan-'.$pertemuan->nomor.'.'.pathinfo($pertemuan->materi_file_path, PATHINFO_EXTENSION))
        );
    }
}
