@props([
    'judul' => 'Belum Ada Data',
    'deskripsi' => 'Data pengajuan atau dokumen belum tersedia pada bagian ini.',
    'tombolTeks' => null,
    'tombolUrl' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-[#C9C5BE] bg-white p-8 sm:p-12 text-center flex flex-col items-center justify-center']) }}>
    <div class="w-16 h-16 rounded-2xl bg-[#E8E5DF] flex items-center justify-center text-[#BB080B] mb-4">
        @if(isset($ikon))
            {{ $ikon }}
        @else
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
        @endif
    </div>

    <h3 class="text-base font-semibold text-[#191919]">{{ $judul }}</h3>
    <p class="text-xs sm:text-sm text-neutral-600 max-w-sm mt-1.5 leading-relaxed">{{ $deskripsi }}</p>

    @if($tombolTeks && $tombolUrl)
        <div class="mt-5">
            <x-tombol href="{{ $tombolUrl }}" varian="utama" ukuran="sm">
                {{ $tombolTeks }}
            </x-tombol>
        </div>
    @elseif($slot->isNotEmpty())
        <div class="mt-5">
            {{ $slot }}
        </div>
    @endif
</div>
