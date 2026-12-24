<x-layouts.app>
    <x-slot:title>Dokumen Terbit Ber-QR Code - FRS UTS</x-slot:title>

    <x-slot:breadcrumb>
        <x-breadcrumb :items="[
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Dokumen Terbit'],
        ]" />
    </x-slot:breadcrumb>

    <div
        class="space-y-4"
        x-data="{
            modalBatal: false,
            dokTerpilih: null,
            bukaModalBatal(dok) {
                this.dokTerpilih = dok;
                this.modalBatal = true;
            }
        }"
    >
        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <span class="font-bold block">Gagal memproses permintaan:</span>
                <ul class="list-disc pl-4">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] tracking-tight">Arsip Dokumen Terbit FRS</h1>
            <p class="text-sm font-semibold text-[#191919] tabular-nums sm:text-right shrink-0">
                {{ $dokumenList->total() }} dokumen{{ request()->anyFilled(['cari', 'kategori', 'status', 'layanan', 'dari', 'sampai']) ? ' cocok dengan saringan ini' : ' dalam arsip' }}
            </p>
        </div>

        <x-filter-arsip-dokumen :daftar-layanan="$daftarLayanan" />

        <!-- Tabel Dokumen -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F0EDE8]/60 text-neutral-600 uppercase tracking-wider font-semibold border-b border-[#C9C5BE]/60">
                        <tr>
                            <th class="py-3 px-4">Nomor Dokumen</th>
                            <th class="py-3 px-4">Pemohon</th>
                            <th class="py-3 px-4">Jenis Dokumen</th>
                            <th class="py-3 px-4">Diterbitkan Oleh</th>
                            <th class="py-3 px-4">Tanggal Terbit</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/40 text-[#191919]">
                        @forelse($dokumenList as $dok)
                            @php
                                $pemohonDok = $dok->pemohonUtama();
                                $identitasDok = $pemohonDok?->profilMahasiswa?->nim ?? $pemohonDok?->profilDosen?->nidn ?? '-';
                                $kategoriDok = $dok->kategoriNomorEfektif();
                            @endphp
                            <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-[#BB080B]">
                                    <a href="{{ route('dokumen.show', $dok->id) }}" class="hover:underline">
                                        {{ $dok->nomor_surat }}
                                    </a>
                                    <span class="block font-sans text-[10px] text-neutral-400 font-normal">Token: {{ substr($dok->token_qr, 0, 10) }}...</span>
                                </td>
                                <td class="py-3 px-4">
                                    <strong class="text-[#191919] block">{{ $pemohonDok?->name ?? '-' }}</strong>
                                    <span class="text-[11px] text-neutral-500 font-mono">{{ $identitasDok }}</span>
                                </td>
                                <td class="py-3 px-4 font-medium">
                                    <span class="block">{{ $dok->labelJenisDokumen() }}</span>
                                    @if($kategoriDok)
                                        @php
                                            $kelasKategoriDok = match ($kategoriDok) {
                                                \App\Enums\KategoriNomorSurat::Peminjaman => 'border-status-warning-border bg-status-warning-bg text-status-warning',
                                                \App\Enums\KategoriNomorSurat::Skl => 'border-academic-gold/30 bg-academic-gold-bg text-academic-gold',
                                                \App\Enums\KategoriNomorSurat::Keuangan => 'border-status-success-border bg-status-success-bg text-status-success',
                                                default => 'border-status-info-border bg-status-info-bg text-status-info',
                                            };
                                        @endphp
                                        <span class="mt-1 inline-flex items-center rounded-md border px-2 py-0.5 text-[10px] font-semibold {{ $kelasKategoriDok }}">
                                            {{ $kategoriDok->labelSingkat() }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-neutral-600">
                                    {{ $dok->diterbitkanOleh?->name ?? 'Admin FRS' }}
                                </td>
                                <td class="py-3 px-4 tabular-nums text-neutral-600">
                                    {{ $dok->diterbitkan_pada ? $dok->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                                </td>
                                <td class="py-3 px-4">
                                    <x-badge :status="$dok->status->value" ukuran="sm" />
                                </td>
                                <td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
                                    @if($dok->punyaBerkasFisik())
                                        <a 
                                            href="{{ route('dokumen.lihat', $dok->id) }}" 
                                            target="_blank" 
                                            class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                            title="Buka Dokumen PDF"
                                        >
                                            Buka
                                        </a>
                                        <a 
                                            href="{{ route('dokumen.unduh', $dok->id) }}" 
                                            class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl bg-[#191919] text-white text-xs font-semibold hover:bg-neutral-800 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-neutral-600"
                                            title="Unduh Berkas PDF"
                                        >
                                            Unduh
                                        </a>
                                    @endif
                                    <a 
                                        href="{{ url('/verifikasi/' . $dok->token_qr) }}" 
                                        target="_blank" 
                                        class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#1E6B37] text-xs font-semibold text-[#1E6B37] hover:bg-[#EAF5ED] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                        title="Laman Verifikasi Publik"
                                    >
                                        QR
                                    </a>
                                    @if($dok->isSah() && Auth::user()?->can('batalkan', $dok))
                                        <button
                                            type="button"
                                            @click="bukaModalBatal({ id: {{ $dok->id }}, nomor_surat: @js($dok->nomor_surat) })"
                                            class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#BB080B]/40 text-xs font-semibold text-[#BB080B] hover:bg-[#FDE8E8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                            title="Batalkan / Tarik Penerbitan Dokumen"
                                        >
                                            Batalkan
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-8 px-4 text-center text-neutral-400 italic">
                                    @if(request()->anyFilled(['cari', 'kategori', 'status', 'layanan', 'dari', 'sampai']))
                                        Tidak ada dokumen yang cocok dengan saringan ini.
                                    @else
                                        Tidak ada dokumen terbit yang ditemukan.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($dokumenList->hasPages())
                <div class="p-4 border-t border-[#C9C5BE]/60">
                    {{ $dokumenList->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Pembatalan Penerbitan Dokumen -->
        <div
            x-show="modalBatal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
            @keydown.escape.window="modalBatal = false"
        >
            <div @click.outside="modalBatal = false" class="bg-white rounded-3xl p-6 max-w-md w-full space-y-4 shadow-xl border border-[#C9C5BE]">
                <h3 class="text-sm font-bold text-[#191919]">Batalkan Penerbitan Dokumen</h3>
                <p class="text-xs text-neutral-600 leading-relaxed">
                    Dokumen bernomor <strong class="font-mono text-[#BB080B]" x-text="dokTerpilih ? dokTerpilih.nomor_surat : ''"></strong> akan dicabut status sahnya apabila terdapat kekeliruan isi surat. Status verifikasi publik QR akan berubah menjadi <strong>Dibatalkan</strong>.
                </p>

                <form
                    :action="dokTerpilih ? ('{{ url('/dokumen') }}/' + dokTerpilih.id + '/batalkan') : '#'"
                    method="POST"
                    class="space-y-4"
                >
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">
                            Alasan Pembatalan Dokumen <span class="text-[#BB080B]">*</span>
                        </label>
                        <textarea
                            name="alasan_pembatalan"
                            rows="3"
                            required
                            minlength="5"
                            placeholder="Jelaskan kekeliruan atau alasan penarikan dokumen (min. 5 karakter)..."
                            class="w-full p-3 text-xs rounded-xl border border-[#C9C5BE] focus:border-[#BB080B] focus:ring-1 focus:ring-[#BB080B] outline-none"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="modalBatal = false"
                            class="min-h-[42px] px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors"
                        >
                            Tutup
                        </button>
                        <button
                            type="submit"
                            class="min-h-[42px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors"
                        >
                            Ya, Batalkan Dokumen
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
