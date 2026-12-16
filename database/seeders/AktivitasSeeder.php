<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\KriteriaPenilaian;
use App\Models\Laporan;
use App\Models\Penilaian;
use App\Models\PenilaianDetail;
use App\Models\Periode;
use App\Models\Sertifikat;
use App\Models\User;
use App\Support\KehadiranPenilaian;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data aktivitas peserta: absensi, laporan harian, penilaian, sertifikat.
 *
 * Semua rentang minggu diturunkan dari model Periode (bukan tanggal hardcoded)
 * agar konsisten dengan perhitungan di controller. Angka kinerja diambil dari
 * AkunSeeder::spesifikasiPeserta() supaya skor & kehadiran seragam di semua halaman.
 */
class AktivitasSeeder extends Seeder
{
    private Carbon $hariIni;

    public function run(): void
    {
        $this->hariIni = Carbon::today();

        foreach (AkunSeeder::spesifikasiPeserta() as $spec) {
            $user = User::where('email', $spec['email'])->first();
            if (! $user) {
                continue;
            }

            $periode = $user->dataMagang?->periodeRel;
            if (! $periode) {
                continue;
            }

            // Random deterministik per user agar seed ulang menghasilkan data sama.
            mt_srand($user->id * 7919);

            $konteks = [
                'periode' => $periode,
                'total_minggu' => $periode->total_minggu,
                // Minggu yang sudah fully berlalu; peserta "selesai" dianggap tuntas semua.
                'minggu_selesai' => ($spec['status_magang'] ?? 'aktif') === 'selesai'
                    ? $periode->total_minggu
                    : max(0, $periode->mingguAktif($this->hariIni) - 1),
                'tuntas' => ($spec['status_magang'] ?? 'aktif') === 'selesai',
            ];

            $this->absensi($user, $spec, $konteks);
            $this->laporanHarian($user, $spec, $konteks);
            $this->penilaian($user, $spec, $konteks);
            $this->sertifikat($user, $spec, $konteks);
        }

        mt_srand();
    }

    /* ============================ ABSENSI ============================ */

    private function absensi(User $user, array $spec, array $ctx): void
    {
        $periode = $ctx['periode'];
        $tanggal = $periode->tanggal_mulai->copy()->startOfDay();
        // Data latihan berakhir kemarin; "hari ini" dibiarkan kosong supaya
        // jelas terlihat saat sinkronan aplikasi absensi asli mulai masuk.
        $batas = $this->earliest($this->hariIni->copy()->subDay(), $periode->tanggal_selesai);

        while ($tanggal->lessThanOrEqualTo($batas)) {
            // Hari kerja: Senin (1) – Kamis (4).
            if ($tanggal->dayOfWeekIso <= 4) {
                $this->buatAbsensi($user, $tanggal->copy(), $spec);
            }
            $tanggal->addDay();
        }
    }

    private function buatAbsensi(User $user, Carbon $tanggal, array $spec): void
    {
        // Pencocokan pakai whereDate: kolom date ada yang tersimpan dengan
        // komponen waktu (mis. SQLite), sehingga key string polos pada
        // updateOrCreate tidak selalu ketemu dan seed ulang akan menabrak
        // unique(user_id, tanggal).
        $simpan = function (array $atribut) use ($user, $tanggal): void {
            $baris = Absensi::where('user_id', $user->id)
                ->whereDate('tanggal', $tanggal->toDateString())
                ->first();

            $baris
                ? $baris->fill($atribut)->save()
                : Absensi::create($atribut + [
                    'user_id' => $user->id,
                    'tanggal' => $tanggal->toDateString(),
                    'sumber' => Absensi::SUMBER_DUMMY,
                ]);
        };

        $roll = mt_rand(1, 100);
        $kehadiran = (int) $spec['kehadiran'];

        // Peluang tidak hadir = 100 - kehadiran, dibagi ke izin & alpha.
        if ($roll > $kehadiran) {
            $status = $roll % 2 === 0 ? 'izin' : 'alpha';
            $simpan([
                'jam_masuk' => null,
                'jam_pulang' => null,
                'status' => $status,
                'keterangan' => $status === 'izin'
                    ? 'Izin — sudah dikonfirmasi pembimbing'
                    : 'Tidak hadir tanpa keterangan',
            ]);

            return;
        }

        $terlambat = mt_rand(1, 100) > (int) round($kehadiran * 0.9);
        $jamMasuk = $terlambat
            ? sprintf('08:%02d:00', mt_rand(16, 40))
            : sprintf('07:%02d:00', mt_rand(40, 59));
        $jamPulang = sprintf('16:%02d:00', mt_rand(0, 25));

        $simpan([
            'jam_masuk' => $jamMasuk,
            'jam_pulang' => $jamPulang,
            'status' => Absensi::statusDariJamMasuk($jamMasuk),
            'lokasi' => 'Dinas Kominfo Provinsi Sumatera Utara',
            'latitude' => 3.5951956 + (mt_rand(-300, 300) / 1000000),
            'longitude' => 98.6722227 + (mt_rand(-300, 300) / 1000000),
        ]);
    }

