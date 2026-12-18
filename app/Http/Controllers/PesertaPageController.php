<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\ActivityLog;
use App\Models\Laporan;
use App\Models\Pengaturan;
use App\Models\Penilaian;
use App\Models\PenilaianDetail;
use App\Models\Periode;
use App\Models\Sertifikat;
use App\Models\User;
use App\Support\Akses;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller halaman peserta MagangYuk.
 *
 * Seluruh data dibaca dari database dan selalu dibatasi pada user yang sedang
 * login (tidak ada id peserta dari request). Absensi dan laporan harian
 * bersifat read-only — sumbernya disinkron dari aplikasi absensi dan aplikasi
 * laporan terpisah, bukan diisi dari aplikasi ini.
 */
class PesertaPageController extends Controller
{
    /** Kelas Tailwind statis untuk bar progres aspek penilaian (dilarang merakit class dinamis). */
    private const BAR_GRADIENTS = [
        'from-komdigi-blue to-komdigi-cerulean',
        'from-komdigi-blue to-sky-400',
        'from-blue-500 to-indigo-400',
        'from-komdigi-cerulean to-blue-300',
        'from-emerald-500 to-teal-400',
    ];

    /** Peta nama bulan (Indonesia + Inggris) → nomor bulan. */
    private const NAMA_BULAN = [
        'januari' => 1, 'january' => 1,
        'februari' => 2, 'february' => 2,
        'maret' => 3, 'march' => 3,
        'april' => 4,
        'mei' => 5, 'may' => 5,
        'juni' => 6, 'june' => 6,
        'juli' => 7, 'july' => 7,
        'agustus' => 8, 'august' => 8,
        'september' => 9,
        'oktober' => 10, 'october' => 10,
        'november' => 11,
        'desember' => 12, 'december' => 12,
    ];

    /* ======================================================================
     * HALAMAN
     * ==================================================================== */

    public function dashboard()
    {
        $user = $this->user();
        $periode = $this->periode($user);

        // DB berjarak jauh (±200ms per query): absensi diambil SATU kali untuk
        // ringkasan + tren mingguan, laporan digabung satu query (total + hari ini).
        $absensi = Absensi::where('user_id', $user->id)->orderBy('tanggal')->get(['tanggal', 'status']);
        $kehadiran = $this->ringkasanAbsensi($absensi);
        $skorMingguan = $this->skorMingguan($absensi, $periode);
        $penilaian = $this->penilaianTerakhir($user);
        $totalHariKerja = $this->totalHariKerja($periode);
        $hadirPersen = $this->persenKehadiran($kehadiran, $totalHariKerja);

        $hariIni = Carbon::today()->toDateString();
        $laporan = Laporan::where('user_id', $user->id)->harian()
            ->selectRaw('count(*) as total, coalesce(sum(case when tanggal = ? then 1 else 0 end), 0) as hari_ini', [$hariIni])
            ->first();

        $skor = $penilaian ? (int) round($penilaian->total_skor) : 0;

        return view('dashboard.user', [
            'peserta' => $this->identitas($user),
            'kehadiran' => $kehadiran,
            'skor' => [
                'nilai' => $skor,
                'label' => $skor === 0 ? 'Belum ada' : Penilaian::gradeDariSkor($skor),
            ],
            'laporan' => [
                'total' => (int) ($laporan->total ?? 0),
                'hari_ini' => (int) ($laporan->hari_ini ?? 0) > 0,
            ],
            'chartData' => $this->chartSkor($skorMingguan, 'light'),
            'penilaian' => [
                'total' => $penilaian?->nilai_rata_rata ?? '—',
                'aspek' => $this->aspekPenilaian($penilaian),
                'komentar' => $penilaian?->komentar
                    ? '"'.$penilaian->komentar.'"'
                    : '"Belum ada komentar dari penilai."',
                'komentar_oleh' => $penilaian
                    ? trim(($penilaian->penilai?->nama_lengkap ?? 'Penguji').' • '.$penilaian->tanggal_format)
                    : 'Menunggu penilaian pertama',
            ],
            'sertifikat' => $this->dataSertifikat($user, $periode),
        ]);
    }

    public function riwayat(Request $request)
    {
        Akses::pastikanBoleh(Akses::ABSENSI_LIHAT);
        $user = $this->user();

        $absensi = Absensi::where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->get();

        $perBulan = $absensi->groupBy(fn (Absensi $a) => $a->tanggal->translatedFormat('F Y'));
        $bulanOptions = $perBulan->keys()->all();

        $bulanAktif = $request->query('bulan', $bulanOptions[0] ?? '');
        if (! in_array($bulanAktif, $bulanOptions, true)) {
            $bulanAktif = $bulanOptions[0] ?? '';
        }

        $bulanIni = $perBulan->get($bulanAktif, collect());
        $items = $this->riwayatItems($bulanIni);

        return view('fitur_peserta.riwayat', [
            'peserta' => $this->identitas($user),
            'ringkasan' => $this->ringkasanAbsensi($bulanIni),
            'bulanOptions' => $bulanOptions,
            'bulanAktif' => $bulanAktif,
            'totalTercatat' => count($items),
            'items' => $items,
        ]);
    }

    /**
     * Laporan harian (read-only). Diisi dari website laporan harian terpisah
     * (tipe 'harian'); halaman ini hanya menampilkan catatan yang sudah masuk.
     * Peserta tidak mengisi apa pun di sini, jadi tidak ada jalur POST.
     */
    public function laporanHarian(Request $request)
    {
        Akses::pastikanBoleh(Akses::LAPORAN_LIHAT);
        $user = $this->user();

        $semua = Laporan::where('user_id', $user->id)
            ->harian()
            ->orderByDesc('tanggal')
            ->get();

        $bulanOptions = $semua
            ->filter(fn (Laporan $l) => $l->tanggal !== null)
            ->groupBy(fn (Laporan $l) => $l->tanggal->translatedFormat('F Y'))
            ->keys()
            ->all();

        $bulanAktif = $request->query('bulan', $bulanOptions[0] ?? '');
        if (! in_array($bulanAktif, $bulanOptions, true)) {
            $bulanAktif = $bulanOptions[0] ?? '';
        }

        $items = $semua
            ->filter(fn (Laporan $l) => $l->tanggal
                && $l->tanggal->translatedFormat('F Y') === $bulanAktif)
            ->map(fn (Laporan $l) => [
                'tgl' => $l->tanggal->format('d'),
                'bulan' => strtoupper(substr($l->tanggal->translatedFormat('F'), 0, 3)),
                'hari' => $l->tanggal->translatedFormat('l'),
                'judul' => $l->judul ?: ('Laporan Harian '.$l->tanggal->translatedFormat('j F Y')),
                'isi' => (string) $l->isi,
                'status' => (string) $l->status,
                'label' => $l->status_label,
                'sumber' => (string) $l->sumber,
            ])
            ->all();

        return view('fitur_peserta.laporanharian', [
            'peserta' => $this->identitas($user),
            'bulanOptions' => $bulanOptions,
            'bulanAktif' => $bulanAktif,
            'total' => $semua->count(),
            'items' => $items,
        ]);
    }

