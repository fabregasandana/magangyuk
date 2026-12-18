<?php

use App\Http\Controllers\AdminPageController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PembimbingPageController;
use App\Http\Controllers\PesertaPageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Landing page (publik)
|--------------------------------------------------------------------------
*/
Route::get('/', [LandingController::class, 'index'])->name('home');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

/*
|--------------------------------------------------------------------------
| PESERTA
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:peserta'])->name('peserta.')->group(function () {
    Route::get('/dashboard', [PesertaPageController::class, 'dashboard'])->name('dashboard');

    Route::post('/profil/foto', [PesertaPageController::class, 'simpanFotoProfil'])->name('profil.foto');
    Route::post('/profil/foto/hapus', [PesertaPageController::class, 'hapusFotoProfil'])->name('profil.foto.hapus');
    Route::post('/profil/password', [PesertaPageController::class, 'gantiPassword'])->name('password.update');

    Route::get('/riwayat', [PesertaPageController::class, 'riwayat'])->name('riwayat');
    Route::get('/laporan-harian', [PesertaPageController::class, 'laporanHarian'])->name('laporan-harian');
    Route::get('/penilaian', [PesertaPageController::class, 'penilaian'])->name('penilaian');

    Route::get('/sertifikat', [PesertaPageController::class, 'sertifikat'])->name('sertifikat');
    Route::get('/sertifikat/cetak', [PesertaPageController::class, 'cetakSertifikat'])->name('sertifikat.cetak');
    Route::get('/sertifikat/unduh', [PesertaPageController::class, 'unduhSertifikat'])->name('sertifikat.unduh');

    Route::get('/profil', [PesertaPageController::class, 'profil'])->name('profil');
});

/*
|--------------------------------------------------------------------------
| PEMBIMBING & PENGUJI (dashboard bersama, menu sidebar berbeda)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:pembimbing,penguji'])->name('pembimbing.')->group(function () {
    Route::get('/dashboardpembimbing', [PembimbingPageController::class, 'dashboard'])->name('dashboard');
    Route::get('/peserta', [PembimbingPageController::class, 'peserta'])->name('peserta');
    Route::get('/detailpeserta/{peserta?}', [PembimbingPageController::class, 'detailPeserta'])
        ->whereNumber('peserta')
        ->name('detailpeserta');
    Route::get('/absensi', [PembimbingPageController::class, 'absensi'])->name('absensi');
    Route::get('/laporanbimbingan', [PembimbingPageController::class, 'laporanBimbingan'])->name('laporanbimbingan');
    Route::get('/laporanbimbingan/export/{format}', [PembimbingPageController::class, 'exportLaporanBimbingan'])
        ->whereIn('format', ['pdf', 'excel'])
        ->name('laporanbimbingan.export');
    Route::get('/profile', [PembimbingPageController::class, 'profile'])->name('profile');

    Route::post('/profile', [PembimbingPageController::class, 'simpanProfil'])->name('profile.update');
    Route::post('/profile/foto', [PembimbingPageController::class, 'simpanFoto'])->name('profile.foto');
    Route::post('/profile/foto/hapus', [PembimbingPageController::class, 'hapusFoto'])->name('profile.foto.hapus');
    Route::post('/profile/password', [PembimbingPageController::class, 'gantiPassword'])->name('password.update');

    // Penilaian akhir hanya untuk penguji.
    Route::middleware('role:penguji')->group(function () {
        Route::get('/penilaianpeserta', [PembimbingPageController::class, 'penilaianPeserta'])->name('penilaianpeserta');
        Route::post('/penilaianpeserta', [PembimbingPageController::class, 'simpanPenilaian'])->name('penilaian.store');
    });
});

/*
|--------------------------------------------------------------------------
| ADMIN
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/admin', [AdminPageController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/admin/profil', [AdminPageController::class, 'profil'])->name('admin.profil');
    Route::post('/admin/profil/foto', [AdminPageController::class, 'simpanFotoProfil'])->name('admin.profil.foto');
    Route::post('/admin/profil/foto/hapus', [AdminPageController::class, 'hapusFotoProfil'])->name('admin.profil.foto.hapus');
    Route::post('/admin/profil/password', [AdminPageController::class, 'gantiPasswordProfil'])->name('admin.profil.password');
    Route::get('/manajemen', [AdminPageController::class, 'manajemenPeserta'])->name('admin.manajemen-peserta');
    Route::get('/manajemenpenilai', [AdminPageController::class, 'manajemenPenilai'])->name('admin.manajemen-penilai');
    Route::get('/kelolapenilaian', [AdminPageController::class, 'kelolaPenilaian'])->name('admin.kelola-penilaian');
    Route::get('/cms', [AdminPageController::class, 'cms'])->name('admin.cms');
    Route::get('/featurependukung', [AdminPageController::class, 'featurePendukung'])->name('admin.feature-pendukung');
    Route::post('/featurependukung/sertifikat/template', [AdminPageController::class, 'unggahTemplateSertifikat'])->name('admin.sertifikat.template');
    Route::post('/featurependukung/sertifikat/template/hapus', [AdminPageController::class, 'hapusTemplateSertifikat'])->name('admin.sertifikat.template.hapus');

    Route::name('admin.')->group(function () {
        // Peserta
        Route::post('/admin/peserta/store', [AdminPageController::class, 'storePeserta'])->name('peserta.store');
        Route::post('/admin/peserta/update', [AdminPageController::class, 'updatePeserta'])->name('peserta.update');
        Route::post('/admin/peserta/toggle', [AdminPageController::class, 'togglePeserta'])->name('peserta.toggle');
        Route::post('/admin/peserta/delete', [AdminPageController::class, 'destroyPeserta'])->name('peserta.delete');
        Route::post('/admin/peserta/assign', [AdminPageController::class, 'assignPeserta'])->name('peserta.assign');
        Route::post('/admin/peserta/import', [AdminPageController::class, 'importPeserta'])->name('peserta.import');
        Route::post('/admin/peserta/export', [AdminPageController::class, 'exportPeserta'])->name('peserta.export');

        // Penilai (pembimbing & penguji)
        Route::post('/admin/penilai/store', [AdminPageController::class, 'storePenilai'])->name('penilai.store');
        Route::post('/admin/penilai/update', [AdminPageController::class, 'updatePenilai'])->name('penilai.update');
        Route::post('/admin/penilai/toggle', [AdminPageController::class, 'togglePenilai'])->name('penilai.toggle');
        Route::post('/admin/penilai/delete', [AdminPageController::class, 'destroyPenilai'])->name('penilai.delete');
        Route::post('/admin/pembimbing/assign', [AdminPageController::class, 'assignPembimbing'])->name('pembimbing.assign');
        Route::post('/admin/pembimbing/unassign', [AdminPageController::class, 'unassignPembimbing'])->name('pembimbing.unassign');
        Route::post('/admin/penguji/assign', [AdminPageController::class, 'assignPenguji'])->name('penguji.assign');
        Route::post('/admin/penguji/unassign', [AdminPageController::class, 'unassignPenguji'])->name('penguji.unassign');

        // Monitoring

        // Penilaian
        Route::post('/admin/penilaian/kriteria/store', [AdminPageController::class, 'storeKriteria'])->name('kriteria.store');
        Route::post('/admin/penilaian/kriteria/delete', [AdminPageController::class, 'destroyKriteria'])->name('kriteria.delete');
        Route::post('/admin/penilaian/override', [AdminPageController::class, 'overridePenilaian'])->name('penilaian.override');

        // CMS
        Route::post('/admin/cms/store', [AdminPageController::class, 'storeCms'])->name('cms.store');
        Route::post('/admin/cms/delete', [AdminPageController::class, 'destroyCms'])->name('cms.delete');

        // Fitur pendukung
        Route::post('/admin/feature/store', [AdminPageController::class, 'storeFeature'])->name('feature.store');
        Route::post('/admin/feature/bidang', [AdminPageController::class, 'simpanBidang'])->name('bidang.store');
        Route::post('/admin/feature/delete', [AdminPageController::class, 'destroyFeature'])->name('feature.delete');
        Route::post('/admin/feature/export-log', [AdminPageController::class, 'exportLog'])->name('feature.export-log');
        Route::post('/admin/pengaturan/store', [AdminPageController::class, 'storePengaturan'])->name('pengaturan.store');
    });
});
