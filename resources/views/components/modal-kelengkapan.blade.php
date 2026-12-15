@props([
    'nama',
    'judul' => 'Kelengkapan Barang',
    'items' => [],
    'tampilKondisi' => false,
])

{{-- Buka dengan: window.dispatchEvent(new CustomEvent('buka-modal-{{ $nama }}')) --}}
<x-modal :nama="$nama" :judul="$judul" ukuran="sm">
    <div class="space-y-3 text-xs">
        @if(count($items) === 0)
            <p class="p-3 rounded-xl border border-dashed border-[#C9C5BE] text-neutral-500 text-center">
                Barang ini tidak memiliki kelengkapan tambahan.
            </p>
        @else
            <p class="text-neutral-600 leading-relaxed">
                Barang berikut ikut diserahkan bersama barang utama dan wajib dikembalikan lengkap.
            </p>
            <ul class="space-y-1.5">
                @foreach($items as $item)
                    <li class="flex items-center justify-between gap-3 p-2.5 rounded-xl border border-[#C9C5BE] bg-white">
                        <span class="font-semibold text-[#191919]">
                            {{ $item->nama }}
                            @if($item->kode)
                                <span class="font-mono text-[10px] text-neutral-500">({{ $item->kode }})</span>
                            @endif
                        </span>
                        <span class="flex items-center gap-2 shrink-0">
                            <span class="font-mono text-neutral-600">{{ $item->jumlah }} pcs</span>
                            @if($tampilKondisi && ! empty($item->kondisi_kembali))
                                <span @class([
                                    'px-2 py-0.5 rounded-full text-[10px] font-bold border',
                                    'bg-[#EAF5ED] text-[#1E6B37] border-[#B6DFCA]' => $item->kondisi_kembali === 'kembali',
                                    'bg-[#FEF7E8] text-[#945B00] border-[#F7DCB0]' => $item->kondisi_kembali === 'rusak',
                                    'bg-[#FDE8E8] text-[#BB080B] border-[#F8B4B4]' => $item->kondisi_kembali === 'hilang',
                                ])>{{ ucfirst($item->kondisi_kembali) }}</span>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="pt-2 flex justify-end border-t border-[#C9C5BE]">
            <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-{{ $nama }}'))">
                Tutup
            </x-tombol>
        </div>
    </div>
</x-modal>
