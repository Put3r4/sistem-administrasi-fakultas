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

                @if($peminjaman->status === \App\Enums\StatusPeminjamanRuangan::Diajukan)
                    <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-ruangan.batalkan' : 'dasbor.dosen.peminjaman-ruangan.batalkan', $peminjaman->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan permohonan reservasi ini?');" class="inline">
                        @csrf
                        <button type="submit" class="px-4 py-2.5 rounded-xl border border-[#F8B4B4] bg-[#FDE8E8] text-[#BB080B] text-xs font-bold hover:bg-[#BB080B] hover:text-white transition-all">
                            Batalkan Permohonan
                        </button>
                    </form>
                @endif
            </div>
        </div>

        @if(session('status'))
            <x-alert tipe="sukses" :pesan="session('status')" />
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
                            <span class="text-[#191919] font-bold text-sm">{{ $peminjaman->ruangan?->nama ?? '-' }}</span>
                            <span class="text-[11px] text-neutral-500 block">Jenis: {{ $peminjaman->ruangan?->jenis?->label() ?? 'Fasilitas' }}</span>
                        </div>

                        <div>
                            <span class="text-neutral-500 font-medium block">Tanggal Penggunaan</span>
                            <span class="text-[#191919] font-bold text-sm">{{ $peminjaman->tanggal_pinjam ? $peminjaman->tanggal_pinjam->format('d/m/Y') : '-' }}</span>
                        </div>

                        <div>
                            <span class="text-neutral-500 font-medium block">Rentang Jam (WITA)</span>
                            <span class="text-[#191919] font-mono font-bold">{{ substr($peminjaman->jam_mulai, 0, 5) }} - {{ substr($peminjaman->jam_selesai, 0, 5) }} WITA</span>
                            <span class="text-[11px] text-neutral-500 block">Durasi: {{ $peminjaman->durasi_menit }} Menit</span>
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
                                        <div class="flex items-center justify-between">
                                            <span class="font-bold uppercase text-[11px] text-[#191919]">
                                                {{ $r->ke }}
                                            </span>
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
