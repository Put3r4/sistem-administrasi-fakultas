@props([
    'teks' => 'Tooltip',
    'posisi' => 'atas', // atas, bawah, kiri, kanan
])

@php
    $posClasses = match($posisi) {
        'bawah' => 'top-full left-1/2 -translate-x-1/2 mt-1.5',
        'kiri' => 'right-full top-1/2 -translate-y-1/2 mr-1.5',
        'kanan' => 'left-full top-1/2 -translate-y-1/2 ml-1.5',
        default => 'bottom-full left-1/2 -translate-x-1/2 mb-1.5', // atas
    };
@endphp

<div x-data="{ tampil: false }" class="relative inline-flex items-center" @mouseenter="tampil = true" @mouseleave="tampil = false" @focusin="tampil = true" @focusout="tampil = false">
    {{ $slot }}

    <div
        x-show="tampil"
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        x-cloak
        class="absolute z-50 pointer-events-none whitespace-nowrap rounded-lg bg-[#191919] px-2.5 py-1 text-xs font-medium text-white shadow-md {{ $posClasses }}"
        role="tooltip"
    >
        {{ $teks }}
    </div>
</div>
