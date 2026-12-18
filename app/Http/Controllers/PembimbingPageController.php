<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\ActivityLog;
use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\KriteriaPenilaian;
use App\Models\Laporan;
use App\Models\Pengaturan;
use App\Models\Penilaian;
use App\Models\PenilaianDetail;
use App\Models\Periode;
use App\Models\User;
use App\Support\Akses;
use App\Support\KehadiranPenilaian;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller halaman role PEMBIMBING & PENGUJI (dashboard bersama).
 *
 * Seluruh data dibaca dari database dan dibatasi pada peserta yang benar-benar
 * ditugaskan kepada user yang sedang login: pembimbing lewat
 * data_magang.pembimbing_id, penguji lewat data_magang.penguji_id. Penilaian
 * akhir hanya dapat dibuat penguji. View hanya merender; semua kelas Tailwind
 * dipetakan dari konstanta statis.
 */
class PembimbingPageController extends Controller
{
    /* ======================================================================
       KONSTANTA TAMPILAN (kelas Tailwind statis — dilarang dirakit dinamis)
       ====================================================================== */

    private const AVATAR = [
        'bg-gradient-to-br from-indigo-500 to-purple-500',
        'bg-gradient-to-br from-komdigi-blue to-komdigi-cerulean',
        'bg-gradient-to-br from-emerald-500 to-teal-400',
        'bg-gradient-to-br from-sky-500 to-blue-500',
        'bg-gradient-to-br from-pink-500 to-rose-400',
        'bg-gradient-to-br from-amber-500 to-orange-400',
        'bg-gradient-to-br from-rose-500 to-orange-400',
        'bg-gradient-to-br from-slate-500 to-slate-600',
    ];

    private const BAR = [
        'bg-gradient-to-r from-indigo-500 to-purple-400',
        'bg-gradient-to-r from-komdigi-blue to-komdigi-cerulean',
        'bg-gradient-to-r from-emerald-500 to-teal-400',
        'bg-gradient-to-r from-sky-500 to-blue-400',
        'bg-gradient-to-r from-pink-500 to-rose-400',
        'bg-gradient-to-r from-amber-500 to-orange-400',
        'bg-gradient-to-r from-rose-500 to-orange-400',
        'bg-gradient-to-r from-slate-500 to-slate-400',
    ];

    private const BAR_KRITERIA = [
        'bg-gradient-to-r from-komdigi-blue to-komdigi-cerulean',
        'bg-gradient-to-r from-komdigi-blue to-sky-400',
        'bg-gradient-to-r from-blue-500 to-indigo-400',
        'bg-gradient-to-r from-komdigi-cerulean to-blue-300',
        'bg-gradient-to-r from-emerald-500 to-teal-400',
    ];

    private const BADGE_ABSENSI = [
        'hadir' => 'bg-emerald-100 text-emerald-700',
        'terlambat' => 'bg-amber-100 text-amber-700',
        'menunggu' => 'bg-amber-100 text-amber-700',
        'izin' => 'bg-sky-100 text-sky-400',
        'sakit' => 'bg-sky-100 text-sky-400',
        'cuti' => 'bg-sky-100 text-sky-400',
        'alpha' => 'bg-rose-100 text-rose-700',
    ];

    private const LABEL_ABSENSI = [
        'hadir' => 'Hadir',
        'terlambat' => 'Terlambat',
        'menunggu' => 'Belum absen',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'cuti' => 'Cuti',
        'alpha' => 'Alpha',
    ];

    private const LABEL_AKSI = [
        'login' => 'Masuk ke sistem',
        'logout' => 'Keluar dari sistem',
        'penilaian' => 'Memberikan penilaian',
        'profil' => 'Memperbarui profil',
        'keamanan' => 'Mengubah password',
    ];

    private const DOT_AKSI = [
        'login' => 'bg-emerald-400',
        'logout' => 'bg-slate-400',
        'penilaian' => 'bg-komdigi-cerulean',
        'profil' => 'bg-komdigi-cerulean',
        'keamanan' => 'bg-rose-400',
    ];

    /** Nilai slider default (0–100) saat kriteria belum pernah dinilai. */
    private const NILAI_DEFAULT = 80;

    /** Maksimal minggu yang ditampilkan pada chart. */
    private const MAKS_MINGGU_CHART = 8;

    private ?array $mentorCache = null;

    private ?array $pesertaCache = null;

    /* ======================================================================
       HALAMAN (GET)
       ====================================================================== */

    public function dashboard()
    {
        Akses::pastikanBoleh(Akses::DASHBOARD_PEMBIMBING);
        $peserta = $this->daftarPeserta();
        $ringkasan = $this->ringkasan($peserta);
        $isPenguji = $this->user()->isPenguji();

        if ($isPenguji) {
            // Dashboard penguji fokus ke penilaian akhir: tanpa grafik performa,
            // laporan harian, atau sinyal bimbingan.
            return view('dashboard.pembimbing', [
                'mentor' => $this->mentor(),
                'jumlahPeserta' => count($peserta),
                'ringkasan' => $ringkasan,
                'deltaSkor' => '',
                'perluPerhatian' => array_values(array_filter($peserta, fn (array $p) => $p['status'] === 'perhatian')),
                'pesertaSorot' => array_slice($peserta, 0, 4),
                'penilaianPenguji' => $this->statusPenilaianPenguji($peserta),
            ]);
        }

        return view('dashboard.pembimbing', [
            'mentor' => $this->mentor(),
            'jumlahPeserta' => count($peserta),
            'ringkasan' => $ringkasan,
            'deltaSkor' => '',
            'perluPerhatian' => array_values(array_filter($peserta, fn (array $p) => $p['status'] === 'perhatian')),
            'pesertaSorot' => array_slice($peserta, 0, 4),
            'penilaianPenguji' => null,
        ]);
    }

    /**
     * Status penilaian akhir untuk dashboard penguji: berapa peserta yang
     * sudah/belum dinilai, rata-rata skor yang diberikan, dan daftar peserta
     * yang belum dinilai sebagai antrean kerja penguji.
     *
     * @return array{total: int, sudah: int, belum: int, rata_skor: string, progres: int, belum_list: array<int, array{id: int, nama: string, inisial: string, id_peserta: string, unit: string}>}
     */
    private function statusPenilaianPenguji(array $peserta): array
    {
        $ids = array_column($peserta, 'id');
        $dinilai = Penilaian::where('jenis', Penilaian::JENIS_AKHIR)
            ->whereIn('peserta_id', $ids)
            ->get()
            ->keyBy('peserta_id');

        $belumList = array_values(array_map(fn (array $p): array => [
            'id' => $p['id'],
            'nama' => $p['nama'],
            'inisial' => $p['inisial'],
            'id_peserta' => $p['id_peserta'],
            'unit' => $p['unit_kerja'],
        ], array_filter($peserta, fn (array $p): bool => ! $dinilai->has($p['id']))));

        $total = count($peserta);
        $sudah = $dinilai->count();
        $rata = $dinilai->avg('total_skor');

        return [
            'total' => $total,
            'sudah' => $sudah,
            'belum' => count($belumList),
            'rata_skor' => number_format((float) $rata, 1, ',', '.'),
            'progres' => $total > 0 ? (int) round($sudah / $total * 100) : 0,
            'belum_list' => $belumList,
        ];
    }

    public function peserta()
    {
        $peserta = $this->daftarPeserta();

        return view('fitur_pembimbing.peserta', [
            'mentor' => $this->mentor(),
            'jumlahPeserta' => count($peserta),
            'peserta' => $peserta,
            'ringkasan' => $this->ringkasan($peserta),
        ]);
    }

