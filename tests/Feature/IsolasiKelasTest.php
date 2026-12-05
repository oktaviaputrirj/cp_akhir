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
use Tests\TestCase;

class IsolasiKelasTest extends TestCase
{
    use RefreshDatabase;

    public function test_pertemuan_presensi_modul_dan_tugas_terisolasi_per_kelas(): void
    {
        $this->seed(DefaultAccountsSeeder::class);
        $dosen = User::where('email', 'demo.dosen@lab.test')->firstOrFail();
        $asisten = User::factory()->create(['role' => 'asisten', 'status' => 'active', 'identifier' => '220441100050']);
        $mhsA = User::factory()->create(['name' => 'Mahasiswa A', 'role' => 'mahasiswa', 'status' => 'active', 'identifier' => '240441100051']);
        $mhsB = User::factory()->create(['name' => 'Mahasiswa B', 'role' => 'mahasiswa', 'status' => 'active', 'identifier' => '240441100052']);

        $mp = MataPraktikum::create(['kode' => 'SI-101', 'nama' => 'Algoritma Pemrograman']);

        $kelasA = Kelas::create([
            'mata_praktikum_id' => $mp->id, 'nama' => 'A', 'dosen_id' => $dosen->id, 'asisten_id' => $asisten->id,
            'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'ruang' => 'Lab Teknologi Informasi', 'semester' => 'Ganjil 2026',
        ]);
        $kelasB = Kelas::create([
            'mata_praktikum_id' => $mp->id, 'nama' => 'B', 'dosen_id' => $dosen->id, 'asisten_id' => $asisten->id,
            'hari' => 2, 'jam_mulai' => '08:00', 'jam_selesai' => '10:00', 'ruang' => 'Lab Teknologi Informasi', 'semester' => 'Ganjil 2026',
        ]);
        $kelasA->asistens()->attach($asisten->id);
        $kelasB->asistens()->attach($asisten->id);
        $kelasA->mahasiswa()->attach($mhsA->id);
        $kelasB->mahasiswa()->attach($mhsB->id);

        // 1. Pertemuan Kelas A tidak masuk ke Kelas B, nomor masing-masing mulai dari 1
        $this->actingAs($asisten)->post(route('asisten.pertemuan.store'), [
            'kelas_id' => $kelasA->id, 'tanggal' => now()->toDateString(), 'materi' => 'Pertemuan Khusus Kelas A',
        ])->assertSessionHas('success');

        $this->actingAs($asisten)->post(route('asisten.pertemuan.store'), [
            'kelas_id' => $kelasB->id, 'tanggal' => now()->toDateString(), 'materi' => 'Pertemuan Khusus Kelas B',
        ])->assertSessionHas('success');

        $pA = Pertemuan::where('kelas_id', $kelasA->id)->firstOrFail();
        $pB = Pertemuan::where('kelas_id', $kelasB->id)->firstOrFail();
        $this->assertSame(1, $pA->nomor);
        $this->assertSame(1, $pB->nomor);

        $this->actingAs($asisten)->get(route('asisten.presensi', ['kelas' => $kelasA->id]))
            ->assertOk()
            ->assertSee('Pertemuan Khusus Kelas A')
            ->assertDontSee('Pertemuan Khusus Kelas B')
            ->assertSee('Mahasiswa A')
            ->assertDontSee('Mahasiswa B');

        // Token presensi Kelas A tidak bisa dipakai Mahasiswa Kelas B
        $this->actingAs($asisten)->post(route('asisten.presensi.token'), ['pertemuan_id' => $pA->id]);
        $tokenA = $pA->fresh()->token;
        $this->actingAs($mhsB)->post(route('mahasiswa.presensi.checkin'), ['token' => $tokenA])
            ->assertSessionHas('error');

        // 2. Modul Kelas A tidak tampil di Kelas B (baik di Asisten maupun Mahasiswa)
        $this->actingAs($asisten)->post(route('asisten.modul.store'), [
            'kelas_id' => $kelasA->id, 'judul' => 'Modul Eksklusif Kelas A', 'publikasi' => 'langsung',
        ])->assertRedirect(route('asisten.modul', ['kelas' => $kelasA->id]));

        $modulA = Modul::where('kelas_id', $kelasA->id)->firstOrFail();

        $this->actingAs($asisten)->get(route('asisten.modul', ['kelas' => $kelasA->id]))
            ->assertOk()
            ->assertSee('Modul Eksklusif Kelas A');

        $this->actingAs($asisten)->get(route('asisten.modul', ['kelas' => $kelasB->id]))
            ->assertOk()
            ->assertDontSee('Modul Eksklusif Kelas A');

        $this->actingAs($mhsB)->get(route('mahasiswa.modul', ['kelas' => $kelasB->id]))
            ->assertOk()
            ->assertDontSee('Modul Eksklusif Kelas A');

        // 3. Tugas Kelas B tidak boleh ditautkan ke Modul Kelas A atau Pertemuan Kelas A
        $this->actingAs($asisten)->post(route('asisten.tugas.simpan'), [
            'kelas' => $kelasB->id,
            'modul' => $modulA->id,
            'judul' => 'Tugas Salah Kelas',
            'deadline' => now()->addDays(3)->format('Y-m-d H:i'),
            'max_size' => 10,
            'format' => ['pdf'],
            'deskripsi' => 'Tes isolasi',
        ])->assertStatus(422);

        $this->actingAs($asisten)->post(route('asisten.tugas.simpan'), [
            'kelas' => $kelasA->id,
            'modul' => $modulA->id,
            'judul' => 'Tugas Khusus Kelas A',
            'deadline' => now()->addDays(3)->format('Y-m-d H:i'),
            'max_size' => 10,
            'format' => ['pdf'],
            'deskripsi' => 'Hanya untuk kelas A',
        ])->assertRedirect(route('asisten.tugas', ['kelas' => $kelasA->id]));

        $tugasA = Tugas::where('kelas_id', $kelasA->id)->firstOrFail();
        $this->actingAs($asisten)->get(route('asisten.tugas', ['kelas' => $kelasA->id]))->assertOk()->assertSee('Tugas Khusus Kelas A');
        $this->actingAs($mhsB)->get(route('mahasiswa.tugas'))->assertOk()->assertDontSee('Tugas Khusus Kelas A');
        $this->actingAs($mhsB)->get(route('mahasiswa.tugas.kumpul', $tugasA))->assertForbidden();
    }
}
