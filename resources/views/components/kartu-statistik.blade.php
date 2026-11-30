@props([
    'label' => null,
    'judul' => null,
    'nilai' => '0',
    'satuan' => null,
    'keterangan' => null,
    'tren' => null, // e.g. '+12%' or '-5%'
    'trenTipe' => null, // positif, negatif, netral
    'trenPositif' => null,
    'warnaAksen' => null,
    'ikon' => null,
])

@php
    $teksJudul = $judul ?? $label ?? 'Statistik';
    $tipeTren = $trenTipe ?? ($trenPositif === false ? 'negatif' : ($trenPositif === true ? 'positif' : 'netral'));
@endphp

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-[#C9C5BE] bg-white p-5 shadow-xs relative overflow-hidden flex flex-col justify-between']) }}>
    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="text-xs font-semibold text-[#66625C] uppercase tracking-wider">{{ $teksJudul }}</p>
            <div class="mt-2 flex items-baseline gap-1.5 flex-wrap">
                <p class="text-3xl font-extrabold text-[#191919] tabular-nums tracking-tight">{{ $nilai }}</p>
                @if($satuan)
                    <span class="text-xs font-semibold text-[#66625C]">{{ $satuan }}</span>
                @endif
            </div>
        </div>

        @if($ikon || $slot->isNotEmpty())
            <div class="w-12 h-12 rounded-xl bg-[#E8E5DF] text-[#BB080B] border border-[#C9C5BE]/60 flex items-center justify-center shrink-0">
                @if($ikon)
                    {!! $ikon !!}
                @else
                    {{ $slot }}
                @endif
            </div>
        @endif
    </div>

    @if($tren || $keterangan)
        <div class="mt-4 pt-3 border-t border-[#C9C5BE]/60 flex items-center gap-2 text-xs">
            @if($tren)
                @php
                    $isPositive = $tipeTren === 'positif';
                    $isNegative = $tipeTren === 'negatif';
                    $badgeClass = $isPositive
                        ? 'bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]'
                        : ($isNegative ? 'bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]' : 'bg-[#E8E5DF] text-[#191919] border border-[#C9C5BE]');
                @endphp
                <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold shrink-0 {{ $badgeClass }}">
                    @if($isPositive)
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                    @elseif($isNegative)
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                    @endif
                    {{ $tren }}
                </span>
            @endif

            @if($keterangan)
                <span class="text-[#66625C] truncate">{{ $keterangan }}</span>
            @endif
        </div>
    @endif
</div>
