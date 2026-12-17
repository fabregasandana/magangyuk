@extends('layouts.dashboardUser')

@section('title', 'Laporan Harian')

@section('content')
    <div class="space-y-6 text-foreground">

        <x-page-header eyebrow="Aktivitas harian" title="Laporan Harian"
            description="Catatan aktivitas yang terkirim dari website laporan harian" />

        @if ($bulanOptions !== [])
            <form method="GET" action="{{ route('peserta.laporan-harian') }}" class="flex items-center gap-3 w-fit">
                <label for="bulan" class="text-xs font-semibold text-muted uppercase tracking-wide">Bulan</label>
                <select id="bulan" name="bulan" data-action="auto-submit"
                        class="glass px-4 py-2.5 rounded-xl text-sm font-semibold text-foreground border border-subtle focus:outline-none focus:ring-2 focus:ring-komdigi-cerulean/50 appearance-none cursor-pointer bg-transparent">
                    @foreach ($bulanOptions as $bulan)
                        <option class="bg-surface" value="{{ $bulan }}" @selected($bulan === $bulanAktif)>{{ $bulan }}</option>
                    @endforeach
                </select>
                <noscript>
                    <button type="submit" class="ui-button px-4 py-2.5 text-sm">Filter</button>
                </noscript>
            </form>
        @endif

        <!-- Daftar Laporan Harian -->
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="px-5 py-4 border-b border-subtle flex items-center justify-between">
                <h3 class="font-bold text-foreground">Daftar Laporan</h3>
                <span class="text-xs font-medium text-muted">{{ $bulanAktif ?: '—' }}</span>
            </div>
            <div class="divide-y divide-subtle">
                @forelse ($items as $item)
                    <div class="px-5 py-4">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-elevated border border-subtle flex flex-col items-center justify-center shrink-0">
                                <span class="text-[9px] font-bold text-muted uppercase">{{ $item['bulan'] }}</span>
                                <span class="text-sm font-black text-foreground">{{ $item['tgl'] }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-bold text-foreground">{{ $item['judul'] }}</p>
                                    <span class="px-2.5 py-0.5 bg-elevated text-muted text-[10px] font-bold rounded-full border border-subtle">{{ $item['hari'] }}</span>
                                    @if ($item['status'] === 'disetujui')
                                        <span class="px-2.5 py-0.5 bg-emerald-500/20 text-emerald-400 text-[11px] font-bold rounded-full">{{ $item['label'] }}</span>
                                    @elseif ($item['status'] === 'menunggu')
                                        <span class="px-2.5 py-0.5 bg-amber-500/20 text-amber-400 text-[11px] font-bold rounded-full">{{ $item['label'] }}</span>
                                    @else
                                        <span class="px-2.5 py-0.5 bg-elevated text-muted text-[11px] font-bold rounded-full border border-subtle">{{ $item['label'] }}</span>
                                    @endif
                                </div>
                                <div class="mt-1.5 text-sm text-muted leading-relaxed whitespace-pre-line">{{ str($item['isi'])->limit(220) }}</div>
                                @if ($item['sumber'] === \App\Models\Laporan::SUMBER_DUMMY)
                                    <p class="mt-1 text-[10px] uppercase tracking-wide text-slate-500">Data contoh</p>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="px-5 py-8 text-center text-sm text-muted">Belum ada laporan harian pada bulan ini.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
