<?php

namespace Tests\Feature;

use App\Models\CmsKonten;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_menampilkan_seluruh_section_dari_cms(): void
    {
        CmsKonten::create([
            'jenis' => 'hero',
            'judul' => 'Magang Komdigi 2026',
            'slug' => 'hero-magang',
            'payload' => [
                'badge' => 'Badge Dari CMS',
                'judul' => 'Judul Hero Dari CMS',
                'subjudul' => 'Subjudul dari CMS',
                'tombol1' => 'Masuk',
                'link1' => '/login',
            ],
            'status' => 'aktif',
            'published_at' => now(),
        ]);

        CmsKonten::create([
            'jenis' => 'tentang',
            'judul' => 'Judul Tentang Dari CMS',
            'slug' => 'tentang-cms',
            'payload' => [
                'kicker' => 'Kicker Tentang',
                'deskripsi' => 'Deskripsi tentang dari CMS',
                'kartu' => [
                    ['judul' => 'Kartu Satu', 'deskripsi' => 'Isi kartu satu', 'link_teks' => 'Buka', 'link' => '#kegiatan'],
                    ['judul' => 'Kartu Dua', 'deskripsi' => 'Isi kartu dua', 'link_teks' => 'Lihat', 'link' => '#dokumentasi'],
                    ['judul' => 'Kartu Tiga', 'deskripsi' => 'Isi kartu tiga', 'link_teks' => 'Jelajahi', 'link' => '#kegiatan'],
                ],
            ],
            'status' => 'aktif',
            'published_at' => now(),
        ]);

        CmsKonten::create([
            'jenis' => 'alur',
            'judul' => 'Judul Alur Dari CMS',
            'slug' => 'alur-cms',
            'payload' => [
                'tahap' => [
                    ['judul' => 'Tahap Satu', 'deskripsi' => 'Isi tahap satu'],
                    ['judul' => 'Tahap Dua', 'deskripsi' => 'Isi tahap dua'],
                    ['judul' => 'Tahap Tiga', 'deskripsi' => 'Isi tahap tiga'],
                    ['judul' => 'Tahap Empat', 'deskripsi' => 'Isi tahap empat'],
                ],
            ],
            'status' => 'aktif',
            'published_at' => now(),
        ]);

        CmsKonten::create([
            'jenis' => 'pengumuman',
            'judul' => 'Info Penting',
            'slug' => 'pengumuman-info-penting',
            'payload' => ['deskripsi' => 'Teks berjalan dari CMS'],
            'status' => 'aktif',
            'published_at' => now(),
        ]);

        CmsKonten::create([
            'jenis' => 'cta',
            'judul' => 'Judul CTA Dari CMS',
            'slug' => 'cta-cms',
            'payload' => ['eyebrow' => 'Kicker CTA', 'deskripsi' => 'Deskripsi CTA dari CMS'],
            'status' => 'aktif',
            'published_at' => now(),
        ]);

        CmsKonten::create([
            'jenis' => 'footer',
            'judul' => 'Footer',
            'slug' => 'footer',
            'payload' => ['deskripsi' => 'Deskripsi footer dari CMS', 'alamat' => 'Alamat Dari CMS', 'copyright' => '© 2026 Uji Coba'],
            'status' => 'aktif',
            'published_at' => now(),
        ]);

        $respon = $this->get('/');

        $respon->assertOk()
            ->assertSee('Badge Dari CMS', false)
            ->assertSee('Judul Hero Dari CMS', false)
            ->assertSee('Judul Tentang Dari CMS', false)
            ->assertSee('Kartu Satu', false)
            ->assertSee('Judul Alur Dari CMS', false)
            ->assertSee('Tahap Empat', false)
            ->assertSee('Teks berjalan dari CMS', false)
            ->assertSee('Judul CTA Dari CMS', false)
            ->assertSee('Deskripsi footer dari CMS', false)
            ->assertSee('Alamat Dari CMS', false)
            // Countdown & popup sudah dihapus — tidak boleh muncul lagi.
            ->assertDontSee('countdown')
            ->assertDontSee('data-popup');
    }

    public function test_pengumuman_kadaluarsa_dan_nonaktif_tidak_tampil(): void
    {
        CmsKonten::create([
            'jenis' => 'pengumuman',
            'judul' => 'Pengumuman Kadaluarsa',
            'slug' => 'pengumuman-kadaluarsa',
            'payload' => [
                'deskripsi' => 'Sudah lewat',
                'tanggal_mulai' => now()->subDays(10)->toDateString(),
                'tanggal_selesai' => now()->subDay()->toDateString(),
            ],
            'status' => 'aktif',
            'published_at' => now(),
        ]);

        CmsKonten::create([
            'jenis' => 'pengumuman',
            'judul' => 'Pengumuman Nonaktif',
            'slug' => 'pengumuman-nonaktif',
            'payload' => ['deskripsi' => 'Masih draft'],
            'status' => 'nonaktif',
            'published_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Sudah lewat', false)
            ->assertDontSee('Masih draft', false);
    }

    public function test_badge_hero_tidak_mengulang_judul(): void
    {
        CmsKonten::create([
            'jenis' => 'hero',
            'judul' => 'Magang Kominfo',
            'slug' => 'hero-magang',
            'payload' => [
                'judul' => 'Magang Kominfo',
                'subjudul' => 'Subjudul hero',
            ],
            'status' => 'aktif',
            'published_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Program MagangYuk 2026', false)
            ->assertSee('Magang Kominfo', false);
    }

    public function test_landing_tetap_tampil_bila_cms_kosong(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Belajar hari ini', false)
            ->assertSee('Kegiatan terbaru', false);
    }

    public function test_admin_bisa_menyimpan_dan_menghapus_pengumuman(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('admin.cms.store'), [
                'jenis' => 'pengumuman',
                'judul' => 'Pengumuman Uji',
                'deskripsi' => 'Deskripsi uji',
                'status' => 'aktif',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $konten = CmsKonten::query()
            ->where('jenis', 'pengumuman')
            ->where('judul', 'Pengumuman Uji')
            ->first();
        $this->assertNotNull($konten);
        $this->assertSame('Deskripsi uji', $konten->payload['deskripsi']);

        $this->actingAs($admin)
            ->post(route('admin.cms.delete'), ['jenis' => 'pengumuman', 'id' => $konten->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('cms_konten', ['id' => $konten->id]);
    }

    public function test_admin_bisa_menyimpan_section_tunggal_tentang(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);

        $this->actingAs($admin)
            ->post(route('admin.cms.store'), [
                'jenis' => 'tentang',
                'kicker' => 'Kicker Baru',
                'judul' => 'Judul Tentang Baru',
                'deskripsi' => 'Deskripsi baru',
                'kartu' => [
                    ['judul' => 'K1', 'deskripsi' => 'D1', 'link_teks' => 'T1', 'link' => '#a'],
                    ['judul' => 'K2', 'deskripsi' => 'D2', 'link_teks' => 'T2', 'link' => '#b'],
                    ['judul' => 'K3', 'deskripsi' => 'D3', 'link_teks' => 'T3', 'link' => '#c'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $konten = CmsKonten::query()->where('jenis', 'tentang')->first();
        $this->assertNotNull($konten);
        $this->assertSame('Judul Tentang Baru', $konten->payload['judul']);
        $this->assertCount(3, $konten->payload['kartu']);
    }
}
