@props([
    'status',
    'ukuran' => 'md',
    'label' => null,
    'varian' => null,
])

@php
    $statusValue = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $statusLabel = $label ?? ($status instanceof \App\Enums\StatusPeminjamanRuangan ? $status->label() : null);
    $statusVarian = $varian ?? ($status instanceof \App\Enums\StatusPeminjamanRuangan ? $status->varianBadge() : null);
@endphp

<x-badge :status="$statusValue" :label="$statusLabel" :varian="$statusVarian" :ukuran="$ukuran" {{ $attributes }} />
