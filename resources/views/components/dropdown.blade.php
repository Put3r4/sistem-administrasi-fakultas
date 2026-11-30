@props([
    'posisi' => 'kanan', // kanan, kiri
    'lebar' => 'w-48',
])

@php
    $alignmentClasses = $posisi === 'kiri' ? 'left-0 origin-top-left' : 'right-0 origin-top-right';
@endphp

<div x-data="{ buka: false }" @click.outside="buka = false" @keydown.escape.window="buka = false" class="relative inline-block text-left">
    <!-- Tombol Pemicu -->
    <div @click="buka = !buka">
        {{ $trigger }}
    </div>

    <!-- Menu Dropdown -->
    <div
        x-show="buka"
        x-transition:enter="transition ease-out duration-100"
        x-transition:enter-start="transform opacity-0 scale-95"
        x-transition:enter-end="transform opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-75"
        x-transition:leave-start="transform opacity-100 scale-100"
        x-transition:leave-end="transform opacity-0 scale-95"
        x-cloak
        class="absolute z-40 mt-2 {{ $lebar }} {{ $alignmentClasses }} rounded-xl bg-white border border-[#C9C5BE] shadow-lg ring-1 ring-black/5 focus:outline-none divide-y divide-[#C9C5BE]/50 overflow-hidden"
        @click="buka = false"
    >
        {{ $slot }}
    </div>
</div>
