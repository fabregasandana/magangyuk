<?php

namespace Tests\Feature;

use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\KriteriaPenilaian;
use App\Models\Pengaturan;
use App\Models\Periode;
use App\Models\User;
use App\Support\Akses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Matriks permission (Feature Pendukung → Role & Permission) kini
 * ditegakkan: mencabut centang per role memblokir halaman/aksi terkait.
 */
class PermissionEnforcementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_semua_role_punya_akses_penuh_pada_bawaan(): void
    {
        $penguji = $this->user('Penguji Uji', User::ROLE_PENGUJI);
        $peserta = $this->user('Peserta Uji', User::ROLE_PESERTA);
        $pembimbing = $this->user('Pembimbing Uji', User::ROLE_PEMBIMBING);
        $this->beriPenugasan($pembimbing, $peserta, $penguji);

        $this->actingAs($penguji);
        $this->get(route('pembimbing.penilaianpeserta'))->assertOk();

        $this->actingAs($peserta);
        $this->get(route('peserta.riwayat'))->assertOk();

        $this->actingAs($pembimbing);
        $this->get(route('pembimbing.absensi'))->assertOk();
    }

    public function test_mencabut_permission_memblokir_halaman_dan_aksi(): void
    {
        $penguji = $this->user('Penguji Uji', User::ROLE_PENGUJI);
        $peserta = $this->user('Peserta Uji', User::ROLE_PESERTA);

        $this->cabut(Akses::PENILAIAN_BERI, 'penguji');
        $this->cabut(Akses::ABSENSI_LIHAT, 'peserta');
        $this->cabut(Akses::LAPORAN_LIHAT, 'peserta');

        $this->actingAs($penguji);
        $this->get(route('pembimbing.penilaianpeserta'))->assertForbidden();

        $this->actingAs($peserta);
        $this->get(route('peserta.riwayat'))->assertForbidden();
        $this->get(route('peserta.laporan-harian'))->assertForbidden();
    }

    public function test_mencabut_permission_memblokir_aksi_penilaian_penguji(): void
    {
        $pembimbing = $this->user('Pembimbing Uji', User::ROLE_PEMBIMBING);
        $peserta = $this->user('Peserta Uji', User::ROLE_PESERTA);
        $this->beriPenugasan($pembimbing, $peserta, $pembimbing);
        $auto = KriteriaPenilaian::create([
            'kode' => 'KRT-1', 'nama' => 'Disiplin & Kehadiran', 'bobot' => 100,
            'aktif' => true, 'urutan' => 1, 'auto_absensi' => true,
        ]);

        $this->cabut(Akses::PENILAIAN_BERI, 'penguji');
        $this->actingAs($pembimbing);

        // Role penguji diblok memberi nilai lewat POST meski halamannya 403.
        $pembimbing->update(['role' => User::ROLE_PENGUJI]);
        $this->post(route('pembimbing.penilaian.store'), [
            'peserta_id' => $peserta->id,
            'kriteria' => [$auto->id => 80],
            'komentar' => 'Percobaan menilai tanpa izin.',
        ])->assertForbidden();
        $this->assertDatabaseCount('penilaian', 0);
    }

    public function test_mencabut_dashboard_admin_memblokir_dashboard_admin(): void
    {
        $admin = $this->user('Admin Uji', User::ROLE_ADMIN);
        $this->cabut(Akses::DASHBOARD_ADMIN, 'admin');

        $this->actingAs($admin);
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_item_basi_di_matriks_tersimpan_otomatis_gugur(): void
    {
        // Simulasikan matriks lama yang masih memuat fitur yang sudah dihapus.
        Pengaturan::simpan('permission_matrix', [
            ['grup' => 'Dashboard', 'items' => [
                ['key' => Akses::DASHBOARD_ADMIN, 'label' => 'Lihat Dashboard Admin', 'admin' => true, 'pembimbing' => false, 'penguji' => false, 'peserta' => false],
                ['key' => Akses::DASHBOARD_PEMBIMBING, 'label' => 'Lihat Dashboard Pembimbing', 'admin' => true, 'pembimbing' => true, 'penguji' => true, 'peserta' => false],
            ]],
            ['grup' => 'Sistem', 'items' => [
                ['key' => 'lama.periode_institusi', 'label' => 'Manajemen periode & institusi', 'admin' => true, 'pembimbing' => false, 'penguji' => false, 'peserta' => false],
                ['key' => Akses::SISTEM_PENGATURAN, 'label' => 'Pengaturan sistem & role', 'admin' => true, 'pembimbing' => false, 'penguji' => false, 'peserta' => false],
            ]],
        ], 'sistem', 'Matriks permission');

        $matriks = Akses::matriks();
        foreach ($matriks as $grup) {
            foreach ($grup['items'] as $item) {
                $this->assertNotSame('Manajemen periode & institusi', $item['label']);
            }
        }
        // Group default yang hilang dari data tersimpan tetap tampil dengan flag bawaan.
        $grupAktivitas = array_values(array_filter(
            $matriks, fn (array $g): bool => $g['grup'] === 'Aktivitas peserta',
        ))[0];
        $this->assertTrue($grupAktivitas['items'][0]['pembimbing']);
        // Flag admin pada item yang masih ada tetap dipertahankan.
        $grupSistem = array_values(array_filter(
            $matriks, fn (array $g): bool => $g['grup'] === 'Sistem',
        ))[0];
        $this->assertTrue($grupSistem['items'][0]['admin']);
    }

    public function test_menu_sidebar_ikut_hilang_saat_permission_dicabut(): void
    {
        $peserta = $this->user('Peserta Uji', User::ROLE_PESERTA);
        $this->cabut(Akses::ABSENSI_LIHAT, 'peserta');
        $this->cabut(Akses::LAPORAN_LIHAT, 'peserta');

        $this->actingAs($peserta);
        $this->get(route('peserta.dashboard'))
            ->assertOk()
            ->assertDontSee('Riwayat kehadiran')
            ->assertSee('Sertifikat');
    }

    /** Ubah satu flag role pada matriks tersimpan. */
    private function cabut(string $kunci, string $role): void
    {
        $matriks = Akses::matriks();
        foreach ($matriks as &$grup) {
            foreach ($grup['items'] as &$item) {
                if (($item['key'] ?? '') === $kunci) {
                    $item[$role] = false;
                }
            }
        }
        Pengaturan::simpan('permission_matrix', $matriks, 'sistem', 'Matriks permission');
    }

    private function user(string $nama, string $role): User
    {
        return User::factory()->create(['nama_lengkap' => $nama, 'role' => $role, 'status' => 'aktif']);
    }

    private function beriPenugasan(User $pembimbing, User $peserta, User $penguji): void
    {
        DataDiri::create([
            'user_id' => $pembimbing->id, 'nik' => '1234567890123001', 'nama_lengkap' => $pembimbing->name,
            'tempat_lahir' => 'Medan', 'tanggal_lahir' => '1990-01-01', 'alamat' => 'Medan',
            'jenis_kelamin' => 'L', 'email' => $pembimbing->email, 'no_hp' => '081234560001',
        ]);
        $periode = Periode::create([
            'kode' => 'uji-perm', 'nama' => 'Periode Uji Permission',
            'tanggal_mulai' => '2026-11-16', 'tanggal_selesai' => '2026-11-30', 'status' => 'aktif',
        ]);
        DataMagang::create([
            'user_id' => $peserta->id, 'pembimbing_id' => $pembimbing->id, 'penguji_id' => $penguji->id,
            'periode_id' => $periode->id, 'nis_nim' => '2199001', 'institusi' => 'Kampus Uji',
            'prodi' => 'Informatika', 'penempatan' => 'Medan', 'bidang' => 'TI',
            'periode' => $periode->nama, 'status' => 'aktif',
        ]);
    }
}