    public function penilaian()
    {
        $user = $this->user();
        $terakhir = $this->penilaianTerakhir($user);

        $riwayat = Penilaian::with('detail')
            ->where('peserta_id', $user->id)
            ->terbaru()
            ->take(6)
            ->get();

        $barisRiwayat = $riwayat->values()->map(function (Penilaian $p, int $i) {
            return [
                'judul' => 'Penilaian Akhir',
                'tanggal' => $p->tanggal_format,
                'nilai' => $p->nilai_rata_rata,
                'badge' => $i === 0 ? 'Terbaru' : 'Sebelumnya',
                'terbaru' => $i === 0,
            ];
        })->all();

        return view('fitur_peserta.penilaian', [
            'peserta' => $this->identitas($user),
            'nilai' => [
                'total' => $terakhir?->nilai_rata_rata ?? '—',
                'penilai' => $terakhir?->penilai?->nama_lengkap ?? 'Belum ada penilai',
                'diperbarui' => $terakhir?->tanggal_format ?: '—',
            ],
            'aspek' => $this->aspekPenilaian($terakhir),
            'komentar' => [
                'isi' => $terakhir?->komentar ? '"'.$terakhir->komentar.'"' : '"Belum ada komentar."',
                'oleh' => $terakhir
                    ? trim(($terakhir->penilai?->nama_lengkap ?? 'Penguji').' • '.$terakhir->tanggal_format)
                    : '—',
            ],
            'riwayat' => $barisRiwayat,
        ]);
    }

    public function sertifikat()
    {
        $user = $this->user();
        $periode = $this->periode($user);
        $kehadiran = $this->ringkasanKehadiran($user);
        $totalHariKerja = $this->totalHariKerja($periode);
        $hadirPersen = $this->persenKehadiran($kehadiran, $totalHariKerja);

        $data = $this->dataSertifikat($user, $periode);

        $nilaiAkhir = Penilaian::with('penilai')
            ->where('peserta_id', $user->id)
            ->where('jenis', Penilaian::JENIS_AKHIR)
            ->first();

        return view('fitur_peserta.sertifikat', [
            'peserta' => $this->identitas($user),
            'progress' => $data['progress'],
            'terkunci' => $data['terkunci'],
            'syarat' => $data['syarat'],
            'nilaiAkhir' => $nilaiAkhir,
            'hadirPersen' => $hadirPersen,
            'info' => 'Sertifikat terbit otomatis ketika periode magang Anda selesai. '
                .'Nilai pada sertifikat terisi otomatis setelah penguji menyimpan penilaian akhir — '
                .'sertifikat tetap dapat diunduh meskipun nilai belum tersedia.',
        ]);
    }

    /**
     * Halaman cetak sertifikat (A4 landscape). Syarat terbit hanya satu:
     * periode magang selesai. Nilai penguji bersifat opsional saat terbit —
     * jika belum ada, sertifikat dicetak dengan skor 0 dan akan menampilkan
     * nilai terbaru begitu penguji menyimpan penilaian.
     */
    public function cetakSertifikat()
    {
        return view('fitur_peserta.cetaksertifikat', $this->dataSertifikatCetak());
    }

    /**
     * Unduh sertifikat sebagai berkas PDF A4 landscape (bukan dialog cetak).
     */
    public function unduhSertifikat(): StreamedResponse
    {
        $data = $this->dataSertifikatCetak();
        $pdf = $this->buatPdfSertifikat($data);
        $namaFile = 'sertifikat-'.(Str::slug($data['nama']) ?: 'peserta')
            .'-'.(Str::slug($data['nomor']) ?: 'magangyuk').'.pdf';

        return response()->streamDownload(function () use ($pdf): void {
            echo $pdf;
        }, $namaFile, ['Content-Type' => 'application/pdf']);
    }

    /**
     * Data bersama halaman cetak dan unduhan PDF; sekaligus menerbitkan
     * nomor sertifikat bila periode magang sudah selesai.
     */
    private function dataSertifikatCetak(): array
    {
        $user = $this->user();
        $periode = $this->periode($user);
        $kehadiran = $this->ringkasanKehadiran($user);
        $hadirPersen = $this->persenKehadiran($kehadiran, $this->totalHariKerja($periode));

        $data = $this->dataSertifikat($user, $periode);
        abort_if($data['terkunci'], 403, 'Sertifikat belum terbit. Periode magang Anda belum selesai.');

        $sertifikat = Sertifikat::firstOrNew(['user_id' => $user->id]);
        if ($sertifikat->status !== 'terbit') {
            $today = Carbon::today();
            $sertifikat->fill([
                'progress' => 100,
                'status' => 'terbit',
                'issued_at' => $sertifikat->issued_at ?? $today,
                'nomor' => $sertifikat->nomor ?? ('SRT/DIKLAT/'.$today->format('Y').'/'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT)),
            ])->save();
        }

        $magang = $user->dataMagang;
        $penilaian = Penilaian::with(['detail.kriteria', 'penilai.dataDiri'])
            ->where('peserta_id', $user->id)
            ->where('jenis', Penilaian::JENIS_AKHIR)
            ->first();

        // Penanda tangan: penguji yang memberi nilai; jika belum dinilai,
        // penguji yang ditugaskan pada data magang peserta.
        $penguji = $penilaian?->penilai ?? $magang?->penguji;

        // Penanda tangan kedua: admin aktif terlama (kepala bidang/unit terkait).
        $pejabat = User::where('role', User::ROLE_ADMIN)
            ->where('status', 'aktif')
            ->with('dataDiri')
            ->orderBy('id')
            ->first();

