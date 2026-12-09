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
    $jarakMeter = isset($meta['jarak_kampus_m']) && is_numeric($meta['jarak_kampus_m'])
        ? (int) $meta['jarak_kampus_m']
        : (($lokasiTersedia && $lat !== null && $lng !== null)
            ? app(\App\Services\PengaturanService::class)->jarakDariKampusMeter((float) $lat, (float) $lng)
            : null);
    $jarakLabel = \App\Services\PengaturanService::formatJarakMeter($jarakMeter);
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
                    <span class="{{ (float) $akurasi > 100 ? 'text-[#945B00] font-medium' : 'text-neutral-500' }}">(±{{ round((float) $akurasi) }} m)</span>
                @endif
                @if($jarakLabel)
                    <span class="text-neutral-500">· {{ $jarakLabel }} dari kampus</span>
                @endif
                <a
                    href="https://www.google.com/maps?q={{ number_format((float) $lat, 6, '.', '') }},{{ number_format((float) $lng, 6, '.', '') }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="ml-1 text-[#BB080B] font-semibold hover:underline"
                >
                    Lihat Peta
                </a>
            @else
                <span class="font-semibold text-[#945B00]">Lokasi tidak tersedia</span>
            @endif
        </div>
    </div>
@endif
