@extends('layouts.pembimbing')

@section('title', 'Dashboard Pembimbing')

@section('content')
    @php
        $isPenguji = auth()->user()?->isPenguji() ?? false;
    @endphp
    <div class="space-y-6 text-foreground">
        @include('layouts.dashboard-hero', [
            'kicker' => $isPenguji ? 'Ruang penilianan' : 'Ruang bimbingan',
            'title' => 'Halo, ' . $mentor['nama_gelar'],
            'description' => $isPenguji
                ? 'Pantau peserta ujian Anda dan simpan nilai akhir di penghujung periode magang.'
                : 'Dampingi peserta bimbinganmu: pantau progres peserta dan jaga ritme setiap minggu.',
            'meta' => [
                ['icon' => 'building-2', 'label' => $mentor['unit_penempatan']],
                ['icon' => 'calendar-days', 'label' => now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('l, j F Y')],
                ['icon' => 'clock', 'label' => now()->timezone('Asia/Jakarta')->format('H.i') . ' WIB'],
            ],
            'mini' => [
                ['label' => 'Peserta bimbingan', 'value' => $jumlahPeserta],
                ['label' => 'Laporan harian', 'value' => $ringkasan['laporan_harian']],
                ['label' => 'Butuh perhatian', 'value' => $ringkasan['perhatian']],
                ['label' => 'Rata-rata skor', 'value' => $ringkasan['rata_skor']],
            ],
        ])

        <div class="grid grid-cols-2 gap-4 xl:grid-cols-4" data-stagger>
            <section class="glass-card ui-stat ui-stat-featured rounded-2xl p-4 sm:p-5" aria-label="Peserta bimbingan">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-muted">Peserta Bimbingan</p>
                    <i data-lucide="users-round" class="w-5 h-5 shrink-0 text-primary" aria-hidden="true"></i>
                </div>
                <p class="ui-stat-value text-3xl font-semibold tabular-nums"><span data-counter="{{ $jumlahPeserta }}">{{ $jumlahPeserta }}</span></p>
                <p class="mt-2 text-xs leading-relaxed text-muted">{{ $ringkasan['aktif'] }} Aktif · {{ $ringkasan['selesai'] }} Selesai</p>
            </section>
            <section class="glass-card ui-stat rounded-2xl p-4 sm:p-5 {{ $ringkasan['laporan_harian'] > 0 ? 'ui-stat-tone-primary' : 'ui-stat-tone-neutral' }}" aria-label="Laporan harian">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-muted">Laporan Harian</p>
                    <i data-lucide="file-text" class="w-5 h-5 shrink-0 text-primary" aria-hidden="true"></i>
                </div>
                <p class="ui-stat-value text-3xl font-semibold tabular-nums"><span data-counter="{{ $ringkasan['laporan_harian'] }}">{{ $ringkasan['laporan_harian'] }}</span></p>
                <p class="mt-2 text-xs leading-relaxed text-muted">entri tersinkron dari aplikasi laporan</p>
            </section>
            <section class="glass-card ui-stat rounded-2xl p-4 sm:p-5 ui-stat-tone-warning" aria-label="Peserta butuh perhatian">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-muted">Butuh Perhatian</p>
                    <i data-lucide="circle-alert" class="w-5 h-5 shrink-0 text-primary" aria-hidden="true"></i>
                </div>
                <p class="ui-stat-value text-3xl font-semibold tabular-nums"><span data-counter="{{ $ringkasan['perhatian'] }}">{{ $ringkasan['perhatian'] }}</span></p>
                <p class="mt-2 text-xs leading-relaxed text-muted">Kehadiran / skor rendah</p>
            </section>
            <section class="glass-card ui-stat rounded-2xl p-4 sm:p-5 {{ $ringkasan['rata_skor'] >= 75 ? 'ui-stat-tone-success' : ($ringkasan['rata_skor'] >= 60 ? 'ui-stat-tone-warning' : ($ringkasan['rata_skor'] > 0 ? 'ui-stat-tone-danger' : 'ui-stat-tone-neutral')) }}" aria-label="Rata-rata skor">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <p class="text-sm font-medium text-muted">Rata-rata Skor</p>
                    <i data-lucide="trending-up" class="w-5 h-5 shrink-0 text-accent" aria-hidden="true"></i>
                </div>
                <p class="ui-stat-value text-3xl font-semibold tabular-nums">{{ $ringkasan['rata_skor'] }}</p>
                <p class="mt-2 text-xs leading-relaxed text-muted">{{ $deltaSkor }}</p>
            </section>
        </div>

        @if($isPenguji)
            {{-- Dashboard penguji: fokus penilaian akhir. --}}
            <div class="grid gap-5 xl:grid-cols-3" data-stagger>
                <section class="glass-card min-w-0 rounded-2xl p-5 sm:p-6 xl:col-span-3" aria-labelledby="penilaian-queue-heading">
                    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="ui-eyebrow">Penilaian</p>
                            <h2 id="penilaian-queue-heading" class="mt-2 text-lg font-semibold">Peserta Belum Dinilai</h2>
                            <p class="mt-1 text-sm text-muted">Berikan nilai akhir per kriteria sebelum akhir periode.</p>
                        </div>
                        <span class="rounded-lg border border-subtle bg-elevated px-3 py-1.5 text-sm font-medium tabular-nums text-primary">{{ $penilaianPenguji['belum'] }} peserta</span>
                    </div>
                    <ul class="space-y-3">
                        @forelse ($penilaianPenguji['belum_list'] as $p)
                            <li class="flex flex-wrap items-center gap-3 rounded-xl border border-subtle bg-elevated p-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary text-xs font-semibold text-white">{{ $p['inisial'] }}</div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-medium break-words">{{ $p['nama'] }}</p>
                                    <p class="mt-1 text-xs text-muted">{{ $p['id_peserta'] }} · {{ $p['unit'] }}</p>
                                </div>
                                <a href="{{ route('pembimbing.penilaianpeserta', ['peserta' => $p['id']]) }}" class="ui-button inline-flex shrink-0 items-center justify-center gap-2 px-4 py-2 text-xs">
                                    <i data-lucide="star" class="w-4 h-4" aria-hidden="true"></i>
                                    Beri penilaian
                                </a>
                            </li>
                        @empty
                            <li class="flex items-center gap-3 rounded-xl border border-dashed border-subtle p-5 text-sm text-muted">
                                <i data-lucide="circle-check" class="w-5 h-5 shrink-0 text-accent" aria-hidden="true"></i>
                                Semua peserta sudah dinilai. Terima kasih!
                            </li>
                        @endforelse
                    </ul>
                    <a href="{{ route('pembimbing.penilaianpeserta') }}" class="ui-button-secondary mt-5 inline-flex w-full items-center justify-center gap-2 px-4 py-3 text-sm">
                        Buka halaman penilaian
                        <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                    </a>
                </section>

            </div>
        @else
            {{-- Dashboard pembimbing: panel laporan harian dihapus, data tetap ada di halaman masing-masing. --}}
        @endif

        <div class="grid gap-5 xl:grid-cols-3">
        <section class="glass-card rounded-2xl p-5 sm:p-6 xl:col-span-3" aria-labelledby="attention-heading" data-reveal>
            <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <i data-lucide="circle-alert" class="w-5 h-5 mt-0.5 shrink-0 text-primary" aria-hidden="true"></i>
                    <div>
                        <h2 id="attention-heading" class="text-base font-semibold">Peserta Butuh Perhatian</h2>
                        <p class="mt-1 text-sm text-muted">Kehadiran rendah atau skor di bawah ambang</p>
                    </div>
                </div>
                <span class="rounded-lg border border-subtle bg-elevated px-3 py-1.5 text-xs font-medium">{{ count($perluPerhatian) }} Peserta</span>
            </div>
            <div class="grid gap-4 lg:grid-cols-2">
                @forelse ($perluPerhatian as $p)
                    <article class="flex flex-wrap items-center gap-3 rounded-xl border border-subtle bg-elevated p-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-primary text-sm font-semibold text-white">{{ $p['inisial'] }}</div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold break-words">{{ $p['nama'] }}</h3>
                            <p class="mt-1 text-xs text-muted">{{ $p['id_peserta'] }} · Kehadiran {{ $p['kehadiran'] }}%</p>
                            @if ($p['catatan'])
                                <p class="mt-2 flex items-start gap-1.5 text-xs text-foreground">
                                    <i data-lucide="circle-alert" class="w-3.5 h-3.5 shrink-0 text-primary" aria-hidden="true"></i>
                                    {{ $p['catatan'] }}
                                </p>
                            @endif
                        </div>
                        <a href="{{ route('pembimbing.detailpeserta', $p['id']) }}" class="inline-flex shrink-0 items-center gap-1.5 py-2 text-xs font-medium text-primary hover:underline" aria-label="Detail peserta {{ $p['nama'] }}">
                            Detail <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                        </a>
                    </article>
                @empty
                    <div class="flex items-center gap-3 rounded-xl border border-dashed border-subtle p-5 text-sm text-muted lg:col-span-2">
                        <i data-lucide="circle-check" class="w-5 h-5 shrink-0 text-accent" aria-hidden="true"></i>
                        Tidak ada peserta yang butuh perhatian.
                    </div>
                @endforelse
            </div>
        </section>
        </div>

        <section
            class="glass-card rounded-2xl p-5 sm:p-6"
            aria-labelledby="participants-heading"
            data-reveal
            x-data="{
                q: '',
                filter: 'semua',
                matches(el) {
                    const hay = (el.dataset.searchText || '').toLowerCase();
                    return (this.filter === 'semua' || this.filter === el.dataset.searchStatus) && hay.includes(this.q.toLowerCase().trim());
                },
                visibleCount() {
                    return [...this.$root.querySelectorAll('[data-peserta-card]')].filter((el) => this.matches(el)).length;
                },
            }"
        >
            <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="dash-icon-tile"><i data-lucide="users-round" class="w-4 h-4" aria-hidden="true"></i></span>
                    <div>
                        <h2 id="participants-heading" class="dash-card-title">Daftar Peserta Bimbingan</h2>
                        <p class="dash-card-subtitle">Cari peserta atau saring berdasarkan status bimbingan.</p>
                    </div>
                </div>
                <span class="chip"><span x-text="visibleCount()">0</span> / {{ count($pesertaSorot) }} peserta</span>
            </div>

            <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <label class="dash-search block w-full lg:max-w-xs">
                    <span class="sr-only">Cari peserta bimbingan</span>
                    <i data-lucide="search" class="w-4 h-4" aria-hidden="true"></i>
                    <input type="search" class="form-input" placeholder="Cari nama, ID, atau institusi…" x-model="q" autocomplete="off">
                </label>
                <div class="chip-row" role="group" aria-label="Saring status peserta">
                    <button type="button" class="chip" @click="filter = 'semua'" :aria-pressed="filter === 'semua' ? 'true' : 'false'">Semua</button>
                    <button type="button" class="chip" @click="filter = 'aktif'" :aria-pressed="filter === 'aktif' ? 'true' : 'false'">Aktif</button>
                    <button type="button" class="chip" @click="filter = 'perhatian'" :aria-pressed="filter === 'perhatian' ? 'true' : 'false'">Butuh perhatian</button>
                    <button type="button" class="chip" @click="filter = 'selesai'" :aria-pressed="filter === 'selesai' ? 'true' : 'false'">Selesai</button>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
                @forelse ($pesertaSorot as $p)
                    @php
                        $haystack = mb_strtolower(implode(' ', array_filter([
                            $p['nama'],
                            $p['id_peserta'],
                            $p['institusi'] ?? '',
                            $p['gaya']['label'] ?? '',
                        ])));
                    @endphp
                    <article
                        class="min-w-0 rounded-xl border bg-elevated p-4 {{ $p['status'] === 'perhatian' ? 'border-rose-500/30' : 'border-subtle' }}"
                        data-peserta-card
                        data-search-text="{{ $haystack }}"
                        data-search-status="{{ $p['status'] }}"
                        x-show="matches($el)"
                    >
                        <div class="mb-5 flex items-center gap-3">
                            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-primary text-sm font-semibold text-white">{{ $p['inisial'] }}</div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-semibold break-words">{{ $p['nama'] }}</h3>
                                <p class="mt-1 text-xs text-muted">{{ $p['id_peserta'] }}</p>
                            </div>
                        </div>
                        <div class="mb-2 flex items-center justify-between text-sm">
                            <span class="text-muted">Skor</span>
                            <span class="font-semibold tabular-nums">{{ $p['skor'] }}</span>
                        </div>
                        <div class="mb-4 h-1.5 overflow-hidden rounded-full bg-surface" role="progressbar" aria-label="Skor {{ $p['nama'] }}" aria-valuenow="{{ $p['skor'] }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full origin-left rounded-full bg-primary" data-progress="{{ $p['skor'] }}" style="width: {{ $p['skor'] }}%"></div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <p class="text-muted">Kehadiran <span class="font-medium text-foreground">{{ $p['kehadiran'] }}%</span></p>
                            <span class="inline-flex items-center gap-1.5 rounded-md border border-subtle bg-surface px-2 py-1 font-medium">
                                @if ($p['status'] === 'perhatian')
                                    <i data-lucide="circle-alert" class="w-3.5 h-3.5 text-primary" aria-hidden="true"></i>
                                @endif
                                {{ $p['gaya']['label'] }}
                            </span>
                        </div>
                        <div class="mt-5 grid grid-cols-2 gap-2">
                            <a href="{{ route('pembimbing.detailpeserta', $p['id']) }}" class="ui-button-secondary inline-flex items-center justify-center px-3 py-2.5 text-xs" aria-label="Detail peserta {{ $p['nama'] }}">Detail</a>
                            @if ($isPenguji)
                                <a href="{{ route('pembimbing.penilaianpeserta', ['peserta' => $p['id']]) }}" class="ui-button-secondary inline-flex items-center justify-center px-3 py-2.5 text-xs" aria-label="Nilai peserta {{ $p['nama'] }}">Nilai</a>
                            @else
                                <a href="{{ route('pembimbing.absensi') }}" class="ui-button-secondary inline-flex items-center justify-center px-3 py-2.5 text-xs" aria-label="Absensi peserta {{ $p['nama'] }}">Absensi</a>
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-subtle p-5 text-sm text-muted sm:col-span-2 2xl:col-span-4">Belum ada peserta bimbingan.</p>
                @endforelse
                <p class="rounded-xl border border-dashed border-subtle p-5 text-sm text-muted sm:col-span-2 2xl:col-span-4" x-show="visibleCount() === 0" x-cloak>
                    Tidak ada peserta yang cocok dengan pencarian atau filter ini.
                </p>
            </div>
            <div class="mt-5 border-t border-subtle pt-4">
                <a href="{{ route('pembimbing.peserta') }}" class="inline-flex items-center gap-2 py-1 text-sm font-medium text-primary hover:underline">
                    Lihat semua peserta
                    <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                </a>
            </div>
        </section>

    </div>
@endsection
