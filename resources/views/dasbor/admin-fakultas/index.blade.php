<x-layouts.app>
    <x-slot:title>Dasbor Admin Fakultas - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Admin Fakultas']
        ]
    </x-slot:breadcrumbs>

    @php
        $data = \App\Support\DataDummyUi::dasborAdminFakultas();
        $user = auth()->user();
        $namaPengguna = $user ? $user->nama : 'Staf Tata Usaha FRS';
        $isPratinjau = $isPratinjau ?? (request()->routeIs('pratinjau*') || session('mode_pratinjau', false));

        // Integrasi Data Riil M3 & M4
        $totalReservasiAktif = 0;
        $totalBarangDipinjam = 0;
        $antreanSarprasMenunggu = 0;
        $peminjamanTerlambatTotal = 0;

        if (! $isPratinjau) {
            $menungguVerifikasi = \App\Models\Pengajuan::whereIn('status', [
                \App\Enums\StatusPengajuan::Diajukan,
                \App\Enums\StatusPengajuan::DalamVerifikasi,
            ])->count();

            $siapDiterbitkan = \App\Models\Pengajuan::where('status', \App\Enums\StatusPengajuan::Disetujui)->count();

            // Metrik Sarpras Riil (Milestone 4)
            $totalReservasiAktif = \App\Models\PeminjamanRuangan::where('status', \App\Enums\StatusPeminjamanRuangan::Disetujui->value)->count();

            $totalBarangDipinjam = (int) \App\Models\DetailPeminjamanInventaris::whereHas('peminjaman', fn ($q) => $q->whereIn('status', [
                \App\Enums\StatusPeminjamanInventaris::Disetujui->value,
                \App\Enums\StatusPeminjamanInventaris::Dipinjam->value,
                \App\Enums\StatusPeminjamanInventaris::Terlambat->value,
            ]))->sum('jumlah_pinjam');

            $antreanSarprasMenunggu = \App\Models\PeminjamanRuangan::where('status', \App\Enums\StatusPeminjamanRuangan::Diajukan->value)->count()
                + \App\Models\PeminjamanInventaris::where('status', \App\Enums\StatusPeminjamanInventaris::Diajukan->value)->count();

            $peminjamanTerlambatTotal = \App\Models\PeminjamanInventaris::where('status', \App\Enums\StatusPeminjamanInventaris::Terlambat->value)->count();

            $data['statistik'][0]['nilai'] = $menungguVerifikasi;
            $data['statistik'][1]['nilai'] = $siapDiterbitkan;
            $data['statistik'][3]['nilai'] = $peminjamanTerlambatTotal;
            $data['statistik'][3]['keterangan'] = $peminjamanTerlambatTotal > 0 
                ? "Terdapat {$peminjamanTerlambatTotal} peminjaman fasilitas melewati jadwal."
                : 'Tidak ada peminjaman terlambat saat ini.';
            $data['statistik'][3]['tren'] = $peminjamanTerlambatTotal > 0 ? 'Tindakan Segera' : 'Terkendali';

            $antreanReal = \App\Models\Pengajuan::with(['layanan', 'user.profilMahasiswa'])
                ->whereIn('status', [
                    \App\Enums\StatusPengajuan::Diajukan,
                    \App\Enums\StatusPengajuan::DalamVerifikasi,
                    \App\Enums\StatusPengajuan::PerluRevisi,
                    \App\Enums\StatusPengajuan::Disetujui,
                ])
                ->latest()
                ->take(10)
                ->get();

            if ($antreanReal->isNotEmpty()) {
                $data['antrean_verifikasi'] = $antreanReal->map(function ($p) {
                    $statusLabel = match ($p->status) {
                        \App\Enums\StatusPengajuan::Diajukan, \App\Enums\StatusPengajuan::DalamVerifikasi => 'Menunggu Verifikasi',
                        \App\Enums\StatusPengajuan::Disetujui => 'Siap Diterbitkan',
                        \App\Enums\StatusPengajuan::PerluRevisi => 'Perlu Revisi',
                        default => $p->status->label(),
                    };

                    return [
                        'id' => $p->id,
                        'nomor_tiket' => $p->nomor_tiket ?? 'TIKET',
                        'pemohon' => $p->user?->name ?? 'Mahasiswa',
                        'nim' => $p->user?->profilMahasiswa?->nim ?? '-',
                        'layanan' => $p->layanan?->nama ?? 'Layanan',
                        'waktu_pengajuan' => $p->created_at ? $p->created_at->diffForHumans() : '-',
                        'status' => strtolower(str_replace(' ', '_', $p->status->value)),
                        'status_label' => $statusLabel,
                        'urgensi' => 'normal',
                    ];
                })->toArray();
            }
        }
    @endphp

    <div class="space-y-6" x-data="{
        filterLayanan: 'Semua',
        filterStatus: 'Semua',
        urutkan: 'terbaru',
        antrean: {{ json_encode($data['antrean_verifikasi']) }},
        get antreanTersaring() {
            let list = this.antrean.filter(item => {
                const cocokLayanan = (this.filterLayanan === 'Semua') || (item.layanan === this.filterLayanan);
                const cocokStatus = (this.filterStatus === 'Semua') || (item.status_label === this.filterStatus);
                return cocokLayanan && cocokStatus;
            });
            if (this.urutkan === 'terlama') {
                return list.slice().reverse();
            }
            return list;
        }
    }">
        @if($isPratinjau)
            <!-- Pita Peringatan Mode Pratinjau (Mode Simulasi) -->
            <div class="p-4 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#945B00] shrink-0 animate-pulse" aria-hidden="true"></span>
                    <div class="text-xs">
                        <span class="font-bold">Mode pratinjau: data contoh</span>
                        <span class="text-neutral-700 ml-1">· Anda sedang memeriksa antarmuka Dasbor Admin Fakultas dengan data simulasi FRS UTS.</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#945B00]/10 text-[#945B00]">Super Admin Demo</span>
                    <a href="{{ route('dasbor') }}" class="min-h-[44px] inline-flex items-center text-xs font-semibold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">Keluar Pratinjau</a>
                </div>
            </div>
        @endif

        <!-- Banner Sambutan Admin Fakultas -->
        <div class="p-6 sm:p-8 rounded-3xl bg-[#191919] text-white shadow-md relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#BB080B]"></div>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                <div class="space-y-2 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/10 text-white border border-white/20">
                        <span class="w-2 h-2 rounded-full bg-[#BB080B]"></span>
                        <span>Ruang Kerja: Tata Usaha & Admin Fakultas</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Selamat Datang, {{ $namaPengguna }}!
                    </h1>

                    <p class="text-xs sm:text-sm text-neutral-300 leading-relaxed">
                        Pusat kendali operasional administrasi fakultas: verifikasi kelayakan berkas masuk, pencatatan pembayaran, persetujuan sarpras, dan penerbitan dokumen resmi ber-QR Code.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a 
                        href="{{ route('dasbor.admin-fakultas.antrean') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span>Periksa Antrean</span>
                    </a>
                    <a 
                        href="{{ route('dasbor.admin-fakultas.dokumen-terbit') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold transition-all flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                        <span>Penerbitan QR</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 4 Kartu Statistik Admin Fakultas: Menunggu Verifikasi, Siap Diterbitkan, Pembayaran Menunggu, Peminjaman Terlambat (Bertanda Merah) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($data['statistik'] as $stat)
                @if(!empty($stat['peringatan']))
                    <!-- Kartu Peminjaman Terlambat (Bertanda Merah Khusus) -->
                    <div class="p-5 rounded-2xl bg-[#FDE8E8] border-2 border-[#BB080B] shadow-xs space-y-3 relative overflow-hidden">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-[#BB080B] tracking-wide uppercase flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-[#BB080B] animate-ping"></span>
                                {{ $stat['judul'] }}
                            </span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#BB080B] text-white">
                                {{ $stat['tren'] }}
                            </span>
                        </div>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-extrabold text-[#BB080B] tabular-nums">{{ $stat['nilai'] }}</span>
                            <span class="text-xs font-semibold text-[#BB080B]/80">{{ $stat['satuan'] }}</span>
                        </div>
                        <p class="text-xs text-[#BB080B] font-medium leading-relaxed">
                            {{ $stat['keterangan'] }}
                        </p>
                    </div>
                @else
                    <x-kartu-statistik 
                        :judul="$stat['judul']"
                        :nilai="(string)$stat['nilai']"
                        :satuan="$stat['satuan']"
                        :keterangan="$stat['keterangan']"
                        :tren="$stat['tren'] ?? null"
                        :trenPositif="$stat['trenPositif'] ?? true"
                    />
                @endif
            @endforeach
        </div>

        <!-- Panel Operasional Sarpras & Inventaris Fakultas (Milestone 4) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-[#191919] text-white">
                            Modul Sarpras & Fasilitas
                        </span>
                        <span class="text-xs text-neutral-500 font-medium">Pengelolaan Sirkulasi Ruang & Inventaris FRS</span>
                    </div>
                    <h2 class="text-base font-bold text-[#191919]">Ringkasan Sirkulasi Fasilitas & Peminjaman Aktif</h2>
                </div>
                <div class="flex items-center gap-2">
                    <a 
                        href="{{ route('dasbor.admin-fakultas.sarpras') }}" 
                        class="min-h-[40px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs flex items-center gap-1.5 shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <span>Kelola Antrean Sarpras</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                    <a 
                        href="{{ route('dasbor.sarpras.pemantauan') }}" 
                        class="min-h-[40px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-[#191919] text-xs font-semibold transition-colors shadow-2xs flex items-center gap-1.5 shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Pemantauan</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-1">
                <div class="p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] space-y-1">
                    <span class="text-xs text-neutral-500 font-medium">Reservasi Ruangan Aktif</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-black text-[#191919] tabular-nums">{{ $totalReservasiAktif }}</span>
                        <span class="text-xs text-neutral-600">Jadwal</span>
                    </div>
                    <p class="text-[11px] text-neutral-500">Disetujui atau sedang dipakai</p>
                </div>

                <div class="p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] space-y-1">
                    <span class="text-xs text-neutral-500 font-medium">Barang Sedang Dipinjam</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-black text-[#191919] tabular-nums">{{ $totalBarangDipinjam }}</span>
                        <span class="text-xs text-neutral-600">Unit Barang</span>
                    </div>
                    <p class="text-[11px] text-neutral-500">Alat laboratorium di luar</p>
                </div>

                <div class="p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] space-y-1">
                    <span class="text-xs text-neutral-500 font-medium">Menunggu Otorisasi Admin</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-black text-[#191919] tabular-nums">{{ $antreanSarprasMenunggu }}</span>
                        <span class="text-xs text-neutral-600">Pengajuan</span>
                    </div>
                    <p class="text-[11px] text-neutral-500">Permohonan fasilitas mandiri</p>
                </div>

                <div class="p-4 rounded-2xl {{ $peminjamanTerlambatTotal > 0 ? 'bg-[#FDE8E8] border-[#BB080B]' : 'bg-[#F0EDE8]/50 border-[#C9C5BE]' }} border space-y-1">
                    <span class="text-xs {{ $peminjamanTerlambatTotal > 0 ? 'text-[#BB080B] font-bold' : 'text-neutral-500 font-medium' }}">Peminjaman Terlambat</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-black {{ $peminjamanTerlambatTotal > 0 ? 'text-[#BB080B]' : 'text-[#191919]' }} tabular-nums">{{ $peminjamanTerlambatTotal }}</span>
                        <span class="text-xs {{ $peminjamanTerlambatTotal > 0 ? 'text-[#BB080B]' : 'text-neutral-600' }}">Kasus</span>
                    </div>
                    <p class="text-[11px] {{ $peminjamanTerlambatTotal > 0 ? 'text-[#BB080B] font-medium' : 'text-neutral-500' }}">Melewati batas pengembalian</p>
                </div>
            </div>
        </div>

        <!-- Bagian Tengah: Tabel Antrean Verifikasi dengan Filter & Sortir -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Antrean Verifikasi Berkas</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Saring berdasarkan jenis layanan administrasi atau status penanganan berkas.</p>
                </div>

                <!-- Kontrol Filter & Sortir Interaktif -->
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <!-- Filter Layanan -->
                    <div class="flex items-center gap-1">
                        <span class="text-neutral-500 font-medium">Layanan:</span>
                        <select 
                            x-model="filterLayanan" 
                            class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            <option value="Semua">Semua Layanan</option>
                            <option value="Permohonan Penelitian Tugas Akhir">Penelitian TA</option>
                            <option value="Pendaftaran Ujian Remedial">Ujian Remedial</option>
                            <option value="Permohonan Cuti Kuliah">Cuti Kuliah</option>
                            <option value="Peminjaman Ruang Seminar & Proyektor">Peminjaman Ruang</option>
                        </select>
                    </div>

                    <!-- Filter Status -->
                    <div class="flex items-center gap-1">
                        <span class="text-neutral-500 font-medium">Status:</span>
                        <select 
                            x-model="filterStatus" 
                            class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            <option value="Semua">Semua Status</option>
                            <option value="Menunggu Verifikasi">Menunggu Verifikasi</option>
                            <option value="Pembayaran Menunggu">Pembayaran Menunggu</option>
                            <option value="Siap Diterbitkan">Siap Diterbitkan</option>
                            <option value="Perlu Revisi">Perlu Revisi</option>
                        </select>
                    </div>

                    <!-- Sortir Waktu -->
                    <div class="flex items-center gap-1">
                        <span class="text-neutral-500 font-medium">Urutkan:</span>
                        <select 
                            x-model="urutkan" 
                            class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            <option value="terbaru">Terbaru</option>
                            <option value="terlama">Terlama</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Tabel Antrean Verifikasi -->
            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">No. Tiket</th>
                        <th class="px-4 py-3 text-left">Pemohon</th>
                        <th class="px-4 py-3 text-left">Layanan</th>
                        <th class="px-4 py-3 text-left">Tanggal Masuk</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                <template x-for="item in antreanTersaring" :key="item.nomor_tiket">
                    <tr>
                        <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#BB080B]" x-text="item.nomor_tiket"></td>
                        <td class="px-4 py-3.5">
                            <p class="font-bold text-xs text-[#191919]" x-text="item.pemohon"></p>
                            <p class="text-[11px] text-neutral-500" x-text="item.identitas"></p>
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="font-semibold text-xs text-[#191919]" x-text="item.layanan"></p>
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-600 whitespace-nowrap tabular-nums" x-text="item.tanggal"></td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span 
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium border"
                                :class="{
                                    'bg-[#EAF5ED] text-[#1E6B37] border-[#B6DFCA]': item.status_varian === 'sukses',
                                    'bg-[#FEF7E8] text-[#945B00] border-[#F7DCB0]': item.status_varian === 'peringatan',
                                    'bg-[#EBF3FC] text-[#1B4D89] border-[#BCD8FA]': item.status_varian === 'info',
                                    'bg-[#FDE8E8] text-[#BB080B] border-[#F8B4B4]': item.status_varian === 'bahaya'
                                }"
                            >
                                <span class="w-1.5 h-1.5 rounded-full" :class="{
                                    'bg-[#1E6B37]': item.status_varian === 'sukses',
                                    'bg-[#945B00]': item.status_varian === 'peringatan',
                                    'bg-[#1B4D89]': item.status_varian === 'info',
                                    'bg-[#BB080B]': item.status_varian === 'bahaya'
                                }"></span>
                                <span x-text="item.status_label"></span>
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <a 
                                :href="item.id ? '{{ url('/dasbor/admin-fakultas/antrean') }}/' + item.id : '{{ route('dasbor.admin-fakultas.antrean') }}'" 
                                class="min-h-[40px] inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                <span>Periksa</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                            </a>
                        </td>
                    </tr>
                </template>
            </x-tabel>

            <div x-show="antreanTersaring.length === 0" class="py-6 text-center text-xs text-neutral-500 italic">
                Tidak ada berkas yang cocok dengan filter yang dipilih.
            </div>
        </div>

        <!-- Bagian Bawah: Diagram Batang CSS & Linimasa Aktivitas Terbaru -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 1. Diagram Batang CSS: Pengajuan Per Layanan Bulan Ini (Murni CSS & HTML) -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Pengajuan Per Layanan Bulan Ini</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Statistik volume permohonan masuk FRS UTS (Diagram Murni CSS).</p>
                    </div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#E8E5DF] text-neutral-700">
                        November 2026
                    </span>
                </div>

                <div class="space-y-3.5 pt-1">
                    @foreach($data['diagram_batang'] as $bar)
                        <div class="space-y-1">
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-medium text-[#191919]">{{ $bar['layanan'] }}</span>
                                <span class="font-bold text-[#BB080B] tabular-nums">{{ $bar['jumlah'] }} berkas</span>
                            </div>
                            <!-- Baris Batang Horizontal CSS Milano Red -->
                            <div class="w-full bg-[#E8E5DF] h-3 rounded-full overflow-hidden">
                                <div 
                                    class="bg-[#BB080B] h-full rounded-full transition-all duration-500" 
                                    style="width: {{ $bar['persentase'] }}%"
                                    title="{{ $bar['layanan'] }}: {{ $bar['jumlah'] }} berkas ({{ $bar['persentase'] }}%)"
                                ></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 2. Linimasa Aktivitas Terbaru -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Aktivitas Terbaru</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Rekam jejak tindakan verifikasi berkas, penerbitan, dan pembayaran.</p>
                    </div>
                    <a href="{{ route('dasbor.super-admin.audit-log') }}" class="min-h-[44px] inline-flex items-center text-xs font-semibold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                        Lihat Log
                    </a>
                </div>

                <x-linimasa :items="$data['aktivitas_terbaru']" />
            </div>
        </div>
    </div>
</x-layouts.app>
