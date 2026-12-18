<?php

namespace App\Http\Controllers;

use App\Models\Absensi;
use App\Models\ActivityLog;
use App\Models\CmsKonten;
use App\Models\DataDiri;
use App\Models\DataMagang;
use App\Models\Institusi;
use App\Models\KriteriaPenilaian;
use App\Models\Pengaturan;
use App\Models\Penilaian;
use App\Models\PenilaianDetail;
use App\Models\Periode;
use App\Models\Sertifikat;
use App\Models\User;
use App\Support\Akses;
use App\Support\Kinerja;
use App\Support\Sanitizer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * AdminPageController
 *
 * Seluruh halaman & aksi admin terhubung ke database (PostgreSQL/Supabase).
 *
 * Konvensi penting:
 *  - Semua class Tailwind berasal dari konstanta statis di bawah; dilarang
 *    merakit class secara dinamis (Tailwind JIT akan memangkasnya).
 *  - Skala nilai: penilaian_detail.nilai = 0–100, penilaian.total_skor = 0–100.
 *  - Kode tampilan (MKD-…, PMB-…, PNL-…) dipakai view sebagai identitas baris.
 *    Controller menerjemahkannya kembali ke id numerik lewat helper cari*().
 *  - Setiap aksi menulis ActivityLog::catat().
 */
class AdminPageController extends Controller
{
    /* ================================================================== */
    /* KONSTANTA TAMPILAN */
    /* ================================================================== */

    /** Gradien avatar (tanpa prefix bg-gradient-to-br; view sudah menuliskannya). */
    private const GRADIENT = [
        'from-komdigi-blue to-komdigi-cerulean',
        'from-indigo-500 to-purple-500',
        'from-teal-500 to-cyan-500',
        'from-pink-500 to-rose-500',
        'from-amber-500 to-orange-400',
        'from-emerald-500 to-teal-400',
        'from-violet-500 to-purple-500',
        'from-sky-500 to-blue-500',
    ];

    private const GRADIENT_NONAKTIF = 'from-slate-500 to-slate-600';

    /** Gaya kartu kriteria penilaian (siklus berdasar urutan). */
    private const GAYA_KRITERIA = [
        ['icon' => 'bg-komdigi-blue/20 text-komdigi-cerulean', 'nomor' => 'bg-komdigi-blue text-white', 'bar' => 'from-komdigi-blue to-komdigi-cerulean'],
        ['icon' => 'bg-indigo-500/20 text-indigo-400', 'nomor' => 'bg-indigo-500 text-white', 'bar' => 'from-indigo-500 to-violet-500'],
        ['icon' => 'bg-emerald-500/20 text-emerald-400', 'nomor' => 'bg-emerald-500 text-white', 'bar' => 'from-emerald-500 to-teal-400'],
        ['icon' => 'bg-amber-500/20 text-amber-400', 'nomor' => 'bg-amber-500 text-white', 'bar' => 'from-amber-500 to-orange-400'],
        ['icon' => 'bg-pink-500/20 text-pink-400', 'nomor' => 'bg-pink-500 text-white', 'bar' => 'from-pink-500 to-rose-500'],
    ];

    /** Isi bawaan tiga kartu section "Tentang" (dipakai bila belum diisi CMS). */
    private const TENTANG_BAWAAN = [
        ['judul' => 'Belajar di lingkungan kerja nyata', 'deskripsi' => 'Kenali kegiatan MagangYuk 2026 melalui informasi dan cerita yang dipublikasikan di portal ini.', 'link_teks' => 'Kenali kegiatan kami', 'link' => '#kegiatan'],
        ['judul' => 'Berkembang bersama tim', 'deskripsi' => 'Peserta mencatat proses belajar, pembimbing memberi arahan, dan admin menjaga program tetap berjalan rapi.', 'link_teks' => 'Akses ruang anggota', 'link' => '/login'],
        ['judul' => 'Setiap proses layak dicatat', 'deskripsi' => 'Temukan dokumentasi kegiatan sebagai bagian dari cerita belajar dan kolaborasi selama masa magang.', 'link_teks' => 'Jelajahi dokumentasi', 'link' => '#dokumentasi'],
    ];

    /** Isi bawaan empat tahap section "Alur" (dipakai bila belum diisi CMS). */
    private const ALUR_BAWAAN = [
        ['judul' => 'Pembekalan', 'deskripsi' => 'Orientasi program, aturan, dan target belajar sebelum terjun.'],
        ['judul' => 'Aktivitas harian', 'deskripsi' => 'Absensi dan laporan harian tercatat rapi setiap hari kerja.'],
        ['judul' => 'Bimbingan', 'deskripsi' => 'Pembimbing memberi arahan dan meninjau hasil kerjamu.'],
        ['judul' => 'Penilaian & sertifikat', 'deskripsi' => 'Nilai akhir dirangkum dan sertifikat terbit di akhir periode.'],
    ];

    /** kategori CMS (lowercase) => class badge (.kat-*). */
    private const KELAS_KATEGORI = [
        'pribadi' => 'kat-pribadi',
        'semua user' => 'kat-semua',
        'semua' => 'kat-semua',
        'tim' => 'kat-tim',
        'peserta' => 'kat-peserta',
        'pembimbing' => 'kat-pembimbing',
        'koordinator' => 'kat-koordinator',
        'publik' => 'kat-semua',
        'login saja' => 'kat-pribadi',
        'umum' => 'kat-semua',
        'teknis' => 'kat-tim',
        'galeri' => 'kat-tim',
        'panduan' => 'kat-semua',
        'template' => 'kat-tim',
        'form' => 'kat-pembimbing',
    ];

    /** aksi activity_log => label badge di log sistem. */
    private const LABEL_AKSI = [
        'login' => 'LOGIN',
        'logout' => 'LOGOUT',
        'login_gagal' => 'REJECT',
        'tambah_peserta' => 'CREATE',
        'ubah_peserta' => 'UPDATE',
        'hapus_peserta' => 'DELETE',
        'toggle_peserta' => 'UPDATE',
        'assign_peserta' => 'UPDATE',
        'import_peserta' => 'IMPORT',
        'export_peserta' => 'EXPORT',
        'tambah_pembimbing' => 'CREATE',
        'ubah_pembimbing' => 'UPDATE',
        'hapus_pembimbing' => 'DELETE',
        'toggle_pembimbing' => 'UPDATE',
        'assign_pembimbing' => 'UPDATE',
        'unassign_pembimbing' => 'UPDATE',
        'export_laporan' => 'EXPORT',
        'export_log' => 'EXPORT',
        'tambah_kriteria' => 'CREATE',
        'ubah_kriteria' => 'UPDATE',
        'hapus_kriteria' => 'UPDATE',
        'koreksi_penilaian' => 'UPDATE',
        'penilaian' => 'CREATE',
        'tambah_cms' => 'CREATE',
        'ubah_cms' => 'UPDATE',
        'hapus_cms' => 'DELETE',
        'tambah_periode' => 'CREATE',
        'ubah_periode' => 'UPDATE',
        'toggle_periode' => 'UPDATE',
        'hapus_periode' => 'DELETE',
        'tambah_institusi' => 'CREATE',
        'ubah_institusi' => 'UPDATE',
        'hapus_institusi' => 'DELETE',
        'ubah_pengaturan' => 'UPDATE',
        'ubah_permission' => 'UPDATE',
        'ubah_role' => 'UPDATE',
        'tambah_role' => 'CREATE',
        'ubah_bobot' => 'UPDATE',
        'tambah_bidang' => 'CREATE',
        'ubah_bidang' => 'UPDATE',
        'absen' => 'CREATE',
        'absen_masuk' => 'CREATE',
        'absen_pulang' => 'UPDATE',
        'sertifikat' => 'SYSTEM',
        'seed' => 'SYSTEM',
    ];

    private const KELAS_AKSI = [
        'LOGIN' => 'bg-slate-500/15 text-slate-300',
        'LOGOUT' => 'bg-slate-500/15 text-slate-300',
        'CREATE' => 'bg-sky-500/15 text-sky-400',
        'UPDATE' => 'bg-amber-500/15 text-amber-400',
        'APPROVE' => 'bg-emerald-500/15 text-emerald-400',
        'REJECT' => 'bg-rose-500/15 text-rose-400',
        'EXPORT' => 'bg-violet-500/15 text-violet-400',
        'IMPORT' => 'bg-teal-500/15 text-teal-400',
        'DELETE' => 'bg-rose-500/15 text-rose-400',
        'SYSTEM' => 'bg-slate-500/15 text-slate-400',
    ];

    /** Definisi role bawaan sistem. */
    private const ROLE_DEFAULT = [
        'admin' => [
            'nama' => 'Admin', 'initial' => 'A', 'gradient' => 'from-amber-500 to-orange-400',
            'deskripsi' => 'Akses penuh ke seluruh fitur sistem',
        ],
        'pembimbing' => [
            'nama' => 'Pembimbing', 'initial' => 'P', 'gradient' => 'from-komdigi-blue to-komdigi-cerulean',
            'deskripsi' => 'Membimbing peserta dan memantau absensi serta laporan harian',
        ],
        'penguji' => [
            'nama' => 'Penguji', 'initial' => 'U', 'gradient' => 'from-violet-500 to-purple-400',
            'deskripsi' => 'Memberi penilaian akhir di penghujung periode magang',
        ],
        'peserta' => [
            'nama' => 'Peserta', 'initial' => 'S', 'gradient' => 'from-emerald-500 to-teal-400',
            'deskripsi' => 'Absensi & laporan harian (sinkron otomatis), lihat penilaian',
        ],
    ];

    private const KEAMANAN_KEY = [
        'two_factor' => ['label' => 'Two-Factor Authentication', 'deskripsi' => 'Wajibkan 2FA untuk Admin'],
        'force_password' => ['label' => 'Force Password Change', 'deskripsi' => 'Wajib ganti sandi setiap 90 hari'],
    ];

    /** Label session_timeout (view) => menit (database). */
    private const TIMEOUT = ['30 menit' => 30, '1 jam' => 60, '2 jam' => 120];

    private const PASSWORD_AWAL = 'magangyuk123';

    /** Cache rekap peserta per-request agar halaman tidak query berulang. */
    private ?array $rekapCache = null;

    /** Jumlah baris per halaman untuk tabel manajemen. */
    private const PER_HALAMAN = 8;

    /** Cache periode aktif per-request (periodeAktif() dipanggil berkali-kali). */
    private ?Periode $periodeCache = null;

    private bool $periodeSudahDiambil = false;

    /* ================================================================== */
    /* HALAMAN */
    /* ================================================================== */

    public function dashboard()
    {
        Akses::pastikanBoleh(Akses::DASHBOARD_ADMIN);
        $perRole = User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');

        $masuk = ActivityLog::where('aksi', 'login')
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->get(['created_at'])
            ->groupBy(fn (ActivityLog $l) => $l->created_at?->toDateString() ?? '');

        $labelsLogin = [];
        $dataLogin = [];
        for ($d = 13; $d >= 0; $d--) {
            $hari = now()->subDays($d);
            $labelsLogin[] = $hari->translatedFormat('j/n');
            $dataLogin[] = $masuk->get($hari->toDateString(), collect())->count();
        }

        $ringkasRole = [];
        foreach (self::ROLE_DEFAULT as $slug => $r) {
            $ringkasRole[] = $r['nama'].' '.(int) ($perRole[$slug] ?? 0);
        }

        return view('dashboard/admin', [
            'stats' => [
                'total_user' => (int) $perRole->sum(),
                'log_total' => ActivityLog::count(),
                'login_hari_ini' => $dataLogin[count($dataLogin) - 1],
                'konten_aktif' => CmsKonten::aktif()->count(),
            ],
            'ringkasRole' => implode(' · ', $ringkasRole),
            'loginTrend' => $this->loginTrendConfig($labelsLogin, $dataLogin),
            'roleChart' => $this->roleChartConfig($perRole),
            'aktivitasSistem' => $this->barisLog(ActivityLog::with('user')->terbaru()->limit(10)->get()),
            'infoSistem' => $this->infoSistem(),
        ]);
    }

    public function manajemenPeserta()
    {
        $rekap = $this->rekapPeserta();
        [$pesertaHalaman, $pagination] = $this->halamankan($rekap);

        return view('fitur_admin/manajemenpeserta', [
            'pesertaStats' => [
                'total' => count($rekap),
                'aktif' => count(array_filter($rekap, fn (array $r) => $r['status'] === 'aktif')),
                'nonaktif' => count(array_filter($rekap, fn (array $r) => $r['status'] === 'nonaktif')),
                'selesai' => count(array_filter($rekap, fn (array $r) => $r['status'] === 'selesai')),
            ],
            'peserta' => $pesertaHalaman,
            'institusiOptions' => $this->opsiInstitusi(),
            'pembimbingOptions' => $this->opsiPembimbing(),
            'bidangOptions' => $this->opsiBidang(),
            'pagination' => $pagination,
            'periodeProgress' => $this->periodeAktif()?->progress ?? 0,
        ]);
    }

    /**
     * Manajemen Penilai: satu halaman dua tab (Pembimbing & Penguji).
     * Penguji adalah role yang memberikan penilaian akhir; pembimbing
     * tetap membimbing (absensi/laporan harian).
     */
    public function manajemenPenilai()
    {
        $penilai = User::whereIn('role', [User::ROLE_PEMBIMBING, User::ROLE_PENGUJI])
            ->with([
                'dataDiri',
                'pesertaBimbingan.user',
                'pesertaBimbingan.institusiRel',
                'pesertaUjian.user',
                'pesertaUjian.institusiRel',
            ])
            ->orderBy('nama_lengkap')
            ->get();

        // Rata-rata skor yang diberikan tiap penilai (satu query tergrup).
        $rataSkor = Penilaian::whereNotNull('penilai_id')
            ->selectRaw('penilai_id, AVG(total_skor) as rata')
            ->groupBy('penilai_id')
            ->pluck('rata', 'penilai_id');

        $maks = (int) Pengaturan::ambil('maks_peserta_per_pembimbing', 8);
        $semuaPeserta = DataMagang::with(['user:id,nama_lengkap', 'institusiRel:id,kode,singkat'])
            ->whereHas('user', fn ($q) => $q->where('role', User::ROLE_PESERTA))
            ->orderBy('id_kode')
            ->get(['id', 'id_kode', 'user_id', 'institusi_id', 'institusi', 'pembimbing_id', 'penguji_id']);
        $ringkasPeserta = $semuaPeserta->map(fn (DataMagang $m) => [
            'id' => $m->id_kode ?: ('MKD-'.$m->user_id),
            'nama' => $m->user->name,
            'institusi' => $m->institusiRel?->kode ?: ($m->institusi_singkat ?: '-'),
        ])->all();

        $previewPesertaIds = $penilai
            ->flatMap(fn (User $user) => $user->pesertaBimbingan->merge($user->pesertaUjian)->take(3)->pluck('user_id'))
            ->intersect($semuaPeserta->pluck('user_id'))
            ->unique();
        $nilaiPeserta = Penilaian::with('detail')
            ->whereIn('peserta_id', $previewPesertaIds)
            ->where('id', function (Builder $query) {
                $query->select('terakhir.id')
                    ->from('penilaian as terakhir')
                    ->whereColumn('terakhir.peserta_id', 'penilaian.peserta_id')
                    ->orderByDesc('terakhir.tanggal')
                    ->orderByDesc('terakhir.id')
                    ->limit(1);
            })
            ->get(['id', 'peserta_id', 'total_skor'])
            ->mapWithKeys(fn (Penilaian $p) => [$p->peserta_id => $p->nilai_rata_rata])
            ->all();

        $barisPembimbing = [];
        $barisPenguji = [];
        foreach ($penilai as $i => $user) {
            $penguji = $user->isPenguji();
            $tertentu = $penguji ? $user->pesertaUjian : $user->pesertaBimbingan;
            $kode = $penguji ? $this->kodePenguji($user->id) : $this->kodePembimbing($user->id);
            $skorPersen = (int) round((float) ($rataSkor[$user->id] ?? 0));

            $terassign = [];
            foreach ($tertentu as $magang) {
                $terassign[] = [
                    'id' => $magang->id_kode ?: '-',
                    'nama' => $magang->user?->name ?: '-',
                    'institusi' => $magang->institusi_singkat ?: '-',
                ];
            }

            $kodeTerassign = array_column($terassign, 'id');
            $tersedia = array_values(array_filter(
                $ringkasPeserta,
                fn (array $r) => ! in_array($r['id'], $kodeTerassign, true),
            ));

            $jumlah = $tertentu->count();

            $baris = [
                'id' => $kode,
                'uid' => $user->id,
                'role' => $user->role,
                'nama' => $user->name,
                'nip' => $user->dataDiri?->nip ?: '-',
                'email' => $user->email,
                'hp' => $user->dataDiri?->no_hp ?: '-',
                'unit' => $user->dataDiri?->unit_kerja ?: '-',
                'unit_key' => Str::slug($user->dataDiri?->unit_kerja ?: '-'),
                'jabatan' => $user->dataDiri?->jabatan ?: '-',
                'jumlah_peserta' => $jumlah,
                'skor' => $skorPersen > 0 ? number_format($skorPersen / 20, 1) : '—',
                'skor_persen' => $skorPersen,
                'beban' => $this->labelBeban($jumlah, $maks),
                'beban_key' => $this->kunciBeban($jumlah, $maks),
                'status' => $user->status,
                'initial' => $user->inisial,
                'gradient' => $this->gradientUntuk($i, $user->status),
                'bimbingan' => $this->bimbinganSingkat($tertentu, $nilaiPeserta),
                'terassign' => $terassign,
                'tersedia' => $tersedia,
                'form' => [
                    'id' => $kode,
                    'nama' => $user->nama_lengkap,
                    'nip' => $user->dataDiri?->nip ?? '',
                    'email' => $user->email,
                    'hp' => $user->dataDiri?->no_hp ?? '',
                    'unit' => $user->dataDiri?->unit_kerja ?? '',
                    'jabatan' => $user->dataDiri?->jabatan ?? '',
                    'status' => $user->status,
                ],
            ];

            if ($penguji) {
                $barisPenguji[] = $baris;
            } else {
                $barisPembimbing[] = $baris;
            }
        }

        $stats = fn (array $baris, int $pesertaDitugaskan) => [
            'total' => count($baris),
            'aktif' => count(array_filter($baris, fn (array $b) => $b['status'] === 'aktif')),
            'peserta_dibimbing' => $pesertaDitugaskan,
            'rata_skor' => Kinerja::rataSkor(array_column($baris, 'skor_persen')),
        ];

        [$pembimbingHalaman, $paginationPembimbing] = $this->halamankan($barisPembimbing, 'pmb_page');
        [$pengujiHalaman, $paginationPenguji] = $this->halamankan($barisPenguji, 'pgj_page');

        return view('fitur_admin/manajemenpenilai', [
            'pembimbingStats' => $stats($barisPembimbing, $semuaPeserta->whereNotNull('pembimbing_id')->count()),
            'pengujiStats' => $stats($barisPenguji, $semuaPeserta->whereNotNull('penguji_id')->count()),
            'pembimbing' => $pembimbingHalaman,
            'penguji' => $pengujiHalaman,
            'unitOptions' => $this->opsiUnit(),
            'pesertaTerassign' => array_slice($ringkasPeserta, 0, 2),
            'pesertaTersedia' => $ringkasPeserta,
            'paginationPembimbing' => $paginationPembimbing,
            'paginationPenguji' => $paginationPenguji,
            'periodeProgress' => $this->periodeAktif()?->progress ?? 0,
        ]);
    }

