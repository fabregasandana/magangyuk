<?php

namespace Tests\Feature;

use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Audit tampilan: setiap halaman terautentikasi yang belum disentuh test
 * lain harus ter-render tanpa error (HTTP 200) untuk role yang tepat.
 */
class AuditHalamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_halaman_profil_peserta_terbuka(): void
    {
        $this->actingAs($this->user('Peserta Audit', User::ROLE_PESERTA));

        $this->get(route('peserta.profil'))
            ->assertOk()
            ->assertSee('Perubahan data pribadi dikelola admin')
            ->assertDontSee('>Edit</button>', false);
    }

    public function test_halaman_pembimbing_terbuka_dengan_peserta_ditugaskan(): void
    {
        $pembimbing = $this->user('Pembimbing Audit', User::ROLE_PEMBIMBING);
        $peserta = $this->user('Peserta Audit', User::ROLE_PESERTA);
        $this->beriPenugasan($pembimbing, $peserta);

        $this->actingAs($pembimbing);

        $this->get(route('pembimbing.peserta'))->assertOk();
        $this->get(route('pembimbing.detailpeserta'))->assertOk();
        $this->get(route('pembimbing.detailpeserta', $peserta))->assertOk();
        $this->get(route('pembimbing.laporanbimbingan'))->assertOk();
        $this->get(route('pembimbing.profile'))->assertOk();
    }

    public function test_laporan_bimbingan_tanpa_dropdown_filter_status_untuk_pembimbing_dan_penguji(): void
    {
        foreach ([User::ROLE_PEMBIMBING, User::ROLE_PENGUJI] as $role) {
            $this->actingAs($this->user('Pengguna '.$role, $role));

            $this->get(route('pembimbing.laporanbimbingan'))
                ->assertOk()
                ->assertDontSee('Semua Status')
                ->assertDontSee('id="filterStatus"', false)
                ->assertSee('Export PDF');
        }
    }

    public function test_export_laporan_bimbingan_mengunduh_csv_dan_pdf(): void
    {
        $pembimbing = $this->user('Pembimbing Audit', User::ROLE_PEMBIMBING);
        $peserta = $this->user('Peserta Audit', User::ROLE_PESERTA);
        $this->beriPenugasan($pembimbing, $peserta);

        $this->actingAs($pembimbing);

        $excel = $this->get(route('pembimbing.laporanbimbingan.export', ['format' => 'excel']));
        $excel->assertOk();
        $this->assertStringContainsString('text/csv', (string) $excel->headers->get('Content-Type'));
        $this->assertStringContainsString('.csv', (string) $excel->headers->get('Content-Disposition'));
        $csv = $excel->streamedContent();
        $this->assertStringContainsString('Peserta Audit', $csv);
        $this->assertStringContainsString('Kampus Audit', $csv);

        $pdf = $this->get(route('pembimbing.laporanbimbingan.export', ['format' => 'pdf']));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('Content-Type'));
        $this->assertStringContainsString('.pdf', (string) $pdf->headers->get('Content-Disposition'));
        $content = $pdf->streamedContent();
        $this->assertStringStartsWith('%PDF-1.4', $content);
        $this->assertStringContainsString('Peserta Audit', $content);
        $this->assertStringContainsString('%%EOF', $content);

        $this->get(route('pembimbing.laporanbimbingan.export', ['format' => 'word']))->assertNotFound();
    }

    public function test_detail_peserta_404_tanpa_peserta_ditugaskan(): void
    {
        $pembimbing = $this->user('Pembimbing Audit', User::ROLE_PEMBIMBING);

        $this->actingAs($pembimbing);

        $this->get(route('pembimbing.detailpeserta'))->assertNotFound();
    }

    public function test_detail_peserta_role_lain_tidak_ditolak_diamdiam_404(): void
    {
        $pembimbingA = $this->user('Pembimbing A', User::ROLE_PEMBIMBING);
        $pembimbingB = $this->user('Pembimbing B', User::ROLE_PEMBIMBING);
        $peserta = $this->user('Peserta Audit', User::ROLE_PESERTA);
        $this->beriPenugasan($pembimbingA, $peserta);

        $this->actingAs($pembimbingB);

        $this->get(route('pembimbing.detailpeserta', $peserta))->assertNotFound();
    }

    public function test_halaman_admin_terbuka(): void
    {
        $this->actingAs($this->user('Admin Audit', User::ROLE_ADMIN));

        $this->get(route('admin.cms'))->assertOk();
        $this->get(route('admin.manajemen-peserta'))->assertOk();
        $this->get(route('admin.manajemen-penilai'))->assertOk();
        $this->get(route('admin.feature-pendukung'))->assertOk();
    }

    public function test_halaman_admin_terblokir_untuk_peserta(): void
    {
        $this->actingAs($this->user('Peserta Audit', User::ROLE_PESERTA));

        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.cms'))->assertForbidden();
    }

    private function user(string $nama, string $role): User
    {
        return User::factory()->create(['nama_lengkap' => $nama, 'role' => $role, 'status' => 'aktif']);
    }

    private function beriPenugasan(User $pembimbing, User $peserta): void
    {
        DataDiri::create([
            'user_id' => $pembimbing->id, 'nik' => '1234567890123001', 'nama_lengkap' => $pembimbing->nama_lengkap,
            'tempat_lahir' => 'Medan', 'tanggal_lahir' => '1990-01-01', 'alamat' => 'Medan',
            'jenis_kelamin' => 'L', 'email' => $pembimbing->email, 'no_hp' => '081234560001',
        ]);
        $periode = Periode::create([
            'kode' => 'audit-perm', 'nama' => 'Periode Audit',
            'tanggal_mulai' => '2026-11-16', 'tanggal_selesai' => '2026-11-30', 'status' => 'aktif',
        ]);
        DataMagang::create([
            'user_id' => $peserta->id, 'pembimbing_id' => $pembimbing->id,
            'periode_id' => $periode->id, 'nis_nim' => '2199001', 'institusi' => 'Kampus Audit',
            'prodi' => 'Informatika', 'penempatan' => 'Medan', 'bidang' => 'TI',
            'periode' => $periode->nama, 'status' => 'aktif',
        ]);
    }
}
