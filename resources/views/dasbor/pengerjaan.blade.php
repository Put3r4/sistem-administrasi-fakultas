<x-layouts.app>
    <x-slot:title>{{ $judul ?? 'Modul Dalam Pengerjaan' }}</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => $judul ?? 'Modul Dalam Pengerjaan']
        ]
    </x-slot:breadcrumbs>

    <x-judul-halaman 
        :judul="$judul ?? 'Modul Sedang Dalam Pengerjaan'"
        :deskripsi="$deskripsi ?? 'Halaman ini merupakan penampung antarmuka yang akan diimplementasikan pada milestone berikutnya.'"
    >
        <x-slot:aksi>
            <a 
                href="{{ route('dasbor') }}"
                class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl bg-white border border-[#C9C5BE] hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-all shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
            >
                &larr; Kembali ke Dasbor
            </a>
        </x-slot:aksi>
    </x-judul-halaman>

    <div class="max-w-3xl mx-auto py-10 sm:py-16 text-center space-y-6 bg-white rounded-3xl border border-[#C9C5BE] p-8 shadow-xs">
        <div class="w-16 h-16 rounded-2xl bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center mx-auto shadow-xs ring-4 ring-[#BB080B]/10">
            <x-ikon-menu :nama="$ikon ?? 'tugas'" class="w-8 h-8 text-[#BB080B]" />
        </div>

        <div class="space-y-3">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                <span class="w-2 h-2 rounded-full bg-[#945B00] animate-pulse"></span>
                <span>Rencana Target: {{ $modul ?? 'Milestone 7 (Finalisasi)' }}</span>
            </div>

            <h2 class="text-xl sm:text-2xl font-extrabold text-[#191919]">
                {{ $judul ?? 'Modul Sedang Dalam Pengerjaan' }}
            </h2>

            <p class="text-sm text-neutral-600 max-w-lg mx-auto leading-relaxed">
                {{ $deskripsi ?? 'Fitur dan fungsionalitas modul ini telah dialokasikan pada roadmap pengembangan berjenjang FRS UTS. Navigasi dan kerangka telah terintegrasi penuh.' }}
            </p>
        </div>

        <div class="pt-4 p-4 rounded-2xl bg-[#F0EDE8] border border-[#C9C5BE]/60 text-xs text-neutral-600 max-w-md mx-auto space-y-2 text-left">
            <div class="flex items-center justify-between font-bold text-[#191919] pb-1 border-b border-[#C9C5BE]">
                <span>Status Modul Antarmuka</span>
                <span class="text-[#BB080B] font-mono">{{ $statusKode ?? 'TERJADWAL' }}</span>
            </div>
            <p class="text-[11px] leading-relaxed text-neutral-600">
                {{ $keteranganStatus ?? 'Modul antarmuka ini telah dialokasikan pada roadmap resmi FRS UTS dan dijadwalkan aktif pada rilis Milestone berikutnya. Struktur navigasi dan kebijakan otorisasi akses telah terintegrasi.' }}
            </p>
        </div>

        <div class="pt-2 flex flex-wrap justify-center gap-3">
            <a 
                href="{{ route('dasbor') }}" 
                class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
            >
                Kembali ke Beranda Dasbor
            </a>
            <a 
                href="{{ route('notifikasi') }}" 
                class="min-h-[44px] inline-flex items-center px-5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-medium text-[#191919] hover:bg-[#E8E5DF] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
            >
                Lihat Notifikasi Sistem
            </a>
        </div>
    </div>
</x-layouts.app>
