@extends('layouts.admin')

@section('title', 'CMS Konten')

@section('content')
    <x-page-header eyebrow="Panel administrasi" title="CMS / Konten Publik" description="Kelola seluruh konten landing page & area publik MagangYuk" />

    <!-- Tabs -->
    <div class="tabs-scroll">
        <button type="button" data-action="switch-tab" data-group="cms" data-tab="kegiatan"
            class="tab-btn active px-3.5 py-2 text-xs sm:text-sm font-semibold rounded-xl border border-subtle">Kegiatan</button>
        <button type="button" data-action="switch-tab" data-group="cms" data-tab="dokumentasi"
            class="tab-btn px-3.5 py-2 text-xs sm:text-sm font-semibold rounded-xl border border-subtle text-muted hover:text-foreground">Dokumentasi</button>
        <button type="button" data-action="switch-tab" data-group="cms" data-tab="pengumuman"
            class="tab-btn px-3.5 py-2 text-xs sm:text-sm font-semibold rounded-xl border border-subtle text-muted hover:text-foreground">Pengumuman</button>
        <button type="button" data-action="switch-tab" data-group="cms" data-tab="hero"
            class="tab-btn px-3.5 py-2 text-xs sm:text-sm font-semibold rounded-xl border border-subtle text-muted hover:text-foreground">Hero</button>
        <button type="button" data-action="switch-tab" data-group="cms" data-tab="tentang"
            class="tab-btn px-3.5 py-2 text-xs sm:text-sm font-semibold rounded-xl border border-subtle text-muted hover:text-foreground">Tentang</button>
        <button type="button" data-action="switch-tab" data-group="cms" data-tab="alur"
            class="tab-btn px-3.5 py-2 text-xs sm:text-sm font-semibold rounded-xl border border-subtle text-muted hover:text-foreground">Alur Magang</button>
        <button type="button" data-action="switch-tab" data-group="cms" data-tab="cta"
            class="tab-btn px-3.5 py-2 text-xs sm:text-sm font-semibold rounded-xl border border-subtle text-muted hover:text-foreground">CTA</button>
        <button type="button" data-action="switch-tab" data-group="cms" data-tab="footer"
            class="tab-btn px-3.5 py-2 text-xs sm:text-sm font-semibold rounded-xl border border-subtle text-muted hover:text-foreground">Footer</button>
    </div>

    <!-- TAB: KEGIATAN -->
    <div data-panel="kegiatan" data-group="cms" class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-foreground">Kegiatan Publik</h2>
                <p class="text-xs text-muted">Section “Kegiatan Terbaru”</p>
            </div>
            <button type="button" data-action="open-modal" data-target="modalKegiatan"
                data-modal-title="Tambah Kegiatan"
                class="ui-button inline-flex items-center gap-2 px-4 py-2.5 text-white text-sm">
                <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
                Tambah Kegiatan
            </button>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <x-stat-card label="Total" :value="$kegiatanStats['total']" icon="file-text" tone="ui-stat-tone-primary" />
            <x-stat-card label="Published" :value="$kegiatanStats['published']" icon="circle-check"
                :tone="$kegiatanStats['published'] > 0 ? 'ui-stat-tone-success' : 'ui-stat-tone-neutral'" />
            <x-stat-card label="Draft" :value="$kegiatanStats['draft']" icon="square-pen"
                :tone="$kegiatanStats['draft'] > 0 ? 'ui-stat-tone-warning' : 'ui-stat-tone-neutral'" />
            <x-stat-card label="Pinned" :value="$kegiatanStats['pinned']" icon="pin"
                :tone="$kegiatanStats['pinned'] > 0 ? 'ui-stat-tone-primary' : 'ui-stat-tone-neutral'" />
        </div>
        <div class="glass-card rounded-2xl p-4">
            <input type="text" placeholder="Cari kegiatan..." class="form-input" data-action="filter-table"
                data-table="kegiatanTable" data-key="search" aria-label="Cari kegiatan">
        </div>
        <div class="glass-card rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm" id="kegiatanTable">
                    <thead>
                        <tr class="border-b border-subtle">
                            <th class="text-left px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Kegiatan</th>
                            <th class="text-left px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Tanggal</th>
                            <th class="text-left px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Kategori</th>
                            <th class="text-left px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Status</th>
                            <th class="text-right px-4 py-3.5 text-[11px] font-bold text-muted uppercase tracking-wider">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kegiatan as $kg)
                            <tr class="table-row border-b border-subtle" data-row>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        @if ($kg['cover'])
                                            <img src="{{ $kg['cover'] }}" alt=""
                                                class="w-10 h-10 rounded-lg object-cover shrink-0 border border-subtle">
                                        @else
                                            <div class="w-10 h-10 rounded-lg bg-surface flex items-center justify-center shrink-0 border border-subtle">
                                                <i data-lucide="image" class="w-4 h-4 text-muted" aria-hidden="true"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-semibold text-foreground truncate">
                                                @if ($kg['pin'])
                                                    <span class="text-amber-400" title="Di-pin di atas"><i data-lucide="pin" class="w-4 h-4 inline-block align-middle" aria-hidden="true"></i></span>
                                                @endif
                                                {{ $kg['judul'] }}
                                            </p>
                                            <p class="text-[11px] text-muted truncate">{{ $kg['deskripsi'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-foreground text-xs whitespace-nowrap">{{ $kg['tanggal'] }}</td>
                                <td class="px-4 py-3.5">
                                    <span class="kategori-badge {{ $kg['kategori_class'] }}">{{ $kg['kategori'] }}</span>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($kg['status'] === 'publish')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 text-[11px] font-bold rounded-full">
                                            <span class="w-1.5 h-1.5 bg-emerald-400 rounded-full"></span>Publish
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 bg-elevated text-muted border border-subtle text-[11px] font-bold rounded-full">Draft</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-end gap-1">
                                        <button type="button" data-action="open-modal" data-target="modalKegiatan"
                                            data-modal-title="Edit Kegiatan – {{ $kg['judul'] }}"
                                            data-form-fields='@json($kg['form'])' title="Edit kegiatan"
                                            class="w-8 h-8 rounded-lg bg-surface hover:bg-elevated flex items-center justify-center text-muted hover:text-foreground transition">
                                            <i data-lucide="square-pen" class="w-4 h-4" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" data-action="open-modal" data-target="modalDelete"
                                            data-form-action="{{ route('admin.cms.delete') }}"
                                            data-form-fields='@json(['jenis' => 'kegiatan', 'id' => $kg['id']])'
                                            data-modal-title="Hapus {{ $kg['judul'] }}?" title="Hapus kegiatan"
                                            class="w-8 h-8 rounded-lg bg-surface hover:bg-rose-500/20 flex items-center justify-center text-muted hover:text-rose-400 transition">
                                            <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-muted">Belum ada kegiatan</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- TAB: DOKUMENTASI -->
    <div data-panel="dokumentasi" data-group="cms" class="hidden space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-foreground">Galeri Dokumentasi</h2>
                <p class="text-xs text-muted">Section “Dokumentasi”</p>
            </div>
            <button type="button" data-action="open-modal" data-target="modalDokumentasi"
                data-modal-title="Upload Foto Dokumentasi"
                class="ui-button inline-flex items-center gap-2 px-4 py-2.5 text-white text-sm">
                <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
                Upload Foto
            </button>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <x-stat-card label="Total Foto" :value="$dokumentasiStats['total']" icon="activity" tone="ui-stat-tone-primary" />
            <x-stat-card label="Published" :value="$dokumentasiStats['published']" icon="circle-check"
                :tone="$dokumentasiStats['published'] > 0 ? 'ui-stat-tone-success' : 'ui-stat-tone-neutral'" />
            <x-stat-card label="Unpublished" :value="$dokumentasiStats['unpublished']" icon="activity"
                :tone="$dokumentasiStats['unpublished'] > 0 ? 'ui-stat-tone-warning' : 'ui-stat-tone-neutral'" />
            <x-stat-card label="Kategori" :value="$dokumentasiStats['kategori']" icon="activity"
                :tone="$dokumentasiStats['kategori'] > 0 ? 'ui-stat-tone-primary' : 'ui-stat-tone-neutral'" />
        </div>
        @if (count($dokumentasi) === 0)
            <div class="glass-card rounded-2xl p-8 text-center text-sm text-muted">
                Belum ada foto dokumentasi. Klik “Upload Foto” untuk menambahkan.
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                @foreach ($dokumentasi as $d)
                    <div class="glass-card rounded-2xl overflow-hidden group">
                        <div class="relative aspect-[4/3] bg-surface">
                            @if ($d['foto'])
                                <img src="{{ $d['foto'] }}" alt="{{ $d['judul'] }}"
                                    class="w-full h-full object-cover" loading="lazy">
                            @else
                                <div class="w-full h-full flex items-center justify-center">
                                    <i data-lucide="image" class="w-8 h-8 text-muted" aria-hidden="true"></i>
                                </div>
                            @endif
                            @if ($d['status'] !== 'publish')
                                <span
                                    class="absolute top-2 left-2 px-2 py-0.5 bg-surface border border-subtle text-[10px] font-bold text-foreground rounded-full">Draft</span>
                            @endif
                            <button type="button" data-action="open-modal" data-target="modalDelete"
                                data-form-action="{{ route('admin.cms.delete') }}"
                                data-form-fields='@json(['jenis' => 'dokumentasi', 'id' => $d['id']])'
                                data-modal-title="Hapus foto “{{ $d['judul'] }}”?"
                                class="absolute top-2 right-2 w-8 h-8 rounded-lg bg-surface border border-subtle flex items-center justify-center text-foreground hover:text-rose-400 hover:border-rose-500/40 transition"
                                title="Hapus foto">
                                <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="p-3 space-y-1.5">
                            <p class="text-xs font-semibold text-foreground truncate">{{ $d['judul'] }}</p>
                            <div class="flex items-center justify-between gap-2">
                                <span class="kategori-badge {{ $d['kategori_class'] }}">{{ $d['kategori'] }}</span>
                                <span class="text-[11px] text-muted whitespace-nowrap">{{ $d['tanggal'] }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- TAB: PENGUMUMAN -->
    <div data-panel="pengumuman" data-group="cms" class="hidden space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-foreground">Teks Berjalan (Marquee)</h2>
                <p class="text-xs text-muted">Pengumuman yang tampil sebagai teks berjalan di landing page</p>
            </div>
            <button type="button" data-action="open-modal" data-target="modalPengumuman"
                data-modal-title="Tambah Teks Berjalan"
                class="ui-button inline-flex items-center gap-2 px-4 py-2.5 text-white text-sm">
                <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
                Tambah Pengumuman
            </button>
        </div>
        <div class="space-y-3">
            @forelse ($pengumuman as $p)
                <div class="glass-card rounded-2xl p-5 {{ $p['status'] === 'nonaktif' ? 'opacity-75' : '' }}">
                    <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                        <div
                            class="w-12 h-12 rounded-xl bg-sky-500/20 text-sky-400 flex items-center justify-center shrink-0">
                            <i data-lucide="megaphone" class="w-6 h-6" aria-hidden="true"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                <h3 class="font-bold text-foreground">{{ $p['judul'] }}</h3>
                                <span class="status-badge status-{{ $p['status'] }}">●
                                    {{ ucfirst($p['status']) }}</span>
                            </div>
                            <p class="text-sm text-muted mb-2">{{ $p['deskripsi'] }}</p>
                            <div class="flex flex-wrap gap-3 text-[11px] text-muted">
                                <span>{{ $p['tanggal'] }}</span>
                            </div>
                        </div>
                        <div class="flex gap-1 shrink-0">
                            <button type="button" data-action="open-modal" data-target="modalPengumuman"
                                data-modal-title="Edit Pengumuman – {{ $p['judul'] }}"
                                data-form-fields='@json($p['form'])' title="Edit"
                                class="w-8 h-8 rounded-lg bg-surface flex items-center justify-center text-muted hover:text-foreground transition">
                                <i data-lucide="square-pen" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            </button>
                            <button type="button" data-action="open-modal" data-target="modalDelete"
                                data-form-action="{{ route('admin.cms.delete') }}"
                                data-form-fields='@json(['jenis' => 'pengumuman', 'id' => $p['id']])'
                                data-modal-title="Hapus {{ $p['judul'] }}?" title="Hapus"
                                class="w-8 h-8 rounded-lg bg-surface flex items-center justify-center text-muted hover:text-rose-400 transition">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            @empty
                <p class="text-sm text-muted text-center py-4">Belum ada pengumuman</p>
            @endforelse
        </div>
    </div>

    <!-- TAB: HERO -->
    <div data-panel="hero" data-group="cms" class="hidden space-y-5">
        <div>
            <h2 class="text-lg font-bold text-foreground">Hero Landing Page</h2>
            <p class="text-xs text-muted">Konten utama di bagian paling atas landing page</p>
        </div>
        <form class="glass-card rounded-2xl p-6 space-y-5" method="POST" action="{{ route('admin.cms.store') }}">
            @csrf
            <input type="hidden" name="jenis" value="hero">
            <div>
                <label class="block text-xs font-semibold text-muted mb-1.5" for="heroBadge">Teks Badge / Announce</label>
                <input type="text" id="heroBadge" name="badge" class="form-input"
                    value="{{ old('badge', $hero['badge']) }}" placeholder="Program MagangYuk 2026">
            </div>
            <div>
                <label class="block text-xs font-semibold text-muted mb-1.5" for="heroJudul">Judul Utama Hero</label>
                <input type="text" id="heroJudul" name="judul" class="form-input" required
                    value="{{ old('judul', $hero['judul']) }}">
            </div>
            <div>
                <label class="block text-xs font-semibold text-muted mb-1.5" for="heroSubjudul">Subjudul /
                    Deskripsi</label>
                <textarea id="heroSubjudul" name="subjudul" class="form-input">{{ old('subjudul', $hero['subjudul']) }}</textarea>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="heroTombol1">Teks Tombol
                        1</label>
                    <input type="text" id="heroTombol1" name="tombol1" class="form-input"
                        value="{{ old('tombol1', $hero['tombol1']) }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="heroLink1">Link Tombol
                        1</label>
                    <input type="text" id="heroLink1" name="link1" class="form-input"
                        value="{{ old('link1', $hero['link1']) }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="heroTombol2">Teks Tombol
                        2</label>
                    <input type="text" id="heroTombol2" name="tombol2" class="form-input"
                        value="{{ old('tombol2', $hero['tombol2']) }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="heroLink2">Link Tombol
                        2</label>
                    <input type="text" id="heroLink2" name="link2" class="form-input"
                        value="{{ old('link2', $hero['link2']) }}">
                </div>
            </div>
            <div class="pt-2">
                <button type="submit"
                    class="ui-button px-6 py-3 text-white text-sm">Simpan
                    Perubahan</button>
            </div>
        </form>
    </div>

    <!-- TAB: TENTANG -->
    <div data-panel="tentang" data-group="cms" class="hidden space-y-5">
        <div>
            <h2 class="text-lg font-bold text-foreground">Section Tentang Program</h2>
            <p class="text-xs text-muted">Heading + tiga kartu peran (Profil, Tim, Jejak perjalanan)</p>
        </div>
        <form class="glass-card rounded-2xl p-6 space-y-5" method="POST" action="{{ route('admin.cms.store') }}">
            @csrf
            <input type="hidden" name="jenis" value="tentang">
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="tentangKicker">Kicker</label>
                    <input type="text" id="tentangKicker" name="kicker" class="form-input"
                        value="{{ old('kicker', $tentang['kicker']) }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="tentangJudul">Judul
                        Section</label>
                    <input type="text" id="tentangJudul" name="judul" class="form-input" required
                        value="{{ old('judul', $tentang['judul']) }}">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-muted mb-1.5" for="tentangDeskripsi">Deskripsi
                    Section</label>
                <textarea id="tentangDeskripsi" name="deskripsi" class="form-input">{{ old('deskripsi', $tentang['deskripsi']) }}</textarea>
            </div>
            @foreach ($tentang['kartu'] as $i => $kartu)
                <div class="glass-card rounded-2xl p-5 space-y-4 border border-subtle">
                    <p class="text-xs font-bold uppercase tracking-wide text-muted">Kartu {{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</p>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5" for="kartuJudul{{ $i }}">Judul Kartu</label>
                        <input type="text" id="kartuJudul{{ $i }}" name="kartu[{{ $i }}][judul]" class="form-input"
                            value="{{ old('kartu.'.$i.'.judul', $kartu['judul']) }}">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5" for="kartuDeskripsi{{ $i }}">Deskripsi Kartu</label>
                        <textarea id="kartuDeskripsi{{ $i }}" name="kartu[{{ $i }}][deskripsi]" class="form-input">{{ old('kartu.'.$i.'.deskripsi', $kartu['deskripsi']) }}</textarea>
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="kartuLinkTeks{{ $i }}">Teks Tautan</label>
                            <input type="text" id="kartuLinkTeks{{ $i }}" name="kartu[{{ $i }}][link_teks]" class="form-input"
                                value="{{ old('kartu.'.$i.'.link_teks', $kartu['link_teks']) }}">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5" for="kartuLink{{ $i }}">Link Tujuan</label>
                            <input type="text" id="kartuLink{{ $i }}" name="kartu[{{ $i }}][link]" class="form-input"
                                value="{{ old('kartu.'.$i.'.link', $kartu['link']) }}">
                        </div>
                    </div>
                </div>
            @endforeach
            <div class="pt-2">
                <button type="submit" class="ui-button px-6 py-3 text-white text-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <!-- TAB: ALUR -->
    <div data-panel="alur" data-group="cms" class="hidden space-y-5">
        <div>
            <h2 class="text-lg font-bold text-foreground">Section Alur Magang</h2>
            <p class="text-xs text-muted">Heading + empat tahap perjalanan magang</p>
        </div>
        <form class="glass-card rounded-2xl p-6 space-y-5" method="POST" action="{{ route('admin.cms.store') }}">
            @csrf
            <input type="hidden" name="jenis" value="alur">
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="alurKicker">Kicker</label>
                    <input type="text" id="alurKicker" name="kicker" class="form-input"
                        value="{{ old('kicker', $alur['kicker']) }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="alurJudul">Judul Section</label>
                    <input type="text" id="alurJudul" name="judul" class="form-input" required
                        value="{{ old('judul', $alur['judul']) }}">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-muted mb-1.5" for="alurDeskripsi">Deskripsi Section</label>
                <textarea id="alurDeskripsi" name="deskripsi" class="form-input">{{ old('deskripsi', $alur['deskripsi']) }}</textarea>
            </div>
            @foreach ($alur['tahap'] as $i => $tahap)
                <div class="glass-card rounded-2xl p-5 space-y-4 border border-subtle">
                    <p class="text-xs font-bold uppercase tracking-wide text-muted">Tahap {{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</p>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5" for="tahapJudul{{ $i }}">Judul Tahap</label>
                        <input type="text" id="tahapJudul{{ $i }}" name="tahap[{{ $i }}][judul]" class="form-input"
                            value="{{ old('tahap.'.$i.'.judul', $tahap['judul']) }}">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5" for="tahapDeskripsi{{ $i }}">Deskripsi Tahap</label>
                        <textarea id="tahapDeskripsi{{ $i }}" name="tahap[{{ $i }}][deskripsi]" class="form-input">{{ old('tahap.'.$i.'.deskripsi', $tahap['deskripsi']) }}</textarea>
                    </div>
                </div>
            @endforeach
            <div class="pt-2">
                <button type="submit" class="ui-button px-6 py-3 text-white text-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <!-- TAB: CTA -->
    <div data-panel="cta" data-group="cms" class="hidden space-y-5">
        <div>
            <h2 class="text-lg font-bold text-foreground">Section Ajakan (CTA)</h2>
            <p class="text-xs text-muted">Panel ajakan besar sebelum footer landing page</p>
        </div>
        <form class="glass-card rounded-2xl p-6 space-y-5" method="POST" action="{{ route('admin.cms.store') }}">
            @csrf
            <input type="hidden" name="jenis" value="cta">
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="ctaEyebrow">Teks Kicker</label>
                    <input type="text" id="ctaEyebrow" name="eyebrow" class="form-input"
                        value="{{ old('eyebrow', $cta['eyebrow']) }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="ctaJudul">Judul CTA</label>
                    <input type="text" id="ctaJudul" name="judul" class="form-input" required
                        value="{{ old('judul', $cta['judul']) }}">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-muted mb-1.5" for="ctaDeskripsi">Deskripsi</label>
                <textarea id="ctaDeskripsi" name="deskripsi" class="form-input">{{ old('deskripsi', $cta['deskripsi']) }}</textarea>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="ctaTombol1">Teks Tombol 1</label>
                    <input type="text" id="ctaTombol1" name="tombol1" class="form-input"
                        value="{{ old('tombol1', $cta['tombol1']) }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="ctaLink1">Link Tombol 1</label>
                    <input type="text" id="ctaLink1" name="link1" class="form-input"
                        value="{{ old('link1', $cta['link1']) }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="ctaTombol2">Teks Tombol 2</label>
                    <input type="text" id="ctaTombol2" name="tombol2" class="form-input"
                        value="{{ old('tombol2', $cta['tombol2']) }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="ctaLink2">Link Tombol 2</label>
                    <input type="text" id="ctaLink2" name="link2" class="form-input"
                        value="{{ old('link2', $cta['link2']) }}">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-muted mb-1.5" for="ctaCatatan">Catatan Kecil</label>
                <input type="text" id="ctaCatatan" name="catatan" class="form-input"
                    value="{{ old('catatan', $cta['catatan']) }}">
            </div>
            <div class="pt-2">
                <button type="submit" class="ui-button px-6 py-3 text-white text-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>

    <!-- TAB: FOOTER -->
    <div data-panel="footer" data-group="cms" class="hidden space-y-5">
        <div>
            <h2 class="text-lg font-bold text-foreground">Footer Landing Page</h2>
            <p class="text-xs text-muted">Deskripsi singkat, alamat, dan hak cipta</p>
        </div>
        <form class="glass-card rounded-2xl p-6 space-y-5" method="POST" action="{{ route('admin.cms.store') }}">
            @csrf
            <input type="hidden" name="jenis" value="footer">
            <input type="hidden" name="judul" value="Footer">
            <div>
                <label class="block text-xs font-semibold text-muted mb-1.5" for="footerDeskripsi">Deskripsi Brand</label>
                <textarea id="footerDeskripsi" name="deskripsi" class="form-input">{{ old('deskripsi', $footer['deskripsi']) }}</textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-muted mb-1.5" for="footerAlamat">Alamat</label>
                <input type="text" id="footerAlamat" name="alamat" class="form-input"
                    value="{{ old('alamat', $footer['alamat']) }}">
            </div>
            <div>
                <label class="block text-xs font-semibold text-muted mb-1.5" for="footerCopyright">Hak Cipta</label>
                <input type="text" id="footerCopyright" name="copyright" class="form-input"
                    value="{{ old('copyright', $footer['copyright']) }}">
            </div>
            <div class="pt-2">
                <button type="submit" class="ui-button px-6 py-3 text-white text-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>


@endsection

@push('modals')
    <!-- MODAL: Tambah / Edit Kegiatan -->
    <div id="modalKegiatan" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
        <div class="absolute inset-0 modal-overlay" data-action="close-modal" data-target="modalKegiatan"></div>
        <div
            class="relative glass-strong rounded-2xl shadow-2xl w-full max-w-lg border border-subtle max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-lg font-black text-foreground" data-modal-title-slot>Tambah / Edit Kegiatan</h3>
                    <button type="button" data-action="close-modal" data-target="modalKegiatan"
                        class="w-8 h-8 rounded-full bg-elevated flex items-center justify-center hover:bg-elevated transition">
                        <i data-lucide="x" class="w-4 h-4 text-foreground" aria-hidden="true"></i>
                    </button>
                </div>
                <form class="space-y-4" method="POST" action="{{ route('admin.cms.store') }}"
                    enctype="multipart/form-data" data-modal-form>
                    @csrf
                    <input type="hidden" name="jenis" value="kegiatan">
                    <input type="hidden" name="id" value="">
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5" for="kegiatanJudul">Judul
                            Kegiatan *</label>
                        <input type="text" id="kegiatanJudul" name="judul" class="form-input"
                            placeholder="Menjadi announcer lagu Indonesia Raya" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5"
                            for="kegiatanDeskripsi">Deskripsi</label>
                        <textarea id="kegiatanDeskripsi" name="deskripsi" class="form-input" placeholder="Ceritakan kegiatan singkatnya..."></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5"
                                for="kegiatanTanggal">Tanggal</label>
                            <input type="date" id="kegiatanTanggal" name="tanggal" class="form-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5"
                                for="kegiatanKategori">Kategori</label>
                            <select id="kegiatanKategori" name="kategori" class="form-input">
                                <option value="Pribadi">Pribadi</option>
                                <option value="Semua">Semua User</option>
                                <option value="Tim">Tim</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5" for="kegiatanCover">Foto
                            Cover</label>
                        <input type="file" id="kegiatanCover" name="cover" class="form-input" accept="image/*">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5"
                                for="kegiatanStatus">Status</label>
                            <select id="kegiatanStatus" name="status" class="form-input" required>
                                <option value="publish">Publish</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                        <div class="flex items-end pb-2">
                            <label class="flex items-center gap-2 text-xs font-semibold text-foreground cursor-pointer">
                                <input type="checkbox" name="pin" value="1" class="w-4 h-4 rounded">
                                Pin di atas
                            </label>
                        </div>
                    </div>
                    <div class="pt-2">
                        <button type="submit"
                            class="ui-button w-full py-3 text-white text-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: Upload Foto Dokumentasi -->
    <div id="modalDokumentasi" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
        <div class="absolute inset-0 modal-overlay" data-action="close-modal" data-target="modalDokumentasi"></div>
        <div
            class="relative glass-strong rounded-2xl shadow-2xl w-full max-w-lg border border-subtle max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-lg font-black text-foreground" data-modal-title-slot>Upload Foto Dokumentasi</h3>
                    <button type="button" data-action="close-modal" data-target="modalDokumentasi"
                        class="w-8 h-8 rounded-full bg-elevated flex items-center justify-center hover:bg-elevated transition">
                        <i data-lucide="x" class="w-4 h-4 text-foreground" aria-hidden="true"></i>
                    </button>
                </div>
                <form class="space-y-4" method="POST" action="{{ route('admin.cms.store') }}"
                    enctype="multipart/form-data" data-modal-form>
                    @csrf
                    <input type="hidden" name="jenis" value="dokumentasi">
                    <input type="hidden" name="id" value="">
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5">Foto (bisa lebih dari
                            satu)</label>
                        <label class="dropzone block cursor-pointer">
                            <p class="text-sm text-foreground">Klik atau drag foto di sini</p>
                            <p class="text-[11px] text-muted mt-1">JPG, PNG, WEBP · Maks. 5 MB per foto</p>
                            <input type="file" name="foto[]" class="hidden" accept="image/*" multiple required>
                        </label>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5"
                            for="dokumentasiCaption">Caption</label>
                        <input type="text" id="dokumentasiCaption" name="judul" class="form-input"
                            placeholder="Contoh: Apel pagi minggu ke-5">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5"
                                for="dokumentasiKategori">Kategori</label>
                            <select id="dokumentasiKategori" name="kategori" class="form-input">
                                <option value="Umum">Umum</option>
                                <option value="Kegiatan">Kegiatan</option>
                                <option value="Tim">Tim</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5"
                                for="dokumentasiTanggal">Tanggal</label>
                            <input type="date" id="dokumentasiTanggal" name="tanggal" class="form-input">
                        </div>
                    </div>
                    <div class="pt-2">
                        <button type="submit"
                            class="ui-button w-full py-3 text-white text-sm">Upload</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: Tambah / Edit Pengumuman -->
    <div id="modalPengumuman" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
        <div class="absolute inset-0 modal-overlay" data-action="close-modal" data-target="modalPengumuman"></div>
        <div
            class="relative glass-strong rounded-2xl shadow-2xl w-full max-w-lg border border-subtle max-h-[90vh] overflow-y-auto">
            <div class="p-6">
                <div class="flex items-center justify-between mb-5">
                    <h3 class="text-lg font-black text-foreground" data-modal-title-slot>Tambah / Edit Pengumuman</h3>
                    <button type="button" data-action="close-modal" data-target="modalPengumuman"
                        class="w-8 h-8 rounded-full bg-elevated flex items-center justify-center hover:bg-elevated transition">
                        <i data-lucide="x" class="w-4 h-4 text-foreground" aria-hidden="true"></i>
                    </button>
                </div>
                <form class="space-y-4" method="POST" action="{{ route('admin.cms.store') }}" data-modal-form>
                    @csrf
                    <input type="hidden" name="jenis" value="pengumuman">
                    <input type="hidden" name="id" value="">
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5"
                            for="pengumumanJudul">Judul *</label>
                        <input type="text" id="pengumumanJudul" name="judul" class="form-input"
                            placeholder="Judul singkat" required>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5" for="pengumumanIsi">Teks
                            Berjalan *</label>
                        <textarea id="pengumumanIsi" name="deskripsi" class="form-input" placeholder="Pesan pengumuman..." required></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5"
                                for="pengumumanMulai">Tanggal Mulai</label>
                            <input type="date" id="pengumumanMulai" name="tanggal_mulai" class="form-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-muted mb-1.5"
                                for="pengumumanSelesai">Tanggal Berakhir</label>
                            <input type="date" id="pengumumanSelesai" name="tanggal_selesai" class="form-input">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-muted mb-1.5"
                            for="pengumumanStatus">Status</label>
                        <select id="pengumumanStatus" name="status" class="form-input" required>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                    </div>
                    <div class="pt-2">
                        <button type="submit"
                            class="ui-button w-full py-3 text-white text-sm">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL: Konfirmasi Hapus (dipakai semua tab; jenis+id diisi via data-form-fields) -->
    <div id="modalDelete" class="fixed inset-0 z-[100] hidden items-center justify-center p-4">
        <div class="absolute inset-0 modal-overlay" data-action="close-modal" data-target="modalDelete"></div>
        <div class="relative glass-strong rounded-2xl shadow-2xl w-full max-w-sm border border-subtle">
            <button type="button" data-action="close-modal" data-target="modalDelete"
                class="absolute top-4 right-4 w-8 h-8 rounded-full bg-elevated flex items-center justify-center hover:bg-elevated transition"
                aria-label="Tutup dialog">
                <i data-lucide="x" class="w-4 h-4 text-foreground" aria-hidden="true"></i>
            </button>
            <div class="p-6 text-center">
                <div class="w-14 h-14 rounded-2xl bg-rose-500/20 flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="trash-2" class="w-7 h-7 text-rose-400" aria-hidden="true"></i>
                </div>
                <h3 class="text-lg font-black text-foreground mb-1" data-modal-title-slot>Hapus Item?</h3>
                <p class="text-sm text-muted mb-5" data-modal-desc-slot>Item yang dihapus tidak dapat
                    dikembalikan.</p>
                <form method="POST" action="{{ route('admin.cms.delete') }}" data-modal-form>
                    @csrf
                    <input type="hidden" name="jenis" value="">
                    <input type="hidden" name="id" value="">
                    <button type="submit" class="ui-button ui-button-danger w-full">Ya, Hapus</button>
                </form>
            </div>
        </div>
    </div>
@endpush
