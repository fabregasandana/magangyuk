<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('data_magang')]
#[Fillable([
    'user_id', 'id_kode', 'nis_nim', 'institusi', 'institusi_id', 'prodi',
    'penempatan', 'bidang', 'periode', 'periode_id', 'tanggal_mulai', 'tanggal_selesai',
    'status', 'pembimbing_id', 'penguji_id',
])]
class DataMagang extends Model
{
    public const STATUSES = ['aktif', 'nonaktif', 'selesai', 'menunggu'];

    /**
     * Bidang resmi bawaan (fallback awal). Daftar aktif bisa ditambah/diubah
     * admin dari menu Feature Pendukung dan tersimpan di tabel pengaturan
     * (kunci `daftar_bidang`) — lihat daftarBidang().
     */
    public const BIDANG = [
        'Informasi dan Komunikasi Publik',
        'Aplikasi Informatika',
        'Statistik Sektoral',
        'Persandian dan Keamanan',
    ];

    /** Kunci pengaturan penyimpan daftar bidang aktif. */
    public const KUNCI_BIDANG = 'daftar_bidang';

    /**
     * Daftar bidang aktif untuk penempatan peserta. Tanpa baris pengaturan,
     * kembali ke BIDANG bawaan.
     */
    public static function daftarBidang(): array
    {
        $daftar = Pengaturan::ambil(self::KUNCI_BIDANG);

        return is_array($daftar) && $daftar !== []
            ? array_values(array_map(strval(...), $daftar))
            : self::BIDANG;
    }

    /** Unit kerja penilai (pembimbing/penguji): prefiks "Bidang" + nama bidang aktif. */
    public static function daftarUnitKerja(): array
    {
        return array_map(fn (string $bidang): string => 'Bidang '.$bidang, self::daftarBidang());
    }

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pembimbing(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembimbing_id');
    }

    public function penguji(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penguji_id');
    }

    public function institusiRel(): BelongsTo
    {
        return $this->belongsTo(Institusi::class, 'institusi_id');
    }

    public function periodeRel(): BelongsTo
    {
        return $this->belongsTo(Periode::class, 'periode_id');
    }

    /**
     * Periode yang berlaku untuk peserta ini. Bila data_magang punya tanggal
     * sendiri (peserta boleh mulai/selesai beda dari master periodenya),
     * dikembalikan tiruan Periode non-persisten dengan tanggal tersebut —
     * seluruh accessor Periode (rentang, total_minggu, mingguAktif, dst.)
     * tetap berfungsi. Tanpa override, master periode dipakai apa adanya.
     */
    public function periodeEfektif(): ?Periode
    {
        $master = $this->periodeRel;

        if ($this->tanggal_mulai === null && $this->tanggal_selesai === null) {
            return $master;
        }

        $mulai = $this->tanggal_mulai ?? $master?->tanggal_mulai;
        $selesai = $this->tanggal_selesai ?? $master?->tanggal_selesai;

        if ($mulai === null && $selesai === null) {
            return $master;
        }

        $periode = new Periode([
            'kode' => $master?->kode ?? 'mandiri',
            'nama' => $master?->nama ?? $this->periode_label,
            'status' => $master?->status ?? 'aktif',
        ]);
        $periode->tanggal_mulai = $mulai;
        $periode->tanggal_selesai = $selesai;

        return $periode;
    }

    /** Label institusi: pakai relasi bila ada, fallback ke kolom string lama. */
    public function getInstitusiLabelAttribute(): string
    {
        return $this->institusiRel?->nama ?: (string) $this->institusi;
    }

    public function getInstitusiSingkatAttribute(): string
    {
        return $this->institusiRel?->singkat ?: (string) $this->institusi;
    }

    public function getPeriodeLabelAttribute(): string
    {
        return $this->periodeRel?->nama ?: (string) $this->periode;
    }

    public function getPembimbingNamaAttribute(): string
    {
        return $this->pembimbing?->nama_lengkap ?? 'Belum ditentukan';
    }

    public function getPengujiNamaAttribute(): string
    {
        return $this->penguji?->nama_lengkap ?? 'Belum ditentukan';
    }
}
