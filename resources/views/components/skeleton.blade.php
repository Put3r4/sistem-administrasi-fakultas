@props([
    'tipe' => 'baris', // baris, kartu, lingkaran, tombol
    'tinggi' => 'h-4',
    'lebar' => 'w-full',
])

@php
    $typeClasses = match($tipe) {
        'lingkaran' => 'rounded-full h-12 w-12 shrink-0',
        'kartu' => 'rounded-2xl h-36 w-full',
        'tombol' => 'rounded-xl h-10 w-28',
        default => "rounded-lg {$tinggi} {$lebar}", // baris
    };
@endphp

<div {{ $attributes->merge(['class' => "animate-pulse bg-[#C9C5BE]/50 {$typeClasses}"]) }} aria-hidden="true"></div>
