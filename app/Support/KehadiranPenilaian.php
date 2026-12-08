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
 * Rumus (skala 0–100):
 *   kehadiran  = (hadir + terlambat) / total hari kerja  × 100
 *   ketepatan  = hadir / (hadir + terlambat)            × 100
 *   skor       = 0,7 × kehadiran + 0,3 × ketepatan
 * Nilai kriteria disimpan dalam skala 0–5 (skor / 20).
 */
class KehadiranPenilaian
{
    public const BOBOT_KEHADIRAN = 0.7;

    public const BOBOT_KETEPATAN = 0.3;

    /**
     * Rekap absensi peserta selama periode magang.
     *
     * @return array{hadir:int,terlambat:int,izin:int,sakit:int,cuti:int,alpha:int,menunggu:int,total_hari_kerja:int,persen_kehadiran:float,persen_tepat_waktu:float,skor:float,nilai:float}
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

        foreach ($query->pluck('status') as $status) {
            $ringkas[$status] = ($ringkas[$status] ?? 0) + 1;
        }

        $totalHari = $mulai ? self::hitungHariKerja($mulai, $batas) : 0;
        $masuk = $ringkas['hadir'] + $ringkas['terlambat'];

        $persenKehadiran = $totalHari > 0 ? min(100, $masuk / $totalHari * 100) : 0.0;
        $persenTepatWaktu = $masuk > 0 ? $ringkas['hadir'] / $masuk * 100 : 0.0;
        $skor = round(self::BOBOT_KEHADIRAN * $persenKehadiran + self::BOBOT_KETEPATAN * $persenTepatWaktu, 2);

        return $ringkas + [
            'total_hari_kerja' => $totalHari,
            'persen_kehadiran' => round($persenKehadiran, 1),
            'persen_tepat_waktu' => round($persenTepatWaktu, 1),
            'skor' => $skor,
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