    /** Alias lama agar tautan lawas tetap bekerja ke halaman manajemen penilai. */
    public function manajemenPembimbing()
    {
        return $this->manajemenPenilai();
    }

    public function kelolaPenilaian()
    {
        $kriteriaModel = KriteriaPenilaian::terurut()->get();

        $kriteria = [];
        foreach ($kriteriaModel->values() as $i => $k) {
            $gaya = self::GAYA_KRITERIA[$i % count(self::GAYA_KRITERIA)];
            $kriteria[] = [
                'id' => $k->kode,
                'nomor' => $i + 1,
                'nama' => $k->nama,
                'bobot' => (int) $k->bobot,
                'deskripsi' => $k->deskripsi ?: '-',
                'icon_class' => $gaya['icon'],
                'number_class' => $gaya['nomor'],
                'bar_class' => $gaya['bar'],
                'aktif' => (bool) $k->aktif,
                'auto_absensi' => (bool) $k->auto_absensi,
                'form' => [
                    'id' => $k->kode,
                    'nama' => $k->nama,
                    'bobot' => (string) (int) $k->bobot,
                    'deskripsi' => $k->deskripsi ?? '',
                    'urutan' => (string) (int) $k->urutan,
                    'auto_absensi' => $k->auto_absensi ? '1' : '0',
                ],
            ];
        }

        $penilaianModel = Penilaian::with(['peserta.dataMagang', 'penilai', 'detail.kriteria'])
            ->terbaru()
            ->limit(30)
            ->get();

        $penilaian = [];
        foreach ($penilaianModel as $i => $p) {
            $nilai = (float) $p->nilai_rata_rata;
            $penilaian[] = [
                'id' => sprintf('PNL-%03d', $p->id),
                'kode' => $p->peserta?->dataMagang?->id_kode ?: '-',
                'nama' => $p->peserta?->name ?: 'Peserta (terhapus)',
                'initial' => $p->peserta?->inisial ?: '??',
                'gradient' => $this->gradientUntuk($i, $p->peserta?->status ?? 'aktif'),
                'nilai' => number_format($nilai, 1),
                'nilai_class' => $nilai >= 80
                    ? 'text-komdigi-cerulean'
                    : ($nilai >= 70 ? 'text-amber-400' : 'text-rose-400'),
                'penilai' => $p->penilai?->name ?: '-',
                'penilai_role' => $p->penilai?->role === User::ROLE_PENGUJI ? 'Penguji' : 'Penilai',
                'tanggal' => $p->tanggal_format ?: ($p->created_at?->translatedFormat('j M Y') ?? '-'),
                'periode_label' => $p->periode_label ?: '-',
                'jenis' => $p->jenis,
                'skor' => (int) round($p->total_skor),
                'di_override' => (bool) $p->di_override_admin,
                'rincian' => $p->detail->map(fn (PenilaianDetail $d) => [
                    'id' => (int) $d->kriteria_penilaian_id,
                    'kriteria' => $d->kriteria?->nama ?: 'Kriteria',
                    'nilai' => round((float) $d->nilai, 1),
                    'auto' => (bool) $d->kriteria?->auto_absensi,
                ])->all(),
                'catatan' => $p->komentar ?: 'Tidak ada catatan dari pembimbing.',
            ];
        }

        $auditLog = [];
        $logs = ActivityLog::with('user')
            ->whereIn('aksi', ['koreksi_penilaian', 'penilaian', 'ubah_kriteria', 'tambah_kriteria', 'hapus_kriteria'])
            ->terbaru()
            ->limit(8)
            ->get();

        foreach ($logs as $i => $log) {
            $jenis = match (true) {
                $log->aksi === 'koreksi_penilaian' => 'koreksi',
                str_contains($log->aksi, 'kriteria') => 'bobot',
                default => 'tambah',
            };
            $auditLog[] = [
                'jenis' => $jenis,
                'user' => $log->user_nama,
                'aksi' => $log->deskripsi ?: $log->aksi,
                'waktu' => $log->waktu,
                'initial' => $log->user?->inisial ?: 'SY',
                'gradient' => $this->gradientUntuk($i, 'aktif'),
            ];
        }

        return view('fitur_admin/kelolapenilaian', [
            'kriteria' => $kriteria,
            'totalBobot' => (int) $kriteriaModel->where('aktif', true)->sum('bobot'),
            'penilaian' => $penilaian,
            'auditLog' => $auditLog,
            'pagination' => $this->metaDaftarTerakhir(count($penilaian), Penilaian::count()),
            'periodeProgress' => $this->periodeAktif()?->progress ?? 0,
        ]);
    }

    public function cms()
    {
        $grup = CmsKonten::terurut()->get()->groupBy('jenis');

        $kegiatan = $grup->get('kegiatan', collect());
        $dokumentasi = $grup->get('dokumentasi', collect());

        return view('fitur_admin/cms', [
            'kegiatanStats' => [
                'total' => $kegiatan->count(),
                'published' => $kegiatan->where('status', 'aktif')->count(),
                'draft' => $kegiatan->where('status', '!=', 'aktif')->count(),
                'pinned' => $kegiatan->filter(fn (CmsKonten $c) => (bool) ($c->payload['pin'] ?? false))->count(),
            ],
            'dokumentasiStats' => [
                'total' => $dokumentasi->count(),
                'published' => $dokumentasi->where('status', 'aktif')->count(),
                'unpublished' => $dokumentasi->where('status', '!=', 'aktif')->count(),
                'kategori' => $dokumentasi->pluck('kategori')->filter()->unique()->count(),
            ],
            'kegiatan' => $this->barisKegiatan($kegiatan),
            'dokumentasi' => $this->barisDokumentasi($dokumentasi),
            'pengumuman' => $this->barisPengumuman($grup->get('pengumuman', collect())),
            'hero' => $this->dataHero($grup->get('hero', collect())->first()),
            'tentang' => $this->dataTentang($grup->get('tentang', collect())->first()),
            'alur' => $this->dataAlur($grup->get('alur', collect())->first()),
            'cta' => $this->dataCta($grup->get('cta', collect())->first()),
            'footer' => $this->dataFooter($grup->get('footer', collect())->first()),
        ]);
    }

    /** Halaman profil admin: identitas akun + foto + ganti password. */
    public function profil()
    {
        $user = auth()->user();

        return view('fitur_admin.profil', [
            'akun' => [
                'nama' => $user->nama_lengkap,
                'email' => $user->email,
                'inisial' => $user->inisial,
                'avatar' => $user->urlAvatar(),
                'role' => 'Administrator',
            ],
        ]);
    }

    /** Simpan foto profil admin. */
    public function simpanFotoProfil(Request $request)
    {
        $request->validate([
            'foto' => ['required', 'image', 'max:2048'],
        ], [
            'foto.required' => 'Mohon pilih foto terlebih dahulu.',
            'foto.image' => 'Berkas harus berupa gambar (JPG, PNG, WebP).',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = auth()->user();
        $user->simpanAvatar($request->file('foto'));

        ActivityLog::catat('profil', 'Memperbarui foto profil admin.', $user);

        return back()->with('success', 'Foto profil berhasil diperbarui!');
    }

    /** Hapus foto profil admin (kembali ke inisial). */
    public function hapusFotoProfil()
    {
        $user = auth()->user();

        if (empty($user->avatar_path)) {
            return redirect()->route('admin.profil')->with('error', 'Belum ada foto profil untuk dihapus.');
        }

        $user->buangAvatar();

        ActivityLog::catat('profil', 'Menghapus foto profil admin.', $user);

        return redirect()->route('admin.profil')->with('success', 'Foto profil berhasil dihapus.');
    }

    /** Ganti password akun admin. */
    public function gantiPasswordProfil(Request $request)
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

        $user = auth()->user();

        if (! Hash::check($request->input('password_lama'), $user->password)) {
            return back()->withErrors(['password_lama' => 'Password saat ini tidak sesuai.'])->withInput();
        }

        // Kolom password memakai cast "hashed", jadi cukup isi nilai mentahnya.
        $user->update(['password' => $request->input('password_baru')]);

        ActivityLog::catat('keamanan', 'Mengubah password akun admin.', $user);

        return back()->with('success', 'Password berhasil diubah!');
    }

    public function featurePendukung()
    {
        $perHalaman = 25;
        $totalLog = ActivityLog::count();
        $jumlahHalamanLog = max(1, (int) ceil($totalLog / $perHalaman));
        $halamanLog = min($jumlahHalamanLog, max(1, (int) request()->query('page', 1)));
        $logs = $this->barisLog(
            ActivityLog::with('user')->terbaru()->forPage($halamanLog, $perHalaman)->get(),
        );

        return view('fitur_admin/featurependukung', [
            'sectionTitles' => [
                'log' => 'Log Aktivitas Sistem',
                'role' => 'Role & Permission',
                'pengaturan' => 'Pengaturan Sistem',
            ],
            'logs' => $logs,
            'logMeta' => ['ditampilkan' => count($logs), 'total' => $totalLog],
            'logPagination' => [
                'halaman_aktif' => $halamanLog,
                'jumlah_halaman' => $jumlahHalamanLog,
                'dari' => $totalLog === 0 ? 0 : (($halamanLog - 1) * $perHalaman) + 1,
                'sampai' => $totalLog === 0 ? 0 : (($halamanLog - 1) * $perHalaman) + count($logs),
            ],
            'roles' => $this->daftarRole(),
            'permissionMatrix' => $this->matriksPermission(),
            'pengaturan' => $this->dataPengaturan(),
            'bidang' => $this->dataBidang(),
            'templateSertifikat' => Pengaturan::ambil('sertifikat_template'),
        ]);
    }

    /** Unggah/replace gambar template sertifikat (latar cetak sertifikat). */
    public function unggahTemplateSertifikat(Request $request)
    {
        $request->validate([
            'template' => ['required', 'image', 'max:4096'],
        ], [
            'template.required' => 'Mohon pilih gambar template terlebih dahulu.',
            'template.image' => 'Berkas harus berupa gambar (JPG, PNG, WebP).',
            'template.max' => 'Ukuran gambar maksimal 4 MB.',
        ]);

        $lama = Pengaturan::ambil('sertifikat_template');
        if ($lama && Storage::disk('public')->exists($lama)) {
            Storage::disk('public')->delete($lama);
        }

        Pengaturan::simpan('sertifikat_template', $request->file('template')->store('sertifikat', 'public'));

        ActivityLog::catat('pengaturan', 'Memperbarui template gambar sertifikat.', auth()->user());

        return back()->with('success', 'Template sertifikat berhasil diperbarui.');
    }

    /** Hapus gambar template sertifikat — kembali ke desain bawaan. */
    public function hapusTemplateSertifikat()
    {
        $lama = Pengaturan::ambil('sertifikat_template');
        if (! $lama) {
            return redirect()->route('admin.feature-pendukung')->with('error', 'Belum ada template sertifikat yang diunggah.');
        }

        if (Storage::disk('public')->exists($lama)) {
            Storage::disk('public')->delete($lama);
        }

        Pengaturan::simpan('sertifikat_template', null);

        ActivityLog::catat('pengaturan', 'Menghapus template gambar sertifikat (kembali ke desain bawaan).', auth()->user());

        return redirect()->route('admin.feature-pendukung')->with('success', 'Template sertifikat dihapus - sertifikat memakai desain bawaan.');
    }

    /* ================================================================== */
    /* AKSI: PESERTA */
    /* ================================================================== */

    /**
     * Simpan peserta (buat baru bila id kosong, perbarui bila terisi).
     * Akun dibuat admin — tidak ada registrasi mandiri.
     */
    public function storePeserta(Request $request)
    {
        $kode = trim((string) $request->input('id', ''));
        $magang = $kode !== '' ? DataMagang::where('id_kode', $kode)->first() : null;
        $user = $magang?->user;

        // Normalisasi nomor HP sebelum cek unik agar "0812-345" dan "0812345"
        // tidak lolos validasi lalu bentrok di database.
        $hpInput = $request->input('hp');
        if (is_scalar($hpInput)) {
            $request->merge(['hp' => $this->normalisasiHp($hpInput)]);
        }

        $data = $request->validate([
            'id' => ['nullable', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:50'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
                Rule::unique('data_diri', 'email')->ignore($user?->dataDiri?->id),
            ],
            'hp' => [
                'nullable', 'string', 'max:20',
                Rule::unique('data_diri', 'no_hp')->ignore($user?->dataDiri?->id),
            ],
            'nik' => ['nullable', 'string', 'max:20'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'institusi' => ['required', 'string', 'max:255'],
            'prodi' => ['required', 'string', 'max:120'],
            'pembimbing' => ['nullable', 'string', 'max:30'],
            'penempatan' => ['required', 'string', 'max:255'],
            'bidang' => ['required', 'string', Rule::in(DataMagang::daftarBidang())],
            'password' => ['nullable', 'string', 'min:6', 'max:60'],
            'mulai' => ['required', 'date'],
            'selesai' => ['required', 'date', 'after:mulai'],
        ], [], ['nim' => 'NIM', 'hp' => 'No. HP', 'nik' => 'NIK', 'selesai' => 'Tanggal selesai']);

        // Institusi teks bebas: bila cocok dengan master, ditautkan; kalau
        // tidak (kampus baru di luar daftar), simpan apa adanya sebagai teks.
        $institusi = $this->cariInstitusi($data['institusi']);

        $pembimbing = $this->cariPembimbing($data['pembimbing'] ?? '');
        if (($data['pembimbing'] ?? '') !== '' && $pembimbing === null) {
            return back()->withInput()->with('error', 'Pembimbing tidak ditemukan.');
        }

        $penguji = $this->pengujiUntukBidang($data['bidang'])
            // Bidang tidak berubah & tak ada penguji cocok: pertahankan tautan
            // lama agar admin tidak kehilangan penugasan hasil Manajemen Penilai.
            ?? (($magang !== null && (string) $magang->bidang === trim($data['bidang'])) ? $magang->penguji : null);

        $passwordAwal = trim((string) ($data['password'] ?? '')) !== '' ? (string) $data['password'] : self::PASSWORD_AWAL;
        $sandiDitentukan = trim((string) ($data['password'] ?? '')) !== '';

        $baru = $user === null;

        DB::transaction(function () use (&$user, &$magang, $data, $institusi, $pembimbing, $penguji, $passwordAwal, $sandiDitentukan, $baru) {
            if ($baru) {
                $this->pastikanKapasitas($pembimbing);

                $user = User::create([
                    'nama_lengkap' => $data['nama'],
                    'email' => $data['email'],
                    'role' => User::ROLE_PESERTA,
                    // Peserta baru selalu mulai dengan status aktif; perubahan
                    // status lewat tombol toggle, bukan form ini.
                    'status' => 'aktif',
                    'password' => $passwordAwal,
                ]);
            } else {
                $user->update([
                    'nama_lengkap' => $data['nama'],
                    'email' => $data['email'],
                ]);

                // Sandi hanya diganti bila admin mengisinya; kosong = pertahankan.
                if ($sandiDitentukan) {
                    $user->update(['password' => $passwordAwal]);
                }
            }

            $hp = $this->normalisasiHp($data['hp'] ?? '');
            if ($hp === '') {
                $hp = '0811'.str_pad((string) $user->id, 12, '0', STR_PAD_LEFT);
            }

            DataDiri::updateOrCreate(['user_id' => $user->id], [
                'nik' => $this->normalisasiNik($data['nik'] ?? '', $user->id),
                'nama_lengkap' => $data['nama'],
                'tempat_lahir' => $data['tempat_lahir'] ?? '-',
                'tanggal_lahir' => $data['tanggal_lahir'] ?? '2000-01-01',
                'alamat' => $data['alamat'] ?? '-',
                'jenis_kelamin' => $data['jenis_kelamin'],
                'email' => $data['email'],
                'no_hp' => $hp,
            ]);

            $labelPeriode = Carbon::parse($data['mulai'])->translatedFormat('M Y')
                .' – '.Carbon::parse($data['selesai'])->translatedFormat('M Y');

            $atributMagang = [
                'nis_nim' => $data['nim'],
                'institusi' => $institusi?->nama ?: trim($data['institusi']),
                'institusi_id' => $institusi?->id,
                'prodi' => $data['prodi'],
                'penempatan' => trim($data['penempatan']),
                'bidang' => trim($data['bidang']),
                'periode' => $labelPeriode,
                // Master periode tidak lagi dipilih di form; tautan lama
                // (hasil seeder/import) dipertahankan sebagai info kohort.
                'periode_id' => $magang?->periode_id,
                'tanggal_mulai' => $data['mulai'],
                'tanggal_selesai' => $data['selesai'],
                'status' => $baru ? 'aktif' : (string) $magang->status,
                'pembimbing_id' => $pembimbing?->id,
                'penguji_id' => $penguji?->id,
            ];

            if ($baru) {
                $magang = DataMagang::create(['user_id' => $user->id, 'id_kode' => $this->kodePesertaBaru()] + $atributMagang);
                Sertifikat::firstOrCreate(['user_id' => $user->id], [
                    'nomor' => null, 'progress' => 0, 'status' => 'proses',
                ]);
            } else {
                $magang->update($atributMagang);
            }
        });

        ActivityLog::catat(
            $baru ? 'tambah_peserta' : 'ubah_peserta',
            ($baru ? 'Menambahkan peserta baru ' : 'Memperbarui data peserta ').($magang->id_kode ?: $data['nama']),
        );

        return back()->with('success', "Peserta {$data['nama']} berhasil disimpan!"
            .($baru ? ' Akun login dibuat dengan sandi awal '.($sandiDitentukan ? 'yang Anda tentukan' : ': '.self::PASSWORD_AWAL) : ''));
    }

    public function updatePeserta(Request $request)
    {
        $request->validate(['id' => ['required', 'string', 'max:30']]);

        return $this->storePeserta($request);
    }

    public function togglePeserta(Request $request)
    {
        $request->validate(['id' => ['required', 'string', 'max:30']]);

        $magang = DataMagang::where('id_kode', $request->input('id'))->first();
        abort_if($magang === null, 404, 'Peserta tidak ditemukan.');

        $baru = $magang->user->status === 'aktif' ? 'nonaktif' : 'aktif';

        DB::transaction(function () use ($magang, $baru) {
            $magang->user->update(['status' => $baru]);
            $magang->update(['status' => $baru]);
        });

        ActivityLog::catat('toggle_peserta', "Mengubah status {$magang->user->name} menjadi {$baru}");

        return back()->with('success', "Status {$magang->user->name} diubah menjadi {$baru}.");
    }

    public function destroyPeserta(Request $request)
    {
        $request->validate(['id' => ['required', 'string', 'max:30']]);

        $magang = DataMagang::where('id_kode', $request->input('id'))->first();
        abort_if($magang === null, 404, 'Peserta tidak ditemukan.');

        $nama = $magang->user->name;
        $kode = $magang->id_kode;

        // FK user_id memakai cascadeOnDelete di seluruh tabel turunan.
        DB::transaction(function () use ($magang) {
            PenilaianDetail::whereIn('penilaian_id', Penilaian::where('peserta_id', $magang->user_id)->pluck('id'))->delete();
            $magang->user->delete();
        });

        ActivityLog::catat('hapus_peserta', "Menghapus peserta {$nama} ({$kode}) beserta seluruh datanya");

        return redirect()->route('admin.manajemen-peserta')->with('success', "Peserta {$nama} berhasil dihapus.");
    }

    public function assignPeserta(Request $request)
    {
        $data = $request->validate([
            'peserta_id' => ['required', 'string', 'max:30'],
            'pembimbing' => ['required', 'string', 'max:30'],
        ]);

        $magang = DataMagang::where('id_kode', $data['peserta_id'])->first();
        abort_if($magang === null, 404, 'Peserta tidak ditemukan.');

        $pembimbing = $this->cariPembimbing($data['pembimbing']);
        abort_if($pembimbing === null, 404, 'Pembimbing tidak ditemukan.');

        $this->pastikanKapasitas($pembimbing, $magang->user_id);
        $magang->update(['pembimbing_id' => $pembimbing->id]);

        ActivityLog::catat('assign_peserta', "Menugaskan {$magang->user->name} ke pembimbing {$pembimbing->name}");

        return back()->with('success', "{$magang->user->name} kini dibimbing oleh {$pembimbing->name}.");
    }

    /**
     * Impor peserta massal dari CSV atau XLSX.
     */
    public function importPeserta(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'extensions:csv,txt,xlsx', 'max:5120']]);

