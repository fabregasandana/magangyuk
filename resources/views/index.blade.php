<!DOCTYPE html>
<html lang="id" class="landing-document" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pusat informasi, kegiatan, dan dokumentasi MagangYuk 2026. Pantau perjalanan magang melalui laporan harian dan absensi dalam satu tempat.">
    <title>MagangYuk | Kementerian Komunikasi dan Digital</title>
    @include('layouts.favicon')
    @include('layouts.theme-init')
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="landing-page">
    <a class="landing-skip-link" href="#konten-utama">Lewati ke konten utama</a>

    <div class="landing-stage">
        <div class="landing-shell">
            <header class="landing-header" data-landing-header>
                <div class="landing-container landing-header-inner">
                    <a href="{{ url('/') }}" class="landing-brand" aria-label="MagangYuk — Beranda">
                        <span class="landing-brand-mark" aria-hidden="true"><img src="{{ asset('images/kominfo-mark.png') }}" alt=""></span>
                        <span class="landing-brand-text">MagangYuk<small>Program magang 2026</small></span>
                    </a>

                    <nav class="landing-desktop-nav" aria-label="Navigasi utama">
                        <a href="#konten-utama" aria-current="page">Beranda</a>
                        <a href="#tentang">Tentang</a>
                        <a href="#alur">Alur</a>
                        <a href="#kegiatan">Kegiatan</a>
                        <a href="#dokumentasi">Dokumentasi</a>
                    </nav>

                    <div class="landing-header-actions">
                        @include('layouts.theme-toggle')
                        <a href="{{ route('login') }}" class="landing-login-pill">Masuk <i data-lucide="arrow-up-right" class="w-4 h-4" aria-hidden="true"></i></a>
                        <details class="landing-mobile-nav">
                            <summary aria-label="Menu navigasi"><i data-lucide="menu" class="w-5 h-5" aria-hidden="true"></i></summary>
                            <nav aria-label="Navigasi seluler">
                                <a href="#konten-utama" aria-current="page">Beranda</a>
                                <a href="#tentang">Tentang program</a>
                                <a href="#alur">Alur magang</a>
                                <a href="#kegiatan">Kegiatan</a>
                                <a href="#dokumentasi">Dokumentasi</a>
                                <a href="{{ route('login') }}">Masuk ruang magang</a>
                                <a href="{{ route('admin.dashboard') }}">Portal admin</a>
                            </nav>
                        </details>
                    </div>
                </div>
            </header>

            <main id="konten-utama">
                <section class="landing-hero" aria-labelledby="hero-title">
                    <div class="landing-hero-visual" aria-hidden="true">
                        <span class="landing-aura landing-aura-one"></span>
                        <span class="landing-aura landing-aura-two"></span>
                        <span class="landing-aura landing-aura-three"></span>
                    </div>

                    <div class="landing-container">
                        <div class="landing-hero-copy">
                            <a href="#tentang" class="landing-announce" data-intro>
                                <span class="landing-announce-dot" aria-hidden="true"></span>
                                <span>{{ $hero['badge'] ?? 'Program MagangYuk 2026' }}</span>
                                <span class="landing-announce-arrow" aria-hidden="true"><i data-lucide="arrow-down" class="w-3.5 h-3.5"></i></span>
                            </a>

                            <h1 id="hero-title" data-split-text>@if(!empty($hero['judul'])){{ $hero['judul'] }}@else Belajar hari ini.<br><span>Berkontribusi</span> untuk esok.@endif</h1>

                            <p class="landing-hero-description" data-intro>{{ ($hero['subjudul'] ?? '') !== '' ? $hero['subjudul'] : 'Ruang untuk mencatat perjalanan magang—dari absensi, laporan harian, bimbingan, hingga penilaian. Setiap proses punya tempatnya, setiap langkah terlihat.' }}</p>

                            <div class="landing-hero-actions" data-intro>
                                <a href="{{ ($hero['link1'] ?? '') ?: route('login') }}" class="landing-pill landing-pill-primary">
                                    {{ ($hero['tombol1'] ?? '') ?: 'Masuk ke ruang magang' }}
                                    <span class="landing-pill-icon" aria-hidden="true"><i data-lucide="arrow-right" class="w-4 h-4"></i></span>
                                </a>
                                @if(!empty($hero['tombol2']))
                                    <a href="{{ $hero['link2'] ?: '#kegiatan' }}" class="landing-pill landing-pill-secondary">
                                        <i data-lucide="sparkles" class="w-4 h-4" aria-hidden="true"></i>
                                        {{ $hero['tombol2'] }}
                                    </a>
                                @else
                                    <a href="#kegiatan" class="landing-pill landing-pill-secondary">
                                        <i data-lucide="sparkles" class="w-4 h-4" aria-hidden="true"></i>
                                        Jelajahi kegiatan
                                    </a>
                                @endif
                            </div>

                            <ul class="landing-role-chips" data-anime-stagger aria-label="Peran pengguna di ruang magang">
                                <li><i data-lucide="user-round" class="w-4 h-4" aria-hidden="true"></i> Peserta</li>
                                <li><i data-lucide="user-round-check" class="w-4 h-4" aria-hidden="true"></i> Pembimbing</li>
                                <li><i data-lucide="shield-check" class="w-4 h-4" aria-hidden="true"></i> Admin</li>
                            </ul>
                        </div>

                        <div class="landing-preview-stage" data-parallax="0.035">
                            <div class="landing-float-chip landing-float-chip-left" aria-hidden="true">
                                <span class="landing-float-icon"><i data-lucide="circle-check" class="w-4 h-4"></i></span>
                                <span><strong>Absensi tercatat</strong><small>08.01 WIB · Tepat waktu</small></span>
                            </div>
                            <div class="landing-float-chip landing-float-chip-right" aria-hidden="true">
                                <span class="landing-float-icon"><i data-lucide="notebook-pen" class="w-4 h-4"></i></span>
                                <span><strong>Laporan disetujui</strong><small>Ulasan pembimbing hari ini</small></span>
                            </div>

                            <div class="landing-device">
                                <div class="landing-app" role="img" aria-label="Pratinjau dashboard peserta MagangYuk berisi ringkasan kehadiran, nilai, status magang, laporan harian, riwayat absensi, detail magang, penilaian, dan sertifikat. Bukan data peserta sebenarnya.">
                                    <aside class="landing-app-sidebar" aria-hidden="true">
                                        <div class="landing-app-brand">
                                            <span class="landing-app-brand-mark"><img src="{{ asset('images/kominfo-mark.png') }}" alt=""></span>
                                            <span class="landing-app-brand-text">MagangYuk<small>Ruang tumbuh talenta digital</small></span>
                                        </div>
                                        <nav class="landing-app-nav">
                                            <span class="is-active"><i data-lucide="layout-dashboard" class="w-4 h-4"></i> Beranda</span>
                                            <span><i data-lucide="history" class="w-4 h-4"></i> Riwayat kehadiran</span>
                                            <span><i data-lucide="book-open" class="w-4 h-4"></i> Laporan harian</span>
                                            <span><i data-lucide="star" class="w-4 h-4"></i> Penilaian</span>
                                            <span><i data-lucide="award" class="w-4 h-4"></i> Sertifikat</span>
                                            <span><i data-lucide="user-round" class="w-4 h-4"></i> Profil</span>
                                        </nav>
                                        <div class="landing-app-user">
                                            <span class="landing-app-avatar">RP</span>
                                            <span><strong>Rani Putri</strong><small>Peserta magang</small></span>
                                        </div>
                                    </aside>

                                    <div class="landing-app-main" aria-hidden="true">
                                        <div class="landing-app-header">
                                            <div class="landing-app-header-copy">
                                                <p class="landing-app-crumb">Workspace <i data-lucide="chevron-right" class="w-3 h-3"></i> Peserta</p>
                                                <p class="landing-app-page-title">Dashboard</p>
                                            </div>
                                            <div class="landing-app-header-actions">
                                                <span class="landing-app-search"><i data-lucide="search" class="w-3 h-3"></i> Cari menu atau halaman… <kbd>Ctrl K</kbd></span>
                                                <span class="landing-app-header-avatar">RP</span>
                                            </div>
                                        </div>

                                        <div class="landing-app-hero">
                                            <div class="landing-app-hero-copy">
                                                <p class="landing-app-kicker">Selamat datang kembali</p>
                                                <h2>Halo, Rani Putri</h2>
                                                <p class="landing-app-hero-desc">Pantau kehadiran, laporan harian, dan perkembangan magangmu dalam satu ruang yang rapi.</p>
                                                <div class="landing-app-meta">
                                                    <span><i data-lucide="building-2" class="w-3 h-3"></i> Politeknik Negeri Medan</span>
                                                    <span><i data-lucide="briefcase-business" class="w-3 h-3"></i> Bidang Aplikasi Informatika</span>
                                                    <span><i data-lucide="calendar-range" class="w-3 h-3"></i> Oktober – Desember 2026</span>
                                                </div>
                                            </div>
                                            <div class="landing-app-mini">
                                                <div class="landing-app-mini-item"><small>Hadir</small><strong><b data-counter="42">42</b></strong></div>
                                                <div class="landing-app-mini-item"><small>Nilai</small><strong><b data-counter="92">92</b></strong></div>
                                                <div class="landing-app-mini-item"><small>Laporan harian</small><strong><b data-counter="24">24</b></strong></div>
                                                <div class="landing-app-mini-item"><small>Progress periode</small><strong><b data-counter="78">78</b>%</strong></div>
                                            </div>
                                        </div>

                                        <div class="landing-app-stats">
                                            <div class="landing-app-stat landing-app-stat-featured">
                                                <span>Ringkasan Kehadiran</span>
                                                <div class="landing-app-attendance">
                                                    <div><small>Hadir</small><strong><b data-counter="42">42</b></strong></div>
                                                    <div><small>Terlambat</small><strong><b data-counter="2">2</b></strong></div>
                                                    <div><small>Izin</small><strong><b data-counter="1">1</b></strong></div>
                                                    <div><small>Alpha</small><strong>0</strong></div>
                                                </div>
                                            </div>
                                            <div class="landing-app-stat landing-app-stat-tone-success landing-app-stat-score">
                                                <span>Nilai</span>
                                                <div class="landing-app-score-body">
                                                    <div class="landing-score-ring">
                                                        <svg viewBox="0 0 36 36" aria-hidden="true">
                                                            <circle class="landing-score-track" cx="18" cy="18" r="15.5" fill="none" stroke-width="3"></circle>
                                                            <circle class="landing-score-value" data-ring cx="18" cy="18" r="15.5" pathLength="100" fill="none" stroke-width="3" stroke-linecap="round" stroke-dasharray="92 100"></circle>
                                                        </svg>
                                                        <span><b data-counter="92">92</b></span>
                                                    </div>
                                                    <small>Sangat baik</small>
                                                </div>
                                            </div>
                                            <div class="landing-app-stat landing-app-stat-tone-success landing-app-stat-status">
                                                <div class="landing-app-stat-head"><span>Status Magang</span><i data-lucide="shield-check" class="w-3.5 h-3.5"></i></div>
                                                <strong class="landing-app-live">Aktif</strong>
                                                <small>Status kepesertaan</small>
                                            </div>
                                            <div class="landing-app-stat landing-app-stat-tone-success landing-app-stat-report">
                                                <span>Laporan Harian</span>
                                                <div class="landing-app-report-values">
                                                    <div><small>Total entri</small><strong><b data-counter="24">24</b></strong></div>
                                                    <div><small>Hari ini</small><strong>Ya</strong></div>
                                                </div>
                                                <small class="landing-app-stat-link">Lihat riwayat <i data-lucide="arrow-right" class="w-3 h-3"></i></small>
                                            </div>
                                        </div>

                                        <div class="landing-app-panels">
                                            <div class="landing-app-card landing-app-chart">
                                                <div class="landing-app-card-head">
                                                    <div><strong>Riwayat Absensi</strong><small>Rekap kehadiran mingguan dari aplikasi absensi</small></div>
                                                    <span class="landing-app-card-tag">Lihat riwayat lengkap <i data-lucide="arrow-up-right" class="w-3 h-3"></i></span>
                                                </div>
                                                <div class="landing-bars" data-bars>
                                                    <div class="landing-bar" style="--bar: 76%"><span></span><small>M1</small></div>
                                                    <div class="landing-bar" style="--bar: 84%"><span></span><small>M2</small></div>
                                                    <div class="landing-bar" style="--bar: 88%"><span></span><small>M3</small></div>
                                                    <div class="landing-bar" style="--bar: 86%"><span></span><small>M4</small></div>
                                                    <div class="landing-bar" style="--bar: 92%"><span></span><small>M5</small></div>
                                                    <div class="landing-bar" style="--bar: 90%"><span></span><small>M6</small></div>
                                                    <div class="landing-bar" style="--bar: 95%"><span></span><small>M7</small></div>
                                                </div>
                                            </div>

                                            <div class="landing-app-card landing-app-detail-card">
                                                <div class="landing-app-card-head">
                                                    <strong>Detail Magang</strong>
                                                    <span class="landing-app-card-badge">Aktif</span>
                                                </div>
                                                <div class="landing-app-detail">
                                                    <div><small>Periode</small><strong>Oktober – Desember 2026</strong></div>
                                                    <div><small>Unit Kerja</small><strong>Bidang Aplikasi Informatika</strong></div>
                                                    <div><small>Pembimbing</small><strong>Sarah Amelia, S.Kom.</strong></div>
                                                </div>
                                                <div class="landing-app-progress">
                                                    <div class="landing-app-progress-head"><span>Progress Periode</span><strong>78%</strong></div>
                                                    <div class="landing-app-progress-track"><span data-progress="78" style="width: 78%"></span></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="landing-app-panels landing-app-panels-secondary">
                                            <div class="landing-app-card landing-app-assessment">
                                                <div class="landing-app-card-head">
                                                    <div class="landing-app-card-title"><i data-lucide="star" class="w-3.5 h-3.5"></i><strong>Penilaian Pembimbing</strong></div>
                                                    <span class="landing-app-card-badge">82 / 100 <i data-lucide="arrow-up-right" class="w-3 h-3"></i></span>
                                                </div>
                                                <div class="landing-app-aspects">
                                                    <div>
                                                        <div class="landing-app-aspect-head"><span>Kedisiplinan</span><strong>88</strong></div>
                                                        <div class="landing-app-progress-track"><span data-progress="88" style="width: 88%"></span></div>
                                                    </div>
                                                    <div>
                                                        <div class="landing-app-aspect-head"><span>Kolaborasi</span><strong>84</strong></div>
                                                        <div class="landing-app-progress-track"><span data-progress="84" style="width: 84%"></span></div>
                                                    </div>
                                                </div>
                                                <p class="landing-app-quote">“Konsisten dan cepat beradaptasi.”</p>
                                            </div>

                                            <div class="landing-app-card landing-app-certificate">
                                                <div class="landing-app-card-head">
                                                    <div class="landing-app-card-title"><i data-lucide="award" class="w-3.5 h-3.5"></i><strong>Sertifikat Magang</strong></div>
                                                    <span class="landing-app-card-badge">78% lengkap</span>
                                                </div>
                                                <ul class="landing-app-certificate-list">
                                                    <li><i data-lucide="circle-check" class="w-3.5 h-3.5"></i> Absensi lengkap</li>
                                                    <li><i data-lucide="circle-check" class="w-3.5 h-3.5"></i> Laporan harian lengkap</li>
                                                    <li class="is-pending"><i data-lucide="clock" class="w-3.5 h-3.5"></i> Menunggu periode selesai</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="landing-preview-caption" data-landing-reveal>Pratinjau antarmuka ruang magang, bukan data peserta sebenarnya.</p>
                    </div>
                </section>

                <div class="landing-marquee" aria-hidden="true">
                    <div class="landing-marquee-track">
                        @if(!empty($pengumuman))
                            @for ($g = 0; $g < 2; $g++)
                                <div class="landing-marquee-group">
                                    @foreach ($pengumuman as $teks)
                                        <span>{{ $teks }}</span><i></i>
                                    @endforeach
                                </div>
                            @endfor
                        @else
                            <div class="landing-marquee-group">
                                <span>Absensi</span><i></i><span>Laporan</span><i></i><span>Bimbingan</span><i></i><span>Penilaian</span><i></i><span>Dokumentasi</span><i></i><span>Sertifikat</span><i></i>
                            </div>
                            <div class="landing-marquee-group">
                                <span>Absensi</span><i></i><span>Laporan</span><i></i><span>Bimbingan</span><i></i><span>Penilaian</span><i></i><span>Dokumentasi</span><i></i><span>Sertifikat</span><i></i>
                            </div>
                        @endif
                    </div>
                </div>

                <section id="tentang" class="landing-section" aria-labelledby="about-title">
                    <div class="landing-container">
                        <div class="landing-section-heading" data-landing-reveal>
                            <div>
                                <span class="landing-kicker">{{ $tentang['kicker'] ?? 'Tentang program' }}</span>
                                <h2 id="about-title">{{ $tentang['judul'] ?? 'Satu ruang. Tiga peran. Banyak cerita.' }}</h2>
                            </div>
                            <p>{{ $tentang['deskripsi'] ?? 'Magang bukan hanya tentang menyelesaikan tugas. Ini ruang untuk mengenal dunia kerja, berkolaborasi, dan melihat kontribusimu tumbuh dari hari ke hari.' }}</p>
                        </div>

                        <div class="landing-feature-grid" data-landing-stagger>
                            <article class="landing-feature" id="profil" data-spotlight data-tilt>
                                <div class="landing-feature-top">
                                    <span class="landing-feature-icon" data-anime-draw><i data-lucide="building-2" class="w-5 h-5" aria-hidden="true"></i></span>
                                    <span class="landing-feature-index">01 / Profil program</span>
                                </div>
                                <h3>{{ $tentang['kartu'][0]['judul'] ?? 'Belajar di lingkungan kerja nyata' }}</h3>
                                <p>{{ $tentang['kartu'][0]['deskripsi'] ?? 'Kenali kegiatan MagangYuk 2026 melalui informasi dan cerita yang dipublikasikan di portal ini.' }}</p>
                                <a href="{{ $tentang['kartu'][0]['link'] ?? '#kegiatan' }}" class="landing-text-link">{{ $tentang['kartu'][0]['link_teks'] ?? 'Kenali kegiatan kami' }} <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i></a>

                                <div class="landing-feature-art" aria-hidden="true">
                                    <div class="landing-calendar" data-anime-stagger>
                                        <div class="landing-calendar-head"><span>Oktober 2026</span><strong>Hari ke-49</strong></div>
                                        <div class="landing-calendar-week"><span>S</span><span>S</span><span>R</span><span>K</span><span>J</span><span>S</span><span>M</span></div>
                                        <div class="landing-calendar-days">
                                            <span class="is-muted">28</span><span class="is-muted">29</span><span class="is-muted">30</span><span>1</span><span>2</span><span>3</span><span>4</span>
                                            <span>5</span><span>6</span><span>7</span><span>8</span><span>9</span><span>10</span><span>11</span>
                                            <span>12</span><span>13</span><span>14</span><span>15</span><span>16</span><span>17</span><span class="is-today">18</span>
                                        </div>
                                    </div>
                                </div>
                            </article>

                            <article class="landing-feature" id="anggota" data-spotlight data-tilt>
                                <div class="landing-feature-top">
                                    <span class="landing-feature-icon" data-anime-draw><i data-lucide="users" class="w-5 h-5" aria-hidden="true"></i></span>
                                    <span class="landing-feature-index">02 / Anggota &amp; pembimbing</span>
                                </div>
                                <h3>{{ $tentang['kartu'][1]['judul'] ?? 'Berkembang bersama tim' }}</h3>
                                <p>{{ $tentang['kartu'][1]['deskripsi'] ?? 'Peserta mencatat proses belajar, pembimbing memberi arahan, dan admin menjaga program tetap berjalan rapi.' }}</p>
                                <a href="{{ $tentang['kartu'][1]['link'] ?? route('login') }}" class="landing-text-link">{{ $tentang['kartu'][1]['link_teks'] ?? 'Akses ruang anggota' }} <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i></a>

                                <div class="landing-feature-art landing-team-art" aria-hidden="true">
                                    <div class="landing-team-avatars" data-anime-stagger>
                                        <span class="landing-team-avatar a1">RP</span>
                                        <span class="landing-team-avatar a2">AD</span>
                                        <span class="landing-team-avatar a3">MB</span>
                                        <span class="landing-team-avatar a4">KN</span>
                                        <span class="landing-team-plus">+2</span>
                                    </div>
                                    <div class="landing-team-tags"><span>Pembimbing</span><span>Peserta</span><span>Admin</span></div>
                                </div>
                            </article>

                            <article class="landing-feature" data-spotlight data-tilt>
                                <div class="landing-feature-top">
                                    <span class="landing-feature-icon" data-anime-draw><i data-lucide="images" class="w-5 h-5" aria-hidden="true"></i></span>
                                    <span class="landing-feature-index">03 / Jejak perjalanan</span>
                                </div>
                                <h3>{{ $tentang['kartu'][2]['judul'] ?? 'Setiap proses layak dicatat' }}</h3>
                                <p>{{ $tentang['kartu'][2]['deskripsi'] ?? 'Temukan dokumentasi kegiatan sebagai bagian dari cerita belajar dan kolaborasi selama masa magang.' }}</p>
                                <a href="{{ $tentang['kartu'][2]['link'] ?? '#dokumentasi' }}" class="landing-text-link">{{ $tentang['kartu'][2]['link_teks'] ?? 'Jelajahi dokumentasi' }} <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i></a>

                                <div class="landing-feature-art landing-timeline-art" aria-hidden="true">
                                    <ul class="landing-mini-timeline" data-anime-stagger>
                                        <li><span class="landing-timeline-dot"></span><span><strong>Absensi</strong><small>08.01 WIB</small></span><em>Tercatat</em></li>
                                        <li><span class="landing-timeline-dot"></span><span><strong>Laporan</strong><small>16.30 WIB</small></span><em>Terisi</em></li>
                                        <li><span class="landing-timeline-dot"></span><span><strong>Ulasan</strong><small>Hari ini</small></span><em>Disetujui</em></li>
                                    </ul>
                                </div>
                            </article>
                        </div>
                    </div>
                </section>

                <section id="alur" class="landing-section landing-flow-section" aria-labelledby="flow-title">
                    <div class="landing-container">
                        <div class="landing-flow-panel">
                            <div class="landing-section-heading landing-flow-heading" data-landing-reveal>
                                <div>
                                    <span class="landing-kicker">{{ $alur['kicker'] ?? 'Alur magang' }}</span>
                                    <h2 id="flow-title">{{ $alur['judul'] ?? 'Satu alur. Empat tahap berarti.' }}</h2>
                                </div>
                                <p>{{ $alur['deskripsi'] ?? 'Dari pembekalan sampai sertifikat, setiap langkah punya ruangnya. Kartu-kartu ini bergerak mengikuti perjalananmu.' }}</p>
                            </div>

                            <div class="landing-flow-stage" data-flow-stage>
                                <span class="landing-flow-orbit landing-flow-orbit-one" aria-hidden="true"></span>
                                <span class="landing-flow-orbit landing-flow-orbit-two" aria-hidden="true"></span>

                                <div class="landing-flow-center" aria-hidden="true" data-anime-stagger>
                                    <span class="landing-flow-logo"><img src="{{ asset('images/kominfo-mark.png') }}" alt=""></span>
                                    <strong>Empat tahap.</strong>
                                    <small>Satu perjalanan.</small>
                                </div>

                                <article class="landing-flow-card landing-flow-card-1" data-flow-card data-spotlight data-tilt>
                                    <div class="landing-flow-top">
                                        <span class="landing-flow-number">01</span>
                                        <span class="landing-flow-icon"><i data-lucide="graduation-cap" class="w-5 h-5" aria-hidden="true"></i></span>
                                    </div>
                                    <h3>{{ $alur['tahap'][0]['judul'] ?? 'Pembekalan' }}</h3>
                                    <p>{{ $alur['tahap'][0]['deskripsi'] ?? 'Orientasi program, aturan, dan target belajar sebelum terjun.' }}</p>
                                    <div class="landing-flow-art flow-art-brief" aria-hidden="true" data-anime-stagger>
                                        <span><i></i>Orientasi</span>
                                        <span><i></i>Eksplorasi</span>
                                        <span><i></i>Evaluasi</span>
                                    </div>
                                </article>

                                <article class="landing-flow-card landing-flow-card-2" data-flow-card data-spotlight data-tilt>
                                    <div class="landing-flow-top">
                                        <span class="landing-flow-number">02</span>
                                        <span class="landing-flow-icon"><i data-lucide="calendar-check" class="w-5 h-5" aria-hidden="true"></i></span>
                                    </div>
                                    <h3>{{ $alur['tahap'][1]['judul'] ?? 'Aktivitas harian' }}</h3>
                                    <p>{{ $alur['tahap'][1]['deskripsi'] ?? 'Absensi dan laporan harian tercatat rapi setiap hari kerja.' }}</p>
                                    <div class="landing-flow-art flow-art-attendance" aria-hidden="true" data-anime-stagger>
                                        <span class="flow-attendance-check"><i data-lucide="check" class="w-4 h-4"></i></span>
                                        <span><strong>08.01</strong><small>Tepat waktu</small></span>
                                        <em>Hadir</em>
                                    </div>
                                </article>

                                <article class="landing-flow-card landing-flow-card-3" data-flow-card data-spotlight data-tilt>
                                    <div class="landing-flow-top">
                                        <span class="landing-flow-number">03</span>
                                        <span class="landing-flow-icon"><i data-lucide="message-square" class="w-5 h-5" aria-hidden="true"></i></span>
                                    </div>
                                    <h3>{{ $alur['tahap'][2]['judul'] ?? 'Bimbingan' }}</h3>
                                    <p>{{ $alur['tahap'][2]['deskripsi'] ?? 'Pembimbing memberi arahan dan meninjau hasil kerjamu.' }}</p>
                                    <div class="landing-flow-art flow-art-chat" aria-hidden="true" data-anime-stagger>
                                        <span class="flow-chat-avatar">MB</span>
                                        <span><strong>Laporan ditinjau</strong><small>“Struktur laporan sudah rapi.”</small></span>
                                    </div>
                                </article>

                                <article class="landing-flow-card landing-flow-card-4" data-flow-card data-spotlight data-tilt>
                                    <div class="landing-flow-top">
                                        <span class="landing-flow-number">04</span>
                                        <span class="landing-flow-icon"><i data-lucide="award" class="w-5 h-5" aria-hidden="true"></i></span>
                                    </div>
                                    <h3>{{ $alur['tahap'][3]['judul'] ?? 'Penilaian &amp; sertifikat' }}</h3>
                                    <p>{{ $alur['tahap'][3]['deskripsi'] ?? 'Rekam jejak lengkap, siap menjadi bekal langkah berikutnya.' }}</p>
                                    <div class="landing-flow-art flow-art-score" aria-hidden="true" data-anime-stagger>
                                        <span class="flow-mini-ring">92</span>
                                        <span><strong>Sangat baik</strong><small>Rekap penilaian akhir</small></span>
                                    </div>
                                </article>
                            </div>
                        </div>
                    </div>
                </section>

                <section id="kegiatan" class="landing-section landing-section-surface landing-activity-section" aria-labelledby="activities-title">
                    <div class="landing-container">
                        <div class="landing-section-heading" data-landing-reveal>
                            <div>
                                <span class="landing-kicker">Dari ruang magang</span>
                                <h2 id="activities-title">Kegiatan terbaru</h2>
                            </div>
                            <p>Catatan aktivitas, kolaborasi, dan pengalaman yang membentuk perjalanan kami.</p>
                        </div>

                        @php
                            $activityCount = count($kegiatans);
                            $activityColumns = $activityCount <= 1 ? [37] : ($activityCount === 2 ? [17, 51] : [3, 33, 63]);
                            $activitySlots = [
                                ['y' => 34, 'r' => -5],
                                ['y' => 0, 'r' => 3.4],
                                ['y' => 72, 'r' => -2.6],
                            ];
                            $activityRows = max(1, (int) ceil($activityCount / count($activityColumns)));
                        @endphp

                        <div class="landing-activity-deck" data-activity-stage style="--stage-rows: {{ $activityRows }}">
                            <span class="landing-activity-deck-glow" aria-hidden="true"></span>
                            @forelse ($kegiatans as $kegiatan)
                                @php
                                    $columnIndex = $loop->index % count($activityColumns);
                                    $slot = $activitySlots[$columnIndex];
                                    $rowIndex = intdiv($loop->index, count($activityColumns));
                                @endphp
                                <article
                                    class="landing-activity-card"
                                    data-activity-card
                                    data-spotlight
                                    style="--card-x: {{ $activityColumns[$columnIndex] }}%; --card-y: {{ $slot['y'] + ($rowIndex * 340) }}px; --card-r: {{ $slot['r'] }}deg;"
                                >
                                    <span class="landing-activity-tape" aria-hidden="true"></span>
                                    <div class="landing-activity-image">
                                        <img src="{{ $kegiatan['img'] }}" alt="{{ $kegiatan['judul'] }}" loading="lazy" decoding="async" width="600" height="400" draggable="false">
                                    </div>
                                    <div class="landing-activity-body">
                                        <div class="landing-activity-meta">
                                            <span class="landing-activity-category">{{ $kegiatan['kategori'] }}</span>
                                            <span class="landing-date-badge">{{ $kegiatan['badge'] }}</span>
                                        </div>
                                        <h3>{{ $kegiatan['judul'] }}</h3>
                                        <div class="landing-author">
                                            <span class="landing-avatar" aria-hidden="true">{{ $kegiatan['inisial'] }}</span>
                                            <span>{{ $kegiatan['penulis'] }}</span>
                                        </div>
                                    </div>
                                    <span class="landing-activity-grip" aria-hidden="true"><i data-lucide="grip-vertical" class="w-4 h-4"></i></span>
                                </article>
                            @empty
                                <div class="landing-empty-state"><i data-lucide="notebook-pen" class="w-5 h-5" aria-hidden="true"></i><h3>Belum ada kegiatan dipublikasikan</h3><p>Catatan perjalanan magang akan hadir di sini.</p></div>
                            @endforelse
                        </div>

                        @if ($kegiatans)
                            <div class="landing-activity-toolbar" data-landing-reveal>
                                <p><i data-lucide="move" class="w-4 h-4" aria-hidden="true"></i> Tarik kartu untuk menata ulang papan kegiatan.</p>
                                <button type="button" class="landing-activity-reset" data-activity-reset>
                                    <i data-lucide="sparkles" class="w-4 h-4" aria-hidden="true"></i> Rapikan
                                </button>
                            </div>
                        @endif
                    </div>
                </section>

                <section id="dokumentasi" class="landing-section landing-gallery-section" aria-labelledby="gallery-title">
                    <div class="landing-container">
                        <div class="landing-section-heading" data-landing-reveal>
                            <div>
                                <span class="landing-kicker">Galeri perjalanan</span>
                                <h2 id="gallery-title">Momen yang bercerita.</h2>
                            </div>
                            <p>Potret kegiatan dan kebersamaan. Pilih panel untuk membuka cerita di baliknya.</p>
                        </div>

                        <div class="landing-gallery-accordion" data-gallery-accordion>
                            @forelse ($dokumentasis as $dokumentasi)
                                <a
                                    class="landing-gallery-panel{{ $loop->first ? ' is-active' : '' }}"
                                    href="{{ asset($dokumentasi['img']) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    data-gallery-panel
                                    aria-label="Lihat {{ $dokumentasi['judul'] }} dalam ukuran penuh (tab baru)"
                                >
                                    <img src="{{ asset($dokumentasi['img']) }}" alt="{{ $dokumentasi['judul'] }}" loading="lazy" decoding="async" width="600" height="800" draggable="false">
                                    <span class="landing-gallery-panel-shade" aria-hidden="true"></span>
                                    <span class="landing-gallery-panel-number" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="landing-gallery-panel-label">
                                        <span class="landing-gallery-panel-bar" aria-hidden="true"></span>
                                        <span class="landing-gallery-panel-copy">
                                            <strong>{{ $dokumentasi['judul'] }}</strong>
                                            <small>Buka foto</small>
                                        </span>
                                        <span class="landing-gallery-panel-arrow" aria-hidden="true"><i data-lucide="arrow-up-right" class="w-4 h-4"></i></span>
                                    </span>
                                </a>
                            @empty
                                <div class="landing-empty-state"><i data-lucide="images" class="w-5 h-5" aria-hidden="true"></i><h3>Dokumentasi segera hadir</h3><p>Momen kegiatan yang dipublikasikan akan tampil di sini.</p></div>
                            @endforelse
                        </div>

                        @if ($dokumentasis)
                            <p class="landing-gallery-hint" data-landing-reveal><i data-lucide="images" class="w-4 h-4" aria-hidden="true"></i> {{ count($dokumentasis) }} momen terdokumentasi. Pilih panel untuk melihat foto penuh.</p>
                        @endif
                    </div>
                </section>

                <section class="landing-cta-section" aria-labelledby="cta-title">
                    <div class="landing-container">
                        <div class="landing-cta" data-landing-reveal>
                            <canvas data-canvas-ripple data-dot-grid aria-hidden="true"></canvas>
                            <div class="landing-cta-copy" data-anime-stagger>
                                <p class="landing-cta-eyebrow"><span aria-hidden="true"></span> {{ $cta['eyebrow'] ?? 'Mulai perjalananmu' }}</p>
                                <h2 id="cta-title">{{ $cta['judul'] ?? 'Siap tumbuh dan berkontribusi?' }}</h2>
                                <p>{{ $cta['deskripsi'] ?? 'MagangYuk adalah ruang untuk belajar, mencoba hal baru, dan menemukan peranmu di dunia kerja. Kenali programnya dan mulai langkahmu di sini.' }}</p>
                            </div>
                            <div class="landing-cta-actions" data-anime-stagger>
                                <a href="{{ ($cta['link1'] ?? '') ?: route('login') }}" class="landing-pill landing-pill-white">{{ $cta['tombol1'] ?? 'Masuk ke ruang magang' }} <span class="landing-pill-icon" aria-hidden="true"><i data-lucide="arrow-right" class="w-4 h-4"></i></span></a>
                                <a href="{{ ($cta['link2'] ?? '') ?: '#tentang' }}" class="landing-pill landing-pill-ghost"><i data-lucide="compass" class="w-4 h-4" aria-hidden="true"></i> {{ $cta['tombol2'] ?? 'Kenali program' }}</a>
                                <small>{{ $cta['catatan'] ?? 'Satu ruang untuk peserta, pembimbing, dan admin.' }}</small>
                            </div>
                        </div>
                    </div>
                </section>
            </main>

            <footer class="landing-footer" data-landing-footer>
                <span class="landing-footer-aura" aria-hidden="true"></span>
                <div class="landing-container landing-footer-inner">
                    <div class="landing-footer-brand" data-footer-reveal>
                        <a href="{{ url('/') }}" class="landing-brand" aria-label="MagangYuk — Beranda">
                            <span class="landing-brand-mark" aria-hidden="true"><img src="{{ asset('images/kominfo-mark.png') }}" alt=""></span>
                            <span class="landing-brand-text">MagangYuk<small>Kementerian Komunikasi dan Digital</small></span>
                        </a>
                        <p>{{ $footer['deskripsi'] ?? 'Ruang informasi dan dokumentasi perjalanan MagangYuk 2026. Belajar hari ini, berkontribusi untuk esok.' }}</p>
                    </div>

                    <nav class="landing-footer-links" aria-label="Tautan footer" data-footer-reveal>
                        <a href="#konten-utama">Beranda</a>
                        <a href="#tentang">Tentang</a>
                        <a href="#alur">Alur magang</a>
                        <a href="#kegiatan">Kegiatan</a>
                        <a href="#dokumentasi">Dokumentasi</a>
                    </nav>

                    <div class="landing-footer-socials" data-footer-reveal>
                        <a href="https://x.com/kemkomdigi" target="_blank" rel="noopener noreferrer" class="landing-footer-social" aria-label="X Kementerian Kominfo (tab baru)"><span aria-hidden="true">X</span></a>
                        <a href="https://www.instagram.com/kementeriankomdigi/" target="_blank" rel="noopener noreferrer" class="landing-footer-social" aria-label="Instagram Kementerian Kominfo (tab baru)"><i data-lucide="camera" class="w-4 h-4" aria-hidden="true"></i></a>
                        <a href="https://maps.app.goo.gl/1PyiR9wqdNK6gq6b9" target="_blank" rel="noopener noreferrer" class="landing-footer-social" aria-label="Lokasi MagangYuk di Google Maps (tab baru)"><i data-lucide="map-pin" class="w-4 h-4" aria-hidden="true"></i></a>
                        <a href="{{ route('login') }}" class="landing-footer-social" aria-label="Masuk ke ruang magang"><i data-lucide="log-in" class="w-4 h-4" aria-hidden="true"></i></a>
                    </div>

                    <div class="landing-footer-meta" data-footer-reveal>
                        <span>{{ $footer['alamat'] ?? 'Jl. HM. Said No.27, Gaharu, Medan Timur, Sumatera Utara' }}</span>
                        <span>{{ $footer['copyright'] ?? '© 2026 MagangYuk' }}</span>
                        <a href="{{ route('admin.dashboard') }}">Portal admin</a>
                        <a href="#konten-utama" class="landing-back-top">Kembali ke atas <i data-lucide="arrow-up" class="w-4 h-4" aria-hidden="true"></i></a>
                    </div>
                </div>

                <div class="landing-footer-wordmark-wrap" aria-hidden="true">
                    <span class="landing-footer-wordmark" data-footer-wordmark>magangyuk</span>
                </div>
            </footer>
        </div>
    </div>

</body>
</html>
