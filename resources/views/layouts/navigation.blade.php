@php
    $isPenguji = auth()->user()?->isPenguji() ?? false;
    $isPembimbing = auth()->user()?->isPembimbing() ?? false;
    // Elemen ke-5 (opsional) = key permission: item disembunyikan bila izin
    // untuk role ini dicabut admin di Feature Pendukung → Role & Permission.
    $menus = [
        'peserta' => [
            ['Beranda', 'peserta.dashboard', 'layout-dashboard'],
            ['Riwayat kehadiran', 'peserta.riwayat', 'history', null, \App\Support\Akses::ABSENSI_LIHAT],
            ['Laporan harian', 'peserta.laporan-harian', 'book-open', null, \App\Support\Akses::LAPORAN_LIHAT],
            ['Penilaian', 'peserta.penilaian', 'star'],
            ['Sertifikat', 'peserta.sertifikat', 'award'],
            ['Profil', 'peserta.profil', 'user-round'],
        ],
        'pembimbing' => array_values(array_filter([
            ['Beranda', 'pembimbing.dashboard', 'layout-dashboard', null, \App\Support\Akses::DASHBOARD_PEMBIMBING],
            ['Daftar peserta', 'pembimbing.peserta', 'users-round', 'pembimbing.detailpeserta'],
            $isPembimbing ? ['Rekap absensi', 'pembimbing.absensi', 'calendar-check', null, \App\Support\Akses::ABSENSI_LIHAT] : null,
            // Menu penilaian hanya tampil untuk penguji; pembimbing tidak menilai.
            $isPenguji ? ['Penilaian peserta', 'pembimbing.penilaianpeserta', 'star', null, \App\Support\Akses::PENILAIAN_BERI] : null,
            ['Laporan bimbingan', 'pembimbing.laporanbimbingan', 'chart-no-axes-combined'],
            ['Profil', 'pembimbing.profile', 'user-round'],
        ])),
        'admin' => [
            ['Dashboard', 'admin.dashboard', 'layout-dashboard', null, \App\Support\Akses::DASHBOARD_ADMIN],
            ['Manajemen peserta', 'admin.manajemen-peserta', 'users-round'],
            ['Manajemen penilai', 'admin.manajemen-penilai', 'user-round-check'],
            ['Laporan & penilaian', 'admin.kelola-penilaian', 'clipboard-check'],
            ['CMS konten', 'admin.cms', 'panels-top-left'],
            ['Fitur pendukung', 'admin.feature-pendukung', 'settings-2'],
            ['Profil', 'admin.profil', 'user-round'],
        ],
    ];
    // Buang item yang permission-nya dicabut untuk role yang sedang login.
    $menus = array_map(
        fn (array $items) => array_values(array_filter(
            $items,
            fn (array $item) => ! isset($item[4]) || \App\Support\Akses::punya($item[4]),
        )),
        $menus,
    );
    $menu = $menus[$role];
    $sidebarName = auth()->user()?->nama_lengkap ?? ucfirst($role);
    $sidebarInitials = collect(explode(' ', trim($sidebarName)))->filter()->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $sidebarProfileRoute = match ($role) {
        'peserta' => 'peserta.profil',
        'pembimbing' => 'pembimbing.profile',
        default => 'admin.feature-pendukung',
    };
    $roleMeta = [
        'peserta' => ['label' => 'Peserta magang', 'icon' => 'graduation-cap'],
        'pembimbing' => ['label' => $isPenguji ? 'Penguji magang' : 'Pembimbing magang', 'icon' => 'users-round'],
        'admin' => ['label' => 'Administrator', 'icon' => 'shield-check'],
    ][$role];
    $help = [
        'peserta' => ['title' => 'Butuh bantuan?', 'copy' => 'Pelajari alur absensi dan laporan harian agar progres magangmu tetap rapi.', 'label' => 'Buka panduan', 'route' => 'peserta.riwayat', 'icon' => 'circle-help'],
        'pembimbing' => ['title' => 'Ruang bimbingan', 'copy' => 'Pantau absensi dan laporan harian peserta, lalu beri umpan balik yang membangun.', 'label' => 'Rekap absensi', 'route' => 'pembimbing.absensi', 'icon' => 'calendar-check'],
        'admin' => ['title' => 'Pusat kendali', 'copy' => 'Kelola akun, konten, dan pengaturan sistem dari satu tempat.', 'label' => 'Fitur pendukung', 'route' => 'admin.feature-pendukung', 'icon' => 'settings-2'],
    ][$role];
