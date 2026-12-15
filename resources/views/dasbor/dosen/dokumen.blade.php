<x-layouts.app>
    <x-slot:title>Dokumen Saya (Dosen) - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Dokumen Saya']
        ]
    </x-slot:breadcrumbs>

    @php
        $jenisAktif = $jenisAktif ?? request('jenis', 'semua');
    @endphp

    <div class="space-y-6">
        <!-- Header & Pencarian -->
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-5">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Arsip Resmi Dosen</span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] tracking-tight mt-1">Dokumen Saya</h1>
                <p class="text-xs sm:text-sm text-neutral-600 mt-0.5">
                    Arsip Surat Tugas Dosen (STD), SK resmi, serta Lembar Disposisi Peminjaman Sarpras ber-QR Code yang sah untuk akun Anda.
                </p>
            </div>

            <form method="GET" action="{{ route('dasbor.dosen.dokumen') }}" class="flex items-center gap-2">
                <input type="hidden" name="jenis" value="{{ $jenisAktif }}">
                <input
                    type="text"
                    name="cari"
                    value="{{ request('cari') }}"
                    placeholder="Cari nomor dokumen, layanan, atau token..."
                    class="w-full sm:w-64 min-h-[44px] px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                <button
                    type="submit"
                    class="min-h-[44px] px-4 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-colors shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    Cari
                </button>
            </form>
        </div>

        <!-- Filter Jenis Dokumen -->
        <div class="flex flex-wrap items-center gap-2">
            @php
                $opsiJenis = [
                    'semua' => 'Semua Dokumen',
                    'persuratan' => 'Persuratan (STD / SK)',
                    'disposisi' => 'Disposisi Sarpras',
                ];
            @endphp
            @foreach($opsiJenis as $kunciJenis => $labelJenis)
                <a
                    href="{{ route('dasbor.dosen.dokumen', array_filter(['jenis' => $kunciJenis, 'cari' => request('cari')])) }}"
                    class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl text-xs font-semibold transition-colors {{ $jenisAktif === $kunciJenis ? 'bg-[#BB080B] text-white shadow-2xs' : 'bg-white border border-[#C9C5BE] text-neutral-700 hover:bg-[#F0EDE8]' }}"
                >
                    {{ $labelJenis }}
                </a>
            @endforeach
        </div>

        <!-- Tabel Dokumen -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] overflow-hidden shadow-xs">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F0EDE8]/70 text-neutral-600 uppercase tracking-wider font-semibold border-b border-[#C9C5BE]/60">
                        <tr>
                            <th class="py-3 px-4">Nomor Dokumen</th>
                            <th class="py-3 px-4">Jenis &amp; Keterangan</th>
                            <th class="py-3 px-4">Tanggal Terbit</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/40 text-[#191919]">
                        @forelse($dokumenList as $dok)
                            @php
                                if ($dok->pengajuan) {
                                    $kategoriLabel = 'Persuratan';
                                    $judulDok = $dok->labelJenisDokumen();
                                    $subKeterangan = $dok->pengajuan->nomor_tiket ? 'Tiket: ' . $dok->pengajuan->nomor_tiket : null;
                                } elseif ($dok->peminjamanRuangan) {
                                    $kategoriLabel = 'Disposisi Ruangan';
                                    $judulDok = 'Lembar Disposisi Ruangan: ' . ($dok->peminjamanRuangan->ruangan?->nama ?? 'Ruangan');
                                    $subKeterangan = 'No. Peminjaman: ' . $dok->peminjamanRuangan->nomor_peminjaman;
                                } elseif ($dok->peminjamanInventaris) {
                                    $kategoriLabel = 'Disposisi Inventaris';
                                    $judulDok = 'Lembar Disposisi Peminjaman Inventaris';
                                    $subKeterangan = 'No. Peminjaman: ' . $dok->peminjamanInventaris->nomor_peminjaman;
                                } else {
                                    $kategoriLabel = 'Dokumen Resmi';
                                    $judulDok = $dok->jenis_dokumen ?? 'Surat Resmi';
                                    $subKeterangan = null;
                                }
                            @endphp
                            <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                <td class="py-3 px-4 font-mono font-bold text-[#1B4D89] whitespace-nowrap">
                                    {{ $dok->nomor_surat }}
                                    <span class="block font-sans text-[10px] text-neutral-400 font-normal">Token: {{ substr($dok->token_qr, 0, 10) }}...</span>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-[#F0EDE8] text-[#191919] border border-[#C9C5BE]/60 mb-1">
                                        {{ $kategoriLabel }}
                                    </span>
                                    <div class="font-semibold text-[#191919]">{{ $judulDok }}</div>
                                    @if($subKeterangan)
                                        <div class="text-[11px] text-neutral-500 font-mono mt-0.5">{{ $subKeterangan }}</div>
                                    @endif
                                </td>
                                <td class="py-3 px-4 tabular-nums text-neutral-600 whitespace-nowrap">
                                    {{ $dok->diterbitkan_pada ? $dok->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                                </td>
                                <td class="py-3 px-4 whitespace-nowrap">
                                    <x-badge :status="$dok->status->value" ukuran="sm" />
                                </td>
                                <td class="py-3.5 px-4 text-right space-x-1.5 whitespace-nowrap">
                                    <a
                                        href="{{ route('dokumen.show', $dok->id) }}"
                                        class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                        Detail
                                    </a>
                                    @if($dok->punyaBerkasFisik())
                                        <a
                                            href="{{ route('dokumen.lihat', $dok->id) }}"
                                            target="_blank"
                                            class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#1B4D89] bg-white text-xs font-semibold text-[#1B4D89] hover:bg-blue-50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                                        >
                                            Buka
                                        </a>
                                        <a
                                            href="{{ route('dokumen.unduh', $dok->id) }}"
                                            class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        >
                                            Unduh
                                        </a>
                                    @endif
                                    <a
                                        href="{{ url('/verifikasi/' . $dok->token_qr) }}"
                                        target="_blank"
                                        class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#1E6B37] bg-emerald-50/50 text-xs font-semibold text-[#1E6B37] hover:bg-emerald-100/50 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                    >
                                        QR
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 px-4 text-center text-neutral-500">
                                    <p class="font-semibold text-[#191919]">Belum Ada Dokumen Terbit</p>
                                    <p class="text-xs text-neutral-500 mt-1">
                                        Surat Tugas Dosen atau Lembar Disposisi Sarpras yang telah sah diterbitkan akan tampil di halaman ini.
                                    </p>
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
    </div>
</x-layouts.app>
