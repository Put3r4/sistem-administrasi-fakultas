@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'bantuan' => null,
    'galat' => null,
    'wajib' => false,
    'disabled' => false,
    'placeholder' => 'Pilih salah satu...',
])

@php
    $selectId = $id ?? ($name ?? 'select-' . md5(uniqid((string) mt_rand(), true)));
    $borderClasses = $galat 
        ? 'border-[#BB080B] text-[#BB080B] focus:border-[#BB080B] focus:ring-2 focus:ring-[#BB080B]' 
        : 'border-[#C9C5BE] text-[#191919] hover:border-[#8C877D] focus:border-[#BB080B] focus:ring-2 focus:ring-[#BB080B]';
@endphp

<div class="w-full">
    @if($label)
        <label for="{{ $selectId }}" class="block text-sm font-semibold text-[#191919] mb-1.5">
            {{ $label }}
            @if($wajib)
                <span class="text-[#BB080B] font-bold" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative rounded-xl shadow-xs">
        <select
            id="{{ $selectId }}"
            name="{{ $name }}"
            @disabled($disabled)
            {{ $attributes->merge([
                'class' => "block w-full min-h-[44px] appearance-none rounded-xl bg-white px-3.5 py-2.5 pr-10 text-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-offset-0 disabled:bg-[#E8E5DF]/60 disabled:text-neutral-500 disabled:cursor-not-allowed cursor-pointer " . $borderClasses
            ]) }}
        >
            @if($placeholder)
                <option value="" disabled selected class="text-neutral-400">{{ $placeholder }}</option>
            @endif
            {{ $slot }}
        </select>

        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#66625C]">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </div>
    </div>

    @if($bantuan && !$galat)
        <p class="mt-1.5 text-xs text-[#66625C]">{{ $bantuan }}</p>
    @endif

    @if($galat)
        <p class="mt-1.5 text-xs text-[#BB080B] flex items-center gap-1 font-semibold">
            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-5a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 5zm0 10a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/>
            </svg>
            {{ $galat }}
        </p>
    @endif
</div>
