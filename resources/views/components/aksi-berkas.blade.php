@props([
    'lihatUrl' => null,
    'unduhUrl' => null,
    'labelLihat' => 'Buka Dokumen',
    'labelUnduh' => 'Unduh',
    'sekunder' => false,
])

@php
    $ukuranKelas = 'min-h-10 sm:min-h-9 rounded-md px-3 py-1.5 text-xs';

    $ikonKelas = 'h-4 w-4 shrink-0';

    $kelasLihat = $sekunder
        ? 'border border-status-info-border bg-surface text-status-info hover:border-status-info hover:bg-status-info-bg focus-visible:ring-status-info'
        : 'border border-status-info bg-status-info text-surface hover:bg-status-info/90 focus-visible:ring-status-info';

    $kelasUnduh = 'border border-slate-warm bg-surface text-carbon-body hover:border-carbon/40 hover:bg-chalk hover:text-carbon focus-visible:ring-milano';
@endphp

@if($lihatUrl || $unduhUrl)
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
        @if($lihatUrl)
            <a
                href="{{ $lihatUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center justify-center gap-1.5 font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 {{ $ukuranKelas }} {{ $kelasLihat }}"
            >
                <svg class="{{ $ikonKelas }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                </svg>
                <span>{{ $labelLihat }}</span>
            </a>
        @endif

        @if($unduhUrl)
            <a
                href="{{ $unduhUrl }}"
                class="inline-flex items-center justify-center gap-1.5 font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-1 {{ $ukuranKelas }} {{ $kelasUnduh }}"
            >
                <svg class="{{ $ikonKelas }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>{{ $labelUnduh }}</span>
            </a>
        @endif
    </div>
@endif
