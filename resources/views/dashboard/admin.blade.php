@extends('layouts.admin')

@section('title', 'Dashboard Admin')

@section('content')
    <div class="space-y-6 text-foreground">
        @include('layouts.dashboard-hero', [
            'kicker' => 'Panel administrasi',
            'title' => 'Sistem terpantau,',
            'accent' => 'stabil berjalan.',
            'description' => 'Kondisi aplikasi, akun pengguna, dan aktivitas platform dalam satu layar kendali.',
            'meta' => [
                ['icon' => 'calendar-days', 'label' => now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y')],
                ['icon' => 'clock', 'label' => now()->timezone('Asia/Jakarta')->format('H.i') . ' WIB'],
                ['icon' => 'shield-check', 'label' => 'Akses administrator'],
            ],
            'mini' => [
                ['label' => 'Akun pengguna', 'value' => $stats['total_user']],
                ['label' => 'Login hari ini', 'value' => $stats['login_hari_ini']],
                ['label' => 'Total aktivitas', 'value' => $stats['log_total']],
                ['label' => 'Konten aktif', 'value' => $stats['konten_aktif']],
            ],
        ])

        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4" data-stagger>
            <section class="glass-card ui-stat ui-stat-featured rounded-2xl p-4 sm:p-5" aria-label="Akun terdaftar">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-muted">Akun Terdaftar</p>
                    <i data-lucide="users-round" class="w-5 h-5 shrink-0 text-primary" aria-hidden="true"></i>
                </div>
                <p class="ui-stat-value text-3xl font-semibold tabular-nums"><span data-counter="{{ $stats['total_user'] }}">{{ $stats['total_user'] }}</span></p>
                <p class="mt-2 truncate text-xs text-muted" title="{{ $ringkasRole }}">{{ $ringkasRole }}</p>
            </section>
            <section class="glass-card ui-stat rounded-2xl p-4 sm:p-5 {{ $stats['login_hari_ini'] > 0 ? 'ui-stat-tone-success' : 'ui-stat-tone-neutral' }}" aria-label="Login hari ini">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-muted">Login Hari Ini</p>
                    <i data-lucide="log-in" class="w-5 h-5 shrink-0 text-accent" aria-hidden="true"></i>
                </div>
                <p class="ui-stat-value text-3xl font-semibold tabular-nums"><span data-counter="{{ $stats['login_hari_ini'] }}">{{ $stats['login_hari_ini'] }}</span></p>
                <p class="mt-2 text-xs text-muted">Sejak pukul 00.00 WIB</p>
            </section>
            <section class="glass-card ui-stat rounded-2xl p-4 sm:p-5 {{ $stats['log_total'] > 0 ? 'ui-stat-tone-primary' : 'ui-stat-tone-neutral' }}" aria-label="Total aktivitas sistem">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-muted">Aktivitas Sistem</p>
                    <i data-lucide="activity" class="w-5 h-5 shrink-0 text-primary" aria-hidden="true"></i>
                </div>
                <p class="ui-stat-value text-3xl font-semibold tabular-nums"><span data-counter="{{ $stats['log_total'] }}">{{ $stats['log_total'] }}</span></p>
                <p class="mt-2 text-xs text-muted">Total entri log tercatat</p>
            </section>
            <section class="glass-card ui-stat rounded-2xl p-4 sm:p-5 {{ $stats['konten_aktif'] > 0 ? 'ui-stat-tone-success' : 'ui-stat-tone-neutral' }}" aria-label="Konten publik aktif">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-muted">Konten Publik Aktif</p>
                    <i data-lucide="globe" class="w-5 h-5 shrink-0 text-primary" aria-hidden="true"></i>
                </div>
                <p class="ui-stat-value text-3xl font-semibold tabular-nums"><span data-counter="{{ $stats['konten_aktif'] }}">{{ $stats['konten_aktif'] }}</span></p>
                <p class="mt-2 text-xs text-muted">Beranda, berita, pengumuman</p>
            </section>
        </div>

        <div class="grid gap-5 xl:grid-cols-5" data-stagger>
            <section class="glass-card min-w-0 rounded-2xl p-5 sm:p-6 xl:col-span-3" aria-labelledby="login-trend-heading">
                <div class="mb-5">
                    <h2 id="login-trend-heading" class="text-base font-semibold">Aktivitas Login 14 Hari</h2>
                    <p class="mt-1 text-sm text-muted">Autentikasi harian ke sistem</p>
                </div>
                <div class="h-64 sm:h-72">
                    <div id="loginTrendChart" class="h-full w-full" data-chart='@json($loginTrend)' role="img" aria-label="Grafik aktivitas login 14 hari terakhir"></div>
                </div>
            </section>
            <section class="glass-card min-w-0 rounded-2xl p-5 sm:p-6 xl:col-span-2" aria-labelledby="role-chart-heading">
                <div class="mb-5">
                    <h2 id="role-chart-heading" class="text-base font-semibold">Akun per Role</h2>
                    <p class="mt-1 text-sm text-muted">Sebaran hak akses pengguna</p>
                </div>
                <div class="h-64 sm:h-72">
                    <div id="roleChart" class="h-full w-full" data-chart='@json($roleChart)' role="img" aria-label="Grafik sebaran akun menurut role"></div>
                </div>
            </section>
        </div>

        <div class="grid gap-5 xl:grid-cols-3">
            <section class="glass-card min-w-0 rounded-2xl p-5 sm:p-6 xl:col-span-2" aria-labelledby="system-activity-heading" data-reveal>
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="dash-icon-tile"><i data-lucide="history" class="w-4 h-4" aria-hidden="true"></i></span>
                        <div class="min-w-0">
                            <h2 id="system-activity-heading" class="dash-card-title">Aktivitas Sistem Terbaru</h2>
                            <p class="dash-card-subtitle">Sepuluh aksi terakhir yang tercatat pada platform.</p>
                        </div>
                    </div>
                    <a href="{{ route('admin.feature-pendukung') }}" class="inline-flex items-center gap-2 py-1 text-xs font-semibold text-primary hover:underline">
                        Lihat semua aktivitas
                        <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                    </a>
                </div>
                <ul class="space-y-3">
                    @forelse ($aktivitasSistem as $a)
                        <li class="flex items-start gap-3 rounded-xl border border-subtle bg-elevated p-3.5">
                            <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-surface text-primary"><i data-lucide="terminal" class="w-4 h-4" aria-hidden="true"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm leading-relaxed">
                                    <span class="font-medium">{{ $a['user'] }}</span>
                                    <span class="text-muted">({{ $a['role'] }})</span>
                                    — {{ $a['deskripsi'] }}
                                </p>
                                <p class="mt-1 text-xs text-muted">{{ $a['waktu'] }} WIB &middot; IP {{ $a['ip'] }}</p>
                            </div>
                            <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-[10px] font-bold tracking-wide {{ $a['aksi_class'] }}">{{ $a['aksi'] }}</span>
                        </li>
                    @empty
                        <li class="rounded-xl border border-dashed border-subtle p-5 text-sm text-muted">Belum ada aktivitas tercatat</li>
                    @endforelse
                </ul>
            </section>

            <section class="glass-card min-w-0 rounded-2xl p-5 sm:p-6" aria-labelledby="platform-heading" data-reveal>
                <div class="mb-2 flex items-center gap-3">
                    <span class="dash-icon-tile"><i data-lucide="server" class="w-4 h-4" aria-hidden="true"></i></span>
                    <div>
                        <h2 id="platform-heading" class="dash-card-title">Info Platform</h2>
                        <p class="dash-card-subtitle">Konfigurasi runtime aplikasi.</p>
                    </div>
                </div>
                <ul class="divide-y divide-subtle">
                    @foreach ($infoSistem as $i)
                        <li class="flex items-center justify-between gap-3 py-3">
                            <span class="flex items-center gap-2.5 text-sm text-muted">
                                <i data-lucide="{{ $i['icon'] }}" class="w-4 h-4 shrink-0 text-primary" aria-hidden="true"></i>
                                {{ $i['label'] }}
                            </span>
                            <span class="text-right font-mono text-xs font-semibold text-foreground">{{ $i['nilai'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>
    </div>
@endsection