        $file = $request->file('file');
        $ekstensi = Str::lower((string) $file->getClientOriginalExtension());
        $baris = $ekstensi === 'xlsx'
            ? $this->bacaXlsx($file->getRealPath())
            : $this->bacaCsv($file->getRealPath());

        if ($baris === []) {
            return back()->with('error', 'Berkas kosong atau format tidak dikenali.');
        }

        $kepala = $this->petakanKepala(array_shift($baris));
        if (! isset($kepala['nama']) || ! isset($kepala['email'])) {
            return back()->with('error', 'Kolom wajib "nama" dan "email" tidak ditemukan pada baris header.');
        }

        $berhasil = 0;
        $gagal = [];

        foreach ($baris as $i => $barisData) {
            $nomor = $i + 2;
            $ambil = fn (string $kunci, $default = '') => trim((string) ($barisData[$kepala[$kunci] ?? -1] ?? $default));

            $nama = $ambil('nama');
            $email = strtolower($ambil('email'));
            if ($nama === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $gagal[] = "baris {$nomor} (nama/email tidak valid)";

                continue;
            }

            if ($this->simpanHasilImpor($nama, $email, $ambil, $gagal, $nomor)) {
                $berhasil++;
            }
        }

        ActivityLog::catat('import_peserta', "Impor peserta: {$berhasil} berhasil, ".count($gagal).' gagal');

        $pesan = "Impor selesai: {$berhasil} peserta ditambahkan.";
        if ($gagal !== []) {
            return back()->with('warning', $pesan.' Gagal: '.implode(', ', array_slice($gagal, 0, 5)).(count($gagal) > 5 ? ', …' : ''));
        }

