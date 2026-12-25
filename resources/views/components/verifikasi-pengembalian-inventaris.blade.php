@props([
    'peminjaman',
])

@php
    use App\Enums\PeranKode;
    use App\Enums\StatusPeminjamanInventaris;

    $user = auth()->user();
    $status = $peminjaman->status instanceof \BackedEnum ? $peminjaman->status : StatusPeminjamanInventaris::tryFrom((string) $peminjaman->status);
    $menungguVerifikasi = in_array($status, [StatusPeminjamanInventaris::Dikembalikan, StatusPeminjamanInventaris::MenungguKonfirmasi], true);
    $bisaVerifikasi = $user && $user->can('konfirmasiPengembalian', $peminjaman) && $menungguVerifikasi;

    $isKalab = $user && $user->punyaPeran(PeranKode::Dosen) && ! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin]);
    $rutePengembalian = $isKalab
        ? route('dasbor.dosen.laboratorium.inventaris.pengembalian', $peminjaman)
        : route('dasbor.admin-fakultas.sarpras.inventaris.pengembalian', $peminjaman);

    $itemsAwal = $peminjaman->details->map(function ($d) {
        return [
            'detail_id' => $d->id,
            'nama' => $d->inventaris?->nama ?? ('Barang #'.$d->inventaris_id),
            'jumlah_pinjam' => (int) $d->jumlah_pinjam,
            'layak' => (int) $d->jumlah_pinjam,
            'rusak' => 0,
            'hilang' => 0,
            'catatan' => '',
            'kelengkapan' => $d->kelengkapan->map(fn ($k) => [
                'id' => $k->id,
                'nama' => $k->nama,
                'jumlah' => (int) $k->jumlah,
                'kondisi' => 'kembali',
            ])->values()->all(),
        ];
    })->values()->all();
@endphp

