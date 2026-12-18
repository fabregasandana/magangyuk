@extends('layouts.admin')

@section('title', 'Fitur Pendukung Admin')

@section('content')
    @php
        $aksiOptions = array_values(array_unique(array_column($logs, 'aksi')));
        sort($aksiOptions);
        $timeoutOptions = ['30 menit', '1 jam', '2 jam'];
        $keamanan = $pengaturan['keamanan'];
    @endphp

    <x-page-header eyebrow="Panel administrasi" title="Fitur Pendukung Admin" title-id="pageTitle" description="Log aktivitas, role, dan pengaturan sistem">
        <div class="flex items-center gap-3 glass px-4 py-2.5 rounded-2xl">
            <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
            <div class="text-right">
                <p class="text-sm font-bold text-foreground" id="current-date">&nbsp;</p>
                <p class="text-xs text-muted font-medium tabular-nums" id="current-time">&nbsp;</p>
            </div>
        </div>
    </x-page-header>

    <!-- Horizontal Tabs -->
    <div class="flex flex-wrap gap-2">
        <button type="button" data-action="switch-tab" data-group="fp" data-tab="log"
            data-title="{{ $sectionTitles['log'] }}"
            class="nav-tab active px-4 py-2 text-xs font-semibold rounded-xl border border-subtle text-foreground"><i data-lucide="clipboard-list" class="w-4 h-4 inline-block align-middle" aria-hidden="true"></i> Log Aktivitas</button>
        <button type="button" data-action="switch-tab" data-group="fp" data-tab="role"
            data-title="{{ $sectionTitles['role'] }}"
            class="nav-tab px-4 py-2 text-xs font-semibold rounded-xl border border-subtle text-foreground"><i data-lucide="key-round" class="w-4 h-4 inline-block align-middle" aria-hidden="true"></i> Role &amp; Permission</button>
        <button type="button" data-action="switch-tab" data-group="fp" data-tab="bidang"
            class="nav-tab px-4 py-2 text-xs font-semibold rounded-xl border border-subtle text-foreground"><i data-lucide="network" class="w-4 h-4 inline-block align-middle" aria-hidden="true"></i> Bidang</button>
        <button type="button" data-action="switch-tab" data-group="fp" data-tab="pengaturan"
            data-title="{{ $sectionTitles['pengaturan'] }}"
            class="nav-tab px-4 py-2 text-xs font-semibold rounded-xl border border-subtle text-foreground"><i data-lucide="settings" class="w-4 h-4 inline-block align-middle" aria-hidden="true"></i> Pengaturan</button>
    </div>

    <!-- ==================== SECTION: LOG AKTIVITAS ==================== -->
    <div id="sec-log" data-panel="log" data-group="fp" class="tab-panel active space-y-5">
        <div class="glass-card rounded-2xl p-5">
            <div class="flex flex-col lg:flex-row lg:items-center gap-3">
                <div class="relative flex-1">
                    <i data-lucide="search" class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-muted" aria-hidden="true"></i>
                    <input type="text" placeholder="Cari aktivitas..." aria-label="Cari aktivitas"
                        data-action="filter-table" data-table="logTable" data-key="search"
                        class="w-full pl-10 pr-4 py-2.5 text-sm bg-surface border border-subtle rounded-xl text-foreground placeholder:text-muted focus:outline-none focus:border-komdigi-cerulean">
                </div>
                <select data-action="filter-table" data-table="logTable" data-key="aksi" aria-label="Filter aksi"
                    class="text-xs bg-surface border border-subtle text-foreground rounded-xl px-3 py-2.5">
                    <option value="">Semua Aksi</option>
                    @foreach ($aksiOptions as $aksi)
                        <option value="{{ strtolower($aksi) }}">{{ ucfirst(strtolower($aksi)) }}</option>
                    @endforeach
                </select>
                <select data-action="filter-table" data-table="logTable" data-key="role" aria-label="Filter role"
                    class="text-xs bg-surface border border-subtle text-foreground rounded-xl px-3 py-2.5">
                    <option value="">Semua Role</option>
                    @foreach ($roles as $r)
                        <option value="{{ $r['nama'] }}">{{ $r['nama'] }}</option>
                    @endforeach
                </select>
                <form action="{{ route('admin.feature.export-log') }}" method="POST" class="inline-flex">
                    @csrf
                    <button type="submit"
                        class="inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold text-foreground bg-surface border border-subtle rounded-xl hover:bg-elevated">
                        <i data-lucide="download" class="w-4 h-4" aria-hidden="true"></i> Export</button>
                </form>
            </div>
        </div>
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left" id="logTable">
                    <thead>
                        <tr class="border-b border-subtle text-[11px] uppercase tracking-wider text-muted">
                            <th class="px-5 py-3.5 font-semibold">Waktu</th>
                            <th class="px-4 py-3.5 font-semibold">User</th>
                            <th class="px-4 py-3.5 font-semibold">Role</th>
                            <th class="px-4 py-3.5 font-semibold">Aksi</th>
                            <th class="px-4 py-3.5 font-semibold">Deskripsi</th>
                            <th class="px-4 py-3.5 font-semibold">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr class="table-row {{ $loop->last ? '' : 'border-b border-subtle' }}" data-row
                                data-aksi="{{ strtolower($log['aksi']) }}" data-role="{{ $log['role'] }}">
                                <td class="px-5 py-3.5 text-xs text-muted whitespace-nowrap">{{ $log['waktu'] }}</td>
                                <td class="px-4 py-3.5 text-sm font-semibold text-foreground">{{ $log['user'] }}</td>
                                <td class="px-4 py-3.5 text-[11px] text-foreground">{{ $log['role'] }}</td>
                                <td class="px-4 py-3.5"><span
                                        class="px-2 py-0.5 rounded-md text-[10px] font-bold {{ $log['aksi_class'] }}">{{ $log['aksi'] }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-sm text-foreground">{{ $log['deskripsi'] }}</td>
                                <td class="px-4 py-3.5 text-xs text-muted font-mono">{{ $log['ip'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-sm text-muted">Belum ada log aktivitas</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <!-- Pagination -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-5 py-4 border-t border-subtle">
                <p class="text-xs text-muted">
                    @if ($logMeta['total'] === 0)
                        Menampilkan 0 dari 0 log
                    @else
                        Menampilkan {{ $logPagination['dari'] }}–{{ $logPagination['sampai'] }} dari
                        {{ number_format($logMeta['total'], 0, ',', '.') }} log
                    @endif
                </p>
                <nav class="flex items-center gap-1.5" aria-label="Navigasi halaman log aktivitas">
                    @if ($logPagination['halaman_aktif'] > 1)
                        <a href="{{ route('admin.feature-pendukung', ['page' => $logPagination['halaman_aktif'] - 1]) }}"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-surface text-muted text-xs font-bold hover:bg-elevated"
                            aria-label="Halaman sebelumnya">
                            <i data-lucide="chevron-left" class="w-4 h-4" aria-hidden="true"></i>
                        </a>
                    @else
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-surface text-muted/40 text-xs font-bold cursor-not-allowed"
                            aria-label="Halaman sebelumnya" aria-disabled="true">
                            <i data-lucide="chevron-left" class="w-4 h-4" aria-hidden="true"></i>
                        </span>
                    @endif

                    @php
                        $mulaiHalaman = max(1, $logPagination['halaman_aktif'] - 2);
                        $akhirHalaman = min($logPagination['jumlah_halaman'], $logPagination['halaman_aktif'] + 2);
                    @endphp

                    @if ($mulaiHalaman > 1)
                        <a href="{{ route('admin.feature-pendukung', ['page' => 1]) }}"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-surface text-muted text-xs font-bold hover:bg-elevated">1</a>
                        @if ($mulaiHalaman > 2)
                            <span class="px-1 text-xs text-muted" aria-hidden="true">…</span>
                        @endif
                    @endif

                    @for ($halaman = $mulaiHalaman; $halaman <= $akhirHalaman; $halaman++)
                        @if ($halaman === $logPagination['halaman_aktif'])
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-komdigi-blue text-white text-xs font-bold"
                                aria-current="page">{{ $halaman }}</span>
                        @else
                            <a href="{{ route('admin.feature-pendukung', ['page' => $halaman]) }}"
                                class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-surface text-muted text-xs font-bold hover:bg-elevated">{{ $halaman }}</a>
                        @endif
                    @endfor

                    @if ($akhirHalaman < $logPagination['jumlah_halaman'])
                        @if ($akhirHalaman < $logPagination['jumlah_halaman'] - 1)
                            <span class="px-1 text-xs text-muted" aria-hidden="true">…</span>
                        @endif
                        <a href="{{ route('admin.feature-pendukung', ['page' => $logPagination['jumlah_halaman']]) }}"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-surface text-muted text-xs font-bold hover:bg-elevated">{{ $logPagination['jumlah_halaman'] }}</a>
                    @endif

                    @if ($logPagination['halaman_aktif'] < $logPagination['jumlah_halaman'])
                        <a href="{{ route('admin.feature-pendukung', ['page' => $logPagination['halaman_aktif'] + 1]) }}"
                            class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-surface text-muted text-xs font-bold hover:bg-elevated"
                            aria-label="Halaman berikutnya">
                            <i data-lucide="chevron-right" class="w-4 h-4" aria-hidden="true"></i>
                        </a>
                    @else
                        <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-surface text-muted/40 text-xs font-bold cursor-not-allowed"
                            aria-label="Halaman berikutnya" aria-disabled="true">
                            <i data-lucide="chevron-right" class="w-4 h-4" aria-hidden="true"></i>
                        </span>
                    @endif
                </nav>
            </div>
        </div>
    </div>

    <!-- ==================== SECTION: ROLE & PERMISSION ==================== -->
    <div id="sec-role" data-panel="role" data-group="fp" class="tab-panel space-y-5">
        <div class="flex justify-end">
            <button type="button" data-action="open-modal" data-target="modalRole" data-modal-title="Tambah Role"
                class="inline-flex items-center gap-2 px-5 py-2.5 text-sm ui-button">
                <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i> Tambah Role</button>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach ($roles as $role)
                <div class="glass-card rounded-2xl p-5">
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-11 h-11 rounded-xl bg-gradient-to-br {{ $role['gradient'] }} flex items-center justify-center text-white text-sm font-black">
                                {{ $role['initial'] }}</div>
                            <div>
                                <h3 class="text-base font-bold text-foreground">{{ $role['nama'] }}</h3>
                                <p class="text-[11px] text-muted">{{ $role['pengguna'] }} pengguna</p>
                            </div>
                        </div>
                        <button type="button" data-action="open-modal" data-target="modalRole"
                            data-modal-title="Edit Role – {{ $role['nama'] }}" data-form-fields='@json($role['form'])'
                            title="Edit role"
                            class="w-8 h-8 shrink-0 rounded-lg bg-surface hover:bg-komdigi-blue/20 flex items-center justify-center text-muted hover:text-komdigi-cerulean">
                            <i data-lucide="square-pen" class="w-4 h-4" aria-hidden="true"></i>
                        </button>
                    </div>
                    <p class="text-xs text-muted mb-3">{{ $role['deskripsi'] }}</p>
                    <span class="text-[11px] font-semibold text-komdigi-cerulean">{{ $role['permissions'] }} permissions</span>
                </div>
            @endforeach
        </div>
        <form method="POST" action="{{ route('admin.feature.store') }}">
            @csrf
            <input type="hidden" name="jenis" value="permission">
            <div class="glass-card rounded-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-subtle flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-foreground">Matriks Permission</h3>
                    </div>
                    <button type="submit"
                        class="px-4 py-2 text-sm ui-button">Simpan</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead>
                            <tr class="border-b border-subtle text-[11px] uppercase tracking-wider text-muted">
                                <th class="px-5 py-3.5 font-semibold">Permission</th>
                                <th class="px-4 py-3.5 font-semibold text-center">Admin</th>
                                <th class="px-4 py-3.5 font-semibold text-center">Pembimbing</th>
                                <th class="px-4 py-3.5 font-semibold text-center">Penguji</th>
                                <th class="px-4 py-3.5 font-semibold text-center">Peserta</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($permissionMatrix as $gi => $grup)
                                <tr class="border-b border-subtle">
                                    <td colspan="5" class="px-5 py-2 bg-surface"><span
                                            class="text-[11px] font-bold text-komdigi-cerulean uppercase">{{ $grup['grup'] }}</span>
                                    </td>
                                </tr>
                                @foreach ($grup['items'] as $ii => $item)
                                    @php
                                        $isLastRow = $gi === array_key_last($permissionMatrix) && $ii === array_key_last($grup['items']);
                                    @endphp
                                    <tr class="table-row {{ $isLastRow ? '' : 'border-b border-subtle' }}">
                                        <td class="px-5 py-3 text-sm text-foreground">{{ $item['label'] }}</td>
                                        @foreach (['admin', 'pembimbing', 'penguji', 'peserta'] as $roleKey)
                                            <td class="px-4 py-3 text-center">
                                                <input type="checkbox"
                                                    name="permission[{{ $gi }}][{{ $ii }}][{{ $roleKey }}]" value="1"
                                                    @checked(old('permission.' . $gi . '.' . $ii . '.' . $roleKey, $item[$roleKey] ?? false))
                                                    class="rounded border-subtle bg-surface text-komdigi-cerulean">
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </form>
    </div>

    <!-- ==================== SECTION: BIDANG ==================== -->
    <div id="sec-bidang" data-panel="bidang" data-group="fp" class="tab-panel space-y-5">
        <form method="POST" action="{{ route('admin.bidang.store') }}"
            class="glass-card rounded-2xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-end gap-4">
            @csrf
            <input type="hidden" name="mode" value="tambah">
            <div class="flex-1">
                <label class="block text-xs text-muted mb-1.5" for="bidangBaru">Nama Bidang Baru</label>
                <input type="text" id="bidangBaru" name="nama"
                    value="{{ old('nama') }}" required maxlength="120"
                    placeholder="cth. Teknologi Informasi"
                    class="w-full bg-surface border border-subtle text-foreground rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-komdigi-cerulean">
                <p class="mt-1.5 text-[11px] text-muted">Nama tanpa prefiks “Bidang” — unit kerja penilai otomatis memakai prefiks tersebut.</p>
            </div>
            <button type="submit" class="inline-flex items-center gap-2 px-5 py-2.5 text-sm ui-button">
                <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
                Tambah Bidang
            </button>
        </form>

        <div class="glass-card rounded-2xl p-5 sm:p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-bold text-foreground">Daftar Bidang</h3>
                <span class="px-2.5 py-1 bg-blue-50 text-komdigi-blue text-[11px] font-bold rounded-full border border-blue-100">{{ count($bidang) }} bidang</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left" id="bidangTable">
                    <thead>
                        <tr class="border-b border-subtle text-[11px] uppercase tracking-wider text-muted">
                            <th class="px-4 py-3 font-bold">Bidang</th>
                            <th class="px-4 py-3 font-bold">Unit Kerja Penilai</th>
                            <th class="px-4 py-3 font-bold text-center">Peserta</th>
                            <th class="px-4 py-3 font-bold">Ubah Nama</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bidang as $b)
                            <tr class="table-row {{ $loop->last ? '' : 'border-b border-subtle' }}">
                                <td class="px-4 py-3 text-sm font-semibold text-foreground">{{ $b['nama'] }}</td>
                                <td class="px-4 py-3 text-sm text-muted">{{ $b['unit'] }}</td>
                                <td class="px-4 py-3 text-sm text-foreground text-center tabular-nums">{{ $b['jumlah_peserta'] }}</td>
                                <td class="px-4 py-3">
                                    <form method="POST" action="{{ route('admin.bidang.store') }}" class="flex items-center gap-2">
                                        @csrf
                                        <input type="hidden" name="mode" value="ubah">
                                        <input type="hidden" name="lama" value="{{ $b['nama'] }}">
                                        <input type="text" name="nama" value="{{ old('nama', $b['nama']) }}" required maxlength="120"
                                            aria-label="Nama baru untuk bidang {{ $b['nama'] }}"
                                            class="w-full min-w-0 bg-surface border border-subtle text-foreground rounded-lg px-3 py-1.5 text-xs focus:outline-none focus:border-komdigi-cerulean">
                                        <button type="submit" title="Simpan nama baru"
                                            class="shrink-0 w-8 h-8 rounded-lg bg-surface hover:bg-komdigi-blue/20 flex items-center justify-center text-muted hover:text-komdigi-blue transition">
                                            <i data-lucide="check" class="w-4 h-4" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-[11px] text-muted leading-relaxed">Perubahan nama bidang otomatis memperbarui penempatan seluruh peserta dan unit kerja penilai yang memakai nama lama. Daftar ini dipakai pada form Manajemen Peserta, form penilai, dan pencocokan penguji–peserta.</p>
        </div>
    </div>

    <!-- ==================== SECTION: PENGATURAN ==================== -->
    <div id="sec-pengaturan" data-panel="pengaturan" data-group="fp" class="tab-panel space-y-5">
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <div class="space-y-2">
                <button type="button" data-action="switch-tab" data-group="set" data-tab="umum" id="stab-umum"
                    class="set-tab active w-full text-left px-4 py-3 rounded-xl text-sm font-semibold text-foreground hover:bg-elevated flex items-center gap-3"><i data-lucide="settings" class="w-4 h-4" aria-hidden="true"></i>
                    Umum</button>
                <button type="button" data-action="switch-tab" data-group="set" data-tab="keamanan" id="stab-keamanan"
                    class="set-tab w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-foreground hover:bg-elevated flex items-center gap-3"><i data-lucide="lock-keyhole" class="w-4 h-4" aria-hidden="true"></i>
                    Keamanan</button>
                <button type="button" data-action="switch-tab" data-group="set" data-tab="sertifikat" id="stab-sertifikat"
                    class="set-tab w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-foreground hover:bg-elevated flex items-center gap-3"><i data-lucide="award" class="w-4 h-4" aria-hidden="true"></i>
                    Sertifikat</button>
            </div>
            <div class="xl:col-span-2">
                <div id="set-umum" data-panel="umum" data-group="set" class="set-panel">
                    <form method="POST" action="{{ route('admin.feature.store') }}"
                        class="glass-card rounded-2xl p-5 sm:p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="jenis" value="umum">
                        <h3 class="text-base font-bold text-foreground">Pengaturan Umum</h3>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs text-muted mb-1.5" for="umumNamaSistem">Nama Sistem</label>
                                <input type="text" id="umumNamaSistem" name="nama_sistem"
                                    value="{{ old('nama_sistem', $pengaturan['nama_sistem']) }}"
                                    class="w-full bg-surface border border-subtle text-foreground rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-komdigi-cerulean">
                            </div>
                            <div>
                                <label class="block text-xs text-muted mb-1.5" for="umumEmail">Email Admin</label>
                                <input type="email" id="umumEmail" name="email_admin"
                                    value="{{ old('email_admin', $pengaturan['email_admin']) }}"
                                    class="w-full bg-surface border border-subtle text-foreground rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-komdigi-cerulean">
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs text-muted mb-1.5" for="umumMinSkor">Min. Skor
                                        Lulus</label>
                                    <input type="number" id="umumMinSkor" name="min_skor"
                                        value="{{ old('min_skor', $pengaturan['min_skor']) }}"
                                        class="w-full bg-surface border border-subtle text-foreground rounded-xl px-4 py-2.5 text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs text-muted mb-1.5" for="umumMinKehadiran">Min. Kehadiran
                                        (%)</label>
                                    <input type="number" id="umumMinKehadiran" name="min_kehadiran"
                                        value="{{ old('min_kehadiran', $pengaturan['min_kehadiran']) }}"
                                        class="w-full bg-surface border border-subtle text-foreground rounded-xl px-4 py-2.5 text-sm">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs text-muted mb-1.5" for="umumMaksPeserta">Maks. Peserta /
                                    Pembimbing</label>
                                <input type="number" id="umumMaksPeserta" name="maks_peserta_per_pembimbing"
                                    value="{{ old('maks_peserta_per_pembimbing', $pengaturan['maks_peserta_per_pembimbing']) }}"
                                    class="w-full bg-surface border border-subtle text-foreground rounded-xl px-4 py-2.5 text-sm">
                            </div>
                        </div>
                        <button type="submit"
                            class="px-5 py-2.5 text-sm ui-button">Simpan</button>
                    </form>
                </div>
                <div id="set-keamanan" data-panel="keamanan" data-group="set" class="set-panel hidden">
                    <form method="POST" action="{{ route('admin.feature.store') }}"
                        class="glass-card rounded-2xl p-5 sm:p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="jenis" value="keamanan">
                        <h3 class="text-base font-bold text-foreground">Keamanan</h3>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between p-3 rounded-2xl bg-surface border border-subtle">
                                <div>
                                    <p class="text-sm font-semibold text-foreground">{{ $keamanan[0]['label'] }}</p>
                                    <p class="text-[11px] text-muted">{{ $keamanan[0]['deskripsi'] }}</p>
                                </div>
                                <label class="relative inline-flex cursor-pointer">
                                    <input type="checkbox" name="keamanan[{{ $keamanan[0]['key'] }}]" value="1"
                                        @checked(old('keamanan.' . $keamanan[0]['key'], $keamanan[0]['aktif'])) class="sr-only peer">
                                    <div
                                        class="w-10 h-5 bg-elevated rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-komdigi-cerulean">
                                    </div>
                                </label>
                            </div>
                            <div class="flex items-center justify-between p-3 rounded-2xl bg-surface border border-subtle">
                                <div>
                                    <p class="text-sm font-semibold text-foreground">Session Timeout</p>
                                    <p class="text-[11px] text-muted">Logout otomatis</p>
                                </div>
                                <select name="session_timeout" aria-label="Session timeout"
                                    class="text-xs bg-surface border border-subtle text-foreground rounded-lg px-2 py-1.5">
                                    @foreach ($timeoutOptions as $opt)
                                        <option value="{{ $opt }}"
                                            @selected(old('session_timeout', $pengaturan['session_timeout']) === $opt)>{{ $opt }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="flex items-center justify-between p-3 rounded-2xl bg-surface border border-subtle">
                                <div>
                                    <p class="text-sm font-semibold text-foreground">{{ $keamanan[1]['label'] }}</p>
                                    <p class="text-[11px] text-muted">{{ $keamanan[1]['deskripsi'] }}</p>
                                </div>
                                <label class="relative inline-flex cursor-pointer">
                                    <input type="checkbox" name="keamanan[{{ $keamanan[1]['key'] }}]" value="1"
                                        @checked(old('keamanan.' . $keamanan[1]['key'], $keamanan[1]['aktif'])) class="sr-only peer">
                                    <div
                                        class="w-10 h-5 bg-elevated rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-komdigi-cerulean">
                                    </div>
                                </label>
                            </div>
                        </div>
                        <button type="submit"
                            class="px-5 py-2.5 text-sm ui-button">Simpan</button>
                    </form>
                </div>
                <div id="set-sertifikat" data-panel="sertifikat" data-group="set" class="set-panel hidden">
                    <div class="glass-card rounded-2xl p-5 sm:p-6 space-y-5">
                        <div>
                            <h3 class="text-base font-bold text-foreground">Template Sertifikat</h3>
                            <p class="mt-1 text-xs text-muted leading-relaxed">Unggah gambar template sertifikat (A4 landscape, disarankan 2970×2100 px, maks. 4 MB).
                                Gambar dipakai sebagai latar halaman cetak sertifikat. Bila kosong, sertifikat memakai desain bawaan sistem.</p>
                        </div>

                        @if ($templateSertifikat)
                            <div class="flex flex-col sm:flex-row items-start gap-4 p-4 rounded-xl bg-surface border border-subtle">
                                <img src="{{ Storage::disk('public')->url($templateSertifikat) }}" alt="Template sertifikat saat ini"
                                    class="w-full sm:w-64 rounded-lg border border-subtle object-contain bg-white">
                                <div class="flex-1 space-y-3">
                                    <p class="text-xs text-muted">Template aktif — dipakai pada cetak sertifikat peserta.</p>
                                    <form method="POST" action="{{ route('admin.sertifikat.template.hapus') }}"
                                        onsubmit="return confirm('Hapus template sertifikat dan kembali ke desain bawaan?')">
                                        @csrf
                                        <button type="submit" class="px-4 py-2 text-sm font-semibold text-rose-400 bg-surface border border-subtle rounded-xl hover:bg-elevated transition">
                                            Hapus Template
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('admin.sertifikat.template') }}" enctype="multipart/form-data" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs text-muted mb-1.5" for="templateSertifikat">Gambar Template</label>
                                <input type="file" id="templateSertifikat" name="template" accept="image/*" required
                                    class="w-full bg-surface border border-subtle text-foreground rounded-xl px-4 py-2.5 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-elevated file:px-3 file:py-1.5 file:text-foreground file:text-xs file:font-semibold">
                            </div>
                            <button type="submit" class="px-5 py-2.5 text-sm ui-button">{{ $templateSertifikat ? 'Ganti Template' : 'Unggah Template' }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    <!-- MODAL: Tambah / Edit Role -->
    <div id="modalRole" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
        <div class="absolute inset-0 modal-overlay" data-action="close-modal" data-target="modalRole"></div>
        <div class="relative w-full max-w-md glass-strong rounded-2xl p-6 space-y-5">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-foreground" data-modal-title-slot>Tambah Role</h3>
                <button type="button" data-action="close-modal" data-target="modalRole"
                    class="w-8 h-8 rounded-lg bg-surface hover:bg-elevated flex items-center justify-center text-muted">
                    <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
                </button>
            </div>
            <form class="space-y-4" method="POST" action="{{ route('admin.feature.store') }}" data-modal-form>
                @csrf
                <input type="hidden" name="jenis" value="role">
                <input type="hidden" name="id" value="">
                <div>
                    <label class="block text-xs text-muted mb-1.5" for="roleNama">Nama Role</label>
                    <input type="text" id="roleNama" name="nama" value="{{ old('nama') }}"
                        class="w-full bg-surface border border-subtle text-foreground rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-komdigi-cerulean"
                        placeholder="Koordinator" required>
                </div>
                <div>
                    <label class="block text-xs text-muted mb-1.5" for="roleSlug">Slug</label>
                    <input type="text" id="roleSlug" name="slug" value="{{ old('slug') }}"
                        class="w-full bg-surface border border-subtle text-foreground rounded-xl px-4 py-2.5 text-sm"
                        placeholder="koordinator">
                </div>
                <div>
                    <label class="block text-xs text-muted mb-1.5" for="roleDeskripsi">Deskripsi</label>
                    <textarea rows="2" id="roleDeskripsi" name="deskripsi"
                        class="w-full bg-surface border border-subtle text-foreground rounded-xl px-4 py-2.5 text-sm resize-none">{{ old('deskripsi') }}</textarea>
                </div>
                <div class="flex justify-end">
                    <button type="submit"
                        class="px-5 py-2.5 text-sm ui-button">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    @include('layouts.admin.modal-delete', [
        'route' => route('admin.feature.delete'),
        'field' => 'id',
        'label' => 'data',
        'extra' => ['jenis' => ''],
    ])
@endpush
