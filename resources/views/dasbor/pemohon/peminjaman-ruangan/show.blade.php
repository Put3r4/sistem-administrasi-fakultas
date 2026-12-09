<x-layouts.app>
    <x-slot:title>Detail Peminjaman Ruangan {{ $peminjaman->nomor_peminjaman }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Peminjaman Ruangan', 'url' => route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan' : 'dasbor.dosen.peminjaman-ruangan')],
            ['label' => $peminjaman->nomor_peminjaman]
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-stepper-peminjaman-ruangan :peminjaman="$peminjaman" />

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-5">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Informasi Reservasi Ruangan</span>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1 flex items-center gap-3">
                    <span>{{ $peminjaman->nomor_peminjaman }}</span>
                    <x-badge :status="$peminjaman->status?->value ?? (string)$peminjaman->status" :label="$peminjaman->status?->label() ?? ucfirst((string)$peminjaman->status)" :varian="$peminjaman->status?->varianBadge() ?? 'netral'" ukuran="md" />
                </h1>
                <p class="text-xs text-neutral-500 mt-1">Diajukan pada: {{ $peminjaman->created_at ? $peminjaman->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i') : '-' }} WITA</p>
            </div>

            <div class="flex items-center gap-2">
                <a 
                    href="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan' : 'dasbor.dosen.peminjaman-ruangan') }}"
                    class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white text-xs font-semibold hover:bg-[#E8E5DF] transition-all"
                >
                    &larr; Kembali ke Daftar
                </a>

                @if($peminjaman->dokumen_id && $peminjaman->dokumen && $peminjaman->dokumen->isSah())
                    <a 
                        href="{{ route('dokumen.unduh', $peminjaman->dokumen_id) }}" 
                        class="px-4 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#155227] transition-all inline-flex items-center gap-1.5 shadow-xs"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Unduh Lembar Disposisi</span>
                    </a>
                    <a 
                        href="{{ url('/verifikasi/'.$peminjaman->dokumen->token_qr) }}" 
                        target="_blank"
                        class="px-3 py-2.5 rounded-xl border border-[#1E6B37] text-[#1E6B37] bg-white text-xs font-semibold hover:bg-green-50 transition-all inline-flex items-center gap-1"
                    >
                        <span>Verifikasi QR</span>
                    </a>
                @endif

                @can('batalkan', $peminjaman)
                    <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.batalkan' : 'dasbor.dosen.peminjaman-ruangan.batalkan', $peminjaman->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan reservasi ini?');" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2.5 rounded-xl border border-[#F8B4B4] bg-[#FDE8E8] text-[#BB080B] text-xs font-bold hover:bg-[#BB080B] hover:text-white transition-all">
                            Batalkan Permohonan
                        </button>
                    </form>
                @endcan
            </div>
        </div>

        @if(session('status'))
            <x-alert tipe="sukses" :pesan="session('status')" />
        @endif

        @if($peminjaman->status === \App\Enums\StatusPeminjamanRuangan::PerluRevisi)
            <div class="p-4 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-3">
                <div>
                    <p class="text-xs font-bold">Permohonan perlu revisi berkas</p>
                    <p class="text-xs mt-1 whitespace-pre-line">{{ $peminjaman->alasan_penolakan ?: 'Silakan perbaiki berkas sesuai catatan verifikator.' }}</p>
                </div>
                <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.kirim-ulang' : 'dasbor.dosen.peminjaman-ruangan.kirim-ulang', $peminjaman->id) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    @if($peminjaman->nama_organisasi)
                        <div>
                            <label class="block text-xs font-semibold mb-1">Unggah ulang surat pengantar (opsional bila sudah benar)</label>
                            <input type="file" name="surat_pengantar" accept=".pdf,image/*" class="w-full p-2 rounded-xl border border-[#C9C5BE] bg-white text-xs">
                        </div>
                    @endif
                    <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-bold">
                        Kirim Ulang setelah Perbaikan
                    </button>
                </form>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Terjadi kesalahan validasi:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Grid 2 Kolom: Rincian Peminjaman (Kiri) & Linimasa Riwayat Status (Kanan) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Kolom Kiri: Rincian Peminjaman (7 Kolom) -->
            <div class="lg:col-span-7 space-y-6">
                <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE] pb-3">Rincian Fasilitas &amp; Waktu</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-neutral-500 font-medium block">Ruangan</span>
                            <span class="text-[#191919] font-bold text-sm">{{ $peminjaman->labelRuangan() }}</span>
                            <span class="text-[11px] text-neutral-500 block">Jenis: {{ $peminjaman->ruangan?->jenis?->label() ?? 'Fasilitas' }}</span>
                        </div>

                        <div class="sm:col-span-2">
                            <span class="text-neutral-500 font-medium block">Rentang Waktu Penggunaan</span>
                            <span class="text-[#191919] font-bold text-sm">{{ $peminjaman->labelRentang() }}</span>
                            <span class="text-[11px] text-neutral-500 block">Durasi: {{ $peminjaman->labelDurasi() }}</span>
                        </div>

                        <div>
                            <span class="text-neutral-500 font-medium block">Kategori Peminjam</span>
                            <span class="text-[#191919] font-semibold">{{ $peminjaman->nama_organisasi ? 'Organisasi Mahasiswa (Ormawa)' : 'Perorangan / Pribadi' }}</span>
                            @if($peminjaman->nama_organisasi)
                                <span class="text-[11px] text-[#BB080B] font-bold block">{{ $peminjaman->nama_organisasi }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#C9C5BE]/60 text-xs space-y-1">
                        <span class="text-neutral-500 font-medium block">Keperluan Kegiatan:</span>
                        <p class="text-[#191919] leading-relaxed whitespace-pre-line">{{ $peminjaman->keperluan }}</p>
                    </div>

                    @if(!empty($peminjaman->aset_terlampir))
                        <div class="pt-3 border-t border-[#C9C5BE]/60 text-xs space-y-2">
                            <span class="text-neutral-500 font-medium block">Inventaris Ruangan yang Otomatis Terpinjam:</span>
                            <div class="flex flex-wrap gap-2">
                                @foreach($peminjaman->aset_terlampir as $aset)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-[#F0EDE8] border border-[#C9C5BE] text-[11px] text-[#191919]">
                                        <span class="font-semibold">{{ $aset['nama'] ?? '-' }}</span>
                                        <span class="font-mono font-bold text-[#BB080B]">&times;{{ $aset['jumlah'] ?? 1 }}</span>
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if($peminjaman->suratPengantar)
                        <div class="pt-3 border-t border-[#C9C5BE]/60 text-xs">
                            <span class="text-neutral-500 font-medium block mb-2">Berkas Surat Pengantar Kegiatan:</span>
                            <a 
                                href="{{ route('berkas.unduh', $peminjaman->suratPengantar->id) }}"
                                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-all"
                            >
                                <svg class="w-4 h-4 text-[#BB080B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <span>{{ $peminjaman->suratPengantar->nama_asli }}</span>
                                <span class="text-[10px] text-neutral-500 font-mono">({{ round($peminjaman->suratPengantar->ukuran / 1024, 1) }} KB)</span>
                            </a>
                        </div>
                    @endif

                    @if($peminjaman->alasan_penolakan)
                        <div class="p-3.5 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs">
                            <span class="font-bold text-[#BB080B] block">Alasan Penolakan / Pembatalan:</span>
                            <p class="text-neutral-700 mt-0.5">{{ $peminjaman->alasan_penolakan }}</p>
                        </div>
                    @endif
                </div>

                @if(
                    ($peminjaman->user_id === auth()->id() || auth()->user()?->punyaPeran([\App\Enums\PeranKode::SuperAdmin, \App\Enums\PeranKode::AdminFakultas]))
                    && in_array($peminjaman->status, [
                        \App\Enums\StatusPeminjamanRuangan::Disetujui,
                        \App\Enums\StatusPeminjamanRuangan::Digunakan,
                        \App\Enums\StatusPeminjamanRuangan::MenungguVerifikasiSelesai,
                        \App\Enums\StatusPeminjamanRuangan::Selesai,
                    ], true)
                )
                    @php
                        $ruteSelfieSelesai = route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai' : 'dasbor.dosen.peminjaman-ruangan.selfie-selesai', $peminjaman->id);
                        $ruteBatalSelfieSelesai = route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.selfie-selesai.batal' : 'dasbor.dosen.peminjaman-ruangan.selfie-selesai.batal', $peminjaman->id);
                        $penilaianSelfie = is_array($peminjaman->penilaian_berkas) ? $peminjaman->penilaian_berkas : [];
                        $revisiSelfieSelesai = ($penilaianSelfie['selfie_selesai']['status'] ?? null) === 'revisi' ? ($penilaianSelfie['selfie_selesai']['catatan'] ?? null) : null;
                    @endphp
                    <div
                        class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-4 text-xs"
                        x-data="{ gantiSelesai: false }"
                    >
                        <div class="border-b border-[#C9C5BE] pb-3 flex items-center justify-between gap-2">
                            <div>
                                <h2 class="text-base font-bold text-[#191919]">Verifikasi Swafoto Penggunaan Ruangan</h2>
                                <p class="text-xs text-neutral-500 mt-0.5">Unggah foto swafoto di lokasi ruangan setelah selesai pemakaian fasilitas untuk verifikasi petugas.</p>
                            </div>
                            <x-badge :status="$peminjaman->status->value" :label="$peminjaman->status->label()" :varian="$peminjaman->status->varianBadge()" ukuran="sm" />
                        </div>

                        @if(in_array($peminjaman->status, [\App\Enums\StatusPeminjamanRuangan::Disetujui, \App\Enums\StatusPeminjamanRuangan::Digunakan], true))
                            @if($revisiSelfieSelesai)
                                <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-1">
                                    <span class="font-bold block">Swafoto Selesai Ditolak Petugas — Mohon Ambil Ulang</span>
                                    <p>{{ $revisiSelfieSelesai }}</p>
                                </div>
                            @endif

                            <x-kamera-swafoto
                                :action="$ruteSelfieSelesai"
                                tombol="Unggah Swafoto & Selesai Gunakan"
                                kelas-tombol="bg-[#BB080B] hover:bg-[#990609]"
                                petunjuk="Ambil swafoto di lokasi ruangan setelah kegiatan selesai."
                            />
                        @elseif($peminjaman->status === \App\Enums\StatusPeminjamanRuangan::MenungguVerifikasiSelesai)
                            <div class="p-3.5 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00]">
                                Swafoto selesai penggunaan telah berhasil diunggah. Saat ini menunggu verifikasi fisik oleh petugas sarpras atau Kepala Lab. Anda masih dapat mengganti atau membatalkan swafoto selesai sebelum diverifikasi.
                            </div>

                            @if($peminjaman->selfie_selesai_berkas_id)
                                <div class="p-4 rounded-2xl bg-[#F0EDE8]/40 border border-[#C9C5BE] space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-bold text-[#191919]">Swafoto Selesai Penggunaan Terunggah</span>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <button
                                                type="button"
                                                @click="gantiSelesai = !gantiSelesai"
                                                class="px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-all"
                                                x-text="gantiSelesai ? 'Tutup Form Ganti' : 'Ganti Swafoto Selesai'"
                                            ></button>
                                            <form method="POST" action="{{ $ruteBatalSelfieSelesai }}" onsubmit="return confirm('Batalkan swafoto selesai penggunaan ini agar bisa mengambil ulang foto?');" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-xl border border-[#F8B4B4] bg-[#FDE8E8] hover:bg-[#BB080B] hover:text-white text-xs font-semibold text-[#BB080B] transition-all">
                                                    Batalkan Swafoto Selesai
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                                        <a href="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" target="_blank" rel="noopener" class="block shrink-0">
                                            <img src="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" alt="Swafoto Selesai Penggunaan" class="max-h-40 w-auto rounded-xl border border-[#C9C5BE] bg-white object-contain">
                                        </a>
                                        <x-meta-swafoto :berkas="$peminjaman->selfieSelesai" />
                                    </div>
                                    <div x-show="gantiSelesai" x-cloak class="pt-3 border-t border-[#C9C5BE]">
                                        <x-kamera-swafoto
                                            :action="$ruteSelfieSelesai"
                                            tombol="Simpan Pengganti Swafoto Selesai"
                                            kelas-tombol="bg-[#BB080B] hover:bg-[#990609]"
                                            petunjuk="Ambil swafoto pengganti."
                                        />
                                    </div>
                                </div>
                            @endif
                        @elseif($peminjaman->selfie_selesai_berkas_id)
                            <div class="space-y-1.5">
                                <span class="font-semibold text-[#191919] block">Swafoto Selesai Penggunaan</span>
                                <a href="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" target="_blank" rel="noopener" class="block">
                                    <img src="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" alt="Swafoto Selesai Penggunaan" class="max-h-44 w-auto rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] object-contain">
                                </a>
                                <x-meta-swafoto :berkas="$peminjaman->selfieSelesai" />
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Kolom Kanan: Linimasa Perubahan Status (5 Kolom) -->
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE] pb-3">Riwayat Transisi Status</h2>

                    @if($riwayatStatus->isEmpty())
                        <p class="text-xs text-neutral-500">Belum ada riwayat tercatat.</p>
                    @else
                        <div class="space-y-4 relative before:absolute before:inset-0 before:left-3.5 before:w-0.5 before:bg-[#C9C5BE]/60">
                            @foreach($riwayatStatus as $r)
                                <div class="relative flex items-start gap-3 pl-1">
                                    <div class="w-6 h-6 rounded-full bg-[#F0EDE8] border border-[#C9C5BE] flex items-center justify-center shrink-0 z-10 text-[10px] font-bold text-[#BB080B]">
                                        &bull;
                                    </div>
                                    <div class="text-xs space-y-0.5 flex-1 bg-[#F0EDE8]/40 p-3 rounded-xl border border-[#C9C5BE]/50">
                                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                                            <x-badge :status="$r->ke" ukuran="sm" />
                                            <span class="text-[10px] text-neutral-500 font-mono">
                                                {{ $r->created_at ? $r->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i') : '-' }} WITA
                                            </span>
                                        </div>
                                        <p class="text-neutral-600">{{ $r->catatan ?? '-' }}</p>
                                        <span class="text-[10px] text-neutral-500 block">Oleh: {{ $r->pelaku?->nama ?? 'Sistem' }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
