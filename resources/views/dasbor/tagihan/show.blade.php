<x-layouts.app>
    <x-slot:title>Detail Tagihan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tagihan', 'url' => route('dasbor.tagihan.index')],
            ['label' => $tagihan->judul]
        ]
    </x-slot:breadcrumbs>

    <div
        class="space-y-6"
        x-data="{
            dipilihTidakBayar: [],
            bukaAksesModal: false,
            bukaAksesSingleId: null,
            tambahPenerimaModal: false,
            editTagihanModal: false,
            batalkanModal: false,
            batalkanAction: '',
            batalkanNama: '',
            itemModal: false,
            itemAction: '',
            itemNama: '',
            itemList: [],
            bukaModalAksesBatch() {
                this.bukaAksesSingleId = null;
                this.bukaAksesModal = true;
            },
            bukaModalAksesSatu(uuid) {
                this.bukaAksesSingleId = uuid;
                this.bukaAksesModal = true;
            },
            bukaModalBatalkan(actionUrl, namaMhs) {
                this.batalkanAction = actionUrl;
                this.batalkanNama = namaMhs;
                this.batalkanModal = true;
            },
            bukaModalSesuaikanItem(actionUrl, namaMhs, items) {
                this.itemAction = actionUrl;
                this.itemNama = namaMhs;
                this.itemList = JSON.parse(JSON.stringify(items || [{ nama_item: '', nominal: 0 }]));
                this.itemModal = true;
            }
        }"
    >
        <x-judul-halaman
            :judul="$tagihan->judul"
            :deskripsi="$tagihan->kategori->label() . ' • Periode ' . ($tagihan->periode?->nama ?? '-') . ($tagihan->batas_bayar ? ' • Batas Bayar: ' . $tagihan->batas_bayar->translatedFormat('d F Y') : ' • Tanpa Batas Bayar')"
        >
            <x-slot:aksi>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1.5 rounded-xl border text-xs font-bold {{ $tagihan->status->badgeClass() }}">
                        {{ $tagihan->status->label() }}
                    </span>

                    @if($bisaKelola)
                        @if($tagihan->status === \App\Enums\StatusTagihan::Aktif)
                            <button type="button" @click="tambahPenerimaModal = true" class="min-h-[40px] px-3.5 py-2 rounded-xl bg-[#191919] text-white text-xs font-bold cursor-pointer">
                                + Tambah Penerima
                            </button>
                        @endif
                        <button type="button" @click="editTagihanModal = true" class="min-h-[40px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold cursor-pointer">
                            Ubah Info
                        </button>
                        @if($tagihan->status === \App\Enums\StatusTagihan::Aktif)
                            <form method="POST" action="{{ route('dasbor.tagihan.tutup', $tagihan) }}" onsubmit="return confirm('Tutup tagihan ini? Mahasiswa tidak dapat mengirim pembayaran baru setelah ditutup.')">
                                @csrf
                                <button type="submit" class="min-h-[40px] px-3.5 py-2 rounded-xl border border-[#F2C3BE] bg-[#FBEAE8] text-[#B3261E] text-xs font-bold cursor-pointer">
                                    Tutup Tagihan
                                </button>
                            </form>
                        @endif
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
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Ringkasan Statistik Tagihan Ini -->
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <x-kartu-statistik judul="Lunas" :nilai="(string) $statistik['lunas_count']" :satuan="'/ ' . $statistik['total_penerima']" />
            <x-kartu-statistik judul="Belum Lunas" :nilai="(string) $statistik['belum_lunas_count']" />
            <x-kartu-statistik judul="Tidak Bayar" :nilai="(string) $statistik['tidak_bayar_count']" />
            <x-kartu-statistik judul="Dana Masuk" :nilai="'Rp ' . number_format($statistik['dana_masuk'], 0, ',', '.')" />
            <x-kartu-statistik judul="Belum Dibayar" :nilai="'Rp ' . number_format($statistik['dana_belum_dibayar'], 0, ',', '.')" />
        </div>

        <!-- Rekening Tujuan & Rincian Item Per Prodi -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @foreach($tagihan->tagihanProdi as $tp)
                <div class="p-5 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
                    <div class="flex items-center justify-between border-b border-[#C9C5BE]/60 pb-2">
                        <h3 class="text-sm font-bold text-[#191919]">{{ $tp->prodi?->nama }}</h3>
                        <span class="text-xs font-extrabold text-[#191919] tabular-nums">
                            Rp {{ number_format($tp->totalNominal(), 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="p-3 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE] flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div>
                            <p class="font-bold text-[#191919]">{{ $tp->nama_bank }}</p>
                            <p class="font-mono font-bold text-sm text-[#191919]">{{ $tp->nomor_rekening }}</p>
                            <p class="text-[#66625C]">a.n. {{ $tp->atas_nama_rekening }}</p>
                        </div>
                        <x-tombol-salin :nilai="$tp->nomor_rekening" :hanya-angka="true" ukuran="xs" />
                    </div>
                    <ul class="space-y-1 text-xs">
                        @foreach($tp->items as $it)
                            <li class="flex justify-between text-[#403E3B]">
                                <span>{{ $it->nama_item }}</span>
                                <span class="font-semibold tabular-nums">Rp {{ number_format($it->nominal, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <!-- Daftar Penerima Mahasiswa -->
        <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-[#191919]">Daftar Penerima Mahasiswa</h2>

                @if($bisaKelola)
                    <div x-show="dipilihTidakBayar.length > 0" x-cloak class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-[#191919]" x-text="dipilihTidakBayar.length + ' mahasiswa dipilih'"></span>
                        <button type="button" @click="bukaModalAksesBatch()" class="px-3.5 py-1.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold cursor-pointer">
                            Buka Akses Bayar (Batch)
                        </button>
                    </div>
                @endif
            </div>

            <!-- Filter Penerima -->
            <form method="GET" action="{{ route('dasbor.tagihan.show', $tagihan) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5 items-end">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / NIM..." class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs">
                <select name="prodi_id" class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                    <option value="semua">Semua Prodi</option>
                    @foreach($tagihan->tagihanProdi as $tp)
                        <option value="{{ $tp->prodi_id }}" @selected((string) request('prodi_id') === (string) $tp->prodi_id)>{{ $tp->prodi?->nama }}</option>
                    @endforeach
                </select>
                <select name="angkatan" class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                    <option value="semua">Semua Angkatan</option>
                    @foreach($daftarAngkatan as $angk)
                        <option value="{{ $angk }}" @selected((string) request('angkatan') === (string) $angk)>{{ $angk }}</option>
                    @endforeach
                </select>
                <select name="status" class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white">
                    <option value="semua">Semua Status</option>
                    @foreach($daftarStatus as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 min-h-[38px] px-3 py-1.5 rounded-xl bg-[#191919] text-white text-xs font-bold cursor-pointer">Saring</button>
                    <a href="{{ route('dasbor.tagihan.show', $tagihan) }}" class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold flex items-center">Reset</a>
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-[#C9C5BE] text-[11px] font-bold uppercase tracking-wider text-[#66625C]">
                            @if($bisaKelola)
                                <th class="py-3 px-2 w-8"></th>
                            @endif
                            <th class="py-3 px-3">NIM &amp; Nama</th>
                            <th class="py-3 px-3">Prodi / Angkatan</th>
                            <th class="py-3 px-3 text-right">Nominal</th>
                            <th class="py-3 px-3">Status</th>
                            <th class="py-3 px-3">Batas Khusus / Catatan</th>
                            <th class="py-3 px-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/60">
                        @forelse($penerima as $tm)
                            <tr>
                                @if($bisaKelola)
                                    <td class="py-3 px-2">
                                        @if($tm->status === \App\Enums\StatusTagihanMahasiswa::TidakBayar)
                                            <input type="checkbox" value="{{ $tm->uuid }}" x-model="dipilihTidakBayar" class="rounded border-[#C9C5BE]" aria-label="Pilih {{ $tm->user?->nama }}">
                                        @endif
                                    </td>
                                @endif
                                <td class="py-3 px-3">
                                    <p class="font-mono text-[11px] text-[#66625C]">{{ $tm->user?->profilMahasiswa?->nim ?? '-' }}</p>
                                    <p class="font-bold text-[#191919]">{{ $tm->user?->nama ?? '-' }}</p>
                                </td>
                                <td class="py-3 px-3 text-[#403E3B]">
                                    {{ $tm->tagihanProdi?->prodi?->nama ?? '-' }}
                                    <span class="block text-[11px] text-[#66625C]">Angkatan {{ $tm->user?->profilMahasiswa?->angkatan ?? '-' }}</span>
                                </td>
                                <td class="py-3 px-3 text-right font-bold tabular-nums text-[#191919]">
                                    Rp {{ number_format($tm->nominal_total, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3">
                                    <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $tm->status->badgeClass() }}">
                                        {{ $tm->status->label() }}
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-[11px] text-[#66625C]">
                                    @if($tm->batas_bayar_khusus)
                                        <span class="block font-semibold text-[#1E6B37]">Batas khusus: {{ $tm->batas_bayar_khusus->translatedFormat('d M Y') }}</span>
                                    @endif
                                    @if($tm->dokumen)
                                        <span class="block font-mono text-[#191919]">{{ $tm->dokumen->nomor_surat }}</span>
                                    @elseif($tm->catatan_verifikasi)
                                        <span>{{ \Illuminate\Support\Str::limit($tm->catatan_verifikasi, 45) }}</span>
                                    @else
                                        <span>—</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        @if($tm->dokumen)
                                            <a href="{{ route('dokumen.unduh', $tm->dokumen) }}" class="px-2.5 py-1 rounded-lg bg-[#EAF5ED] text-[#1E6B37] font-bold">
                                                Kwitansi
                                            </a>
                                        @endif

                                        @if($tm->status === \App\Enums\StatusTagihanMahasiswa::MenungguVerifikasi && Route::has('dasbor.tagihan.verifikasi.show'))
                                            <a href="{{ route('dasbor.tagihan.verifikasi.show', $tm) }}" class="px-2.5 py-1 rounded-lg bg-[#1D4E89] text-white font-bold">
                                                Verifikasi
                                            </a>
                                        @endif

                                        @if($bisaKelola)
                                            @if($tm->status === \App\Enums\StatusTagihanMahasiswa::TidakBayar)
                                                <button type="button" @click="bukaModalAksesSatu('{{ $tm->uuid }}')" class="px-2.5 py-1 rounded-lg bg-[#1E6B37] text-white font-bold cursor-pointer">
                                                    Buka Akses
                                                </button>
                                            @endif

                                            @if(in_array($tm->status, [\App\Enums\StatusTagihanMahasiswa::BelumLunas, \App\Enums\StatusTagihanMahasiswa::PerluRevisi, \App\Enums\StatusTagihanMahasiswa::TidakBayar], true))
                                                <button
                                                    type="button"
                                                    @click='bukaModalSesuaikanItem(@js(route("dasbor.tagihan.penerima.item.update", [$tagihan, $tm])), @js($tm->user?->nama), @js($tm->rincian_snapshot))'
                                                    class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] font-semibold cursor-pointer"
                                                >
                                                    Item
                                                </button>
                                            @endif

                                            @if(! in_array($tm->status, [\App\Enums\StatusTagihanMahasiswa::Lunas, \App\Enums\StatusTagihanMahasiswa::Dibatalkan], true))
                                                <button
                                                    type="button"
                                                    @click='bukaModalBatalkan(@js(route("dasbor.tagihan.penerima.batalkan", [$tagihan, $tm])), @js($tm->user?->nama))'
                                                    class="px-2.5 py-1 rounded-lg border border-[#F2C3BE] text-[#B3261E] font-semibold cursor-pointer"
                                                >
                                                    Batal
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $bisaKelola ? 7 : 6 }}" class="py-6 text-center text-[#66625C]">Tidak ada penerima sesuai filter.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($penerima->hasPages())
                <div class="pt-3">{{ $penerima->links() }}</div>
            @endif
        </div>

        @if($bisaKelola)
            <!-- Modal Buka Akses Bayar -->
            <div x-show="bukaAksesModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div @click.outside="bukaAksesModal = false" class="w-full max-w-md rounded-2xl bg-white border border-[#C9C5BE] p-6 shadow-xl space-y-4">
                    <h3 class="text-base font-bold text-[#191919]">Buka Kembali Akses Pembayaran</h3>
                    <form method="POST" action="{{ route('dasbor.tagihan.buka-akses', $tagihan) }}" class="space-y-3">
                        @csrf
                        <template x-if="bukaAksesSingleId !== null">
                            <input type="hidden" name="penerima_ids[]" :value="bukaAksesSingleId">
                        </template>
                        <template x-if="bukaAksesSingleId === null">
                            <template x-for="uid in dipilihTidakBayar" :key="'bu-' + uid">
                                <input type="hidden" name="penerima_ids[]" :value="uid">
                            </template>
                        </template>
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <label for="batas_bayar_khusus" class="block text-xs font-bold text-[#191919]">Batas Bayar Khusus Baru (Opsional)</label>
                                <button
                                    type="button"
                                    @click="$refs.batasBayarKhususInput?._flatpickr?.clear()"
                                    class="text-[11px] font-semibold text-[#BB080B] hover:underline cursor-pointer"
                                >
                                    Kosongkan
                                </button>
                            </div>
                            <div class="relative rounded-xl shadow-xs">
                                <input
                                    id="batas_bayar_khusus"
                                    x-ref="batasBayarKhususInput"
                                    type="text"
                                    name="batas_bayar_khusus"
                                    placeholder="dd/mm/yyyy (opsional)"
                                    x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, {
                                        minDate: @js(now('Asia/Makassar')->toDateString())
                                    })"
                                    class="w-full min-h-[42px] px-3.5 py-2 pr-10 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white tabular-nums focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Alasan Pembukaan Akses <span class="text-[#BB080B]">*</span></label>
                            <textarea name="alasan" required minlength="3" rows="2" placeholder="Contoh: Dispensasi pembayaran susulan disetujui dekanat" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs"></textarea>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="bukaAksesModal = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#1E6B37] text-white text-xs font-bold cursor-pointer">Buka Akses</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Tambah Penerima Susulan -->
            <div x-show="tambahPenerimaModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div @click.outside="tambahPenerimaModal = false" class="w-full max-w-md rounded-2xl bg-white border border-[#C9C5BE] p-6 shadow-xl space-y-4">
                    <h3 class="text-base font-bold text-[#191919]">Tambah Penerima Susulan</h3>
                    <form method="POST" action="{{ route('dasbor.tagihan.penerima.store', $tagihan) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1.5">Pilih Angkatan (Prodi Terkonfigurasi)</label>
                            <div class="flex flex-wrap gap-2">
                                @foreach($daftarAngkatan as $angk)
                                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] text-xs">
                                        <input type="checkbox" name="angkatan[]" value="{{ $angk }}">
                                        <span>{{ $angk }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="tambahPenerimaModal = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold cursor-pointer">Tambahkan</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Ubah Informasi Tagihan -->
            <div x-show="editTagihanModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div @click.outside="editTagihanModal = false" class="w-full max-w-lg rounded-2xl bg-white border border-[#C9C5BE] p-6 shadow-xl space-y-4 max-h-[90vh] overflow-y-auto">
                    <h3 class="text-base font-bold text-[#191919]">Ubah Informasi Tagihan</h3>
                    <form method="POST" action="{{ route('dasbor.tagihan.update', $tagihan) }}" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Judul Tagihan</label>
                            <input type="text" name="judul" value="{{ $tagihan->judul }}" required class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs">
                        </div>
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <label for="edit_batas_bayar" class="block text-xs font-bold text-[#191919]">Batas Bayar</label>
                                <button
                                    type="button"
                                    @click="$refs.editBatasBayarInput?._flatpickr?.clear()"
                                    class="text-[11px] font-semibold text-[#BB080B] hover:underline cursor-pointer"
                                >
                                    Kosongkan
                                </button>
                            </div>
                            <div class="relative rounded-xl shadow-xs">
                                <input
                                    id="edit_batas_bayar"
                                    x-ref="editBatasBayarInput"
                                    type="text"
                                    name="batas_bayar"
                                    value="{{ old('batas_bayar', $tagihan->batas_bayar?->toDateString() ?? '') }}"
                                    placeholder="dd/mm/yyyy (opsional)"
                                    x-init="window.initTanggalIndonesia && window.initTanggalIndonesia($el, {
                                        @if(old('batas_bayar', $tagihan->batas_bayar?->toDateString()))
                                            defaultDate: @js(old('batas_bayar', $tagihan->batas_bayar?->toDateString())),
                                        @endif
                                    })"
                                    class="w-full min-h-[42px] px-3.5 py-2 pr-10 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white tabular-nums focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-500">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Keterangan</label>
                            <textarea name="keterangan" rows="2" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs">{{ $tagihan->keterangan }}</textarea>
                        </div>
                        @if($tagihan->kategori === \App\Enums\KategoriTagihan::Praktikum)
                            @foreach($tagihan->tagihanProdi as $tp)
                                <div class="p-3 rounded-xl bg-[#FAF8F5] border border-[#C9C5BE] space-y-2">
                                    <p class="text-xs font-bold text-[#191919]">Rekening {{ $tp->prodi?->nama }}</p>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                        <input type="text" name="rekening_prodi[{{ $tp->id }}][nama_bank]" value="{{ $tp->nama_bank }}" required class="min-h-[36px] px-2.5 py-1 rounded-lg border border-[#C9C5BE] text-xs">
                                        <input type="text" name="rekening_prodi[{{ $tp->id }}][nomor_rekening]" value="{{ $tp->nomor_rekening }}" required class="min-h-[36px] px-2.5 py-1 rounded-lg border border-[#C9C5BE] text-xs font-mono">
                                        <input type="text" name="rekening_prodi[{{ $tp->id }}][atas_nama_rekening]" value="{{ $tp->atas_nama_rekening }}" required class="min-h-[36px] px-2.5 py-1 rounded-lg border border-[#C9C5BE] text-xs">
                                    </div>
                                </div>
                            @endforeach
                        @endif
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editTagihanModal = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold cursor-pointer">Simpan</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Sesuaikan Item Mahasiswa -->
            <div x-show="itemModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div @click.outside="itemModal = false" class="w-full max-w-md rounded-2xl bg-white border border-[#C9C5BE] p-6 shadow-xl space-y-4">
                    <h3 class="text-base font-bold text-[#191919]">Sesuaikan Item: <span x-text="itemNama"></span></h3>
                    <form method="POST" :action="itemAction" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <template x-for="(it, idx) in itemList" :key="'mi-' + idx">
                            <div class="grid grid-cols-12 gap-2 items-center">
                                <input type="text" :name="'items[' + idx + '][nama_item]'" x-model="it.nama_item" required class="col-span-7 min-h-[38px] px-2.5 py-1.5 rounded-xl border border-[#C9C5BE] text-xs">
                                <input type="number" min="1" :name="'items[' + idx + '][nominal]'" x-model="it.nominal" required class="col-span-4 min-h-[38px] px-2.5 py-1.5 rounded-xl border border-[#C9C5BE] text-xs">
                                <button type="button" x-show="itemList.length > 1" @click="itemList.splice(idx, 1)" class="col-span-1 text-[#B3261E] font-bold cursor-pointer">&times;</button>
                            </div>
                        </template>
                        <button type="button" @click="itemList.push({ nama_item: '', nominal: 0 })" class="text-xs font-bold text-[#191919] underline cursor-pointer">
                            + Tambah Baris Item
                        </button>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="itemModal = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold cursor-pointer">Batal</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold cursor-pointer">Simpan Item</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Modal Batalkan Mahasiswa -->
            <div x-show="batalkanModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div @click.outside="batalkanModal = false" class="w-full max-w-md rounded-2xl bg-white border border-[#C9C5BE] p-6 shadow-xl space-y-4">
                    <h3 class="text-base font-bold text-[#191919]">Batalkan Tagihan: <span x-text="batalkanNama"></span></h3>
                    <form method="POST" :action="batalkanAction" class="space-y-3">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-[#191919] mb-1">Alasan Pembatalan <span class="text-[#BB080B]">*</span></label>
                            <textarea name="alasan" required minlength="3" rows="2" class="w-full px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs"></textarea>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="batalkanModal = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold cursor-pointer">Tutup</button>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#B3261E] text-white text-xs font-bold cursor-pointer">Batalkan Tagihan</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
