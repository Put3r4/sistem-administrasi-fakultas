<x-layouts.app>
    <x-slot:title>Master Data Program Studi - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Master Data', 'url' => route('dasbor.super-admin.master-data')],
            ['label' => 'Program Studi']
        ]
    </x-slot:breadcrumbs>

    @php
        $bisaKelola = auth()->user()?->can('kelola-master-data') ?? false;
    @endphp

    <div 
        class="space-y-6"
        x-data="{
            prodiTerpilih: null,
            bukaModalEdit(p) {
                this.prodiTerpilih = JSON.parse(JSON.stringify(p));
                window.dispatchEvent(new CustomEvent('buka-modal-edit-prodi'));
            },
            bukaModalHapus(p) {
                this.prodiTerpilih = p;
                window.dispatchEvent(new CustomEvent('buka-modal-hapus-prodi'));
            }
        }"
    >
        <!-- Judul & Tombol Tambah -->
        <x-judul-halaman 
            judul="Master Data Program Studi" 
            deskripsi="Konfigurasi 4 program studi di lingkungan Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa."
        >
            <x-slot:aksi>
                @if($bisaKelola)
                    <button 
                        type="button" 
                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-tambah-prodi'))"
                        class="px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Tambah Program Studi</span>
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

        <!-- Tabel Daftar Program Studi -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Daftar Program Studi ({{ $prodiList->count() }})</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Struktur program studi resmi FRS UTS sebagai rujukan civitas dan jabatan struktural.</p>
                </div>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Kode</th>
                        <th class="px-4 py-3 text-left">Nama Program Studi</th>
                        <th class="px-4 py-3 text-left">Mahasiswa</th>
                        <th class="px-4 py-3 text-left">Dosen</th>
                        <th class="px-4 py-3 text-left">Riwayat Jabatan</th>
                        @if($bisaKelola)
                            <th class="px-4 py-3 text-right">Aksi</th>
                        @endif
                    </tr>
                </x-slot:header>

                @forelse($prodiList as $prodi)
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                        <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#191919] whitespace-nowrap">
                            {{ $prodi->kode }}
                        </td>
                        <td class="px-4 py-3.5 font-bold text-xs text-[#191919]">
                            {{ $prodi->nama }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono tabular-nums text-neutral-700">
                            {{ $prodi->mahasiswa_count }} orang
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono tabular-nums text-neutral-700">
                            {{ $prodi->dosen_count }} orang
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs font-mono tabular-nums text-neutral-700">
                            {{ $prodi->jabatan_dosen_count }} entri
                        </td>
                        @if($bisaKelola)
                            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                <button 
                                    type="button" 
                                    @click="bukaModalEdit({{ json_encode($prodi) }})"
                                    class="px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                                >
                                    Ubah
                                </button>
                                <button 
                                    type="button" 
                                    @click="bukaModalHapus({{ json_encode($prodi) }})"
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
                            Belum ada master data program studi yang terdaftar.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>
        </div>

        @if($bisaKelola)
            <!-- MODAL TAMBAH PRODI -->
            <x-modal nama="tambah-prodi" judul="Tambah Program Studi Baru" ukuran="md">
                <form action="{{ route('dasbor.super-admin.master-data.prodi.store') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Kode Program Studi <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="kode" 
                            required 
                            placeholder="Contoh: IF, TE, TM..." 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono uppercase text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Program Studi <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="nama" 
                            required 
                            placeholder="Contoh: Informatika" 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tambah-prodi'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Program Studi
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL UBAH PRODI -->
            <x-modal nama="edit-prodi" judul="Ubah Data Program Studi" ukuran="md">
                <form 
                    :action="prodiTerpilih ? '{{ url('/dasbor/super-admin/master-data/prodi') }}/' + prodiTerpilih.id : '#'" 
                    method="POST" 
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('PUT')

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Kode Program Studi <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="kode" 
                            x-model="prodiTerpilih ? prodiTerpilih.kode : ''" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white font-mono uppercase text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Nama Program Studi <span class="text-[#BB080B]">*</span></label>
                        <input 
                            type="text" 
                            name="nama" 
                            x-model="prodiTerpilih ? prodiTerpilih.nama : ''" 
                            required 
                            class="w-full px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-edit-prodi'))">
                            Batal
                        </x-tombol>
                        <x-tombol type="submit" varian="utama" ukuran="sm">
                            Simpan Perubahan
                        </x-tombol>
                    </div>
                </form>
            </x-modal>

            <!-- MODAL HAPUS PRODI -->
            <x-modal nama="hapus-prodi" judul="Hapus Program Studi" ukuran="md">
                <form 
                    :action="prodiTerpilih ? '{{ url('/dasbor/super-admin/master-data/prodi') }}/' + prodiTerpilih.id : '#'" 
                    method="POST" 
                    class="space-y-4 text-xs"
                >
                    @csrf
                    @method('DELETE')

                    <!-- Jika masih terhubung dengan data aktif -->
                    <template x-if="prodiTerpilih && (prodiTerpilih.mahasiswa_count > 0 || prodiTerpilih.dosen_count > 0 || prodiTerpilih.jabatan_dosen_count > 0)">
                        <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-2">
                            <span class="font-bold block text-sm">Penghapusan Diblokir!</span>
                            <p class="leading-relaxed">
                                Program Studi <strong x-text="prodiTerpilih.nama"></strong> tidak dapat dihapus karena masih terhubung dengan data aktif:
                            </p>
                            <ul class="list-disc pl-4 space-y-0.5 text-[11px] text-neutral-700">
                                <li x-text="prodiTerpilih.mahasiswa_count + ' data profil mahasiswa'"></li>
                                <li x-text="prodiTerpilih.dosen_count + ' data profil dosen'"></li>
                                <li x-text="prodiTerpilih.jabatan_dosen_count + ' riwayat penetapan jabatan'"></li>
                            </ul>
                        </div>
                    </template>

                    <!-- Jika bersih tanpa relasi -->
                    <template x-if="prodiTerpilih && prodiTerpilih.mahasiswa_count == 0 && prodiTerpilih.dosen_count == 0 && prodiTerpilih.jabatan_dosen_count == 0">
                        <div class="p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-[#BB080B] space-y-1">
                            <span class="font-bold block">Konfirmasi Hapus Program Studi:</span>
                            <p class="leading-relaxed">
                                Apakah Anda yakin ingin menghapus program studi <strong x-text="prodiTerpilih.nama"></strong>?
                            </p>
                        </div>
                    </template>

                    <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                        <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-hapus-prodi'))">
                            Tutup
                        </x-tombol>
                        <template x-if="prodiTerpilih && prodiTerpilih.mahasiswa_count == 0 && prodiTerpilih.dosen_count == 0 && prodiTerpilih.jabatan_dosen_count == 0">
                            <x-tombol type="submit" varian="bahaya" ukuran="sm">
                                Ya, Hapus Program Studi
                            </x-tombol>
                        </template>
                    </div>
                </form>
            </x-modal>
        @endif
    </div>
</x-layouts.app>
