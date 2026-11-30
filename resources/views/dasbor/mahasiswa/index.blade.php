<x-layouts.app>
    <x-slot:title>Dasbor Mahasiswa - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Mahasiswa']
        ]
    </x-slot:breadcrumbs>

    @php
        $data = \App\Support\DataDummyUi::dasborMahasiswa();
        $user = auth()->user();
        $namaPengguna = $user ? $user->nama : 'Ahmad Syahrul Ramadhan';
        $isPratinjau = $isPratinjau ?? (request()->routeIs('pratinjau*') || session('mode_pratinjau', false));

        // Integrasi Data Riil M3 & M4
        $peminjamanTerlambatMhs = collect();
        $totalPeminjamanAktif = 0;
        $jatuhTempoTerdekat = null;
        $peminjamanAktifList = collect();

        if ($user && ! $isPratinjau) {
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

            // Peminjaman Fasilitas & Inventaris Riil (Milestone 4)
            $peminjamanRuanganMhs = \App\Models\PeminjamanRuangan::with('ruangan')
                ->where('user_id', $user->id)
                ->latest()
                ->get();

            $peminjamanInventarisMhs = \App\Models\PeminjamanInventaris::with('details.inventaris')
                ->where('user_id', $user->id)
                ->latest()
                ->get();

            $peminjamanTerlambatMhs = $peminjamanInventarisMhs->filter(function ($p) {
                return $p->status === \App\Enums\StatusPeminjamanInventaris::Terlambat
                    || ($p->status instanceof \App\Enums\StatusPeminjamanInventaris && $p->status->value === 'terlambat')
                    || $p->status === 'terlambat';
            });

            $ruanganAktif = $peminjamanRuanganMhs->filter(fn ($p) => in_array($p->status, [
                \App\Enums\StatusPeminjamanRuangan::Diajukan,
                \App\Enums\StatusPeminjamanRuangan::Disetujui,
            ]));
            $inventarisAktif = $peminjamanInventarisMhs->filter(fn ($p) => in_array($p->status, [
                \App\Enums\StatusPeminjamanInventaris::Diajukan,
                \App\Enums\StatusPeminjamanInventaris::Disetujui,
                \App\Enums\StatusPeminjamanInventaris::Dipinjam,
            ]));
            $totalPeminjamanAktif = $ruanganAktif->count() + $inventarisAktif->count();

            // Hitung jatuh tempo terdekat dari peminjaman aktif
            foreach ($ruanganAktif as $pr) {
                if ($pr->status === \App\Enums\StatusPeminjamanRuangan::Disetujui) {
                    $waktuSelesai = \Carbon\Carbon::parse($pr->tanggal_pinjam->format('Y-m-d').' '.$pr->jam_selesai);
                    if (! $jatuhTempoTerdekat || $waktuSelesai->lt($jatuhTempoTerdekat)) {
                        $jatuhTempoTerdekat = $waktuSelesai;
                    }
                }
            }
            foreach ($inventarisAktif as $pi) {
                if ($pi->status === \App\Enums\StatusPeminjamanInventaris::Disetujui || $pi->status === \App\Enums\StatusPeminjamanInventaris::Dipinjam) {
                    $waktuSelesai = \Carbon\Carbon::parse($pi->rencana_kembali->format('Y-m-d').' 17:00:00');
                    if (! $jatuhTempoTerdekat || $waktuSelesai->lt($jatuhTempoTerdekat)) {
                        $jatuhTempoTerdekat = $waktuSelesai;
                    }
                }
            }

            $data['statistik'][0]['nilai'] = $totalAktif;
            $data['statistik'][1]['nilai'] = $totalDokumen;
            $data['statistik'][3]['judul'] = 'Peminjaman Aktif';
            $data['statistik'][3]['nilai'] = $totalPeminjamanAktif;
            $data['statistik'][3]['satuan'] = 'Fasilitas';
            $data['statistik'][3]['keterangan'] = $jatuhTempoTerdekat 
                ? 'Jatuh tempo terdekat: ' . $jatuhTempoTerdekat->setTimezone('Asia/Makassar')->format('d M, H:i') . ' WITA' 
                : 'Tidak ada tenggat waktu aktif';
            $data['statistik'][3]['tren'] = $jatuhTempoTerdekat ? $jatuhTempoTerdekat->diffForHumans() : 'Aman';

            // Pengajuan Perlu Revisi untuk Alert
            $revisiTerbaru = \App\Models\Pengajuan::with('layanan')
                ->where('user_id', $user->id)
                ->where('status', \App\Enums\StatusPengajuan::PerluRevisi)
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

            // Riwayat Layanan Nyata
            $pengajuanList = \App\Models\Pengajuan::with(['layanan', 'dokumenSah'])
                ->where('user_id', $user->id)
                ->latest()
                ->take(5)
                ->get();

            if ($pengajuanList->isNotEmpty()) {
                $data['layanan_saya'] = $pengajuanList->map(function ($p) {
                    return [
                        'id' => $p->id,
                        'nomor_tiket' => $p->nomor_tiket ?? 'DRAF',
                        'layanan' => $p->layanan?->nama ?? 'Layanan',
                        'tujuan' => $p->snapshot_data['isian']['keperluan'] ?? ($p->layanan?->deskripsi ?? 'Keperluan Akademik'),
                        'tanggal' => $p->created_at ? $p->created_at->format('d/m/Y') : '-',
                        'status' => strtolower(str_replace(' ', '_', $p->status->value)),
                        'status_label' => $p->status->label(),
                        'token' => $p->dokumenSah?->token_qr,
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

                    $ruteAjukan = ($layanan->slug === 'peminjaman-ruangan' || $layanan->kelompok === 'fasilitas')
                        ? route('dasbor.mahasiswa.peminjaman-ruangan')
                        : route('dasbor.mahasiswa.ajukan.buat', $layanan->slug);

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
        }
    @endphp

    <div class="space-y-6">
        @if($isPratinjau)
            <!-- Pita Peringatan Mode Pratinjau (Mode Simulasi) -->
            <div class="p-4 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#945B00] shrink-0 animate-pulse" aria-hidden="true"></span>
                    <div class="text-xs">
                        <span class="font-bold">Mode pratinjau: data contoh</span>
                        <span class="text-neutral-700 ml-1">· Anda sedang memeriksa antarmuka Dasbor Mahasiswa dengan data simulasi FRS UTS.</span>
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
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/10 text-white border border-white/20">
                        <span class="w-2 h-2 rounded-full bg-[#BB080B]"></span>
                        <span>Ruang Kerja: Mahasiswa FRS UTS</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Selamat Datang, {{ $namaPengguna }}!
                    </h1>

                    <p class="text-xs sm:text-sm text-neutral-300 leading-relaxed">
                        Kelola seluruh pengajuan surat akademik, permohonan riset tugas akhir, pendaftaran yudisium, dan peminjaman fasilitas laboratorium tanpa antrean fisik.
                    </p>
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
                        <x-tombol 
                            varian="bahaya" 
                            ukuran="sm" 
                            type="button" 
                            onclick="window.dispatchEvent(new CustomEvent('buka-modal-unggah-ulang'))"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Unggah Ulang Berkas Revisi</span>
                        </x-tombol>
                    </div>
                </div>
            </x-alert>
        @endif

        <!-- Kartu Statistik Mahasiswa -->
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

        <!-- Bagian Tengah: Tabel Layanan Saya & Mini Kalender Periode Aktif -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom 1 & 2: Tabel Layanan Saya -->
            <div class="lg:col-span-2 space-y-4">
                <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]">
                        <div>
                            <h2 class="text-base font-bold text-[#191919]">Layanan Saya</h2>
                            <p class="text-xs text-neutral-500 mt-0.5">Daftar permohonan surat dan status penanganan administratif aktif.</p>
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
                            <tr>
                                <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#BB080B]">
                                    {{ $item['nomor_tiket'] }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <p class="font-semibold text-xs text-[#191919]">{{ $item['layanan'] }}</p>
                                    <p class="text-[11px] text-neutral-500">{{ $item['tujuan'] }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-neutral-600 whitespace-nowrap tabular-nums">
                                    {{ $item['tanggal'] }}
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <x-badge :status="$item['status']" :label="$item['status_label']" ukuran="sm" />
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                    @if($item['status'] === 'perlu_revisi')
                                        <button 
                                            type="button" 
                                            onclick="window.dispatchEvent(new CustomEvent('buka-modal-unggah-ulang'))"
                                            class="min-h-[44px] inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-[#BB080B] text-white hover:bg-[#990609] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        >
                                            <span>Unggah Ulang</span>
                                        </button>
                                    @elseif($item['status'] === 'diterbitkan')
                                        <a 
                                            href="{{ !empty($item['token']) ? url('/verifikasi/'.$item['token']) : route('verifikasi', ['token' => 'frs-verif-mhs-045-2026']) }}" 
                                            class="min-h-[44px] inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-semibold bg-[#1E6B37] text-white hover:bg-[#165129] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat QR</span>
                                        </a>
                                    @else
                                        <a 
                                            href="{{ !empty($item['id']) ? route('dasbor.mahasiswa.pengajuan.show', $item['id']) : route('dasbor.mahasiswa.layanan-saya') }}" 
                                            class="min-h-[44px] inline-flex items-center gap-1 px-3 py-2 rounded-xl text-xs font-semibold border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        >
                                            <span>Detail</span>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </x-tabel>
                </div>
            </div>

            <!-- Kolom 3: Mini Kalender Periode Aktif -->
            <div class="space-y-4">
                <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                        <div>
                            <h2 class="text-base font-bold text-[#191919]">Kalender Periode Aktif</h2>
                            <p class="text-xs text-neutral-500 mt-0.5">{{ $data['mini_kalender']['semester'] }}</p>
                        </div>
                        <span class="w-2.5 h-2.5 rounded-full bg-[#1E6B37]" title="Kalender Aktif"></span>
                    </div>

                    <div class="space-y-3">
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

                    <a 
                        href="{{ route('kalender-akademik') }}" 
                        class="min-h-[44px] flex items-center justify-center w-full py-2.5 text-center text-xs font-semibold text-[#BB080B] border border-[#BB080B]/30 rounded-xl hover:bg-[#FDE8E8] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Buka Kalender Akademik Lengkap
                    </a>
                </div>
            </div>
        </div>

        <!-- Modul Sarpras & Fasilitas Laboratorium (Milestone 4) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Peminjaman Sarpras & Fasilitas Laboratorium</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Reservasi ruangan seminar, laboratorium komputer, dan peminjaman alat inventaris resmi FRS UTS.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a 
                        href="{{ route('dasbor.mahasiswa.peminjaman-ruangan') }}" 
                        class="min-h-[44px] px-3.5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        <span>Peminjaman Ruangan</span>
                    </a>
                    <a 
                        href="{{ route('dasbor.mahasiswa.peminjaman-inventaris') }}" 
                        class="min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[#191919] text-xs font-semibold transition-colors shadow-2xs flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                        <span>Peminjaman Alat/Inventaris</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-1">
                <!-- Kartu Ringkasan Ruangan -->
                <div class="p-4 rounded-2xl bg-[#F0EDE8]/40 border border-[#C9C5BE] flex items-center justify-between gap-4">
                    <div class="space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#BB080B]">Fasilitas Ruang & Lab</span>
                        <h3 class="text-sm font-bold text-[#191919]">Ruang Seminar & Laboratorium</h3>
                        <p class="text-xs text-neutral-600">Periksa visual ketersediaan slot waktu dan ajukan permohonan dengan surat pengantar ormawa.</p>
                    </div>
                    <a 
                        href="{{ route('dasbor.mahasiswa.peminjaman-ruangan') }}" 
                        class="min-h-[44px] inline-flex items-center px-3.5 py-2 rounded-xl bg-white border border-[#C9C5BE] text-xs font-bold text-[#191919] hover:border-[#BB080B] hover:text-[#BB080B] transition-colors shrink-0 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Buka Formulir &rarr;
                    </a>
                </div>

                <!-- Kartu Ringkasan Inventaris -->
                <div class="p-4 rounded-2xl bg-[#F0EDE8]/40 border border-[#C9C5BE] flex items-center justify-between gap-4">
                    <div class="space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-[#BB080B]">Peralatan & Aset</span>
                        <h3 class="text-sm font-bold text-[#191919]">Katalog Multi-Barang Inventaris</h3>
                        <p class="text-xs text-neutral-600">Pilih alat penunjang praktikum, proyektor, atau sensor lab ke keranjang peminjaman.</p>
                    </div>
                    <a 
                        href="{{ route('dasbor.mahasiswa.peminjaman-inventaris') }}" 
                        class="min-h-[44px] inline-flex items-center px-3.5 py-2 rounded-xl bg-white border border-[#C9C5BE] text-xs font-bold text-[#191919] hover:border-[#BB080B] hover:text-[#BB080B] transition-colors shrink-0 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Buka Katalog &rarr;
                    </a>
                </div>
            </div>
        </div>

        <!-- Grid "Ajukan Layanan" Menandai Layanan yang Sedang Dibuka Lengkap dengan Batas Periode -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Katalog Ajukan Layanan Terpadu</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Layanan administrasi online dengan jadwal periode buka dan tutup resmi.</p>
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

                            <p class="text-xs text-neutral-600 line-clamp-2 leading-relaxed">
                                {{ $layanan['deskripsi'] }}
                            </p>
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

        <!-- Daftar "Dokumen Terbaru" Lengkap Tombol: Lihat, Cetak, Unduh -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Dokumen Sah Terbaru</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Arsip surat keterangan resmi yang telah diterbitkan dengan kode verifikasi QR Code publik.</p>
                </div>
                <a href="{{ route('dasbor.mahasiswa.dokumen') }}" class="text-xs font-semibold text-[#BB080B] hover:underline flex items-center gap-1">
                    <span>Lihat Semua Dokumen</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <div class="divide-y divide-[#C9C5BE]/60">
                @foreach($data['dokumen_terbaru'] as $dok)
                    <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-3.5">
                            <div class="w-10 h-10 rounded-xl bg-[#BB080B]/10 text-[#BB080B] flex items-center justify-center shrink-0 mt-0.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div>
                                <h4 class="text-xs sm:text-sm font-bold text-[#191919] leading-snug">
                                    {{ $dok['judul'] }}
                                </h4>
                                <div class="flex flex-wrap items-center gap-2 mt-1 text-[11px] text-neutral-500 font-mono">
                                    <span class="font-bold text-[#BB080B]">{{ $dok['nomor_dokumen'] }}</span>
                                    <span>&bull;</span>
                                    <span>Terbit: {{ $dok['tanggal_terbit'] }}</span>
                                    <span>&bull;</span>
                                    <span>Ukuran: {{ $dok['ukuran'] }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Tiga Tombol Aksi: Lihat, Cetak, Unduh -->
                        <div class="flex items-center gap-2 shrink-0">
                            <!-- Tombol Lihat -->
                            <a 
                                href="{{ route('verifikasi', ['token' => $dok['token']]) }}" 
                                class="min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors flex items-center gap-1.5 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                title="Lihat pratinjau dokumen & kode QR verifikasi"
                            >
                                <svg class="w-3.5 h-3.5 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                <span>Lihat</span>
                            </a>

                            <!-- Tombol Cetak -->
                            <button 
                                type="button" 
                                onclick="window.print()" 
                                class="min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors flex items-center gap-1.5 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                title="Cetak salinan dokumen resmi"
                            >
                                <svg class="w-3.5 h-3.5 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                <span>Cetak</span>
                            </button>

                            <!-- Tombol Unduh -->
                            <a 
                                href="{{ route('verifikasi', ['token' => $dok['token']]) }}" 
                                onclick="window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Memulai pengunduhan berkas: {{ $dok['nomor_dokumen'] }}.pdf', tipe: 'sukses' } }))"
                                class="min-h-[44px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2"
                                title="Unduh salinan berkas PDF resmi"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                <span>Unduh PDF</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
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
