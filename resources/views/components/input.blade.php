@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'tipe' => 'text',
    'placeholder' => null,
    'bantuan' => null,
    'galat' => null,
    'wajib' => false,
    'disabled' => false,
    'readonly' => false,
    'awalan' => null,
    'akhiran' => null,
])

@php
    $inputId = $id ?? ($name ?? 'input-' . md5(uniqid((string) mt_rand(), true)));
    $borderClasses = $galat 
        ? 'border-[#BB080B] text-[#BB080B] focus:border-[#BB080B] focus:ring-2 focus:ring-[#BB080B]' 
        : 'border-[#C9C5BE] text-[#191919] hover:border-[#8C877D] focus:border-[#BB080B] focus:ring-2 focus:ring-[#BB080B]';
@endphp

<div class="w-full">
    @if($label)
        <label for="{{ $inputId }}" class="block text-sm font-semibold text-[#191919] mb-1.5">
            {{ $label }}
            @if($wajib)
                <span class="text-[#BB080B] font-bold" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative rounded-xl shadow-xs">
        @if($awalan)
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#66625C] text-sm">
                {{ $awalan }}
            </div>
        @endif

        <input
            id="{{ $inputId }}"
            name="{{ $name }}"
            type="{{ $tipe }}"
            placeholder="{{ $placeholder }}"
            @disabled($disabled)
            @readonly($readonly)
            {{ $attributes->merge([
                'class' => "block w-full min-h-[44px] rounded-xl bg-white text-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-offset-0 disabled:bg-[#E8E5DF]/60 disabled:text-neutral-500 disabled:cursor-not-allowed " 
                    . $borderClasses 
                    . ($awalan ? ' pl-10' : ' pl-3.5') 
                    . ($akhiran ? ' pr-10' : ' pr-3.5') 
                    . ' py-2.5'
            ]) }}
        />

        @if($akhiran)
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#66625C] text-sm">
                {{ $akhiran }}
            </div>
        @endif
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