    /**
     * Detail satu peserta bimbingan. Parameter opsional: tanpa id, peserta
     * pertama dipakai. Peserta di luar bimbingan otomatis 404.
     */
    public function detailPeserta(?User $peserta = null)
    {
        $daftar = $this->daftarPeserta();
        abort_if($daftar === [], 404, 'Belum ada peserta yang ditugaskan kepada Anda.');

        // Tanpa parameter: pakai peserta pertama. Dengan parameter: wajib milik
        // pembimbing yang login, selain itu 404 (bukan diam-diam pindah peserta).
        $kartu = $peserta
            ? collect($daftar)->firstWhere('id', $peserta->id)
            : $daftar[0];
        abort_if($kartu === null, 404, 'Peserta tidak ditemukan dalam bimbingan Anda.');

        $user = User::with(['dataDiri', 'dataMagang.periodeRel', 'dataMagang.institusiRel'])
            ->findOrFail($kartu['id']);
        $periode = $user->dataMagang?->periodeEfektif();
        $kehadiran = $this->ringkasanKehadiran($user, $periode);

        $penilaian = Penilaian::where('peserta_id', $user->id)->get();
        $rataDetail = PenilaianDetail::whereIn('penilaian_id', $penilaian->pluck('id'))->avg('nilai');
        $laporanHarian = $this->laporanHarianPeserta($user);
        $absensi = $this->tabelAbsensi($user);

        return view('fitur_pembimbing.detailpeserta', [
            'mentor' => $this->mentor(),
            'jumlahPeserta' => count($daftar),
            'peserta' => $kartu,
            'statistik' => [
                [
                    'label' => 'Skor Kinerja',
                    'nilai' => (string) $kartu['skor'],
                    'warna' => $kartu['skor_color'],
                    'keterangan' => $kartu['skor'] > 0 ? Penilaian::gradeDariSkor((float) $kartu['skor']) : 'Belum dinilai',
                ],
                [
                    'label' => 'Kehadiran',
                    'nilai' => $kartu['kehadiran'].'%',
                    'warna' => 'text-emerald-400',
                    'keterangan' => $kehadiran['hadir'].' Hadir • '.$kehadiran['terlambat'].' Terlambat',
                ],
                [
                    'label' => 'Laporan Harian',
                    'nilai' => (string) count($laporanHarian),
                    'warna' => 'text-sky-400',
                    'keterangan' => count($laporanHarian) > 0
                        ? 'entri tersinkron dari aplikasi laporan'
                        : 'Belum ada laporan tersinkron',
                ],
                [
                    'label' => 'Penilaian',
                    'nilai' => $rataDetail ? number_format((float) $rataDetail, 1) : '—',
                    'warna' => 'text-amber-400',
                    'keterangan' => 'Rata-rata dari '.$penilaian->count().' penilaian',
                ],
            ],
            'chartKehadiran' => (function () use ($user, $periode) {
                $mingguan = $this->kehadiranMingguan($user, $periode);

                return $this->chartBar($mingguan['labels'], $mingguan['data']);
            })(),
            'absensi' => $absensi,
            'opsiBulan' => collect($absensi)
                ->map(fn (array $a) => ['value' => $a['bulan_key'], 'label' => $a['bulan_label']])
                ->unique('value')
                ->values()
                ->all(),
            'riwayatPenilaian' => $this->riwayatPenilaianDetail($user),
            'laporanHarian' => $laporanHarian,
        ]);
    }

    public function penilaianPeserta(Request $request)
    {
        Akses::pastikanBoleh(Akses::PENILAIAN_BERI);
        $daftar = $this->daftarPeserta();
        abort_if($daftar === [], 404, 'Belum ada peserta yang ditugaskan kepada Anda.');

        $idDiminta = (int) $request->query('peserta', 0) ?: (int) old('peserta_id', 0);
        // Id diminta tapi bukan penugasan kita → 404, jangan diam-diam pindah peserta.
        $kartu = $idDiminta ? collect($daftar)->firstWhere('id', $idDiminta) : $daftar[0];
        abort_if($kartu === null, 404, 'Peserta tidak ditemukan dalam penugasan Anda.');

        $user = User::with('dataMagang.periodeRel')->findOrFail($kartu['id']);
        $periode = $user->dataMagang?->periodeEfektif();

        return view('fitur_pembimbing.penilaianpeserta', [
            'mentor' => $this->mentor(),
            'jumlahPeserta' => count($daftar),
            'pesertaTerpilih' => $kartu,
            'opsiPeserta' => $daftar,
            'kriteria' => $this->kriteriaForm($user, $periode),
            'kehadiran' => KehadiranPenilaian::ringkas($user, $periode),
            'penilaianAkhir' => Penilaian::with('detail.kriteria')
                ->where('peserta_id', $user->id)
                ->where('jenis', Penilaian::JENIS_AKHIR)
                ->first(),
        ]);
    }

    /**
     * Rekapitulasi total absensi per peserta bimbingan (read-only). Bukan
     * entri harian — satu baris per peserta berisi jumlah hadir/terlambat/
     * izin/alpha dan persentase kehadiran. Sumber datanya masih dummy dari
     * seeder; ke depan disinkron otomatis dari aplikasi absensi (kolom sumber
     * tabel absensi).
     */
    public function absensi()
    {
        Akses::pastikanBoleh(Akses::ABSENSI_LIHAT);
        $daftar = $this->daftarPeserta();
        $ids = array_column($daftar, 'id');

        // Jumlah per status untuk tiap peserta — cukup satu query group-by.
        $statusPerPeserta = $ids === []
            ? collect()
            : Absensi::whereIn('user_id', $ids)
                ->selectRaw('user_id, status, count(*) as jumlah')
                ->groupBy('user_id', 'status')
                ->get()
                ->groupBy('user_id');

        $peserta = array_map(function (array $p) use ($statusPerPeserta) {
            $hitung = $statusPerPeserta->get($p['id'], collect())
                ->pluck('jumlah', 'status')
                ->all();

            return $p + [
                'hadir' => (int) ($hitung['hadir'] ?? 0),
                'terlambat' => (int) ($hitung['terlambat'] ?? 0),
                'izin' => (int) ($hitung['izin'] ?? 0) + (int) ($hitung['sakit'] ?? 0) + (int) ($hitung['cuti'] ?? 0),
                'alpha' => (int) ($hitung['alpha'] ?? 0),
                'belum' => (int) ($hitung['menunggu'] ?? 0),
                'total_hari' => array_sum($hitung),
            ];
        }, $daftar);

        $rekap = [
            'hadir' => array_sum(array_column($peserta, 'hadir')),
            'terlambat' => array_sum(array_column($peserta, 'terlambat')),
            'izin' => array_sum(array_column($peserta, 'izin')),
            'alpha' => array_sum(array_column($peserta, 'alpha')),
            'belum' => array_sum(array_column($peserta, 'belum')),
        ];

        return view('fitur_pembimbing.absensi', [
            'mentor' => $this->mentor(),
            'jumlahPeserta' => count($daftar),
            'peserta' => $peserta,
            'rekap' => $rekap,
            'totalEntri' => array_sum($rekap),
        ]);
    }

    public function laporanBimbingan()
    {
        $peserta = $this->daftarPeserta();
        $ringkasan = $this->ringkasan($peserta);

        return view('fitur_pembimbing.laporanbimbingan', [
            'mentor' => $this->mentor(),
            'jumlahPeserta' => count($peserta),
            'peserta' => $peserta,
            'ringkasan' => $ringkasan,
            'rekapAbsensi' => $this->rekapAbsensiKumulatif(array_column($peserta, 'id')),
            'kelengkapan' => $this->kelengkapanLaporan($peserta),
        ]);
    }

