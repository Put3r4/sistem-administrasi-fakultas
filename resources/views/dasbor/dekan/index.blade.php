<x-layouts.app>
    <x-slot:title>Dasbor Dekan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Dekan']
        ]
    </x-slot:breadcrumbs>

    @php
        $data = \App\Support\DataDummyUi::dasborDekan();
        $user = auth()->user();
        $namaPengguna = $user ? $user->nama : 'Mietra Anggara, S.T., M.T.';
        $isPratinjau = $isPratinjau ?? (request()->routeIs('pratinjau*') || session('mode_pratinjau', false));

        // Data riil statistik program studi jika bukan mode pratinjau
        $statistikProdi = $data['statistik_prodi'];
        $sarprasRingkasan = [
            'reservasi_aktif' => 0,
            'inventaris_dipinjam' => 0,
            'terlambat' => 0,
        ];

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

            // Metrik Pemantauan Sarpras Fakultas (Milestone 4)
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
        } else {
            $statistikLayanan = [];
        }
    @endphp

    <div class="space-y-6" x-data="{
        dokumenBatal: null,
        alasanBatal: '',
        periodeEdit: null,
        bukaModalBatal(dok) {
            this.dokumenBatal = dok;
            this.alasanBatal = '';
            window.dispatchEvent(new CustomEvent('buka-modal-batalkan-dokumen'));
        },
        bukaModalUbahPeriode(item) {
            this.periodeEdit = item;
            window.dispatchEvent(new CustomEvent('buka-modal-ubah-periode'));
        }
    }">
        @if($isPratinjau)
            <!-- Pita Peringatan Mode Pratinjau (Mode Simulasi) -->
            <div class="p-4 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#945B00] shrink-0 animate-pulse" aria-hidden="true"></span>
                    <div class="text-xs">
                        <span class="font-bold">Mode pratinjau: data contoh</span>
                        <span class="text-neutral-700 ml-1">· Anda sedang memeriksa antarmuka Dasbor Dekan dengan data simulasi FRS UTS.</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#945B00]/10 text-[#945B00]">Super Admin Demo</span>
                    <a href="{{ route('dasbor') }}" class="min-h-[44px] inline-flex items-center text-xs font-semibold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">Keluar Pratinjau</a>
                </div>
            </div>
        @endif

        <!-- Banner Sambutan Dekan -->
        <div class="p-6 sm:p-8 rounded-3xl bg-[#191919] text-white shadow-md relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#BB080B]"></div>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                <div class="space-y-2 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/10 text-white border border-white/20">
                        <span class="w-2 h-2 rounded-full bg-[#BB080B]"></span>
                        <span>Ruang Kerja: Dekan Fakultas Rekayasa Sistem</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Selamat Datang, {{ $namaPengguna }}!
                    </h1>

                    <p class="text-xs sm:text-sm text-neutral-300 leading-relaxed">
                        Tinjauan kebijakan eksekutif fakultas: pengesahan SK resmi bertanda tangan digital QR Code, pengaturan periode akademik aktif, dan pembatalan dokumen terbit.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a 
                        href="{{ route('dasbor.dekan.persetujuan') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Persetujuan Otorisasi</span>
                    </a>
                    <a 
                        href="{{ route('dasbor.dekan.laporan') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold transition-all flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        <span>Laporan Eksekutif</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 4 Kartu Statistik Dekan: Persetujuan Menunggu, Dokumen Terbit Bulan Ini, Pengajuan Bulan Ini, Periode Akademik Aktif -->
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

        <!-- Panel Pemantauan Eksekutif Sarpras & Inventaris Fakultas (Milestone 4) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-[#191919] text-white">
                            Sarpras & Laboratorium
                        </span>
                        <span class="text-xs text-neutral-500 font-medium">Pemantauan Ringkas Fasilitas Fakultas</span>
                    </div>
                    <h2 class="text-base font-bold text-[#191919]">Sirkulasi Penggunaan Ruang & Aset Inventaris FRS</h2>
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
                    <p class="text-[11px] text-neutral-500">Aset penunjang riset & ormawa</p>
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

        <!-- Panel "Periode Akademik dan Jadwal Layanan" (Rentang Buka & Tutup + Tombol Ubah) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Periode Akademik dan Jadwal Layanan</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Penetapan rentang waktu buka dan tutup pendaftaran layanan administrasi fakultas.</p>
                </div>
                <a href="{{ route('dasbor.dekan.periode-akademik') }}" class="text-xs font-semibold text-[#BB080B] hover:underline flex items-center gap-1">
                    <span>Kelola Seluruh Jadwal</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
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

                        <!-- Tombol Ubah Jadwal Periode (Otorisasi Dekan) -->
                        <div class="shrink-0">
                            <button
                                type="button"
                                @click="bukaModalUbahPeriode({{ json_encode($item) }})"
                                class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors flex items-center gap-1.5 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                <svg class="w-3.5 h-3.5 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                <span>Ubah Periode</span>
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Bagian Bawah: Umpan Dokumen Diterbitkan Atas Nama Dekan & Panel Statistik Per Prodi -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 1. Panel Dokumen Diterbitkan Atas Nama Dekan + Tombol Batalkan (Modal Alasan Wajib) -->
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Dokumen Diterbitkan Atas Nama Dekan</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Umpan penerbitan surat dan SK bertanda tangan digital QR.</p>
                    </div>
                    <a href="{{ route('dasbor.dekan.dokumen-terbit') }}" class="min-h-[44px] inline-flex items-center text-xs font-semibold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">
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
                                <!-- Tombol Batalkan Dokumen (Khusus Dekan) -->
                                <button
                                    type="button"
                                    @click="bukaModalBatal({{ json_encode($dok) }})"
                                    class="min-h-[38px] px-3 py-1 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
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

    <!-- Modal Ubah Jadwal Periode Akademik -->
    <x-modal nama="ubah-periode" judul="Ubah Jadwal Periode Layanan" ukuran="md">
        <form 
            action="#" 
            method="POST" 
            @submit.prevent="
                window.dispatchEvent(new CustomEvent('tutup-modal-ubah-periode'));
                window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Jadwal periode layanan akademik berhasil diperbarui!', tipe: 'sukses' } }));
            " 
            class="space-y-4"
        >
            <div class="p-3 rounded-xl bg-[#E8E5DF] text-xs font-bold text-[#191919]" x-text="periodeEdit ? periodeEdit.nama : ''"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-input-tanggal 
                    label="Tanggal Buka" 
                    id="tgl-buka-dekan"
                    name="tanggal_buka" 
                    :wajib="true"
                    nilai="01/11/2026"
                />
                <x-input-tanggal 
                    label="Tanggal Tutup" 
                    id="tgl-tutup-dekan"
                    name="tanggal_tutup" 
                    :wajib="true"
                    nilai="30/11/2026"
                />
            </div>

            <x-area-teks 
                label="Catatan Pengumuman Tambahan (Opsional)"
                placeholder="Contoh: Batas akhir penyerahan berkas fisik bebas pustaka ke ruang TU FRS..."
                baris="3"
            />

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                <x-tombol 
                    type="button" 
                    varian="sekunder" 
                    ukuran="sm" 
                    onclick="window.dispatchEvent(new CustomEvent('tutup-modal-ubah-periode'))"
                >
                    Batal
                </x-tombol>
                <x-tombol 
                    type="submit" 
                    varian="utama" 
                    ukuran="sm"
                >
                    Simpan Perubahan
                </x-tombol>
            </div>
        </form>
    </x-modal>

    <!-- Modal Alasan Pembatalan Dokumen Wajib -->
    <x-modal nama="batalkan-dokumen" judul="Pembatalan Dokumen Resmi Ber-QR" ukuran="md">
        <form 
            action="#" 
            method="POST" 
            @submit.prevent="
                window.dispatchEvent(new CustomEvent('tutup-modal-batalkan-dokumen'));
                window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Dokumen berhasil dibatalkan. Status verifikasi QR Code kini menjadi Dibatalkan.', tipe: 'bahaya' } }));
            " 
            class="space-y-4"
        >
            <div class="p-3.5 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1" x-show="dokumenBatal">
                <p class="font-bold" x-text="dokumenBatal ? dokumenBatal.judul : ''"></p>
                <p class="text-neutral-700 text-[11px]" x-text="dokumenBatal ? 'Nomor: ' + dokumenBatal.nomor_surat : ''"></p>
            </div>

            <p class="text-xs text-neutral-600 leading-relaxed">
                <strong class="text-[#BB080B]">Peringatan Kritis:</strong> Pembatalan dokumen resmi akan langsung mencabut keabsahan tanda tangan digital QR Code secara publik. Tindakan ini memerlukan otorisasi Dekanat.
            </p>

            <div class="space-y-1.5">
                <label for="alasan-batal-dekan" class="block text-xs font-semibold text-[#191919]">
                    Alasan Pembatalan Dokumen <span class="text-[#BB080B]">*</span>
                </label>
                <textarea 
                    id="alasan-batal-dekan" 
                    name="alasan" 
                    x-model="alasanBatal" 
                    required 
                    rows="4" 
                    placeholder="Wajib menyertakan alasan pembatalan (misal: terdapat kesalahan data transkrip nilai atau pelanggaran administratif)..."
                    class="w-full rounded-xl border border-[#C9C5BE] bg-white p-3 text-xs text-[#191919] placeholder-neutral-400 focus:border-[#BB080B] focus:ring-2 focus:ring-[#BB080B] focus:outline-none"
                ></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                <x-tombol 
                    type="button" 
                    varian="sekunder" 
                    ukuran="sm" 
                    onclick="window.dispatchEvent(new CustomEvent('tutup-modal-batalkan-dokumen'))"
                >
                    Batal
                </x-tombol>
                <x-tombol 
                    type="submit" 
                    varian="bahaya" 
                    ukuran="sm"
                    ::disabled="!alasanBatal.trim()"
                >
                    Konfirmasi Batalkan Dokumen
                </x-tombol>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