        return back()->with('success', $pesan.' Sandi awal semua akun: '.self::PASSWORD_AWAL);
    }

    public function exportPeserta(): StreamedResponse
    {
        ActivityLog::catat('export_peserta', 'Mengunduh rekap data peserta (CSV)');

        $rekap = $this->rekapPeserta();
        $baris = array_map(fn (array $r) => [
            $r['id'], $r['nama'], $r['nim'], $r['email'], $r['hp'],
            $r['institusi'], $r['prodi'], $r['pembimbing'], $r['periode'],
            $r['hadir'].'%', (string) round($r['skor']), $r['penilaian'], ucfirst($r['status']),
        ], $rekap);

        array_unshift($baris, ['ID Peserta', 'Nama', 'NIM', 'Email', 'No. HP', 'Institusi', 'Prodi', 'Pembimbing', 'Periode', 'Kehadiran', 'Skor', 'Nilai', 'Status']);

        return $this->unduhCsv('data-peserta-'.now()->format('Ymd-His').'.csv', $baris);
    }

    /* ================================================================== */
    /* AKSI: PEMBIMBING */
    /* ================================================================== */

    /**
     * Simpan penilai (pembimbing atau penguji) dari halaman Manajemen Penilai.
     */
    public function storePenilai(Request $request)
    {
        $kode = trim((string) $request->input('id', ''));
        $user = $kode !== '' ? $this->cariPenilai($kode) : null;
        $roleLama = $user?->role ?? $request->input('role', User::ROLE_PEMBIMBING);

        $hpInput = $request->input('hp');
        if (is_scalar($hpInput)) {
            $request->merge(['hp' => $this->normalisasiHp($hpInput)]);
        }

        $data = $request->validate([
            'id' => ['nullable', 'string', 'max:30'],
            'role' => ['nullable', Rule::in([User::ROLE_PEMBIMBING, User::ROLE_PENGUJI])],
            'nama' => ['required', 'string', 'max:255'],
            'nip' => ['required', 'string', 'max:50'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user?->id),
                Rule::unique('data_diri', 'email')->ignore($user?->dataDiri?->id),
            ],
            'hp' => [
                'nullable', 'string', 'max:20',
                Rule::unique('data_diri', 'no_hp')->ignore($user?->dataDiri?->id),
            ],
            'unit' => ['required', 'string', Rule::in(DataMagang::daftarUnitKerja())],
            'jabatan' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:aktif,nonaktif'],
        ], [], ['nip' => 'NIP', 'hp' => 'No. HP']);

        $baru = $user === null;
        $role = in_array($roleLama, [User::ROLE_PEMBIMBING, User::ROLE_PENGUJI], true)
            ? $roleLama
            : ($data['role'] ?? User::ROLE_PEMBIMBING);
        $labelRole = $role === User::ROLE_PENGUJI ? 'Penguji' : 'Pembimbing';

        DB::transaction(function () use (&$user, $data, $baru, $role) {
            if ($baru) {
                $user = User::create([
                    'nama_lengkap' => $data['nama'],
                    'email' => $data['email'],
                    'role' => $role,
                    'status' => $data['status'],
                    'password' => self::PASSWORD_AWAL,
                ]);
            } else {
                $user->update([
                    'nama_lengkap' => $data['nama'],
                    'email' => $data['email'],
                    'status' => $data['status'],
                ]);
            }

            $hp = $this->normalisasiHp($data['hp'] ?? '');
            if ($hp === '') {
                $hp = '0812'.str_pad((string) $user->id, 12, '0', STR_PAD_LEFT);
            }

            DataDiri::updateOrCreate(['user_id' => $user->id], [
                'nik' => $this->normalisasiNik('', $user->id),
                'nama_lengkap' => $data['nama'],
                'tempat_lahir' => '-',
                'tanggal_lahir' => '1990-01-01',
                'alamat' => '-',
                'jenis_kelamin' => 'L',
                'email' => $data['email'],
                'no_hp' => $hp,
                'nip' => $data['nip'],
                'jabatan' => $data['jabatan'] ?? '-',
                'unit_kerja' => $data['unit'],
                'instansi' => $data['unit'],
            ]);
        });

        ActivityLog::catat(
            $baru ? 'tambah_pembimbing' : 'ubah_pembimbing',
            ($baru ? "Menambahkan {$labelRole} " : "Memperbarui data {$labelRole} ").$data['nama'],
        );

        return back()->with('success', "{$labelRole} {$data['nama']} berhasil disimpan!"
            .($baru ? ' Sandi awal: '.self::PASSWORD_AWAL : ''));
    }

    public function updatePenilai(Request $request)
    {
        $request->validate(['id' => ['required', 'string', 'max:30']]);

        return $this->storePenilai($request);
    }

    public function togglePenilai(Request $request)
    {
        $request->validate(['id' => ['required', 'string', 'max:30']]);

        $user = $this->cariPenilai($request->input('id'));
        abort_if($user === null, 404, 'Penilai tidak ditemukan.');

        $baru = $user->status === 'aktif' ? 'nonaktif' : 'aktif';
        $user->update(['status' => $baru]);

        ActivityLog::catat('toggle_pembimbing', "Mengubah status {$user->role} {$user->name} menjadi {$baru}");

        return back()->with('success', "Status {$user->name} diubah menjadi {$baru}.");
    }

    public function destroyPenilai(Request $request)
    {
        $request->validate(['id' => ['required', 'string', 'max:30']]);

        $user = $this->cariPenilai($request->input('id'));
        abort_if($user === null, 404, 'Penilai tidak ditemukan.');

        $kolom = $user->isPenguji() ? 'penguji_id' : 'pembimbing_id';
        $jumlah = DataMagang::where($kolom, $user->id)->count();
        if ($jumlah > 0) {
            return redirect()->route('admin.manajemen-penilai')->with('error', "{$user->name} masih ditugaskan pada {$jumlah} peserta. Pindahkan lebih dulu sebelum menghapus.");
        }

        $nama = $user->name;
        // reviewed_by & penilaian.penilai_id memakai nullOnDelete.
        $user->delete();

        ActivityLog::catat('hapus_pembimbing', "Menghapus {$user->role} {$nama}");

        return redirect()->route('admin.manajemen-penilai')->with('success', "{$nama} berhasil dihapus.");
    }

    /**
     * Assign peserta ke pembimbing (dari halaman manajemen penilai).
     */
    public function assignPembimbing(Request $request)
    {
        $data = $request->validate([
            'pembimbing_id' => ['required', 'string', 'max:30'],
            'peserta_id' => ['required', 'string', 'max:30'],
        ]);

        $user = $this->cariPembimbing($data['pembimbing_id']);
        abort_if($user === null, 404, 'Pembimbing tidak ditemukan.');

        $magang = DataMagang::where('id_kode', $data['peserta_id'])->first();
        abort_if($magang === null, 404, 'Peserta tidak ditemukan.');

        $this->pastikanKapasitas($user, $magang->user_id);
        $magang->update(['pembimbing_id' => $user->id]);

        ActivityLog::catat('assign_pembimbing', "Menugaskan {$magang->user->name} ke {$user->name}");

        return back()->with('success', "{$magang->user->name} ditugaskan ke {$user->name}.");
    }

    public function unassignPembimbing(Request $request)
    {
        $data = $request->validate([
            'pembimbing_id' => ['required', 'string', 'max:30'],
            'peserta_id' => ['required', 'string', 'max:30'],
        ]);

        $user = $this->cariPembimbing($data['pembimbing_id']);
        abort_if($user === null, 404, 'Pembimbing tidak ditemukan.');

        $magang = DataMagang::where('id_kode', $data['peserta_id'])
            ->where('pembimbing_id', $user->id)
            ->first();
        abort_if($magang === null, 404, 'Peserta tidak berada dalam bimbingan pembimbing tersebut.');

        $nama = $magang->user->name;
        $magang->update(['pembimbing_id' => null]);

        ActivityLog::catat('unassign_pembimbing', "Melepas {$nama} dari bimbingan {$user->name}");

        return back()->with('success', "{$nama} dilepas dari bimbingan {$user->name}.");
    }

    /** Assign peserta ke penguji (penilai akhir). */
    public function assignPenguji(Request $request)
    {
        $data = $request->validate([
            'penguji_id' => ['required', 'string', 'max:30'],
            'peserta_id' => ['required', 'string', 'max:30'],
        ]);

        $user = $this->cariPenguji($data['penguji_id']);
        abort_if($user === null, 404, 'Penguji tidak ditemukan.');

        $magang = DataMagang::where('id_kode', $data['peserta_id'])->first();
        abort_if($magang === null, 404, 'Peserta tidak ditemukan.');

        $magang->update(['penguji_id' => $user->id]);

        ActivityLog::catat('assign_pembimbing', "Menugaskan {$magang->user->name} sebagai peserta uji {$user->name}");

        return back()->with('success', "{$magang->user->name} ditugaskan ke penguji {$user->name}.");
    }

    public function unassignPenguji(Request $request)
    {
        $data = $request->validate([
            'penguji_id' => ['required', 'string', 'max:30'],
            'peserta_id' => ['required', 'string', 'max:30'],
        ]);

        $user = $this->cariPenguji($data['penguji_id']);
        abort_if($user === null, 404, 'Penguji tidak ditemukan.');

        $magang = DataMagang::where('id_kode', $data['peserta_id'])
            ->where('penguji_id', $user->id)
            ->first();
        abort_if($magang === null, 404, 'Peserta tidak berada dalam penugasan penguji tersebut.');

        $nama = $magang->user->name;
        $magang->update(['penguji_id' => null]);

        ActivityLog::catat('unassign_pembimbing', "Melepas {$nama} dari penugasan uji {$user->name}");

        return back()->with('success', "{$nama} dilepas dari penguji {$user->name}.");
    }

    /* ================================================================== */
    /* AKSI: MONITORING & PENILAIAN */
    /* ================================================================== */

    /**
     * Simpan kriteria penilaian (buat baru bila id kosong).
     * Bila total bobot ≠ 100, seluruh bobot dinormalisasi otomatis.
     */
    public function storeKriteria(Request $request)
    {
        Akses::pastikanBoleh(Akses::PENILAIAN_BOBOT);
        $kode = trim((string) $request->input('id', ''));
        $kriteria = $kode !== '' ? KriteriaPenilaian::where('kode', $kode)->first() : null;

        $data = $request->validate([
            'id' => ['nullable', 'string', 'max:20'],
            'nama' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string', 'max:500'],
            'bobot' => ['required', 'integer', 'min:1', 'max:100'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:99'],
            'auto_absensi' => ['nullable', 'boolean'],
        ], [], ['id' => 'Kode kriteria']);

        $baru = $kriteria === null;
        $totalSebelumNormalisasi = 0;

        DB::transaction(function () use (&$kriteria, $data, $baru, &$totalSebelumNormalisasi) {
            $autoAbsensi = filter_var($data['auto_absensi'] ?? false, FILTER_VALIDATE_BOOL);
            $atribut = [
                'nama' => $data['nama'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'bobot' => (int) $data['bobot'],
                'urutan' => (int) ($data['urutan'] ?? ($baru ? KriteriaPenilaian::max('urutan') + 1 : $kriteria->urutan)),
                'aktif' => true,
            ];

            // Sumber auto hanya satu (rekap absensi); pastikan tidak ada
            // dua kriteria auto sekaligus.
            if ($autoAbsensi) {
                KriteriaPenilaian::where('id', '!=', $kriteria?->id)->update(['auto_absensi' => false]);
            }
            $atribut['auto_absensi'] = $autoAbsensi;

            if ($baru) {
                $kriteria = KriteriaPenilaian::create(['kode' => $this->kodeKriteriaBaru()] + $atribut);
            } else {
                $kriteria->update($atribut);
            }

            $totalSebelumNormalisasi = (int) KriteriaPenilaian::where('aktif', true)->sum('bobot');

            $this->normalisasiBobot();
        });

        ActivityLog::catat(
            $baru ? 'tambah_kriteria' : 'ubah_kriteria',
            ($baru ? 'Menambah kriteria penilaian ' : 'Memperbarui kriteria penilaian ')
                ."{$data['nama']} (bobot {$data['bobot']}%)",
        );

        $redirect = back()->with('success', "Kriteria {$data['nama']} berhasil disimpan!");
        if ($totalSebelumNormalisasi > 100) {
            $redirect = $redirect->with('warning', "Total bobot {$totalSebelumNormalisasi}% melebihi 100%. Bobot tiap kriteria otomatis disesuaikan agar kembali menjadi 100%.");
        }

        return $redirect;
    }

    /**
     * Hapus kriteria. Bila sudah dipakai penilaian, cukup dinonaktifkan agar
     * riwayat nilai tetap utuh (penilaian_detail punya FK cascadeOnDelete).
     */
    public function destroyKriteria(Request $request)
    {
        Akses::pastikanBoleh(Akses::PENILAIAN_BOBOT);
        $request->validate(['id' => ['required', 'string', 'max:20']]);

        $kriteria = KriteriaPenilaian::where('kode', $request->input('id'))->first();
        abort_if($kriteria === null, 404, 'Kriteria tidak ditemukan.');

        if ($kriteria->detail()->exists()) {
            $kriteria->update(['aktif' => false]);
            $this->normalisasiBobot();
            ActivityLog::catat('hapus_kriteria', "Menonaktifkan kriteria {$kriteria->nama} (sudah dipakai penilaian)");

            return redirect()->route('admin.kelola-penilaian')->with('warning', "Kriteria {$kriteria->nama} dinonaktifkan karena sudah dipakai pada riwayat penilaian.");
        }

        $nama = $kriteria->nama;
        $kriteria->delete();
        $this->normalisasiBobot();

        ActivityLog::catat('hapus_kriteria', "Menghapus kriteria penilaian {$nama}");

        return redirect()->route('admin.kelola-penilaian')->with('success', "Kriteria {$nama} berhasil dihapus.");
    }

    /**
     * Koreksi nilai oleh admin: nilai per-kriteria berskala 0–100.
     * Detail per-kriteria diubah langsung, total_skor dihitung ulang
     * di server memakai bobot kriteria — bukan dari input klien.
     */
    public function overridePenilaian(Request $request)
    {
        $data = $request->validate([
            'penilaian_id' => ['required', 'string', 'max:30'],
            'kriteria' => ['required', 'array'],
            'kriteria.*' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'alasan' => ['required', 'string', 'min:10', 'max:500'],
        ], [], ['penilaian_id' => 'Penilaian', 'alasan' => 'Alasan koreksi']);

        $id = (int) substr((string) $data['penilaian_id'], 4);
        $penilaian = Penilaian::with('detail.kriteria')->find($id);
        abort_if($penilaian === null, 404, 'Penilaian tidak ditemukan.');

        // Koreksi per kriteria, sama seperti alur penguji: skala 0–100.
        // Kriteria auto-absensi tetap mengikuti rekap absensi.
        $perubahan = [];
        foreach ($penilaian->detail as $detail) {
            if ($detail->kriteria?->auto_absensi) {
                continue;
            }

            $skalaSeratus = $data['kriteria'][$detail->kriteria_penilaian_id] ?? null;
            if ($skalaSeratus === null || $skalaSeratus === '') {
                continue;
            }

            $nilai = round(max(0, min(100, (float) $skalaSeratus)), 2);
            if (abs($nilai - (float) $detail->nilai) >= 0.005) {
                $perubahan[$detail->kriteria_penilaian_id] = [
                    'detail' => $detail,
                    'baru' => $nilai,
                    'lama' => round((float) $detail->nilai, 2),
                ];
            }
        }

        if ($perubahan === []) {
            return back()->with('error', 'Tidak ada nilai kriteria yang berubah — koreksi tidak disimpan.');
        }

        $lama = (float) $penilaian->nilai_rata_rata;

        DB::transaction(function () use ($penilaian, $perubahan): void {
            foreach ($perubahan as ['detail' => $detail, 'baru' => $nilai]) {
                $detail->update(['nilai' => $nilai]);
            }

            $penilaian->refresh();

            $skor = Penilaian::hitungSkorBerbobot(
                $penilaian->detail->pluck('nilai', 'kriteria_penilaian_id')->all(),
            );

            $catatan = trim((string) $penilaian->komentar);
            $tambahan = '[Koreksi admin '.now()->translatedFormat('j M Y').': '.count($perubahan)
                .' kriteria — '.$this->teksBersih(request('alasan')).']';

            $penilaian->update([
                'total_skor' => $skor,
                'grade' => Penilaian::gradeDariSkor($skor),
                'di_override_admin' => true,
                'komentar' => $catatan === '' ? $tambahan : $catatan.' '.$tambahan,
            ]);
        });

        $rincian = implode(', ', array_map(
            fn (array $p): string => ($p['detail']->kriteria?->nama ?: 'Kriteria').' '.number_format($p['lama'], 1).'→'.number_format($p['baru'], 1),
            $perubahan,
        ));
        ActivityLog::catat(
            'koreksi_penilaian',
            sprintf('Koreksi nilai %s: %s → %s (%s)', $penilaian->peserta?->name ?? 'peserta', number_format($lama, 1), $penilaian->refresh()->nilai_rata_rata, $rincian),
        );

        return back()->with('success', 'Koreksi penilaian berhasil disimpan.');
    }

    /* ================================================================== */
    /* AKSI: CMS */
    /* ================================================================== */

    public function storeCms(Request $request)
    {
        $jenis = (string) $request->input('jenis', '');

        $rules = match ($jenis) {
            'hero' => [
                'judul' => ['required', 'string', 'max:255'],
                'subjudul' => ['nullable', 'string', 'max:500'],
                'tombol1' => ['nullable', 'string', 'max:60'],
                'link1' => ['nullable', 'string', 'max:255'],
                'tombol2' => ['nullable', 'string', 'max:60'],
                'link2' => ['nullable', 'string', 'max:255'],
            ],
            'tentang' => [
                'kicker' => ['nullable', 'string', 'max:60'],
                'judul' => ['required', 'string', 'max:255'],
                'deskripsi' => ['nullable', 'string', 'max:1000'],
                'kartu' => ['nullable', 'array', 'max:3'],
                'kartu.*.judul' => ['nullable', 'string', 'max:255'],
                'kartu.*.deskripsi' => ['nullable', 'string', 'max:500'],
                'kartu.*.link_teks' => ['nullable', 'string', 'max:60'],
                'kartu.*.link' => ['nullable', 'string', 'max:255'],
            ],
            'alur' => [
                'kicker' => ['nullable', 'string', 'max:60'],
                'judul' => ['required', 'string', 'max:255'],
                'deskripsi' => ['nullable', 'string', 'max:1000'],
                'tahap' => ['nullable', 'array', 'max:4'],
                'tahap.*.judul' => ['nullable', 'string', 'max:255'],
                'tahap.*.deskripsi' => ['nullable', 'string', 'max:500'],
            ],
            'cta' => [
                'eyebrow' => ['nullable', 'string', 'max:60'],
                'judul' => ['required', 'string', 'max:255'],
                'deskripsi' => ['nullable', 'string', 'max:500'],
                'tombol1' => ['nullable', 'string', 'max:60'],
                'link1' => ['nullable', 'string', 'max:255'],
                'tombol2' => ['nullable', 'string', 'max:60'],
                'link2' => ['nullable', 'string', 'max:255'],
                'catatan' => ['nullable', 'string', 'max:255'],
            ],
            'footer' => [
                'deskripsi' => ['nullable', 'string', 'max:500'],
                'alamat' => ['nullable', 'string', 'max:255'],
                'copyright' => ['nullable', 'string', 'max:120'],
            ],
            'kegiatan' => [
                'id' => ['nullable', 'integer'],
                'judul' => ['required', 'string', 'max:255'],
                'deskripsi' => ['nullable', 'string', 'max:1000'],
                'tanggal' => ['nullable', 'date'],
                'kategori' => ['required', 'string', 'max:60'],
                'cover' => ['nullable', 'image', 'max:4096'],
                'status' => ['required', 'in:publish,draft'],
            ],
            'dokumentasi' => [
                'id' => ['nullable', 'integer'],
                'judul' => ['required', 'string', 'max:255'],
                'kategori' => ['nullable', 'string', 'max:60'],
                'tanggal' => ['nullable', 'date'],
                'foto' => ['required', 'array', 'min:1'],
                'foto.*' => ['image', 'max:4096'],
            ],
            'pengumuman' => [
                'id' => ['nullable', 'integer'],
                'judul' => ['required', 'string', 'max:255'],
                'deskripsi' => ['required', 'string', 'max:200'],
                'tanggal_mulai' => ['nullable', 'date'],
                'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
                'status' => ['required', 'in:aktif,nonaktif'],
            ],
            default => [],
        };

        if ($rules === []) {
            return back()->with('error', 'Jenis konten tidak dikenali.');
        }

        $request->validate($rules);

        $label = match ($jenis) {
            'hero' => 'Hero landing page',
            'tentang' => 'Section Tentang',
            'alur' => 'Section Alur magang',
            'kegiatan' => 'Kegiatan',
            'dokumentasi' => 'Foto dokumentasi',
            'pengumuman' => 'Teks berjalan',
            'cta' => 'Section CTA',
            'footer' => 'Footer',
            default => 'Konten',
        };

        $hasil = DB::transaction(fn () => match ($jenis) {
            'hero' => $this->simpanHero($request),
            'tentang' => $this->simpanSatuBaris($request, 'tentang'),
            'alur' => $this->simpanSatuBaris($request, 'alur'),
            'kegiatan' => $this->simpanKegiatan($request),
            'dokumentasi' => $this->simpanDokumentasi($request),
            'pengumuman' => $this->simpanPengumuman($request),
            'cta' => $this->simpanSatuBaris($request, 'cta'),
            'footer' => $this->simpanSatuBaris($request, 'footer'),
        });

        ActivityLog::catat(
            $hasil['baru'] ? 'tambah_cms' : 'ubah_cms',
            ($hasil['baru'] ? 'Menambah ' : 'Memperbarui ').strtolower($label).': '.$hasil['judul'],
        );

        return back()->with('success', $label.' berhasil disimpan!');
    }

    public function destroyCms(Request $request)
    {
        $request->validate([
            'jenis' => ['required', 'string', 'max:40'],
            'id' => ['required', 'integer'],
        ]);

        $konten = CmsKonten::where('jenis', $request->input('jenis'))
            ->find($request->integer('id'));
        abort_if($konten === null, 404, 'Konten tidak ditemukan.');

        $judul = $konten->judul;
        $this->hapusBerkas($konten->gambar_path);
        $this->hapusBerkas($konten->file_path);
        $konten->delete();

        ActivityLog::catat('hapus_cms', "Menghapus konten {$request->input('jenis')}: {$judul}");

        return redirect()->route('admin.cms')->with('success', 'Item berhasil dihapus.');
    }

    /* ================================================================== */
    /* AKSI: FITUR PENDUKUNG & PENGATURAN */
    /* ================================================================== */

    /**
     * Tambah bidang baru atau ubah nama bidang aktif. Perubahan nama langsung
     * diterapkan (cascade) ke penempatan peserta (data_magang.bidang) dan unit
     * kerja penilai (data_diri.unit_kerja/instansi) yang memakai nama lama.
     */
    public function simpanBidang(Request $request)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:tambah,ubah'],
            'lama' => ['nullable', 'string', 'max:120'],
            'nama' => ['required', 'string', 'max:120'],
        ], [], ['nama' => 'Nama bidang']);

        $nama = trim((string) $data['nama']);
        $daftar = DataMagang::daftarBidang();
        $sudahAda = fn (string $n): bool => in_array(mb_strtolower($n), array_map(mb_strtolower(...), $daftar), true);

        if ($data['mode'] === 'tambah') {
            if ($sudahAda($nama)) {
                return back()->with('error', 'Bidang "'.$nama.'" sudah ada dalam daftar.');
            }

            $daftar[] = $nama;
            Pengaturan::simpan(DataMagang::KUNCI_BIDANG, $daftar, 'umum', 'Daftar bidang penempatan');
            ActivityLog::catat('tambah_bidang', 'Menambahkan bidang penempatan: '.$nama);

            return back()->with('success', 'Bidang "'.$nama.'" berhasil ditambahkan.');
        }

        $lama = trim((string) ($data['lama'] ?? ''));
        if (! in_array($lama, $daftar, true)) {
            return back()->with('error', 'Bidang yang akan diubah tidak ditemukan.');
        }
        if (strcasecmp($nama, $lama) !== 0 && $sudahAda($nama)) {
            return back()->with('error', 'Bidang "'.$nama.'" sudah ada dalam daftar.');
        }

        $daftar = array_map(fn (string $b): string => $b === $lama ? $nama : $b, $daftar);
        Pengaturan::simpan(DataMagang::KUNCI_BIDANG, $daftar, 'umum', 'Daftar bidang penempatan');

        $unitLama = 'Bidang '.$lama;
        $unitBaru = 'Bidang '.$nama;
        DataMagang::where('bidang', $lama)->update(['bidang' => $nama]);
        DataDiri::where('unit_kerja', $unitLama)->update(['unit_kerja' => $unitBaru]);
        DataDiri::where('instansi', $unitLama)->update(['instansi' => $unitBaru]);

        ActivityLog::catat('ubah_bidang', 'Mengubah nama bidang "'.$lama.'" menjadi "'.$nama.'"');

        return back()->with('success', 'Nama bidang berhasil diubah menjadi "'.$nama.'". Seluruh data terkait ikut diperbarui.');
    }

    /** Rekap bidang aktif: nama + jumlah peserta yang menempati bidang itu. */
    private function dataBidang(): array
    {
        $hitung = DataMagang::query()
            ->selectRaw('bidang, count(*) as total')
            ->groupBy('bidang')
            ->pluck('total', 'bidang');

        return array_map(
            fn (string $nama): array => [
                'nama' => $nama,
                'unit' => 'Bidang '.$nama,
                'jumlah_peserta' => (int) ($hitung[$nama] ?? 0),
            ],
            DataMagang::daftarBidang(),
        );
    }

    public function storeFeature(Request $request)
    {
        Akses::pastikanBoleh(Akses::SISTEM_PENGATURAN);
        $jenis = (string) $request->input('jenis', 'umum');

        $rules = match ($jenis) {
            'role' => [
                'id' => ['nullable', 'string', 'max:20'],
                'nama' => ['required', 'string', 'max:100'],
                'slug' => ['nullable', 'string', 'max:100'],
                'deskripsi' => ['nullable', 'string', 'max:255'],
            ],
            'permission' => ['permission' => ['nullable', 'array']],
            'keamanan' => ['keamanan' => ['nullable', 'array'], 'session_timeout' => ['required', Rule::in(array_keys(self::TIMEOUT))]],
            default => [
                'nama_sistem' => ['required', 'string', 'max:255'],
                'email_admin' => ['required', 'email', 'max:255'],
                'min_skor' => ['required', 'integer', 'min:0', 'max:100'],
                'min_kehadiran' => ['required', 'integer', 'min:0', 'max:100'],
                'maks_peserta_per_pembimbing' => ['required', 'integer', 'min:1', 'max:100'],
            ],
        };

        $request->validate($rules, [], [
            'min_skor' => 'Skor minimum',
            'min_kehadiran' => 'Kehadiran minimum',
            'maks_peserta_per_pembimbing' => 'Maks. peserta per pembimbing',
            'session_timeout' => 'Session timeout',
        ]);

        $hasil = match ($jenis) {
            'role' => $this->simpanRole($request),
            'permission' => $this->simpanPermission($request),
            'keamanan' => $this->simpanKeamanan($request),
            default => $this->simpanUmum($request),
        };

        ActivityLog::catat($hasil[0], $hasil[1]);

        return back()->with('success', $hasil[1]);
    }

    public function destroyFeature(Request $request)
    {
        $request->validate([
            'jenis' => ['required', 'string', 'max:40'],
            'id' => ['required', 'integer'],
        ]);

        $jenis = $request->input('jenis');

        if ($jenis === 'periode') {
            return redirect()->route('admin.feature-pendukung')->with('error', 'Manajemen periode batch sudah dihapus; periode tiap peserta mengikuti tanggal magangnya sendiri.');
        }

        return redirect()->route('admin.feature-pendukung')->with('error', 'Jenis data tidak dikenali.');
    }

    public function exportLog(): StreamedResponse
    {
        ActivityLog::catat('export_log', 'Mengunduh log aktivitas sistem (CSV)');

        $baris = [];
        foreach (ActivityLog::with('user')->terbaru()->limit(2000)->get() as $log) {
            $baris[] = [
                $log->created_at?->format('Y-m-d H:i:s') ?? '',
                $log->user_nama,
                ucfirst($log->role ?: 'sistem'),
                self::LABEL_AKSI[$log->aksi] ?? strtoupper($log->aksi),
                $log->aksi,
                $log->deskripsi ?: '',
                $log->ip ?: '',
            ];
        }

        array_unshift($baris, ['Waktu', 'User', 'Role', 'Label Aksi', 'Aksi (mentah)', 'Deskripsi', 'IP']);

        return $this->unduhCsv('log-aktivitas-'.now()->format('Ymd-His').'.csv', $baris);
    }

    /**
     * Simpan satu key pengaturan secara generik (dipakai bila ada form tambahan).
     */
    public function storePengaturan(Request $request)
    {
        Akses::pastikanBoleh(Akses::SISTEM_PENGATURAN);
        $data = $request->validate([
            'key' => ['required', 'string', 'max:100', 'alpha_dash'],
            'value' => ['nullable'],
            'grup' => ['nullable', 'string', 'max:50'],
            'label' => ['nullable', 'string', 'max:255'],
        ]);

        Pengaturan::simpan(
            $data['key'],
            $data['value'] ?? null,
            $data['grup'] ?? 'umum',
            $data['label'] ?? null,
        );

        ActivityLog::catat('ubah_pengaturan', "Memperbarui pengaturan {$data['key']}");

        return back()->with('success', "Pengaturan {$data['key']} berhasil disimpan.");
    }

    /* ================================================================== */
    /* HELPER: REKAP PESERTA */
    /* ================================================================== */

    /**
     * Rekap seluruh peserta (identitas + kehadiran + skor) dengan query
     * terbatch: 1 query data_magang, 1 penilaian, 1 absensi.
     * Hasil di-cache per-request karena dipakai banyak halaman/aksi.
     */
    private function rekapPeserta(): array
    {
        if ($this->rekapCache !== null) {
            return $this->rekapCache;
        }

        $magangList = DataMagang::with(['user.dataDiri', 'pembimbing', 'penguji', 'institusiRel', 'periodeRel'])
            ->whereHas('user', fn ($q) => $q->where('role', User::ROLE_PESERTA))
            ->orderBy('id_kode')
            ->get();

        $userIds = $magangList->pluck('user_id')->filter()->values()->all();
        if ($userIds === []) {
            return $this->rekapCache = [];
        }

        $penilaian = Penilaian::whereIn('peserta_id', $userIds)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->groupBy('peserta_id');
        $penilaian->map(fn (Collection $daftar) => $daftar->last())->load('detail');

        $absensi = Absensi::whereIn('user_id', $userIds)
            ->get(['user_id', 'tanggal', 'status'])
            ->groupBy('user_id');

        $hasil = [];
        foreach ($magangList as $i => $m) {
            $user = $m->user;
            if ($user === null) {
                continue;
            }

            $periode = $m->periodeEfektif();
            $totalHari = $periode !== null ? Kinerja::hariKerja($periode) : 0;
            $mulai = $periode?->tanggal_mulai;
            $selesai = $periode !== null ? Kinerja::batas($periode) : null;

            $ringkas = ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0, 'cuti' => 0, 'alpha' => 0, 'menunggu' => 0];
            foreach (($absensi[$user->id] ?? collect()) as $a) {
                $tanggal = $a->tanggal instanceof Carbon ? $a->tanggal : Carbon::parse($a->tanggal);
                if ($mulai !== null && $selesai !== null && ! $tanggal->betweenIncluded($mulai, $selesai)) {
                    continue;
                }
                $kunci = array_key_exists($a->status, $ringkas) ? $a->status : 'menunggu';
                $ringkas[$kunci]++;
            }

            $hadirHari = $ringkas['hadir'] + $ringkas['terlambat'];
            $ringkas['alpha'] = max(0, $totalHari - $hadirHari - $ringkas['izin'] - $ringkas['sakit'] - $ringkas['cuti']);
            $persen = $totalHari > 0 ? (int) round($hadirHari / $totalHari * 100) : 0;

            $daftarNilai = $penilaian[$user->id] ?? collect();
            $terakhir = $daftarNilai->last();
            $skor = (float) ($terakhir->total_skor ?? 0);

            $institusi = $m->institusiRel;
            $kodeInstitusi = $institusi?->kode ?: ($m->institusi_singkat ?: '-');

            $hasil[] = [
                'id' => $m->id_kode ?: ('MKD-'.$user->id),
                'uid' => $user->id,
                'nama' => $user->name,
                'nim' => $m->nis_nim,
                'email' => $user->email,
                'hp' => $user->dataDiri?->no_hp ?: '-',
                'institusi' => $institusi?->nama ?: $m->institusi,
                'institusi_key' => $kodeInstitusi,
                'bidang' => (string) $m->bidang,
                'prodi' => $m->prodi,
                'pembimbing' => $m->pembimbing?->name ?: 'Belum ditugaskan',
                'penguji' => $m->penguji?->name ?: 'Belum ditugaskan',
                'pembimbing_key' => $m->pembimbing_id !== null ? $this->kodePembimbing($m->pembimbing_id) : '',
                'periode' => $periode?->nama ?: $m->periode,
                'rentang' => $periode !== null ? $periode->rentang : '-',
                'periode_key' => $periode?->kode ?: '-',
                'status' => $user->status,
                'initial' => $user->inisial,
                'gradient' => $this->gradientUntuk($i, $user->status),
                'hadir' => $persen,
                'skor' => $skor,
                'penilaian' => $terakhir !== null ? $terakhir->nilai_rata_rata : '0.0',
                'hadir_hari' => $hadirHari,
                'terlambat' => $ringkas['terlambat'],
                'izin_hari' => $ringkas['izin'] + $ringkas['sakit'] + $ringkas['cuti'],
                'alpha' => $ringkas['alpha'],
                'jumlah_penilaian' => $daftarNilai->count(),
                'form' => [
                    'id' => $m->id_kode ?: '',
                    'nama' => $user->nama_lengkap,
                    'nim' => $m->nis_nim,
                    'email' => $user->email,
                    'hp' => $user->dataDiri?->no_hp ?? '',
                    'nik' => $user->dataDiri?->nik ?? '',
                    'tempat_lahir' => ($user->dataDiri?->tempat_lahir === '-' ? '' : $user->dataDiri?->tempat_lahir) ?? '',
                    'tanggal_lahir' => $user->dataDiri?->tanggal_lahir?->format('Y-m-d') ?? '',
                    'jenis_kelamin' => $user->dataDiri?->jenis_kelamin ?? 'L',
                    'alamat' => ($user->dataDiri?->alamat === '-' ? '' : $user->dataDiri?->alamat) ?? '',
                    'institusi' => $institusi?->nama ?: (string) $m->institusi,
                    'prodi' => $m->prodi,
                    'pembimbing' => $m->pembimbing_id !== null ? $this->kodePembimbing($m->pembimbing_id) : '',
                    'penempatan' => (string) $m->penempatan,
                    'bidang' => (string) $m->bidang,
                    'mulai' => $periode?->tanggal_mulai?->format('Y-m-d') ?? '',
                    'selesai' => $periode?->tanggal_selesai?->format('Y-m-d') ?? '',
                ],
            ];
        }

        return $this->rekapCache = $hasil;
    }

    /* ================================================================== */
    /* HELPER: DASHBOARD */
    /* ================================================================== */

    /**
     * Format baris log aktivitas untuk daftar (dashboard & fitur pendukung).
     *
     * @param  Collection<int, ActivityLog>  $logs
     * @return list<array{waktu: string, user: string, role: string, aksi: string, aksi_class: string, deskripsi: string, ip: string}>
     */
    private function barisLog($logs): array
    {
        $hasil = [];
        foreach ($logs as $log) {
            $label = self::LABEL_AKSI[$log->aksi] ?? 'SYSTEM';
            $hasil[] = [
                'waktu' => $log->waktu,
                'user' => $log->user_nama,
                'role' => ucfirst($log->role ?: 'sistem'),
                'aksi' => $label,
                'aksi_class' => self::KELAS_AKSI[$label] ?? self::KELAS_AKSI['SYSTEM'],
                'deskripsi' => $log->deskripsi ?: '-',
                'ip' => $log->ip ?: '-',
            ];
        }

        return $hasil;
    }

    /**
     * Konfigurasi bar chart aktivitas login harian (14 hari terakhir).
     *
     * @param  list<string>  $labels
     * @param  list<int>  $data
     */
    private function loginTrendConfig(array $labels, array $data): array
    {
        $ticks = ['color' => '#94a3b8', 'font' => ['size' => 11]];

        return [
            'type' => 'bar',
            'data' => [
                'labels' => $labels,
                'datasets' => [[
                    'label' => 'Login',
                    'data' => $data,
                    'backgroundColor' => 'rgba(0, 85, 255, 0.55)',
                    'hoverBackgroundColor' => '#0093DD',
                    'borderRadius' => 6,
                    'borderSkipped' => false,
                    'maxBarThickness' => 26,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['display' => false]],
                'scales' => [
                    'x' => ['ticks' => $ticks, 'grid' => ['display' => false]],
                    'y' => ['beginAtZero' => true, 'ticks' => ['color' => '#94a3b8', 'font' => ['size' => 11], 'precision' => 0], 'grid' => ['color' => 'rgba(255,255,255,0.05)']],
                ],
            ],
        ];
    }

    /**
     * Doughnut distribusi akun per role; role di luar bawaan masuk "Lainnya".
     *
     * @param  \Illuminate\Support\Collection<array-key, int>  $perRole
     */
    private function roleChartConfig($perRole): array
    {
        $palet = ['admin' => '#f59e0b', 'pembimbing' => '#0093DD', 'penguji' => '#8b5cf6', 'peserta' => '#10b981'];

        $labels = [];
        $data = [];
        $warna = [];
        foreach (self::ROLE_DEFAULT as $slug => $r) {
            $labels[] = $r['nama'];
            $data[] = (int) ($perRole[$slug] ?? 0);
            $warna[] = $palet[$slug] ?? '#a78bfa';
        }

        $lain = (int) $perRole->except(array_keys(self::ROLE_DEFAULT))->sum();
        if ($lain > 0) {
            $labels[] = 'Lainnya';
            $data[] = $lain;
            $warna[] = '#a78bfa';
        }

        if (array_sum($data) === 0) {
            $labels = ['Belum ada akun'];
            $data = [1];
            $warna = ['#475569'];
        }

        return [
            'type' => 'doughnut',
            'data' => [
                'labels' => $labels,
                'datasets' => [[
                    'data' => $data,
                    'backgroundColor' => $warna,
                    'borderWidth' => 0,
                    'hoverOffset' => 6,
                ]],
            ],
            'options' => [
                'responsive' => true,
                'maintainAspectRatio' => false,
                'plugins' => ['legend' => ['position' => 'bottom', 'labels' => ['color' => '#94a3b8', 'font' => ['size' => 11], 'padding' => 14]]],
                'cutout' => '58%',
            ],
        ];
    }

    /** Ringkasan statis kondisi platform untuk kartu "Info Platform". */
    private function infoSistem(): array
    {
        $driver = (string) config('database.connections.'.config('database.default', '').'.driver');
        $namaDb = match ($driver) {
            'pgsql' => 'PostgreSQL',
            'mysql', 'mariadb' => 'MySQL',
            'sqlite' => 'SQLite',
            default => ucfirst($driver),
        };

        return [
            ['icon' => 'badge-check', 'label' => 'Versi Laravel', 'nilai' => app()->version()],
            ['icon' => 'file-code', 'label' => 'Versi PHP', 'nilai' => PHP_VERSION],
            ['icon' => 'server', 'label' => 'Environment', 'nilai' => (string) config('app.env')],
            ['icon' => 'bug', 'label' => 'Mode Debug', 'nilai' => config('app.debug') ? 'Aktif' : 'Nonaktif'],
            ['icon' => 'database', 'label' => 'Basis Data', 'nilai' => $namaDb],
            ['icon' => 'zap', 'label' => 'Cache Driver', 'nilai' => (string) config('cache.default')],
            ['icon' => 'globe', 'label' => 'Zona Waktu', 'nilai' => (string) config('app.timezone')],
            ['icon' => 'wrench', 'label' => 'Maintenance Mode', 'nilai' => app()->isDownForMaintenance() ? 'Aktif' : 'Nonaktif'],
        ];
    }
    /* ================================================================== */
    /* HELPER: BARIS CMS */
    /* ================================================================== */

    private function dataHero(?CmsKonten $hero): array
    {
        $payload = $hero?->payload ?? [];

        return [
            'id' => (string) ($hero?->id ?? ''),
            'badge' => $payload['badge'] ?? $hero?->judul ?? 'Program MagangYuk 2026',
            'judul' => $payload['judul'] ?? $hero?->judul ?? 'MagangYuk',
            'subjudul' => $payload['subjudul'] ?? 'Program magang bersertifikat untuk mahasiswa seluruh Indonesia.',
            'tombol1' => $payload['tombol1'] ?? 'Masuk ke ruang magang',
            'link1' => $payload['link1'] ?? '/login',
            'tombol2' => $payload['tombol2'] ?? 'Jelajahi kegiatan',
            'link2' => $payload['link2'] ?? '#kegiatan',
        ];
    }

    /** Data section "Tentang" (satu baris): heading + tiga kartu peran. */
    private function dataTentang(?CmsKonten $t): array
    {
        $payload = $t?->payload ?? [];
        $kartu = collect($payload['kartu'] ?? [])->pad(3, [])->take(3);

        return [
            'id' => (string) ($t?->id ?? ''),
            'kicker' => $payload['kicker'] ?? 'Tentang program',
            'judul' => $payload['judul'] ?? $t?->judul ?? 'Satu ruang. Tiga peran. Banyak cerita.',
            'deskripsi' => $payload['deskripsi'] ?? 'Magang bukan hanya tentang menyelesaikan tugas. Ini ruang untuk mengenal dunia kerja, berkolaborasi, dan melihat kontribusimu tumbuh dari hari ke hari.',
            'kartu' => $kartu->map(fn (array $k, int $i): array => [
                'judul' => $k['judul'] ?? self::TENTANG_BAWAAN[$i]['judul'],
                'deskripsi' => $k['deskripsi'] ?? self::TENTANG_BAWAAN[$i]['deskripsi'],
                'link_teks' => $k['link_teks'] ?? self::TENTANG_BAWAAN[$i]['link_teks'],
                'link' => $k['link'] ?? self::TENTANG_BAWAAN[$i]['link'],
            ])->all(),
        ];
    }

    /** Data section "Alur" (satu baris): heading + empat tahap. */
    private function dataAlur(?CmsKonten $a): array
    {
        $payload = $a?->payload ?? [];
        $tahap = collect($payload['tahap'] ?? [])->pad(4, [])->take(4);

        return [
            'id' => (string) ($a?->id ?? ''),
            'kicker' => $payload['kicker'] ?? 'Alur magang',
            'judul' => $payload['judul'] ?? $a?->judul ?? 'Satu alur. Empat tahap berarti.',
            'deskripsi' => $payload['deskripsi'] ?? 'Dari pembekalan sampai sertifikat, setiap langkah punya ruangnya. Kartu-kartu ini bergerak mengikuti perjalananmu.',
            'tahap' => $tahap->map(fn (array $k, int $i): array => [
                'judul' => $k['judul'] ?? self::ALUR_BAWAAN[$i]['judul'],
                'deskripsi' => $k['deskripsi'] ?? self::ALUR_BAWAAN[$i]['deskripsi'],
            ])->all(),
        ];
    }

    /** Data section CTA (satu baris). */
    private function dataCta(?CmsKonten $c): array
    {
        $payload = $c?->payload ?? [];

        return [
            'id' => (string) ($c?->id ?? ''),
            'eyebrow' => $payload['eyebrow'] ?? 'Mulai perjalananmu',
            'judul' => $payload['judul'] ?? $c?->judul ?? 'Siap tumbuh dan berkontribusi?',
            'deskripsi' => $payload['deskripsi'] ?? 'MagangYuk adalah ruang untuk belajar, mencoba hal baru, dan menemukan peranmu di dunia kerja. Kenali programnya dan mulai langkahmu di sini.',
            'tombol1' => $payload['tombol1'] ?? 'Masuk ke ruang magang',
            'link1' => $payload['link1'] ?? '/login',
            'tombol2' => $payload['tombol2'] ?? 'Kenali program',
            'link2' => $payload['link2'] ?? '#tentang',
            'catatan' => $payload['catatan'] ?? 'Satu ruang untuk peserta, pembimbing, dan admin.',
        ];
    }

    /** Data footer (satu baris). */
    private function dataFooter(?CmsKonten $f): array
    {
        $payload = $f?->payload ?? [];

        return [
            'id' => (string) ($f?->id ?? ''),
            'deskripsi' => $payload['deskripsi'] ?? 'Ruang informasi dan dokumentasi perjalanan MagangYuk 2026. Belajar hari ini, berkontribusi untuk esok.',
            'alamat' => $payload['alamat'] ?? 'Jl. HM. Said No.27, Gaharu, Medan Timur, Sumatera Utara',
            'copyright' => $payload['copyright'] ?? '© '.now()->year.' MagangYuk',
        ];
    }

    /** Baris tab Kegiatan: judul, deskripsi, tanggal, kategori, cover, status, pin. */
    private function barisKegiatan($koleksi): array
    {
        $hasil = [];
        foreach ($koleksi->values() as $c) {
            $payload = $c->payload;
            $kategori = $payload['kategori'] ?? ($c->kategori ?: 'Semua');
            $status = in_array($c->status, ['publish', 'aktif'], true) ? 'publish' : 'draft';
            $tanggal = $payload['tanggal'] ?? $c->published_at?->format('Y-m-d');

            $hasil[] = [
                'id' => (string) $c->id,
                'judul' => $c->judul,
                'slug' => '/'.ltrim((string) ($c->slug ?: Str::slug($c->judul)), '/'),
                'deskripsi' => $payload['deskripsi'] ?? Str::limit(Sanitizer::teks($c->isi), 120),
                'tanggal' => $tanggal !== null ? Carbon::parse($tanggal)->translatedFormat('j M Y') : '-',
                'kategori' => $kategori,
                'kategori_class' => self::KELAS_KATEGORI[Str::lower($kategori)] ?? 'kat-semua',
                'cover' => $this->urlBerkas($c->gambar_path),
                'status' => $status,
                'pin' => (bool) ($payload['pin'] ?? ($c->urutan === 0)),
                'urutan' => (int) $c->urutan,
                'form' => [
                    'id' => (string) $c->id,
                    'judul' => $c->judul,
                    'deskripsi' => $payload['deskripsi'] ?? (string) ($c->isi ?? ''),
                    'tanggal' => (string) ($tanggal ?? ''),
                    'kategori' => $kategori,
                    'status' => $status,
                    'pin' => (bool) ($payload['pin'] ?? ($c->urutan === 0)) ? '1' : '',
                ],
            ];
        }

        return $hasil;
    }

    /** Baris tab Dokumentasi: satu baris per foto (simpanDokumentasi membuat satu record per berkas). */
    private function barisDokumentasi($koleksi): array
    {
        $hasil = [];
        foreach ($koleksi->values() as $c) {
            $payload = $c->payload;
            $kategori = $c->kategori ?: 'Umum';
            $tanggal = $payload['tanggal'] ?? $c->published_at?->format('Y-m-d');

            $hasil[] = [
                'id' => (string) $c->id,
                'judul' => $c->judul,
                'kategori' => $kategori,
                'kategori_class' => self::KELAS_KATEGORI[Str::lower($kategori)] ?? 'kat-tim',
                'foto' => $this->urlBerkas($c->gambar_path),
                'tanggal' => $tanggal !== null ? Carbon::parse($tanggal)->translatedFormat('j M Y') : '-',
                'status' => $c->status === 'aktif' ? 'publish' : 'draft',
                // Dokumentasi tidak punya jalur edit (tiap unggahan = record baru),
                // jadi hanya id yang diperlukan untuk konfirmasi hapus.
                'form' => ['id' => (string) $c->id],
            ];
        }

        return $hasil;
    }

    private function barisPengumuman($koleksi): array
    {
        $hasil = [];
        foreach ($koleksi->values() as $c) {
            $payload = $c->payload;

            $mulai = $payload['tanggal_mulai'] ?? null;
            $selesai = $payload['tanggal_selesai'] ?? null;
            $tanggal = '-';
            if ($mulai !== null) {
                $tanggal = $selesai !== null && $selesai !== $mulai
                    ? Carbon::parse($mulai)->translatedFormat('j').'–'.Carbon::parse($selesai)->translatedFormat('j M Y')
                    : Carbon::parse($mulai)->translatedFormat('j M Y');
            }

            $hasil[] = [
                'id' => (string) $c->id,
                'judul' => $c->judul,
                'tanggal' => $tanggal,
                'status' => $c->status,
                'deskripsi' => $payload['deskripsi'] ?? (string) $c->isi,
                'form' => [
                    'id' => (string) $c->id,
                    'judul' => $c->judul,
                    'deskripsi' => $payload['deskripsi'] ?? (string) $c->isi,
                    'tanggal_mulai' => (string) ($mulai ?? ''),
                    'tanggal_selesai' => (string) ($selesai ?? ''),
                    'status' => $c->status,
                ],
            ];
        }

        return $hasil;
    }

    /* ================================================================== */
    /* HELPER: LOOKUP & FORMAT */
    /* ================================================================== */

    /** Kode tampilan pembimbing diturunkan dari id user (tidak disimpan di DB). */
    private function kodePembimbing(int $userId): string
    {
        return sprintf('PMB-%03d', $userId);
    }

    private function kodePenguji(int $userId): string
    {
        return sprintf('PGJ-%03d', $userId);
    }

    /** Terjemahkan "PMB-001"/"PGJ-001" (atau potongan nama) kembali ke model User. */
    private function cariPembimbing(mixed $kode): ?User
    {
        $kode = trim((string) $kode);
        if ($kode === '') {
            return null;
        }

        if (preg_match('/^PMB-0*(\d+)$/i', $kode, $cocok)) {
            return User::where('role', User::ROLE_PEMBIMBING)->find((int) $cocok[1]);
        }

        if (ctype_digit($kode)) {
            return User::where('role', User::ROLE_PEMBIMBING)->find((int) $kode);
        }

        return User::where('role', User::ROLE_PEMBIMBING)
            ->whereRaw('LOWER(nama_lengkap) LIKE ?', ['%'.Str::lower($kode).'%'])
            ->orderBy('nama_lengkap')
            ->first();
    }

    /** Sama seperti cariPembimbing, tetapi menerima kode pembimbing maupun penguji. */
    private function cariPenilai(mixed $kode): ?User
    {
        $kode = trim((string) $kode);
        if ($kode === '') {
            return null;
        }

        if (preg_match('/^PGJ-0*(\d+)$/i', $kode, $cocok)) {
            return User::where('role', User::ROLE_PENGUJI)->find((int) $cocok[1]);
        }

        return $this->cariPembimbing($kode);
    }

    /** Terjemahkan "PGJ-001" (atau potongan nama) ke user berrole penguji. */
    private function cariPenguji(mixed $kode): ?User
    {
        $kode = trim((string) $kode);
        if ($kode === '') {
            return null;
        }

        if (preg_match('/^PGJ-0*(\d+)$/i', $kode, $cocok)) {
            return User::where('role', User::ROLE_PENGUJI)->find((int) $cocok[1]);
        }

        if (ctype_digit($kode)) {
            return User::where('role', User::ROLE_PENGUJI)->find((int) $kode);
        }

        return User::where('role', User::ROLE_PENGUJI)
            ->whereRaw('LOWER(nama_lengkap) LIKE ?', ['%'.Str::lower($kode).'%'])
            ->orderBy('nama_lengkap')
            ->first();
    }

    /** Terima kode ("USU"), singkatan, atau nama institusi. */
    private function cariInstitusi(mixed $kodeAtauNama): ?Institusi
    {
        $nilai = trim((string) $kodeAtauNama);
        if ($nilai === '') {
            return null;
        }

        return Institusi::where('kode', $nilai)
            ->orWhere('singkat', $nilai)
            ->orWhere('nama', $nilai)
            ->orWhereRaw('LOWER(nama) LIKE ?', ['%'.Str::lower($nilai).'%'])
            ->orderByRaw('CASE WHEN kode = ? THEN 0 WHEN singkat = ? THEN 1 ELSE 2 END', [$nilai, $nilai])
            ->first();
    }

    /** "Budi Santoso, S.Kom" -> "Budi Santoso" (gelar dibuang utk tabel sempit). */
    private function namaPendek(?string $nama): string
    {
        $nama = trim((string) $nama);

        return $nama === '' ? '-' : trim(Str::before($nama, ','));
    }

    private function gradientUntuk(int $i, ?string $status): string
    {
        return $status === 'nonaktif'
            ? self::GRADIENT_NONAKTIF
            : self::GRADIENT[$i % count(self::GRADIENT)];
    }

    /** Buang markup apa pun dari teks kiriman pengguna. */
    private function teksBersih(mixed $nilai): string
    {
        return Sanitizer::teks(is_scalar($nilai) ? (string) $nilai : null);
    }

    /* ================================================================== */
    /* HELPER: BEBAN PEMBIMBING & NORMALISASI */
    /* ================================================================== */

    private function labelBeban(int $jumlah, int $maks): string
    {
        if ($jumlah === 0) {
            return 'Rendah';
        }

        $maks = max(1, $maks);

        return match (true) {
            $jumlah >= $maks => 'Tinggi',
            $jumlah >= (int) ceil($maks * 0.6) => 'Sedang',
            default => 'Rendah',
        };
    }

    private function kunciBeban(int $jumlah, int $maks): string
    {
        return Str::lower($this->labelBeban($jumlah, $maks));
    }

    /** Ringkasan 3 peserta bimbingan utk kartu pembimbing. */
    private function bimbinganSingkat(Collection $magangCollection, array $nilaiPeserta): array
    {
        $hasil = [];
        foreach ($magangCollection->take(3) as $magang) {
            $hasil[] = [
                'initial' => $magang->user?->inisial ?: '??',
                'nama' => $magang->user?->name ?: '-',
                'skor' => $nilaiPeserta[$magang->user_id] ?? '0.0',
            ];
        }

        return $hasil;
    }

    private function normalisasiHp(mixed $hp): string
    {
        return preg_replace('/\D+/', '', (string) $hp) ?? '';
    }

    /** NIK wajib terisi (kolom NOT NULL) — dibuat deterministik dari id user. */
    private function normalisasiNik(mixed $nik, int $userId): string
    {
        $bersih = preg_replace('/\D+/', '', (string) $nik) ?? '';

        return $bersih !== ''
            ? Str::limit($bersih, 20, '')
            : '1271'.str_pad((string) $userId, 12, '0', STR_PAD_LEFT);
    }

    /* ================================================================== */
    /* HELPER: GENERATOR KODE & PENJAGA KAPASITAS */
    /* ================================================================== */

    private function kodePesertaBaru(): string
    {
        $tahun = (int) now()->format('Y');
        $prefix = "MKD-{$tahun}-";
        $maks = 0;

        foreach (DataMagang::where('id_kode', 'like', $prefix.'%')->pluck('id_kode') as $kode) {
            $maks = max($maks, (int) substr((string) $kode, strlen($prefix)));
        }

        return sprintf('MKD-%d-%04d', $tahun, $maks + 1);
    }

    private function kodeKriteriaBaru(): string
    {
        $maks = 0;

        foreach (KriteriaPenilaian::pluck('kode') as $kode) {
            if (preg_match('/^KRT-0*(\d+)$/i', (string) $kode, $cocok)) {
                $maks = max($maks, (int) $cocok[1]);
            }
        }

        return sprintf('KRT-%d', $maks + 1);
    }

    /**
     * Tolak penugasan bila pembimbing sudah penuh. Dilempar sebagai
     * ValidationException agar kembali ke form dengan pesan, bukan halaman error.
     */
    private function pastikanKapasitas(?User $pembimbing, ?int $kecualikanPesertaUserId = null): void
    {
        if ($pembimbing === null) {
            return;
        }

        $maks = max(1, (int) Pengaturan::ambil('maks_peserta_per_pembimbing', 8));

        $jumlah = DataMagang::where('pembimbing_id', $pembimbing->id)
            ->when($kecualikanPesertaUserId !== null, fn ($q) => $q->where('user_id', '!=', $kecualikanPesertaUserId))
            ->count();

        if ($jumlah < $maks) {
            return;
        }

        throw ValidationException::withMessages([
            'pembimbing' => "Beban {$pembimbing->name} sudah {$jumlah}/{$maks} peserta. Pindahkan sebagian lebih dulu.",
        ]);
    }

    /**
     * Skalakan ulang bobot kriteria aktif agar jumlahnya persis 100%.
     * Selisih pembulatan diserap kriteria dengan bobot terbesar.
     */
    private function normalisasiBobot(): void
    {
        $kriteria = KriteriaPenilaian::where('aktif', true)->orderBy('urutan')->get();
        if ($kriteria->isEmpty()) {
            return;
        }

        $total = (int) $kriteria->sum('bobot');
        if ($total === 100) {
            return;
        }

        $jumlah = $kriteria->count();
        $baru = [];
        foreach ($kriteria as $k) {
            $baru[$k->id] = $total > 0
                ? max(1, (int) round((int) $k->bobot / $total * 100))
                : max(1, (int) floor(100 / $jumlah));
        }

        $selisih = 100 - array_sum($baru);
        if ($selisih !== 0) {
            $terbesar = array_keys($baru, max($baru))[0];
            $baru[$terbesar] = max(1, $baru[$terbesar] + $selisih);
        }

        foreach ($kriteria as $k) {
            if ((int) $k->bobot !== $baru[$k->id]) {
                $k->update(['bobot' => $baru[$k->id]]);
            }
        }
    }

    /* ================================================================== */
    /* HELPER: OPSI DROPDOWN & PAGINASI */
    /* ================================================================== */

    /** kode institusi => nama (dipakai select peserta & filter tabel). */
    private function opsiInstitusi(): array
    {
        return Institusi::orderBy('nama')->pluck('nama', 'kode')->all();
    }

    /** PMB-xxx => nama pembimbing aktif. */
    private function opsiPembimbing(): array
    {
        $hasil = [];
        $pembimbing = User::where('role', User::ROLE_PEMBIMBING)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'status']);

        foreach ($pembimbing as $u) {
            $hasil[$this->kodePembimbing($u->id)] = $u->nama_lengkap.($u->status === 'nonaktif' ? ' (nonaktif)' : '');
        }

        return $hasil;
    }

    /** kode penguji PGJ-xxx => nama (dipakai select penugasan penguji). */
    private function opsiPenguji(): array
    {
        $hasil = [];
        $penguji = User::where('role', User::ROLE_PENGUJI)
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'status']);

        foreach ($penguji as $u) {
            $hasil[$this->kodePenguji($u->id)] = $u->nama_lengkap.($u->status === 'nonaktif' ? ' (nonaktif)' : '');
        }

        return $hasil;
    }

    /** Daftar bidang aktif dari pengaturan (bisa dikelola admin), untuk filter & form. */
    private function opsiBidang(): array
    {
        return DataMagang::daftarBidang();
    }

    /**
     * Penguji (kabid) yang mengampu bidang peserta. Pencocokan memakai
     * `data_diri.unit_kerja` penguji aktif: kata "bidang" dinormalisasi, lalu
     * salah satu teks harus memuat yang lain (mis. "Aplikasi Informatika" ↔
     * "Bidang Aplikasi Informatika").
     */
    private function pengujiUntukBidang(string $bidang): ?User
    {
        $target = $this->normalisasiBidang($bidang);
        if ($target === '') {
            return null;
        }

        return User::where('role', User::ROLE_PENGUJI)
            ->where('status', 'aktif')
            ->with('dataDiri')
            ->get()
            ->first(fn (User $u): bool => $this->cocokBidang(
                $target,
                $this->normalisasiBidang((string) $u->dataDiri?->unit_kerja),
            ));
    }

    private function normalisasiBidang(string $nilai): string
    {
        return trim(Str::replaceFirst('bidang ', '', Str::lower(trim($nilai))));
    }

    private function cocokBidang(string $target, string $unit): bool
    {
        return $unit !== ''
            && ($unit === $target || str_contains($unit, $target) || str_contains($target, $unit));
    }

    /** slug unit kerja => nama unit; dari daftar bidang aktif. */
    private function opsiUnit(): array
    {
        $hasil = [];
        foreach (DataMagang::daftarUnitKerja() as $u) {
            $hasil[Str::slug($u)] = $u;
        }

        return $hasil;
    }

    private function periodeAktif(): ?Periode
    {
        if (! $this->periodeSudahDiambil) {
            $this->periodeCache = Periode::aktif()->orderByDesc('tanggal_mulai')->first()
                ?? Periode::orderByDesc('tanggal_mulai')->first();
            $this->periodeSudahDiambil = true;
        }

        return $this->periodeCache;
    }

    /**
     * Meta pagination untuk daftar "terbaru" yang sudah dibatasi query
     * (mis. 30 penilaian terakhir) — selalu satu halaman, tetap dipakai
     * view untuk ringkasan jumlah baris.
     */
    private function metaDaftarTerakhir(int $ditampilkan, int $total): array
    {
        return [
            'dari' => $total === 0 ? 0 : 1,
            'sampai' => $ditampilkan,
            'total' => $total,
            'halaman_aktif' => 1,
            'jumlah_halaman' => 1,
        ];
    }

    /**
     * Potong baris untuk halaman aktif (dari query string ?…page=) dan
     * kembalikan meta pagination-nya, sehingga tabel bisa dinavigasi
     * antar halaman alih-alih sekadar tampilan statis.
     *
     * @param  array<int, array<string, mixed>>  $baris
     * @param  string  $param  Nama query string halaman, mis. 'page' atau 'pmb_page'.
     * @return array{0: array<int, array<string, mixed>>, 1: array<string, int>} [baris halaman aktif, meta]
     */
    private function halamankan(array $baris, string $param = 'page'): array
    {
        $jumlahHalaman = max(1, (int) ceil(count($baris) / self::PER_HALAMAN));
        $halaman = (int) request()->query($param, 1);
        $halaman = min($jumlahHalaman, max(1, $halaman));
        $offset = ($halaman - 1) * self::PER_HALAMAN;
        $potongan = array_slice($baris, $offset, self::PER_HALAMAN);

        return [$potongan, [
            'dari' => count($baris) === 0 ? 0 : $offset + 1,
            'sampai' => $offset + count($potongan),
            'total' => count($baris),
            'halaman_aktif' => $halaman,
            'jumlah_halaman' => $jumlahHalaman,
        ]];
    }

    /* ================================================================== */
    /* HELPER: PENYIMPAN FITUR PENDUKUNG (return [aksi_log, pesan]) */
    /* ================================================================== */

    /**
     * Role sistem (admin/pembimbing/peserta) adalah enum tetap di users.role,
     * jadi role bawaan hanya bisa diubah deskripsinya; role baru disimpan
     * sebagai pengaturan `role_tambahan`.
     */
    private function simpanRole(Request $request): array
    {
        $nama = trim((string) $request->input('nama'));
        $slug = Str::lower(trim((string) $request->input('slug'))) ?: Str::slug($nama, '-');
        $deskripsi = trim((string) $request->input('deskripsi', ''));
        $id = trim((string) $request->input('id', ''));

        if (array_key_exists($slug, self::ROLE_DEFAULT)) {
            $kustom = Pengaturan::ambil('role_deskripsi', []);
            $kustom = is_array($kustom) ? $kustom : [];
            $kustom[$slug] = $deskripsi !== '' ? $deskripsi : self::ROLE_DEFAULT[$slug]['deskripsi'];
            Pengaturan::simpan('role_deskripsi', $kustom, 'sistem', 'Deskripsi role bawaan');

            return ['ubah_role', "Role {$nama} berhasil diperbarui."];
        }

        $tambahan = Pengaturan::ambil('role_tambahan', []);
        $tambahan = is_array($tambahan) ? array_values($tambahan) : [];

        $baru = true;
        foreach ($tambahan as $k => $r) {
            if (($r['slug'] ?? '') === $slug || (string) ($r['id'] ?? '') === $id) {
                $tambahan[$k] = [
                    'id' => $r['id'] ?? $slug,
                    'nama' => $nama,
                    'slug' => $slug,
                    'deskripsi' => $deskripsi,
                ];
                $baru = false;
                break;
            }
        }

        if ($baru) {
            $tambahan[] = ['id' => $slug, 'nama' => $nama, 'slug' => $slug, 'deskripsi' => $deskripsi];
        }

        Pengaturan::simpan('role_tambahan', $tambahan, 'sistem', 'Role tambahan');

        return [$baru ? 'tambah_role' : 'ubah_role', "Role {$nama} berhasil disimpan."];
    }

    private function simpanPermission(Request $request): array
    {
        $kiriman = $request->input('permission', []);
        $kiriman = is_array($kiriman) ? $kiriman : [];
        $matriks = $this->matriksPermission();

        foreach ($matriks as $gi => &$grup) {
            foreach ($grup['items'] as $ii => &$item) {
                foreach (['admin', 'pembimbing', 'penguji', 'peserta'] as $role) {
                    $item[$role] = (bool) ($kiriman[$gi][$ii][$role] ?? false);
                }
            }
            unset($item);
        }
        unset($grup);

        Pengaturan::simpan('permission_matrix', $matriks, 'sistem', 'Matriks permission');

        return ['ubah_permission', 'Matriks permission berhasil diperbarui.'];
    }

    private function simpanKeamanan(Request $request): array
    {
        $kiriman = $request->input('keamanan', []);
        $kiriman = is_array($kiriman) ? $kiriman : [];

        foreach (self::KEAMANAN_KEY as $key => $meta) {
            Pengaturan::simpan($key, (bool) ($kiriman[$key] ?? false), 'keamanan', $meta['label']);
        }

        $label = (string) $request->input('session_timeout', '1 jam');
        if (! array_key_exists($label, self::TIMEOUT)) {
            $label = '1 jam';
        }

        Pengaturan::simpan('session_timeout', $label, 'keamanan', 'Session timeout');
        Pengaturan::simpan('session_timeout_menit', self::TIMEOUT[$label], 'keamanan', 'Session timeout (menit)');

        return ['ubah_pengaturan', "Pengaturan keamanan disimpan (timeout {$label})."];
    }

    private function simpanUmum(Request $request): array
    {
        Pengaturan::simpan('nama_sistem', trim((string) $request->input('nama_sistem')), 'umum', 'Nama sistem');
        Pengaturan::simpan('email_admin', trim((string) $request->input('email_admin')), 'umum', 'Email admin');
        Pengaturan::simpan('min_skor', (int) $request->input('min_skor'), 'penilaian', 'Skor minimum');
        Pengaturan::simpan('min_kehadiran', (int) $request->input('min_kehadiran'), 'penilaian', 'Kehadiran minimum (%)');
        Pengaturan::simpan('maks_peserta_per_pembimbing', (int) $request->input('maks_peserta_per_pembimbing'), 'pembimbing', 'Maks. peserta per pembimbing');

        return ['ubah_pengaturan', 'Pengaturan umum berhasil disimpan.'];
    }

    /* ================================================================== */
    /* HELPER: PEMBACA ROLE / PERMISSION / PENGATURAN */
    /* ================================================================== */

    private function daftarRole(): array
    {
        $jumlah = User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');
        $matriks = $this->matriksPermission();

        $deskripsiKustom = Pengaturan::ambil('role_deskripsi', []);
        $deskripsiKustom = is_array($deskripsiKustom) ? $deskripsiKustom : [];

        $hasil = [];
        foreach (self::ROLE_DEFAULT as $slug => $r) {
            $deskripsi = $deskripsiKustom[$slug] ?? $r['deskripsi'];
            $hasil[] = [
                'id' => $slug,
                'slug' => $slug,
                'nama' => $r['nama'],
                'initial' => $r['initial'],
                'gradient' => $r['gradient'],
                'pengguna' => (int) ($jumlah[$slug] ?? 0),
                'permissions' => $this->hitungPermission($matriks, $slug),
                'deskripsi' => $deskripsi,
                'bawaan' => true,
                'form' => ['id' => $slug, 'nama' => $r['nama'], 'slug' => $slug, 'deskripsi' => $deskripsi],
            ];
        }

        $tambahan = Pengaturan::ambil('role_tambahan', []);
        foreach (is_array($tambahan) ? $tambahan : [] as $t) {
            $slug = (string) ($t['slug'] ?? '');
            $nama = (string) ($t['nama'] ?? ucfirst($slug));
            $hasil[] = [
                'id' => (string) ($t['id'] ?? $slug),
                'slug' => $slug,
                'nama' => $nama,
                'initial' => Str::upper(Str::substr($nama, 0, 1)) ?: 'R',
                'gradient' => $this->gradientUntuk(count($hasil), 'aktif'),
                'pengguna' => (int) ($jumlah[$slug] ?? 0),
                'permissions' => $this->hitungPermission($matriks, $slug),
                'deskripsi' => (string) ($t['deskripsi'] ?? 'Role kustom'),
                'bawaan' => false,
                'form' => ['id' => (string) ($t['id'] ?? $slug), 'nama' => $nama, 'slug' => $slug, 'deskripsi' => (string) ($t['deskripsi'] ?? '')],
            ];
        }

        return $hasil;
    }

    private function hitungPermission(array $matriks, string $role): int
    {
        $total = 0;
        foreach ($matriks as $grup) {
            foreach ($grup['items'] ?? [] as $item) {
                if (! empty($item[$role])) {
                    $total++;
                }
            }
        }

        return $total;
    }

    private function matriksPermission(): array
    {
        return Akses::matriks();
    }

    /**
     * Bentuk data yang dikonsumsi panel Pengaturan Sistem.
     * `bobot` diturunkan dari kriteria nyata; `keamanan` minimal 2 entri
     * karena view mengindeks $keamanan[0] dan $keamanan[1].
     */
    private function dataPengaturan(): array
    {
        $keamanan = [];
        foreach (self::KEAMANAN_KEY as $key => $meta) {
            $keamanan[] = ['key' => $key, 'label' => $meta['label'], 'deskripsi' => $meta['deskripsi'], 'aktif' => (bool) Pengaturan::ambil($key, false)];
        }

        $timeout = (string) Pengaturan::ambil('session_timeout', '1 jam');
        if (! array_key_exists($timeout, self::TIMEOUT)) {
            $timeout = '1 jam';
        }

        return [
            'keamanan' => $keamanan,
            'nama_sistem' => (string) Pengaturan::ambil('nama_sistem', 'MagangYuk Sumut'),
            'email_admin' => (string) Pengaturan::ambil('email_admin', 'admin@magangyuk.test'),
            'min_skor' => (int) Pengaturan::ambil('min_skor', 75),
            'min_kehadiran' => (int) Pengaturan::ambil('min_kehadiran', 80),
            'maks_peserta_per_pembimbing' => (int) Pengaturan::ambil('maks_peserta_per_pembimbing', 8),
            'session_timeout' => $timeout,
        ];
    }

    /* ================================================================== */
    /* HELPER: PENYIMPAN CMS (return ['baru' => bool, 'judul' => string]) */
    /* ================================================================== */

    /** Ambil baris CMS lama (bila id valid) atau model baru yang belum disimpan. */
    private function cariAtauBaru(string $jenis, mixed $id, string $judul): CmsKonten
    {
        $id = (int) trim((string) $id);
        $konten = $id > 0 ? CmsKonten::where('jenis', $jenis)->find($id) : null;

        return $konten ?? new CmsKonten([
            'jenis' => $jenis,
            'judul' => $judul,
            'user_id' => auth()->id(),
            'published_at' => now(),
        ]);
    }

    private function slugUnik(string $jenis, string $judul, ?int $kecualikanId = null): string
    {
        $dasar = Str::slug($judul) ?: Str::slug($jenis) ?: 'konten';
        $slug = $dasar;
        $i = 2;

        while (CmsKonten::where('slug', $slug)
            ->when($kecualikanId !== null, fn ($q) => $q->where('id', '!=', $kecualikanId))
            ->exists()
        ) {
            $slug = $dasar.'-'.$i++;
        }

        return $slug;
    }

    private function simpanHero(Request $request): array
    {
        $hero = CmsKonten::where('jenis', 'hero')->orderBy('id')->first()
            ?? new CmsKonten(['jenis' => 'hero', 'urutan' => 0]);
        $baru = ! $hero->exists;

        $judul = trim((string) $request->input('judul'));
        $payload = [
            'badge' => (string) $request->input('badge', ''),
            'judul' => $judul,
            'subjudul' => (string) $request->input('subjudul', ''),
            'tombol1' => (string) $request->input('tombol1', ''),
            'link1' => (string) $request->input('link1', ''),
            'tombol2' => (string) $request->input('tombol2', ''),
            'link2' => (string) $request->input('link2', ''),
        ];

        $hero->fill([
            'judul' => $judul,
            'slug' => $this->slugUnik('hero', $judul, $hero->id),
            'payload' => $payload,
            'status' => 'aktif',
            'user_id' => $hero->user_id ?? auth()->id(),
            'published_at' => $hero->published_at ?? now(),
        ]);

        $hero->save();

        return ['baru' => $baru, 'judul' => $judul];
    }

    /**
     * Section satu-baris (tentang, alur, cta, footer): satu record per jenis,
     * seluruh isi disimpan sebagai payload agar gampang dikembangkan.
     */
    private function simpanSatuBaris(Request $request, string $jenis): array
    {
        $baris = CmsKonten::where('jenis', $jenis)->orderBy('id')->first()
            ?? new CmsKonten(['jenis' => $jenis, 'urutan' => 0]);
        $baru = ! $baris->exists;

        $judul = trim((string) $request->input('judul'));
        $payload = ['judul' => $judul];

        foreach (['kicker', 'deskripsi', 'eyebrow', 'catatan'] as $kolom) {
            if ($request->filled($kolom)) {
                $payload[$kolom] = (string) $request->input($kolom);
            }
        }

        if ($jenis === 'tentang') {
            $payload['kartu'] = collect($request->input('kartu', []))
                ->map(fn ($k): array => [
                    'judul' => (string) ($k['judul'] ?? ''),
                    'deskripsi' => (string) ($k['deskripsi'] ?? ''),
                    'link_teks' => (string) ($k['link_teks'] ?? ''),
                    'link' => (string) ($k['link'] ?? '#'),
                ])
                ->all();
        }

        if ($jenis === 'alur') {
            $payload['tahap'] = collect($request->input('tahap', []))
                ->map(fn ($k): array => [
                    'judul' => (string) ($k['judul'] ?? ''),
                    'deskripsi' => (string) ($k['deskripsi'] ?? ''),
                ])
                ->all();
        }

        if ($jenis === 'cta') {
            foreach (['tombol1', 'link1', 'tombol2', 'link2'] as $kolom) {
                $payload[$kolom] = (string) $request->input($kolom, '');
            }
        }

        if ($jenis === 'footer') {
            foreach (['alamat', 'copyright'] as $kolom) {
                $payload[$kolom] = (string) $request->input($kolom, '');
            }
        }

        $baris->fill([
            'judul' => $judul,
            'slug' => $this->slugUnik($jenis, $judul, $baris->id),
            'payload' => $payload,
            'status' => 'aktif',
            'user_id' => $baris->user_id ?? auth()->id(),
            'published_at' => $baris->published_at ?? now(),
        ]);

        $baris->save();

        return ['baru' => $baru, 'judul' => $judul];
    }

    private function simpanKegiatan(Request $request): array
    {
        $judul = trim((string) $request->input('judul'));
        $konten = $this->cariAtauBaru('kegiatan', $request->input('id'), $judul);
        $baru = ! $konten->exists;

        $deskripsi = $this->teksBersih($request->input('deskripsi'));
        $pin = $request->boolean('pin');

        $konten->fill([
            'judul' => $judul,
            'slug' => $this->slugUnik('kegiatan', $judul, $konten->id),
            'isi' => $deskripsi,
            'kategori' => (string) $request->input('kategori', 'Semua'),
            'status' => $request->input('status') === 'publish' ? 'aktif' : 'nonaktif',
            'urutan' => $pin ? 0 : (int) ($konten->urutan ?: 1),
            'published_at' => $request->input('tanggal') ?: ($konten->published_at ?? now()),
            'user_id' => $konten->user_id ?? auth()->id(),
            'payload' => [
                'deskripsi' => $deskripsi,
                'tanggal' => $request->input('tanggal'),
                'pin' => $pin,
                'status_form' => (string) $request->input('status'),
            ],
        ]);

        if ($request->hasFile('cover')) {
            $this->hapusBerkas($konten->gambar_path);
            $konten->gambar_path = $this->simpanBerkas($request->file('cover'), 'cms/kegiatan');
        }

        $konten->save();

        return ['baru' => $baru, 'judul' => $judul];
    }

    /** Setiap foto yang diunggah jadi satu baris galeri. */
    private function simpanDokumentasi(Request $request): array
    {
        $judul = trim((string) $request->input('judul')) ?: 'Dokumentasi';
        $kategori = (string) $request->input('kategori', 'Umum');
        $tanggal = $request->input('tanggal');

        $jumlah = 0;
        foreach ((array) $request->file('foto', []) as $foto) {
            if ($foto === null) {
                continue;
            }

            CmsKonten::create([
                'jenis' => 'dokumentasi',
                'judul' => $judul,
                'slug' => $this->slugUnik('dokumentasi', $judul),
                'kategori' => $kategori,
                'status' => 'aktif',
                'gambar_path' => $this->simpanBerkas($foto, 'cms/dokumentasi'),
                'published_at' => $tanggal ?: now(),
                'user_id' => auth()->id(),
                'payload' => ['tanggal' => $tanggal, 'nama_file' => $foto->hashName()],
            ]);

            $jumlah++;
        }

        return ['baru' => true, 'judul' => $jumlah > 1 ? "{$judul} ({$jumlah} foto)" : $judul];
    }

    private function simpanPengumuman(Request $request): array
    {
        $judul = trim((string) $request->input('judul'));
        $konten = $this->cariAtauBaru('pengumuman', $request->input('id'), $judul);
        $baru = ! $konten->exists;

        $deskripsi = $this->teksBersih($request->input('deskripsi'));

        $konten->fill([
            'judul' => $judul,
            'slug' => $this->slugUnik('pengumuman', $judul, $konten->id),
            'isi' => $deskripsi,
            'status' => (string) $request->input('status', 'aktif'),
            'user_id' => $konten->user_id ?? auth()->id(),
            'published_at' => $request->input('tanggal_mulai') ?: ($konten->published_at ?? now()),
            'payload' => [
                'deskripsi' => $deskripsi,
                'tanggal_mulai' => $request->input('tanggal_mulai'),
                'tanggal_selesai' => $request->input('tanggal_selesai'),
            ],
        ]);

        $konten->save();

        return ['baru' => $baru, 'judul' => $judul];
    }

    /* ================================================================== */
    /* HELPER: BERKAS */
    /* ================================================================== */

    private function simpanBerkas($file, string $dir): string
    {
        return $file->store($dir, 'public');
    }

    private function urlBerkas(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        return str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            ? $path
            : Storage::url($path);
    }

    private function hapusBerkas(?string $path): void
    {
        if ($path === null || $path === '' || str_starts_with($path, 'http')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    /* ================================================================== */
    /* HELPER: IMPOR PESERTA */
    /* ================================================================== */

    private function bacaCsv(string $path): array
    {
        $handle = @fopen($path, 'r');
        if ($handle === false) {
            return [];
        }

        $baris = [];
        while (($data = fgetcsv($handle, 0, ',')) !== false) {
            if (! is_array($data) || $data === [null]) {
                continue;
            }
            $baris[] = array_map(fn ($v) => is_string($v) ? trim($v) : '', $data);
        }
        fclose($handle);

        if ($baris !== [] && isset($baris[0][0])) {
            // Buang BOM UTF-8 agar header pertama dikenali.
            $baris[0][0] = preg_replace('/^\xEF\xBB\xBF/', '', $baris[0][0]);
        }

        return $baris;
    }

    /**
     * Pembaca XLSX minimal (pembaca ZIP pure-PHP + SimpleXML) — cukup untuk
     * berkas ekspor Excel biasa tanpa perlu library eksternal, termasuk saat
     * ekstensi zip/ZipArchive tidak tersedia di server.
     */
    private function bacaXlsx(string $path): array
    {
        try {
            $entri = $this->bacaEntriZip($path);
            if ($entri === []) {
                return [];
            }

            $shared = [];
            if (isset($entri['xl/sharedStrings.xml'])) {
                $xml = @simplexml_load_string($entri['xl/sharedStrings.xml'], SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
                if ($xml !== false) {
                    foreach ($xml->si as $si) {
                        $shared[] = trim(strip_tags((string) $si->asXML()));
                    }
                }
            }

            $namaSheet = isset($entri['xl/worksheets/sheet1.xml'])
                ? 'xl/worksheets/sheet1.xml'
                : null;
            if ($namaSheet === null) {
                foreach (array_keys($entri) as $nama) {
                    if (preg_match('#^xl/worksheets/sheet[^/]+\.xml$#i', (string) $nama)) {
                        $namaSheet = (string) $nama;
                        break;
                    }
                }
            }

            if ($namaSheet === null) {
                return [];
            }

            $xml = @simplexml_load_string($entri[$namaSheet], SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
            if ($xml === false || ! isset($xml->sheetData)) {
                return [];
            }

            $baris = [];
            foreach ($xml->sheetData->row as $row) {
                $sel = [];
                $kolomTerakhir = -1;

                foreach ($row->c as $c) {
                    $indeks = $this->indeksKolom((string) ($c['r'] ?? ''));
                    for ($k = $kolomTerakhir + 1; $k < $indeks; $k++) {
                        $sel[$k] = '';
                    }
                    $kolomTerakhir = $indeks;

                    $tipe = (string) ($c['t'] ?? '');
                    $nilai = (string) ($c->v ?? '');

                    if ($tipe === 's') {
                        $nilai = $shared[(int) $nilai] ?? '';
                    } elseif ($tipe === 'inlineStr' && isset($c->is)) {
                        $nilai = trim(strip_tags((string) $c->is->asXML()));
                    }

                    $sel[$indeks] = trim($nilai);
                }

                $baris[] = $sel;
            }

            return $baris;
        } catch (\Throwable) {
            // Berkas rusak/terpotong tidak boleh menjatuhkan request.
            return [];
        }
    }

    /**
     * Baca seluruh entri ZIP sebagai [nama => isi] tanpa ekstensi zip PHP.
     * Mendukung metode stored (0) dan deflate (8), termasuk data descriptor.
     *
     * @return array<string, string>
     */
    private function bacaEntriZip(string $path): array
    {
        $isi = @file_get_contents($path);
        if (! is_string($isi) || strlen($isi) < 22) {
            return [];
        }

        $panjang = strlen($isi);
        $batas = max(0, $panjang - 65557);
        $eocd = null;
        for ($pos = $panjang - 22; $pos >= $batas; $pos--) {
            if (substr($isi, $pos, 4) !== "PK\x05\x06") {
                continue;
            }

            $meta = @unpack('vdisk/vcdDisk/ventriDisk/ventriTotal/VcdSize/VcdOffset/vkomentar', substr($isi, $pos + 4, 18));
            if ($meta !== false && $pos + 22 + (int) $meta['komentar'] === $panjang) {
                $eocd = $meta;
                break;
            }
        }

        if ($eocd === null) {
            return [];
        }

        $offset = (int) $eocd['cdOffset'];
        $total = (int) $eocd['entriTotal'];
        $entri = [];

        for ($i = 0; $i < $total; $i++) {
            if ($offset + 46 > $panjang || substr($isi, $offset, 4) !== "PK\x01\x02") {
                break;
            }

            $h = @unpack(
                'vmadeBy/vverNeed/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnameLen/vextraLen/vcommentLen/vdiskStart/vintAttr/VextAttr/VlocalOffset',
                substr($isi, $offset + 4, 42),
            );
            if ($h === false) {
                break;
            }

            $nama = substr($isi, $offset + 46, (int) $h['nameLen']);
            $extra = substr($isi, $offset + 46 + (int) $h['nameLen'], (int) $h['extraLen']);
            $offset += 46 + (int) $h['nameLen'] + (int) $h['extraLen'] + (int) $h['commentLen'];

            $csize = (int) $h['csize'];
            $localOffset = (int) $h['localOffset'];

            // ZIP64: nilai ukuran/offset nyata ada di extra field 0x0001.
            if ($csize === 0xFFFFFFFF || $localOffset === 0xFFFFFFFF) {
                $p = 0;
                while ($p + 4 <= strlen($extra)) {
                    $field = @unpack('vid/vsize', substr($extra, $p, 4));
                    if ($field === false) {
                        break;
                    }
                    $data = substr($extra, $p + 4, (int) $field['size']);
                    if ((int) $field['id'] === 0x0001 && strlen($data) >= 16) {
                        $zip64 = @unpack('Pusize/Pcsize/PlocalOffset', substr($data, 0, 24));
                        if ($zip64 !== false) {
                            $csize = (int) $zip64['csize'];
                            $localOffset = (int) $zip64['localOffset'];
                        }
                        break;
                    }
                    $p += 4 + (int) $field['size'];
                }
            }

            if (((int) $h['flags'] & 1) !== 0) {
                continue;
            }

            if ($localOffset + 30 > $panjang || substr($isi, $localOffset, 4) !== "PK\x03\x04") {
                continue;
            }

            $local = @unpack('vver/vflags/vmethod/vtime/vdate/Vcrc/Vcsize/Vusize/vnameLen/vextraLen', substr($isi, $localOffset + 4, 26));
            if ($local === false) {
                continue;
            }

            $mulai = $localOffset + 30 + (int) $local['nameLen'] + (int) $local['extraLen'];
            if ($mulai + $csize > $panjang) {
                continue;
            }

            $terkompresi = substr($isi, $mulai, $csize);
            $data = match ((int) $h['method']) {
                0 => $terkompresi,
                8 => @gzinflate($terkompresi),
                default => false,
            };

            if (is_string($data)) {
                $entri[$nama] = $data;
            }
        }

        return $entri;
    }

    /** "C3" -> 2 (indeks kolom basis 0). */
    private function indeksKolom(string $ref): int
    {
        $huruf = Str::upper((string) preg_replace('/\d+/', '', $ref));
        if ($huruf === '') {
            return 0;
        }

        $indeks = 0;
        foreach (str_split($huruf) as $h) {
            $indeks = $indeks * 26 + (ord($h) - 64);
        }

        return max(0, $indeks - 1);
    }

    /** Petakan header berkas ke nama field internal (mendukung alias umum). */
    private function petakanKepala(array $headerRow): array
    {
        $alias = [
            'nama' => ['nama', 'nama lengkap', 'nama_lengkap', 'name', 'full name'],
            'nim' => ['nim', 'nis', 'nis/nim', 'nomor induk', 'student id'],
            'email' => ['email', 'e-mail', 'surel', 'mail'],
            'hp' => ['hp', 'no hp', 'no. hp', 'no_hp', 'telepon', 'phone', 'ponsel', 'kontak'],
            'institusi' => ['institusi', 'kampus', 'universitas', 'asal institusi', 'asal kampus', 'institution'],
            'prodi' => ['prodi', 'jurusan', 'program studi', 'study program'],
            'pembimbing' => ['pembimbing', 'mentor', 'supervisor'],
            'periode' => ['periode', 'periode magang', 'batch'],
            'status' => ['status'],
            'nik' => ['nik', 'no ktp', 'ktp'],
            'tempat_lahir' => ['tempat lahir', 'tempat_lahir', 'kota lahir'],
            'tanggal_lahir' => ['tanggal lahir', 'tanggal_lahir', 'tgl lahir', 'birth date'],
            'jenis_kelamin' => ['jenis kelamin', 'jenis_kelamin', 'jk', 'gender'],
            'alamat' => ['alamat', 'address'],
        ];

        $peta = [];
        foreach ($headerRow as $kolom => $judul) {
            $kunci = trim((string) preg_replace('/\s+/', ' ', Str::lower(trim((string) preg_replace('/[^A-Za-z0-9 _\/.]/', ' ', (string) $judul)))));

            foreach ($alias as $field => $daftar) {
                if (! isset($peta[$field]) && in_array($kunci, $daftar, true)) {
                    $peta[$field] = $kolom;
                    break;
                }
            }
        }

        return $peta;
    }

    /** Ubah teks/serial tanggal Excel jadi Y-m-d (kolom NOT NULL). */
    private function tanggalImpor(string $nilai): string
    {
        $nilai = trim($nilai);
        if ($nilai === '') {
            return '2000-01-01';
        }

        if (ctype_digit($nilai)) {
            // Serial tanggal Excel (basis 1899-12-30).
            return Carbon::createFromTimestamp(((int) $nilai - 25569) * 86400, 'UTC')->format('Y-m-d');
        }

        try {
            return Carbon::parse($nilai)->format('Y-m-d');
        } catch (\Throwable) {
            return '2000-01-01';
        }
    }

    /**
     * Simpan satu baris impor. Mengembalikan true bila berhasil; kegagalan
     * (validasi/unik/FK) dicatat ke $gagal dan tidak menghentikan baris lain.
     */
    private function simpanHasilImpor(string $nama, string $email, callable $ambil, array &$gagal, int $nomor): bool
    {
        try {
            $institusi = $this->cariInstitusi($ambil('institusi')) ?? Institusi::orderBy('id')->first();
            $periode = Periode::where('kode', $ambil('periode'))->first() ?? $this->periodeAktif();
            $pembimbing = $this->cariPembimbing($ambil('pembimbing'));

            if ($institusi === null || $periode === null) {
                $gagal[] = "baris {$nomor} (institusi/periode belum tersedia)";

                return false;
            }

            $status = Str::lower($ambil('status'));
            $status = in_array($status, User::STATUSES, true) ? $status : 'aktif';

            $jk = Str::upper(Str::substr($ambil('jenis_kelamin'), 0, 1));
            $jk = in_array($jk, ['L', 'P'], true) ? $jk : 'L';

            $user = User::where('email', $email)->first();

            DB::transaction(function () use (&$user, $nama, $email, $ambil, $institusi, $periode, $pembimbing, $status, $jk) {
                if ($user === null) {
                    $user = User::create([
                        'nama_lengkap' => $nama,
                        'email' => $email,
                        'role' => User::ROLE_PESERTA,
                        'status' => $status,
                        'password' => self::PASSWORD_AWAL,
                    ]);
                }

                $hp = $this->normalisasiHp($ambil('hp'));
                if ($hp === '' || DataDiri::where('no_hp', $hp)->where('user_id', '!=', $user->id)->exists()) {
                    $hp = '0811'.str_pad((string) $user->id, 12, '0', STR_PAD_LEFT);
                }

                DataDiri::updateOrCreate(['user_id' => $user->id], [
                    'nik' => $this->normalisasiNik($ambil('nik'), $user->id),
                    'nama_lengkap' => $nama,
                    'tempat_lahir' => $ambil('tempat_lahir') ?: '-',
                    'tanggal_lahir' => $this->tanggalImpor($ambil('tanggal_lahir')),
                    'alamat' => $ambil('alamat') ?: '-',
                    'jenis_kelamin' => $jk,
                    'email' => $email,
                    'no_hp' => $hp,
                ]);

                $magang = DataMagang::firstOrNew(['user_id' => $user->id]);
                $magang->fill([
                    'id_kode' => $magang->id_kode ?: $this->kodePesertaBaru(),
                    'nis_nim' => $ambil('nim') ?: '-',
                    'institusi' => $institusi->nama,
                    'institusi_id' => $institusi->id,
                    'prodi' => $ambil('prodi') ?: '-',
                    'penempatan' => $magang->penempatan ?: 'Dinas Kominfo Sumut',
                    'bidang' => $magang->bidang ?: DataMagang::BIDANG[1],
                    'periode' => $periode->nama,
                    'periode_id' => $periode->id,
                    'status' => $status,
                    'pembimbing_id' => $pembimbing?->id ?? $magang->pembimbing_id,
                ]);
                $magang->save();

                Sertifikat::firstOrCreate(['user_id' => $user->id], [
                    'nomor' => null, 'progress' => 0, 'status' => 'proses',
                ]);
            });

            return true;
        } catch (\Throwable $e) {
            $gagal[] = "baris {$nomor} (".Str::limit($e->getMessage(), 60).')';

            return false;
        }
    }

    /* ================================================================== */
    /* HELPER: EKSPOR CSV */
    /* ================================================================== */

    private function unduhCsv(string $namaFile, array $baris): StreamedResponse
    {
        return response()->streamDownload(function () use ($baris) {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF"); // BOM UTF-8 agar Excel tidak merusak aksen.

            foreach ($baris as $b) {
                fputcsv($handle, array_map(
                    fn ($v) => is_scalar($v) || $v === null ? $v : json_encode($v, JSON_UNESCAPED_UNICODE),
                    $b,
                ));
            }

            fclose($handle);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