    public function exportLaporanBimbingan(string $format): StreamedResponse
    {
        $peserta = $this->daftarPeserta();
        $ringkasan = $this->ringkasan($peserta);
        $mentor = $this->mentor();
        $rekapAbsensi = $this->rekapAbsensiKumulatif(array_column($peserta, 'id'));
        $kelengkapan = $this->kelengkapanLaporan($peserta);
        $stamp = now()->timezone('Asia/Jakarta')->format('Ymd-His');
        $baris = [];

        foreach ($peserta as $p) {
            $baris[] = [
                $p['nama'],
                $p['id_peserta'],
                $p['institusi'],
                $p['periode'],
                (string) round((float) $p['skor']),
                $p['kehadiran'].'%',
                $p['laporan_harian'].' entri',
                (string) $p['jumlah_penilaian'],
                $p['gaya']['label'],
            ];
        }

        if ($format === 'excel') {
            $csv = [
                ['Laporan Bimbingan - '.$mentor['role'].' '.$mentor['nama']],
                ['Diekspor', now()->timezone('Asia/Jakarta')->translatedFormat('d F Y H.i').' WIB'],
                ['Total peserta', $ringkasan['total']],
                ['Rata-rata skor kinerja', $ringkasan['rata_skor']],
                ['Rata-rata kehadiran', $ringkasan['rata_kehadiran'].'%'],
                ['Rekap absensi', 'Hadir '.$rekapAbsensi['hadir'].' | Terlambat '.$rekapAbsensi['terlambat']
                    .' | Izin/Sakit/Cuti '.$rekapAbsensi['izin'].' | Alpha '.$rekapAbsensi['alpha']],
                ['Kelengkapan laporan harian', $kelengkapan['lengkap'].' dari '.$kelengkapan['total']
                    .' peserta ('.$kelengkapan['persen'].'%)'],
                [],
                ['No', 'Peserta', 'ID Peserta', 'Institusi', 'Periode', 'Skor', 'Kehadiran',
                    'Laporan Harian', 'Penilaian', 'Status'],
            ];

            foreach ($baris as $index => $row) {
                array_unshift($row, (string) ($index + 1));
                $csv[] = $row;
            }

            return $this->unduhCsv('laporan-bimbingan-'.$stamp.'.csv', $csv);
        }

        return $this->unduhPdfLaporanBimbingan(
            'laporan-bimbingan-'.$stamp.'.pdf',
            $mentor,
            $ringkasan,
            $rekapAbsensi,
            $kelengkapan,
            $baris,
        );
    }

    private function unduhCsv(string $namaFile, array $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($baris) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            foreach ($baris as $b) {
                fputcsv($handle, array_map(
                    fn ($v) => is_scalar($v) || $v === null ? $v : json_encode($v, JSON_UNESCAPED_UNICODE),
                    $b,
                ));
            }

            fclose($handle);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function unduhPdfLaporanBimbingan(
        string $namaFile,
        array $mentor,
        array $ringkasan,
        array $rekapAbsensi,
        array $kelengkapan,
        array $baris,
    ): StreamedResponse {
        $width = 842;
        $height = 595;
        $margin = 36;
        $columns = [
            ['label' => 'No', 'x' => 36, 'width' => 24],
            ['label' => 'Peserta', 'x' => 62, 'width' => 135],
            ['label' => 'ID Peserta', 'x' => 200, 'width' => 72],
            ['label' => 'Institusi', 'x' => 275, 'width' => 132],
            ['label' => 'Periode', 'x' => 410, 'width' => 104],
            ['label' => 'Skor', 'x' => 517, 'width' => 39],
            ['label' => 'Hadir', 'x' => 559, 'width' => 43],
            ['label' => 'Laporan', 'x' => 605, 'width' => 48],
            ['label' => 'Nilai', 'x' => 656, 'width' => 40],
            ['label' => 'Status', 'x' => 699, 'width' => 106],
        ];
        $pages = [];
        $ops = '';
        $y = (float) ($height - $margin);

        $newPage = function () use (&$pages, &$ops, &$y, $height, $margin): void {
            if ($ops !== '') {
                $pages[] = $ops;
            }
            $ops = '';
            $y = (float) ($height - $margin);
        };

        $tableHeader = function () use (&$ops, &$y, $columns, $margin, $width): void {
            $y -= 14;
            foreach ($columns as $col) {
                $ops .= $this->pdfTextAt($col['x'], $y, $col['label'], 8);
            }
            $y -= 5;
            $ops .= sprintf("0.7 w %.2F %.2F m %.2F %.2F l S\n", $margin, $y, $width - $margin, $y);
            $y -= 5;
        };

        $newPage();
        $ops .= $this->pdfTextAt($margin, $y, 'LAPORAN BIMBINGAN', 16);
        $y -= 20;
        $ops .= $this->pdfTextAt($margin, $y, $mentor['role'].' - '.$mentor['nama'], 10);
        $y -= 14;
        $ops .= $this->pdfTextAt($margin, $y, $mentor['instansi'], 8);
        $y -= 13;
        $ops .= $this->pdfTextAt(
            $margin,
            $y,
            'Diekspor '.now()->timezone('Asia/Jakarta')->translatedFormat('d F Y H.i').' WIB',
            8,
        );
        $y -= 17;
        $ops .= $this->pdfTextAt(
            $margin,
            $y,
            'Total peserta: '.$ringkasan['total'].' | Rata-rata skor kinerja: '.$ringkasan['rata_skor']
                .' | Rata-rata kehadiran: '.$ringkasan['rata_kehadiran'].'%',
            8,
        );
        $y -= 13;
        $ops .= $this->pdfTextAt(
            $margin,
            $y,
            'Rekap absensi: Hadir '.$rekapAbsensi['hadir'].' | Terlambat '.$rekapAbsensi['terlambat']
                .' | Izin/Sakit/Cuti '.$rekapAbsensi['izin'].' | Alpha '.$rekapAbsensi['alpha'],
            8,
        );
        $y -= 13;
        $ops .= $this->pdfTextAt(
            $margin,
            $y,
            'Kelengkapan laporan harian: '.$kelengkapan['lengkap'].' dari '.$kelengkapan['total']
                .' peserta ('.$kelengkapan['persen'].'%)',
            8,
        );
        $tableHeader();

        foreach ($baris as $index => $row) {
            if ($y < $margin + 18) {
                $newPage();
                $ops .= $this->pdfTextAt($margin, $y, 'LAPORAN BIMBINGAN (lanjutan)', 12);
                $y -= 12;
                $tableHeader();
            }

            $y -= 14;
            $cells = array_merge([(string) ($index + 1)], $row);
            foreach ($columns as $i => $col) {
                $maxChars = max(4, (int) floor($col['width'] / 4.4));
                $value = Str::limit((string) ($cells[$i] ?? ''), $maxChars, '..');
                $ops .= $this->pdfTextAt($col['x'], $y, $value, 8);
            }
        }

        $pages[] = $ops;

        $objects = [];
        $kids = [];
        $pageCount = count($pages);
        for ($i = 0; $i < $pageCount; $i++) {
            $kids[] = (4 + $i * 2).' 0 R';
        }

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';

        foreach ($pages as $i => $content) {
            $pageObj = 4 + $i * 2;
            $contentObj = $pageObj + 1;
            $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$width.' '.$height
                .'] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$contentObj.' 0 R >>';
            $objects[$contentObj] = '<< /Length '.strlen($content)." >>\nstream\n".$content.'endstream';
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num." 0 obj\n".$body."\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $maxNum = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maxNum + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= $maxNum; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size ".($maxNum + 1)." /Root 1 0 R >>\nstartxref\n".$xrefPos."\n%%EOF";

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf;
        }, $namaFile, ['Content-Type' => 'application/pdf']);
    }

