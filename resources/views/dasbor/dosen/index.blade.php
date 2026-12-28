<x-layouts.app>
    <x-slot:title>Dasbor Dosen - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Dosen']
        ]
    </x-slot:breadcrumbs>

    @php
        $tampilanAktif = session('tampilan_peran', 'Semua Jabatan');
        $user = auth()->user();
        $namaPengguna = $user ? $user->nama : 'Dosen';
        $isPratinjau = $isPratinjau ?? (request()->routeIs('pratinjau*') || session('mode_pratinjau', false));
        $data = \App\Support\DataDasborNyata::dosen($user, $tampilanAktif, $isPratinjau);
        $statistikDosen = $data['statistik'];
        $form06Menunggu = $data['form06_menunggu'] ?? [];
        $pengajuanTerbaru = $data['pengajuan_terbaru'] ?? [];
        $pengumumanTerbaru = $data['pengumuman_terbaru'] ?? [];
        $ringkasanBimbingan = $data['ringkasan_bimbingan'] ?? ['pa' => 0, 'pembimbing_1' => 0, 'pembimbing_2' => 0, 'total' => 0, 'menunggu_konfirmasi' => 0];
        $dokumenTerbaru = $data['dokumen_terbaru'] ?? [];
        $punyaPeranTambahan = $isPratinjau || count($data['chip_jabatan']) > 0;
        $tampilanReset = ($user && \App\Support\MenuHelper::validasiTampilan($user, 'Semua Jabatan'))
            ? 'Semua Jabatan'
            : (($user && \App\Support\MenuHelper::validasiTampilan($user, 'Dosen')) ? 'Dosen' : 'Semua Jabatan');
        $peminjamanTerlambatDosen = collect();
        $ruanganPerluFotoSelesaiDosen = collect();
        $peminjamanSedangDipinjamList = collect();
        $isKepalaLab = false;
        $tugasKalab = [
            'permohonan_menunggu' => 0,
            'pengembalian_menunggu' => 0,
            'ruangan_cakupan' => 0,
        ];

        if ($user) {
            // Peminjaman Sarpras yang sedang dipinjam / dipakai (M4)
            $ruanganSedangDipinjamDosen = \App\Models\PeminjamanRuangan::with(['ruangan', 'details.ruangan'])
                ->where('user_id', $user->id)
                ->whereIn('status', [
                    \App\Enums\StatusPeminjamanRuangan::Disetujui,
                    \App\Enums\StatusPeminjamanRuangan::Digunakan,
                ])
                ->latest()
                ->limit(10)
                ->get();

            $inventarisSedangDipinjamDosen = \App\Models\PeminjamanInventaris::with('details.inventaris')
                ->where('user_id', $user->id)
                ->whereIn('status', [
                    \App\Enums\StatusPeminjamanInventaris::Dipinjam,
                    \App\Enums\StatusPeminjamanInventaris::Terlambat,
                ])
                ->latest()
                ->limit(10)
                ->get();

            $peminjamanTerlambatDosen = $inventarisSedangDipinjamDosen->filter(
                fn ($p) => $p->status === \App\Enums\StatusPeminjamanInventaris::Terlambat
            );

            $ruanganPerluFotoSelesaiDosen = $ruanganSedangDipinjamDosen->filter(
                fn ($p) => $p->fasePenggunaan() === 'perlu_foto_selesai'
            )->values();

            $peminjamanSedangDipinjamList = $ruanganSedangDipinjamDosen
                ->map(fn ($p) => ['jenis' => 'ruangan', 'model' => $p])
                ->concat($inventarisSedangDipinjamDosen->map(fn ($p) => ['jenis' => 'inventaris', 'model' => $p]))
                ->sortByDesc(fn ($row) => $row['model']->updated_at?->timestamp ?? 0)
                ->take(10)
                ->values();

            // Tugas Kepala Laboratorium (M4)
            if (method_exists($user, 'apakahKepalaLabAktif') && $user->apakahKepalaLabAktif()) {
                $isKepalaLab = true;
                $prodiIds = $user->cakupanProdiKepalaLabIds();
                $ruanganLabIds = \App\Models\Ruangan::whereHas('prodis', fn ($q) => $q->whereIn('prodi.id', $prodiIds))->pluck('id')->toArray();
                $tugasKalab['ruangan_cakupan'] = count($ruanganLabIds);

                $antreanRuanganLab = \App\Models\PeminjamanRuangan::whereIn('ruangan_id', $ruanganLabIds)
                    ->where('status', \App\Enums\StatusPeminjamanRuangan::Diajukan->value)
                    ->count();
                $antreanInventarisLab = \App\Models\PeminjamanInventaris::whereHas('details.inventaris', fn ($q) => $q->whereIn('ruangan_id', $ruanganLabIds))
                    ->where('status', \App\Enums\StatusPeminjamanInventaris::Diajukan->value)
                    ->count();
                $tugasKalab['permohonan_menunggu'] = $antreanRuanganLab + $antreanInventarisLab;

                $tugasKalab['pengembalian_menunggu'] = \App\Models\PeminjamanInventaris::whereHas('details.inventaris', fn ($q) => $q->whereIn('ruangan_id', $ruanganLabIds))
                    ->whereIn('status', [
                        \App\Enums\StatusPeminjamanInventaris::Dipinjam->value,
                        \App\Enums\StatusPeminjamanInventaris::Terlambat->value,
                    ])
                    ->count();
            }
        }
    @endphp

    <div class="space-y-6" x-data="{
        filterPilihan: '{{ $tampilanAktif }}',
        tugasTerpilih: null,
        alasanTolak: '',
        bukaModalTolak(tugas) {
            this.tugasTerpilih = tugas;
            this.alasanTolak = '';
            window.dispatchEvent(new CustomEvent('buka-modal-tolak-tugas'));
        },
        bukaModalSetujui(tugas) {
            this.tugasTerpilih = tugas;
            window.dispatchEvent(new CustomEvent('buka-modal-setujui-tugas'));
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
                    <a href="{{ route('dasbor') }}" class="text-xs font-semibold text-[#BB080B] hover:underline">Keluar Pratinjau</a>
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

        <!-- Banner Sambutan Dosen -->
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
                        href="{{ route('dasbor.dosen.ajukan') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Ajukan Surat Dosen</span>
                    </a>
                    <a 
                        href="{{ route('dasbor.dosen.dokumen') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold transition-all flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Arsip SK & Tugas</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Banner Peringatan Keterlambatan Pengembalian (Dosen Pemohon Sarpras) -->
        @if(isset($peminjamanTerlambatDosen) && $peminjamanTerlambatDosen->isNotEmpty())
            <div class="p-5 rounded-2xl bg-[#FDE8E8] border-2 border-[#BB080B] text-[#BB080B] shadow-sm space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-[#BB080B] animate-ping shrink-0" aria-hidden="true"></span>
                        <h3 class="text-sm font-bold uppercase tracking-wide">
                            Peringatan: Terdapat {{ $peminjamanTerlambatDosen->count() }} Peminjaman Fasilitas/Alat yang Terlambat Dikembalikan!
                        </h3>
                    </div>
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#BB080B] text-white">
                        Jatuh Tempo
                    </span>
                </div>
                <p class="text-xs text-neutral-700">
                    Mohon segera melakukan konfirmasi pengembalian barang atau penyelesaian pemakaian ruangan kepada pengelola sarpras fakultas.
                </p>
            </div>
        @endif

        <!-- Banner Pengingat Swafoto Selesai Ruangan -->
        @if(isset($ruanganPerluFotoSelesaiDosen) && $ruanganPerluFotoSelesaiDosen->isNotEmpty())
            <div class="p-4 rounded-2xl bg-status-warning-bg border border-status-warning-border text-status-warning space-y-2.5">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-status-warning animate-pulse shrink-0" aria-hidden="true"></span>
                    <h3 class="text-xs font-bold uppercase tracking-wide">
                        {{ $ruanganPerluFotoSelesaiDosen->count() }} Peminjaman Ruangan Perlu Foto Selesai
                    </h3>
                </div>
                <div class="divide-y divide-status-warning-border/60 bg-white/80 rounded-xl border border-status-warning-border overflow-hidden">
                    @foreach($ruanganPerluFotoSelesaiDosen as $prFoto)
                        <div class="p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <span class="font-mono font-bold text-carbon">{{ $prFoto->nomor_peminjaman }}</span>
                                <span class="text-carbon-body font-semibold ml-1.5">{{ $prFoto->labelRuangan() }}</span>
                                <span class="block text-[11px] text-carbon-muted">Selesai {{ $prFoto->waktuSelesai('Asia/Makassar')->format('d/m/Y H:i') }} WITA</span>
                            </div>
                            <a
                                href="{{ route('dasbor.dosen.peminjaman-ruangan.show', $prFoto->id) }}#seksi-swafoto-selesai"
                                class="min-h-[38px] shrink-0 inline-flex items-center px-3.5 py-1.5 rounded-xl bg-milano hover:bg-milano-hover text-white text-xs font-bold transition-colors self-start sm:self-center"
                            >
                                Foto Selesai
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Layanan Saya (penuh lebar, tepat di atas Peminjaman Sarpras) -->
        <section class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Layanan Saya</h2>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a
                        href="{{ route('dasbor.dosen.ajukan') }}"
                        class="min-h-[40px] inline-flex items-center px-3.5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        + Ajukan
                    </a>
                    <a
                        href="{{ route('dasbor.dosen.pengajuan') }}"
                        class="text-xs font-semibold text-[#BB080B] hover:underline flex items-center gap-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] rounded-lg px-1 py-1"
                    >
                        <span>Lihat Semua Riwayat</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>

            @if(count($pengajuanTerbaru) > 0)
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

                    @foreach($pengajuanTerbaru as $pt)
                        @php
                            $statusKode = $pt['status_kode'] ?? strtolower(str_replace(' ', '_', (string) $pt['status']));
                            $statusLabel = $pt['status_label'] ?? $pt['status'];
                            $urlDetail = ! empty($pt['id'])
                                ? route('dasbor.dosen.pengajuan.show', $pt['id'])
                                : route('dasbor.dosen.pengajuan');
                            $dokumenList = $pt['dokumen_list'] ?? [];
                            $jumlahDokumen = count($dokumenList);
                            $multiDokumen = $jumlahDokumen > 1;
                            $bisaUnduh = ! empty($pt['dokumen_id']) && ($pt['punya_berkas'] ?? false);
                            $urlLihat = (! $multiDokumen && $bisaUnduh)
                                ? route('dokumen.lihat', $pt['dokumen_id'])
                                : $urlDetail;
                            $namaModalDokumen = 'dokumen-pengajuan-dosen-'.$pt['id'];
                        @endphp
                        <tr>
                            <td class="px-4 py-3.5 font-mono text-xs font-bold text-[#BB080B] whitespace-nowrap">
                                {{ $pt['nomor_tiket'] }}
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-xs text-[#191919]">{{ $pt['layanan'] }}</p>
                                @if($multiDokumen)
                                    <p class="text-[11px] text-status-success font-medium mt-0.5">{{ $jumlahDokumen }} lembar surat terbit</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-neutral-600 whitespace-nowrap tabular-nums">
                                {{ $pt['tanggal'] }}
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <x-badge :status="$statusKode" :label="$statusLabel" ukuran="sm" />
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-2">
                                    @if(($pt['is_draf'] ?? false) && ! empty($pt['slug']))
                                        <a
                                            href="{{ route('dasbor.dosen.ajukan.edit', ['layanan' => $pt['slug'], 'pengajuan' => $pt['id']]) }}"
                                            class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#1B4D89] text-white hover:bg-[#153D6D] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                                        >
                                            <span>Lanjutkan</span>
                                        </a>
                                    @elseif($statusKode === 'perlu_revisi' && ! empty($pt['id']))
                                        <a
                                            href="{{ $urlDetail }}"
                                            class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#BB080B] text-white hover:bg-[#990609] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        >
                                            <span>Unggah Ulang</span>
                                        </a>
                                    @endif

                                    @if(! ($pt['is_draf'] ?? false) && $multiDokumen)
                                        <button
                                            type="button"
                                            onclick="window.dispatchEvent(new CustomEvent('buka-modal-{{ $namaModalDokumen }}'))"
                                            class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                            title="Lihat semua {{ $jumlahDokumen }} lembar surat resmi"
                                        >
                                            <svg class="w-3.5 h-3.5 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Lihat ({{ $jumlahDokumen }})</span>
                                        </button>
                                        <button
                                            type="button"
                                            onclick="window.dispatchEvent(new CustomEvent('buka-modal-{{ $namaModalDokumen }}'))"
                                            class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#BB080B] text-white hover:bg-[#990609] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                            title="Unduh semua {{ $jumlahDokumen }} lembar surat resmi"
                                        >
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            <span>Unduh ({{ $jumlahDokumen }})</span>
                                        </button>
                                    @else
                                        @if(! ($pt['is_draf'] ?? false))
                                            <a
                                                href="{{ $urlLihat }}"
                                                @if($bisaUnduh) target="_blank" @endif
                                                class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                                title="{{ $bisaUnduh ? 'Buka pratinjau dokumen PDF' : 'Buka detail pengajuan' }}"
                                            >
                                                <svg class="w-3.5 h-3.5 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                <span>Lihat</span>
                                            </a>
                                        @endif

                                        @if($bisaUnduh)
                                            <a
                                                href="{{ route('dokumen.unduh', $pt['dokumen_id']) }}"
                                                class="min-h-[40px] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-[#BB080B] text-white hover:bg-[#990609] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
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

                @foreach($pengajuanTerbaru as $pt)
                    @if(count($pt['dokumen_list'] ?? []) > 1)
                        <x-modal :nama="'dokumen-pengajuan-dosen-'.$pt['id']" :judul="'Dokumen Resmi — '.$pt['layanan']" ukuran="md">
                            <div class="space-y-3 text-xs">
                                @foreach($pt['dokumen_list'] as $dokItem)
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
                                    <a href="{{ route('dasbor.dosen.pengajuan.show', $pt['id']) }}" class="text-xs font-semibold text-milano hover:underline">
                                        Buka Detail Pengajuan
                                    </a>
                                    <x-tombol type="button" varian="sekunder" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-dokumen-pengajuan-dosen-{{ $pt['id'] }}'))">
                                        Tutup
                                    </x-tombol>
                                </div>
                            </div>
                        </x-modal>
                    @endif
                @endforeach
            @else
                <div class="p-6 rounded-2xl bg-[#F0EDE8]/45 border border-[#C9C5BE]/70 text-center space-y-2.5">
                    <p class="text-xs font-bold text-[#191919]">Belum Ada Pengajuan Layanan</p>
                    <p class="text-xs text-neutral-500 max-w-sm mx-auto">
                        Anda belum pernah mengajukan permohonan Surat Tugas Dosen atau persuratan lainnya.
                    </p>
                    <a
                        href="{{ route('dasbor.dosen.ajukan') }}"
                        class="min-h-[40px] inline-flex items-center px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors"
                    >
                        Ajukan Surat Tugas Dosen
                    </a>
                </div>
            @endif
        </section>

        <!-- Peminjaman Sarpras yang sedang dipinjam (Dosen sebagai pemohon) -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Peminjaman Sarpras & Fasilitas Laboratorium</h2>
                </div>
                <a
                    href="{{ route('dasbor.dosen.peminjaman-ruangan') }}"
                    class="min-h-[40px] px-3 py-1.5 rounded-xl text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    Ajukan / Lihat semua
                </a>
            </div>

            @if($peminjamanSedangDipinjamList->isEmpty())
                <div class="py-8 text-center space-y-3">
                    <p class="text-sm text-neutral-600">Belum ada ruangan atau inventaris yang sedang dipinjam.</p>
                    <a
                        href="{{ route('dasbor.dosen.peminjaman-ruangan') }}"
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
                                $urlDetail = route('dasbor.dosen.peminjaman-ruangan.show', $p->id);
                            } else {
                                $namaFasilitas = $p->details->map(fn ($d) => ($d->inventaris?->nama ?? 'Barang').' ×'.$d->jumlah_pinjam)->implode(', ');
                                $jadwal = $p->rencana_kembali
                                    ? 'Rencana kembali '.$p->rencana_kembali->timezone('Asia/Makassar')->format('d/m/Y')
                                    : 'Jadwal belum ditetapkan';
                                $urlDetail = route('dasbor.dosen.peminjaman-inventaris.show', $p->id);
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

        <!-- Panel Tugas Kepala Laboratorium (Milestone 4) -->
        @if($isKepalaLab && ($tampilanAktif === 'Semua Jabatan' || $tampilanAktif === 'Dosen' || str_starts_with(strtolower($tampilanAktif), 'kepala lab')))
            <div class="p-6 rounded-3xl bg-white border-2 border-[#BB080B]/30 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-[#BB080B] text-white">
                                Tugas Kepala Laboratorium
                            </span>
                        </div>
                        <h2 class="text-base font-bold text-[#191919]">Antrean Otorisasi Fasilitas & Inspeksi Alat Lab</h2>
                    </div>
                    <a 
                        href="{{ route('dasbor.dosen.laboratorium') }}" 
                        class="min-h-[44px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs flex items-center gap-2 shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <span>Buka Ruang Kerja Lab</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] flex items-center justify-between">
                        <div>
                            <span class="text-xs text-neutral-500 font-medium">Permohonan Menunggu Persetujuan</span>
                            <div class="flex items-baseline gap-2 mt-1">
                                <span class="text-2xl font-black text-[#191919] tabular-nums">{{ $tugasKalab['permohonan_menunggu'] }}</span>
                                <span class="text-xs text-neutral-600 font-semibold">Pengajuan Baru</span>
                            </div>
                        </div>
                        <span class="p-2.5 rounded-xl bg-white border border-[#C9C5BE] text-[#BB080B]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] flex items-center justify-between">
                        <div>
                            <span class="text-xs text-neutral-500 font-medium">Barang Menunggu Pengembalian & Inspeksi</span>
                            <div class="flex items-baseline gap-2 mt-1">
                                <span class="text-2xl font-black text-[#191919] tabular-nums">{{ $tugasKalab['pengembalian_menunggu'] }}</span>
                                <span class="text-xs text-neutral-600 font-semibold">Transaksi Fisik</span>
                            </div>
                        </div>
                        <span class="p-2.5 rounded-xl bg-white border border-[#C9C5BE] text-[#1E6B37]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Kartu Statistik Dosen: Pengajuan Saya, Tugas Jabatan, Dokumen -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach($statistikDosen as $stat)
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

        <!-- Chip Jumlah Tugas Per Jabatan (Tampil hanya jika memiliki jabatan/peran tambahan atau mode pratinjau) -->
        @if($punyaPeranTambahan)
            <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Distribusi Tugas Jabatan Struktural</h2>
                    </div>
                    <span class="text-xs text-neutral-500 font-mono">Pilihan Tampilan: <strong>{{ $tampilanAktif }}</strong></span>
                </div>

                <!-- Deretan Chip Jabatan Interaktif -->
                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    @foreach($data['chip_jabatan'] as $chip)
                        <form action="{{ route('pengalih-peran') }}" method="POST" class="m-0 inline-block">
                            @csrf
                            <input type="hidden" name="peran" value="dosen">
                            <input type="hidden" name="tampilan" value="{{ $chip['kode'] }}">
                            <button
                                type="submit"
                                class="min-h-[40px] px-3.5 py-1.5 rounded-xl border text-xs font-semibold flex items-center gap-2 transition-all shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $chip['warna'] }} {{ $tampilanAktif === $chip['kode'] ? 'ring-2 ring-[#BB080B] ring-offset-1 font-bold' : 'hover:opacity-90' }}"
                            >
                                <span>{{ $chip['jabatan'] }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-white text-[#191919] shadow-2xs tabular-nums">
                                    {{ $chip['jumlah'] }}
                                </span>
                            </button>
                        </form>
                    @endforeach

                    <!-- Tombol Reset ke Semua Jabatan -->
                    <form action="{{ route('pengalih-peran') }}" method="POST" class="m-0 inline-block">
                        @csrf
                        <input type="hidden" name="peran" value="dosen">
                        <input type="hidden" name="tampilan" value="{{ $tampilanReset }}">
                        <button
                            type="submit"
                            class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] hover:bg-[#E8E5DF] text-xs font-semibold text-neutral-700 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            Tampilkan Semua ({{ count($data['tugas_jabatan']) + count($form06Menunggu) }})
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <!-- Antrean Verifikasi Yudisium (Dosen PA) -->
        @if(count($form06Menunggu) > 0)
            <div class="p-6 rounded-3xl bg-white border-2 border-[#1B4D89]/30 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                    <div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#1B4D89] text-white">Yudisium</span>
                        <h2 class="text-base font-bold text-[#191919] mt-1">Verifikasi Kelayakan Yudisium (Dosen PA)</h2>
                    </div>
                    <a
                        href="{{ route('dasbor.dosen.tugas.yudisium', ['belum_selesai' => 1]) }}"
                        class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1B4D89] hover:bg-[#153D6D] text-white text-xs font-semibold transition-colors flex items-center gap-2 shrink-0"
                    >
                        <span>Buka Verifikasi Yudisium</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($form06Menunggu as $f06)
                        <div class="p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] flex items-center justify-between gap-3">
                            <div class="min-w-0 space-y-0.5">
                                <div class="text-[11px] font-mono font-bold text-[#1B4D89]">{{ $f06['nomor_tiket'] }}</div>
                                <div class="text-xs font-bold text-[#191919] truncate">{{ $f06['mahasiswa'] }} ({{ $f06['nim'] }})</div>
                                <div class="text-[11px] text-neutral-600 line-clamp-1">{{ $f06['judul_skripsi'] }}</div>
                            </div>
                            @if($f06['pengajuan_id'])
                                <a
                                    href="{{ route('dasbor.dosen.tugas.yudisium.verifikasi', $f06['pengajuan_id']) }}"
                                    class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold shrink-0 inline-flex items-center"
                                >
                                    Verifikasi
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Pemberitahuan Permintaan Konfirmasi Relasi Akademik (Terpisah dari Antrean Tugas Jabatan) -->
        @if($ringkasanBimbingan['menunggu_konfirmasi'] > 0)
            <div class="p-5 rounded-3xl bg-status-warning-bg border border-status-warning-border flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="space-y-1">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-status-warning text-white">
                        Konfirmasi Relasi
                    </span>
                    <h2 class="text-sm font-bold text-carbon">
                        Ada {{ $ringkasanBimbingan['menunggu_konfirmasi'] }} permintaan relasi bimbingan menunggu konfirmasi Anda
                    </h2>
                    <p class="text-xs text-carbon-body">
                        Tinjau dan setujui atau tolak permintaan relasi Dosen PA / Pembimbing langsung pada halaman Konfirmasi Relasi.
                    </p>
                </div>
                <a
                    href="{{ route('dasbor.dosen.konfirmasi-relasi') }}"
                    class="min-h-[44px] inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-status-warning text-white text-xs font-semibold hover:opacity-95 transition-opacity shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-milano"
                >
                    <span>Buka Konfirmasi Relasi</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </a>
            </div>
        @endif

        <!-- Tabel "Tugas Jabatan" Mengikuti Pilihan Pengalih Peran -->
        @if(count($data['tugas_jabatan']) > 0)
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Antrean Tugas Jabatan: {{ $tampilanAktif }}</h2>
                </div>
                <div class="text-xs text-neutral-500">
                    Menampilkan <span class="font-bold text-[#191919] tabular-nums">{{ count($data['tugas_jabatan']) }}</span> permohonan menunggu tindakan
                </div>
            </div>

            @if(count($data['tugas_jabatan']) > 0)
                <x-tabel>
                    <x-slot:header>
                        <tr>
                            <th class="px-4 py-3 text-left">Jabatan</th>
                            <th class="px-4 py-3 text-left">Mahasiswa</th>
                            <th class="px-4 py-3 text-left">Layanan Diajukan</th>
                            <th class="px-4 py-3 text-left">Tenggat Otorisasi</th>
                            <th class="px-4 py-3 text-right">Keputusan</th>
                        </tr>
                    </x-slot:header>

                    @foreach($data['tugas_jabatan'] as $tgs)
                        <tr>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-1 rounded-md text-[11px] font-bold bg-[#E8E5DF] text-[#191919] border border-[#C9C5BE]">
                                    {{ $tgs['jabatan'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-xs text-[#191919]">{{ $tgs['mahasiswa'] }}</p>
                                <p class="text-[11px] text-neutral-500 font-mono">{{ $tgs['nim'] }} &bull; {{ $tgs['prodi'] }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-xs text-[#191919] leading-snug">{{ $tgs['layanan'] }}</p>
                                <p class="text-[11px] text-neutral-600 mt-0.5 line-clamp-1 italic">{{ $tgs['catatan'] }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="text-xs tabular-nums {{ $tgs['prioritas'] === 'tinggi' ? 'text-[#BB080B] font-bold' : 'text-neutral-600' }}">
                                    {{ $tgs['tenggat'] }}
                                </div>
                                @if($tgs['prioritas'] === 'tinggi')
                                    <span class="inline-block px-1.5 py-0.2 rounded text-[10px] font-bold uppercase bg-[#FDE8E8] text-[#BB080B]">Segera</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Tombol Tolak (Modal Alasan Wajib) -->
                                    <button
                                        type="button"
                                        @click="bukaModalTolak({{ json_encode($tgs) }})"
                                        class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                        Tolak
                                    </button>

                                    <!-- Tombol Setujui -->
                                    <button
                                        type="button"
                                        @click="bukaModalSetujui({{ json_encode($tgs) }})"
                                        class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white text-xs font-semibold transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                    >
                                        Setujui
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-tabel>
            @else
                <x-kosong 
                    judul="Tidak Ada Tugas Menunggu" 
                    :deskripsi="'Seluruh tugas jabatan pada filter ' . $tampilanAktif . ' telah diselesaikan.'"
                />
            @endif
        </div>
        @endif

        <!-- Ringkasan Informasi Terkini Dosen (2 Kolom) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Kolom Kiri (7 Kolom): Dokumen Terbit Terbaru -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Dokumen Terbit Terbaru -->
                <section class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]">
                        <div>
                            <h2 class="text-base font-bold text-[#191919]">Dokumen Terbit Terbaru</h2>
                        </div>
                        <a
                            href="{{ route('dasbor.dosen.dokumen') }}"
                            class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-[#191919] text-xs font-semibold transition-colors shrink-0"
                        >
                            Arsip Dokumen
                        </a>
                    </div>

                    @if(count($dokumenTerbaru) > 0)
                        <div class="divide-y divide-[#C9C5BE]/50">
                            @foreach($dokumenTerbaru as $dok)
                                <div class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-mono text-xs font-bold text-[#1B4D89]">{{ $dok['nomor_surat'] }}</span>
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#F0EDE8] text-[#191919] border border-[#C9C5BE]/60">{{ $dok['kategori'] }}</span>
                                        </div>
                                        <p class="text-xs font-semibold text-[#191919] truncate">{{ $dok['judul'] }}</p>
                                        <p class="text-[11px] text-neutral-500 tabular-nums">Terbit {{ $dok['tanggal'] }}</p>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <a
                                            href="{{ route('dokumen.show', $dok['id']) }}"
                                            class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919]"
                                        >
                                            Detail
                                        </a>
                                        @if($dok['bisa_unduh'])
                                            <a
                                                href="{{ route('dokumen.lihat', $dok['id']) }}"
                                                target="_blank"
                                                class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#1B4D89] bg-white hover:bg-blue-50 text-xs font-semibold text-[#1B4D89]"
                                            >
                                                Buka
                                            </a>
                                            <a
                                                href="{{ route('dokumen.unduh', $dok['id']) }}"
                                                class="min-h-[36px] inline-flex items-center px-3 py-1.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold"
                                            >
                                                Unduh
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="p-5 rounded-2xl bg-[#F0EDE8]/45 border border-[#C9C5BE]/70 text-xs text-neutral-500 text-center">
                            Belum ada dokumen resmi terbit untuk akun Anda saat ini.
                        </div>
                    @endif
                </section>
            </div>

            <!-- Kolom Kanan (5 Kolom): Ringkasan Bimbingan & Pengumuman Fakultas -->
            <div class="lg:col-span-5 space-y-6">
                <!-- 3. Ringkasan Mahasiswa Bimbingan -->
                <section class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]">
                        <div>
                            <h2 class="text-base font-bold text-[#191919]">Ringkasan Mahasiswa Bimbingan</h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-extrabold bg-[#F0EDE8] text-[#191919] tabular-nums">
                            {{ $ringkasanBimbingan['total'] }} Aktif
                        </span>
                    </div>

                    <div class="grid {{ $ringkasanBimbingan['pembimbing_2'] > 0 ? 'grid-cols-3' : 'grid-cols-2' }} gap-2.5 text-center">
                        <div class="p-3 rounded-2xl bg-carrara/60 border border-slate-warm/60">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-carbon-muted">Dosen PA</span>
                            <span class="block text-xl font-extrabold text-status-info mt-0.5 tabular-nums">{{ $ringkasanBimbingan['pa'] }}</span>
                        </div>
                        <div class="p-3 rounded-2xl bg-carrara/60 border border-slate-warm/60">
                            <span class="block text-[10px] font-bold uppercase tracking-wider text-carbon-muted">Pembimbing TA</span>
                            <span class="block text-xl font-extrabold text-carbon mt-0.5 tabular-nums">{{ $ringkasanBimbingan['pembimbing_1'] }}</span>
                        </div>
                        @if($ringkasanBimbingan['pembimbing_2'] > 0)
                            <div class="p-3 rounded-2xl bg-carrara/60 border border-slate-warm/60">
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-carbon-muted">Pemb. 2 (Arsip)</span>
                                <span class="block text-xl font-extrabold text-carbon mt-0.5 tabular-nums">{{ $ringkasanBimbingan['pembimbing_2'] }}</span>
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <a
                            href="{{ route('dasbor.dosen.mahasiswa-bimbingan') }}"
                            class="flex-1 min-h-[40px] inline-flex items-center justify-center px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors"
                        >
                            Daftar Bimbingan
                        </a>
                        <a
                            href="{{ route('dasbor.dosen.konfirmasi-relasi') }}"
                            class="flex-1 min-h-[40px] inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl {{ $ringkasanBimbingan['menunggu_konfirmasi'] > 0 ? 'bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] font-bold' : 'border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-[#191919] font-semibold' }} text-xs transition-colors"
                        >
                            <span>Konfirmasi Relasi</span>
                            @if($ringkasanBimbingan['menunggu_konfirmasi'] > 0)
                                <span class="px-1.5 py-0.2 rounded-full text-[10px] font-extrabold bg-[#945B00] text-white tabular-nums">
                                    {{ $ringkasanBimbingan['menunggu_konfirmasi'] }}
                                </span>
                            @endif
                        </a>
                    </div>
                </section>

                <!-- 4. Pengumuman Resmi Fakultas Terbaru -->
                <section class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-[#C9C5BE]">
                        <div>
                            <h2 class="text-base font-bold text-[#191919]">Pengumuman Resmi Fakultas</h2>
                        </div>
                        <a
                            href="{{ route('dasbor.pengumuman.index') }}"
                            class="min-h-[38px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-[#191919] text-xs font-semibold transition-colors shrink-0"
                        >
                            Semua
                        </a>
                    </div>

                    @if(count($pengumumanTerbaru) > 0)
                        <div class="space-y-3">
                            @foreach($pengumumanTerbaru as $pg)
                                <a
                                    href="{{ route('dasbor.pengumuman.show', $pg['id']) }}"
                                    class="block p-3.5 rounded-2xl bg-[#F0EDE8]/45 border border-[#C9C5BE]/80 hover:border-[#BB080B]/50 hover:bg-[#F0EDE8]/80 transition-colors space-y-1"
                                >
                                    <div class="flex items-center justify-between gap-2">
                                        @if($pg['disematkan'])
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#FDE8E8] text-[#BB080B]">
                                                Disematkan
                                            </span>
                                        @else
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Pengumuman</span>
                                        @endif
                                        <span class="text-[10px] font-mono text-neutral-500 tabular-nums">{{ $pg['tanggal'] }}</span>
                                    </div>
                                    <h3 class="text-xs font-extrabold text-[#191919] leading-snug">{{ $pg['judul'] }}</h3>
                                    @if($pg['ringkasan'] !== '')
                                        <p class="text-[11px] text-neutral-600 line-clamp-2 leading-relaxed">{{ $pg['ringkasan'] }}</p>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="p-5 rounded-2xl bg-[#F0EDE8]/45 border border-[#C9C5BE]/70 text-xs text-neutral-500 text-center">
                            Belum ada pengumuman aktif untuk dosen saat ini.
                        </div>
                    @endif
                </section>
            </div>
        </div>

        <!-- Modal Alasan Tolak Wajib -->
        <x-modal nama="tolak-tugas" judul="Tolak Permohonan Mahasiswa" ukuran="md">
            <form 
                :action="tugasTerpilih && tugasTerpilih.id ? '{{ url('/relasi') }}/' + tugasTerpilih.id + '/tolak' : '#'" 
                method="POST" 
                @submit="
                    if (!tugasTerpilih || !tugasTerpilih.id) {
                        $event.preventDefault();
                        window.dispatchEvent(new CustomEvent('tutup-modal-tolak-tugas'));
                        window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Permohonan berhasil ditolak dengan alasan yang diteruskan ke mahasiswa.', tipe: 'bahaya' } }));
                    }
                " 
                class="space-y-4"
            >
                @csrf
                <div class="p-3 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1" x-show="tugasTerpilih">
                    <p class="font-bold" x-text="tugasTerpilih ? tugasTerpilih.layanan : ''"></p>
                    <p class="text-neutral-700 text-[11px]" x-text="tugasTerpilih ? 'Pemohon: ' + tugasTerpilih.mahasiswa + ' (' + tugasTerpilih.nim + ')' : ''"></p>
                </div>

                <div class="space-y-1.5">
                    <label for="alasan-penolakan-dosen" class="block text-xs font-semibold text-[#191919]">
                        Alasan Penolakan / Catatan Perbaikan <span class="text-[#BB080B]">* Wajib (Min. 5 Karakter)</span>
                    </label>
                    <textarea 
                        id="alasan-penolakan-dosen" 
                        name="alasan_penolakan" 
                        x-model="alasanTolak" 
                        required 
                        minlength="5"
                        maxlength="500"
                        rows="4" 
                        placeholder="Tuliskan secara jelas alasan penolakan atau butir berkas yang harus diperbaiki mahasiswa..."
                        class="w-full rounded-xl border border-[#C9C5BE] bg-white p-3 text-xs text-[#191919] placeholder-neutral-400 focus:border-[#BB080B] focus:ring-2 focus:ring-[#BB080B] focus:outline-none"
                    ></textarea>
                    <div class="flex items-center justify-between text-[11px]">
                        <span
                            :class="alasanTolak.trim().length > 0 && alasanTolak.trim().length < 5 ? 'text-[#BB080B] font-semibold' : (alasanTolak.trim().length >= 5 ? 'text-[#1E6B37] font-semibold' : 'text-neutral-500')"
                            x-text="alasanTolak.trim().length < 5 ? 'Minimal 5 karakter (tidak termasuk spasi).' : 'Alasan penolakan memenuhi panjang minimal.'"
                        ></span>
                        <span class="font-mono tabular-nums text-neutral-500" x-text="alasanTolak.trim().length + '/500 karakter'"></span>
                    </div>
                    <p class="text-[11px] text-neutral-500">Catatan ini akan dikirimkan kepada mahasiswa pemohon sebagai alasan penolakan.</p>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol 
                        type="button" 
                        varian="sekunder" 
                        ukuran="sm" 
                        onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tolak-tugas'))"
                    >
                        Batal
                    </x-tombol>
                    <x-tombol 
                        type="submit" 
                        varian="bahaya" 
                        ukuran="sm"
                        ::disabled="alasanTolak.trim().length < 5"
                    >
                        Konfirmasi Penolakan
                    </x-tombol>
                </div>
            </form>
        </x-modal>

        <!-- Modal Konfirmasi Setujui Tugas -->
        <x-modal nama="setujui-tugas" judul="Konfirmasi Persetujuan Jabatan" ukuran="md">
            <form 
                :action="tugasTerpilih && tugasTerpilih.id ? '{{ url('/relasi') }}/' + tugasTerpilih.id + '/konfirmasi' : '#'" 
                method="POST" 
                @submit="
                    if (!tugasTerpilih || !tugasTerpilih.id) {
                        $event.preventDefault();
                        window.dispatchEvent(new CustomEvent('tutup-modal-setujui-tugas'));
                        window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Pengesahan berhasil disetujui! Berkas diteruskan ke Tata Usaha Fakultas.', tipe: 'sukses' } }));
                    }
                " 
                class="space-y-4"
            >
                @csrf
                <div class="p-3.5 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] space-y-1" x-show="tugasTerpilih">
                    <p class="font-bold" x-text="tugasTerpilih ? tugasTerpilih.layanan : ''"></p>
                    <p class="text-neutral-700 text-[11px]" x-text="tugasTerpilih ? 'Mahasiswa: ' + tugasTerpilih.mahasiswa + ' (' + tugasTerpilih.nim + ')' : ''"></p>
                </div>

                <p class="text-xs text-neutral-600 leading-relaxed">
                    Dengan menyetujui, Anda menyatakan berkas akademik dan persyaratan yang diajukan telah diverifikasi dan memenuhi standar program studi.
                </p>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol 
                        type="button" 
                        varian="sekunder" 
                        ukuran="sm" 
                        onclick="window.dispatchEvent(new CustomEvent('tutup-modal-setujui-tugas'))"
                    >
                        Batal
                    </x-tombol>
                    <x-tombol 
                        type="submit" 
                        varian="utama" 
                        ukuran="sm"
                    >
                        Setujui Sekarang
                    </x-tombol>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
