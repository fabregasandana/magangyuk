<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\CmsKonten;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Konten CMS landing page + contoh log aktivitas sistem.
 *
 * Semua baris memakai slug unik ber-prefix jenis agar tidak bentrok
 * dengan judul yang sama antar jenis konten.
 */
class CmsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->first();

        $this->hero($admin);
        $this->tentang($admin);
        $this->alur($admin);
        $this->kegiatan($admin);
        $this->dokumentasi($admin);
        $this->pengumuman($admin);
        $this->cta($admin);
        $this->footer($admin);
        $this->logAktivitas($admin);
    }

    private function simpan(string $jenis, string $judul, array $atribut, ?User $admin, int $urutan = 0): void
    {
        CmsKonten::updateOrCreate(
            ['jenis' => $jenis, 'slug' => $jenis.'-'.Str::slug($judul)],
            // $atribut di kiri agar override (status draft, published_at) menang.
            $atribut + [
                'judul' => $judul,
                'user_id' => $admin?->id,
                'urutan' => $urutan,
                'status' => 'aktif',
                'published_at' => now(),
            ],
        );
    }

    private function hero(?User $admin): void
    {
        $this->simpan('hero', 'MagangYuk 2026', [
            'payload' => [
                'badge' => 'Program MagangYuk 2026',
                'judul' => 'Belajar hari ini. Berkontribusi untuk esok.',
                'subjudul' => 'Ruang untuk mencatat perjalanan magang—dari absensi, laporan harian, bimbingan, hingga penilaian. Setiap proses punya tempatnya, setiap langkah terlihat.',
                'tombol1' => 'Masuk ke ruang magang',
                'link1' => '/login',
                'tombol2' => 'Jelajahi kegiatan',
                'link2' => '#kegiatan',
            ],
        ], $admin);
    }

    private function tentang(?User $admin): void
    {
        $this->simpan('tentang', 'Satu ruang. Tiga peran. Banyak cerita.', [
            'payload' => [
                'kicker' => 'Tentang program',
                'judul' => 'Satu ruang. Tiga peran. Banyak cerita.',
                'deskripsi' => 'Magang bukan hanya tentang menyelesaikan tugas. Ini ruang untuk mengenal dunia kerja, berkolaborasi, dan melihat kontribusimu tumbuh dari hari ke hari.',
                'kartu' => [
                    ['judul' => 'Belajar di lingkungan kerja nyata', 'deskripsi' => 'Kenali kegiatan MagangYuk 2026 melalui informasi dan cerita yang dipublikasikan di portal ini.', 'link_teks' => 'Kenali kegiatan kami', 'link' => '#kegiatan'],
                    ['judul' => 'Berkembang bersama tim', 'deskripsi' => 'Peserta mencatat proses belajar, pembimbing memberi arahan, dan admin menjaga program tetap berjalan rapi.', 'link_teks' => 'Akses ruang anggota', 'link' => '/login'],
                    ['judul' => 'Setiap proses layak dicatat', 'deskripsi' => 'Temukan dokumentasi kegiatan sebagai bagian dari cerita belajar dan kolaborasi selama masa magang.', 'link_teks' => 'Jelajahi dokumentasi', 'link' => '#dokumentasi'],
                ],
            ],
        ], $admin);
    }

    private function alur(?User $admin): void
    {
        $this->simpan('alur', 'Satu alur. Empat tahap berarti.', [
            'payload' => [
                'kicker' => 'Alur magang',
                'judul' => 'Satu alur. Empat tahap berarti.',
                'deskripsi' => 'Dari pembekalan sampai sertifikat, setiap langkah punya ruangnya. Kartu-kartu ini bergerak mengikuti perjalananmu.',
                'tahap' => [
                    ['judul' => 'Pembekalan', 'deskripsi' => 'Orientasi program, aturan, dan target belajar sebelum terjun.'],
                    ['judul' => 'Aktivitas harian', 'deskripsi' => 'Absensi dan laporan harian tercatat rapi setiap hari kerja.'],
                    ['judul' => 'Bimbingan', 'deskripsi' => 'Pembimbing memberi arahan dan meninjau hasil kerjamu.'],
                    ['judul' => 'Penilaian & sertifikat', 'deskripsi' => 'Rekam jejak lengkap, siap menjadi bekal langkah berikutnya.'],
                ],
            ],
        ], $admin);
    }

    private function kegiatan(?User $admin): void
    {
        $data = [
            ['Menjadi announcer lagu Indonesia Raya', 'Pribadi', '2026-10-15', 'NR', 'from-blue-400 to-indigo-500', 'https://images.unsplash.com/photo-1588196749597-9ff075ee6b5b?w=600&h=400&fit=crop'],
            ['Mengikuti apel pagi', 'Semua User', '2026-10-19', 'SA', 'from-emerald-400 to-green-500', 'https://images.unsplash.com/photo-1524178232363-1fb2b075b655?w=600&h=400&fit=crop'],
            ['Menjadi announcer barang kehilangan', 'Pribadi', '2026-10-19', 'NR', 'from-blue-400 to-indigo-500', 'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=600&h=400&fit=crop'],
        ];

        foreach ($data as $i => [$judul, $kategori, $tanggal, $inisial, $avatar, $img]) {
            $penulis = User::where('nama_lengkap', 'like', '%'.$inisial.'%')->first();

            $this->simpan('kegiatan', $judul, [
                'kategori' => $kategori,
                'gambar_path' => $img,
                'isi' => 'Dokumentasi kegiatan peserta magang: '.$judul.'.',
                'payload' => [
                    'inisial' => $inisial,
                    'avatarClass' => $avatar,
                    'penulis' => trim(($penulis?->nama_lengkap ?? 'Peserta Magang').' · '.Carbon::parse($tanggal)->translatedFormat('j F Y')),
                ],
                'published_at' => Carbon::parse($tanggal),
            ], $admin, $i + 1);
        }
    }

    private function dokumentasi(?User $admin): void
    {
        $data = [
            ['Dokumentasi Apel Pagi', 'images/alip5.jpeg'],
            ['Dokumentasi Kegiatan Tim', 'images/alip2.jpg'],
            ['Dokumentasi Workshop', 'images/alip3.jpg'],
            ['Dokumentasi Penutupan', 'images/alip4.jpeg'],
        ];

        foreach ($data as $i => [$judul, $img]) {
            $this->simpan('dokumentasi', $judul, [
                'gambar_path' => $img,
                'kategori' => 'Galeri',
            ], $admin, $i + 1);
        }
    }

    private function pengumuman(?User $admin): void
    {
        // Semua contoh aktif dan rentangnya lebar supaya teks berjalan
        // langsung terlihat di landing.
        $data = [
            ['Workshop UI/UX Design Dasar — kuota tersedia', now()->subDays(7)->toDateString(), now()->addDays(7)->toDateString(), 'Kuota masih tersedia untuk workshop Design Thinking.'],
            ['Ingat isi laporan harian sebelum pukul 23.59 WIB', now()->subDays(7)->toDateString(), now()->addDays(7)->toDateString(), 'Laporan harian diisi melalui aplikasi laporan.'],
        ];

        foreach ($data as $i => [$judul, $mulai, $selesai, $deskripsi]) {
            $this->simpan('pengumuman', $judul, [
                'isi' => $deskripsi,
                'payload' => [
                    'deskripsi' => $deskripsi,
                    'tanggal_mulai' => $mulai,
                    'tanggal_selesai' => $selesai,
                ],
            ], $admin, $i + 1);
        }
    }

    private function cta(?User $admin): void
    {
        $this->simpan('cta', 'Siap tumbuh dan berkontribusi?', [
            'payload' => [
                'eyebrow' => 'Mulai perjalananmu',
                'judul' => 'Siap tumbuh dan berkontribusi?',
                'deskripsi' => 'MagangYuk adalah ruang untuk belajar, mencoba hal baru, dan menemukan peranmu di dunia kerja. Kenali programnya dan mulai langkahmu di sini.',
                'tombol1' => 'Masuk ke ruang magang',
                'link1' => '/login',
                'tombol2' => 'Kenali program',
                'link2' => '#tentang',
                'catatan' => 'Satu ruang untuk peserta, pembimbing, dan admin.',
            ],
        ], $admin);
    }

    private function footer(?User $admin): void
    {
        $this->simpan('footer', 'Footer', [
            'payload' => [
                'deskripsi' => 'Ruang informasi dan dokumentasi perjalanan MagangYuk 2026. Belajar hari ini, berkontribusi untuk esok.',
                'alamat' => 'Jl. HM. Said No.27, Gaharu, Medan Timur, Sumatera Utara',
                'copyright' => '© '.now()->year.' MagangYuk',
            ],
        ], $admin);
    }

    private function logAktivitas(?User $admin): void
    {
        if (! $admin || ActivityLog::where('aksi', 'seed')->exists()) {
            return;
        }

        $contoh = [
            ['login', 'Masuk ke sistem sebagai admin'],
            ['tambah_peserta', 'Menambahkan peserta baru MKD-2026-0847'],
            ['ubah_periode', 'Memperbarui periode Okt – Des 2026'],
            ['export_laporan', 'Mengunduh rekap monitoring kinerja'],
        ];

        foreach ($contoh as $i => [$aksi, $deskripsi]) {
            ActivityLog::create([
                'user_id' => $admin->id,
                'role' => $admin->role,
                'aksi' => $aksi,
                'deskripsi' => $deskripsi,
                'ip' => '127.0.0.1',
                'created_at' => now()->subHours($i + 1),
            ]);
        }

        ActivityLog::create([
            'user_id' => $admin->id,
            'role' => $admin->role,
            'aksi' => 'seed',
            'deskripsi' => 'Data demo dibuat oleh DatabaseSeeder.',
            'ip' => '127.0.0.1',
        ]);
    }
}
