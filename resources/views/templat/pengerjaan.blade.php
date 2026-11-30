<x-layouts.publik>
    <x-slot:title>{{ $judul ?? 'Modul Dalam Pengerjaan' }}</x-slot:title>

    <div class="max-w-3xl mx-auto px-4 py-16 sm:py-24 text-center space-y-6">
        <div class="w-16 h-16 rounded-2xl bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center mx-auto shadow-xs">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
        </div>

        <div class="space-y-2">
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                Tahap Pengembangan Berjenjang
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#191919]">
                {{ $judul ?? 'Modul Sedang Dalam Pengerjaan' }}
            </h1>
            <p class="text-sm text-neutral-600 max-w-lg mx-auto leading-relaxed">
                {{ $deskripsi ?? 'Fitur antarmuka dan logika modul ini disiapkan secara bertahap sesuai spesifikasi teknis FRS UTS (Tahap 3 & 4: Otentikasi dan Dasbor Peran).' }}
            </p>
        </div>

        <div class="pt-4 flex flex-wrap justify-center gap-3">
            <a 
                href="{{ route('beranda') }}" 
                class="px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs"
            >
                Kembali ke Beranda
            </a>
            <a 
                href="{{ route('layanan') }}" 
                class="px-5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-medium text-[#191919] hover:bg-[#E8E5DF] transition-all"
            >
                Jelajahi Katalog Layanan
            </a>
        </div>

        <!-- Catatan Teknis -->
        <div class="pt-8 text-[11px] text-neutral-400 font-mono">
            Kode Penampung Antarmuka UI &bull; FRS UTS
        </div>
    </div>
</x-layouts.publik>
