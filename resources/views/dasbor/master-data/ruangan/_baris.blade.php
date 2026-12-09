@php
    $payload = $ruangan->toArray();
    $payload['anak_count'] = (int) ($ruangan->anak_count ?? 0);
    $payload['inventaris_count'] = (int) ($ruangan->inventaris_count ?? 0);
    $payload['fasilitas'] = $ruangan->fasilitas?->toArray() ?? [];
    $adalahGedung = $ruangan->jenis === \App\Enums\JenisRuangan::Gedung;
@endphp
<tr class="hover:bg-[#F0EDE8]/40 transition-colors {{ ! empty($indent) ? 'bg-[#F0EDE8]/20' : '' }}">
    <td class="px-4 py-3.5 font-bold text-xs text-[#191919] {{ ! empty($indent) ? 'pl-10' : '' }}">
        @if(! empty($indent))
            <span class="text-neutral-400 font-normal mr-1">↳</span>
        @endif
        {{ $ruangan->nama }}
        @if(($ruangan->anak_count ?? 0) > 0)
            <span class="ml-1 text-[10px] font-semibold text-neutral-500">({{ $ruangan->anak_count }} ruang)</span>
        @endif
    </td>
    <td class="px-4 py-3.5 whitespace-nowrap text-xs text-neutral-700">{{ $jenisLabel }}</td>
    <td class="px-4 py-3.5 text-xs text-neutral-600 max-w-xs truncate">{{ $ruangan->keterangan ?: '-' }}</td>
    <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono tabular-nums">{{ $ruangan->fasilitas_count }} item</td>
    <td class="px-4 py-3.5 whitespace-nowrap">
        @if($ruangan->aktif)
            <x-badge varian="sukses" teks="Aktif" />
        @else
            <x-badge varian="netral" teks="Nonaktif" />
        @endif
    </td>
    @if($bisaKelola)
        <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1.5">
            @if($adalahGedung)
                <button
                    type="button"
                    @click="bukaModalSub({{ json_encode($payload) }})"
                    class="px-2.5 py-1.5 rounded-lg border border-[#191919]/20 bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                >
                    + Sub-Ruangan
                </button>
            @endif
            <button type="button" @click="bukaModalEdit({{ json_encode($payload) }})" class="px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors">Ubah</button>
            <button type="button" @click="bukaModalHapus({{ json_encode($payload) }})" class="px-2.5 py-1.5 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors">Hapus</button>
        </td>
    @endif
</tr>
