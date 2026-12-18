<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\PesertaAkunResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

/**
 * Endpoint API v1: data akun peserta untuk integrasi antar-tim.
 *
 * Semua endpoint dilindungi middleware 'api.key' (bearer token). Data selalu
 * terbatas pada akun ber-role peserta; tidak ada mutasi di API ini.
 */
class PesertaAkunController extends Controller
{
    /**
     * Daftar akun peserta (paginasi + filter).
     *
     * Query: ?page=1&per_page=15 (maks 100) &search=<nama/email>&status=aktif|nonaktif|selesai
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
            'search' => 'nullable|string|max:100',
            'status' => 'nullable|in:aktif,nonaktif,selesai',
        ]);

        $paginator = User::query()
            ->where('role', User::ROLE_PESERTA)
            ->with(['dataMagang.institusiRel', 'dataMagang.pembimbing:id,nama_lengkap', 'dataMagang.penguji:id,nama_lengkap', 'dataMagang.periodeRel'])
            ->when(
                $data['search'] ?? null,
                fn ($query, string $cari) => $query->where(fn ($q) => $q
                    ->where('nama_lengkap', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")),
            )
            ->when($data['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderBy('nama_lengkap')
            ->paginate(min(100, max(1, (int) ($data['per_page'] ?? 15))))
            ->withQueryString();

        return PesertaAkunResource::collection($paginator);
    }

    /** Detail satu akun peserta berdasarkan id user. */
    public function show(string $id): PesertaAkunResource|JsonResponse
    {
        $peserta = User::query()
            ->where('role', User::ROLE_PESERTA)
            ->with(['dataMagang.institusiRel', 'dataMagang.pembimbing:id,nama_lengkap', 'dataMagang.penguji:id,nama_lengkap', 'dataMagang.periodeRel'])
            ->find((int) $id);

        if ($peserta === null) {
            return response()->json(['pesan' => 'Peserta tidak ditemukan.'], 404);
        }

        return PesertaAkunResource::make($peserta);
    }
}
