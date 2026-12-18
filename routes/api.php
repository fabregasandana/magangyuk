<?php

use App\Http\Controllers\Api\PesertaAkunController;
use Illuminate\Support\Facades\Route;

/**
 * API publik untuk integrasi antar-tim (server-to-server).
 *
 * Autentikasi: kirim header `Authorization: Bearer <token>` (atau `X-API-Key`).
 * Token diterbitkan admin lewat `php artisan api:key` — yang tersimpan hanya
 * hash SHA-256-nya di tabel `pengaturan` (kunci `api_key_peserta`).
 */
Route::prefix('v1')->middleware(['api.key'])->name('api.')->group(function (): void {
    Route::get('peserta', [PesertaAkunController::class, 'index'])->name('peserta.index');
    Route::get('peserta/{id}', [PesertaAkunController::class, 'show'])
        ->whereNumber('id')->name('peserta.show');
});
