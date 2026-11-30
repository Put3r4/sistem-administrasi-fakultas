@props([
    'posisi' => 'kanan-bawah', // kanan-bawah, kanan-atas
])

@php
    $posClasses = $posisi === 'kanan-atas' ? 'top-5 right-5' : 'bottom-5 right-5';
@endphp

<div
    x-data="{
        toasts: [],
        tambah(pesan, tipe = 'sukses', durasi = 4000) {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, pesan, tipe });
            setTimeout(() => {
                this.hapus(id);
            }, durasi);
        },
        hapus(id) {
            this.toasts = this.toasts.filter(t => t.id !== id);
        }
    }"
    x-init="
        window.addEventListener('tampil-toast', (e) => {
            tambah(e.detail.pesan, e.detail.tipe ?? 'sukses', e.detail.durasi ?? 4000);
        });
    "
    class="fixed z-50 flex flex-col gap-2 pointer-events-none {{ $posClasses }} max-w-sm w-full p-4"
    aria-live="polite"
>
    <template x-for="t in toasts" :key="t.id">
        <div
            x-transition:enter="transition ease-out duration-200 transform"
            x-transition:enter-start="opacity-0 translate-y-3 scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-150 transform"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-2 scale-95"
            class="pointer-events-auto flex items-center justify-between gap-3 p-4 rounded-xl border shadow-md bg-white select-none"
            :class="{
                'border-[#B6DFCA] text-[#1E6B37]': t.tipe === 'sukses',
                'border-[#F8B4B4] text-[#BB080B]': t.tipe === 'bahaya',
                'border-[#F7DCB0] text-[#945B00]': t.tipe === 'peringatan',
                'border-[#BCD8FA] text-[#1B4D89]': t.tipe === 'info',
            }"
            role="alert"
        >
            <div class="flex items-center gap-2.5 min-w-0">
                <!-- Icon Sukses -->
                <template x-if="t.tipe === 'sukses'">
                    <svg class="w-5 h-5 shrink-0 text-[#1E6B37]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                </template>
                <!-- Icon Bahaya -->
                <template x-if="t.tipe === 'bahaya'">
                    <svg class="w-5 h-5 shrink-0 text-[#BB080B]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                </template>
                <!-- Icon Peringatan -->
                <template x-if="t.tipe === 'peringatan'">
                    <svg class="w-5 h-5 shrink-0 text-[#945B00]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                </template>
                <!-- Icon Info -->
                <template x-if="t.tipe === 'info'">
                    <svg class="w-5 h-5 shrink-0 text-[#1B4D89]" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                </template>

                <p class="text-xs font-semibold text-[#191919] leading-snug" x-text="t.pesan"></p>
            </div>

            <button
                type="button"
                @click="hapus(t.id)"
                class="text-neutral-400 hover:text-[#191919] p-1 rounded-md transition-colors cursor-pointer"
                aria-label="Tutup notifikasi"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    </template>
</div>
