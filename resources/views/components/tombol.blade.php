@props([
    'varian' => 'utama', // utama, sekunder, hantu, teks, bahaya, sukses
    'ukuran' => 'md',    // sm, md, lg
    'tipe' => 'button',
    'type' => null,
    'memuat' => false,
    'disabled' => false,
    'href' => null,
    'icon' => null,
])

@php
    $buttonType = $type ?? $tipe ?: 'button';

    $baseClasses = 'inline-flex items-center justify-center font-semibold transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed select-none cursor-pointer active:scale-[0.98]';

    $sizeClasses = match($ukuran) {
        'sm' => 'px-3 py-2 text-xs rounded-lg gap-1.5 min-h-[36px] sm:min-h-[44px]',
        'lg' => 'px-6 py-3.5 text-base rounded-xl gap-2.5 min-h-[48px]',
        default => 'px-4 py-2.5 text-sm rounded-xl gap-2 min-h-[44px]', // md
    };

    $variantClasses = match($varian) {
        'sekunder' => 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF] hover:border-[#191919]/40 shadow-2xs',
        'hantu', 'teks' => 'bg-transparent text-[#403E3B] hover:text-[#BB080B] hover:bg-[#E8E5DF]/60',
        'bahaya' => 'bg-[#BB080B] text-white hover:bg-[#990609] shadow-xs',
        'sukses' => 'bg-[#1E6B37] text-white hover:bg-[#165129] shadow-xs',
        default => 'bg-[#BB080B] text-white hover:bg-[#990609] shadow-xs', // utama
    };

    $isDisabled = $disabled || $memuat;
@endphp

@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "{$baseClasses} {$sizeClasses} {$variantClasses} " . ($isDisabled ? 'pointer-events-none opacity-50' : '')]) }}>
        @if($memuat)
            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $buttonType }}" {{ $attributes->except('type')->merge(['class' => "{$baseClasses} {$sizeClasses} {$variantClasses}"]) }} @disabled($isDisabled)>
        @if($memuat)
            <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        @endif
        {{ $slot }}
    </button>
@endif