@if($bisaVerifikasi)
    <div
        id="seksi-verifikasi-pengembalian"
        class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-4 shadow-xs scroll-mt-24"
        x-data="{
            items: {{ Js::from($itemsAwal) }},
            catatanUmum: '',
            konfirmasi: false,
            valid() {
                const barangValid = this.items.every(i => (Number(i.layak) + Number(i.rusak) + Number(i.hilang)) === Number(i.jumlah_pinjam)
                    && ((Number(i.rusak) + Number(i.hilang)) === 0 || String(i.catatan || '').trim().length > 0));
                const adaKelengkapanBermasalah = this.items.some(i => (i.kelengkapan || []).some(k => k.kondisi !== 'kembali'));
                return barangValid && (!adaKelengkapanBermasalah || String(this.catatanUmum || '').trim().length > 0);
            }
        }"
    >
        <div class="border-b border-[#E5E0D8] pb-3">
            <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Verifikasi Pengembalian</h4>
            <p class="text-xs text-neutral-500 mt-0.5">
                Peminjam sudah mengirim swafoto pengembalian. Periksa kuantitas layak / rusak / hilang, lalu sahkan pengembalian.
            </p>
        </div>

        @if($errors->any())
            <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="space-y-1.5 text-xs">
            <span class="block font-semibold text-neutral-700">Swafoto Pengembalian Barang (bukti dari peminjam)</span>
            @if($peminjaman->selfie_selesai_berkas_id)
                <a href="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" target="_blank" rel="noopener" class="block">
                    <img
                        src="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}"
                        alt="Swafoto Pengembalian"
                        class="max-h-56 w-auto rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] object-contain"
                    >
                    <span class="mt-1 block text-[11px] text-[#BB080B] font-semibold">Buka foto ukuran penuh</span>
                </a>
                <x-meta-swafoto :berkas="$peminjaman->selfieSelesai" />
            @else
                <p class="p-3 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00]">
                    Peminjam belum mengunggah swafoto pengembalian.
                </p>
            @endif
        </div>

        <form method="POST" action="{{ $rutePengembalian }}" class="space-y-4" @submit.prevent="konfirmasi ? $el.submit() : (valid() && (konfirmasi = true))">
            @csrf

            <div class="space-y-3">
                <template x-for="(item, idx) in items" :key="item.detail_id">
                    <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/50 border border-[#E5E0D8] space-y-2 text-xs">
                        <div class="flex justify-between font-bold text-[#191919]">
                            <span x-text="item.nama"></span>
                            <span class="font-mono text-neutral-600">Dipinjam: <span x-text="item.jumlah_pinjam"></span> unit</span>
                        </div>
                        <input type="hidden" :name="'items[' + idx + '][detail_id]'" :value="item.detail_id">

                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label class="block text-[11px] text-green-700 font-semibold mb-0.5">Layak</label>
                                <input
                                    type="number"
                                    min="0"
                                    :max="item.jumlah_pinjam"
                                    :name="'items[' + idx + '][layak]'"
                                    x-model.number="item.layak"
                                    class="w-full min-h-[40px] p-2 text-xs font-mono rounded-lg border border-[#C9C5BE] outline-none focus:border-[#BB080B]"
                                >
                            </div>
                            <div>
                                <label class="block text-[11px] text-amber-700 font-semibold mb-0.5">Rusak</label>
                                <input
                                    type="number"
                                    min="0"
                                    :max="item.jumlah_pinjam"
                                    :name="'items[' + idx + '][rusak]'"
                                    x-model.number="item.rusak"
                                    class="w-full min-h-[40px] p-2 text-xs font-mono rounded-lg border border-[#C9C5BE] outline-none focus:border-[#BB080B]"
                                >
                            </div>
                            <div>
                                <label class="block text-[11px] text-red-700 font-semibold mb-0.5">Hilang</label>
                                <input
                                    type="number"
                                    min="0"
                                    :max="item.jumlah_pinjam"
                                    :name="'items[' + idx + '][hilang]'"
                                    x-model.number="item.hilang"
                                    class="w-full min-h-[40px] p-2 text-xs font-mono rounded-lg border border-[#C9C5BE] outline-none focus:border-[#BB080B]"
                                >
                            </div>
                        </div>

                        <div x-show="(Number(item.rusak) > 0 || Number(item.hilang) > 0)">
                            <label class="block text-[11px] text-[#BB080B] font-semibold mb-0.5">Catatan Kerusakan/Kehilangan <span class="text-red-600">*</span></label>
                            <input
                                type="text"
                                :name="'items[' + idx + '][catatan]'"
                                x-model="item.catatan"
                                placeholder="Kondisi kerusakan..."
                                class="w-full min-h-[40px] p-2 text-xs rounded-lg border border-red-300 outline-none focus:border-[#BB080B]"
                            >
                        </div>

                        <div x-show="(Number(item.layak) + Number(item.rusak) + Number(item.hilang)) !== Number(item.jumlah_pinjam)" class="text-[11px] text-[#BB080B] font-semibold">
                            Total (<span x-text="Number(item.layak) + Number(item.rusak) + Number(item.hilang)"></span>) belum sama dengan dipinjam (<span x-text="item.jumlah_pinjam"></span>)
                        </div>

                        <div x-show="item.kelengkapan.length" class="pt-2 border-t border-[#E5E0D8] space-y-1.5">
                            <span class="block text-[11px] font-semibold text-neutral-700">Kelengkapan (catatan kondisi, tidak mengubah stok)</span>
                            <template x-for="k in item.kelengkapan" :key="k.id">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] text-[#191919]" x-text="k.nama + ' x' + k.jumlah"></span>
                                    <select :name="'kelengkapan[' + k.id + ']'" x-model="k.kondisi" class="min-h-[36px] px-2 text-[11px] rounded-lg border border-[#C9C5BE] bg-white outline-none focus:border-[#BB080B]">
                                        <option value="kembali">Kembali</option>
                                        <option value="rusak">Rusak</option>
                                        <option value="hilang">Hilang</option>
                                    </select>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div>
                <label class="block text-xs font-semibold text-neutral-700 mb-1">Catatan Pengembalian Umum</label>
                <textarea
                    name="catatan_pengembalian"
                    x-model="catatanUmum"
                    rows="2"
                    class="w-full text-xs p-3 rounded-xl border border-[#C9C5BE] focus:border-[#BB080B] outline-none"
                    placeholder="Catatan hasil inspeksi akhir..."
                ></textarea>
            </div>

            <div class="flex justify-end">
                <button
                    type="submit"
                    :disabled="! valid()"
                    class="min-h-[44px] px-5 py-2 rounded-xl bg-[#191919] hover:bg-neutral-800 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-600"
                >
                    Konfirmasi Selesai
                </button>
            </div>

            <div x-show="konfirmasi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
                <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4" @click.stop>
                    <h3 class="text-sm font-bold text-[#191919]">Konfirmasi Verifikasi Pengembalian</h3>
                    <p class="text-xs text-neutral-600">
                        Sahkan pengembalian {{ $peminjaman->nomor_peminjaman }} dan selesaikan sirkulasi? Stok akan diperbarui sesuai hasil inspeksi.
                    </p>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="konfirmasi = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold">Tidak</button>
                        <button type="submit" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-[#191919] text-white text-xs font-bold">Ya</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
@endif
