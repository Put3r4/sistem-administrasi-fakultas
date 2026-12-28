<x-layouts.app>
    <x-slot:title>Verifikasi Pembayaran - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Verifikasi Pembayaran']
        ]
    </x-slot:breadcrumbs>

    <x-judul-halaman judul="Verifikasi Pembayaran">
        <x-slot:aksi>
            <div class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'pengaturan']) }}"
                    class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl border text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano {{ ($sumber ?? 'layanan') === 'pengaturan' ? 'border-milano bg-milano-subtle text-milano' : 'border-slate-warm bg-surface hover:bg-carrara text-carbon' }}"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                    <span>Atur Biaya &amp; Rekening</span>
                </a>

                <div x-data="{ eksporTerbuka: false }" class="relative">
                    <button
                        type="button"
                        @click="eksporTerbuka = !eksporTerbuka"
                        class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-status-success bg-status-success-bg hover:opacity-90 text-status-success text-xs font-bold transition-colors cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-status-success"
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
                        class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-surface border border-slate-warm shadow-lg p-4 z-30 text-xs space-y-3"
                    >
                        <div class="flex items-center justify-between border-b border-slate-subtle pb-2">
                            <span class="font-bold text-carbon">Ekspor Rekap Pembayaran (.xlsx)</span>
                            <button type="button" @click="eksporTerbuka = false" aria-label="Tutup panel ekspor" class="text-carbon-muted hover:text-carbon cursor-pointer">&times;</button>
                        </div>

                        <form method="GET" action="{{ route('dasbor.admin-fakultas.pembayaran.ekspor') }}" class="space-y-3">
                            <input type="hidden" name="q" value="{{ $cari }}">

                            <div>
                                <label for="ekspor_scope_pembayaran" class="block text-xs font-semibold text-carbon mb-1">Kategori / Jenis Pembayaran</label>
                                <select id="ekspor_scope_pembayaran" name="scope" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                    <option value="semua">Semua Sumber Dana (Layanan &amp; Tagihan)</option>
                                    <option value="layanan">Semua Pembayaran Layanan</option>
                                    <option value="cuti">Cuti Akademik (25% SPP)</option>
                                    <option value="remedial">Ujian Remedial</option>
                                    <option value="yudisium">Yudisium</option>
                                    <option value="tagihan">Semua Tagihan (Praktikum, Skripsi &amp; Cuti)</option>
                                    <option value="praktikum">Tagihan Praktikum</option>
                                    <option value="skripsi">Tagihan Skripsi</option>
                                    <option value="tagihan_cuti">Tagihan Cuti Akademik</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label for="ekspor_periode_pembayaran" class="block text-xs font-semibold text-carbon mb-1">Periode Akademik</label>
                                    <select id="ekspor_periode_pembayaran" name="periode_id" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                        <option value="semua">Semua Periode</option>
                                        @foreach(($daftarPeriode ?? collect()) as $periode)
                                            <option value="{{ $periode->id }}" @selected((string) ($periodeFilter ?? 'semua') === (string) $periode->id)>{{ $periode->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="ekspor_tahun_pembayaran" class="block text-xs font-semibold text-carbon mb-1">Tahun Ajaran</label>
                                    <select id="ekspor_tahun_pembayaran" name="tahun_akademik" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                        <option value="semua">Semua Tahun Ajaran</option>
                                        @foreach(($daftarTahunAkademik ?? collect()) as $ta)
                                            <option value="{{ $ta }}">{{ $ta }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label for="ekspor_tgl_mulai" class="block text-xs font-semibold text-carbon mb-1">Dari Tanggal</label>
                                    <input type="date" id="ekspor_tgl_mulai" name="tanggal_mulai" value="{{ $tanggalMulai ?? '' }}" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                </div>
                                <div>
                                    <label for="ekspor_tgl_selesai" class="block text-xs font-semibold text-carbon mb-1">Sampai Tanggal</label>
                                    <input type="date" id="ekspor_tgl_selesai" name="tanggal_selesai" value="{{ $tanggalSelesai ?? '' }}" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                </div>
                            </div>

                            <div>
                                <label for="ekspor_status_pembayaran" class="block text-xs font-semibold text-carbon mb-1">Status Pembayaran</label>
                                <select id="ekspor_status_pembayaran" name="status" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                    <option value="semua">Semua Status</option>
                                    <option value="lunas">Lunas Sah</option>
                                    <option value="piutang">Piutang / Belum Dibayar</option>
                                    <option value="menunggu">Menunggu Validasi</option>
                                    <option value="ditolak">Ditolak / Perlu Revisi</option>
                                </select>
                            </div>

                            <button
                                type="submit"
                                class="w-full min-h-[42px] inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-status-success text-surface text-xs font-bold hover:opacity-90 transition-opacity cursor-pointer"
                            >
                                <span>Unduh Excel (.xlsx)</span>
                            </button>
                        </form>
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
                    if (Number(p.nominal || 0) <= 0) {
                        this.$refs.inputNominalVerifikasi?.focus();
                    }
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

        <!-- 5 Kartu Statistik Keuangan (termasuk Piutang / Dana Belum Dibayar) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4">
            <x-kartu-statistik
                judul="Menunggu Validasi"
                :nilai="(string) $menungguCount"
                satuan="Bukti Bayar"
                keterangan="Perlu verifikasi mutasi"
                :trenPositif="false"
            />
            <x-kartu-statistik
                judul="Pembayaran Lunas"
                :nilai="(string) $lunasCount"
                satuan="Transaksi"
                keterangan="Tervalidasi sah"
                :trenPositif="true"
            />
            <x-kartu-statistik
                judul="Total Dana Masuk"
                :nilai="'Rp ' . number_format($nominalLunasTotal, 0, ',', '.')"
                keterangan="Penerimaan terverifikasi"
            />
            <div class="rounded-2xl border border-status-warning-border bg-status-warning-bg/50 p-5 shadow-xs flex flex-col justify-between">
                <div>
                    <p class="text-xs font-semibold text-status-warning uppercase tracking-wider">Piutang / Belum Dibayar</p>
                    <p class="mt-2 text-3xl font-extrabold text-carbon tabular-nums tracking-tight">
                        Rp {{ number_format($piutangTotal ?? 0, 0, ',', '.') }}
                    </p>
                </div>
            </div>
            <x-kartu-statistik
                judul="Bukti Bayar Ditolak"
                :nilai="(string) $ditolakCount"
                satuan="Pengajuan"
                keterangan="Diminta unggah ulang"
                :trenPositif="false"
            />
        </div>

        <!-- Tab Sumber: Layanan vs Tagihan vs Biaya & Rekening -->
        <div class="flex flex-wrap items-center gap-1.5 p-1 rounded-2xl bg-carrara border border-slate-warm text-xs w-fit">
            <a
                href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => $statusFilter, 'layanan' => $layananFilter, 'q' => $cari])) }}"
                class="min-h-[40px] px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ ($sumber ?? 'layanan') === 'layanan' ? 'bg-surface text-carbon shadow-2xs' : 'text-carbon-muted hover:text-carbon' }}"
            >
                <span>Cuti, Remedial &amp; Yudisium</span>
                @if(($menungguLayananCount ?? 0) > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-status-warning-bg text-status-warning border border-status-warning-border tabular-nums">{{ $menungguLayananCount }}</span>
                @endif
            </a>
            <a
                href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'tagihan', 'q' => $cari])) }}"
                class="min-h-[40px] px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ ($sumber ?? 'layanan') === 'tagihan' ? 'bg-surface text-carbon shadow-2xs' : 'text-carbon-muted hover:text-carbon' }}"
            >
                <span>Praktikum &amp; Skripsi</span>
                @if(($menungguTagihanCount ?? 0) > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-status-warning-bg text-status-warning border border-status-warning-border tabular-nums">{{ $menungguTagihanCount }}</span>
                @endif
            </a>
            <a
                href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'pengaturan']) }}"
                class="min-h-[40px] px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ ($sumber ?? 'layanan') === 'pengaturan' ? 'bg-surface text-milano shadow-2xs' : 'text-carbon-muted hover:text-carbon' }}"
            >
                <span>Biaya &amp; Rekening</span>
            </a>
        </div>

        @if(($sumber ?? 'layanan') === 'pengaturan')
            @php
                $prodiTerpilihAwal = (string) request()->input('prodi_id', old('prodi_id', $daftarProdi->first()?->id ?? ''));
            @endphp
            <div
                class="p-6 rounded-2xl bg-surface border border-slate-warm space-y-5"
                x-data="{
                    jenis: @js($jenisPengaturanAktif ?? 'yudisium'),
                    konfig: @js($pengaturanPembayaran ?? []),
                    prodiMap: @js($prodiPraktikumPayload ?? []),
                    prodiId: @js($prodiTerpilihAwal),
                    nominal: '',
                    namaBank: '',
                    nomorRekening: '',
                    atasNama: '',
                    init() {
                        this.sinkronForm();
                    },
                    sinkronForm() {
                        if (this.jenis === 'praktikum') {
                            const p = this.prodiMap[String(this.prodiId)] || null;
                            this.nominal = '';
                            this.namaBank = p ? (p.nama_bank || '') : '';
                            this.nomorRekening = p ? (p.nomor_rekening || '') : '';
                            this.atasNama = p ? (p.atas_nama_rekening || '') : '';
                            return;
                        }
                        const data = this.konfig[this.jenis] || {};
                        this.nominal = data.nominal ? String(data.nominal) : '';
                        this.namaBank = data.nama_bank || '';
                        this.nomorRekening = data.nomor_rekening || '';
                        this.atasNama = data.atas_nama_rekening || '';
                    },
                    labelNominal() {
                        const peta = {
                            cuti: 'Biaya Cuti / Semester (Rp)',
                            yudisium: 'Biaya Yudisium (Rp)',
                            remedial: 'Tarif Remedial / SKS (Rp)',
                            skripsi: 'Nominal Default Skripsi (Rp)',
                        };
                        return peta[this.jenis] || 'Nominal Biaya (Rp)';
                    },
                    itemsProdiAktif() {
                        const p = this.prodiMap[String(this.prodiId)] || null;
                        return p && Array.isArray(p.items) ? p.items : [];
                    }
                }"
            >
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-subtle pb-4">
                    <h2 class="text-base font-bold text-carbon">Biaya &amp; Rekening Pembayaran</h2>
                    <span class="text-xs text-carbon-muted">Hanya berlaku untuk pengajuan dan tagihan baru.</span>
                </div>

                <!-- Formulir Dropdown Sederhana -->
                <form method="POST" action="{{ route('dasbor.admin-fakultas.pembayaran.pengaturan.simpan') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="jenis_pengaturan" class="block text-xs font-bold text-carbon mb-1.5">Jenis Pembayaran</label>
                            <select
                                id="jenis_pengaturan"
                                name="jenis_pengaturan"
                                x-model="jenis"
                                @change="sinkronForm()"
                                class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-sm font-semibold text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                            >
                                <option value="cuti">Cuti Akademik (Tarif per Prodi)</option>
                                <option value="yudisium">Yudisium</option>
                                <option value="remedial">Ujian Remedial (per SKS)</option>
                                <option value="skripsi">Tagihan Skripsi</option>
                                <option value="praktikum">Tagihan Praktikum (per Prodi)</option>
                            </select>
                        </div>

                        <div x-show="jenis !== 'praktikum' && jenis !== 'cuti'">
                            <label for="pengaturan_nominal" class="block text-xs font-bold text-carbon mb-1.5" x-text="labelNominal()">Nominal (Rp)</label>
                            <input
                                type="number"
                                id="pengaturan_nominal"
                                name="nominal"
                                min="1"
                                step="1"
                                inputmode="numeric"
                                x-model="nominal"
                                :disabled="jenis === 'praktikum' || jenis === 'cuti'"
                                :required="jenis !== 'praktikum' && jenis !== 'cuti'"
                                placeholder="500000"
                                class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-sm font-bold text-carbon tabular-nums focus:outline-none focus:ring-2 focus:ring-milano"
                            >
                        </div>

                        <div x-show="jenis === 'cuti'" x-cloak class="flex items-end">
                            <div class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-carrara/60 text-xs text-carbon-body flex items-center">
                                Nominal Cuti diatur per Program Studi di bawah, sedangkan rekening tujuan menggunakan 1 rekening bersama Fakultas/BAUK.
                            </div>
                        </div>

                        <div x-show="jenis === 'praktikum'" x-cloak>
                            <label for="pengaturan_prodi_id" class="block text-xs font-bold text-carbon mb-1.5">Program Studi</label>
                            <select
                                id="pengaturan_prodi_id"
                                name="prodi_id"
                                x-model="prodiId"
                                @change="sinkronForm()"
                                :disabled="jenis !== 'praktikum'"
                                :required="jenis === 'praktikum'"
                                class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-sm font-semibold text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                            >
                                @foreach(($daftarProdi ?? collect()) as $prodi)
                                    <option value="{{ $prodi->id }}">{{ $prodi->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Tarif Cuti Akademik per Program Studi (hanya tampil saat jenis = cuti) -->
                    <div x-show="jenis === 'cuti'" x-cloak class="p-4 rounded-xl bg-carrara/50 border border-slate-warm space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h3 class="text-xs font-bold text-carbon">Tarif Biaya Cuti Akademik per Program Studi (per Semester)</h3>
                            <span class="text-xs text-carbon-muted">Dipakai otomatis untuk Cuti Mandiri &amp; Tagihan Dicutikan Kampus.</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            @foreach(($daftarProdi ?? collect()) as $prodi)
                                @php
                                    $tarifCutiItem = $biayaCutiPerProdi[(string) $prodi->id] ?? null;
                                    $nominalCutiProdi = (int) old(
                                        'biaya_cuti_prodi.'.$prodi->id,
                                        $tarifCutiItem['nominal'] ?? ($pengaturanPembayaran['cuti']['nominal'] ?? 500000)
                                    );
                                @endphp
                                <div class="p-3 rounded-xl bg-surface border border-slate-warm space-y-1.5">
                                    <label for="biaya_cuti_prodi_{{ $prodi->id }}" class="block text-xs font-bold text-carbon">
                                        {{ $prodi->nama }}
                                        @if($prodi->kode)
                                            <span class="font-mono font-normal text-carbon-muted">({{ $prodi->kode }})</span>
                                        @endif
                                    </label>
                                    <div class="relative">
                                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-semibold text-carbon-muted">Rp</span>
                                        <input
                                            type="number"
                                            id="biaya_cuti_prodi_{{ $prodi->id }}"
                                            name="biaya_cuti_prodi[{{ $prodi->id }}]"
                                            value="{{ $nominalCutiProdi }}"
                                            min="1"
                                            step="1"
                                            inputmode="numeric"
                                            :disabled="jenis !== 'cuti'"
                                            :required="jenis === 'cuti'"
                                            placeholder="500000"
                                            class="w-full min-h-[44px] pl-9 pr-3 py-2 rounded-xl border border-slate-warm bg-surface text-sm font-bold text-carbon tabular-nums focus:outline-none focus:ring-2 focus:ring-milano"
                                        >
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2">
                        <p x-show="jenis === 'cuti'" x-cloak class="text-xs font-bold text-carbon">Rekening Tujuan Bersama (Fakultas / BAUK)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <label for="pengaturan_nama_bank" class="block text-xs font-bold text-carbon mb-1.5">Nama Bank</label>
                                <input
                                    type="text"
                                    id="pengaturan_nama_bank"
                                    name="nama_bank"
                                    x-model="namaBank"
                                    required
                                    placeholder="Bank Mandiri"
                                    class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-sm text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                                >
                            </div>
                            <div>
                                <label for="pengaturan_nomor_rekening" class="block text-xs font-bold text-carbon mb-1.5">Nomor Rekening</label>
                                <input
                                    type="text"
                                    id="pengaturan_nomor_rekening"
                                    name="nomor_rekening"
                                    x-model="nomorRekening"
                                    required
                                    placeholder="161-00-0766375-5"
                                    class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-sm font-mono tabular-nums text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                                >
                            </div>
                            <div>
                                <label for="pengaturan_atas_nama" class="block text-xs font-bold text-carbon mb-1.5">Atas Nama Rekening</label>
                                <input
                                    type="text"
                                    id="pengaturan_atas_nama"
                                    name="atas_nama_rekening"
                                    x-model="atasNama"
                                    required
                                    placeholder="Fakultas Rekayasa Sistem UTS"
                                    class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-sm text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                                >
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            class="min-h-[44px] px-5 py-2.5 rounded-xl bg-milano hover:bg-milano-hover text-surface text-xs font-bold transition-colors cursor-pointer"
                            x-text="jenis === 'praktikum' ? 'Simpan Rekening Praktikum' : (jenis === 'cuti' ? 'Simpan Tarif & Rekening Cuti' : 'Simpan Pengaturan')"
                        >
                            Simpan Pengaturan
                        </button>
                    </div>
                </form>

                <!-- Tarif Item Praktikum (hanya muncul saat jenis = praktikum) -->
                <div x-show="jenis === 'praktikum'" x-cloak class="pt-5 border-t border-slate-subtle space-y-4">
                    <h3 class="text-sm font-bold text-carbon">Daftar Tarif Item Praktikum</h3>

                    <form method="POST" action="{{ route('dasbor.admin-fakultas.pembayaran.pengaturan.praktikum-item.simpan') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                        @csrf
                        <input type="hidden" name="prodi_id" :value="prodiId">
                        <div class="sm:col-span-6">
                            <label for="item_praktikum_nama" class="block text-xs font-bold text-carbon mb-1">Nama Praktikum</label>
                            <input
                                type="text"
                                id="item_praktikum_nama"
                                name="nama_item"
                                required
                                placeholder="Contoh: Praktikum Basis Data"
                                class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon"
                            >
                        </div>
                        <div class="sm:col-span-4">
                            <label for="item_praktikum_nominal" class="block text-xs font-bold text-carbon mb-1">Tarif (Rp)</label>
                            <input
                                type="number"
                                id="item_praktikum_nominal"
                                name="nominal_default"
                                min="1"
                                step="1"
                                required
                                placeholder="50000"
                                class="w-full min-h-[42px] px-3 py-2 rounded-xl border border-slate-warm bg-surface text-xs font-bold tabular-nums text-carbon"
                            >
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="w-full min-h-[42px] px-4 py-2 rounded-xl bg-carbon text-surface text-xs font-bold hover:opacity-90 cursor-pointer">
                                Tambah
                            </button>
                        </div>
                    </form>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="border-b border-slate-warm text-[11px] font-bold uppercase tracking-wider text-carbon-muted">
                                    <th class="py-2.5 px-3">Nama Item</th>
                                    <th class="py-2.5 px-3 text-right">Tarif Default</th>
                                    <th class="py-2.5 px-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-subtle">
                                <template x-for="item in itemsProdiAktif()" :key="item.id">
                                    <tr>
                                        <td class="py-2.5 px-3 font-medium text-carbon" x-text="item.nama_item"></td>
                                        <td class="py-2.5 px-3 text-right font-bold tabular-nums text-carbon" x-text="formatRupiah(item.nominal_default)"></td>
                                        <td class="py-2.5 px-3 text-right">
                                            <form :action="'{{ url('/dasbor/admin-fakultas/pembayaran/pengaturan/praktikum-item') }}/' + item.id" method="POST" onsubmit="return confirm('Hapus item tarif praktikum ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg border border-status-danger-border bg-status-danger-bg text-status-danger text-xs font-semibold cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                </template>
                                <tr x-show="itemsProdiAktif().length === 0">
                                    <td colspan="3" class="py-4 text-center text-carbon-muted">Belum ada tarif praktikum untuk program studi ini.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Ringkasan Tarif Aktif -->
                <div class="pt-5 border-t border-slate-subtle grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    @foreach(($pengaturanPembayaran ?? []) as $kunciRingkas => $itemRingkas)
                        <div class="p-3.5 rounded-xl bg-carrara/60 border border-slate-warm space-y-1.5">
                            <p class="font-bold text-carbon">{{ $itemRingkas['label'] }}</p>
                            @if($kunciRingkas === 'cuti' && ! empty($biayaCutiPerProdi))
                                <div class="space-y-0.5 text-[11px] tabular-nums">
                                    @foreach($biayaCutiPerProdi as $itemCutiProdi)
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-carbon-body truncate">{{ $itemCutiProdi['kode'] ?: $itemCutiProdi['nama'] }}</span>
                                            <span class="font-bold text-carbon shrink-0">Rp {{ number_format((int) $itemCutiProdi['nominal'], 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-sm font-extrabold text-carbon tabular-nums">Rp {{ number_format((int) $itemRingkas['nominal'], 0, ',', '.') }}</p>
                            @endif
                            <p class="font-mono text-[11px] text-carbon-muted">{{ $itemRingkas['nama_bank'] }} &middot; {{ $itemRingkas['nomor_rekening'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @elseif(($sumber ?? 'layanan') === 'tagihan')
            <div class="p-6 rounded-2xl bg-surface border border-slate-warm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-subtle">
                    <h2 class="text-sm font-bold text-carbon">Antrean Tagihan Praktikum, Skripsi &amp; Cuti</h2>
                    @if(Route::has('dasbor.tagihan.verifikasi.index'))
                        <a href="{{ route('dasbor.tagihan.verifikasi.index') }}" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl border border-slate-warm bg-surface hover:bg-carrara text-xs font-semibold text-carbon">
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
                        <tr class="hover:bg-carrara/40 transition-colors">
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-xs text-carbon">{{ $tm->user?->nama }}</p>
                                <p class="text-[11px] text-carbon-muted font-mono">{{ $tm->user?->profilMahasiswa?->nim ?? '-' }}</p>
                                <p class="text-[11px] text-carbon-muted">{{ $tm->tagihanProdi?->prodi?->nama ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $tm->tagihan?->kategori?->badgeClass() }}">
                                    {{ $tm->tagihan?->kategori?->label() }}
                                </span>
                                <p class="font-semibold text-xs text-carbon mt-1">{{ $tm->tagihan?->judul }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <p class="font-bold text-xs text-carbon tabular-nums">Rp {{ number_format((int) $tm->nominal_total, 0, ',', '.') }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold border {{ $tm->status->badgeClass() }}">
                                    {{ $tm->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <a
                                    href="{{ route('dasbor.tagihan.verifikasi.show', $tm) }}"
                                    class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-carbon hover:opacity-90 text-surface text-xs font-semibold"
                                >
                                    Periksa
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12 text-center text-xs text-carbon-muted italic">
                                Tidak ada antrean tagihan Praktikum, Skripsi, atau Cuti yang menunggu verifikasi.
                            </td>
                        </tr>
                    @endforelse
                </x-tabel>
            </div>
        @else
            <!-- Filter & Antrean Pembayaran Layanan -->
            <div class="p-6 rounded-2xl bg-surface border border-slate-warm space-y-4">
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-4 border-b border-slate-subtle">
                    <!-- Tab Filter Status -->
                    <div class="flex flex-wrap items-center gap-1.5 p-1 rounded-2xl bg-carrara border border-slate-warm text-xs w-fit">
                        <a
                            href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => 'semua', 'layanan' => $layananFilter !== 'semua' ? $layananFilter : null, 'periode_id' => ($periodeFilter ?? 'semua') !== 'semua' ? $periodeFilter : null, 'tanggal_mulai' => $tanggalMulai ?: null, 'tanggal_selesai' => $tanggalSelesai ?: null, 'q' => $cari])) }}"
                            class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $statusFilter === 'semua' ? 'bg-surface text-carbon shadow-2xs' : 'text-carbon-muted hover:text-carbon' }}"
                        >
                            Semua Status
                        </a>
                        <a
                            href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => 'menunggu', 'layanan' => $layananFilter !== 'semua' ? $layananFilter : null, 'periode_id' => ($periodeFilter ?? 'semua') !== 'semua' ? $periodeFilter : null, 'tanggal_mulai' => $tanggalMulai ?: null, 'tanggal_selesai' => $tanggalSelesai ?: null, 'q' => $cari])) }}"
                            class="px-3.5 py-1.5 rounded-xl font-semibold transition-all flex items-center gap-1.5 {{ $statusFilter === 'menunggu' ? 'bg-surface text-status-warning shadow-2xs' : 'text-carbon-muted hover:text-carbon' }}"
                        >
                            <span>Menunggu Validasi</span>
                            @if(($menungguLayananCount ?? $menungguCount) > 0)
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold bg-status-warning-bg text-status-warning border border-status-warning-border tabular-nums">{{ $menungguLayananCount ?? $menungguCount }}</span>
                            @endif
                        </a>
                        <a
                            href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => 'piutang', 'layanan' => $layananFilter !== 'semua' ? $layananFilter : null, 'periode_id' => ($periodeFilter ?? 'semua') !== 'semua' ? $periodeFilter : null, 'tanggal_mulai' => $tanggalMulai ?: null, 'tanggal_selesai' => $tanggalSelesai ?: null, 'q' => $cari])) }}"
                            class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $statusFilter === 'piutang' ? 'bg-surface text-status-warning shadow-2xs' : 'text-carbon-muted hover:text-carbon' }}"
                        >
                            Piutang / Belum Lunas
                        </a>
                        <a
                            href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => 'lunas', 'layanan' => $layananFilter !== 'semua' ? $layananFilter : null, 'periode_id' => ($periodeFilter ?? 'semua') !== 'semua' ? $periodeFilter : null, 'tanggal_mulai' => $tanggalMulai ?: null, 'tanggal_selesai' => $tanggalSelesai ?: null, 'q' => $cari])) }}"
                            class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $statusFilter === 'lunas' ? 'bg-surface text-status-success shadow-2xs' : 'text-carbon-muted hover:text-carbon' }}"
                        >
                            Lunas
                        </a>
                        <a
                            href="{{ route('dasbor.admin-fakultas.pembayaran', array_filter(['sumber' => 'layanan', 'status' => 'ditolak', 'layanan' => $layananFilter !== 'semua' ? $layananFilter : null, 'periode_id' => ($periodeFilter ?? 'semua') !== 'semua' ? $periodeFilter : null, 'tanggal_mulai' => $tanggalMulai ?: null, 'tanggal_selesai' => $tanggalSelesai ?: null, 'q' => $cari])) }}"
                            class="px-3.5 py-1.5 rounded-xl font-semibold transition-all {{ $statusFilter === 'ditolak' ? 'bg-surface text-milano shadow-2xs' : 'text-carbon-muted hover:text-carbon' }}"
                        >
                            Ditolak / Revisi
                        </a>
                    </div>

                    <!-- Form Filter Layanan, Periode, Tanggal & Pencarian -->
                    <form action="{{ route('dasbor.admin-fakultas.pembayaran') }}" method="GET" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="sumber" value="layanan">
                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                        <select
                            name="layanan"
                            aria-label="Filter Sumber Dana"
                            class="min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                            <option value="semua" @selected(($layananFilter ?? 'semua') === 'semua')>Semua Sumber Dana</option>
                            <option value="cuti" @selected(($layananFilter ?? 'semua') === 'cuti')>Cuti Akademik (25% SPP)</option>
                            <option value="remedial" @selected(($layananFilter ?? 'semua') === 'remedial')>Ujian Remedial</option>
                            <option value="yudisium" @selected(($layananFilter ?? 'semua') === 'yudisium')>Yudisium</option>
                        </select>
                        <select
                            name="periode_id"
                            aria-label="Filter Periode Akademik"
                            class="min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                            <option value="semua">Semua Periode</option>
                            @foreach(($daftarPeriode ?? collect()) as $periode)
                                <option value="{{ $periode->id }}" @selected((string) ($periodeFilter ?? 'semua') === (string) $periode->id)>{{ $periode->nama }}</option>
                            @endforeach
                        </select>
                        <input
                            type="date"
                            name="tanggal_mulai"
                            value="{{ $tanggalMulai ?? '' }}"
                            aria-label="Tanggal Mulai"
                            class="min-h-[40px] px-2.5 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon"
                        >
                        <input
                            type="date"
                            name="tanggal_selesai"
                            value="{{ $tanggalSelesai ?? '' }}"
                            aria-label="Tanggal Selesai"
                            class="min-h-[40px] px-2.5 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon"
                        >
                        <div class="relative">
                            <input
                                type="text"
                                name="q"
                                value="{{ $cari }}"
                                placeholder="Cari Tiket / Nama / NIM..."
                                class="min-h-[40px] pl-9 pr-3 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                            >
                            <svg class="w-4 h-4 text-carbon-muted absolute left-3 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <button type="submit" class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-carbon text-surface text-xs font-semibold hover:opacity-90 transition-opacity cursor-pointer">
                            Filter
                        </button>
                        @if($cari || ($layananFilter ?? 'semua') !== 'semua' || ($periodeFilter ?? 'semua') !== 'semua' || !empty($tanggalMulai) || !empty($tanggalSelesai))
                            <a href="{{ route('dasbor.admin-fakultas.pembayaran', ['sumber' => 'layanan', 'status' => $statusFilter]) }}" class="text-xs font-semibold text-carbon-muted hover:text-milano px-1">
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
                            $tarifPerSks = $totalSks > 0 ? $pembayaranService->tarifPerSksRemedial($p) : 0;
                            $adalahCutiRow = $kodeLayanan === '10' || $slugLayanan === 'cuti-akademik';
                            $durasiCuti = $adalahCutiRow ? $pembayaranService->durasiSemesterCuti($p) : 0;
                            $tarifCutiPerSemester = $adalahCutiRow ? $pembayaranService->tarifPerSemesterCuti($p) : 0;
                            $sumberDana = $pembayaranService->labelSumberDana($p);
                            $rekeningTujuan = $pembayaranService->rekeningTujuanTampil($p);
                            $catatanPembayaran = $pembayaranService->catatanPembayaran($p);
                            $wajibInputManual = $pembayaranService->wajibInputNominalManual($p);
                            $berkasUrl = $berkasBayar ? route('berkas.lihat', $berkasBayar->id) : null;
                            $dokKwitansi = $p->dokumenKwitansi?->isSah() ? $p->dokumenKwitansi : null;
                            $rincianTarifRow = match (true) {
                                $totalSks > 0 => "{$totalSks} SKS × Rp ".number_format($tarifPerSks, 0, ',', '.'),
                                $adalahCutiRow => "{$durasiCuti} Semester × Rp ".number_format($tarifCutiPerSemester, 0, ',', '.'),
                                default => null,
                            };

                            $badgeSumberClass = match (true) {
                                $kodeLayanan === '10' || $slugLayanan === 'cuti-akademik' => 'bg-status-warning-bg text-status-warning border-status-warning-border',
                                $kodeLayanan === '11' || $slugLayanan === 'aktif-kuliah-kembali' => 'bg-status-info-bg text-status-info border-status-info-border',
                                $kodeLayanan === '15_16' || $slugLayanan === 'yudisium' => 'bg-carrara text-carbon border-slate-warm',
                                default => 'bg-carrara text-carbon-body border-slate-warm',
                            };
                        @endphp
                        <tr class="hover:bg-carrara/40 transition-colors">
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="font-mono text-xs font-extrabold text-carbon block">{{ $p->nomor_tiket }}</span>
                                <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $badgeSumberClass }}">
                                    {{ $sumberDana }}
                                </span>
                                <span class="text-[11px] text-carbon-muted block mt-1 tabular-nums">{{ $p->created_at->format('d/m/Y · H.i') }} WITA</span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-xs text-carbon">{{ $p->user?->nama ?? '-' }}</p>
                                <p class="text-[11px] text-carbon-muted font-mono">{{ $p->user?->profilMahasiswa?->nim ?? '-' }}</p>
                                <p class="text-[11px] text-carbon-muted">{{ $p->user?->profilMahasiswa?->prodi?->nama ?? '-' }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if($nominal > 0)
                                    <p class="font-bold text-xs text-carbon tabular-nums">
                                        Rp {{ number_format($nominal, 0, ',', '.') }}
                                    </p>
                                    @if($totalSks > 0)
                                        <p class="text-[11px] text-carbon-muted tabular-nums">{{ $totalSks }} SKS (Rp {{ number_format($tarifPerSks, 0, ',', '.') }} / SKS)</p>
                                    @elseif($adalahCutiRow)
                                        <p class="text-[11px] text-carbon-muted tabular-nums">{{ $durasiCuti }} Semester (Rp {{ number_format($tarifCutiPerSemester, 0, ',', '.') }} / semester)</p>
                                    @elseif($kodeLayanan === '11' || $slugLayanan === 'aktif-kuliah-kembali')
                                        <p class="text-[11px] text-carbon-muted">SPP Daftar Ulang</p>
                                    @endif
                                @else
                                    <p class="font-bold text-xs text-status-warning">Belum diinput</p>
                                    <p class="text-[11px] text-carbon-muted">Transaksi historis tanpa tarif baku</p>
                                @endif

                                @if($rekeningTujuan)
                                    <p class="text-[11px] text-carbon-muted font-mono">Rek: {{ $rekeningTujuan }}</p>
                                @endif

                                @if($catatanPembayaran)
                                    <p class="text-[11px] text-carbon-body mt-0.5 max-w-xs truncate" title="{{ $catatanPembayaran }}">
                                        {{ $catatanPembayaran }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if($berkasBayar)
                                    <a
                                        href="{{ $berkasUrl }}"
                                        target="_blank"
                                        class="min-h-[36px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-warm bg-surface hover:bg-carrara text-xs font-semibold text-carbon transition-colors"
                                    >
                                        <svg class="w-3.5 h-3.5 text-milano" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat Slip Bank</span>
                                    </a>
                                @else
                                    <span class="text-xs text-carbon-muted italic">Belum diunggah</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if($statusEnum === \App\Enums\StatusPersyaratan::Sesuai)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-status-success-bg text-status-success border border-status-success-border">
                                        <span class="w-1.5 h-1.5 rounded-full bg-status-success"></span>
                                        <span>Lunas Sah</span>
                                    </span>
                                    @if($dokKwitansi)
                                        <p class="text-[11px] font-mono text-carbon-muted mt-1">{{ $dokKwitansi->nomor_surat }}</p>
                                    @endif
                                @elseif($statusEnum === \App\Enums\StatusPersyaratan::Ditolak)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-status-danger-bg text-status-danger border border-status-danger-border">
                                        <span class="w-1.5 h-1.5 rounded-full bg-status-danger"></span>
                                        <span>Perlu Revisi</span>
                                    </span>
                                    @if($syaratBayar?->catatan_revisi)
                                        <p class="text-[11px] text-status-danger mt-1 max-w-xs truncate" title="{{ $syaratBayar->catatan_revisi }}">
                                            {{ $syaratBayar->catatan_revisi }}
                                        </p>
                                    @endif
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-status-warning-bg text-status-warning border border-status-warning-border">
                                        <span class="w-1.5 h-1.5 rounded-full bg-status-warning"></span>
                                        <span>Menunggu Validasi</span>
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    @if($statusEnum !== \App\Enums\StatusPersyaratan::Sesuai)
                                        <button
                                            type="button"
                                            @click="bukaModalTolak({{ json_encode(['id' => $p->id, 'tiket' => $p->nomor_tiket, 'nama' => $p->user?->nama ?? '-']) }})"
                                            class="min-h-[36px] px-3 py-1.5 rounded-xl border border-status-danger-border text-status-danger hover:bg-status-danger-bg text-xs font-semibold transition-colors cursor-pointer"
                                        >
                                            Tolak
                                        </button>
                                        <button
                                            type="button"
                                            @click="bukaModalSetujui({{ json_encode([
                                                'id' => $p->id,
                                                'tiket' => $p->nomor_tiket,
                                                'nama' => $p->user?->nama ?? '-',
                                                'sumberDana' => $sumberDana,
                                                'nominal' => $nominal,
                                                'rincianTarif' => $rincianTarifRow,
                                                'wajibInputManual' => $wajibInputManual,
                                                'berkasUrl' => $berkasUrl,
                                                'catatan' => $catatanPembayaran,
                                            ]) }})"
                                            class="min-h-[36px] px-3.5 py-1.5 rounded-xl bg-status-success hover:opacity-90 text-surface text-xs font-semibold transition-opacity cursor-pointer"
                                        >
                                            Verifikasi Lunas
                                        </button>
                                    @else
                                        @if($dokKwitansi && $dokKwitansi->punyaBerkasFisik())
                                            <a
                                                href="{{ route('dokumen.unduh', $dokKwitansi->id) }}"
                                                class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-xl border border-status-success-border bg-status-success-bg text-status-success hover:opacity-90 text-xs font-semibold transition-opacity"
                                            >
                                                Kwitansi PDF
                                            </a>
                                        @endif
                                        @if($adalahSuperAdmin ?? false)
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
                                                class="min-h-[36px] px-3 py-1.5 rounded-xl text-xs font-semibold transition-colors cursor-pointer {{ $nominal === 0 ? 'border border-status-warning-border bg-status-warning-bg text-status-warning' : 'border border-slate-warm bg-surface text-carbon hover:bg-carrara' }}"
                                            >
                                                {{ $nominal === 0 ? 'Input Nominal' : 'Koreksi Nominal' }}
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-xs text-carbon-muted italic">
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
                <div class="p-3.5 rounded-xl bg-status-warning-bg border border-status-warning-border text-xs text-status-warning space-y-1">
                    <p class="font-bold">Penolakan Bukti Transfer</p>
                    <p>Pengajuan: <span class="font-mono font-bold" x-text="pengajuanTerpilih ? pengajuanTerpilih.tiket : ''"></span> &middot; <span x-text="pengajuanTerpilih ? pengajuanTerpilih.nama : ''"></span></p>
                    <p class="text-xs text-carbon-body">Pemohon akan menerima notifikasi dan diminta mengunggah ulang bukti transfer valid.</p>
                </div>

                <div class="space-y-1.5">
                    <label for="alasan_penolakan" class="block text-xs font-bold text-carbon">
                        Alasan Penolakan / Catatan Perbaikan <span class="text-milano">* Wajib (Min. 5 Karakter)</span>
                    </label>
                    <textarea
                        name="alasan_penolakan"
                        id="alasan_penolakan"
                        rows="3"
                        required
                        minlength="5"
                        maxlength="500"
                        x-model="alasanTolak"
                        placeholder="Contoh: Nominal transfer kurang, struk tidak terbaca, atau nomor rekening tujuan salah."
                        class="w-full rounded-xl border border-slate-warm p-3 text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                    ></textarea>
                    <div class="flex items-center justify-between text-xs">
                        <span
                            :class="alasanTolak.trim().length > 0 && alasanTolak.trim().length < 5 ? 'text-milano font-semibold' : (alasanTolak.trim().length >= 5 ? 'text-status-success font-semibold' : 'text-carbon-muted')"
                            x-text="alasanTolak.trim().length < 5 ? 'Minimal 5 karakter (tidak termasuk spasi).' : 'Alasan penolakan memenuhi panjang minimal.'"
                        ></span>
                        <span class="font-mono tabular-nums text-carbon-muted" x-text="alasanTolak.trim().length + '/500 karakter'"></span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-subtle">
                    <button
                        type="button"
                        onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tolak-bayar'))"
                        class="px-4 py-2 rounded-xl border border-slate-warm bg-surface text-xs font-semibold text-carbon hover:bg-carrara cursor-pointer"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="alasanTolak.trim().length < 5"
                        class="px-4 py-2 rounded-xl bg-milano text-surface text-xs font-semibold hover:bg-milano-hover disabled:opacity-50 disabled:cursor-not-allowed transition-all cursor-pointer"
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
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-carbon/60 backdrop-blur-2xs"
        >
            <div @click.away="modalSetujuiBayar = false" class="bg-surface border border-slate-warm rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="judul-modal-verifikasi-bayar" class="text-base font-bold text-carbon">Konfirmasi Verifikasi Pembayaran</h3>
                        <p class="text-xs text-carbon-muted mt-0.5">Kwitansi resmi ber-QR diterbitkan otomatis setelah pembayaran diverifikasi lunas.</p>
                    </div>
                    <button
                        type="button"
                        @click="modalSetujuiBayar = false"
                        aria-label="Tutup Modal Verifikasi Pembayaran"
                        class="p-1.5 rounded-lg text-carbon-muted hover:text-carbon hover:bg-carrara cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-3.5 rounded-xl bg-carrara/70 border border-slate-warm text-xs space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono font-bold text-carbon" x-text="targetSetujuiBayar ? targetSetujuiBayar.tiket : ''"></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-surface border border-slate-warm text-carbon" x-text="targetSetujuiBayar ? targetSetujuiBayar.sumberDana : ''"></span>
                    </div>
                    <p class="text-carbon-body">
                        Mahasiswa: <strong class="text-carbon" x-text="targetSetujuiBayar ? targetSetujuiBayar.nama : ''"></strong>
                    </p>
                    <template x-if="targetSetujuiBayar && targetSetujuiBayar.berkasUrl">
                        <div class="pt-1">
                            <a
                                :href="targetSetujuiBayar.berkasUrl"
                                target="_blank"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-milano hover:underline"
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
                    <template x-if="targetSetujuiBayar && Number(targetSetujuiBayar.nominal || 0) > 0">
                        <div class="p-3.5 rounded-xl bg-status-success-bg/70 border border-status-success-border space-y-1">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-status-success">Nominal Dana Masuk (Otomatis dari Tarif Baku)</span>
                            <p class="text-lg font-extrabold text-carbon tabular-nums" x-text="formatRupiah(targetSetujuiBayar.nominal)"></p>
                            <p
                                x-show="targetSetujuiBayar.rincianTarif"
                                class="text-xs text-carbon-body tabular-nums"
                                x-text="targetSetujuiBayar.rincianTarif"
                            ></p>
                            <p class="text-[11px] text-carbon-muted pt-0.5">
                                Dana langsung tercatat otomatis sesuai tarif resmi. Jika nominal transfer tidak cocok, tutup modal ini lalu klik <strong>Tolak</strong>.
                            </p>
                        </div>
                    </template>

                    <template x-if="targetSetujuiBayar && Number(targetSetujuiBayar.nominal || 0) <= 0">
                        <div class="space-y-1.5">
                            <label for="nominal_bayar_verifikasi" class="block text-xs font-bold text-carbon">
                                Nominal Uang Masuk — Transaksi Historis (Rp) <span class="text-milano">*</span>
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
                                class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-sm font-bold text-carbon tabular-nums focus:outline-none focus:ring-2 focus:ring-status-success"
                            >
                            <span
                                class="block text-xs"
                                :class="nominalValid(nominalBayar) ? 'text-status-success font-semibold tabular-nums' : 'text-status-warning font-medium'"
                                x-text="nominalValid(nominalBayar) ? ('Terbaca: ' + formatRupiah(nominalBayar)) : 'Isi nominal transfer minimal Rp 1.'"
                            ></span>
                        </div>
                    </template>

                    <div class="space-y-1.5">
                        <label for="catatan_pembayaran_verifikasi" class="block text-xs font-bold text-carbon">
                            Catatan Verifikasi (Opsional)
                        </label>
                        <input
                            type="text"
                            id="catatan_pembayaran_verifikasi"
                            name="catatan_pembayaran"
                            maxlength="500"
                            x-model="catatanBayar"
                            placeholder="Contoh: Transfer Mandiri terkonfirmasi"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-status-success"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-subtle">
                        <button type="button" @click="modalSetujuiBayar = false" class="min-h-[44px] px-4 py-2 text-xs rounded-xl border border-slate-warm text-carbon font-semibold hover:bg-carrara transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="targetSetujuiBayar && Number(targetSetujuiBayar.nominal || 0) <= 0 && !nominalValid(nominalBayar)"
                            class="min-h-[44px] px-5 py-2 text-xs rounded-xl bg-status-success text-surface font-bold hover:opacity-90 disabled:opacity-50 disabled:cursor-not-allowed transition-opacity cursor-pointer"
                        >
                            Verifikasi Lunas
                        </button>
                    </div>
                </form>
            </div>
        </div>

        @if($adalahSuperAdmin ?? false)
        <!-- Modal Koreksi Nominal Pembayaran (Khusus Super Admin untuk Kasus Khusus/Audit) -->
        <div
            x-show="modalUbahNominal"
            x-cloak
            role="dialog"
            aria-modal="true"
            aria-labelledby="judul-modal-ubah-nominal"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-carbon/60 backdrop-blur-2xs"
        >
            <div @click.away="modalUbahNominal = false" class="bg-surface border border-slate-warm rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 id="judul-modal-ubah-nominal" class="text-base font-bold text-carbon" x-text="targetUbahNominal && Number(targetUbahNominal.nominal || 0) === 0 ? 'Input Nominal Pembayaran' : 'Koreksi Nominal (Khusus Super Admin)'"></h3>
                        <p class="text-xs text-carbon-muted mt-0.5">Untuk penyesuaian khusus (dispensasi atau selisih SPP angkatan lama). Perubahan tercatat pada audit log dan otomatis memperbarui kwitansi resmi.</p>
                    </div>
                    <button
                        type="button"
                        @click="modalUbahNominal = false"
                        aria-label="Tutup Modal Nominal Pembayaran"
                        class="p-1.5 rounded-lg text-carbon-muted hover:text-carbon hover:bg-carrara cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-3.5 rounded-xl bg-carrara/70 border border-slate-warm text-xs space-y-1.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-mono font-bold text-carbon" x-text="targetUbahNominal ? targetUbahNominal.tiket : ''"></span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-surface border border-slate-warm text-carbon" x-text="targetUbahNominal ? targetUbahNominal.sumberDana : ''"></span>
                    </div>
                    <p class="text-carbon-body">
                        Mahasiswa: <strong class="text-carbon" x-text="targetUbahNominal ? targetUbahNominal.nama : ''"></strong>
                    </p>
                    <p class="text-carbon-body">
                        Nominal Saat Ini:
                        <strong class="text-carbon tabular-nums" x-text="targetUbahNominal && Number(targetUbahNominal.nominal || 0) > 0 ? formatRupiah(targetUbahNominal.nominal) : 'Belum diinput'"></strong>
                    </p>
                </div>

                <form
                    :action="'/dasbor/admin-fakultas/pembayaran/' + (targetUbahNominal ? targetUbahNominal.id : '') + '/nominal'"
                    method="POST"
                    class="space-y-4"
                >
                    @csrf
                    <div class="space-y-1.5">
                        <label for="nominal_bayar_ubah" class="block text-xs font-bold text-carbon">
                            Nominal Uang Masuk (Rp) <span class="text-milano">*</span>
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
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-sm font-bold text-carbon tabular-nums focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                        <span
                            class="block text-xs"
                            :class="nominalValid(nominalUbah) ? 'text-status-success font-semibold tabular-nums' : 'text-status-warning font-medium'"
                            x-text="nominalValid(nominalUbah) ? ('Terbaca: ' + formatRupiah(nominalUbah)) : 'Isi nominal transfer minimal Rp 1.'"
                        ></span>
                    </div>

                    <div class="space-y-1.5" x-show="targetUbahNominal && Number(targetUbahNominal.nominal || 0) > 0">
                        <label for="alasan_koreksi_nominal" class="block text-xs font-bold text-carbon">
                            Alasan Perubahan Nominal <span class="text-milano">* (Min. 5 Karakter)</span>
                        </label>
                        <input
                            type="text"
                            id="alasan_koreksi_nominal"
                            name="alasan_koreksi"
                            maxlength="500"
                            :required="targetUbahNominal && Number(targetUbahNominal.nominal || 0) > 0"
                            x-model="alasanKoreksi"
                            placeholder="Contoh: Penyesuaian nominal sesuai struk transfer asli"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                    </div>

                    <div class="space-y-1.5">
                        <label for="catatan_pembayaran_ubah" class="block text-xs font-bold text-carbon">
                            Catatan Verifikasi (Opsional)
                        </label>
                        <input
                            type="text"
                            id="catatan_pembayaran_ubah"
                            name="catatan_pembayaran"
                            maxlength="500"
                            x-model="catatanUbah"
                            placeholder="Contoh: Transfer Mandiri 25% SPP"
                            class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon focus:outline-none focus:ring-2 focus:ring-milano"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-subtle">
                        <button type="button" @click="modalUbahNominal = false" class="min-h-[44px] px-4 py-2 text-xs rounded-xl border border-slate-warm text-carbon font-semibold hover:bg-carrara transition-colors cursor-pointer">
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="!nominalValid(nominalUbah) || (targetUbahNominal && Number(targetUbahNominal.nominal || 0) > 0 && alasanKoreksi.trim().length < 5)"
                            class="min-h-[44px] px-5 py-2 text-xs rounded-xl bg-milano text-surface font-bold hover:bg-milano-hover disabled:opacity-50 disabled:cursor-not-allowed transition-colors cursor-pointer"
                        >
                            Simpan Koreksi Nominal
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    </div>
</x-layouts.app>
