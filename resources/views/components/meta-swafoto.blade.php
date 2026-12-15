@props([
    'berkas' => null,
])

@php
    $meta = is_array($berkas?->metadata ?? null) ? $berkas->metadata : [];
    $waktu = $meta['waktu_lokal'] ?? null;
    $lokasiTersedia = (bool) ($meta['lokasi_tersedia'] ?? false);
    $lat = $meta['lat'] ?? null;
    $lng = $meta['lng'] ?? null;
    $akurasi = $meta['akurasi'] ?? null;
@endphp

@if($berkas)
    <div {{ $attributes->merge(['class' => 'mt-1.5 space-y-0.5 text-[11px] text-neutral-600']) }}>
        <div>
            Waktu:
            <span class="font-semibold text-[#191919]">{{ $waktu ?: 'Tidak tercatat' }}</span>
        </div>
        <div>
            Lokasi:
            @if($lokasiTersedia && $lat !== null && $lng !== null)
                <span class="font-mono font-semibold text-[#191919]">{{ number_format((float) $lat, 5, '.', '') }}, {{ number_format((float) $lng, 5, '.', '') }}</span>
                @if($akurasi !== null)
                    <span class="text-neutral-500">(±{{ round((float) $akurasi) }} m)</span>
                @endif
            @else
                <span class="font-semibold text-[#945B00]">Lokasi tidak tersedia</span>
            @endif
        </div>
    </div>
@endif
