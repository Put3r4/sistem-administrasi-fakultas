@props([
    'items' => [], // array of ['label' => 'Beranda', 'url' => '/'] or string labels
])

<nav class="flex" aria-label="Breadcrumb">
    <ol class="inline-flex items-center space-x-1.5 sm:space-x-2 text-xs text-neutral-500">
        <li class="inline-flex items-center">
            <a href="/" class="inline-flex items-center gap-1.5 text-neutral-600 hover:text-[#BB080B] transition-colors font-medium">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span>Beranda</span>
            </a>
        </li>

        @foreach($items as $index => $item)
            @php
                $isLast = $index === count($items) - 1;
                $label = is_array($item) ? ($item['label'] ?? '') : $item;
                $url = is_array($item) ? ($item['url'] ?? null) : null;
            @endphp

            <li class="flex items-center">
                <svg class="w-3.5 h-3.5 text-neutral-400 mx-1 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                @if(!$isLast && $url)
                    <a href="{{ $url }}" class="text-neutral-600 hover:text-[#BB080B] transition-colors font-medium">
                        {{ $label }}
                    </a>
                @else
                    <span class="font-semibold text-[#191919] select-none" aria-current="page">
                        {{ $label }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
