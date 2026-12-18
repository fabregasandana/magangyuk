<?php

namespace Tests\Feature;

use App\Models\DataMagang;
use App\Models\Institusi;
use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ApiPesertaAkunTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'token-uji-integrasi-0123456789abcdefghij';

    private function terbitkanToken(): void
    {
        Pengaturan::simpan('api_key_peserta', hash('sha256', self::TOKEN));
    }

    private function buatPeserta(string $nama = 'Peserta Uji', string $status = 'aktif', array $magang = []): User
    {
        $peserta = User::factory()->create(['nama_lengkap' => $nama, 'role' => User::ROLE_PESERTA, 'status' => $status, 'email' => strtolower(str_replace(' ', '.', $nama)).'@uji.test']);
        DataMagang::create(array_replace([
            'user_id' => $peserta->id, 'id_kode' => 'MKD-'.str_pad((string) $peserta->id, 3, '0', STR_PAD_LEFT),
            'nis_nim' => '00'.$peserta->id, 'institusi' => 'Kampus Uji', 'prodi' => 'Informatika',
            'penempatan' => 'Medan', 'bidang' => 'TI', 'periode' => 'Periode Uji', 'status' => 'aktif',
        ], $magang));

        return $peserta;
    }

    private function getJsonApi(string $uri, array $headers = []): TestResponse
    {
        return $this->getJson($uri, array_merge([
            'Authorization' => 'Bearer '.self::TOKEN,
        ], $headers));
    }

    public function test_menolak_permintaan_tanpa_atau_dengan_token_salah(): void
    {
        $this->getJson('/api/v1/peserta')->assertUnauthorized();
        $this->getJson('/api/v1/peserta', ['X-API-Key' => 'salah'])->assertUnauthorized();

        $this->terbitkanToken();
        $this->getJson('/api/v1/peserta', ['X-API-Key' => 'salah'])->assertUnauthorized();
        // Token benar diterima lewat Bearer maupun X-API-Key.
        $this->getJsonApi('/api/v1/peserta')->assertOk();
        $this->getJson('/api/v1/peserta', ['X-API-Key' => self::TOKEN])->assertOk();
    }

    public function test_api_kosong_sebelum_token_diterbitkan(): void
    {
        // Tanpa key tersimpan: bahkan token kosong/kosong-hash menolak semua.
        Pengaturan::simpan('api_key_peserta', '');
        $this->getJson('/api/v1/peserta', ['X-API-Key' => self::TOKEN])->assertUnauthorized();
    }

    public function test_daftar_peserta_paginasi_dan_struktur_data(): void
    {
        $this->terbitkanToken();
        $institusi = Institusi::create(['kode' => 'KU', 'nama' => 'Kampus Uji', 'singkat' => 'KU']);
        for ($i = 1; $i <= 20; $i++) {
            $this->buatPeserta(sprintf('Peserta %02d', $i), magang: ['institusi_id' => $institusi->id]);
        }

        $respon = $this->getJsonApi('/api/v1/peserta')->assertOk();

        $respon->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.total', 20)
            ->assertJsonPath('meta.per_page', 15);

        $respon->assertJsonStructure([
            'data' => [['id', 'id_kode', 'nama', 'email', 'status', 'institusi', 'pembimbing', 'periode']],
        ]);

        // Halaman kedua memuat sisa data.
        $this->getJsonApi('/api/v1/peserta?page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonCount(5, 'data');
    }

    public function test_filter_pencarian_dan_status(): void
    {
        $this->terbitkanToken();
        $this->buatPeserta('Ani Rahayu', 'aktif');
        $this->buatPeserta('Budi Santoso', 'nonaktif');
        $this->buatPeserta('Citra Dewi', 'selesai');

        $this->getJsonApi('/api/v1/peserta?search=Ani')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Ani Rahayu');

        $this->getJsonApi('/api/v1/peserta?status=nonaktif')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Budi Santoso');

        // Parameter tidak valid ditolak (validasi).
        $this->getJsonApi('/api/v1/peserta?status=aneh')->assertUnprocessable();
        $this->getJsonApi('/api/v1/peserta?per_page=1000')->assertUnprocessable();
    }

    public function test_detail_peserta_dan_404(): void
    {
        $this->terbitkanToken();
        $periode = Periode::create(['kode' => 'P1', 'nama' => 'Periode 1', 'tanggal_mulai' => '2026-10-01', 'tanggal_selesai' => '2026-12-31', 'status' => 'aktif']);
        $peserta = $this->buatPeserta('Dedi Kurnia', magang: ['periode_id' => $periode->id]);
        $pesertaNonPeserta = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => 'aktif']);

        $this->getJsonApi("/api/v1/peserta/{$peserta->id}")
            ->assertOk()
            ->assertJsonPath('data.nama', 'Dedi Kurnia')
            ->assertJsonPath('data.periode.nama', 'Periode 1');

        // Akun non-peserta tidak bocor lewat endpoint ini.
        $this->getJsonApi("/api/v1/peserta/{$pesertaNonPeserta->id}")->assertNotFound();
        $this->getJsonApi('/api/v1/peserta/99999')->assertNotFound();
        $this->getJsonApi('/api/v1/peserta/abc')->assertNotFound();
    }
}
