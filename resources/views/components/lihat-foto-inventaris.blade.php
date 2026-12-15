@props([
    'inventaris' => null,
    'src' => null,
    'nama' => null,
    'label' => 'Lihat foto',
    'lebarPenuh' => false,
])

@php
    $url = $src ?? ($inventaris?->foto_url);
    $judul = $nama ?? ($inventaris?->nama ?? 'Foto Inventaris');
    $tombolClass = $lebarPenuh
        ? 'w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-all'
        : 'inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors';
@endphp

<div
    x-data="{ buka: false, gagal: false }"
    {{ $attributes->class([$lebarPenuh ? 'block w-full' : 'inline-flex']) }}
>
    @if($url)
        <button
            type="button"
            @click="buka = true; gagal = false"
            @class([$tombolClass])
        >
            <svg class="w-3.5 h-3.5 text-[#BB080B] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
            </svg>
            <span>{{ $label }}</span>
        </button>

        <div
            x-show="buka"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
            @keydown.escape.window="buka = false"
            role="dialog"
            aria-modal="true"
            :aria-label="'Preview foto ' + @js($judul)"
        >
            <div
                class="bg-white rounded-3xl max-w-2xl w-full p-5 border border-[#E5E0D8] shadow-xl space-y-4"
                @click.stop
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-[#191919] truncate">{{ $judul }}</h3>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Preview foto inventaris</p>
                    </div>
                    <button
                        type="button"
                        @click="buka = false"
                        class="min-h-[36px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors shrink-0"
                    >
                        Tutup
                    </button>
                </div>

                <div class="rounded-2xl border border-[#C9C5BE] bg-[#F0EDE8] overflow-hidden flex items-center justify-center min-h-[200px]">
                    <template x-if="!gagal">
                        <img
                            src="{{ $url }}"
                            alt="{{ $judul }}"
                            class="max-h-[70vh] w-auto max-w-full object-contain"
                            x-on:error="gagal = true"
                        >
                    </template>
                    <template x-if="gagal">
                        <p class="text-xs text-neutral-500 py-10 px-4 text-center">Foto tidak dapat dimuat.</p>
                    </template>
                </div>
            </div>
        </div>
    @else
        <span @class([
            'text-[11px] text-neutral-400',
            'w-full text-center block' => $lebarPenuh,
        ])>
            Belum ada foto
        </span>
    @endif
</div>
