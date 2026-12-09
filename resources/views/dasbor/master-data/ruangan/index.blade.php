@php
    $bisaKelola = auth()->user()?->can('kelola-ruangan') ?? false;
    $viaAdminFakultas = request()->routeIs('dasbor.admin-fakultas.ruangan*');
    $ruteStore = $viaAdminFakultas ? 'dasbor.admin-fakultas.ruangan.store' : 'dasbor.super-admin.master-data.ruangan.store';
    $urlDasarRuangan = $viaAdminFakultas
        ? url('/dasbor/admin-fakultas/ruangan')
        : url('/dasbor/super-admin/master-data/ruangan');
    $jenisAnakEnum = collect($jenisRuanganEnum)->reject(fn ($j) => $j->value === 'gedung')->values();
@endphp
<x-layouts.app>
    <x-slot:title>Master Data Ruangan & Laboratorium - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Ruangan & Lab']
        ]
    </x-slot:breadcrumbs>

    <div
        class="space-y-6"
        x-data="{
            ruanganTerpilih: null,
            indukSub: null,
            panelEdit: 'pilihan',
            fasilitasDraft: [],
            jenisNilai(r) {
                if (!r || !r.jenis) return '';
                return r.jenis.value || r.jenis;
            },
            apakahGedung(r) {
                return this.jenisNilai(r) === 'gedung';
            },
            itemFasilitasKosong() {
                return { nama: '', jumlah: 1, kondisi: 'Baik', keterangan: '' };
            },
            bukaModalEdit(r) {
                const clone = JSON.parse(JSON.stringify(r));
                clone.fasilitas = Array.isArray(clone.fasilitas) ? clone.fasilitas : [];
                this.ruanganTerpilih = clone;
                this.panelEdit = this.apakahGedung(clone) ? 'pilihan' : 'inventaris';
                window.dispatchEvent(new CustomEvent('buka-modal-edit-ruangan'));
            },
            bukaModalSub(r) {
                this.indukSub = JSON.parse(JSON.stringify(r));
                this.fasilitasDraft = [];
                window.dispatchEvent(new CustomEvent('buka-modal-tambah-sub-ruangan'));
            },
            tambahItemFasilitasEdit() {
                if (!this.ruanganTerpilih) return;
                if (!Array.isArray(this.ruanganTerpilih.fasilitas)) {
                    this.ruanganTerpilih.fasilitas = [];
                }
                this.ruanganTerpilih.fasilitas.push(this.itemFasilitasKosong());
            },
            hapusItemFasilitasEdit(idx) {
                if (!this.ruanganTerpilih || !Array.isArray(this.ruanganTerpilih.fasilitas)) return;
                this.ruanganTerpilih.fasilitas.splice(idx, 1);
            },
            tambahItemFasilitasDraft() {
                this.fasilitasDraft.push(this.itemFasilitasKosong());
            },
            hapusItemFasilitasDraft(idx) {
                this.fasilitasDraft.splice(idx, 1);
            },
            bukaModalHapus(r) {
                this.ruanganTerpilih = r;
                window.dispatchEvent(new CustomEvent('buka-modal-hapus-ruangan'));
            }
        }"
    >
        <x-judul-halaman
            judul="Master Data Ruangan & Laboratorium"
            deskripsi="Kelola gedung/lingkup, ruang kelas di dalamnya, laboratorium, dan fasilitas tetap yang ikut terpinjam."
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

        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Daftar Gedung & Ruangan ({{ $ruanganList->count() }})</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Ubah gedung untuk menambah sub-ruangan atau inventaris; fasilitas tetap dikelola per ruang anak.</p>
                </div>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Nama</th>
                        <th class="px-4 py-3 text-left">Jenis</th>
                        <th class="px-4 py-3 text-left">Keterangan</th>
                        <th class="px-4 py-3 text-left">Fasilitas</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        @if($bisaKelola)
                            <th class="px-4 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </x-slot:header>

                @foreach($gedungList as $gedung)
                    @include('dasbor.master-data.ruangan._baris', [
                        'ruangan' => $gedung,
                        'jenisLabel' => $gedung->jenis->label(),
                        'indent' => false,
                        'bisaKelola' => $bisaKelola,
                    ])
                    @foreach($gedung->anak as $anak)
                        @include('dasbor.master-data.ruangan._baris', [
                            'ruangan' => $anak,
                            'jenisLabel' => $anak->jenis->label(),
                            'indent' => true,
                            'bisaKelola' => $bisaKelola,
                        ])
                    @endforeach
                @endforeach

                @foreach($standaloneList as $ruangan)
                    @include('dasbor.master-data.ruangan._baris', [
                        'ruangan' => $ruangan,
                        'jenisLabel' => $ruangan->jenis->label(),
                        'indent' => false,
                        'bisaKelola' => $bisaKelola,
                    ])
                @endforeach

                @if($gedungList->isEmpty() && $standaloneList->isEmpty())
                    <tr>
                        <td colspan="{{ $bisaKelola ? 6 : 5 }}" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Belum ada master data ruangan yang terdaftar.
                        </td>
                    </tr>
                @endif
            </x-tabel>
        </div>

        @if($bisaKelola)
            {{-- MODAL TAMBAH RUANGAN (gedung / mandiri) --}}
            <x-modal nama="tambah-ruangan" judul="Tambah Ruangan Baru" ukuran="md">
                <form action="{{ route($ruteStore) }}" method="POST" class="space-y-4 text-xs" x-data="{ jenis: 'gedung', fasilitas: [] }">
                    @csrf
                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Ruangan <span class="text-[#BB080B]">*</span></label>
                        <input
                            type="text"
                            name="nama"
                            required
                            placeholder="Contoh: Integrated Lab / Kelas A"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Jenis Ruangan <span class="text-[#BB080B]">*</span></label>
                        <select name="jenis" x-model="jenis" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                            @foreach($jenisRuanganEnum as $jenis)
                                <option value="{{ $jenis->value }}">{{ $jenis->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1" x-show="jenis !== 'gedung'" x-cloak>
                        <label class="block font-semibold text-[#191919]">Induk Gedung / Lingkup</label>
                        <select name="parent_id" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                            <option value="">— Tanpa induk (mandiri) —</option>
                            @foreach($daftarGedung as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }}</option>
                            @endforeach
                        </select>
                        <p class="text-[11px] text-neutral-500">Untuk ruang kelas di dalam gedung, pilih induk gedung atau gunakan tombol Tambah Sub-Ruangan saat mengubah gedung.</p>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Keterangan</label>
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

                    <div class="pt-3 border-t border-[#C9C5BE] space-y-3" x-show="jenis !== 'gedung'" x-cloak>
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h4 class="font-bold text-[#191919]">Inventaris di Dalam Ruangan</h4>
                                <p class="text-[11px] text-neutral-500">Opsional. Bisa dilengkapi nanti saat mengubah ruangan.</p>
                            </div>
                            <button type="button" @click="fasilitas.push({ nama: '', jumlah: 1, kondisi: 'Baik', keterangan: '' })" class="px-2.5 py-1.5 rounded-lg bg-[#191919] text-white text-[11px] font-semibold hover:bg-neutral-800 shrink-0">
                                + Tambah Barang
                            </button>
                        </div>
                        <template x-if="fasilitas.length === 0">
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE] text-[11px] text-neutral-600 text-center">
                                Belum ada inventaris. Klik "+ Tambah Barang" bila ingin mengisi sekarang.
                            </div>
                        </template>
                        <div class="space-y-2 max-h-48 overflow-y-auto pr-1" x-show="fasilitas.length > 0">
                            <template x-for="(item, idx) in fasilitas" :key="idx">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 p-2.5 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/80">
                                    <div class="sm:col-span-5">
                                        <input type="text" :name="'fasilitas[' + idx + '][nama]'" x-model="item.nama" required placeholder="Nama barang" class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <input type="number" min="0" :name="'fasilitas[' + idx + '][jumlah]'" x-model="item.jumlah" required class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <select :name="'fasilitas[' + idx + '][kondisi]'" x-model="item.kondisi" class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs">
                                            <option value="Baik">Baik</option>
                                            <option value="Sebagian Rusak">Sebagian Rusak</option>
                                            <option value="Perlu Perawatan">Perlu Perawatan</option>
                                            <option value="Rusak">Rusak</option>
                                            <option value="Tidak Ada">Tidak Ada</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end">
                                        <button type="button" @click="fasilitas.splice(idx, 1)" class="px-2 py-1 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-[11px] font-semibold">Hapus</button>
                                    </div>
                                    <div class="sm:col-span-12">
                                        <input type="text" :name="'fasilitas[' + idx + '][keterangan]'" x-model="item.keterangan" placeholder="Keterangan kondisi (opsional)" class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-[11px]">
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <p class="text-[11px] text-neutral-500" x-show="jenis === 'gedung'" x-cloak>
                        Setelah gedung disimpan, buka <strong>Ubah</strong> untuk menambah sub-ruangan atau inventaris.
                    </p>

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

            {{-- MODAL UBAH: data + pilihan inventaris / sub-ruangan --}}
            <x-modal nama="edit-ruangan" judul="Ubah Data Ruangan" ukuran="lg">
                <form
                    :action="ruanganTerpilih ? '{{ $urlDasarRuangan }}/' + ruanganTerpilih.id : '#'"
                    method="POST"
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('PUT')
                    <template x-if="panelEdit === 'inventaris'">
                        <input type="hidden" name="kelola_fasilitas" value="1">
                    </template>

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

                    <div class="space-y-1" x-show="ruanganTerpilih && !apakahGedung(ruanganTerpilih)" x-cloak>
                        <label class="block font-semibold text-[#191919]">Induk Gedung / Lingkup</label>
                        <select name="parent_id" x-model="ruanganTerpilih ? ruanganTerpilih.parent_id : ''" class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                            <option value="">— Tanpa induk (mandiri) —</option>
                            @foreach($daftarGedung as $g)
                                <option value="{{ $g->id }}">{{ $g->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Keterangan</label>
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

                    {{-- Pilihan tambahan setelah data dasar --}}
                    <div class="pt-3 border-t border-[#C9C5BE] space-y-3">
                        <div>
                            <h4 class="font-bold text-[#191919]">Kelola Tambahan</h4>
                            <p class="text-[11px] text-neutral-500 mt-0.5">Pilih yang ingin dikelola untuk ruangan ini.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <button
                                type="button"
                                @click="panelEdit = 'inventaris'"
                                :class="panelEdit === 'inventaris' ? 'border-[#BB080B] bg-[#FDE8E8]/50 ring-1 ring-[#BB080B]/30' : 'border-[#C9C5BE] bg-white hover:bg-[#F0EDE8]/50'"
                                class="text-left p-3.5 rounded-2xl border transition-colors"
                            >
                                <span class="block text-xs font-bold text-[#191919]">Tambah Inventaris</span>
                                <span class="block text-[11px] text-neutral-500 mt-1">Kelola barang tetap di dalam ruangan (PC, AC, kursi, dll.).</span>
                            </button>

                            <button
                                type="button"
                                x-show="apakahGedung(ruanganTerpilih)"
                                x-cloak
                                @click="bukaModalSub(ruanganTerpilih); window.dispatchEvent(new CustomEvent('tutup-modal-edit-ruangan'));"
                                class="text-left p-3.5 rounded-2xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8]/50 transition-colors"
                            >
                                <span class="block text-xs font-bold text-[#191919]">Tambah Sub-Ruangan</span>
                                <span class="block text-[11px] text-neutral-500 mt-1">Tambah ruang kelas/lab di dalam gedung, sekaligus inventarisnya.</span>
                            </button>
                        </div>

                        <div x-show="panelEdit === 'inventaris'" x-cloak class="space-y-3 pt-1">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <h4 class="font-bold text-[#191919]">Inventaris di Dalam Ruangan</h4>
                                    <p class="text-[11px] text-neutral-500">Barang tetap otomatis ikut terpinjam bila ruangan dipinjam.</p>
                                </div>
                                <button
                                    type="button"
                                    @click="tambahItemFasilitasEdit()"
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
                                            <input type="text" :name="'fasilitas[' + idx + '][nama]'" x-model="item.nama" required placeholder="Nama barang (mis. PC, Kursi, AC)" class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                                        </div>
                                        <div class="sm:col-span-2">
                                            <input type="number" min="0" :name="'fasilitas[' + idx + '][jumlah]'" x-model="item.jumlah" required placeholder="Jml" class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                                        </div>
                                        <div class="sm:col-span-3">
                                            <select :name="'fasilitas[' + idx + '][kondisi]'" x-model="item.kondisi" class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs text-[#191919]">
                                                <option value="Baik">Baik</option>
                                                <option value="Sebagian Rusak">Sebagian Rusak</option>
                                                <option value="Perlu Perawatan">Perlu Perawatan</option>
                                                <option value="Rusak">Rusak</option>
                                                <option value="Tidak Ada">Tidak Ada</option>
                                            </select>
                                        </div>
                                        <div class="sm:col-span-2 flex justify-end">
                                            <button type="button" @click="hapusItemFasilitasEdit(idx)" class="px-2 py-1 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-[11px] font-semibold">Hapus</button>
                                        </div>
                                        <div class="sm:col-span-12">
                                            <input type="text" :name="'fasilitas[' + idx + '][keterangan]'" x-model="item.keterangan" placeholder="Rincian kondisi / keterangan" class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-[11px] text-neutral-700">
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div
                            x-show="apakahGedung(ruanganTerpilih) && panelEdit === 'pilihan'"
                            x-cloak
                            class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE] text-[11px] text-neutral-600"
                        >
                            Gedung ini memiliki
                            <strong x-text="ruanganTerpilih ? (ruanganTerpilih.anak_count || 0) : 0"></strong>
                            sub-ruangan. Pilih <strong>Tambah Sub-Ruangan</strong> untuk menambah ruang baru beserta inventarisnya.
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

            {{-- MODAL TAMBAH SUB-RUANGAN + INVENTARIS --}}
            <x-modal nama="tambah-sub-ruangan" judul="Tambah Sub-Ruangan" ukuran="lg">
                <form action="{{ route($ruteStore) }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <input type="hidden" name="parent_id" :value="indukSub ? indukSub.id : ''">

                    <div class="p-3 rounded-xl bg-[#F0EDE8]/70 border border-[#C9C5BE] text-[11px] text-neutral-700">
                        Sub-ruangan akan ditambahkan di dalam
                        <strong x-text="indukSub ? indukSub.nama : '-'"></strong>.
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Sub-Ruangan <span class="text-[#BB080B]">*</span></label>
                        <input
                            type="text"
                            name="nama"
                            required
                            placeholder="Contoh: Integrated Lab — Kelas A"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Jenis Ruangan <span class="text-[#BB080B]">*</span></label>
                        <select name="jenis" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                            @foreach($jenisAnakEnum as $jenis)
                                <option value="{{ $jenis->value }}" @selected($jenis->value === 'ruang_kelas')>{{ $jenis->label() }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Keterangan</label>
                        <textarea
                            name="keterangan"
                            rows="2"
                            placeholder="Kapasitas, fungsi ruang, catatan operasional..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        ></textarea>
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <input type="hidden" name="aktif" value="0">
                        <input type="checkbox" id="sub-aktif" name="aktif" value="1" checked class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                        <label for="sub-aktif" class="font-semibold text-[#191919]">Ruangan aktif beroperasi</label>
                    </div>

                    <div class="pt-3 border-t border-[#C9C5BE] space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <h4 class="font-bold text-[#191919]">Inventaris Sub-Ruangan</h4>
                                <p class="text-[11px] text-neutral-500">Tambahkan inventaris sekaligus saat membuat sub-ruangan (opsional).</p>
                            </div>
                            <button
                                type="button"
                                @click="tambahItemFasilitasDraft()"
                                class="px-2.5 py-1.5 rounded-lg bg-[#191919] text-white text-[11px] font-semibold hover:bg-neutral-800 shrink-0"
                            >
                                + Tambah Barang
                            </button>
                        </div>

                        <template x-if="fasilitasDraft.length === 0">
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE] text-[11px] text-neutral-600 text-center">
                                Belum ada inventaris. Klik "+ Tambah Barang" untuk mengisi sekarang, atau lanjutkan tanpa inventaris.
                            </div>
                        </template>

                        <div class="space-y-2 max-h-60 overflow-y-auto pr-1" x-show="fasilitasDraft.length > 0">
                            <template x-for="(item, idx) in fasilitasDraft" :key="idx">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 p-2.5 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/80">
                                    <div class="sm:col-span-5">
                                        <input type="text" :name="'fasilitas[' + idx + '][nama]'" x-model="item.nama" required placeholder="Nama barang" class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <input type="number" min="0" :name="'fasilitas[' + idx + '][jumlah]'" x-model="item.jumlah" required class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <select :name="'fasilitas[' + idx + '][kondisi]'" x-model="item.kondisi" class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs">
                                            <option value="Baik">Baik</option>
                                            <option value="Sebagian Rusak">Sebagian Rusak</option>
                                            <option value="Perlu Perawatan">Perlu Perawatan</option>
                                            <option value="Rusak">Rusak</option>
                                            <option value="Tidak Ada">Tidak Ada</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-2 flex justify-end">
                                        <button type="button" @click="hapusItemFasilitasDraft(idx)" class="px-2 py-1 rounded-lg border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-[11px] font-semibold">Hapus</button>
                                    </div>
                                    <div class="sm:col-span-12">
                                        <input type="text" :name="'fasilitas[' + idx + '][keterangan]'" x-model="item.keterangan" placeholder="Keterangan kondisi (opsional)" class="w-full px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-[11px]">
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tambah-sub-ruangan'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Sub-Ruangan
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <x-modal nama="hapus-ruangan" judul="Hapus Ruangan" ukuran="md">
                <form
                    :action="ruanganTerpilih ? '{{ $urlDasarRuangan }}/' + ruanganTerpilih.id : '#'"
                    method="POST"
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('DELETE')

                    <template x-if="ruanganTerpilih && (ruanganTerpilih.anak_count > 0 || ruanganTerpilih.inventaris_count > 0)">
                        <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-2">
                            <span class="font-bold block text-sm">Penghapusan Diblokir!</span>
                            <p class="leading-relaxed" x-show="ruanganTerpilih.anak_count > 0">
                                Gedung <strong x-text="ruanganTerpilih.nama"></strong> masih memiliki
                                <strong x-text="ruanganTerpilih.anak_count"></strong> ruang di dalamnya.
                            </p>
                            <p class="leading-relaxed" x-show="ruanganTerpilih.inventaris_count > 0">
                                Ruangan masih menampung <strong x-text="ruanganTerpilih.inventaris_count"></strong> barang inventaris lepas.
                            </p>
                        </div>
                    </template>

                    <template x-if="ruanganTerpilih && ruanganTerpilih.anak_count == 0 && ruanganTerpilih.inventaris_count == 0">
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
                        <template x-if="ruanganTerpilih && ruanganTerpilih.anak_count == 0 && ruanganTerpilih.inventaris_count == 0">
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
