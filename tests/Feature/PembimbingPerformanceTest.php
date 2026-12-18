<?php

namespace Tests\Feature;

use App\Http\Controllers\PembimbingPageController;
use App\Models\Absensi;
use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\KriteriaPenilaian;
use App\Models\Laporan;
use App\Models\Pengaturan;
use App\Models\Penilaian;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\TestCase;

class PembimbingPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private User $mentor;

    private User $penguji;

    protected function beforeRefreshingDatabase(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-18 12:00:00'));
        $this->withoutVite();
        $this->mentor = $this->user('Mentor Utama', User::ROLE_PEMBIMBING);
        DataDiri::create([
            'user_id' => $this->mentor->id,
            'nik' => '1234567890123456',
            'nama_lengkap' => $this->mentor->nama_lengkap,
            'tempat_lahir' => 'Medan',
            'tanggal_lahir' => '1990-01-01',
            'alamat' => 'Medan',
            'jenis_kelamin' => 'L',
            'email' => $this->mentor->email,
            'no_hp' => '08123456789',
        ]);
        $this->actingAs($this->mentor);
        $this->penguji = $this->user('Penguji Utama', User::ROLE_PENGUJI);
    }

    public function test_participant_page_queries_stay_constant_as_participants_grow(): void
    {
        $periode = $this->periode('2026-11-16', '2026-11-26');
        $this->participant($periode);
        $this->participant($periode);
        $this->mentor->load('dataDiri');
        Pengaturan::ambil('min_skor', 75);
        Pengaturan::ambil('min_kehadiran', 80);

        [$small, $smallQueries] = $this->capture(fn () => (new PembimbingPageController)->peserta()->getData());
        for ($i = 0; $i < 20; $i++) {
            $participant = $this->participant($periode);
            $this->attendance($participant, ['2026-11-16' => 'hadir']);
            $this->score($participant, 81, '2026-11-17');
        }
        [$large, $largeQueries] = $this->capture(fn () => (new PembimbingPageController)->peserta()->getData());

        $this->assertCount(2, $small['peserta']);
        $this->assertCount(22, $large['peserta']);
        $this->assertCount(count($smallQueries), $largeQueries);
        $this->assertLessThanOrEqual(8, count($largeQueries));
        $attendanceQueries = $this->queriesContaining($largeQueries, 'from "absensi"');
        $this->assertCount(1, $attendanceQueries);
        $this->assertStringContainsString('"user_id" in', $attendanceQueries[0]['query']);
        $this->assertStringContainsString('select "user_id", "tanggal", "status"', $attendanceQueries[0]['query']);
    }

    public function test_cards_preserve_period_boundaries_latest_score_ties_and_weekly_lateness(): void
    {
        $past = $this->periode('2026-11-02', '2026-11-05');
        $current = $this->periode('2026-11-16', '2026-11-26');
        $first = $this->participant($past, 'Zeta Peserta');
        $second = $this->participant($current, 'Alfa Peserta');
        $this->attendance($first, [
            '2026-11-01' => 'hadir', '2026-11-02' => 'hadir', '2026-11-03' => 'terlambat',
            '2026-11-04' => 'hadir', '2026-11-05' => 'hadir', '2026-11-16' => 'terlambat',
            '2026-11-19' => 'terlambat',
        ]);
        $this->attendance($second, [
            '2026-11-15' => 'hadir', '2026-11-16' => 'hadir', '2026-11-17' => 'izin',
            '2026-11-18' => 'terlambat', '2026-11-19' => 'hadir', '2026-11-26' => 'hadir',
        ]);
        $this->score($first, 70.4, '2026-11-17');
        $this->harian($first, '2026-11-16');
        $this->harian($first, '2026-11-17');
        $outsider = $this->participant($past, mentor: $this->user('Mentor Lain', User::ROLE_PEMBIMBING));
        $this->score($outsider, 100, '2026-11-18');
        $this->attendance($outsider, ['2026-11-18' => 'hadir']);
        $this->harian($outsider, '2026-11-18');

        $data = (new PembimbingPageController)->peserta()->getData();
        [$a, $b] = $data['peserta'];
        $this->assertSame([$first->id, $second->id], array_column($data['peserta'], 'id'));
        $this->assertSame([
            'id', 'nama', 'inisial', 'id_peserta', 'institusi', 'skor', 'kehadiran',
            'laporan_harian', 'jumlah_penilaian', 'status',
            'avatar', 'bar', 'catatan', 'catatan_badge', 'unit_kerja', 'periode', 'periode_key',
            'skor_color', 'hadir_color', 'card_border', 'gaya',
        ], array_keys($a));
        $this->assertSame(70, $a['skor']);
        $this->assertSame(1, $a['jumlah_penilaian']);
        $this->assertSame(100, $a['kehadiran']);
        $this->assertSame(2, $a['laporan_harian']);
        $this->assertSame('perhatian', $a['status']);
        $this->assertSame('1x Terlambat minggu ini', $a['catatan']);
        $this->assertSame('bg-amber-100 text-amber-700', $a['catatan_badge']);
        $this->assertSame('ZP', $a['inisial']);
        $this->assertSame('MKD-'.$first->id, $a['id_peserta']);
        $this->assertSame('Kampus Uji', $a['institusi']);
        $this->assertSame($past->rentang, $a['periode']);
        $this->assertSame('bg-gradient-to-br from-indigo-500 to-purple-500', $a['avatar']);
        $this->assertSame(0, $b['skor']);
        $this->assertSame(0, $b['jumlah_penilaian']);
        $this->assertSame(67, $b['kehadiran']);
        $this->assertSame(0, $b['laporan_harian']);
        $this->assertSame('Kehadiran 67%', $b['catatan']);
        $this->assertSame('text-rose-400', $b['hadir_color']);
    }

    public function test_missing_future_and_completed_period_cards_keep_status_precedence(): void
    {
        $past = $this->periode('2026-11-16', '2026-11-16');
        $future = $this->periode('2026-11-23', '2026-11-26');
        $active = $this->participant($past);
        $disabled = $this->participant($past, status: 'nonaktif');
        $finished = $this->participant(null, status: 'selesai');
        $finished->update(['status' => 'nonaktif']);
        $userFinished = $this->participant(null, status: 'nonaktif');
        $userFinished->update(['status' => 'selesai']);
        $upcoming = $this->participant($future);
        $missing = $this->participant(null);
        $this->attendance($active, ['2026-11-16' => 'hadir']);
        $this->attendance($disabled, ['2026-11-16' => 'hadir']);
        $this->attendance($upcoming, ['2026-11-24' => 'hadir']);
        $this->attendance($missing, ['2026-11-24' => 'hadir']);

        $cards = (new PembimbingPageController)->peserta()->getData()['peserta'];
        $this->assertSame(['aktif', 'perhatian', 'selesai', 'selesai', 'perhatian', 'perhatian'], array_column($cards, 'status'));
        $this->assertSame([100, 100, 0, 0, 0, 0], array_column($cards, 'kehadiran'));
        $this->assertNull($cards[0]['catatan']);
        $this->assertNull($cards[2]['catatan']);
        $this->assertSame('all', $cards[5]['periode_key']);
        $this->assertSame('Periode lama', $cards[5]['periode']);
    }

    public function test_non_statistics_bimbingan_does_not_query_statistics(): void
    {
        $this->participant($this->periode('2026-11-16', '2026-11-26'));
        [$rows, $queries] = $this->capture(fn () => $this->invoke('bimbingan'));

        $this->assertCount(1, $rows);
        foreach (['penilaian', 'logbook', 'absensi'] as $table) {
            $this->assertSame([], $this->queriesContaining($queries, '"'.$table.'"'));
        }
    }

    public function test_weekly_chart_uses_one_query_and_preserves_full_week_numerators(): void
    {
        $periode = $this->periode('2026-09-14', '2026-11-22');
        $participant = $this->participant($periode);
        $this->attendance($participant, [
            '2026-09-21' => 'hadir', '2026-09-28' => 'hadir', '2026-11-02' => 'terlambat',
            '2026-11-08' => 'hadir', '2026-11-09' => 'hadir', '2026-11-16' => 'izin',
            '2026-11-18' => 'hadir', '2026-11-20' => 'hadir',
        ]);
        $this->attendance($this->participant($periode), ['2026-11-17' => 'hadir']);

        [$chart, $queries] = $this->capture(fn () => $this->invoke('kehadiranMingguan', $participant, $periode));
        $this->assertSame([
            'labels' => ['Minggu 3', 'Minggu 4', 'Minggu 5', 'Minggu 6', 'Minggu 7', 'Minggu 8', 'Minggu 9', 'Minggu 10'],
            'data' => [25, 0, 0, 0, 0, 50, 25, 67],
        ], $chart);
        $this->assertCount(1, $queries);

        $short = $this->periode('2026-11-16', '2026-11-22');
        [$oneWeek, $shortQueries] = $this->capture(fn () => $this->invoke('kehadiranMingguan', $participant, $short));
        $this->assertSame(['labels' => ['Minggu 1'], 'data' => [67]], $oneWeek);
        $this->assertCount(1, $shortQueries);
        $this->assertSame(['labels' => [], 'data' => []], $this->invoke('kehadiranMingguan', $participant, null));
        $future = $this->periode('2026-11-23', '2026-11-26');
        $this->assertSame(['labels' => [], 'data' => []], $this->invoke('kehadiranMingguan', $participant, $future));
    }

    public function test_dashboard_shows_recent_laporan_harian_and_logbook_is_gone(): void
    {
        $periode = $this->periode('2026-10-01', '2026-11-30');
        $first = $this->participant($periode);
        $second = $this->participant($periode);
        $this->harian($first, '2026-11-17');
        $this->harian($second, '2026-11-18');
        $this->harian($first, '2026-11-18');
        $outsider = $this->participant($periode, mentor: $this->user('Mentor Lain', User::ROLE_PEMBIMBING));
        $this->harian($outsider, '2026-11-19');

        [$dashboard, $queries] = $this->capture(fn () => (new PembimbingPageController)->dashboard()->getData());
        // Panel "Aktivitas peserta" (laporan harian terbaru) dihapus dari dashboard.
        $this->assertArrayNotHasKey('laporanTerbaru', $dashboard);
        $this->assertArrayNotHasKey('chartPerforma', $dashboard);
        $this->assertSame(3, $dashboard['ringkasan']['laporan_harian']);
        $this->assertArrayNotHasKey('logbook_terisi', $dashboard['ringkasan']);
        $this->assertArrayNotHasKey('logbook_minggu', $dashboard['ringkasan']);
        $this->assertSame([], $this->queriesContaining($queries, '"logbook"'));

        // Halaman & endpoint logbook sudah dihapus dari aplikasi.
        $this->get('/logbook')->assertNotFound();
        $this->post('/logbook/review')->assertNotFound();
        // Laporan & izin pun tidak lagi disetujui pembimbing (sinkron dari aplikasi lain).
        $this->post('/laporan/review')->assertNotFound();
        $this->post('/izin/review')->assertNotFound();
    }

    public function test_absensi_page_recapitulates_totals_per_participant(): void
    {
        $periode = $this->periode('2026-11-16', '2026-11-26');
        $first = $this->participant($periode);
        $second = $this->participant($periode);
        $this->attendance($first, ['2026-11-16' => 'hadir', '2026-11-17' => 'terlambat', '2026-11-18' => 'izin']);
        $this->attendance($second, ['2026-11-16' => 'hadir', '2026-11-17' => 'hadir']);
        $outsider = $this->participant($periode, mentor: $this->user('Mentor Lain', User::ROLE_PEMBIMBING));
        $this->attendance($outsider, ['2026-11-17' => 'alpha']);

        [$page, $queries] = $this->capture(fn () => (new PembimbingPageController)->absensi()->getData());

        // Satu baris rekap per peserta — bukan entri harian.
        $this->assertSame([$first->id, $second->id], array_column($page['peserta'], 'id'));
        [$a, $b] = $page['peserta'];
        $this->assertSame(['hadir' => 1, 'terlambat' => 1, 'izin' => 1, 'alpha' => 0, 'belum' => 0, 'total_hari' => 3],
            array_intersect_key($a, array_flip(['hadir', 'terlambat', 'izin', 'alpha', 'belum', 'total_hari'])));
        $this->assertSame(['hadir' => 2, 'terlambat' => 0, 'izin' => 0, 'alpha' => 0, 'belum' => 0, 'total_hari' => 2],
            array_intersect_key($b, array_flip(['hadir', 'terlambat', 'izin', 'alpha', 'belum', 'total_hari'])));

        // Rekap gabungan; data mentor lain (alpha) tidak ikut terhitung.
        $this->assertSame(['hadir' => 3, 'terlambat' => 1, 'izin' => 1, 'alpha' => 0, 'belum' => 0], $page['rekap']);
        $this->assertSame(5, $page['totalEntri']);
        // Persentase kehadiran mengikuti kartu peserta (2–3 hari kerja s.d. hari ini = 67%).
        $this->assertSame(67, $a['kehadiran']);
        $this->assertSame(67, $b['kehadiran']);

        // Query absensi konstan: rekap kartu peserta + group-by user/status.
        $this->assertCount(2, $this->queriesContaining($queries, 'from "absensi"'));
        $this->assertCount(1, $this->queriesContaining($queries, 'group by "user_id", "status"'));

        // Halaman utuh ikut ter-render tanpa error Blade.
        $this->get(route('pembimbing.absensi'))->assertOk();
    }

    public function test_assessment_details_are_batched_and_second_submit_is_locked(): void
    {
        $participant = $this->participant($this->periode('2026-11-16', '2026-11-26'), penguji: $this->penguji);
        $this->actingAs($this->penguji);
        $first = $this->criterion(1);
        $second = $this->criterion(3);
        $values = [$first->id => 80, $second->id => 60];
        [$response, $queries] = $this->capture(fn () => $this->post(route('pembimbing.penilaian.store'), $this->assessment($participant, $values)));
        $response->assertRedirect(route('pembimbing.penilaianpeserta', ['peserta' => $participant->id]))->assertSessionHasNoErrors();
        $this->assertCount(1, $this->queriesContaining($queries, '"penilaian_detail"'));
        $rating = Penilaian::sole();
        $this->assertSame(65.0, $rating->total_skor);
        $this->assertSame('Kurang', $rating->grade);
        $this->assertFalse($rating->di_override_admin);
        $this->assertSame('2026-11-18', $rating->tanggal->toDateString());
        $detail = $rating->detail()->where('kriteria_penilaian_id', $first->id)->sole();
        $this->assertSame(80.0, $detail->nilai);
        $createdAt = $detail->created_at->toDateTimeString();
        $rating->update(['di_override_admin' => true]);

        // Pengiriman kedua dikunci: nilai, detail, dan status tidak berubah.
        for ($i = 0; $i < 6; $i++) {
            $extra = $this->criterion(1);
            $values[$extra->id] = 80;
        }
        $this->travel(1)->minutes();
        [$response, $queries] = $this->capture(fn () => $this->post(route('pembimbing.penilaian.store'), $this->assessment($participant, $values)));
        $response->assertRedirect()->assertSessionHas('error');
        $this->assertCount(0, $this->queriesContaining($queries, '"penilaian_detail"'));
        $this->assertDatabaseCount('penilaian', 1);
        $this->assertSame(2, $rating->detail()->count());
        $this->assertSame(65.0, $rating->fresh()->total_skor);
        $this->assertSame($createdAt, $detail->fresh()->created_at->toDateTimeString());
        $this->assertSame($detail->fresh()->updated_at->toDateTimeString(), $detail->updated_at->toDateTimeString());
        $this->assertDatabaseCount('activity_log', 1);

        // Halaman penilaian ikut ter-render dalam mode terkunci.
        $this->get(route('pembimbing.penilaianpeserta', ['peserta' => $participant->id]))
            ->assertOk()
            ->assertSee('Terkunci');
    }

    public function test_pembimbing_filters_and_chart_badges_follow_real_data(): void
    {
        $current = $this->periode('2026-11-02', '2026-11-30');
        $participant = $this->participant($current, 'Peserta Filter');
        $this->attendance($participant, [
            '2026-10-05' => 'hadir',
            '2026-11-03' => 'hadir',
            '2026-11-04' => 'terlambat',
        ]);

        $detail = $this->get(route('pembimbing.detailpeserta', $participant));
        $detail->assertOk()
            ->assertViewHas('opsiBulan', [
                ['value' => '2026-11', 'label' => 'November 2026'],
                ['value' => '2026-10', 'label' => 'Oktober 2026'],
            ])
            ->assertSee('data-bulan="2026-11"', false)
            ->assertSee('data-bulan="2026-10"', false)
            ->assertDontSee('5 Minggu');
        $minggu = count($detail->viewData('chartKehadiran')['data']['labels']);
        $detail->assertSee($minggu.' Minggu');

        $daftar = $this->get(route('pembimbing.peserta'));
        $daftar->assertOk()
            ->assertDontSee('Semua Periode')
            ->assertDontSee('filterPeriode"', false)
            ->assertViewHas('ringkasan', function (array $ringkasan): bool {
                $this->assertSame(1, $ringkasan['aktif']);
                $this->assertSame(1, $ringkasan['perhatian']);

                return true;
            });

        $this->get(route('pembimbing.absensi'))
            ->assertOk()
            ->assertDontSee('Semua Periode')
            ->assertDontSee('filterAbsensiPeriode', false);
    }

    public function test_assessment_and_detail_access_remain_mentor_scoped_and_validated(): void
    {
        $periode = $this->periode('2026-11-16', '2026-11-26');
        $own = $this->participant($periode, penguji: $this->penguji);
        $outsider = $this->participant($periode, penguji: $this->user('Penguji Lain', User::ROLE_PENGUJI));
        $this->actingAs($this->penguji);
        $criterion = $this->criterion(1);
        $this->post(route('pembimbing.penilaian.store'), $this->assessment($outsider, [$criterion->id => 80]))->assertForbidden();
        $this->get(route('pembimbing.detailpeserta', $outsider))->assertNotFound();
        $this->get(route('pembimbing.penilaianpeserta', ['peserta' => $outsider->id]))->assertNotFound();
        $this->post(route('pembimbing.penilaian.store'), $this->assessment($own, [$criterion->id => 101]))->assertSessionHasErrors('kriteria.'.$criterion->id);
        $this->post(route('pembimbing.penilaian.store'), array_diff_key($this->assessment($own, [$criterion->id => 80]), ['komentar' => null]))->assertSessionHasErrors('komentar');
        $this->post(route('pembimbing.penilaian.store'), $this->assessment($own, [99999 => 80]))->assertUnprocessable();
        $this->assertDatabaseCount('penilaian', 0);
        $this->assertDatabaseCount('penilaian_detail', 0);
        $this->assertDatabaseCount('activity_log', 0);
    }

    public function test_failed_detail_write_rolls_back_the_parent_assessment(): void
    {
        $participant = $this->participant($this->periode('2026-11-16', '2026-11-26'), penguji: $this->penguji);
        $this->actingAs($this->penguji);
        $criterion = $this->criterion(1);
        DB::unprepared("CREATE TEMP TRIGGER fail_detail_insert BEFORE INSERT ON penilaian_detail BEGIN SELECT RAISE(ABORT, 'detail write failed'); END");
        $this->withoutExceptionHandling();

        try {
            $this->post(route('pembimbing.penilaian.store'), $this->assessment($participant, [$criterion->id => 80]));
            $this->fail('The detail insert should fail.');
        } catch (QueryException $exception) {
            $this->assertStringContainsString('detail write failed', $exception->getMessage());
        } finally {
            DB::unprepared('DROP TRIGGER fail_detail_insert');
        }

        $this->assertDatabaseCount('penilaian', 0);
        $this->assertDatabaseCount('penilaian_detail', 0);
        $this->assertDatabaseCount('activity_log', 0);
    }

    private function user(string $name, string $role = User::ROLE_PESERTA): User
    {
        return User::factory()->create(['nama_lengkap' => $name, 'role' => $role, 'status' => 'aktif']);
    }

    private function periode(string $start, string $end): Periode
    {
        return Periode::create([
            'kode' => 'p-'.fake()->unique()->numerify('######').'-2026',
            'nama' => 'Periode Uji',
            'tanggal_mulai' => $start,
            'tanggal_selesai' => $end,
            'status' => 'aktif',
        ]);
    }

    private function participant(?Periode $periode, string $name = 'Peserta Uji', ?User $mentor = null, string $status = 'aktif', ?User $penguji = null): User
    {
        $user = $this->user($name);
        DataMagang::create([
            'user_id' => $user->id, 'pembimbing_id' => ($mentor ?? $this->mentor)->id,
            'penguji_id' => $penguji?->id,
            'periode_id' => $periode?->id, 'nis_nim' => (string) $user->id,
            'institusi' => 'Kampus Uji', 'prodi' => 'Informatika', 'penempatan' => 'Teknologi',
            'bidang' => 'Teknologi', 'periode' => 'Periode lama', 'status' => $status,
        ]);

        return $user;
    }

    /** @param array<string, string> $dates */
    private function attendance(User $participant, array $dates): void
    {
        foreach ($dates as $date => $status) {
            Absensi::query()->insert(['user_id' => $participant->id, 'tanggal' => $date, 'status' => $status]);
        }
    }

    private function score(User $participant, float $score, string $date): Penilaian
    {
        return Penilaian::create([
            'peserta_id' => $participant->id, 'penilai_id' => $this->mentor->id,
            'jenis' => Penilaian::JENIS_AKHIR, 'periode_key' => Penilaian::PERIODE_AKHIR,
            'total_skor' => $score, 'tanggal' => $date,
        ]);
    }

    private function harian(User $participant, string $tanggal): Laporan
    {
        return Laporan::create([
            'user_id' => $participant->id, 'tipe' => Laporan::TIPE_HARIAN, 'tanggal' => $tanggal,
            'judul' => 'Laporan Harian '.$tanggal, 'isi' => 'Kegiatan pengujian harian.',
            'status' => 'disetujui', 'sumber' => Laporan::SUMBER_WEBSITE,
        ]);
    }

    private function criterion(int $weight): KriteriaPenilaian
    {
        return KriteriaPenilaian::create([
            'kode' => fake()->unique()->numerify('K######'), 'nama' => 'Kriteria Uji',
            'bobot' => $weight, 'aktif' => true, 'urutan' => 1,
        ]);
    }

    /** @param array<int, int> $values */
    private function assessment(User $participant, array $values): array
    {
        return [
            'peserta_id' => $participant->id,
            'kriteria' => $values, 'total_skor' => 100, 'komentar' => 'Penilaian berdasarkan kinerja peserta.',
        ];
    }

    private function invoke(string $method, mixed ...$arguments): mixed
    {
        return (new ReflectionMethod(PembimbingPageController::class, $method))
            ->invoke(new PembimbingPageController, ...$arguments);
    }

    /** @return array{0: mixed, 1: array<int, array<string, mixed>>} */
    private function capture(callable $callback): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $result = $callback();

            return [$result, DB::getQueryLog()];
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    private function queriesContaining(array $queries, string $fragment): array
    {
        return array_values(array_filter($queries, fn (array $query) => str_contains(strtolower($query['query']), $fragment)));
    }
}
