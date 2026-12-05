<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DefaultAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefaultAccountsCleanDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_bersih_hanya_memiliki_akun_default_dan_dapat_login(): void
    {
        $this->seed();

        $this->assertSame(2, User::count());

        $dosen = User::where('email', 'demo.dosen@lab.test')->firstOrFail();
        $laboran = User::where('email', 'demo.laboran@lab.test')->firstOrFail();

        $this->assertSame('dosen', $dosen->role);
        $this->assertSame('laboran', $laboran->role);
        $this->assertTrue($dosen->isAktif());
        $this->assertTrue($laboran->isAktif());

        // Login Dosen
        $this->post('/login', [
            'email' => 'demo.dosen@lab.test',
            'password' => 'password',
        ])->assertRedirect(route('dosen.dashboard'));

        $this->post('/logout');

        // Login Laboran
        $this->post('/login', [
            'email' => 'demo.laboran@lab.test',
            'password' => 'password',
        ])->assertRedirect(route('laboran.dashboard'));
    }

    public function test_seeder_ulang_tidak_menghapus_atau_menduplikasi_akun_default(): void
    {
        $this->seed(DefaultAccountsSeeder::class);
        $this->seed(DefaultAccountsSeeder::class);

        $this->assertSame(2, User::count());
        $this->assertDatabaseHas('users', ['email' => 'demo.dosen@lab.test', 'role' => 'dosen']);
        $this->assertDatabaseHas('users', ['email' => 'demo.laboran@lab.test', 'role' => 'laboran']);
    }

    public function test_seluruh_halaman_utama_dosen_dan_laboran_berjalan_normal_saat_database_kosong(): void
    {
        $this->seed(DefaultAccountsSeeder::class);

        $dosen = User::where('email', 'demo.dosen@lab.test')->firstOrFail();
        $laboran = User::where('email', 'demo.laboran@lab.test')->firstOrFail();

        foreach ([
            '/dosen/dashboard',
            '/dosen/monitoring',
            '/dosen/evaluasi',
            '/dosen/riwayat',
            '/dosen/rekap',
        ] as $url) {
            $this->actingAs($dosen)->get($url)->assertOk();
        }

        foreach ([
            '/laboran/dashboard',
            '/laboran/praktikum',
            '/laboran/assign-kelas',
            '/laboran/pengajuan-asisten',
            '/laboran/kendala',
            '/laboran/masukan',
        ] as $url) {
            $this->actingAs($laboran)->get($url)->assertOk();
        }
    }
}
