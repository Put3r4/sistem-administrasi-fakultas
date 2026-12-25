@php
    $bisaKelola = auth()->user()?->can('kelola-inventaris') ?? false;
    $bisaKelolaKelengkapan = auth()->user()?->can('kelola-kelengkapan-inventaris') ?? false;
    $bolehAksesQr = auth()->user()?->punyaPeran([
        \App\Enums\PeranKode::SuperAdmin,
        \App\Enums\PeranKode::AdminFakultas,
        \App\Enums\PeranKode::Dekan,
        \App\Enums\PeranKode::WakilDekan,
    ]) ?? false;
    $viaAdminFakultas = request()->routeIs('dasbor.admin-fakultas.inventaris*');
    $ruteIndex = $viaAdminFakultas ? 'dasbor.admin-fakultas.inventaris' : 'dasbor.super-admin.master-data.inventaris';
    $ruteStore = $viaAdminFakultas ? 'dasbor.admin-fakultas.inventaris.store' : 'dasbor.super-admin.master-data.inventaris.store';
    $urlDasarInventaris = $viaAdminFakultas
        ? url('/dasbor/admin-fakultas/inventaris')
        : url('/dasbor/super-admin/master-data/inventaris');
    $invBukaKelengkapan = session('buka_kelengkapan')
        ? $inventarisList->firstWhere('id', session('buka_kelengkapan'))
        : null;
    $invBukaQr = $invBukaQr ?? null;
