<x-layouts.app>
    @php
        $namaFakultas = (string) setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem');
    @endphp
    <x-slot:title>Master Data Fakultas - {{ $namaFakultas }}</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Master Data']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <!-- Banner Header -->
        <div class="p-6 sm:p-8 rounded-3xl bg-carbon text-white shadow-md relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-milano"></div>
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                <div class="space-y-2 max-w-2xl">
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Master Data {{ $namaFakultas }}
                    </h1>
                </div>
            </div>
        </div>

        <!-- Kartu Statistik Master Data -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <x-kartu-statistik 
                judul="Program Studi"
                :nilai="(string)$totalProdi"
                satuan="Prodi"
                :keterangan="$totalProdi . ' Prodi terdaftar di ' . $namaFakultas"
            />
            <x-kartu-statistik 
                judul="Ruangan & Lab"
                :nilai="(string)$totalRuangan"
                satuan="Ruang"
                :keterangan="$totalRuanganAktif . ' ruangan aktif beroperasi'"
            />
            <x-kartu-statistik 
                judul="Kategori Inventaris"
                :nilai="(string)$totalKategori"
                satuan="Kategori"
                keterangan="Klasifikasi aset sarana prasarana"
            />
            <x-kartu-statistik 
                judul="Total Barang Inventaris"
                :nilai="(string)$totalInventaris"
                satuan="Unit"
                :keterangan="$totalTersedia . ' unit tersedia untuk dipinjam'"
            />
            <x-kartu-statistik 
                judul="Organisasi Mahasiswa"
                :nilai="(string)$totalOrmawa"
                satuan="Ormawa"
                :keterangan="$totalOrmawaAktif . ' aktif • ' . $totalDokumenOrmawa . ' dokumen'"
            />
        </div>

        <!-- 4 Kotak Navigasi Sub-Menu Master Data -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <!-- 1. Program Studi -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B] transition-colors group">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-2xl bg-[#BB080B]/10 text-[#BB080B] flex items-center justify-center font-bold">
                            <x-ikon-menu nama="database" class="w-6 h-6 text-[#BB080B]" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-[#E8E5DF] text-neutral-700">
                            {{ $totalProdi }} Program Studi
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-[#191919] group-hover:text-[#BB080B] transition-colors">
                        Master Data Program Studi
                    </h3>
                </div>
                <a 
                    href="{{ route('dasbor.super-admin.master-data.prodi') }}" 
                    class="pt-3 border-t border-[#C9C5BE]/60 text-xs font-semibold text-[#BB080B] flex items-center justify-between group-hover:underline"
                >
                    <span>Buka Data Program Studi</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 2. Ruangan & Lab -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B] transition-colors group">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-2xl bg-[#BB080B]/10 text-[#BB080B] flex items-center justify-center font-bold">
                            <x-ikon-menu nama="ruangan" class="w-6 h-6 text-[#BB080B]" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-[#E8E5DF] text-neutral-700">
                            {{ $totalRuangan }} Ruangan ({{ $totalRuanganAktif }} Aktif)
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-[#191919] group-hover:text-[#BB080B] transition-colors">
                        Master Data Ruangan & Laboratorium
                    </h3>
                </div>
                <a 
                    href="{{ route('dasbor.super-admin.master-data.ruangan') }}" 
                    class="pt-3 border-t border-[#C9C5BE]/60 text-xs font-semibold text-[#BB080B] flex items-center justify-between group-hover:underline"
                >
                    <span>Buka Data Ruangan</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 3. Kategori Inventaris -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B] transition-colors group">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-2xl bg-[#BB080B]/10 text-[#BB080B] flex items-center justify-center font-bold">
                            <x-ikon-menu nama="kategori" class="w-6 h-6 text-[#BB080B]" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-[#E8E5DF] text-neutral-700">
                            {{ $totalKategori }} Kategori
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-[#191919] group-hover:text-[#BB080B] transition-colors">
                        Kategori Barang Inventaris
                    </h3>
                </div>
                <a 
                    href="{{ route('dasbor.super-admin.master-data.kategori') }}" 
                    class="pt-3 border-t border-[#C9C5BE]/60 text-xs font-semibold text-[#BB080B] flex items-center justify-between group-hover:underline"
                >
                    <span>Buka Kategori Inventaris</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 4. Inventaris Barang -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B] transition-colors group">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-2xl bg-[#BB080B]/10 text-[#BB080B] flex items-center justify-center font-bold">
                            <x-ikon-menu nama="inventaris" class="w-6 h-6 text-[#BB080B]" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-[#E8E5DF] text-neutral-700">
                            {{ $totalInventaris }} Total Unit
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-[#191919] group-hover:text-[#BB080B] transition-colors">
                        Master Data Inventaris Barang
                    </h3>
                </div>
                <a 
                    href="{{ route('dasbor.super-admin.master-data.inventaris') }}" 
                    class="pt-3 border-t border-[#C9C5BE]/60 text-xs font-semibold text-[#BB080B] flex items-center justify-between group-hover:underline"
                >
                    <span>Buka Inventaris Barang</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 5. Organisasi Mahasiswa (Ormawa) -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B] transition-colors group">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-2xl bg-[#BB080B]/10 text-[#BB080B] flex items-center justify-center font-bold">
                            <x-ikon-menu nama="berkas" class="w-6 h-6 text-[#BB080B]" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-[#E8E5DF] text-neutral-700">
                            {{ $totalOrmawa }} Ormawa ({{ $totalDokumenOrmawa }} Dokumen)
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-[#191919] group-hover:text-[#BB080B] transition-colors">
                        Master Data Organisasi Mahasiswa (Ormawa)
                    </h3>
                </div>
                <a 
                    href="{{ route('dasbor.super-admin.master-data.ormawa') }}" 
                    class="pt-3 border-t border-[#C9C5BE]/60 text-xs font-semibold text-[#BB080B] flex items-center justify-between group-hover:underline"
                >
                    <span>Buka Data &amp; Arsip Ormawa</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <!-- 6. Tagihan (Rekening Prodi, Katalog Tarif & Rekap Excel) -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B] transition-colors group">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="w-12 h-12 rounded-2xl bg-[#BB080B]/10 text-[#BB080B] flex items-center justify-center font-bold">
                            <x-ikon-menu nama="keuangan" class="w-6 h-6 text-[#BB080B]" />
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase bg-[#E8E5DF] text-neutral-700">
                            {{ $totalRekeningProdi }} Rekening • {{ $totalItemTagihan }} Tarif
                        </span>
                    </div>
                    <h3 class="text-base font-bold text-[#191919] group-hover:text-[#BB080B] transition-colors">
                        Master Data Tagihan (Praktikum &amp; Skripsi)
                    </h3>
                </div>
                <a 
                    href="{{ route('dasbor.super-admin.master-data.tagihan') }}" 
                    class="pt-3 border-t border-[#C9C5BE]/60 text-xs font-semibold text-[#BB080B] flex items-center justify-between group-hover:underline"
                >
                    <span>Buka Master Data Tagihan</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>
</x-layouts.app>
