@extends('layouts.admin')

@section('title', 'Manajemen Penilai')

@section('content')
    @php
        // Peta status -> class Tailwind statis (tanpa perakitan class dinamis).
        $statusBadges = [
            'aktif' => ['class' => 'bg-emerald-500/20 text-emerald-400 border-emerald-500/30', 'dot' => 'bg-emerald-400', 'label' => 'Aktif'],
            'nonaktif' => ['class' => 'bg-elevated text-muted border-subtle', 'dot' => '', 'label' => 'Nonaktif'],
        ];
        $semuaBaris = collect($pembimbing)->merge($penguji);
        $totalPembimbing = $paginationPembimbing['total'];
        $totalPenguji = $paginationPenguji['total'];
    @endphp

    <x-page-header eyebrow="Panel administrasi" title="Manajemen Penilai" description="Kelola pembimbing lapangan dan penguji yang menilai akhir peserta magang Kominfo 2026">
        <button type="button" data-action="open-modal" data-target="modalPenilai"
            data-modal-title="Tambah Penilai"
            class="ui-button inline-flex items-center gap-2 px-4 py-2.5 text-sm">
            <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
            Tambah Penilai
        </button>
    </x-page-header>

    <!-- Tab: Pembimbing / Penguji -->
    <div class="flex items-center gap-2" role="tablist" aria-label="Jenis penilai">
        <button type="button" role="tab" aria-selected="true" data-action="switch-tab" data-group="penilai" data-tab="pembimbing" data-title="Manajemen Penilai"
            class="tab-btn active px-4 py-2 text-sm font-semibold rounded-xl border border-subtle">Pembimbing ({{ $totalPembimbing }})</button>
        <button type="button" role="tab" aria-selected="false" data-action="switch-tab" data-group="penilai" data-tab="penguji" data-title="Manajemen Penilai"
            class="tab-btn px-4 py-2 text-sm font-semibold rounded-xl border border-subtle text-slate-400 hover:text-foreground">Penguji ({{ $totalPenguji }})</button>
    </div>

    <!-- PANEL: PEMBIMBING -->
    <div data-panel="pembimbing" data-group="penilai" class="space-y-4">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <x-stat-card label="Total Pembimbing" :value="$pembimbingStats['total']" icon="users-round" tone="ui-stat-tone-primary" />
            <x-stat-card label="Aktif" :value="$pembimbingStats['aktif']" icon="user-check"
                :tone="$pembimbingStats['aktif'] > 0 ? 'ui-stat-tone-success' : 'ui-stat-tone-neutral'" />
            <x-stat-card label="Peserta Dibimbing" :value="$pembimbingStats['peserta_dibimbing']" icon="user-round-check"
                :tone="$pembimbingStats['peserta_dibimbing'] > 0 ? 'ui-stat-tone-primary' : 'ui-stat-tone-neutral'" />
            <x-stat-card label="Rata-rata Skor" :value="$pembimbingStats['rata_skor']" icon="trending-up"
                :tone="$pembimbingStats['rata_skor'] >= 75 ? 'ui-stat-tone-success' : ($pembimbingStats['rata_skor'] >= 60 ? 'ui-stat-tone-warning' : ($pembimbingStats['rata_skor'] > 0 ? 'ui-stat-tone-danger' : 'ui-stat-tone-neutral'))" />
        </div>

        <div class="glass-card rounded-2xl p-4">
            <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold text-muted mb-1.5" for="searchInputPmb">Cari</label>
                    <input type="text" id="searchInputPmb" placeholder="Nama / NIP / Email..." class="form-input"
                        data-action="filter-table" data-table="pembimbingTable" data-key="search">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-muted mb-1.5" for="filterUnitPmb">Unit Kerja</label>
                    <select id="filterUnitPmb" class="form-input" data-action="filter-table" data-table="pembimbingTable" data-key="unit">
                        <option value="">Semua Unit</option>
                        @foreach ($unitOptions as $key => $unit)
                            <option value="{{ $key }}">{{ $unit }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-muted mb-1.5" for="filterStatusPmb">Status</label>
                    <select id="filterStatusPmb" class="form-input" data-action="filter-table" data-table="pembimbingTable" data-key="status">
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-muted mb-1.5" for="filterBebanPmb">Beban Bimbingan</label>
                    <select id="filterBebanPmb" class="form-input" data-action="filter-table" data-table="pembimbingTable" data-key="beban">
                        <option value="">Semua</option>
                        <option value="rendah">0–3 peserta</option>
                        <option value="sedang">4–6 peserta</option>
                        <option value="tinggi">7+ peserta</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" id="pembimbingTable">
                    <thead>
                        <tr class="border-b border-subtle">
                            <th class="text-left px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Pembimbing</th>
                            <th class="text-left px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">NIP / Unit</th>
                            <th class="text-center px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Peserta</th>
                            <th class="text-left px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Status</th>
                            <th class="text-right px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @include('fitur_admin.partials.penilai-rows', ['daftar' => $pembimbing, 'statusBadges' => $statusBadges, 'kosong' => 'Belum ada data pembimbing'])
                    </tbody>
                </table>
            </div>
            @include('fitur_admin.partials.tabel-pagination', ['pagination' => $paginationPembimbing, 'label' => 'pembimbing', 'param' => 'pmb_page'])
        </div>
    </div>

    <!-- PANEL: PENGUJI -->
    <div data-panel="penguji" data-group="penilai" class="space-y-4 hidden">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <x-stat-card label="Total Penguji" :value="$pengujiStats['total']" icon="shield-check" tone="ui-stat-tone-primary" />
            <x-stat-card label="Aktif" :value="$pengujiStats['aktif']" icon="user-check"
                :tone="$pengujiStats['aktif'] > 0 ? 'ui-stat-tone-success' : 'ui-stat-tone-neutral'" />
            <x-stat-card label="Peserta Diuji" :value="$pengujiStats['peserta_dibimbing']" icon="clipboard-check"
                :tone="$pengujiStats['peserta_dibimbing'] > 0 ? 'ui-stat-tone-primary' : 'ui-stat-tone-neutral'" />
            <x-stat-card label="Rata-rata Skor" :value="$pengujiStats['rata_skor']" icon="trending-up"
                :tone="$pengujiStats['rata_skor'] >= 75 ? 'ui-stat-tone-success' : ($pengujiStats['rata_skor'] >= 60 ? 'ui-stat-tone-warning' : ($pengujiStats['rata_skor'] > 0 ? 'ui-stat-tone-danger' : 'ui-stat-tone-neutral'))" />
        </div>

        <div class="glass-card rounded-2xl p-4">
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-semibold text-muted mb-1.5" for="searchInputPgj">Cari</label>
                    <input type="text" id="searchInputPgj" placeholder="Nama / NIP / Email..." class="form-input"
                        data-action="filter-table" data-table="pengujiTable" data-key="search">
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-muted mb-1.5" for="filterUnitPgj">Unit Kerja</label>
                    <select id="filterUnitPgj" class="form-input" data-action="filter-table" data-table="pengujiTable" data-key="unit">
                        <option value="">Semua Unit</option>
                        @foreach ($unitOptions as $key => $unit)
                            <option value="{{ $key }}">{{ $unit }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-[11px] font-semibold text-muted mb-1.5" for="filterStatusPgj">Status</label>
                    <select id="filterStatusPgj" class="form-input" data-action="filter-table" data-table="pengujiTable" data-key="status">
                        <option value="">Semua Status</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" id="pengujiTable">
                    <thead>
                        <tr class="border-b border-subtle">
                            <th class="text-left px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Penguji</th>
                            <th class="text-left px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">NIP / Unit</th>
                            <th class="text-center px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Peserta Ujian</th>
                            <th class="text-left px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Status</th>
                            <th class="text-right px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @include('fitur_admin.partials.penilai-rows', ['daftar' => $penguji, 'statusBadges' => $statusBadges, 'kosong' => 'Belum ada data penguji'])
                    </tbody>
                </table>
            </div>
            @include('fitur_admin.partials.tabel-pagination', ['pagination' => $paginationPenguji, 'label' => 'penguji', 'param' => 'pgj_page'])
        </div>
    </div>
@endsection

@push('modals')
    <!-- MODAL: Tambah Penilai -->
    <div id="modalPenilai" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
        <div class="absolute inset-0 modal-overlay" data-action="close-modal" data-target="modalPenilai"></div>
        <div class="relative glass-strong rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto border border-subtle">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-black text-foreground" data-modal-title-slot>Tambah Penilai</h3>
                    <button type="button" data-action="close-modal" data-target="modalPenilai"
                        class="w-8 h-8 rounded-full bg-elevated flex items-center justify-center hover:bg-elevated transition">
                        <i data-lucide="x" class="w-4 h-4 text-foreground" aria-hidden="true"></i>
                    </button>
                </div>
                <form class="space-y-4" method="POST" action="{{ route('admin.penilai.store') }}" data-modal-form>
                    @csrf
                    {{-- Kode penilai (PMB-/PGJ-…). Kosong = tambah baru; terisi = edit. --}}
                    <input type="hidden" name="id" value="{{ old('id') }}">
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="penilaiRole">Peran Penilai</label>
                            <select id="penilaiRole" name="role" class="form-input" required>
                                <option value="pembimbing" @selected(old('role', 'pembimbing') === 'pembimbing')>Pembimbing — membimbing &amp; memantau aktivitas peserta</option>
                                <option value="penguji" @selected(old('role') === 'penguji')>Penguji — memberi nilai akhir magang</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="penilaiNama">Nama Lengkap &amp; Gelar</label>
                            <input type="text" id="penilaiNama" name="nama" class="form-input"
                                placeholder="Contoh: Budi Santoso, S.Kom" value="{{ old('nama') }}" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="penilaiNip">NIP</label>
                            <input type="text" id="penilaiNip" name="nip" class="form-input" placeholder="NIP"
                                value="{{ old('nip') }}" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="penilaiEmail">Email</label>
                            <input type="email" id="penilaiEmail" name="email" class="form-input"
                                placeholder="email@example.com" value="{{ old('email') }}" required>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="penilaiHp">No. HP</label>
                            <input type="tel" id="penilaiHp" name="hp" class="form-input" placeholder="08xxxxxxxxxx"
                                value="{{ old('hp') }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="penilaiUnit">Unit Kerja</label>
                            <select id="penilaiUnit" name="unit" class="form-input" required>
                                <option value="">Pilih unit</option>
                                @foreach ($unitOptions as $key => $unit)
                                    <option value="{{ $unit }}" @selected(old('unit') === $unit)>{{ $unit }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="penilaiJabatan">Jabatan</label>
                            <input type="text" id="penilaiJabatan" name="jabatan" class="form-input"
                                placeholder="Contoh: Analis Kebijakan" value="{{ old('jabatan') }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="penilaiStatus">Status</label>
                            <select id="penilaiStatus" name="status" class="form-input" required>
                                <option value="aktif" @selected(old('status', 'aktif') === 'aktif')>Aktif</option>
                                <option value="nonaktif" @selected(old('status') === 'nonaktif')>Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="pt-4">
                        <button type="submit" class="ui-button w-full py-3 text-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL per baris: Assign & Detail (kedua tab) -->
    @foreach ($semuaBaris as $p)
        @php
            $isPengujiBaris = $p['role'] === 'penguji';
            $labelPeran = $isPengujiBaris ? 'Penguji' : 'Pembimbing';
            $fieldPeran = $isPengujiBaris ? 'penguji_id' : 'pembimbing_id';
            $assignUrl = $isPengujiBaris ? route('admin.penguji.assign') : route('admin.pembimbing.assign');
            $unassignUrl = $isPengujiBaris ? route('admin.penguji.unassign') : route('admin.pembimbing.unassign');
            $performa = $p['jumlah_peserta'] === 0 ? '—' : ((float) $p['skor'] >= 4.3 ? 'Baik' : ((float) $p['skor'] >= 4 ? 'Cukup' : '—'));
            $idAssign = 'modalAssign-' . $p['id'];
        @endphp

        <!-- MODAL: Assign / Unassign Peserta -->
        <div id="{{ $idAssign }}" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
            <div class="absolute inset-0 modal-overlay" data-action="close-modal" data-target="{{ $idAssign }}"></div>
            <div class="relative glass-strong rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto border border-subtle">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-5">
                        <h3 class="text-lg font-black text-foreground" data-modal-title-slot>Assign / Unassign Peserta</h3>
                        <button type="button" data-action="close-modal" data-target="{{ $idAssign }}"
                            class="w-8 h-8 rounded-full bg-elevated flex items-center justify-center hover:bg-elevated transition">
                            <i data-lucide="x" class="w-4 h-4 text-foreground" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="text-sm text-muted mb-4">{{ $labelPeran }}: <span data-modal-desc-slot
                            class="text-foreground font-semibold">{{ $p['nama'] }}</span></p>

                    <div class="mb-4">
                        <p class="text-xs font-semibold text-muted mb-2">Peserta {{ $isPengujiBaris ? 'yang diuji' : 'yang dibimbing' }} saat ini</p>
                        <div class="space-y-2 max-h-40 overflow-y-auto">
                            @forelse ($p['terassign'] as $ps)
                                <form method="POST" action="{{ $unassignUrl }}"
                                    class="flex items-center justify-between bg-surface rounded-xl px-3 py-2 border border-subtle">
                                    @csrf
                                    <input type="hidden" name="{{ $fieldPeran }}" value="{{ $p['id'] }}">
                                    <input type="hidden" name="peserta_id" value="{{ $ps['id'] }}">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-komdigi-blue/30 flex items-center justify-center text-[10px] font-bold text-white">{{ strtoupper(substr($ps['nama'], 0, 2)) }}</div>
                                        <span class="text-sm text-foreground">{{ $ps['nama'] }}</span>
                                    </div>
                                    <button type="submit"
                                        class="text-xs text-rose-400 hover:text-rose-300 font-semibold">Unassign</button>
                                </form>
                            @empty
                                <p class="text-xs text-muted bg-surface rounded-xl px-3 py-2 border border-subtle">Belum
                                    ada peserta yang di-assign.</p>
                            @endforelse
                        </div>
                    </div>

                    <form method="POST" action="{{ $assignUrl }}" data-modal-form>
                        @csrf
                        <input type="hidden" name="{{ $fieldPeran }}" value="{{ $p['id'] }}">
                        <div class="mb-5">
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="assignPeserta-{{ $p['id'] }}">Tambah Peserta</label>
                            <select id="assignPeserta-{{ $p['id'] }}" name="peserta_id" class="form-input" required>
                                <option value="">Pilih peserta yang belum di-assign</option>
                                @foreach ($p['tersedia'] as $ps)
                                    <option value="{{ $ps['id'] }}">{{ $ps['nama'] }} – {{ $ps['id'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="ui-button w-full py-3 text-white text-sm">Simpan</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- MODAL: Detail & Performa -->
        <div id="modalDetail-{{ $p['id'] }}" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
            <div class="absolute inset-0 modal-overlay" data-action="close-modal" data-target="modalDetail-{{ $p['id'] }}"></div>
            <div class="relative glass-strong rounded-2xl shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto border border-subtle">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 class="text-lg font-black text-foreground">Detail &amp; Performa {{ $labelPeran }}</h3>
                        <button type="button" data-action="close-modal" data-target="modalDetail-{{ $p['id'] }}"
                            class="w-8 h-8 rounded-full bg-elevated flex items-center justify-center hover:bg-elevated transition">
                            <i data-lucide="x" class="w-4 h-4 text-foreground" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="flex items-center gap-4 mb-5">
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br {{ $p['gradient'] }} flex items-center justify-center text-white text-xl font-black">{{ $p['initial'] }}</div>
                        <div>
                            <h4 class="text-xl font-black text-foreground">{{ $p['nama'] }}</h4>
                            <p class="text-sm text-muted">{{ $p['unit'] }} · {{ $labelPeran }} · {{ ucfirst($p['status']) }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3 mb-5">
                        <div class="bg-surface rounded-xl p-4 border border-subtle text-center">
                            <p class="text-2xl font-black text-komdigi-cerulean">{{ $p['jumlah_peserta'] }}</p>
                            <p class="text-[11px] text-muted">{{ $isPengujiBaris ? 'Peserta Diuji' : 'Peserta Dibimbing' }}</p>
                        </div>
                        <div class="bg-surface rounded-xl p-4 border border-subtle text-center">
                            <p class="text-2xl font-black text-amber-400">{{ $p['jumlah_peserta'] > 0 ? $p['skor'] : '—' }}</p>
                            <p class="text-[11px] text-muted">Rata-rata Skor</p>
                        </div>
                        <div class="bg-surface rounded-xl p-4 border border-subtle text-center">
                            <p class="text-2xl font-black text-emerald-400">{{ $performa }}</p>
                            <p class="text-[11px] text-muted">Performa</p>
                        </div>
                    </div>
                    <div class="bg-surface rounded-xl p-4 border border-subtle mb-4">
                        <p class="text-xs font-semibold text-muted mb-3">Daftar Peserta {{ $isPengujiBaris ? 'Ujian' : 'Bimbingan' }}</p>
                        <div class="space-y-2">
                            @forelse ($p['bimbingan'] as $b)
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-komdigi-blue/30 flex items-center justify-center text-[10px] font-bold text-white">{{ $b['initial'] }}</div>
                                        <span class="text-sm text-foreground">{{ $b['nama'] }}</span>
                                    </div>
                                    <span class="text-xs text-amber-400 font-bold">{{ $b['skor'] }}</span>
                                </div>
                            @empty
                                <p class="text-xs text-muted">Belum ada peserta yang ditugaskan.</p>
                            @endforelse
                        </div>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div class="bg-surface rounded-xl p-3 border border-subtle">
                            <p class="text-[11px] text-muted">Email</p>
                            <p class="text-sm text-foreground">{{ $p['email'] }}</p>
                        </div>
                        <div class="bg-surface rounded-xl p-3 border border-subtle">
                            <p class="text-[11px] text-muted">NIP</p>
                            <p class="text-sm text-foreground">{{ $p['nip'] }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    @include('layouts.admin.modal-delete', [
        'route' => route('admin.penilai.delete'),
        'field' => 'id',
        'label' => 'penilai',
    ])
@endpush
