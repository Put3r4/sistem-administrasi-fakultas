@props([
    'judul' => null,
    'deskripsi' => null,
    'headerAksi' => null,
    'footer' => null,
    'latar' => 'putih', // putih, chalk
    'padding' => true,
])

@php
    $bgClass = $latar === 'chalk' ? 'bg-[#E8E5DF]' : 'bg-white';
@endphp

<div {{ $attributes->merge(['class' => "rounded-2xl border border-[#C9C5BE] {$bgClass} shadow-xs transition-shadow duration-150"]) }}>
    @if($judul || $deskripsi || $headerAksi)
        <div class="px-5 py-4 border-b border-[#C9C5BE] flex items-center justify-between gap-4">
            <div>
                @if($judul)
                    <h3 class="text-base font-bold text-[#191919] tracking-tight">{{ $judul }}</h3>
                @endif
                @if($deskripsi)
                    <p class="text-xs text-[#403E3B] mt-0.5 leading-relaxed">{{ $deskripsi }}</p>
                @endif
            </div>
            @if($headerAksi)
                <div class="shrink-0 flex items-center gap-2">
                    {{ $headerAksi }}
                </div>
            @endif
        </div>
    @endif

    <div class="{{ $padding ? 'p-5 sm:p-6' : '' }}">
        {{ $slot }}
    </div>

    @if($footer)
        <div class="px-5 py-3.5 bg-[#E8E5DF]/50 border-t border-[#C9C5BE] rounded-b-2xl flex items-center justify-between gap-3 text-xs text-[#403E3B]">
            {{ $footer }}
        </div>
    @endif
</div>
