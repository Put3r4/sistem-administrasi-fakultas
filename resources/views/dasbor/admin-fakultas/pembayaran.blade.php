<x-layouts.app>
    <x-slot:title>Pencatatan & Verifikasi Pembayaran - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Verifikasi Pembayaran']
        ]
    </x-slot:breadcrumbs>

    <x-judul-halaman 
        judul="Pencatatan & Verifikasi Pembayaran Layanan"
        deskripsi="Rekap terpusat verifikasi pembayaran Remedial, Yudisium, serta Tagihan Praktikum/Skripsi ke rekening resmi FRS UTS."
    />

    <div class="space-y-6" x-data="{
        pengajuanTerpilih: null,
        modalSetujuiBayar: false,
        targetSetujuiBayar: null,
        alasanTolak: '',
        bukaModalTolak(p) {
            this.pengajuanTerpilih = p;
            this.alasanTolak = '';
            window.dispatchEvent(new CustomEvent('buka-modal-tolak-bayar'));
        },
        bukaModalSetujui(p) {
            this.targetSetujuiBayar = p;
            this.modalSetujuiBayar = true;
        }
    }">
        @if(session('sukses'))
            <x-alert tipe="sukses" :pesan="session('sukses')" />
        @endif

        @if($errors->any())
            <x-alert tipe="bahaya" :pesan="$errors->first()" />
        @endif

        <!-- 4 Kartu Statistik Keuangan / Pembayaran -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-kartu-statistik 
                judul="Menunggu Validasi"
                :nilai="(string) $menungguCount"
                satuan="Bukti Bayar"
                keterangan="Perlu verifikasi mutasi rekening"
                :trenPositif="false"
            />
            <x-kartu-statistik 
                judul="Pembayaran Lunas"
                :nilai="(string) $lunasCount"
                satuan="Pengajuan"
                keterangan="Tervalidasi sah masuk rekening"
                :trenPositif="true"
            />
            <x-kartu-statistik 
                judul="Total Dana Masuk"
                :nilai="'Rp ' . number_format($nominalLunasTotal, 0, ',', '.')"
                keterangan="Akumulasi penerimaan terverifikasi"
            />
            <x-kartu-statistik 
                judul="Bukti Bayar Ditolak"
                :nilai="(string) $ditolakCount"
                satuan="Pengajuan"
                keterangan="Nominal kurang / transfer tidak sah"
                :trenPositif="false"
            />
        </div>

        <!-- Tab Sumber: Layanan vs Tagihan -->
        <div class="flex flex-wrap items-center gap-1.5 p-1 rounded-2xl bg-[#F0EDE8] border border-[#C9C5BE]/60 text-xs w-fit">
            <a
                href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'layanan', 'status' => $statusFilter, 'q' => $cari]) }}"
                class="px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ ($sumber ?? 'layanan') === 'layanan' ? 'bg-white text-[#191919] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
            >
                <span>Remedial &amp; Yudisium</span>
                @if(($menungguLayananCount ?? 0) > 0)
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">{{ $menungguLayananCount }}</span>
                @endif
            </a>
            <a
                href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'tagihan', 'q' => $cari]) }}"
                class="px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ ($sumber ?? 'layanan') === 'tagihan' ? 'bg-white text-[#191919] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
            >
                <span>Praktikum &amp; Skripsi</span>
                @if(($menungguTagihanCount ?? 0) > 0)
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">{{ $menungguTagihanCount }}</span>
                @endif
            </a>
        </div>

        @if(($sumber ?? 'layanan') === 'tagihan')
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]/60">
                    <div>
                        <h2 class="text-sm font-bold text-[#191919]">Antrean Tagihan Praktikum &amp; Skripsi</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Verifikasi detail (KRS &amp; bukti transfer) tetap dilakukan di halaman verifikasi tagihan.</p>
                    </div>
                    @if(Route::has('dasbor.tagihan.verifikasi.index'))
                        <a href="{{ route('dasbor.tagihan.verifikasi.index') }}" class="min-h-[38px] inline-flex items-center px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold">
                            Buka Antrean Lengkap →
                        </a>
                    @endif
                </div>

                <x-tabel>
                    <x-slot:header>
                        <tr>
                            <th class="px-4 py-3 text-left">Mahasiswa</th>
                            <th class="px-4 py-3 text-left">Tagihan</th>
                            <th class="px-4 py-3 text-left">Nominal</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </x-slot:header>
                    @forelse(($antreanTagihan ?? collect()) as $tm)
                        <tr class="hover:bg-neutral-50/80 transition-colors">
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-xs text-[#191919]">{{ $tm->user?->nama }}</p>
                                <p class="text-[11px] text-neutral-500 font-mono">{{ $tm->user?->profilMahasiswa?->nim ?? '-' }}</p>
                                <p class="text-[10px] text-neutral-400">{{ $tm->tagihanProdi?->prodi?->nama ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $tm->tagihan?->kategori?->badgeClass() }}">
                                    {{ $tm->tagihan?->kategori?->label() }}
                                </span>
                                <p class="font-semibold text-xs text-[#191919] mt-1">{{ $tm->tagihan?->judul }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <p class="font-bold text-xs text-[#191919]">Rp {{ number_format((int) $tm->nominal_total, 0, ',', '.') }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $tm->status->badgeClass() }}">
                                    {{ $tm->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <a
                                    href="{{ route('dasbor.tagihan.verifikasi.show', $tm) }}"
                                    class="min-h-[36px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white text-xs font-semibold"
                                >
                                    Periksa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-xs text-neutral-500 italic">
                                Tidak ada antrean tagihan Praktikum/Skripsi yang menunggu verifikasi.
                            </td>
                        </tr>
                    @endforelse
                </x-tabel>
            </div>
        @else
        <!-- Filter & Antrean Pembayaran Layanan -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-[#C9C5BE]">
                <!-- Tab Filter Status -->
                <div class="flex flex-wrap items-center gap-1.5 p-1 rounded-2xl bg-[#F0EDE8] border border-[#C9C5BE]/60 text-xs">
                    <a 
                        href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'layanan', 'status' => 'semua', 'q' => $cari]) }}" 
                        class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $statusFilter === 'semua' ? 'bg-white text-[#191919] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
                    >
                        Semua Status
                    </a>
                    <a 
                        href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'layanan', 'status' => 'menunggu', 'q' => $cari]) }}" 
                        class="px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ $statusFilter === 'menunggu' ? 'bg-white text-[#945B00] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
                    >
                        <span>Menunggu Validasi</span>
                        @if(($menungguLayananCount ?? $menungguCount) > 0)
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">{{ $menungguLayananCount ?? $menungguCount }}</span>
                        @endif
                    </a>
                    <a 
                        href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'layanan', 'status' => 'lunas', 'q' => $cari]) }}" 
                        class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $statusFilter === 'lunas' ? 'bg-white text-[#1E6B37] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
                    >
                        Lunas
                    </a>
                    <a 
                        href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'layanan', 'status' => 'ditolak', 'q' => $cari]) }}" 
                        class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $statusFilter === 'ditolak' ? 'bg-white text-[#BB080B] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
                    >
                        Ditolak / Revisi
                    </a>
                </div>

                <!-- Form Pencarian -->
                <form action="{{ route('dasbor.admin-fakultas.pembayaran') }}" method="GET" class="flex items-center gap-2">
                    <input type="hidden" name="sumber" value="layanan">
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                    <div class="relative">
                        <input 
                            type="text" 
                            name="q" 
                            value="{{ $cari }}" 
                            placeholder="Cari Tiket / Nama / NIM..." 
                            class="min-h-[38px] pl-9 pr-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                        <svg class="w-4 h-4 text-neutral-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <button type="submit" class="min-h-[38px] px-3.5 py-1.5 rounded-xl bg-[#191919] text-white text-xs font-semibold hover:bg-neutral-800 transition-colors">
                        Cari
                    </button>
                    @if($cari)
                        <a href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'layanan', 'status' => $statusFilter]) }}" class="text-xs text-neutral-500 hover:text-[#BB080B]">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <!-- Tabel Antrean Pembayaran -->
            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Nomor Tiket & Layanan</th>
                        <th class="px-4 py-3 text-left">Mahasiswa Pemohon</th>
                        <th class="px-4 py-3 text-left">Rincian Biaya</th>
                        <th class="px-4 py-3 text-left">Bukti Transfer</th>
                        <th class="px-4 py-3 text-left">Status Verifikasi</th>
                        <th class="px-4 py-3 text-right">Aksi Keputusan</th>
                    </tr>
                </x-slot:header>

                @forelse($daftarPengajuan as $p)
                    @php
                        $syaratBayar = $p->statusPersyaratan->first(fn ($sp) => str_contains($sp->persyaratan?->kode_slot ?? '', 'bayar'));
                        $berkasBayar = $p->berkas->first(fn ($b) => str_contains($b->persyaratan?->kode_slot ?? '', 'bayar'));
                        $statusEnum = $syaratBayar?->status;

                        $nominal = (int) ($p->kolom_kustom['nominal_bayar'] ?? data_get($p->snapshot_data, 'data_form.nominal_bayar', 0));
                        $totalSks = (int) ($p->kolom_kustom['total_sks'] ?? data_get($p->snapshot_data, 'data_form.total_sks', 0));
                        if ($nominal === 0 && $totalSks > 0) {
                            $nominal = \App\Services\PengajuanService::hitungBiayaRemedial($totalSks);
                        }
                        if ($nominal === 0 && in_array($p->layanan?->kode, ['15_16'], true)) {
                            $nominal = 500000;
                        }
                    @endphp
                    <tr class="hover:bg-neutral-50/80 transition-colors">
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span class="font-mono text-xs font-extrabold text-[#191919] block">{{ $p->nomor_tiket }}</span>
                            <span class="text-[11px] text-neutral-500">{{ $p->layanan->nama }}</span>
                            <span class="text-[10px] text-neutral-400 block tabular-nums">{{ $p->created_at->format('d/m/Y · H.i') }} WITA</span>
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="font-bold text-xs text-[#191919]">{{ $p->user->nama }}</p>
                            <p class="text-[11px] text-neutral-500 font-mono">{{ $p->user->profilMahasiswa?->nim ?? '-' }}</p>
                            <p class="text-[10px] text-neutral-400">{{ $p->user->profilMahasiswa?->prodi?->nama ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <p class="font-bold text-xs text-[#191919]">
                                Rp {{ number_format($nominal, 0, ',', '.') }}
                            </p>
                            @if($totalSks > 0)
                                <p class="text-[11px] text-neutral-500">{{ $totalSks }} SKS (Rp 75.000 / SKS)</p>
                            @endif
                            <p class="text-[10px] text-neutral-400 font-mono">Rek: Mandiri 610007663755</p>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($berkasBayar)
                                <a 
                                    href="{{ route('berkas.lihat', $berkasBayar->id) }}" 
                                    target="_blank" 
                                    class="min-h-[36px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors shadow-2xs"
                                >
                                    <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Lihat Slip Bank</span>
                                </a>
                            @else
                                <span class="text-xs text-neutral-400 italic">Belum diunggah</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($statusEnum === \App\Enums\StatusPersyaratan::Sesuai)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#1E6B37]/10 text-[#1E6B37] border border-[#1E6B37]/25">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#1E6B37]"></span>
                                    <span>Lunas Sah</span>
                                </span>
                            @elseif($statusEnum === \App\Enums\StatusPersyaratan::Ditolak)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#BB080B]/10 text-[#BB080B] border border-[#BB080B]/25">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#BB080B]"></span>
                                    <span>Perlu Revisi</span>
                                </span>
                                @if($syaratBayar?->catatan_revisi)
                                    <p class="text-[10px] text-[#BB080B] mt-1 max-w-xs truncate" title="{{ $syaratBayar->catatan_revisi }}">
                                        {{ $syaratBayar->catatan_revisi }}
                                    </p>
                                @endif
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#945B00] animate-pulse"></span>
                                    <span>Menunggu Validasi</span>
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                @if($statusEnum !== \App\Enums\StatusPersyaratan::Sesuai)
                                    <!-- Tombol Tolak Bukti Bayar -->
                                    <button 
                                        type="button" 
                                        @click="bukaModalTolak({{ json_encode(['id' => $p->id, 'tiket' => $p->nomor_tiket, 'nama' => $p->user->nama]) }})" 
                                        class="min-h-[36px] px-3 py-1.5 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors"
                                    >
                                        Tolak
                                    </button>
                                    <!-- Tombol Konfirmasi Lunas -->
                                    <button 
                                        type="button" 
                                        @click="bukaModalSetujui({{ json_encode(['id' => $p->id, 'tiket' => $p->nomor_tiket, 'nama' => $p->user->nama]) }})" 
                                        class="min-h-[36px] px-3.5 py-1.5 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white text-xs font-semibold transition-colors shadow-2xs"
                                    >
                                        Verifikasi Lunas
                                    </button>
                                @else
                                    <span class="text-xs text-[#1E6B37] font-semibold flex items-center gap-1">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                        <span>Terverifikasi</span>
                                    </span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-xs text-neutral-500 italic">
                            Tidak ada antrean pembayaran yang cocok dengan kriteria pencarian.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            <div id="paginasi-pembayaran" class="pt-2">
                {{ $daftarPengajuan->links() }}
            </div>
        </div>
        @endif

        <!-- Modal Tolak Bukti Bayar -->
        <x-modal nama="tolak-bayar" judul="Tolak Bukti Pembayaran" ukuran="md">
            <form 
                :action="'/dasbor/admin-fakultas/pembayaran/' + (pengajuanTerpilih ? pengajuanTerpilih.id : '') + '/tolak'" 
                method="POST" 
                class="space-y-4"
            >
                @csrf
                <div class="p-3.5 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00] space-y-1">
                    <p class="font-bold">Penolakan Bukti Transfer</p>
                    <p>Pengajuan: <span class="font-mono font-bold" x-text="pengajuanTerpilih ? pengajuanTerpilih.tiket : ''"></span> &middot; <span x-text="pengajuanTerpilih ? pengajuanTerpilih.nama : ''"></span></p>
                    <p class="text-[11px] text-neutral-600">Pemohon akan menerima notifikasi lonceng dan diwajibkan mengunggah ulang bukti transfer yang sah.</p>
                </div>

                <div class="space-y-1.5">
                    <label for="alasan_penolakan" class="block text-xs font-bold text-[#191919]">
                        Alasan Penolakan / Catatan Perbaikan <span class="text-[#BB080B]">* Wajib (Min. 5 Karakter)</span>
                    </label>
                    <textarea 
                        name="alasan_penolakan" 
                        id="alasan_penolakan" 
                        rows="3" 
                        required 
                        minlength="5"
                        maxlength="500"
                        x-model="alasanTolak" 
                        placeholder="Contoh: Nominal transfer kurang dari Rp 450.000, struk tidak terbaca, atau nomor rekening tujuan salah." 
                        class="w-full rounded-xl border border-[#C9C5BE] p-3 text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    ></textarea>
                    <div class="flex items-center justify-between text-[11px]">
                        <span
                            :class="alasanTolak.trim().length > 0 && alasanTolak.trim().length < 5 ? 'text-[#BB080B] font-semibold' : (alasanTolak.trim().length >= 5 ? 'text-[#1E6B37] font-semibold' : 'text-neutral-500')"
                            x-text="alasanTolak.trim().length < 5 ? 'Minimal 5 karakter (tidak termasuk spasi).' : 'Alasan penolakan memenuhi panjang minimal.'"
                        ></span>
                        <span class="font-mono tabular-nums text-neutral-500" x-text="alasanTolak.trim().length + '/500 karakter'"></span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#C9C5BE]">
                    <button 
                        type="button" 
                        onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tolak-bayar'))" 
                        class="px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold text-[#191919] hover:bg-[#F0EDE8]"
                    >
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        :disabled="alasanTolak.trim().length < 5"
                        class="px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] disabled:opacity-50 disabled:cursor-not-allowed transition-all shadow-2xs"
                    >
                        Kirim Penolakan
                    </button>
                </div>
            </form>
        </x-modal>

        <!-- Modal Konfirmasi Persetujuan Pembayaran (Ya / Tidak) -->
        <div x-show="modalSetujuiBayar" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs">
            <div @click.away="modalSetujuiBayar = false" class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                <h3 class="text-sm font-bold text-[#191919]">Konfirmasi Verifikasi Pembayaran</h3>
                <p class="text-xs text-neutral-600 leading-relaxed">
                    Apakah Anda yakin ingin memverifikasi lunas pembayaran tiket
                    <span class="font-mono font-bold text-[#191919]" x-text="targetSetujuiBayar ? targetSetujuiBayar.tiket : ''"></span>
                    atas nama <span class="font-bold text-[#191919]" x-text="targetSetujuiBayar ? targetSetujuiBayar.nama : ''"></span>?
                </p>
                <form 
                    :action="'/dasbor/admin-fakultas/pembayaran/' + (targetSetujuiBayar ? targetSetujuiBayar.id : '') + '/verifikasi'" 
                    method="POST" 
                    class="flex items-center justify-end gap-2 pt-2"
                >
                    @csrf
                    <button type="button" @click="modalSetujuiBayar = false" class="min-h-[40px] px-4 py-1.5 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 font-semibold hover:bg-[#F0EDE8] transition-colors">
                        Tidak
                    </button>
                    <button type="submit" class="min-h-[40px] px-5 py-1.5 text-xs rounded-xl bg-[#1E6B37] text-white font-bold hover:bg-[#165129] transition-colors">
                        Ya
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
