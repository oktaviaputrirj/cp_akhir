<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\NilaiKomponen;
use App\Models\Pengumpulan;
use App\Models\Pertemuan;
use App\Models\Presensi;
use App\Models\Tugas;
use App\Models\User;
use App\Support\Xlsx;
use Illuminate\Http\UploadedFile;
use Tests\LabTestCase;

class AsistenTest extends LabTestCase
{
    private function kelas(string $nama, string $mp = 'Basis Data'): Kelas { return Kelas::whereHas('mataPraktikum', fn ($q) => $q->where('nama', $mp))->where('nama', $nama)->firstOrFail(); }

    public function test_asisten_membuat_token_dan_praktikan_bisa_checkin(): void
    {
        $p = Pertemuan::where('kelas_id', $this->kelas('A')->id)->where('nomor', 9)->first();
        $this->actingAs($this->ahmad())->post('/asisten/presensi/token', ['pertemuan_id' => $p->id])->assertSessionHas('success');
        $kode = $p->fresh()->token;
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $kode);
        $this->actingAs($this->nadia())->post('/mahasiswa/presensi/checkin', ['token' => $kode])->assertSessionHas('success');
    }

    public function test_asisten_tidak_bisa_membuat_token_untuk_kelas_asisten_lain(): void
    {
        $p = Pertemuan::where('kelas_id', Kelas::whereHas('mataPraktikum', fn ($q) => $q->where('nama', 'Pemrograman Web'))->first()->id)->first();
        $this->actingAs($this->ahmad())->post('/asisten/presensi/token', ['pertemuan_id' => $p->id])->assertForbidden();
    }

    public function test_simpan_presensi_manual(): void
    {
        $k = $this->kelas('A'); $p = Pertemuan::where('kelas_id', $k->id)->where('nomor', 9)->first(); $m = $this->user('240441100102');
        $this->actingAs($this->ahmad())->post('/asisten/presensi', ['pertemuan_id' => $p->id, 'status' => [$m->id => 'izin'], 'catatan' => [$m->id => 'Lomba']])->assertSessionHas('success');
        $this->assertDatabaseHas('presensi', ['pertemuan_id' => $p->id, 'user_id' => $m->id, 'status' => 'izin', 'catatan' => 'Lomba']);
        $this->actingAs($this->ahmad())->post('/asisten/presensi', ['pertemuan_id' => $p->id, 'status' => [$m->id => 'bolos']])->assertSessionHasErrors('status.*');
    }

    public function test_asisten_menilai_tugas_dan_nilai_terlihat_oleh_praktikan(): void
    {
        $k = $this->kelas('A'); $m = $this->user('240441100102');
        $t = Tugas::where('judul', 'like', 'Normalisasi%')->first();
        $this->actingAs($this->ahmad())->post('/asisten/penilaian', ['kelas' => $k->id, 'komponen' => "tugas:{$t->id}", 'nilai' => [$m->id => 91.5], 'feedback' => [$m->id => 'Bagus']])->assertSessionHas('success');
        $p = Pengumpulan::where('tugas_id', $t->id)->where('user_id', $m->id)->first();
        $this->assertEquals(91.5, $p->nilai);
        $this->assertSame($this->ahmad()->id, $p->penilai_id);
        $this->actingAs($m)->get('/mahasiswa/tugas')->assertOk()->assertSee('92')->assertSee('Bagus');
    }

    public function test_nilai_di_luar_rentang_ditolak(): void
    {
        $k = $this->kelas('A'); $m = $this->user('240441100102'); $t = Tugas::where('judul', 'like', 'Normalisasi%')->first();
        $this->actingAs($this->ahmad())->post('/asisten/penilaian', ['kelas' => $k->id, 'komponen' => "tugas:{$t->id}", 'nilai' => [$m->id => 150]])->assertSessionHasErrors('nilai.*');
        $this->actingAs($this->ahmad())->post('/asisten/penilaian', ['kelas' => $k->id, 'komponen' => "tugas:{$t->id}", 'nilai' => [$m->id => 'abc']])->assertSessionHasErrors('nilai.*');
    }

    public function test_penilaian_komponen_manual_mempengaruhi_nilai_akhir(): void
    {
        $k = $this->kelas('A'); $m = $this->nadia();
        $this->actingAs($this->ahmad())->post('/asisten/penilaian', ['kelas' => $k->id, 'komponen' => 'ujian', 'nilai' => [$m->id => 100]]);
        $this->assertEquals(100, NilaiKomponen::where(['kelas_id' => $k->id, 'user_id' => $m->id, 'komponen' => 'ujian'])->first()->nilai);
        $this->actingAs($m)->get('/mahasiswa/nilai')->assertSee('88,40'); // 83,4 + (100-75)*20%
    }

    public function test_asisten_tidak_bisa_menilai_kelas_lain(): void
    {
        $kelasLain = Kelas::whereHas('mataPraktikum', fn ($q) => $q->where('nama', 'Pemrograman Web'))->first();
        $this->actingAs($this->ahmad())->get('/asisten/penilaian?kelas='.$kelasLain->id)->assertForbidden();
        $this->actingAs($this->ahmad())->post('/asisten/penilaian', ['kelas' => $kelasLain->id, 'komponen' => 'ujian', 'nilai' => [1 => 80]])->assertForbidden();
    }

    public function test_menambah_praktikan_berdasarkan_nim_mahasiswa_terdaftar(): void
    {
        $k = $this->kelas('A');
        $mhs = User::factory()->create([
            'name' => 'Mahasiswa Terdaftar',
            'email' => 'terdaftar@student.trunojoyo.ac.id',
            'password' => 'rahasia123',
            'role' => 'mahasiswa',
            'identifier' => '240441100301',
            'status' => 'active',
        ]);

        // Asisten cukup memasukkan NIM + kelas (tanpa email/nama/dll)
        $this->actingAs($this->ahmad())
            ->post('/asisten/praktikan', ['nim' => '240441100301', 'kelas' => $k->id])
            ->assertRedirect(route('asisten.kelola-data', ['kelas' => $k->id]))
            ->assertSessionHas('success');

        $this->assertTrue($k->mahasiswa()->where('users.id', $mhs->id)->exists());

        // Mencegah pendaftaran duplikat di kelas yang sama
        $this->actingAs($this->ahmad())
            ->post('/asisten/praktikan', ['nim' => '240441100301', 'kelas' => $k->id])
            ->assertSessionHasErrors('nim');

        // NIM yang belum registrasi ditolak dan tidak membuat akun baru
        $this->actingAs($this->ahmad())
            ->post('/asisten/praktikan', ['nim' => '240441100999', 'kelas' => $k->id])
            ->assertSessionHasErrors('nim');
        $this->assertNull(User::where('identifier', '240441100999')->first());
    }

    public function test_validasi_praktikan_dan_batas_kelas(): void
    {
        $this->actingAs($this->ahmad())->post('/asisten/praktikan', ['nim' => '', 'kelas' => Kelas::where('nama', 'B')->first()->id + 100])->assertSessionHasErrors(['nim', 'kelas']);
        $this->actingAs($this->ahmad())->post('/asisten/praktikan', ['nim' => '240441100302', 'kelas' => Kelas::whereHas('mataPraktikum', fn ($q) => $q->where('nama', 'Jaringan Komputer'))->first()->id])->assertSessionHasErrors('kelas');
    }

    public function test_mengeluarkan_praktikan_tidak_menghapus_akun_dan_nilai(): void
    {
        $k = $this->kelas('A'); $m = $this->user('240441100108');
        $this->actingAs($this->ahmad())->delete("/asisten/praktikan/{$m->id}", ['kelas' => $k->id])->assertSessionHas('success');
        $this->assertFalse($k->mahasiswa()->where('users.id', $m->id)->exists());
        $this->assertNotNull(User::find($m->id));
        $this->assertGreaterThan(0, NilaiKomponen::where('user_id', $m->id)->count());
    }

    public function test_tidak_bisa_mengubah_praktikan_milik_asisten_lain(): void
    {
        $rizal = $this->user('240441100111');
        $asistenLain = $this->user('210441100015');
        $this->actingAs($asistenLain)->get("/asisten/praktikan/{$rizal->id}/edit")->assertForbidden();
    }

    public function test_import_csv_praktikan(): void
    {
        $k = $this->kelas('A');
        $csv = UploadedFile::fake()->createWithContent('praktikan.csv', "NIM,Nama,Email,WhatsApp,Angkatan\n240441100401,Import Satu,,0812340001,2024\n240441100402,Import Dua,,0812340002,2024\n");
        $this->actingAs($this->ahmad())->post('/asisten/praktikan/import', ['berkas' => $csv, 'kelas' => $k->id])->assertSessionHas('success');
        $this->assertSame(2, $k->mahasiswa()->whereIn('identifier', ['240441100401', '240441100402'])->count());
    }

    public function test_membuat_tugas_dan_validasi_tenggat(): void
    {
        $k = $this->kelas('A'); $modul = $k->mataPraktikum->modul()->where('nomor', 4)->first();
        $base = ['kelas' => $k->id, 'modul' => $modul->id, 'judul' => 'Latihan Join', 'max_size' => 10, 'format' => ['pdf'], 'deskripsi' => 'Kerjakan'];
        $this->actingAs($this->ahmad())->post('/asisten/tugas', $base + ['deadline' => now()->addDays(5)->format('Y-m-d\TH:i')])->assertRedirect();
        $this->assertDatabaseHas('tugas', ['judul' => 'Latihan Join', 'kelas_id' => $k->id]);
        $this->actingAs($this->ahmad())->post('/asisten/tugas', $base + ['deadline' => '2020-01-01T10:00'])->assertSessionHasErrors('deadline');
        $this->actingAs($this->ahmad())->post('/asisten/tugas', array_merge($base, ['deadline' => now()->addDay()->format('Y-m-d\TH:i'), 'format' => []]))->assertSessionHasErrors('format');
    }

    public function test_ekspor_nilai_xlsx_dan_rekap(): void
    {
        $k = $this->kelas('A');
        $res = $this->actingAs($this->ahmad())->get("/asisten/penilaian/export?kelas={$k->id}&komponen=kuis")->assertOk();
        $this->assertStringContainsString('spreadsheetml', $res->headers->get('Content-Type'));
        $tmp = tempnam(sys_get_temp_dir(), 'x'); file_put_contents($tmp, $res->getContent());
        $rows = Xlsx::read($tmp);
        $this->assertSame(['NIM', 'Nama', 'Nilai', 'Feedback'], array_slice($rows[0], 0, 4));
        $this->assertCount(9, $rows);

        foreach (['presensi', 'nilai', 'evaluasi', 'audit'] as $jenis) {
            $this->actingAs($this->ahmad())->get("/asisten/rekap/hasil?type=$jenis&kelas={$k->id}&session=full&format=pdf")->assertOk();
            $this->actingAs($this->ahmad())->get("/asisten/rekap/unduh?type=$jenis&kelas={$k->id}&format=csv")->assertOk();
        }
        $this->assertDatabaseHas('laporan_arsip', ['jenis' => 'presensi', 'kelas_id' => $k->id]);
    }

    public function test_dashboard_dan_monitoring_menghitung_data_nyata(): void
    {
        $k = $this->kelas('A');
        $this->actingAs($this->ahmad())->get('/asisten/dashboard')->assertOk()->assertSee('Berkas Menunggu Koreksi');
        $this->actingAs($this->ahmad())->get("/asisten/monitoring?kelas={$k->id}")->assertOk()->assertSee('Dimas Arya Putra');
    }
}
