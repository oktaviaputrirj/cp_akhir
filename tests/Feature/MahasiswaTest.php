<?php

namespace Tests\Feature;

use App\Models\Evaluasi;
use App\Models\Kendala;
use App\Models\Kelas;
use App\Models\Pengumpulan;
use App\Models\Pertemuan;
use App\Models\Presensi;
use App\Models\Tugas;
use Illuminate\Http\UploadedFile;
use Tests\LabTestCase;

class MahasiswaTest extends LabTestCase
{
    private function bdA(): Kelas { return Kelas::whereHas('mataPraktikum', fn ($q) => $q->where('nama', 'Basis Data'))->where('nama', 'A')->firstOrFail(); }

    private function sesiAktif(string $kode = 'ABC123', int $menit = 30): Pertemuan
    {
        $p = Pertemuan::where('kelas_id', $this->bdA()->id)->where('nomor', 9)->firstOrFail();
        $p->update(['token' => $kode, 'token_expires_at' => now()->addMinutes($menit)]);

        return $p;
    }

    public function test_checkin_dengan_token_valid_mencatat_hadir(): void
    {
        $p = $this->sesiAktif();
        $this->actingAs($this->nadia())->post('/mahasiswa/presensi/checkin', ['token' => 'abc123'])->assertSessionHas('success');
        $this->assertDatabaseHas('presensi', ['pertemuan_id' => $p->id, 'user_id' => $this->nadia()->id, 'status' => 'hadir']);
    }

    public function test_checkin_token_salah_atau_kedaluwarsa_ditolak(): void
    {
        $this->sesiAktif('ABC123', -5);
        $this->actingAs($this->nadia())->post('/mahasiswa/presensi/checkin', ['token' => 'ABC123'])->assertSessionHas('error');
        $this->actingAs($this->nadia())->post('/mahasiswa/presensi/checkin', ['token' => 'ZZZZZZ'])->assertSessionHas('error');
        $this->actingAs($this->nadia())->post('/mahasiswa/presensi/checkin', ['token' => 'AB'])->assertSessionHasErrors('token');
        $this->assertSame(0, Presensi::where('user_id', $this->nadia()->id)->where('pertemuan_id', Pertemuan::where('nomor', 9)->first()->id)->count());
    }

    public function test_checkin_ganda_ditolak(): void
    {
        $p = $this->sesiAktif();
        $this->actingAs($this->nadia())->post('/mahasiswa/presensi/checkin', ['token' => 'ABC123']);
        $this->actingAs($this->nadia())->post('/mahasiswa/presensi/checkin', ['token' => 'ABC123'])->assertSessionHas('error');
        $this->assertSame(1, Presensi::where('pertemuan_id', $p->id)->where('user_id', $this->nadia()->id)->count());
    }

    public function test_praktikan_kelas_lain_tidak_bisa_checkin(): void
    {
        $this->sesiAktif();
        $rizal = $this->user('240441100111'); // kelas B
        $this->actingAs($rizal)->post('/mahasiswa/presensi/checkin', ['token' => 'ABC123'])->assertSessionHas('error');
    }

    private function tugasTerbuka(): Tugas { return Tugas::where('judul', 'like', 'Perancangan ERD%')->firstOrFail(); }

    public function test_upload_tugas_valid_tersimpan(): void
    {
        $t = $this->tugasTerbuka();
        $this->actingAs($this->nadia())->post("/mahasiswa/tugas/{$t->id}/kumpul", ['file' => UploadedFile::fake()->create('erd.pdf', 200, 'application/pdf'), 'pernyataan' => 1, 'notes' => 'ok'])->assertRedirect(route('mahasiswa.tugas'));
        $p = Pengumpulan::where('tugas_id', $t->id)->where('user_id', $this->nadia()->id)->firstOrFail();
        \Storage::disk('local')->assertExists($p->file_path);
        $this->assertNull($p->nilai);
    }

