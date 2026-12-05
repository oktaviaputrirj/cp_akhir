<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPraktikum;
use App\Models\Pertemuan;
use App\Models\Tugas;
use App\Models\User;
use Database\Seeders\DefaultAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrasiDanPendaftaranKelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_alur_lengkap_registrasi_mahasiswa_hingga_akses_aktivitas_praktikum(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->seed(DefaultAccountsSeeder::class);

        $laboran = User::where('email', 'demo.laboran@lab.test')->firstOrFail();
        $dosen = User::where('email', 'demo.dosen@lab.test')->firstOrFail();

        // Laboran membuat mata praktikum, kelas, dan menugaskan 2 asisten
        $mp = MataPraktikum::create(['kode' => 'SI-101', 'nama' => 'Algoritma Pemrograman']);
        $kelas = Kelas::create([
            'mata_praktikum_id' => $mp->id,
            'nama' => 'A',
            'dosen_id' => $dosen->id,
            'hari' => 1,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'ruang' => 'Lab Teknologi Informasi',
            'semester' => 'Ganjil 2026',
        ]);

        $asisten1 = User::factory()->create(['name' => 'Asisten Satu', 'role' => 'asisten', 'status' => 'active', 'identifier' => '220441100001']);
        $asisten2 = User::factory()->create(['name' => 'Asisten Dua', 'role' => 'asisten', 'status' => 'active', 'identifier' => '220441100002']);

        $this->actingAs($laboran)
            ->post(route('laboran.assign.kelas.store'), [
                'asisten_ids' => [$asisten1->id, $asisten2->id],
                'kelas_ids' => [$kelas->id],
            ])
            ->assertSessionHas('success');

        auth()->logout();

        // 1. Registrasi Mahasiswa mandiri
        $this->post(route('register.attempt'), [
            'account_type' => 'mahasiswa',
            'name' => 'Bima Pratama',
            'identifier' => '240441100777',
            'email' => 'bima@student.trunojoyo.ac.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('login'));

        $mahasiswa = User::where('identifier', '240441100777')->firstOrFail();
        $this->assertSame('mahasiswa', $mahasiswa->role);
        $this->assertTrue($mahasiswa->isAktif());
        $this->assertSame(0, $mahasiswa->kelasDiikuti()->count());

        // 2. Login Mahasiswa -> belum punya kelas -> tampil informasi belum terdaftar
        $this->post(route('login.attempt'), [
            'email' => 'bima@student.trunojoyo.ac.id',
            'password' => 'password123',
        ])->assertRedirect(route('mahasiswa.beranda'));

        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.beranda'))
            ->assertOk()
            ->assertSee('Anda belum terdaftar pada kelas praktikum.');

        // 3. Asisten memasukkan NIM mahasiswa ke kelas
        // Jika NIM belum ada -> error
        $this->actingAs($asisten1)
            ->post(route('asisten.praktikan.simpan'), [
                'nim' => '240441100888',
                'kelas' => $kelas->id,
            ])
            ->assertSessionHasErrors('nim');

        // Jika NIM ditemukan -> mahasiswa terhubung ke kelas
        $this->actingAs($asisten1)
            ->post(route('asisten.praktikan.simpan'), [
                'nim' => '240441100777',
                'kelas' => $kelas->id,
            ])
            ->assertRedirect(route('asisten.kelola-data', ['kelas' => $kelas->id]))
            ->assertSessionHas('success');

        // Cegah duplikat di kelas yang sama
        $this->actingAs($asisten2)
            ->post(route('asisten.praktikan.simpan'), [
                'nim' => '240441100777',
                'kelas' => $kelas->id,
            ])
            ->assertSessionHasErrors('nim');

        // Kedua asisten pada kelas yang sama dapat melihat daftar mahasiswa tersebut
        $this->actingAs($asisten2)
            ->get(route('asisten.kelola-data', ['kelas' => $kelas->id]))
            ->assertOk()
            ->assertSee('Bima Pratama')
            ->assertSee('240441100777');

        // 4. Aktivitas praktikum dibuat Asisten (pertemuan + token + tugas)
        $pertemuan = Pertemuan::create([
            'kelas_id' => $kelas->id,
            'nomor' => 1,
            'tanggal' => now()->toDateString(),
            'materi' => 'Pengenalan Variabel',
        ]);
        $this->actingAs($asisten1)
            ->post(route('asisten.presensi.token'), ['pertemuan_id' => $pertemuan->id])
            ->assertSessionHas('success');
        $token = $pertemuan->fresh()->token;

        $tugas = Tugas::create([
            'kelas_id' => $kelas->id,
            'judul' => 'Tugas Pertemuan 1',
            'deskripsi' => 'Kerjakan latihan 1',
            'deadline' => now()->addDays(3),
            'max_size_mb' => 5,
            'allowed_formats' => ['pdf'],
            'created_by' => $asisten1->id,
        ]);

        // 5. Kelas & seluruh asisten muncul di akun Mahasiswa, aktivitas praktikum dapat diakses
        $expectedAsistens = 'Asisten Dua, Asisten Satu';
        $this->actingAs($mahasiswa)->get(route('mahasiswa.beranda'))
            ->assertOk()
            ->assertDontSee('Anda belum terdaftar pada kelas praktikum.')
            ->assertSee('Algoritma Pemrograman')
            ->assertSee($expectedAsistens);

        $this->actingAs($mahasiswa)->get(route('mahasiswa.jadwal'))
            ->assertOk()
            ->assertSee('Algoritma Pemrograman')
            ->assertSee($expectedAsistens);

        $this->actingAs($mahasiswa)->get(route('mahasiswa.presensi'))
            ->assertOk()
            ->assertSee($expectedAsistens);

        // Mahasiswa check-in presensi
        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.presensi.checkin'), ['token' => $token])
            ->assertSessionHas('success');

        // Mahasiswa upload tugas & asisten bisa mengunduh + menilai
        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.tugas.simpan', $tugas), [
                'file' => UploadedFile::fake()->create('jawaban.pdf', 100, 'application/pdf'),
                'pernyataan' => 1,
            ])
            ->assertRedirect(route('mahasiswa.tugas'));

        $pengumpulan = \App\Models\Pengumpulan::where('tugas_id', $tugas->id)->where('user_id', $mahasiswa->id)->firstOrFail();
        $this->actingAs($asisten2)
            ->get(route('asisten.penilaian.berkas', $pengumpulan))
            ->assertOk();

        $this->actingAs($asisten2)
            ->post(route('asisten.penilaian.simpan'), [
                'kelas' => $kelas->id,
                'komponen' => "tugas:{$tugas->id}",
                'nilai' => [$mahasiswa->id => 95],
                'feedback' => [$mahasiswa->id => 'Sangat baik'],
            ])
            ->assertSessionHas('success');

        $this->actingAs($mahasiswa)->get(route('mahasiswa.nilai'))
            ->assertOk()
            ->assertSee($expectedAsistens)
            ->assertSee('Sangat baik');

        $this->actingAs($mahasiswa)->get(route('mahasiswa.evaluasi'))
            ->assertOk()
            ->assertSee($expectedAsistens);

        // 6. Menghapus mahasiswa dari kelas tidak menghapus akun mahasiswa
        $this->actingAs($asisten1)
            ->delete(route('asisten.praktikan.hapus', $mahasiswa), ['kelas' => $kelas->id])
            ->assertSessionHas('success');

        $this->assertFalse($kelas->mahasiswa()->where('users.id', $mahasiswa->id)->exists());
        $this->assertNotNull(User::find($mahasiswa->id));
    }
}
