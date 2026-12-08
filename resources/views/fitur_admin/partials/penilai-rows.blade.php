{{--
    Baris tabel Manajemen Penilai (dipakai tab pembimbing & penguji).
    Parameter: $daftar (array baris), $statusBadges, $kosong (pesan tabel kosong).
--}}
@forelse ($daftar as $p)
    @php $badge = $statusBadges[$p['status']] ?? $statusBadges['nonaktif']; @endphp
    <tr class="table-row border-b border-subtle {{ $p['status'] === 'nonaktif' ? 'opacity-60' : '' }}"
        data-row
        data-unit="{{ $p['unit_key'] }}"
        data-status="{{ $p['status'] }}"
        @if ($p['role'] !== 'penguji') data-beban="{{ $p['beban_key'] }}" @endif>
        <td class="px-4 py-3.5">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-gradient-to-br {{ $p['gradient'] }} flex items-center justify-center text-white text-xs font-bold shrink-0">{{ $p['initial'] }}</div>
                <div>
                    <p class="font-semibold text-foreground">{{ $p['nama'] }}</p>
                    <p class="text-[11px] text-muted">{{ $p['email'] }}</p>
                </div>
            </div>
        </td>
        <td class="px-4 py-3.5">
            <p class="text-foreground text-xs">{{ $p['nip'] }}</p>
            <p class="text-[11px] text-muted">{{ $p['unit'] }}</p>
        </td>
        <td class="px-4 py-3.5 text-center">
            <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg {{ $p['jumlah_peserta'] > 0 ? 'bg-komdigi-blue/20 text-komdigi-cerulean' : 'bg-elevated text-muted' }} text-sm font-bold">{{ $p['jumlah_peserta'] }}</span>
        </td>
        <td class="px-4 py-3.5 text-center">
            @if ($p['jumlah_peserta'] > 0)
                <div class="flex items-center justify-center gap-1.5">
                    <span class="text-amber-400 font-bold">{{ $p['skor'] }}</span>
                    <div class="w-16 h-1.5 bg-elevated rounded-full overflow-hidden">
                        <div class="h-full bg-gradient-to-r from-amber-500 to-amber-400 rounded-full"
                            style="width: {{ $p['skor_persen'] }}%"></div>
                    </div>
                </div>
            @else
                <span class="text-muted text-sm">—</span>
            @endif
        </td>
        <td class="px-4 py-3.5">
            <span class="inline-flex items-center gap-1 px-2.5 py-1 {{ $badge['class'] }} text-[11px] font-bold rounded-full border">
                @if ($badge['dot'])
                    <span class="w-1.5 h-1.5 {{ $badge['dot'] }} rounded-full"></span>
                @endif
                {{ $badge['label'] }}
            </span>
        </td>
        <td class="px-4 py-3.5">
            @include('layouts.admin.row-actions', [
                'actions' => [
                    'detail_modal' => 'modalDetail-' . $p['id'],
                    'edit_modal' => 'modalPenilai',
                    'edit_title' => 'Edit ' . ($p['role'] === 'penguji' ? 'Penguji' : 'Pembimbing') . ' – ' . $p['nama'],
                    'edit_fields' => $p['form'],
                    'assign_modal' => 'modalAssign-' . $p['id'],
                    'assign_title' => 'Assign / Unassign Peserta',
                    'assign_desc' => $p['nama'],
                    'form_field' => $p['role'] === 'penguji' ? 'penguji_id' : 'pembimbing_id',
                    'form_value' => $p['id'],
                    'toggle_url' => route('admin.penilai.toggle'),
                    'toggle_id' => $p['id'],
                    'toggle_active' => $p['status'] === 'aktif',
                    'delete_url' => route('admin.penilai.delete'),
                    'delete_label' => $p['nama'] . ' (' . $p['id'] . ')',
                ],
            ])
        </td>
    </tr>
@empty
    <tr>
        <td colspan="6" class="px-4 py-8 text-center text-sm text-muted">{{ $kosong }}</td>
    </tr>
@endforelse