@endphp
@if (($variant ?? 'sidebar') === 'bottom')
    <nav class="bottom-nav" aria-label="Navigasi cepat">
        @foreach (array_slice($menu, 0, 3) as [$label, $route, $icon])
            <a href="{{ route($route) }}" class="bottom-nav-link {{ request()->routeIs($route) ? 'active' : '' }}" @if(request()->routeIs($route)) aria-current="page" @endif>
                <i data-lucide="{{ $icon }}" class="w-5 h-5" aria-hidden="true"></i>
                <span>{{ $role === 'admin' ? ucfirst(str_replace('Manajemen ', '', $label)) : str_replace('Riwayat kehadiran', 'Riwayat', $label) }}</span>
            </a>
        @endforeach
        <button type="button" class="bottom-nav-link" data-navigation-toggle aria-controls="app-sidebar" aria-expanded="false" aria-label="Buka semua menu">
            <i data-lucide="menu" class="w-5 h-5" aria-hidden="true"></i>
            <span>Menu lainnya</span>
        </button>
    </nav>
@else
    <div class="navigation-backdrop" data-navigation-close aria-hidden="true"></div>
    <aside class="glass-sidebar" id="app-sidebar" aria-label="Navigasi {{ $role }}" tabindex="-1">
        <div class="sidebar-brand">
            <a href="{{ route($role . '.dashboard') }}" class="app-brand" aria-label="MagangYuk — beranda">
                <span class="sidebar-brand-mark"><img src="{{ asset('images/kominfo-mark.png') }}" alt="" aria-hidden="true"></span>
                <span class="sidebar-brand-text">
                    <span class="sidebar-brand-name">MagangYuk</span>
                    <span class="sidebar-brand-caption">Ruang tumbuh talenta digital</span>
                </span>
            </a>
        </div>

        <div class="sidebar-mobile-heading">
            <p class="font-semibold text-sm">Menu {{ ucfirst($role) }}</p>
            <button type="button" class="ui-icon-button" data-navigation-close aria-label="Tutup navigasi"><i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i></button>
        </div>

        <div class="sidebar-scroll">
            <nav id="sidebar-nav" aria-label="Menu utama">
                @foreach ($menu as $item)
                    @php
                        [$label, $route, $icon] = $item;
                        $isActive = request()->routeIs($route, $item[3] ?? $route);
                    @endphp
                    <a href="{{ route($route) }}" class="sidebar-link {{ $isActive ? 'active' : '' }}" title="{{ $label }}" aria-label="{{ $label }}" data-nav-label="{{ $label }}" @if($isActive) aria-current="page" @endif>
                        <span class="sidebar-icon"><i data-lucide="{{ $icon }}" class="w-[18px] h-[18px]" aria-hidden="true"></i></span>
                        <span class="sidebar-label">{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
        </div>

        <div class="sidebar-footer">
            <a href="{{ route($sidebarProfileRoute) }}" class="sidebar-account" aria-label="Profil {{ $sidebarName }}">
                <span class="app-avatar" aria-hidden="true">{{ $sidebarInitials }}</span>
                <span class="sidebar-account-copy">
                    <strong>{{ $sidebarName }}</strong>
                    <small>{{ $roleMeta['label'] }}</small>
                </span>
            </a>
            <button type="button" class="sidebar-collapse-button" data-sidebar-pin aria-controls="app-sidebar" aria-expanded="false" aria-pressed="false" aria-label="Sematkan menu">
                <i data-lucide="panel-left" class="w-5 h-5" aria-hidden="true"></i>
                <span>Sematkan menu</span>
            </button>
        </div>
    </aside>
@endif
