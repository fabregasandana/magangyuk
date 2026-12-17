@extends('layouts.pembimbing')

@section('title', 'Rekap Absensi Peserta')

@section('content')
    @php
        $rekapKartu = [
            ['label' => 'Total Hadir', 'value' => $rekap['hadir'], 'ikon' => 'check', 'warna' => 'text-emerald-400', 'tone' => $rekap['hadir'] > 0 ? 'ui-stat-tone-success' : 'ui-stat-tone-neutral'],
            ['label' => 'Total Terlambat', 'value' => $rekap['terlambat'], 'ikon' => 'clock-3', 'warna' => 'text-amber-400', 'tone' => $rekap['terlambat'] > 0 ? 'ui-stat-tone-warning' : 'ui-stat-tone-neutral'],
            ['label' => 'Izin / Sakit / Cuti', 'value' => $rekap['izin'], 'ikon' => 'notebook-pen', 'warna' => 'text-sky-400', 'tone' => $rekap['izin'] > 0 ? 'ui-stat-tone-warning' : 'ui-stat-tone-neutral'],
            ['label' => 'Alpha', 'value' => $rekap['alpha'], 'ikon' => 'x', 'warna' => 'text-rose-400', 'tone' => $rekap['alpha'] > 0 ? 'ui-stat-tone-danger' : 'ui-stat-tone-neutral'],
            ['label' => 'Belum Absen', 'value' => $rekap['belum'], 'ikon' => 'circle-dashed', 'warna' => 'text-slate-400', 'tone' => 'ui-stat-tone-neutral'],
        ];
    @endphp

    <x-page-header eyebrow="Rekapitulasi kehadiran" title="Rekap Absensi" description="Total kehadiran tiap peserta bimbingan selama periode magang. Data ditampilkan read-only — sumbernya akan disinkron otomatis dari aplikasi absensi.">
        <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-sky-500/15 border border-sky-500/30 text-xs font-bold text-sky-700">
            <i data-lucide="database" class="w-3.5 h-3.5" aria-hidden="true"></i>
            {{ $jumlahPeserta }} Peserta • Data Dummy
        </div>
    </x-page-header>

    {{-- Rekap total seluruh peserta --}}
    <div class="grid grid-cols-2 gap-4 xl:grid-cols-5" data-stagger>
        @foreach ($rekapKartu as $stat)
            <section class="glass-card ui-stat rounded-2xl p-4 sm:p-5 {{ $stat['tone'] }}" aria-label="{{ $stat['label'] }}">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-muted">{{ $stat['label'] }}</p>
                    <i data-lucide="{{ $stat['ikon'] }}" class="w-5 h-5 shrink-0 {{ $stat['warna'] }}" aria-hidden="true"></i>
                </div>
                <p class="ui-stat-value text-3xl font-semibold tabular-nums"><span data-counter="{{ $stat['value'] }}">{{ $stat['value'] }}</span></p>
                <p class="mt-2 text-xs leading-relaxed text-muted">akumulasi seluruh peserta bimbingan</p>
            </section>
        @endforeach
    </div>

    {{-- Filter & Search --}}
    <div class="glass-card rounded-2xl p-4">
        <div class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-muted" aria-hidden="true"></i>
                <input type="text" id="searchAbsensi" placeholder="Cari nama atau ID peserta..." class="w-full pl-10 pr-4 py-2.5 text-sm bg-surface border border-subtle rounded-xl text-foreground placeholder:text-muted focus:outline-none focus:border-komdigi-cerulean">
            </div>
            <select id="filterAbsensiPeriode" class="text-xs font-medium bg-surface border border-subtle text-foreground rounded-xl px-3 py-2.5 focus:outline-none focus:border-komdigi-cerulean">
                <option value="all">Semua Periode</option>
                @foreach ($opsiPeriode as $opsi)
                    <option value="{{ $opsi['value'] }}">{{ $opsi['label'] }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- TABLE: satu baris per peserta --}}
    <div class="glass-card rounded-2xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left min-w-[900px]">
                <thead>
                    <tr class="border-b border-subtle">
                        <th class="px-5 py-4 text-[11px] font-bold text-muted uppercase tracking-wider">Peserta</th>
                        <th class="px-4 py-4 text-[11px] font-bold text-muted uppercase tracking-wider">Periode</th>
                        <th class="px-4 py-4 text-[11px] font-bold text-muted uppercase tracking-wider text-center">Hadir</th>
                        <th class="px-4 py-4 text-[11px] font-bold text-muted uppercase tracking-wider text-center">Terlambat</th>
                        <th class="px-4 py-4 text-[11px] font-bold text-muted uppercase tracking-wider text-center">Izin/Sakit/Cuti</th>
                        <th class="px-4 py-4 text-[11px] font-bold text-muted uppercase tracking-wider text-center">Alpha</th>
                        <th class="px-4 py-4 text-[11px] font-bold text-muted uppercase tracking-wider">Kehadiran</th>
                        <th class="px-4 py-4 text-[11px] font-bold text-muted uppercase tracking-wider text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="absensiTable">
                    @forelse ($peserta as $p)
                        <tr class="table-row border-b border-subtle"
                            data-nama="{{ $p['nama'] }}"
                            data-institusi="{{ $p['institusi'] }}"
                            data-id="{{ $p['id_peserta'] }}"
                            data-periode="{{ $p['periode_key'] }}"
                            data-hadir="{{ $p['kehadiran'] }}">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl {{ $p['avatar'] }} flex items-center justify-center text-white text-xs font-bold shrink-0">{{ $p['inisial'] }}</div>
                                    <div class="min-w-0">
                                        <a href="{{ route('pembimbing.detailpeserta', $p['id']) }}" class="text-sm font-bold text-foreground hover:text-komdigi-cerulean transition">{{ $p['nama'] }}</a>
                                        <p class="text-[11px] text-muted">{{ $p['id_peserta'] }} · {{ $p['total_hari'] }} hari tercatat</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-xs text-muted">{{ $p['periode'] }}</td>
                            <td class="px-4 py-4 text-center text-sm font-bold text-emerald-600 tabular-nums">{{ $p['hadir'] }}</td>
                            <td class="px-4 py-4 text-center text-sm font-bold text-amber-600 tabular-nums">{{ $p['terlambat'] }}</td>
                            <td class="px-4 py-4 text-center text-sm font-bold text-sky-500 tabular-nums">{{ $p['izin'] }}</td>
                            <td class="px-4 py-4 text-center text-sm font-bold text-rose-500 tabular-nums">{{ $p['alpha'] }}</td>
                            <td class="px-4 py-4 w-52">
                                <div class="flex items-center gap-3">
                                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface" role="progressbar" aria-label="Kehadiran {{ $p['nama'] }}" aria-valuenow="{{ $p['kehadiran'] }}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="h-full rounded-full bg-komdigi-blue" data-progress="{{ $p['kehadiran'] }}" style="width: {{ $p['kehadiran'] }}%"></div>
                                    </div>
                                    <span class="text-sm font-bold {{ $p['hadir_color'] }} tabular-nums">{{ $p['kehadiran'] }}%</span>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center justify-center">
                                    <a href="{{ route('pembimbing.detailpeserta', $p['id']) }}" title="Riwayat harian" class="w-8 h-8 rounded-lg bg-surface hover:bg-komdigi-blue/20 flex items-center justify-center text-muted hover:text-komdigi-blue transition">
                                        <i data-lucide="calendar-days" class="w-4 h-4" aria-hidden="true"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-sm text-muted">Belum ada peserta bimbingan.</td>
                        </tr>
                    @endforelse
                    <tr id="absensiEmpty" class="hidden">
                        <td colspan="8" class="px-5 py-10 text-center text-sm text-muted">Tidak ada peserta yang cocok dengan pencarian/filter.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex items-start gap-2.5 rounded-2xl border border-subtle bg-surface px-4 py-3.5">
        <i data-lucide="info" class="w-4 h-4 shrink-0 text-sky-500 mt-0.5" aria-hidden="true"></i>
        <p class="text-xs text-muted leading-relaxed">Halaman ini menampilkan total rekapan absensi per peserta, bukan entri harian — rincian harian ada di tab Riwayat Absensi pada Detail Peserta. Saat ini masih data dummy dan ke depan akan diambil otomatis dari aplikasi absensi, sama seperti laporan harian yang bersumber dari aplikasi laporan terpisah.</p>
    </div>

@endsection
