@extends('layouts.admin')

@section('title', 'Profil Admin')

@section('content')
    <x-page-header eyebrow="Akun" title="Profil Admin" description="Identitas akun, foto profil, dan keamanan" />

    <div class="grid gap-5 xl:grid-cols-3">
        <!-- Kartu profil + foto -->
        <div class="glass-card rounded-2xl p-6 sm:p-8 xl:col-span-2">
            <div class="flex flex-col md:flex-row items-center md:items-start gap-6">
                <div class="relative shrink-0">
                    @if ($akun['avatar'])
                        <img src="{{ $akun['avatar'] }}" alt="Foto profil {{ $akun['nama'] }}"
                            class="w-28 h-28 rounded-2xl object-cover border border-subtle">
                    @else
                        <div class="w-28 h-28 bg-gradient-to-br from-komdigi-blue to-komdigi-cerulean flex items-center justify-center text-white text-3xl font-black/30">
                            {{ $akun['inisial'] }}
                        </div>
                    @endif
                    <form action="{{ route('admin.profil.foto') }}" method="POST" enctype="multipart/form-data"
                        class="absolute -bottom-2 -right-2">
                        @csrf
                        <label class="w-9 h-9 rounded-xl bg-elevated border border-subtle flex items-center justify-center text-foreground hover:bg-elevated transition cursor-pointer"
                            title="Ubah foto">
                            <i data-lucide="camera" class="w-4 h-4" aria-hidden="true"></i>
                            <input type="file" name="foto" accept="image/*" class="hidden" onchange="this.form.submit()">
                        </label>
                    </form>
                    @if ($akun['avatar'])
                        <form action="{{ route('admin.profil.foto.hapus') }}" method="POST" class="absolute -top-2 -right-2"
                            onsubmit="return confirm('Hapus foto profil dan kembali ke inisial?')">
                            @csrf
                            <button type="submit" class="w-9 h-9 rounded-xl bg-elevated border border-subtle flex items-center justify-center text-rose-400 hover:bg-elevated transition"
                                title="Hapus foto">
                                <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                            </button>
                        </form>
                    @endif
                </div>

                <div class="flex-1 text-center md:text-left">
                    <div class="flex flex-col md:flex-row md:items-center gap-2 md:gap-3 mb-1">
                        <h2 class="text-2xl font-black text-foreground">{{ $akun['nama'] }}</h2>
                        <span class="inline-flex self-center md:self-auto items-center gap-1.5 px-3 py-1 rounded-full bg-komdigi-blue/15 text-komdigi-cerulean text-xs font-bold border border-komdigi-cerulean/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-komdigi-cerulean"></span> {{ $akun['role'] }}
                        </span>
                    </div>
                    <p class="text-sm text-muted">Email: <span class="text-foreground font-semibold">{{ $akun['email'] }}</span></p>
                    <p class="mt-2 text-xs leading-relaxed text-muted max-w-md">
                        Foto profil tampil di seluruh dashboard dan halaman profil. Pilih foto persegi berukuran
                        kurang lebih 400×400 px (maks. 2 MB) untuk hasil terbaik.
                    </p>
                </div>
            </div>
        </div>

        <!-- Keamanan -->
        <div class="glass-card rounded-2xl p-5 sm:p-6">
            <div class="flex items-start gap-3 mb-4">
                <span class="dash-icon-tile"><i data-lucide="shield-check" class="w-4 h-4" aria-hidden="true"></i></span>
                <div>
                    <h2 class="dash-card-title">Keamanan Akun</h2>
                    <p class="dash-card-subtitle">Ganti password secara berkala.</p>
                </div>
            </div>
            <form class="space-y-4" method="POST" action="{{ route('admin.profil.password') }}">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="passwordLama">Password Saat Ini</label>
                    <input type="password" id="passwordLama" name="password_lama" class="form-input" required autocomplete="current-password">
                    @error('password_lama')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="passwordBaru">Password Baru</label>
                    <input type="password" id="passwordBaru" name="password_baru" class="form-input" required autocomplete="new-password">
                    @error('password_baru')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-muted mb-1.5" for="passwordKonfirmasi">Konfirmasi Password Baru</label>
                    <input type="password" id="passwordKonfirmasi" name="password_baru_confirmation" class="form-input" required autocomplete="new-password">
                </div>
                <button type="submit" class="ui-button w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm">
                    <i data-lucide="key-round" class="w-4 h-4" aria-hidden="true"></i>
                    Simpan Password Baru
                </button>
            </form>
        </div>
    </div>
@endsection