@endphp
<x-layouts.app>
    <x-slot:title>Master Data Inventaris Barang - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Inventaris Barang']
        ]
    </x-slot:breadcrumbs>

    <div 
        class="space-y-6"
        @if($invBukaKelengkapan)
            x-init="$nextTick(() => bukaKelengkapan({{ json_encode($invBukaKelengkapan) }}))"
        @elseif($invBukaQr)
            x-init="$nextTick(() => bukaModalQr({{ json_encode($invBukaQr) }}))"
        @endif
        x-data="{
            invTerpilih: null,
            totalBaruInline: 0,
            bukaKelengkapan(inv) {
                if (!inv) return;
                this.invTerpilih = JSON.parse(JSON.stringify(inv));
                window.dispatchEvent(new CustomEvent('buka-modal-kelengkapan-inventaris'));
            },
            urlKelengkapan(k) {
                const dasar = '{{ $urlDasarInventaris }}/' + this.invTerpilih.id + '/kelengkapan';
                return k ? dasar + '/' + k.id : dasar;
            },
            urlQr(inv, unduh = false) {
                if (!inv) return '#';
                const dasar = '{{ $urlDasarInventaris }}/' + inv.id + '/qr';
                return unduh ? dasar + '?unduh=1' : dasar;
            },
            urlPublik(inv) {
                if (!inv || !inv.token_qr) return '#';
                return '{{ url('/inventaris') }}/' + inv.token_qr;
            },
            bukaModalQr(inv) {
                if (!inv) return;
                this.invTerpilih = JSON.parse(JSON.stringify(inv));
                window.dispatchEvent(new CustomEvent('buka-modal-qr-inventaris'));
            },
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
            <form method="GET" action="{{ route($ruteIndex) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 text-xs">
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
                            href="{{ route($ruteIndex) }}" 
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
                        <th class="px-4 py-3 text-left">Kelengkapan</th>
                        <th class="px-4 py-3 text-left">QR</th>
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
                        <td class="px-4 py-3.5 text-xs text-[#191919]">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="font-bold truncate">{{ $inv->nama }}</span>
                                <x-lihat-foto-inventaris :inventaris="$inv" label="Lihat" class="shrink-0" />
                            </div>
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
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                            <button
                                type="button"
                                @click="bukaKelengkapan({{ json_encode($inv) }})"
                                class="px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                            >
                                {{ $bisaKelolaKelengkapan ? 'Kelola' : 'Lihat' }} ({{ $inv->kelengkapan->count() }})
                            </button>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                            @if($bolehAksesQr)
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="bukaModalQr({{ json_encode($inv) }})"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-warm bg-surface hover:bg-chalk text-xs font-semibold text-carbon transition-colors"
                                        title="Lihat pratinjau QR inventaris"
                                    >
                                        Lihat QR
                                    </button>
                                    <a
                                        href="{{ $urlDasarInventaris.'/'.$inv->id.'/qr?unduh=1' }}"
                                        class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-milano hover:bg-milano-hover text-surface text-xs font-semibold transition-colors"
                                        title="Unduh gambar PNG QR inventaris"
                                    >
                                        Unduh QR
                                    </a>
                                </div>
                            @else
                                <span class="text-carbon-muted">—</span>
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
                        <td colspan="{{ $bisaKelola ? 11 : 10 }}" class="px-4 py-8 text-center text-xs text-neutral-500">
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
                <form action="{{ route($ruteStore) }}" method="POST" enctype="multipart/form-data" class="space-y-4 text-xs">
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

                    <div class="p-3 rounded-xl bg-[#F0EDE8] border border-[#C9C5BE] space-y-0.5">
                        <p class="font-semibold text-[#191919]">Kode Barang</p>
                        <p class="text-[11px] text-neutral-600 leading-relaxed">Dibuat otomatis oleh sistem setelah disimpan, lalu ditampilkan di daftar inventaris.</p>
                    </div>

                    <div class="space-y-1">
                        <label class="block font-semibold text-[#191919]">Foto Barang (Opsional)</label>
                        <input 
                            type="file" 
                            name="foto" 
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            class="w-full text-xs text-neutral-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-semibold file:bg-[#BB080B] file:text-white"
                        >
                        <p class="text-[11px] text-neutral-500">JPG, JPEG, atau PNG. Maksimal 2 MB.</p>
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
                    :action="invTerpilih ? '{{ $urlDasarInventaris }}/' + invTerpilih.id : '#'" 
                    method="POST" 
                    enctype="multipart/form-data"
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
                        <label class="block font-semibold text-[#191919]">Kode Barang</label>
                        <p class="px-3.5 py-2.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] font-mono text-xs text-[#191919]" x-text="invTerpilih ? invTerpilih.kode : '-'"></p>
                        <p class="text-[11px] text-neutral-500">Kode dibuat otomatis dan tidak dapat diubah.</p>
                    </div>

                    <div class="space-y-2" x-data="{ bukaFoto: false, gagalFoto: false }">
                        <label class="block font-semibold text-[#191919]">Foto Barang (Opsional)</label>
                        <template x-if="invTerpilih && invTerpilih.foto_url">
                            <div class="flex flex-wrap items-center gap-3">
                                <button
                                    type="button"
                                    @click="bukaFoto = true; gagalFoto = false"
                                    class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                                >
                                    <svg class="w-3.5 h-3.5 text-[#BB080B] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                    <span>Lihat foto saat ini</span>
                                </button>
                                <label class="inline-flex items-center gap-2 text-[11px] text-neutral-600">
                                    <input type="checkbox" name="hapus_foto" value="1" class="rounded border-[#C9C5BE] text-[#BB080B] focus:ring-[#BB080B]">
                                    <span>Hapus foto saat ini</span>
                                </label>
                            </div>
                        </template>
                        <template x-if="!invTerpilih || !invTerpilih.foto_url">
                            <p class="text-[11px] text-neutral-400">Belum ada foto</p>
                        </template>
                        <input 
                            type="file" 
                            name="foto" 
                            accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                            class="w-full text-xs text-neutral-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-[11px] file:font-semibold file:bg-[#BB080B] file:text-white"
                        >
                        <p class="text-[11px] text-neutral-500">JPG, JPEG, atau PNG. Maksimal 2 MB. Unggah file baru untuk mengganti foto.</p>

                        <div
                            x-show="bukaFoto && invTerpilih && invTerpilih.foto_url"
                            x-cloak
                            class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/50"
                            @keydown.escape.window="bukaFoto = false"
                        >
                            <div class="bg-white rounded-3xl max-w-2xl w-full p-5 border border-[#E5E0D8] shadow-xl space-y-4" @click.stop>
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="text-sm font-bold text-[#191919] truncate" x-text="invTerpilih ? invTerpilih.nama : 'Foto Inventaris'"></h3>
                                    <button type="button" @click="bukaFoto = false" class="min-h-[36px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8] transition-colors shrink-0">Tutup</button>
                                </div>
                                <div class="rounded-2xl border border-[#C9C5BE] bg-[#F0EDE8] overflow-hidden flex items-center justify-center min-h-[200px]">
                                    <template x-if="!gagalFoto && invTerpilih && invTerpilih.foto_url">
                                        <img :src="invTerpilih.foto_url" :alt="invTerpilih.nama" class="max-h-[70vh] w-auto max-w-full object-contain" x-on:error="gagalFoto = true">
                                    </template>
                                    <template x-if="gagalFoto">
                                        <p class="text-xs text-neutral-500 py-10 px-4 text-center">Foto tidak dapat dimuat.</p>
                                    </template>
                                </div>
                            </div>
                        </div>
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
                    :action="invTerpilih ? '{{ $urlDasarInventaris }}/' + invTerpilih.id + '/jumlah' : '#'" 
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
                    :action="invTerpilih ? '{{ $urlDasarInventaris }}/' + invTerpilih.id : '#'" 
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

        <!-- MODAL KELENGKAPAN BARANG -->
        <x-modal nama="kelengkapan-inventaris" judul="Kelengkapan Barang" ukuran="lg">
            <div class="space-y-4 text-xs" x-show="invTerpilih">
                <div class="p-3 rounded-xl bg-[#F0EDE8] border border-[#C9C5BE] space-y-1">
                    <p class="font-bold text-[#191919]" x-text="invTerpilih ? invTerpilih.nama + ' (' + invTerpilih.kode + ')' : ''"></p>
                    <p class="text-neutral-600 text-[11px] leading-relaxed">
                        Barang-barang ini otomatis ikut dipinjam bersama barang induk. Kelengkapan tidak memiliki stok sendiri dan tidak mengubah jumlah tersedia.
                    </p>
                </div>

                <template x-if="invTerpilih && (invTerpilih.kelengkapan ?? []).length === 0">
                    <p class="p-3 rounded-xl border border-dashed border-[#C9C5BE] text-neutral-500 text-center">
                        Belum ada kelengkapan yang terdaftar untuk barang ini.
                    </p>
                </template>

                @if($bisaKelolaKelengkapan)
                    <div class="space-y-2">
                        <template x-for="k in (invTerpilih ? (invTerpilih.kelengkapan ?? []) : [])" :key="k.id">
                            <div class="flex flex-wrap items-end gap-2 p-2.5 rounded-xl border border-[#C9C5BE] bg-white">
                                <form :action="urlKelengkapan(k)" method="POST" class="flex flex-1 flex-wrap items-end gap-2 min-w-0">
                                    @csrf
                                    @method('PUT')
                                    <div class="flex-1 min-w-[8rem] space-y-0.5">
                                        <label class="block text-[11px] font-semibold text-neutral-600">Nama</label>
                                        <input type="text" name="nama" :value="k.nama" required maxlength="150" class="w-full px-2.5 py-2 rounded-lg border border-[#C9C5BE] text-xs focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                                    </div>
                                    <div class="w-32 space-y-0.5">
                                        <label class="block text-[11px] font-semibold text-neutral-600">Kode</label>
                                        <p class="px-2.5 py-2 rounded-lg border border-[#C9C5BE] bg-[#F0EDE8] font-mono text-xs text-[#191919] truncate" x-text="k.kode || '-'" :title="k.kode || ''"></p>
                                    </div>
                                    <div class="w-16 space-y-0.5">
                                        <label class="block text-[11px] font-semibold text-neutral-600">Jumlah</label>
                                        <input type="number" name="jumlah" :value="k.jumlah" min="1" max="999" required class="w-full px-2.5 py-2 rounded-lg border border-[#C9C5BE] text-xs focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                                    </div>
                                    <x-tombol type="submit" varian="sekunder" ukuran="sm">Simpan</x-tombol>
                                </form>
                                <form :action="urlKelengkapan(k)" method="POST" onsubmit="return confirm('Hapus kelengkapan ini dari barang?')">
                                    @csrf
                                    @method('DELETE')
                                    <x-tombol type="submit" varian="bahaya" ukuran="sm">Hapus</x-tombol>
                                </form>
                            </div>
                        </template>
                    </div>

                    <form :action="urlKelengkapan(null)" method="POST" class="p-3 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/50 space-y-2">
                        @csrf
                        <div class="flex flex-wrap items-end gap-2">
                            <div class="flex-1 min-w-[8rem] space-y-0.5">
                                <label class="block text-[11px] font-semibold text-[#191919]">Tambah Kelengkapan <span class="text-[#BB080B]">*</span></label>
                                <input type="text" name="nama" required maxlength="150" placeholder="Contoh: Kabel HDMI" class="w-full px-2.5 py-2 rounded-lg border border-[#C9C5BE] bg-white text-xs focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                            </div>
                            <div class="w-16 space-y-0.5">
                                <label class="block text-[11px] font-semibold text-neutral-600">Jumlah</label>
                                <input type="number" name="jumlah" value="1" min="1" max="999" required class="w-full px-2.5 py-2 rounded-lg border border-[#C9C5BE] bg-white text-xs focus:outline-none focus:ring-2 focus:ring-[#BB080B]">
                            </div>
                            <x-tombol type="submit" varian="utama" ukuran="sm">Tambah</x-tombol>
                        </div>
                        <p class="text-[11px] text-neutral-500">Kode kelengkapan dibuat otomatis dan ditampilkan setelah ditambahkan.</p>
                    </form>
                @else
                    <ul class="space-y-1.5">
                        <template x-for="k in (invTerpilih ? (invTerpilih.kelengkapan ?? []) : [])" :key="k.id">
                            <li class="flex items-center justify-between p-2.5 rounded-xl border border-[#C9C5BE]">
                                <span class="font-semibold text-[#191919]" x-text="k.nama"></span>
                                <span class="font-mono text-neutral-600" x-text="k.jumlah + ' pcs' + (k.kode ? ' - ' + k.kode : '')"></span>
                            </li>
                        </template>
                    </ul>
                @endif

                <div class="pt-2 flex items-center justify-end border-t border-[#C9C5BE]">
                    <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-kelengkapan-inventaris'))">
                        Tutup
                    </x-tombol>
                </div>
            </div>
        </x-modal>

        <x-modal nama="qr-inventaris" judul="QR Code Inventaris" ukuran="md">
            <div class="space-y-4 text-xs" x-show="invTerpilih">
                <div class="rounded-2xl border border-[#C9C5BE] bg-[#F7F5F2] p-4 text-center space-y-3">
                    <template x-if="invTerpilih">
                        <img
                            :src="urlQr(invTerpilih)"
                            :alt="'QR ' + (invTerpilih.kode || '')"
                            class="mx-auto h-56 w-56 rounded-xl bg-white border border-[#C9C5BE] object-contain p-2"
                        >
                    </template>
                    <div>
                        <p class="font-bold text-sm text-[#191919]" x-text="invTerpilih ? invTerpilih.nama : ''"></p>
                        <p class="font-mono text-[11px] text-neutral-600 mt-0.5" x-text="invTerpilih ? invTerpilih.kode : ''"></p>
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label class="block font-semibold text-carbon">Tautan verifikasi QR (khusus pengelola)</label>
                    <div class="flex gap-2">
                        <input
                            type="text"
                            readonly
                            class="w-full px-3 py-2 rounded-xl border border-slate-warm bg-surface font-mono text-[11px] text-carbon"
                            :value="urlPublik(invTerpilih)"
                        >
                        <a
                            :href="urlPublik(invTerpilih)"
                            target="_blank"
                            rel="noopener"
                            class="shrink-0 px-3 py-2 rounded-xl border border-slate-warm bg-surface hover:bg-chalk font-semibold text-carbon transition-colors"
                        >
                            Buka
                        </a>
                    </div>
                    <p class="text-[11px] text-carbon-muted">Cetak atau tempel QR pada barang. Pemindaian tautan QR hanya dapat dibuka oleh Admin Fakultas, Dekan, Wakil Dekan, dan Super Admin setelah masuk ke sistem.</p>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-qr-inventaris'))">
                        Tutup
                    </x-tombol>
                    <a
                        :href="urlQr(invTerpilih, true)"
                        class="inline-flex items-center justify-center px-3.5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors"
                    >
                        Unduh PNG
                    </a>
                </div>
            </div>
        </x-modal>
    </div>
</x-layouts.app>
