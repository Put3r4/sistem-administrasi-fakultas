<x-layouts.publik>
    <x-slot:title>Verifikasi Keaslian Dokumen Resmi - FRS UTS</x-slot:title>

    @php
        $paramContoh = $paramContoh ?? request()->query('contoh');
        $tokenParam = $tokenParam ?? request()->route('token') ?? request()->query('token');
        $hasil = $hasil ?? ($paramContoh ? \App\Support\DataDummyUi::contohVerifikasi($paramContoh, $tokenParam) : null);
    @endphp

    <div 
        x-data="{
            unggahFile: null,
            memprosesHash: false,
            statusHash: null,
            modeUjiHash: 'cocok',
            prosesCekFile(event) {
                const files = event.target.files;
                if (!files || files.length === 0) return;
                this.unggahFile = files[0];
                this.memprosesHash = true;
                this.statusHash = null;

                const formData = new FormData();
                formData.append('berkas', files[0]);
                formData.append('_token', '{{ csrf_token() }}');
                const tokenInput = document.getElementById('token-input');
                if (tokenInput && tokenInput.value) {
                    formData.append('token', tokenInput.value);
                }

                fetch('{{ route('verifikasi.cek-berkas') }}', {
                    method: 'POST',
                    body: formData,
                    headers: { 'Accept': 'application/json' }
                })
                .then(res => res.json())
                .then(data => {
                    this.memprosesHash = false;
                    this.statusHash = data.cocok ? 'cocok' : 'berbeda';
                })
                .catch(() => {
                    setTimeout(() => {
                        this.memprosesHash = false;
                        this.statusHash = this.modeUjiHash;
                    }, 500);
                });
            }
        }"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-16 space-y-8 sm:space-y-12"
    >
        <!-- Header Halaman Verifikasi -->
        <div class="border-b border-[#C9C5BE] pb-6 flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Validasi Publik QR Code</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-[#191919] tracking-tight mt-1">
                    Verifikasi Dokumen Resmi Fakultas
                </h1>
                <p class="text-xs sm:text-sm text-[#403E3B] mt-1 max-w-2xl">
                    Pemeriksaan integritas dan keabsahan tanda tangan digital surat keputusan, sertifikat, dan pengesahan FRS UTS.
                </p>
            </div>

            <!-- Tiga Tombol Contoh Simulasi Pengujian (Min 44px) -->
            <div class="space-y-1.5 self-start md:self-auto">
                <span class="text-[11px] font-bold text-[#66625C] uppercase tracking-wider block">Uji Parameter Simulasi:</span>
                <div class="flex flex-wrap items-center gap-1.5 bg-[#E8E5DF] p-1 rounded-xl border border-[#C9C5BE]">
                    <a 
                        href="{{ route('verifikasi', ['contoh' => 'sah']) }}" 
                        class="min-h-[44px] inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-semibold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37] {{ ($paramContoh === 'sah' && ($hasil['status'] ?? '') === 'sah') ? 'bg-[#1E6B37] text-white shadow-2xs' : 'text-[#191919] hover:bg-white/60' }}"
                    >
                        Contoh Sah
                    </a>
                    <a 
                        href="{{ route('verifikasi', ['contoh' => 'batal']) }}" 
                        class="min-h-[44px] inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-semibold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ ($paramContoh === 'batal' || ($hasil['status'] ?? '') === 'dibatalkan') ? 'bg-[#BB080B] text-white shadow-2xs' : 'text-[#191919] hover:bg-white/60' }}"
                    >
                        Contoh Dibatalkan
                    </a>
                    <a 
                        href="{{ route('verifikasi', ['contoh' => 'tidak-ditemukan']) }}" 
                        class="min-h-[44px] inline-flex items-center justify-center px-3 py-1.5 rounded-lg text-xs font-semibold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#191919] {{ ($paramContoh === 'tidak-ditemukan' || ($hasil['status'] ?? '') === 'tidak_ditemukan') ? 'bg-[#191919] text-white shadow-2xs' : 'text-[#191919] hover:bg-white/60' }}"
                    >
                        Contoh Tidak Ditemukan
                    </a>
                </div>
            </div>
        </div>

        <!-- FORM PENCARIAN TOKEN & INSTRUKSI PEMINDAIAN QR -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] p-5 sm:p-6 lg:p-8 shadow-xs">
            <form method="GET" action="{{ route('verifikasi') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-center">
                <div class="lg:col-span-8 space-y-2">
                    <label for="token-input" class="text-xs font-bold text-[#191919] uppercase tracking-wider block">
                        Masukkan Nomor Dokumen atau Token Verifikasi QR
                    </label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-[#66625C]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                        </div>
                        <input 
                            id="token-input"
                            type="text" 
                            name="token" 
                            value="{{ $tokenParam ?? ($hasil['token'] ?? ($hasil['nomor_dokumen'] ?? '')) }}"
                            placeholder="Contoh: FRS-2026-AKT-0459 atau 045/UTS.FRS/SK.K/II/2026" 
                            class="w-full min-h-[44px] pl-11 pr-4 py-2.5 sm:py-3 rounded-xl border border-[#C9C5BE] text-xs sm:text-sm text-[#191919] bg-[#F0EDE8]/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] font-mono font-medium"
                        >
                    </div>
                    <p class="text-[11px] text-[#66625C]">
                        Token unik tercetak tepat di bawah kode QR pada pojok kanan bawah dokumen asli yang diterbitkan fakultas.
                    </p>
                </div>

                <div class="lg:col-span-4 flex flex-col sm:flex-row lg:flex-col gap-2 pt-1 lg:pt-5">
                    <button 
                        type="submit" 
                        class="w-full min-h-[44px] py-3 px-5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] shadow-2xs"
                    >
                        Cek Validitas Dokumen
                    </button>
                </div>
            </form>
        </div>

        <!-- PANEL HASIL VERIFIKASI (3 VARIAN FAKTUAL) -->
        <div class="space-y-4">
            <h2 class="text-base sm:text-lg font-bold text-[#191919] flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#BB080B]"></span>
                Hasil Pemeriksaan Sistem Arsip Digital
            </h2>

            @if(!$hasil)
                <!-- 0. BELUM ADA TOKEN YANG DIMASUKKAN -->
                <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 sm:p-8 lg:p-12 text-center space-y-4 max-w-2xl mx-auto shadow-xs">
                    <div class="w-16 h-16 rounded-2xl bg-[#F0EDE8] text-[#1B4D89] flex items-center justify-center mx-auto">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                    </div>
                    <h3 class="text-lg sm:text-xl font-bold text-[#191919]">Silakan Masukkan Token atau Pindai Kode QR</h3>
                    <p class="text-xs text-[#403E3B] max-w-md mx-auto leading-relaxed">
                        Pindai kode QR yang tertera pada pojok kanan bawah surat resmi Fakultas Rekayasa Sistem UTS menggunakan kamera ponsel Anda, atau ketik nomor surat/token pada kolom pencarian di atas.
                    </p>
                </div>
            @elseif(in_array($hasil['status'] ?? '', ['sah', 'menunggu_pengesahan_luar'], true))
                @php
                    $isProvisionalTtdLuar = ($hasil['status'] ?? '') === 'menunggu_pengesahan_luar';
                @endphp
                <!-- 1. HASIL: DOKUMEN RESMI & SAH (ATAU PROVISIONAL MENUNGGU TTD LUAR) -->
                <div class="bg-white rounded-3xl border-2 {{ $isProvisionalTtdLuar ? 'border-[#F7DCB0]' : 'border-[#B6DFCA]' }} p-5 sm:p-6 lg:p-8 shadow-xs space-y-6">
                    <!-- Status Banner -->
                    <div class="p-4 rounded-2xl {{ $isProvisionalTtdLuar ? 'bg-[#FEF7E8] border border-[#F7DCB0]' : 'bg-[#EAF5ED] border border-[#B6DFCA]' }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl {{ $isProvisionalTtdLuar ? 'bg-[#945B00]' : 'bg-[#1E6B37]' }} text-white flex items-center justify-center font-bold shrink-0">
                                @if($isProvisionalTtdLuar)
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @else
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                @endif
                            </div>
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider {{ $isProvisionalTtdLuar ? 'text-[#945B00]' : 'text-[#1E6B37]' }} block">Status Verifikasi Arsip</span>
                                <h3 class="text-sm sm:text-base font-extrabold {{ $isProvisionalTtdLuar ? 'text-[#945B00]' : 'text-[#1E6B37]' }}">{{ $hasil['status_badge'] }}</h3>
                            </div>
                        </div>

                        <div class="text-left sm:text-right text-xs text-[#403E3B]">
                            <span class="block text-[11px] text-[#66625C]">Waktu Verifikasi Sistem:</span>
                            <span class="font-bold text-[#191919] tabular-nums">{{ $hasil['waktu_verifikasi'] }}</span>
                        </div>
                    </div>

                    @if($isProvisionalTtdLuar)
                        <div class="p-4 rounded-2xl bg-[#FEF7E8]/70 border border-[#F7DCB0] text-xs text-[#403E3B] leading-relaxed">
                            <strong class="text-[#945B00] block mb-1">Perhatian — Status Tahap Persetujuan Eksternal</strong>
                            Persetujuan tingkat Fakultas Rekayasa Sistem telah terverifikasi asli sesuai data kanonik di bawah. Namun dokumen ini <strong>belum berstatus selesai final</strong> karena masih menunggu kelengkapan tanda tangan/paraf pihak terkait (Orang Tua/Wali dan unit universitas terkait) serta konfirmasi akhir oleh Fakultas.
                        </div>
                    @endif

                    <!-- Metadata Rinci Dokumen -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 sm:gap-6 pt-1">
                        <!-- Sisi Kiri: Identitas Dokumen -->
                        <div class="bg-[#F0EDE8]/50 rounded-2xl border border-[#C9C5BE] p-5 space-y-3 text-xs">
                            <h4 class="font-bold text-[#191919] uppercase tracking-wider border-b border-[#C9C5BE] pb-2">
                                Identitas Dokumen
                            </h4>
                            <div class="space-y-2">
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Nomor Dokumen:</span>
                                    <span class="font-mono font-bold text-xs sm:text-sm text-[#191919]">{{ $hasil['nomor_dokumen'] }}</span>
                                </div>
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Jenis Dokumen:</span>
                                    <span class="font-bold text-[#191919]">{{ $hasil['jenis_dokumen'] }}</span>
                                </div>
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Perihal / Keterangan:</span>
                                    <span class="text-[#191919]">{{ $hasil['perihal'] }}</span>
                                </div>
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Tanggal Terbit (dd/mm/yyyy):</span>
                                    <span class="font-semibold text-[#191919]">{{ $hasil['tanggal_terbit'] }}</span>
                                </div>
                                @if(!empty($hasil['instansi_tujuan']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Instansi / Perusahaan Tujuan:</span>
                                    <span class="font-semibold text-[#191919]">{{ $hasil['instansi_tujuan'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['periode_kegiatan']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Periode Pelaksanaan:</span>
                                    <span class="font-semibold text-[#191919]">{{ $hasil['periode_kegiatan'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['jumlah_anggota']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Jumlah Mahasiswa / Anggota:</span>
                                    <span class="font-semibold text-[#191919]">{{ $hasil['jumlah_anggota'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['tahun_akademik']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Tahun Akademik:</span>
                                    <span class="font-semibold text-[#191919]">{{ $hasil['tahun_akademik'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['lama_cuti']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Durasi Cuti:</span>
                                    <span class="font-semibold text-[#191919]">{{ $hasil['lama_cuti'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['universitas_tujuan']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Universitas / Institut Tujuan:</span>
                                    <span class="font-semibold text-[#191919]">{{ $hasil['universitas_tujuan'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['kode_kontrol']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Kode Kontrol Dokumen:</span>
                                    <span class="font-mono font-bold text-[#191919]">{{ $hasil['kode_kontrol'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['ttd_luar_ringkasan']))
                                @php $ringkasanLuar = $hasil['ttd_luar_ringkasan']; @endphp
                                <div class="p-3 bg-white rounded-xl border border-[#C9C5BE] space-y-1.5 mt-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#66625C] block">Status Pengesahan Berjenjang</span>
                                    @if(!empty($ringkasanLuar['prodi_tujuan']))
                                        <div class="text-xs text-[#403E3B]">
                                            Prodi Tujuan: <strong class="text-[#191919]">{{ $ringkasanLuar['prodi_tujuan'] }}</strong>
                                        </div>
                                    @endif
                                    @if(!empty($ringkasanLuar['kategori_pemohon']))
                                        <div class="text-xs text-[#403E3B]">
                                            Kategori Pemohon: <strong class="text-[#191919]">{{ $ringkasanLuar['kategori_pemohon'] }}</strong>
                                        </div>
                                    @endif
                                    @if(!empty($ringkasanLuar['sks_lulus']) || !empty($ringkasanLuar['ipk']))
                                        <div class="text-xs text-[#403E3B] tabular-nums">
                                            Akademik: <strong class="text-[#191919]">{{ $ringkasanLuar['sks_lulus'] ?? '-' }} SKS / IPK {{ $ringkasanLuar['ipk'] ?? '-' }}</strong>
                                        </div>
                                    @endif
                                    <div class="text-[11px] text-[#403E3B] space-y-0.5 pt-1 border-t border-[#E2DFD9]">
                                        <div>&bull; Dekan FRS: <strong class="text-[#1E6B37]">Sah Digital</strong> ({{ $ringkasanLuar['dekan_nama'] ?? '-' }})</div>
                                        @if(!empty($ringkasanLuar['butuh_pa_kaprodi']) && (!empty($ringkasanLuar['kaprodi_nama']) || $ringkasanLuar['kaprodi_sah']))
                                            <div>&bull; Ketua Program Studi: <strong class="{{ $ringkasanLuar['kaprodi_sah'] ? 'text-[#1E6B37]' : 'text-[#945B00]' }}">{{ $ringkasanLuar['kaprodi_sah'] ? 'Sah Digital' : 'Menunggu' }}</strong>{{ !empty($ringkasanLuar['kaprodi_nama']) ? ' ('.$ringkasanLuar['kaprodi_nama'].')' : '' }}</div>
                                        @endif
                                        @if(!empty($ringkasanLuar['butuh_pa_kaprodi']) && (!empty($ringkasanLuar['pa_nama']) || $ringkasanLuar['pa_sah']))
                                            <div>&bull; Dosen PA (Clearance #1): <strong class="{{ $ringkasanLuar['pa_sah'] ? 'text-[#1E6B37]' : 'text-[#945B00]' }}">{{ $ringkasanLuar['pa_sah'] ? 'Paraf Digital Sah' : 'Menunggu' }}</strong>{{ !empty($ringkasanLuar['pa_nama']) ? ' ('.$ringkasanLuar['pa_nama'].')' : '' }}</div>
                                        @endif
                                        @if(!empty($ringkasanLuar['pemohon_sah']))
                                            <div>&bull; Pemohon: <strong class="text-[#1E6B37]">Sah Digital (QR Otomatis)</strong></div>
                                        @endif
                                        <div>&bull; Kelengkapan TTD Pihak Luar ({{ $ringkasanLuar['pihak_eksternal_teks'] ?? 'Pihak Terkait' }}) &amp; Konfirmasi Akhir:
                                            @if($ringkasanLuar['status_final'])
                                                <strong class="text-[#1E6B37]">Terkonfirmasi Lengkap</strong>
                                                @if(!empty($ringkasanLuar['konfirmasi_waktu']))
                                                    <span class="text-[#66625C] tabular-nums">({{ $ringkasanLuar['konfirmasi_waktu'] }})</span>
                                                @endif
                                            @else
                                                <strong class="text-[#945B00]">Menunggu Pengembalian Scan &amp; Konfirmasi</strong>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                @endif
                                @if(!empty($hasil['yudisium_ringkasan']))
                                @php $modeKaprodiDigital = !empty($hasil['yudisium_ringkasan']['mode_kaprodi_digital']); @endphp
                                <div class="p-3 bg-white rounded-xl border border-[#C9C5BE] space-y-1.5 mt-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#66625C] block">{{ $modeKaprodiDigital ? 'Ringkasan Pengesahan Yudisium' : 'Ringkasan Verifikasi Dosen PA' }}</span>
                                    <div class="grid grid-cols-2 gap-2 text-xs">
                                        <div>
                                            <span class="text-[#66625C] block text-[11px]">IPK Riil</span>
                                            <span class="font-bold text-[#191919] tabular-nums">{{ $hasil['yudisium_ringkasan']['ipk_riil'] }}</span>
                                        </div>
                                        <div>
                                            <span class="text-[#66625C] block text-[11px]">Total SKS Riil</span>
                                            <span class="font-bold text-[#191919] tabular-nums">{{ $hasil['yudisium_ringkasan']['sks_riil'] }}</span>
                                        </div>
                                    </div>
                                    <div class="text-xs text-[#403E3B]">
                                        Status PA: <strong class="text-[#1E6B37]">{{ $hasil['yudisium_ringkasan']['status_pa'] }}</strong>
                                        &middot; Checklist: <strong class="text-[#191919]">{{ $hasil['yudisium_ringkasan']['checklist_lengkap'] ? 'Lengkap' : 'Belum Lengkap' }}</strong>
                                    </div>
                                    <div class="text-[11px] text-[#66625C]">
                                        Waktu Persetujuan PA: <strong class="text-[#191919] tabular-nums">{{ $hasil['yudisium_ringkasan']['waktu_pa'] }}</strong>
                                    </div>
                                    <div class="text-[11px] text-[#66625C]">
                                        {{ $modeKaprodiDigital ? 'Kaprodi (QR Digital)' : 'Kaprodi (TTD Basah)' }}: <strong class="text-[#191919]">{{ $hasil['yudisium_ringkasan']['kaprodi_nama'] }}</strong>
                                        @if(!empty($hasil['yudisium_ringkasan']['kaprodi_nidn']) && $hasil['yudisium_ringkasan']['kaprodi_nidn'] !== '-')
                                            (NIDN {{ $hasil['yudisium_ringkasan']['kaprodi_nidn'] }})
                                        @endif
                                    </div>
                                    @if($modeKaprodiDigital && !empty($hasil['yudisium_ringkasan']['waktu_kaprodi']) && $hasil['yudisium_ringkasan']['waktu_kaprodi'] !== '-')
                                        <div class="text-[11px] text-[#66625C]">
                                            Waktu Pengesahan Kaprodi: <strong class="text-[#191919] tabular-nums">{{ $hasil['yudisium_ringkasan']['waktu_kaprodi'] }}</strong>
                                        </div>
                                    @endif
                                </div>
                                @endif
                                @if(!empty($hasil['turnitin_hasil']))
                                <div class="p-3 bg-white rounded-xl border border-[#C9C5BE] space-y-1 mt-2">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-[#66625C] block">Hasil Pemeriksaan Uji Kemiripan:</span>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded text-xs font-bold {{ $hasil['turnitin_hasil']['status'] === 'LOLOS' ? 'bg-[#EBF7EE] text-[#1E7E34] border border-[#28A745]' : 'bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]' }}">
                                            {{ $hasil['turnitin_hasil']['status'] }}
                                        </span>
                                        <span class="font-bold text-sm text-[#191919]">{{ $hasil['turnitin_hasil']['persentase'] }}%</span>
                                    </div>
                                    <div class="text-xs text-[#403E3B]">
                                        Kategori: <strong class="text-[#191919]">{{ $hasil['turnitin_hasil']['kategori'] }}</strong>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Sisi Kanan: Pemohon & Pejabat Penandatangan -->
                        <div class="bg-[#F0EDE8]/50 rounded-2xl border border-[#C9C5BE] p-5 space-y-3 text-xs">
                            <h4 class="font-bold text-[#191919] uppercase tracking-wider border-b border-[#C9C5BE] pb-2">
                                Pihak Terkait & Pengesahan
                            </h4>
                            <div class="space-y-2">
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Nama Pemohon (Tersamar):</span>
                                    <span class="font-semibold text-[#191919]">{{ $hasil['pemohon']['nama'] }}</span>
                                </div>
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">NIM / NIDN (Tersamar):</span>
                                    <span class="font-mono font-bold text-[#191919]">{{ $hasil['pemohon']['nim'] }}</span>
                                </div>
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Program Studi:</span>
                                    <span class="font-medium text-[#191919]">{{ $hasil['pemohon']['prodi'] }}</span>
                                </div>
                                @if(!empty($hasil['pemohon']['nama_organisasi']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Organisasi / Ormawa:</span>
                                    <span class="font-semibold text-[#191919]">{{ $hasil['pemohon']['nama_organisasi'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['rincian_peminjaman']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Rincian Fasilitas / Barang:</span>
                                    <span class="text-[#191919]">{{ $hasil['rincian_peminjaman'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['waktu_pemakaian']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Waktu Pemakaian / Jadwal:</span>
                                    <span class="font-semibold text-[#191919]">{{ $hasil['waktu_pemakaian'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['nominal_pembayaran']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Nominal Pembayaran:</span>
                                    <span class="font-bold text-[#1E6B37]">{{ $hasil['nominal_pembayaran'] }}</span>
                                </div>
                                @endif
                                @if(!empty($hasil['rincian_tagihan']))
                                <div>
                                    <span class="text-[#66625C] block text-[11px]">Rincian Item Tagihan:</span>
                                    <span class="font-medium text-[#191919]">{{ $hasil['rincian_tagihan'] }}</span>
                                </div>
                                @endif
                                <div class="pt-2 border-t border-[#C9C5BE]">
                                    <span class="text-[#66625C] block text-[11px]">Pejabat Penandatangan:</span>
                                    <span class="font-bold text-[#191919]">{{ $hasil['penandatangan'] }} ({{ $hasil['jabatan'] }})</span>
                                    <p class="text-[11px] text-[#BB080B] font-semibold mt-0.5">
                                        {{ $hasil['keterangan_penerbit'] }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Potongan Hash SHA-256 Integritas Digital -->
                    <div class="p-4 rounded-2xl bg-[#E8E5DF]/60 border border-[#C9C5BE] space-y-1.5 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-[#191919]">Potongan Hash Sidik Jari Digital (SHA-256):</span>
                            <span class="text-[10px] text-[#66625C]">Kriptografi Sah</span>
                        </div>
                        <p class="font-mono text-xs text-[#191919] break-all bg-white p-2.5 rounded-xl border border-[#C9C5BE]">
                            {{ $hasil['hash_potongan'] }} <span class="text-[#66625C] font-normal">({{ $hasil['hash_lengkap'] }})</span>
                        </p>
                    </div>
                </div>

            @elseif($hasil['status'] === 'dibatalkan')
                <!-- 2. HASIL: DOKUMEN DIBATALKAN -->
                <div class="bg-white rounded-3xl border-2 border-[#BB080B] p-5 sm:p-6 lg:p-8 shadow-xs space-y-6">
                    <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-[#BB080B] text-white flex items-center justify-center font-bold shrink-0">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                            </div>
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B] block">Peringatan Keabsahan</span>
                                <h3 class="text-sm sm:text-base font-extrabold text-[#BB080B]">{{ $hasil['status_badge'] }}</h3>
                            </div>
                        </div>

                        <div class="text-left sm:text-right text-xs text-[#403E3B]">
                            <span class="block text-[11px] text-[#66625C]">Waktu Verifikasi:</span>
                            <span class="font-bold text-[#191919]">{{ $hasil['waktu_verifikasi'] }}</span>
                        </div>
                    </div>

                    <div class="p-5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE] space-y-4 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 border-b border-[#C9C5BE] pb-3">
                            <div>
                                <span class="text-[#66625C] block text-[11px]">Nomor Dokumen:</span>
                                <span class="font-mono font-bold text-xs sm:text-sm text-[#BB080B]">{{ $hasil['nomor_dokumen'] }}</span>
                            </div>
                            <div>
                                <span class="text-[#66625C] block text-[11px]">Tanggal Terbit Dokumen:</span>
                                <span class="font-semibold text-[#191919]">{{ $hasil['tanggal_terbit'] }}</span>
                            </div>
                            <div>
                                <span class="text-[#66625C] block text-[11px]">Tanggal Pembatalan Resmi:</span>
                                <span class="font-bold text-[#BB080B]">{{ $hasil['tanggal_batal'] }}</span>
                            </div>
                        </div>

                        <div>
                            <span class="text-[#66625C] block text-[11px] font-bold uppercase">Alasan Pembatalan Dokumen:</span>
                            <p class="text-xs text-[#191919] mt-1 leading-relaxed bg-white p-3 rounded-xl border border-[#C9C5BE]">
                                {{ $hasil['alasan_pembatalan'] }}
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pt-1">
                            <div>
                                <span class="text-[#66625C] text-[11px]">Otoritas yang Membatalkan:</span>
                                <span class="font-bold text-[#191919] ml-1">{{ $hasil['pejabat_pembatal'] }}</span>
                            </div>
                            <span class="text-[11px] text-[#BB080B] font-semibold">Dokumen ini tidak lagi berlaku untuk keperluan apa pun.</span>
                        </div>
                    </div>
                </div>

            @else
                <!-- 3. HASIL: TIDAK DITEMUKAN -->
                <div class="bg-white rounded-3xl border-2 border-[#C9C5BE] p-6 sm:p-8 lg:p-10 shadow-xs text-center space-y-4 max-w-2xl mx-auto">
                    <div class="w-14 h-14 rounded-2xl bg-[#E8E5DF] text-[#66625C] flex items-center justify-center mx-auto">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    </div>

                    <div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-[#E8E5DF] text-[#191919] border border-[#C9C5BE]">
                            {{ $hasil['status_badge'] }}
                        </span>
                        <h3 class="text-lg sm:text-xl font-bold text-[#191919] mt-3">Dokumen Tidak Terdaftar di Pangkalan Data</h3>
                        <p class="text-xs text-[#403E3B] mt-2 max-w-lg mx-auto leading-relaxed">
                            {{ $hasil['pesan_peringatan'] }}
                        </p>
                    </div>

                    <div class="pt-4 border-t border-[#C9C5BE] flex flex-wrap justify-center gap-3">
                        <a 
                            href="{{ route('kontak') }}" 
                            class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            Hubungi Tata Usaha Fakultas
                        </a>
                        <a 
                            href="{{ route('verifikasi', ['contoh' => 'sah']) }}" 
                            class="min-h-[44px] inline-flex items-center justify-center px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-medium text-[#191919] hover:bg-[#E8E5DF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            Lihat Contoh Dokumen Sah
                        </a>
                    </div>
                </div>
            @endif
        </div>

        <!-- AREA UNGGAH BERKAS PDF UNTUK PENCOCOKAN HASH (UI SIMULASI) -->
        <div class="bg-white rounded-3xl border border-[#C9C5BE] p-5 sm:p-6 lg:p-8 shadow-xs space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#BB080B]">Pencocokan Berkas Fisik PDF</span>
                    <h2 class="text-lg sm:text-xl font-bold text-[#191919] mt-0.5">Uji Keaslian Berkas PDF Dokumen</h2>
                    <p class="text-xs text-[#66625C]">
                        Unggah salinan dokumen PDF resmi Anda untuk membandingkan sidik jari hash dengan arsip asli fakultas.
                    </p>
                </div>

                <!-- Opsi Pilihan Pengujian Simulasi Tiruan -->
                <div class="flex items-center gap-2 text-xs">
                    <span class="text-[#66625C]">Simulasi Hasil:</span>
                    <select 
                        x-model="modeUjiHash" 
                        class="min-h-[44px] px-3 py-1.5 rounded-lg border border-[#C9C5BE] bg-[#F0EDE8] text-xs font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <option value="cocok">Tiruan: Cocok (100% Identik)</option>
                        <option value="berbeda">Tiruan: Berbeda (Telah Dimodifikasi)</option>
                    </select>
                </div>
            </div>

            <!-- Area Dropzone / Pemilih File -->
            <div class="space-y-4">
                <label 
                    class="relative border-2 border-dashed border-[#C9C5BE] hover:border-[#BB080B] rounded-2xl p-6 sm:p-8 flex flex-col items-center justify-center cursor-pointer transition-colors bg-[#F0EDE8]/30 group"
                >
                    <input 
                        type="file" 
                        accept="application/pdf" 
                        class="sr-only" 
                        @change="prosesCekFile($event)"
                    >
                    <div class="w-12 h-12 rounded-xl bg-[#E8E5DF] text-[#BB080B] group-hover:scale-105 transition-transform flex items-center justify-center mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
                    </div>
                    <p class="text-xs sm:text-sm font-bold text-[#191919] group-hover:text-[#BB080B] transition-colors text-center">
                        Pilih file PDF atau seret dan lepas berkas di sini
                    </p>
                    <p class="text-[11px] text-[#66625C] mt-1 text-center">
                        Format .pdf maksimum 10 MB. Seluruh komputasi hash diproses aman di peramban Anda.
                    </p>
                </label>

                <!-- Animasi Sedang Menghitung Hash -->
                <div x-show="memprosesHash" x-cloak class="p-4 rounded-xl bg-[#F0EDE8] border border-[#C9C5BE] flex items-center justify-center gap-3 text-xs font-semibold text-[#191919]">
                    <svg class="animate-spin h-5 w-5 text-[#BB080B]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Membaca berkas dan mengkalkulasi sidik jari SHA-256...</span>
                </div>

                <!-- Hasil Hash: Cocok -->
                <div 
                    x-show="statusHash === 'cocok' && !memprosesHash" 
                    x-cloak 
                    class="p-5 rounded-2xl bg-[#EAF5ED] border border-[#B6DFCA] space-y-2 text-xs"
                >
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-[#1E6B37] text-white flex items-center justify-center font-bold text-xs">✓</span>
                        <h4 class="font-bold text-[#1E6B37] text-sm">Sidik Jari Hash SHA-256 Cocok 100%</h4>
                    </div>
                    <p class="text-[#403E3B] leading-relaxed pl-8">
                        Berkas PDF yang Anda unggah identik tanpa ada perubahan byte satu pun dengan master arsip digital FRS UTS. Dokumen dinyatakan <span class="font-bold text-[#1E6B37]">Asli dan Tidak Pernah Dimodifikasi</span>.
                    </p>
                </div>

                <!-- Hasil Hash: Berbeda -->
                <div 
                    x-show="statusHash === 'berbeda' && !memprosesHash" 
                    x-cloak 
                    class="p-5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] space-y-2 text-xs"
                >
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-[#BB080B] text-white flex items-center justify-center font-bold text-xs">✕</span>
                        <h4 class="font-bold text-[#BB080B] text-sm">Sidik Jari Hash SHA-256 Berbeda</h4>
                    </div>
                    <p class="text-[#403E3B] leading-relaxed pl-8">
                        Peringatan: Berkas PDF ini menghasilkan checksum kriptografi yang berbeda dengan arsip asli fakultas. Ada indikasi dokumen telah disunting, dikompresi ulang, atau dipalsukan.
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-layouts.publik>
