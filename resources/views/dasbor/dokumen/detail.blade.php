<x-layouts.app>
    <x-slot:title>Detail Dokumen Resmi - FRS UTS</x-slot:title>

    <x-slot:breadcrumb>
        <x-breadcrumb :items="[
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => $dokumen->isSuratPersetujuanYudisium() ? 'Pendaftaran Yudisium' : 'Arsip Dokumen'],
            ['label' => $dokumen->nomor_surat],
        ]" />
    </x-slot:breadcrumb>

    @php
        $user = Auth::user();
        $isSuratPersetujuan = $dokumen->isSuratPersetujuanYudisium();
        $bolehBatalkan = ! $isSuratPersetujuan
            && $user->punyaPeran([\App\Enums\PeranKode::AdminFakultas, \App\Enums\PeranKode::Dekan, \App\Enums\PeranKode::SuperAdmin]);
        $pemohon = $dokumen->pemohonUtama();
        $judulDokumen = $dokumen->labelJenisDokumen();
        $identitasLabel = $pemohon?->profilDosen ? 'NIDN' : ($pemohon?->profilMahasiswa ? 'NIM' : null);
        $identitasNilai = $pemohon?->profilDosen?->nidn ?? $pemohon?->profilMahasiswa?->nim ?? null;
        $prodiPemohon = $pemohon?->profilDosen?->prodi?->nama ?? $pemohon?->profilMahasiswa?->prodi?->nama ?? '-';
        $bisaUnduhPdf = $dokumen->punyaBerkasFisik() && ($dokumen->isSah() || $user->punyaPeran([\App\Enums\PeranKode::AdminFakultas, \App\Enums\PeranKode::Dekan, \App\Enums\PeranKode::WakilDekan, \App\Enums\PeranKode::SuperAdmin]));
        $snapshot = $dokumen->penandatangan_snapshot ?? [];
        $pendaftaranYudisium = $dokumen->pengajuan?->yudisium;
        $tokenQrPa = $snapshot['token_qr_pa'] ?? $pendaftaranYudisium?->token_qr_pa;
        $tokenQrKaprodi = $snapshot['token_qr_kaprodi'] ?? $pendaftaranYudisium?->token_qr_kaprodi;
        $formatWaktuSnapshot = static function (mixed $raw): string {
            if (! filled($raw)) {
                return 'Menunggu pengesahan';
            }

            try {
                return \Illuminate\Support\Carbon::parse($raw)->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA';
            } catch (\Throwable) {
                return '-';
            }
        };
    @endphp

    <div class="space-y-6 max-w-5xl mx-auto" x-data="{
        bukaModalBatal: false
    }">
        <!-- Header Aksi & Informasi Dokumen -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="font-mono text-xs font-bold text-[#BB080B]">{{ $dokumen->nomor_surat }}</span>
                    <x-badge :status="$dokumen->status->value" ukuran="sm" />
                </div>
                <h1 class="text-lg sm:text-xl font-extrabold text-carbon tracking-tight">
                    {{ $judulDokumen }}
                </h1>
                <p class="text-xs text-carbon-muted">
                    {{ $isSuratPersetujuan ? 'Disahkan pada:' : 'Diterbitkan pada:' }}
                    <strong class="text-carbon tabular-nums">{{ $dokumen->diterbitkan_pada ? $dokumen->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}</strong>
                    oleh {{ $dokumen->diterbitkanOleh?->name ?? 'Admin FRS' }}
                </p>
            </div>

            <!-- Tombol Aksi -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a 
                    href="{{ url('/verifikasi/' . $dokumen->token_qr) }}" 
                    target="_blank"
                    class="px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors flex items-center gap-1.5 shadow-2xs"
                >
                    <svg class="w-4 h-4 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span>Laman Verifikasi QR</span>
                </a>

                @if($bisaUnduhPdf)
                    <a 
                        href="{{ route('dokumen.lihat', $dokumen->id) }}" 
                        target="_blank"
                        class="px-3.5 py-2 rounded-xl border border-[#1B4D89] text-[#1B4D89] hover:bg-blue-50 text-xs font-semibold transition-colors flex items-center gap-1.5 shadow-2xs"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span>Lihat PDF</span>
                    </a>
                    <a 
                        href="{{ route('dokumen.unduh', $dokumen->id) }}" 
                        class="px-3.5 py-2 rounded-xl bg-[#1B4D89] text-white hover:bg-[#153D6D] text-xs font-bold transition-colors flex items-center gap-1.5 shadow-2xs"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Unduh PDF</span>
                    </a>
                @endif

                @if($dokumen->isSah() && $bolehBatalkan)
                    <button 
                        type="button" 
                        @click="bukaModalBatal = true"
                        class="px-3.5 py-2 rounded-xl border border-[#BB080B] text-[#BB080B] hover:bg-red-50 text-xs font-semibold transition-colors flex items-center gap-1.5"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                        <span>Batalkan Dokumen</span>
                    </button>
                @endif
            </div>
        </div>

        @if($dokumen->isDibatalkan())
            <div class="p-5 rounded-2xl bg-red-50 border-2 border-red-300 space-y-2 text-xs">
                <div class="flex items-center gap-2 text-red-700 font-bold">
                    <svg class="w-5 h-5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>DOKUMEN INI TELAH RESMI DIBATALKAN / DICABUT</span>
                </div>
                <p class="text-red-900 leading-relaxed pl-7">
                    <strong>Alasan Pembatalan:</strong> {{ $dokumen->alasan_pembatalan ?? 'Tidak ada keterangan tambahan.' }}
                </p>
                <div class="text-[11px] text-neutral-500 pl-7">
                    Dibatalkan oleh: <strong>{{ $dokumen->dibatalkanOleh?->name ?? 'Pimpinan' }}</strong> pada {{ $dokumen->dibatalkan_pada ? $dokumen->dibatalkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                </div>
                @if($dokumen->pengajuan && $dokumen->pengajuan->status === \App\Enums\StatusPengajuan::DalamVerifikasi && $bolehBatalkan)
                    <div class="pl-7 pt-1">
                        <a href="{{ route('dasbor.admin-fakultas.antrean.show', $dokumen->pengajuan_id) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#1B4D89] text-white text-xs font-semibold hover:bg-[#153D6D] transition-colors">
                            <span>Buka Antrean Verifikasi Tiket</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                @endif
            </div>
        @endif

        <!-- Grid Metadata & Informasi Integritas -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Sisi Kiri: Metadata Dokumen -->
            <div class="p-6 rounded-2xl bg-white border border-[#C9C5BE] shadow-xs space-y-4 text-xs">
                <h3 class="font-bold text-sm text-[#191919] uppercase tracking-wider border-b border-[#C9C5BE]/60 pb-2">
                    Metadata Dokumen
                </h3>
                <dl class="space-y-3">
                    <div>
                        <dt class="text-carbon-muted text-[11px]">{{ $isSuratPersetujuan ? 'Nomor Dokumen:' : 'Nomor Surat:' }}</dt>
                        <dd class="font-mono font-bold text-sm text-carbon">{{ $dokumen->nomor_surat }}</dd>
                    </div>
                    <div>
                        <dt class="text-carbon-muted text-[11px]">Kode Klasifikasi:</dt>
                        <dd class="font-mono font-semibold text-carbon">{{ $dokumen->kode_surat->value ?? $dokumen->kode_surat }}</dd>
                    </div>
                    @if($isSuratPersetujuan)
                        <div>
                            <dt class="text-carbon-muted text-[11px]">Jenis Dokumen:</dt>
                            <dd class="pt-0.5">
                                <span class="inline-flex items-center rounded-md border border-status-info-border bg-status-info-bg px-2 py-0.5 text-[11px] font-semibold text-status-info">
                                    Formulir Prasyarat Yudisium (PA &amp; Kaprodi)
                                </span>
                            </dd>
                        </div>
                        @if($pendaftaranYudisium)
                            <div>
                                <dt class="text-carbon-muted text-[11px]">Status Verifikasi PA / Kaprodi:</dt>
                                <dd class="text-carbon font-medium">
                                    PA: {{ $pendaftaranYudisium->status_pa ?? '-' }} &middot; Kaprodi: {{ $pendaftaranYudisium->status_kaprodi ?? '-' }}
                                </dd>
                            </div>
                        @endif
                    @endif
                    @if($kategoriDok = $dokumen->kategoriNomorEfektif())
                        @php
                            $kelasKategoriDok = match ($kategoriDok) {
                                \App\Enums\KategoriNomorSurat::Peminjaman => 'border-status-warning-border bg-status-warning-bg text-status-warning',
                                \App\Enums\KategoriNomorSurat::Skl => 'border-academic-gold/30 bg-academic-gold-bg text-academic-gold',
                                \App\Enums\KategoriNomorSurat::Keuangan => 'border-status-success-border bg-status-success-bg text-status-success',
                                default => 'border-status-info-border bg-status-info-bg text-status-info',
                            };
                        @endphp
                        <div>
                            <dt class="text-neutral-500 text-[11px]">Kategori Nomor Surat:</dt>
                            <dd class="pt-0.5">
                                <span class="inline-flex items-center rounded-md border px-2 py-0.5 text-[11px] font-semibold {{ $kelasKategoriDok }}">
                                    {{ $kategoriDok->label() }}
                                </span>
                            </dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-neutral-500 text-[11px]">Pemohon:</dt>
                        <dd class="font-semibold text-[#191919]">
                            {{ $pemohon?->name ?? '-' }}
                            @if($identitasLabel && $identitasNilai)
                                ({{ $identitasLabel }}: {{ $identitasNilai }})
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-neutral-500 text-[11px]">Program Studi / Homebase:</dt>
                        <dd class="text-neutral-800">{{ $prodiPemohon }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Sisi Kanan: Integritas Digital & Kriptografi -->
            <div class="p-6 rounded-2xl bg-surface border border-slate-warm shadow-xs space-y-4 text-xs">
                <h3 class="font-bold text-sm text-carbon uppercase tracking-wider border-b border-slate-warm/60 pb-2">
                    Integritas Digital &amp; QR
                </h3>
                <dl class="space-y-3">
                    <div>
                        <dt class="text-carbon-muted text-[11px]">Token Dokumen (32 Karakter):</dt>
                        <dd class="font-mono font-bold text-xs text-status-info break-all bg-carrara p-2 rounded-lg border border-slate-warm/60">{{ $dokumen->token_qr }}</dd>
                    </div>
                    @if($isSuratPersetujuan)
                        @if($tokenQrKaprodi)
                            <div>
                                <dt class="text-carbon-muted text-[11px]">Token QR Ketua Program Studi:</dt>
                                <dd class="font-mono font-bold text-xs text-status-success break-all bg-status-success-bg p-2 rounded-lg border border-status-success-border">
                                    <a href="{{ url('/verifikasi/' . $tokenQrKaprodi) }}" target="_blank" class="hover:underline">{{ $tokenQrKaprodi }}</a>
                                </dd>
                            </div>
                        @endif
                        @if($tokenQrPa)
                            <div>
                                <dt class="text-carbon-muted text-[11px]">Token QR Dosen PA:</dt>
                                <dd class="font-mono font-bold text-xs text-status-success break-all bg-status-success-bg p-2 rounded-lg border border-status-success-border">
                                    <a href="{{ url('/verifikasi/' . $tokenQrPa) }}" target="_blank" class="hover:underline">{{ $tokenQrPa }}</a>
                                </dd>
                            </div>
                        @endif
                    @endif
                    <div>
                        <dt class="text-carbon-muted text-[11px]">Sidik Jari SHA-256 File PDF:</dt>
                        <dd class="font-mono text-[10px] text-carbon-body break-all bg-carrara p-2 rounded-lg border border-slate-warm/60">{{ $dokumen->hash_sha256 }}</dd>
                    </div>
                    <div>
                        <dt class="text-carbon-muted text-[11px]">Penandatangan Digital:</dt>
                        @if($isSuratPersetujuan)
                            <dd class="mt-1 space-y-2 text-carbon">
                                <div class="p-2.5 rounded-lg bg-carrara/70 border border-slate-warm/60">
                                    <p class="font-semibold">{{ $snapshot['kaprodi_nama'] ?: 'Ketua Program Studi' }}</p>
                                    <p class="text-[11px] text-carbon-muted">
                                        Ketua Program Studi
                                        @if(!empty($snapshot['kaprodi_nidn']))
                                            &middot; NIDN {{ $snapshot['kaprodi_nidn'] }}
                                        @endif
                                        &middot; {{ $formatWaktuSnapshot($snapshot['kaprodi_waktu_setuju'] ?? null) }}
                                    </p>
                                </div>
                                <div class="p-2.5 rounded-lg bg-carrara/70 border border-slate-warm/60">
                                    <p class="font-semibold">{{ $snapshot['pa_nama'] ?: 'Dosen Pembimbing Akademik' }}</p>
                                    <p class="text-[11px] text-carbon-muted">
                                        Dosen Pembimbing Akademik
                                        @if(!empty($snapshot['pa_nidn']))
                                            &middot; NIDN {{ $snapshot['pa_nidn'] }}
                                        @endif
                                        &middot; {{ $formatWaktuSnapshot($snapshot['pa_waktu_setuju'] ?? null) }}
                                    </p>
                                </div>
                            </dd>
                        @else
                            <dd class="font-semibold text-carbon">{{ $snapshot['nama'] ?? 'Dekan FRS UTS' }}</dd>
                        @endif
                    </div>
                </dl>
            </div>
        </div>

        <!-- Modal Konfirmasi Pembatalan -->
        @if($dokumen->isSah() && $bolehBatalkan)
            <div 
                x-show="bukaModalBatal" 
                x-cloak 
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-2xs"
            >
                <div class="bg-white rounded-3xl p-6 lg:p-8 max-w-lg w-full shadow-2xl border-2 border-[#BB080B] space-y-4" @click.away="bukaModalBatal = false">
                    <h3 class="text-base font-extrabold text-[#191919]">Konfirmasi Pencabutan Dokumen Resmi</h3>
                    <p class="text-xs text-neutral-500">Tindakan ini tidak dapat dibatalkan. Berkas akan dikunci dari pemohon dan status publik menjadi Dibatalkan.</p>

                    <form action="{{ route('dokumen.batalkan', $dokumen->id) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-[#191919] uppercase tracking-wider mb-1">
                                Alasan Pembatalan <span class="text-red-600">*</span>
                            </label>
                            <textarea 
                                name="alasan_pembatalan" 
                                rows="3" 
                                required 
                                minlength="5"
                                maxlength="1000"
                                placeholder="Jelaskan alasan pencabutan dokumen ini..."
                                class="w-full p-3 rounded-xl border border-[#C9C5BE] text-xs text-[#191919]"
                            ></textarea>
                        </div>

                        <div class="p-3.5 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE]">
                            <span class="block text-xs font-bold text-[#191919]">Tindak Lanjut Permohonan</span>
                            <p class="text-xs text-[#191919] pt-1">
                                <strong class="block">Batalkan Dokumen &amp; Kembalikan sebagai Perlu Revisi</strong>
                                <span class="text-[11px] text-neutral-600">Dokumen lama dicabut permanen (QR lama tidak sah) dan permohonan kembali berstatus Perlu Revisi. Pemohon wajib memperbaiki data/berkas lalu mengirim ulang revisi sebelum dokumen baru dapat diterbitkan.</span>
                            </p>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="bukaModalBatal = false" class="px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold">Batal</button>
                            <button type="submit" class="px-5 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold">Cabut Dokumen</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
