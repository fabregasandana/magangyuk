<?php

namespace App\Support;

use App\Models\Absensi;
use App\Models\Periode;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Perhitungan nilai kriteria "Disiplin & Kehadiran" langsung dari data
 * absensi peserta, sehingga penguji tidak menilai kriteria ini manual.
 *
 * Setiap entri absensi membawa nilai harian (skala 0–5, lihat NILAI_STATUS):
 * hadir tepat waktu 5, terlambat 4, izin/sakit/cuti berstatus 3,
 * alpha tanpa keterangan 0. Hari kerja tanpa entri apa pun dihitung 0.
 *
 * Rumus (skala 0–100):
 *   skor = Σ nilai harian ÷ (total hari kerja × 5) × 100
 * Nilai kriteria disimpan dalam skala 0–5 (skor / 20).
 */
class KehadiranPenilaian
{
    /** Nilai per entri absensi sesuai status (skala 0–5). */
    public const NILAI_STATUS = [
        'hadir' => 5.0,
        'terlambat' => 4.0,
        'izin' => 3.0,
        'sakit' => 3.0,
        'cuti' => 3.0,
        'alpha' => 0.0,
        'menunggu' => 0.0,
    ];

    /**
     * Rekap absensi peserta selama periode magang.
     *
     * @return array{hadir:int,terlambat:int,izin:int,sakit:int,cuti:int,alpha:int,menunggu:int,total_hari_kerja:int,poin:float,poin_maks:int,persen_kehadiran:float,persen_tepat_waktu:float,skor:float,nilai:float}
     */
    public static function ringkas(User $peserta, ?Periode $periode): array
    {
        $ringkas = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'cuti' => 0, 'alpha' => 0, 'menunggu' => 0];

        $mulai = $periode?->tanggal_mulai;
        $batas = self::batas($periode);

        $query = Absensi::where('user_id', $peserta->id);
        if ($mulai && $batas) {
            // whereDate agar batas harian tetap benar di MySQL maupun SQLite.
            $query->whereDate('tanggal', '>=', $mulai->toDateString())
                ->whereDate('tanggal', '<=', $batas->toDateString());
        }

        $statusTercatat = $query->pluck('status');
        foreach ($statusTercatat as $status) {
            $ringkas[$status] = ($ringkas[$status] ?? 0) + 1;
        }

        $totalHari = $mulai ? self::hitungHariKerja($mulai, $batas) : 0;
        $masuk = $ringkas['hadir'] + $ringkas['terlambat'];

        // Akumulasi poin harian; hari tanpa entri otomatis menyumbang 0.
        $poin = 0.0;
        foreach ($statusTercatat as $status) {
            $poin += self::NILAI_STATUS[$status] ?? 0.0;
        }

        $maksPoin = $totalHari * 5;
        $skor = $maksPoin > 0 ? min(100, $poin / $maksPoin * 100) : 0.0;

        $persenKehadiran = $totalHari > 0 ? min(100, $masuk / $totalHari * 100) : 0.0;
        $persenTepatWaktu = $masuk > 0 ? $ringkas['hadir'] / $masuk * 100 : 0.0;

        return $ringkas + [
            'total_hari_kerja' => $totalHari,
            'poin' => round($poin, 1),
            'poin_maks' => $maksPoin,
            'persen_kehadiran' => round($persenKehadiran, 1),
            'persen_tepat_waktu' => round($persenTepatWaktu, 1),
            'skor' => round($skor, 2),
            'nilai' => round($skor / 20, 1),
        ];
    }

    /** Nilai kriteria (skala 0–5) untuk kriteria auto-absensi. */
    public static function nilaiSkalaLima(User $peserta, ?Periode $periode): float
    {
        return self::ringkas($peserta, $periode)['nilai'];
    }

    /** Batas akhir perhitungan: akhir periode bila sudah lewat, selain itu hari ini. */
    private static function batas(?Periode $periode): ?Carbon
    {
        if (! $periode?->tanggal_mulai) {
            return null;
        }

        return $periode->tanggal_selesai && $periode->tanggal_selesai->lessThan(Carbon::today())
            ? $periode->tanggal_selesai->copy()
            : Carbon::today();
    }

    /** Hari kerja (Senin–Kamis) mengikuti konvensi rekap kehadiran lain. */
    private static function hitungHariKerja(Carbon $mulai, Carbon $selesai): int
    {
        $tanggal = $mulai->copy()->startOfDay();
        $akhir = $selesai->copy()->startOfDay();
        $total = 0;

        while ($tanggal->lessThanOrEqualTo($akhir)) {
            if ($tanggal->dayOfWeekIso <= 4) {
                $total++;
            }
            $tanggal->addDay();
        }

        return $total;
    }
}
