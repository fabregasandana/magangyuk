<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Fitur template sertifikat: admin dapat mengunggah/mengganti/menghapus
 * gambar template yang dipakai sebagai latar cetak sertifikat.
 */
class SertifikatTemplateTest extends TestCase
{
    use RefreshDatabase;

    /** PNG 1x1 valid, karena ekstensi GD tidak tersedia di CLI. */
    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('template.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));
    }

    public function test_admin_bisa_mengunggah_dan_mengganti_template_sertifikat(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => 'aktif']);
        $this->actingAs($admin);

        $this->post(route('admin.sertifikat.template'), ['template' => $this->foto()])
            ->assertRedirect()
            ->with('success');

        $lama = (string) Pengaturan::ambil('sertifikat_template');
        $this->assertNotSame('', $lama);
        Storage::disk('public')->assertExists($lama);

        // Unggah ulang: berkas lama terhapus, pengaturan menunjuk berkas baru.
        $this->post(route('admin.sertifikat.template'), ['template' => $this->foto()])
            ->assertRedirect()
            ->with('success');

        Storage::disk('public')->assertMissing($lama);
        $this->assertNotSame($lama, (string) Pengaturan::ambil('sertifikat_template'));
    }

    public function test_template_sertifikat_bisa_dihapus(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => 'aktif']);
        $this->actingAs($admin);

        $this->post(route('admin.sertifikat.template.hapus'))
            ->assertRedirect()
            ->with('error');

        $this->post(route('admin.sertifikat.template'), ['template' => $this->foto()])
            ->assertRedirect();

        $path = (string) Pengaturan::ambil('sertifikat_template');

        $this->post(route('admin.sertifikat.template.hapus'))
            ->assertRedirect()
            ->with('success');

        Storage::disk('public')->assertMissing($path);
        $this->assertNull(Pengaturan::ambil('sertifikat_template'));
    }

    public function test_berkas_non_gambar_ditolak(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => 'aktif']);
        $this->actingAs($admin);

        $this->post(route('admin.sertifikat.template'), [
            'template' => UploadedFile::fake()->create('data.pdf', 100),
        ])->assertSessionHasErrors('template');

        $this->assertNull(Pengaturan::ambil('sertifikat_template'));
    }
}
