<?php

namespace Tests\Feature;

use App\Models\CmsKonten;
use App\Models\DataMagang;
use App\Models\KriteriaPenilaian;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Semua aksi hapus harus mengembalikan pengguna ke halaman asal (bukan
 * bergantung pada Referer/session previous URL yang bisa kosong).
 */
class HapusRedirectTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function foto(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('foto.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => 'aktif']);
        $this->actingAs($admin);

        return $admin;
    }

    public function test_hapus_peserta_kembali_ke_manajemen_peserta(): void
    {
        $this->admin();

        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA, 'status' => 'aktif']);
        $magang = DataMagang::create([
            'user_id' => $peserta->id,
            'id_kode' => 'MKD-UJI-1',
            'nis_nim' => '999001',
            'institusi' => 'Kampus Uji',
            'prodi' => 'Informatika',
            'penempatan' => 'Medan',
            'bidang' => 'Aplikasi Informatika',
            'periode' => '2026',
            'status' => 'aktif',
        ]);

        $this->from(route('admin.cms'))
            ->post(route('admin.peserta.delete'), ['id' => $magang->id_kode])
            ->assertRedirect(route('admin.manajemen-peserta'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $peserta->id]);
    }

    public function test_hapus_penilai_kembali_ke_manajemen_penilai(): void
    {
        $this->admin();

        $penguji = User::factory()->create(['role' => User::ROLE_PENGUJI, 'status' => 'aktif']);

        $this->from(route('admin.cms'))
            ->post(route('admin.penilai.delete'), ['id' => 'PGJ-'.$penguji->id])
            ->assertRedirect(route('admin.manajemen-penilai'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $penguji->id]);
    }

    public function test_hapus_kriteria_kembali_ke_kelola_penilaian(): void
    {
        $this->admin();

        $kriteria = KriteriaPenilaian::create([
            'kode' => 'KRT-UJI',
            'nama' => 'Kriteria Uji',
            'bobot' => 10,
            'aktif' => true,
            'urutan' => 1,
        ]);

        $this->from(route('admin.cms'))
            ->post(route('admin.kriteria.delete'), ['id' => $kriteria->kode])
            ->assertRedirect(route('admin.kelola-penilaian'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('kriteria_penilaian', ['id' => $kriteria->id]);
    }

    public function test_hapus_cms_kembali_ke_halaman_cms(): void
    {
        $this->admin();

        $konten = CmsKonten::create([
            'jenis' => 'pengumuman',
            'judul' => 'Pengumuman Uji Hapus',
            'slug' => 'pengumuman-uji-hapus',
            'isi' => 'Isi pengumuman',
            'payload' => ['deskripsi' => 'Deskripsi'],
            'status' => 'aktif',
            'urutan' => 1,
        ]);

        $this->from(route('admin.manajemen-peserta'))
            ->post(route('admin.cms.delete'), ['jenis' => 'pengumuman', 'id' => $konten->id])
            ->assertRedirect(route('admin.cms'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('cms_konten', ['id' => $konten->id]);
    }

    public function test_hapus_template_sertifikat_kembali_ke_feature_pendukung(): void
    {
        Storage::fake('public');
        $this->admin();

        Pengaturan::simpan('sertifikat_template', 'sertifikat/template-uji.png');
        Storage::disk('public')->put('sertifikat/template-uji.png', 'gambar');

        $this->from(route('admin.cms'))
            ->post(route('admin.sertifikat.template.hapus'))
            ->assertRedirect(route('admin.feature-pendukung'))
            ->assertSessionHas('success');

        $this->assertNull(Pengaturan::ambil('sertifikat_template'));
        Storage::disk('public')->assertMissing('sertifikat/template-uji.png');
    }

    public function test_hapus_feature_kembali_ke_feature_pendukung(): void
    {
        $this->admin();

        $this->from(route('admin.cms'))
            ->post(route('admin.feature.delete'), ['jenis' => 'periode', 'id' => 1])
            ->assertRedirect(route('admin.feature-pendukung'))
            ->assertSessionHas('error');
    }

    public function test_hapus_foto_profil_kembali_ke_halaman_profil_masing_masing_role(): void
    {
        Storage::fake('public');

        foreach ([
            User::ROLE_ADMIN => ['admin.profil.foto.hapus', 'admin.profil'],
            User::ROLE_PEMBIMBING => ['pembimbing.profile.foto.hapus', 'pembimbing.profile'],
            User::ROLE_PESERTA => ['peserta.profil.foto.hapus', 'peserta.profil'],
        ] as $role => [$routeAksi, $routeProfil]) {
            $user = User::factory()->create(['role' => $role, 'status' => 'aktif']);
            $user->simpanAvatar($this->foto());
            $path = $user->avatar_path;
            $this->actingAs($user);

            $this->from(route('admin.cms'))
                ->post(route($routeAksi))
                ->assertRedirect(route($routeProfil))
                ->assertSessionHas('success');

            $this->assertNull($user->fresh()->avatar_path);
            Storage::disk('public')->assertMissing($path);

            auth()->logout();
        }
    }
}
