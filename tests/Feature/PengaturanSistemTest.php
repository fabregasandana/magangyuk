<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\User;
use App\Support\Akses;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Fitur pendukung admin: pengaturan umum, keamanan, role, matriks permission
 * beserta penegakannya, dan penyimpanan pengaturan generik.
 */
class PengaturanSistemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = User::factory()->create([
            'nama_lengkap' => 'Admin Pengaturan',
            'role' => User::ROLE_ADMIN,
            'status' => 'aktif',
        ]);
        $this->actingAs($this->admin);
    }

    public function test_admin_bisa_menyimpan_pengaturan_umum(): void
    {
        $this->post(route('admin.feature.store'), [
            'jenis' => 'umum',
            'nama_sistem' => 'MagangYuk Uji',
            'email_admin' => 'admin.uji@example.com',
            'min_skor' => 70,
            'min_kehadiran' => 75,
            'maks_peserta_per_pembimbing' => 5,
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('MagangYuk Uji', Pengaturan::ambil('nama_sistem'));
        $this->assertSame('admin.uji@example.com', Pengaturan::ambil('email_admin'));
        $this->assertSame(70, Pengaturan::ambil('min_skor'));
        $this->assertSame(75, Pengaturan::ambil('min_kehadiran'));
        $this->assertSame(5, Pengaturan::ambil('maks_peserta_per_pembimbing'));

        $this->get(route('admin.feature-pendukung'))
            ->assertOk()
            ->assertSee('MagangYuk Uji', false);
    }

    public function test_admin_bisa_menyimpan_pengaturan_keamanan_dan_validasi_timeout(): void
    {
        $this->post(route('admin.feature.store'), [
            'jenis' => 'keamanan',
            'keamanan' => ['two_factor' => '1'],
            'session_timeout' => '2 jam',
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertTrue(Pengaturan::ambil('two_factor'));
        $this->assertFalse(Pengaturan::ambil('force_password'));
        $this->assertSame('2 jam', Pengaturan::ambil('session_timeout'));
        $this->assertSame(120, Pengaturan::ambil('session_timeout_menit'));

        $this->from(route('admin.feature-pendukung'))
            ->post(route('admin.feature.store'), [
                'jenis' => 'keamanan',
                'session_timeout' => '5 jam',
            ])
            ->assertRedirect(route('admin.feature-pendukung'))
            ->assertSessionHasErrors('session_timeout');

        $this->assertSame('2 jam', Pengaturan::ambil('session_timeout'));
    }

    public function test_admin_bisa_menyimpan_role_bawaan_dan_kustom(): void
    {
        $this->post(route('admin.feature.store'), [
            'jenis' => 'role',
            'id' => 'admin',
            'nama' => 'Admin',
            'slug' => 'admin',
            'deskripsi' => 'Administrator utama',
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $deskripsi = Pengaturan::ambil('role_deskripsi');
        $this->assertIsArray($deskripsi);
        $this->assertSame('Administrator utama', $deskripsi['admin'] ?? null);

        $this->post(route('admin.feature.store'), [
            'jenis' => 'role',
            'nama' => 'Mentor Khusus',
            'slug' => 'mentor-khusus',
            'deskripsi' => 'Role tambahan uji',
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $tambahan = Pengaturan::ambil('role_tambahan');
        $this->assertIsArray($tambahan);
        $this->assertCount(1, $tambahan);
        $this->assertSame('mentor-khusus', $tambahan[0]['slug']);
        $this->assertSame('Mentor Khusus', $tambahan[0]['nama']);
        $this->assertSame('Role tambahan uji', $tambahan[0]['deskripsi']);

        $this->post(route('admin.feature.store'), [
            'jenis' => 'role',
            'id' => 'mentor-khusus',
            'nama' => 'Mentor Ahli',
            'slug' => 'mentor-khusus',
            'deskripsi' => 'Diperbarui',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $tambahan = Pengaturan::ambil('role_tambahan');
        $this->assertCount(1, $tambahan);
        $this->assertSame('Mentor Ahli', $tambahan[0]['nama']);
        $this->assertSame('Diperbarui', $tambahan[0]['deskripsi']);

        $this->get(route('admin.feature-pendukung'))
            ->assertOk()
            ->assertSee('Mentor Ahli', false);
    }

    public function test_admin_bisa_menyimpan_matriks_permission_dan_penegakannya(): void
    {
        $this->post(route('admin.feature.store'), [
            'jenis' => 'permission',
            'permission' => $this->matriksDenganFlag(Akses::DASHBOARD_ADMIN, 'admin', false),
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertFalse(Akses::punya(Akses::DASHBOARD_ADMIN, $this->admin));
        $this->get(route('admin.dashboard'))->assertForbidden();

        // Flag lain tetap dipertahankan.
        $matriks = Akses::matriks();
        $this->assertTrue($matriks[0]['items'][1]['admin']);
        $this->assertFalse($matriks[0]['items'][0]['pembimbing']);

        $this->post(route('admin.feature.store'), [
            'jenis' => 'permission',
            'permission' => $this->matriksDenganFlag(Akses::SISTEM_PENGATURAN, 'admin', false),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertFalse(Akses::punya(Akses::SISTEM_PENGATURAN, $this->admin));

        $this->post(route('admin.feature.store'), [
            'jenis' => 'umum',
            'nama_sistem' => 'Tidak Boleh Tersimpan',
            'email_admin' => 'admin@example.com',
            'min_skor' => 70,
            'min_kehadiran' => 75,
            'maks_peserta_per_pembimbing' => 5,
        ])->assertForbidden();

        $this->assertNull(Pengaturan::ambil('nama_sistem'));
    }

    public function test_admin_bisa_menyimpan_pengaturan_generik(): void
    {
        $this->post(route('admin.pengaturan.store'), [
            'key' => 'tema_default',
            'value' => 'gelap',
            'grup' => 'tampilan',
            'label' => 'Tema default',
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('gelap', Pengaturan::ambil('tema_default'));
        $this->assertDatabaseHas('pengaturan', ['key' => 'tema_default', 'grup' => 'tampilan', 'label' => 'Tema default']);

        $this->from(route('admin.feature-pendukung'))
            ->post(route('admin.pengaturan.store'), [
                'key' => 'tema default',
                'value' => 'terang',
            ])
            ->assertRedirect(route('admin.feature-pendukung'))
            ->assertSessionHasErrors('key');
    }

    /**
     * Bentuk array permission[...] sesuai struktur matriks default, dengan
     * satu flag role diubah.
     */
    private function matriksDenganFlag(string $kunci, string $role, bool $nilai): array
    {
        $kiriman = [];

        foreach (Akses::matriks() as $gi => $grup) {
            foreach ($grup['items'] as $ii => $item) {
                foreach (['admin', 'pembimbing', 'penguji', 'peserta'] as $r) {
                    $kiriman[$gi][$ii][$r] = (bool) $item[$r];
                }
                if ($item['key'] === $kunci) {
                    $kiriman[$gi][$ii][$role] = $nilai;
                }
            }
        }

        return $kiriman;
    }
}
