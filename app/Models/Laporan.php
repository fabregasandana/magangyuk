<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'tipe', 'minggu_ke', 'tanggal', 'judul', 'isi', 'file_path', 'status',
    'sumber', 'submitted_at', 'reviewed_by', 'catatan', 'reviewed_at',
])]
class Laporan extends Model
{
    protected $table = 'laporan';

    public const TIPE_MINGGUAN = 'mingguan';

    public const TIPE_AKHIR = 'akhir';

    public const TIPE_HARIAN = 'harian';

    /** Asal laporan: seeder demo, website laporan harian eksternal, atau manual. */
    public const SUMBER_DUMMY = 'dummy';

    public const SUMBER_WEBSITE = 'website_laporan';

    public const SUMBER_MANUAL = 'manual';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeHarian($query)
    {
        return $query->where('tipe', self::TIPE_HARIAN);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'disetujui' => 'Disetujui',
            'ditolak' => 'Perlu Revisi',
            'menunggu' => 'Menunggu Review',
            default => 'Draft',
        };
    }

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'minggu_ke' => 'integer',
            'tanggal' => 'date',
        ];
    }
}
