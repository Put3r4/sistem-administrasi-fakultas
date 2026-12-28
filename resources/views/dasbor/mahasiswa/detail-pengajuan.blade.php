@php
    $isDosen = $isDosen ?? false;
    $rutePrefix = $rutePrefix ?? ($isDosen ? 'dasbor.dosen' : 'dasbor.mahasiswa');
    $ruteDaftar = $ruteDaftar ?? ($isDosen ? 'dasbor.dosen.pengajuan' : 'dasbor.mahasiswa.layanan-saya');
@endphp
<x-layouts.app>
    <x-slot:title>Pengajuan {{ $pengajuan->nomor_tiket ?? 'Draf' }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => $isDosen ? 'Pengajuan Saya' : 'Layanan Saya', 'url' => route($ruteDaftar)],
            ['label' => $pengajuan->nomor_tiket ?? 'Detail Draf']
        ]
    </x-slot:breadcrumbs>

    @php
        $snapshot = $pengajuan->snapshot_data ?? [];
        $isPemohonDosen = $isDosen || ($pengajuan->user?->profilDosen && ! $pengajuan->user?->profilMahasiswa);
        $pemohonData = $snapshot['pemohon'] ?? [
            'nama' => $pengajuan->user?->profilDosen
                ? ($pengajuan->user->name . ($pengajuan->user->profilDosen->gelar ? ', ' . $pengajuan->user->profilDosen->gelar : ''))
                : $pengajuan->user?->name,
            'nim' => $pengajuan->user?->profilMahasiswa?->nim,
            'nidn' => $pengajuan->user?->profilDosen?->nidn,
            'prodi' => $pengajuan->user?->profilMahasiswa?->prodi?->nama ?? $pengajuan->user?->profilDosen?->prodi?->nama,
            'semester' => $pengajuan->user?->profilMahasiswa?->semester_berjalan,
            'tahun_akademik' => app(\App\Services\NormalisasiService::class)->formatTahunAkademik(),
        ];
        $formData = $snapshot['data_form'] ?? [];
        $rincianForm = $rincianForm ?? $pengajuan->rincianFormUntukTampilan([
            'nama',
            'nim',
            'nidn',
            'prodi',
            'semester',
            'tahun_akademik',
            'anggota_kelompok',
            'kontak_simpan',
            'kontak_cetak',
            'whatsapp_simpan',
            'whatsapp_cetak',
        ]);
        $daftarDokumenSah = $pengajuan->relationLoaded('dokumenSahSemua')
            ? $pengajuan->dokumenSahSemua
            : $pengajuan->dokumenSahSemua()->with('berkas')->get();
        $dokumenSah = $daftarDokumenSah->first() ?? $pengajuan->dokumenSah;
        $isPerluRevisi = $pengajuan->status->value === 'Perlu Revisi';
        $isPerluPerbaikan = in_array($pengajuan->status->value, ['Perlu Revisi', 'Ditolak'], true);
        $bisaBatalkan = in_array($pengajuan->status->value, ['Draf', 'Diajukan', 'Perlu Revisi', 'Ditolak'], true);
        
        $linimasaData = $pengajuan->linimasa
            ->map(fn ($l) => $pengajuan->formatEntriLinimasa($l))
            ->toArray();
    @endphp

    <div class="space-y-6 max-w-5xl mx-auto">
        @php
            $isTurnitin = $pengajuan->adalahLayananTurnitin();
            $badgeHeaderMhs = $pengajuan->badgeStatusTampilan();
        @endphp
        <!-- Bilah Status Utama & Header Pengajuan -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-[#F0EDE8] text-[#191919]">
                        {{ $pengajuan->nomor_tiket ?? 'DRAF BELUM DIAJUKAN' }}
                    </span>
                    <x-badge
                        :status="$pengajuan->status->value"
                        :label="$badgeHeaderMhs['label']"
                        :varian="$badgeHeaderMhs['varian']"
                    />
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] mt-2">
                    {{ $layanan->nama }}
                </h1>
                <p class="text-xs text-neutral-500">
                    Diajukan pada: <strong class="text-[#191919]">{{ $pengajuan->created_at ? $pengajuan->created_at->setTimezone('Asia/Makassar')->format('d F Y, H:i').' WITA' : '-' }}</strong>
                    &bull; Pemohon: <span class="font-medium text-[#191919]">{{ $pemohonData['nama'] ?? $pengajuan->user?->name }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if($pengajuan->status->value === 'Draf')
                    <a 
                        href="{{ route($rutePrefix . '.ajukan.edit', ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]) }}" 
                        class="px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs"
                    >
                        Lanjutkan Pengisian
                    </a>
                @elseif($isPerluPerbaikan)
                    <a 
                        href="{{ route($rutePrefix . '.ajukan.edit', ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]) }}" 
                        class="px-4 py-2 rounded-xl bg-[#945B00] text-white text-xs font-semibold hover:bg-[#7a4b00] transition-all shadow-xs"
                    >
                        Perbaiki Data &amp; Berkas
                    </a>
                @endif

                @if($bisaBatalkan)
                    <form method="POST" action="{{ route($rutePrefix . '.pengajuan.batalkan', $pengajuan->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan pengajuan ini?');">
                        @csrf
                        <button 
                            type="submit" 
                            class="px-3.5 py-2 rounded-xl border border-red-300 text-red-600 text-xs font-semibold hover:bg-red-50 transition-colors"
                        >
                            Batalkan Pengajuan
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if($isTurnitin)
            <x-stepper-turnitin :pengajuan="$pengajuan" />
        @endif

        @if(($butuhTtdLuar ?? false) && $pengajuan->status->value !== 'Draf')
            @php
                $konfigTtd = is_array($konfigTtdLuar ?? null)
                    ? $konfigTtdLuar
                    : app(\App\Services\PersetujuanTtdLuarService::class)->konfigurasiAlur($pengajuan);
                $butuhPaKaprodi = (bool) ($konfigTtd['butuh_pa_kaprodi'] ?? false);
                $dokumenProvisionalAtauSah = $pengajuan->dokumenTerbitAktif ?? $dokumenSah;
                $dataTtd = is_array($dataTtdLuar ?? null) ? $dataTtdLuar : [];
                $statusPemohonQr = ($dataTtd['pemohon']['status'] ?? null) === 'disahkan';
                $statusPaQr = ($dataTtd['dosen_pa']['status'] ?? null) === 'disahkan';
                $statusKaprodiQr = ($dataTtd['kaprodi']['status'] ?? null) === 'disahkan';
                $statusDekanQr = $dokumenProvisionalAtauSah !== null;
                $scanInfo = is_array($dataTtd['scan_persetujuan'] ?? null) ? $dataTtd['scan_persetujuan'] : [];
                $catatanRevisiScan = trim((string) ($scanInfo['catatan_revisi_scan'] ?? ''));
                $sisaHariTtdLuar = $pengajuan->batas_ttd_luar_pada
                    ? max(0, (int) now()->startOfDay()->diffInDays($pengajuan->batas_ttd_luar_pada->copy()->startOfDay(), false))
                    : null;
            @endphp

            <x-stepper-ttd-luar :pengajuan="$pengajuan" />

            <!-- Panel Progres TTD Digital Internal & Langkah Kirim Persetujuan -->
            <div id="seksi-ttd-luar" class="bg-white p-5 sm:p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#E2DFD9] pb-3">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Alur Persetujuan Digital &amp; Pihak Terkait</h2>
                        <p class="text-xs text-[#66625C] mt-0.5">
                            {{ $konfigTtd['deskripsi_panel_mahasiswa'] }}
                        </p>
                    </div>
                    @if($dokumenProvisionalAtauSah?->kode_kontrol)
                        <span class="px-2.5 py-1 rounded-lg bg-[#F0EDE8] border border-[#C9C5BE] font-mono text-xs font-bold text-[#191919]">
                            Kode Kontrol: {{ $dokumenProvisionalAtauSah->kode_kontrol }}
                        </span>
                    @endif
                </div>

                <!-- Grid Pihak TTD Digital Internal -->
                <div class="grid grid-cols-1 sm:grid-cols-2 {{ $butuhPaKaprodi ? 'lg:grid-cols-4' : '' }} gap-3 text-xs">
                    <div class="p-3 rounded-xl border {{ $statusPemohonQr ? 'border-[#B6DFCA] bg-[#EAF5ED]/60' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} space-y-1">
                        <span class="text-[11px] font-semibold text-[#66625C] block">1. Pemohon</span>
                        <strong class="text-[#191919] block truncate">{{ $dataTtd['pemohon']['nama'] ?? ($pemohonData['nama'] ?? '-') }}</strong>
                        <span class="inline-block text-[11px] font-bold {{ $statusPemohonQr ? 'text-[#1E6B37]' : 'text-[#66625C]' }}">
                            {{ $statusPemohonQr ? 'QR Otomatis · Sah' : 'Menunggu' }}
                        </span>
                    </div>

                    @if($butuhPaKaprodi)
                        <div class="p-3 rounded-xl border {{ $statusPaQr ? 'border-[#B6DFCA] bg-[#EAF5ED]/60' : 'border-[#F7DCB0] bg-[#FEF7E8]/60' }} space-y-1">
                            <span class="text-[11px] font-semibold text-[#66625C] block">2. Dosen PA (Clearance #1)</span>
                            <strong class="text-[#191919] block truncate">{{ $dataTtd['dosen_pa']['nama'] ?? 'Menunggu Penetapan / a.n.' }}</strong>
                            <span class="inline-block text-[11px] font-bold {{ $statusPaQr ? 'text-[#1E6B37]' : 'text-[#945B00]' }}">
                                {{ $statusPaQr ? 'Paraf Digital Sah' : 'Menunggu Pengesahan PA' }}
                            </span>
                        </div>

                        <div class="p-3 rounded-xl border {{ $statusKaprodiQr ? 'border-[#B6DFCA] bg-[#EAF5ED]/60' : 'border-[#F7DCB0] bg-[#FEF7E8]/60' }} space-y-1">
                            <span class="text-[11px] font-semibold text-[#66625C] block">3. Ketua Program Studi</span>
                            <strong class="text-[#191919] block truncate">{{ $dataTtd['kaprodi']['nama'] ?? 'Menunggu Pengesahan' }}</strong>
                            <span class="inline-block text-[11px] font-bold {{ $statusKaprodiQr ? 'text-[#1E6B37]' : 'text-[#945B00]' }}">
                                {{ $statusKaprodiQr ? 'TTD Digital Sah' : 'Menunggu Pengesahan Kaprodi' }}
                            </span>
                        </div>
                    @endif

                    <div class="p-3 rounded-xl border {{ $statusDekanQr ? 'border-[#B6DFCA] bg-[#EAF5ED]/60' : 'border-[#BCD8FA] bg-[#EBF3FC]/60' }} space-y-1">
                        <span class="text-[11px] font-semibold text-[#66625C] block">{{ $butuhPaKaprodi ? '4. Dekan FRS' : '2. Dekan FRS' }}</span>
                        <strong class="text-[#191919] block truncate">{{ $dokumenProvisionalAtauSah?->penandatangan_snapshot['nama'] ?? 'Dekan Fakultas Rekayasa Sistem' }}</strong>
                        <span class="inline-block text-[11px] font-bold {{ $statusDekanQr ? 'text-[#1E6B37]' : 'text-[#1B4D89]' }}">
                            {{ $statusDekanQr ? 'TTD Digital Dekan Sah' : 'Menunggu Verifikasi Fakultas' }}
                        </span>
                    </div>
                </div>

                @if($pengajuan->status === \App\Enums\StatusPengajuan::MenungguTtdLuar && $dokumenProvisionalAtauSah)
                    <!-- Tahap 3B: Unduh PDF ber-TTD Dekan -> Minta TTD/Paraf Eksternal -> Unggah Scan -->
                    @if($catatanRevisiScan !== '')
                        <div class="p-4 rounded-xl bg-[#FEF7E8] border-2 border-[#F7DCB0] text-xs text-[#945B00] space-y-1" role="alert">
                            <p class="font-bold">Permintaan Unggah Ulang Scan dari Admin Fakultas</p>
                            <p class="text-[#191919] leading-relaxed">{{ $catatanRevisiScan }}</p>
                            <p class="text-[11px] text-[#66625C]">Nomor surat dan TTD Dekan Anda tetap berlaku — cukup unggah ulang hasil pindaian yang lebih jelas/lengkap.</p>
                        </div>
                    @endif

                    <div class="p-4 sm:p-5 rounded-2xl bg-[#FEF7E8]/60 border border-[#F7DCB0] space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-[#191919]">Langkah 3 · Unduh Dokumen Ber-TTD Dekan &amp; Kirim Hasil Scan</h3>
                                <p class="text-xs text-[#403E3B] mt-0.5">
                                    Nomor Surat: <strong class="font-mono text-[#191919]">{{ $dokumenProvisionalAtauSah->nomor_surat }}</strong>
                                </p>
                            </div>
                            @if($pengajuan->batas_ttd_luar_pada)
                                <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-white border border-[#F7DCB0] text-[#945B00] tabular-nums self-start sm:self-auto">
                                    Batas Unggah: {{ $pengajuan->batas_ttd_luar_pada->copy()->setTimezone('Asia/Makassar')->format('d/m/Y') }}
                                    @if($sisaHariTtdLuar !== null)
                                        ({{ $sisaHariTtdLuar }} hari lagi)
                                    @endif
                                </span>
                            @endif
                        </div>

                        <ol class="list-decimal list-inside text-xs text-[#403E3B] space-y-1.5 leading-relaxed">
                            <li>{{ $konfigTtd['panduan_langkah_1'] }}</li>
                            <li>{{ $konfigTtd['panduan_langkah_2'] }}</li>
                            <li>Pindai (scan) lembar yang sudah lengkap seluruh TTD/parafnya dengan jelas (format PDF/JPG/PNG, maks. {{ $syaratScanTtdLuar?->ukuran_maks_mb ?? 5 }} MB), lalu unggah pada formulir di bawah ini.</li>
                        </ol>

                        <div class="flex flex-wrap items-center gap-2.5">
                            @if($dokumenProvisionalAtauSah->punyaBerkasFisik())
                                <a
                                    href="{{ route('dokumen.unduh', $dokumenProvisionalAtauSah->id) }}"
                                    class="min-h-[44px] px-4 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#990609] inline-flex items-center gap-2 transition-colors shadow-xs"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                    <span>Unduh Formulir Ber-TTD Dekan (PDF)</span>
                                </a>
                                <a
                                    href="{{ route('dokumen.lihat', $dokumenProvisionalAtauSah->id) }}"
                                    target="_blank"
                                    class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#1B4D89] bg-white text-[#1B4D89] text-xs font-semibold hover:bg-[#EBF3FC] inline-flex items-center gap-1.5 transition-colors"
                                >
                                    <span>Lihat PDF</span>
                                </a>
                            @endif
                            <a
                                href="{{ route('verifikasi', $dokumenProvisionalAtauSah->token_qr) }}"
                                target="_blank"
                                class="min-h-[44px] px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] text-xs font-semibold hover:bg-[#F0EDE8] inline-flex items-center transition-colors"
                            >
                                Cek Status Verifikasi QR
                            </a>
                        </div>

                        <!-- Form Unggah & Kirim Scan Persetujuan -->
                        <form
                            method="POST"
                            action="{{ route($rutePrefix . '.pengajuan.kirim-persetujuan', $pengajuan->id) }}"
                            enctype="multipart/form-data"
                            class="pt-4 border-t border-[#F7DCB0] space-y-3"
                        >
                            @csrf
                            <div class="space-y-1.5">
                                <label for="berkas_scan_persetujuan" class="block text-xs font-bold text-[#191919]">
                                    {{ $syaratScanTtdLuar?->nama_persyaratan ?? 'Unggah Scan Formulir Berparaf Lengkap' }} <span class="text-[#BB080B]">*</span>
                                </label>
                                <input
                                    id="berkas_scan_persetujuan"
                                    type="file"
                                    name="berkas"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    required
                                    class="block w-full min-h-[44px] text-xs text-[#191919] file:mr-3 file:min-h-[40px] file:rounded-lg file:border-0 file:bg-[#191919] file:px-4 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-[#403E3B] rounded-xl border border-[#C9C5BE] bg-white px-2.5 py-1.5"
                                >
                                <p class="text-[11px] text-[#66625C]">
                                    Format: {{ $syaratScanTtdLuar?->format_diizinkan ?? 'PDF, JPG, PNG' }} &bull; Maks: {{ $syaratScanTtdLuar?->ukuran_maks_mb ?? 5 }} MB. Pastikan Kode Kontrol di footer serta seluruh TTD/paraf terbaca jelas.
                                </p>
                                @error('berkas')
                                    <p class="text-xs font-semibold text-[#BB080B]">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-3">
                                <button
                                    type="submit"
                                    class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] inline-flex items-center gap-2 transition-colors shadow-xs"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    <span>Kirim Persetujuan ke Fakultas</span>
                                </button>
                            </div>
                        </form>
                    </div>
                @elseif($pengajuan->status === \App\Enums\StatusPengajuan::MenungguKonfirmasiAkhir)
                    <div class="p-4 rounded-2xl bg-[#EBF3FC] border border-[#BCD8FA] text-xs space-y-3">
                        <div class="space-y-1">
                            <p class="font-bold text-[#1B4D89]">Langkah 4 · Menunggu Konfirmasi Akhir Admin Fakultas</p>
                            <p class="text-[#403E3B] leading-relaxed">
                                Hasil pindaian formulir berparaf lengkap Anda telah diterima dan masuk antrean pemeriksaan akhir. Setelah dikonfirmasi, status verifikasi QR dokumen akan otomatis berubah menjadi <strong>Sah &amp; Lengkap</strong>.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            @if($berkasScanTtdLuar ?? null)
                                <a
                                    href="{{ route('berkas.lihat', $berkasScanTtdLuar->id) }}"
                                    target="_blank"
                                    class="min-h-[40px] px-3.5 py-2 rounded-xl bg-[#1B4D89] text-white text-xs font-semibold hover:bg-[#153D6D] inline-flex items-center"
                                >
                                    Lihat Scan yang Dikirim
                                </a>
                            @endif
                            @if($dokumenProvisionalAtauSah && $dokumenProvisionalAtauSah->punyaBerkasFisik())
                                <a
                                    href="{{ route('dokumen.unduh', $dokumenProvisionalAtauSah->id) }}"
                                    class="min-h-[40px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-[#191919] text-xs font-semibold hover:bg-[#F0EDE8] inline-flex items-center"
                                >
                                    Unduh PDF Ber-TTD Dekan
                                </a>
                            @endif
                        </div>
                    </div>
                @elseif($pengajuan->status === \App\Enums\StatusPengajuan::Selesai)
                    <div class="p-4 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs space-y-2">
                        <p class="font-bold text-[#1E6B37]">Permohonan Selesai &amp; Terkonfirmasi Lengkap</p>
                        <p class="text-[#403E3B]">
                            Arsip scan berparaf telah diverifikasi oleh Fakultas pada
                            <strong class="text-[#191919] tabular-nums">
                                {{ ! empty($scanInfo['dikonfirmasi_pada']) ? \Carbon\Carbon::parse($scanInfo['dikonfirmasi_pada'])->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                            </strong>.
                            Kode QR pada formulir cetak kini berstatus <strong>Sah &amp; Lengkap</strong>.
                        </p>
                        @if($berkasScanTtdLuar ?? null)
                            <div class="pt-1">
                                <a
                                    href="{{ route('berkas.unduh', $berkasScanTtdLuar->id) }}"
                                    class="min-h-[40px] px-3.5 py-2 rounded-xl border border-[#1E6B37] bg-white text-[#1E6B37] text-xs font-semibold hover:bg-[#EAF5ED] inline-flex items-center"
                                >
                                    Unduh Arsip Scan Berparaf
                                </a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        @if($pengajuan->adalahLayananRemedial() && $pengajuan->status->value !== 'Draf')
            @php
                $pengesahanRemMhs = is_array($snapshot['pengesahan_remedial'] ?? null) ? $snapshot['pengesahan_remedial'] : [];
                $statusRemMhs = (string) ($pengesahanRemMhs['status'] ?? 'menunggu_kaprodi');
                $dokRemMhs = $pengajuan->dokumenFormulirRemedial;
                $labelRemMhs = match ($statusRemMhs) {
                    'disahkan' => ($pengesahanRemMhs['ttd_kaprodi_mode'] ?? '') === 'atas_nama'
                        ? 'Disahkan a.n. Ketua Program Studi'
                        : 'Disahkan Ketua Program Studi',
                    'dicabut' => 'Pengesahan Kaprodi Dicabut',
                    default => 'TTD Mahasiswa Terbit · Menunggu Pengesahan Kaprodi',
                };
                $kelasRemMhs = match ($statusRemMhs) {
                    'disahkan' => 'bg-status-success-bg text-status-success border-status-success-border',
                    'dicabut' => 'bg-status-danger-bg text-status-danger border-status-danger-border',
                    default => 'bg-status-info-bg text-status-info border-status-info-border',
                };
            @endphp
            <div class="bg-surface p-5 sm:p-6 rounded-2xl border border-slate-warm shadow-xs space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-subtle pb-3">
                    <div>
                        <h2 class="text-base font-bold text-carbon">Formulir Pendaftaran Remedial (Otomatis)</h2>
                        <p class="text-xs text-carbon-muted mt-0.5">
                            Formulir dibuat otomatis dari isian Anda lengkap dengan tanda tangan digital Mahasiswa dan pengesahan Ketua Program Studi.
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold border {{ $kelasRemMhs }}">
                        {{ $labelRemMhs }}
                    </span>
                </div>

                @if($statusRemMhs === 'dicabut')
                    <div class="p-3.5 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger space-y-1">
                        <p class="font-bold">Pengesahan TTD Kaprodi dicabut oleh {{ $pengesahanRemMhs['dicabut_oleh_nama'] ?? 'Kaprodi' }}</p>
                        <p class="text-carbon-body">Alasan: {{ $pengesahanRemMhs['alasan_pencabutan'] ?? '-' }}</p>
                    </div>
                @elseif($statusRemMhs === 'disahkan')
                    <div class="p-3.5 rounded-xl bg-status-success-bg/60 border border-status-success-border text-xs text-carbon-body">
                        Disahkan oleh <strong class="text-carbon">{{ $pengesahanRemMhs['ttd_kaprodi_nama'] ?? '-' }}</strong>
                        @if(! empty($pengesahanRemMhs['ttd_kaprodi_keterangan_an']))
                            ({{ $pengesahanRemMhs['ttd_kaprodi_keterangan_an'] }})
                        @endif
                        @if(! empty($pengesahanRemMhs['catatan_kaprodi']))
                            &mdash; Catatan: {{ $pengesahanRemMhs['catatan_kaprodi'] }}
                        @endif
                    </div>
                @endif

                @if($dokRemMhs && $dokRemMhs->punyaBerkasFisik())
                    <div class="flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('dokumen.lihat', $dokRemMhs->id) }}"
                            target="_blank"
                            class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl bg-status-info text-white text-xs font-semibold hover:bg-status-info/90 transition-colors"
                        >
                            Lihat Formulir Remedial (PDF)
                        </a>
                        <a
                            href="{{ route('dokumen.unduh', $dokRemMhs->id) }}"
                            class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl border border-slate-warm bg-surface text-carbon text-xs font-semibold hover:bg-carrara transition-colors"
                        >
                            Unduh PDF
                        </a>
                        @if(! empty($pengesahanRemMhs['token_qr_kaprodi']) || ! empty($pengesahanRemMhs['token_qr_mahasiswa']))
                            <a
                                href="{{ url('/verifikasi/'.($pengesahanRemMhs['token_qr_kaprodi'] ?? $pengesahanRemMhs['token_qr_mahasiswa'])) }}"
                                target="_blank"
                                class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl border border-status-success text-status-success text-xs font-semibold hover:bg-status-success-bg transition-colors"
                            >
                                Cek Verifikasi QR
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <!-- ================= BILAH PENOLAKAN / PERLU PERBAIKAN ================= -->
        @if($isPerluPerbaikan)
            @php
                $isStatusDitolak = $pengajuan->status->value === 'Ditolak';
            @endphp
            <div class="p-5 rounded-2xl {{ $isStatusDitolak ? 'bg-[#FDE8E8] border-2 border-[#F8B4B4] text-[#BB080B]' : 'bg-[#FEF7E8] border-2 border-[#F7DCB0] text-[#945B00]' }} shadow-sm space-y-3">
                <div class="flex items-center gap-2.5 font-bold text-sm">
                    @if($isStatusDitolak)
                        <svg class="w-5 h-5 text-[#BB080B] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        <span>Pengajuan Ditolak &mdash; Perlu Perbaikan</span>
                    @else
                        <svg class="w-5 h-5 text-[#945B00] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <span>Pengajuan Perlu Perbaikan (Revisi)</span>
                    @endif
                </div>
                <p class="text-xs text-neutral-800 leading-relaxed">
                    Permohonan pada tiket <strong class="font-mono text-[#191919]">{{ $pengajuan->nomor_tiket }}</strong> ditolak/dikembalikan oleh verifikator dan untuk sementara dikeluarkan dari daftar tungguan verifikasi (tiket tidak dihapus). Anda dapat memperbaiki data formulir &amp; berkas lewat tombol <strong>Perbaiki Data &amp; Berkas</strong>, atau unggah ulang berkas yang ditolak di bawah lalu klik <strong>Kirim Ulang Pengajuan Sekarang</strong> agar tiket masuk kembali ke daftar verifikasi Admin.
                </p>
                @if($pengajuan->alasan_penolakan)
                    <div class="bg-white/90 p-3 rounded-xl border {{ $isStatusDitolak ? 'border-[#F8B4B4]' : 'border-[#F7DCB0]' }} text-xs text-[#191919] font-medium">
                        Catatan Verifikator: &ldquo;{{ $pengajuan->alasan_penolakan }}&rdquo;
                    </div>
                @endif
                <div class="flex flex-wrap items-center gap-2.5 pt-1">
                    <a 
                        href="{{ route($rutePrefix . '.ajukan.edit', ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]) }}" 
                        class="px-4 py-2 rounded-xl border {{ $isStatusDitolak ? 'border-[#BB080B] text-[#BB080B] hover:bg-red-50' : 'border-[#945B00] text-[#945B00] hover:bg-amber-50' }} bg-white text-xs font-bold transition-colors"
                    >
                        Perbaiki Data &amp; Berkas
                    </a>
                    <form method="POST" action="{{ route($rutePrefix . '.pengajuan.kirim-revisi', $pengajuan->id) }}">
                        @csrf
                        <button 
                            type="submit" 
                            class="px-4 py-2 rounded-xl {{ $isStatusDitolak ? 'bg-[#BB080B] hover:bg-[#990609]' : 'bg-[#945B00] hover:bg-[#7a4b00]' }} text-white text-xs font-bold transition-colors shadow-xs"
                        >
                            Kirim Ulang Pengajuan Sekarang
                        </button>
                    </form>
                </div>
            </div>
        @endif

        @if(!empty($riwayatPenolakanRevisi ?? []))
            <div class="p-5 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-3 text-xs">
                <div class="flex items-center justify-between gap-2 border-b border-[#C9C5BE]/60 pb-2.5">
                    <div>
                        <h2 class="text-sm font-bold text-[#191919]">Riwayat Catatan Revisi & Penolakan</h2>
                        <p class="text-[11px] text-neutral-500">Seluruh catatan evaluasi dari revisi atau pengajuan ulang sebelumnya tetap tersimpan di sini.</p>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#F0EDE8] text-[#191919]">
                        {{ count($riwayatPenolakanRevisi) }} Catatan
                    </span>
                </div>
                <div class="space-y-2">
                    @foreach($riwayatPenolakanRevisi as $catatanItem)
                        <div class="p-3 rounded-xl {{ $catatanItem['tipe'] === 'ditolak' ? 'bg-[#FDE8E8]/60 border border-[#F8B4B4]' : 'bg-[#FEF7E8]/70 border border-[#F7DCB0]' }} space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                <span class="font-bold {{ $catatanItem['tipe'] === 'ditolak' ? 'text-[#BB080B]' : 'text-[#945B00]' }}">
                                    {{ $catatanItem['label'] }}
                                    @if($catatanItem['dari_pengajuan_sebelumnya'])
                                        <span class="font-mono">({{ $catatanItem['nomor_tiket'] }})</span>
                                    @endif
                                </span>
                                <span class="font-mono tabular-nums text-neutral-500">
                                    {{ $catatanItem['waktu'] }}
                                </span>
                            </div>
                            <p class="text-[#191919] font-medium leading-relaxed">{{ $catatanItem['alasan'] }}</p>
                            <p class="text-[10px] text-neutral-500">Oleh: {{ $catatanItem['aktor'] }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- ================= SEKSI 1: RINGKASAN FORMULIR & SNAPSHOT ================= -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-5">
            <div class="border-b border-[#C9C5BE]/60 pb-3 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Ringkasan Biodata & Formulir Permohonan</h2>
                    <p class="text-xs text-neutral-500">Data snapshot terbekukan saat pengajuan resmi diserahkan.</p>
                </div>
                <span class="text-[11px] font-mono text-neutral-400">Snapshot Status: Valid</span>
            </div>

            <!-- Biodata Pemohon -->
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4 text-xs">
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">{{ $isPemohonDosen ? 'Nama Dosen:' : 'Nama Mahasiswa:' }}</span>
                    <strong class="text-[#191919]">{{ $pemohonData['nama'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">{{ $isPemohonDosen ? 'NIDN:' : 'NIM:' }}</span>
                    <strong class="text-[#191919] font-mono">{{ $isPemohonDosen ? ($pemohonData['nidn'] ?? $formData['nidn'] ?? $pengajuan->user?->profilDosen?->nidn ?? '-') : ($pemohonData['nim'] ?? '-') }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">{{ $isPemohonDosen ? 'Program Studi / Homebase:' : 'Program Studi:' }}</span>
                    <strong class="text-[#191919]">{{ $pemohonData['prodi'] ?? $formData['prodi'] ?? $pengajuan->user?->profilDosen?->prodi?->nama ?? '-' }}</strong>
                </div>
                @if(! $isPemohonDosen)
                    <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                        <span class="text-neutral-500 block mb-0.5">Semester:</span>
                        <strong class="text-[#191919]">{{ $pemohonData['semester'] ?? '-' }}</strong>
                    </div>
                @else
                    <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                        <span class="text-neutral-500 block mb-0.5">Gelar Akademik:</span>
                        <strong class="text-[#191919]">{{ $pengajuan->user?->profilDosen?->gelar ?: '-' }}</strong>
                    </div>
                @endif
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Tahun Akademik:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['tahun_akademik'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Kontak WhatsApp:</span>
                    <strong class="text-[#191919] font-mono">{{ $pemohonData['kontak_cetak'] ?? $pemohonData['whatsapp_cetak'] ?? $formData['no_hp'] ?? $pengajuan->user?->profilDosen?->no_wa ?? '-' }}</strong>
                </div>
            </div>

            <!-- Isian Spesifik Layanan -->
            @if(!empty($rincianForm))
                <div class="space-y-3 pt-3 border-t border-[#C9C5BE]/60">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-500">Rincian Keperluan Permohonan</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        @foreach($rincianForm as $item)
                            <div class="p-3 rounded-xl bg-white border border-[#C9C5BE] {{ $item['lebar_penuh'] ? 'md:col-span-2' : '' }}">
                                <span class="text-neutral-500 block {{ $item['gunakan_capitalize'] ? 'capitalize' : '' }} text-[11px]">{{ $item['label'] }}:</span>
                                <span class="font-semibold text-[#191919] mt-0.5 block leading-relaxed">{{ $item['nilai'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Anggota Kelompok (Jika Ada) -->
            @if($pengajuan->anggotaKelompok->count() > 0)
                <div class="space-y-3 pt-3 border-t border-[#C9C5BE]/60">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-500">Daftar Anggota Kelompok ({{ $pengajuan->anggotaKelompok->count() }} Orang)</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 text-xs">
                        @foreach($pengajuan->anggotaKelompok as $ang)
                            <div class="p-3 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8]/30">
                                <div class="flex items-center justify-between">
                                    <strong class="text-[#191919]">{{ $ang->nama }}</strong>
                                    @if($ang->is_ketua)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-[#BB080B] text-white">Ketua</span>
                                    @endif
                                </div>
                                <span class="text-neutral-500 font-mono block mt-1">NIM: {{ $ang->nim }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <!-- ================= SEKSI 2: PERSYARATAN BERKAS & STATUS VERIFIKASI ================= -->
        @php
            $persyaratanPemohon = $layanan->persyaratan
                ->where('kelas_berkas', '!=', \App\Enums\KelasBerkas::Admin)
                ->filter(function ($syarat) use ($pengajuan) {
                    if ($syarat->is_active === false) {
                        return false;
                    }
                    if ($syarat->adalahPascaPersetujuan()) {
                        return in_array($pengajuan->status->value, ['Menunggu TTD Luar', 'Menunggu Konfirmasi Akhir', 'Selesai', 'Diterbitkan'], true);
                    }

                    return true;
                });
            $laporanTurnitinMhs = $laporanTurnitinAktif ?? null;
        @endphp
        @if($persyaratanPemohon->count() > 0)
            <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="border-b border-[#C9C5BE]/60 pb-3">
                    <h2 class="text-base font-bold text-[#191919]">Status Berkas Persyaratan</h2>
                    <p class="text-xs text-neutral-500">Hasil verifikasi kelengkapan berkas yang diajukan pemohon oleh Admin FRS.</p>
                </div>

                <div class="space-y-3">
                    @foreach($persyaratanPemohon as $syarat)
                        @php
                            $statusItem = $statusPersyaratan[$syarat->id] ?? null;
                            $berkasItem = $berkasAktif[$syarat->id] ?? null;
                            $statusBadge = $statusItem?->status?->value ?? 'Menunggu';
                            $badgeStatus = $statusBadge === 'Ditolak' ? 'perlu_revisi' : $statusBadge;
                        @endphp
                        <div class="p-4 rounded-xl border border-slate-warm bg-surface flex flex-col md:flex-row md:items-start justify-between gap-3">
                            <div class="space-y-2 flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <strong class="text-xs text-carbon">{{ $syarat->nama_persyaratan }}</strong>
                                    <x-badge :status="$badgeStatus" ukuran="sm" />
                                </div>
                                <p class="text-[11px] text-carbon-muted">
                                    Format: {{ $syarat->format_diizinkan }} &bull; Maks: {{ $syarat->ukuran_maks_mb }} MB
                                </p>
                                @if($berkasItem)
                                    <div class="space-y-2 rounded-md border border-slate-subtle bg-carrara/50 p-3 text-xs text-carbon-muted">
                                        <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                                            <span class="font-medium text-carbon break-all">{{ $berkasItem->nama_asli }}</span>
                                            <span class="font-mono text-carbon-muted tabular-nums">({{ $berkasItem->ukuranTerformat() }})</span>
                                        </div>
                                        <x-aksi-berkas
                                            :lihat-url="route('berkas.lihat', $berkasItem->id)"
                                            :unduh-url="route('berkas.unduh', $berkasItem->id)"
                                            label-lihat="Lihat Berkas"
                                        />
                                    </div>
                                @else
                                    <span class="block text-xs text-carbon-muted italic">Belum ada berkas terunggah.</span>
                                @endif

                                @if($statusItem && $statusItem->catatan_revisi)
                                    <div class="mt-2 rounded-md border border-status-warning-border bg-status-warning-bg p-3 text-xs text-status-warning">
                                        <strong>Catatan Revisi:</strong> {{ $statusItem->catatan_revisi }}
                                    </div>
                                @endif
                            </div>

                            @php
                                $tahapYudisiumMhs = $pengajuan->yudisium?->tahap instanceof \BackedEnum
                                    ? $pengajuan->yudisium->tahap->value
                                    : (string) ($pengajuan->yudisium?->tahap ?? '');
                                $slotTerkunciMhs = $syarat->kelas_berkas === \App\Enums\KelasBerkas::Admin
                                    || $syarat->kode_slot === \App\Services\YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN
                                    || (
                                        $syarat->kode_slot === \App\Services\YudisiumService::KODE_SLOT_TRANSKRIP_PA
                                        && $pengajuan->yudisium
                                        && (
                                            $pengajuan->yudisium->status_pa === 'Disetujui'
                                            || $pengajuan->yudisium->status_kaprodi === 'Disetujui'
                                            || $tahapYudisiumMhs === 'SiapDiajukan'
                                        )
                                    );
                                $bolehGantiSaatDiajukan = $pengajuan->status->value === 'Diajukan'
                                    && ! $dokumenSah
                                    && ! in_array($tahapYudisiumMhs, ['VerifikasiPa', 'MenungguKaprodi'], true)
                                    && ! $slotTerkunciMhs;
                                $acceptFormatMhs = collect(explode(',', (string) $syarat->format_diizinkan))
                                    ->map(fn (string $ext): string => '.'.ltrim(strtolower(trim($ext)), '.'))
                                    ->filter(fn (string $ext): bool => $ext !== '.')
                                    ->implode(',');
                            @endphp
                            @if($isPerluPerbaikan && $statusBadge === 'Ditolak' && ! $slotTerkunciMhs)
                                <div class="shrink-0">
                                    <form method="POST" action="{{ route('berkas.unggah', ['persyaratan' => $syarat->id, 'pengajuan' => $pengajuan->id]) }}" enctype="multipart/form-data">
                                        @csrf
                                        <label class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-status-warning px-3.5 py-2 text-xs font-semibold text-surface cursor-pointer hover:bg-status-warning/90 transition-colors">
                                            Unggah Ulang
                                            <input type="file" name="berkas" @if($acceptFormatMhs !== '') accept="{{ $acceptFormatMhs }}" @endif class="hidden" onchange="this.form.submit()">
                                        </label>
                                    </form>
                                </div>
                            @elseif($bolehGantiSaatDiajukan)
                                <div class="shrink-0">
                                    <form method="POST" action="{{ route('berkas.unggah', ['persyaratan' => $syarat->id, 'pengajuan' => $pengajuan->id]) }}" enctype="multipart/form-data">
                                        @csrf
                                        <label class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-status-info bg-surface px-3.5 py-2 text-xs font-semibold text-status-info cursor-pointer hover:bg-status-info-bg transition-colors">
                                            Ganti Berkas
                                            <input type="file" name="berkas" @if($acceptFormatMhs !== '') accept="{{ $acceptFormatMhs }}" @endif class="hidden" onchange="this.form.submit()">
                                        </label>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @php
            $dokKwitansiLayananMhs = $pengajuan->relationLoaded('dokumenKwitansi')
                ? $pengajuan->dokumenKwitansi
                : $pengajuan->dokumenKwitansi()->first();
        @endphp
        @if($dokKwitansiLayananMhs && $dokKwitansiLayananMhs->isSah())
            <div class="bg-surface p-5 sm:p-6 rounded-2xl border border-status-success-border shadow-xs space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-subtle pb-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-base font-bold text-carbon">Kwitansi Pembayaran Resmi</h2>
                        <x-badge status="sukses" label="Lunas & Ber-QR" ukuran="sm" />
                    </div>
                    <span class="text-xs font-mono font-bold text-status-success">{{ $dokKwitansiLayananMhs->nomor_surat }}</span>
                </div>
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 text-xs">
                    <div class="space-y-1 text-carbon-body">
                        <p class="font-semibold text-carbon">{{ $dokKwitansiLayananMhs->labelJenisDokumen() }}</p>
                        @if(($pengajuan->nominal_pembayaran ?? 0) > 0)
                            <p>Nominal Terverifikasi: <strong class="text-carbon tabular-nums">Rp {{ number_format((int) $pengajuan->nominal_pembayaran, 0, ',', '.') }}</strong></p>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a
                            href="{{ route('verifikasi', $dokKwitansiLayananMhs->token_qr) }}"
                            target="_blank"
                            class="min-h-[40px] px-3.5 py-2 rounded-xl border border-slate-warm text-xs font-semibold text-carbon hover:bg-carrara inline-flex items-center"
                        >
                            Cek QR Kwitansi
                        </a>
                        @if($dokKwitansiLayananMhs->punyaBerkasFisik())
                            <a
                                href="{{ route('dokumen.lihat', $dokKwitansiLayananMhs->id) }}"
                                target="_blank"
                                class="min-h-[40px] px-3.5 py-2 rounded-xl border border-status-info text-status-info text-xs font-semibold hover:bg-status-info-bg inline-flex items-center"
                            >
                                Lihat Kwitansi
                            </a>
                            <a
                                href="{{ route('dokumen.unduh', $dokKwitansiLayananMhs->id) }}"
                                class="min-h-[40px] px-4 py-2 rounded-xl bg-status-success text-surface text-xs font-bold hover:opacity-90 inline-flex items-center"
                            >
                                Unduh Kwitansi (PDF)
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <!-- ================= SEKSI 3: DOKUMEN RESMI TERBIT (JIKA ADA) ================= -->
        @if($daftarDokumenSah->isNotEmpty())
            <div class="bg-white p-6 rounded-2xl border-2 border-[#1E6B37] shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#C9C5BE]/60 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-[#1E6B37]"></span>
                        <h2 class="text-base font-bold text-[#191919]">
                            {{ $daftarDokumenSah->count() > 1 ? 'Dokumen Resmi Terbit ('.$daftarDokumenSah->count().' Dokumen)' : 'Dokumen Resmi Terbit' }}
                        </h2>
                        <x-badge status="sukses" label="Sah & Ber-QR" ukuran="sm" />
                    </div>
                    @if($daftarDokumenSah->count() === 1)
                        <span class="text-xs font-mono font-bold text-[#1E6B37]">{{ $daftarDokumenSah->first()->nomor_surat }}</span>
                    @endif
                </div>

                <div class="divide-y divide-[#C9C5BE]/50">
                    @foreach($daftarDokumenSah as $dok)
                        <div class="{{ !$loop->first ? 'pt-4' : '' }} {{ !$loop->last ? 'pb-4' : '' }} flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="text-xs space-y-1 text-neutral-600">
                                <p class="font-bold text-[#191919] text-sm">{{ $dok->labelJenisDokumen() }}</p>
                                <p class="font-mono font-semibold text-[#1E6B37]">Nomor: {{ $dok->nomor_surat }}</p>
                                <p>Dokumen surat resmi telah ditandatangani secara digital oleh Dekan/Pejabat berwenang.</p>
                                <p class="text-neutral-500">Token Verifikasi Publik: <span class="font-mono text-[#191919]">{{ substr($dok->token_qr, 0, 8) }}...{{ substr($dok->token_qr, -8) }}</span></p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                <a
                                    href="{{ route('verifikasi', $dok->token_qr) }}"
                                    target="_blank"
                                    class="min-h-[40px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-[#191919] hover:bg-[#F0EDE8] inline-flex items-center"
                                >
                                    Cek Keabsahan Publik
                                </a>
                                @if($dok->punyaBerkasFisik())
                                    <a
                                        href="{{ route('dokumen.lihat', $dok->id) }}"
                                        target="_blank"
                                        class="min-h-[40px] px-3.5 py-2 rounded-xl border border-[#1B4D89] text-[#1B4D89] text-xs font-semibold hover:bg-blue-50 inline-flex items-center gap-1.5"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        <span>Lihat PDF</span>
                                    </a>
                                    <a
                                        href="{{ route('dokumen.unduh', $dok->id) }}"
                                        class="min-h-[40px] px-4 py-2 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] inline-flex items-center gap-1.5 shadow-xs"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                        <span>Unduh Dokumen Resmi</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($pengajuan->sudahSelesaiTurnitin() && (!empty($pengajuan->snapshot_data['hasil_turnitin']) || $laporanTurnitinMhs !== null))
            @php
                $hasilTurnitin = $pengajuan->snapshot_data['hasil_turnitin'] ?? null;
                $isLolos = $hasilTurnitin !== null ? (($hasilTurnitin['status_kelolosan'] ?? 'LOLOS') === 'LOLOS') : true;
                $warnaBatasTurnitin = $hasilTurnitin === null
                    ? 'border-[#1B4D89]'
                    : ($isLolos ? 'border-[#1E6B37]' : 'border-[#BB080B]');
                $warnaTitikTurnitin = $hasilTurnitin === null
                    ? 'bg-[#1B4D89]'
                    : ($isLolos ? 'bg-[#1E6B37]' : 'bg-[#BB080B]');
            @endphp
            <div id="seksi-hasil-turnitin" class="bg-white p-6 rounded-2xl border-2 {{ $warnaBatasTurnitin }} shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#C9C5BE]/60 pb-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="w-3 h-3 rounded-full {{ $warnaTitikTurnitin }}"></span>
                        <h2 class="text-base font-bold text-[#191919]">Hasil Uji Kemiripan (Turnitin)</h2>
                        @if($hasilTurnitin)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $isLolos ? 'bg-[#EBF7EE] text-[#1E7E34] border border-[#28A745]' : 'bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]' }}">
                                {{ $hasilTurnitin['status_kelolosan'] }} ({{ \App\Models\Pengajuan::bulatkanPersentaseTurnitin($hasilTurnitin['persentase_similaritas'] ?? null) ?? 0 }}%)
                            </span>
                        @endif
                    </div>
                    @if($hasilTurnitin)
                        <span class="text-xs text-neutral-500">{{ $hasilTurnitin['tanggal_pemeriksaan'] ?? '-' }}</span>
                    @endif
                </div>

                @if($hasilTurnitin)
                    <div class="p-4 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                        <div>
                            <span class="text-neutral-500 block text-[11px]">Indeks Kesamaan:</span>
                            <span class="text-base font-bold text-[#191919]">{{ \App\Models\Pengajuan::bulatkanPersentaseTurnitin($hasilTurnitin['persentase_similaritas'] ?? null) ?? 0 }}%</span>
                        </div>
                        <div>
                            <span class="text-neutral-500 block text-[11px]">Kategori:</span>
                            <span class="font-bold text-[#191919]">{{ $hasilTurnitin['kategori'] ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-neutral-500 block text-[11px]">Status Ambang Kelayakan:</span>
                            <span class="font-bold {{ $isLolos ? 'text-[#1E7E34]' : 'text-[#BB080B]' }}">
                                {{ $isLolos ? 'Memenuhi Syarat Sidang' : 'Belum Memenuhi Syarat' }}
                            </span>
                        </div>
                        <div class="col-span-1 md:col-span-3 text-neutral-700 pt-1">
                            <strong>Rekomendasi:</strong> {{ $hasilTurnitin['keterangan_anjuran'] ?? '-' }}
                        </div>
                        @if(!empty($hasilTurnitin['catatan']))
                            <div class="col-span-1 md:col-span-3 text-neutral-600">
                                <strong>Catatan Tambahan:</strong> {{ $hasilTurnitin['catatan'] }}
                            </div>
                        @endif
                    </div>
                @endif

                @if($laporanTurnitinMhs)
                    <x-laporan-turnitin :laporan-aktif="$laporanTurnitinMhs" />
                @endif

                @if($hasilTurnitin && ! $isLolos)
                    <div class="p-4 rounded-xl bg-[#FDE8E8]/70 border border-[#F8B4B4] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div class="text-xs text-[#BB080B] space-y-0.5">
                            <p class="font-bold">Naskah Belum Memenuhi Syarat Kelolosan (Indeks Kemiripan &gt; Batas Maksimal)</p>
                            <p class="text-neutral-600">Silakan lakukan revisi naskah bersama dosen pembimbing, lalu ajukan pemeriksaan ulang.</p>
                        </div>
                        <form method="POST" action="{{ route($rutePrefix . '.pengajuan.ajukan-ulang', $pengajuan->id) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#990609] shrink-0">
                                Ajukan Ulang Naskah Revisi
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @endif

        <!-- ================= SEKSI 4: LINIMASA RIWAYAT PENGAJUAN ================= -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-5">
            <div class="border-b border-[#C9C5BE]/60 pb-3">
                <h2 class="text-base font-bold text-[#191919]">Linimasa Aktivitas Pengajuan</h2>
                <p class="text-xs text-neutral-500">Jejak audit dan riwayat perkembangan proses pengajuan (Waktu WITA).</p>
            </div>

            <x-linimasa :items="$linimasaData" />
        </div>
    </div>
</x-layouts.app>
