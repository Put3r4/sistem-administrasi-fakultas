{{-- Partial daftar inspeksi pengembalian per barang (unit utama + kelengkapan).
     Variabel yang dibutuhkan: $itemsVar (nama state Alpine daftar item, mis. 'items' atau 'laporanKembaliItems'). --}}
<template x-for="(item, idx) in {{ $itemsVar }}" :key="item.detail_id">
    <div class="p-3.5 rounded-2xl bg-carrara/50 border border-slate-subtle space-y-3 text-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 font-bold text-carbon">
            <span x-text="item.nama"></span>
            <span class="font-mono tabular-nums text-carbon-muted">Dipinjam: <span x-text="item.jumlah_pinjam"></span> unit</span>
        </div>
        <input type="hidden" :name="'items[' + idx + '][detail_id]'" :value="item.detail_id">

        <div class="space-y-1.5">
            <div class="flex flex-wrap items-baseline justify-between gap-1">
                <span class="text-[11px] font-semibold text-carbon-body">Kondisi Unit Utama</span>
                <span class="text-[11px] text-carbon-muted">Memengaruhi stok tersedia</span>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <div>
                    <label class="block text-[11px] text-status-success font-semibold mb-0.5">Layak</label>
                    <input
                        type="number"
                        min="0"
                        :max="item.jumlah_pinjam"
                        :name="'items[' + idx + '][layak]'"
                        x-model.number="item.layak"
                        class="w-full min-h-[40px] p-2 text-xs font-mono tabular-nums rounded-lg border border-slate-warm bg-surface text-carbon outline-none focus:border-milano"
                    >
                </div>
                <div>
                    <label class="block text-[11px] text-status-warning font-semibold mb-0.5">Rusak</label>
                    <input
                        type="number"
                        min="0"
                        :max="item.jumlah_pinjam"
                        :name="'items[' + idx + '][rusak]'"
                        x-model.number="item.rusak"
                        class="w-full min-h-[40px] p-2 text-xs font-mono tabular-nums rounded-lg border border-slate-warm bg-surface text-carbon outline-none focus:border-milano"
                    >
                </div>
                <div>
                    <label class="block text-[11px] text-milano font-semibold mb-0.5">Hilang</label>
                    <input
                        type="number"
                        min="0"
                        :max="item.jumlah_pinjam"
                        :name="'items[' + idx + '][hilang]'"
                        x-model.number="item.hilang"
                        class="w-full min-h-[40px] p-2 text-xs font-mono tabular-nums rounded-lg border border-slate-warm bg-surface text-carbon outline-none focus:border-milano"
                    >
                </div>
            </div>
        </div>

        <div x-show="(Number(item.rusak || 0) > 0 || Number(item.hilang || 0) > 0)">
            <label class="block text-[11px] text-milano font-semibold mb-0.5">
                Catatan Kerusakan / Kehilangan Unit Utama <span class="text-milano">*</span>
            </label>
            <input
                type="text"
                :name="'items[' + idx + '][catatan]'"
                x-model="item.catatan"
                placeholder="Contoh: Lensa retak atau 1 unit belum kembali..."
                class="w-full min-h-[40px] p-2 text-xs rounded-lg border border-status-danger-border bg-surface text-carbon outline-none focus:border-milano"
            >
        </div>

        <div
            x-show="(Number(item.layak || 0) + Number(item.rusak || 0) + Number(item.hilang || 0)) !== Number(item.jumlah_pinjam)"
            class="p-2.5 rounded-lg bg-status-danger-bg border border-status-danger-border text-[11px] text-milano font-semibold"
        >
            Total unit utama (<span class="font-mono tabular-nums" x-text="Number(item.layak || 0) + Number(item.rusak || 0) + Number(item.hilang || 0)"></span>) harus sama dengan jumlah dipinjam (<span class="font-mono tabular-nums" x-text="item.jumlah_pinjam"></span>).
        </div>

        <div x-show="(item.kelengkapan || []).length" class="pt-3 border-t border-slate-subtle space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="text-[11px] font-semibold text-carbon-body">Kelengkapan (catatan kondisi, tidak mengubah stok)</span>
                <div class="flex flex-wrap items-center gap-1 text-[11px] font-semibold tabular-nums">
                    <span
                        class="px-2 py-0.5 rounded-full border"
                        :class="(item.kelengkapan || []).filter(k => k.kondisi === 'kembali').length > 0
                            ? 'bg-status-success-bg text-status-success border-status-success-border'
                            : 'bg-surface text-carbon-muted border-slate-subtle'"
                    >
                        Kembali: <span x-text="(item.kelengkapan || []).filter(k => k.kondisi === 'kembali').length"></span>
                    </span>
                    <span
                        class="px-2 py-0.5 rounded-full border"
                        :class="(item.kelengkapan || []).filter(k => k.kondisi === 'rusak').length > 0
                            ? 'bg-status-warning-bg text-status-warning border-status-warning-border'
                            : 'bg-surface text-carbon-muted border-slate-subtle'"
                    >
                        Rusak: <span x-text="(item.kelengkapan || []).filter(k => k.kondisi === 'rusak').length"></span>
                    </span>
                    <span
                        class="px-2 py-0.5 rounded-full border"
                        :class="(item.kelengkapan || []).filter(k => k.kondisi === 'hilang').length > 0
                            ? 'bg-status-danger-bg text-milano border-status-danger-border'
                            : 'bg-surface text-carbon-muted border-slate-subtle'"
                    >
                        Hilang: <span x-text="(item.kelengkapan || []).filter(k => k.kondisi === 'hilang').length"></span>
                    </span>
                </div>
            </div>

            <div class="space-y-1.5">
                <template x-for="k in item.kelengkapan" :key="k.id">
                    <div
                        class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg border transition-colors"
                        :class="k.kondisi === 'hilang'
                            ? 'bg-status-danger-bg border-status-danger-border'
                            : (k.kondisi === 'rusak'
                                ? 'bg-status-warning-bg border-status-warning-border'
                                : 'bg-surface border-slate-subtle')"
                    >
                        <span class="text-[11px] font-medium text-carbon min-w-0 break-words" x-text="k.nama + ' x' + k.jumlah"></span>
                        <select
                            :name="'kelengkapan[' + k.id + ']'"
                            x-model="k.kondisi"
                            :aria-label="'Kondisi pengembalian ' + k.nama"
                            class="shrink-0 min-h-[36px] px-2.5 text-[11px] font-semibold rounded-lg border bg-surface outline-none focus:border-milano"
                            :class="k.kondisi === 'hilang'
                                ? 'border-status-danger-border text-milano'
                                : (k.kondisi === 'rusak'
                                    ? 'border-status-warning-border text-status-warning'
                                    : 'border-slate-warm text-carbon')"
                        >
                            <option value="kembali">Kembali</option>
                            <option value="rusak">Rusak</option>
                            <option value="hilang">Hilang</option>
                        </select>
                    </div>
                </template>
            </div>

            <div
                x-show="(item.kelengkapan || []).some(k => k.kondisi !== 'kembali')"
                x-cloak
                class="p-2.5 rounded-lg bg-surface border border-slate-warm space-y-1 text-[11px]"
            >
                <div x-show="(item.kelengkapan || []).some(k => k.kondisi === 'rusak')" class="text-carbon">
                    <span class="font-semibold text-status-warning">Kelengkapan rusak (<span class="tabular-nums" x-text="(item.kelengkapan || []).filter(k => k.kondisi === 'rusak').length"></span>):</span>
                    <span x-text="(item.kelengkapan || []).filter(k => k.kondisi === 'rusak').map(k => k.nama + ' (x' + k.jumlah + ')').join(', ')"></span>
                </div>
                <div x-show="(item.kelengkapan || []).some(k => k.kondisi === 'hilang')" class="text-carbon">
                    <span class="font-semibold text-milano">Kelengkapan hilang (<span class="tabular-nums" x-text="(item.kelengkapan || []).filter(k => k.kondisi === 'hilang').length"></span>):</span>
                    <span x-text="(item.kelengkapan || []).filter(k => k.kondisi === 'hilang').map(k => k.nama + ' (x' + k.jumlah + ')').join(', ')"></span>
                </div>
            </div>
        </div>
    </div>
</template>
