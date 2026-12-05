<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\Pertemuan;
use App\Services\MahasiswaService;
use App\Services\NilaiService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BerandaController extends Controller
{
    public function index(Request $request, NilaiService $nilai, MahasiswaService $mhs)
    {
        $user = $request->user();
        $kelasList = $user->kelasDiikuti()->with(['mataPraktikum', 'asisten', 'asistens' => fn ($q) => $q->orderBy('name')])->get();

        // Kehadiran gabungan seluruh kelas
        $hadir = $total = 0;
        foreach ($kelasList as $k) {
            $r = $nilai->kehadiran($k, $user);
            $hadir += $r['hadir'];
            $total += $r['total'];
        }
        $hadirPersen = $total ? round($hadir / $total * 100, 1) : 0;

        // Tugas
        $semuaTugas = $mhs->tugasUser($user);
        $aktif = $semuaTugas->filter(fn ($x) => $x->status['kode'] === 'belum');
        $tabel = $aktif->take(4)->concat($semuaTugas->filter(fn ($x) => $x->pengumpulan)->sortByDesc(fn ($x) => $x->pengumpulan->submitted_at)->take(2))->values();

        // Nilai sementara = rata-rata nilai akhir kelas yang sudah memiliki komponen nilai
        $rincianKelas = $kelasList->mapWithKeys(fn ($k) => [$k->id => $nilai->rincian($k, $user)]);
        $berNilai = $rincianKelas->filter(fn ($r) => collect($r['komponen'])->contains(fn ($c) => $c['nilai'] !== null && $c['label'] !== null) && $r['akhir'] > 0);
        $nilaiSementara = $berNilai->count() ? round($berNilai->avg('akhir'), 1) : null;
        $predikat = $nilaiSementara !== null ? $nilai->predikat($nilai->grade($nilaiSementara)) : null;

        // Jadwal terdekat & jadwal minggu ini
        $sesi = $kelasList->map(fn ($k) => ['kelas' => $k, 'waktu' => $mhs->sesiBerikutnya($k)])->sortBy('waktu')->values();
        $terdekat = $sesi->first();
        $pekanIni = $sesi->filter(fn ($s) => $s['waktu']->isSameWeek(now()))->map(function ($s) use ($mhs) {
            $s['pertemuan'] = $mhs->pertemuanPada($s['kelas'], $s['waktu']);

            return $s;
        })->values();

        // Grafik perkembangan nilai pada kelas dengan nilai tugas terbanyak
        $grafik = ['kelas' => null, 'bar' => [], 'rataKelas' => null, 'tertinggi' => null, 'selisih' => null];
        $kelasGrafik = $kelasList->sortByDesc(fn ($k) => $semuaTugas->where('tugas.kelas_id', $k->id)->filter(fn ($x) => $x->pengumpulan?->nilai !== null)->count())->first();
        if ($kelasGrafik) {
            $dinilai = $semuaTugas->where('tugas.kelas_id', $kelasGrafik->id)->filter(fn ($x) => $x->pengumpulan?->nilai !== null)->sortBy('tugas.deadline')->values();
            $grafik['kelas'] = $kelasGrafik->label();
            $grafik['bar'] = $dinilai->map(fn ($x) => ['modul' => $x->tugas->modul ? 'Modul '.$x->tugas->modul->nomor : 'Tugas '.$x->nomor, 'label' => Str::limit($x->tugas->modul->judul ?? $x->tugas->judul, 14, ''), 'score' => $x->pengumpulan->nilai])->all();
            if ($dinilai->count()) {
                $grafik['rataKelas'] = round(\App\Models\Pengumpulan::whereIn('tugas_id', $dinilai->pluck('tugas.id'))->whereNotNull('nilai')->avg('nilai'), 1);
                $maks = $dinilai->sortByDesc('pengumpulan.nilai')->first();
                $grafik['tertinggi'] = ['nilai' => $maks->pengumpulan->nilai, 'modul' => $grafik['bar'][$dinilai->search($maks)]['modul']];
                $grafik['selisih'] = $dinilai->count() > 1 ? round($dinilai->last()->pengumpulan->nilai - $dinilai->first()->pengumpulan->nilai, 1) : null;
            }
        }

        // Cari sesi check-in yang sedang dibuka oleh asisten untuk kelas yang diikuti mahasiswa (belum check-in hadir)
        $sesiPresensiAktif = Pertemuan::with(['kelas.mataPraktikum', 'kelas.asisten', 'kelas.asistens' => fn ($q) => $q->orderBy('name'), 'modul'])
            ->whereIn('kelas_id', $kelasList->pluck('id'))
            ->whereNotNull('token')
            ->where('token_expires_at', '>', now())
            ->whereDoesntHave('presensi', fn ($q) => $q->where('user_id', $user->id)->where('status', 'hadir')->whereNotNull('checkin_at'))
            ->first();

        return view('mahasiswa.beranda', [
            'namaDepan' => Str::of($user->name)->before(' '),
            'hadir' => $hadir, 'total' => $total, 'hadirPersen' => $hadirPersen,
            'jumlahAktif' => $aktif->count(),
            'nilaiSementara' => $nilaiSementara, 'predikat' => $predikat,
            'terdekat' => $terdekat, 'pekanIni' => $pekanIni, 'rentangPekan' => $mhs->rentangPekan(),
            'tabel' => $tabel, 'grafik' => $grafik, 'sesiAktif' => $kelasList->isNotEmpty(),
            'sesiPresensiAktif' => $sesiPresensiAktif,
        ]);
    }
}
