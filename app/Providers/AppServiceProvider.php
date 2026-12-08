<?php

namespace App\Providers;

use App\Models\Pengaturan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(Pengaturan::CACHE_BINDING, function (): Collection {
            // Cache store menolak mengembalikan objek (config
            // cache.serializable_classes = false → __PHP_Incomplete_Class),
            // jadi yang disimpan HANYA array polos key => value; objeknya
            // dibangun ulang lokal di sini. Di-bust oleh observer Pengaturan.
            /** @var array<string, mixed> $nilai */
            $nilai = Cache::remember(
                Pengaturan::CACHE_KEY,
                now()->addHours(12),
                fn (): array => Pengaturan::query()
                    ->get(['key', 'value'])
                    ->mapWithKeys(fn (Pengaturan $row): array => [$row->key => $row->value])
                    ->all(),
            );

            return new Collection(array_map(
                static fn (mixed $v): \stdClass => (object) ['value' => $v],
                $nilai,
            ));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
