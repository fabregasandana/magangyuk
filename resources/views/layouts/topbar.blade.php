@php
    $accountName = auth()->user()?->name ?? ucfirst($role);
    $accountEmail = auth()->user()?->email ?? '';
    $accountInitials = collect(explode(' ', trim($accountName)))->filter()->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $isPenguji = auth()->user()?->isPenguji() ?? false;
    $roleLabel = ['admin' => 'Administrator', 'pembimbing' => 'Pembimbing', 'peserta' => 'Peserta magang'][$role];
    $roleShort = ['admin' => 'Admin', 'pembimbing' => 'Pembimbing', 'peserta' => 'Peserta'][$role];
    if ($isPenguji) {
        $roleLabel = 'Penguji magang';
        $roleShort = 'Penguji';
    }
    $pageTitle = trim($pageTitle ?? $roleShort);
    $profileRoute = match ($role) {
        'peserta' => route('peserta.profil'),
        'pembimbing' => route('pembimbing.profile'),
        default => route('admin.feature-pendukung'),
    };
@endphp
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>
<header class="app-header">
    <div class="app-header-start">
        <button type="button" class="ui-icon-button" data-navigation-toggle aria-controls="app-sidebar" aria-expanded="false" aria-label="Buka navigasi">
            <i data-lucide="panel-left" class="w-4 h-4" aria-hidden="true"></i>
        </button>
        <div class="app-header-crumbs">
            <p class="app-header-crumb">
                <span>Workspace</span>
                <i data-lucide="chevron-right" class="w-3 h-3" aria-hidden="true"></i>
                <span>{{ $roleShort }}</span>
            </p>
            <p class="app-header-title">{{ $pageTitle }}</p>
        </div>
    </div>

    <div class="app-header-actions">
        <button type="button" class="app-search" @click="openCommand()" aria-label="Cari halaman atau menu (Ctrl K)" aria-keyshortcuts="Control+K">
            <i data-lucide="search" class="w-4 h-4" aria-hidden="true"></i>
            <span>Cari menu atau halaman…</span>
            <kbd>Ctrl K</kbd>
        </button>

        @include('layouts.theme-toggle')

        <div class="app-action" @keydown.escape="profileOpen = false">
            <button type="button" class="app-account" @click="toggleProfile()" :aria-expanded="profileOpen ? 'true' : 'false'" aria-haspopup="true" aria-label="Menu akun {{ $accountName }}">
                <span class="app-avatar">{{ $accountInitials }}</span>
                <span class="app-account-copy">
                    <span class="app-account-name block">{{ $accountName }}</span>
                    <span class="app-account-role block">{{ $roleLabel }}</span>
                </span>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-muted" aria-hidden="true"></i>
            </button>
            <div class="popover" x-show="profileOpen" x-cloak x-transition.origin.top.right @click.outside="profileOpen = false" role="menu" aria-label="Menu akun">
                <div class="profile-meta">
                    <p class="profile-name">{{ $accountName }}</p>
                    <p class="profile-email">{{ $accountEmail }}</p>
                </div>
                <div class="popover-body">
                    <a href="{{ $profileRoute }}" class="popover-item" role="menuitem">
                        <span class="popover-item-icon"><i data-lucide="user-round" class="w-4 h-4" aria-hidden="true"></i></span>
                        <span><span class="popover-item-title block">Profil & pengaturan</span><span class="popover-item-desc block">Kelola data akun dan preferensi</span></span>
                    </a>
                    <button type="button" class="popover-item" role="menuitem" @click="notify('Tema mengikuti preferensi perangkat Anda.', 'info')">
                        <span class="popover-item-icon"><i data-lucide="sparkles" class="w-4 h-4" aria-hidden="true"></i></span>
                        <span><span class="popover-item-title block">Pintasan cepat</span><span class="popover-item-desc block">Tekan Ctrl K untuk mencari halaman</span></span>
                    </button>
                </div>
                <div class="popover-foot">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="popover-item w-full" role="menuitem">
                            <span class="popover-item-icon"><i data-lucide="log-out" class="w-4 h-4" aria-hidden="true"></i></span>
                            <span class="popover-item-title">Keluar dari akun</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
