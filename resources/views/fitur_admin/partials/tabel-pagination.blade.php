{{-- Footer pagination tabel admin: halaman aktif diambil dari query string. --}}
@php
    $param = $param ?? 'page';
@endphp
<div class="px-4 py-3 border-t border-subtle flex items-center justify-between">
    <p class="text-xs text-muted">Menampilkan {{ $pagination['dari'] }}–{{ $pagination['sampai'] }} dari
        {{ $pagination['total'] }} {{ $label }}</p>
    <div class="flex gap-1">
        @for ($i = 1; $i <= $pagination['jumlah_halaman']; $i++)
            <a href="{{ request()->fullUrlWithQuery([$param => $i]) }}" @if($i === $pagination['halaman_aktif']) aria-current="page" @endif
                class="w-8 h-8 rounded-lg text-xs font-semibold inline-flex items-center justify-center {{ $i === $pagination['halaman_aktif'] ? 'bg-primary text-white' : 'bg-surface text-muted hover:bg-elevated' }}">{{ $i }}</a>
        @endfor
    </div>
</div>
