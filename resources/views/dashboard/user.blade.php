@extends('layouts.dashboardUser')
@section('title', 'Dashboard')
@section('content')
    @php
        $namaPeserta = auth()->check() ? auth()->user()->nama_lengkap : $peserta['nama'];
        $idPeserta = auth()->check() ? auth()->user()->id : $peserta['id_peserta'];
    @endphp

    <div class="space-y-6 text-foreground">
        @include('layouts.dashboard-hero', [
            'kicker' => 'Selamat datang kembali',
            'title' => 'Halo, ' . $namaPeserta,
            'description' => 'Pantau kehadiran, laporan harian, dan perkembangan magangmu dalam satu ruang yang rapi.',
            'meta' => [
                ['icon' => 'building-2', 'label' => $peserta['institusi']],
                ['icon' => 'briefcase-business', 'label' => $peserta['unit_kerja']],
                ['icon' => 'calendar-range', 'label' => $peserta['periode']],
                ['icon' => 'fingerprint', 'label' => 'ID ' . $idPeserta],
            ],
            'mini' => [
                ['label' => 'Hadir', 'value' => $kehadiran['hadir']],
                ['label' => 'Nilai', 'value' => $skor['nilai'] > 0 ? $skor['nilai'] : '—'],
                ['label' => 'Laporan harian', 'value' => $laporan['total']],
                ['label' => 'Progress periode', 'value' => $peserta['periode_progress'] . '%'],
            ],
        ])

        <div class="grid grid-cols-2 gap-4 xl:grid-cols-5" data-stagger>
            <section class="glass-card ui-stat ui-stat-featured col-span-2 rounded-2xl p-5" aria-label="Ringkasan kehadiran">
                <p class="text-sm font-medium text-muted">Ringkasan Kehadiran</p>
                <dl class="mt-5 grid grid-cols-4 gap-2">
                    @foreach (['hadir' => 'Hadir', 'terlambat' => 'Terlambat', 'izin' => 'Izin', 'alpha' => 'Alpha'] as $key => $label)
                        <div>
                            <dt class="text-xs text-muted">{{ $label }}</dt>
                            <dd class="ui-stat-value mt-2 text-2xl font-semibold tabular-nums"><span data-counter="{{ $kehadiran[$key] }}">{{ $kehadiran[$key] }}</span></dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section class="glass-card ui-stat rounded-2xl p-5 {{ $skor['nilai'] >= 75 ? 'ui-stat-tone-success' : ($skor['nilai'] >= 60 ? 'ui-stat-tone-warning' : ($skor['nilai'] > 0 ? 'ui-stat-tone-danger' : 'ui-stat-tone-neutral')) }}" aria-label="Nilai akhir">
                <p class="text-sm font-medium text-muted">Nilai</p>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <div class="relative h-16 w-16 shrink-0">
                        <svg class="h-16 w-16 -rotate-90" viewBox="0 0 36 36" aria-hidden="true">
                            <circle cx="18" cy="18" r="15.5" fill="none" stroke="var(--ui-border)" stroke-width="3" />
                            <circle cx="18" cy="18" r="15.5" pathLength="100" fill="none" stroke="url(#scoreGrad)" stroke-width="3" stroke-dasharray="{{ $skor['nilai'] }} 100" stroke-linecap="round" data-ring />
                            <defs>
                                <linearGradient id="scoreGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="var(--ui-primary)" />
                                    <stop offset="100%" stop-color="var(--ui-accent)" />
                                </linearGradient>
                            </defs>
                        </svg>
                        <div class="absolute inset-0 flex items-center justify-center">
                            <span class="ui-stat-value text-xl font-semibold tabular-nums" data-counter="{{ $skor['nilai'] }}">{{ $skor['nilai'] > 0 ? $skor['nilai'] : '—' }}</span>
                        </div>
                    </div>
                    <p class="text-xs font-medium text-primary">{{ $skor['nilai'] > 0 ? $skor['label'] : 'Belum dinilai' }}</p>
                </div>
            </section>

            <section class="glass-card ui-stat rounded-2xl p-5 {{ strtolower($peserta['status']) === 'aktif' ? 'ui-stat-tone-success' : (strtolower($peserta['status']) === 'nonaktif' ? 'ui-stat-tone-danger' : 'ui-stat-tone-neutral') }}" aria-label="Status magang">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-sm font-medium text-muted">Status Magang</p>
                    <i data-lucide="shield-check" class="w-5 h-5 shrink-0 text-accent" aria-hidden="true"></i>
                </div>
                <p class="mt-5 inline-flex items-center text-xl font-semibold {{ strtolower($peserta['status']) === 'aktif' ? 'ui-badge-live' : '' }}">{{ $peserta['status'] }}</p>
                <p class="mt-2 text-xs text-muted">Status kepesertaan</p>
            </section>

            <section class="glass-card ui-stat col-span-2 rounded-2xl p-5 xl:col-span-1 {{ $laporan['hari_ini'] ? 'ui-stat-tone-success' : 'ui-stat-tone-neutral' }}" aria-label="Ringkasan laporan harian">
                <p class="text-sm font-medium text-muted">Laporan Harian</p>
                <dl class="mt-3 flex gap-6">
                    <div>
                        <dt class="text-xs text-muted">Total entri</dt>
                        <dd class="ui-stat-value mt-1 text-2xl font-semibold tabular-nums"><span data-counter="{{ $laporan['total'] }}">{{ $laporan['total'] }}</span></dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Hari ini</dt>
                        <dd class="ui-stat-value mt-1 text-2xl font-semibold tabular-nums">{{ $laporan['hari_ini'] ? 'Ya' : '—' }}</dd>
                    </div>
                </dl>
                <a href="{{ route('peserta.riwayat') }}" class="mt-3 inline-flex items-center gap-2 text-xs font-medium text-primary hover:underline">
                    Lihat riwayat <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                </a>
            </section>
        </div>

        <div class="grid gap-5 xl:grid-cols-3" data-stagger>
            <section class="glass-card min-w-0 rounded-2xl p-5 sm:p-6 xl:col-span-2" aria-labelledby="progress-heading">
                <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="progress-heading" class="text-base font-semibold">Riwayat Absensi</h2>
                        <p class="mt-1 text-sm text-muted">Rekap kehadiran mingguan dari aplikasi absensi</p>
                    </div>
                    <a href="{{ route('peserta.riwayat') }}" class="ui-button-secondary inline-flex items-center gap-2 px-3 py-2 text-xs">
                        Lihat riwayat lengkap
                        <i data-lucide="arrow-up-right" class="w-4 h-4" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="h-64 sm:h-72">
                    <div id="progressChart" class="h-full w-full" data-chart='@json($chartData)' role="img" aria-label="Grafik persentase kehadiran mingguan"></div>
                </div>
            </section>

            <section class="glass-card min-w-0 rounded-2xl p-5 sm:p-6" aria-labelledby="internship-heading">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <h2 id="internship-heading" class="text-base font-semibold">Detail Magang</h2>
                    <span class="rounded-lg border border-subtle bg-elevated px-2.5 py-1 text-xs font-medium text-primary">{{ $peserta['status'] }}</span>
                </div>
                <dl class="space-y-5 text-sm">
                    <div>
                        <dt class="text-xs text-muted">Periode</dt>
                        <dd class="mt-1.5 font-medium">{{ $peserta['periode'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Unit Kerja</dt>
                        <dd class="mt-1.5 font-medium break-words">{{ $peserta['unit_kerja'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">Pembimbing</dt>
                        <dd class="mt-1.5 font-medium break-words">{{ $peserta['pembimbing'] }}</dd>
                    </div>
                </dl>
                <div class="mt-6 border-t border-subtle pt-5">
                    <div class="mb-2 flex items-center justify-between gap-3 text-xs">
                        <span class="text-muted">Progress Periode</span>
                        <span class="font-medium text-primary">{{ $peserta['periode_progress'] }}%</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-elevated" role="progressbar" aria-label="Progress periode magang" aria-valuenow="{{ $peserta['periode_progress'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="h-full origin-left rounded-full bg-primary" data-progress="{{ $peserta['periode_progress'] }}" style="width: {{ $peserta['periode_progress'] }}%"></div>
                    </div>
                </div>
            </section>
        </div>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="glass-card min-w-0 rounded-2xl p-5 sm:p-6" aria-labelledby="assessment-heading">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <i data-lucide="star" class="w-5 h-5 text-primary" aria-hidden="true"></i>
                        <h2 id="assessment-heading" class="text-base font-semibold">Penilaian Pembimbing</h2>
                    </div>
                    <a href="{{ route('peserta.penilaian') }}" class="ui-button-secondary inline-flex items-center gap-2 px-3 py-2 text-xs">
                        {{ $penilaian['total'] }} / 100
                        <i data-lucide="arrow-up-right" class="w-4 h-4" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="space-y-4">
                    @forelse ($penilaian['aspek'] as $aspek)
                        <div>
                            <div class="mb-2 flex justify-between gap-3 text-sm">
                                <span class="text-muted">{{ $aspek['label'] }}</span>
                                <span class="font-medium tabular-nums">{{ $aspek['nilai'] }}</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-elevated" role="progressbar" aria-label="{{ $aspek['label'] }}" aria-valuenow="{{ $aspek['persen'] }}" aria-valuemin="0" aria-valuemax="100">
                                <div class="h-full origin-left rounded-full bg-accent" data-progress="{{ $aspek['persen'] }}" style="width: {{ $aspek['persen'] }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-muted">Belum ada penilaian dari pembimbing.</p>
                    @endforelse
                </div>
                <blockquote class="mt-6 rounded-xl border border-subtle bg-elevated p-4">
                    <p class="text-sm leading-relaxed">{{ $penilaian['komentar'] }}</p>
                    <footer class="mt-3 text-xs text-muted">— {{ $penilaian['komentar_oleh'] }}</footer>
                </blockquote>
            </section>

                    </div>

        <section class="glass-card rounded-2xl p-5 sm:p-6" aria-labelledby="certificate-heading">
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <i data-lucide="award" class="w-5 h-5 shrink-0 text-primary" aria-hidden="true"></i>
                    <div>
                        <h2 id="certificate-heading" class="text-base font-semibold">Sertifikat Magang</h2>
                        <p class="mt-1 text-sm text-muted">Kelengkapan syarat penerbitan sertifikat</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <p class="text-2xl font-semibold tabular-nums"><span data-counter="{{ $sertifikat['progress'] }}">{{ $sertifikat['progress'] }}</span><span class="ml-0.5 text-base text-muted">%</span></p>
                        <p class="text-xs text-muted">Lengkap</p>
                    </div>
                    <svg class="h-12 w-12 -rotate-90" viewBox="0 0 36 36" aria-hidden="true">
                        <circle cx="18" cy="18" r="15.5" fill="none" stroke="var(--ui-border)" stroke-width="3" />
                        <circle cx="18" cy="18" r="15.5" pathLength="100" fill="none" stroke="var(--ui-accent)" stroke-width="3" stroke-dasharray="{{ $sertifikat['progress'] }} 100" stroke-linecap="round" data-ring />
                    </svg>
                </div>
            </div>
            <div class="grid gap-6 lg:grid-cols-2">
                <ul class="space-y-4">
                    @foreach ($sertifikat['syarat'] as $syarat)
                        <li class="flex items-start gap-3 text-sm">
                            @if ($syarat['done'])
                                <i data-lucide="circle-check" class="w-5 h-5 shrink-0 text-accent" aria-hidden="true"></i>
                                <span><span class="sr-only">Terpenuhi: </span>{{ $syarat['label'] }}
                                    @if ($syarat['detail'])
                                        <span class="font-medium text-primary">{{ $syarat['detail'] }}</span>
                                    @endif
                                </span>
                            @else
                                <i data-lucide="clock" class="w-5 h-5 shrink-0 text-muted" aria-hidden="true"></i>
                                <span class="text-muted"><span class="sr-only">Belum terpenuhi: </span>{{ $syarat['label'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                <div class="flex flex-col items-start justify-center rounded-xl border border-subtle bg-elevated p-5">
                    <div class="flex items-center gap-3">
                        @if ($sertifikat['terkunci'])
                            <i data-lucide="lock-keyhole" class="w-5 h-5 text-muted" aria-hidden="true"></i>
                            <p class="text-sm font-semibold">Sertifikat terkunci</p>
                        @else
                            <i data-lucide="award" class="w-5 h-5 text-accent" aria-hidden="true"></i>
                            <p class="text-sm font-semibold">Sertifikat tersedia</p>
                        @endif
                    </div>
                    <p class="mt-2 text-sm text-muted">{{ $sertifikat['terkunci'] ? 'Sertifikat terbit otomatis saat periode magang selesai.' : 'Periode magang selesai — sertifikat siap diunduh.' }}</p>
                    <a href="{{ route('peserta.sertifikat') }}" class="ui-button-secondary mt-4 inline-flex items-center gap-2 px-4 py-2.5 text-sm">
                        Lihat Detail Sertifikat
                        <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection
