<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representasi akun peserta untuk konsumsi tim lain (API v1).
 *
 * @mixin User
 */
class PesertaAkunResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $magang = $this->dataMagang;
        $periode = $magang?->periodeEfektif();

        return [
            'id' => $this->id,
            'id_kode' => $magang?->id_kode,
            'nama' => $this->nama_lengkap,
            'email' => $this->email,
            'status' => $this->status,
            'institusi' => $magang?->institusi_label,
            'prodi' => $magang?->prodi,
            'penempatan' => $magang?->penempatan,
            'bidang' => $magang?->bidang,
            'pembimbing' => $magang?->pembimbing_nama,
            'penguji' => $magang?->penguji_nama,
            'periode' => $periode === null ? null : [
                'nama' => $periode->nama,
                'mulai' => $periode->tanggal_mulai?->toDateString(),
                'selesai' => $periode->tanggal_selesai?->toDateString(),
            ],
        ];
    }
}
