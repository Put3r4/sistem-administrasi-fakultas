@props([
    'langkah' => [], // array of ['nomor' => 1, 'judul' => 'Biodata', 'deskripsi' => 'Data diri pemohon']
    'langkahAktif' => 1,
    'alpineLangkah' => null,
])

@php
    $daftarLangkah = array_values($langkah);
    $totalLangkah = max(1, count($daftarLangkah));

    $ekspresiAlpine = $alpineLangkah
        ?? $attributes->get('x-bind:langkah-aktif')
        ?? $attributes->get('x-bind:langkahaktif')
        ?? $attributes->get(':langkah-aktif')
        ?? $attributes->get(':langkahaktif');

    $ekspresiAman = is_string($ekspresiAlpine) && preg_match('/^[A-Za-z_][A-Za-z0-9_.]*$/', trim($ekspresiAlpine))
        ? trim($ekspresiAlpine)
        : null;

    $nilaiAwal = (int) $langkahAktif;
@endphp

<div class="w-full">
    <ol
        class="grid w-full items-start"
        style="grid-template-columns: repeat({{ $totalLangkah }}, minmax(0, 1fr));"
    >
        @foreach($daftarLangkah as $index => $item)
            @php
                $num = (int) ($item['nomor'] ?? ($index + 1));
                $isFirst = $index === 0;
                $isLast = $index === $totalLangkah - 1;
                $isCompleted = $num < $nilaiAwal;
                $isCurrent = $num === $nilaiAwal;
            @endphp

            <li class="relative flex flex-col items-center text-center px-2 sm:px-4">
                @if(! $isFirst)
                    <div
                        class="absolute top-4 right-1/2 left-0 h-0.5 -translate-y-1/2 transition-colors duration-200 {{ $ekspresiAman ? '' : (($isCompleted || $isCurrent) ? 'bg-[#BB080B]' : 'bg-[#C9C5BE]') }}"
                        @if($ekspresiAman)
                            :class="{ 'bg-[#BB080B]': {{ $ekspresiAman }} >= {{ $num }}, 'bg-[#C9C5BE]': {{ $ekspresiAman }} < {{ $num }} }"
                        @endif
                        aria-hidden="true"
                    ></div>
                @endif

                @if(! $isLast)
                    <div
                        class="absolute top-4 left-1/2 right-0 h-0.5 -translate-y-1/2 transition-colors duration-200 {{ $ekspresiAman ? '' : ($isCompleted ? 'bg-[#BB080B]' : 'bg-[#C9C5BE]') }}"
                        @if($ekspresiAman)
                            :class="{ 'bg-[#BB080B]': {{ $ekspresiAman }} > {{ $num }}, 'bg-[#C9C5BE]': {{ $ekspresiAman }} <= {{ $num }} }"
                        @endif
                        aria-hidden="true"
                    ></div>
                @endif

                <span
                    class="relative z-10 flex items-center justify-center w-8 h-8 rounded-full text-xs font-bold tabular-nums transition-all duration-200 {{ $ekspresiAman ? '' : ($isCompleted ? 'bg-[#BB080B] text-white shadow-xs' : ($isCurrent ? 'border-2 border-[#BB080B] text-[#BB080B] bg-white ring-4 ring-[#BB080B]/15' : 'bg-[#E8E5DF] text-neutral-600 border border-[#C9C5BE]')) }}"
                    @if($ekspresiAman)
                        :class="{
                            'bg-[#BB080B] text-white shadow-xs': {{ $ekspresiAman }} > {{ $num }},
                            'border-2 border-[#BB080B] text-[#BB080B] bg-white ring-4 ring-[#BB080B]/15': {{ $ekspresiAman }} === {{ $num }},
                            'bg-[#E8E5DF] text-neutral-600 border border-[#C9C5BE]': {{ $ekspresiAman }} < {{ $num }}
                        }"
                    @endif
                >
                    @if($ekspresiAman)
                        <svg x-show="{{ $ekspresiAman }} > {{ $num }}" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span x-show="{{ $ekspresiAman }} <= {{ $num }}">{{ $num }}</span>
                    @elseif($isCompleted)
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                        </svg>
                    @else
                        <span>{{ $num }}</span>
                    @endif
                </span>

                <div class="mt-2.5 space-y-0.5 max-w-[180px]">
                    <span
                        class="block text-xs font-semibold leading-snug transition-colors duration-200 {{ $ekspresiAman ? '' : ($isCurrent ? 'text-[#BB080B]' : ($isCompleted ? 'text-[#191919]' : 'text-neutral-500')) }}"
                        @if($ekspresiAman)
                            :class="{
                                'text-[#BB080B]': {{ $ekspresiAman }} === {{ $num }},
                                'text-[#191919]': {{ $ekspresiAman }} > {{ $num }},
                                'text-neutral-500': {{ $ekspresiAman }} < {{ $num }}
                            }"
                        @endif
                    >
                        {{ $item['judul'] }}
                    </span>
                    @if(isset($item['deskripsi']))
                        <span class="hidden sm:block text-[11px] text-neutral-500 font-normal leading-snug">
                            {{ $item['deskripsi'] }}
                        </span>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
</div>
