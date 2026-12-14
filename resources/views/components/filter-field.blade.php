@props([
    'label',
    'name',
    'type' => 'select', // select | search | text | date
    'options' => [], // [value => label] untuk select
    'placeholder' => null,
    'autosubmit' => false,
])

@php
    $id = 'filter-'.$name;
    $kelas = 'w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]';
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0 w-full']) }}>
    <label for="{{ $id }}" class="block text-[11px] font-semibold text-[#66625C] mb-1">{{ $label }}</label>

    @if($type === 'select')
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            @if($autosubmit) onchange="this.form.requestSubmit()" @endif
            class="{{ $kelas }}"
        >
            @foreach($options as $value => $teks)
                <option value="{{ $value }}" @selected((string) request($name, '') === (string) $value)>{{ $teks }}</option>
            @endforeach
        </select>
    @elseif($type === 'search')
        <input
            id="{{ $id }}"
            type="search"
            name="{{ $name }}"
            value="{{ request($name) }}"
            placeholder="{{ $placeholder }}"
            class="{{ $kelas }}"
        >
    @elseif($type === 'date')
        <input
            id="{{ $id }}"
            type="date"
            name="{{ $name }}"
            value="{{ request($name) }}"
            class="{{ $kelas }}"
        >
    @else
        <input
            id="{{ $id }}"
            type="text"
            name="{{ $name }}"
            value="{{ request($name) }}"
            placeholder="{{ $placeholder }}"
            class="{{ $kelas }}"
        >
    @endif
</div>
