<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Presensi;
use App\Services\MahasiswaService;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    public function index(Request $request, MahasiswaService $svc)
    {
        $user = $request->user();
        $hari = (int) $request->query('hari', 0);
        $kelas = $user->kelasDiikuti()->with(['mataPraktikum', 'asisten', 'asistens' => fn ($q) => $q->orderBy('name')])->orderBy('hari')->orderBy('jam_mulai')->get();
        $total = $kelas->count();
        if ($hari >= 1 && $hari <= 6) {
            $kelas = $kelas->where('hari', $hari)->values();
        }

        $baris = $kelas->map(function ($k) use ($user) {
            $tanggal = now()->startOfWeek()->addDays($k->hari - 1);
            $mulai = $tanggal->copy()->setTimeFromTimeString($k->jam_mulai);
            $pertemuan = $k->pertemuan()->with('modul')->whereDate('tanggal', $tanggal->toDateString())->first();
            $presensi = $pertemuan ? Presensi::where('pertemuan_id', $pertemuan->id)->where('user_id', $user->id)->first() : null;

            return (object) ['kelas' => $k, 'tanggal' => $tanggal, 'mulai' => $mulai, 'selesai' => $tanggal->copy()->setTimeFromTimeString($k->jam_selesai), 'pertemuan' => $pertemuan, 'presensi' => $presensi];
        });
        $berikut = $baris->filter(fn ($b) => $b->selesai->isFuture())->sortBy('mulai')->first();

        return view('mahasiswa.jadwal', ['baris' => $baris, 'hari' => $hari, 'total' => $total, 'berikut' => $berikut, 'rentang' => $svc->rentangPekan(), 'hariList' => \App\Models\Kelas::HARI]);
    }
}
