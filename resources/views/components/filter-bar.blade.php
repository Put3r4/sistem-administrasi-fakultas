@props([
    'action' => null,
    'method' => 'GET',
])

@php
    $actionUrl = $action ?? url()->current();
    $adaSaringan = collect(request()->query())
        ->except(['page', 'sort', 'dir'])
        ->filter(fn ($v) => $v !== null && $v !== '')
        ->isNotEmpty();
@endphp

<form
    method="{{ $method }}"
    action="{{ $actionUrl }}"
    @if(strtolower((string) $method) === 'get') data-skip-submit-lock="true" @endif
    {{ $attributes->merge(['class' => 'bg-white rounded-2xl border border-[#C9C5BE] p-3.5 shadow-xs']) }}
>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 items-end">
        {{ $slot }}

        <div class="min-w-0 flex flex-wrap items-center gap-2">
            <button
                type="submit"
                class="min-h-[40px] inline-flex items-center justify-center px-4 py-2 text-xs font-semibold rounded-xl bg-[#BB080B] text-white hover:bg-[#990609] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
            >
                Terapkan
            </button>
            @if($adaSaringan)
                <a
                    href="{{ url()->current() }}"
                    class="min-h-[40px] inline-flex items-center justify-center px-4 py-2 text-xs font-semibold rounded-xl border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF]"
                >
                    Atur ulang
                </a>
            @endif
        </div>
    </div>
</form>
