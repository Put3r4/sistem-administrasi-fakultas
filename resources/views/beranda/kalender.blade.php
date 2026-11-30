<x-layouts.publik>
    <x-slot:title>Kalender Akademik Semester Ganjil 2026/2027 - FRS UTS</x-slot:title>

    @php
        $daftarBulan = [];
        $adaDataNyata = isset($agendaList) && $agendaList->count() >= 20;

        if ($adaDataNyata) {
            // Kelompokkan agenda dari database berdasarkan bulan
            $kelompokBulan = $agendaList->groupBy(function ($item) {
                return $item->tanggal_mulai ? $item->tanggal_mulai->translatedFormat('F Y') : 'Lainnya';
            });

            foreach ($kelompokBulan as $namaBulan => $items) {
                $daftarBulan[] = [
                    'bulan' => $namaBulan,
                    'tema' => 'Agenda Resmi ' . ($periodeAktif?->nama ?? 'Semester Berjalan'),
                    'agenda' => $items->map(function ($item) {
                        $tglMulai = $item->tanggal_mulai ? $item->tanggal_mulai->format('d/m/Y') : '-';
                        $tglSelesai = $item->tanggal_selesai ? $item->tanggal_selesai->format('d/m/Y') : '-';
                        $rentang = $tglMulai === $tglSelesai ? $tglMulai : "{$tglMulai} s.d. {$tglSelesai}";

                        return [
                            'tanggal' => $rentang,
                            'kategori' => ucfirst($item->kategori),
                            'status_layanan' => $item->status_kegiatan, // 'berlangsung', 'akan_datang', 'selesai'
                            'status_label' => $item->status_label,
                            'judul' => $item->judul,
                            'deskripsi' => $item->deskripsi ?? 'Kegiatan akademik resmi sesuai ketetapan fakultas.',
                            'layanan_terkait' => 'Akademik FRS',
                        ];
                    })->all(),
                ];
            }
        } else {
            $daftarBulan = \App\Support\DataDummyUi::kalenderAkademikLengkap();
        }
    @endphp

    <div 
        x-data="{
            bulanDipilih: 'semua',
            daftarBulan: {{ Js::from($daftarBulan) }}
        }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-16 space-y-6 sm:space-y-8"
    >
        <!-- Header Kalender Akademik -->
        <div class="border-b border-[#C9C5BE] pb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight">
                    Kalender Akademik Semester Ganjil 2026/2027
                </h1>
            </div>

            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <div class="p-3 bg-white rounded-xl border border-[#C9C5BE] text-xs space-y-0.5 shrink-0">
                    <p class="font-bold text-[#191919]">Dasar Keputusan SK Dekan:</p>
                    <p class="text-[#66625C] font-mono text-[11px] font-semibold">Nomor: 026 / UTS.FRS / SK.K / IX / 2026</p>
                    <p class="text-[11px] text-[#403E3B]">
                        Semester Ganjil 2026/2027 &middot; Juli 2026 s.d. Mei 2027
                    </p>
                </div>
                <a 
                    href="{{ route('kalender-akademik.unduh-sk') }}" 
                    class="min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Unduh Dokumen SK (PDF)</span>
                </a>
            </div>
        </div>

        <!-- Filter Tab Bulan (Min 44px Touch Target) -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-thin">
            <button 
                type="button" 
                @click="bulanDipilih = 'semua'"
                :class="bulanDipilih === 'semua' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF]'"
                class="min-h-[44px] px-4 py-2 rounded-xl text-xs transition-colors whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
            >
                Seluruh Agenda
            </button>
            @foreach($daftarBulan as $idx => $bulanData)
                <button 
                    type="button" 
                    @click="bulanDipilih = '{{ $bulanData['bulan'] }}'"
                    :class="bulanDipilih === '{{ $bulanData['bulan'] }}' ? 'bg-[#BB080B] text-white font-semibold' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#E8E5DF]'"
                    class="min-h-[44px] px-4 py-2 rounded-xl text-xs transition-colors whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    {{ $bulanData['bulan'] }}
                </button>
            @endforeach
        </div>

        <!-- Daftar Agenda Per Bulan -->
        <div class="space-y-8 sm:space-y-10">
            @foreach($daftarBulan as $bulan)
                <div 
                    x-show="bulanDipilih === 'semua' || bulanDipilih === '{{ $bulan['bulan'] }}'"
                    x-transition
                    class="space-y-4"
                >
                    <!-- Header Bulan -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b-2 border-[#191919] pb-2.5 gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="w-3 h-3 rounded-md bg-[#BB080B]"></span>
                            <h2 class="text-lg sm:text-xl font-extrabold text-[#191919]">{{ $bulan['bulan'] }}</h2>
                        </div>
                        <span class="text-xs font-medium text-[#403E3B] bg-[#E8E5DF] px-3 py-1 rounded-full border border-[#C9C5BE]">
                            {{ $bulan['tema'] }}
                        </span>
                    </div>

                    <!-- Kartu Agenda dalam Bulan -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($bulan['agenda'] as $item)
                            <div class="bg-white rounded-2xl border border-[#C9C5BE] p-5 shadow-2xs hover:border-[#BB080B] transition-all flex flex-col justify-between">
                                <div class="space-y-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="space-y-0.5">
                                            <span class="text-xs font-mono font-bold text-[#BB080B]">
                                                {{ $item['tanggal'] }}
                                            </span>
                                            <span class="text-[10px] text-[#66625C] block uppercase tracking-wider font-semibold">
                                                Kategori: {{ $item['kategori'] }}
                                            </span>
                                        </div>

                                        @if(in_array($item['status_layanan'], ['berlangsung', 'buka']))
                                            <x-badge status="sukses" label="{{ $item['status_label'] ?? 'Sedang Berlangsung' }}" ukuran="sm" />
                                        @elseif($item['status_layanan'] === 'akan_datang')
                                            <x-badge status="info" label="{{ $item['status_label'] ?? 'Akan Datang' }}" ukuran="sm" />
                                        @else
                                            <x-badge status="netral" label="{{ $item['status_label'] ?? 'Selesai' }}" ukuran="sm" />
                                        @endif
                                    </div>

                                    <div>
                                        <h3 class="text-sm font-bold text-[#191919] leading-snug">
                                            {{ $item['judul'] }}
                                        </h3>
                                        <p class="text-xs text-[#403E3B] mt-1.5 leading-relaxed">
                                            {{ $item['deskripsi'] }}
                                        </p>
                                    </div>
                                </div>

                                <div class="pt-3 mt-3 border-t border-[#C9C5BE]/60 flex items-center justify-between text-[11px]">
                                    <span class="text-[#66625C]">Layanan Terkait:</span>
                                    <span class="font-medium text-[#191919]">{{ $item['layanan_terkait'] ?? 'Akademik FRS' }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.publik>
