@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'value' => null,
    'placeholder' => 'Pilih rentang tanggal (cth. 01/11/2026 s.d. 10/11/2026)',
    'bantuan' => null,
    'galat' => null,
    'wajib' => false,
    'disabled' => false,
])

@php
    $inputId = $id ?? ($name ?? 'date-range-' . md5(uniqid(mt_rand(), true)));
    $borderClasses = $galat 
        ? 'border-[#BB080B] text-[#BB080B] focus:border-[#BB080B] focus:ring-[#BB080B]' 
        : 'border-[#C9C5BE] text-[#191919] hover:border-[#191919]/40 focus:border-[#BB080B] focus:ring-[#BB080B]';
@endphp

<div class="w-full" x-data x-init="window.initDateRangePicker ? window.initDateRangePicker($refs.dateRangeInput) : null">
    @if($label)
        <label for="{{ $inputId }}" class="block text-sm font-medium text-[#191919] mb-1.5">
            {{ $label }}
            @if($wajib)
                <span class="text-[#BB080B] font-semibold" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative rounded-xl shadow-xs">
        <input
            x-ref="dateRangeInput"
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="text"
            value="{{ $value }}"
            placeholder="{{ $placeholder }}"
            @disabled($disabled)
            {{ $attributes->merge([
                'class' => "block w-full rounded-xl bg-white px-3.5 py-2.5 pr-10 text-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-offset-0 disabled:bg-[#E8E5DF]/60 disabled:text-neutral-500 disabled:cursor-not-allowed tabular-nums " . $borderClasses
            ]) }}
        />

        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
        </div>
    </div>

    @if($bantuan && !$galat)
        <p class="mt-1.5 text-xs text-neutral-600">{{ $bantuan }}</p>
    @endif

    @if($galat)
        <p class="mt-1.5 text-xs text-[#BB080B] flex items-center gap-1 font-medium">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
            </svg>
            {{ $galat }}
        </p>
    @endif
</div>
