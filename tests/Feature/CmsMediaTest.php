<?php

namespace Tests\Feature;

use App\Models\CmsKonten;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * CMS landing: simpan seluruh jenis section, unggah/hapus media, dan
 * normalisasi URL gambar yang dipakai halaman publik.
 */
class CmsMediaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('public');
        $this->admin = User::factory()->create([
            'nama_lengkap' => 'Admin CMS',
            'role' => User::ROLE_ADMIN,
            'status' => 'aktif',
        ]);
        $this->actingAs($this->admin);
    }

    public function test_admin_bisa_menyimpan_hero_tentang_alur_cta_dan_footer(): void
    {
        $this->post(route('admin.cms.store'), [
            'jenis' => 'hero',
            'badge' => 'Badge Uji',
            'judul' => 'Judul Hero Uji',
            'subjudul' => 'Subjudul hero',
            'tombol1' => 'Masuk',
            'link1' => '/login',
            'tombol2' => 'Info',
            'link2' => '#tentang',
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $hero = CmsKonten::where('jenis', 'hero')->sole();
        $this->assertSame('Judul Hero Uji', $hero->judul);
        $this->assertSame('Badge Uji', $hero->payload['badge']);
        $this->assertSame('Subjudul hero', $hero->payload['subjudul']);
        $this->assertSame('/login', $hero->payload['link1']);
        $this->assertSame($this->admin->id, $hero->user_id);

        // Simpan ulang hero: tetap satu baris, isi diperbarui.
        $this->post(route('admin.cms.store'), [
            'jenis' => 'hero',
            'judul' => 'Judul Hero Diperbarui',
            'subjudul' => 'Subjudul baru',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame(1, CmsKonten::where('jenis', 'hero')->count());
        $hero->refresh();
        $this->assertSame('Judul Hero Diperbarui', $hero->judul);
        $this->assertSame('Judul Hero Diperbarui', $hero->payload['judul']);

        $this->post(route('admin.cms.store'), [
            'jenis' => 'tentang',
            'kicker' => 'Kicker Tentang',
            'judul' => 'Judul Tentang Uji',
            'deskripsi' => 'Deskripsi tentang uji',
            'kartu' => [
                ['judul' => 'Kartu A', 'deskripsi' => 'Isi A', 'link_teks' => 'Buka A', 'link' => '#a'],
                ['judul' => 'Kartu B', 'deskripsi' => 'Isi B', 'link_teks' => 'Buka B', 'link' => '#b'],
                ['judul' => 'Kartu C', 'deskripsi' => 'Isi C', 'link_teks' => 'Buka C', 'link' => '#c'],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $tentang = CmsKonten::where('jenis', 'tentang')->sole();
        $this->assertSame('Kicker Tentang', $tentang->payload['kicker']);
        $this->assertCount(3, $tentang->payload['kartu']);
        $this->assertSame('Kartu B', $tentang->payload['kartu'][1]['judul']);

        $this->post(route('admin.cms.store'), [
            'jenis' => 'alur',
            'kicker' => 'Kicker Alur',
            'judul' => 'Judul Alur Uji',
            'deskripsi' => 'Deskripsi alur uji',
            'tahap' => [
                ['judul' => 'Tahap 1', 'deskripsi' => 'D1'],
                ['judul' => 'Tahap 2', 'deskripsi' => 'D2'],
                ['judul' => 'Tahap 3', 'deskripsi' => 'D3'],
                ['judul' => 'Tahap 4', 'deskripsi' => 'D4'],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $alur = CmsKonten::where('jenis', 'alur')->sole();
        $this->assertCount(4, $alur->payload['tahap']);
        $this->assertSame('Tahap 4', $alur->payload['tahap'][3]['judul']);

        $this->post(route('admin.cms.store'), [
            'jenis' => 'cta',
            'eyebrow' => 'Eyebrow CTA',
            'judul' => 'Judul CTA Uji',
            'deskripsi' => 'Deskripsi CTA uji',
            'tombol1' => 'Daftar',
            'link1' => '/login',
            'tombol2' => 'Kontak',
            'link2' => '#footer',
            'catatan' => 'Catatan CTA',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $cta = CmsKonten::where('jenis', 'cta')->sole();
        $this->assertSame('Eyebrow CTA', $cta->payload['eyebrow']);
        $this->assertSame('Catatan CTA', $cta->payload['catatan']);
        $this->assertSame('#footer', $cta->payload['link2']);

        $this->post(route('admin.cms.store'), [
            'jenis' => 'footer',
            'judul' => 'Footer',
            'deskripsi' => 'Deskripsi footer uji',
            'alamat' => 'Alamat Footer Uji',
            'copyright' => '© 2026 MagangYuk Uji',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $footer = CmsKonten::where('jenis', 'footer')->sole();
        $this->assertSame('Deskripsi footer uji', $footer->payload['deskripsi']);
        $this->assertSame('Alamat Footer Uji', $footer->payload['alamat']);
        $this->assertSame('© 2026 MagangYuk Uji', $footer->payload['copyright']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Judul Hero Diperbarui', false)
            ->assertSee('Kartu B', false)
            ->assertSee('Tahap 4', false)
            ->assertSee('Judul CTA Uji', false)
            ->assertSee('Alamat Footer Uji', false)
            ->assertSee('© 2026 MagangYuk Uji', false);
    }

    public function test_admin_bisa_mengunggah_cover_kegiatan_dan_tampil_di_landing(): void
    {
        $this->post(route('admin.cms.store'), [
            'jenis' => 'kegiatan',
            'judul' => 'Kegiatan Bercover',
            'deskripsi' => 'Deskripsi kegiatan uji',
            'tanggal' => '2026-11-20',
            'kategori' => 'Seminar',
            'status' => 'publish',
            'cover' => $this->foto('cover.png'),
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $konten = CmsKonten::where('jenis', 'kegiatan')->sole();
        $this->assertSame('Kegiatan Bercover', $konten->judul);
        $this->assertSame('aktif', $konten->status);
        $this->assertSame('Seminar', $konten->kategori);
        $this->assertSame('Deskripsi kegiatan uji', $konten->payload['deskripsi'] ?? null);
        $this->assertSame('publish', $konten->payload['status_form'] ?? null);

        $pathLama = (string) $konten->gambar_path;
        $this->assertStringStartsWith('cms/kegiatan/', $pathLama);
        Storage::disk('public')->assertExists($pathLama);

        $this->get('/')
            ->assertOk()
            ->assertSee('Kegiatan Bercover', false)
            ->assertSee(Storage::disk('public')->url($pathLama), false);

        // Ganti cover: berkas lama terhapus, berkas baru tersimpan.
        $this->post(route('admin.cms.store'), [
            'jenis' => 'kegiatan',
            'id' => $konten->id,
            'judul' => 'Kegiatan Diperbarui',
            'deskripsi' => 'Deskripsi baru',
            'tanggal' => '2026-11-21',
            'kategori' => 'Workshop',
            'status' => 'draft',
            'cover' => $this->foto('cover-baru.png'),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $konten->refresh();
        $this->assertSame('Kegiatan Diperbarui', $konten->judul);
        $this->assertSame('nonaktif', $konten->status);
        $this->assertNotSame($pathLama, $konten->gambar_path);
        Storage::disk('public')->assertMissing($pathLama);
        Storage::disk('public')->assertExists($konten->gambar_path);

        $this->get('/')->assertOk()->assertDontSee('Kegiatan Diperbarui', false);
    }

    public function test_upload_dan_hapus_dokumentasi_ikut_menghapus_berkas(): void
    {
        $this->post(route('admin.cms.store'), [
            'jenis' => 'dokumentasi',
            'judul' => 'Dokumentasi Uji',
            'kategori' => 'Kegiatan',
            'tanggal' => '2026-11-22',
            'foto' => [$this->foto('satu.png'), $this->foto('dua.png')],
        ])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('success');

        $daftar = CmsKonten::where('jenis', 'dokumentasi')->orderBy('id')->get();
        $this->assertCount(2, $daftar);

        foreach ($daftar as $dok) {
            $this->assertSame('Dokumentasi Uji', $dok->judul);
            $this->assertSame('Kegiatan', $dok->kategori);
            $this->assertStringStartsWith('cms/dokumentasi/', (string) $dok->gambar_path);
            Storage::disk('public')->assertExists($dok->gambar_path);
            $this->assertNotEmpty($dok->payload['nama_file'] ?? null);
        }

        $pertama = $daftar->first();
        $kedua = $daftar->last();

        $this->get('/')
            ->assertOk()
            ->assertSee('Dokumentasi Uji', false)
            ->assertSee(Storage::disk('public')->url($pertama->gambar_path), false);

        $this->post(route('admin.cms.delete'), [
            'jenis' => 'dokumentasi',
            'id' => $pertama->id,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseMissing('cms_konten', ['id' => $pertama->id]);
        Storage::disk('public')->assertMissing($pertama->gambar_path);
        $this->assertDatabaseHas('cms_konten', ['id' => $kedua->id]);
        Storage::disk('public')->assertExists($kedua->gambar_path);
    }

    public function test_url_gambar_landing_dinormalisasi(): void
    {
        CmsKonten::create([
            'jenis' => 'kegiatan',
            'judul' => 'Kegiatan URL Absolut',
            'slug' => 'kegiatan-url-absolut',
            'gambar_path' => 'https://cdn.example.com/kegiatan.jpg',
            'status' => 'aktif',
            'published_at' => now(),
        ]);
        CmsKonten::create([
            'jenis' => 'kegiatan',
            'judul' => 'Kegiatan Path Lama',
            'slug' => 'kegiatan-path-lama',
            'gambar_path' => 'images/alip2.jpg',
            'status' => 'aktif',
            'published_at' => now()->subMinute(),
        ]);
        CmsKonten::create([
            'jenis' => 'dokumentasi',
            'judul' => 'Dokumentasi Storage',
            'slug' => 'dokumentasi-storage',
            'gambar_path' => 'cms/dokumentasi/foto-uji.png',
            'status' => 'aktif',
            'published_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('https://cdn.example.com/kegiatan.jpg', false)
            ->assertSee(asset('images/alip2.jpg'), false)
            ->assertSee(Storage::disk('public')->url('cms/dokumentasi/foto-uji.png'), false)
            ->assertDontSee('http://localhost/http', false);
    }

    public function test_fallback_dokumentasi_tidak_dibungkus_asset_ganda(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(asset('images/alip5.jpeg'), false)
            ->assertDontSee('http://localhost/http', false);
    }

    /** PNG 1x1 valid karena ekstensi GD tidak tersedia di CLI. */
    private function png(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    }

    private function foto(string $nama): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, $this->png());
    }
}
