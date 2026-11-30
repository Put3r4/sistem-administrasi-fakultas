@props([
    'name',
    'id' => null,
    'label' => 'Dosen Pembimbing',
    'selected' => null,
    'placeholder' => 'Pilih Dosen...',
    'wajib' => false,
    'bantuan' => null,
    'galat' => null,
    'disabled' => false,
    'dosenList' => null,
])

@php
    $selectId = $id ?? ($name ?? 'dosen-' . md5(uniqid(mt_rand(), true)));
    $selectedValue = old($name, $selected);

    if ($dosenList === null) {
        $dosenList = \App\Models\User::whereHas('perans', function ($q) {
            $q->where('kode', \App\Enums\PeranKode::Dosen->value);
        })
        ->where('status_akun', \App\Enums\StatusAkun::Aktif)
        ->with('profilDosen')
        ->orderBy('name')
        ->get();
    }

    $borderClasses = $galat 
        ? 'border-[#BB080B] text-[#BB080B] focus:border-[#BB080B] focus:ring-[#BB080B]' 
        : 'border-[#C9C5BE] text-[#191919] hover:border-[#191919]/40 focus:border-[#BB080B] focus:ring-[#BB080B]';
@endphp

<div class="w-full">
    @if($label)
        <label for="{{ $selectId }}" class="block text-sm font-medium text-[#191919] mb-1.5">
            {{ $label }}
            @if($wajib)
                <span class="text-[#BB080B] font-semibold" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    <div class="relative rounded-xl shadow-xs">
        <select
            id="{{ $selectId }}"
            name="{{ $name }}"
            @disabled($disabled)
            {{ $attributes->merge([
                'class' => "block w-full appearance-none rounded-xl bg-white px-3.5 py-2.5 pr-10 text-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-offset-0 disabled:bg-[#E8E5DF]/60 disabled:text-neutral-500 disabled:cursor-not-allowed " . $borderClasses
            ]) }}
        >
            <option value="" {{ empty($selectedValue) ? 'selected' : '' }} class="text-neutral-400">
                {{ $placeholder }}
            </option>

            @foreach($dosenList as $dosen)
                @php
                    $dosenId = is_array($dosen) ? $dosen['id'] : $dosen->id;
                    $namaDosen = is_array($dosen) ? $dosen['name'] : $dosen->name;
                    $nidn = is_array($dosen) ? ($dosen['nidn'] ?? null) : ($dosen->profilDosen?->nidn ?? null);
                    $labelOption = $nidn ? "{$namaDosen} (NIDN: {$nidn})" : $namaDosen;
                    $isSelected = (string) $selectedValue === (string) $dosenId;
                @endphp
                <option value="{{ $dosenId }}" @selected($isSelected)>
                    {{ $labelOption }}
                </option>
            @endforeach
        </select>

        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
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
