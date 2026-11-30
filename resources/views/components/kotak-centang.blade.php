@props([
    'label' => null,
    'id' => null,
    'name' => null,
    'value' => '1',
    'bantuan' => null,
    'galat' => null,
    'checked' => false,
    'disabled' => false,
])

@php
    $checkId = $id ?? ($name ?? 'checkbox-' . md5(uniqid((string) mt_rand(), true)));
@endphp

<div class="flex items-start gap-3 min-h-[44px] py-1">
    <div class="flex h-5 items-center mt-0.5">
        <input
            id="{{ $checkId }}"
            name="{{ $name }}"
            type="checkbox"
            value="{{ $value }}"
            @checked($checked)
            @disabled($disabled)
            {{ $attributes->merge([
                'class' => "h-4 w-4 rounded border-[#C9C5BE] text-[#BB080B] transition-colors focus:ring-2 focus:ring-[#BB080B] focus:ring-offset-1 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            ]) }}
        />
    </div>

    @if($label || $slot->isNotEmpty())
        <div class="text-sm">
            <label for="{{ $checkId }}" class="font-semibold text-[#191919] select-none cursor-pointer leading-snug {{ $disabled ? 'opacity-50 cursor-not-allowed' : '' }}">
                {{ $label ?? $slot }}
            </label>
            @if($bantuan && !$galat)
                <p class="text-xs text-[#66625C] mt-0.5 leading-relaxed">{{ $bantuan }}</p>
            @endif
            @if($galat)
                <p class="text-xs text-[#BB080B] mt-0.5 font-semibold">{{ $galat }}</p>
            @endif
        </div>
    @endif
</div>
