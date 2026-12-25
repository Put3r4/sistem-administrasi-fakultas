<x-layouts.app>
    <x-slot:title>Peminjaman Ruangan & Fasilitas/Inventaris - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Peminjaman Ruangan & Fasilitas/Inventaris']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-8" x-data="{
        tipeFasilitas: 'ruangan',
        pilihFasilitas(tipe) {
            this.tipeFasilitas = tipe;
        },
        lanjutkan() {
            if (this.tipeFasilitas === 'ruangan') {
                window.location.href = '{{ route('dasbor.mahasiswa.peminjaman-ruangan') }}';
            } else {
                window.location.href = '{{ route('dasbor.mahasiswa.peminjaman-inventaris') }}';
            }
        }
    }">
        <!-- Header Halaman -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 lg:p-8 shadow-xs">
            <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Layanan Sarana &amp; Prasarana Terpadu</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight mt-1">
                Peminjaman Ruangan &amp; Fasilitas/Inventaris
            </h1>
        </div>

        <!-- Seleksi Radio Fasilitas -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-6 lg:p-8 shadow-xs space-y-6">
            <h2 class="text-lg font-bold text-[#191919]">Pilih Jenis Fasilitas yang Akan Dipinjam</h2>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Opsi 1: Ruangan -->
                <label 
                    class="relative flex flex-col p-5 rounded-xl border-2 cursor-pointer transition-all"
                    :class="tipeFasilitas === 'ruangan' ? 'border-[#BB080B] bg-[#BB080B]/5 ring-2 ring-[#BB080B]/20' : 'border-[#C9C5BE] hover:border-neutral-400 bg-white'"
                >
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center space-x-3">
                            <input 
                                type="radio" 
                                name="tipe_fasilitas" 
                                value="ruangan" 
                                x-model="tipeFasilitas"
                                class="w-4 h-4 text-[#BB080B] focus:ring-[#BB080B] border-neutral-300"
                            >
                            <span class="font-bold text-[#191919] text-base">Pinjam Ruangan</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-status-info-bg text-status-info border border-status-info-border">
                            05.00–18.00 WITA
                        </span>
                    </div>
                    <p class="text-xs text-carbon-body leading-relaxed">
                        Peminjaman Ruang Seminar Dekanat, Laboratorium Komputer Dasar, dan Laboratorium Lanjut FRS. Peminjaman diperbolehkan sejak pagi pukul 05.00 hingga maksimal pukul 18.00 WITA tanpa batas 4 jam, disertai alur foto selfie kamera web real-time.
                    </p>
                </label>

                <!-- Opsi 2: Inventaris -->
                <label 
                    class="relative flex flex-col p-5 rounded-xl border-2 cursor-pointer transition-all"
                    :class="tipeFasilitas === 'inventaris' ? 'border-[#BB080B] bg-[#BB080B]/5 ring-2 ring-[#BB080B]/20' : 'border-[#C9C5BE] hover:border-neutral-400 bg-white'"
                >
                    <div class="flex items-center justify-between mb-3">
                        <div class="flex items-center space-x-3">
                            <input 
                                type="radio" 
                                name="tipe_fasilitas" 
                                value="inventaris" 
                                x-model="tipeFasilitas"
                                class="w-4 h-4 text-[#BB080B] focus:ring-[#BB080B] border-neutral-300"
                            >
                            <span class="font-bold text-[#191919] text-base">Pinjam Inventaris / Fasilitas</span>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                            Maks 7 Hari
                        </span>
                    </div>
                    <p class="text-xs text-neutral-600 leading-relaxed">
                        Peminjaman perangkat alat, proyektor, kabel jaringan, perlengkapan laboratorium, dan inventaris fakultas. Rentang waktu maksimal 7 hari kalender dengan alur serah terima dan foto selfie.
                    </p>
                </label>
            </div>

            <!-- Tombol Lanjutkan -->
            <div class="pt-4 flex items-center justify-end">
                <button 
                    type="button" 
                    @click="lanjutkan()"
                    class="min-h-[44px] px-6 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990608] text-white font-semibold text-xs sm:text-sm transition-colors shadow-xs flex items-center space-x-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2"
                >
                    <span>Lanjutkan ke Formulir</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </div>
        </div>
    </div>
</x-layouts.app>
