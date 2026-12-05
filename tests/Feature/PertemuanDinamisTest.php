<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPraktikum;
use App\Models\Modul;
use App\Models\Pertemuan;
use App\Models\Tugas;
use App\Models\User;
use Database\Seeders\DefaultAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PertemuanDinamisTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemisahan_pertemuan_modul_dan_tugas_berjalan_mandiri_dan_terintegrasi(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->seed(DefaultAccountsSeeder::class);

        $laboran = User::where('email', 'demo.laboran@lab.test')->firstOrFail();
        $dosen = User::where('email', 'demo.dosen@lab.test')->firstOrFail();
        $asisten = User::factory()->create(['role' => 'asisten', 'status' => 'active', 'identifier' => '220441100010']);
        $mhsKelas = User::factory()->create(['role' => 'mahasiswa', 'status' => 'active', 'identifier' => '240441100010']);
        $mhsLain = User::factory()->create(['role' => 'mahasiswa', 'status' => 'active', 'identifier' => '240441100011']);

        $mp = MataPraktikum::create(['kode' => 'SI-202', 'nama' => 'Struktur Data']);
        $this->actingAs($laboran)->post(route('laboran.praktikum.store'), [
            'mata_praktikum_id' => $mp->id,
            'nama' => 'A',
            'semester' => 'Ganjil 2026',
            'hari' => 2,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'ruang' => 'Lab Teknologi Informasi',
            'dosen_id' => $dosen->id,
            'asisten_id' => $asisten->id,
        ])->assertRedirect(route('laboran.praktikum.index'));

        $kelas = Kelas::where('mata_praktikum_id', $mp->id)->where('nama', 'A')->firstOrFail();
        $kelas->mahasiswa()->attach($mhsKelas->id);

        // 1. MODUL: Dapat dibuat & dipublikasikan kapan saja tanpa membuat pertemuan terlebih dahulu
        $this->assertSame(0, $kelas->pertemuan()->count());

        $this->actingAs($asisten)->post(route('asisten.modul.store'), [
            'kelas_id' => $kelas->id,
            'judul' => 'Modul 1: Pengenalan Linked List',
            'deskripsi' => 'Materi dasar linked list.',
            'publikasi' => 'langsung',
            'files' => [UploadedFile::fake()->create('modul-1.pdf', 120, 'application/pdf')],
        ])->assertRedirect(route('asisten.modul', ['kelas' => $kelas->id]));

        // Modul terjadwal (misal besok — tidak wajib H-3)
        $this->actingAs($asisten)->post(route('asisten.modul.store'), [
            'kelas_id' => $kelas->id,
            'judul' => 'Modul 2: Stack (Terjadwal)',
            'publikasi' => 'terjadwal',
            'published_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('asisten.modul', ['kelas' => $kelas->id]));

        $modul1 = Modul::where('kelas_id', $kelas->id)->where('nomor', 1)->firstOrFail();
        $modul2 = Modul::where('kelas_id', $kelas->id)->where('nomor', 2)->firstOrFail();
        $this->assertNotNull($modul2->published_at);
        $this->assertFalse($modul2->isPublished());

        // Asisten melihat kedua modul (termasuk yang terjadwal)
        $this->actingAs($asisten)->get(route('asisten.modul', ['kelas' => $kelas->id]))
            ->assertOk()
            ->assertSee('Modul 1: Pengenalan Linked List')
            ->assertSee('Modul 2: Stack (Terjadwal)');

        // Mahasiswa melihat Modul 1 (dipublikasikan) dan belum melihat Modul 2 (terjadwal)
        $this->actingAs($mhsKelas)->get(route('mahasiswa.modul', ['kelas' => $kelas->id]))
            ->assertOk()
            ->assertSee('Modul 1: Pengenalan Linked List')
            ->assertSee('modul-1.pdf')
            ->assertSee('Lihat')
            ->assertSee('Download')
            ->assertDontSee('Modul 2: Stack (Terjadwal)');

        $this->actingAs($mhsKelas)->get(route('mahasiswa.modul.berkas', $modul1))->assertOk();
        $this->actingAs($mhsLain)->get(route('mahasiswa.modul.berkas', $modul1))->assertForbidden();

        // Edit & hapus modul
        $this->actingAs($asisten)->put(route('asisten.modul.update', $modul1), [
            'kelas_id' => $kelas->id,
            'nomor' => 1,
            'judul' => 'Modul 1: Linked List Lanjutan',
            'publikasi' => 'langsung',
        ])->assertRedirect(route('asisten.modul', ['kelas' => $kelas->id]));
        $this->assertSame('Modul 1: Linked List Lanjutan', $modul1->fresh()->judul);

        // 2. TUGAS: Dapat dibuat kapan saja tanpa harus membuat pertemuan
        $this->actingAs($asisten)->post(route('asisten.tugas.simpan'), [
            'kelas' => $kelas->id,
            'modul' => $modul1->id,
            'judul' => 'Tugas Linked List',
            'deadline' => now()->addDays(5)->format('Y-m-d H:i'),
            'max_size' => 10,
            'format' => ['pdf'],
            'deskripsi' => 'Kerjakan latihan linked list.',
        ])->assertRedirect(route('asisten.tugas', ['kelas' => $kelas->id]));

        $tugas = Tugas::where('kelas_id', $kelas->id)->firstOrFail();

        $this->actingAs($mhsKelas)->post(route('mahasiswa.tugas.simpan', $tugas), [
            'file' => UploadedFile::fake()->create('jawaban.pdf', 100, 'application/pdf'),
            'pernyataan' => 1,
        ])->assertRedirect(route('mahasiswa.tugas'));

        $this->actingAs($asisten)->post(route('asisten.penilaian.simpan'), [
            'kelas' => $kelas->id,
            'komponen' => "tugas:{$tugas->id}",
            'nilai' => [$mhsKelas->id => 92],
            'feedback' => [$mhsKelas->id => 'Mantap'],
        ])->assertSessionHas('success');

        $this->actingAs($mhsKelas)->get(route('mahasiswa.tugas'))
            ->assertOk()
            ->assertSee('92')
            ->assertSee('Mantap');

        // 3. PERTEMUAN & PRESENSI: Terpisah, hanya nomor, tanggal, keterangan, dan sesi presensi
        $this->actingAs($asisten)->post(route('asisten.pertemuan.store'), [
            'kelas_id' => $kelas->id,
            'tanggal' => now()->toDateString(),
            'materi' => 'Pertemuan perdana di Lab TI',
        ])->assertSessionHas('success');

        $p1 = Pertemuan::where('kelas_id', $kelas->id)->where('nomor', 1)->firstOrFail();

        // Buka & tutup presensi pada pertemuan
        $this->actingAs($asisten)->post(route('asisten.presensi.token'), ['pertemuan_id' => $p1->id])
            ->assertSessionHas('success');
        $token = $p1->fresh()->token;

        $this->actingAs($mhsLain)->post(route('mahasiswa.presensi.checkin'), ['token' => $token])
            ->assertSessionHas('error');

        $this->actingAs($mhsKelas)->post(route('mahasiswa.presensi.checkin'), ['token' => $token])
            ->assertSessionHas('success');

        $this->actingAs($asisten)->post(route('asisten.presensi.token'), ['pertemuan_id' => $p1->id, 'tutup' => 1])
            ->assertSessionHas('success');
        $this->assertFalse($p1->fresh()->tokenAktif());

        $this->assertDatabaseHas('presensi', [
            'pertemuan_id' => $p1->id,
            'user_id' => $mhsKelas->id,
            'status' => 'hadir',
        ]);

        // Hapus modul 2
        $this->actingAs($asisten)->delete(route('asisten.modul.destroy', $modul2))
            ->assertRedirect(route('asisten.modul', ['kelas' => $kelas->id]));
        $this->assertDatabaseMissing('modul', ['id' => $modul2->id]);
    }

    public function test_batas_maksimal_12_pertemuan_per_kelas(): void
    {
        $this->seed(DefaultAccountsSeeder::class);
        $dosen = User::where('email', 'demo.dosen@lab.test')->firstOrFail();
        $asisten = User::factory()->create(['role' => 'asisten', 'status' => 'active', 'identifier' => '220441100020']);

        $mp = MataPraktikum::create(['kode' => 'SI-205', 'nama' => 'Pemrograman Lanjut']);
        $kelas = Kelas::create([
            'mata_praktikum_id' => $mp->id,
            'nama' => 'A',
            'dosen_id' => $dosen->id,
            'asisten_id' => $asisten->id,
            'hari' => 1,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
            'ruang' => 'Lab Teknologi Informasi',
            'semester' => 'Ganjil 2026',
        ]);
        $kelas->asistens()->attach($asisten->id);

        for ($i = 1; $i <= Pertemuan::MAX_PER_KELAS; $i++) {
            $this->actingAs($asisten)->post(route('asisten.pertemuan.store'), [
                'kelas_id' => $kelas->id,
                'tanggal' => now()->addDays($i)->toDateString(),
                'materi' => "Keterangan pertemuan {$i}",
            ])->assertSessionHas('success');
        }

        $this->assertSame(12, $kelas->pertemuan()->count());

        $this->actingAs($asisten)->post(route('asisten.pertemuan.store'), [
            'kelas_id' => $kelas->id,
            'tanggal' => now()->addDays(15)->toDateString(),
            'materi' => 'Pertemuan 13',
        ])->assertSessionHas('error');

        $this->assertSame(12, $kelas->pertemuan()->count());
    }
}
