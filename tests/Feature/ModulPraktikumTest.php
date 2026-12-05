<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\MataPraktikum;
use App\Models\Modul;
use App\Models\User;
use Database\Seeders\DefaultAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModulPraktikumTest extends TestCase
{
    use RefreshDatabase;

    public function test_asisten_unggah_banyak_file_dan_mahasiswa_preview_serta_download(): void
    {
        Storage::fake('local');
        $this->seed(DefaultAccountsSeeder::class);

        $dosen = User::where('email', 'demo.dosen@lab.test')->firstOrFail();
        $asisten = User::factory()->create(['role' => 'asisten', 'status' => 'active', 'identifier' => '220441100080']);
        $mhsA = User::factory()->create(['role' => 'mahasiswa', 'status' => 'active', 'identifier' => '240441100081']);
        $mhsLain = User::factory()->create(['role' => 'mahasiswa', 'status' => 'active', 'identifier' => '240441100082']);

        $mp = MataPraktikum::create(['kode' => 'SI-301', 'nama' => 'Basis Data Lanjut']);
        $kelasA = Kelas::create([
            'mata_praktikum_id' => $mp->id, 'nama' => 'A', 'dosen_id' => $dosen->id, 'asisten_id' => $asisten->id,
            'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'ruang' => 'Lab Teknologi Informasi', 'semester' => 'Ganjil 2026',
        ]);
        $kelasA->asistens()->attach($asisten->id);
        $kelasA->mahasiswa()->attach($mhsA->id);

        // 1. Asisten membuat modul 1 dengan 3 file berbeda sekaligus (PDF, gambar, ZIP)
        $this->actingAs($asisten)->post(route('asisten.modul.store'), [
            'kelas_id' => $kelasA->id,
            'judul' => 'Modul Lama: Normalisasi',
            'deskripsi' => 'Penjelasan 1NF sampai BCNF.',
            'publikasi' => 'terjadwal',
            'published_at' => now()->subDay()->format('Y-m-d H:i:s'),
            'files' => [
                UploadedFile::fake()->create('materi.pdf', 120, 'application/pdf'),
                UploadedFile::fake()->image('erd.png', 200, 200),
                UploadedFile::fake()->create('contoh.zip', 80, 'application/zip'),
            ],
        ])->assertRedirect(route('asisten.modul', ['kelas' => $kelasA->id]));

        // 2. Asisten membuat modul 2 (lebih baru)
        $this->actingAs($asisten)->post(route('asisten.modul.store'), [
            'kelas_id' => $kelasA->id,
            'judul' => 'Modul Terbaru: Stored Procedure',
            'deskripsi' => 'Trigger dan stored procedure.',
            'publikasi' => 'langsung',
        ])->assertRedirect(route('asisten.modul', ['kelas' => $kelasA->id]));

        // 3. Asisten membuat modul 3 (terjadwal masa depan — tidak boleh terlihat oleh mahasiswa)
        $this->actingAs($asisten)->post(route('asisten.modul.store'), [
            'kelas_id' => $kelasA->id,
            'judul' => 'Modul Masa Depan: Indexing',
            'publikasi' => 'terjadwal',
            'published_at' => now()->addHours(6)->format('Y-m-d H:i:s'),
        ])->assertRedirect(route('asisten.modul', ['kelas' => $kelasA->id]));

        $modul1 = Modul::with('lampiran')->where('kelas_id', $kelasA->id)->where('judul', 'Modul Lama: Normalisasi')->firstOrFail();
        $modul3 = Modul::where('kelas_id', $kelasA->id)->where('judul', 'Modul Masa Depan: Indexing')->firstOrFail();

        $this->assertSame(3, $modul1->lampiran->count());
        $pdf = $modul1->lampiran->firstWhere('file_name', 'materi.pdf');
        $img = $modul1->lampiran->firstWhere('file_name', 'erd.png');
        $zip = $modul1->lampiran->firstWhere('file_name', 'contoh.zip');

        // Konsumsi flash asisten terlebih dahulu
        $this->actingAs($asisten)->get(route('asisten.modul', ['kelas' => $kelasA->id]))->assertOk();

        // 4. Mahasiswa melihat modul terbaru di atas, modul terjadwal tidak tampil, seluruh lampiran & tombol Lihat/Download muncul
        $res = $this->actingAs($mhsA)->get(route('mahasiswa.modul', ['kelas' => $kelasA->id]));
        $res->assertOk()
            ->assertSeeInOrder(['Modul Terbaru: Stored Procedure', 'Modul Lama: Normalisasi'])
            ->assertDontSee('Modul Masa Depan: Indexing')
            ->assertSee('materi.pdf')
            ->assertSee('erd.png')
            ->assertSee('contoh.zip')
            ->assertSee('Lihat')
            ->assertSee('Download');

        // 5. Preview PDF & Gambar berhasil (200), ZIP ditolak untuk preview (404) tapi bisa di-download (200)
        $this->actingAs($mhsA)->get(route('mahasiswa.modul.lampiran.preview', $pdf))->assertOk();
        $this->actingAs($mhsA)->get(route('mahasiswa.modul.lampiran.preview', $img))->assertOk();
        $this->actingAs($mhsA)->get(route('mahasiswa.modul.lampiran.preview', $zip))->assertNotFound();

        $this->actingAs($mhsA)->get(route('mahasiswa.modul.lampiran.download', $pdf))->assertOk();
        $this->actingAs($mhsA)->get(route('mahasiswa.modul.lampiran.download', $zip))->assertOk();

        // 6. Mahasiswa kelas lain dilarang akses
        $this->actingAs($mhsLain)->get(route('mahasiswa.modul.lampiran.preview', $pdf))->assertForbidden();
        $this->actingAs($mhsLain)->get(route('mahasiswa.modul.lampiran.download', $zip))->assertForbidden();

        // 7. Edit modul: hapus 1 lampiran & tambah 1 lampiran baru
        $this->actingAs($asisten)->put(route('asisten.modul.update', $modul1), [
            'kelas_id' => $kelasA->id,
            'nomor' => 1,
            'judul' => 'Modul Lama: Normalisasi (Revisi)',
            'publikasi' => 'langsung',
            'hapus_lampiran' => [$zip->id],
            'files' => [UploadedFile::fake()->create('latihan.docx', 50)],
        ])->assertRedirect(route('asisten.modul', ['kelas' => $kelasA->id]));

        $modul1->refresh();
        $this->assertSame('Modul Lama: Normalisasi (Revisi)', $modul1->judul);
        $this->assertSame(3, $modul1->lampiran()->count());
        $this->assertDatabaseMissing('modul_lampiran', ['id' => $zip->id]);

        // 8. Hapus modul beserta lampirannya
        $this->actingAs($asisten)->delete(route('asisten.modul.destroy', $modul1))
            ->assertRedirect(route('asisten.modul', ['kelas' => $kelasA->id]));
        $this->assertDatabaseMissing('modul', ['id' => $modul1->id]);
        $this->assertDatabaseMissing('modul_lampiran', ['id' => $pdf->id]);
        $this->assertNotNull($modul3->fresh());
    }

    public function test_asisten_dapat_menjadwalkan_publikasi_tugas(): void
    {
        $this->seed(DefaultAccountsSeeder::class);

        $dosen = User::where('email', 'demo.dosen@lab.test')->firstOrFail();
        $asisten = User::factory()->create(['role' => 'asisten', 'status' => 'active', 'identifier' => '220441100090']);
        $mhs = User::factory()->create(['role' => 'mahasiswa', 'status' => 'active', 'identifier' => '240441100091']);

        $mp = MataPraktikum::create(['kode' => 'SI-309', 'nama' => 'Keamanan Informasi']);
        $kelas = Kelas::create([
            'mata_praktikum_id' => $mp->id, 'nama' => 'A', 'dosen_id' => $dosen->id, 'asisten_id' => $asisten->id,
            'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'ruang' => 'Lab Teknologi Informasi', 'semester' => 'Ganjil 2026',
        ]);
        $kelas->asistens()->attach($asisten->id);
        $kelas->mahasiswa()->attach($mhs->id);

        // Waktu publikasi melewati deadline ditolak
        $this->actingAs($asisten)->post(route('asisten.tugas.simpan'), [
            'kelas' => $kelas->id,
            'judul' => 'Tugas Invalid',
            'deadline' => now()->addDays(2)->format('Y-m-d H:i'),
            'publikasi' => 'terjadwal',
            'published_at' => now()->addDays(5)->format('Y-m-d H:i'),
            'max_size' => 10,
            'format' => ['pdf'],
            'deskripsi' => 'Deskripsi',
        ])->assertSessionHasErrors('published_at');

        // Tugas terjadwal valid
        $this->actingAs($asisten)->post(route('asisten.tugas.simpan'), [
            'kelas' => $kelas->id,
            'judul' => 'Tugas Terjadwal Besok',
            'deadline' => now()->addDays(5)->format('Y-m-d H:i'),
            'publikasi' => 'terjadwal',
            'published_at' => now()->addDay()->format('Y-m-d H:i'),
            'max_size' => 10,
            'format' => ['pdf'],
            'deskripsi' => 'Kerjakan besok.',
        ])->assertRedirect(route('asisten.tugas', ['kelas' => $kelas->id]));

        $tugas = \App\Models\Tugas::where('judul', 'Tugas Terjadwal Besok')->firstOrFail();
        $this->assertFalse($tugas->isPublished());

        // Asisten melihat status Terjadwal
        $this->actingAs($asisten)->get(route('asisten.tugas', ['kelas' => $kelas->id]))
            ->assertOk()
            ->assertSee('Tugas Terjadwal Besok')
            ->assertSee('Terjadwal:');

        // Mahasiswa belum bisa melihat maupun mengakses tugas sebelum waktu publikasi
        $this->actingAs($mhs)->get(route('mahasiswa.tugas'))
            ->assertOk()
            ->assertDontSee('Tugas Terjadwal Besok');
        $this->actingAs($mhs)->get(route('mahasiswa.tugas.kumpul', $tugas))
            ->assertForbidden();
    }
}
