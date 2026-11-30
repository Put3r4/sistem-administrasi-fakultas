<x-layouts.app>
    <x-slot:title>Master Data Inventaris Barang - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Master Data', 'url' => route('dasbor.super-admin.master-data')],
            ['label' => 'Inventaris Barang']
        ]
    </x-slot:breadcrumbs>

    @php
        $bisaKelola = auth()->user()?->can('kelola-master-data') ?? false;
    @endphp

    <div 
        class="space-y-6"
        x-data="{
            invTerpilih: null,
            totalBaruInline: 0,
            bukaModalEdit(inv) {
                this.invTerpilih = JSON.parse(JSON.stringify(inv));
                window.dispatchEvent(new CustomEvent('buka-modal-edit-inventaris'));
            },
            bukaModalHapus(inv) {
                this.invTerpilih = inv;
                window.dispatchEvent(new CustomEvent('buka-modal-hapus-inventaris'));
            },
            bukaModalJumlah(inv) {
                this.invTerpilih = inv;
                this.totalBaruInline = inv.total;
                window.dispatchEvent(new CustomEvent('buka-modal-ubah-jumlah'));
            }
        }"
    >
        <!-- Judul & Tombol Tambah -->
        <x-judul-halaman 
            judul="Master Data Inventaris Fakultas" 
            deskripsi="Kelola stok barang inventaris milik fakultas untuk dipinjam (kamera, LCD portable, mikrofon, dll.) secara terpisah dari fasilitas tetap ruangan."
        >
            <x-slot:aksi>
                @if($bisaKelola)
                    <button 
                        type="button" 
                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-tambah-inventaris'))"
                        class="px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Barang Baru</span>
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

        <!-- Panel Filter & Pencarian -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <form method="GET" action="{{ route('dasbor.super-admin.master-data.inventaris') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 text-xs">
                <!-- Filter Kategori -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Kategori Barang</label>
                    <select name="kategori_id" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                        <option value="">Semua Kategori</option>
                        @foreach($daftarKategori as $kat)
                            <option value="{{ $kat->id }}" @selected((string)request('kategori_id') === (string)$kat->id)>{{ $kat->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Kata Kunci Cari -->
                <div>
                    <label class="block font-semibold text-[#191919] mb-1">Cari Barang</label>
                    <input 
                        type="text" 
                        name="q" 
                        value="{{ request('q') }}" 
                        placeholder="Nama atau kode inventaris..." 
                        class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                </div>

                <!-- Tombol Filter -->
                <div class="flex items-end gap-2">
                    <button 
                        type="submit" 
                        class="px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex-1 text-center"
                    >
                        Terapkan Filter
                    </button>
                    @if(request()->hasAny(['kategori_id', 'q']))
                        <a 
                            href="{{ route('dasbor.super-admin.master-data.inventaris') }}" 
                            class="px-3 py-2 rounded-xl border border-[#C9C5BE] hover:bg-[#F0EDE8] text-xs font-semibold text-neutral-700 transition-colors"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Daftar Inventaris -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Daftar Inventaris Fakultas</h2>
                </div>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Kode Barang</th>
                        <th class="px-4 py-3 text-left">Nama Barang</th>
                        <th class="px-4 py-3 text-left">Kategori</th>
                        <th class="px-4 py-3 text-left">Unit Pengelola</th>
                        <th class="px-4 py-3 text-left">Total</th>
                        <th class="px-4 py-3 text-left">Tersedia</th>
                        <th class="px-4 py-3 text-left">Dipinjam</th>
                        <th class="px-4 py-3 text-left">Rusak / Hilang</th>
                        @if($bisaKelola)
                            <th class="px-4 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </x-slot:header>

                @forelse($inventarisList as $inv)
                    @php
                        $sedangDipinjam = $inv->jumlahSedangDipinjam();
                        $rusakHilang = $inv->jumlahRusakAtauHilang();
                    @endphp
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                        <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#191919] whitespace-nowrap">
                            {{ $inv->kode }}
                        </td>
                        <td class="px-4 py-3.5 font-bold text-xs text-[#191919]">
                            {{ $inv->nama }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs text-neutral-700">
                            {{ $inv->kategori?->nama ?? '-' }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs text-neutral-700">
                            {{ $inv->ruangan?->nama ?? 'Inventaris Fakultas' }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono font-bold text-[#191919] tabular-nums">
                            <span>{{ $inv->total }} unit</span>
                            @if($bisaKelola)
                                <button 
                                    type="button" 
                                    @click="bukaModalJumlah({{ json_encode($inv) }})"
                                    class="ml-1.5 text-neutral-400 hover:text-[#BB080B]"
                                    title="Edit Jumlah Langsung"
                                >
                                    <svg class="w-3.5 h-3.5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                </button>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono text-[#1E6B37] font-semibold tabular-nums">
                            {{ $inv->tersedia }} unit
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono tabular-nums">
                            @if($sedangDipinjam > 0)
                                <span class="text-[#BB080B] font-bold">{{ $sedangDipinjam }} unit</span>
                            @else
                                <span class="text-neutral-400">0 unit</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono tabular-nums">
                            @if($rusakHilang > 0)
                                <span class="text-amber-800 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded text-[11px] font-bold" title="Tidak tersedia karena rusak atau hilang">{{ $rusakHilang }} unit</span>
                            @else
                                <span class="text-neutral-400">0 unit</span>
                            @endif
                        </td>
                        @if($bisaKelola)
                            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                <button 
                                    type="button" 
                                    @click="bukaModalEdit({{ json_encode($inv) }})"
                                    class="px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                                >
                                    Ubah
                                </button>
                                <button 
                                    type="button" 
                                    @click="bukaModalHapus({{ json_encode($inv) }})"
                                    class="px-2.5 py-1.5 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors"
                                >
                                    Hapus
                                </button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $bisaKelola ? 8 : 7 }}" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Belum ada data barang inventaris yang sesuai kriteria pencarian.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            <div class="pt-3">
                {{ $inventarisList->links() }}
            </div>
        </div>

        @if($bisaKelola)
            <!-- MODAL TAMBAH INVENTARIS -->
            <x-modal nama="tambah-inventaris" judul="Tambah Barang Inventaris Baru" ukuran="md">
                <form action="{{ route('dasbor.super-admin.master-data.inventaris.store') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Barang <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="nama" 
                            required 
                            placeholder="Contoh: PC Desktop Core i7" 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Kode Barang (Opsional, kosongkan untuk otomatis)</label>
                        <input 
                            type="text" 
                            name="kode" 
                            placeholder="Contoh: INV-LAB-001" 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Kategori <span class="text-[#BB080B]">*</span></label>
                        <select name="kategori_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                            <option value="">Pilih Kategori</option>
                            @foreach($daftarKategori as $kat)
                                <option value="{{ $kat->id }}">{{ $kat->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Jumlah Total Unit <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="number" 
                            name="total" 
                            min="0" 
                            value="1" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tambah-inventaris'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Barang
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL UBAH INVENTARIS -->
            <x-modal nama="edit-inventaris" judul="Ubah Data Inventaris Barang" ukuran="md">
                <form 
                    :action="invTerpilih ? '{{ url('/dasbor/super-admin/master-data/inventaris') }}/' + invTerpilih.id : '#'" 
                    method="POST" 
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('PUT')

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Barang <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="nama" 
                            x-model="invTerpilih ? invTerpilih.nama : ''" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Kode Barang <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="kode" 
                            x-model="invTerpilih ? invTerpilih.kode : ''" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Kategori <span class="text-[#BB080B]">*</span></label>
                        <select 
                            name="kategori_id" 
                            x-model="invTerpilih ? invTerpilih.kategori_id : ''" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                            @foreach($daftarKategori as $kat)
                                <option value="{{ $kat->id }}">{{ $kat->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Jumlah Total Unit <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="number" 
                            name="total" 
                            x-model="invTerpilih ? invTerpilih.total : 0" 
                            min="0" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                        <p class="text-[11px] text-neutral-500">Total tidak boleh lebih kecil dari jumlah unit yang sedang dipinjam.</p>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-edit-inventaris'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Perubahan
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL UBAH JUMLAH LANGSUNG PER BARIS (INLINE) -->
            <x-modal nama="ubah-jumlah" judul="Ubah Jumlah Total Inventaris" ukuran="sm">
                <form 
                    :action="invTerpilih ? '{{ url('/dasbor/super-admin/master-data/inventaris') }}/' + invTerpilih.id + '/jumlah' : '#'" 
                    method="POST" 
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('PATCH')

                    <div class="p-3 rounded-xl bg-[#F0EDE8] border border-[#C9C5BE] space-y-1" x-show="invTerpilih">
                        <p class="font-bold text-[#191919]" x-text="invTerpilih ? invTerpilih.nama + ' (' + invTerpilih.kode + ')' : ''"></p>
                        <p class="text-neutral-600 text-[11px]" x-text="invTerpilih ? 'Sedang Dipinjam: ' + (invTerpilih.sedang_dipinjam ?? 0) + ' unit' : ''"></p>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Jumlah Total Baru <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="number" 
                            name="total" 
                            x-model="totalBaruInline" 
                            min="0" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-mono font-bold text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-ubah-jumlah'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Konfirmasi Jumlah
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL HAPUS INVENTARIS -->
            <x-modal nama="hapus-inventaris" judul="Hapus Barang Inventaris" ukuran="md">
                <form 
                    :action="invTerpilih ? '{{ url('/dasbor/super-admin/master-data/inventaris') }}/' + invTerpilih.id : '#'" 
                    method="POST" 
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('DELETE')

                    <!-- Jika ada unit yang sedang dipinjam -->
                    <template x-if="invTerpilih && (invTerpilih.sedang_dipinjam ?? 0) > 0">
                        <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-2">
                            <span class="font-bold block text-sm">Penghapusan Diblokir!</span>
                            <p class="leading-relaxed">
                                Barang <strong x-text="invTerpilih.nama"></strong> tidak dapat dihapus karena masih ada 
                                <strong x-text="invTerpilih.sedang_dipinjam"></strong> unit yang sedang dipinjam.
                            </p>
                        </div>
                    </template>

                    <!-- Jika tidak sedang dipinjam -->
                    <template x-if="invTerpilih && (!invTerpilih.sedang_dipinjam || invTerpilih.sedang_dipinjam == 0)">
                        <div class="p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-[#BB080B] space-y-1">
                            <span class="font-bold block">Konfirmasi Hapus Inventaris:</span>
                            <p class="leading-relaxed">
                                Apakah Anda yakin ingin menghapus barang <strong x-text="invTerpilih.nama"></strong> (<span x-text="invTerpilih.kode"></span>)?
                            </p>
                        </div>
                    </template>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-hapus-inventaris'))">
                            Batal
                        </x-tombol>
                        <template x-if="invTerpilih && (!invTerpilih.sedang_dipinjam || invTerpilih.sedang_dipinjam == 0)">
                            <x-tombol type="submit" varian="bahaya" ukuran="sm">
                                Ya, Hapus Barang
                            </x-tombol>
                        </template>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
