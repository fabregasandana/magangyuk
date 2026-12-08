<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value', 'grup', 'label'])]
class Pengaturan extends Model
{
    public const CACHE_BINDING = 'pengaturan.values';

    /** Kunci cache lintas-request untuk seluruh baris pengaturan. */
    public const CACHE_KEY = 'pengaturan.semua';

    protected $table = 'pengaturan';

    protected static function booted(): void
    {
        static::saved(function (): void {
            app()->forgetInstance(self::CACHE_BINDING);
            Cache::forget(self::CACHE_KEY);
        });
        static::deleted(function (): void {
            app()->forgetInstance(self::CACHE_BINDING);
            Cache::forget(self::CACHE_KEY);
        });
    }

    /**
     * Ambil nilai pengaturan. Nilai scalar dibungkus jadi ['value' => x]
     * saat disimpan agar kolom json tetap konsisten.
     */
    public static function ambil(string $key, mixed $default = null): mixed
    {
        $baris = app(self::CACHE_BINDING)->get($key);
        if (! $baris || $baris->value === null) {
            return $default;
        }

        $nilai = $baris->value;

        return is_array($nilai) && array_key_exists('value', $nilai)
            ? $nilai['value']
            : $nilai;
    }

    public static function simpan(string $key, mixed $value, string $grup = 'umum', ?string $label = null): void
    {
        $payload = is_array($value) && ! array_key_exists('value', $value)
            ? $value
            : ['value' => $value];

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $payload, 'grup' => $grup, 'label' => $label],
        );
    }

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }
}
