<x-layouts.app>
    <x-slot:title>Master Data Tagihan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Master Data', 'url' => route('dasbor.super-admin.master-data')],
            ['label' => 'Tagihan']
        ]
    </x-slot:breadcrumbs>

    <div
        class="space-y-6"
        x-data="{
            rekeningModal: false,
            rekeningForm: { prodi_id: '', prodi_nama: '', nama_bank: '', nomor_rekening: '', atas_nama_rekening: '', catatan_pembayaran: '', aktif: true },
            itemModal: false,
            itemEditMode: false,
            itemForm: { id: '', prodi_id: '', kategori: 'praktikum', nama_item: '', nominal_default: '', urutan: 1, aktif: true },
            bukaEditRekening(prodiId, prodiNama, rek) {
                this.rekeningForm = {
                    prodi_id: prodiId,
                    prodi_nama: prodiNama,
                    nama_bank: rek ? (rek.nama_bank || '') : '',
                    nomor_rekening: rek ? (rek.nomor_rekening || '') : '',
                    atas_nama_rekening: rek ? (rek.atas_nama_rekening || '') : '',
                    catatan_pembayaran: rek ? (rek.catatan_pembayaran || '') : '',
                    aktif: rek ? Boolean(rek.aktif) : true,
                };
                this.rekeningModal = true;
            },
            bukaTambahItem(prodiId = '') {
                this.itemEditMode = false;
                this.itemForm = { id: '', prodi_id: prodiId, kategori: 'praktikum', nama_item: '', nominal_default: '', urutan: 1, aktif: true };
                this.itemModal = true;
            },
            bukaEditItem(item) {
                this.itemEditMode = true;
                this.itemForm = {
                    id: item.id,
                    prodi_id: item.prodi_id,
                    kategori: item.kategori,
                    nama_item: item.nama_item,
                    nominal_default: item.nominal_default,
                    urutan: item.urutan || 1,
                    aktif: Boolean(item.aktif),
                };
                this.itemModal = true;
            }
        }"
    >
        <x-judul-halaman
            judul="Master Data Tagihan (Praktikum & Skripsi)"
        >
            <x-slot:aksi>
                <div class="flex flex-wrap items-center gap-2">
                    @if(auth()->user()?->punyaPeran([\App\Enums\PeranKode::SuperAdmin, \App\Enums\PeranKode::AdminFakultas]))
                        <a
                            href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'pengaturan']) }}"
                            class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-milano hover:bg-milano-hover text-surface text-xs font-semibold transition-colors"
                        >
                            <span>Atur Semua Biaya &amp; Rekening</span>
                        </a>
                    @endif
                    @if(Route::has('dasbor.tagihan.index') && auth()->user()?->can('lihat-rekap-tagihan'))
                        <a
                            href="{{ route('dasbor.tagihan.index') }}"
                            class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-slate-warm bg-surface hover:bg-carrara text-xs font-semibold text-carbon transition-colors"
                        >
                            <span>Buka Menu Tagihan</span>
                        </a>
                    @endif
                </div>
            </x-slot:aksi>
        </x-judul-halaman>

        @if(session('status'))
            <div class="p-4 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-[#1E6B37] text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-xl bg-[#FBEAE8] border border-[#F2C3BE] text-[#B3261E] text-xs space-y-1">
                <p class="font-bold">Terdapat kesalahan input:</p>
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Panel Unduh Excel Rekap Keseluruhan -->
        <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#C9C5BE]/60 pb-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#BB080B]">Ekspor Rekapitulasi Keseluruhan (.xlsx)</span>
                    <h2 class="text-base font-bold text-[#191919] mt-0.5">Unduh Rekap Excel Tagihan</h2>
                    <p class="text-xs text-[#66625C]">Pilih kategori Praktikum, Skripsi, atau Keduanya untuk diunduh dan diolah di Microsoft Excel.</p>
                </div>
            </div>

            @if(Route::has('dasbor.tagihan.ekspor'))
                <form method="GET" action="{{ route('dasbor.tagihan.ekspor') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                    <div>
                        <label for="ekspor_kategori" class="block text-xs font-bold text-[#191919] mb-1">Kategori</label>
                        <select id="ekspor_kategori" name="kategori" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                            <option value="keduanya">Keduanya (Praktikum &amp; Skripsi)</option>
                            <option value="praktikum">Praktikum Saja</option>
                            <option value="skripsi">Skripsi Saja</option>
                        </select>
                    </div>
                    <div>
                        <label for="ekspor_periode" class="block text-xs font-bold text-[#191919] mb-1">Periode Akademik</label>
                        <select id="ekspor_periode" name="periode_id" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                            <option value="semua">Semua Periode</option>
                            @foreach($daftarPeriode as $periode)
                                <option value="{{ $periode->id }}">{{ $periode->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ekspor_prodi" class="block text-xs font-bold text-[#191919] mb-1">Program Studi</label>
                        <select id="ekspor_prodi" name="prodi_id" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                            <option value="semua">Semua Prodi</option>
                            @foreach($daftarProdi as $prodi)
                                <option value="{{ $prodi->id }}">{{ $prodi->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ekspor_angkatan" class="block text-xs font-bold text-[#191919] mb-1">Angkatan</label>
                        <select id="ekspor_angkatan" name="angkatan" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                            <option value="semua">Semua Angkatan</option>
                            @foreach($daftarAngkatan as $angk)
                                <option value="{{ $angk }}">{{ $angk }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ekspor_status" class="block text-xs font-bold text-[#191919] mb-1">Status</label>
                        <select id="ekspor_status" name="status" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                            <option value="semua">Semua Status</option>
                            @foreach(\App\Enums\StatusTagihanMahasiswa::cases() as $st)
                                <option value="{{ $st->value }}">{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <button
                            type="submit"
                            class="w-full min-h-[42px] px-4 py-2 rounded-xl bg-[#1E6B37] hover:bg-[#17542B] text-white text-xs font-bold transition-colors flex items-center justify-center gap-2 cursor-pointer"
                        >
                            <span>Unduh Excel (.xlsx)</span>
                        </button>
                    </div>
                </form>
            @else
                <p class="text-xs text-[#66625C]">Panel unduh Excel aktif setelah layanan ekspor terhubung.</p>
            @endif
        </div>

        <!-- 1. Rekening Default Fakultas (Khusus Skripsi) -->
        <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#C9C5BE]/60 pb-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#6B21A8]">Khusus Tagihan Skripsi</span>
                    <h2 class="text-base font-bold text-[#191919] mt-0.5">Rekening Default Fakultas Rekayasa Sistem</h2>
                    <p class="text-xs text-[#66625C]">Otomatis terpasang dan terkunci pada setiap tagihan kategori Skripsi.</p>
                </div>
            </div>

            <div class="p-4 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE] flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1">
                    <p class="text-xs font-bold text-[#191919]">{{ $rekeningFakultas['nama_bank'] }}</p>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="text-lg font-extrabold font-mono text-[#191919] tracking-tight">{{ $rekeningFakultas['nomor_rekening'] }}</span>
                        <x-tombol-salin :nilai="$rekeningFakultas['nomor_rekening']" :hanya-angka="true" aria-label="Salin nomor rekening default fakultas" />
                    </div>
                    <p class="text-xs text-[#403E3B]">a.n. <span class="font-semibold">{{ $rekeningFakultas['atas_nama_rekening'] }}</span></p>
                </div>

                @if($bisaUbahRekeningFakultas)
                    <form method="POST" action="{{ route('dasbor.super-admin.master-data.tagihan.rekening-fakultas') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 w-full md:w-auto md:min-w-[500px]">
                        @csrf
                        @method('PUT')
                        <input
                            type="text"
                            name="rekening_fakultas_bank"
                            value="{{ old('rekening_fakultas_bank', $rekeningFakultas['nama_bank']) }}"
                            placeholder="Nama Bank"
                            required
                            class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white"
                        >
                        <input
                            type="text"
                            name="rekening_fakultas_nomor"
                            value="{{ old('rekening_fakultas_nomor', $rekeningFakultas['nomor_rekening']) }}"
                            placeholder="Nomor Rekening"
                            required
                            class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-mono bg-white"
                        >
                        <div class="flex gap-2">
                            <input
                                type="text"
                                name="rekening_fakultas_atas_nama"
                                value="{{ old('rekening_fakultas_atas_nama', $rekeningFakultas['atas_nama_rekening']) }}"
                                placeholder="Atas Nama"
                                required
                                class="flex-1 min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white"
                            >
                            <button type="submit" class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#191919] hover:bg-[#333] text-white text-xs font-semibold cursor-pointer">
                                Simpan
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>

        <!-- 2. Master Rekening Praktikum Per Program Studi -->
        <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="border-b border-[#C9C5BE]/60 pb-4">
                <span class="text-[11px] font-bold uppercase tracking-wider text-[#1D4E89]">Khusus Tagihan Praktikum</span>
                <h2 class="text-base font-bold text-[#191919] mt-0.5">Master Rekening Penerimaan Per Program Studi</h2>
                <p class="text-xs text-[#66625C]">Rekening ini terisi otomatis saat Admin membuat tagihan Praktikum untuk program studi terkait.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($daftarProdi as $prodi)
                    @php
                        $rek = $prodi->rekeningTagihan;
                    @endphp
                    <div class="p-4 rounded-xl border border-[#C9C5BE] bg-[#FAF8F5] flex flex-col justify-between gap-3">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-[#191919]">{{ $prodi->nama }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $rek && $rek->aktif ? 'bg-[#EAF5ED] text-[#1E6B37]' : 'bg-[#F0EDE8] text-[#66625C]' }}">
                                    {{ $rek ? ($rek->aktif ? 'Aktif' : 'Nonaktif') : 'Belum Diatur' }}
                                </span>
                            </div>

                            @if($rek)
                                <p class="text-xs font-semibold text-[#403E3B]">{{ $rek->nama_bank }}</p>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-bold font-mono text-[#191919]">{{ $rek->nomor_rekening }}</span>
                                    <x-tombol-salin :nilai="$rek->nomor_rekening" :hanya-angka="true" ukuran="xs" />
                                </div>
                                <p class="text-xs text-[#66625C]">a.n. {{ $rek->atas_nama_rekening }}</p>
                                @if($rek->catatan_pembayaran)
                                    <p class="text-[11px] text-[#66625C] italic">{{ $rek->catatan_pembayaran }}</p>
                                @endif
                            @else
                                <p class="text-xs text-[#66625C]">Belum ada rekening master. Admin dapat mengisi atau mengatur di sini.</p>
                            @endif
                        </div>

                        @if($bisaKelola)
                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#C9C5BE]/60">
                                <button
                                    type="button"
                                    @click='bukaEditRekening({{ $prodi->id }}, @js($prodi->nama), @js($rek))'
                                    class="px-3 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] cursor-pointer"
                                >
                                    {{ $rek ? 'Ubah Rekening' : 'Atur Rekening' }}
                                </button>
                                @if($rek)
                                    <form method="POST" action="{{ route('dasbor.super-admin.master-data.tagihan.rekening-prodi.destroy', $rek) }}" onsubmit="return confirm('Hapus rekening master prodi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg border border-[#F2C3BE] bg-[#FBEAE8] text-xs font-semibold text-[#B3261E] cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 3. Master Katalog Item / Tarif Tagihan -->
        <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[#C9C5BE]/60 pb-4">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Katalog Tarif &amp; Item Tagihan Default</h2>
                    <p class="text-xs text-[#66625C]">Daftar praktikum dan tarif standar tiap program studi sebagai templat cepat saat membuat tagihan baru.</p>
                </div>
                @if($bisaKelola)
                    <button
                        type="button"
                        @click="bukaTambahItem('')"
                        class="min-h-[40px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-colors cursor-pointer"
                    >
                        + Tambah Item Tarif
                    </button>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-[#C9C5BE] text-[11px] font-bold uppercase tracking-wider text-[#66625C]">
                            <th class="py-3 px-3">Program Studi</th>
                            <th class="py-3 px-3">Kategori</th>
                            <th class="py-3 px-3">Nama Item</th>
                            <th class="py-3 px-3 text-right">Tarif Default</th>
                            <th class="py-3 px-3">Status</th>
                            @if($bisaKelola)
                                <th class="py-3 px-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/60 text-xs">
                        @forelse($daftarItem as $item)
                            <tr>
                                <td class="py-3 px-3 font-semibold text-[#191919]">{{ $item->prodi?->nama ?? '-' }}</td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $item->kategori?->badgeClass() }}">
                                        {{ $item->kategori?->label() }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-[#191919]">{{ $item->nama_item }}</td>
                                <td class="py-3 px-3 text-right font-bold tabular-nums text-[#191919]">
                                    Rp {{ number_format($item->nominal_default, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $item->aktif ? 'bg-[#EAF5ED] text-[#1E6B37]' : 'bg-[#F0EDE8] text-[#66625C]' }}">
                                        {{ $item->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                @if($bisaKelola)
                                    <td class="py-3 px-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <button
                                                type="button"
                                                @click='bukaEditItem(@js([
                                                    "id" => $item->id,
                                                    "prodi_id" => $item->prodi_id,
                                                    "kategori" => $item->kategori?->value,
                                                    "nama_item" => $item->nama_item,
                                                    "nominal_default" => $item->nominal_default,
                                                    "urutan" => $item->urutan,
                                                    "aktif" => $item->aktif,
                                                ]))'
                                                class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold cursor-pointer"
                                            >
                                                Ubah
                                            </button>
                                            <form method="POST" action="{{ route('dasbor.super-admin.master-data.tagihan.item.destroy', $item) }}" onsubmit="return confirm('Hapus item tarif ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg border border-[#F2C3BE] bg-[#FBEAE8] text-xs font-semibold text-[#B3261E] cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bisaKelola ? 6 : 5 }}" class="py-6 text-center text-[#66625C]">
                                    Belum ada item tarif default yang ditambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Rekening Prodi -->
        @if($bisaKelola)
            <div x-show="rekeningModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div @click.outside="rekeningModal = false" class="w-full max-w-md rounded-2xl bg-white border border-[#C9C5BE] p-6 shadow-xl space-y-4">
                    <h3 class="text-base font-bold text-[#191919]">
                        Rekening Prodi: <span x-text="rekeningForm.prodi_nama"></span>
                    </h3>
                    <form method="POST" action="{{ route('dasbor.super-admin.master-data.tagihan.rekening-prodi.store') }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="prodi_id" :value="rekeningForm.prodi_id">
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Nama Bank</label>
                            <input type="text" name="nama_bank" x-model="rekeningForm.nama_bank" required placeholder="Contoh: Bank Mandiri / BRI / BNI" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Nomor Rekening</label>
                            <input type="text" name="nomor_rekening" x-model="rekeningForm.nomor_rekening" required class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Atas Nama Rekening</label>
                            <input type="text" name="atas_nama_rekening" x-model="rekeningForm.atas_nama_rekening" required class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Catatan Pembayaran (Opsional)</label>
                            <textarea name="catatan_pembayaran" x-model="rekeningForm.catatan_pembayaran" rows="2" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs"></textarea>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs text-[#191919]">
                            <input type="checkbox" name="aktif" value="1" x-model="rekeningForm.aktif" class="rounded border-[#C9C5BE]">
                            <span>Aktif digunakan</span>
                        </label>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="rekeningModal = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold cursor-pointer">Simpan Rekening</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Item Tarif -->
            <div x-show="itemModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div @click.outside="itemModal = false" class="w-full max-w-md rounded-2xl bg-white border border-[#C9C5BE] p-6 shadow-xl space-y-4">
                    <h3 class="text-base font-bold text-[#191919]" x-text="itemEditMode ? 'Ubah Item Tarif Tagihan' : 'Tambah Item Tarif Tagihan'"></h3>
                    <form
                        method="POST"
                        :action="itemEditMode ? '{{ url('/dasbor/super-admin/master-data/tagihan/item') }}/' + itemForm.id : '{{ route('dasbor.super-admin.master-data.tagihan.item.store') }}'"
                        class="space-y-3"
                    >
                        @csrf
                        <template x-if="itemEditMode">
                            <input type="hidden" name="_method" value="PUT">
                        </template>
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Program Studi</label>
                            <select name="prodi_id" x-model="itemForm.prodi_id" required class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                                <option value="">Pilih Prodi...</option>
                                @foreach($daftarProdi as $prodi)
                                    <option value="{{ $prodi->id }}">{{ $prodi->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Kategori</label>
                            <select name="kategori" x-model="itemForm.kategori" required class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                                @foreach($daftarKategori as $kat)
                                    <option value="{{ $kat->value }}">{{ $kat->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Nama Item / Praktikum</label>
                            <input type="text" name="nama_item" x-model="itemForm.nama_item" required placeholder="Contoh: Praktikum Rangkaian Listrik" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold text-[#191919] mb-1">Tarif Default (Rp)</label>
                                <input type="number" min="1000" step="500" name="nominal_default" x-model="itemForm.nominal_default" required class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-[#191919] mb-1">Urutan</label>
                                <input type="number" min="1" name="urutan" x-model="itemForm.urutan" class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs">
                            </div>
                        </div>
                        <label class="inline-flex items-center gap-2 text-xs text-[#191919]">
                            <input type="checkbox" name="aktif" value="1" x-model="itemForm.aktif" class="rounded border-[#C9C5BE]">
                            <span>Aktif</span>
                        </label>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="itemModal = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold cursor-pointer">Simpan Item</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