    /**
     * Laporan harian dummy — satu baris per hari hadir/terlambat, mengikuti
     * data absensi yang baru dibuat. Nanti baris seperti ini datang dari
     * website laporan harian (sumber 'website_laporan'), bukan dari seeder.
     */
    private function laporanHarian(User $user, array $spec, array $ctx): void
    {
        $hadir = Absensi::where('user_id', $user->id)
            ->whereIn('status', ['hadir', 'terlambat'])
            ->orderBy('tanggal')
            ->get();

        if ($hadir->isEmpty()) {
            return;
        }

        $terakhir = $hadir->last();
        $bidang = strtolower($spec['bidang']);

        foreach ($hadir->values() as $i => $absen) {
            $tanggal = $absen->tanggal;
            $isTerbaru = $absen->id === $terakhir->id && ! $ctx['tuntas'];

            $attrs = [
                'judul' => 'Laporan Harian — '.$tanggal->translatedFormat('d F Y'),
                'isi' => 'Aktivitas hari ke-'.($i + 1)." pada bidang {$bidang}:\n"
                    .'- '.implode("\n- ", $this->aktivitasHarian($bidang, $i)),
                'status' => $isTerbaru ? 'menunggu' : 'disetujui',
                'sumber' => Laporan::SUMBER_DUMMY,
                'submitted_at' => $tanggal->copy()->setTime(16, 45),
                'reviewed_by' => $isTerbaru ? null : $user->dataMagang?->pembimbing_id,
                'reviewed_at' => $isTerbaru ? null : $tanggal->copy()->addDay()->setTime(9, 15),
                'catatan' => null,
            ];

            $baris = Laporan::where('user_id', $user->id)
                ->where('tipe', Laporan::TIPE_HARIAN)
                ->whereDate('tanggal', $tanggal->toDateString())
                ->first();

            $baris
                ? $baris->fill($attrs)->save()
                : Laporan::create($attrs + [
                    'user_id' => $user->id,
                    'tipe' => Laporan::TIPE_HARIAN,
                    'tanggal' => $tanggal->toDateString(),
                ]);
        }
    }

    /**
     * Potongan aktivitas harian per bidang, dipilih deterministik (mt_rand
     * sudah di-seed per user di run()).
     *
     * @return array<int, string>
     */
    private function aktivitasHarian(string $bidang, int $nomor): array
    {
        $pool = match ($bidang) {
            'persandian dan keamanan' => [
                'Monitoring uptime perangkat jaringan dan penanganan dua tiket lambat.',
                'Pembaruan konfigurasi sertifikat dan dokumentasi topologi jaringan instansi.',
                'Pemeriksaan berkala log keamanan perangkat server bersama tim.',
            ],
            'statistik sektoral' => [
                'Pembersihan dan validasi data layanan dari unit terkait.',
                'Penyusunan visualisasi tren layanan mingguan.',
                'Ekstraksi laporan statistik dan pengecekan konsistensi angka.',
            ],
            'aplikasi informatika' => [
                'Implementasi modul antrean daring bersama tim aplikasi.',
                'Perbaikan bug formulir layanan dan pengujian manual.',
                'Menyusun dokumentasi API endpoint yang dikembangkan minggu ini.',
            ],
            'informasi dan komunikasi publik' => [
                'Penyusunan draf siaran pers kegiatan dinas dan publikasi situs resmi.',
                'Pendokumentasian media sosial instansi dan rekap unggahan mingguan.',
                'Verifikasi infografis layanan sebelum dirilis ke kanal publik.',
            ],
            default => [
                'Melanjutkan pekerjaan utama pada bidang '.$bidang.' bersama tim unit.',
            ],
        };

        return [
            $pool[$nomor % count($pool)],
            mt_rand(0, 1) === 0
                ? 'Mengikuti briefing pagi dan koordinasi progres dengan pembimbing.'
                : 'Mendampingi operator layanan dan mencatat kendala di lapangan.',
        ];
    }

    /* ============================ PENILAIAN ============================ */

