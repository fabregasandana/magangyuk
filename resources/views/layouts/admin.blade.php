<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') | MagangYuk</title>
    @include('layouts.favicon')
    @include('layouts.theme-init')
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    @stack('styles')
</head>
<body class="dashboard-body admin-body font-sans antialiased">
    <div class="app-shell" x-data="appChrome" @keydown.window.ctrl.k.prevent="openCommand()" @keydown.window.meta.k.prevent="openCommand()" @keydown.window.escape="closeCommand()">
        @include('layouts.admin.sidebar')
        <div class="app-main">
            @include('layouts.admin.header', ['pageTitle' => trim($__env->yieldContent('title', 'Dashboard Admin'))])
            <main id="main-content" class="dashboard-main" tabindex="-1">
                <div class="glass-panel space-y-6">
                    @if (session('success'))
                        <div role="status" class="flex items-start gap-3 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20">
                            <i data-lucide="circle-check" class="w-5 h-5 text-emerald-400 shrink-0" aria-hidden="true"></i>
                            <p class="text-sm font-medium text-emerald-400">{{ session('success') }}</p>
                        </div>
                    @endif
                    @if (session('warning'))
                        <div role="alert" class="flex items-start gap-3 p-4 rounded-xl bg-amber-500/10 border border-amber-500/25">
                            <i data-lucide="triangle-alert" class="w-5 h-5 text-amber-400 shrink-0" aria-hidden="true"></i>
                            <p class="text-sm font-medium text-amber-400">{{ session('warning') }}</p>
                        </div>
                    @endif
                    @if ($errors->any())
                        <div role="alert" class="flex items-start gap-3 p-4 rounded-xl bg-rose-500/10 border border-rose-500/20">
                            <i data-lucide="circle-alert" class="w-5 h-5 text-rose-400 shrink-0" aria-hidden="true"></i>
                            <div class="text-sm text-rose-400">
                                <p class="font-semibold">Mohon periksa kembali isian Anda:</p>
                                <ul class="list-disc list-inside mt-1 space-y-0.5">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif
                    @yield('content')
                </div>
            </main>
        </div>
        @include('layouts.dashboard-overlays', ['role' => 'admin'])
    </div>
    @include('layouts.navigation', ['role' => 'admin', 'variant' => 'bottom'])
    @stack('modals')
    @stack('scripts')
</body>
</html>
