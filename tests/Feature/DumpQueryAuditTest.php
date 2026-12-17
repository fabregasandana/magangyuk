<?php

namespace Tests\Feature;

use App\Models\DataMagang;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DumpQueryAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_dump_dashboard_queries(): void
    {
        // --- Dashboard peserta ---
        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        $pembimbing = User::factory()->create(['role' => User::ROLE_PEMBIMBING, 'status' => 'aktif']);
        $periode = Periode::create(['kode' => 'P1', 'nama' => 'Periode 1', 'tanggal_mulai' => '2026-10-01', 'tanggal_selesai' => '2026-12-31', 'status' => 'aktif']);
        DataMagang::create([
            'user_id' => $peserta->id, 'id_kode' => 'MKD-001', 'nis_nim' => '001',
            'institusi' => 'Kampus', 'prodi' => 'TI', 'penempatan' => 'Medan', 'bidang' => 'TI',
            'periode' => 'Periode 1', 'periode_id' => $periode->id, 'status' => 'aktif',
            'pembimbing_id' => $pembimbing->id,
        ]);

        $this->actingAs($peserta);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('peserta.dashboard'))->assertOk();
        $log = DB::getQueryLog();
        DB::disableQueryLog();
        fwrite(STDERR, "\n=== PESERTA DASHBOARD: ".count($log)." queries ===\n");
        foreach ($log as $q) {
            fwrite(STDERR, ($q['time'] < 10 ? ' ' : '').round($q['time'], 1).'ms '.substr($q['query'], 0, 110)."\n");
        }

        // --- Dashboard pembimbing ---
        $this->actingAs($pembimbing);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('pembimbing.dashboard'))->assertOk();
        $log = DB::getQueryLog();
        DB::disableQueryLog();
        fwrite(STDERR, "\n=== PEMBIMBING DASHBOARD: ".count($log)." queries ===\n");
        foreach ($log as $q) {
            fwrite(STDERR, round($q['time'], 1).'ms '.substr($q['query'], 0, 110)."\n");
        }

        // --- Dashboard admin ---
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => 'aktif']);
        $this->actingAs($admin);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('admin.dashboard'))->assertOk();
        $log = DB::getQueryLog();
        DB::disableQueryLog();
        fwrite(STDERR, "\n=== ADMIN DASHBOARD: ".count($log)." queries ===\n");
        foreach ($log as $q) {
            fwrite(STDERR, round($q['time'], 1).'ms '.substr($q['query'], 0, 110)."\n");
        }

        // --- Manajemen peserta (admin) ---
        $this->actingAs($admin);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get(route('admin.manajemen-peserta'))->assertOk();
        $log = DB::getQueryLog();
        DB::disableQueryLog();
        fwrite(STDERR, "\n=== ADMIN MANAJEMEN PESERTA: ".count($log)." queries ===\n");
        foreach ($log as $q) {
            fwrite(STDERR, round($q['time'], 1).'ms '.substr($q['query'], 0, 110)."\n");
        }

        // --- Landing ---
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $log = DB::getQueryLog();
        DB::disableQueryLog();
        fwrite(STDERR, "\n=== LANDING: ".count($log)." queries ===\n");
        foreach ($log as $q) {
            fwrite(STDERR, round($q['time'], 1).'ms '.substr($q['query'], 0, 110)."\n");
        }

        $this->assertTrue(true);
    }
}
