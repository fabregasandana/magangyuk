<?php

namespace Tests\Feature;

use App\Models\DataMagang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPaginationTest extends TestCase
{
    use RefreshDatabase;

    public function test_manajemen_peserta_membagi_data_ke_beberapa_halaman(): void
    {
        $admin = User::factory()->create(['nama_lengkap' => 'Admin Uji', 'role' => User::ROLE_ADMIN, 'status' => 'aktif']);
        for ($i = 1; $i <= 10; $i++) {
            $peserta = User::factory()->create(['nama_lengkap' => sprintf('Peserta %02d', $i), 'role' => User::ROLE_PESERTA, 'status' => 'aktif']);
            DataMagang::create([
                'user_id' => $peserta->id,
                'id_kode' => sprintf('MKD-%02d', $i),
                'nis_nim' => sprintf('%02d', $i),
                'institusi' => 'Kampus Uji',
                'prodi' => 'Informatika',
                'penempatan' => 'Medan',
                'bidang' => 'TI',
                'periode' => 'Periode Uji',
                'status' => 'aktif',
            ]);
        }

        // Halaman pertama: 8 baris pertama (urut id_kode).
        $this->actingAs($admin)
            ->get(route('admin.manajemen-peserta'))
            ->assertOk()
            ->assertSeeText('Menampilkan 1–8 dari 10 peserta')
            ->assertSeeText('Peserta 01')
            ->assertDontSeeText('Peserta 09');

        // Halaman kedua memuat sisa baris.
        $this->actingAs($admin)
            ->get(route('admin.manajemen-peserta', ['page' => 2]))
            ->assertOk()
            ->assertSeeText('Menampilkan 9–10 dari 10 peserta')
            ->assertSeeText('Peserta 09')
            ->assertDontSeeText('Peserta 01');

        // Halaman di luar jumlah halaman dikembalikan ke halaman terakhir.
        $this->actingAs($admin)
            ->get(route('admin.manajemen-peserta', ['page' => 99]))
            ->assertOk()
            ->assertSeeText('Menampilkan 9–10 dari 10 peserta');
    }
}
