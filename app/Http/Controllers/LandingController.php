<?php

namespace App\Http\Controllers;

use App\Models\CmsKonten;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Landing page publik.
 *
 * Konten diambil dari tabel cms_konten untuk seluruh section landing:
 * hero, tentang, alur, kegiatan, dokumentasi, pengumuman (teks berjalan),
 * cta, dan footer. Bila belum ada data sama sekali, dipakai fallback
 * bawaan agar halaman tetap tampil layak selama masa pengembangan.
 */
class LandingController extends Controller
{
    public function index()
    {
        // Halaman publik dengan traffic terbanyak; DB berjarak jauh (±200ms per
        // query), jadi seluruh section diambil dengan SATU query konten + satu
        // eager-load penulis, lalu hasilnya di-cache silang-request dan dibuang
        // lewat observer CmsKonten setiap admin mengubah konten CMS.
        [$kegiatans, $dokumentasis, $hero, $pengumuman, $tentang, $alur, $cta, $footer] = Cache::remember(
            'landing:cms', now()->addMinutes(10), fn (): array => $this->kontenLanding(),
        );

        return view('index', compact(
            'kegiatans', 'dokumentasis', 'hero', 'pengumuman', 'tentang', 'alur', 'cta', 'footer',
        ));
    }

    /**
     * Ambil seluruh konten CMS aktif dalam satu query, kelompokkan per jenis,
     * lalu bangun tiap section dari koleksinya.
     *
     * @return array{0: array, 1: array, 2: array, 3: array, 4: array, 5: array, 6: array, 7: array}
     */
    private function kontenLanding(): array
    {
        $perJenis = CmsKonten::aktif()->with('penulis')->orderBy('id')->get()->groupBy('jenis');
        $jenis = fn (string $nama): Collection => $perJenis->get($nama, collect())->values();

        return [
            $this->kegiatans($jenis('kegiatan')),
            $this->dokumentasis($jenis('dokumentasi')),
            $this->hero($jenis('hero')),
            $this->pengumuman($jenis('pengumuman')),
            $this->tentang($jenis('tentang')),
            $this->alur($jenis('alur')),
            $this->cta($jenis('cta')),
            $this->footer($jenis('footer')),
        ];
    }

    /** Urutan standar scope terurut(): urutan → terbaru dipublikasikan → id. */
    private function urutTerurut(Collection $baris): Collection
    {
        return $baris->sortBy([
            ['urutan', 'asc'], ['published_at', 'desc'], ['id', 'desc'],
        ])->values();
    }

    private function kegiatans(Collection $baris): array
    {
        $baris = $this->urutTerurut($baris)->take(6);

        if ($baris->isEmpty()) {
            return $this->kegiatanFallback();
        }

        return $baris->map(function (CmsKonten $k) {
            $payload = $k->payloadData;
            $tanggal = $k->published_at;

            return [
                'img' => $this->urlGambar($k->gambar_path, $payload['img'] ?? $this->gambarPlaceholder()),
                'badge' => $tanggal?->translatedFormat('j M') ?: strtoupper((string) ($payload['badge'] ?? '—')),
                'kategori' => $k->kategori ?: ($payload['kategori'] ?? 'Umum'),
                'kategoriClass' => $this->kategoriClass($k->kategori),
                'judul' => $k->judul,
                'inisial' => $payload['inisial'] ?? 'MG',
                'avatarClass' => $payload['avatarClass'] ?? 'from-blue-400 to-indigo-500',
                'penulis' => $payload['penulis']
                    ?? trim(($k->penulis?->nama_lengkap ?? 'Admin').' · '.($tanggal?->translatedFormat('j F Y') ?? '')),
            ];
        })->all();
    }

    private function dokumentasis(Collection $baris): array
    {
        $baris = $this->urutTerurut($baris)->take(8);

        if ($baris->isEmpty()) {
            return $this->dokumentasiFallback();
        }

        $ringClasses = [
            'hover:ring-komdigi-blue/30',
            'hover:ring-purple-400/30',
            'hover:ring-pink-400/30',
            'hover:ring-komdigi-gold/40',
        ];

        return $baris->values()->map(fn (CmsKonten $d, int $i) => [
            'img' => $this->urlGambar($d->gambar_path, $d->payloadData['img'] ?? 'images/alip5.jpeg'),
            'judul' => $d->judul,
            'ringClass' => $ringClasses[$i % count($ringClasses)],
        ])->all();
    }

    /**
     * Hero landing dari CMS (jenis "hero", satu baris).
     * Nilai kosong berarti pakai teks bawaan template.
     */
    private function hero(Collection $baris): array
    {
        $h = $baris->first();
        if ($h === null) {
            return [];
        }

        $payload = $h->payloadData;
        $judul = trim((string) ($payload['judul'] ?? $h->judul));
        $badge = trim((string) ($payload['badge'] ?? ''));

        if ($badge === '' || $badge === $judul) {
            $badge = 'Program MagangYuk 2026';
        }

        return [
            'badge' => $badge,
            'judul' => $judul,
            'subjudul' => $payload['subjudul'] ?? '',
            'tombol1' => $payload['tombol1'] ?? '',
            'link1' => $payload['link1'] ?? '',
            'tombol2' => $payload['tombol2'] ?? '',
            'link2' => $payload['link2'] ?? '',
        ];
    }

