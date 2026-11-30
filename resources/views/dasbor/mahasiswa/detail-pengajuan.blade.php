<x-layouts.app>
    <x-slot:title>Pengajuan {{ $pengajuan->nomor_tiket ?? 'Draf' }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Layanan Saya', 'url' => route('dasbor.mahasiswa.layanan-saya')],
            ['label' => $pengajuan->nomor_tiket ?? 'Detail Draf']
        ]
    </x-slot:breadcrumbs>

    @php
        $snapshot = $pengajuan->snapshot_data ?? [];
        $pemohonData = $snapshot['pemohon'] ?? [
            'nama' => $pengajuan->user?->name,
            'nim' => $pengajuan->user?->profilMahasiswa?->nim,
            'prodi' => $pengajuan->user?->profilMahasiswa?->prodi?->nama,
            'semester' => $pengajuan->user?->profilMahasiswa?->semester_berjalan,
            'tahun_akademik' => 'Ganjil 2026/2027',
        ];
        $formData = $snapshot['data_form'] ?? [];
        $dokumenSah = $pengajuan->dokumenSah;
        $isPerluRevisi = $pengajuan->status->value === 'Perlu Revisi';
        $bisaBatalkan = in_array($pengajuan->status->value, ['Draf', 'Diajukan'], true);
        
        $linimasaData = $pengajuan->linimasa->map(function($l) {
            return [
                'status' => $l->status_ke ?? 'Proses',
                'judul' => $l->aksi,
                'waktu' => $l->created_at ? $l->created_at->setTimezone('Asia/Makassar')->format('d/m/Y · H:i').' WITA' : '-',
                'aktor' => $l->pelaku?->name ?? 'Sistem FRS',
                'catatan' => $l->catatan,
            ];
        })->toArray();
    @endphp

    <div class="space-y-6 max-w-5xl mx-auto">
        <!-- Bilah Status Utama & Header Pengajuan -->
        <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span class="text-xs font-mono font-bold px-2.5 py-1 rounded-lg bg-[#F0EDE8] text-[#191919]">
                        {{ $pengajuan->nomor_tiket ?? 'DRAF BELUM DIAJUKAN' }}
                    </span>
                    <x-badge :status="$pengajuan->status->value" />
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
                        href="{{ route('dasbor.mahasiswa.ajukan.edit', ['layanan' => $layanan->slug, 'pengajuan' => $pengajuan->id]) }}" 
                        class="px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs"
                    >
                        Lanjutkan Pengisian
                    </a>
                @endif

                @if($bisaBatalkan)
                    <form method="POST" action="{{ route('dasbor.mahasiswa.pengajuan.batalkan', $pengajuan->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan pengajuan ini?');">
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

        <!-- ================= BILAH PERLU REVISI ================= -->
        @if($isPerluRevisi)
            <div class="p-5 rounded-2xl bg-[#FEF7E8] border-2 border-[#F7DCB0] text-[#945B00] shadow-sm space-y-3">
                <div class="flex items-center gap-2.5 font-bold text-sm">
                    <svg class="w-5 h-5 text-[#945B00] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    <span>Pengajuan Perlu Perbaikan (Revisi)</span>
                </div>
                <p class="text-xs text-neutral-800 leading-relaxed">
                    Petugas Admin FRS meminta perbaikan pada berkas atau isian pengajuan Anda. Silakan periksa catatan revisi di bawah dan unggah ulang berkas yang ditolak.
                </p>
                @if($pengajuan->alasan_penolakan)
                    <div class="bg-white/80 p-3 rounded-xl border border-[#F7DCB0] text-xs text-[#191919] font-medium">
                        Catatan Admin: &ldquo;{{ $pengajuan->alasan_penolakan }}&rdquo;
                    </div>
                @endif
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
                    <span class="text-neutral-500 block mb-0.5">Nama Mahasiswa:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['nama'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">NIM:</span>
                    <strong class="text-[#191919] font-mono">{{ $pemohonData['nim'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Program Studi:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['prodi'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Semester:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['semester'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Tahun Akademik:</span>
                    <strong class="text-[#191919]">{{ $pemohonData['tahun_akademik'] ?? '-' }}</strong>
                </div>
                <div class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-[#C9C5BE]/60">
                    <span class="text-neutral-500 block mb-0.5">Kontak WhatsApp:</span>
                    <strong class="text-[#191919] font-mono">{{ $pemohonData['kontak_cetak'] ?? $pemohonData['whatsapp_cetak'] ?? '-' }}</strong>
                </div>
            </div>

            <!-- Isian Spesifik Layanan -->
            @if(!empty($formData))
                <div class="space-y-3 pt-3 border-t border-[#C9C5BE]/60">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-500">Rincian Keperluan Permohonan</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        @foreach($formData as $k => $v)
                            @if(!in_array($k, ['nama', 'nim', 'prodi', 'semester', 'tahun_akademik', 'anggota_kelompok', 'kontak_simpan', 'kontak_cetak', 'whatsapp_simpan', 'whatsapp_cetak']) && !is_array($v))
                                <div class="p-3 rounded-xl bg-white border border-[#C9C5BE] {{ in_array($k, ['keperluan', 'alasan', 'judul']) ? 'md:col-span-2' : '' }}">
                                    <span class="text-neutral-500 block capitalize text-[11px]">{{ str_replace('_', ' ', $k) }}:</span>
                                    <span class="font-semibold text-[#191919] mt-0.5 block leading-relaxed">{{ $v }}</span>
                                </div>
                            @endif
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
        @if($layanan->persyaratan->count() > 0)
            <div class="bg-white p-6 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
                <div class="border-b border-[#C9C5BE]/60 pb-3">
                    <h2 class="text-base font-bold text-[#191919]">Status Berkas Persyaratan</h2>
                    <p class="text-xs text-neutral-500">Hasil verifikasi kelengkapan berkas fisik oleh Admin FRS.</p>
                </div>

                <div class="space-y-3">
                    @foreach($layanan->persyaratan as $syarat)
                        @php
                            $statusItem = $statusPersyaratan[$syarat->id] ?? null;
                            $berkasItem = $berkasAktif[$syarat->id] ?? null;
                            $statusBadge = $statusItem?->status?->value ?? 'Menunggu';
                        @endphp
                        <div class="p-4 rounded-xl border border-[#C9C5BE] flex flex-col md:flex-row md:items-center justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <strong class="text-xs text-[#191919]">{{ $syarat->nama_persyaratan }}</strong>
                                    <x-badge :status="$statusBadge" ukuran="sm" />
                                </div>
                                <p class="text-[11px] text-neutral-500">
                                    Format: {{ $syarat->format_diizinkan }} &bull; Maks: {{ $syarat->ukuran_maks_mb }} MB
                                </p>
                                @if($berkasItem)
                                    <div class="flex items-center gap-3 text-xs text-neutral-600 pt-1">
                                        <span class="font-medium text-[#191919]">{{ $berkasItem->nama_asli }}</span>
                                        <span>({{ number_format($berkasItem->ukuran_kb / 1024, 2) }} MB)</span>
                                        <a href="{{ route('berkas.lihat', $berkasItem->id) }}" target="_blank" class="text-[#1B4D89] font-semibold hover:underline">
                                            Lihat Berkas
                                        </a>
                                    </div>
                                @else
                                    <span class="text-xs text-neutral-400 italic">Belum ada berkas terunggah.</span>
                                @endif

                                @if($statusItem && $statusItem->catatan_revisi)
                                    <div class="mt-2 text-xs p-2 rounded-lg bg-red-50 text-red-700 border border-red-200">
                                        Catatan Revisi: {{ $statusItem->catatan_revisi }}
                                    </div>
                                @endif
                            </div>

                            @if($isPerluRevisi && $statusBadge === 'Ditolak')
                                <div class="shrink-0">
                                    <form method="POST" action="{{ route('berkas.unggah', ['persyaratan' => $syarat->id, 'pengajuan' => $pengajuan->id]) }}" enctype="multipart/form-data">
                                        @csrf
                                        <label class="px-3 py-1.5 rounded-lg bg-[#BB080B] text-white text-xs font-semibold cursor-pointer hover:bg-[#990609] inline-block">
                                            Unggah Ulang
                                            <input type="file" name="berkas" class="hidden" onchange="this.form.submit()">
                                        </label>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- ================= SEKSI 3: DOKUMEN RESMI TERBIT (JIKA ADA) ================= -->
        @if($dokumenSah)
            <div class="bg-white p-6 rounded-2xl border-2 border-[#1E6B37] shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-[#C9C5BE]/60 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-[#1E6B37]"></span>
                        <h2 class="text-base font-bold text-[#191919]">Dokumen Resmi Terbit</h2>
                        <x-badge status="sukses" label="Sah & Ber-QR" ukuran="sm" />
                    </div>
                    <span class="text-xs font-mono font-bold text-[#1E6B37]">{{ $dokumenSah->nomor_dokumen }}</span>
                </div>

                <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                    <div class="text-xs space-y-1 text-neutral-600">
                        <p>Dokumen surat keterangan resmi telah ditandatangani secara digital oleh Dekan/Pejabat berwenang.</p>
                        <p class="text-neutral-500">Token Verifikasi Publik: <span class="font-mono text-[#191919]">{{ substr($dokumenSah->token_verifikasi, 0, 8) }}...{{ substr($dokumenSah->token_verifikasi, -8) }}</span></p>
                    </div>

                    <div class="flex items-center gap-3">
                        <a 
                            href="{{ route('verifikasi', $dokumenSah->token_verifikasi) }}" 
                            target="_blank"
                            class="px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold hover:bg-[#F0EDE8]"
                        >
                            Cek Keabsahan Publik
                        </a>
                        <a 
                            href="{{ route('berkas.unduh', $dokumenSah->berkas_id ?? 0) }}" 
                            class="px-4 py-2 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#16532A] flex items-center gap-1.5 shadow-xs"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Unduh Dokumen Resmi</span>
                        </a>
                    </div>
                </div>
            </div>
        @endif

        @if($pengajuan->layanan?->kode === '13' && !empty($pengajuan->snapshot_data['hasil_turnitin']))
            @php
                $hasilTurnitin = $pengajuan->snapshot_data['hasil_turnitin'];
                $isLolos = ($hasilTurnitin['status_kelolosan'] ?? 'LOLOS') === 'LOLOS';
            @endphp
            <div class="bg-white p-6 rounded-2xl border-2 {{ $isLolos ? 'border-[#1E6B37]' : 'border-[#BB080B]' }} shadow-sm space-y-4">
                <div class="flex items-center justify-between border-b border-[#C9C5BE]/60 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full {{ $isLolos ? 'bg-[#1E6B37]' : 'bg-[#BB080B]' }}"></span>
                        <h2 class="text-base font-bold text-[#191919]">Hasil Pemeriksaan Turnitin</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $isLolos ? 'bg-[#EBF7EE] text-[#1E7E34] border border-[#28A745]' : 'bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]' }}">
                            {{ $hasilTurnitin['status_kelolosan'] }} ({{ $hasilTurnitin['persentase_similaritas'] }}%)
                        </span>
                    </div>
                    <span class="text-xs text-neutral-500">{{ $hasilTurnitin['tanggal_pemeriksaan'] ?? '-' }}</span>
                </div>

                <div class="p-4 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <div>
                        <span class="text-neutral-500 block text-[11px]">Indeks Kesamaan:</span>
                        <span class="text-base font-bold text-[#191919]">{{ $hasilTurnitin['persentase_similaritas'] }}%</span>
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
                </div>

                @if(! $isLolos)
                    <div class="p-4 rounded-xl bg-[#FDE8E8]/70 border border-[#F8B4B4] flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                        <div class="text-xs text-[#BB080B] space-y-0.5">
                            <p class="font-bold">Naskah Belum Memenuhi Syarat Kelolosan (Indeks Kemiripan &gt; Batas Maksimal)</p>
                            <p class="text-neutral-600">Silakan lakukan revisi/parafrase naskah bersama dosen pembimbing, lalu ajukan pemeriksaan ulang.</p>
                        </div>
                        <form method="POST" action="{{ route('dasbor.mahasiswa.pengajuan.ajukan-ulang', $pengajuan->id) }}">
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
