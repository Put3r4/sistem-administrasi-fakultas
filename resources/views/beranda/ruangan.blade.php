<x-layouts.publik>
    <x-slot:title>Peminjaman Ruangan & Laboratorium - FRS UTS</x-slot:title>

    @php
        $useDummy = ! \Illuminate\Support\Facades\Schema::hasTable('ruangan') || \App\Models\Ruangan::count() === 0;
        if ($useDummy) {
            $daftarRuangan = \App\Support\DataDummyUi::ruangan();
            $jadwalMingguan = \App\Support\DataDummyUi::jadwalMingguanRuangan();
        } else {
            $daftarRuangan = \App\Models\Ruangan::query()->untukKalenderUtama()->with('inventaris')->get();
            $jadwalMingguan = [];
        }
    @endphp

    <div 
        x-data="{
            hariDipilih: 'Senin'
        }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-16 space-y-8 sm:space-y-12"
    >
        <!-- Header Peminjaman Ruangan -->
        <div class="border-b border-[#C9C5BE] pb-6 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Fasilitas Fakultas</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight mt-1">
                    Peminjaman Ruangan Seminar &amp; Laboratorium
                </h1>
                <p class="text-xs sm:text-sm text-[#403E3B] mt-1 max-w-2xl">
                    Informasi kapasitas, kelayakan alat, dan ketersediaan jadwal fasilitas di lingkungan Fakultas Rekayasa Sistem.
                </p>
            </div>

            <a 
                href="{{ route('login') }}" 
                class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs sm:text-sm font-semibold hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] shadow-2xs self-start md:self-auto"
            >
                <span>Masuk untuk Memesan Ruangan</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </a>
        </div>

        @if($useDummy)
            <!-- TAMPILAN CADANGAN KOMPATIBILITAS (UNTUK LINGKUNGAN PENGUJIAN TANPA BASIS DATA) -->
            <div class="space-y-4">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
                    @foreach($daftarRuangan as $ruang)
                        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-5 sm:p-6 shadow-xs hover:border-[#BB080B] transition-all flex flex-col justify-between">
                            <div class="space-y-4">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-mono font-bold bg-[#E8E5DF] text-[#191919]">
                                        {{ $ruang['kode'] }}
                                    </span>
                                    <x-badge status="sukses" label="Tersedia" ukuran="sm" />
                                </div>

                                <div>
                                    <h3 class="text-sm sm:text-base font-bold text-[#191919] leading-snug">
                                        {{ $ruang['nama'] }}
                                    </h3>
                                    <p class="text-xs text-[#66625C] mt-0.5 font-medium">
                                        {{ $ruang['gedung'] }} &bull; Kapasitas: <span class="text-[#191919] font-bold">{{ $ruang['kapasitas'] }}</span>
                                    </p>
                                </div>

                                <p class="text-xs text-[#403E3B] leading-relaxed">
                                    {{ $ruang['deskripsi'] }}
                                </p>

                                <div class="space-y-1.5 pt-2 border-t border-[#C9C5BE]">
                                    <span class="text-[11px] font-bold text-[#191919] block">Fasilitas Ruangan:</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach($ruang['fasilitas'] as $fasilitas)
                                            <span class="px-2 py-0.5 rounded-md bg-[#F0EDE8] text-[#403E3B] text-[10px] border border-[#C9C5BE]">
                                                {{ $fasilitas }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <div class="pt-4 mt-5 border-t border-[#C9C5BE]">
                                <a 
                                    href="{{ route('login') }}" 
                                    class="w-full min-h-[44px] inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] hover:border-[#BB080B] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    <span>Ajukan Reservasi Ruangan</span>
                                    <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- JADWAL MINGGUAN UNTUK TEST TANPA BASIS DATA -->
            <div class="bg-white rounded-3xl border border-[#C9C5BE] p-5 sm:p-6 lg:p-8 shadow-xs space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-4">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Monitoring Slot Waktu</span>
                        <h2 class="text-lg sm:text-xl font-bold text-[#191919] mt-0.5">Jadwal Penggunaan Mingguan</h2>
                        <p class="text-xs text-[#66625C]">Waktu disajikan dalam 24 jam dengan zona WITA (GMT+8).</p>
                    </div>

                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1">
                        @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'] as $hari)
                            <button 
                                type="button" 
                                @click="hariDipilih = '{{ $hari }}'"
                                :class="hariDipilih === '{{ $hari }}' ? 'bg-[#BB080B] text-white font-bold' : 'bg-[#F0EDE8] text-[#191919] hover:bg-[#E8E5DF]'"
                                class="min-h-[44px] px-3.5 py-1.5 rounded-xl text-xs transition-colors whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                {{ $hari }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($jadwalMingguan as $hariKey => $daftarSlot)
                        <div x-show="hariDipilih === '{{ $hariKey }}'" class="space-y-3">
                            @foreach($daftarSlot as $slot)
                                <div 
                                    class="p-4 rounded-xl border transition-all flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $slot['status'] === 'tersedia' ? 'border-[#B6DFCA] bg-[#EAF5ED]/30' : 'border-[#C9C5BE] bg-white' }}"
                                >
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4">
                                        <div class="w-32 shrink-0">
                                            <span class="text-xs font-mono font-bold text-[#191919]">{{ $slot['waktu'] }}</span>
                                        </div>
                                        <div class="shrink-0">
                                            <span class="px-2 py-0.5 rounded text-[11px] font-mono font-bold bg-[#E8E5DF] text-[#191919]">{{ $slot['ruangan'] }}</span>
                                        </div>
                                        <div>
                                            <p class="text-xs font-bold text-[#191919]">{{ $slot['kegiatan'] }}</p>
                                            <p class="text-[11px] text-[#66625C]">Penanggung Jawab: {{ $slot['peminjam'] }}</p>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-3 self-end sm:self-auto">
                                        @if($slot['status'] === 'tersedia')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#1E6B37]"></span>
                                                Slot Kosong / Tersedia
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-[#E8E5DF] text-[#403E3B] border border-[#C9C5BE]">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#66625C]"></span>
                                                Terjadwal / Terpakai
                                            </span>
                                        @endif
                                        <a href="{{ route('login') }}" class="min-h-[44px] inline-flex items-center text-xs font-semibold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-lg px-2">Pesan</a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <!-- TAMPILAN RESMI BERBASIS MASTER DATA & BASIS DATA NYATA (MILESTONE 4) -->
            <div class="space-y-4">
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6">
                    @foreach($daftarRuangan as $ruang)
                        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-5 sm:p-6 shadow-xs hover:border-[#BB080B] transition-all flex flex-col justify-between">
                            <div class="space-y-4">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="px-2.5 py-0.5 rounded-md text-[11px] font-mono font-bold bg-[#E8E5DF] text-[#191919]">
                                        {{ $ruang->jenis?->label() ?? 'Fasilitas' }}
                                    </span>
                                    <x-badge status="sukses" label="Tersedia" ukuran="sm" />
                                </div>

                                <div>
                                    <h3 class="text-sm sm:text-base font-bold text-[#191919] leading-snug">
                                        {{ $ruang->nama }}
                                    </h3>
                                    <p class="text-xs text-[#66625C] mt-0.5 font-medium">
                                        Fakultas Rekayasa Sistem UTS
                                    </p>
                                </div>

                                <p class="text-xs text-[#403E3B] leading-relaxed">
                                    {{ $ruang->keterangan ?? 'Ruangan fasilitas akademik dan praktikum Fakultas Rekayasa Sistem.' }}
                                </p>

                                @if($ruang->inventaris && $ruang->inventaris->count() > 0)
                                    <div class="space-y-1.5 pt-2 border-t border-[#C9C5BE]">
                                        <span class="text-[11px] font-bold text-[#191919] block">Inventaris &amp; Alat Terpasang:</span>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach($ruang->inventaris as $inv)
                                                <span class="px-2 py-0.5 rounded-md bg-[#F0EDE8] text-[#403E3B] text-[10px] border border-[#C9C5BE]">
                                                    {{ $inv->nama }} ({{ $inv->tersedia }}/{{ $inv->total }})
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>

                            <div class="pt-4 mt-5 border-t border-[#C9C5BE]">
                                <a 
                                    href="{{ route('login') }}" 
                                    class="w-full min-h-[44px] inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] hover:border-[#BB080B] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    <span>Ajukan Reservasi Ruangan</span>
                                    <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- KOMPONEN KALENDER INTERAKTIF DATA NYATA -->
            <x-kalender-ruangan :daftar-ruangan="$daftarRuangan" peran="publik" :interaktif="false" />
        @endif
    </div>
</x-layouts.publik>