    private function pdfTextAt(float $x, float $y, string $text, float $size = 9.0): string
    {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        if ($ascii === false) {
            $ascii = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);

        return sprintf("BT /F1 %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $size, $x, $y, $escaped);
    }

    /**
     * Total akumulasi absensi seluruh peserta bimbingan — angka rekapitulasi
     * untuk laporan ke atas, bukan data per individu.
     *
     * @return array{hadir: int, terlambat: int, izin: int, alpha: int, total: int}
     */
    private function rekapAbsensiKumulatif(array $ids): array
    {
        if ($ids === []) {
            return ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'alpha' => 0, 'total' => 0];
        }

        $jumlah = Absensi::whereIn('user_id', $ids)
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $izin = (int) $jumlah->get('izin', 0) + (int) $jumlah->get('sakit', 0) + (int) $jumlah->get('cuti', 0);
        $hadir = (int) $jumlah->get('hadir', 0);
        $terlambat = (int) $jumlah->get('terlambat', 0);

        return [
            'hadir' => $hadir,
            'terlambat' => $terlambat,
            'izin' => $izin,
            'alpha' => (int) $jumlah->get('alpha', 0),
            'total' => $hadir + $terlambat + $izin + (int) $jumlah->get('alpha', 0),
        ];
    }

    /**
     * Kelengkapan laporan harian minggu ini: berapa peserta yang laporannya
     * lengkap dibanding hari kerja yang sudah berjalan, plus daftar peserta
     * yang hadir/terlambat di suatu hari tapi tidak mengisi laporan harian
     * pada hari yang sama (hari kosong).
     *
     * @return array{hari_kerja: int, lengkap: int, total: int, persen: int, gap_list: array<int, array{nama: string, inisial: string, id: int, hari_kosong: int}>}
     */
    private function kelengkapanLaporan(array $peserta): array
    {
        $ids = array_column($peserta, 'id');
        $mulai = Carbon::today()->startOfWeek(Carbon::MONDAY);
        $hariKerja = $ids === [] ? 0 : $this->hitungHariKerja($mulai, Carbon::today());

        if ($ids === [] || $hariKerja === 0) {
            return [
                'hari_kerja' => $hariKerja,
                'lengkap' => 0,
                'total' => count($peserta),
                'persen' => 100,
                'gap_list' => [],
            ];
        }

        $laporanMingguIni = Laporan::where('tipe', Laporan::TIPE_HARIAN)
            ->whereIn('user_id', $ids)
            ->whereBetween('tanggal', [$mulai->toDateString(), Carbon::today()->toDateString()])
            ->groupBy('user_id')
            ->selectRaw('user_id, count(*) as jumlah')
            ->pluck('jumlah', 'user_id');

        // Tanggal hadir/terlambat vs tanggal laporan → hari kerja tanpa laporan.
        $tanggalHadir = Absensi::whereIn('user_id', $ids)
            ->whereIn('status', ['hadir', 'terlambat'])
            ->whereBetween('tanggal', [$mulai->toDateString(), Carbon::today()->toDateString()])
            ->get(['user_id', 'tanggal'])
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('tanggal?->toDateString', 'tanggal?->toDateString')->filter());

