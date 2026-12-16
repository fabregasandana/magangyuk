<?php

namespace Tests\Feature;

use App\Models\KriteriaPenilaian;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Guarding total bobot kriteria: penyimpanan tetap mengizinkan overflow
 * karena bobot dinormalisasi otomatis, tetapi admin diberi peringatan.
 */
class KriteriaBobotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-11-18 12:00:00'));
        $this->withoutVite();
    }

    public function test_menambah_kriteria_hingga_tepat_100_tanpa_peringatan(): void
    {
        $this->admin();
        $this->kriteria('Kerjasama', 60);

        $response = $this->post(route('admin.kriteria.store'), [
            'nama' => 'Inisiatif',
            'bobot' => 40,
        ]);

        $response->assertRedirect()->assertSessionHas('success');
        $response->assertSessionMissing('warning');
        $this->assertSame(
            ['Kerjasama' => 60, 'Inisiatif' => 40],
            KriteriaPenilaian::pluck('bobot', 'nama')->all(),
        );
    }

    public function test_menambah_kriteria_melebihi_100_diberi_peringatan_dan_dinormalisasi(): void
    {
        $this->admin();
        $this->kriteria('Kerjasama', 60);
        $this->kriteria('Inisiatif', 40);

        $response = $this->post(route('admin.kriteria.store'), [
            'nama' => 'Disiplin',
            'bobot' => 30,
        ]);

        $response->assertSessionHas('warning', 'Total bobot 130% melebihi 100%. Bobot tiap kriteria otomatis disesuaikan agar kembali menjadi 100%.');
        $this->assertSame(100, (int) KriteriaPenilaian::where('aktif', true)->sum('bobot'));
    }

    public function test_mengedit_bobot_tidak_menghitung_diri_sendiri_dua_kali(): void
    {
        $this->admin();
        $kriteria = $this->kriteria('Kerjasama', 50);
        $this->kriteria('Inisiatif', 50);

        // Edit bobot kriteria pertama 50 -> 60: total 110 > 100, tetap diperingati.
        $response = $this->post(route('admin.kriteria.store'), [
            'id' => $kriteria->kode,
            'nama' => 'Kerjasama',
            'bobot' => 60,
        ]);

        $response->assertSessionHas('warning');
        $this->assertSame(100, (int) KriteriaPenilaian::where('aktif', true)->sum('bobot'));
    }

    public function test_flash_peringatan_termuat_di_layout_admin(): void
    {
        $admin = $this->admin();
        session()->flash('warning', 'Total bobot melebihi 100%.');

        $this->actingAs($admin)
            ->get(route('admin.kelola-penilaian'))
            ->assertOk()
            ->assertSee('Total bobot melebihi 100%.')
            ->assertSee('data-bobot-peta', false);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['nama_lengkap' => 'Admin Satu', 'role' => User::ROLE_ADMIN, 'status' => 'aktif']);
        $this->actingAs($admin);

        return $admin;
    }

    private function kriteria(string $nama, int $bobot): KriteriaPenilaian
    {
        return KriteriaPenilaian::create([
            'kode' => 'KRT-'.strtolower($nama),
            'nama' => $nama,
            'bobot' => $bobot,
            'aktif' => true,
            'urutan' => KriteriaPenilaian::max('urutan') + 1,
        ]);
    }
}
