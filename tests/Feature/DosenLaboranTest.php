<?php

namespace Tests\Feature;

use App\Models\Kendala;
use Tests\LabTestCase;

class DosenLaboranTest extends LabTestCase
{
    public function test_dosen_melihat_evaluasi_agregat_tanpa_identitas(): void
    {
        $this->actingAs($this->dosen())->get('/dosen/evaluasi')->assertOk()->assertSee('Penilaian per Aspek')->assertDontSee('Nadia');
    }

    public function test_dosen_tidak_bisa_melihat_kelas_di_luar_pengampuan(): void
    {
        $lain = \App\Models\User::factory()->create(['role' => 'dosen', 'identifier' => 'NIP-LAIN']);
        $this->actingAs($lain)->get('/dosen/monitoring?kelas=1')->assertForbidden();
        $this->actingAs($lain)->get('/dosen/dashboard')->assertOk()->assertSee('Belum ada kelas yang Anda ampu');
    }

    public function test_laboran_memperbarui_status_kendala(): void
    {
        $k = Kendala::where('status', 'baru')->first();
        $this->actingAs($this->laboran())->put("/laboran/kendala/{$k->id}", ['status' => 'diproses', 'tindak_lanjut' => 'Teknisi datang'])->assertSessionHas('success');
        $k->refresh();
        $this->assertSame('diproses', $k->status);
        $this->assertSame($this->laboran()->id, $k->ditangani_oleh);
        $this->actingAs($this->laboran())->put("/laboran/kendala/{$k->id}", ['status' => 'ngawur'])->assertSessionHasErrors('status');
    }

    public function test_laboran_melihat_masukan_anonim(): void
    {
        $this->actingAs($this->laboran())->get('/laboran/masukan')->assertOk()->assertSee('Masukan Pengguna')->assertSee('Mohon PC di Lab 2');
    }

    public function test_laboran_dapat_mengelola_kelas_dan_jadwal_praktikum(): void
    {
        $laboran = $this->laboran();
        $mp = \App\Models\MataPraktikum::firstOrFail();

        $this->actingAs($laboran)->get(route('laboran.praktikum.index'))
            ->assertOk()
            ->assertSee('+ Tambah Kelas & Jadwal', false);

        $this->actingAs($laboran)->get(route('laboran.praktikum.create'))
            ->assertOk();

        // Tambah kelas & jadwal baru
        $this->actingAs($laboran)->post(route('laboran.praktikum.store'), [
            'mata_praktikum_id' => $mp->id,
            'nama' => 'Z',
            'semester' => 'Ganjil 2026',
            'hari' => 2,
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:30',
            'ruang' => 'Lab Teknologi Informasi',
            'dosen_id' => $this->dosen()->id,
            'asisten_id' => $this->ahmad()->id,
        ])->assertRedirect(route('laboran.praktikum.index'))
            ->assertSessionHas('success');

        $kelas = \App\Models\Kelas::where('mata_praktikum_id', $mp->id)
            ->where('nama', 'Z')
            ->firstOrFail();

        $this->assertTrue($kelas->asistens()->where('users.id', $this->ahmad()->id)->exists());

        // Edit kelas & jadwal
        $this->actingAs($laboran)->get(route('laboran.praktikum.edit', $kelas))->assertOk();
        $this->actingAs($laboran)->put(route('laboran.praktikum.update', $kelas), [
            'mata_praktikum_id' => $mp->id,
            'nama' => 'Z',
            'semester' => 'Ganjil 2026',
            'hari' => 4,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:30',
            'ruang' => 'Lab Informatika Dasar',
            'dosen_id' => $this->dosen()->id,
            'asisten_id' => $this->ahmad()->id,
        ])->assertRedirect(route('laboran.praktikum.index'))
            ->assertSessionHas('success');

        $kelas->refresh();
        $this->assertSame(4, (int) $kelas->hari);
        $this->assertSame('Lab Informatika Dasar', $kelas->ruang);

        // Hapus kelas
        $this->actingAs($laboran)->delete(route('laboran.praktikum.destroy', $kelas))
            ->assertRedirect(route('laboran.praktikum.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kelas', ['id' => $kelas->id]);
    }
}
