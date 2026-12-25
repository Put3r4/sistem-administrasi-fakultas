<x-layouts.app>
    <x-slot:title>Tagihan Saya - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tagihan']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman
            judul="Tagihan &amp; Rekapan Pembayaran Mahasiswa"
        />

        @if(session('status'))
            <div class="p-4 rounded-xl bg-status-success-bg border border-status-success-border text-status-success text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Ringkasan Cepat -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <x-kartu-statistik judul="Perlu Dibayar" :nilai="(string) $ringkasan['perlu_bayar']" />
            <x-kartu-statistik judul="Menunggu Verifikasi" :nilai="(string) $ringkasan['menunggu']" />
            <x-kartu-statistik judul="Lunas" :nilai="(string) $ringkasan['lunas']" />
            <x-kartu-statistik judul="Tidak Bayar" :nilai="(string) $ringkasan['tidak_bayar']" />
        </div>

        <!-- Filter Kategori & Status -->
        <form method="GET" action="{{ route('dasbor.mahasiswa.tagihan.index') }}" class="flex flex-wrap items-center gap-2.5">
            <select name="kategori" class="min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon">
                <option value="semua" @selected($kategoriFilter === 'semua')>Semua Kategori</option>
                <option value="praktikum" @selected($kategoriFilter === 'praktikum')>Praktikum</option>
                <option value="skripsi" @selected($kategoriFilter === 'skripsi')>Skripsi</option>
                <option value="cuti" @selected($kategoriFilter === 'cuti')>Cuti Akademik</option>
                <option value="remedial" @selected($kategoriFilter === 'remedial')>Ujian Remedial</option>
                <option value="yudisium" @selected($kategoriFilter === 'yudisium')>Yudisium</option>
            </select>
            <select name="status" class="min-h-[40px] px-3 py-1.5 rounded-xl border border-slate-warm text-xs bg-surface text-carbon">
                <option value="semua" @selected($statusFilter === 'semua')>Semua Status</option>
                @foreach($daftarStatus as $st)
                    <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
            <button type="submit" class="min-h-[40px] px-4 py-1.5 rounded-xl bg-carbon text-surface text-xs font-bold cursor-pointer">
                Terapkan
            </button>
        </form>

        <!-- Daftar Kartu Tagihan Fakultas (Praktikum, Skripsi & Cuti) -->
        <div class="space-y-4">
            @forelse($daftarTagihan as $tm)
                @php
                    $tagihan = $tm->tagihan;
                    $tp = $tm->tagihanProdi;
                    $batasEfektif = $tm->batasBayarEfektif();
                @endphp
                <div class="p-5 sm:p-6 rounded-2xl bg-surface border border-slate-warm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold {{ $tagihan?->kategori?->badgeClass() }}">
                                    {{ $tagihan?->kategori?->label() }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold {{ $tm->status->badgeClass() }}">
                                    {{ $tm->status->label() }}
                                </span>
                                <span class="text-xs text-carbon-muted">{{ $tagihan?->periode?->nama }}</span>
                            </div>
                            <h2 class="text-base font-extrabold text-carbon">{{ $tagihan?->judul }}</h2>
                            @if($batasEfektif)
                                <p class="text-xs text-carbon-muted">
                                    Batas Pembayaran:
                                    <strong class="text-carbon">{{ $batasEfektif->translatedFormat('d F Y') }}</strong>
                                    @if($tm->batas_bayar_khusus)
                                        <span class="text-status-success font-semibold">(Perpanjangan Khusus)</span>
                                    @endif
                                </p>
                            @endif
                        </div>

                        <div class="text-left sm:text-right space-y-1">
                            <span class="text-[11px] uppercase font-bold text-carbon-muted block">Total Tagihan</span>
                            <div class="flex sm:justify-end items-center gap-2">
                                <span class="text-xl font-extrabold text-carbon tabular-nums">
                                    Rp {{ number_format($tm->nominal_total, 0, ',', '.') }}
                                </span>
                                <x-tombol-salin :nilai="(string) $tm->nominal_total" :hanya-angka="true" ukuran="xs" aria-label="Salin nominal tagihan" />
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-subtle text-xs">
                        <div class="space-y-1.5">
                            <p class="font-bold text-carbon">Rincian Item:</p>
                            <ul class="space-y-1 text-carbon-body">
                                @foreach($tm->rincian_snapshot ?? [] as $item)
                                    <li class="flex justify-between gap-2">
                                        <span>{{ $item['nama_item'] ?? '-' }}</span>
                                        <span class="font-semibold tabular-nums">Rp {{ number_format((int) ($item['nominal'] ?? 0), 0, ',', '.') }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="p-3.5 rounded-xl bg-carrara/50 border border-slate-warm space-y-1">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-carbon-muted">Rekening Tujuan Transfer</p>
                            <p class="font-bold text-carbon">{{ $tp?->nama_bank }}</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-extrabold text-sm text-carbon">{{ $tp?->nomor_rekening }}</span>
                                <x-tombol-salin :nilai="$tp?->nomor_rekening ?? ''" :hanya-angka="true" ukuran="xs" aria-label="Salin nomor rekening tujuan" />
                            </div>
                            <p class="text-carbon-body">a.n. {{ $tp?->atas_nama_rekening }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
                        @if($tm->status === \App\Enums\StatusTagihanMahasiswa::Lunas && $tm->dokumen)
                            <a href="{{ route('dokumen.unduh', $tm->dokumen) }}" class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl bg-status-success text-surface text-xs font-bold">
                                Unduh Kwitansi (PDF)
                            </a>
                        @endif

                        <a
                            href="{{ route('dasbor.mahasiswa.tagihan.show', $tm) }}"
                            class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl text-xs font-bold {{ $tm->bisaDikirimPembayaran() ? 'bg-milano text-surface hover:bg-milano-hover' : 'border border-slate-warm bg-surface text-carbon hover:bg-carrara' }}"
                        >
                            @if($tm->status === \App\Enums\StatusTagihanMahasiswa::PerluRevisi && $tm->bisaDikirimPembayaran())
                                Perbaiki &amp; Unggah Ulang Bukti
                            @elseif($tm->bisaDikirimPembayaran())
                                Bayar &amp; Unggah Bukti
                            @else
                                Lihat Detail
                            @endif
                        </a>
                    </div>
                </div>
            @empty
                @if(($daftarPembayaranLayanan ?? collect())->isEmpty())
                    <div class="p-8 rounded-2xl bg-surface border border-slate-warm text-center space-y-2">
                        <p class="text-sm font-bold text-carbon">Belum Ada Tagihan</p>
                        <p class="text-xs text-carbon-muted">Anda belum memiliki tagihan maupun pembayaran layanan pada filter yang dipilih.</p>
                    </div>
                @endif
            @endforelse
        </div>

        <!-- Rekapan Pembayaran & Kwitansi Layanan Administrasi (Cuti, Remedial & Yudisium) -->
        @if(($daftarPembayaranLayanan ?? collect())->isNotEmpty())
            <div class="p-5 sm:p-6 rounded-2xl bg-surface border border-slate-warm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-subtle pb-3">
                    <div>
                        <h2 class="text-base font-bold text-carbon">Rekapan Pembayaran &amp; Kwitansi Layanan</h2>
                        <p class="text-xs text-carbon-muted">Pembayaran Cuti Akademik, Ujian Remedial, dan Yudisium beserta kwitansi resminya.</p>
                    </div>
                    @if(($ringkasanLayanan['total_nominal_lunas'] ?? 0) > 0)
                        <span class="text-xs font-bold text-status-success tabular-nums">
                            Total Lunas: Rp {{ number_format((int) $ringkasanLayanan['total_nominal_lunas'], 0, ',', '.') }}
                        </span>
                    @endif
                </div>

                <div class="space-y-3">
                    @foreach($daftarPembayaranLayanan as $pLayanan)
                        @php
                            $statusBayar = $pembayaranLayananService->statusBayar($pLayanan);
                            $nominalBayar = $pembayaranLayananService->nominalPembayaran($pLayanan);
                            $sumberDana = $pembayaranLayananService->labelSumberDana($pLayanan);
                            $dokKw = $pLayanan->dokumenKwitansi?->isSah() ? $pLayanan->dokumenKwitansi : null;
                        @endphp
                        <div class="p-4 rounded-xl border border-slate-warm bg-carrara/40 flex flex-col md:flex-row md:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-carbon">{{ $pLayanan->nomor_tiket }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-surface border border-slate-warm text-carbon">
                                        {{ $sumberDana }}
                                    </span>
                                    @if($statusBayar === 'lunas')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-status-success-bg text-status-success border border-status-success-border">Lunas Sah</span>
                                    @elseif($statusBayar === 'ditolak')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-status-danger-bg text-status-danger border border-status-danger-border">Perlu Revisi</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-status-warning-bg text-status-warning border border-status-warning-border">Menunggu Validasi</span>
                                    @endif
                                </div>
                                <p class="text-xs text-carbon-body">
                                    Nominal:
                                    <strong class="text-carbon tabular-nums">
                                        {{ $nominalBayar > 0 ? 'Rp '.number_format($nominalBayar, 0, ',', '.') : 'Menunggu pencatatan nominal' }}
                                    </strong>
                                    @if($dokKw)
                                        &bull; Kwitansi: <span class="font-mono text-carbon">{{ $dokKw->nomor_surat }}</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if($dokKw && $dokKw->punyaBerkasFisik())
                                    <a
                                        href="{{ route('dokumen.lihat', $dokKw->id) }}"
                                        target="_blank"
                                        class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-status-info text-status-info text-xs font-semibold hover:bg-status-info-bg"
                                    >
                                        Lihat Kwitansi
                                    </a>
                                    <a
                                        href="{{ route('dokumen.unduh', $dokKw->id) }}"
                                        class="min-h-[38px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-status-success text-surface text-xs font-bold hover:opacity-90"
                                    >
                                        Unduh Kwitansi (PDF)
                                    </a>
                                @endif
                                <a
                                    href="{{ route('dasbor.mahasiswa.pengajuan.show', $pLayanan->id) }}"
                                    class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-slate-warm bg-surface hover:bg-carrara text-carbon text-xs font-semibold"
                                >
                                    Detail Pengajuan
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
