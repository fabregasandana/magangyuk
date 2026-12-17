<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Fitur foto profil (avatar) untuk semua role: peserta, pembimbing/penguji,
 * dan admin — termasuk halaman profil admin yang baru.
 */
class ProfilAvatarTest extends TestCase
{
    use RefreshDatabase;

    /** PNG 1x1 valid (byte content), karena ekstensi GD tidak tersedia di CLI. */
    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    }

    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', $this->png());
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_peserta_bisa_mengunggah_foto_profil(): void
    {
        Storage::fake('public');

        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        $this->actingAs($peserta);

        $this->post(route('peserta.profil.foto'), [
            'foto' => $this->foto(),
        ])->assertRedirect()->with('success');

        $peserta->refresh();

        $this->assertNotNull($peserta->avatar_path);
        Storage::disk('public')->assertExists($peserta->avatar_path);
        $this->assertStringStartsWith('avatar/', $peserta->avatar_path);
    }

    public function test_berkas_non_gambar_ditolak_dan_avatar_lama_terhapus(): void
    {
        Storage::fake('public');

        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        $peserta->simpanAvatar($this->foto());
        $lama = $peserta->avatar_path;

        $this->actingAs($peserta);

        $this->post(route('peserta.profil.foto'), [
            'foto' => UploadedFile::fake()->create('dokumen.pdf', 100),
        ])->assertSessionHasErrors('foto');

        Storage::disk('public')->assertExists($lama);
        $this->assertSame($lama, $peserta->fresh()->avatar_path);

        // Ganti foto: berkas lama harus ikut terhapus.
        $peserta->simpanAvatar($this->foto());

        Storage::disk('public')->assertMissing($lama);
        $this->assertNotSame($lama, $peserta->fresh()->avatar_path);
    }

    public function test_foto_profil_bisa_dihapus_semua_role(): void
    {
        Storage::fake('public');

        foreach ([
            User::ROLE_PESERTA => 'peserta.profil.foto.hapus',
            User::ROLE_PEMBIMBING => 'pembimbing.profile.foto.hapus',
            User::ROLE_ADMIN => 'admin.profil.foto.hapus',
        ] as $role => $route) {
            $user = User::factory()->create(['role' => $role, 'status' => 'aktif']);
            $user->simpanAvatar($this->foto());
            $path = $user->avatar_path;
            $this->actingAs($user);

            $this->post(route($route))
                ->assertRedirect()
                ->with('success');

            $this->assertNull($user->fresh()->avatar_path);
            Storage::disk('public')->assertMissing($path);

            auth()->logout();
        }
    }

    public function test_hapus_tanpa_foto_tetap_ditolak_aman(): void
    {
        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        $this->actingAs($peserta);

        $this->post(route('peserta.profil.foto.hapus'))->assertRedirect()->with('error');

        $this->assertNull($peserta->fresh()->avatar_path);
    }

    public function test_pembimbing_bisa_mengunggah_foto_profil(): void
    {
        Storage::fake('public');

        $mentor = User::factory()->create(['role' => User::ROLE_PEMBIMBING, 'status' => 'aktif']);
        $this->actingAs($mentor);

        $this->post(route('pembimbing.profile.foto'), [
            'foto' => $this->foto(),
        ])->assertRedirect()->with('success');

        $mentor->refresh();

        $this->assertNotNull($mentor->avatar_path);
        Storage::disk('public')->assertExists($mentor->avatar_path);
    }

    public function test_admin_punya_halaman_profil_dengan_upload_foto(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => 'aktif']);
        $this->actingAs($admin);

        $this->get(route('admin.profil'))
            ->assertOk()
            ->assertSee('Profil Admin')
            ->assertSee('Keamanan Akun');

        $this->post(route('admin.profil.foto'), [
            'foto' => $this->foto(),
        ])->assertRedirect()->with('success');

        $admin->refresh();

        $this->assertNotNull($admin->avatar_path);
        Storage::disk('public')->assertExists($admin->avatar_path);
    }
}
