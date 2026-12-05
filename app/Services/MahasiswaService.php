<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\Pengumpulan;
use App\Models\Tugas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MahasiswaService
{
    /** Status tugas bagi seorang praktikan: belum | terkumpul | terlambat | dinilai. */
    public function statusTugas(Tugas $tugas, ?Pengumpulan $p): array
    {
        if (! $p) {
            return ['kode' => $tugas->sudahLewat() ? 'lewat' : 'belum', 'label' => 'Belum dikumpulkan', 'badge' => 'warning', 'sisa' => $this->sisa($tugas)];
        }
        if ($p->nilai !== null) {
            return ['kode' => 'dinilai', 'label' => $p->terlambat() ? 'Terlambat' : 'Sudah dikumpulkan', 'badge' => $p->terlambat() ? 'danger' : 'success', 'sisa' => null];
        }

        return ['kode' => 'terkumpul', 'label' => $p->terlambat() ? 'Terlambat' : 'Sudah dikumpulkan', 'badge' => $p->terlambat() ? 'danger' : 'success', 'sisa' => null];
    }

    public function sisa(Tugas $tugas): string
    {
        if ($tugas->sudahLewat()) {
            return 'Batas telah lewat';
        }
        $hari = (int) now()->diffInDays($tugas->deadline, true);
        if ($hari >= 1) {
            return $hari.' hari lagi';
        }

        return max(1, (int) now()->diffInHours($tugas->deadline, true)).' jam lagi';
    }

    /** Semua tugas dari kelas yang diikuti beserta pengumpulan milik user. */
    public function tugasUser(User $user): Collection
    {
        $kelasIds = $user->kelasDiikuti()->pluck('kelas.id');
        $tugas = Tugas::with(['kelas.mataPraktikum', 'kelas.asisten', 'kelas.asistens' => fn ($q) => $q->orderBy('name'), 'modul', 'pertemuan'])->whereIn('kelas_id', $kelasIds)->published()->orderBy('deadline')->get();
        $subs = Pengumpulan::where('user_id', $user->id)->whereIn('tugas_id', $tugas->pluck('id'))->get()->keyBy('tugas_id');
        $urut = $tugas->groupBy('kelas_id')->map(fn ($g) => $g->sortBy('created_at')->values()->pluck('id')->flip());

        return $tugas->map(function (Tugas $t) use ($subs, $urut) {
            $p = $subs->get($t->id);

            return (object) ['tugas' => $t, 'pengumpulan' => $p, 'status' => $this->statusTugas($t, $p), 'nomor' => ($urut[$t->kelas_id][$t->id] ?? 0) + 1];
        });
    }

    /** Waktu sesi praktikum berikutnya (>= sekarang) untuk sebuah kelas. */
    public function sesiBerikutnya(Kelas $kelas, ?Carbon $dari = null): Carbon
    {
        $dari ??= now();
        $jam = explode(':', $kelas->jam_mulai);
        $sesi = $dari->copy()->startOfWeek()->addDays($kelas->hari - 1)->setTime((int) $jam[0], (int) $jam[1]);
        if ($sesi->lt($dari)) {
            $sesi->addWeek();
        }

        return $sesi;
    }

    /** Pertemuan paling dekat dengan tanggal sesi (untuk menampilkan materi/modul). */
    public function pertemuanPada(Kelas $kelas, Carbon $tanggal)
    {
        return $kelas->pertemuan()->with('modul')->whereDate('tanggal', $tanggal->toDateString())->first();
    }

    public function rentangPekan(?Carbon $acuan = null): string
    {
        $acuan ??= now();
        $a = $acuan->copy()->startOfWeek();
        $b = $a->copy()->addDays(5);

        return $a->translatedFormat('j').'–'.$b->translatedFormat('j F Y');
    }
}
