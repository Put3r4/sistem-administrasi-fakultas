@props([
    'kunci' => 'mulai', // mulai (pengambilan) atau selesai (pengembalian)
])

@php
    $atribut = $kunci === 'selesai' ? 'selfie_selesai_berkas_id' : 'selfie_mulai_berkas_id';
    $relasi = $kunci === 'selesai' ? 'selfie_selesai' : 'selfie_mulai';
    $judul = $kunci === 'selesai' ? 'Swafoto Pengembalian Barang' : 'Swafoto Pengambilan Barang';
@endphp

{{-- Dipakai di dalam modal Alpine yang memiliki state `targetItem` (data peminjaman inventaris). --}}
<div class="space-y-1.5 text-xs">
    <span class="block font-semibold text-neutral-700">{{ $judul }} (bukti dari peminjam)</span>

    <template x-if="targetItem && targetItem.{{ $atribut }}">
        <div>
            <a :href="'{{ url('/berkas') }}/' + targetItem.{{ $atribut }} + '/lihat'" target="_blank" rel="noopener" class="block">
                <img
                    :src="'{{ url('/berkas') }}/' + targetItem.{{ $atribut }} + '/lihat'"
                    alt="{{ $judul }}"
                    class="max-h-56 w-auto rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] object-contain"
                >
                <span class="mt-1 block text-[11px] text-[#BB080B] font-semibold">Buka foto ukuran penuh</span>
            </a>
            <div class="mt-1.5 space-y-0.5 text-[11px] text-neutral-600" x-show="targetItem.{{ $relasi }} && targetItem.{{ $relasi }}.metadata">
                <div>
                    Waktu:
                    <span class="font-semibold text-[#191919]" x-text="(targetItem.{{ $relasi }}.metadata && targetItem.{{ $relasi }}.metadata.waktu_lokal) || 'Tidak tercatat'"></span>
                </div>
                <div>
                    Lokasi:
                    <template x-if="targetItem.{{ $relasi }}.metadata && targetItem.{{ $relasi }}.metadata.lokasi_tersedia">
                        <span>
                            <span class="font-mono font-semibold text-[#191919]" x-text="Number(targetItem.{{ $relasi }}.metadata.lat).toFixed(5) + ', ' + Number(targetItem.{{ $relasi }}.metadata.lng).toFixed(5)"></span>
                            <template x-if="targetItem.{{ $relasi }}.metadata.akurasi != null">
                                <span
                                    :class="Number(targetItem.{{ $relasi }}.metadata.akurasi) > 100 ? 'text-[#945B00] font-medium' : 'text-neutral-500'"
                                    x-text="'(±' + Math.round(Number(targetItem.{{ $relasi }}.metadata.akurasi)) + ' m)'"
                                ></span>
                            </template>
                            <template x-if="targetItem.{{ $relasi }}.metadata.jarak_kampus_m != null">
                                <span
                                    class="text-neutral-500"
                                    x-text="'· ' + (window.frsLokasiPresisi ? window.frsLokasiPresisi.formatJarak(targetItem.{{ $relasi }}.metadata.jarak_kampus_m) : (Math.round(Number(targetItem.{{ $relasi }}.metadata.jarak_kampus_m)) + ' m')) + ' dari kampus'"
                                ></span>
                            </template>
                            <a
                                :href="'https://www.google.com/maps?q=' + Number(targetItem.{{ $relasi }}.metadata.lat).toFixed(6) + ',' + Number(targetItem.{{ $relasi }}.metadata.lng).toFixed(6)"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="ml-1 text-[#BB080B] font-semibold hover:underline"
                            >
                                Lihat Peta
                            </a>
                        </span>
                    </template>
                    <template x-if="!(targetItem.{{ $relasi }}.metadata && targetItem.{{ $relasi }}.metadata.lokasi_tersedia)">
                        <span class="font-semibold text-[#945B00]">Lokasi tidak tersedia</span>
                    </template>
                </div>
            </div>
        </div>
    </template>

    <template x-if="!(targetItem && targetItem.{{ $atribut }})">
        <p class="p-3 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00]">
            Peminjam belum mengunggah {{ strtolower($judul) }}.
        </p>
    </template>
</div>
