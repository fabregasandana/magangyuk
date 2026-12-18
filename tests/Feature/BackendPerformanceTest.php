<?php

namespace Tests\Feature;

use App\Models\Absensi;
use App\Models\KriteriaPenilaian;
use App\Models\Pengaturan;
use App\Models\Penilaian;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BackendPerformanceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(now()->setDate(2026, 11, 18)->setTime(10, 0));
    }

    public function test_settings_use_one_query_and_preserve_value_types_and_defaults(): void
    {
        Pengaturan::simpan('min_skor', 75);
        Pengaturan::simpan('notifikasi', false);
        Pengaturan::simpan('hari_kerja', ['Senin', 'Selasa']);
        Pengaturan::simpan('kosong', null);
        Pengaturan::create(['key' => 'null_json', 'value' => null, 'grup' => 'umum']);

        $queries = $this->queriesDuring(function (): void {
            $this->assertSame(75, Pengaturan::ambil('min_skor'));
            $this->assertFalse(Pengaturan::ambil('notifikasi', true));
            $this->assertSame(['Senin', 'Selasa'], Pengaturan::ambil('hari_kerja'));
            $this->assertNull(Pengaturan::ambil('kosong', 'default'));
            $this->assertSame('default', Pengaturan::ambil('null_json', 'default'));
            $this->assertSame('first', Pengaturan::ambil('missing', 'first'));
            $this->assertSame('second', Pengaturan::ambil('missing', 'second'));
        });

        $this->assertCount(1, $queries);
    }

    public function test_settings_refresh_after_writes_deletes_and_new_request_scope(): void
    {
        Pengaturan::simpan('min_skor', 75);
        $this->assertSame(75, Pengaturan::ambil('min_skor'));

        Pengaturan::simpan('min_skor', 80);
        $this->assertSame(80, Pengaturan::ambil('min_skor'));

        $setting = Pengaturan::where('key', 'min_skor')->firstOrFail();
        $setting->update(['value' => ['value' => 85]]);
        $this->assertSame(85, Pengaturan::ambil('min_skor'));

        $setting->delete();
        $this->assertSame(0, Pengaturan::ambil('min_skor', 0));

        Pengaturan::simpan('min_skor', 90);
        $this->assertSame(90, Pengaturan::ambil('min_skor'));
        // Scope request baru memakai cache lintas-request (0 query); hanya
        // setelah cache dibuang (mis. proses baru) DB dibaca ulang sekali.
        $this->app->forgetScopedInstances();
        $cached = $this->queriesDuring(fn () => $this->assertSame(90, Pengaturan::ambil('min_skor')));
        $this->assertCount(0, $cached);
        Cache::forget(Pengaturan::CACHE_KEY);
        $this->app->forgetScopedInstances();
        $queries = $this->queriesDuring(fn () => $this->assertSame(90, Pengaturan::ambil('min_skor')));
        $this->assertCount(1, $queries);
    }

    public function test_weighted_score_fetches_all_weights_once(): void
    {
        $first = KriteriaPenilaian::create(['kode' => 'A', 'nama' => 'Disiplin', 'bobot' => 30]);
        $second = KriteriaPenilaian::create(['kode' => 'B', 'nama' => 'Kinerja', 'bobot' => 70]);

        $queries = $this->queriesDuring(function () use ($first, $second): void {
            $this->assertSame(94.0, Penilaian::hitungSkorBerbobot([
                $first->id => 80,
                $second->id => 100,
                999999 => 0,
            ]));
        });

        $this->assertCount(1, $queries);
        $this->assertSame(0.0, Penilaian::hitungSkorBerbobot([999999 => 5]));
        $this->assertCount(0, $this->queriesDuring(fn () => $this->assertSame(0.0, Penilaian::hitungSkorBerbobot([]))));

        $first->update(['bobot' => 0]);
        $this->assertSame(0.0, Penilaian::hitungSkorBerbobot([$first->id => 5]));
    }

    public function test_dashboard_reads_absensi_settings_only_once(): void
    {
        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        Pengaturan::simpan('radius_absensi', 500);
        $this->actingAs($peserta);

        $queries = $this->queriesDuring(function (): void {
            // Kartu Area Absensi dihapus — dashboard tidak membaca tabel pengaturan lagi.
            $this->get(route('peserta.dashboard'))
                ->assertOk()
                ->assertViewMissing('areaAbsensi');
        });

        // Kartu Area Absensi dihapus — satu-satunya query pengaturan tersisa dari cek permission (Akses).
        $this->assertCount(1, array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'from "pengaturan"')));
    }

    public function test_rating_history_batches_details_and_keeps_participant_isolation(): void
    {
        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        $other = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $criterion = KriteriaPenilaian::create(['kode' => 'A', 'nama' => 'Disiplin', 'bobot' => 100]);

        // Penilaian hanya satu: nilai akhir per peserta.
        $rating = Penilaian::create([
            'peserta_id' => $peserta->id,
            'jenis' => Penilaian::JENIS_AKHIR,
            'periode_key' => Penilaian::PERIODE_AKHIR,
            'tanggal' => '2026-11-18',
            'total_skor' => 80,
        ]);
        $rating->detail()->create(['kriteria_penilaian_id' => $criterion->id, 'nilai' => 4]);
        Penilaian::create(['peserta_id' => $other->id, 'jenis' => Penilaian::JENIS_AKHIR, 'tanggal' => '2026-11-18', 'total_skor' => 100]);
        $this->actingAs($peserta);

        $queries = $this->queriesDuring(function (): void {
            $this->get(route('peserta.penilaian'))
                ->assertOk()
                ->assertViewHas('riwayat', function (array $history): bool {
                    $this->assertCount(1, $history);
                    $this->assertSame(['4.0'], array_values(array_unique(array_column($history, 'nilai'))));

                    return $history[0]['judul'] === 'Penilaian Akhir';
                });
        });

        $this->assertCount(2, array_filter($queries, fn (array $query): bool => str_contains($query['query'], 'from "penilaian_detail"')));
    }

    public function test_riwayat_murni_dari_absensi_tanpa_tabel_izin(): void
    {
        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        Absensi::create(['user_id' => $peserta->id, 'tanggal' => '2026-11-03', 'status' => 'hadir']);
        Absensi::create(['user_id' => $peserta->id, 'tanggal' => '2026-11-04', 'status' => 'izin']);
        $this->actingAs($peserta);

        $queries = $this->queriesDuring(function (): void {
            $this->get(route('peserta.riwayat', ['bulan' => 'November 2026']))
                ->assertOk()
                ->assertViewHas('items', fn (array $items): bool => array_column($items, 'tgl') === ['04', '03']);
        });

        $this->assertSame([], array_values(array_filter(
            $queries,
            fn (array $query): bool => str_contains($query['query'], 'from "izin"'),
        )));
    }

    public function test_ringkasan_riwayat_mengikuti_bulan_aktif_dan_menggabungkan_sakit_cuti(): void
    {
        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        foreach (['2026-10-01', '2026-10-02', '2026-10-05', '2026-10-06'] as $tanggal) {
            Absensi::create(['user_id' => $peserta->id, 'tanggal' => $tanggal, 'status' => 'terlambat']);
        }
        foreach ([
            '2026-11-02' => 'hadir',
            '2026-11-03' => 'terlambat',
            '2026-11-04' => 'terlambat',
            '2026-11-05' => 'terlambat',
            '2026-11-06' => 'sakit',
            '2026-11-09' => 'cuti',
            '2026-11-10' => 'izin',
        ] as $tanggal => $status) {
            Absensi::create(['user_id' => $peserta->id, 'tanggal' => $tanggal, 'status' => $status]);
        }
        $this->actingAs($peserta);

        $this->get(route('peserta.riwayat'))
            ->assertOk()
            ->assertViewHas('bulanAktif', 'November 2026')
            ->assertViewHas('ringkasan', [
                'hadir' => 1,
                'terlambat' => 3,
                'izin' => 3,
                'alpha' => 0,
            ])
            ->assertViewHas('totalTercatat', 7)
            ->assertViewHas('items', function (array $items): bool {
                $this->assertCount(7, $items);
                $byTanggal = collect($items)->keyBy('tgl');
                $this->assertSame('Sakit', $byTanggal['06']['label']);
                $this->assertSame('izin', $byTanggal['06']['kelompok']);
                $this->assertSame('Cuti', $byTanggal['09']['label']);
                $this->assertSame('izin', $byTanggal['09']['kelompok']);
                $this->assertSame('Izin', $byTanggal['10']['label']);
                $this->assertSame('izin', $byTanggal['10']['kelompok']);

                return true;
            })
            ->assertSee('data-kelompok="izin"', false);

        $this->get(route('peserta.riwayat', ['bulan' => 'Oktober 2026']))
            ->assertOk()
            ->assertViewHas('ringkasan', [
                'hadir' => 0,
                'terlambat' => 4,
                'izin' => 0,
                'alpha' => 0,
            ])
            ->assertViewHas('totalTercatat', 4);
    }

    /** @return array<int, array{query: string, bindings: array, time: float}> */
    private function queriesDuring(Closure $callback): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $callback();

            return DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
        }
    }
}
