<x-layouts.app>
    <x-slot:title>Dasbor Wakil Dekan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Wakil Dekan']
        ]
    </x-slot:breadcrumbs>

    @php
        $data = \App\Support\DataDummyUi::dasborWakilDekan();
        $user = auth()->user();
        $namaPengguna = $user ? $user->nama : 'Nora Dery Sofya, S.Kom., M.M.Inov';
        $isPratinjau = $isPratinjau ?? (request()->routeIs('pratinjau*') || session('mode_pratinjau', false));

        // Metrik Pemantauan Sarpras Fakultas (Milestone 4)
        $sarprasRingkasan = [
            'reservasi_aktif' => 0,
            'inventaris_dipinjam' => 0,
            'terlambat' => 0,
        ];

        $statistikProdi = $data['statistik_prodi'];
        $statistikLayanan = [];

        if (! $isPratinjau) {
            if (\Illuminate\Support\Facades\Schema::hasTable('prodi') && \Illuminate\Support\Facades\Schema::hasTable('profil_mahasiswa')) {
                try {
                    $prodis = \App\Models\Prodi::withCount(['mahasiswa as total_mhs' => function ($q) {
                        $q->whereHas('user', fn ($u) => $u->where('status_akun', \App\Enums\StatusAkun::Aktif->value));
                    }])->get();
                    if ($prodis->isNotEmpty()) {
                        $statistikProdi = $prodis->map(function ($p) {
                            return [
                                'nama' => $p->nama,
                                'jenjang' => 'S1',
                                'mahasiswa_aktif' => $p->total_mhs,
                                'pengajuan' => \App\Models\Pengajuan::whereHas('user.profilMahasiswa', fn ($pm) => $pm->where('prodi_id', $p->id))->count(),
                                'dokumen_terbit' => \App\Models\Dokumen::whereHas('pengajuan.user.profilMahasiswa', fn ($pm) => $pm->where('prodi_id', $p->id))->where('status', 'Sah')->count(),
                            ];
                        })->toArray();
                    }
                } catch (\Throwable) {
                    $statistikProdi = $data['statistik_prodi'];
                }
            }

            $sarprasRingkasan['reservasi_aktif'] = \App\Models\PeminjamanRuangan::where('status', \App\Enums\StatusPeminjamanRuangan::Disetujui)->count();
            $sarprasRingkasan['inventaris_dipinjam'] = (int) \App\Models\DetailPeminjamanInventaris::whereHas('peminjaman', fn ($q) => $q->whereIn('status', [
                \App\Enums\StatusPeminjamanInventaris::Disetujui,
                \App\Enums\StatusPeminjamanInventaris::Dipinjam,
                \App\Enums\StatusPeminjamanInventaris::Terlambat,
            ]))->sum('jumlah');
            $sarprasRingkasan['terlambat'] = \App\Models\PeminjamanInventaris::where('status', \App\Enums\StatusPeminjamanInventaris::Terlambat)->count();

            // Statistik Pengajuan & Dokumen Per Layanan (Data Nyata M5)
            $statistikLayanan = \App\Models\Layanan::where('is_active', true)->orderBy('urutan')->get()->map(function ($l) {
                return [
                    'kode' => $l->kode,
                    'nama' => $l->nama,
                    'kelompok' => ucfirst($l->kelompok ?? 'Persuratan'),
                    'total_pengajuan' => \App\Models\Pengajuan::where('layanan_id', $l->id)->count(),
                    'dokumen_terbit' => \App\Models\Dokumen::whereHas('pengajuan', fn ($q) => $q->where('layanan_id', $l->id))->where('status', 'Sah')->count(),
                ];
            })->toArray();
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
                        <span class="text-neutral-700 ml-1">· Anda sedang memeriksa antarmuka Dasbor Wakil Dekan dengan data simulasi FRS UTS.</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#945B00]/10 text-[#945B00]">Super Admin Demo</span>
                    <a href="{{ route('dasbor') }}" class="min-h-[44px] inline-flex items-center text-xs font-semibold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">Keluar Pratinjau</a>
                </div>
            </div>
        @endif

        <!-- Banner Sambutan Wakil Dekan -->
        <div class="p-6 sm:p-8 rounded-3xl bg-[#191919] text-white shadow-md relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#BB080B]"></div>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                <div class="space-y-2 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/10 text-white border border-white/20">
                        <span class="w-2 h-2 rounded-full bg-[#BB080B]"></span>
                        <span>Ruang Kerja: Wakil Dekan FRS UTS</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Selamat Datang, {{ $namaPengguna }}!
                    </h1>

                    <p class="text-xs sm:text-sm text-neutral-300 leading-relaxed">
                        Pimpinan bidang akademik, kemahasiswaan, dan kerja sama FRS UTS. Pemantauan dokumen terbit, jadwal kalender perkuliahan, dan pengesahan layanan.
                    </p>
                </div>

                <!-- Bagian Pengalih Peran Bila Merangkap Dosen -->
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 shrink-0">
                    <div class="p-3 rounded-2xl bg-white/10 border border-white/20 space-y-1.5">
                        <p class="text-[11px] text-neutral-300 font-medium">Merangkap Dosen Pengajar?</p>
                        <form action="{{ route('pengalih-peran') }}" method="POST" class="m-0">
                            @csrf
                            <input type="hidden" name="peran" value="dosen">
                            <input type="hidden" name="tampilan" value="Dosen">
                            <button
                                type="submit"
                                class="min-h-[40px] px-3.5 py-2 rounded-xl bg-white text-[#191919] hover:bg-[#E8E5DF] text-xs font-bold transition-all shadow-2xs flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                            >
                                <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                <span>Buka Dasbor Dosen</span>
                            </button>
                        </form>
                    </div>

                    <a 
                        href="{{ route('dasbor.wakil-dekan.persetujuan') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Persetujuan Wadek</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Kartu Statistik Wakil Dekan -->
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

        <!-- Panel Pemantauan Eksekutif Sarpras & Fasilitas Fakultas (Milestone 4) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-[#191919] text-white">
                            Sarpras & Fasilitas FRS
                        </span>
                        <span class="text-xs text-neutral-500 font-medium">Pemantauan Ringkas Penggunaan Fasilitas</span>
                    </div>
                    <h2 class="text-base font-bold text-[#191919]">Sirkulasi Penggunaan Ruang & Aset Inventaris Fakultas</h2>
                </div>
                <a 
                    href="{{ route('dasbor.sarpras.pemantauan') }}" 
                    class="min-h-[40px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs flex items-center gap-1.5 shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Buka Pemantauan Audit Lengkap</span>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
                <div class="p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] space-y-1">
                    <span class="text-xs text-neutral-500 font-medium">Reservasi Ruang Aktif</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-black text-[#191919] tabular-nums">{{ $sarprasRingkasan['reservasi_aktif'] }}</span>
                        <span class="text-xs text-neutral-600">Jadwal</span>
                    </div>
                    <p class="text-[11px] text-neutral-500">Ruangan seminar & lab dalam pemakaian</p>
                </div>

                <div class="p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] space-y-1">
                    <span class="text-xs text-neutral-500 font-medium">Alat Inventaris Dipinjam</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-black text-[#191919] tabular-nums">{{ $sarprasRingkasan['inventaris_dipinjam'] }}</span>
                        <span class="text-xs text-neutral-600">Unit Barang</span>
                    </div>
                    <p class="text-[11px] text-neutral-500">Aset laboratorium di luar</p>
                </div>

                <div class="p-4 rounded-2xl {{ $sarprasRingkasan['terlambat'] > 0 ? 'bg-[#FDE8E8] border-[#BB080B]' : 'bg-[#F0EDE8]/50 border-[#C9C5BE]' }} border space-y-1">
                    <span class="text-xs {{ $sarprasRingkasan['terlambat'] > 0 ? 'text-[#BB080B] font-bold' : 'text-neutral-500 font-medium' }}">Kasus Keterlambatan</span>
                    <div class="flex items-baseline gap-2">
                        <span class="text-2xl font-black {{ $sarprasRingkasan['terlambat'] > 0 ? 'text-[#BB080B]' : 'text-[#191919]' }} tabular-nums">{{ $sarprasRingkasan['terlambat'] }}</span>
                        <span class="text-xs {{ $sarprasRingkasan['terlambat'] > 0 ? 'text-[#BB080B]' : 'text-neutral-600' }}">Insiden</span>
                    </div>
                    <p class="text-[11px] {{ $sarprasRingkasan['terlambat'] > 0 ? 'text-[#BB080B] font-medium' : 'text-neutral-500' }}">Melewati tenggat pengembalian</p>
                </div>
            </div>
        </div>

        <!-- Panel "Periode Akademik dan Jadwal Layanan" (Tombol Ubah Dinonaktifkan: Memerlukan Otorisasi Dekan) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-[#191919]">Periode Akademik dan Jadwal Layanan</h2>
                        <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#E8E5DF] text-neutral-600">Mode Lihat</span>
                    </div>
                    <p class="text-xs text-neutral-500 mt-0.5">Pemantauan rentang waktu buka tutup pendaftaran layanan administrasi fakultas.</p>
                </div>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0] text-xs font-semibold">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Perubahan periode memerlukan otorisasi Dekan</span>
                </div>
            </div>

            <div class="divide-y divide-[#C9C5BE]/60">
                @foreach($data['periode_layanan'] as $item)
                    <div class="py-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <h3 class="text-xs sm:text-sm font-bold text-[#191919]">{{ $item['nama'] }}</h3>
                                @if($item['status'] === 'buka')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#1E6B37]"></span>
                                        <span>Aktif Dibuka</span>
                                    </span>
                                @elseif($item['status'] === 'akan_buka')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#945B00]"></span>
                                        <span>Segera Dibuka</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#E8E5DF] text-neutral-600 border border-[#C9C5BE]">
                                        <span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
                                        <span>Ditutup</span>
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-neutral-600">{{ $item['keterangan'] }}</p>
                            <p class="text-[11px] text-neutral-500 font-mono">
                                Rentang Waktu: <strong class="text-[#BB080B]">{{ $item['tanggal_buka'] }}</strong> s.d. <strong class="text-[#BB080B]">{{ $item['tanggal_tutup'] }}</strong>
                            </p>
                        </div>

                        <!-- Tombol Ubah Periode Dinonaktifkan untuk Wakil Dekan -->
                        <div class="shrink-0 flex items-center gap-2">
                            <button
                                type="button"
                                disabled
                                title="Memerlukan otorisasi Dekan"
                                class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] bg-neutral-100 text-neutral-400 text-xs font-semibold cursor-not-allowed flex items-center gap-1.5"
                            >
                                <svg class="w-3.5 h-3.5 text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                <span>Ubah Periode</span>
                            </button>
                            <span class="text-[10px] text-neutral-500 italic hidden sm:inline">Memerlukan otorisasi Dekan</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Bagian Bawah: Umpan Dokumen (Tombol Batalkan Dinonaktifkan) & Statistik Per Prodi -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 1. Panel Dokumen Diterbitkan (Tombol Batalkan Dinonaktifkan: Memerlukan Otorisasi Dekan) -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Dokumen Diterbitkan Atas Nama Dekan</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Umpan penerbitan surat dan SK bertanda tangan digital QR.</p>
                    </div>
                    <a href="{{ route('dasbor.wakil-dekan.dokumen-terbit') }}" class="min-h-[44px] inline-flex items-center text-xs font-semibold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
                        Arsip Lengkap
                    </a>
                </div>

                <div class="divide-y divide-[#C9C5BE]/60">
                    @foreach($data['dokumen_atas_nama_dekan'] as $dok)
                        <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <p class="text-xs font-bold text-[#191919] leading-snug">{{ $dok['judul'] }}</p>
                                <div class="text-[11px] text-neutral-500 flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-bold text-[#BB080B]">{{ $dok['nomor_surat'] }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $dok['penerbit_admin'] }}</span>
                                </div>
                                <p class="text-[10px] text-neutral-500 tabular-nums">Disahkan: {{ $dok['waktu'] }}</p>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <a 
                                    href="{{ route('verifikasi', ['token' => $dok['token']]) }}" 
                                    class="min-h-[38px] inline-flex items-center px-3 py-1 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Lihat QR
                                </a>

                                <!-- Tombol Batalkan Dinonaktifkan untuk Wakil Dekan -->
                                <button
                                    type="button"
                                    disabled
                                    title="Memerlukan otorisasi Dekan"
                                    class="min-h-[38px] px-3 py-1 rounded-xl border border-neutral-300 bg-neutral-100 text-neutral-400 text-xs font-semibold cursor-not-allowed"
                                >
                                    Batalkan
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- 2. Panel Statistik Per Program Studi (4 Prodi FRS UTS) -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Statistik Per Program Studi</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Sebaran berkas pengajuan dan dokumen di 4 program studi FRS UTS.</p>
                    </div>
                    <span class="text-xs text-neutral-500 font-mono">4 Prodi Aktif</span>
                </div>

                <div class="space-y-3">
                    @foreach($statistikProdi as $prodi)
                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/60 flex items-center justify-between gap-3">
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <h4 class="text-xs font-bold text-[#191919]">{{ $prodi['nama'] }}</h4>
                                    <span class="px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#E8E5DF] text-neutral-700">{{ $prodi['jenjang'] }}</span>
                                </div>
                                <p class="text-[11px] text-neutral-500">
                                    Mahasiswa Aktif: <strong class="text-[#191919] tabular-nums">{{ $prodi['mahasiswa_aktif'] }}</strong>
                                </p>
                            </div>

                            <div class="flex items-center gap-4 text-right shrink-0">
                                <div>
                                    <span class="block text-xs font-bold text-[#BB080B] tabular-nums">{{ $prodi['pengajuan'] }}</span>
                                    <span class="block text-[10px] text-neutral-500">Pengajuan</span>
                                </div>
                                <div>
                                    <span class="block text-xs font-bold text-[#1E6B37] tabular-nums">{{ $prodi['dokumen_terbit'] }}</span>
                                    <span class="block text-[10px] text-neutral-500">Dokumen</span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if(!empty($statistikLayanan))
                <div class="col-span-1 lg:col-span-2 p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                        <div>
                            <h2 class="text-base font-bold text-[#191919]">Statistik Pengajuan & Penerbitan Dokumen Per Layanan</h2>
                            <p class="text-xs text-neutral-500 mt-0.5">Sebaran berkas permohonan dan surat keterangan sah per jenis layanan akademik aktif.</p>
                        </div>
                        <span class="text-xs text-neutral-500 font-mono">{{ count($statistikLayanan) }} Layanan Aktif</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($statistikLayanan as $l)
                            <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 flex items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-xs text-[#191919]">{{ $l['nama'] }}</span>
                                    </div>
                                    <span class="text-[10px] text-neutral-500">Kode {{ $l['kode'] }} &bull; {{ $l['kelompok'] }}</span>
                                </div>
                                <div class="text-right shrink-0 flex items-center gap-3">
                                    <div>
                                        <span class="block text-xs font-bold text-[#BB080B]">{{ $l['total_pengajuan'] }}</span>
                                        <span class="block text-[9px] text-neutral-500">Diajukan</span>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-bold text-[#1E6B37]">{{ $l['dokumen_terbit'] }}</span>
                                        <span class="block text-[9px] text-neutral-500">Terbit</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
