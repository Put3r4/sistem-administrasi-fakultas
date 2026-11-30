@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'value' => '',
    'bantuan' => null,
    'galat' => null,
    'checked' => false,
    'disabled' => false,
])

@php
    $radioId = $id ?? ('radio-' . md5(uniqid(mt_rand(), true)));
@endphp

<div class="flex items-start gap-3">
    <div class="flex h-5 items-center">
        <input
            id="{{ $radioId }}"
            name="{{ $name }}"
            type="radio"
            value="{{ $value }}"
            @checked($checked)
            @disabled($disabled)
            {{ $attributes->merge([
                'class' => "h-4 w-4 border-[#C9C5BE] text-[#BB080B] transition-colors focus:ring-2 focus:ring-[#BB080B] focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            ]) }}
        />
    </div>

    @if($label || $slot->isNotEmpty())
        <div class="text-sm">
            <label for="{{ $radioId }}" class="font-medium text-[#191919] select-none cursor-pointer {{ $disabled ? 'opacity-50 cursor-not-allowed' : '' }}">
                {{ $label ?? $slot }}
            </label>
            @if($bantuan && !$galat)
                <p class="text-xs text-neutral-600 mt-0.5">{{ $bantuan }}</p>
            @endif
            @if($galat)
                <p class="text-xs text-[#BB080B] mt-0.5 font-medium">{{ $galat }}</p>
            @endif
        </div>
    @endif
</div>
