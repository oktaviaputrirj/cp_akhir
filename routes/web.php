<?php

use App\Http\Controllers\Asisten;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Dosen;
use App\Http\Controllers\Laboran;
use App\Http\Controllers\Mahasiswa;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Informasi Laboratorium Praktikum UTM
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => auth()->check() ? redirect()->route(auth()->user()->homeRoute()) : redirect()->route('login'));

// ---------------------------------------------------------------- Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.attempt');
    Route::get('/lupa-password', [AuthController::class, 'lupaPassword'])->name('password.request');
});
// -------------------------------------------------------------- Profile & Auth
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/profil', [ProfileController::class, 'show'])->name('profil');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profil.password');
});

// ----------------------------------------------------------- Mahasiswa
Route::middleware(['auth', 'role:mahasiswa'])->prefix('mahasiswa')->name('mahasiswa.')->group(function () {
    Route::get('/beranda', [Mahasiswa\BerandaController::class, 'index'])->name('beranda');
    Route::get('/jadwal', [Mahasiswa\JadwalController::class, 'index'])->name('jadwal');

    Route::get('/presensi', [Mahasiswa\PresensiController::class, 'index'])->name('presensi');
    Route::post('/presensi/checkin', [Mahasiswa\PresensiController::class, 'checkin'])->name('presensi.checkin');
    Route::get('/pertemuan/{pertemuan}/materi', [Mahasiswa\PresensiController::class, 'downloadMateri'])->name('pertemuan.materi');

    Route::get('/modul', [Mahasiswa\ModulController::class, 'index'])->name('modul');
    Route::get('/modul/{modul}/berkas', [Mahasiswa\ModulController::class, 'berkas'])->name('modul.berkas');
    Route::get('/modul/lampiran/{lampiran}/preview', [Mahasiswa\ModulController::class, 'previewLampiran'])->name('modul.lampiran.preview');
    Route::get('/modul/lampiran/{lampiran}/download', [Mahasiswa\ModulController::class, 'downloadLampiran'])->name('modul.lampiran.download');

    Route::get('/tugas', [Mahasiswa\TugasController::class, 'index'])->name('tugas');
    Route::get('/tugas/{tugas}/kumpul', [Mahasiswa\TugasController::class, 'kumpul'])->name('tugas.kumpul');
    Route::post('/tugas/{tugas}/kumpul', [Mahasiswa\TugasController::class, 'simpan'])->name('tugas.simpan');
    Route::get('/tugas/{tugas}/berkas', [Mahasiswa\TugasController::class, 'berkas'])->name('tugas.berkas');
    Route::get('/tugas/{tugas}/lampiran', [Mahasiswa\TugasController::class, 'lampiran'])->name('tugas.lampiran');

    Route::get('/nilai', [Mahasiswa\NilaiController::class, 'nilai'])->name('nilai');
    Route::get('/perkembangan', [Mahasiswa\NilaiController::class, 'perkembangan'])->name('perkembangan');

    Route::get('/evaluasi', [Mahasiswa\EvaluasiController::class, 'index'])->name('evaluasi');
    Route::post('/evaluasi', [Mahasiswa\EvaluasiController::class, 'simpan'])->name('evaluasi.simpan');

    Route::get('/kendala', [Mahasiswa\KendalaController::class, 'index'])->name('kendala');
    Route::get('/kendala/create', [Mahasiswa\KendalaController::class, 'create'])->name('kendala.create');
    Route::post('/kendala', [Mahasiswa\KendalaController::class, 'simpan'])->name('kendala.simpan');
});

