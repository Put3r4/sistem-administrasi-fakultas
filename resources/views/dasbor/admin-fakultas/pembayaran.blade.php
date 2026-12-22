<x-layouts.app>
    <x-slot:title>Pencatatan & Verifikasi Pembayaran - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Verifikasi Pembayaran']
        ]
    </x-slot:breadcrumbs>

    <x-judul-halaman judul="Pencatatan & Verifikasi Pembayaran Layanan">
        <x-slot:aksi>
            <div class="flex flex-wrap items-center gap-2">
                @if(auth()->user()?->punyaPeran(\App\Enums\PeranKode::SuperAdmin))
                    <a
                        href="{{ route('dasbor.super-admin.pengaturan-sistem') }}"
                        class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-[#191919] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <svg class="w-4 h-4 shrink-0 text-[#66625C]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span>Atur Biaya &amp; Rekening</span>
                    </a>
                @endif
                <div x-data="{ eksporTerbuka: false }" class="relative">
                <button
                    type="button"
                    @click="eksporTerbuka = !eksporTerbuka"
                    class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-[#1E6B37] bg-[#EAF5ED] hover:bg-[#D9EFE0] text-[#1E6B37] text-xs font-bold transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <span>Unduh Excel (.xlsx)</span>
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div
                    x-show="eksporTerbuka"
                    x-cloak
                    @click.outside="eksporTerbuka = false"
                    class="absolute right-0 mt-1.5 w-72 rounded-xl bg-white border border-[#C9C5BE] shadow-lg py-1.5 z-30 text-xs"
                >
                    <a
                        href="{{ route('dasbor.admin-fakultas.pembayaran.ekspor', array_filter(['scope' => 'semua', 'q' => $cari])) }}"
                        class="block px-3.5 py-2.5 hover:bg-[#F0EDE8] text-[#191919]"
                    >
                        <span class="font-bold block">Semua Sumber Dana (Layanan &amp; Tagihan)</span>
                        <span class="text-[11px] text-[#66625C]">Ringkasan sumber dana + rincian lengkap</span>
                    </a>
                    <a
                        href="{{ route('dasbor.admin-fakultas.pembayaran.ekspor', array_filter(['scope' => 'layanan', 'layanan' => $layananFilter, 'status' => $statusFilter, 'q' => $cari])) }}"
                        class="block px-3.5 py-2.5 hover:bg-[#F0EDE8] text-[#191919] border-t border-[#E2DFD9]"
                    >
                        <span class="font-semibold block">Pembayaran Layanan (Sesuai Filter)</span>
                        <span class="text-[11px] text-[#66625C]">Cuti, Aktif Kembali, Remedial &amp; Yudisium</span>
                    </a>
                    <a
                        href="{{ route('dasbor.admin-fakultas.pembayaran.ekspor', array_filter(['scope' => 'cuti', 'status' => $statusFilter, 'q' => $cari])) }}"
                        class="block px-3.5 py-2 hover:bg-[#F0EDE8] text-[#191919]"
                    >
                        Cuti Akademik (25% SPP)
                    </a>
                    <a
                        href="{{ route('dasbor.admin-fakultas.pembayaran.ekspor', array_filter(['scope' => 'aktif_kembali', 'status' => $statusFilter, 'q' => $cari])) }}"
                        class="block px-3.5 py-2 hover:bg-[#F0EDE8] text-[#191919]"
                    >
                        Aktif Kuliah Kembali (SPP Daftar Ulang)
                    </a>
                    <a
                        href="{{ route('dasbor.admin-fakultas.pembayaran.ekspor', array_filter(['scope' => 'tagihan', 'q' => $cari])) }}"
                        class="block px-3.5 py-2 hover:bg-[#F0EDE8] text-[#191919] border-t border-[#E2DFD9]"
                    >
                        Tagihan Praktikum &amp; Skripsi
                    </a>
                </div>
            </div>
            </div>
        </x-slot:aksi>
    </x-judul-halaman>

    <div
        class="space-y-6"
        x-data="{
            pengajuanTerpilih: null,
            modalSetujuiBayar: false,
            targetSetujuiBayar: null,
            nominalBayar: '',
            catatanBayar: '',
            modalUbahNominal: false,
            targetUbahNominal: null,
            nominalUbah: '',
            alasanKoreksi: '',
            catatanUbah: '',
            alasanTolak: '',
            bukaModalTolak(p) {
                this.pengajuanTerpilih = p;
                this.alasanTolak = '';
                window.dispatchEvent(new CustomEvent('buka-modal-tolak-bayar'));
            },
            bukaModalSetujui(p) {
                this.targetSetujuiBayar = p;
                this.nominalBayar = p.nominal && Number(p.nominal) > 0 ? String(p.nominal) : '';
                this.catatanBayar = p.catatan || '';
                this.modalSetujuiBayar = true;
                this.$nextTick(() => {
                    this.$refs.inputNominalVerifikasi?.focus();
                });
            },
            bukaModalNominal(p) {
                this.targetUbahNominal = p;
                this.nominalUbah = p.nominal && Number(p.nominal) > 0 ? String(p.nominal) : '';
                this.alasanKoreksi = '';
                this.catatanUbah = p.catatan || '';
                this.modalUbahNominal = true;
                this.$nextTick(() => {
                    this.$refs.inputNominalUbah?.focus();
                });
            },
            nominalValid(nilai) {
                const angka = Number(nilai);
                return Number.isInteger(angka) && angka >= 1;
            },
            formatRupiah(nilai) {
                const angka = Number(nilai);
                if (!Number.isFinite(angka) || angka <= 0) {
                    return 'Rp 0';
                }
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.floor(angka));
            }
        }"
        @keydown.escape.window="modalSetujuiBayar = false; modalUbahNominal = false"
    >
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
                href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => $statusFilter, 'layanan' => $layananFilter, 'q' => $cari])) }}"
                class="min-h-[40px] px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ ($sumber ?? 'layanan') === 'layanan' ? 'bg-white text-[#191919] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
            >
                <span>Cuti, Remedial &amp; Yudisium</span>
                @if(($menungguLayananCount ?? 0) > 0)
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0] tabular-nums">{{ $menungguLayananCount }}</span>
                @endif
            </a>
            <a
                href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'tagihan', 'q' => $cari])) }}"
                class="min-h-[40px] px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ ($sumber ?? 'layanan') === 'tagihan' ? 'bg-white text-[#191919] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
            >
                <span>Praktikum &amp; Skripsi</span>
                @if(($menungguTagihanCount ?? 0) > 0)
                    <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0] tabular-nums">{{ $menungguTagihanCount }}</span>
                @endif
            </a>
        </div>

        @if(($sumber ?? 'layanan') === 'tagihan')
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]/60">
                    <div>
                        <h2 class="text-sm font-bold text-[#191919]">Antrean Tagihan Praktikum &amp; Skripsi</h2>
                    </div>
                    @if(Route::has('dasbor.tagihan.verifikasi.index'))
                        <a href="{{ route('dasbor.tagihan.verifikasi.index') }}" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold">
                            Buka Antrean Lengkap &rarr;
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
                                <p class="font-bold text-xs text-[#191919] tabular-nums">Rp {{ number_format((int) $tm->nominal_total, 0, ',', '.') }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $tm->status->badgeClass() }}">
                                    {{ $tm->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <a
                                    href="{{ route('dasbor.tagihan.verifikasi.show', $tm) }}"
                                    class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-[#191919] hover:bg-neutral-800 text-white text-xs font-semibold"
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
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-4 border-b border-[#C9C5BE]">
                <!-- Tab Filter Status -->
                <div class="flex flex-wrap items-center gap-1.5 p-1 rounded-2xl bg-[#F0EDE8] border border-[#C9C5BE]/60 text-xs w-fit">
                    <a 
                        href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => 'semua', 'layanan' => $layananFilter !== 'semua' ? $layananFilter : null, 'q' => $cari])) }}" 
                        class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $statusFilter === 'semua' ? 'bg-white text-[#191919] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
                    >
                        Semua Status
                    </a>
                    <a 
                        href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => 'menunggu', 'layanan' => $layananFilter !== 'semua' ? $layananFilter : null, 'q' => $cari])) }}" 
                        class="px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ $statusFilter === 'menunggu' ? 'bg-white text-[#945B00] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
                    >
                        <span>Menunggu Validasi</span>
                        @if(($menungguLayananCount ?? $menungguCount) > 0)
                            <span class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0] tabular-nums">{{ $menungguLayananCount ?? $menungguCount }}</span>
                        @endif
                    </a>
                    <a 
                        href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => 'lunas', 'layanan' => $layananFilter !== 'semua' ? $layananFilter : null, 'q' => $cari])) }}" 
                        class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $statusFilter === 'lunas' ? 'bg-white text-[#1E6B37] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
                    >
                        Lunas
                    </a>
                    <a 
                        href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => 'ditolak', 'layanan' => $layananFilter !== 'semua' ? $layananFilter : null, 'q' => $cari])) }}" 
                        class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $statusFilter === 'ditolak' ? 'bg-white text-[#BB080B] shadow-2xs' : 'text-neutral-600 hover:text-[#191919]' }}"
                    >
                        Ditolak / Revisi
                    </a>
                </div>

                <!-- Form Filter Layanan & Pencarian -->
                <form action="{{ route('dasbor.admin-fakultas.pembayaran') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="sumber" value="layanan">
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                    <select
                        name="layanan"
                        aria-label="Filter Sumber Dana"
                        onchange="this.form.submit()"
                        class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                        <option value="semua" @selected(($layananFilter ?? 'semua') === 'semua')>Semua Sumber Dana</option>
                        <option value="cuti" @selected(($layananFilter ?? 'semua') === 'cuti')>Cuti Akademik (25% SPP)</option>
                        <option value="aktif_kembali" @selected(($layananFilter ?? 'semua') === 'aktif_kembali')>Aktif Kuliah Kembali (SPP)</option>
                        <option value="remedial" @selected(($layananFilter ?? 'semua') === 'remedial')>Ujian Remedial</option>
                        <option value="yudisium" @selected(($layananFilter ?? 'semua') === 'yudisium')>Yudisium</option>
                    </select>
                    <div class="relative">
                        <input 
                            type="text" 
                            name="q" 
                            value="{{ $cari }}" 
                            placeholder="Cari Tiket / Nama / NIM..." 
                            class="min-h-[40px] pl-9 pr-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                        <svg class="w-4 h-4 text-neutral-400 absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <button type="submit" class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#191919] text-white text-xs font-semibold hover:bg-neutral-800 transition-colors cursor-pointer">
                        Filter
                    </button>
                    @if($cari || ($layananFilter ?? 'semua') !== 'semua')
                        <a href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'layanan', 'status' => $statusFilter]) }}" class="text-xs font-semibold text-neutral-500 hover:text-[#BB080B] px-1">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            <!-- Tabel Antrean Pembayaran -->
            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Nomor Tiket &amp; Sumber Dana</th>
                        <th class="px-4 py-3 text-left">Mahasiswa Pemohon</th>
                        <th class="px-4 py-3 text-left">Rincian Biaya</th>
                        <th class="px-4 py-3 text-left">Bukti Transfer</th>
                        <th class="px-4 py-3 text-left">Status Verifikasi</th>
                        <th class="px-4 py-3 text-right">Aksi Keputusan</th>
                    </tr>
                </x-slot:header>

                @forelse($daftarPengajuan as $p)
                    @php
                        $syaratBayar = $pembayaranService->temukanStatusSyaratBayar($p);
                        $berkasBayar = $pembayaranService->berkasBayar($p);
                        $statusEnum = $syaratBayar?->status;
                        $kodeLayanan = $p->layanan?->kode;
                        $slugLayanan = $p->layanan?->slug;

                        $nominal = $pembayaranService->nominalPembayaran($p);
                        $totalSks = $pembayaranService->totalSksRemedial($p);
                        $sumberDana = $pembayaranService->labelSumberDana($p);
                        $rekeningTujuan = $pembayaranService->rekeningTujuanTampil($p);
                        $catatanPembayaran = $pembayaranService->catatanPembayaran($p);
                        $wajibInputManual = $pembayaranService->wajibInputNominalManual($p);
                        $berkasUrl = $berkasBayar ? route('berkas.lihat', $berkasBayar->id) : null;

                        $badgeSumberClass = match (true) {
                            $kodeLayanan === '10' || $slugLayanan === 'cuti-akademik' => 'bg-[#FEF7E8] text-[#945B00] border-[#F7DCB0]',
                            $kodeLayanan === '11' || $slugLayanan === 'aktif-kuliah-kembali' => 'bg-[#EBF3FC] text-[#1B4D89] border-[#BCD8FA]',
                            $kodeLayanan === '15_16' || $slugLayanan === 'yudisium' => 'bg-[#F5EEF8] text-[#6B21A8] border-[#DFC7EC]',
                            default => 'bg-[#F0EDE8] text-[#403E3B] border-[#C9C5BE]',
                        };
                    @endphp
                    <tr class="hover:bg-neutral-50/80 transition-colors">
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span class="font-mono text-xs font-extrabold text-[#191919] block">{{ $p->nomor_tiket }}</span>
                            <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeSumberClass }}">
                                {{ $sumberDana }}
                            </span>
                            <span class="text-[10px] text-neutral-400 block mt-1 tabular-nums">{{ $p->created_at->format('d/m/Y · H.i') }} WITA</span>
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="font-bold text-xs text-[#191919]">{{ $p->user?->nama ?? '-' }}</p>
                            <p class="text-[11px] text-neutral-500 font-mono">{{ $p->user?->profilMahasiswa?->nim ?? '-' }}</p>
                            <p class="text-[10px] text-neutral-400">{{ $p->user?->profilMahasiswa?->prodi?->nama ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($nominal > 0)
                                <p class="font-bold text-xs text-[#191919] tabular-nums">
                                    Rp {{ number_format($nominal, 0, ',', '.') }}
                                </p>
                                @if($totalSks > 0)
                                    <p class="text-[11px] text-neutral-500">{{ $totalSks }} SKS (Rp 75.000 / SKS)</p>
                                @elseif($kodeLayanan === '10' || $slugLayanan === 'cuti-akademik')
                                    <p class="text-[11px] text-neutral-500">Registrasi Cuti 25% SPP</p>
                                @elseif($kodeLayanan === '11' || $slugLayanan === 'aktif-kuliah-kembali')
                                    <p class="text-[11px] text-neutral-500">SPP Daftar Ulang</p>
                                @endif
                            @else
                                <p class="font-bold text-xs text-[#945B00]">Belum diinput</p>
                                <p class="text-[11px] text-neutral-500">
                                    {{ ($kodeLayanan === '10' || $slugLayanan === 'cuti-akademik') ? '25% SPP · Diisi saat verifikasi' : 'Nominal diisi saat verifikasi' }}
                                </p>
                            @endif

                            @if($rekeningTujuan)
                                <p class="text-[10px] text-neutral-400 font-mono">Rek: {{ $rekeningTujuan }}</p>
                            @endif

                            @if($catatanPembayaran)
                                <p class="text-[10px] text-[#403E3B] mt-0.5 max-w-xs truncate" title="{{ $catatanPembayaran }}">
                                    {{ $catatanPembayaran }}
                                </p>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($berkasBayar)
                                <a 
                                    href="{{ $berkasUrl }}" 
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
                                        @click="bukaModalTolak({{ json_encode(['id' => $p->id, 'tiket' => $p->nomor_tiket, 'nama' => $p->user?->nama ?? '-']) }})" 
                                        class="min-h-[36px] px-3 py-1.5 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors cursor-pointer"
                                    >
                                        Tolak
                                    </button>
                                    <!-- Tombol Konfirmasi Lunas -->
                                    <button 
                                        type="button" 
                                        @click="bukaModalSetujui({{ json_encode([
                                            'id' => $p->id,
                                            'tiket' => $p->nomor_tiket,
                                            'nama' => $p->user?->nama ?? '-',
                                            'sumberDana' => $sumberDana,
                                            'nominal' => $nominal,
                                            'wajibInputManual' => $wajibInputManual,
                                            'berkasUrl' => $berkasUrl,
                                            'catatan' => $catatanPembayaran,
                                        ]) }})" 
                                        class="min-h-[36px] px-3.5 py-1.5 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white text-xs font-semibold transition-colors shadow-2xs cursor-pointer"
                                    >
                                        Verifikasi Lunas
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        @click="bukaModalNominal({{ json_encode([
                                            'id' => $p->id,
                                            'tiket' => $p->nomor_tiket,
                                            'nama' => $p->user?->nama ?? '-',
                                            'sumberDana' => $sumberDana,
                                            'nominal' => $nominal,
                                            'berkasUrl' => $berkasUrl,
                                            'catatan' => $catatanPembayaran,
                                        ]) }})"
                                        class="min-h-[36px] px-3 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $nominal === 0 ? 'border border-[#945B00] bg-[#FEF7E8] text-[#945B00] hover:bg-[#FDEFC7]' : 'border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#F0EDE8]' }}"
                                    >
                                        {{ $nominal === 0 ? 'Input Nominal' : 'Ubah Nominal' }}
                                    </button>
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
                    <p class="text-[11px] text-neutral-600">Pemohon akan menerima notifikasi lonceng dan diwajibkan mengunggah ulang bukti transfer valid.</p>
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

        <!-- Modal Konfirmasi Persetujuan Pembayaran + Input Nominal Masuk -->
        <div
            x-show="modalSetujuiBayar"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-modal-verifikasi-bayar"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#191919]/60 backdrop-blur-2xs"
        >
            <div @click.away="modalSetujuiBayar = false" class="bg-white border border-[#C9C5BE] rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="judul-modal-verifikasi-bayar" class="text-base font-bold text-[#191919]">Konfirmasi Verifikasi Pembayaran</h3>
                        <p class="text-xs text-[#66625C] mt-0.5">Masukkan nominal transfer yang sah sebelum mengonfirmasi pelunasan.</p>
                    </div>
                    <button
                        type="button"
                        @click="modalSetujuiBayar = false"
                        aria-label="Tutup Modal Verifikasi Pembayaran"
                        class="p-1.5 rounded-lg text-neutral-500 hover:text-[#191919] hover:bg-[#F0EDE8] cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F0EDE8]/70 border border-[#C9C5BE] text-xs space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono font-bold text-[#191919]" x-text="targetSetujuiBayar ? targetSetujuiBayar.tiket : ''"></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white border border-[#C9C5BE] text-[#191919]" x-text="targetSetujuiBayar ? targetSetujuiBayar.sumberDana : ''"></span>
                    </div>
                    <p class="text-[#403E3B]">
                        Mahasiswa: <strong class="text-[#191919]" x-text="targetSetujuiBayar ? targetSetujuiBayar.nama : ''"></strong>
                    </p>
                    <template x-if="targetSetujuiBayar && targetSetujuiBayar.berkasUrl">
                        <div class="pt-1">
                            <a
                                :href="targetSetujuiBayar.berkasUrl"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#BB080B] hover:underline"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                <span>Buka Slip Transfer di Tab Baru</span>
                            </a>
                        </div>
                    </template>
                </div>

                <form 
                    :action="'/dasbor/admin-fakultas/pembayaran/' + (targetSetujuiBayar ? targetSetujuiBayar.id : '') + '/verifikasi'" 
                    method="POST" 
                    class="space-y-4"
                >
                    @csrf
                    <div class="space-y-1.5">
                        <label for="nominal_bayar_verifikasi" class="block text-xs font-bold text-[#191919]">
                            Nominal Uang Masuk (Rp) <span class="text-[#BB080B]">*</span>
                        </label>
                        <input
                            x-ref="inputNominalVerifikasi"
                            type="number"
                            id="nominal_bayar_verifikasi"
                            name="nominal_bayar"
                            min="1"
                            step="1"
                            inputmode="numeric"
                            required
                            x-model="nominalBayar"
                            placeholder="Contoh: 750000"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-sm font-bold text-[#191919] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#1E6B37]"
                        >
                        <div class="flex items-center justify-between gap-2 text-[11px]">
                            <span
                                :class="nominalValid(nominalBayar) ? 'text-[#1E6B37] font-semibold tabular-nums' : 'text-[#945B00] font-medium'"
                                x-text="nominalValid(nominalBayar) ? ('Terbaca: ' + formatRupiah(nominalBayar)) : 'Isi nominal transfer minimal Rp 1.'"
                            ></span>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="catatan_pembayaran_verifikasi" class="block text-xs font-bold text-[#191919]">
                            Catatan Verifikasi (Opsional)
                        </label>
                        <input
                            type="text"
                            id="catatan_pembayaran_verifikasi"
                            name="catatan_pembayaran"
                            maxlength="500"
                            x-model="catatanBayar"
                            placeholder="Contoh: Transfer Mandiri 25% SPP / Kwitansi BAUK"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#1E6B37]"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#C9C5BE]">
                        <button type="button" @click="modalSetujuiBayar = false" class="min-h-[44px] px-4 py-2 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 font-semibold hover:bg-[#F0EDE8] transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!nominalValid(nominalBayar)"
                            class="min-h-[44px] px-5 py-2 text-xs rounded-xl bg-[#1E6B37] text-white font-bold hover:bg-[#165129] disabled:opacity-50 disabled:cursor-not-allowed transition-colors cursor-pointer"
                        >
                            Verifikasi Lunas
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Input / Perbarui Nominal Pembayaran (Untuk Status Lunas Sah) -->
        <div
            x-show="modalUbahNominal"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-modal-ubah-nominal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#191919]/60 backdrop-blur-2xs"
        >
            <div @click.away="modalUbahNominal = false" class="bg-white border border-[#C9C5BE] rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="judul-modal-ubah-nominal" class="text-base font-bold text-[#191919]" x-text="targetUbahNominal && Number(targetUbahNominal.nominal || 0) === 0 ? 'Input Nominal Pembayaran' : 'Ubah Nominal Pembayaran'"></h3>
                        <p class="text-xs text-[#66625C] mt-0.5">Setiap perubahan nominal tercatat pada linimasa pengajuan dan audit log.</p>
                    </div>
                    <button
                        type="button"
                        @click="modalUbahNominal = false"
                        aria-label="Tutup Modal Nominal Pembayaran"
                        class="p-1.5 rounded-lg text-neutral-500 hover:text-[#191919] hover:bg-[#F0EDE8] cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-3.5 rounded-xl bg-[#F0EDE8]/70 border border-[#C9C5BE] text-xs space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono font-bold text-[#191919]" x-text="targetUbahNominal ? targetUbahNominal.tiket : ''"></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white border border-[#C9C5BE] text-[#191919]" x-text="targetUbahNominal ? targetUbahNominal.sumberDana : ''"></span>
                    </div>
                    <p class="text-[#403E3B]">
                        Mahasiswa: <strong class="text-[#191919]" x-text="targetUbahNominal ? targetUbahNominal.nama : ''"></strong>
                    </p>
                    <p class="text-[#403E3B]">
                        Nominal Saat Ini:
                        <strong class="text-[#191919] tabular-nums" x-text="targetUbahNominal && Number(targetUbahNominal.nominal || 0) > 0 ? formatRupiah(targetUbahNominal.nominal) : 'Belum diinput'"></strong>
                    </p>
                    <template x-if="targetUbahNominal && targetUbahNominal.berkasUrl">
                        <div class="pt-1">
                            <a
                                :href="targetUbahNominal.berkasUrl"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#BB080B] hover:underline"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                <span>Buka Slip Transfer di Tab Baru</span>
                            </a>
                        </div>
                    </template>
                </div>

                <form
                    :action="'/dasbor/admin-fakultas/pembayaran/' + (targetUbahNominal ? targetUbahNominal.id : '') + '/nominal'"
                    method="POST"
                    class="space-y-4"
                >
                    @csrf
                    <div class="space-y-1.5">
                        <label for="nominal_bayar_ubah" class="block text-xs font-bold text-[#191919]">
                            Nominal Uang Masuk (Rp) <span class="text-[#BB080B]">*</span>
                        </label>
                        <input
                            x-ref="inputNominalUbah"
                            type="number"
                            id="nominal_bayar_ubah"
                            name="nominal_bayar"
                            min="1"
                            step="1"
                            inputmode="numeric"
                            required
                            x-model="nominalUbah"
                            placeholder="Contoh: 750000"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-sm font-bold text-[#191919] tabular-nums focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                        <span
                            class="block text-[11px]"
                            :class="nominalValid(nominalUbah) ? 'text-[#1E6B37] font-semibold tabular-nums' : 'text-[#945B00] font-medium'"
                            x-text="nominalValid(nominalUbah) ? ('Terbaca: ' + formatRupiah(nominalUbah)) : 'Isi nominal transfer minimal Rp 1.'"
                        ></span>
                    </div>

                    <div class="space-y-1.5" x-show="targetUbahNominal && Number(targetUbahNominal.nominal || 0) > 0">
                        <label for="alasan_koreksi_nominal" class="block text-xs font-bold text-[#191919]">
                            Alasan Perubahan Nominal <span class="text-[#BB080B]">* (Min. 5 Karakter)</span>
                        </label>
                        <input
                            type="text"
                            id="alasan_koreksi_nominal"
                            name="alasan_koreksi"
                            maxlength="500"
                            :required="targetUbahNominal && Number(targetUbahNominal.nominal || 0) > 0"
                            x-model="alasanKoreksi"
                            placeholder="Contoh: Penyesuaian nominal sesuai struk transfer asli"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="space-y-1.5">
                        <label for="catatan_pembayaran_ubah" class="block text-xs font-bold text-[#191919]">
                            Catatan Verifikasi (Opsional)
                        </label>
                        <input
                            type="text"
                            id="catatan_pembayaran_ubah"
                            name="catatan_pembayaran"
                            maxlength="500"
                            x-model="catatanUbah"
                            placeholder="Contoh: Transfer Mandiri 25% SPP"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-[#C9C5BE]">
                        <button type="button" @click="modalUbahNominal = false" class="min-h-[44px] px-4 py-2 text-xs rounded-xl border border-[#C9C5BE] text-neutral-700 font-semibold hover:bg-[#F0EDE8] transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!nominalValid(nominalUbah) || (targetUbahNominal && Number(targetUbahNominal.nominal || 0) > 0 && alasanKoreksi.trim().length < 5)"
                            class="min-h-[44px] px-5 py-2 text-xs rounded-xl bg-[#BB080B] text-white font-bold hover:bg-[#990609] disabled:opacity-50 disabled:cursor-not-allowed transition-colors cursor-pointer"
                        >
                            Simpan Nominal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
