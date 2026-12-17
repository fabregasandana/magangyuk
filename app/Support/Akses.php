<?php

namespace App\Support;

use App\Models\Pengaturan;
use App\Models\User;

/**
 * Penegakan matriks permission (Feature Pendukung → Role & Permission).
 *
 * Matriks disimpan admin di `pengaturan` (kunci `permission_matrix`) sebagai
 * daftar grup → item dengan flag per role. Setiap item membawa `key` stabil
 * yang dipakai kode untuk memeriksa izin — label boleh berubah, key tidak.
 */
final class Akses
{
    /** Matriks permission bawaan (fallback saat belum pernah disimpan admin). */
    public const MATRIKS_DEFAULT = [
        ['grup' => 'Dashboard', 'items' => [
            ['key' => self::DASHBOARD_ADMIN, 'label' => 'Lihat Dashboard Admin', 'admin' => true, 'pembimbing' => false, 'penguji' => false, 'peserta' => false],
            ['key' => self::DASHBOARD_PEMBIMBING, 'label' => 'Lihat Dashboard Pembimbing', 'admin' => true, 'pembimbing' => true, 'penguji' => true, 'peserta' => false],
        ]],
        ['grup' => 'Aktivitas peserta', 'items' => [
            ['key' => self::ABSENSI_LIHAT, 'label' => 'Lihat rekap absensi (sinkron dari aplikasi absensi)', 'admin' => true, 'pembimbing' => true, 'penguji' => true, 'peserta' => true],
            ['key' => self::LAPORAN_LIHAT, 'label' => 'Lihat laporan harian (sinkron dari aplikasi laporan)', 'admin' => false, 'pembimbing' => true, 'penguji' => true, 'peserta' => true],
        ]],
        ['grup' => 'Penilaian', 'items' => [
            ['key' => self::PENILAIAN_BERI, 'label' => 'Memberi penilaian akhir', 'admin' => true, 'pembimbing' => false, 'penguji' => true, 'peserta' => false],
            ['key' => self::PENILAIAN_BOBOT, 'label' => 'Atur bobot penilaian', 'admin' => true, 'pembimbing' => false, 'penguji' => false, 'peserta' => false],
        ]],
        ['grup' => 'Sistem', 'items' => [
            ['key' => self::SISTEM_PENGATURAN, 'label' => 'Pengaturan sistem & role', 'admin' => true, 'pembimbing' => false, 'penguji' => false, 'peserta' => false],
        ]],
    ];

    public const DASHBOARD_ADMIN = 'dashboard.admin';

    public const DASHBOARD_PEMBIMBING = 'dashboard.pembimbing';

    public const ABSENSI_LIHAT = 'absensi.lihat';

    public const LAPORAN_LIHAT = 'laporan.lihat';

    public const PENILAIAN_BERI = 'penilaian.beri';

    public const PENILAIAN_BOBOT = 'penilaian.bobot';

    public const SISTEM_PENGATURAN = 'sistem.pengaturan';

    /**
     * Matriks aktif: selalu dibangun dari MATRIKS_DEFAULT (struktur & key
     * resmi), lalu flag role per item diambil dari data tersimpan admin bila
     * grup + label cocok. Item basi di data tersimpan (mis. fitur yang sudah
     * dihapus dari aplikasi) otomatis gugur dan tidak tampil lagi.
     */
    public static function matriks(): array
    {
        $tersimpan = Pengaturan::ambil('permission_matrix');
        $tersimpan = is_array($tersimpan) ? $tersimpan : [];

        $hasil = [];
        foreach (self::MATRIKS_DEFAULT as $grupDefault) {
            $grupTersimpan = null;
            foreach ($tersimpan as $g) {
                if (($g['grup'] ?? null) === $grupDefault['grup']) {
                    $grupTersimpan = $g;
                    break;
                }
            }

            $items = [];
            foreach ($grupDefault['items'] as $itemDefault) {
                $item = $itemDefault;
                foreach ($grupTersimpan['items'] ?? [] as $iTersimpan) {
                    if (($iTersimpan['label'] ?? null) === $itemDefault['label']) {
                        foreach (['admin', 'pembimbing', 'penguji', 'peserta'] as $role) {
                            $item[$role] = (bool) ($iTersimpan[$role] ?? $itemDefault[$role]);
                        }
                        break;
                    }
                }
                $items[] = $item;
            }

            $hasil[] = ['grup' => $grupDefault['grup'], 'items' => $items];
        }

        return $hasil;
    }

    /** Apakah role user login diberi izin untuk kunci fitur tertentu? */
    public static function punya(string $kunci, ?User $user = null): bool
    {
        $user ??= auth()->user();
        if ($user === null) {
            return false;
        }

        foreach (self::matriks() as $grup) {
            foreach ($grup['items'] ?? [] as $item) {
                if (($item['key'] ?? '') === $kunci) {
                    return (bool) ($item[$user->role] ?? false);
                }
            }
        }

        // Kunci tak dikenal tidak diblokir — hanya fitur terdaftar yang dikawal.
        return true;
    }

    /** Tolak akses (403) bila role user login tidak punya izin untuk kunci ini. */
    public static function pastikanBoleh(string $kunci): void
    {
        abort_unless(
            self::punya($kunci),
            403,
            'Akses ke fitur ini dinonaktifkan oleh administrator.',
        );
    }
}