        $tanggalLaporan = Laporan::where('tipe', Laporan::TIPE_HARIAN)
            ->whereIn('user_id', $ids)
            ->whereBetween('tanggal', [$mulai->toDateString(), Carbon::today()->toDateString()])
            ->get(['user_id', 'tanggal'])
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('tanggal?->toDateString')->filter()->unique());

        $gapList = [];
        $lengkap = 0;
        foreach ($peserta as $p) {
            $id = $p['id'];
            $hariKosong = $tanggalHadir->get($id, collect())
                ->diff($tanggalLaporan->get($id, collect()))
                ->count();

            if ($hariKosong === 0 && (int) ($laporanMingguIni[$id] ?? 0) >= $hariKerja) {
                $lengkap++;
            }

            if ($hariKosong > 0) {
                $gapList[] = [
                    'nama' => $p['nama'],
                    'inisial' => $p['inisial'],
                    'id' => $id,
                    'hari_kosong' => $hariKosong,
                ];
            }
        }

        usort($gapList, fn (array $a, array $b) => $b['hari_kosong'] <=> $a['hari_kosong']);

        return [
            'hari_kerja' => $hariKerja,
            'lengkap' => $lengkap,
            'total' => count($peserta),
            'persen' => count($peserta) > 0 ? (int) round($lengkap / count($peserta) * 100) : 100,
            'gap_list' => $gapList,
        ];
    }

    public function profile()
    {
        return view('fitur_pembimbing.profile', [
            'mentor' => $this->mentor(),
            'aktivitas' => ActivityLog::where('user_id', $this->user()->id)
                ->terbaru()
                ->take(6)
                ->get()
                ->map(fn (ActivityLog $log) => [
                    'aksi' => self::LABEL_AKSI[$log->aksi] ?? ucfirst((string) $log->aksi),
                    'detail' => trim(($log->deskripsi ?: self::LABEL_AKSI[$log->aksi] ?? '').' • '
                        .($log->created_at?->translatedFormat('j M Y, H.i') ?? '')),
                    'dot' => self::DOT_AKSI[$log->aksi] ?? 'bg-slate-400',
                ])
                ->all(),
        ]);
    }

    /* ======================================================================
       AKSI FORM (POST)
       ====================================================================== */

    public function simpanPenilaian(Request $request)
    {
        Akses::pastikanBoleh(Akses::PENILAIAN_BERI);
        $validated = $request->validate([
            'peserta_id' => ['required', 'integer'],
            'kriteria' => ['required', 'array'],
            'kriteria.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'komentar' => ['required', 'string', 'min:5', 'max:2000'],
        ], [
            'komentar.required' => 'Mohon isi komentar keseluruhan sebelum menyimpan.',
            'komentar.min' => 'Komentar keseluruhan minimal 5 karakter.',
            'kriteria.required' => 'Mohon isi nilai untuk setiap kriteria penilaian.',
        ]);

        $ids = $this->bimbingan()->pluck('user_id')->all();
        abort_unless(in_array((int) $validated['peserta_id'], $ids, true), 403, 'Peserta bukan penugasan Anda.');

        $peserta = User::with('dataMagang.periodeRel')->findOrFail((int) $validated['peserta_id']);

        // Penilaian akhir hanya boleh diberikan sekali. Koreksi nilai setelah
        // tersimpan adalah hak admin (override di Kelola Penilaian).
        $sudahDinilai = Penilaian::where('peserta_id', $peserta->id)
            ->where('jenis', Penilaian::JENIS_AKHIR)
            ->where('periode_key', Penilaian::PERIODE_AKHIR)
            ->exists();
        if ($sudahDinilai) {
            return back()->with('error', 'Penilaian akhir sudah tersimpan dan terkunci. Hubungi admin bila ada kesalahan nilai.');
        }

        $periode = $peserta->dataMagang?->periodeEfektif();
        $kriteriaAktif = KriteriaPenilaian::aktif()->terurut()->get()->keyBy('id');
        abort_if($kriteriaAktif->isEmpty(), 422, 'Belum ada kriteria penilaian aktif.');

        $nilai = [];
        foreach ($kriteriaAktif as $id => $kriteria) {
            if ($kriteria->auto_absensi) {
                // Kriteria disiplin & kehadiran diambil otomatis dari rekap absensi (0–100).
                $nilai[$id] = KehadiranPenilaian::nilaiKriteria($peserta, $periode);

                continue;
            }

            $skalaSeratus = $validated['kriteria'][$id] ?? null;
            if ($skalaSeratus === null || $skalaSeratus === '') {
                continue;
            }
            // Slider dan penyimpanan sama-sama memakai skala 0–100.
            $nilai[$id] = round(max(0, min(100, (float) $skalaSeratus)), 1);
        }
        abort_if($nilai === [], 422, 'Kriteria penilaian tidak dikenali.');

        $penilaian = DB::transaction(function () use ($peserta, $validated, $nilai): Penilaian {
            $penilaian = Penilaian::create([
                'peserta_id' => $peserta->id,
                'penilai_id' => $this->user()->id,
                'jenis' => Penilaian::JENIS_AKHIR,
                'periode_key' => Penilaian::PERIODE_AKHIR,
                'periode_label' => 'Penilaian Akhir',
                'komentar' => $validated['komentar'],
                'tanggal' => Carbon::today(),
                'status' => 'final',
                'di_override_admin' => false,
            ]);

            $details = [];
            foreach ($nilai as $idKriteria => $nilaiKriteria) {
                $details[] = [
                    'penilaian_id' => $penilaian->id,
                    'kriteria_penilaian_id' => $idKriteria,
                    'nilai' => $nilaiKriteria,
                ];
            }
            PenilaianDetail::upsert($details, ['penilaian_id', 'kriteria_penilaian_id'], ['nilai']);

            $total = Penilaian::hitungSkorBerbobot($nilai);
            $penilaian->update([
                'total_skor' => $total,
                'grade' => Penilaian::gradeDariSkor($total),
            ]);

            return $penilaian;
        });

        $pesan = 'Penilaian akhir untuk '.$peserta->nama_lengkap.' tersimpan dengan nilai akhir '
            .number_format((float) $penilaian->total_skor, 1, ',', '.').' — '.$penilaian->grade
            .'. Nilai terkunci; koreksi hanya dapat dilakukan admin.';

        ActivityLog::catat('penilaian', $pesan, $this->user());

        return redirect()
            ->route('pembimbing.penilaianpeserta', ['peserta' => $peserta->id])
            ->with('success', $pesan);
    }

    /** Simpan foto profil pembimbing/penguji (dari halaman profil). */
    public function simpanFoto(Request $request)
    {
        $request->validate([
            'foto' => ['required', 'image', 'max:2048'],
        ], [
            'foto.required' => 'Mohon pilih foto terlebih dahulu.',
            'foto.image' => 'Berkas harus berupa gambar (JPG, PNG, WebP).',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = $this->user();
        $user->simpanAvatar($request->file('foto'));

        ActivityLog::catat('profil', 'Memperbarui foto profil.', $user);

        return back()->with('success', 'Foto profil berhasil diperbarui!');
    }

    /** Hapus foto profil pembimbing/penguji (kembali ke inisial). */
    public function hapusFoto()
    {
        $user = $this->user();

        if (empty($user->avatar_path)) {
            return redirect()->route('pembimbing.profile')->with('error', 'Belum ada foto profil untuk dihapus.');
        }

        $user->buangAvatar();

        ActivityLog::catat('profil', 'Menghapus foto profil.', $user);

        return redirect()->route('pembimbing.profile')->with('success', 'Foto profil berhasil dihapus.');
    }

    public function simpanProfil(Request $request)
    {
        $user = $this->user();
        $diri = DataDiri::firstOrNew(['user_id' => $user->id]);

        // Normalisasi nomor HP sebelum validasi unik agar format berpemisah
        // tidak lolos pengecekan lalu bentrok di database.
        $request->merge([
            'telepon' => preg_replace('/\D+/', '', (string) $request->input('telepon')) ?? '',
        ]);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'nip' => ['required', 'string', 'max:50'],
            'email' => [
                'required', 'email', 'max:100',
                Rule::unique('users', 'email')->ignore($user->id),
                Rule::unique('data_diri', 'email')->ignore($diri->id),
            ],
            'telepon' => [
                'required', 'string', 'max:30',
                Rule::unique('data_diri', 'no_hp')->ignore($diri->id),
            ],
            'jabatan' => ['required', 'string', 'max:100'],
            'unit_kerja' => ['required', 'string', Rule::in(DataMagang::daftarUnitKerja())],
            'instansi' => ['required', 'string', 'max:150'],
        ], [
            'email.unique' => 'Email tersebut sudah dipakai akun lain.',
            'telepon.unique' => 'Nomor HP tersebut sudah dipakai akun lain.',
        ], [
            'unit_kerja' => 'unit kerja',
        ]);

        $user->update([
            'nama_lengkap' => $validated['nama'],
            'email' => $validated['email'],
        ]);

        if (! $diri->exists) {
            $diri->nik = '1272'.str_pad((string) $user->id, 12, '0', STR_PAD_LEFT);
            $diri->tempat_lahir = '-';
            $diri->tanggal_lahir = '1990-01-01';
            $diri->alamat = '-';
            $diri->jenis_kelamin = 'L';
        }
        $diri->fill([
            'nama_lengkap' => $validated['nama'],
            'email' => $validated['email'],
            'nip' => $validated['nip'],
            'no_hp' => $validated['telepon'],
            'jabatan' => $validated['jabatan'],
            'unit_kerja' => $validated['unit_kerja'],
            'instansi' => $validated['instansi'],
        ])->save();

        $this->mentorCache = null;
        ActivityLog::catat('profil', 'Memperbarui data profil pembimbing.', $user);

        return redirect()->route('pembimbing.profile')->with('success', 'Profil berhasil diperbarui!');
    }

    public function gantiPassword(Request $request)
    {
        $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'confirmed', 'different:password_lama'],
        ], [
            'password_lama.required' => 'Mohon isi password saat ini.',
            'password_baru.required' => 'Mohon isi password baru.',
            'password_baru.min' => 'Password baru minimal 8 karakter.',
            'password_baru.confirmed' => 'Konfirmasi password tidak cocok.',
            'password_baru.different' => 'Password baru tidak boleh sama dengan password lama.',
        ]);

        $user = $this->user();

        if (! Hash::check($request->input('password_lama'), $user->password)) {
            return back()->withErrors(['password_lama' => 'Password saat ini tidak sesuai.'])->withInput();
        }

        // Kolom password memakai cast "hashed", jadi cukup isi nilai mentahnya.
        $user->update(['password' => $request->input('password_baru')]);

        ActivityLog::catat('keamanan', 'Mengubah password akun.', $user);

        return redirect()->route('pembimbing.profile')->with('success', 'Password berhasil diubah!');
    }

    /* ======================================================================
       IDENTITAS PEMBIMBING & DAFTAR PESERTA BIMBINGAN
       ====================================================================== */

    private function user(): User
    {
        return auth()->user();
    }

    /** Semua data_magang yang ditugaskan ke user yang sedang login. */
    private function bimbingan(bool $withStatistics = false): Collection
    {
        $kolom = $this->user()->isPenguji() ? 'penguji_id' : 'pembimbing_id';

        $query = DataMagang::with(['user', 'institusiRel', 'periodeRel'])
            ->where($kolom, $this->user()->id)
            ->whereHas('user')
            ->orderBy('id');

        if ($withStatistics) {
            $query->with(['user' => fn (BelongsTo $users) => $users
                ->withCount(['penilaian', 'laporan as laporan_harian_count' => fn ($query) => $query
                    ->where('tipe', Laporan::TIPE_HARIAN)])
                ->addSelect(['skor_terbaru' => Penilaian::select('total_skor')
                    ->whereColumn('peserta_id', 'users.id')
                    ->orderByDesc('tanggal')
                    ->orderByDesc('id')
                    ->limit(1),
                ]),
            ]);
        }

        return $query->get()->values();
    }

    /** Kartu tampilan pembimbing (dipakai header, sidebar, dan halaman profil). */
    private function mentor(): array
    {
        if ($this->mentorCache !== null) {
            return $this->mentorCache;
        }

        $user = $this->user();
        $user->loadMissing('dataDiri');
        $diri = $user->dataDiri;
        $nama = (string) $user->nama_lengkap;
        $instansi = (string) ($diri?->instansi ?: 'Dinas Komunikasi dan Informatika');
        $singkat = $this->instansiSingkat($instansi);
        $penguji = $user->isPenguji();

        return $this->mentorCache = [
            'nama' => $nama,
            'nama_gelar' => $nama,
            'nama_pendek' => trim(Str::before($nama, ',')),
            'inisial' => $user->inisial,
            'avatar' => $user->urlAvatar(),
            'nip' => $diri?->nip ?: '—',
            'id_pembimbing' => ($penguji ? 'PG-' : 'PB-').($user->created_at?->year ?? now()->year)
                .'-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'email' => $user->email,
            'telepon' => $diri?->no_hp ?: '—',
            'jabatan' => $diri?->jabatan ?: '—',
            'unit_kerja' => $diri?->unit_kerja ?: '—',
            'instansi' => $instansi,
            'instansi_singkat' => $singkat,
            'unit_penempatan' => $singkat,
            'role' => $penguji ? 'Penguji' : 'Pembimbing',
            'bergabung' => $user->created_at?->translatedFormat('j F Y') ?? '—',
            'periode_aktif' => $this->periodeAktif()?->nama ?? 'Belum ada periode aktif',
            'status_akun' => ucfirst((string) $user->status),
        ];
    }

    private function instansiSingkat(string $instansi): string
    {
        $singkat = str_replace(
            ['Komunikasi dan Informatika', 'Kabupaten', 'Republik Indonesia'],
            ['Kominfo', 'Kab.', 'RI'],
            $instansi,
        );

        return Str::limit($singkat, 60, '');
    }

    private function periodeAktif(): ?Periode
    {
        return Periode::query()->aktif()->orderByDesc('tanggal_mulai')->first()
            ?? Periode::query()->orderByDesc('tanggal_mulai')->first();
    }

    /** Daftar peserta bimbingan dalam bentuk array siap-render (di-cache per request). */
    private function daftarPeserta(): array
    {
        return $this->pesertaCache ??= $this->participants();
    }

    private function participants(): array
    {
        $bimbingan = $this->bimbingan(withStatistics: true);
        if ($bimbingan->isEmpty()) {
            return [];
        }

        $minSkor = (float) Pengaturan::ambil('min_skor', 75);
        $minKehadiran = (int) Pengaturan::ambil('min_kehadiran', 80);
        $absensi = Absensi::whereIn('user_id', $bimbingan->pluck('user_id'))
            ->get(['user_id', 'tanggal', 'status'])
            ->groupBy('user_id');

        $kartu = [];
        foreach ($bimbingan->values() as $urut => $magang) {
            $kartu[] = $this->kartuPeserta(
                $magang, (int) $urut, $minSkor, $minKehadiran, $absensi->get($magang->user_id, collect()),
            );
        }

        return $kartu;
    }

    /** @param Collection<int, Absensi> $absensi */
    private function kartuPeserta(DataMagang $magang, int $urut, float $minSkor, int $minKehadiran, Collection $absensi): array
    {
        $user = $magang->user;
        $periode = $magang->periodeEfektif();
        $totalMinggu = max(1, (int) ($periode?->total_minggu ?? 1));

        $kehadiranRingkas = $this->ringkasanKehadiran($user, $periode, $absensi);
        $kehadiran = $this->persenKehadiran($kehadiranRingkas, $this->totalHariKerja($periode));

        $skor = (int) round((float) ($user->skor_terbaru ?? 0));
        $jumlahPenilaian = (int) $user->penilaian_count;

        $senin = Carbon::today()->startOfWeek();
        $hariIni = Carbon::today();
        $terlambatMingguIni = $absensi->filter(fn (Absensi $row) => $row->status === 'terlambat'
            && $row->tanggal?->greaterThanOrEqualTo($senin)
            && $row->tanggal->lessThanOrEqualTo($hariIni))->count();

        $status = match (true) {
            $magang->status === 'selesai', $user->status === 'selesai' => 'selesai',
            $magang->status === 'nonaktif', $user->status === 'nonaktif' => 'perhatian',
            $skor > 0 && $skor < $minSkor => 'perhatian',
            $kehadiran < $minKehadiran => 'perhatian',
            default => 'aktif',
        };

        [$catatan, $catatanBadge] = $this->catatanPeserta(
            $status, $kehadiran, $minKehadiran, $terlambatMingguIni, $skor, $minSkor,
        );

        return [
            'id' => $user->id,
            'nama' => $user->nama_lengkap,
            'inisial' => $user->inisial,
            'id_peserta' => $magang->id_kode ?: 'MKD-'.$user->id,
            'institusi' => $magang->institusi_label ?: '—',
            'skor' => $skor,
            'kehadiran' => $kehadiran,
            'laporan_harian' => (int) ($user->laporan_harian_count ?? 0),
            'jumlah_penilaian' => $jumlahPenilaian,
            'status' => $status,
            'avatar' => self::AVATAR[$urut % count(self::AVATAR)],
            'bar' => self::BAR[$urut % count(self::BAR)],
            'catatan' => $catatan,
            'catatan_badge' => $catatanBadge,
            'unit_kerja' => $magang->penempatan ?: '—',
            'periode' => $periode?->rentang ?: ($magang->periode_label ?: '—'),
            'periode_key' => $this->periodeKey($periode),
            'skor_color' => $skor >= 80 ? 'text-emerald-400' : ($skor >= 75 ? 'text-sky-400' : 'text-amber-400'),
            'hadir_color' => $kehadiran >= 80 ? 'text-emerald-400' : ($kehadiran >= 70 ? 'text-amber-400' : 'text-rose-400'),
            'card_border' => $status === 'perhatian' ? 'border-rose-500/30' : 'border-white/8',
            'gaya' => $this->statusGaya($status),
        ];
    }

    /**
     * @return array{0: string|null, 1: string|null}
     */
    private function catatanPeserta(
        string $status,
        int $kehadiran,
        int $minKehadiran,
        int $terlambatMingguIni,
        int $skor,
        float $minSkor,
    ): array {
        if ($status !== 'perhatian') {
            return [null, null];
        }

        if ($kehadiran < $minKehadiran) {
            return ['Kehadiran '.$kehadiran.'%', 'bg-rose-100 text-rose-700'];
        }
        if ($terlambatMingguIni > 0) {
            return [$terlambatMingguIni.'x Terlambat minggu ini', 'bg-amber-100 text-amber-700'];
        }
        if ($skor > 0 && $skor < $minSkor) {
            return ['Skor di bawah '.(int) $minSkor, 'bg-amber-100 text-amber-700'];
        }

        return ['Perlu pendampingan', 'bg-amber-100 text-amber-700'];
    }

    private function statusGaya(string $status): array
    {
        return match ($status) {
            'perhatian' => [
                'label' => 'Butuh perhatian',
                'label_panjang' => 'Butuh Perhatian',
                'badge' => 'bg-amber-100 text-amber-700',
                'dot' => 'bg-amber-500',
                'badge_soft' => 'bg-amber-500/15 text-amber-400',
                'dot_soft' => 'bg-amber-400',
                'border_soft' => 'border-amber-500/30',
            ],
            'selesai' => [
                'label' => 'Selesai',
                'label_panjang' => 'Selesai',
                'badge' => 'bg-slate-100 text-slate-400',
                'dot' => 'bg-slate-400',
                'badge_soft' => 'bg-slate-500/20 text-slate-400',
                'dot_soft' => 'bg-slate-400',
                'border_soft' => 'border-slate-500/30',
            ],
            default => [
                'label' => 'Aktif',
                'label_panjang' => 'Aktif',
                'badge' => 'bg-emerald-100 text-emerald-700',
                'dot' => 'bg-emerald-500',
                'badge_soft' => 'bg-emerald-500/15 text-emerald-400',
                'dot_soft' => 'bg-emerald-400',
                'border_soft' => 'border-emerald-500/30',
            ],
        };
    }

    private function periodeKey(?Periode $periode): string
    {
        if (! $periode?->kode) {
            return 'all';
        }

        // "okt-des-2026" → "okt-des" (dipakai filter JS pada tabel peserta).
        return preg_replace('/-\d{4}$/', '', (string) $periode->kode) ?: 'all';
    }

    private function ringkasan(array $peserta): array
    {
        $total = count($peserta);
        $skor = array_column($peserta, 'skor');
        $skorTerisi = array_values(array_filter($skor, fn (int $s) => $s > 0));

        $distribusi = [
            count(array_filter($skor, fn (int $s) => $s >= 90)),
            count(array_filter($skor, fn (int $s) => $s >= 80 && $s < 90)),
            count(array_filter($skor, fn (int $s) => $s >= 70 && $s < 80)),
            count(array_filter($skor, fn (int $s) => $s < 70)),
        ];

        return [
            'total' => $total,
            'aktif' => count(array_filter($peserta, fn (array $p) => in_array($p['status'], ['aktif', 'perhatian'], true))),
            'perhatian' => count(array_filter($peserta, fn (array $p) => $p['status'] === 'perhatian')),
            'selesai' => count(array_filter($peserta, fn (array $p) => $p['status'] === 'selesai')),
            'rata_skor' => number_format($skorTerisi ? array_sum($skorTerisi) / count($skorTerisi) : 0, 1, ',', '.'),
            'rata_kehadiran' => (int) round($total ? array_sum(array_column($peserta, 'kehadiran')) / $total : 0),
            'penilaian_diberikan' => array_sum(array_column($peserta, 'jumlah_penilaian')),
            'laporan_harian' => array_sum(array_column($peserta, 'laporan_harian')),
            'distribusi' => $distribusi,
        ];
    }

    /* ======================================================================
       DATA PENDUKUNG HALAMAN
       ====================================================================== */

    /**
     * Kriteria penilaian untuk form slider (skala 0–100 di layar, 0–5 di database).
     * Kriteria berauto-absensi memakai nilai hasil perhitungan rekap absensi.
     *
     * @return array<int, array{key:int,label:string,bobot:int,weight:float,nilai:int,deskripsi:string,auto:bool}>
     */
    private function kriteriaForm(User $peserta, ?Periode $periode): array
    {
        $kriteria = KriteriaPenilaian::aktif()->terurut()->get();
        $totalBobot = max(1, (int) $kriteria->sum('bobot'));

        $tersimpan = PenilaianDetail::whereHas('penilaian', function ($q) use ($peserta) {
            $q->where('peserta_id', $peserta->id)
                ->where('jenis', Penilaian::JENIS_AKHIR)
                ->where('periode_key', Penilaian::PERIODE_AKHIR);
        })->pluck('nilai', 'kriteria_penilaian_id');

        $kehadiran = $kriteria->contains('auto_absensi', true)
            ? KehadiranPenilaian::ringkas($peserta, $periode)
            : null;

        return $kriteria->map(function (KriteriaPenilaian $k) use ($totalBobot, $tersimpan, $kehadiran) {
            if ($k->auto_absensi) {
                $nilai = (int) round((float) $kehadiran['skor']);

                return [
                    'key' => (int) $k->id,
                    'label' => $k->nama,
                    'bobot' => (int) round($k->bobot / $totalBobot * 100),
                    'weight' => round($k->bobot / $totalBobot, 4),
                    'nilai' => $nilai,
                    'deskripsi' => 'Dihitung otomatis dari poin harian absensi (hadir 5, terlambat 4, '
                        .'izin/sakit/cuti 3, alpha 0): skor saat ini '.number_format((float) $kehadiran['skor'], 1)
                    .' dari 100 ('.$kehadiran['poin'].' poin dari '.$kehadiran['poin_maks'].' maksimal).',
                    'auto' => true,
                ];
            }

            $nilai = isset($tersimpan[$k->id])
                ? (int) round((float) $tersimpan[$k->id])
                : self::NILAI_DEFAULT;

            return [
                'key' => (int) $k->id,
                'label' => $k->nama,
                'bobot' => (int) round($k->bobot / $totalBobot * 100),
                'weight' => round($k->bobot / $totalBobot, 4),
                'nilai' => (int) max(0, min(100, $nilai)),
                'deskripsi' => $k->deskripsi ?: 'Geser slider sesuai pengamatan Anda selama magang.',
                'auto' => false,
            ];
        })->all();
    }

    /** Riwayat penilaian untuk panel kanan halaman Penilaian Peserta (hanya nilai akhir). */
    /** Riwayat penilaian lengkap (dengan rincian kriteria) untuk tab Detail Peserta. */
    private function riwayatPenilaianDetail(User $user): array
    {
        return Penilaian::with('detail.kriteria')
            ->where('peserta_id', $user->id)
            ->terbaru()
            ->take(3)
            ->get()
            ->map(fn (Penilaian $p) => [
                'judul' => $p->jenis === 'akhir' ? 'Penilaian Akhir' : ($p->periode_label ?: 'Penilaian'),
                'tanggal' => $p->tanggal?->translatedFormat('j F Y') ?? '—',
                'skor' => $p->nilai_rata_rata,
                'kriteria' => $p->detail->values()->map(fn (PenilaianDetail $d, int $i) => [
                    'nama' => $d->kriteria?->nama ?? 'Kriteria',
                    'nilai' => number_format((float) $d->nilai, 1),
                    'persen' => (int) round((float) $d->nilai),
                    'bar' => self::BAR_KRITERIA[$i % count(self::BAR_KRITERIA)],
                ])->all(),
                'komentar' => (string) $p->komentar,
            ])
            ->all();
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

    /** Tanggal paling awal dari dua Carbon (null-safe). */
    private function kehadiranMingguan(User $user, ?Periode $periode): array
    {
        $total = max(1, (int) ($periode?->total_minggu ?? 1));
        $aktif = $periode ? $periode->mingguAktif() : $total;
        $akhir = min($total, $aktif);
        $awal = max(1, $akhir - self::MAKS_MINGGU_CHART + 1);

        $minggu = [];
        for ($m = $awal; $m <= $akhir; $m++) {
            $mulai = $periode?->mulaiMinggu($m);
            $selesai = $periode?->selesaiMinggu($m);
            if (! $mulai || ! $selesai) {
                continue;
            }

            $batas = $this->earliest($selesai->copy(), Carbon::today());
            $hariKerja = $this->hitungHariKerja($mulai->copy(), $batas);
            if ($hariKerja <= 0) {
                continue;
            }

            $minggu[$m] = [
                'mulai' => $mulai->toDateString(),
                'selesai' => $selesai->toDateString(),
                'hari_kerja' => $hariKerja,
            ];
        }

        if ($minggu === []) {
            return ['labels' => [], 'data' => []];
        }

        $tanggalMasuk = Absensi::where('user_id', $user->id)
            ->whereIn('status', ['hadir', 'terlambat'])
            ->whereBetween('tanggal', [reset($minggu)['mulai'], end($minggu)['selesai']])
            ->toBase()
            ->pluck('tanggal');

        $labels = [];
        $data = [];
        foreach ($minggu as $m => $rentang) {
            $masuk = $tanggalMasuk->filter(fn (string $tanggal) => $tanggal >= $rentang['mulai']
                && $tanggal <= $rentang['selesai'])->count();
            $labels[] = 'Minggu '.$m;
            $data[] = (int) min(100, round($masuk / $rentang['hari_kerja'] * 100));
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** Rata-rata skor mingguan seluruh peserta bimbingan. */
    /** Nilai akhir seluruh peserta yang ditugaskan, untuk chart batang. */
    private function nilaiAkhirPeserta(array $ids): array
    {
        if ($ids === []) {
            return ['labels' => [], 'data' => []];
        }

        $rows = Penilaian::with('peserta')
            ->whereIn('peserta_id', $ids)
            ->where('jenis', Penilaian::JENIS_AKHIR)
            ->orderBy('total_skor', 'desc')
            ->take(self::MAKS_MINGGU_CHART)
            ->get();

        $labels = [];
        $data = [];
        foreach ($rows as $penilaian) {
            $labels[] = $this->namaPendek($penilaian->peserta?->nama_lengkap);
            $data[] = (int) round((float) $penilaian->total_skor);
        }

        return ['labels' => $labels, 'data' => $data];
    }

    /** Potong nama menjadi maksimal dua kata untuk label chart. */
    private function namaPendek(?string $nama): string
    {
        $kata = preg_split('/\s+/', trim((string) $nama)) ?: [];

        return implode(' ', array_slice($kata, 0, 2)) ?: 'Peserta';
    }

    private function tabelAbsensi(User $user): array
    {
        return Absensi::where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->take(14)
            ->get()
            ->map(fn (Absensi $a) => [
                'tanggal' => $a->tanggal?->translatedFormat('D, j M Y') ?? '—',
                'bulan_key' => $a->tanggal?->format('Y-m') ?? '',
                'bulan_label' => $a->tanggal?->translatedFormat('F Y') ?? '—',
                'masuk' => $a->jam_masuk ? $this->jamTitik($a->jam_masuk) : '—',
                'pulang' => $a->jam_pulang ? $this->jamTitik($a->jam_pulang) : '—',
                'durasi' => $a->durasi ?? '—',
                'status' => (string) $a->status,
                'label' => self::LABEL_ABSENSI[$a->status] ?? ucfirst((string) $a->status),
                'badge' => self::BADGE_ABSENSI[$a->status] ?? 'bg-slate-100 text-slate-400',
            ])
            ->all();
    }

    /**
     * Laporan harian milik satu peserta — read-only, disinkron dari aplikasi
     * laporan harian terpisah. Laporan mingguan/akhir bukan fitur aplikasi ini.
     */
    private function laporanHarianPeserta(User $user): array
    {
        return Laporan::where('user_id', $user->id)
            ->where('tipe', Laporan::TIPE_HARIAN)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Laporan $l) => [
                'id' => $l->id,
                'tanggal' => $l->tanggal?->translatedFormat('l, j F Y') ?? '—',
                'judul' => $l->judul ?: ('Laporan Harian '.$l->tanggal?->translatedFormat('j F Y')),
                'isi' => trim((string) $l->isi),
            ])
            ->all();
    }

    /* ======================================================================
       KEHADIRAN (logika sama dengan sisi peserta agar angka konsisten)
       ====================================================================== */

    /**
     * @param  Collection<int, Absensi>|null  $absensi
     * @return array<string, int>
     */
    private function ringkasanKehadiran(User $user, ?Periode $periode, ?Collection $absensi = null): array
    {
        $ringkas = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'cuti' => 0, 'alpha' => 0, 'menunggu' => 0];
        $mulai = $periode?->tanggal_mulai;
        $batas = $this->earliest($periode?->tanggal_selesai, Carbon::today());

        if ($absensi === null) {
            $query = Absensi::where('user_id', $user->id);
            if ($mulai) {
                $query->whereBetween('tanggal', [$mulai->toDateString(), $batas->toDateString()]);
            }
            $statuses = $query->pluck('status');
        } else {
            $statuses = $absensi->filter(fn (Absensi $row) => ! $mulai
                || ($row->tanggal?->greaterThanOrEqualTo($mulai)
                    && $row->tanggal->lessThanOrEqualTo($batas)))->pluck('status');
        }

        foreach ($statuses as $status) {
            $ringkas[$status] = ($ringkas[$status] ?? 0) + 1;
        }

        return $ringkas;
    }

    private function persenKehadiran(array $ringkas, int $totalHariKerja): int
    {
        if ($totalHariKerja <= 0) {
            return 0;
        }

        // Terlambat tetap dihitung masuk.
        $masuk = ($ringkas['hadir'] ?? 0) + ($ringkas['terlambat'] ?? 0);

        return (int) min(100, round($masuk / $totalHariKerja * 100));
    }

    /** Hari kerja (Senin–Kamis) dari awal periode sampai hari ini/akhir periode. */
    private function totalHariKerja(?Periode $periode): int
    {
        if (! $periode?->tanggal_mulai) {
            return 0;
        }

        $batas = $periode->tanggal_selesai && $periode->tanggal_selesai->lessThan(Carbon::today())
            ? $periode->tanggal_selesai->copy()
            : Carbon::today();

        return $this->hitungHariKerja($periode->tanggal_mulai->copy(), $batas);
    }

    private function hitungHariKerja(Carbon $mulai, Carbon $selesai): int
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

    private function jamTitik(string $jam): string
    {
        return str_replace(':', '.', substr($jam, 0, 5));
    }

    /* ======================================================================
       KONFIGURASI CHART (dibaca JS via atribut data-chart pada canvas)
       ====================================================================== */

    private function chartLine(
        array $labels,
        array $data,
        string $label = 'Rata-rata Skor',
        string $border = '#0055FF',
        string $fill = 'rgba(0, 85, 255, 0.12)',
    ): array {
        $min = $data === [] ? 60 : max(0, (int) floor((min($data) - 10) / 10) * 10);

        return [
            'type' => 'line',
            'data' => [
                'labels' => $labels,
                'datasets' => [[
                    'label' => $label,
                    'data' => $data,
                    'borderColor' => $border,
                    'backgroundColor' => $fill,
                    'borderWidth' => 3,
                    'fill' => true,
                    'tension' => 0.4,
                    'pointBackgroundColor' => $border,
                    'pointBorderColor' => '#fff',
                    'pointBorderWidth' => 2.5,
                    'pointRadius' => 5,
                    'pointHoverRadius' => 8,
                ]],
            ],
            'options' => [
                'plugins' => [
                    'legend' => ['display' => false],
                    'tooltip' => [
                        'backgroundColor' => '#00336C',
                        'titleFont' => ['size' => 13, 'weight' => 'bold'],
                        'bodyFont' => ['size' => 12],
                        'padding' => 12,
                        'cornerRadius' => 10,
                        'displayColors' => false,
                    ],
                ],
                'scales' => [
                    'y' => [
                        'beginAtZero' => false,
                        'min' => $min,
                        'max' => 100,
                        'grid' => ['color' => 'rgba(0, 85, 255, 0.08)'],
                        'ticks' => ['color' => '#94a3b8', 'font' => ['size' => 11]],
                    ],
                    'x' => ['grid' => ['display' => false], 'ticks' => ['color' => '#94a3b8', 'font' => ['size' => 11]]],
                ],
            ],
        ];
    }

    private function chartBar(
        array $labels,
        array $data,
        string $label = 'Kehadiran %',
        string $bg = 'rgba(0, 147, 221, 0.5)',
        string $border = '#0093DD',
    ): array {
        return [
            'type' => 'bar',
            'data' => [
                'labels' => $labels,
                'datasets' => [[
                    'label' => $label,
                    'data' => $data,
                    'backgroundColor' => $bg,
                    'borderColor' => $border,
                    'borderWidth' => 1,
                    'borderRadius' => 8,
                ]],
            ],
            'options' => [
                'plugins' => [
                    'legend' => ['display' => false],
                    'tooltip' => ['backgroundColor' => '#00336C', 'cornerRadius' => 10, 'padding' => 12],
                ],
                'scales' => [
                    'y' => [
                        'min' => 0,
                        'max' => 100,
                        'grid' => ['color' => 'rgba(0, 85, 255, 0.08)'],
                        'ticks' => ['color' => '#94a3b8', 'font' => ['size' => 11]],
                    ],
                    'x' => ['grid' => ['display' => false], 'ticks' => ['color' => '#94a3b8', 'font' => ['size' => 11]]],
                ],
            ],
        ];
    }
}
