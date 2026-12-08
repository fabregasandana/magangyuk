{{-- Footer pagination tabel Manajemen Penilai. --}}
<div class="px-4 py-3 border-t border-subtle flex items-center justify-between">
    <p class="text-xs text-muted">Menampilkan {{ $pagination['dari'] }}–{{ $pagination['sampai'] }} dari
        {{ $pagination['total'] }} {{ $label }}</p>
    <div class="flex gap-1">
        @for ($i = 1; $i <= $pagination['jumlah_halaman']; $i++)
            <span
                class="w-8 h-8 rounded-lg text-xs font-semibold inline-flex items-center justify-center {{ $i === $pagination['halaman_aktif'] ? 'bg-primary text-white' : 'bg-surface text-muted' }}">{{ $i }}</span>
        @endfor
    </div>
</div>
