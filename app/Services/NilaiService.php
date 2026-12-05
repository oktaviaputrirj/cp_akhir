<?php

namespace App\Services;

use App\Models\Kelas;
use App\Models\NilaiKomponen;
use App\Models\Pengumpulan;
use App\Models\Presensi;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Perhitungan kehadiran, nilai komponen, nilai akhir, dan predikat.
 * Seluruh bobot/skala berasal dari config/lab.php.
 */
class NilaiService
{
    public function grade(float $nilai): string
    {
        foreach (config('lab.grade') as $batas => $huruf) {
            if ($nilai >= $batas) {
                return $huruf;
            }
        }

        return 'E';
    }

    public function predikat(string $grade): string
    {
        return config('lab.predikat')[$grade] ?? '-';
    }

    /** Pertemuan yang sudah berlangsung (tanggal <= hari ini). */
    public function pertemuanBerjalan(Kelas $kelas): Collection
    {
        return $kelas->pertemuan()->whereDate('tanggal', '<=', today())->get();
    }

    /** Persentase kehadiran: hanya status "hadir" dihitung. */
    public function kehadiran(Kelas $kelas, User $user, ?Collection $pertemuan = null): array
    {
        $pertemuan ??= $this->pertemuanBerjalan($kelas);
        $total = $pertemuan->count();
        $hadir = $total ? Presensi::whereIn('pertemuan_id', $pertemuan->pluck('id'))->where('user_id', $user->id)->where('status', 'hadir')->count() : 0;

        return ['hadir' => $hadir, 'total' => $total, 'persen' => $total ? round($hadir / $total * 100, 1) : 0.0];
    }

    /** Rata-rata nilai tugas: tugas lewat tenggat tanpa pengumpulan dihitung 0; yang terkumpul tapi belum dinilai diabaikan. */
    public function rataTugas(Kelas $kelas, User $user, ?Collection $tugas = null): ?float
    {
        $tugas ??= $kelas->tugas()->published()->get();
        $subs = Pengumpulan::where('user_id', $user->id)->whereIn('tugas_id', $tugas->pluck('id'))->get()->keyBy('tugas_id');
        $nilai = [];
        foreach ($tugas as $t) {
            $s = $subs->get($t->id);
            if ($s && $s->nilai !== null) {
                $nilai[] = $s->nilai;
            } elseif (! $s && $t->sudahLewat()) {
                $nilai[] = 0;
            }
        }

        return $nilai ? round(array_sum($nilai) / count($nilai), 1) : null;
    }

    /** Rincian nilai akhir seorang praktikan di satu kelas. */
    public function rincian(Kelas $kelas, User $user): array
    {
        $bobot = config('lab.bobot');
        $k = $this->kehadiran($kelas, $user);
        $manual = NilaiKomponen::where('kelas_id', $kelas->id)->where('user_id', $user->id)->get()->keyBy('komponen');

        $raw = [
            'kehadiran' => $k['total'] ? $k['persen'] : null,
            'tugas' => $this->rataTugas($kelas, $user),
            'kuis' => $manual->get('kuis')?->nilai,
            'proyek' => $manual->get('proyek')?->nilai,
            'ujian' => $manual->get('ujian')?->nilai,
        ];

        $baris = [];
        $total = 0.0;
        foreach ($bobot as $kode => $b) {
            $nilai = $raw[$kode];
            $kontribusi = round(($nilai ?? 0) * $b / 100, 2);
            $total += $kontribusi;
            $baris[$kode] = [
                'label' => config('lab.komponen_label')[$kode],
                'bobot' => $b,
                'nilai' => $nilai,
                'kontribusi' => $kontribusi,
                'status' => $nilai === null ? 'Belum' : 'Final',
                'feedback' => $manual->get($kode)?->feedback,
            ];
        }
        $akhir = round($total, 2);
        $grade = $this->grade($akhir);

        return [
            'komponen' => $baris,
            'kehadiran' => $k,
            'akhir' => $akhir,
            'grade' => $grade,
            'predikat' => $this->predikat($grade),
            'lulus' => $akhir >= config('lab.nilai_lulus'),
            'lengkap' => collect($raw)->every(fn ($v) => $v !== null),
        ];
    }

    /** Rekap seluruh praktikan satu kelas, diurutkan berdasarkan nilai akhir. */
    public function rekapKelas(Kelas $kelas): Collection
    {
        $mahasiswa = $kelas->mahasiswa()->orderBy('name')->get();
        $pertemuan = $this->pertemuanBerjalan($kelas);
        $tugas = $kelas->tugas()->get();

        return $mahasiswa->map(function (User $m) use ($kelas, $pertemuan, $tugas) {
            $r = $this->rincian($kelas, $m);
            $r['user'] = $m;
            $r['rata_tugas'] = $this->rataTugas($kelas, $m, $tugas);
            $r['presensi'] = Presensi::whereIn('pertemuan_id', $kelas->pertemuan()->pluck('id'))->where('user_id', $m->id)->get()->keyBy('pertemuan_id');

            return $r;
        })->sortByDesc('akhir')->values();
    }

    public function formatAngka(?float $v, int $dec = 1): string
    {
        return $v === null ? '-' : number_format($v, $dec, ',', '.');
    }
}
