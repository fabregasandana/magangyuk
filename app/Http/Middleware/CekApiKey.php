<?php

namespace App\Http\Middleware;

use App\Models\Pengaturan;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentikasi server-to-server untuk API publik (integrasi antar-tim).
 *
 * Tim lain mengirim token pada header `Authorization: Bearer <token>` atau
 * `X-API-Key`. Yang tersimpan di tabel `pengaturan` (kunci `api_key_peserta`)
 * hanya hash SHA-256 token, jadi kebocoran database tidak membocorkan token.
 * Token diterbitkan/dirotasi lewat `php artisan api:key`.
 */
class CekApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken() ?? $request->header('X-API-Key', '');

        if ($token === '' || $token === null) {
            return response()->json([
                'pesan' => 'API key wajib dikirim pada header Authorization: Bearer <token> atau X-API-Key.',
            ], 401);
        }

        $hashTersimpan = (string) Pengaturan::ambil('api_key_peserta', '');

        if ($hashTersimpan === '' || ! hash_equals($hashTersimpan, hash('sha256', (string) $token))) {
            return response()->json(['pesan' => 'API key tidak valid.'], 401);
        }

        return $next($request);
    }
}
