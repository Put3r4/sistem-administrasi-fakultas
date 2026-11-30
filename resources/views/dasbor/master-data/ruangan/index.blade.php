<x-layouts.app>
    <x-slot:title>Master Data Ruangan & Laboratorium - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Master Data', 'url' => route('dasbor.super-admin.master-data')],
            ['label' => 'Ruangan & Lab']
        ]
    </x-slot:breadcrumbs>

    @php
        $bisaKelola = auth()->user()?->can('kelola-master-data') ?? false;
    @endphp

    <div 
        class="space-y-6"
        x-data="{
            ruanganTerpilih: null,
            bukaModalEdit(r) {
                const clone = JSON.parse(JSON.stringify(r));
                clone.fasilitas = Array.isArray(clone.fasilitas) ? clone.fasilitas : [];
                this.ruanganTerpilih = clone;
                window.dispatchEvent(new CustomEvent('buka-modal-edit-ruangan'));
            },
            tambahItemFasilitas() {
                if (!this.ruanganTerpilih) return;
                if (!Array.isArray(this.ruanganTerpilih.fasilitas)) {
                    this.ruanganTerpilih.fasilitas = [];
                }
                this.ruanganTerpilih.fasilitas.push({
                    nama: '',
                    jumlah: 1,
                    kondisi: 'Baik',
                    keterangan: ''
                });
            },
            hapusItemFasilitas(idx) {
                if (!this.ruanganTerpilih || !Array.isArray(this.ruanganTerpilih.fasilitas)) return;
                this.ruanganTerpilih.fasilitas.splice(idx, 1);
            },
            bukaModalHapus(r) {
                this.ruanganTerpilih = r;
                window.dispatchEvent(new CustomEvent('buka-modal-hapus-ruangan'));
            }
        }"
    >
        <!-- Judul & Tombol Tambah -->
        <x-judul-halaman 
            judul="Master Data Ruangan & Laboratorium" 
            deskripsi="Kelola daftar ruangan, laboratorium komputer, dan ruang seminar di lingkungan Fakultas Rekayasa Sistem."
        >
            <x-slot:aksi>
                @if($bisaKelola)
                    <button 
                        type="button" 
                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-tambah-ruangan'))"
                        class="px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Ruangan Baru</span>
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

        <!-- Tabel Daftar Ruangan -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Daftar Ruangan Terdaftar ({{ $ruanganList->count() }})</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Kelola ruangan dan daftar inventaris yang berada di dalam masing-masing ruangan (ikut terpinjam otomatis saat ruangan dipinjam).</p>
                </div>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Nama Ruangan</th>
                        <th class="px-4 py-3 text-left">Jenis</th>
                        <th class="px-4 py-3 text-left">Keterangan</th>
                        <th class="px-4 py-3 text-left">Jumlah Inventaris</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        @if($bisaKelola)
                            <th class="px-4 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </x-slot:header>

                @forelse($ruanganList as $ruangan)
                    @php
                        $jenisLabel = $ruangan->jenis instanceof \App\Enums\JenisRuangan ? $ruangan->jenis->label() : ucfirst($ruangan->jenis);
                    @endphp
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                        <td class="px-4 py-3.5 font-bold text-xs text-[#191919]">
                            {{ $ruangan->nama }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs text-neutral-700">
                            {{ $jenisLabel }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-600 max-w-xs truncate">
                            {{ $ruangan->keterangan ?: '-' }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono tabular-nums">
                            {{ $ruangan->fasilitas_count }} item ruangan
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($ruangan->aktif)
                                <x-badge varian="sukses" teks="Aktif" />
                            @else
                                <x-badge varian="netral" teks="Nonaktif" />
                            @endif
                        </td>
                        @if($bisaKelola)
                            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                <button 
                                    type="button" 
                                    @click="bukaModalEdit({{ json_encode($ruangan) }})"
                                    class="px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                                >
                                    Ubah
                                </button>
                                <button 
                                    type="button" 
                                    @click="bukaModalHapus({{ json_encode($ruangan) }})"
                                    class="px-2.5 py-1.5 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors"
                                >
                                    Hapus
                                </button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $bisaKelola ? 6 : 5 }}" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Belum ada master data ruangan yang terdaftar.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>
        </div>

        @if($bisaKelola)
            <!-- MODAL TAMBAH RUANGAN -->
            <x-modal nama="tambah-ruangan" judul="Tambah Ruangan Baru" ukuran="md">
                <form action="{{ route('dasbor.super-admin.master-data.ruangan.store') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Ruangan <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="nama" 
                            required 
                            placeholder="Contoh: Laboratorium Dasar" 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Jenis Ruangan <span class="text-[#BB080B]">*</span></label>
                        <select name="jenis" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                            @foreach($jenisRuanganEnum as $jenis)
                                <option value="{{ $jenis->value }}">{{ $jenis->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Keterangan Fasilitas</label>
                        <textarea 
                            name="keterangan" 
                            rows="2" 
                            placeholder="Kapasitas 40 mahasiswa, 40 PC, pendingin ruangan..." 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        ></textarea>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="hidden" name="aktif" value="0">
                        <input type="checkbox" id="tambah-aktif" name="aktif" value="1" checked class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                        <label for="tambah-aktif" class="font-semibold text-[#191919]">Ruangan aktif beroperasi</label>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tambah-ruangan'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Ruangan
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL UBAH RUANGAN & INVENTARIS DI DALAM RUANGAN -->
            <x-modal nama="edit-ruangan" judul="Ubah Data & Inventaris Ruangan" ukuran="lg">
                <form 
                    :action="ruanganTerpilih ? '{{ url('/dasbor/super-admin/master-data/ruangan') }}/' + ruanganTerpilih.id : '#'" 
                    method="POST" 
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="kelola_fasilitas" value="1">

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Ruangan <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="nama" 
                            x-model="ruanganTerpilih ? ruanganTerpilih.nama : ''" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Jenis Ruangan <span class="text-[#BB080B]">*</span></label>
                        <select 
                            name="jenis" 
                            x-model="ruanganTerpilih ? (ruanganTerpilih.jenis ? (ruanganTerpilih.jenis.value || ruanganTerpilih.jenis) : '') : ''" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                            @foreach($jenisRuanganEnum as $jenis)
                                <option value="{{ $jenis->value }}">{{ $jenis->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Keterangan Fasilitas</label>
                        <textarea 
                            name="keterangan" 
                            x-model="ruanganTerpilih ? ruanganTerpilih.keterangan : ''" 
                            rows="2" 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        ></textarea>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="hidden" name="aktif" value="0">
                        <input 
                            type="checkbox" 
                            id="edit-aktif" 
                            name="aktif" 
                            value="1" 
                            :checked="ruanganTerpilih && ruanganTerpilih.aktif" 
                            class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]"
                        >
                        <label for="edit-aktif" class="font-semibold text-[#191919]">Ruangan aktif beroperasi</label>
                    </div>

                    <!-- Kelola Inventaris di Dalam Ruangan (Terpisah dari Inventaris Fakultas) -->
                    <div class="pt-3 border-t border-[#C9C5BE] space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h4 class="font-bold text-[#191919]">Inventaris di Dalam Ruangan</h4>
                                <p class="text-[11px] text-neutral-500">Barang tetap di ruangan ini otomatis terpinjam jika ruangan dipinjam (tidak terhubung dengan menu Inventaris).</p>
                            </div>
                            <button
                                type="button"
                                @click="tambahItemFasilitas()"
                                class="px-2.5 py-1.5 rounded-lg bg-[#191919] text-white text-[11px] font-semibold hover:bg-neutral-800 shrink-0"
                            >
                                + Tambah Barang
                            </button>
                        </div>

                        <template x-if="!ruanganTerpilih || !ruanganTerpilih.fasilitas || ruanganTerpilih.fasilitas.length === 0">
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE] text-[11px] text-neutral-600 text-center">
                                Belum ada inventaris ruangan tercatat. Klik "+ Tambah Barang" untuk menambahkan.
                            </div>
                        </template>

                        <div class="space-y-2 max-h-60 overflow-y-auto pr-1" x-show="ruanganTerpilih && ruanganTerpilih.fasilitas && ruanganTerpilih.fasilitas.length > 0">
                            <template x-for="(item, idx) in (ruanganTerpilih ? ruanganTerpilih.fasilitas : [])" :key="idx">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 p-2.5 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/80 items-center">
                                    <div class="sm:col-span-5">
                                        <input
                                            type="text"
                                            :name="'fasilitas[' + idx + '][nama]'"
                                            x-model="item.nama"
                                            required
                                            placeholder="Nama barang (mis. PC, Kursi, AC)"
                                            class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                                        >
                                    </div>
                                    <div class="sm:col-span-2">
                                        <input
                                            type="number"
                                            min="0"
                                            :name="'fasilitas[' + idx + '][jumlah]'"
                                            x-model="item.jumlah"
                                            required
                                            placeholder="Jml"
                                            class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                                        >
                                    </div>
                                    <div class="sm:col-span-3">
                                        <select
                                            :name="'fasilitas[' + idx + '][kondisi]'"
                                            x-model="item.kondisi"
                                            class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                                        >
                                            <option value="Baik">Baik</option>
                                            <option value="Sebagian Rusak">Sebagian Rusak</option>
                                            <option value="Perlu Perawatan">Perlu Perawatan</option>
                                            <option value="Rusak">Rusak</option>
                                            <option value="Tidak Ada">Tidak Ada</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end">
                                        <button
                                            type="button"
                                            @click="hapusItemFasilitas(idx)"
                                            class="px-2 py-1 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-[11px] font-semibold"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                    <div class="sm:col-span-12">
                                        <input
                                            type="text"
                                            :name="'fasilitas[' + idx + '][keterangan]'"
                                            x-model="item.keterangan"
                                            placeholder="Rincian kondisi / keterangan (mis. Bagus: 18, Rusak: 2 atau Tidak Ada)"
                                            class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-[11px] text-neutral-700"
                                        >
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-edit-ruangan'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Perubahan
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL HAPUS RUANGAN -->
            <x-modal nama="hapus-ruangan" judul="Hapus Ruangan" ukuran="md">
                <form 
                    :action="ruanganTerpilih ? '{{ url('/dasbor/super-admin/master-data/ruangan') }}/' + ruanganTerpilih.id : '#'" 
                    method="POST" 
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('DELETE')

                    <!-- Jika ada inventaris di ruangan ini -->
                    <template x-if="ruanganTerpilih && ruanganTerpilih.inventaris_count > 0">
                        <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-2">
                            <span class="font-bold block text-sm">Penghapusan Diblokir!</span>
                            <p class="leading-relaxed">
                                Ruangan <strong x-text="ruanganTerpilih.nama"></strong> tidak dapat dihapus karena masih menampung 
                                <strong x-text="ruanganTerpilih.inventaris_count"></strong> barang inventaris.
                            </p>
                            <p class="text-[11px] text-neutral-600">
                                Saran: Silakan pindahkan barang inventaris ke ruangan lain terlebih dahulu, atau nonaktifkan ruangan ini agar tidak muncul pada pilihan baru.
                            </p>
                        </div>
                    </template>

                    <!-- Jika tidak ada inventaris -->
                    <template x-if="ruanganTerpilih && ruanganTerpilih.inventaris_count == 0">
                        <div class="p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-[#BB080B] space-y-1">
                            <span class="font-bold block">Konfirmasi Hapus Ruangan:</span>
                            <p class="leading-relaxed">
                                Apakah Anda yakin ingin menghapus ruangan <strong x-text="ruanganTerpilih.nama"></strong> dari master data? Tindakan ini tidak dapat dibatalkan.
                            </p>
                        </div>
                    </template>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-hapus-ruangan'))">
                            Tutup
                        </x-tombol>
                        <template x-if="ruanganTerpilih && ruanganTerpilih.inventaris_count == 0">
                            <x-tombol type="submit" varian="bahaya" ukuran="sm">
                                Ya, Hapus Ruangan
                            </x-tombol>
                        </template>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
