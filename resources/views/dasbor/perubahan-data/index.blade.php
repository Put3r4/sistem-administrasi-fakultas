<x-layouts.app>
    <x-slot:title>Permohonan Perubahan Data Identitas - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Perubahan Data Identitas']
        ]
    </x-slot:breadcrumbs>

    @php
        $tab = [
            'menunggu' => 'Menunggu',
            'disetujui' => 'Disetujui',
            'ditolak' => 'Ditolak',
            'dibatalkan' => 'Dibatalkan',
            'semua' => 'Semua',
        ];
    @endphp

    <div class="space-y-6">
        <x-judul-halaman
            judul="Permohonan Perubahan Data Identitas"
            deskripsi="Periksa bukti pendukung, bandingkan data lama dan baru, lalu setujui atau tolak permohonan perubahan identitas sivitas akademika."
        />

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <div class="p-5 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4 text-xs">
            <div class="flex flex-wrap items-center gap-2">
                @foreach($tab as $kunci => $label)
                    <a
                        href="{{ route('dasbor.perubahan-data', ['status' => $kunci, 'q' => $cari ?: null]) }}"
                        class="min-h-[40px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $statusFilter === $kunci ? 'bg-[#BB080B] text-white shadow-xs' : 'bg-[#E8E5DF] text-neutral-700 hover:bg-[#C9C5BE]' }}"
                    >
                        {{ $label }}
                        @if($kunci === 'menunggu' && $jumlahMenunggu > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $statusFilter === $kunci ? 'bg-white text-[#BB080B]' : 'bg-[#BB080B] text-white' }}">{{ $jumlahMenunggu }}</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <form action="{{ route('dasbor.perubahan-data') }}" method="GET" class="flex items-center gap-2">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <input
                    type="text"
                    name="q"
                    value="{{ $cari }}"
                    placeholder="Cari nama pemohon..."
                    class="w-full sm:w-64 min-h-[40px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                    Cari
                </button>
            </form>
        </div>

        @if($daftarPermohonan->isEmpty())
            <div class="p-8 rounded-3xl bg-white border border-[#C9C5BE] text-center text-xs text-neutral-600">
                Tidak ada permohonan perubahan data pada tampilan ini.
            </div>
        @else
            <div class="rounded-3xl bg-white border border-[#C9C5BE] shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[#C9C5BE] bg-[#F0EDE8]/60 text-neutral-600 font-bold uppercase tracking-wider text-[10px]">
                                <th class="px-4 py-3">Pemohon</th>
                                <th class="px-4 py-3">Data yang Diubah</th>
                                <th class="px-4 py-3">Diajukan</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#C9C5BE]/50">
                            @foreach($daftarPermohonan as $permohonan)
                                <tr class="hover:bg-[#F0EDE8]/30 transition-colors align-top">
                                    <td class="px-4 py-3 min-w-[12rem]">
                                        <div class="font-bold text-[#191919]">{{ $permohonan->user?->nama }}</div>
                                        <div class="text-[11px] text-neutral-500">{{ $permohonan->user?->perans->pluck('nama')->implode(', ') }}</div>
                                    </td>
                                    <td class="px-4 py-3 min-w-[14rem]">
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($permohonan->items as $item)
                                                <span class="px-2 py-0.5 rounded-full bg-[#E8E5DF] text-[11px] font-semibold text-neutral-700">{{ $item->labelKolom() }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap font-mono tabular-nums text-neutral-500">
                                        {{ $permohonan->created_at?->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <x-badge :varian="$permohonan->status->varianBadge()" ukuran="sm" :label="$permohonan->status->label()" />
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">
                                        <a
                                            href="{{ route('dasbor.perubahan-data.show', $permohonan) }}"
                                            class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        >
                                            {{ $permohonan->masihMenunggu() ? 'Tinjau' : 'Lihat' }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div>{{ $daftarPermohonan->links() }}</div>
        @endif
    </div>
</x-layouts.app>