    private function penilaian(User $user, array $spec, array $ctx): void
    {
        $kriteria = KriteriaPenilaian::aktif()->terurut()->get();
        if ($kriteria->isEmpty()) {
            return;
        }

        // Penilaian hanya sekali: nilai akhir di ujung magang, diberikan penguji.
        // Peserta yang periodenya belum selesai belum dinilai.
        if (! $ctx['tuntas']) {
            return;
        }

        // Flag spec 'nilai' => false: magang sudah selesai tetapi penguji belum
        // sempat memberi nilai — dipakai untuk menguji sertifikat skor 0.
        if (($spec['nilai'] ?? true) === false) {
            return;
        }

        $penilaiId = $user->dataMagang?->penguji_id ?? $user->dataMagang?->pembimbing_id;
        if ($penilaiId === null) {
            return;
        }

        $periode = $ctx['periode'];
        $skorAkhir = (int) $spec['skor'];

        $penilaian = Penilaian::firstOrCreate(
            ['peserta_id' => $user->id, 'jenis' => 'akhir', 'periode_key' => 'akhir'],
            [
                'penilai_id' => $penilaiId,
                'periode_label' => 'Penilaian Akhir',
                'total_skor' => $skorAkhir,
                'grade' => Penilaian::gradeDariSkor($skorAkhir),
                'komentar' => $this->komentarPenilaian($skorAkhir, 0, 'akhir'),
                'tanggal' => $this->earliest($periode->tanggal_selesai, $this->hariIni),
                'status' => 'final',
            ],
        );

        $this->simpanDetail($penilaian, $kriteria, $skorAkhir, $user, $periode);
    }

    private function simpanDetail(Penilaian $penilaian, $kriteria, int $skorTarget, User $user, Periode $periode): void
    {
        $kehadiran = KehadiranPenilaian::ringkas($user, $periode);

        foreach ($kriteria as $k) {
            if ($k->auto_absensi) {
                // Kriteria disiplin mengikuti rekap absensi, sama seperti runtime.
                $nilai = $kehadiran['nilai'];
            } else {
                // Konversi skor 0–100 menjadi nilai 0–5 per kriteria + variasi kecil.
                $nilai = round(max(1, min(5, $skorTarget / 20 + mt_rand(-20, 20) / 100)), 1);
            }

            PenilaianDetail::updateOrCreate(
                ['penilaian_id' => $penilaian->id, 'kriteria_penilaian_id' => $k->id],
                ['nilai' => $nilai],
            );
        }

        // Selaraskan total_skor dengan nilai berbobot yang benar-benar tersimpan.
        $nilaiPerKriteria = $penilaian->detail()->pluck('nilai', 'kriteria_penilaian_id')->all();
        $penilaian->update([
            'total_skor' => Penilaian::hitungSkorBerbobot($nilaiPerKriteria),
            'grade' => Penilaian::gradeDariSkor((float) $penilaian->total_skor),
        ]);
    }

    private function komentarPenilaian(float $skor, int $minggu, string $jenis): string
    {
        $prefix = $jenis === 'akhir' ? 'Penilaian akhir periode' : "Minggu ke-{$minggu}";

        return match (true) {
            $skor >= 88 => "{$prefix}: performa sangat baik, inisiatif tinggi dan hasil kerja konsisten.",
            $skor >= 80 => "{$prefix}: performa baik. Pertahankan kedisiplinan dan kualitas pekerjaan.",
            $skor >= 75 => "{$prefix}: cukup baik. Perlu lebih proaktif bertanya dan melengkapi dokumentasi.",
            default => "{$prefix}: perlu perhatian. Kehadiran dan ketepatan waktu harus ditingkatkan.",
        };
    }

    /* ============================ SERTIFIKAT ============================ */

    private function sertifikat(User $user, array $spec, array $ctx): void
    {
        $periode = $ctx['periode'];

        // Sertifikat terbit saat periode magang peserta selesai — tidak bergantung
        // pada kelengkapan laporan atau sudah/adanya penilaian akhir.
        $selesai = $ctx['tuntas'] || $periode->tanggal_selesai->lessThan(Carbon::today());

        Sertifikat::updateOrCreate(['user_id' => $user->id], [
            'nomor' => $selesai
                ? 'SRT/DIKLAT/'.$periode->tanggal_selesai->format('Y').'/'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT)
                : null,
            'progress' => $selesai ? 100 : 0,
            'status' => $selesai ? 'terbit' : 'proses',
            'issued_at' => $selesai ? $periode->tanggal_selesai : null,
        ]);
    }

    /** Tanggal paling awal dari dua Carbon (null-safe). */
    private function earliest(?Carbon $a, ?Carbon $b): Carbon
    {
        if (! $a) {
            return $b ?? Carbon::today();
        }
        if (! $b) {
            return $a;
        }

        return $a->lessThanOrEqualTo($b) ? $a : $b;
    }
}
