<x-layouts.app>
    <x-slot:title>Peminjaman Inventaris & Alat - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Peminjaman Inventaris']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-8" x-data="{
        keranjang: [],
        kategoriPeminjam: 'pribadi',
        adaSelfie: false,
        tanggalPinjam: '{{ old('tanggal_pinjam', now('Asia/Makassar')->toDateString()) }}',
        rencanaKembali: '{{ old('rencana_kembali', now('Asia/Makassar')->toDateString()) }}',
        fpPinjam: null,
        fpKembali: null,

        tambahHariIso(iso, jumlahHari) {
            const bagian = String(iso || '').split('-').map(Number);
            if (bagian.length !== 3 || bagian.some(Number.isNaN)) return null;
            const d = new Date(Date.UTC(bagian[0], bagian[1] - 1, bagian[2] + jumlahHari));
            return d.toISOString().slice(0, 10);
        },

        initTanggalPinjam(el) {
            if (!window.initTanggalIndonesia) return;
            this.fpPinjam = window.initTanggalIndonesia(el, {
                minDate: 'today',
                defaultDate: this.tanggalPinjam,
                onChange: (_selectedDates, dateStr) => {
                    if (!dateStr) return;
                    this.tanggalPinjam = dateStr;
                    const maks = this.tambahHariIso(dateStr, 7);
                    if (this.fpKembali) {
                        this.fpKembali.set('minDate', dateStr);
                        if (maks) {
                            this.fpKembali.set('maxDate', maks);
                        }
                        if (!this.rencanaKembali || this.rencanaKembali < dateStr || (maks && this.rencanaKembali > maks)) {
                            this.rencanaKembali = dateStr;
                            this.fpKembali.setDate(dateStr, false);
                        }
                    } else if (!this.rencanaKembali || this.rencanaKembali < dateStr) {
                        this.rencanaKembali = dateStr;
                    }
                },
            });
        },

        initRencanaKembali(el) {
            if (!window.initTanggalIndonesia) return;
            const maksAwal = this.tambahHariIso(this.tanggalPinjam, 7);
            this.fpKembali = window.initTanggalIndonesia(el, {
                minDate: this.tanggalPinjam || 'today',
                maxDate: maksAwal || null,
                defaultDate: this.rencanaKembali || this.tanggalPinjam,
                onChange: (_selectedDates, dateStr) => {
                    if (dateStr) {
                        this.rencanaKembali = dateStr;
                    }
                },
            });
        },

        tambahKeKeranjang(item) {
            const index = this.keranjang.findIndex(k => k.id === item.id);
            if (index !== -1) {
                if (this.keranjang[index].jumlah < item.tersedia) {
                    this.keranjang[index].jumlah++;
                }
            } else {
                if (item.tersedia > 0) {
                    this.keranjang.push({
                        id: item.id,
                        nama: item.nama,
                        kode: item.kode,
                        jumlah: 1,
                        tersedia: item.tersedia
                    });
                }
            }
        },

        ubahJumlah(id, delta) {
            const index = this.keranjang.findIndex(k => k.id === id);
            if (index !== -1) {
                const target = this.keranjang[index].jumlah + delta;
                if (target <= 0) {
                    this.keranjang.splice(index, 1);
                } else if (target <= this.keranjang[index].tersedia) {
                    this.keranjang[index].jumlah = target;
                }
            }
        },

        hapusDariKeranjang(id) {
            this.keranjang = this.keranjang.filter(k => k.id !== id);
        },

        get totalBarang() {
            return this.keranjang.reduce((sum, item) => sum + item.jumlah, 0);
        }
    }">
        <!-- Header Halaman -->
        <div class="border-b border-[#C9C5BE] pb-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Sarana &amp; Prasarana Fakultas</span>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1">Peminjaman Inventaris &amp; Alat</h1>
            </div>
            <a 
                href="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan' : 'dasbor.dosen.peminjaman-ruangan') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#E8E5DF] transition-all self-start md:self-auto"
            >
                <svg class="w-4 h-4 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                <span>Reservasi Ruangan &rarr;</span>
            </a>
        </div>

        @if(session('status'))
            <x-alert tipe="sukses" :pesan="session('status')" />
        @endif

        @if($errors->any())
            <x-alert tipe="bahaya" judul="Terdapat kendala pada pengajuan:">
                <ul class="list-disc pl-5 space-y-1 text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <!-- DUA BAGIAN: KATALOG BARANG (KIRI) & KERANJANG / FORMULIR (KANAN) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Kolom Kiri: Filter & Kartu Katalog Inventaris (7 Kolom) -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Filter & Pencarian -->
                <div class="bg-white rounded-3xl border border-[#C9C5BE] p-5 shadow-xs space-y-4">
                    <form method="GET" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-inventaris' : 'dasbor.dosen.peminjaman-inventaris') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <input 
                                type="text" 
                                name="q" 
                                value="{{ request('q') }}" 
                                placeholder="Cari nama atau kode alat..." 
                                class="w-full rounded-xl border border-[#C9C5BE] bg-white px-3.5 py-2 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            >
                        </div>
                        <div>
                            <select name="kategori_id" onchange="this.form.submit()" class="w-full rounded-xl border border-[#C9C5BE] bg-white px-3.5 py-2 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                                <option value="">Semua Kategori</option>
                                @foreach($kategoriList as $kat)
                                    <option value="{{ $kat->id }}" {{ request('kategori_id') == $kat->id ? 'selected' : '' }}>{{ $kat->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </form>
                </div>

                <!-- Grid Kartu Inventaris -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @forelse($daftarInventaris as $item)
                        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-4 shadow-xs flex flex-col justify-between hover:border-[#BB080B] transition-all">
                            <div class="space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-[#E8E5DF] text-[#191919]">
                                        {{ $item->kode }}
                                    </span>
                                    @if($item->tersedia > 0)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">
                                            Stok: {{ $item->tersedia }}/{{ $item->total }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]">
                                            Stok Habis
                                        </span>
                                    @endif
                                </div>

                                <div>
                                    <h3 class="text-xs font-bold text-[#191919] leading-snug">
                                        {{ $item->nama }}
                                    </h3>
                                    <p class="text-[11px] text-neutral-500 mt-0.5">
                                        {{ $item->kategori?->nama ?? 'Umum' }} &bull; Inventaris Fakultas
                                    </p>
                                </div>
                            </div>

                            <div class="pt-3 mt-3 border-t border-[#C9C5BE]/60 space-y-2">
                                <x-lihat-foto-inventaris :inventaris="$item" lebar-penuh />
                                @if($item->kelengkapan->isNotEmpty())
                                    <button
                                        type="button"
                                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-kelengkapan-{{ $item->id }}'))"
                                        class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-all"
                                    >
                                        <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                        <span>Lihat Kelengkapan ({{ $item->kelengkapan->count() }})</span>
                                    </button>
                                @else
                                    <p class="text-[11px] text-neutral-400 text-center">Tanpa kelengkapan tambahan</p>
                                @endif
                                <button 
                                    type="button" 
                                    @click="tambahKeKeranjang({ id: {{ $item->id }}, nama: '{{ addslashes($item->nama) }}', kode: '{{ $item->kode }}', tersedia: {{ $item->tersedia }} })"
                                    :disabled="{{ $item->tersedia <= 0 ? 'true' : 'false' }}"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-all disabled:opacity-40 disabled:cursor-not-allowed"
                                >
                                    <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                                    <span>{{ $item->tersedia > 0 ? 'Tambah ke Keranjang' : 'Stok Kosong' }}</span>
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-2 text-center py-10 bg-white rounded-2xl border border-[#C9C5BE] text-neutral-500 text-xs">
                            Tidak ada barang inventaris yang sesuai dengan filter pencarian.
                        </div>
                    @endforelse
                </div>

                @if($daftarInventaris->hasPages())
                    <div class="pt-1">
                        {{ $daftarInventaris->links() }}
                    </div>
                @endif

                @foreach($daftarInventaris as $item)
                    @if($item->kelengkapan->isNotEmpty())
                        <x-modal-kelengkapan :nama="'kelengkapan-'.$item->id" :judul="'Kelengkapan: '.$item->nama" :items="$item->kelengkapan" />
                    @endif
                @endforeach
            </div>

            <!-- Kolom Kanan: Keranjang Pinjam & Formulir (5 Kolom) — sticky agar sejajar katalog -->
            <div class="lg:col-span-5 space-y-6 lg:sticky lg:top-24 lg:self-start">
                <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-6 max-h-[calc(100vh-7rem)] overflow-y-auto">
                    <div class="border-b border-[#C9C5BE] pb-4 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-[#191919] flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                <span>Keranjang Peminjaman</span>
                            </h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-[#F0EDE8] text-[#191919]" x-text="totalBarang + ' Unit'"></span>
                    </div>

                    <!-- Daftar Item dalam Keranjang -->
                    <template x-if="keranjang.length === 0">
                        <div class="text-center py-6 text-neutral-400 text-xs space-y-1">
                            <p>Keranjang masih kosong.</p>
                            <p class="text-[11px] text-neutral-500">Pilih barang dari katalog di samping kiri untuk mulai meminjam.</p>
                        </div>
                    </template>

                    <template x-if="keranjang.length > 0">
                        <div class="space-y-2.5 max-h-60 overflow-y-auto pr-1">
                            <template x-for="(item, idx) in keranjang" :key="item.id">
                                <div class="p-3 rounded-xl border border-[#C9C5BE]/70 bg-[#F0EDE8]/30 flex items-center justify-between gap-3 text-xs">
                                    <div class="flex-1 truncate">
                                        <p class="font-bold text-[#191919] truncate" x-text="item.nama"></p>
                                        <span class="text-[10px] text-neutral-500 font-mono" x-text="item.kode + ' (Maks: ' + item.tersedia + ')'"></span>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button type="button" @click="ubahJumlah(item.id, -1)" class="w-6 h-6 rounded-lg bg-white border border-[#C9C5BE] flex items-center justify-center font-bold text-xs hover:bg-[#E8E5DF]">&minus;</button>
                                        <span class="w-6 text-center font-bold" x-text="item.jumlah"></span>
                                        <button type="button" @click="ubahJumlah(item.id, 1)" :disabled="item.jumlah >= item.tersedia" class="w-6 h-6 rounded-lg bg-white border border-[#C9C5BE] flex items-center justify-center font-bold text-xs hover:bg-[#E8E5DF] disabled:opacity-40">&plus;</button>
                                        <button type="button" @click="hapusDariKeranjang(item.id)" class="text-[#BB080B] hover:text-red-700 ml-1" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    <!-- Formulir Pengajuan -->
                    <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-inventaris.store' : 'dasbor.dosen.peminjaman-inventaris.store') }}" enctype="multipart/form-data" class="space-y-4 pt-4 border-t border-[#C9C5BE]">
                        @csrf

                        <!-- Hidden Inputs untuk Item Keranjang -->
                        <template x-for="(item, idx) in keranjang" :key="item.id">
                            <div>
                                <input type="hidden" :name="'items[' + idx + '][inventaris_id]'" :value="item.id">
                                <input type="hidden" :name="'items[' + idx + '][jumlah]'" :value="item.jumlah">
                            </div>
                        </template>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold text-carbon uppercase mb-1">Tgl Pinjam <span class="text-milano">*</span></label>
                                <input type="text" name="tanggal_pinjam" :value="tanggalPinjam" x-init="initTanggalPinjam($el)" required class="w-full rounded-xl border border-slate-warm bg-surface px-3 py-2 text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-carbon uppercase mb-1">Rencana Kembali <span class="text-milano">*</span></label>
                                <input type="text" name="rencana_kembali" :value="rencanaKembali" x-init="initRencanaKembali($el)" required class="w-full rounded-xl border border-slate-warm bg-surface px-3 py-2 text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano">
                                <p class="mt-1 text-[11px] text-carbon-muted">Bisa dikembalikan di hari yang sama hingga maks. 7 hari.</p>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-[#191919] uppercase mb-1">Keperluan Peminjaman <span class="text-[#BB080B]">*</span></label>
                            <textarea name="keperluan" rows="2" required placeholder="Tuliskan tujuan pemakaian alat inventaris..." class="w-full rounded-xl border border-[#C9C5BE] p-3 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"></textarea>
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-[#191919] uppercase mb-1">Kategori Peminjam <span class="text-[#BB080B]">*</span></label>
                            <div class="flex items-center gap-4 pt-0.5">
                                <label class="inline-flex items-center gap-1.5 text-xs text-[#191919] cursor-pointer">
                                    <input type="radio" name="kategori" value="pribadi" x-model="kategoriPeminjam" class="text-[#BB080B] focus:ring-[#BB080B]">
                                    <span>Pribadi</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 text-xs text-[#191919] cursor-pointer">
                                    <input type="radio" name="kategori" value="ormawa" x-model="kategoriPeminjam" class="text-[#BB080B] focus:ring-[#BB080B]">
                                    <span>Ormawa</span>
                                </label>
                            </div>
                        </div>

                        <div x-show="kategoriPeminjam === 'ormawa'" class="space-y-3 p-3.5 rounded-2xl bg-[#F0EDE8] border border-[#C9C5BE]">
                            <div>
                                <label class="block text-[11px] font-bold text-[#191919] uppercase mb-1">Organisasi Mahasiswa (Ormawa) <span class="text-[#BB080B]">*</span></label>
                                <select name="ormawa_id" class="w-full rounded-xl border border-[#C9C5BE] bg-white px-3 py-2 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                                    <option value="">-- Pilih Ormawa terverifikasi --</option>
                                    @foreach(\App\Models\Ormawa::opsiTerverifikasi() as $ormawaId => $ormawaNama)
                                        <option value="{{ $ormawaId }}" @selected((string) old('ormawa_id') === (string) $ormawaId)>{{ $ormawaNama }}</option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-[11px] text-neutral-500">Surat pengantar kegiatan tetap wajib diunggah.</p>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-[#191919] uppercase mb-1">Surat Pengantar (PDF maks 2 MB) <span class="text-[#BB080B]">*</span></label>
                                <input type="file" name="surat_pengantar" accept="application/pdf" class="w-full text-xs text-neutral-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-semibold file:bg-[#BB080B] file:text-white">
                            </div>
                        </div>

                        <div x-show="kategoriPeminjam === 'pribadi'">
                            <label class="block text-[11px] font-bold text-[#191919] uppercase mb-1">Surat Pengantar (Opsional, PDF maks 2 MB)</label>
                            <input type="file" name="surat_pengantar" accept="application/pdf" class="w-full text-xs text-neutral-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-semibold file:bg-[#E8E5DF] file:text-[#191919]">
                        </div>

                        <div class="p-3.5 rounded-2xl border border-[#C9C5BE] bg-[#F0EDE8]/40 space-y-2" @selfie-berubah="adaSelfie = $event.detail">
                            <label class="block text-[11px] font-bold text-[#191919] uppercase">Swafoto Pemohon <span class="text-[#BB080B]">*</span></label>
                            <x-kamera-swafoto
                                tanpa-form
                                wajib
                                petunjuk="Ambil swafoto wajah Anda."
                            />
                        </div>

                        <button 
                            type="submit" 
                            :disabled="keranjang.length === 0 || !adaSelfie"
                            class="w-full py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#990609] transition-all disabled:opacity-50 disabled:cursor-not-allowed shadow-xs"
                        >
                            Ajukan Peminjaman Inventaris
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- TABEL RIWAYAT PEMINJAMAN INVENTARIS PEMOHON -->
        <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 lg:p-8 shadow-xs space-y-6">
            <div class="border-b border-[#C9C5BE] pb-4 flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold text-[#191919]">Riwayat Peminjaman Inventaris Anda</h2>
                    <p class="text-xs text-neutral-500">Daftar peminjaman alat sarana dan prasarana yang pernah diajukan.</p>
                </div>
            </div>

            @if($riwayat->isEmpty())
                <div class="text-center py-12 text-neutral-500 space-y-2">
                    <svg class="w-12 h-12 mx-auto text-neutral-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <p class="text-sm font-semibold text-[#191919]">Belum Ada Riwayat Peminjaman Inventaris</p>
                    <p class="text-xs text-neutral-500">Pilih barang inventaris dari katalog di atas untuk membuat pengajuan baru.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-[#191919]">
                        <thead class="bg-[#F0EDE8] border-b border-[#C9C5BE] uppercase font-bold text-[11px] text-neutral-600">
                            <tr>
                                <th class="p-3.5">Nomor Tiket</th>
                                <th class="p-3.5">Daftar Barang</th>
                                <th class="p-3.5">Periode Pinjam</th>
                                <th class="p-3.5">Keperluan</th>
                                <th class="p-3.5 text-center">Status</th>
                                <th class="p-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#C9C5BE]/60">
                            @foreach($riwayat as $p)
                                <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                                    <td class="p-3.5 font-mono font-bold text-[#BB080B]">
                                        {{ $p->nomor_peminjaman }}
                                    </td>
                                    <td class="p-3.5">
                                        <div class="space-y-0.5">
                                            @foreach($p->details as $d)
                                                <div class="font-medium text-[#191919]">
                                                    {{ $d->inventaris?->nama ?? 'Barang' }} <span class="text-neutral-500 font-mono font-bold">({{ $d->jumlah_pinjam }} unit)</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="p-3.5">
                                        <div class="font-medium">{{ $p->tanggal_pinjam ? $p->tanggal_pinjam->format('d/m/Y') : '-' }} s.d. {{ $p->rencana_kembali ? $p->rencana_kembali->format('d/m/Y') : '-' }}</div>
                                    </td>
                                    <td class="p-3.5 max-w-xs truncate" title="{{ $p->keperluan }}">
                                        {{ Str::limit($p->keperluan, 40) }}
                                        @if($p->nama_organisasi)
                                            <span class="block text-[10px] text-neutral-500 font-medium">Ormawa: {{ $p->nama_organisasi }}</span>
                                        @endif
                                    </td>
                                    <td class="p-3.5 text-center">
                                        <x-badge :status="$p->status?->value ?? (string)$p->status" :label="$p->status?->label() ?? ucfirst((string)$p->status)" :varian="$p->status?->varianBadge() ?? 'netral'" ukuran="sm" />
                                    </td>
                                    <td class="p-3.5 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <a 
                                                href="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-inventaris.show' : 'dasbor.dosen.peminjaman-inventaris.show', $p->id) }}"
                                                class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-white text-xs font-semibold hover:bg-[#E8E5DF] transition-all"
                                            >
                                                Detail
                                            </a>

                                            <!-- Tombol Unduh Disposisi (bila ada dokumen & sah) -->
                                            @if($p->dokumen_id && $p->dokumen && $p->dokumen->isSah())
                                                <a 
                                                    href="{{ route('dokumen.unduh', $p->dokumen_id) }}" 
                                                    class="px-2.5 py-1 rounded-lg bg-[#1E6B37] text-white text-xs font-semibold hover:bg-[#155227] transition-all inline-flex items-center gap-1"
                                                    title="Unduh Lembar Disposisi PDF Resmi"
                                                >
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                                    <span>Disposisi</span>
                                                </a>
                                            @endif

                                            @can('batalkan', $p)
                                                <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-inventaris.batalkan' : 'dasbor.dosen.peminjaman-inventaris.batalkan', $p->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan peminjaman inventaris {{ $p->nomor_peminjaman }}?');" class="inline">
                                                    @csrf
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg border border-[#F8B4B4] bg-[#FDE8E8] text-[#BB080B] text-xs font-semibold hover:bg-[#BB080B] hover:text-white transition-all">
                                                        Batalkan
                                                    </button>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="pt-4 border-t border-[#C9C5BE]/60">
                    {{ $riwayat->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
