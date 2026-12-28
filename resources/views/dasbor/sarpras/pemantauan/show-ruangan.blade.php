<x-layouts.app>
    <x-slot:title>Detail Pemantauan Ruangan: {{ $peminjaman->nomor_peminjaman }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Pemantauan Peminjaman', 'url' => route('dasbor.sarpras.pemantauan')],
            ['label' => $peminjaman->nomor_peminjaman]
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman 
            judul="Detail Peminjaman Ruangan"
        >
            <x-slot:aksi>
                @php
                    $userAksi = auth()->user();
                    $isKalabAksi = $userAksi && $userAksi->punyaPeran(\App\Enums\PeranKode::Dosen) && ! $userAksi->punyaPeran([\App\Enums\PeranKode::AdminFakultas, \App\Enums\PeranKode::SuperAdmin]);
                    $prefixBatalkan = $isKalabAksi ? 'dasbor.dosen.laboratorium' : 'dasbor.admin-fakultas.sarpras';
                @endphp
                <div class="flex flex-wrap items-center gap-2">
                    @if($peminjaman->dokumen_id)
                        <a 
                            href="{{ route('dokumen.unduh', $peminjaman->dokumen_id) }}" 
                            class="px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all flex items-center gap-2 shadow-xs"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span>Unduh Lembar Disposisi</span>
                        </a>
                    @endif
                    @can('batalkanOlehPetugas', $peminjaman)
                        <div x-data="{ buka: false }">
                            <button type="button" @click="buka = true" class="px-4 py-2.5 rounded-xl border border-[#BB080B] bg-[#FDE8E8] text-[#BB080B] hover:bg-[#BB080B] hover:text-white text-xs font-bold transition-all">
                                Batalkan Permohonan
                            </button>
                            <div x-show="buka" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50">
                                <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-xl space-y-4 border-2 border-[#BB080B]">
                                    <h3 class="text-sm font-bold text-[#BB080B]">Batalkan Permohonan Permanen</h3>
                                    <p class="text-xs text-neutral-600 leading-relaxed">
                                        Permohonan {{ $peminjaman->nomor_peminjaman }} akan berstatus <strong>Dibatalkan</strong>.
                                        @if($peminjaman->dokumen_id)
                                            Lembar disposisi ber-QR ikut dicabut permanen.
                                        @endif
                                        Tindakan ini tidak dapat dibatalkan.
                                    </p>
                                    <form method="POST" action="{{ route($prefixBatalkan.'.ruangan.batalkan', $peminjaman) }}" class="space-y-3">
                                        @csrf
                                        <textarea name="alasan_pembatalan" rows="3" required minlength="5" maxlength="1000" class="w-full p-2.5 rounded-xl border border-[#C9C5BE] text-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]" placeholder="Alasan pembatalan (wajib, min. 5 karakter)..."></textarea>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="buka = false" class="min-h-[40px] px-4 py-1.5 rounded-xl border border-[#C9C5BE] text-xs font-semibold">Tidak</button>
                                            <button type="submit" class="min-h-[40px] px-5 py-1.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold">Ya, Batalkan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endcan
                    <a 
                        href="{{ route('dasbor.sarpras.pemantauan') }}" 
                        class="px-4 py-2.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-all"
                    >
                        Kembali
                    </a>
                </div>
            </x-slot:aksi>
        </x-judul-halaman>

        <x-stepper-peminjaman-ruangan :peminjaman="$peminjaman" />

        @if(session('status'))
            <x-alert tipe="sukses" :pesan="session('status')" />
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

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Utama: Rincian Peminjaman -->
            <div class="lg:col-span-2 space-y-6">
                <div class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-4 shadow-xs">
                    <div class="flex items-center justify-between border-b border-[#E5E0D8] pb-4">
                        <div>
                            <span class="text-[11px] font-semibold text-neutral-500 uppercase tracking-wider">Nomor Peminjaman</span>
                            <div class="text-base font-mono font-bold text-[#191919]">{{ $peminjaman->nomor_peminjaman }}</div>
                        </div>
                        <x-lencana-status :status="$peminjaman->status" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-neutral-500 block">Ruangan</span>
                            <span class="font-bold text-[#191919] text-sm">{{ $peminjaman->labelRuangan() }}</span>
                            <span class="text-[11px] text-neutral-500 block">Kategori: {{ $peminjaman->ruangan?->jenis?->label() ?? 'Umum' }}</span>
                        </div>

                        <div class="sm:col-span-2">
                            <span class="text-neutral-500 block">Rentang Waktu &amp; Durasi</span>
                            <span class="font-bold text-[#191919] text-sm">{{ $peminjaman->labelRentang() }}</span>
                            <span class="font-semibold text-neutral-700 text-sm block">{{ $peminjaman->labelDurasi() }}</span>
                            @if($peminjaman->lewati_batas_jam)
                                <div class="mt-2 p-2.5 rounded-xl bg-status-warning-bg border border-status-warning-border text-status-warning text-xs font-medium">
                                    <strong>Peringatan Jadwal Khusus:</strong> {{ $peminjaman->catatan_lewati_batas ?: 'Di luar batas waktu yang disarankan (melewati pukul 18.00 WITA).' }}
                                </div>
                            @endif
                        </div>

                        <div>
                            <span class="text-neutral-500 block">Perkiraan Peserta</span>
                            <span class="font-bold text-[#191919]">{{ $peminjaman->jumlah_peserta ? $peminjaman->jumlah_peserta . ' orang' : '-' }}</span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-[#E5E0D8] text-xs">
                        <span class="text-neutral-500 block mb-1">Keperluan Penggunaan:</span>
                        <p class="p-3 rounded-2xl bg-[#F0EDE8]/40 border border-[#E5E0D8] text-[#191919] leading-relaxed">
                            {{ $peminjaman->keperluan }}
                        </p>
                    </div>

                    @if($peminjaman->nama_organisasi)
                        <div class="p-3.5 rounded-2xl bg-purple-50/60 border border-purple-200 text-xs text-purple-900 space-y-1">
                            <span class="font-bold block">Peminjaman atas nama Ormawa / Lembaga:</span>
                            <p>{{ $peminjaman->nama_organisasi }}</p>
                        </div>
                    @endif

                    @if($peminjaman->alasan_penolakan)
                        <div class="p-3.5 rounded-2xl bg-red-50 border border-red-200 text-xs text-[#BB080B] space-y-1">
                            <span class="font-bold block">Alasan Penolakan / Pembatalan:</span>
                            <p>{{ $peminjaman->alasan_penolakan }}</p>
                        </div>
                    @endif

                    @if($peminjaman->catatan_admin)
                        <div class="p-3.5 rounded-2xl bg-neutral-50 border border-[#E5E0D8] text-xs text-neutral-700 space-y-1">
                            <span class="font-bold block">Catatan Petugas:</span>
                            <p>{{ $peminjaman->catatan_admin }}</p>
                        </div>
                    @endif
                </div>

                <x-putusan-peminjaman :peminjaman="$peminjaman" jenis="ruangan" />

                <x-verifikasi-penggunaan-ruangan :peminjaman="$peminjaman" />

                @php
                    $tampilPanelVerifikasi = auth()->user()?->can('verifikasiSelesai', $peminjaman)
                        && in_array($peminjaman->status, [
                            \App\Enums\StatusPeminjamanRuangan::Disetujui,
                            \App\Enums\StatusPeminjamanRuangan::Digunakan,
                            \App\Enums\StatusPeminjamanRuangan::MenungguVerifikasiSelesai,
                        ], true);
                @endphp

                @if(! $tampilPanelVerifikasi)
                    <!-- Bukti Swafoto Peminjam -->
                    <div class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-4 shadow-xs">
                        <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Bukti Swafoto Penggunaan</h4>
                        <div class="space-y-1.5 text-xs">
                            <span class="font-semibold text-[#191919] block">Swafoto Selesai Penggunaan</span>
                            @if($peminjaman->selfie_selesai_berkas_id)
                                <a href="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" target="_blank" rel="noopener" class="block">
                                    <img src="{{ route('berkas.lihat', $peminjaman->selfie_selesai_berkas_id) }}" alt="Swafoto Selesai Penggunaan" class="max-h-56 w-auto rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] object-contain">
                                </a>
                                <x-meta-swafoto :berkas="$peminjaman->selfieSelesai" />
                            @else
                                <p class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-dashed border-[#C9C5BE] text-neutral-500">Belum diunggah</p>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Informasi Pemohon -->
                <div class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-3 shadow-xs">
                    <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Identitas Pemohon</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-neutral-500 block">Nama Lengkap</span>
                            <span class="font-bold text-[#191919]">{{ $peminjaman->user?->nama ?? '-' }}</span>
                        </div>
                        <div>
                            <span class="text-neutral-500 block">NIM / NIDN / Email</span>
                            <span class="font-mono text-[#191919]">{{ $peminjaman->user?->profilMahasiswa?->nim ?? $peminjaman->user?->profilDosen?->nidn ?? $peminjaman->user?->email }}</span>
                        </div>
                        <div>
                            <span class="text-neutral-500 block">Program Studi</span>
                            <span class="text-[#191919]">{{ $peminjaman->user?->profilMahasiswa?->prodi?->nama ?? $peminjaman->user?->profilDosen?->prodi?->nama ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Samping: Linimasa Audit Trail Status -->
            <div class="space-y-6">
                <div class="p-6 rounded-3xl bg-white border border-[#E5E0D8] shadow-xs space-y-4">
                    <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider flex items-center gap-2">
                        <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Riwayat Status (Audit Trail)</span>
                    </h4>

                    <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-[#E5E0D8]">
                        @forelse($riwayat as $r)
                            @php
                                $statusRiwayat = \App\Enums\StatusPeminjamanRuangan::tryFrom((string) $r->ke);
                            @endphp
                            <div class="relative text-xs space-y-1">
                                <div class="absolute -left-6 top-1 w-2.5 h-2.5 rounded-full bg-[#BB080B] ring-4 ring-white"></div>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <x-badge :status="$r->ke" :label="$statusRiwayat?->label()" :varian="$statusRiwayat?->varianBadge()" ukuran="sm" />
                                    <span class="text-[10px] text-neutral-400 font-mono">{{ $r->created_at ? $r->created_at->format('d/m/Y H:i') : '-' }}</span>
                                </div>
                                <div class="text-[11px] text-neutral-600 font-medium">
                                    Oleh: {{ $r->pelaku?->nama ?? 'Sistem Otomatis' }}
                                </div>
                                @if($r->catatan)
                                    <p class="text-[11px] text-neutral-500 bg-[#F0EDE8]/40 p-2 rounded-xl mt-1">
                                        {{ $r->catatan }}
                                    </p>
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-neutral-400">Belum ada riwayat tercatat.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
