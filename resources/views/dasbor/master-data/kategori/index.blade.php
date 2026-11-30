<x-layouts.app>
    <x-slot:title>Master Data Kategori Inventaris - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Master Data', 'url' => route('dasbor.super-admin.master-data')],
            ['label' => 'Kategori Inventaris']
        ]
    </x-slot:breadcrumbs>

    @php
        $bisaKelola = auth()->user()?->can('kelola-master-data') ?? false;
    @endphp

    <div 
        class="space-y-6"
        x-data="{
            kategoriTerpilih: null,
            bukaModalEdit(k) {
                this.kategoriTerpilih = JSON.parse(JSON.stringify(k));
                window.dispatchEvent(new CustomEvent('buka-modal-edit-kategori'));
            },
            bukaModalHapus(k) {
                this.kategoriTerpilih = k;
                window.dispatchEvent(new CustomEvent('buka-modal-hapus-kategori'));
            }
        }"
    >
        <!-- Judul & Tombol Tambah -->
        <x-judul-halaman 
            judul="Kategori Barang Inventaris" 
            deskripsi="Klasifikasi sarana dan prasarana laboratorium serta fasilitas fakultas."
        >
            <x-slot:aksi>
                @if($bisaKelola)
                    <button 
                        type="button" 
                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-tambah-kategori'))"
                        class="px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Kategori Baru</span>
                    </button>
                @endif
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Alert Notifikasi / Pesan Galat -->
        @if (session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] font-medium flex items-center gap-2.5">
                <svg class="w-4 h-4 text-[#1E6B37] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-1 text-xs text-[#BB080B]">
                <span class="font-bold block">Peringatan:</span>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Tabel Kategori -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Daftar Kategori Terdaftar ({{ $kategoriList->count() }})</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Kategori yang digunakan untuk mengelompokkan barang inventaris sarana prasarana.</p>
                </div>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Nama Kategori</th>
                        <th class="px-4 py-3 text-left">Jumlah Barang Terdaftar</th>
                        @if($bisaKelola)
                            <th class="px-4 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </x-slot:header>

                @forelse($kategoriList as $kategori)
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                        <td class="px-4 py-3.5 font-bold text-xs text-[#191919]">
                            {{ $kategori->nama }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono tabular-nums">
                            {{ $kategori->inventaris_count }} barang
                        </td>
                        @if($bisaKelola)
                            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                <button 
                                    type="button" 
                                    @click="bukaModalEdit({{ json_encode($kategori) }})"
                                    class="px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                                >
                                    Ubah
                                </button>
                                <button 
                                    type="button" 
                                    @click="bukaModalHapus({{ json_encode($kategori) }})"
                                    class="px-2.5 py-1.5 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors"
                                >
                                    Hapus
                                </button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $bisaKelola ? 3 : 2 }}" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Belum ada master data kategori inventaris yang terdaftar.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>
        </div>

        @if($bisaKelola)
            <!-- MODAL TAMBAH KATEGORI -->
            <x-modal nama="tambah-kategori" judul="Tambah Kategori Inventaris" ukuran="md">
                <form action="{{ route('dasbor.super-admin.master-data.kategori.store') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Kategori <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="nama" 
                            required 
                            placeholder="Contoh: Perangkat Jaringan" 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tambah-kategori'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Kategori
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL UBAH KATEGORI -->
            <x-modal nama="edit-kategori" judul="Ubah Kategori Inventaris" ukuran="md">
                <form 
                    :action="kategoriTerpilih ? '{{ url('/dasbor/super-admin/master-data/kategori') }}/' + kategoriTerpilih.id : '#'" 
                    method="POST" 
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('PUT')

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Kategori <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="nama" 
                            x-model="kategoriTerpilih ? kategoriTerpilih.nama : ''" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-edit-kategori'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Perubahan
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL HAPUS KATEGORI -->
            <x-modal nama="hapus-kategori" judul="Hapus Kategori Inventaris" ukuran="md">
                <form 
                    :action="kategoriTerpilih ? '{{ url('/dasbor/super-admin/master-data/kategori') }}/' + kategoriTerpilih.id : '#'" 
                    method="POST" 
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('DELETE')

                    <!-- Jika kategori sedang digunakan -->
                    <template x-if="kategoriTerpilih && kategoriTerpilih.inventaris_count > 0">
                        <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-2">
                            <span class="font-bold block text-sm">Penghapusan Diblokir!</span>
                            <p class="leading-relaxed">
                                Kategori <strong x-text="kategoriTerpilih.nama"></strong> tidak dapat dihapus karena masih digunakan oleh 
                                <strong x-text="kategoriTerpilih.inventaris_count"></strong> barang inventaris.
                            </p>
                        </div>
                    </template>

                    <!-- Jika kategori kosong -->
                    <template x-if="kategoriTerpilih && kategoriTerpilih.inventaris_count == 0">
                        <div class="p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-[#BB080B] space-y-1">
                            <span class="font-bold block">Konfirmasi Hapus:</span>
                            <p class="leading-relaxed">
                                Apakah Anda yakin ingin menghapus kategori <strong x-text="kategoriTerpilih.nama"></strong>?
                            </p>
                        </div>
                    </template>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-hapus-kategori'))">
                            Tutup
                        </x-tombol>
                        <template x-if="kategoriTerpilih && kategoriTerpilih.inventaris_count == 0">
                            <x-tombol type="submit" varian="bahaya" ukuran="sm">
                                Ya, Hapus Kategori
                            </x-tombol>
                        </template>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
