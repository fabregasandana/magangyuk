@extends('layouts.pembimbing')

@section('title', 'Detail Peserta')

@section('content')
    @php
        // Status peserta → badge terang di kartu profil (kelas Tailwind statis).
        $badgeHero = match ($peserta['status']) {
            'perhatian' => ['box' => 'bg-amber-50 text-amber-700 border-amber-100', 'dot' => 'bg-amber-500'],
            'selesai' => ['box' => 'bg-elevated text-muted border-subtle', 'dot' => 'bg-slate-400'],
            default => ['box' => 'bg-emerald-50 text-emerald-700 border-emerald-100', 'dot' => 'bg-emerald-500'],
        };
    @endphp

    <!-- Breadcrumb + Back -->
    <div class="flex items-center gap-2 text-sm">
        <a href="{{ route('pembimbing.peserta') }}" class="text-muted hover:text-foreground transition font-medium">Daftar Peserta</a>
        <i data-lucide="chevron-right" class="w-4 h-4 text-muted" aria-hidden="true"></i>
        <span class="text-foreground font-semibold">Detail Peserta</span>
    </div>

    <!-- PROFILE CARD -->
    <div class="glass-card rounded-2xl p-6 relative overflow-hidden">
        <div class="absolute top-0 right-0 w-56 h-56 bg-komdigi-blue/10 rounded-full blur-3xl"></div>
        <div class="relative flex flex-col lg:flex-row gap-6">
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 flex-1">
                <div class="relative shrink-0">
                    <div class="w-24 h-24 rounded-2xl {{ $peserta['avatar'] }} flex items-center justify-center text-white text-3xl font-black shadow-xl shadow-blue-500/40">
                        {{ $peserta['inisial'] }}
                    </div>
                    <div class="absolute -bottom-1.5 -right-1.5 w-8 h-8 bg-emerald-500 rounded-full border-4 border-white flex items-center justify-center shadow-sm">
                        <i data-lucide="check" class="w-4 h-4 text-white" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="flex-1 text-center sm:text-left">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
                        <div>
                            <p class="ui-eyebrow">Peserta magang</p>
                            <h1 class="mt-2 text-2xl font-semibold tracking-tight text-foreground break-words">{{ $peserta['nama'] }}</h1>
                            <p class="mt-2 text-sm text-muted">ID: <span class="font-medium text-primary">{{ $peserta['id_peserta'] }}</span></p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 {{ $badgeHero['box'] }} text-xs font-bold rounded-full self-center sm:self-auto border">
                            <span class="w-2 h-2 {{ $badgeHero['dot'] }} rounded-full animate-pulse"></span>
                            {{ $peserta['gaya']['label_panjang'] }}
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="bg-surface rounded-2xl px-4 py-3 border border-subtle">
                            <p class="text-[10px] font-bold text-komdigi-blue uppercase tracking-wide">Institusi</p>
                            <p class="text-sm font-semibold text-foreground mt-0.5">{{ $peserta['institusi'] }}</p>
                        </div>
                        <div class="bg-surface rounded-2xl px-4 py-3 border border-subtle">
                            <p class="text-[10px] font-bold text-komdigi-blue uppercase tracking-wide">Unit Kerja</p>
                            <p class="text-sm font-semibold text-foreground mt-0.5">{{ $peserta['unit_kerja'] }}</p>
                        </div>
                        <div class="bg-surface rounded-2xl px-4 py-3 border border-subtle">
                            <p class="text-[10px] font-bold text-komdigi-blue uppercase tracking-wide">Periode</p>
                            <p class="text-sm font-semibold text-foreground mt-0.5">{{ $peserta['periode'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Quick actions -->
            <div class="flex lg:flex-col gap-2 shrink-0 justify-center">
                @if (auth()->user()->isPenguji())
                    <a href="{{ route('pembimbing.penilaianpeserta', ['peserta' => $peserta['id']]) }}" class="ui-button inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm">
                        <i data-lucide="star" class="w-4 h-4" aria-hidden="true"></i>
                        Beri Penilaian Akhir
                    </a>
                @endif
            </div>
        </div>
    </div>

    <!-- STATS ROW -->
    @php
        $toneStatistik = function (array $stat): string {
            if (str_contains($stat['label'], 'Skor Kinerja')) {
                $angka = (int) preg_replace('/[^0-9]/', '', (string) $stat['nilai']);

                return $stat['nilai'] === '—' || $angka <= 0
                    ? 'ui-stat-tone-neutral'
                    : ($angka >= 75 ? 'ui-stat-tone-success' : ($angka >= 60 ? 'ui-stat-tone-warning' : 'ui-stat-tone-danger'));
            }

            if (str_contains($stat['label'], 'Kehadiran')) {
                return 'ui-stat-tone-violet';
            }

            if (str_contains($stat['label'], 'Laporan Harian')) {
                return 'ui-stat-tone-primary';
            }

            if (str_contains($stat['label'], 'Penilaian')) {
                return 'ui-stat-tone-cyan';
            }

            return 'ui-stat-tone-neutral';
        };
    @endphp
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        @foreach ($statistik as $stat)
            <x-stat-card :label="$stat['label']" :value="$stat['nilai']" :caption="$stat['keterangan']" :icon="null"
                :tone="$toneStatistik($stat)" />
        @endforeach
    </div>

    <!-- TABS -->
    <div class="flex flex-wrap gap-2" data-tab-group>
        <button type="button" class="tab-btn active px-4 py-2 text-sm rounded-xl border border-transparent" data-tab="grafik">Grafik Performa</button>
        <button type="button" class="tab-btn px-4 py-2 text-sm rounded-xl border border-transparent" data-tab="absensi">Riwayat Absensi</button>
        <button type="button" class="tab-btn px-4 py-2 text-sm rounded-xl border border-transparent" data-tab="penilaian">Penilaian Akhir</button>
        <button type="button" class="tab-btn px-4 py-2 text-sm rounded-xl border border-transparent" data-tab="laporan">Laporan Harian</button>
    </div>

    <!-- TAB: GRAFIK -->
    <div id="tab-grafik" class="tab-content active space-y-5">
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-foreground">Kehadiran Mingguan</h3>
                <span class="px-2.5 py-1 bg-blue-50 text-komdigi-blue text-[11px] font-bold rounded-full border border-blue-100">{{ count($chartKehadiran['data']['labels'] ?? []) }} Minggu</span>
            </div>
            <div class="h-56">
                <canvas id="attendChart" data-chart='@json($chartKehadiran)'></canvas>
            </div>
        </div>
    </div>

    <!-- TAB: RIWAYAT ABSENSI -->
    <div id="tab-absensi" class="tab-content">
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-subtle flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <h3 class="font-bold text-foreground">Riwayat Absensi</h3>
                <div class="flex gap-2">
                    <select id="filterBulan" class="text-xs font-medium bg-surface border border-subtle text-foreground rounded-xl px-3 py-2 focus:outline-none focus:border-komdigi-cerulean">
                        <option value="all" selected>Semua Bulan</option>
                        @foreach ($opsiBulan as $opsi)
                            <option value="{{ $opsi['value'] }}">{{ $opsi['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left min-w-[700px]">
                    <thead>
                        <tr class="border-b border-subtle">
                            <th class="px-5 py-3 text-[11px] font-bold text-muted uppercase">Tanggal</th>
                            <th class="px-4 py-3 text-[11px] font-bold text-muted uppercase">Masuk</th>
                            <th class="px-4 py-3 text-[11px] font-bold text-muted uppercase">Pulang</th>
                            <th class="px-4 py-3 text-[11px] font-bold text-muted uppercase">Durasi</th>
                            <th class="px-4 py-3 text-[11px] font-bold text-muted uppercase">Status</th>
                        </tr>
                    </thead>
                    <tbody id="absensiTable">
                        @foreach ($absensi as $a)
                            <tr class="{{ $loop->last ? '' : 'border-b border-subtle' }} hover:bg-elevated" data-bulan="{{ $a['bulan_key'] }}">
                                <td class="px-5 py-3.5 text-sm text-foreground font-medium">{{ $a['tanggal'] }}</td>
                                <td class="px-4 py-3.5 text-sm text-foreground">{{ $a['masuk'] }}</td>
                                <td class="px-4 py-3.5 text-sm text-foreground">{{ $a['pulang'] }}</td>
                                <td class="px-4 py-3.5 text-sm text-foreground">{{ $a['durasi'] }}</td>
                                <td class="px-4 py-3.5"><span class="px-2.5 py-1 rounded-full {{ $a['badge'] }} text-[11px] font-bold">{{ $a['label'] }}</span></td>
                            </tr>
                        @endforeach
                        <tr id="absensiEmpty" class="hidden">
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-muted">Tidak ada data absensi untuk bulan ini.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB: RIWAYAT PENILAIAN -->
    <div id="tab-penilaian" class="tab-content">
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="font-bold text-foreground">Penilaian Akhir</h3>
                @if (auth()->user()->isPenguji())
                    <a href="{{ route('pembimbing.penilaianpeserta', ['peserta' => $peserta['id']]) }}" class="text-sm font-bold text-komdigi-blue hover:underline">Lihat Nilai Akhir</a>
                @endif
            </div>
            <div class="space-y-4">
                @forelse ($riwayatPenilaian as $rp)
                    <div class="p-5 rounded-2xl bg-surface border border-subtle">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-4">
                            <div>
                                <p class="text-sm font-bold text-foreground">{{ $rp['judul'] }}</p>
                                <p class="text-xs text-muted">{{ $rp['tanggal'] }} • oleh {{ $mentor['nama_gelar'] }}</p>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="text-2xl font-black text-amber-400">{{ $rp['skor'] }}</span>
                                <span class="text-xs text-muted">/ 100</span>
                            </div>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3 mb-4">
                            @foreach ($rp['kriteria'] as $k)
                                <div>
                                    <div class="flex justify-between text-xs mb-1">
                                        <span class="text-muted">{{ $k['nama'] }}</span>
                                        <span class="font-bold text-foreground">{{ $k['nilai'] }}</span>
                                    </div>
                                    <div class="h-1.5 bg-elevated rounded-full overflow-hidden">
                                        <div class="h-full {{ $k['bar'] }} rounded-full" style="width:{{ $k['persen'] }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="p-3.5 rounded-xl bg-surface border border-subtle">
                            <p class="text-xs text-foreground italic leading-relaxed">"{{ $rp['komentar'] }}"</p>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-muted text-center py-6">Peserta ini belum dinilai. Nilai akhir hanya diisi sekali oleh penguji.</p>
                @endforelse
            </div>
        </div>
    </div>
    <!-- TAB: LAPORAN HARIAN -->
    <div id="tab-laporan" class="tab-content space-y-5">
        <p class="text-xs text-muted flex items-center gap-1.5">
            <i data-lucide="info" class="w-3.5 h-3.5 shrink-0" aria-hidden="true"></i>
            Laporan harian disinkron otomatis dari aplikasi laporan — halaman ini hanya menampilkan.
        </p>
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="font-bold text-foreground">Laporan Harian</h3>
                <span class="px-2.5 py-1 bg-blue-50 text-komdigi-blue text-[11px] font-bold rounded-full border border-blue-100">
                    {{ count($laporanHarian) }} entri
                </span>
            </div>
            <div class="space-y-4">
                @forelse ($laporanHarian as $lp)
                    <div class="p-5 rounded-2xl bg-surface border border-subtle">
                        <div class="mb-2">
                            <p class="text-sm font-bold text-foreground">{{ $lp['judul'] }}</p>
                            <p class="text-xs text-muted mt-0.5">{{ $lp['tanggal'] }}</p>
                        </div>
                        <p class="text-sm text-foreground leading-relaxed whitespace-pre-line">{{ $lp['isi'] ?: '—' }}</p>
                    </div>
                @empty
                    <p class="text-sm text-muted text-center py-6">Belum ada laporan harian tersinkron untuk peserta ini.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
