@props([
    'status',
    'ukuran' => 'md',
])

@php
    $statusValue = $status instanceof \BackedEnum ? $status->value : (string) $status;
@endphp

<x-badge :status="$statusValue" :ukuran="$ukuran" {{ $attributes }} />
