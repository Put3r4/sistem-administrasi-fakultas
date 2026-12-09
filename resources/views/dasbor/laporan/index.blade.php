<x-layouts.app>
    <x-slot:title>Laporan & Analitik Administrasi - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Laporan & Ekspor Data']
        ]
    </x-slot:breadcrumbs>

    <x-judul-halaman 
        judul="Laporan dan Ekspor Data"
        deskripsi="Pusat analitik operasional layanan akademik, persuratan dinas, dan rekapitulasi data mahasiswa per program studi di lingkungan FRS UTS (Modul M5)."
    >
        <x-slot:aksi>
            <a 
                href="{{ route('dasbor.laporan.ekspor', ['prodi' => $prodiFilter, 'status' => $statusFilter]) }}" 
                class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-semibold hover:bg-[#165129] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Unduh Rekap Excel (.xlsx)</span>
            </a>
        </x-slot:aksi>
    </x-judul-halaman>

    <div class="space-y-6">
        <!-- 4 Kartu Statistik KPI Layanan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-kartu-statistik 
                judul="Total Permohonan Masuk"
                :nilai="(string) $totalPengajuan"
                satuan="Pengajuan"
                keterangan="Akumulasi seluruh layanan FRS"
            />
            <x-kartu-statistik 
                judul="Permohonan Selesai"
                :nilai="(string) $totalSelesai"
                satuan="Tervalidasi"
                keterangan="Telah tuntas diproses & diterbitkan"
                :trenPositif="true"
            />
            <x-kartu-statistik 
                judul="Sedang Diproses"
                :nilai="(string) $totalDiproses"
                satuan="Antrean"
                keterangan="Dalam peninjauan verifikator"
            />
            <x-kartu-statistik 
                judul="Dokumen Sah Diterbitkan"
                :nilai="(string) $totalDokumenSah"
                satuan="Surat Ber-QR"
                keterangan="Surat resmi ber-hash SHA-256"
                :trenPositif="true"
            />
        </div>

        <!-- Tautan Cepat Ekspor Tagihan Praktikum & Skripsi -->
        @if(Route::has('dasbor.tagihan.ekspor') && auth()->user()?->can('lihat-rekap-tagihan'))
            <div class="p-5 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#BB080B]">Keuangan &amp; Tagihan</span>
                    <h2 class="text-sm font-bold text-[#191919] mt-0.5">Ekspor Rekap Tagihan Mahasiswa (Praktikum &amp; Skripsi)</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Unduh laporan status Lunas, Belum Lunas, Antrean Verifikasi, dan Tidak Bayar dalam format Excel (.xlsx).</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('dasbor.tagihan.ekspor', ['kategori' => 'keduanya']) }}" class="px-3.5 py-2 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white text-xs font-bold transition-colors">
                        Unduh Semua (.xlsx)
                    </a>
                    <a href="{{ route('dasbor.tagihan.ekspor', ['kategori' => 'praktikum']) }}" class="px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-[#FAF8F5] hover:bg-[#F0EDE8] text-[#191919] text-xs font-semibold transition-colors">
                        Praktikum
                    </a>
                    <a href="{{ route('dasbor.tagihan.ekspor', ['kategori' => 'skripsi']) }}" class="px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-[#FAF8F5] hover:bg-[#F0EDE8] text-[#191919] text-xs font-semibold transition-colors">
                        Skripsi
                    </a>
                    <a href="{{ route('dasbor.tagihan.index') }}" class="px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-[#BB080B] text-xs font-bold hover:underline">
                        Buka Ringkasan Tagihan
                    </a>
                </div>
            </div>
        @endif

        <!-- 2 Kolom Ringkasan: Sebaran Prodi & Sebaran Kategori Layanan -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
            <!-- Distribusi Program Studi -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <div class="pb-3 border-b border-[#C9C5BE]">
                        <h2 class="text-base font-bold text-[#191919]">Distribusi Permohonan per Program Studi</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Proporsi pengajuan layanan dari 4 program studi di Fakultas Rekayasa Sistem.</p>
                    </div>

                    <div class="space-y-3">
                        @foreach($statistikProdi as $p)
                            @php
                                $persen = $totalPengajuan > 0 ? round(($p['total'] / $totalPengajuan) * 100) : 0;
                            @endphp
                            <div class="space-y-1 text-xs">
                                <div class="flex items-center justify-between font-semibold">
                                    <span class="text-[#191919]">{{ $p['nama'] }}</span>
                                    <span class="font-mono text-neutral-600">{{ $p['total'] }} Permohonan ({{ $persen }}%)</span>
                                </div>
                                <div class="w-full h-2.5 rounded-full bg-[#E8E5DF] overflow-hidden">
                                    <div class="h-full bg-[#BB080B] rounded-full transition-all duration-500" style="width: {{ $persen }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-[#C9C5BE]/60 flex flex-wrap items-center justify-between gap-2 text-[11px] text-neutral-500">
                    <span>Total akumulasi pengajuan masuk: <strong class="text-[#191919] font-mono">{{ $totalPengajuan }}</strong></span>
                    <span>Ditolak: <strong class="text-[#BB080B] font-mono">{{ $totalDitolak }}</strong></span>
                </div>
            </div>

            <!-- Rekapitulasi Kelompok Layanan -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <div class="pb-3 border-b border-[#C9C5BE]">
                        <h2 class="text-base font-bold text-[#191919]">Katalog Klaster Layanan Aktif</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Pengelompokan ragam layanan administrasi digital yang beroperasi di FRS UTS.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($kelompokLayanan as $kl)
                            <div class="p-4 rounded-2xl bg-[#FBF9F5] border border-[#C9C5BE]/60 flex items-center justify-between">
                                <div class="space-y-0.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#945B00] block">Klaster</span>
                                    <span class="text-xs font-bold text-[#191919]">{{ ucfirst($kl->kelompok) }}</span>
                                </div>
                                <span class="px-2.5 py-1 rounded-xl text-xs font-mono font-extrabold bg-white border border-[#C9C5BE] text-[#191919]">
                                    {{ $kl->jumlah_layanan }} Modul
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Pengajuan Layanan Administrasi & Filter -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-4 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Data Pengajuan Layanan Administrasi</h2>
                </div>

                <!-- Form Filter -->
                <form action="{{ request()->url() }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <select 
                        name="prodi" 
                        onchange="this.form.submit()" 
                        class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                        <option value="semua">Semua Program Studi</option>
                        @foreach($daftarProdi as $pr)
                            <option value="{{ $pr->id }}" {{ $prodiFilter == $pr->id ? 'selected' : '' }}>
                                {{ $pr->nama }}
                            </option>
                        @endforeach
                    </select>

                    <select 
                        name="status" 
                        onchange="this.form.submit()" 
                        class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] text-xs bg-white text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                    >
                        <option value="semua" {{ $statusFilter === 'semua' ? 'selected' : '' }}>Semua Status</option>
                        <option value="diajukan" {{ $statusFilter === 'diajukan' ? 'selected' : '' }}>Diajukan</option>
                        <option value="diproses" {{ $statusFilter === 'diproses' ? 'selected' : '' }}>Diproses</option>
                        <option value="selesai" {{ $statusFilter === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        <option value="ditolak" {{ $statusFilter === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                    </select>
                </form>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">No. Tiket</th>
                        <th class="px-4 py-3 text-left">Layanan</th>
                        <th class="px-4 py-3 text-left">Pemohon & Prodi</th>
                        <th class="px-4 py-3 text-left">Tanggal Masuk</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Dokumen Sah</th>
                    </tr>
                </x-slot:header>

                @forelse($pengajuanTerbaru as $p)
                    <tr class="hover:bg-neutral-50/80 transition-colors">
                        <td class="px-4 py-3.5 whitespace-nowrap font-mono text-xs font-bold text-[#191919]">
                            {{ $p->nomor_tiket }}
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="text-xs font-semibold text-[#191919] block">{{ $p->layanan->nama }}</span>
                            <span class="text-[10px] text-neutral-400 uppercase tracking-wider">{{ $p->layanan->kelompok }}</span>
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="font-bold text-xs text-[#191919]">{{ $p->user->nama }}</p>
                            <p class="text-[11px] text-neutral-500 font-mono">
                                {{ $p->user->profilMahasiswa?->nim ?? $p->user->profilDosen?->nidn ?? '-' }}
                                &middot; {{ $p->user->profilMahasiswa?->prodi?->nama ?? $p->user->profilDosen?->prodi?->nama ?? '-' }}
                            </p>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap text-xs text-neutral-600 font-mono tabular-nums">
                            {{ $p->created_at->format('d/m/Y · H.i') }} WITA
                        </td>
                        @php
                            $statusVal = $p->status instanceof \App\Enums\StatusPengajuan ? $p->status->value : (string) $p->status;
                        @endphp
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($statusVal === \App\Enums\StatusPengajuan::Selesai->value)
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#1E6B37]/10 text-[#1E6B37] border border-[#1E6B37]/25">
                                    Selesai
                                </span>
                            @elseif($statusVal === \App\Enums\StatusPengajuan::Ditolak->value)
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#BB080B]/10 text-[#BB080B] border border-[#BB080B]/25">
                                    Ditolak
                                </span>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                                    {{ $statusVal }}
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            @php
                                $dokumenTampil = $p->dokumen instanceof \Illuminate\Support\Collection
                                    ? ($p->dokumen->firstWhere('status', \App\Enums\StatusDokumen::Sah) ?? $p->dokumen->first())
                                    : $p->dokumen;
                            @endphp
                            @if($dokumenTampil)
                                <span class="font-mono text-xs font-bold text-[#1B4D89] block">{{ $dokumenTampil->nomor_surat }}</span>
                                <span class="text-[10px] text-neutral-400">QR Terverifikasi</span>
                            @else
                                <span class="text-xs text-neutral-400 italic">Belum terbit</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-xs text-neutral-500 italic">
                            Belum ada riwayat permohonan layanan pada filter ini.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            <div class="pt-3 border-t border-[#C9C5BE]/60">
                {{ $pengajuanTerbaru->links() }}
            </div>
        </div>
    </div>
</x-layouts.app>
