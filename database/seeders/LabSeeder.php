<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Evaluasi;
use App\Models\EvaluasiPeserta;
use App\Models\Kelas;
use App\Models\Kendala;
use App\Models\LaporanArsip;
use App\Models\MataPraktikum;
use App\Models\Modul;
use App\Models\NilaiKomponen;
use App\Models\Pengumpulan;
use App\Models\Pertemuan;
use App\Models\Presensi;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Data awal diturunkan dari prototype/Figma (nama, kelas, jadwal, nilai, presensi).
 * Semua akun memakai password "password". Ganti/hapus sebelum produksi.
 */
class LabSeeder extends Seeder
{
    public function run(): void
    {
        $pw = Hash::make('password');
        $semester = config('lab.semester');

        // ---------- Pengguna ----------
        $verifiedAt = now();
        $dosen = User::create(['name' => 'Dr. Siti Nur Aini, S.Kom., M.Kom.', 'email' => 'demo.dosen@lab.test', 'email_verified_at' => $verifiedAt, 'password' => $pw, 'role' => 'dosen', 'identifier' => '198204122008122001', 'status' => 'aktif']);
        $laboran = User::create(['name' => 'Budi Santoso, S.Kom.', 'email' => 'demo.laboran@lab.test', 'email_verified_at' => $verifiedAt, 'password' => $pw, 'role' => 'laboran', 'identifier' => 'LAB-001', 'status' => 'aktif']);
        $asisten = [
            'ahmad' => User::create(['name' => 'Ahmad Rizky Pratama', 'email' => 'demo.asisten@lab.test', 'email_verified_at' => $verifiedAt, 'password' => $pw, 'role' => 'asisten', 'identifier' => '210441100012', 'phone' => '081234560001', 'status' => 'aktif']),
            'dimas' => User::create(['name' => 'Dimas Arya', 'email' => 'dimas.arya@student.trunojoyo.ac.id', 'email_verified_at' => $verifiedAt, 'password' => $pw, 'role' => 'asisten', 'identifier' => '210441100015', 'status' => 'aktif']),
            'alya' => User::create(['name' => 'Alya Safira', 'email' => 'alya.safira@student.trunojoyo.ac.id', 'email_verified_at' => $verifiedAt, 'password' => $pw, 'role' => 'asisten', 'identifier' => '210441100018', 'status' => 'aktif']),
            'fahri' => User::create(['name' => 'Fahri Ramadhan', 'email' => 'fahri.ramadhan@student.trunojoyo.ac.id', 'email_verified_at' => $verifiedAt, 'password' => $pw, 'role' => 'asisten', 'identifier' => '210441100021', 'status' => 'aktif']),
            'gita' => User::create(['name' => 'Gita Ayu', 'email' => 'gita.ayu@student.trunojoyo.ac.id', 'email_verified_at' => $verifiedAt, 'password' => $pw, 'role' => 'asisten', 'identifier' => '210441100024', 'status' => 'aktif']),
        ];

        $data = [
            ['240441100101', 'Nadia Putri Ramadhani', 'demo.mahasiswa@lab.test', '081234567801'],
            ['240441100102', 'Dimas Arya Putra', null, '081234567802'],
            ['240441100103', 'Alya Safira Az-Zahra', null, '081234567803'],
            ['240441100104', 'Fahri Ramadhan Hakim', null, '081234567804'],
            ['240441100105', 'Gita Ayu Lestari', null, '081234567805'],
            ['240441100106', 'Rendy Saputra', null, '081234567806'],
            ['240441100107', 'Siti Nurhaliza', null, '081234567807'],
            ['240441100108', 'Bintang Pratama', null, '081234567808'],
        ];
        $mhs = [];
        foreach ($data as [$nim, $nama, $email, $wa]) {
            $mhs[$nim] = User::create(['name' => $nama, 'email' => $email ?? $nim.'@student.trunojoyo.ac.id', 'email_verified_at' => $verifiedAt, 'password' => $pw, 'role' => 'mahasiswa', 'identifier' => $nim, 'phone' => $wa, 'angkatan' => 2024, 'status' => 'aktif']);
        }
        $nadia = $mhs['240441100101'];

        // Praktikan tambahan untuk kelas B dan C (nama fiktif).
        $tambahan = [
            'B' => [['240441100111', 'Rizal Firmansyah'], ['240441100112', 'Putri Amelia'], ['240441100113', 'Yoga Prasetyo']],
            'C' => [['240441100121', 'Anisa Rahmawati'], ['240441100122', 'Hendra Wijaya']],
        ];
        $mhsTambahan = ['B' => [], 'C' => []];
        foreach ($tambahan as $k => $rows) {
            foreach ($rows as [$nim, $nama]) {
                $mhsTambahan[$k][] = User::create(['name' => $nama, 'email' => $nim.'@student.trunojoyo.ac.id', 'email_verified_at' => $verifiedAt, 'password' => $pw, 'role' => 'mahasiswa', 'identifier' => $nim, 'phone' => '0812345678'.substr($nim, -2), 'angkatan' => 2024, 'status' => 'aktif']);
            }
        }

        // ---------- Mata praktikum, modul, kelas ----------
        $bd = MataPraktikum::create(['kode' => 'SI-302', 'nama' => 'Basis Data']);
        $pw_ = MataPraktikum::create(['kode' => 'SI-304', 'nama' => 'Pemrograman Web']);
        $jk = MataPraktikum::create(['kode' => 'SI-306', 'nama' => 'Jaringan Komputer']);
        $ap = MataPraktikum::create(['kode' => 'SI-201', 'nama' => 'Algoritma & Pemrograman']);
        $rpl = MataPraktikum::create(['kode' => 'SI-308', 'nama' => 'Rekayasa Perangkat Lunak']);

        $judulModul = [1 => 'Entity Relationship Diagram (ERD)', 2 => 'Normalisasi Basis Data 1NF-3NF', 3 => 'Query DDL & DML MySQL', 4 => 'Query JOIN & Subquery Lanjutan', 5 => 'View, Indexing & Stored Procedure', 6 => 'Database Trigger & ACID Transaction'];
        $modul = [];
        foreach ($judulModul as $no => $judul) {
            $modul[$no] = Modul::create(['mata_praktikum_id' => $bd->id, 'nomor' => $no, 'judul' => $judul]);
        }
        $modulLain = [
            'pw' => Modul::create(['mata_praktikum_id' => $pw_->id, 'nomor' => 4, 'judul' => 'MVC Framework & Routing']),
            'jk' => Modul::create(['mata_praktikum_id' => $jk->id, 'nomor' => 3, 'judul' => 'Konfigurasi Router & Subnetting']),
            'ap' => Modul::create(['mata_praktikum_id' => $ap->id, 'nomor' => 6, 'judul' => 'Sorting & Searching']),
            'rpl' => Modul::create(['mata_praktikum_id' => $rpl->id, 'nomor' => 4, 'judul' => 'Use Case & Activity Diagram']),
        ];
        Modul::ensureDefaultModules();

        $mk = function ($mp, $nama, $asistenKey, $hari, $mulai, $selesai, $ruang) use ($dosen, $asisten, $semester) {
            $kelas = Kelas::create([
                'mata_praktikum_id' => $mp->id, 'nama' => $nama, 'dosen_id' => $dosen->id, 'asisten_id' => $asisten[$asistenKey]->id,
                'hari' => $hari, 'jam_mulai' => $mulai, 'jam_selesai' => $selesai, 'ruang' => $ruang, 'semester' => $semester,
            ]);
            $kelas->asistens()->syncWithoutDetaching([$asisten[$asistenKey]->id]);

            return $kelas;
        };
        $bdA = $mk($bd, 'A', 'ahmad', 3, '08:00', '10:30', 'Lab Business Inteligence System');
        $bdB = $mk($bd, 'B', 'ahmad', 3, '13:00', '15:30', 'Lab Business Inteligence System');
        $bdC = $mk($bd, 'C', 'ahmad', 5, '13:30', '16:00', 'Lab Teknologi Informasi');
        $pwB = $mk($pw_, 'B', 'dimas', 1, '08:00', '10:30', 'Lab Teknologi Informasi');
        $apA = $mk($ap, 'A', 'fahri', 2, '13:00', '15:30', 'Lab Informatika Dasar');
        $rplC = $mk($rpl, 'C', 'gita', 4, '10:00', '12:30', 'Lab Teknologi Informasi');
        $jkA = $mk($jk, 'A', 'alya', 5, '09:00', '11:00', 'Lab Jaringan dan Inovasi');

        $bdA->mahasiswa()->attach(collect($mhs)->pluck('id'));
        $bdB->mahasiswa()->attach(collect($mhsTambahan['B'])->pluck('id'));
        $bdC->mahasiswa()->attach(collect($mhsTambahan['C'])->pluck('id'));
        foreach ([$pwB, $apA, $jkA, $rplC] as $k) {
            $k->mahasiswa()->attach($nadia->id);
        }

        // ---------- Pertemuan & presensi ----------
        $materi = [
            1 => 'Pengenalan Lingkungan Lab & DBMS MySQL',
            2 => 'Entity Relationship Diagram (ERD) & Konseptual',
            3 => 'Implementasi Query DDL & Normalisasi Tabel',
            4 => 'Query DML Dasar, Filter WHERE & Fungsi Agregasi',
            5 => 'Relasi Antar Tabel & Foreign Key Constraints',
            6 => 'SQL Join Lanjutan (Inner, Left, Right, Full)',
            7 => 'View, Stored Procedure & User Defined Function',
            8 => 'Database Trigger & ACID Transaction Management',
            9 => 'SQL Join & Subquery',
        ];
        $modulPertemuan = [1 => null, 2 => 1, 3 => 2, 4 => 3, 5 => 3, 6 => 4, 7 => 5, 8 => 6, 9 => 4];
        // Pertemuan 9 = sesi berikutnya (mendatang); pertemuan 1-8 berlangsung mingguan sebelumnya.
        $tanggalP9 = fn (Kelas $k) => now()->startOfWeek()->addDays($k->hari - 1)->startOfDay()->when(now()->startOfWeek()->addDays($k->hari - 1)->lt(today()), fn ($d) => $d->addWeek());

        $buatPertemuan = function (Kelas $k, $p9, int $jumlah) use ($materi, $modulPertemuan, $modul) {
            $rows = [];
            for ($n = 1; $n <= $jumlah; $n++) {
                $rows[$n] = Pertemuan::create([
                    'kelas_id' => $k->id, 'nomor' => $n, 'tanggal' => $p9->copy()->subWeeks($jumlah - $n)->toDateString(),
                    'modul_id' => ($modulPertemuan[$n] ?? null) ? $modul[$modulPertemuan[$n]]->id : null, 'materi' => $materi[$n],
                ]);
            }

            return $rows;
        };
        $pA = $buatPertemuan($bdA, $tanggalP9($bdA), 9);
        $pB = $buatPertemuan($bdB, $tanggalP9($bdB), 9);
        $pC = $buatPertemuan($bdC, $tanggalP9($bdC), 9);

        // pola kehadiran Kelas A dari rekap prototype: v=hadir, i=izin, s=sakit
        $pola = [
            '240441100101' => 'vvvvivvv', '240441100102' => 'vvvvvvvv', '240441100103' => 'vvvvvivv', '240441100104' => 'vvvivvvv',
            '240441100105' => 'vvvvvvvv', '240441100106' => 'vvivsvvv', '240441100107' => 'vvvvvvvv', '240441100108' => 'vvvvvivv',
        ];
        $statusMap = ['v' => 'hadir', 'i' => 'izin', 's' => 'sakit'];
        foreach ($pola as $nim => $str) {
            foreach (str_split($str) as $i => $c) {
                $p = $pA[$i + 1];
                $status = $statusMap[$c];
                $presensi = ['pertemuan_id' => $p->id, 'user_id' => $mhs[$nim]->id, 'status' => $status, 'verifikator_id' => $asisten['ahmad']->id];
                if ($status === 'hadir') {
                    $presensi['checkin_at'] = $p->tanggal->copy()->setTime(8, rand(0, 12));
                } else {
                    $presensi['catatan'] = $status === 'izin' ? 'Izin disetujui' : 'Surat dokter terlampir';
                }
                Presensi::create($presensi);
            }
        }
        foreach (['B' => [$bdB, $pB], 'C' => [$bdC, $pC]] as $key => [$k, $pp]) {
            foreach ($mhsTambahan[$key] as $m) {
                for ($n = 1; $n <= 8; $n++) {
                    Presensi::create(['pertemuan_id' => $pp[$n]->id, 'user_id' => $m->id, 'status' => ($n + $m->id) % 9 === 0 ? 'izin' : 'hadir', 'checkin_at' => $pp[$n]->tanggal->copy()->setTime($key === 'B' ? 13 : 13, 32), 'verifikator_id' => $asisten['ahmad']->id]);
                }
            }
        }

        // Pertemuan untuk kelas lain milik Nadia (agar jadwal/presensi terisi).
        $lain = [[$pwB, $modulLain['pw'], 'Praktik MVC & Routing Laravel', '2026-11-02'], [$jkA, $modulLain['jk'], 'Konfigurasi Router & Subnetting', '2026-11-06'],
            [$apA, $modulLain['ap'], 'Sorting & Searching', '2026-11-10'], [$rplC, $modulLain['rpl'], 'Use Case & Activity Diagram', '2026-11-12']];
        foreach ($lain as $i => [$k, $mod, $mat, $tgl]) {
            $p = Pertemuan::create(['kelas_id' => $k->id, 'nomor' => 1, 'tanggal' => $tgl, 'modul_id' => $mod->id, 'materi' => $mat]);
            Presensi::create(['pertemuan_id' => $p->id, 'user_id' => $nadia->id, 'status' => 'hadir', 'checkin_at' => $p->tanggal->copy()->setTime(8, 5), 'verifikator_id' => $k->asisten_id]);
        }

        // ---------- Tugas, pengumpulan, nilai ----------
        $now = now();
        $tugasDef = [
            1 => ['Perancangan ERD Sistem Perpustakaan', 'Buatlah Entity Relationship Diagram (ERD) lengkap dengan entitas, atribut, kardinalitas relasi, dan normalisasi hingga bentuk 3NF sesuai studi kasus sistem perpustakaan kampus.', $now->copy()->addDays(2)->setTime(23, 59), ['pdf'], 1],
            2 => ['Normalisasi Basis Data 1NF sampai 3NF', 'Lakukan analisis dekomposisi data faktur transaksi penjualan ke dalam tabel-tabel ternormalisasi tanpa data redundancy.', $now->copy()->addDays(5)->setTime(23, 59), ['pdf', 'sql'], 2],
            3 => ['Implementasi Query DDL & DML', 'Script SQL pembuatan skema database, pembuatan tabel beserta trigger auto-increment kode unik.', $now->copy()->subDays(10)->setTime(23, 59), ['pdf', 'sql'], 3],
            4 => ['Studi Kasus Relasi Antar Tabel & Foreign Key Constraints', 'Implementasi relasi One-to-Many dan Many-to-Many serta uji cascade delete dan cascade update.', $now->copy()->subDays(17)->setTime(23, 59), ['pdf', 'sql'], 4],
            5 => ['Laporan Praktikum SQL Dasar & Agregasi', 'Ringkasan hasil eksekusi query kalkulasi COUNT, SUM, AVG, MIN, MAX dengan pengelompokan GROUP BY.', $now->copy()->subDays(24)->setTime(5, 59), ['pdf'], 5],
        ];
        $tugasA = [];
        foreach ($tugasDef as $no => [$judul, $desk, $deadline, $fmt, $mod]) {
            $tugasA[$no] = Tugas::create(['kelas_id' => $bdA->id, 'modul_id' => $modul[min($mod, 6)]->id, 'judul' => $judul, 'deskripsi' => $desk, 'deadline' => $deadline, 'max_size_mb' => 10, 'allowed_formats' => $fmt, 'created_by' => $asisten['ahmad']->id]);
        }

        // nilai tugas per mahasiswa: rata-rata mengikuti kolom "task" pada rekap prototype
        $rataTugas = ['240441100101' => 85, '240441100102' => 94, '240441100103' => 88, '240441100104' => 80, '240441100105' => 91.5, '240441100106' => 72, '240441100107' => 83, '240441100108' => 82];
        $offset = [3 => 3, 4 => 2, 5 => -5]; // jumlah offset = 0 pada tugas 3-5
        $feedbackBagus = [3 => 'Skema database rapi dan konsisten.', 4 => 'Relasi dan constraint sudah tepat.', 5 => 'Query agregasi sudah benar.'];
        foreach ($mhs as $nim => $m) {
            foreach ([3, 4, 5] as $no) {
                $nilai = min(100, max(0, $rataTugas[$nim] + $offset[$no]));
                $submitted = $tugasA[$no]->deadline->copy()->subHours($no === 5 ? -6 : 3 + $no); // tugas 5: terlambat 6 jam
                if ($nim === '240441100101' && $no === 3) { $nilai = 88; }
                if ($nim === '240441100101' && $no === 4) { $nilai = 92; }
                if ($nim === '240441100101' && $no === 5) { $nilai = 75; }
                $this->kumpul($tugasA[$no], $m, $submitted, $nilai, $feedbackBagus[$no], $asisten['ahmad']);
            }
        }
        // Tugas 2 (terbuka): sebagian sudah mengumpulkan, belum dinilai.
        foreach (['240441100102', '240441100103', '240441100105', '240441100107'] as $nim) {
            $this->kumpul($tugasA[2], $mhs[$nim], $now->copy()->subHours(6), null, null, null);
        }
        // Tugas 1: sebagian mengumpulkan.
        $this->kumpul($tugasA[1], $mhs['240441100105'], $now->copy()->subHours(30), null, null, null);

        $kuis = ['240441100101' => 82, '240441100102' => 90, '240441100103' => 85, '240441100104' => 78, '240441100105' => 88, '240441100106' => 70, '240441100107' => 85, '240441100108' => 80];
        $proyek = ['240441100101' => 88, '240441100102' => 95, '240441100103' => 90, '240441100104' => 85, '240441100105' => 92, '240441100106' => 78, '240441100107' => 86, '240441100108' => 84];
        $ujian = ['240441100101' => 75, '240441100102' => 88, '240441100103' => 82, '240441100104' => 74, '240441100105' => 86, '240441100106' => 68, '240441100107' => 79, '240441100108' => 76];
        foreach ($mhs as $nim => $m) {
            foreach (['kuis' => $kuis, 'proyek' => $proyek, 'ujian' => $ujian] as $komp => $arr) {
                NilaiKomponen::create(['kelas_id' => $bdA->id, 'user_id' => $m->id, 'komponen' => $komp, 'nilai' => $arr[$nim], 'penilai_id' => $asisten['ahmad']->id,
                    'feedback' => ($nim === '240441100101' && $komp === 'ujian') ? 'Nadia memiliki pemahaman konsep relasi database dan normalisasi data yang sangat baik. Pada responsi modul query join dan trigger sudah tepat, namun perhatikan efisiensi subquery agar tidak membebani performa.' : null]);
            }
        }

        // ---------- Evaluasi anonim ----------
        $komentar = [
            ['Materi runtut dan mudah diikuti.', 'Tambah waktu praktik untuk modul trigger.'],
            ['Asisten sangat membantu saat ada error.', 'Mohon PC di Lab 2 diperbarui agar MySQL tidak lambat.'],
            ['Tugas sesuai dengan materi.', 'Sediakan contoh jawaban setelah tenggat.'],
            ['Suasana lab nyaman.', 'Proyektor kadang tidak jelas, mohon dicek.'],
        ];
        $rate = [[5, 5, 5, 4], [5, 4, 5, 5], [4, 4, 5, 4], [5, 5, 4, 5], [4, 3, 5, 4], [5, 5, 5, 5], [3, 4, 4, 3], [5, 4, 5, 4]];
        $i = 0;
        foreach ([$bdA, $bdB, $bdC] as $k) {
            for ($j = 0; $j < 4; $j++, $i++) {
                [$a, $b, $c, $d] = $rate[$i % 8];
                [$p, $s] = $komentar[$i % 4];
                Evaluasi::create(['kelas_id' => $k->id, 'rating_materi' => $a, 'rating_waktu' => $b, 'rating_asisten' => $c, 'rating_feedback' => $d, 'pengalaman' => $p, 'saran' => $s]);
            }
        }

        // ---------- Kendala fasilitas ----------
        $kend = [
            [$nadia, 'Proyektor mati saat presentasi', 'Lab Business Inteligence System', 'Proyektor', 'Proyektor', 'Proyektor tidak menampilkan gambar / mati saat presentasi', 'baru', 'Menunggu tim teknisi', 10],
            [$asisten['dimas'], 'PC tidak dapat menyala', 'Lab Teknologi Informasi', 'Komputer', 'PC-12', 'PC tidak dapat menyala setelah pemadaman listrik', 'diproses', 'Pemeriksaan Power Supply', 11],
            [$asisten['alya'], 'AC tidak dingin', 'Lab Jaringan dan Inovasi', 'AC', 'AC Central', 'AC tidak dingin saat praktikum siang hari', 'diproses', 'Maintenance freon AC', 13],
            [$asisten['fahri'], 'Jaringan LAN sangat lambat', 'Lab Informatika Dasar', 'Jaringan', null, 'Koneksi jaringan kabel sangat lambat / RTO', 'selesai', 'Switch & kabel diganti', 15],
            [$asisten['gita'], 'Keyboard rusak', 'Lab Teknologi Informasi', 'Komputer', 'Keyboard PC-08', 'Beberapa tombol keyboard rusak dan macet', 'selesai', 'Keyboard baru dipasang', 19],
        ];
        foreach ($kend as [$u, $judul, $ruang, $kat, $perangkat, $desk, $status, $tl, $hari]) {
            $k = Kendala::create(['user_id' => $u->id, 'judul' => $judul, 'ruang' => $ruang, 'kategori' => $kat, 'perangkat' => $perangkat, 'deskripsi' => $desk, 'status' => $status, 'tindak_lanjut' => $tl, 'ditangani_oleh' => $status === 'baru' ? null : $laboran->id]);
            $k->forceFill(['created_at' => now()->subDays($hari)])->save();
        }

        // ---------- Log aktivitas & arsip laporan ----------
        $logs = [
            ['presensi', 'Presensi Pertemuan 8 Disimpan', '8 data kehadiran mahasiswa Basis Data (Kelas A) berhasil diverifikasi dan disimpan ke sistem.', $asisten['ahmad'], $bdA->id, now()->subDays(11)->setTime(10, 24)],
            ['penilaian', 'Input Nilai Praktikan Diperbarui', '3 berkas Tugas 5 (Laporan Praktikum SQL Dasar & Agregasi) telah selesai dikoreksi dan diberikan feedback.', $asisten['ahmad'], $bdA->id, now()->subDays(10)->setTime(9, 15)],
            ['tugas', 'Tugas Modul Baru Diterbitkan', 'Tugas 2: Normalisasi Basis Data 1NF sampai 3NF berhasil diterbitkan untuk Kelas A.', $asisten['ahmad'], $bdA->id, now()->subDays(3)->setTime(14, 30)],
            ['data', 'Data Praktikan Baru Didaftarkan', '8 mahasiswa angkatan 2024 berhasil ditambahkan ke kelas Basis Data A.', $asisten['ahmad'], $bdA->id, now()->subDays(60)->setTime(11, 20)],
        ];
        foreach ($logs as [$tipe, $judul, $desk, $u, $kid, $waktu]) {
            ActivityLog::catat($u, $tipe, $judul, $desk, $kid)->forceFill(['created_at' => $waktu, 'updated_at' => $waktu])->save();
        }
        LaporanArsip::create(['user_id' => $asisten['ahmad']->id, 'kelas_id' => $bdA->id, 'jenis' => 'presensi', 'nama' => 'Rekap Presensi Pertemuan 1–8 (Basis Data A)', 'format' => 'pdf', 'rentang' => 'full']);
        LaporanArsip::create(['user_id' => $asisten['ahmad']->id, 'kelas_id' => $bdA->id, 'jenis' => 'nilai', 'nama' => 'Rekap Nilai Tugas Modul 1–3', 'format' => 'xlsx', 'rentang' => 'full']);
    }

    private function kumpul(Tugas $tugas, User $m, $submitted, ?float $nilai, ?string $feedback, ?User $penilai): void
    {
        $nama = 'tugas'.$tugas->id.'_'.strtolower(explode(' ', $m->name)[0]).'.pdf';
        $path = 'pengumpulan/'.$tugas->id.'/'.$nama;
        Storage::disk('local')->put($path, "%PDF-1.4\n% Berkas contoh data awal (seeder)\n%%EOF\n");
        Pengumpulan::create([
            'tugas_id' => $tugas->id, 'user_id' => $m->id, 'file_path' => $path, 'file_name' => $nama, 'submitted_at' => $submitted,
            'nilai' => $nilai, 'feedback' => $feedback, 'dinilai_at' => $nilai !== null ? $submitted->copy()->addDay() : null, 'penilai_id' => $penilai?->id,
        ]);
    }
}
