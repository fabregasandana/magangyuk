@extends('layouts.pembimbing')

@section('title', 'Laporan Bimbingan')

@section('content')
    <x-page-header eyebrow="Manajemen bimbingan" title="Laporan Bimbingan" description="Rekap aktivitas bimbingan dan ekspor laporan">
        <div class="flex items-center gap-3 glass px-4 py-2.5 rounded-2xl">
            <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
            <div class="text-right">
                <p class="text-sm font-bold text-foreground" id="current-date">Jumat, 6 November 2026</p>
                <p class="text-xs text-muted font-medium tabular-nums" id="current-time">11.50.00 WIB</p>
            </div>
        </div>
    </x-page-header>

    <!-- Export & Filter Bar -->
    <div class="glass-card rounded-2xl p-5">
        <div class="flex flex-col lg:flex-row lg:items-center gap-4">
            <div class="flex flex-wrap items-center gap-2.5 flex-1">
                <select id="filterStatus" class="text-xs font-medium bg-surface border border-subtle text-foreground rounded-xl px-3 py-2.5 focus:outline-none focus:border-komdigi-cerulean">
                    <option value="all">Semua Status</option>
                    <option value="aktif">Aktif</option>
                    <option value="perhatian">Butuh Perhatian</option>
                    <option value="selesai">Selesai</option>
                </select>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" data-action="export-pdf" class="ui-button-secondary inline-flex items-center gap-2 px-4 py-2.5 text-sm">
                    <i data-lucide="file" class="w-4 h-4" aria-hidden="true"></i>
                    Export PDF
                </button>
                <button type="button" data-action="export-excel" class="ui-button-secondary inline-flex items-center gap-2 px-4 py-2.5 text-sm">
                    <i data-lucide="file-down" class="w-4 h-4" aria-hidden="true"></i>
                    Export Excel
                </button>
            </div>
        </div>
        <p id="exportStatus" class="hidden mt-3 text-xs font-medium text-foreground"></p>
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <x-stat-card label="Total Peserta Bimbingan" :value="$ringkasan['total']" icon="users" tone="ui-stat-tone-primary" />
        <x-stat-card label="Rata-rata Skor Kinerja" :value="$ringkasan['rata_skor']" icon="circle-check"
            :tone="$ringkasan['rata_skor'] >= 75 ? 'ui-stat-tone-success' : ($ringkasan['rata_skor'] >= 60 ? 'ui-stat-tone-warning' : ($ringkasan['rata_skor'] > 0 ? 'ui-stat-tone-danger' : 'ui-stat-tone-neutral'))" />
        <x-stat-card label="Rata-rata Kehadiran" :value="$ringkasan['rata_kehadiran'].'%'" icon="clock-3"
            :tone="$ringkasan['rata_kehadiran'] >= 75 ? 'ui-stat-tone-success' : ($ringkasan['rata_kehadiran'] >= 60 ? 'ui-stat-tone-warning' : ($ringkasan['rata_kehadiran'] > 0 ? 'ui-stat-tone-danger' : 'ui-stat-tone-neutral'))" />
        <x-stat-card label="Butuh Perhatian" :value="$ringkasan['perhatian']" icon="triangle-alert"
            tone="ui-stat-tone-warning" />
    </div>

    <!-- Rekap Kumulatif: Absensi & Kelengkapan Laporan -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="glass-card rounded-2xl p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-foreground">Rekap Absensi Kumulatif</h3>
                    <p class="text-xs text-muted mt-0.5">Total seluruh peserta bimbingan</p>
                </div>
                <i data-lucide="calendar-check-2" class="w-5 h-5 shrink-0 text-primary" aria-hidden="true"></i>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div class="p-3.5 rounded-xl bg-surface border border-subtle">
                    <p class="text-2xl font-black text-emerald-400 tabular-nums">{{ $rekapAbsensi['hadir'] }}</p>
                    <p class="text-[11px] text-muted mt-0.5">Hadir</p>
                </div>
                <div class="p-3.5 rounded-xl bg-surface border border-subtle">
                    <p class="text-2xl font-black text-amber-400 tabular-nums">{{ $rekapAbsensi['terlambat'] }}</p>
                    <p class="text-[11px] text-muted mt-0.5">Terlambat</p>
                </div>
                <div class="p-3.5 rounded-xl bg-surface border border-subtle">
                    <p class="text-2xl font-black text-sky-400 tabular-nums">{{ $rekapAbsensi['izin'] }}</p>
                    <p class="text-[11px] text-muted mt-0.5">Izin / Sakit / Cuti</p>
                </div>
                <div class="p-3.5 rounded-xl bg-surface border border-subtle">
                    <p class="text-2xl font-black text-rose-400 tabular-nums">{{ $rekapAbsensi['alpha'] }}</p>
                    <p class="text-[11px] text-muted mt-0.5">Alpha</p>
                </div>
            </div>
            <p class="mt-3 text-xs text-muted">Total {{ $rekapAbsensi['total'] }} catatan absensi tersinkron dari aplikasi absensi.</p>
        </div>

        <div class="glass-card rounded-2xl p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h3 class="text-base font-bold text-foreground">Kelengkapan Laporan Harian</h3>
                    <p class="text-xs text-muted mt-0.5">Minggu ini · {{ $kelengkapan['hari_kerja'] }} hari kerja berjalan</p>
                </div>
                <i data-lucide="file-check-2" class="w-5 h-5 shrink-0 text-primary" aria-hidden="true"></i>
            </div>
            <div class="flex items-end gap-2">
                <span class="text-4xl font-black tabular-nums">{{ $kelengkapan['lengkap'] }}</span>
                <span class="pb-1 text-sm text-muted">dari {{ $kelengkapan['total'] }} peserta laporannya lengkap</span>
            </div>
            <div class="mt-3 h-2 overflow-hidden rounded-full bg-surface" role="progressbar" aria-label="Kelengkapan laporan harian" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $kelengkapan['persen'] }}">
                <span class="block h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $kelengkapan['persen'] }}%"></span>
            </div>
            <div class="mt-4">
                <p class="text-xs font-semibold text-muted uppercase tracking-wide mb-2">Ada hari kosong minggu ini</p>
                @if (count($kelengkapan['gap_list']) > 0)
                    <ul class="space-y-2">
                        @foreach (array_slice($kelengkapan['gap_list'], 0, 4) as $g)
                            <li class="flex items-center justify-between gap-3 rounded-xl border border-subtle bg-elevated px-3.5 py-2.5">
                                <span class="flex items-center gap-2.5 text-sm min-w-0">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary text-[10px] font-semibold text-white">{{ $g['inisial'] }}</span>
                                    <span class="truncate">{{ $g['nama'] }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-semibold text-amber-400">{{ $g['hari_kosong'] }} hari tanpa laporan</span>
                            </li>
                        @endforeach
                    </ul>
                    @if (count($kelengkapan['gap_list']) > 4)
                        <p class="mt-2 text-[11px] text-muted">+{{ count($kelengkapan['gap_list']) - 4 }} peserta lainnya.</p>
                    @endif
                @else
                    <p class="flex items-center gap-2 rounded-xl border border-dashed border-subtle p-3 text-sm text-muted">
                        <i data-lucide="circle-check" class="w-4 h-4 shrink-0 text-accent" aria-hidden="true"></i>
                        Semua laporan harian peserta lengkap minggu ini.
                    </p>
                @endif
            </div>
        </div>
    </div>

    <!-- Rekap Kinerja Table -->
    <div class="glass-card rounded-2xl overflow-hidden">
        <div class="px-5 py-4 border-b border-subtle flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-foreground">Rekap Kinerja Peserta Bimbingan</h3>
                <p class="text-xs text-muted mt-0.5">Data kinerja seluruh peserta yang dibimbing</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead>
                    <tr class="border-b border-subtle text-[11px] uppercase tracking-wider text-muted">
                        <th class="px-5 py-3.5 font-semibold">Peserta</th>
                        <th class="px-4 py-3.5 font-semibold">ID</th>
                        <th class="px-4 py-3.5 font-semibold text-center">Skor</th>
                        <th class="px-4 py-3.5 font-semibold text-center">Kehadiran</th>
                        <th class="px-4 py-3.5 font-semibold text-center">Laporan Harian</th>
                        <th class="px-4 py-3.5 font-semibold text-center">Penilaian</th>
                        <th class="px-4 py-3.5 font-semibold">Status</th>
                        <th class="px-4 py-3.5 font-semibold text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="rekapTable">
                    @foreach ($peserta as $p)
                        <tr class="table-row {{ $loop->last ? '' : 'border-b border-subtle' }}" data-status="{{ $p['status'] }}" data-skor="{{ $p['skor'] }}">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl {{ $p['avatar'] }} flex items-center justify-center text-white text-xs font-bold shrink-0">{{ $p['inisial'] }}</div>
                                    <div>
                                        <p class="text-sm font-bold text-foreground">{{ $p['nama'] }}</p>
                                        <p class="text-[11px] text-muted">{{ $p['institusi'] }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-sm text-foreground font-medium">{{ $p['id_peserta'] }}</td>
                            <td class="px-4 py-4 text-center"><span class="text-sm font-black {{ $p['skor_color'] }}">{{ $p['skor'] }}</span></td>
                            <td class="px-4 py-4 text-center"><span class="text-sm font-semibold {{ $p['hadir_color'] }}">{{ $p['kehadiran'] }}%</span></td>
                            <td class="px-4 py-4 text-center"><span class="text-sm font-semibold text-muted">{{ $p['laporan_harian'] }} entri</span></td>
                            <td class="px-4 py-4 text-center"><span class="text-sm font-semibold text-foreground">{{ $p['jumlah_penilaian'] }}</span></td>
                            <td class="px-4 py-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full {{ $p['gaya']['badge_soft'] }} text-[11px] font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $p['gaya']['dot_soft'] }}"></span> {{ $p['gaya']['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <a href="{{ route('pembimbing.detailpeserta', $p['id']) }}" class="text-xs font-semibold text-komdigi-cerulean hover:underline">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                    <tr id="rekapEmpty" class="hidden">
                        <td colspan="8" class="px-5 py-10 text-center text-sm text-muted">Tidak ada peserta untuk filter ini.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

@endsection
