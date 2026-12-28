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
                const barangValid = this.items.every(i => {
                    const layak = Number(i.layak || 0);
                    const rusak = Number(i.rusak || 0);
                    const hilang = Number(i.hilang || 0);
                    return layak >= 0 && rusak >= 0 && hilang >= 0
                        && (layak + rusak + hilang) === Number(i.jumlah_pinjam)
                        && ((rusak + hilang) === 0 || String(i.catatan || '').trim().length > 0);
                });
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
                @include('components.partials.inspeksi-pengembalian-item', ['itemsVar' => 'items'])
            </div>

            @include('components.partials.inspeksi-pengembalian-catatan', ['itemsVar' => 'items', 'catatanVar' => 'catatanUmum'])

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
