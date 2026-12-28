<x-layouts.app>
    <x-slot:title>Tinjau Pengajuan {{ $pengajuan->nomor_tiket ?? '' }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tugas Jabatan', 'url' => route('dasbor.dosen.tugas-jabatan')],
            ['label' => $pengajuan->nomor_tiket ?? 'Detail Pengajuan']
        ]
    </x-slot:breadcrumbs>

    @php
        $snapshot = $pengajuan->snapshot_data ?? [];
        $pemohonData = $snapshot['pemohon'] ?? [
            'nama' => $pengajuan->user?->name,
            'nim' => $pengajuan->user?->profilMahasiswa?->nim,
            'prodi' => $pengajuan->user?->profilMahasiswa?->prodi?->nama,
            'semester' => $pengajuan->user?->profilMahasiswa?->semester_berjalan,
        ];
        $formData = $snapshot['data_form'] ?? [];
        $rincianForm = $rincianForm ?? $pengajuan->rincianFormUntukTampilan(['kontak_simpan', 'whatsapp_simpan']);
        $linimasaData = $pengajuan->linimasa
            ->map(fn ($l) => $pengajuan->formatEntriLinimasa($l))
            ->toArray();
    @endphp

    <div class="space-y-6 max-w-5xl mx-auto">
        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Terjadi kesalahan:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Header -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-[#F0EDE8] text-[#191919]">
                        {{ $pengajuan->nomor_tiket ?? 'TANPA TIKET' }}
                    </span>
                    <x-badge :status="$pengajuan->status->value" />
                </div>
                <h1 class="text-xl font-extrabold text-[#191919] mt-2">{{ $layanan->nama }}</h1>
                <p class="text-xs text-neutral-500">
                    Pemohon: <strong class="text-[#191919]">{{ $pemohonData['nama'] ?? '-' }}</strong>
                    ({{ $pemohonData['nim'] ?? '-' }} &bull; {{ $pemohonData['prodi'] ?? '-' }})
                </p>
            </div>
            <a
                href="{{ route('dasbor.dosen.tugas-jabatan') }}"
                class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] shrink-0"
            >
                &larr; Kembali ke Tugas Jabatan
            </a>
        </div>

        <!-- Panel Verifikasi Yudisium (Khusus Dosen PA) -->
        @if(($bisaVerifikasiYudisium ?? false) && $pengajuan->yudisium)
            @php
                $yud = $pengajuan->yudisium;
            @endphp
            <div class="bg-white p-6 rounded-2xl border-2 border-[#BB080B]/40 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[#C9C5BE] pb-3">
                    <div>
                        <h2 class="text-base font-extrabold text-[#191919]">Verifikasi Yudisium (Dosen PA)</h2>
                        <p class="text-xs text-neutral-500">Isi checklist Surat Persetujuan Yudisium agar mahasiswa dapat mencetak dokumen untuk TTD basah.</p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-bold {{ $yud->status_pa === 'Disetujui' ? 'bg-[#EAF5EA] text-[#1E6B37]' : ($yud->status_pa === 'Ditolak' ? 'bg-[#FDE8E8] text-[#BB080B]' : 'bg-[#FEF7E8] text-[#945B00]') }}">
                        Status PA: {{ $yud->status_pa }}
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-xs text-neutral-600">
                        Checklist lengkap tersedia di halaman Verifikasi Yudisium (IPK/SKS riil, kurikulum, dan keputusan PA).
                    </p>
                    <a
                        href="{{ route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan) }}"
                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold transition-colors inline-flex items-center justify-center"
                    >
                        Buka Checklist PA
                    </a>
                </div>
            </div>
        @endif

        <!-- Panel Pengesahan Digital Pindah Universitas / Alur TTD Luar (Dosen PA & Kaprodi) -->
        @if(($butuhTtdLuar ?? false) && (($bisaSahkanPaTtdLuar ?? false) || ($bisaSahkanKaprodiTtdLuar ?? false)))
            @php
                $dataTtdDosen = is_array($dataTtdLuar ?? null) ? $dataTtdLuar : [];
                $paTtdDosen = is_array($dataTtdDosen['dosen_pa'] ?? null) ? $dataTtdDosen['dosen_pa'] : [];
                $kaprodiTtdDosen = is_array($dataTtdDosen['kaprodi'] ?? null) ? $dataTtdDosen['kaprodi'] : [];
                $paSudahSah = ($paTtdDosen['status'] ?? null) === 'disahkan';
                $kaprodiSudahSah = ($kaprodiTtdDosen['status'] ?? null) === 'disahkan';
            @endphp
            <div id="seksi-ttd-luar-dosen" class="bg-white p-6 rounded-2xl border-2 border-[#BB080B]/30 shadow-xs space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[#E2DFD9] pb-3">
                    <div>
                        <h2 class="text-base font-bold text-[#191919]">Pengesahan Digital Permohonan Pindah Universitas</h2>
                        <p class="text-xs text-[#66625C] mt-0.5">
                            Paraf Dosen PA dan TTD Ketua Program Studi diterbitkan dalam bentuk QR Code digital pada lembar formulir sebelum pengesahan Dekan dan clearance pihak eksternal.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    <!-- Kartu Dosen PA -->
                    <div class="p-4 rounded-xl border {{ $paSudahSah ? 'border-[#B6DFCA] bg-[#EAF5ED]/50' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-[#191919]">Clearance #1 · Dosen Pembimbing Akademik</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $paSudahSah ? 'bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]' : 'bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]' }}">
                                {{ $paSudahSah ? 'Paraf Digital Sah' : 'Menunggu PA' }}
                            </span>
                        </div>
                        @if($paSudahSah)
                            <p class="text-[#403E3B]">
                                Disahkan oleh <strong class="text-[#191919]">{{ $paTtdDosen['nama'] ?? '-' }}</strong>
                                @if(! empty($paTtdDosen['keterangan_an']))
                                    ({{ $paTtdDosen['keterangan_an'] }})
                                @endif
                            </p>
                        @elseif($bisaSahkanPaTtdLuar ?? false)
                            <form method="POST" action="{{ route('dasbor.dosen.tugas.ttd-luar.sahkan-pa', $pengajuan->id) }}" class="space-y-2.5">
                                @csrf
                                <input
                                    type="text"
                                    name="catatan"
                                    placeholder="Catatan paraf PA (opsional)..."
                                    class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                                >
                                <button
                                    type="submit"
                                    class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] transition-colors"
                                >
                                    Sahkan Paraf Digital Dosen PA
                                </button>
                            </form>
                        @else
                            <p class="text-[#66625C]">Menunggu pengesahan Dosen Pembimbing Akademik terkait.</p>
                        @endif
                    </div>

                    <!-- Kartu Kaprodi -->
                    <div class="p-4 rounded-xl border {{ $kaprodiSudahSah ? 'border-[#B6DFCA] bg-[#EAF5ED]/50' : 'border-[#C9C5BE] bg-[#F0EDE8]/40' }} space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-[#191919]">Mengetahui · Ketua Program Studi</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $kaprodiSudahSah ? 'bg-[#EAF5ED] text-[#1E6B37] border border-[#B6DFCA]' : 'bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]' }}">
                                {{ $kaprodiSudahSah ? 'TTD Digital Sah' : 'Menunggu Kaprodi' }}
                            </span>
                        </div>
                        @if($kaprodiSudahSah)
                            <p class="text-[#403E3B]">
                                Disahkan oleh <strong class="text-[#191919]">{{ $kaprodiTtdDosen['nama'] ?? '-' }}</strong>
                                @if(! empty($kaprodiTtdDosen['keterangan_an']))
                                    ({{ $kaprodiTtdDosen['keterangan_an'] }})
                                @endif
                            </p>
                        @elseif($bisaSahkanKaprodiTtdLuar ?? false)
                            <form method="POST" action="{{ route('dasbor.dosen.tugas.ttd-luar.sahkan-kaprodi', $pengajuan->id) }}" class="space-y-2.5">
                                @csrf
                                <input
                                    type="text"
                                    name="catatan"
                                    placeholder="Catatan pengesahan Kaprodi (opsional)..."
                                    class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                                >
                                <button
                                    type="submit"
                                    class="min-h-[44px] px-4 py-2 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] transition-colors"
                                >
                                    Sahkan TTD Digital Kaprodi
                                </button>
                            </form>
                        @else
                            <p class="text-[#66625C]">Menunggu pengesahan Ketua Program Studi terkait.</p>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <!-- Panel Pengesahan Formulir Pendaftaran Remedial (Kaprodi) -->
        @if(($isRemedial ?? false) && (($bisaSahkanRemedial ?? false) || ($bisaCabutRemedial ?? false)))
            @php
                $pengesahanRem = is_array($snapshot['pengesahan_remedial'] ?? null) ? $snapshot['pengesahan_remedial'] : [];
                $statusRem = (string) ($pengesahanRem['status'] ?? 'menunggu_kaprodi');
                $dokRem = $pengajuan->dokumenFormulirRemedial;
                $labelStatusRem = match ($statusRem) {
                    'disahkan' => ($pengesahanRem['ttd_kaprodi_mode'] ?? '') === 'atas_nama'
                        ? 'Disahkan a.n. Ketua Program Studi'
                        : 'Disahkan Ketua Program Studi',
                    'dicabut' => 'Pengesahan Kaprodi Dicabut',
                    default => 'Menunggu Pengesahan Kaprodi',
                };
                $kelasStatusRem = match ($statusRem) {
                    'disahkan' => 'bg-status-success-bg text-status-success border-status-success-border',
                    'dicabut' => 'bg-status-danger-bg text-status-danger border-status-danger-border',
                    default => 'bg-status-warning-bg text-status-warning border-status-warning-border',
                };
            @endphp
            <div id="seksi-remedial" class="bg-surface p-6 rounded-2xl border-2 border-slate-warm shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-subtle pb-3">
                    <div>
                        <h2 class="text-base font-bold text-carbon">Pengesahan Formulir Pendaftaran Remedial</h2>
                        <p class="text-xs text-carbon-muted mt-0.5">
                            Tanda tangan digital Ketua Program Studi untuk formulir pendaftaran remedial mahasiswa. Anda berhak mengesahkan secara langsung maupun mencabut pengesahan yang diterbitkan atas nama Kaprodi.
                        </p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold border {{ $kelasStatusRem }}">
                        {{ $labelStatusRem }}
                    </span>
                </div>

                @if($statusRem === 'disahkan')
                    <div class="p-4 rounded-xl bg-status-success-bg/60 border border-status-success-border text-xs space-y-1.5">
                        <p class="font-semibold text-status-success">
                            Disahkan oleh {{ $pengesahanRem['ttd_kaprodi_nama'] ?? '-' }}
                            @if(! empty($pengesahanRem['ttd_kaprodi_keterangan_an']))
                                ({{ $pengesahanRem['ttd_kaprodi_keterangan_an'] }})
                            @endif
                        </p>
                        @if(! empty($pengesahanRem['catatan_kaprodi']))
                            <p class="text-carbon-body">Catatan: {{ $pengesahanRem['catatan_kaprodi'] }}</p>
                        @endif
                    </div>
                @elseif($statusRem === 'dicabut')
                    <div class="p-4 rounded-xl bg-status-danger-bg border border-status-danger-border text-xs text-status-danger space-y-1">
                        <p class="font-bold">Pengesahan sebelumnya dicabut oleh {{ $pengesahanRem['dicabut_oleh_nama'] ?? 'Kaprodi' }}</p>
                        <p class="text-carbon-body">Alasan: {{ $pengesahanRem['alasan_pencabutan'] ?? '-' }}</p>
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-3">
                    @if($dokRem && $dokRem->punyaBerkasFisik())
                        <a
                            href="{{ route('dokumen.lihat', $dokRem->id) }}"
                            target="_blank"
                            class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl border border-status-info bg-surface text-status-info text-xs font-semibold hover:bg-status-info-bg transition-colors"
                        >
                            Lihat Formulir Remedial (PDF)
                        </a>
                        <a
                            href="{{ route('dokumen.unduh', $dokRem->id) }}"
                            class="min-h-[44px] inline-flex items-center px-4 py-2 rounded-xl border border-slate-warm bg-surface text-carbon text-xs font-semibold hover:bg-carrara transition-colors"
                        >
                            Unduh PDF
                        </a>
                    @endif
                </div>

                @if($statusRem !== 'disahkan' && ($bisaSahkanRemedial ?? false))
                    <form method="POST" action="{{ route('dasbor.dosen.tugas.remedial.sahkan', $pengajuan->id) }}" class="pt-3 border-t border-slate-subtle space-y-3">
                        @csrf
                        <div class="space-y-1">
                            <label for="kaprodi_catatan_remedial" class="block text-xs font-semibold text-carbon">Catatan Pengesahan (Opsional)</label>
                            <input
                                id="kaprodi_catatan_remedial"
                                type="text"
                                name="catatan"
                                value="{{ old('catatan') }}"
                                placeholder="Contoh: Rincian MK remedial dan batas SKS telah diperiksa dan disetujui."
                                class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-slate-warm bg-surface text-xs text-carbon"
                            >
                        </div>
                        <button
                            type="submit"
                            class="min-h-[44px] px-5 py-2.5 rounded-xl bg-status-success text-white text-xs font-semibold hover:bg-status-success/90 transition-colors"
                        >
                            Sahkan TTD Digital Kaprodi
                        </button>
                    </form>
                @endif

                @if($statusRem === 'disahkan' && ($bisaCabutRemedial ?? false))
                    <div class="pt-3 border-t border-slate-subtle" x-data="{ bukaCabut: false }">
                        <button
                            type="button"
                            @click="bukaCabut = true"
                            class="min-h-[44px] px-4 py-2 rounded-xl border border-milano bg-surface text-milano text-xs font-semibold hover:bg-milano-subtle transition-colors"
                        >
                            Cabut Pengesahan Kaprodi
                        </button>
                        <div x-show="bukaCabut" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-2xs">
                            <div @click.away="bukaCabut = false" class="bg-surface rounded-2xl border border-slate-warm p-6 max-w-md w-full shadow-xl space-y-4">
                                <h3 class="text-sm font-bold text-milano">Cabut Pengesahan TTD Kaprodi</h3>
                                <p class="text-xs text-carbon-body leading-relaxed">
                                    Dokumen dan kode QR pengesahan Kaprodi akan langsung dibatalkan sehingga pemindaian QR menampilkan status dicabut.
                                </p>
                                <form method="POST" action="{{ route('dasbor.dosen.tugas.remedial.cabut', $pengajuan->id) }}" class="space-y-3">
                                    @csrf
                                    <div class="space-y-1">
                                        <label for="alasan_pencabutan_kaprodi" class="block text-xs font-semibold text-carbon">Alasan Pencabutan <span class="text-milano">*</span></label>
                                        <textarea
                                            id="alasan_pencabutan_kaprodi"
                                            name="alasan_pencabutan"
                                            rows="3"
                                            required
                                            minlength="5"
                                            placeholder="Jelaskan alasan pencabutan pengesahan TTD Kaprodi..."
                                            class="w-full p-3 rounded-xl border border-slate-warm bg-surface text-xs text-carbon"
                                        ></textarea>
                                    </div>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" @click="bukaCabut = false" class="min-h-[44px] px-4 py-2 rounded-xl border border-slate-warm text-xs font-semibold text-carbon-body hover:bg-carrara">Batal</button>
                                        <button type="submit" class="min-h-[44px] px-4 py-2 rounded-xl bg-milano text-white text-xs font-semibold hover:bg-milano-hover">Ya, Cabut Pengesahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- Rincian Formulir & Berkas -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 space-y-6">
                <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE]/60 pb-2.5">Rincian Isian Permohonan</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        @foreach($rincianForm as $item)
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                                <span class="text-neutral-500 block {{ $item['gunakan_capitalize'] ? 'capitalize' : '' }} text-[11px]">{{ $item['label'] }}</span>
                                <strong class="text-[#191919] mt-0.5 block">{{ $item['nilai'] }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>

                @php
                    $persyaratanPemohon = $layanan->persyaratan->where('kelas_berkas', '!=', \App\Enums\KelasBerkas::Admin);
                @endphp
                @if($persyaratanPemohon->count() > 0)
                    <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                        <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE]/60 pb-2.5">Berkas Persyaratan</h2>
                        <div class="space-y-3 text-xs">
                            @foreach($persyaratanPemohon as $syarat)
                                @php
                                    $berkasItem = $berkasAktif[$syarat->id] ?? null;
                                    $statusItem = $statusPersyaratan[$syarat->id] ?? null;
                                @endphp
                                <div class="p-3.5 rounded-xl border border-slate-warm bg-surface flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="font-bold text-carbon">{{ $syarat->nama_persyaratan }}</div>
                                        <div class="text-[11px] text-carbon-muted">
                                            Status: {{ $statusItem?->status?->value ?? 'Menunggu' }}
                                        </div>
                                        @if($berkasItem)
                                            <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 text-[11px] text-carbon-muted pt-0.5">
                                                <span class="font-medium text-carbon break-all">{{ $berkasItem->nama_asli }}</span>
                                                <span class="font-mono tabular-nums">({{ $berkasItem->ukuranTerformat() }})</span>
                                            </div>
                                        @endif
                                    </div>
                                    @if($berkasItem)
                                        <x-aksi-berkas
                                            :lihat-url="route('berkas.lihat', $berkasItem->id)"
                                            :unduh-url="route('berkas.unduh', $berkasItem->id)"
                                            label-lihat="Lihat Berkas"
                                            class="shrink-0"
                                        />
                                    @else
                                        <span class="text-carbon-muted italic shrink-0">Belum diunggah</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5 space-y-6">
                <!-- Catatan Internal Pejabat Prodi / Pembimbing -->
                <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE]/60 pb-2.5">Catatan Internal &amp; Rekomendasi</h2>

                    @if($pengajuan->status === \App\Enums\StatusPengajuan::Draf)
                        <p class="text-xs text-neutral-500">
                            Catatan internal untuk Admin Fakultas dapat ditambahkan setelah pengajuan diajukan ke fakultas.
                        </p>
                    @else
                        <form action="{{ route('dasbor.dosen.tugas.pengajuan.catatan', $pengajuan->id) }}" method="POST" class="space-y-3 text-xs">
                            @csrf
                            <textarea
                                name="catatan"
                                rows="3"
                                required
                                minlength="3"
                                placeholder="Tambahkan catatan rekomendasi/tindak lanjut internal untuk Admin Fakultas..."
                                class="w-full p-3 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                            ></textarea>
                            <button
                                type="submit"
                                class="w-full min-h-[44px] px-4 py-2 rounded-xl bg-[#191919] hover:bg-[#BB080B] text-white font-semibold transition-colors"
                            >
                                Simpan Catatan Internal
                            </button>
                        </form>
                    @endif

                    @if($pengajuan->catatanInternal->isNotEmpty())
                        <div class="space-y-2 pt-2 border-t border-[#C9C5BE]/60">
                            @foreach($pengajuan->catatanInternal as $cat)
                                <div class="p-3 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 text-xs space-y-1">
                                    <div class="flex items-center justify-between text-[11px] text-neutral-500">
                                        <strong class="text-[#191919]">{{ $cat->user?->nama ?? 'Dosen/Admin' }}</strong>
                                        <span class="font-mono">{{ $cat->created_at?->setTimezone('Asia/Makassar')->format('d/m/Y H:i') }}</span>
                                    </div>
                                    <p class="text-neutral-800">{{ $cat->catatan }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Linimasa -->
                <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE]/60 pb-2.5">Linimasa Pengajuan</h2>
                    <x-linimasa :items="$linimasaData" />
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
