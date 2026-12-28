{{-- Partial catatan pengembalian umum dengan indikator wajib & tombol bantu sisipkan daftar kelengkapan rusak/hilang.
     Variabel yang dibutuhkan: $itemsVar dan $catatanVar. --}}
<div class="space-y-1.5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="block text-xs font-semibold text-carbon-body">
            Catatan Pengembalian Umum
            <span
                x-show="{{ $itemsVar }}.some(i => (i.kelengkapan || []).some(k => k.kondisi !== 'kembali'))"
                x-cloak
                class="text-milano"
            >*</span>
        </label>
        <button
            type="button"
            x-show="{{ $itemsVar }}.some(i => (i.kelengkapan || []).some(k => k.kondisi !== 'kembali'))"
            x-cloak
            @click="(() => {
                const bagian = {{ $itemsVar }}.map(i => {
                    const rusak = (i.kelengkapan || []).filter(k => k.kondisi === 'rusak').map(k => k.nama + ' (x' + k.jumlah + ')');
                    const hilang = (i.kelengkapan || []).filter(k => k.kondisi === 'hilang').map(k => k.nama + ' (x' + k.jumlah + ')');
                    const detail = [];
                    if (rusak.length) { detail.push('Rusak: ' + rusak.join(', ')); }
                    if (hilang.length) { detail.push('Hilang: ' + hilang.join(', ')); }
                    return detail.length ? (i.nama + ' — ' + detail.join('; ')) : null;
                }).filter(Boolean).join('. ');
                if (!bagian) { return; }
                const teksBaru = bagian + '.';
                const saatIni = String({{ $catatanVar }} || '').trim();
                if (!saatIni) {
                    {{ $catatanVar }} = teksBaru;
                } else if (!saatIni.includes(bagian)) {
                    {{ $catatanVar }} = saatIni + '\n' + teksBaru;
                }
            })()"
            class="min-h-[32px] px-2.5 py-1 rounded-lg border border-slate-warm bg-surface hover:bg-carrara text-[11px] font-semibold text-carbon transition-colors"
        >
            Isi dari daftar rusak/hilang
        </button>
    </div>

    <textarea
        name="catatan_pengembalian"
        x-model="{{ $catatanVar }}"
        rows="2"
        class="w-full text-xs p-3 rounded-xl border bg-surface text-carbon focus:border-milano outline-none"
        :class="{{ $itemsVar }}.some(i => (i.kelengkapan || []).some(k => k.kondisi !== 'kembali')) && String({{ $catatanVar }} || '').trim().length === 0
            ? 'border-status-danger-border'
            : 'border-slate-warm'"
        placeholder="Contoh: Kabel HDMI rusak pada konektor, cokrol belum dikembalikan..."
    ></textarea>

    <p
        x-show="{{ $itemsVar }}.some(i => (i.kelengkapan || []).some(k => k.kondisi !== 'kembali'))"
        x-cloak
        class="text-[11px]"
        :class="String({{ $catatanVar }} || '').trim().length === 0 ? 'text-milano font-semibold' : 'text-carbon-muted'"
    >
        Wajib diisi karena terdapat kelengkapan yang ditandai rusak atau hilang.
    </p>
</div>
