<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\ActivityLog;
use App\Models\Izin;
use App\Models\Laporan;
use App\Models\Logbook;
use App\Models\Pengaturan;
use App\Models\Penilaian;
use App\Models\PenilaianDetail;
use App\Models\Periode;
use App\Models\Sertifikat;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

/**
 * Controller halaman peserta MagangYuk.
 *
 * Seluruh data dibaca dari database dan selalu dibatasi pada user yang sedang
 * login (tidak ada id peserta dari request). Aksi POST (absen, izin, laporan)
 * memvalidasi input lalu menyimpan ke tabel terkait.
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
        $kehadiran = $this->ringkasanKehadiran($user);
        $skorMingguan = $this->skorMingguan($user, $periode);
        $penilaian = $this->penilaianTerakhir($user);
        $totalHariKerja = $this->totalHariKerja($periode);
        $hadirPersen = $this->persenKehadiran($kehadiran, $totalHariKerja);

        $logbookBelum = max(0, ($periode?->mingguAktif() ?? 1) - Logbook::where('user_id', $user->id)->count());
        $logbookMenunggu = Logbook::where('user_id', $user->id)->menunggu()->count();

        $skor = $penilaian ? (int) round($penilaian->total_skor) : 0;

        return view('dashboard.user', [
            'peserta' => $this->identitas($user),
            'kehadiran' => $kehadiran,
            'skor' => [
                'nilai' => $skor,
                'label' => $skor === 0 ? 'Belum ada' : Penilaian::gradeDariSkor($skor),
            ],
            'logbook' => [
                'belum_isi' => $logbookBelum,
                'menunggu' => $logbookMenunggu,
            ],
            'chartData' => $this->chartSkor($skorMingguan, 'light'),
            'absenHariIni' => $this->absenHariIni($user),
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
            'areaAbsensi' => $this->areaAbsensi($user),
        ]);
    }

    public function riwayat(Request $request)
    {
        $user = $this->user();

        $bulanOptions = Absensi::where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->get()
            ->groupBy(fn (Absensi $a) => $a->tanggal->translatedFormat('F Y'))
            ->keys()
            ->all();

        $bulanAktif = $request->query('bulan', $bulanOptions[0] ?? '');
        if (! in_array($bulanAktif, $bulanOptions, true)) {
            $bulanAktif = $bulanOptions[0] ?? '';
        }

        $items = $this->riwayatItems($user, $bulanAktif);

        return view('fitur_peserta.riwayat', [
            'peserta' => $this->identitas($user),
            'ringkasan' => $this->ringkasanKehadiran($user),
            'bulanOptions' => $bulanOptions,
            'bulanAktif' => $bulanAktif,
            'totalTercatat' => Absensi::where('user_id', $user->id)->count()
                + Izin::where('user_id', $user->id)->count(),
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

    public function grafik()
    {
        $user = $this->user();
        $periode = $this->periode($user);
        $skorMingguan = $this->skorMingguan($user, $periode);
        $mingguAktif = $periode?->mingguAktif() ?? 1;

        $skorAwal = $skorMingguan[0]['skor'] ?? 0;
        $skorTerakhir = end($skorMingguan)['skor'] ?? $skorAwal;
        $rata = $skorMingguan === [] ? 0 : array_sum(array_column($skorMingguan, 'skor')) / count($skorMingguan);
        $selisih = $skorTerakhir - $skorAwal;
        $persenNaik = $skorAwal > 0 ? round($selisih / $skorAwal * 100, 1) : 0;

        return view('fitur_peserta.grafik', [
            'peserta' => $this->identitas($user),
            'chartData' => $this->chartSkor($skorMingguan, 'dark'),
            'ringkasan' => [
                'skor_awal' => ['nilai' => (string) $skorAwal, 'ket' => 'Minggu '.($skorMingguan[0]['minggu'] ?? 1)],
                'skor_sekarang' => ['nilai' => (string) $skorTerakhir, 'ket' => 'Minggu '.($skorMingguan[count($skorMingguan) - 1]['minggu'] ?? $mingguAktif)],
                'peningkatan' => [
                    'nilai' => ($selisih >= 0 ? '+' : '−').abs($selisih),
                    'ket' => ($selisih >= 0 ? '↑ ' : '↓ ').abs($persenNaik).'%',
                ],
                'rata_rata' => ['nilai' => number_format($rata, 1), 'ket' => count($skorMingguan).' minggu'],
            ],
            'mingguan' => array_map(fn (array $s) => [
                'minggu' => $s['minggu'],
                'rentang' => $s['rentang'],
                'skor' => $s['skor'],
                'current' => $s['minggu'] === $mingguAktif,
            ], $skorMingguan),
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

        return view('fitur_peserta.cetaksertifikat', [
            'nomor' => $sertifikat->nomor,
            'terbitPada' => $sertifikat->issued_at ?? now(),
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
            'rataLima' => $penilaian?->nilai_rata_rata ?? '0,0',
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
        ]);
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
            'izin' => [
                'label' => 'Izin',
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

    private function areaAbsensi(User $user): array
    {
        $radius = (int) Pengaturan::ambil('radius_absensi', 2000);
        $jamMasuk = (string) Pengaturan::ambil('jam_masuk', '08:00');
        $jamPulang = (string) Pengaturan::ambil('jam_pulang', '16:00');
        $hariKerja = (array) Pengaturan::ambil('hari_kerja', ['Senin', 'Selasa', 'Rabu', 'Kamis']);

        return [
            'lokasi' => $user->dataMagang?->penempatan ?? 'Dinas Kominfo Provinsi Sumatera Utara',
            'alamat' => 'Jl. HM. Said No.27, Medan',
            'radius' => number_format($radius).' meter',
            'hari_kerja' => implode('–', [$hariKerja[0] ?? 'Senin', end($hariKerja) ?: 'Kamis']),
            'jam_kerja' => $this->jamTitik($jamMasuk).' – '.$this->jamTitik($jamPulang).' WIB',
            'status_lokasi' => 'Dalam jangkauan',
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
    private function skorMingguan(User $user, ?Periode $periode): array
    {
        if ($periode === null || $periode->tanggal_mulai === null) {
            return [];
        }

        $mingguTerakhir = max(1, min($periode->total_minggu, $periode->mingguAktif()));
        $akhir = $periode->tanggal_selesai !== null && $periode->tanggal_selesai->lessThan(Carbon::today())
            ? $periode->tanggal_selesai->copy()
            : Carbon::today();

        $absensi = Absensi::where('user_id', $user->id)
            ->whereBetween('tanggal', [$periode->tanggal_mulai->toDateString(), $akhir->toDateString()])
            ->get(['tanggal', 'status']);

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
                'persen' => (int) round($nilai / 5 * 100),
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
     * Gabungan absensi + izin untuk satu bulan tertentu.
     */
    private function riwayatItems(User $user, string $bulan): array
    {
        if ($bulan === '') {
            return [];
        }

        $awal = $this->parseBulan($bulan);
        if (! $awal) {
            return [];
        }
        $akhir = $awal->copy()->endOfMonth();

        $absensi = Absensi::where('user_id', $user->id)
            ->whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->orderByDesc('tanggal')
            ->get()
            ->map(fn (Absensi $a) => [
                'sort' => $a->tanggal->timestamp,
                'bulan' => strtoupper(substr($a->tanggal->translatedFormat('M'), 0, 3)),
                'tgl' => $a->tanggal->format('d'),
                'judul' => $a->tanggal_panjang,
                'detail' => $a->detail,
                'status' => $a->status,
            ]);

        $izin = Izin::with('reviewer')
            ->where('user_id', $user->id)
            ->where(function ($q) use ($awal, $akhir) {
                $q->whereBetween('tanggal_mulai', [$awal->toDateString(), $akhir->toDateString()])
                    ->orWhereBetween('tanggal_selesai', [$awal->toDateString(), $akhir->toDateString()]);
            })
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')
                    ->from('absensi')
                    ->whereColumn('absensi.user_id', 'izin.user_id')
                    ->whereColumn('absensi.tanggal', 'izin.tanggal_mulai');
            })
            ->orderByDesc('tanggal_mulai')
            ->get()
            ->map(fn (Izin $i) => [
                'sort' => $i->tanggal_mulai->timestamp,
                'bulan' => strtoupper(substr($i->tanggal_mulai->translatedFormat('M'), 0, 3)),
                'tgl' => $i->tanggal_mulai->format('d'),
                'judul' => $i->tanggal_mulai->translatedFormat('l, j F Y'),
                'detail' => $i->jenis_label.' · '.ucfirst($i->status)
                    .($i->reviewer ? ' oleh '.$i->reviewer->nama_lengkap : ''),
                'status' => 'izin',
            ]);

        return $absensi->concat($izin)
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

    /** "08:00" → "08.00". */
    private function jamTitik(string $jam): string
    {
        return str_replace(':', '.', substr($jam, 0, 5));
    }
}
