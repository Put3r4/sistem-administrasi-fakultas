<x-layouts.app>
    <x-slot:title>Dasbor Mahasiswa - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Mahasiswa']
        ]
    </x-slot:breadcrumbs>

    @php
        $user = auth()->user();
        $namaPengguna = $user ? $user->nama : 'Mahasiswa';
        $isPratinjau = $isPratinjau ?? (request()->routeIs('pratinjau*') || session('mode_pratinjau', false));

        $data = [
            'statistik' => [],
            'alert_revisi' => null,
            'layanan_saya' => [],
            'ajukan_layanan' => [],
            'mini_kalender' => ['semester' => 'Belum ada periode akademik aktif', 'agenda' => []],
        ];

        // Integrasi Data Riil M3 & M4
        $peminjamanTerlambatMhs = collect();
        $totalPeminjamanAktif = 0;
        $jatuhTempoTerdekat = null;
        $peminjamanSedangDipinjamList = collect();
        $tagihanPerluBayarMhs = collect();

        if ($user) {
            $totalAktif = \App\Models\Pengajuan::where('user_id', $user->id)
                ->whereIn('status', [
                    \App\Enums\StatusPengajuan::Diajukan,
                    \App\Enums\StatusPengajuan::DalamVerifikasi,
                    \App\Enums\StatusPengajuan::PerluRevisi,
                    \App\Enums\StatusPengajuan::Disetujui,
                ])->count();

            $totalDokumen = \App\Models\Dokumen::whereHas('pengajuan', fn($q) => $q->where('user_id', $user->id))
                ->where('status', 'Sah')
                ->count();

            // Peminjaman yang sedang dipinjam / dipakai (Milestone 4)
            $ruanganSedangDipinjam = \App\Models\PeminjamanRuangan::with(['ruangan', 'details.ruangan'])
                ->where('user_id', $user->id)
                ->whereIn('status', [
                    \App\Enums\StatusPeminjamanRuangan::Disetujui,
                    \App\Enums\StatusPeminjamanRuangan::Digunakan,
                ])
                ->latest()
                ->limit(10)
                ->get();

            $inventarisSedangDipinjam = \App\Models\PeminjamanInventaris::with('details.inventaris')
                ->where('user_id', $user->id)
                ->whereIn('status', [
                    \App\Enums\StatusPeminjamanInventaris::Dipinjam,
                    \App\Enums\StatusPeminjamanInventaris::Terlambat,
                ])
                ->latest()
                ->limit(10)
                ->get();

            $peminjamanTerlambatMhs = $inventarisSedangDipinjam->filter(
                fn ($p) => $p->status === \App\Enums\StatusPeminjamanInventaris::Terlambat
            );

            $ruanganPerluFotoSelesaiMhs = $ruanganSedangDipinjam->filter(
                fn ($p) => $p->fasePenggunaan() === 'perlu_foto_selesai'
            )->values();

            $peminjamanSedangDipinjamList = $ruanganSedangDipinjam
                ->map(fn ($p) => ['jenis' => 'ruangan', 'model' => $p])
                ->concat($inventarisSedangDipinjam->map(fn ($p) => ['jenis' => 'inventaris', 'model' => $p]))
                ->sortByDesc(fn ($row) => $row['model']->updated_at?->timestamp ?? 0)
                ->take(10)
                ->values();

            $totalPeminjamanAktif = $ruanganSedangDipinjam->count() + $inventarisSedangDipinjam->count();

            if (\Illuminate\Support\Facades\Schema::hasTable('tagihan_mahasiswa')) {
                $tagihanPerluBayarMhs = \App\Models\TagihanMahasiswa::query()
                    ->with(['tagihan', 'tagihanProdi'])
                    ->where('user_id', $user->id)
                    ->whereIn('status', [
                        \App\Enums\StatusTagihanMahasiswa::BelumLunas->value,
                        \App\Enums\StatusTagihanMahasiswa::PerluRevisi->value,
                    ])
                    ->latest('id')
                    ->limit(5)
                    ->get();
            }

            foreach ($ruanganSedangDipinjam as $pr) {
                $waktuSelesai = $pr->waktuSelesai();
                if (! $jatuhTempoTerdekat || $waktuSelesai->lt($jatuhTempoTerdekat)) {
                    $jatuhTempoTerdekat = $waktuSelesai;
                }
            }
            foreach ($inventarisSedangDipinjam as $pi) {
                if ($pi->rencana_kembali) {
                    $waktuSelesai = \Carbon\Carbon::parse($pi->rencana_kembali->format('Y-m-d').' 17:00:00');
                    if (! $jatuhTempoTerdekat || $waktuSelesai->lt($jatuhTempoTerdekat)) {
                        $jatuhTempoTerdekat = $waktuSelesai;
                    }
                }
            }

            $perluRevisiMhs = \App\Models\Pengajuan::where('user_id', $user->id)
                ->whereIn('status', [\App\Enums\StatusPengajuan::PerluRevisi, \App\Enums\StatusPengajuan::Ditolak])
                ->count();

            $data['statistik'] = [
                ['judul' => 'Pengajuan Berjalan', 'nilai' => $totalAktif, 'satuan' => 'Berkas', 'keterangan' => null, 'tren' => $totalAktif.' Aktif', 'trenPositif' => true],
                ['judul' => 'Perlu Revisi', 'nilai' => $perluRevisiMhs, 'satuan' => 'Berkas', 'keterangan' => null, 'tren' => $perluRevisiMhs > 0 ? 'Tindakan Segera' : 'Aman', 'trenPositif' => $perluRevisiMhs === 0],
                ['judul' => 'Dokumen Terbit', 'nilai' => $totalDokumen, 'satuan' => 'Dokumen', 'keterangan' => null, 'tren' => null, 'trenPositif' => true],
                ['judul' => 'Peminjaman Aktif', 'nilai' => $totalPeminjamanAktif, 'satuan' => 'Fasilitas', 'keterangan' => null, 'tren' => $jatuhTempoTerdekat ? $jatuhTempoTerdekat->diffForHumans() : 'Aman', 'trenPositif' => true],
            ];

            // Pengajuan Perlu Revisi / Ditolak untuk Alert
            $revisiTerbaru = \App\Models\Pengajuan::with('layanan')
                ->where('user_id', $user->id)
                ->whereIn('status', [\App\Enums\StatusPengajuan::PerluRevisi, \App\Enums\StatusPengajuan::Ditolak])
                ->latest()
                ->first();

            if ($revisiTerbaru) {
                $statusItemDitolak = \App\Models\StatusPersyaratanPengajuan::where('pengajuan_id', $revisiTerbaru->id)
                    ->where('status', 'Ditolak')
                    ->first();

                $data['alert_revisi'] = [
                    'id' => $revisiTerbaru->id,
                    'nomor_tiket' => $revisiTerbaru->nomor_tiket ?? 'TIKET-REVISI',
                    'layanan' => $revisiTerbaru->layanan?->nama ?? 'Layanan FRS',
                    'alasan' => $revisiTerbaru->alasan_penolakan ?? $statusItemDitolak?->catatan_revisi ?? 'Terdapat berkas yang belum memenuhi persyaratan.',
                    'waktu' => $revisiTerbaru->updated_at ? $revisiTerbaru->updated_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-',
                    'tenggat' => '3x24 Jam Kerja',
                ];
            } else {
                $data['alert_revisi'] = null;
            }

            // Riwayat Layanan Nyata (Dibatalkan hanya di filter Arsip halaman Layanan Saya)
            $pengajuanList = \App\Models\Pengajuan::with(['layanan', 'dokumenSahSemua.berkas'])
                ->where('user_id', $user->id)
                ->where('status', '!=', \App\Enums\StatusPengajuan::Dibatalkan)
                ->latest()
                ->take(5)
                ->get();

            if ($pengajuanList->isNotEmpty()) {
                $data['layanan_saya'] = $pengajuanList->map(function ($p) {
                    $dokumenList = $p->dokumenSahSemua
                        ->filter(fn ($dok) => $dok->punyaBerkasFisik())
                        ->values()
                        ->map(fn ($dok) => [
                            'id' => $dok->id,
                            'label' => $dok->labelJenisDokumen(),
                            'nomor_surat' => $dok->nomor_surat ?? '-',
                        ])
                        ->toArray();
                    $dokumenPertama = $dokumenList[0] ?? null;

                    return [
                        'id' => $p->id,
                        'nomor_tiket' => $p->nomor_tiket ?? 'DRAF',
                        'layanan' => $p->layanan?->nama ?? 'Layanan',
                        'tanggal' => $p->created_at ? $p->created_at->format('d/m/Y') : '-',
                        'status' => strtolower(str_replace(' ', '_', $p->status->value)),
                        'status_label' => $p->status->label(),
                        'dokumen_id' => $dokumenPertama['id'] ?? null,
                        'punya_berkas' => $dokumenPertama !== null,
                        'dokumen_list' => $dokumenList,
                    ];
                })->toArray();
            }

            // Katalog Layanan M5 Aktif dengan Periode Riil
            $katalogLayananAktif = \App\Models\Layanan::with(['jadwal' => fn ($q) => $q->where('is_active', true)])
                ->where('is_active', true)
                ->orderBy('urutan')
                ->get();

            if ($katalogLayananAktif->isNotEmpty()) {
                $periodeAktifMhs = \App\Models\PeriodeAkademik::aktif();
                $data['ajukan_layanan'] = $katalogLayananAktif->map(function ($layanan) use ($periodeAktifMhs) {
                    $terbuka = $layanan->apakahTerbuka($periodeAktifMhs);
                    $ketJadwal = $layanan->keteranganJadwal($periodeAktifMhs);

                    $ruteAjukan = ($layanan->slug === 'yudisium' || $layanan->kode === '15_16')
                        ? route('dasbor.mahasiswa.yudisium')
                        : (($layanan->slug === 'peminjaman-ruangan' || $layanan->kelompok === 'fasilitas')
                            ? route('dasbor.mahasiswa.peminjaman-ruangan')
                            : route('dasbor.mahasiswa.ajukan.buat', $layanan->slug));

                    return [
                        'id' => $layanan->id,
                        'nama' => $layanan->nama,
                        'kategori' => ucfirst($layanan->kelompok ?? 'Persuratan'),
                        'deskripsi' => $layanan->deskripsi,
                        'status' => $terbuka ? 'buka' : 'tutup',
                        'batas_periode' => $ketJadwal,
                        'periode' => $ketJadwal,
                        'link' => $ruteAjukan,
                    ];
                })->toArray();
            }

            $periodeAktifKalender = \App\Models\PeriodeAkademik::aktif();
            if ($periodeAktifKalender) {
                $data['mini_kalender'] = [
                    'semester' => $periodeAktifKalender->nama,
                    'agenda' => $periodeAktifKalender->agenda()
                        ->whereDate('tanggal_selesai', '>=', now('Asia/Makassar')->toDateString())
                        ->take(6)
                        ->get()
                        ->map(fn ($agenda) => [
                            'tanggal' => $agenda->tanggal_mulai->format('d/m').' - '.$agenda->tanggal_selesai->format('d/m/Y'),
                            'nama' => $agenda->judul,
                            'status' => $agenda->status_label,
                            'penting' => $agenda->apakahBerlangsung(),
                        ])
                        ->values()
                        ->all(),
                ];
            }
        }
    @endphp

    <div class="space-y-6">
        @if($isPratinjau)
            <!-- Pita Peringatan Mode Pratinjau (Mode Simulasi) -->
            <div class="p-4 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#945B00] shrink-0 animate-pulse" aria-hidden="true"></span>
                    <div class="text-xs">
                        <span class="font-bold">Mode pratinjau antarmuka</span>
                        <span class="text-neutral-700 ml-1">· Angka dan daftar pada dasbor ini berasal dari data sistem.</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#945B00]/10 text-[#945B00]">Super Admin Demo</span>
                    <a href="{{ route('dasbor') }}" class="text-xs font-semibold text-[#BB080B] hover:underline">Keluar Pratinjau</a>
                </div>
            </div>
        @endif

        <!-- Banner Sambutan Mahasiswa -->
        <div class="p-6 sm:p-8 rounded-3xl bg-[#191919] text-white shadow-md relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#BB080B]"></div>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                <div class="space-y-2 max-w-2xl">
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Selamat Datang, {{ $namaPengguna }}!
                    </h1>
                </div>

                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a 
                        href="{{ route('dasbor.mahasiswa.ajukan') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Ajukan Layanan Baru</span>
                    </a>
                    <a 
                        href="{{ route('dasbor.mahasiswa.dokumen') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold transition-all flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Dokumen Saya</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Banner Peringatan Keterlambatan Pengembalian Fasilitas / Inventaris (Milestone 4) -->
        @if(isset($peminjamanTerlambatMhs) && $peminjamanTerlambatMhs->isNotEmpty())
            <div class="p-5 rounded-2xl bg-[#FDE8E8] border-2 border-[#BB080B] text-[#BB080B] shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-[#BB080B] animate-ping shrink-0" aria-hidden="true"></span>
                        <h3 class="text-sm font-bold uppercase tracking-wide">
                            Peringatan: Anda Memiliki {{ $peminjamanTerlambatMhs->count() }} Peminjaman Melewati Batas Waktu (Terlambat)!
                        </h3>
                    </div>
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#BB080B] text-white">
                        Tindakan Mendesak
                    </span>
                </div>
                <p class="text-xs text-neutral-700 leading-relaxed">
                    Fasilitas laboratorium atau alat inventaris berikut telah melampaui jadwal pemakaian resmi. Harap segera lakukan pengembalian fisik kepada Kepala Lab atau staf Tata Usaha FRS untuk menghindari penonaktifan hak peminjaman.
                </p>
                <div class="divide-y divide-[#F8B4B4]/60 bg-white/70 rounded-xl border border-[#F8B4B4] overflow-hidden">
                    @foreach($peminjamanTerlambatMhs as $pt)
                        <div class="p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-[#BB080B]">{{ $pt->nomor_peminjaman }}</span>
                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-[#FDE8E8] text-[#BB080B]">
                                        {{ $pt instanceof \App\Models\PeminjamanRuangan ? 'Ruangan: ' . ($pt->ruangan?->nama ?? '-') : 'Inventaris (' . ($pt->details?->count() ?? 0) . ' item)' }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-neutral-600">
                                    Batas Pengembalian: 
                                    <strong>
                                        @if($pt instanceof \App\Models\PeminjamanRuangan)
                                            {{ $pt->tanggal_pinjam->format('d/m/Y') }} {{ $pt->jam_selesai }} WITA
                                        @else
                                            {{ $pt->rencana_kembali->format('d/m/Y') }} 17:00 WITA
                                        @endif
                                    </strong>
                                </p>
                            </div>
                            <a 
                                href="{{ $pt instanceof \App\Models\PeminjamanRuangan ? route('dasbor.mahasiswa.peminjaman-ruangan.show', $pt->id) : route('dasbor.mahasiswa.peminjaman-inventaris.show', $pt->id) }}" 
                                class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-colors shadow-2xs self-start sm:self-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                <span>Lihat Peminjaman</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Banner Pengingat Swafoto Selesai Ruangan -->
        @if(isset($ruanganPerluFotoSelesaiMhs) && $ruanganPerluFotoSelesaiMhs->isNotEmpty())
            <div class="p-4 rounded-2xl bg-status-warning-bg border border-status-warning-border text-status-warning space-y-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-status-warning animate-pulse shrink-0" aria-hidden="true"></span>
                    <h3 class="text-xs font-bold uppercase tracking-wide">
                        {{ $ruanganPerluFotoSelesaiMhs->count() }} Peminjaman Ruangan Perlu Foto Selesai
                    </h3>
                </div>
                <div class="divide-y divide-status-warning-border/60 bg-white/80 rounded-xl border border-status-warning-border overflow-hidden">
                    @foreach($ruanganPerluFotoSelesaiMhs as $prFoto)
                        <div class="p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <span class="font-mono font-bold text-carbon">{{ $prFoto->nomor_peminjaman }}</span>
                                <span class="text-carbon-body font-semibold ml-1.5">{{ $prFoto->labelRuangan() }}</span>
                                <span class="block text-[11px] text-carbon-muted">Selesai {{ $prFoto->waktuSelesai('Asia/Makassar')->format('d/m/Y H:i') }} WITA</span>
                            </div>
                            <a
                                href="{{ route('dasbor.mahasiswa.peminjaman-ruangan.show', $prFoto->id) }}#seksi-swafoto-selesai"
                                class="min-h-[38px] shrink-0 inline-flex items-center px-3.5 py-1.5 rounded-xl bg-milano hover:bg-milano-hover text-white text-xs font-bold transition-colors self-start sm:self-center"
                            >
                                Foto Selesai
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Banner x-alert "Perlu Revisi" Menampilkan Alasan Penolakan Terbaru & Tombol Unggah Ulang -->
        @if(!empty($data['alert_revisi']))
            <x-alert tipe="bahaya" judul="Perhatian: Berkas Pengajuan Memerlukan Revisi!">
                <div class="space-y-2 mt-1">
                    <p class="text-xs text-neutral-700 leading-relaxed">
                        <strong class="text-[#BB080B]">{{ $data['alert_revisi']['nomor_tiket'] }}</strong> · {{ $data['alert_revisi']['layanan'] }}
                    </p>
                    <div class="p-3 rounded-xl bg-white/80 border border-[#F8B4B4] text-xs text-[#191919] font-medium leading-relaxed">
                        <span class="font-bold text-[#BB080B]">Alasan Pengembalian:</span> {{ $data['alert_revisi']['alasan'] }}
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                        <span class="text-[11px] text-neutral-500">
                            Dikembalikan pada: {{ $data['alert_revisi']['waktu'] }} · Tenggat perbaikan: <strong class="text-[#BB080B]">{{ $data['alert_revisi']['tenggat'] }}</strong>
                        </span>
                        @if(!empty($data['alert_revisi']['id']))
                            <x-tombol 
                                varian="bahaya" 
                                ukuran="sm" 
                                :href="route('dasbor.mahasiswa.pengajuan.show', $data['alert_revisi']['id'])"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                <span>Unggah Ulang Berkas Revisi</span>
                            </x-tombol>
                        @else
                            <x-tombol 
                                varian="bahaya" 
                                ukuran="sm" 
                                type="button" 
                                onclick="window.dispatchEvent(new CustomEvent('buka-modal-unggah-ulang'))"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                <span>Unggah Ulang Berkas Revisi</span>
                            </x-tombol>
                        @endif
                    </div>
                </div>
            </x-alert>
        @endif

        <!-- Kartu Statistik Mahasiswa -->
        @if(isset($tagihanPerluBayarMhs) && $tagihanPerluBayarMhs->isNotEmpty() && Route::has('dasbor.mahasiswa.tagihan.index'))
            <div class="p-5 rounded-2xl bg-[#FFFDF8] border border-[#E5C891] shadow-xs space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#945B00]">Tagihan Aktif Fakultas</span>
                        <h3 class="text-sm font-bold text-[#191919] mt-0.5">
                            Anda Memiliki {{ $tagihanPerluBayarMhs->count() }} Tagihan Menunggu Pembayaran / Revisi
                        </h3>
                    </div>
                    <a href="{{ route('dasbor.mahasiswa.tagihan.index') }}" class="text-xs font-bold text-[#BB080B] hover:underline shrink-0">
                        Lihat Semua Tagihan ?
                    </a>
                </div>
                <div class="divide-y divide-[#C9C5BE]/60 bg-white rounded-xl border border-[#C9C5BE] overflow-hidden">
                    @foreach($tagihanPerluBayarMhs as $tmItem)
                        <div class="p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                            <div class="space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-[#191919]">{{ $tmItem->tagihan?->judul ?? 'Tagihan Fakultas' }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $tmItem->status->badgeClass() }}">{{ $tmItem->status->label() }}</span>
                                </div>
                                <p class="text-[11px] text-[#66625C] tabular-nums">
                                    Nominal: <strong class="text-[#191919]">Rp {{ number_format($tmItem->nominal_total, 0, ',', '.') }}</strong>
                                    &middot; {{ $tmItem->tagihanProdi?->nama_bank ?? '-' }} ({{ $tmItem->tagihanProdi?->nomor_rekening ?? '-' }})
                                    @if($tmItem->batasBayarEfektif())
                                        &middot; Batas bayar: <strong class="text-[#945B00]">{{ $tmItem->batasBayarEfektif()->translatedFormat('d M Y') }}</strong>
                                    @endif
                                </p>
                            </div>
                            <a
                                href="{{ route('dasbor.mahasiswa.tagihan.show', $tmItem) }}"
                                class="min-h-[38px] inline-flex items-center justify-center px-3.5 py-1.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-colors shrink-0"
                            >
                                {{ $tmItem->status === \App\Enums\StatusTagihanMahasiswa::PerluRevisi ? 'Unggah Ulang Bukti' : 'Bayar Sekarang' }}
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($data['statistik'] as $stat)
                <x-kartu-statistik 
                    :judul="$stat['judul']"
                    :nilai="(string)$stat['nilai']"
                    :satuan="$stat['satuan']"
                    :keterangan="$stat['keterangan']"
                    :tren="$stat['tren'] ?? null"
                    :trenPositif="$stat['trenPositif'] ?? true"
                />
            @endforeach
        </div>

        <!-- Layanan Saya (penuh lebar) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Layanan Saya</h2>
                </div>
                <a href="{{ route('dasbor.mahasiswa.layanan-saya') }}" class="text-xs font-semibold text-[#BB080B] hover:underline flex items-center gap-1">
                    <span>Lihat Semua Riwayat</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">No. Tiket</th>
                        <th class="px-4 py-3 text-left">Layanan</th>
                        <th class="px-4 py-3 text-left">Tanggal</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @foreach($data['layanan_saya'] as $item)
                    @php
                        $urlDetail = ! empty($item['id'])
                            ? route('dasbor.mahasiswa.pengajuan.show', $item['id'])
                            : route('dasbor.mahasiswa.layanan-saya');
                        $dokumenList = $item['dokumen_list'] ?? [];
                        $jumlahDokumen = count($dokumenList);
                        $multiDokumen = $jumlahDokumen > 1;
                        $urlLihat = (! $multiDokumen && ! empty($item['dokumen_id']) && ($item['punya_berkas'] ?? false))
                            ? route('dokumen.lihat', $item['dokumen_id'])
                            : $urlDetail;
                        $bisaUnduh = ! empty($item['dokumen_id']) && ($item['punya_berkas'] ?? false);
                        $namaModalDokumen = 'dokumen-layanan-'.$item['id'];
                    @endphp
                    <tr>
                        <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#BB080B]">
                            {{ $item['nomor_tiket'] }}
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="font-semibold text-xs text-[#191919]">{{ $item['layanan'] }}</p>
                            @if($multiDokumen)
                                <p class="text-[11px] text-status-success font-medium mt-0.5">{{ $jumlahDokumen }} lembar surat terbit</p>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-600 whitespace-nowrap tabular-nums">
                            {{ $item['tanggal'] }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <x-badge :status="$item['status']" :label="$item['status_label']" ukuran="sm" />
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-2">
                                @if($item['status'] === 'perlu_revisi' && ! empty($item['id']))
                                    <a
                                        href="{{ $urlDetail }}"
                                        class="min-h-[44px] inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-[#BB080B] text-white hover:bg-[#990609] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                        <span>Unggah Ulang</span>
                                    </a>
                                @endif
                                @if($multiDokumen)
                                    <button
                                        type="button"
                                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-{{ $namaModalDokumen }}'))"
                                        class="min-h-[44px] inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        title="Lihat semua {{ $jumlahDokumen }} lembar surat resmi"
                                    >
                                        <svg class="w-3.5 h-3.5 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat ({{ $jumlahDokumen }})</span>
                                    </button>
                                    <button
                                        type="button"
                                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-{{ $namaModalDokumen }}'))"
                                        class="min-h-[44px] inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-[#BB080B] text-white hover:bg-[#990609] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        title="Unduh semua {{ $jumlahDokumen }} lembar surat resmi"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        <span>Unduh ({{ $jumlahDokumen }})</span>
                                    </button>
                                @else
                                    <a
                                        href="{{ $urlLihat }}"
                                        @if($bisaUnduh) target="_blank" @endif
                                        class="min-h-[44px] inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        title="{{ $bisaUnduh ? 'Buka pratinjau dokumen PDF' : 'Buka detail pengajuan' }}"
                                    >
                                        <svg class="w-3.5 h-3.5 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat</span>
                                    </a>
                                    @if($bisaUnduh)
                                        <a
                                            href="{{ route('dokumen.unduh', $item['dokumen_id']) }}"
                                            class="min-h-[44px] inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-[#BB080B] text-white hover:bg-[#990609] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                            title="Unduh salinan berkas PDF resmi"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span>Unduh</span>
                                        </a>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            </x-tabel>

            @foreach($data['layanan_saya'] as $item)
                @if(count($item['dokumen_list'] ?? []) > 1)
                    <x-modal :nama="'dokumen-layanan-'.$item['id']" :judul="'Dokumen Resmi — '.$item['layanan']" ukuran="md">
                        <div class="space-y-3 text-xs">
                            @foreach($item['dokumen_list'] as $dokItem)
                                <div class="p-3.5 rounded-xl bg-carrara/50 border border-slate-warm flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-0.5">
                                        <p class="font-bold text-carbon">{{ $dokItem['label'] }}</p>
                                        <p class="font-mono text-[11px] text-status-success">{{ $dokItem['nomor_surat'] }}</p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a
                                            href="{{ route('dokumen.lihat', $dokItem['id']) }}"
                                            target="_blank"
                                            class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-slate-warm bg-surface text-carbon font-semibold hover:bg-carrara"
                                        >
                                            Lihat PDF
                                        </a>
                                        <a
                                            href="{{ route('dokumen.unduh', $dokItem['id']) }}"
                                            class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl bg-milano text-white font-semibold hover:bg-milano-hover"
                                        >
                                            Unduh
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                            <div class="pt-2 border-t border-slate-subtle flex items-center justify-between gap-2">
                                <a href="{{ route('dasbor.mahasiswa.pengajuan.show', $item['id']) }}" class="text-xs font-semibold text-milano hover:underline">
                                    Buka Detail Pengajuan
                                </a>
                                <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-dokumen-layanan-{{ $item['id'] }}'))">
                                    Tutup
                                </x-tombol>
                            </div>
                        </div>
                    </x-modal>
                @endif
            @endforeach
        </div>

        <!-- Modul Sarpras & Fasilitas Laboratorium (Milestone 4) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Peminjaman Sarpras & Fasilitas Laboratorium</h2>
                </div>
                <div class="flex items-center gap-2">
                    <a 
                        href="{{ route('dasbor.mahasiswa.peminjaman-ruangan') }}" 
                        class="min-h-[40px] px-3 py-1.5 rounded-xl text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Ajukan / Lihat semua
                    </a>
                </div>
            </div>

            @if($peminjamanSedangDipinjamList->isEmpty())
                <div class="py-8 text-center space-y-3">
                    <p class="text-sm text-neutral-600">Belum ada ruangan atau inventaris yang sedang dipinjam.</p>
                    <a
                        href="{{ route('dasbor.mahasiswa.peminjaman-ruangan') }}"
                        class="inline-flex min-h-[44px] items-center px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Ajukan Peminjaman
                    </a>
                </div>
            @else
                <div class="divide-y divide-[#C9C5BE]">
                    @foreach($peminjamanSedangDipinjamList as $baris)
                        @php
                            $p = $baris['model'];
                            $isRuangan = $baris['jenis'] === 'ruangan';
                            $faseRuangan = $isRuangan ? $p->fasePenggunaan() : null;
                            if ($isRuangan) {
                                $namaFasilitas = $p->details->isNotEmpty()
                                    ? $p->details->map(fn ($d) => $d->ruangan?->nama)->filter()->implode(', ')
                                    : ($p->ruangan?->nama ?? 'Ruangan');
                                $jadwal = $p->waktuMulai()->timezone('Asia/Makassar')->format('d/m/Y H.i')
                                    .' – '.$p->waktuSelesai()->timezone('Asia/Makassar')->format('H.i').' WITA';
                                $urlDetail = route('dasbor.mahasiswa.peminjaman-ruangan.show', $p->id);
                            } else {
                                $namaFasilitas = $p->details->map(fn ($d) => ($d->inventaris?->nama ?? 'Barang').' ×'.$d->jumlah_pinjam)->implode(', ');
                                $jadwal = $p->rencana_kembali
                                    ? 'Rencana kembali '.$p->rencana_kembali->timezone('Asia/Makassar')->format('d/m/Y')
                                    : 'Jadwal belum ditetapkan';
                                $urlDetail = route('dasbor.mahasiswa.peminjaman-inventaris.show', $p->id);
                            }
                        @endphp
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-[#191919]">{{ $p->nomor_peminjaman }}</span>
                                    <x-lencana-status :status="$p->status" />
                                    @if($faseRuangan === 'sedang_digunakan')
                                        <x-badge label="Sedang Digunakan" varian="sukses" ukuran="sm" dot />
                                    @elseif($faseRuangan === 'perlu_foto_selesai')
                                        <x-badge label="Perlu Foto Selesai" varian="peringatan" ukuran="sm" dot />
                                    @elseif($faseRuangan === 'terjadwal')
                                        <x-badge label="Terjadwal" varian="info" ukuran="sm" />
                                    @endif
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-400">{{ $isRuangan ? 'Ruangan' : 'Inventaris' }}</span>
                                </div>
                                <p class="text-sm font-semibold text-[#191919] truncate">{{ $namaFasilitas }}</p>
                                <p class="text-xs text-neutral-500">{{ $jadwal }}</p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                @if($isRuangan && $p->bisaUnggahSelfieSelesai())
                                    <a
                                        href="{{ $urlDetail }}#seksi-swafoto-selesai"
                                        class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl {{ $faseRuangan === 'perlu_foto_selesai' ? 'bg-milano hover:bg-milano-hover text-white' : 'border border-milano bg-milano-subtle text-milano hover:bg-milano hover:text-white' }} text-xs font-bold transition-colors"
                                    >
                                        Foto Selesai
                                    </a>
                                @endif
                                <a
                                    href="{{ $urlDetail }}"
                                    class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:border-[#BB080B] hover:text-[#BB080B] text-xs font-bold text-[#191919] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Detail
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Grid "Ajukan Layanan" Menandai Layanan yang Sedang Dibuka Lengkap dengan Batas Periode -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Katalog Ajukan Layanan Terpadu</h2>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#1E6B37]"></span>
                        <span>5 Layanan Dibuka</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-[#E8E5DF] text-neutral-600 border border-[#C9C5BE]">
                        <span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
                        <span>1 Ditutup</span>
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 pt-1">
                @foreach($data['ajukan_layanan'] as $layanan)
                    @php
                        $isBuka = ($layanan['status'] === 'buka');
                    @endphp
                    <div class="p-4 rounded-2xl border transition-all duration-150 flex flex-col justify-between {{ $isBuka ? 'bg-white border-[#C9C5BE] hover:border-[#BB080B] hover:shadow-xs' : 'bg-[#E8E5DF]/35 border-[#C9C5BE]/60 opacity-80' }}">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#E8E5DF] text-neutral-700">
                                    {{ $layanan['kategori'] }}
                                </span>
                                @if($isBuka)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#1E6B37]"></span>
                                        <span>Dibuka</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#BB080B]"></span>
                                        <span>Ditutup</span>
                                    </span>
                                @endif
                            </div>

                            <h3 class="text-sm font-bold text-[#191919] leading-snug">
                                {{ $layanan['nama'] }}
                            </h3>
                        </div>

                        <div class="pt-4 mt-3 border-t border-[#C9C5BE]/50 flex items-center justify-between gap-2">
                            <span class="text-[11px] font-medium text-neutral-500 tabular-nums">
                                {{ $layanan['batas_periode'] }}
                            </span>

                            @if($isBuka)
                                <a 
                                    href="{{ $layanan['link'] ?? route('dasbor.mahasiswa.ajukan') }}" 
                                    class="min-h-[44px] px-3.5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs flex items-center gap-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    <span>Ajukan</span>
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                </a>
                            @else
                                <button 
                                    type="button" 
                                    disabled 
                                    class="min-h-[44px] px-3.5 py-2 rounded-xl bg-neutral-200 text-neutral-400 text-xs font-semibold cursor-not-allowed"
                                >
                                    Ditutup
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Kalender Akademik Periode Aktif -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Kalender Akademik</h2>
                </div>
                <a href="{{ route('kalender-akademik') }}" class="text-xs font-semibold text-[#BB080B] hover:underline flex items-center gap-1">
                    <span>Buka Kalender Lengkap</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            @if(count($data['mini_kalender']['agenda']) > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($data['mini_kalender']['agenda'] as $agenda)
                        <div class="p-3 rounded-2xl {{ $agenda['penting'] ? 'bg-[#FDE8E8]/50 border border-[#BB080B]/25' : 'bg-[#F0EDE8]/60 border border-[#C9C5BE]/60' }} space-y-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-[#BB080B] tabular-nums">{{ $agenda['tanggal'] }}</span>
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider {{ $agenda['penting'] ? 'bg-[#BB080B] text-white' : 'bg-[#E8E5DF] text-neutral-600' }}">
                                    {{ $agenda['status'] }}
                                </span>
                            </div>
                            <p class="text-xs font-semibold text-[#191919] leading-snug">
                                {{ $agenda['nama'] }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="py-4 text-xs text-neutral-500">Belum ada agenda akademik mendatang pada periode aktif.</p>
            @endif
        </div>
    </div>

    <!-- Modal Unggah Ulang Berkas Revisi (Alpine + Blade Component) -->
    <x-modal nama="unggah-ulang" judul="Unggah Ulang Berkas Revisi" ukuran="lg">
        <form 
            action="#" 
            method="POST" 
            @submit.prevent="
                window.dispatchEvent(new CustomEvent('tutup-modal-unggah-ulang'));
                window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Berkas revisi berhasil diunggah! Status tiket kembali Dalam Verifikasi.', tipe: 'sukses' } }));
            " 
            class="space-y-4"
        >
            <div class="p-3.5 rounded-xl bg-[#FEF7E8] border border-[#F7DCB0] text-xs text-[#945B00] space-y-1">
                <p class="font-bold">Catatan Verifikator:</p>
                <p class="text-neutral-700">{{ $data['alert_revisi']['alasan'] ?? 'Terdapat berkas yang belum memenuhi persyaratan administrasi.' }}</p>
            </div>

            <x-unggah-berkas 
                label="Unggah Berkas Proposal / Surat Baru yang Telah Disahkan"
                bantuan="Format PDF, ukuran maksimal 10 MB. Wajib mencantumkan stempel basah."
                :wajib="true"
            />

            <x-area-teks 
                label="Catatan Tambahan untuk Verifikator (Opsional)"
                placeholder="Contoh: Lembar pengesahan telah ditandatangani ulang oleh Ketua Program Studi..."
                baris="3"
            />

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                <x-tombol 
                    type="button" 
                    varian="sekunder" 
                    ukuran="sm" 
                    onclick="window.dispatchEvent(new CustomEvent('tutup-modal-unggah-ulang'))"
                >
                    Batal
                </x-tombol>
                <x-tombol 
                    type="submit" 
                    varian="utama" 
                    ukuran="sm"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Kirim Berkas Perbaikan</span>
                </x-tombol>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
