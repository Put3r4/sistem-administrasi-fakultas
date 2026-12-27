@props([
    'nama' => null,
    'judul' => null,
    'ukuran' => 'md', // sm, md, lg, xl
    'tutupDiluar' => true,
])

@php
    $sizeClasses = match($ukuran) {
        'sm' => 'max-w-md',
        'lg' => 'max-w-2xl',
        'xl' => 'max-w-4xl',
        default => 'max-w-lg', // md
    };
@endphp

<div
    x-data="{ 
        buka: false,
        namaModal: '{{ $nama }}',
        trapFocus(e) {
            if (!this.buka) return;
            const focusables = $el.querySelectorAll('button, [href], input, select, textarea, [tabindex]:not([tabindex=\'-1\'])');
            if (!focusables.length) return;
            const first = focusables[0];
            const last = focusables[focusables.length - 1];
            if (e.shiftKey && document.activeElement === first) {
                last.focus();
                e.preventDefault();
            } else if (!e.shiftKey && document.activeElement === last) {
                first.focus();
                e.preventDefault();
            }
        }
    }"
    x-init="
        if (namaModal) {
            window.addEventListener('buka-modal-' + namaModal, () => {
                buka = true;
                $nextTick(() => {
                    const el = $el.querySelector('button, input, select, textarea');
                    if (el) el.focus();
                });
            });
            window.addEventListener('tutup-modal-' + namaModal, () => { buka = false; });
        }
    "
    @keydown.escape.window="buka = false"
    @keydown.tab="trapFocus($event)"
    x-show="buka"
    x-cloak
    class="relative z-50"
    role="dialog"
    aria-modal="true"
>
    <!-- Latar Belakang Redup (Backdrop) -->
    <div
        x-show="buka"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-[#191919]/60 backdrop-blur-xs transition-opacity"
        @if($tutupDiluar) @click="buka = false" @endif
    ></div>

    <div class="fixed inset-0 z-10 w-screen overflow-y-auto p-4 sm:p-6 flex min-h-full items-center justify-center">
        <!-- Panel Dialog Modal -->
        <div
            x-show="buka"
            x-transition:enter="ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="w-full {{ $sizeClasses }} max-h-[calc(100dvh-2rem)] sm:max-h-[calc(100dvh-3rem)] flex flex-col transform overflow-hidden rounded-2xl bg-white border border-[#C9C5BE] text-left align-middle shadow-lg transition-all"
            @click.stop
        >
            @if($judul || isset($header))
                <div class="shrink-0 flex items-center justify-between border-b border-[#C9C5BE] px-5 py-3.5 bg-[#E8E5DF]/30">
                    <h3 class="text-base font-bold text-[#191919] tracking-tight">
                        {{ $judul ?? $header }}
                    </h3>
                    <button
                        type="button"
                        @click="buka = false"
                        class="rounded-lg p-1.5 text-neutral-500 hover:text-[#191919] hover:bg-[#E8E5DF] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] cursor-pointer"
                        aria-label="Tutup Modal"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            @endif

            <div class="p-5 overflow-y-auto flex-1 min-h-0">
                {{ $slot }}
            </div>

            @if(isset($footer))
                <div class="shrink-0 bg-[#E8E5DF]/40 border-t border-[#C9C5BE] px-5 py-3 flex items-center justify-end gap-2.5">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>
