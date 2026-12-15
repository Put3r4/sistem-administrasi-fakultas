<x-layouts.app>
    <x-slot:title>Dasbor Super Admin - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Super Admin']
        ]
    </x-slot:breadcrumbs>

    @php
        $user = auth()->user();
        $namaPengguna = $user ? $user->nama : 'Super Admin';
        $isPratinjau = $isPratinjau ?? (request()->routeIs('pratinjau*') || session('mode_pratinjau', false));

        $antreanPaginator = null;
        if (\Illuminate\Support\Facades\Schema::hasTable('users') && \Illuminate\Support\Facades\Schema::hasTable('peran')) {
            try {
                $antreanPaginator = \App\Models\User::where('status_akun', \App\Enums\StatusAkun::Menunggu->value)
                    ->with(['perans', 'profilMahasiswa.prodi', 'profilDosen.prodi', 'profilPejabat', 'berkasProfil.berkas'])
                    ->latest()
                    ->paginate(5, ['*'], 'page_verifikasi')
                    ->withQueryString();
            } catch (\Throwable) {
                $antreanPaginator = null;
            }
        }

        $daftarVerifikasi = [];
        if ($antreanPaginator !== null) {
            foreach ($antreanPaginator as $u) {
                $peranModel = $u->perans->first();
                $peranKode = $peranModel?->kode ?? 'mahasiswa';
                $peranLabel = $peranModel?->nama ?? 'Mahasiswa';

                $identitas = '-';
                $prodiNama = '-';
                $jenisIdentitas = 'KTM';
                if ($u->profilMahasiswa) {
                    $identitas = $u->profilMahasiswa->nim;
                    $prodiNama = $u->profilMahasiswa->prodi?->nama ?? '-';
                    $jenisIdentitas = 'KTM';
                } elseif ($u->profilDosen) {
                    $identitas = $u->profilDosen->nidn;
                    $prodiNama = $u->profilDosen->prodi?->nama ?? '-';
                    $jenisIdentitas = 'SK Dosen';
                } elseif ($u->profilPejabat) {
                    $identitas = $u->profilPejabat->nip_nidn;
                    $prodiNama = $u->profilPejabat->jabatan_struktural;
                    $jenisIdentitas = 'SK Jabatan';
                }

                $berkasModel = $u->berkasProfil->sortByDesc('id')->first()?->berkas;

                $daftarVerifikasi[] = [
                    'id' => $u->id,
                    'peran' => $peranLabel,
                    'peran_kode' => $peranKode,
                    'nama' => $u->nama,
                    'email' => $u->email ?: '-',
                    'identitas' => $identitas,
                    'prodi' => $prodiNama,
                    'jenis_identitas' => $jenisIdentitas,
                    'tanggal_daftar' => $u->created_at->setTimezone('Asia/Makassar')->format('d/m/Y · H.i') . ' WITA',
                    'berkas_id' => $berkasModel?->id,
                    'berkas_url' => $berkasModel ? route('berkas.lihat', $berkasModel->id) : null,
                ];
            }
        }

        $antreanBerkasPaginator = null;
        $jumlahBerkasMasuk = 0;
        if (\Illuminate\Support\Facades\Schema::hasTable('pengajuan') && \Illuminate\Support\Facades\Schema::hasTable('layanan')) {
            try {
                $kueriBerkasMasuk = \App\Models\Pengajuan::query()
                    ->with(['user.profilMahasiswa.prodi', 'user.profilDosen.prodi', 'layanan'])
                    ->bukanDrafAtauDibatalkan()
                    ->where(function ($q) {
                        $q->whereIn('status', [
                            \App\Enums\StatusPengajuan::Diajukan,
                            \App\Enums\StatusPengajuan::DalamVerifikasi,
                        ])->orWhere(function ($sub) {
                            $sub->where('status', \App\Enums\StatusPengajuan::Disetujui)
                                ->whereHas('layanan', fn ($lq) => $lq->where('kerangka_pdf', '!=', 'tanpa_dokumen'))
                                ->whereDoesntHave('dokumenSah');
                        });
                    });

                $jumlahBerkasMasuk = (clone $kueriBerkasMasuk)->count();
                $antreanBerkasPaginator = $kueriBerkasMasuk
                    ->latest()
                    ->paginate(5, ['*'], 'page_berkas')
                    ->withQueryString();
            } catch (\Throwable) {
                $antreanBerkasPaginator = null;
                $jumlahBerkasMasuk = 0;
            }
        }

        $statistikSuperAdmin = [
            ['judul' => 'Jumlah Pengguna', 'nilai' => '0', 'satuan' => 'Akun', 'tren' => 'Terdata', 'trenPositif' => true],
            ['judul' => 'Antrean Verifikasi', 'nilai' => '0', 'satuan' => 'Pendaftar', 'tren' => 'Antrean Kosong', 'trenPositif' => true],
            ['judul' => 'Antrean Berkas Masuk', 'nilai' => (string) $jumlahBerkasMasuk, 'satuan' => 'Berkas Masuk', 'tren' => $jumlahBerkasMasuk > 0 ? "{$jumlahBerkasMasuk} Perlu Diproses" : 'Antrean Kosong', 'trenPositif' => $jumlahBerkasMasuk === 0],
            ['judul' => 'Aktivitas Audit Hari Ini', 'nilai' => '0', 'satuan' => 'Peristiwa', 'tren' => 'Tercatat', 'trenPositif' => true],
        ];
        $rincianPerPeran = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
            try {
                $jumlahMenunggu = \App\Models\User::where('status_akun', \App\Enums\StatusAkun::Menunggu->value)->count();
                $totalPengguna = \App\Models\User::count();
                $jumlahAktif = \App\Models\User::where('status_akun', \App\Enums\StatusAkun::Aktif->value)->count();
                $jumlahNonaktif = \App\Models\User::whereIn('status_akun', [
                    \App\Enums\StatusAkun::Nonaktif->value,
                    \App\Enums\StatusAkun::Ditolak->value,
                ])->count();
                $jumlahKedaluwarsa = \App\Models\User::where('status_akun', \App\Enums\StatusAkun::Aktif->value)
                    ->whereNotNull('berlaku_hingga')
                    ->where('berlaku_hingga', '>=', now()->toDateString())
                    ->where('berlaku_hingga', '<=', now()->addDays(60)->toDateString())
                    ->whereDoesntHave('perans', fn ($q) => $q->where('kode', \App\Enums\PeranKode::SuperAdmin->value))
                    ->count();
                $auditHariIni = \Illuminate\Support\Facades\Schema::hasTable('audit_log')
                    ? \App\Models\AuditLog::whereDate('created_at', today())->count()
                    : 0;

                if (\Illuminate\Support\Facades\Schema::hasTable('peran')) {
                    $rincianPerPeran = \App\Models\Peran::withCount('users')
                        ->orderBy('id')
                        ->get()
                        ->map(fn ($p) => [
                            'kode' => $p->kode,
                            'nama' => $p->nama,
                            'jumlah' => $p->users_count,
                        ])->toArray();
                }

                $statistikSuperAdmin = [
                    [
                        'judul' => 'Jumlah Pengguna',
                        'nilai' => (string) $totalPengguna,
                        'satuan' => 'Akun',
                        'tren' => 'Terdata',
                        'trenPositif' => true,
                    ],
                    [
                        'judul' => 'Antrean Verifikasi',
                        'nilai' => (string) $jumlahMenunggu,
                        'satuan' => 'Pendaftar',
                        'tren' => $jumlahMenunggu > 0 ? "{$jumlahMenunggu} Perlu Diproses" : 'Antrean Kosong',
                        'trenPositif' => $jumlahMenunggu === 0,
                    ],
                    [
                        'judul' => 'Antrean Berkas Masuk',
                        'nilai' => (string) $jumlahBerkasMasuk,
                        'satuan' => 'Berkas Masuk',
                        'tren' => $jumlahBerkasMasuk > 0 ? "{$jumlahBerkasMasuk} Perlu Diproses" : 'Antrean Kosong',
                        'trenPositif' => $jumlahBerkasMasuk === 0,
                    ],
                    [
                        'judul' => 'Aktivitas Audit Hari Ini',
                        'nilai' => (string) $auditHariIni,
                        'satuan' => 'Peristiwa',
                        'tren' => 'Tercatat',
                        'trenPositif' => true,
                    ],
                ];
            } catch (\Throwable) {
                $rincianPerPeran = [];
            }
        }

        $akunSegeraKedaluwarsa = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('users')) {
            try {
                $akunSegeraKedaluwarsa = \App\Models\User::where('status_akun', \App\Enums\StatusAkun::Aktif->value)
                    ->whereNotNull('berlaku_hingga')
                    ->where('berlaku_hingga', '>=', now()->toDateString())
                    ->where('berlaku_hingga', '<=', now()->addDays(60)->toDateString())
                    ->whereDoesntHave('perans', fn ($q) => $q->where('kode', \App\Enums\PeranKode::SuperAdmin->value))
                    ->with(['perans', 'profilMahasiswa.prodi', 'profilDosen.prodi'])
                    ->orderBy('berlaku_hingga')
                    ->take(5)
                    ->get();
            } catch (\Throwable) {
                $akunSegeraKedaluwarsa = collect();
            }
        }

        $cuplikanAudit = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('audit_log')) {
            try {
                $cuplikanAudit = \App\Models\AuditLog::with('user.perans')
                    ->latest()
                    ->take(5)
                    ->get()
                    ->map(function ($l) {
                        return [
                            'waktu' => $l->created_at->setTimezone('Asia/Makassar')->format('d/m/Y · H:i:s') . ' WITA (GMT+8)',
                            'pengguna' => $l->nama_pelaku ?: ($l->user?->nama ?? 'Sistem'),
                            'peran' => $l->user?->perans->first()?->nama ?? 'Sistem',
                            'aksi' => $l->aksi,
                            'ip' => $l->ip_hash ? substr($l->ip_hash, 0, 10) . '...' : '-',
                        ];
                    })->toArray();
            } catch (\Throwable) {
                $cuplikanAudit = [];
            }
        }
    @endphp

    <div class="space-y-6" x-data="{
        akunTerpilih: null,
        alasanTolakAkun: '',
        bukaModalBukti(akun) {
            this.akunTerpilih = akun;
            window.dispatchEvent(new CustomEvent('buka-modal-bukti-identitas'));
        },
        bukaModalTolak(akun) {
            this.akunTerpilih = akun;
            this.alasanTolakAkun = '';
            window.dispatchEvent(new CustomEvent('buka-modal-tolak-akun'));
        },
        bukaModalSetujui(akun) {
            this.akunTerpilih = akun;
            window.dispatchEvent(new CustomEvent('buka-modal-setujui-akun'));
        }
    }">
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
                    <a href="{{ route('dasbor') }}" class="min-h-[44px] inline-flex items-center text-xs font-semibold text-[#BB080B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]">Keluar Pratinjau</a>
                </div>
            </div>
        @endif

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Peringatan Validasi:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Banner Sambutan Super Admin -->
        <div class="p-6 sm:p-8 rounded-3xl bg-[#191919] text-white shadow-md relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#BB080B]"></div>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                <div class="space-y-2 max-w-2xl">
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Dasbor Administrasi: Selamat Datang, {{ $namaPengguna }}!
                    </h1>
                </div>

                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a 
                        href="{{ route('dasbor.admin-fakultas.antrean') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                        <span>Antrean Verifikasi</span>
                    </a>
                    <a 
                        href="{{ route('dasbor.super-admin.verifikasi-akun') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold transition-all flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                        <span>Verifikasi Akun</span>
                    </a>
                    <a 
                        href="{{ route('dasbor.super-admin.audit-log') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold transition-all flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Audit Log Trail</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- 4 Kartu Statistik Eksplisit Super Admin -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($statistikSuperAdmin as $stat)
                <x-kartu-statistik 
                    :label="$stat['judul']"
                    :nilai="(string)$stat['nilai']"
                    :satuan="$stat['satuan']"
                    :keterangan="$stat['keterangan'] ?? null"
                    :tren="$stat['tren'] ?? null"
                    :trenPositif="$stat['trenPositif'] ?? true"
                />
            @endforeach
        </div>

        <!-- Ringkasan Eksplisit: Jumlah Pengguna per Peran -->
        @if(! empty($rincianPerPeran))
            <div class="p-5 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-neutral-600">Jumlah Pengguna per Peran</h2>
                    <a href="{{ route('dasbor.super-admin.kelola-akun') }}" class="text-xs font-semibold text-[#BB080B] hover:underline">
                        Kelola Semua Akun &rarr;
                    </a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                    @foreach($rincianPerPeran as $pr)
                        <a
                            href="{{ route('dasbor.super-admin.kelola-akun', ['peran' => $pr['kode']]) }}"
                            class="p-3 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/70 hover:border-[#BB080B] transition-colors flex flex-col justify-between"
                        >
                            <span class="text-[11px] font-semibold text-neutral-600 truncate">{{ $pr['nama'] }}</span>
                            <span class="text-xl font-extrabold text-[#191919] tabular-nums mt-1">{{ $pr['jumlah'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Widget Nyata: Akun Akan Kedaluwarsa dalam 60 Hari -->
        @if($akunSegeraKedaluwarsa->isNotEmpty())
            <div class="p-6 rounded-3xl bg-[#FEF7E8] border border-[#F7DCB0] shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#F7DCB0]">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-xl bg-[#945B00]/10 text-[#945B00] flex items-center justify-center font-bold shrink-0">
                            <svg class="w-4 h-4 text-[#945B00]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-[#945B00]">Peringatan Masa Berlaku: Akun Akan Kedaluwarsa (≤ 60 Hari)</h2>
                            <p class="text-xs text-neutral-700 mt-0.5">Terdapat {{ $akunSegeraKedaluwarsa->count() }} akun aktif yang akan kedaluwarsa dalam 60 hari ke depan.</p>
                        </div>
                    </div>
                    <a href="{{ route('dasbor.super-admin.kelola-akun') }}" class="text-xs font-semibold text-[#BB080B] hover:underline flex items-center gap-1">
                        <span>Kelola di Menu Akun</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($akunSegeraKedaluwarsa as $ak)
                        @php
                            $sisaHari = (int) now()->diffInDays($ak->berlaku_hingga, false);
                        @endphp
                        <div class="p-3.5 rounded-2xl bg-white border border-[#F7DCB0] flex items-center justify-between text-xs shadow-2xs">
                            <div class="space-y-0.5">
                                <p class="font-bold text-[#191919]">{{ $ak->nama }}</p>
                                <p class="text-[11px] text-neutral-500 font-mono">{{ $ak->email }}</p>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                                    Sisa {{ $sisaHari }} hari ({{ $ak->berlaku_hingga->format('d/m/Y') }})
                                </span>
                            </div>
                            <a 
                                href="{{ route('dasbor.super-admin.kelola-akun.detail', $ak->id) }}" 
                                class="px-3 py-1.5 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-[11px] font-semibold text-[#191919] transition-colors"
                            >
                                Perpanjang
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Tabel "Antrean Verifikasi Berkas" (Pengajuan Layanan Masuk) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Antrean Verifikasi Berkas</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Daftar permohonan layanan administrasi yang sedang menunggu pemeriksaan atau penerbitan dokumen.</p>
                </div>
                <a href="{{ route('dasbor.admin-fakultas.antrean') }}" class="text-xs font-semibold text-[#BB080B] hover:underline flex items-center gap-1">
                    <span>Kelola Semua Berkas</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Nomor Tiket</th>
                        <th class="px-4 py-3 text-left">Pemohon</th>
                        <th class="px-4 py-3 text-left">Jenis Layanan</th>
                        <th class="px-4 py-3 text-left">Tanggal Masuk</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </x-slot:header>

                @forelse($antreanBerkasPaginator ?? [] as $berkasPengajuan)
                    @php
                        $identitasPemohon = $berkasPengajuan->user?->profilMahasiswa?->nim
                            ? 'NIM ' . $berkasPengajuan->user->profilMahasiswa->nim
                            : ($berkasPengajuan->user?->profilDosen?->nidn
                                ? 'NIDN ' . $berkasPengajuan->user->profilDosen->nidn
                                : '-');
                    @endphp
                    <tr>
                        <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#BB080B] whitespace-nowrap">
                            {{ $berkasPengajuan->nomor_tiket ?? 'DRAF' }}
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="font-bold text-xs text-[#191919]">{{ $berkasPengajuan->user?->nama ?? 'Pemohon' }}</p>
                            <p class="text-[11px] text-neutral-500 font-mono">{{ $identitasPemohon }}</p>
                        </td>
                        <td class="px-4 py-3.5 text-xs font-medium text-[#191919]">
                            {{ $berkasPengajuan->layanan?->nama ?? 'Layanan' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-600 whitespace-nowrap tabular-nums">
                            {{ $berkasPengajuan->created_at ? $berkasPengajuan->created_at->setTimezone('Asia/Makassar')->format('d/m/Y · H.i') . ' WITA' : '-' }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <x-badge :status="$berkasPengajuan->status->value" ukuran="sm" />
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <a
                                href="{{ route('dasbor.admin-fakultas.antrean.show', $berkasPengajuan->id) }}"
                                class="min-h-[38px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                            >
                                Periksa
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Tidak ada berkas pengajuan layanan yang menunggu verifikasi saat ini.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            @if(! $isPratinjau && $antreanBerkasPaginator && $antreanBerkasPaginator->hasPages())
                <div class="pt-3 border-t border-[#C9C5BE]/60">
                    {{ $antreanBerkasPaginator->links() }}
                </div>
            @endif
        </div>

        <!-- Tabel "Verifikasi Akun" (Peran, Nama, NIM/NIDN, Bukti Identitas yang Bisa Dilihat, Tombol Setujui/Tolak dengan Modal Alasan Wajib) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Antrean Verifikasi Pendaftaran Akun</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Validasi berkas identitas resmi KTM Mahasiswa atau SK Penugasan Dosen baru.</p>
                </div>
                <a href="{{ route('dasbor.super-admin.verifikasi-akun') }}" class="text-xs font-semibold text-[#BB080B] hover:underline flex items-center gap-1">
                    <span>Kelola Semua Pendaftar</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Peran</th>
                        <th class="px-4 py-3 text-left">Nama Lengkap & Surel</th>
                        <th class="px-4 py-3 text-left">NIM / NIDN</th>
                        <th class="px-4 py-3 text-left">Bukti Identitas</th>
                        <th class="px-4 py-3 text-left">Tanggal Daftar</th>
                        <th class="px-4 py-3 text-right">Keputusan Aktivasi</th>
                    </tr>
                </x-slot:header>

                @forelse($daftarVerifikasi as $akun)
                    <tr>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium {{ $akun['peran_kode'] === 'dosen' ? 'bg-[#1B4D89]/10 text-[#1B4D89] border border-[#1B4D89]/25' : 'bg-[#1E6B37]/10 text-[#1E6B37] border border-[#1E6B37]/25' }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $akun['peran_kode'] === 'dosen' ? 'bg-[#1B4D89]' : 'bg-[#1E6B37]' }}"></span>
                                <span>{{ $akun['peran'] }}</span>
                            </span>
                        </td>
                        <td class="px-4 py-3.5">
                            <p class="font-bold text-xs text-[#191919]">{{ $akun['nama'] }}</p>
                            <p class="text-[11px] text-neutral-500 font-mono">{{ $akun['email'] }}</p>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <p class="font-mono text-xs font-bold text-[#191919]">{{ $akun['identitas'] }}</p>
                            <p class="text-[11px] text-neutral-500">{{ $akun['prodi'] }}</p>
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            @if($akun['berkas_url'])
                                <!-- Tombol Lihat Bukti Identitas (Modal Pratinjau) -->
                                <button
                                    type="button"
                                    @click="bukaModalBukti({{ json_encode($akun) }})"
                                    class="min-h-[38px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    <svg class="w-3.5 h-3.5 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span>Lihat {{ $akun['jenis_identitas'] }}</span>
                                </button>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#F0EDE8] text-[11px] font-medium text-neutral-500">Tanpa lampiran</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-600 whitespace-nowrap tabular-nums">
                            {{ $akun['tanggal_daftar'] }}
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1.5">
                                <!-- Tombol Tolak Akun (Modal Alasan Wajib) -->
                                <button
                                    type="button"
                                    @click="bukaModalTolak({{ json_encode($akun) }})"
                                    class="min-h-[38px] px-3 py-1.5 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                >
                                    Tolak
                                </button>
                                <!-- Tombol Setujui Akun -->
                                <button
                                    type="button"
                                    @click="bukaModalSetujui({{ json_encode($akun) }})"
                                    class="min-h-[38px] px-3.5 py-1.5 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white text-xs font-semibold transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                >
                                    Aktifkan Akun
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-xs text-neutral-500">
                            Tidak ada pendaftaran akun baru yang menunggu verifikasi saat ini.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            @if(! $isPratinjau && $antreanPaginator && $antreanPaginator->hasPages())
                <div class="pt-3 border-t border-[#C9C5BE]/60">
                    {{ $antreanPaginator->links() }}
                </div>
            @endif
        </div>

        <!-- Cuplikan "Audit Log Terbaru" -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Audit Log Trail Aktivitas Sistem</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Pencatatan riwayat autentikasi, aksi verifikator, dan perubahan data tanpa rekayasa. Waktu ditampilkan dalam zona WITA (GMT+8).</p>
                </div>
                <a href="{{ route('dasbor.super-admin.audit-log') }}" class="text-xs font-semibold text-[#BB080B] hover:underline">
                    Lihat Seluruh Log
                </a>
            </div>

            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Tanggal & Jam (WITA GMT+8)</th>
                        <th class="px-4 py-3 text-left">Pengguna & Peran</th>
                        <th class="px-4 py-3 text-left">Aksi / Peristiwa Sistem</th>
                        <th class="px-4 py-3 text-right">Alamat IP</th>
                    </tr>
                </x-slot:header>

                @forelse($cuplikanAudit as $log)
                    <tr>
                        <td class="px-4 py-3 text-xs text-neutral-600 whitespace-nowrap font-mono tabular-nums">
                            {{ $log['waktu'] }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <p class="font-bold text-xs text-[#191919]">{{ $log['pengguna'] }}</p>
                            <span class="text-[11px] text-neutral-500">{{ $log['peran'] }}</span>
                        </td>
                        <td class="px-4 py-3 text-xs text-neutral-700">
                            {{ $log['aksi'] }}
                        </td>
                        <td class="px-4 py-3 text-right text-xs font-mono text-neutral-500 whitespace-nowrap">
                            {{ $log['ip'] }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-4 py-6 text-center text-xs text-neutral-500 italic">
                            Belum ada catatan aktivitas audit log.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>
        </div>

    <!-- Modal Lihat Bukti Identitas (KTM / SK) -->
    <x-modal nama="bukti-identitas" judul="Pratinjau Bukti Identitas Resmi" ukuran="lg">
        <div class="space-y-4" x-show="akunTerpilih">
            <div class="p-3.5 rounded-xl bg-[#E8E5DF]/50 border border-[#C9C5BE] flex items-center justify-between">
                <div>
                    <h4 class="text-xs font-bold text-[#191919]" x-text="akunTerpilih ? akunTerpilih.nama : ''"></h4>
                    <p class="text-[11px] text-neutral-500" x-text="akunTerpilih ? akunTerpilih.jenis_identitas + ' · ' + akunTerpilih.identitas : ''"></p>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-[#BB080B]/10 text-[#BB080B]" x-text="akunTerpilih ? akunTerpilih.peran : ''"></span>
            </div>

            <template x-if="akunTerpilih && akunTerpilih.berkas_url">
                <div class="p-3.5 bg-white rounded-xl border border-[#C9C5BE] flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-[#191919] block">Dokumen Resmi Terlampir (Disk Privat)</span>
                        <span class="text-[11px] text-neutral-500">Akses aman dilindungi BerkasPolicy FRS UTS.</span>
                    </div>
                    <a :href="akunTerpilih.berkas_url" target="_blank" class="px-3.5 py-1.5 rounded-lg bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all inline-flex items-center gap-1.5 shadow-2xs">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Buka Dokumen</span>
                    </a>
                </div>
            </template>

            <!-- Informasi Bila Belum Ada Lampiran Berkas -->
            <template x-if="akunTerpilih && !akunTerpilih.berkas_url">
                <div class="rounded-2xl border-2 border-dashed border-[#C9C5BE] bg-[#F0EDE8] p-6 sm:p-8 flex flex-col items-center justify-center text-center space-y-3">
                    <div class="w-16 h-16 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs flex items-center justify-center text-[#66625C]">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-[#191919]" x-text="akunTerpilih ? akunTerpilih.jenis_identitas + ' Tidak Dilampirkan' : ''"></p>
                        <p class="text-[11px] text-neutral-500 mt-0.5">Pendaftar tidak melampirkan berkas identitas pada formulir pendaftaran.</p>
                    </div>
                </div>
            </template>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                <x-tombol 
                    type="button" 
                    varian="sekunder" 
                    ukuran="sm" 
                    onclick="window.dispatchEvent(new CustomEvent('tutup-modal-bukti-identitas'))"
                >
                    Tutup
                </x-tombol>
            </div>
        </div>
    </x-modal>

    <!-- Modal Alasan Tolak Akun Wajib -->
    <x-modal nama="tolak-akun" judul="Tolak Pendaftaran Akun" ukuran="md">
        <form 
            :action="akunTerpilih && akunTerpilih.id ? '{{ url('/dasbor/super-admin/verifikasi-akun') }}/' + akunTerpilih.id + '/tolak' : '#'" 
            method="POST" 
            @submit="
                if (!akunTerpilih || !akunTerpilih.id) {
                    $event.preventDefault();
                    window.dispatchEvent(new CustomEvent('tutup-modal-tolak-akun'));
                    window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Pendaftaran akun ditolak. Notifikasi email terkirim ke pendaftar.', tipe: 'bahaya' } }));
                }
            " 
            class="space-y-4"
        >
            @csrf
            <div class="p-3 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1" x-show="akunTerpilih">
                <p class="font-bold" x-text="akunTerpilih ? 'Pendaftar: ' + akunTerpilih.nama + ' (' + akunTerpilih.identitas + ')' : ''"></p>
                <p class="text-neutral-700 text-[11px]" x-text="akunTerpilih ? 'Surel: ' + akunTerpilih.email : ''"></p>
            </div>

            <div class="space-y-1.5">
                <label for="alasan-tolak-akun-sa" class="block text-xs font-semibold text-[#191919]">
                    Alasan Penolakan Akun <span class="text-[#BB080B]">* Wajib (Min. 5 Karakter)</span>
                </label>
                <textarea 
                    id="alasan-tolak-akun-sa" 
                    name="alasan_penolakan" 
                    x-model="alasanTolakAkun" 
                    required 
                    minlength="5"
                    maxlength="500"
                    rows="4" 
                    placeholder="Wajib mengisi alasan penolakan (misal: lampiran KTM buram atau NIM tidak cocok dengan data pangkalan data)..."
                    class="w-full rounded-xl border border-[#C9C5BE] bg-white p-3 text-xs text-[#191919] placeholder-neutral-400 focus:border-[#BB080B] focus:ring-2 focus:ring-[#BB080B] focus:outline-none"
                ></textarea>
                <div class="flex items-center justify-between text-[11px]">
                    <span
                        :class="alasanTolakAkun.trim().length > 0 && alasanTolakAkun.trim().length < 5 ? 'text-[#BB080B] font-semibold' : (alasanTolakAkun.trim().length >= 5 ? 'text-[#1E6B37] font-semibold' : 'text-neutral-500')"
                        x-text="alasanTolakAkun.trim().length < 5 ? 'Minimal 5 karakter (tidak termasuk spasi).' : 'Alasan penolakan memenuhi panjang minimal.'"
                    ></span>
                    <span class="font-mono tabular-nums text-neutral-500" x-text="alasanTolakAkun.trim().length + '/500 karakter'"></span>
                </div>
                <p class="text-[11px] text-neutral-500">Alasan ini akan tampil saat pengguna mencoba masuk dan di halaman status akun.</p>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                <x-tombol 
                    type="button" 
                    varian="sekunder" 
                    ukuran="sm" 
                    onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tolak-akun'))"
                >
                    Batal
                </x-tombol>
                <x-tombol 
                    type="submit" 
                    varian="bahaya" 
                    ukuran="sm"
                    ::disabled="alasanTolakAkun.trim().length < 5"
                >
                    Konfirmasi Tolak Akun
                </x-tombol>
            </div>
        </form>
    </x-modal>

    <!-- Modal Konfirmasi Setujui Akun -->
    <x-modal nama="setujui-akun" judul="Aktivasi Akun Pengguna" ukuran="md">
        <form 
            :action="akunTerpilih && akunTerpilih.id ? '{{ url('/dasbor/super-admin/verifikasi-akun') }}/' + akunTerpilih.id + '/setujui' : '#'" 
            method="POST" 
            @submit="
                if (!akunTerpilih || !akunTerpilih.id) {
                    $event.preventDefault();
                    window.dispatchEvent(new CustomEvent('tutup-modal-setujui-akun'));
                    window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Akun berhasil diaktifkan! Pengguna dapat langsung masuk.', tipe: 'sukses' } }));
                }
            " 
            class="space-y-4"
        >
            @csrf
            <div class="p-3.5 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] space-y-1" x-show="akunTerpilih">
                <p class="font-bold" x-text="akunTerpilih ? akunTerpilih.nama + ' (' + akunTerpilih.peran + ')' : ''"></p>
                <p class="text-neutral-700 text-[11px]" x-text="akunTerpilih ? 'NIM/NIDN: ' + akunTerpilih.identitas + ' · Surel: ' + akunTerpilih.email : ''"></p>
            </div>

            <p class="text-xs text-neutral-600 leading-relaxed">
                Akun yang diaktifkan akan langsung memiliki hak akses sesuai perannya untuk mengajukan atau memverifikasi layanan digital FRS UTS.
            </p>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                <x-tombol 
                    type="button" 
                    varian="sekunder" 
                    ukuran="sm" 
                    onclick="window.dispatchEvent(new CustomEvent('tutup-modal-setujui-akun'))"
                >
                    Batal
                </x-tombol>
                <x-tombol 
                    type="submit" 
                    varian="utama" 
                    ukuran="sm"
                >
                    Aktifkan Akun Sekarang
                </x-tombol>
            </div>
        </form>
    </x-modal>
    </div>
</x-layouts.app>
