@props([
    'kolom',
    'label',
])

@php
    $url = \App\Support\UrutanTabel::url($kolom, request());
    $aria = \App\Support\UrutanTabel::ariaSort($kolom, request());
    $aktif = (string) request('sort') === $kolom;
    $asc = strtolower((string) request('dir', 'asc')) === 'asc';
@endphp

<th scope="col" {{ $attributes->merge(['class' => 'px-5 py-3.5']) }} aria-sort="{{ $aria }}">
    <a
        href="{{ $url }}"
        class="inline-flex items-center gap-1.5 hover:text-[#BB080B] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $aktif ? 'text-[#BB080B]' : 'text-[#191919]' }}"
    >
        <span>{{ $label }}</span>
        <svg class="w-3.5 h-3.5 shrink-0 {{ $aktif ? 'text-[#BB080B]' : 'text-[#8C877D]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            @if($aktif && ! $asc)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            @elseif($aktif && $asc)
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
            @else
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4" />
            @endif
        </svg>
    </a>
</th>
