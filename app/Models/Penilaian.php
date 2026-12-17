<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'peserta_id', 'penilai_id', 'jenis', 'periode_label', 'periode_key',
    'total_skor', 'grade', 'komentar', 'tanggal', 'status', 'di_override_admin',
])]
class Penilaian extends Model
{
    protected $table = 'penilaian';

    /** Penilaian tunggal di akhir magang. */
    public const JENIS_AKHIR = 'akhir';

    public const PERIODE_AKHIR = 'akhir';

    public function peserta(): BelongsTo
    {
        return $this->belongsTo(User::class, 'peserta_id');
    }

    /** Penguji yang memberikan penilaian. */
    public function penilai(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penilai_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(PenilaianDetail::class);
    }

    public function scopeTerbaru($query)
    {
        return $query->orderByDesc('tanggal')->orderByDesc('id');
    }

    /**
     * Hitung grade dari skor 0–100.
     */
    public static function gradeDariSkor(float $skor): string
    {
        return match (true) {
            $skor >= 90 => 'Sangat Baik',
            $skor >= 80 => 'Baik',
            $skor >= 75 => 'Cukup Baik',
            $skor >= 60 => 'Kurang',
            default => 'Perlu Perbaikan',
        };
    }

    /**
     * Hitung skor berbobot (0–100) dari nilai per-kriteria (skala 0–100)
     * dan bobot tiap kriteria: rata-rata tertimbang langsung dalam skala 0–100.
     */
    public static function hitungSkorBerbobot(array $nilaiPerKriteria): float
    {
        if ($nilaiPerKriteria === []) {
            return 0.0;
        }

        $totalBobot = 0;
        $totalNilai = 0.0;
        $bobotKriteria = KriteriaPenilaian::whereIn('id', array_keys($nilaiPerKriteria))
            ->pluck('bobot', 'id');

        foreach ($nilaiPerKriteria as $kriteriaId => $nilai) {
            if (! $bobotKriteria->has($kriteriaId)) {
                continue;
            }
            $bobot = (int) $bobotKriteria->get($kriteriaId);
            $totalBobot += $bobot;
            $totalNilai += ((float) $nilai) * $bobot;
        }

        if ($totalBobot === 0) {
            return 0.0;
        }

        return round($totalNilai / $totalBobot, 2);
    }

    /** Rata-rata nilai per-kriteria (skala 0–100). */
    public function getNilaiRataRataAttribute(): string
    {
        $detail = $this->detail;
        if ($detail->isEmpty()) {
            return number_format((float) $this->total_skor, 1);
        }

        return number_format($detail->avg('nilai'), 1);
    }

    public function getTanggalFormatAttribute(): string
    {
        return $this->tanggal?->translatedFormat('j M Y') ?? '';
    }

    protected function casts(): array
    {
        return [
            'total_skor' => 'float',
            'tanggal' => 'date',
            'di_override_admin' => 'boolean',
        ];
    }
}
