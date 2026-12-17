@extends('layouts.dashboardUser')

@section('title', 'Profil Peserta')

@php
    $namaProfil = auth()->check() ? auth()->user()->name : ($peserta['nama'] ?? 'Peserta Magang');
    $idProfil = auth()->check() ? auth()->user()->id : ($peserta['id_peserta'] ?? '—');
    // Email: pakai akun yang login bila ada, fallback ke data dummy controller.
    $emailProfil = auth()->user()?->email ?? ($pribadi['email'] ?? '—');

    $inisialProfil = collect(explode(' ', trim($namaProfil)))
        ->filter()
        ->take(2)
        ->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
        ->implode('') ?: 'P';
@endphp

@section('content')
    <div class="space-y-6 text-foreground">

        <x-page-header eyebrow="Data pribadi" title="Profil Peserta" description="Data diri dan informasi magang">
            <a href="{{ route('peserta.dashboard') }}" class="ui-button-secondary inline-flex items-center gap-2 px-4 py-2.5 text-sm">
                <i data-lucide="arrow-left" class="w-4 h-4" aria-hidden="true"></i>
                Kembali ke dashboard
            </a>
        </x-page-header>

        <!-- Profile Header Card -->
        <div class="glass-card rounded-2xl p-6">
            <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
                <div class="relative shrink-0">
                    @if (auth()->user()?->urlAvatar())
                        <img src="{{ auth()->user()->urlAvatar() }}" alt="Foto profil {{ $namaProfil }}"
                            class="w-24 h-24 rounded-2xl object-cover border border-subtle">
                    @else
                        <div class="w-24 h-24 bg-gradient-to-br from-komdigi-blue to-komdigi-cerulean flex items-center justify-center text-white text-3xl font-black/40">
                            {{ $inisialProfil }}
                        </div>
                    @endif
                    <div class="absolute -bottom-1.5 -right-1.5 w-8 h-8 bg-emerald-500 rounded-full border-4 border-subtle flex items-center justify-center">
                        <i data-lucide="check" class="w-4 h-4 text-white" aria-hidden="true"></i>
                    </div>
                </div>
                <div class="flex-1 text-center sm:text-left">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <div class="flex items-center justify-center sm:justify-start gap-2 mb-1">
                                <h2 class="text-xl font-black text-foreground">{{ $namaProfil }}</h2>
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-emerald-500/20 text-emerald-400 text-[11px] font-bold rounded-full border border-emerald-500/30">
                                    <span class="w-1.5 h-1.5 bg-emerald-400 rounded-full"></span>
                                    {{ $peserta['status'] }}
                                </span>
                            </div>
                            <p class="text-sm text-muted">ID Peserta: <span class="text-komdigi-cerulean font-semibold">{{ $idProfil }}</span></p>
                            <p class="text-sm text-muted mt-0.5">Peserta Magang · {{ $peserta['unit_kerja'] }}</p>
                        </div>
                        <form action="{{ route('peserta.profil.foto') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <label class="px-4 py-2 bg-elevated text-foreground text-sm font-semibold rounded-xl hover:bg-elevated transition border border-subtle cursor-pointer">
                                Ubah Foto
                                <input type="file" name="foto" accept="image/*" class="hidden"
                                    onchange="this.form.submit()">
                            </label>
                        </form>
                        @if (auth()->user()?->urlAvatar())
                            <form action="{{ route('peserta.profil.foto.hapus') }}" method="POST"
                                onsubmit="return confirm('Hapus foto profil dan kembali ke inisial?')">
                                @csrf
                                <button type="submit" class="px-4 py-2 bg-elevated text-rose-400 text-sm font-semibold rounded-xl hover:bg-elevated transition border border-subtle">
                                    Hapus Foto
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Data Pribadi -->
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="font-bold text-foreground">Data Pribadi</h3>
                <button type="button" class="text-sm font-semibold text-komdigi-cerulean hover:text-foreground transition">Edit</button>
            </div>
            <div class="grid sm:grid-cols-2 gap-x-8 gap-y-5">
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Nama Lengkap</p>
                    <p class="text-sm font-semibold text-foreground">{{ $pribadi['nama'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">NIM / NIS</p>
                    <p class="text-sm font-semibold text-foreground">{{ $pribadi['nim'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Tempat, Tanggal Lahir</p>
                    <p class="text-sm font-semibold text-foreground">{{ $pribadi['ttl'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Jenis Kelamin</p>
                    <p class="text-sm font-semibold text-foreground">{{ $pribadi['jenis_kelamin'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Email</p>
                    <p class="text-sm font-semibold text-foreground">{{ $emailProfil }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">No. HP / WhatsApp</p>
                    <p class="text-sm font-semibold text-foreground">{{ $pribadi['hp'] }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs font-medium text-muted mb-1">Alamat</p>
                    <p class="text-sm font-semibold text-foreground">{{ $pribadi['alamat'] }}</p>
                </div>
            </div>
        </div>

        <!-- Data Magang -->
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="font-bold text-foreground">Data Magang</h3>
            </div>
            <div class="grid sm:grid-cols-2 gap-x-8 gap-y-5">
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Institusi</p>
                    <p class="text-sm font-semibold text-foreground">{{ $magang['institusi'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Program Studi</p>
                    <p class="text-sm font-semibold text-foreground">{{ $magang['prodi'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Unit Kerja</p>
                    <p class="text-sm font-semibold text-foreground">{{ $magang['unit_kerja'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Pembimbing</p>
                    <p class="text-sm font-semibold text-foreground">{{ $magang['pembimbing'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Penguji</p>
                    <p class="text-sm font-semibold text-foreground">{{ $magang['penguji'] ?? 'Belum ditentukan' }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Periode Magang</p>
                    <p class="text-sm font-semibold text-foreground">{{ $magang['periode'] }}</p>
                </div>
                <div>
                    <p class="text-xs font-medium text-muted mb-1">Status</p>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-500/20 text-emerald-400 text-xs font-bold rounded-full border border-emerald-500/30">
                        <span class="w-1.5 h-1.5 bg-emerald-400 rounded-full"></span>
                        {{ $magang['status'] }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Keamanan Akun -->
        <div class="glass-card rounded-2xl p-6">
            <div class="flex items-center gap-2 mb-5">
                <div class="w-8 h-8 rounded-lg bg-komdigi-cerulean/20 flex items-center justify-center">
                    <i data-lucide="lock-keyhole" class="w-4 h-4 text-komdigi-cerulean" aria-hidden="true"></i>
                </div>
                <h3 class="text-base font-bold text-foreground">Keamanan Akun</h3>
            </div>
            <p class="text-xs text-muted mb-4">Ubah password awal akunmu kapan saja. Password minimal 8 karakter.</p>
            <form method="POST" action="{{ route('peserta.password.update') }}">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="sm:col-span-2">
                        <label class="form-label" for="oldPass">Password Saat Ini</label>
                        <input type="password" class="form-input" id="oldPass" name="password_lama" placeholder="Masukkan password saat ini" required>
                    </div>
                    <div>
                        <label class="form-label" for="newPass">Password Baru</label>
                        <input type="password" class="form-input" id="newPass" name="password_baru" placeholder="Minimal 8 karakter" required>
                    </div>
                    <div>
                        <label class="form-label" for="confirmPass">Konfirmasi Password Baru</label>
                        <input type="password" class="form-input" id="confirmPass" name="password_baru_confirmation" placeholder="Ulangi password baru" required>
                    </div>
                </div>
                <div class="flex justify-end mt-4">
                    <button type="submit" class="ui-button px-5 py-2.5 text-sm">Ubah Password</button>
                </div>
            </form>
        </div>
    </div>
@endsection