    public function test_upload_tugas_format_salah_atau_terlalu_besar_ditolak(): void
    {
        $t = $this->tugasTerbuka();
        $this->actingAs($this->nadia())->post("/mahasiswa/tugas/{$t->id}/kumpul", ['file' => UploadedFile::fake()->create('virus.exe', 10), 'pernyataan' => 1])->assertSessionHasErrors('file');
        $this->actingAs($this->nadia())->post("/mahasiswa/tugas/{$t->id}/kumpul", ['file' => UploadedFile::fake()->create('besar.pdf', 11 * 1024, 'application/pdf'), 'pernyataan' => 1])->assertSessionHasErrors('file');
        $this->actingAs($this->nadia())->post("/mahasiswa/tugas/{$t->id}/kumpul", ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertSessionHasErrors('pernyataan');
        $this->assertSame(0, Pengumpulan::where('tugas_id', $t->id)->where('user_id', $this->nadia()->id)->count());
    }

    public function test_tugas_yang_sudah_dinilai_tidak_bisa_dikumpulkan_ulang(): void
    {
        $dinilai = Pengumpulan::where('user_id', $this->nadia()->id)->whereNotNull('nilai')->firstOrFail();
        $this->actingAs($this->nadia())->post("/mahasiswa/tugas/{$dinilai->tugas_id}/kumpul", ['file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), 'pernyataan' => 1])->assertSessionHas('error');
    }

    public function test_tidak_bisa_mengakses_tugas_kelas_lain(): void
    {
        $tugasB = Tugas::create(['kelas_id' => Kelas::where('nama', 'B')->first()->id, 'judul' => 'T', 'deskripsi' => 'd', 'deadline' => now()->addDay(), 'max_size_mb' => 5, 'allowed_formats' => ['pdf']]);
        $this->actingAs($this->nadia())->get("/mahasiswa/tugas/{$tugasB->id}/kumpul")->assertForbidden();
        $this->actingAs($this->nadia())->post("/mahasiswa/tugas/{$tugasB->id}/kumpul", [])->assertForbidden();
    }

    public function test_pengumpulan_terlambat_ditandai(): void
    {
        $terlambat = Pengumpulan::whereHas('tugas', fn ($q) => $q->where('judul', 'like', 'Laporan Praktikum SQL%'))->firstOrFail();
        $this->assertTrue($terlambat->terlambat());
    }

    public function test_nilai_sementara_dihitung_dari_komponen(): void
    {
        $this->actingAs($this->nadia())->get('/mahasiswa/nilai')->assertOk()->assertSee('83,40')->assertSee('GRADE B+');
    }

    public function test_evaluasi_anonim_dan_tidak_bisa_diisi_dua_kali(): void
    {
        $kelas = Kelas::whereHas('mataPraktikum', fn ($q) => $q->where('nama', 'Pemrograman Web'))->firstOrFail();
        $data = ['kelas' => $kelas->id, 'rating_materi' => 5, 'rating_waktu' => 4, 'rating_asisten' => 5, 'rating_feedback' => 4, 'pengalaman' => 'baik', 'saran' => 'tambah PC'];
        $sebelum = Evaluasi::count();
        $this->actingAs($this->nadia())->post('/mahasiswa/evaluasi', $data)->assertSessionHas('success');
        $this->actingAs($this->nadia())->post('/mahasiswa/evaluasi', $data)->assertSessionHas('error');
        $this->assertSame($sebelum + 1, Evaluasi::count());
        $this->assertFalse(\Schema::hasColumn('evaluasi', 'user_id'), 'Tabel evaluasi tidak boleh menyimpan identitas pengisi.');
        $this->assertDatabaseHas('evaluasi_peserta', ['kelas_id' => $kelas->id, 'user_id' => $this->nadia()->id]);
    }

    public function test_evaluasi_wajib_rating_dan_hanya_kelas_sendiri(): void
    {
        $this->actingAs($this->nadia())->post('/mahasiswa/evaluasi', ['kelas' => Kelas::where('nama', 'B')->first()->id, 'rating_materi' => 9])->assertSessionHasErrors(['rating_materi', 'rating_waktu']);
        $this->actingAs($this->nadia())->post('/mahasiswa/evaluasi', ['kelas' => Kelas::where('nama', 'B')->first()->id, 'rating_materi' => 5, 'rating_waktu' => 5, 'rating_asisten' => 5, 'rating_feedback' => 5])->assertForbidden();
    }

    public function test_laporan_kendala_tersimpan_dan_tervalidasi(): void
    {
        $this->actingAs($this->nadia())->post('/mahasiswa/kendala', ['judul' => 'Mouse rusak', 'ruang' => 'Lab Teknologi Informasi', 'kategori' => 'Komputer', 'deskripsi' => 'Klik macet'])->assertRedirect(route('mahasiswa.kendala'));
        $this->assertDatabaseHas('kendala', ['judul' => 'Mouse rusak', 'status' => 'baru', 'user_id' => $this->nadia()->id]);
        $this->actingAs($this->nadia())->post('/mahasiswa/kendala', ['judul' => '', 'ruang' => 'Lab 99', 'kategori' => 'X', 'deskripsi' => ''])->assertSessionHasErrors(['judul', 'ruang', 'kategori', 'deskripsi']);
        $this->actingAs($this->nadia())->post('/mahasiswa/kendala', ['judul' => 'x', 'ruang' => 'Lab Teknologi Informasi', 'kategori' => 'Komputer', 'deskripsi' => 'x', 'foto' => UploadedFile::fake()->create('a.pdf', 10)])->assertSessionHasErrors('foto');
        $this->assertSame(6, Kendala::count());
    }

    public function test_praktikan_tidak_melihat_kelas_lain_di_halaman_presensi(): void
    {
        $this->actingAs($this->nadia())->get('/mahasiswa/presensi?kelas='.Kelas::where('nama', 'B')->first()->id)->assertForbidden();
    }

    public function test_mahasiswa_melihat_semua_asisten_hasil_penugasan_laboran_di_semua_halaman(): void
    {
        $bdA = $this->bdA();
        $gita = \App\Models\User::where('email', 'gita.ayu@student.trunojoyo.ac.id')->firstOrFail();
        $this->sesiAktif('MULTI1', 30);

        // Laboran menugaskan Gita sebagai asisten tambahan di Basis Data Kelas A (bersama Ahmad)
        $this->actingAs($this->laboran())
            ->post(route('laboran.assign.kelas.store'), [
                'asisten_ids' => [$gita->id],
                'kelas_ids' => [$bdA->id],
            ])
            ->assertSessionHas('success');

        $expectedLabel = 'Ahmad Rizky Pratama, Gita Ayu';
        $tugasTerbuka = $this->tugasTerbuka();

        // Beranda
        $this->actingAs($this->nadia())->get(route('mahasiswa.beranda'))
            ->assertOk()
            ->assertSee($expectedLabel);

        // Jadwal
        $this->actingAs($this->nadia())->get(route('mahasiswa.jadwal'))
            ->assertOk()
            ->assertSee($expectedLabel);

        // Presensi
        $this->actingAs($this->nadia())->get(route('mahasiswa.presensi', ['kelas' => $bdA->id]))
            ->assertOk()
            ->assertSee($expectedLabel);

        // Tugas (daftar & kumpul)
        $this->actingAs($this->nadia())->get(route('mahasiswa.tugas'))
            ->assertOk()
            ->assertSee($expectedLabel);
        $this->actingAs($this->nadia())->get(route('mahasiswa.tugas.kumpul', $tugasTerbuka))
            ->assertOk()
            ->assertSee($expectedLabel);

        // Nilai
        $this->actingAs($this->nadia())->get(route('mahasiswa.nilai', ['kelas' => $bdA->id]))
            ->assertOk()
            ->assertSee($expectedLabel);

        // Evaluasi
        $this->actingAs($this->nadia())->get(route('mahasiswa.evaluasi'))
            ->assertOk()
            ->assertSee($expectedLabel);

        // Pembatasan akses tetap terjaga untuk mahasiswa di kelas lain
        $rizal = $this->user('240441100111'); // hanya ikut kelas B
        $this->actingAs($rizal)->get(route('mahasiswa.nilai', ['kelas' => $bdA->id]))->assertForbidden();
        $this->actingAs($rizal)->get(route('mahasiswa.presensi', ['kelas' => $bdA->id]))->assertForbidden();
    }
}