        return [
            'nomor' => $sertifikat->nomor,
            'terbitPada' => $sertifikat->issued_at ?? now(),
            'templateSertifikat' => Pengaturan::ambil('sertifikat_template'),
            'nama' => $user->nama_lengkap,
            'nim' => $magang?->nis_nim ?: '-',
            'prodi' => $magang?->prodi ?: '-',
            'institusi' => $magang?->institusi_label ?: '-',
            'penempatan' => $magang?->penempatan ?: '-',
            'bidang' => $magang?->bidang ?: '-',
            'periodeNama' => $periode?->nama ?: ($magang?->periode_label ?? '-'),
            'periodeRentang' => $periode?->rentang ?? '-',
            'hadirPersen' => $hadirPersen,
            'hariHadir' => $kehadiran['hadir'] + $kehadiran['terlambat'],
            'skor' => (int) round((float) ($penilaian?->total_skor ?? 0)),
            'grade' => $penilaian
                ? ($penilaian->grade ?: Penilaian::gradeDariSkor((float) $penilaian->total_skor))
                : '—',
            'rataKriteria' => $penilaian?->nilai_rata_rata ?? '0,0',
            'rincian' => $penilaian
                ? $penilaian->detail
                    ->map(fn (PenilaianDetail $d) => [
                        'nama' => $d->kriteria?->nama ?: 'Kriteria',
                        'nilai' => number_format((float) $d->nilai, 1, ',', '.'),
                    ])
                    ->all()
                : [],
            'penguji' => $penguji?->nama_lengkap ?: 'Penguji',
            'pengujiNip' => $penguji?->dataDiri?->nip ?: '—',
            'pejabat' => $pejabat?->nama_lengkap ?: '—',
            'pejabatNip' => $pejabat?->dataDiri?->nip ?: '—',
            'pejabatJabatan' => $pejabat?->dataDiri?->jabatan ?: 'Kepala Bidang Aplikasi Informatika',
            'komentar' => $penilaian?->komentar,
        ];
    }

    /* ======================================================================
     * GENERATOR PDF SERTIFIKAT (A4 LANDSCAPE)
     * ==================================================================== */

    /**
     * Susun PDF sertifikat dengan operator PDF dasar (tanpa dependensi luar).
     *
     * @param  array<string, mixed>  $d
     */
    private function buatPdfSertifikat(array $d): string
    {
        $navy = '0.071 0.161 0.353';
        $gold = '0.757 0.604 0.180';
        $goldSoft = '0.902 0.812 0.545';
        $ink = '0.133 0.188 0.290';
        $muted = '0.357 0.416 0.522';

        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $nextObj = 7;
        $xobjects = [];
        $ops = "1 0.992 0.965 rg 0 0 842 595 re f\n";

        $templatePath = ! empty($d['templateSertifikat'])
            ? Storage::disk('public')->path($d['templateSertifikat'])
            : null;
        $template = $this->pdfGambarDariPath($templatePath, $objects, $nextObj, $xobjects);

        if ($template !== null) {
            $ops .= $this->pdfGambarOp($template, 30.0, 30.0, 782.0, 535.0);
            $ops .= sprintf("%s RG 1 w 30 30 782 535 re S\n", $goldSoft);
        } else {
            $ops .= sprintf("%s RG 3 w 22 22 798 551 re S\n", $navy);
            $ops .= sprintf("%s RG 1 w 30 30 782 535 re S\n", $gold);
        }

        $logo = $this->pdfGambarDariPath(public_path('images/kominfo-mark.png'), $objects, $nextObj, $xobjects);
        if ($logo !== null) {
            $ops .= $this->pdfGambarOp($logo, 395.0, 502.0, 52.0, 50.6);
        }

        $ops .= $this->pdfTeks(421.0, 492.0, 'KEMENTERIAN KOMUNIKASI DAN DIGITAL', 7.5, 'F1', $muted, 'center');
        $ops .= $this->pdfTeks(421.0, 479.0, 'MAGANGYUK - PEMERINTAH PROVINSI SUMATERA UTARA', 9.5, 'F2', $navy, 'center', 620.0);
        $ops .= $this->pdfTeks(421.0, 434.0, 'SERTIFIKAT', 38.0, 'F4', $navy, 'center');
        $ops .= $this->pdfTeks(421.0, 418.0, 'PROGRAM MAGANG '.$this->pdfAscii((string) $d['periodeNama']), 8.5, 'F2', $gold, 'center', 680.0);
        $ops .= sprintf("%s RG 1.5 w 311 406 m 531 406 l S\n", $gold);
        $ops .= $this->pdfTeks(421.0, 387.0, 'Nomor: '.$d['nomor'], 10.0, 'F1', $ink, 'center', 700.0);
        $ops .= $this->pdfTeks(421.0, 369.0, 'Yang bertanda tangan di bawah menyatakan bahwa', 9.5, 'F1', $muted, 'center');

        $ops .= $this->pdfTeks(421.0, 339.0, (string) $d['nama'], 26.0, 'F4', $navy, 'center', 620.0);
        $lebarNama = min(420.0, max(180.0, $this->pdfLebarTeks((string) $d['nama'], 26.0, 'F4') + 50.0));
        $ops .= sprintf("%s RG 1.2 w %.2F 329 m %.2F 329 l S\n", $gold, 421.0 - $lebarNama / 2, 421.0 + $lebarNama / 2);

        $identitas = 'NIM '.$d['nim'].'  |  Program Studi '.$d['prodi'].'  |  '.$d['institusi'];
        $ops .= $this->pdfTeks(421.0, 312.0, $identitas, 8.5, 'F1', $muted, 'center', 700.0);

        $deskripsi = 'Telah menyelesaikan Program Magang pada bidang '.$d['bidang'].' di '.$d['penempatan']
            .' selama periode '.$d['periodeRentang'].', serta memenuhi seluruh persyaratan pembelajaran program magang.';
        $y = 292.0;
        foreach ($this->pdfBungkusTeks($deskripsi, 9.5, 700.0, 'F1') as $baris) {
            $ops .= $this->pdfTeks(421.0, $y, $baris, 9.5, 'F1', $ink, 'center', 710.0);
            $y -= 13.0;
        }

        $cards = [
            ['nilai' => $d['skor'].'/100', 'label' => 'NILAI AKHIR'],
            ['nilai' => (string) $d['grade'], 'label' => 'PREDIKAT'],
            ['nilai' => $d['rataKriteria'].'/100', 'label' => 'RATA-RATA KRITERIA'],
            ['nilai' => $d['hadirPersen'].'%', 'label' => 'KEHADIRAN ('.$d['hariHadir'].' HARI)'],
        ];
        $cardW = 140.0;
        $cardGap = 12.0;
        $cardH = 42.0;
        $cardStartX = (842.0 - (4 * $cardW + 3 * $cardGap)) / 2;
        $cardBottom = $y - 2.0 - $cardH;

        foreach ($cards as $i => $card) {
            $cx = $cardStartX + $i * ($cardW + $cardGap);
            $ops .= sprintf("1 1 1 rg %s RG 0.8 w %.2F %.2F %.2F %.2F re B\n", $goldSoft, $cx, $cardBottom, $cardW, $cardH);
            $ops .= $this->pdfTeks($cx + $cardW / 2, $cardBottom + 23.0, (string) $card['nilai'], 15.0, 'F2', $navy, 'center', $cardW - 14.0);
            $ops .= $this->pdfTeks($cx + $cardW / 2, $cardBottom + 9.0, (string) $card['label'], 6.3, 'F2', $muted, 'center', $cardW - 12.0);
        }

        $tableBottom = $cardBottom;
        $rincian = array_values($d['rincian'] ?? []);

        if ($rincian !== []) {
            $tableW = 460.0;
            $tableX = (842.0 - $tableW) / 2;
            $headerBottom = $cardBottom - 18.0;
            $ops .= sprintf("%s rg %.2F %.2F %.2F 13 re f\n", $navy, $tableX, $headerBottom, $tableW);
            $ops .= $this->pdfTeks($tableX + 8.0, $headerBottom + 4.0, 'KRITERIA', 6.3, 'F2', '1 1 1');
            $ops .= $this->pdfTeks($tableX + $tableW - 8.0, $headerBottom + 4.0, 'NILAI', 6.3, 'F2', '1 1 1', 'right');

            $tersedia = max(20.0, $headerBottom - 135.0);
            $rowH = min(11.0, max(6.5, $tersedia / max(1, count($rincian))));
            $maksBaris = max(1, (int) floor($tersedia / $rowH));
            $rincian = array_slice($rincian, 0, $maksBaris);

            foreach ($rincian as $i => $row) {
                $rb = $headerBottom - ($i + 1) * $rowH;
                $fill = $i % 2 === 1 ? '0.980 0.965 0.914' : '1 1 1';
                $ops .= sprintf("%s rg %s RG 0.4 w %.2F %.2F %.2F %.2F re B\n", $fill, $goldSoft, $tableX, $rb, $tableW, $rowH);
                $teksY = $rb + ($rowH - 7.5) / 2 + 1.0;
                $ops .= $this->pdfTeks($tableX + 8.0, $teksY, (string) $row['nama'], 7.5, 'F1', $ink, 'left', $tableW - 70.0);
                $ops .= $this->pdfTeks($tableX + $tableW - 8.0, $teksY, (string) $row['nilai'], 7.5, 'F1', $ink, 'right');
            }

            $tableBottom = $headerBottom - count($rincian) * $rowH;
        }

        $signTop = $rincian !== [] ? min(126.0, $tableBottom - 10.0) : 126.0;
        $ops .= $this->pdfTeks(205.0, $signTop, 'Medan, '.$d['terbitPada']->translatedFormat('j F Y'), 8.5, 'F1', $muted, 'center', 230.0);
        $ops .= $this->pdfTeks(205.0, $signTop - 12.0, 'PENGUJI', 7.0, 'F2', $muted, 'center', 230.0);
        $ops .= $this->pdfTeks(637.0, $signTop - 12.0, mb_strtoupper((string) $d['pejabatJabatan']), 7.0, 'F2', $muted, 'center', 250.0);
        $lineY = $signTop - 36.0;

        foreach ([205.0, 637.0] as $cx) {
            $ops .= sprintf("%s RG 0.8 w %.2F %.2F m %.2F %.2F l S\n", $navy, $cx - 85.0, $lineY, $cx + 85.0, $lineY);
        }

        $ops .= $this->pdfTeks(205.0, $lineY - 11.0, (string) $d['penguji'], 10.0, 'F2', $navy, 'center', 200.0);
        $ops .= $this->pdfTeks(205.0, $lineY - 21.0, 'NIP. '.$d['pengujiNip'], 7.5, 'F1', $muted, 'center', 200.0);
        $ops .= $this->pdfTeks(637.0, $lineY - 11.0, (string) $d['pejabat'], 10.0, 'F2', $navy, 'center', 220.0);
        $ops .= $this->pdfTeks(637.0, $lineY - 21.0, 'NIP. '.$d['pejabatNip'], 7.5, 'F1', $muted, 'center', 220.0);

        $ops .= sprintf("%s RG 0.5 w 40 50 m 802 50 l S\n", $goldSoft);
        $ops .= $this->pdfTeks(40.0, 38.0, 'Dokumen ini diterbitkan otomatis oleh sistem MagangYuk.', 6.5, 'F1', $muted);
        $ops .= $this->pdfTeks(802.0, 38.0, 'Verifikasi keaslian: '.$d['nomor'], 6.5, 'F1', $muted, 'right');

        $pageObj = $nextObj++;
        $contentObj = $nextObj++;
        $objects[2] = '<< /Type /Pages /Kids ['.$pageObj.' 0 R] /Count 1 >>';

        $xobjRes = '';
        if ($xobjects !== []) {
            $pasangan = [];
            foreach ($xobjects as $nama => $nomor) {
                $pasangan[] = '/'.$nama.' '.$nomor.' 0 R';
            }
            $xobjRes = ' /XObject << '.implode(' ', $pasangan).' >>';
        }

        $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595]'
            .' /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >>'.$xobjRes.' >>'
            .' /Contents '.$contentObj.' 0 R >>';
        $objects[$contentObj] = '<< /Length '.strlen($ops)." >>\nstream\n".$ops.'endstream';

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $nomor => $body) {
            $offsets[$nomor] = strlen($pdf);
            $pdf .= $nomor." 0 obj\n".$body."\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $maksNomor = max(array_keys($objects));
        $pdf .= "xref\n0 ".($maksNomor + 1)."\n0000000000 65535 f \n";

        for ($i = 1; $i <= $maksNomor; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        return $pdf."trailer\n<< /Size ".($maksNomor + 1)." /Root 1 0 R >>\nstartxref\n".$xrefPos."\n%%EOF";
    }

    private function pdfAscii(string $teks): string
    {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $teks);

        if ($ascii === false) {
            $ascii = preg_replace('/[^\x20-\x7E]/', '?', $teks) ?? '';
        }

        return preg_replace('/[\x00-\x1F\x7F]/', '', $ascii) ?? '';
    }

    private function pdfLebarTeks(string $teks, float $ukuran, string $font): float
    {
        $teks = $this->pdfAscii($teks);
        $lebar = 0.0;

        foreach (str_split($teks) as $huruf) {
            $lebar += match (true) {
                in_array($huruf, ['i', 'j', 'l', 'I', '.', ',', ':', ';', "'", '|', '!', ' '], true) => 0.27,
                in_array($huruf, ['m', 'w', 'M', 'W'], true) => 0.84,
                ctype_upper($huruf) => 0.66,
                default => 0.50,
            };
        }

        $faktorFont = match ($font) {
            'F3' => 0.94,
            'F4' => 1.04,
            default => 1.0,
        };

        return $lebar * $ukuran * $faktorFont;
    }

    private function pdfTeks(
        float $x,
        float $y,
        string $teks,
        float $ukuran = 9.0,
        string $font = 'F1',
        string $warna = '0.133 0.188 0.290',
        string $align = 'left',
        ?float $lebarMaks = null,
    ): string {
        if ($lebarMaks !== null) {
            $lebarAwal = $this->pdfLebarTeks($teks, $ukuran, $font);

            if ($lebarAwal > $lebarMaks && $lebarAwal > 0) {
                $ukuran = max(5.0, $ukuran * $lebarMaks / $lebarAwal);
            }
        }

        $ascii = $this->pdfAscii($teks);
        $lebar = $this->pdfLebarTeks($ascii, $ukuran, $font);

        if ($align === 'center') {
            $x -= $lebar / 2;
        } elseif ($align === 'right') {
            $x -= $lebar;
        }

        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);

        return sprintf("%s rg BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n", $warna, $font, $ukuran, $x, $y, $escaped);
    }

    /**
     * @return array<int, string>
     */
    private function pdfBungkusTeks(string $teks, float $ukuran, float $lebarMaks, string $font): array
    {
        $kata = preg_split('/\s+/', trim($this->pdfAscii($teks))) ?: [];
        $baris = [];
        $sekarang = '';

        foreach ($kata as $k) {
            $calon = $sekarang === '' ? $k : $sekarang.' '.$k;

            if ($this->pdfLebarTeks($calon, $ukuran, $font) > $lebarMaks && $sekarang !== '') {
                $baris[] = $sekarang;
                $sekarang = $k;
            } else {
                $sekarang = $calon;
            }
        }

        if ($sekarang !== '') {
            $baris[] = $sekarang;
        }

        return $baris;
    }

    private function pdfGambarOp(array $gambar, float $x, float $y, float $w, float $h): string
    {
        return sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q\n", $w, $h, $x, $y, $gambar['name']);
    }

    /**
     * Daftarkan gambar PNG (RGB 8-bit) atau JPEG sebagai XObject PDF.
     *
     * @param  array<int, string>  $objects
     * @param  array<string, int>  $xobjects
     * @return array{name: string, width: int, height: int}|null
     */
    private function pdfGambarDariPath(?string $path, array &$objects, int &$nextObj, array &$xobjects): ?array
    {
        if ($path === null || ! is_file($path) || ! is_readable($path)) {
            return null;
        }

        $data = file_get_contents($path);

        if ($data === false || $data === '') {
            return null;
        }

        if (str_starts_with($data, "\x89PNG\r\n\x1a\n")) {
            $info = $this->pdfPngRgb($data);

            if ($info === null) {
                return null;
            }

            $objNum = $nextObj++;
            $objects[$objNum] = '<< /Type /XObject /Subtype /Image /Width '.$info['width']
                .' /Height '.$info['height'].' /ColorSpace /DeviceRGB /BitsPerComponent 8'
                .' /Filter /FlateDecode /DecodeParms << /Predictor 15 /Colors 3 /BitsPerComponent 8'
                .' /Columns '.$info['width'].' >> /Length '.strlen($info['stream'])." >>\nstream\n".$info['stream']."\nendstream";
        } elseif (str_starts_with($data, "\xFF\xD8")) {
            $info = $this->pdfJpegInfo($data);

            if ($info === null || ! in_array($info['comp'], [1, 3], true)) {
                return null;
            }

            $objNum = $nextObj++;
            $warna = $info['comp'] === 1 ? '/DeviceGray' : '/DeviceRGB';
            $objects[$objNum] = '<< /Type /XObject /Subtype /Image /Width '.$info['width']
                .' /Height '.$info['height'].' /ColorSpace '.$warna.' /BitsPerComponent 8'
                .' /Filter /DCTDecode /Length '.strlen($data)." >>\nstream\n".$data."\nendstream";
        } else {
            return null;
        }

        $nama = 'Im'.(count($xobjects) + 1);
        $xobjects[$nama] = $objNum;

        return ['name' => $nama, 'width' => $info['width'], 'height' => $info['height']];
    }

    /**
     * @return array{width: int, height: int, stream: string}|null
     */
    private function pdfPngRgb(string $data): ?array
    {
        $panjangData = strlen($data);

        if ($panjangData < 33) {
            return null;
        }

        $pos = 8;
        $ihdr = null;
        $idat = '';

        while ($pos + 8 <= $panjangData) {
            $panjang = unpack('N', substr($data, $pos, 4))[1];
            $tipe = substr($data, $pos + 4, 4);
            $isi = substr($data, $pos + 8, $panjang);
            $pos += 12 + $panjang;

            if ($tipe === 'IHDR') {
                $ihdr = unpack('Nwidth/Nheight/Cdepth/Ccolor/Ccomp/Cfilter/Cinterlace', $isi);
            } elseif ($tipe === 'IDAT') {
                $idat .= $isi;
            } elseif ($tipe === 'IEND') {
                break;
            }
        }

        if (
            $ihdr === null
            || $ihdr['depth'] !== 8
            || $ihdr['color'] !== 2
            || $ihdr['interlace'] !== 0
            || $idat === ''
        ) {
            return null;
        }

        return [
            'width' => (int) $ihdr['width'],
            'height' => (int) $ihdr['height'],
            'stream' => $idat,
        ];
    }

    /**
     * @return array{width: int, height: int, comp: int}|null
     */
    private function pdfJpegInfo(string $data): ?array
    {
        $panjang = strlen($data);
        $pos = 2;

        while ($pos + 4 <= $panjang) {
            if (ord($data[$pos]) !== 0xFF) {
                $pos++;

                continue;
            }

            while ($pos < $panjang && ord($data[$pos]) === 0xFF) {
                $pos++;
            }

            if ($pos >= $panjang) {
                break;
            }

            $marker = ord($data[$pos]);
            $pos++;

            if ($marker === 0xD8 || $marker === 0x01 || ($marker >= 0xD0 && $marker <= 0xD7)) {
                continue;
            }

            if ($marker === 0xD9 || $marker === 0xDA || $pos + 2 > $panjang) {
                break;
            }

            $segmen = unpack('n', substr($data, $pos, 2))[1];

            if ($segmen < 2 || $pos + $segmen > $panjang) {
                break;
            }

            if (in_array($marker, [0xC0, 0xC1, 0xC2, 0xC3, 0xC5, 0xC6, 0xC7, 0xC9, 0xCA, 0xCB, 0xCD, 0xCE, 0xCF], true)) {
                $info = unpack('nheight/nwidth/Ccomp', substr($data, $pos + 3, 5));

                return [
                    'width' => (int) $info['width'],
                    'height' => (int) $info['height'],
                    'comp' => (int) $info['comp'],
                ];
            }

            $pos += $segmen;
        }

        return null;
    }

    public function profil()
    {
        $user = $this->user();
        $diri = $user->dataDiri;
        $magang = $user->dataMagang;

        return view('fitur_peserta.profil', [
            'peserta' => $this->identitas($user),
            'pribadi' => [
                'nama' => $user->nama_lengkap,
                'nim' => $magang?->nis_nim ?? '—',
                'ttl' => $diri?->ttl ?: '—',
                'jenis_kelamin' => $diri?->jenis_kelamin_label ?? '—',
                'email' => $user->email,
                'hp' => $diri?->no_hp ?? '—',
                'alamat' => $diri?->alamat ?? '—',
            ],
            'magang' => [
                'institusi' => $magang?->institusi_label ?? '—',
                'prodi' => $magang?->prodi ?? '—',
                'unit_kerja' => $magang?->penempatan ?? '—',
                'pembimbing' => $magang?->pembimbing_nama ?? 'Belum ditentukan',
                'penguji' => $magang?->penguji_nama ?? 'Belum ditentukan',
                'periode' => $this->periode($user)?->rentang ?? ($magang?->periode_label ?? '—'),
                'status' => ucfirst((string) $user->status),
            ],
        ]);
    }

    /* ======================================================================
     * AKSI (POST)
     * ==================================================================== */

    /**
     * Peserta dapat mengganti passwordnya sendiri dari halaman Profil.
     */
    /** Simpan foto profil peserta (dari halaman profil). */
    public function simpanFotoProfil(Request $request)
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

    /** Hapus foto profil peserta (kembali ke inisial). */
    public function hapusFotoProfil()
    {
        $user = $this->user();

        if (empty($user->avatar_path)) {
            return redirect()->route('peserta.profil')->with('error', 'Belum ada foto profil untuk dihapus.');
        }

        $user->buangAvatar();

        ActivityLog::catat('profil', 'Menghapus foto profil.', $user);

        return redirect()->route('peserta.profil')->with('success', 'Foto profil berhasil dihapus.');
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

        return redirect()->route('peserta.profil')->with('success', 'Password berhasil diubah!');
    }

    /* ======================================================================
     * HELPER DATA
     * ==================================================================== */

    private function user(): User
    {
        return auth()->user();
    }

    /**
     * Apakah magang peserta ini sudah tamat.
     *
     * Akun berstatus `selesai` tetap boleh login — mereka yang justru perlu
     * membuka /sertifikat dan /riwayat. Yang tidak boleh lagi adalah mengisi
     * absensi, mengajukan izin, atau mengirim laporan, karena periode magangnya
     * sudah ditutup. Admin menyimpan status ini di `users.status` sekaligus
     * `data_magang.status`, jadi salah satunya cukup untuk memutuskan.
     */
    private function magangSudahSelesai(User $user): bool
    {
        return $user->status === 'selesai'
            || $user->dataMagang?->status === 'selesai';
    }

    private function periode(User $user): ?Periode
    {
        return $user->dataMagang?->periodeEfektif();
    }

    /**
     * Peta status kehadiran → kelas Tailwind statis.
     */
    private function statusKehadiran(string $status): array
    {
        return match ($status) {
            'hadir' => [
                'label' => 'Hadir',
                'box' => 'bg-emerald-500/20',
                'boxText' => 'text-emerald-400',
                'boxTextSoft' => 'text-emerald-400/80',
                'badge' => 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30',
            ],
            'terlambat' => [
                'label' => 'Terlambat',
                'box' => 'bg-amber-500/20',
                'boxText' => 'text-amber-400',
                'boxTextSoft' => 'text-amber-400/80',
                'badge' => 'bg-amber-500/20 text-amber-400 border border-amber-500/30',
            ],
            'izin', 'sakit', 'cuti' => [
                'label' => match ($status) {
                    'sakit' => 'Sakit',
                    'cuti' => 'Cuti',
                    default => 'Izin',
                },
                'box' => 'bg-sky-500/20',
                'boxText' => 'text-sky-400',
                'boxTextSoft' => 'text-sky-400/80',
                'badge' => 'bg-sky-500/20 text-sky-400 border border-sky-500/30',
            ],
            'alpha' => [
                'label' => 'Alpha',
                'box' => 'bg-rose-500/20',
                'boxText' => 'text-rose-400',
                'boxTextSoft' => 'text-rose-400/80',
                'badge' => 'bg-rose-500/20 text-rose-400 border border-rose-500/30',
            ],
            'kosong' => [
                'label' => '—',
                'box' => 'bg-white/5',
                'boxText' => 'text-slate-500',
                'boxTextSoft' => 'text-slate-500',
                'badge' => 'bg-white/5 text-slate-500',
            ],
            default => [
                'label' => 'Menunggu',
                'box' => 'bg-white/10',
                'boxText' => 'text-slate-400',
                'boxTextSoft' => 'text-slate-500',
                'badge' => 'bg-white/10 text-slate-400 border border-white/10',
            ],
        };
    }

    /**
     * Identitas peserta untuk header/sidebar dan seluruh halaman.
     */
    private function identitas(User $user): array
    {
        $magang = $user->dataMagang;
        $periode = $magang?->periodeEfektif();

        $periodePanjang = $periode?->tanggal_mulai && $periode?->tanggal_selesai
            ? $periode->tanggal_mulai->translatedFormat('j F').' – '.$periode->tanggal_selesai->translatedFormat('j F Y')
            : ($magang?->periode_label ?? '—');

        return [
            'nama' => $user->nama_lengkap,
            'id_peserta' => $magang?->id_kode ?? 'PS-'.str_pad((string) $user->id, 3, '0', STR_PAD_LEFT),
            'institusi' => $magang?->institusi_label ?? '—',
            'program_studi' => $magang?->prodi ?? '—',
            'unit_kerja' => $magang?->penempatan ?? '—',
            'periode' => $periodePanjang,
            'periode_panjang' => $periodePanjang,
            'periode_label' => $periode?->nama ?? ($magang?->periode_label ?? '—'),
            'periode_progress' => $periode?->progress ?? 0,
            'pembimbing' => $magang?->pembimbing_nama ?? 'Belum ditentukan',
            'status' => ucfirst((string) $user->status),
        ];
    }

    private function ringkasanKehadiran(User $user): array
    {
        $hitung = Absensi::where('user_id', $user->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'hadir' => (int) ($hitung['hadir'] ?? 0),
            'terlambat' => (int) ($hitung['terlambat'] ?? 0),
            'izin' => (int) ($hitung['izin'] ?? 0),
            'alpha' => (int) ($hitung['alpha'] ?? 0),
        ];
    }

    /** Ringkasan kehadiran dari koleksi absensi yang sudah diambil (tanpa query tambahan). */
    private function ringkasanAbsensi(Collection $absensi): array
    {
        $hitung = $absensi->groupBy(fn (Absensi $a) => $a->status)
            ->map(fn (Collection $grup): int => $grup->count());

        return [
            'hadir' => (int) ($hitung['hadir'] ?? 0),
            'terlambat' => (int) ($hitung['terlambat'] ?? 0),
            'izin' => (int) ($hitung['izin'] ?? 0) + (int) ($hitung['sakit'] ?? 0) + (int) ($hitung['cuti'] ?? 0),
            'alpha' => (int) ($hitung['alpha'] ?? 0),
        ];
    }

    /**
     * Persentase kehadiran. "Terlambat" tetap dihitung hadir karena peserta
     * datang dan absen — hanya izin/alpha yang mengurangi.
     */
    private function persenKehadiran(array $ringkasan, int $totalHariKerja): int
    {
        if ($totalHariKerja <= 0) {
            return 0;
        }

        $masuk = $ringkasan['hadir'] + $ringkasan['terlambat'];

        return (int) min(100, round($masuk / $totalHariKerja * 100));
    }

    /** Jumlah hari kerja (Senin–Kamis) dari awal periode hingga hari ini. */
    private function totalHariKerja(?Periode $periode): int
    {
        if (! $periode?->tanggal_mulai) {
            return 0;
        }

        $tanggal = $periode->tanggal_mulai->copy()->startOfDay();
        $batas = min($periode->tanggal_selesai->timestamp, Carbon::today()->timestamp);
        $total = 0;

        while ($tanggal->timestamp <= $batas) {
            if ($tanggal->dayOfWeekIso <= 4) {
                $total++;
            }
            $tanggal->addDay();
        }

        return $total;
    }

    private function absenHariIni(User $user): array
    {
        $absen = Absensi::where('user_id', $user->id)
            ->whereDate('tanggal', Carbon::today())
            ->first();

        if (! $absen || (! $absen->jam_masuk && ! $absen->jam_pulang)) {
            return [
                'masuk' => null,
                'pulang' => null,
                'durasi' => null,
                'status' => in_array($absen?->status, ['izin', 'alpha'], true)
                    ? ucfirst((string) $absen->status)
                    : 'Belum absen',
            ];
        }

        return [
            'masuk' => $absen->jam_masuk ? substr($absen->jam_masuk, 0, 5) : null,
            'pulang' => $absen->jam_pulang ? substr($absen->jam_pulang, 0, 5) : null,
            'durasi' => $absen->durasi,
            'status' => ucfirst($absen->status),
        ];
    }

    /**
     * Tren perkembangan mingguan peserta.
     *
     * Karena penilaian kini hanya satu nilai akhir, grafik perkembangan
     * memakai persentase kehadiran kumulatif per minggu dari data absensi.
     *
     * @return array<int, array{minggu:int, rentang:string, skor:int}>
     */
    private function skorMingguan(Collection $absensi, ?Periode $periode): array
    {
        if ($periode === null || $periode->tanggal_mulai === null) {
            return [];
        }

        $mingguTerakhir = max(1, min($periode->total_minggu, $periode->mingguAktif()));
        $akhir = $periode->tanggal_selesai !== null && $periode->tanggal_selesai->lessThan(Carbon::today())
            ? $periode->tanggal_selesai->copy()
            : Carbon::today();

        $absensi = $absensi->filter(fn (Absensi $a) => $a->tanggal !== null
            && $a->tanggal->betweenIncluded($periode->tanggal_mulai->copy()->startOfDay(), $akhir->copy()->endOfDay()));

        $rows = [];
        for ($minggu = 1; $minggu <= $mingguTerakhir; $minggu++) {
            $batas = $periode->selesaiMinggu($minggu);
            if ($batas === null || $batas->greaterThan($akhir)) {
                $batas = $akhir;
            }

            $hariKerja = 0;
            $tanggal = $periode->tanggal_mulai->copy()->startOfDay();
            while ($tanggal->lessThanOrEqualTo($batas->copy()->startOfDay())) {
                if ($tanggal->dayOfWeekIso <= 4) {
                    $hariKerja++;
                }
                $tanggal->addDay();
            }

            $masuk = $absensi
                ->filter(fn (Absensi $a) => $a->tanggal !== null
                    && $a->tanggal->lessThanOrEqualTo($batas)
                    && in_array($a->status, ['hadir', 'terlambat'], true))
                ->count();

            $rows[] = [
                'minggu' => $minggu,
                'rentang' => $periode->rentangMinggu($minggu),
                'skor' => $hariKerja > 0 ? (int) round(min(100, $masuk / $hariKerja * 100)) : 0,
            ];
        }

        return $rows;
    }

    private function chartSkor(array $skorMingguan, string $variant): array
    {
        return [
            'labels' => array_map(fn (array $s) => 'Minggu '.$s['minggu'], $skorMingguan),
            'data' => array_map(fn (array $s) => $s['skor'], $skorMingguan),
            'variant' => $variant,
        ];
    }

    private function penilaianTerakhir(User $user): ?Penilaian
    {
        return Penilaian::with(['detail.kriteria', 'penilai'])
            ->where('peserta_id', $user->id)
            ->terbaru()
            ->first();
    }

    private function aspekPenilaian(?Penilaian $penilaian): array
    {
        if (! $penilaian) {
            return [];
        }

        return $penilaian->detail->values()->map(function ($detail, int $i) {
            $nilai = (float) $detail->nilai;

            return [
                'label' => $detail->kriteria?->nama ?? 'Kriteria',
                'nilai' => number_format($nilai, 1),
                'persen' => (int) round($nilai),
                'bar' => self::BAR_GRADIENTS[$i % count(self::BAR_GRADIENTS)],
            ];
        })->all();
    }

    /**
     * Deret Senin–Kamis minggu berjalan untuk kartu riwayat mingguan.
     */
    private function riwayatMinggu(User $user): array
    {
        $hariIni = Carbon::today();
        $senin = $hariIni->copy()->startOfWeek();
        $rows = Absensi::where('user_id', $user->id)
            ->whereBetween('tanggal', [$senin->toDateString(), $senin->copy()->addDays(3)->toDateString()])
            ->get()
            ->keyBy(fn (Absensi $a) => $a->tanggal->toDateString());

        $baris = [];
        for ($i = 0; $i < 4; $i++) {
            $tanggal = $senin->copy()->addDays($i);
            $absen = $rows->get($tanggal->toDateString());
            $masaDepan = $tanggal->greaterThan($hariIni);
            $status = $masaDepan ? 'kosong' : ($absen?->status ?? 'menunggu');

            $baris[] = [
                'hari' => strtoupper(substr($this->namaHari($tanggal->dayOfWeekIso), 0, 3)),
                'tanggal' => $tanggal->translatedFormat('j F Y'),
                'detail' => $masaDepan ? 'Belum dimulai' : ($absen?->detail ?? 'Belum absen'),
                'status' => $status,
                'hariIni' => $tanggal->equalTo($hariIni),
                'future' => $masaDepan,
            ] + $this->statusKehadiran($status);
        }

        return $baris;
    }

    /**
     * Riwayat kehadiran satu bulan — murni dari absensi yang disinkron dari
     * aplikasi absensi (status izin/sakit sudah menjadi bagian absensi).
     */
    private function riwayatItems(Collection $absensi): array
    {
        return $absensi
            ->map(fn (Absensi $a) => [
                'sort' => $a->tanggal->timestamp,
                'bulan' => strtoupper(substr($a->tanggal->translatedFormat('M'), 0, 3)),
                'tgl' => $a->tanggal->format('d'),
                'judul' => $a->tanggal_panjang,
                'detail' => $a->detail,
                'status' => $a->status,
                'kelompok' => in_array($a->status, ['izin', 'sakit', 'cuti'], true) ? 'izin' : $a->status,
            ])
            ->sortByDesc('sort')
            ->values()
            ->map(function (array $item) {
                unset($item['sort']);

                return $item + $this->statusKehadiran($item['status']);
            })
            ->all();
    }

    /**
     * Progress penerbitan sertifikat. Syaratnya satu: periode magang peserta
     * selesai — tiap peserta punya periodenya masing-masing, jadi patokannya
     * status `selesai` atau tanggal_selesai periode yang sudah terlewat.
     * Nilai penguji TIDAK menjadi syarat; sertifikat tetap terbit dengan
     * skor 0 sampai penguji menyimpan penilaian akhir.
     */
    private function dataSertifikat(User $user, ?Periode $periode): array
    {
        $selesai = $this->magangSudahSelesai($user)
            || ($periode?->tanggal_selesai !== null && $periode->tanggal_selesai->lessThan(Carbon::today()));

        $sertifikat = Sertifikat::where('user_id', $user->id)->first();
        $today = Carbon::today();
        $rentang = $periode?->rentang ?? ($user->dataMagang?->periode_label ?? 'Periode tidak terdaftar');

        return [
            'progress' => $selesai ? 100 : 0,
            'syarat' => [[
                'label' => 'Periode magang selesai',
                'detail' => $rentang.($selesai ? ' • selesai' : ' • berjalan'),
                'done' => $selesai,
            ]],
            'nomor' => $selesai
                ? ($sertifikat?->nomor ?? 'SRT/DIKLAT/'.$today->format('Y').'/'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT))
                : '-',
            'issued_at' => $selesai ? ($sertifikat?->issued_at ?? $today) : null,
            'terkunci' => ! $selesai,
            'status' => $selesai ? 'terbit' : 'proses',
        ];
    }

    /**
     * Ubah label bulan (mis. "Oktober 2026") menjadi tanggal awal bulan.
     * Tidak bergantung pada tabel terjemahan Carbon — peta nama bulan ditulis
     * eksplisit (Indonesia + Inggris) agar tahan perubahan locale.
     */
    private function parseBulan(string $bulan): ?Carbon
    {
        $bulan = trim($bulan);

        if (preg_match('/^(\d{4})-(\d{1,2})$/', $bulan, $m)) {
            return Carbon::create((int) $m[1], (int) $m[2], 1)->startOfMonth();
        }

        if (preg_match('/^([A-Za-z]+)\s+(\d{4})$/', $bulan, $m)) {
            $nomor = self::NAMA_BULAN[strtolower($m[1])] ?? null;
            if ($nomor) {
                return Carbon::create((int) $m[2], $nomor, 1)->startOfMonth();
            }
        }

        return null;
    }

    private function namaHari(int $iso): string
    {
        return [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'][$iso] ?? '—';
    }
}
