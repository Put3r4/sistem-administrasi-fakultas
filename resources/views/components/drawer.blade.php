@props([
    'nama' => null,
    'judul' => 'Drawer',
    'posisi' => 'kanan', // kanan, kiri
    'lebar' => 'max-w-md',
])

@php
    $isRight = $posisi === 'kanan';
@endphp

<div
    x-data="{ 
        buka: false,
        namaDrawer: '{{ $nama }}'
    }"
    x-init="
        if (namaDrawer) {
            window.addEventListener('buka-drawer-' + namaDrawer, () => { buka = true; });
            window.addEventListener('tutup-drawer-' + namaDrawer, () => { buka = false; });
        }
    "
    @keydown.escape.window="buka = false"
    x-show="buka"
    x-cloak
    class="relative z-50"
    role="dialog"
    aria-modal="true"
>
    <!-- Backdrop -->
    <div
        x-show="buka"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-[#191919]/60 backdrop-blur-xs transition-opacity"
        @click="buka = false"
    ></div>

    <div class="fixed inset-0 overflow-hidden">
        <div class="absolute inset-0 overflow-hidden">
            <div class="pointer-events-none fixed inset-y-0 {{ $isRight ? 'right-0 pl-10' : 'left-0 pr-10' }} flex max-w-full">
                <!-- Panel Drawer -->
                <div
                    x-show="buka"
                    @if($isRight)
                        x-transition:enter="transform transition ease-in-out duration-250 sm:duration-300"
                        x-transition:enter-start="translate-x-full"
                        x-transition:enter-end="translate-x-0"
                        x-transition:leave="transform transition ease-in-out duration-200 sm:duration-250"
                        x-transition:leave-start="translate-x-0"
                        x-transition:leave-end="translate-x-full"
                    @else
                        x-transition:enter="transform transition ease-in-out duration-250 sm:duration-300"
                        x-transition:enter-start="-translate-x-full"
                        x-transition:enter-end="translate-x-0"
                        x-transition:leave="transform transition ease-in-out duration-200 sm:duration-250"
                        x-transition:leave-start="translate-x-0"
                        x-transition:leave-end="-translate-x-full"
                    @endif
                    class="pointer-events-auto w-screen {{ $lebar }} bg-white border-{{ $isRight ? 'l' : 'r' }} border-[#C9C5BE] shadow-2xl flex flex-col justify-between"
                    @click.stop
                >
                    <!-- Header -->
                    <div class="flex items-center justify-between px-6 py-4 border-b border-[#C9C5BE] bg-[#E8E5DF]/30">
                        <h2 class="text-base font-semibold text-[#191919]">{{ $judul }}</h2>
                        <button
                            type="button"
                            @click="buka = false"
                            class="rounded-lg p-1.5 text-neutral-500 hover:text-[#191919] hover:bg-[#E8E5DF] transition-colors focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            aria-label="Tutup Drawer"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <!-- Konten -->
                    <div class="flex-1 overflow-y-auto p-6">
                        {{ $slot }}
                    </div>

                    <!-- Footer jika ada -->
                    @if(isset($footer))
                        <div class="border-t border-[#C9C5BE] bg-[#E8E5DF]/40 px-6 py-3.5 flex items-center justify-end gap-2.5">
                            {{ $footer }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
