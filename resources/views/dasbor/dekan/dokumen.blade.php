<x-layouts.app>
    <x-slot:title>Arsip Dokumen Terbit Dekan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Arsip Dokumen Terbit']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6" x-data="{
        bukaModalBatal: false,
        dokumenDipilih: null,
        nomorDipilih: '',
        urlBatal: '',
        persiapkanBatal(id, nomor) {
            this.dokumenDipilih = id;
            this.nomorDipilih = nomor;
            this.urlBatal = '{{ url('/dokumen') }}/' + id + '/batalkan';
            this.bukaModalBatal = true;
        }
    }">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] tracking-tight">Arsip Dokumen Resmi Dekan</h1>
                <p class="text-xs sm:text-sm text-neutral-500 mt-0.5">Pengawasan dokumen dinas resmi, tandatangan elektronik, dan hak pencabutan dokumen.</p>
            </div>

            <!-- Form Pencarian & Filter Status -->
            <form method="GET" action="{{ route('dasbor.dekan.dokumen-terbit') }}" class="flex flex-wrap items-center gap-2">
                <select name="status" class="min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                    <option value="">Semua Status</option>
                    <option value="Sah" {{ request('status') === 'Sah' ? 'selected' : '' }}>Sah</option>
                    <option value="Dibatalkan" {{ request('status') === 'Dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                </select>

                <input 
                    type="text" 
                    name="cari" 
                    value="{{ request('cari') }}" 
                    placeholder="Nomor dokumen, nama pemohon..." 
                    class="min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] w-64 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                    Filter
                </button>
            </form>
        </div>

        <!-- Tabel Dokumen -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F0EDE8]/60 text-neutral-600 uppercase tracking-wider font-semibold border-b border-[#C9C5BE]/60">
                        <tr>
                            <th class="py-3 px-4">Nomor Dokumen</th>
                            <th class="py-3 px-4">Pemohon</th>
                            <th class="py-3 px-4">Jenis Dokumen</th>
                            <th class="py-3 px-4">Tanggal Terbit</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/40 text-[#191919]">
                        @forelse($dokumenList as $dok)
                            <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-[#1B4D89]">
                                    <a href="{{ route('dokumen.show', $dok->id) }}" class="hover:underline">
                                        {{ $dok->nomor_surat }}
                                    </a>
                                    <span class="block font-sans text-[10px] text-neutral-400 font-normal">Token: {{ substr($dok->token_qr, 0, 10) }}...</span>
                                </td>
                                <td class="py-3 px-4">
                                    <strong class="text-[#191919] block">{{ $dok->pengajuan?->user?->name ?? '-' }}</strong>
                                    <span class="text-[11px] text-neutral-500 font-mono">{{ $dok->pengajuan?->user?->profilMahasiswa?->nim ?? '-' }}</span>
                                </td>
                                <td class="py-3 px-4 font-medium">
                                    {{ $dok->pengajuan?->layanan?->nama ?? 'Surat Resmi' }}
                                </td>
                                <td class="py-3 px-4 tabular-nums text-neutral-600">
                                    {{ $dok->diterbitkan_pada ? $dok->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                                </td>
                                <td class="py-3 px-4">
                                    <x-badge :status="$dok->status->value" ukuran="sm" />
                                </td>
                                <td class="py-3 px-4 text-right space-x-1.5 whitespace-nowrap">
                                    @if($dok->berkas)
                                        <a 
                                            href="{{ route('berkas.lihat', $dok->berkas->id) }}" 
                                            target="_blank" 
                                            class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                            title="Buka Dokumen PDF"
                                        >
                                            Buka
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

                                    @if($dok->isSah())
                                        <button 
                                            type="button" 
                                            @click="persiapkanBatal({{ $dok->id }}, '{{ $dok->nomor_surat }}')"
                                            class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#BB080B] text-xs font-semibold text-[#BB080B] hover:bg-[#FDE8E8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                            title="Batalkan / Cabut Dokumen"
                                        >
                                            Cabut
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 px-4 text-center text-neutral-400 italic">
                                    Tidak ada dokumen terbit yang ditemukan.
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

        <!-- Modal Konfirmasi Pembatalan Dokumen Resmi (Dekan/Super Admin) -->
        <div 
            x-show="bukaModalBatal" 
            x-cloak 
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs"
        >
            <div class="bg-white rounded-3xl p-6 lg:p-8 max-w-lg w-full shadow-2xl border-2 border-[#BB080B] space-y-4" @click.away="bukaModalBatal = false">
                <div class="flex items-center gap-3 text-[#BB080B]">
                    <div class="w-10 h-10 rounded-2xl bg-red-100 flex items-center justify-center font-bold text-lg shrink-0">
                        &excl;
                    </div>
                    <div>
                        <h3 class="text-base font-extrabold text-[#191919]">Pencabutan / Pembatalan Dokumen Resmi</h3>
                        <p class="text-xs text-neutral-500">Kewenangan Khusus Dekan & Pimpinan Fakultas</p>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl bg-red-50 border border-red-200 text-xs text-red-800 leading-relaxed">
                    Anda akan membatalkan dokumen nomor: <strong class="font-mono text-red-900 block pt-0.5" x-text="nomorDipilih"></strong>
                    Tindakan ini permanen. Dokumen akan langsung dinyatakan TIDAK BERLAKU pada laman verifikasi publik, berkas digital dikunci, dan pemohon akan menerima notifikasi resmi.
                </div>

                <form :action="urlBatal" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                            Alasan Substantif Pembatalan <span class="text-red-600">*</span>
                        </label>
                        <textarea 
                            name="alasan_pembatalan" 
                            rows="3" 
                            required 
                            placeholder="Contoh: Terdapat kekeliruan data status akademik mahasiswa, surat keterangan dibatalkan dan wajib diajukan ulang..."
                            class="w-full p-3 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button 
                            type="button" 
                            @click="bukaModalBatal = false" 
                            class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-neutral-50"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#990609] transition-all shadow-sm"
                        >
                            Konfirmasi Cabut Dokumen
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
