<x-layouts.app>
    <x-slot:title>Templat Daftar Pengajuan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Templat', 'url' => route('ui.galeri')],
            ['label' => 'Templat Daftar']
        ]
    </x-slot:breadcrumbs>

    @php
        $data = \App\Support\DataDummyUi::dataTemplatDaftar();
    @endphp

    <div class="space-y-6" x-data="{
        cari: '',
        filterLayanan: 'Semua Layanan',
        filterStatus: 'Semua Status',
        semuaData: {{ json_encode($data['items']) }},
        get dataTersaring() {
            return this.semuaData.filter(item => {
                const cocokCari = this.cari === '' || 
                    item.nomor_tiket.toLowerCase().includes(this.cari.toLowerCase()) ||
                    item.pemohon.toLowerCase().includes(this.cari.toLowerCase()) ||
                    item.layanan.toLowerCase().includes(this.cari.toLowerCase());
                
                const cocokLayanan = (this.filterLayanan === 'Semua Layanan') || (item.layanan === this.filterLayanan);
                const cocokStatus = (this.filterStatus === 'Semua Status') || (item.status_label === this.filterStatus);
                
                return cocokCari && cocokLayanan && cocokStatus;
            });
        },
        resetFilter() {
            this.cari = '';
            this.filterLayanan = 'Semua Layanan';
            this.filterStatus = 'Semua Status';
        }
    }">
        <!-- Header Judul Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-[#C9C5BE]">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] tracking-tight">
                    {{ $data['judul_halaman'] }}
                </h1>
                <p class="text-xs sm:text-sm text-neutral-600 mt-1">
                    {{ $data['deskripsi'] }}
                </p>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <x-tombol varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Mengekspor data ke format Excel (XLSX)...', tipe: 'info' } }))">
                    <svg class="w-4 h-4 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Ekspor Data</span>
                </x-tombol>
                <x-tombol varian="utama" ukuran="sm" href="{{ route('dasbor.mahasiswa.ajukan') }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Ajukan Baru</span>
                </x-tombol>
            </div>
        </div>

        <!-- Panel Filter & Kolom Cari -->
        <div class="p-4 sm:p-5 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <!-- 1. Kolom Cari -->
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-neutral-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input 
                        type="search" 
                        x-model="cari" 
                        placeholder="Cari nomor tiket, nama pemohon..." 
                        class="w-full min-h-[44px] pl-9 pr-3 py-2 text-xs rounded-xl border border-[#C9C5BE] bg-white text-[#191919] placeholder-neutral-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus:border-[#BB080B]"
                    >
                </div>

                <!-- 2. Filter Layanan -->
                <div>
                    <select 
                        x-model="filterLayanan" 
                        class="w-full min-h-[44px] px-3 py-2 text-xs rounded-xl border border-[#C9C5BE] bg-white text-[#191919] font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus:border-[#BB080B]"
                    >
                        @foreach($data['filter_layanan'] as $fl)
                            <option value="{{ $fl }}">{{ $fl }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- 3. Filter Status -->
                <div>
                    <select 
                        x-model="filterStatus" 
                        class="w-full min-h-[44px] px-3 py-2 text-xs rounded-xl border border-[#C9C5BE] bg-white text-[#191919] font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus:border-[#BB080B]"
                    >
                        @foreach($data['filter_status'] as $fs)
                            <option value="{{ $fs }}">{{ $fs }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- 4. Tombol Reset Filter -->
                <div class="flex items-center gap-2">
                    <button 
                        type="button" 
                        @click="resetFilter()" 
                        class="w-full min-h-[44px] py-2 px-3 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] hover:bg-[#E8E5DF] text-xs font-semibold text-neutral-700 transition-colors flex items-center justify-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <svg class="w-3.5 h-3.5 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>Reset Filter</span>
                    </button>
                </div>
            </div>

            <!-- Teks Jumlah Hasil -->
            <div class="flex items-center justify-between text-xs text-neutral-500 pt-1">
                <span>
                    Menampilkan <strong class="text-[#191919] tabular-nums" x-text="dataTersaring.length"></strong> berkas
                </span>
                <span x-show="cari || filterLayanan !== 'Semua Layanan' || filterStatus !== 'Semua Status'" class="text-[11px] text-[#BB080B] font-semibold">
                    * Filter aktif diterapkan
                </span>
            </div>
        </div>

        <!-- Tabel Data Pengajuan -->
        <div class="space-y-4">
            <template x-if="dataTersaring.length > 0">
                <x-tabel>
                    <x-slot:header>
                        <tr>
                            <th class="px-5 py-3.5 text-left">No. Tiket</th>
                            <th class="px-5 py-3.5 text-left">Layanan Administrasi</th>
                            <th class="px-5 py-3.5 text-left">Pemohon</th>
                            <th class="px-5 py-3.5 text-left">Tanggal Pengajuan</th>
                            <th class="px-5 py-3.5 text-left">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </x-slot:header>

                    <template x-for="item in dataTersaring" :key="item.nomor_tiket">
                        <tr>
                            <td class="px-5 py-4 font-mono text-xs font-bold text-[#BB080B]" x-text="item.nomor_tiket"></td>
                            <td class="px-5 py-4">
                                <p class="font-bold text-xs text-[#191919]" x-text="item.layanan"></p>
                            </td>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-xs text-[#191919]" x-text="item.pemohon"></p>
                                <p class="text-[11px] text-neutral-500 font-mono" x-text="item.identitas"></p>
                            </td>
                            <td class="px-5 py-4 text-xs text-neutral-600 whitespace-nowrap tabular-nums" x-text="item.tanggal"></td>
                            <td class="px-5 py-4 whitespace-nowrap">
                                <span 
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border"
                                    :class="{
                                        'bg-[#EAF5ED] text-[#1E6B37] border-[#B6DFCA]': item.status_varian === 'sukses',
                                        'bg-[#FEF7E8] text-[#945B00] border-[#F7DCB0]': item.status_varian === 'peringatan',
                                        'bg-[#EBF3FC] text-[#1B4D89] border-[#BCD8FA]': item.status_varian === 'info',
                                        'bg-[#FDE8E8] text-[#BB080B] border-[#F8B4B4]': item.status_varian === 'bahaya'
                                    }"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="{
                                        'bg-[#1E6B37]': item.status_varian === 'sukses',
                                        'bg-[#945B00]': item.status_varian === 'peringatan',
                                        'bg-[#1B4D89]': item.status_varian === 'info',
                                        'bg-[#BB080B]': item.status_varian === 'bahaya'
                                    }"></span>
                                    <span x-text="item.status_label"></span>
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <a 
                                    href="{{ route('ui.templat.detail-pengajuan') }}" 
                                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                                >
                                    <span>Detail</span>
                                    <svg class="w-3.5 h-3.5 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            </td>
                        </tr>
                    </template>
                </x-tabel>
            </template>

            <!-- Keadaan Kosong (x-kosong) Bila Hasil Cari/Filter Nihil -->
            <div x-show="dataTersaring.length === 0">
                <x-kosong 
                    judul="Data Pengajuan Tidak Ditemukan" 
                    deskripsi="Tidak ada permohonan yang sesuai dengan kata kunci pencarian atau kombinasi filter yang diterapkan."
                >
                    <x-tombol varian="utama" ukuran="sm" type="button" @click="resetFilter()">
                        Bersihkan Semua Filter
                    </x-tombol>
                </x-kosong>
            </div>

            <!-- Komponen Paginasi Standar (x-paginasi) -->
            <div class="p-4 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs">
                <x-paginasi 
                    :total="$data['paginasi']['total']"
                    :dari="$data['paginasi']['dari']"
                    :sampai="$data['paginasi']['sampai']"
                    :halamanSekarang="$data['paginasi']['halamanSekarang']"
                    :totalHalaman="$data['paginasi']['totalHalaman']"
                />
            </div>
        </div>
    </div>
</x-layouts.app>
