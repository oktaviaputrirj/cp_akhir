<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\LabTestCase;

class LaboranAssignKelasTest extends LabTestCase
{
    public function test_laboran_dapat_menugaskan_banyak_asisten_ke_satu_kelas_sekaligus(): void
    {
        $laboran = $this->laboran();
        $kelas = Kelas::whereHas('mataPraktikum', fn ($q) => $q->where('kode', 'SI-304'))->firstOrFail();

        $alya = User::where('email', 'alya.safira@student.trunojoyo.ac.id')->firstOrFail();
        $gita = User::where('email', 'gita.ayu@student.trunojoyo.ac.id')->firstOrFail();

        $response = $this->actingAs($laboran)->post(route('laboran.assign.kelas.store'), [
            'asisten_ids' => [$alya->id, $gita->id],
            'kelas_ids' => [$kelas->id],
        ]);

        $response->assertSessionHas('success');

        $kelas->refresh();
        $assignedIds = $kelas->asistens()->pluck('users.id')->all();

        // Asisten lama (dimas) tetap ada, dan alya + gita ikut tertugas
        $this->assertContains($alya->id, $assignedIds);
        $this->assertContains($gita->id, $assignedIds);
        $this->assertGreaterThanOrEqual(3, count($assignedIds));

        // Relasi many-to-many dari sisi User juga memuat kelas tersebut
        $this->assertTrue($alya->kelasAsisten()->where('kelas.id', $kelas->id)->exists());
        $this->assertTrue($gita->kelasAsisten()->where('kelas.id', $kelas->id)->exists());
    }

    public function test_laboran_dapat_menambah_dan_membatalkan_asisten_tanpa_memengaruhi_asisten_lainnya(): void
    {
        $laboran = $this->laboran();
        $kelas = Kelas::whereHas('mataPraktikum', fn ($q) => $q->where('kode', 'SI-306'))->firstOrFail();

        $alya = User::where('email', 'alya.safira@student.trunojoyo.ac.id')->firstOrFail();
        $fahri = User::where('email', 'fahri.ramadhan@student.trunojoyo.ac.id')->firstOrFail();

        // Awalnya kelas SI-306 ditangani alya
        $this->assertTrue($kelas->asistens()->where('users.id', $alya->id)->exists());

        // Tambah fahri ke kelas SI-306
        $this->actingAs($laboran)
            ->post(route('laboran.assign.kelas.store'), [
                'asisten_ids' => [$fahri->id],
                'kelas_ids' => [$kelas->id],
            ])
            ->assertSessionHas('success');

        $this->assertTrue($kelas->asistens()->where('users.id', $alya->id)->exists());
        $this->assertTrue($kelas->asistens()->where('users.id', $fahri->id)->exists());

        // Batalkan hanya alya
        $this->actingAs($laboran)
            ->post(route('laboran.assign.kelas.unassign', $kelas), [
                'asisten_id' => $alya->id,
            ])
            ->assertSessionHas('success');

        $kelas->refresh();
        $this->assertFalse($kelas->asistens()->where('users.id', $alya->id)->exists());
        $this->assertTrue($kelas->asistens()->where('users.id', $fahri->id)->exists());
        // primary asisten_id ikut tersinkron ke asisten yang masih tersisa
        $this->assertSame($fahri->id, $kelas->asisten_id);
    }

    public function test_laboran_dapat_memperbarui_daftar_asisten_kelas_melalui_multiselect(): void
    {
        $laboran = $this->laboran();
        $kelas = Kelas::firstOrFail();

        $dimas = User::where('email', 'dimas.arya@student.trunojoyo.ac.id')->firstOrFail();
        $gita = User::where('email', 'gita.ayu@student.trunojoyo.ac.id')->firstOrFail();

        $this->actingAs($laboran)
            ->put(route('laboran.assign.kelas.update', $kelas), [
                'asisten_ids' => [$dimas->id, $gita->id],
            ])
            ->assertSessionHas('success');

        $assignedIds = $kelas->asistens()->orderBy('users.id')->pluck('users.id')->all();
        $expected = [$dimas->id, $gita->id];
        sort($expected);

        $this->assertSame($expected, $assignedIds);
    }

    public function test_penugasan_duplikat_dicegah_di_controller_dan_database(): void
    {
        $laboran = $this->laboran();
        $kelas = Kelas::firstOrFail();
        $asistenId = $kelas->asistens()->firstOrFail()->id;

        $awalCount = DB::table('kelas_asisten')
            ->where('kelas_id', $kelas->id)
            ->where('user_id', $asistenId)
            ->count();
        $this->assertSame(1, $awalCount);

        // Kirim penugasan duplikat melalui endpoint store
        $this->actingAs($laboran)
            ->post(route('laboran.assign.kelas.store'), [
                'asisten_ids' => [$asistenId],
                'kelas_ids' => [$kelas->id],
            ])
            ->assertSessionHasErrors('duplicate');

        $akhirCount = DB::table('kelas_asisten')
            ->where('kelas_id', $kelas->id)
            ->where('user_id', $asistenId)
            ->count();
        $this->assertSame(1, $akhirCount);

        // Unique constraint di level database juga menolak duplikat langsung
        $this->expectException(QueryException::class);
        DB::table('kelas_asisten')->insert([
            'kelas_id' => $kelas->id,
            'user_id' => $asistenId,
        ]);
    }

    public function test_halaman_assign_kelas_menampilkan_seluruh_kelas_yang_ditangani_asisten(): void
    {
        $laboran = $this->laboran();
        $kelas1 = Kelas::whereHas('mataPraktikum', fn ($q) => $q->where('kode', 'SI-304'))->firstOrFail();
        $kelas2 = Kelas::whereHas('mataPraktikum', fn ($q) => $q->where('kode', 'SI-306'))->firstOrFail();
        $gita = User::where('email', 'gita.ayu@student.trunojoyo.ac.id')->firstOrFail();

        $this->actingAs($laboran)
            ->post(route('laboran.assign.kelas.store'), [
                'asisten_ids' => [$gita->id],
                'kelas_ids' => [$kelas1->id, $kelas2->id],
            ])
            ->assertSessionHas('success');

        $response = $this->actingAs($laboran)->get(route('laboran.assign.kelas'));
        $response->assertOk()
            ->assertSee('Daftar Asisten & Beban Penugasan', false)
            ->assertSee('Gita Ayu')
            ->assertSee('3 Kelas')
            ->assertSee($kelas1->label())
            ->assertSee($kelas2->label());
    }
}
