<x-layouts.app>
    <x-slot:title>Tagihan Fakultas - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tagihan']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman
            judul="Manajemen Tagihan &amp; Rekapan Pembayaran"
        >
            <x-slot:aksi>
                <div class="flex flex-wrap items-center gap-2.5">
                    @if(Route::has('dasbor.tagihan.ekspor-pembayaran'))
                        <div x-data="{ eksporTerbuka: false }" class="relative">
                            <button
                                type="button"
                                @click="eksporTerbuka = !eksporTerbuka"
                                class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2 rounded-xl border border-status-success bg-status-success-bg hover:opacity-90 text-status-success text-xs font-bold transition-opacity cursor-pointer"
                            >
                                <span>Unduh Excel (.xlsx)</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div
                                x-show="eksporTerbuka"
                                x-cloak
                                @click.outside="eksporTerbuka = false"
                                class="absolute right-0 mt-1.5 w-80 sm:w-96 rounded-2xl bg-surface border border-slate-warm shadow-lg p-4 z-30 text-xs space-y-3"
                            >
                                <div class="flex items-center justify-between border-b border-slate-subtle pb-2">
                                    <span class="font-bold text-carbon">Ekspor Rekap Pembayaran (.xlsx)</span>
                                    <button type="button" @click="eksporTerbuka = false" aria-label="Tutup panel ekspor" class="text-carbon-muted hover:text-carbon cursor-pointer">&times;</button>
                                </div>
                                <form method="GET" action="{{ route('dasbor.tagihan.ekspor-pembayaran') }}" class="space-y-2.5">
                                    <div>
                                        <label for="tagihan_ekspor_scope" class="block text-xs font-semibold text-carbon mb-1">Kategori / Jenis Pembayaran</label>
                                        <select id="tagihan_ekspor_scope" name="scope" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                            <option value="semua">Semua Pembayaran (Tagihan &amp; Layanan)</option>
                                            <option value="praktikum">Tagihan Praktikum</option>
                                            <option value="skripsi">Tagihan Skripsi</option>
                                            <option value="tagihan_cuti">Tagihan Cuti Akademik</option>
                                            <option value="cuti">Layanan Cuti Akademik</option>
                                            <option value="remedial">Layanan Ujian Remedial</option>
                                            <option value="yudisium">Layanan Yudisium</option>
                                        </select>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label for="tagihan_ekspor_periode" class="block text-xs font-semibold text-carbon mb-1">Periode</label>
                                            <select id="tagihan_ekspor_periode" name="periode_id" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                                <option value="semua">Semua</option>
                                                @foreach($daftarPeriode as $periode)
                                                    <option value="{{ $periode->id }}" @selected((string) $filter['periode_id'] === (string) $periode->id)>{{ $periode->nama }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label for="tagihan_ekspor_tahun" class="block text-xs font-semibold text-carbon mb-1">Tahun Ajaran</label>
                                            <select id="tagihan_ekspor_tahun" name="tahun_akademik" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                                <option value="semua">Semua</option>
                                                @foreach(($daftarTahunAkademik ?? collect()) as $ta)
                                                    <option value="{{ $ta }}">{{ $ta }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label for="tagihan_ekspor_mulai" class="block text-xs font-semibold text-carbon mb-1">Dari Tanggal</label>
                                            <input type="date" id="tagihan_ekspor_mulai" name="tanggal_mulai" value="{{ $tanggalMulai ?? '' }}" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                        </div>
                                        <div>
                                            <label for="tagihan_ekspor_selesai" class="block text-xs font-semibold text-carbon mb-1">Sampai Tanggal</label>
                                            <input type="date" id="tagihan_ekspor_selesai" name="tanggal_selesai" value="{{ $tanggalSelesai ?? '' }}" class="w-full min-h-[40px] px-2.5 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                        </div>
                                    </div>
                                    <div>
                                        <label for="tagihan_ekspor_status" class="block text-xs font-semibold text-carbon mb-1">Status</label>
                                        <select id="tagihan_ekspor_status" name="status" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                                            <option value="semua">Semua Status</option>
                                            <option value="lunas">Lunas</option>
                                            <option value="piutang">Piutang / Belum Dibayar</option>
                                            <option value="menunggu">Menunggu Verifikasi</option>
                                        </select>
                                    </div>
                                    <button type="submit" class="w-full min-h-[40px] px-4 py-2 rounded-xl bg-status-success text-surface text-xs font-bold hover:opacity-90 cursor-pointer">
                                        Unduh Rekap Terpadu (.xlsx)
                                    </button>
                                </form>

                                @if(Route::has('dasbor.tagihan.ekspor'))
                                    <div class="pt-2 border-t border-slate-subtle space-y-1">
                                        <p class="text-[11px] font-semibold text-carbon-muted">Ekspor Cepat Tagihan:</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            <a href="{{ route('dasbor.tagihan.ekspor', array_merge($filter, ['kategori' => 'keduanya'])) }}" class="px-2.5 py-1 rounded-lg border border-slate-warm hover:bg-carrara text-carbon font-semibold">Praktikum &amp; Skripsi</a>
                                            <a href="{{ route('dasbor.tagihan.ekspor', array_merge($filter, ['kategori' => 'praktikum'])) }}" class="px-2.5 py-1 rounded-lg border border-slate-warm hover:bg-carrara text-carbon">Praktikum</a>
                                            <a href="{{ route('dasbor.tagihan.ekspor', array_merge($filter, ['kategori' => 'skripsi'])) }}" class="px-2.5 py-1 rounded-lg border border-slate-warm hover:bg-carrara text-carbon">Skripsi</a>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if($bisaKelola)
                        <a
                            href="{{ route('dasbor.tagihan.create') }}"
                            class="min-h-[42px] inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-milano hover:bg-milano-hover text-surface text-xs font-bold transition-colors"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Buat Tagihan Baru</span>
                        </a>
                    @endif
                </div>
            </x-slot:aksi>
        </x-judul-halaman>

        @if(session('status'))
            <div class="p-4 rounded-xl bg-status-success-bg border border-status-success-border text-status-success text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Navigasi Tab -->
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-warm pb-3">
            <a
                href="{{ route('dasbor.tagihan.index', array_merge(request()->query(), ['tab' => 'ringkasan'])) }}"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-colors {{ $tab === 'ringkasan' ? 'bg-carbon text-surface' : 'bg-surface border border-slate-warm text-carbon-body hover:bg-carrara' }}"
            >
                Ringkasan Statistik
            </a>
            <a
                href="{{ route('dasbor.tagihan.index', array_merge(request()->query(), ['tab' => 'daftar'])) }}"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-colors {{ $tab === 'daftar' ? 'bg-carbon text-surface' : 'bg-surface border border-slate-warm text-carbon-body hover:bg-carrara' }}"
            >
                Daftar Tagihan ({{ $daftarTagihan->total() }})
            </a>
            <a
                href="{{ route('dasbor.tagihan.index', array_merge(request()->query(), ['tab' => 'pembayaran'])) }}"
                class="px-4 py-2 rounded-xl text-xs font-bold transition-colors inline-flex items-center gap-2 {{ $tab === 'pembayaran' ? 'bg-carbon text-surface' : 'bg-surface border border-slate-warm text-carbon-body hover:bg-carrara' }}"
            >
                <span>Rekapan Pembayaran &amp; Kwitansi</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold tabular-nums {{ $tab === 'pembayaran' ? 'bg-surface/20 text-surface' : 'bg-carrara text-carbon' }}">
                    {{ ($rekapPembayaranLayanan['total_count'] ?? 0) + ($statistik['total_penerima'] ?? 0) }}
                </span>
            </a>
            @if(Route::has('dasbor.tagihan.verifikasi.index') && auth()->user()?->can('verifikasi-tagihan'))
                <a
                    href="{{ route('dasbor.tagihan.verifikasi.index') }}"
                    class="px-4 py-2 rounded-xl text-xs font-bold bg-surface border border-slate-warm text-carbon-body hover:bg-carrara inline-flex items-center gap-2"
                >
                    <span>Antrean Verifikasi</span>
                    @if($statistik['antrean_count'] > 0)
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-milano text-surface tabular-nums">
                            {{ $statistik['antrean_count'] }}
                        </span>
                    @endif
                </a>
            @endif
        </div>

        <!-- 6 Kartu Statistik Tagihan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <x-kartu-statistik
                judul="Lunas"
                :nilai="number_format($statistik['lunas_count'], 0, ',', '.')"
                satuan="Mahasiswa ({{ $statistik['persentase_lunas'] }}%)"
            />
            <x-kartu-statistik
                judul="Belum Lunas"
                :nilai="number_format($statistik['belum_lunas_count'], 0, ',', '.')"
                satuan="Mahasiswa aktif"
            />
            <x-kartu-statistik
                judul="Tidak Bayar (Lewat Batas)"
                :nilai="number_format($statistik['tidak_bayar_count'], 0, ',', '.')"
                satuan="Mahasiswa ditutup"
            />
            <x-kartu-statistik
                judul="Antrean Verifikasi"
                :nilai="number_format($statistik['antrean_count'], 0, ',', '.')"
                satuan="Menunggu cek admin"
            />
            <x-kartu-statistik
                judul="Total Dana Masuk"
                :nilai="'Rp ' . number_format($statistik['dana_masuk'], 0, ',', '.')"
            />
            <div class="rounded-2xl border border-slate-warm bg-surface p-5 flex flex-col justify-between">
                <div>
                    <p class="text-xs font-semibold text-carbon-muted uppercase tracking-wider">Total Dana Belum Dibayar</p>
                    <p class="mt-2 text-2xl sm:text-3xl font-extrabold text-carbon tabular-nums tracking-tight">
                        Rp {{ number_format($statistik['dana_belum_dibayar'], 0, ',', '.') }}
                    </p>
                </div>
                <p class="mt-2 text-xs text-carbon-muted tabular-nums">
                    Aktif: <strong class="text-carbon">Rp {{ number_format($statistik['dana_belum_dibayar_aktif'], 0, ',', '.') }}</strong>
                    &bull; Tidak Bayar: <strong class="text-carbon">Rp {{ number_format($statistik['dana_tidak_bayar'], 0, ',', '.') }}</strong>
                </p>
            </div>
        </div>

        <!-- Filter Rekapitulasi -->
        <form method="GET" action="{{ route('dasbor.tagihan.index') }}" class="p-4 rounded-2xl bg-surface border border-slate-warm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div>
                <label class="block text-xs font-bold text-carbon-muted mb-1">Kategori</label>
                <select name="kategori" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon">
                    <option value="semua" @selected($filter['kategori'] === 'semua')>Semua Kategori</option>
                    <option value="praktikum" @selected($filter['kategori'] === 'praktikum')>Praktikum</option>
                    <option value="skripsi" @selected($filter['kategori'] === 'skripsi')>Skripsi</option>
                    <option value="cuti" @selected($filter['kategori'] === 'cuti')>Cuti Akademik</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-carbon-muted mb-1">Periode Akademik</label>
                <select name="periode_id" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon">
                    <option value="semua">Semua Periode</option>
                    @foreach($daftarPeriode as $periode)
                        <option value="{{ $periode->id }}" @selected((string) $filter['periode_id'] === (string) $periode->id)>{{ $periode->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-carbon-muted mb-1">Program Studi</label>
                <select name="prodi_id" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon">
                    <option value="semua">Semua Prodi</option>
                    @foreach($daftarProdi as $prodi)
                        <option value="{{ $prodi->id }}" @selected((string) $filter['prodi_id'] === (string) $prodi->id)>{{ $prodi->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-carbon-muted mb-1">Angkatan</label>
                <select name="angkatan" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon">
                    <option value="semua">Semua Angkatan</option>
                    @foreach($daftarAngkatan as $angk)
                        <option value="{{ $angk }}" @selected((string) $filter['angkatan'] === (string) $angk)>{{ $angk }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-carbon-muted mb-1">Tagihan Spesifik</label>
                <select name="tagihan_id" class="w-full min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon">
                    <option value="">Semua Tagihan</option>
                    @foreach($pilihanTagihan as $tOpt)
                        <option value="{{ $tOpt->id }}" @selected((string) $filter['tagihan_id'] === (string) $tOpt->id)>
                            [{{ $tOpt->kategori?->label() }}] {{ $tOpt->judul }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="flex-1 min-h-[40px] px-4 py-1.5 rounded-xl bg-carbon text-surface text-xs font-bold cursor-pointer">
                    Terapkan
                </button>
                <a href="{{ route('dasbor.tagihan.index', ['tab' => $tab]) }}" class="min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm bg-surface text-xs font-semibold text-carbon flex items-center">
                    Reset
                </a>
            </div>
        </form>

        @if($tab === 'ringkasan')
            <!-- Ringkasan Pembayaran Layanan (Cuti, Remedial & Yudisium) di Menu Tagihan -->
            <div class="p-6 rounded-2xl bg-surface border border-slate-warm space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-subtle pb-3">
                    <div>
                        <h2 class="text-sm font-bold text-carbon">Rekapan Pembayaran Layanan (Cuti, Remedial &amp; Yudisium)</h2>
                        <p class="text-xs text-carbon-muted">Seluruh pembayaran layanan mahasiswa beserta kwitansi resminya terangkum bersama tagihan fakultas.</p>
                    </div>
                    <a
                        href="{{ route('dasbor.tagihan.index', array_merge(request()->query(), ['tab' => 'pembayaran'])) }}"
                        class="min-h-[38px] inline-flex items-center px-3.5 py-1.5 rounded-xl border border-slate-warm bg-surface hover:bg-carrara text-xs font-semibold text-carbon shrink-0"
                    >
                        Lihat Daftar &amp; Kwitansi &rarr;
                    </a>
                </div>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl bg-carrara/60 border border-slate-warm">
                        <span class="text-carbon-muted block">Total Transaksi Layanan</span>
                        <strong class="text-lg font-extrabold text-carbon tabular-nums">{{ number_format($rekapPembayaranLayanan['total_count'] ?? 0, 0, ',', '.') }}</strong>
                    </div>
                    <div class="p-3.5 rounded-xl bg-status-success-bg/60 border border-status-success-border">
                        <span class="text-status-success block">Lunas / Kwitansi Terbit</span>
                        <strong class="text-lg font-extrabold text-carbon tabular-nums">{{ number_format($rekapPembayaranLayanan['lunas_count'] ?? 0, 0, ',', '.') }}</strong>
                    </div>
                    <div class="p-3.5 rounded-xl bg-carrara/60 border border-slate-warm">
                        <span class="text-carbon-muted block">Dana Masuk Layanan</span>
                        <strong class="text-lg font-extrabold text-status-success tabular-nums">Rp {{ number_format($rekapPembayaranLayanan['dana_masuk'] ?? 0, 0, ',', '.') }}</strong>
                    </div>
                    <div class="p-3.5 rounded-xl bg-status-warning-bg/60 border border-status-warning-border">
                        <span class="text-status-warning block">Piutang Layanan</span>
                        <strong class="text-lg font-extrabold text-carbon tabular-nums">Rp {{ number_format($rekapPembayaranLayanan['piutang_nominal'] ?? 0, 0, ',', '.') }}</strong>
                    </div>
                </div>
            </div>

            <!-- Progres Pembayaran Per Prodi -->
            <div class="p-6 rounded-2xl bg-surface border border-slate-warm space-y-4">
                <h2 class="text-sm font-bold text-carbon">Progres Pelunasan Per Program Studi</h2>
                @if(empty($statistik['progres_prodi']))
                    <p class="text-xs text-carbon-muted">Belum ada data tagihan mahasiswa sesuai filter yang dipilih.</p>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($statistik['progres_prodi'] as $row)
                            <div class="p-4 rounded-xl border border-slate-warm bg-carrara/50 space-y-2">
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="font-bold text-carbon">{{ $row['nama_prodi'] }}</span>
                                    <span class="font-bold tabular-nums text-status-success">
                                        {{ $row['lunas'] }}/{{ $row['total'] }} Lunas ({{ $row['persentase'] }}%)
                                    </span>
                                </div>
                                <div class="w-full h-2.5 rounded-full bg-chalk overflow-hidden">
                                    <div class="h-full bg-status-success rounded-full" style="width: {{ min(100, $row['persentase']) }}%"></div>
                                </div>
                                <div class="flex flex-wrap items-center justify-between text-xs text-carbon-muted tabular-nums">
                                    <span>Masuk: <strong class="text-carbon">Rp {{ number_format($row['dana_masuk'], 0, ',', '.') }}</strong></span>
                                    <span>Belum: <strong class="text-carbon">Rp {{ number_format($row['dana_belum_dibayar'], 0, ',', '.') }}</strong></span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Rekap Per Tagihan -->
            <div class="p-6 rounded-2xl bg-surface border border-slate-warm space-y-4">
                <h2 class="text-sm font-bold text-carbon">Rekapitulasi Per Kegiatan Tagihan</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-warm text-[11px] font-bold uppercase tracking-wider text-carbon-muted">
                                <th class="py-3 px-3">Judul Tagihan</th>
                                <th class="py-3 px-3">Kategori</th>
                                <th class="py-3 px-3 text-right">Lunas / Total</th>
                                <th class="py-3 px-3 text-right">Antrean</th>
                                <th class="py-3 px-3 text-right">Tidak Bayar</th>
                                <th class="py-3 px-3 text-right">Dana Masuk</th>
                                <th class="py-3 px-3 text-right">Belum Dibayar</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-subtle">
                            @forelse($statistik['rekap_tagihan'] as $rekap)
                                @php $t = $rekap['tagihan']; @endphp
                                <tr>
                                    <td class="py-3 px-3 font-semibold text-carbon">{{ $t->judul }}</td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $t->kategori->badgeClass() }}">
                                            {{ $t->kategori->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums">{{ $rekap['lunas'] }} / {{ $rekap['total'] }}</td>
                                    <td class="py-3 px-3 text-right tabular-nums">{{ $rekap['antrean'] }}</td>
                                    <td class="py-3 px-3 text-right tabular-nums">{{ $rekap['tidak_bayar'] }}</td>
                                    <td class="py-3 px-3 text-right font-bold tabular-nums text-status-success">
                                        Rp {{ number_format($rekap['dana_masuk'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums text-status-warning">
                                        Rp {{ number_format($rekap['dana_belum_dibayar'], 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <a href="{{ route('dasbor.tagihan.show', $t) }}" class="text-milano font-semibold hover:underline">
                                            Kelola / Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-6 text-center text-carbon-muted">Belum ada data tagihan sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @elseif($tab === 'pembayaran')
            <!-- Tab 3: Rekapan Seluruh Pembayaran & Kwitansi (Layanan + Tagihan) -->
            <div class="p-6 rounded-2xl bg-surface border border-slate-warm space-y-5">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-slate-subtle pb-4">
                    <div>
                        <h2 class="text-sm font-bold text-carbon">Pembayaran &amp; Kwitansi Layanan Mahasiswa</h2>
                        <p class="text-xs text-carbon-muted">Rekapan Cuti Akademik, Ujian Remedial, dan Yudisium beserta akses langsung kwitansi PDF.</p>
                    </div>
                    <form method="GET" action="{{ route('dasbor.tagihan.index') }}" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="tab" value="pembayaran">
                        <input type="hidden" name="periode_id" value="{{ $filter['periode_id'] }}">
                        <input type="hidden" name="prodi_id" value="{{ $filter['prodi_id'] }}">
                        <input type="hidden" name="angkatan" value="{{ $filter['angkatan'] }}">
                        <select name="layanan" class="min-h-[38px] px-3 py-1 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                            <option value="semua" @selected(($layananFilter ?? 'semua') === 'semua')>Semua Layanan</option>
                            <option value="cuti" @selected(($layananFilter ?? 'semua') === 'cuti')>Cuti Akademik</option>
                            <option value="remedial" @selected(($layananFilter ?? 'semua') === 'remedial')>Ujian Remedial</option>
                            <option value="yudisium" @selected(($layananFilter ?? 'semua') === 'yudisium')>Yudisium</option>
                        </select>
                        <select name="status_bayar" class="min-h-[38px] px-3 py-1 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                            <option value="semua" @selected(($statusBayarLayananFilter ?? 'semua') === 'semua')>Semua Status</option>
                            <option value="lunas" @selected(($statusBayarLayananFilter ?? 'semua') === 'lunas')>Lunas Sah</option>
                            <option value="piutang" @selected(($statusBayarLayananFilter ?? 'semua') === 'piutang')>Piutang / Belum Lunas</option>
                            <option value="menunggu" @selected(($statusBayarLayananFilter ?? 'semua') === 'menunggu')>Menunggu Validasi</option>
                            <option value="ditolak" @selected(($statusBayarLayananFilter ?? 'semua') === 'ditolak')>Ditolak / Revisi</option>
                        </select>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari Nama / NIM / Tiket..." class="min-h-[38px] px-3 py-1 rounded-xl border border-slate-warm bg-surface text-xs text-carbon">
                        <button type="submit" class="min-h-[38px] px-3.5 py-1 rounded-xl bg-carbon text-surface text-xs font-bold cursor-pointer">Filter</button>
                    </form>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-warm text-[11px] font-bold uppercase tracking-wider text-carbon-muted">
                                <th class="py-3 px-3">Tiket &amp; Layanan</th>
                                <th class="py-3 px-3">Mahasiswa</th>
                                <th class="py-3 px-3 text-right">Nominal</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3">Kwitansi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-subtle">
                            @forelse($daftarPembayaranLayanan as $pLayanan)
                                @php
                                    $statusKey = $pembayaranLayananService->statusBayar($pLayanan);
                                    $nominalLayanan = $pembayaranLayananService->nominalPembayaran($pLayanan);
                                    $dokKw = $pLayanan->dokumenKwitansi?->isSah() ? $pLayanan->dokumenKwitansi : null;
                                @endphp
                                <tr>
                                    <td class="py-3 px-3">
                                        <span class="font-mono font-bold text-carbon block">{{ $pLayanan->nomor_tiket }}</span>
                                        <span class="text-carbon-muted">{{ $pembayaranLayananService->labelSumberDana($pLayanan) }}</span>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="font-semibold text-carbon block">{{ $pLayanan->user?->nama ?? '-' }}</span>
                                        <span class="font-mono text-carbon-muted">{{ $pLayanan->user?->profilMahasiswa?->nim ?? '-' }}</span>
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold tabular-nums text-carbon">
                                        {{ $nominalLayanan > 0 ? 'Rp '.number_format($nominalLayanan, 0, ',', '.') : 'Belum diinput' }}
                                    </td>
                                    <td class="py-3 px-3">
                                        @if($statusKey === 'lunas')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-status-success-bg text-status-success border border-status-success-border">Lunas Sah</span>
                                        @elseif($statusKey === 'ditolak')
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-status-danger-bg text-status-danger border border-status-danger-border">Perlu Revisi</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-status-warning-bg text-status-warning border border-status-warning-border">Menunggu Validasi</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        @if($dokKw && $dokKw->punyaBerkasFisik())
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-[11px] text-carbon-muted">{{ $dokKw->nomor_surat }}</span>
                                                <a href="{{ route('dokumen.unduh', $dokKw->id) }}" class="px-2.5 py-1 rounded-lg bg-status-success text-surface text-[11px] font-bold hover:opacity-90">
                                                    Unduh Kwitansi
                                                </a>
                                            </div>
                                        @else
                                            <span class="text-carbon-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-carbon-muted">Belum ada transaksi pembayaran layanan sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($daftarPembayaranLayanan->hasPages())
                    <div class="pt-2">{{ $daftarPembayaranLayanan->links() }}</div>
                @endif
            </div>

            <!-- Tabel Rekapan Kwitansi Tagihan (Praktikum, Skripsi & Cuti) -->
            <div class="p-6 rounded-2xl bg-surface border border-slate-warm space-y-4">
                <h2 class="text-sm font-bold text-carbon">Rekapan Pembayaran &amp; Kwitansi Tagihan (Praktikum, Skripsi &amp; Cuti)</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-warm text-[11px] font-bold uppercase tracking-wider text-carbon-muted">
                                <th class="py-3 px-3">Tagihan</th>
                                <th class="py-3 px-3">Mahasiswa</th>
                                <th class="py-3 px-3 text-right">Nominal</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3">Kwitansi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-subtle">
                            @forelse($daftarKwitansiTagihan as $tmRow)
                                <tr>
                                    <td class="py-3 px-3">
                                        <span class="font-semibold text-carbon block">{{ $tmRow->tagihan?->judul }}</span>
                                        <span class="px-2 py-0.5 rounded-full border text-[10px] font-semibold {{ $tmRow->tagihan?->kategori?->badgeClass() }}">
                                            {{ $tmRow->tagihan?->kategori?->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="font-semibold text-carbon block">{{ $tmRow->user?->nama ?? '-' }}</span>
                                        <span class="font-mono text-carbon-muted">{{ $tmRow->user?->profilMahasiswa?->nim ?? '-' }}</span>
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold tabular-nums text-carbon">
                                        Rp {{ number_format((int) $tmRow->nominal_total, 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold {{ $tmRow->status->badgeClass() }}">
                                            {{ $tmRow->status->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 whitespace-nowrap">
                                        @if($tmRow->dokumen && $tmRow->dokumen->isSah())
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono text-[11px] text-carbon-muted">{{ $tmRow->dokumen->nomor_surat }}</span>
                                                <a href="{{ route('dokumen.unduh', $tmRow->dokumen->id) }}" class="px-2.5 py-1 rounded-lg bg-status-success text-surface text-[11px] font-bold hover:opacity-90">
                                                    Unduh Kwitansi
                                                </a>
                                            </div>
                                        @else
                                            <span class="text-carbon-muted">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-carbon-muted">Belum ada data tagihan mahasiswa sesuai filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($daftarKwitansiTagihan->hasPages())
                    <div class="pt-2">{{ $daftarKwitansiTagihan->links() }}</div>
                @endif
            </div>
        @else
            <!-- Tab Daftar Tagihan -->
            <div class="p-6 rounded-2xl bg-surface border border-slate-warm space-y-4">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-slate-warm text-[11px] font-bold uppercase tracking-wider text-carbon-muted">
                                <th class="py-3 px-3">Judul Tagihan</th>
                                <th class="py-3 px-3">Kategori</th>
                                <th class="py-3 px-3">Periode</th>
                                <th class="py-3 px-3">Batas Bayar</th>
                                <th class="py-3 px-3 text-right">Lunas / Penerima</th>
                                <th class="py-3 px-3 text-right">Dana Masuk</th>
                                <th class="py-3 px-3">Status</th>
                                <th class="py-3 px-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-subtle">
                            @forelse($daftarTagihan as $t)
                                <tr>
                                    <td class="py-3 px-3">
                                        <p class="font-bold text-carbon">{{ $t->judul }}</p>
                                        <p class="text-[11px] text-carbon-muted">
                                            {{ $t->tagihanProdi->map(fn ($tp) => $tp->prodi?->nama)->filter()->implode(', ') }}
                                        </p>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $t->kategori->badgeClass() }}">
                                            {{ $t->kategori->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-carbon-body">{{ $t->periode?->nama ?? '-' }}</td>
                                    <td class="py-3 px-3 text-carbon-body">
                                        {{ $t->batas_bayar ? $t->batas_bayar->translatedFormat('d M Y') : 'Tanpa batas' }}
                                    </td>
                                    <td class="py-3 px-3 text-right tabular-nums">
                                        <span class="font-bold text-carbon">{{ $t->lunas_count }}</span> / {{ $t->total_penerima_count }}
                                        @if($t->antrean_count > 0)
                                            <span class="block text-[10px] text-status-info">{{ $t->antrean_count }} antrean cek</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-3 text-right font-bold tabular-nums text-status-success">
                                        Rp {{ number_format((int) ($t->total_dana_lunas ?? 0), 0, ',', '.') }}
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded-full border text-[11px] font-semibold {{ $t->status->badgeClass() }}">
                                            {{ $t->status->label() }}
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <a href="{{ route('dasbor.tagihan.show', $t) }}" class="px-3 py-1.5 rounded-lg border border-slate-warm hover:bg-carrara font-semibold text-carbon inline-block">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="py-6 text-center text-carbon-muted">Belum ada tagihan yang diterbitkan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($daftarTagihan->hasPages())
                    <div class="pt-3">
                        {{ $daftarTagihan->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-layouts.app>