    /**
     * Teks berjalan (marquee): pengumuman aktif yang rentang
     * tanggalnya mencakup hari ini.
     */
    private function pengumuman(Collection $baris): array
    {
        $hariIni = now()->startOfDay();

        return $baris
            ->filter(function (CmsKonten $c) use ($hariIni) {
                $payload = $c->payloadData;
                $mulai = ! empty($payload['tanggal_mulai'])
                    ? Carbon::parse($payload['tanggal_mulai'])->startOfDay() : null;
                $selesai = ! empty($payload['tanggal_selesai'])
                    ? Carbon::parse($payload['tanggal_selesai'])->endOfDay() : null;

                return ($mulai === null || $mulai->lte($hariIni))
                    && ($selesai === null || $selesai->gte($hariIni));
            })
            ->sortBy('urutan')
            ->map(fn (CmsKonten $c): string => trim((string) ($c->payloadData['deskripsi'] ?? $c->isi ?: $c->judul)))
            ->filter()
            ->values()
            ->all();
    }

    /** Section "Tentang program": heading + tiga kartu peran. */
    private function tentang(Collection $baris): array
    {
        $t = $baris->first();
        if ($t === null) {
            return [];
        }

        $payload = $t->payloadData;
        $kartu = collect($payload['kartu'] ?? [])->map(fn (array $k): array => [
            'judul' => $k['judul'] ?? '',
            'deskripsi' => $k['deskripsi'] ?? '',
            'link_teks' => $k['link_teks'] ?? '',
            'link' => $k['link'] ?? '#',
        ])->values()->all();

        return [
            'kicker' => $payload['kicker'] ?? 'Tentang program',
            'judul' => $payload['judul'] ?? $t->judul,
            'deskripsi' => $payload['deskripsi'] ?? '',
            'kartu' => $kartu,
        ];
    }

    /** Section "Alur magang": heading + empat tahap. */
    private function alur(Collection $baris): array
    {
        $a = $baris->first();
        if ($a === null) {
            return [];
        }

        $payload = $a->payloadData;
        $tahap = collect($payload['tahap'] ?? [])->map(fn (array $k): array => [
            'judul' => $k['judul'] ?? '',
            'deskripsi' => $k['deskripsi'] ?? '',
        ])->values()->all();

        return [
            'kicker' => $payload['kicker'] ?? 'Alur magang',
            'judul' => $payload['judul'] ?? $a->judul,
            'deskripsi' => $payload['deskripsi'] ?? '',
            'tahap' => $tahap,
        ];
    }

    /** Section ajakan (CTA) sebelum footer. */
    private function cta(Collection $baris): array
    {
        $c = $baris->first();
        if ($c === null) {
            return [];
        }

        $payload = $c->payloadData;

        return [
            'eyebrow' => $payload['eyebrow'] ?? '',
            'judul' => $payload['judul'] ?? $c->judul,
            'deskripsi' => $payload['deskripsi'] ?? '',
            'tombol1' => $payload['tombol1'] ?? '',
            'link1' => $payload['link1'] ?? '',
            'tombol2' => $payload['tombol2'] ?? '',
            'link2' => $payload['link2'] ?? '',
            'catatan' => $payload['catatan'] ?? '',
        ];
    }

    /** Teks footer (deskripsi, alamat, hak cipta). */
    private function footer(Collection $baris): array
    {
        $f = $baris->first();
        if ($f === null) {
            return [];
        }

        $payload = $f->payloadData;

        return [
            'deskripsi' => $payload['deskripsi'] ?? '',
            'alamat' => $payload['alamat'] ?? '',
            'copyright' => $payload['copyright'] ?? '',
        ];
    }

    private function kategoriClass(?string $kategori): string
    {
        return match (strtolower((string) $kategori)) {
            'pribadi' => 'bg-komdigi-blue/90',
            'semua user', 'umum' => 'bg-gray-700/90',
            'penting' => 'bg-komdigi-red/90',
            default => 'bg-emerald-600/90',
        };
    }

    private function urlGambar(?string $path, ?string $fallback = null): string
    {
        $path = trim((string) ($path ?: $fallback));

        if ($path === '') {
            return $this->gambarPlaceholder();
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }

        if (str_starts_with($path, '/') || str_starts_with($path, 'images/') || str_starts_with($path, 'storage/')) {
            return asset(ltrim($path, '/'));
        }

        return Storage::disk('public')->url($path);
    }

    private function gambarPlaceholder(): string
    {
        return 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=600&h=400&fit=crop';
    }

    private function kegiatanFallback(): array
    {
        return [
            [
                'img' => 'https://images.unsplash.com/photo-1588196749597-9ff075ee6b5b?w=600&h=400&fit=crop',
                'badge' => '—', 'kategori' => 'Umum', 'kategoriClass' => 'bg-gray-700/90',
                'judul' => 'Belum ada kegiatan dipublikasikan',
                'inisial' => 'MG', 'avatarClass' => 'from-blue-400 to-indigo-500',
                'penulis' => 'Admin MagangYuk',
            ],
        ];
    }

    private function dokumentasiFallback(): array
    {
        return [
            ['img' => asset('images/alip5.jpeg'), 'judul' => 'Dokumentasi 1', 'ringClass' => 'hover:ring-komdigi-blue/30'],
            ['img' => asset('images/alip2.jpg'), 'judul' => 'Dokumentasi 2', 'ringClass' => 'hover:ring-purple-400/30'],
            ['img' => asset('images/alip3.jpg'), 'judul' => 'Dokumentasi 3', 'ringClass' => 'hover:ring-pink-400/30'],
            ['img' => asset('images/alip4.jpeg'), 'judul' => 'Dokumentasi 4', 'ringClass' => 'hover:ring-komdigi-gold/40'],
        ];
    }
}