// -------------------------------------------------------------- Asisten
Route::middleware(['auth', 'role:asisten'])->prefix('asisten')->name('asisten.')->group(function () {
    Route::get('/dashboard', [Asisten\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/kelola-data', [Asisten\DataController::class, 'index'])->name('kelola-data');
    Route::get('/praktikan/tambah', [Asisten\DataController::class, 'create'])->name('praktikan.tambah');
    Route::post('/praktikan', [Asisten\DataController::class, 'store'])->name('praktikan.simpan');
    Route::get('/praktikan/{user}/edit', [Asisten\DataController::class, 'edit'])->name('praktikan.edit');
    Route::put('/praktikan/{user}', [Asisten\DataController::class, 'update'])->name('praktikan.update');
    Route::delete('/praktikan/{user}', [Asisten\DataController::class, 'destroy'])->name('praktikan.hapus');
    Route::post('/praktikan/import', [Asisten\DataController::class, 'import'])->name('praktikan.import');

    Route::get('/presensi', [Asisten\PresensiController::class, 'index'])->name('presensi');
    Route::post('/presensi/token', [Asisten\PresensiController::class, 'token'])->name('presensi.token');
    Route::post('/presensi', [Asisten\PresensiController::class, 'simpan'])->name('presensi.simpan');
    Route::post('/pertemuan', [Asisten\PresensiController::class, 'storePertemuan'])->name('pertemuan.store');
    Route::put('/pertemuan/{pertemuan}', [Asisten\PresensiController::class, 'updatePertemuan'])->name('pertemuan.update');
    Route::delete('/pertemuan/{pertemuan}', [Asisten\PresensiController::class, 'destroyPertemuan'])->name('pertemuan.destroy');
    Route::get('/pertemuan/{pertemuan}/materi', [Asisten\PresensiController::class, 'downloadMateri'])->name('pertemuan.materi');

    Route::get('/modul', [Asisten\ModulController::class, 'index'])->name('modul');
    Route::get('/modul/create', [Asisten\ModulController::class, 'create'])->name('modul.create');
    Route::post('/modul', [Asisten\ModulController::class, 'store'])->name('modul.store');
    Route::get('/modul/{modul}/edit', [Asisten\ModulController::class, 'edit'])->name('modul.edit');
    Route::put('/modul/{modul}', [Asisten\ModulController::class, 'update'])->name('modul.update');
    Route::delete('/modul/{modul}', [Asisten\ModulController::class, 'destroy'])->name('modul.destroy');
    Route::get('/modul/{modul}/berkas', [Asisten\ModulController::class, 'berkas'])->name('modul.berkas');
    Route::get('/modul/lampiran/{lampiran}/download', [Asisten\ModulController::class, 'downloadLampiran'])->name('modul.lampiran.download');
    Route::delete('/modul/lampiran/{lampiran}', [Asisten\ModulController::class, 'destroyLampiran'])->name('modul.lampiran.destroy');

    Route::get('/tugas', [Asisten\TugasController::class, 'index'])->name('tugas');
    Route::get('/tugas/create', [Asisten\TugasController::class, 'create'])->name('tugas.create');
    Route::post('/tugas', [Asisten\TugasController::class, 'store'])->name('tugas.simpan');

    Route::get('/penilaian', [Asisten\PenilaianController::class, 'index'])->name('penilaian');
    Route::post('/penilaian', [Asisten\PenilaianController::class, 'simpan'])->name('penilaian.simpan');
    Route::get('/penilaian/export', [Asisten\PenilaianController::class, 'export'])->name('penilaian.export');
    Route::get('/penilaian/berkas/{pengumpulan}', [Asisten\PenilaianController::class, 'berkas'])->name('penilaian.berkas');

    Route::get('/monitoring', [Asisten\MonitoringController::class, 'index'])->name('monitoring');
    Route::get('/riwayat', [Asisten\RiwayatController::class, 'index'])->name('riwayat');
    Route::get('/riwayat/unduh', [Asisten\RiwayatController::class, 'unduh'])->name('riwayat.unduh');

    Route::get('/rekap', [Asisten\RekapController::class, 'index'])->name('rekap');
    Route::get('/rekap/hasil', [Asisten\RekapController::class, 'hasil'])->name('rekap.hasil');
    Route::get('/rekap/unduh', [Asisten\RekapController::class, 'unduh'])->name('rekap.unduh');
});

// ---------------------------------------------------------------- Dosen
Route::middleware(['auth', 'role:dosen'])->prefix('dosen')->name('dosen.')->group(function () {
    Route::get('/dashboard', [Dosen\DosenController::class, 'dashboard'])->name('dashboard');
    Route::get('/monitoring', [Dosen\DosenController::class, 'monitoring'])->name('monitoring');
    Route::get('/evaluasi', [Dosen\DosenController::class, 'evaluasi'])->name('evaluasi');
    Route::get('/riwayat', [Dosen\DosenController::class, 'riwayat'])->name('riwayat');
    Route::get('/riwayat/unduh', [Dosen\DosenController::class, 'riwayatUnduh'])->name('riwayat.unduh');
    Route::get('/rekap', [Dosen\DosenController::class, 'rekap'])->name('rekap');
    Route::get('/rekap/hasil', [Dosen\DosenController::class, 'rekapHasil'])->name('rekap.hasil');
    Route::get('/rekap/unduh', [Dosen\DosenController::class, 'rekapUnduh'])->name('rekap.unduh');
});

// -------------------------------------------------------------- Laboran
Route::middleware(['auth', 'role:laboran'])->prefix('laboran')->name('laboran.')->group(function () {
    // Existing routes
    Route::get('/dashboard', [Laboran\LaboranController::class, 'dashboard'])->name('dashboard');
    Route::get('/pengajuan-asisten', [Laboran\LaboranController::class, 'pengajuanAsisten'])->name('pengajuan-asisten');
    Route::put('/pengajuan-asisten/{user}/approve', [Laboran\LaboranController::class, 'approveAsisten'])->name('pengajuan-asisten.approve');
    Route::put('/pengajuan-asisten/{user}/reject', [Laboran\LaboranController::class, 'rejectAsisten'])->name('pengajuan-asisten.reject');
    Route::get('/kendala', [Laboran\LaboranController::class, 'kendala'])->name('kendala');
    Route::put('/kendala/{kendala}', [Laboran\LaboranController::class, 'updateKendala'])->name('kendala.update');
    Route::get('/kendala/{kendala}/foto', [Laboran\LaboranController::class, 'foto'])->name('kendala.foto');
    Route::get('/masukan', [Laboran\LaboranController::class, 'masukan'])->name('masukan');
    // Pengelolaan Praktikum & Mata Praktikum
    Route::get('/praktikum', [Laboran\PraktikumController::class, 'index'])->name('praktikum.index');
    Route::get('/praktikum/create', [Laboran\PraktikumController::class, 'create'])->name('praktikum.create');
    Route::post('/praktikum', [Laboran\PraktikumController::class, 'store'])->name('praktikum.store');
    Route::get('/praktikum/{kelas}/edit', [Laboran\PraktikumController::class, 'edit'])->name('praktikum.edit');
    Route::put('/praktikum/{kelas}', [Laboran\PraktikumController::class, 'update'])->name('praktikum.update');
    Route::delete('/praktikum/{kelas}', [Laboran\PraktikumController::class, 'destroy'])->name('praktikum.destroy');

    Route::post('/mata-praktikum', [Laboran\PraktikumController::class, 'storeMataPraktikum'])->name('mata-praktikum.store');
    Route::put('/mata-praktikum/{mataPraktikum}', [Laboran\PraktikumController::class, 'updateMataPraktikum'])->name('mata-praktikum.update');
    Route::delete('/mata-praktikum/{mataPraktikum}', [Laboran\PraktikumController::class, 'destroyMataPraktikum'])->name('mata-praktikum.destroy');

    // Penugasan Kelas Asisten
    Route::get('/assign-kelas', [Laboran\LaboranController::class, 'showAssignKelas'])->name('assign.kelas');
    Route::post('/assign-kelas', [Laboran\LaboranController::class, 'assignKelas'])->name('assign.kelas.store');
    Route::put('/assign-kelas/{kelas}', [Laboran\LaboranController::class, 'updateAssignKelas'])->name('assign.kelas.update');
    Route::post('/assign-kelas/{kelas}/unassign', [Laboran\LaboranController::class, 'unassignKelas'])->name('assign.kelas.unassign');
});

