<x-layouts.app>
    <x-slot:title>Detail Pemantauan Inventaris: {{ $peminjaman->nomor_peminjaman }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Pemantauan Peminjaman', 'url' => route('dasbor.sarpras.pemantauan')],
            ['label' => $peminjaman->nomor_peminjaman]
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman 
            judul="Detail Sirkulasi Peminjaman Inventaris"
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
                            href="{{ route('dokumen.lihat', $peminjaman->dokumen_id) }}" 
                            target="_blank"
                            rel="noopener"
                            class="px-4 py-2.5 rounded-xl border border-[#BB080B] bg-white hover:bg-[#FDE8E8] text-[#BB080B] text-xs font-semibold transition-all flex items-center gap-2 shadow-xs"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>Lihat</span>
                        </a>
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
                                        Stok barang yang masih tertahan akan dipulihkan. Tindakan ini tidak dapat dibatalkan.
                                    </p>
                                    <form method="POST" action="{{ route($prefixBatalkan.'.inventaris.batalkan', $peminjaman) }}" class="space-y-3">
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

        <x-stepper-peminjaman-inventaris :peminjaman="$peminjaman" />

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Utama: Rincian Peminjaman & Barang -->
            <div class="lg:col-span-2 space-y-6">
                <div class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-4 shadow-xs">
                    <div class="flex items-center justify-between border-b border-[#E5E0D8] pb-4">
                        <div>
                            <span class="text-[11px] font-semibold text-neutral-500 uppercase tracking-wider">Nomor Peminjaman</span>
                            <div class="text-base font-mono font-bold text-[#191919]">{{ $peminjaman->nomor_peminjaman }}</div>
                        </div>
                        <x-lencana-status :status="$peminjaman->status" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                        <div>
                            <span class="text-neutral-500 block">Tanggal Pinjam</span>
                            <span class="font-bold text-[#191919] text-sm">{{ $peminjaman->tanggal_pinjam ? \Carbon\Carbon::parse($peminjaman->tanggal_pinjam)->format('d/m/Y') : '-' }}</span>
                        </div>

                        <div>
                            <span class="text-neutral-500 block">Rencana Pengembalian</span>
                            <span class="font-bold text-[#191919] text-sm {{ $peminjaman->status->value === 'terlambat' ? 'text-[#BB080B]' : '' }}">
                                {{ $peminjaman->rencana_kembali ? \Carbon\Carbon::parse($peminjaman->rencana_kembali)->format('d/m/Y') : '-' }}
                            </span>
                        </div>

                        <div>
                            <span class="text-neutral-500 block">Realisasi Pengembalian</span>
                            <span class="font-bold text-green-700 text-sm">
                                {{ $peminjaman->tanggal_realisasi_kembali ? \Carbon\Carbon::parse($peminjaman->tanggal_realisasi_kembali)->format('d/m/Y H:i') : '-' }}
                            </span>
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
                </div>

                <!-- Tabel Rincian Barang Inventaris & Hasil Inspeksi -->
                <div class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-4 shadow-xs">
                    <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Rincian Barang & Hasil Inspeksi Fisik</h4>

                    <x-tabel>
                        <x-slot:header>
                            <tr>
                                <th class="px-4 py-2.5 text-left">Barang</th>
                                <th class="px-4 py-2.5 text-left">Lokasi</th>
                                <th class="px-4 py-2.5 text-center">Pinjam</th>
                                <th class="px-4 py-2.5 text-center">Layak</th>
                                <th class="px-4 py-2.5 text-center">Rusak</th>
                                <th class="px-4 py-2.5 text-center">Hilang</th>
                                <th class="px-4 py-2.5 text-left">Kondisi / Catatan</th>
                            </tr>
                        </x-slot:header>

                        @foreach($peminjaman->details as $d)
                            <tr class="hover:bg-[#F0EDE8]/40 transition-colors text-xs">
                                <td class="px-4 py-3 font-semibold text-[#191919]">
                                    <div>{{ $d->inventaris?->nama ?? '-' }}</div>
                                    <div class="text-[10px] font-mono text-neutral-400">{{ $d->inventaris?->kode ?? '-' }}</div>
                                    @if($d->kelengkapan->isNotEmpty())
                                        <ul class="mt-1.5 space-y-0.5 text-[11px] font-normal text-neutral-600">
                                            @foreach($d->kelengkapan as $k)
                                                <li>
                                                    + {{ $k->nama }} x{{ $k->jumlah }}
                                                    @if($k->kondisi_keluar)
                                                        <span class="text-carbon-muted">(Keluar: {{ \App\Models\KelengkapanPeminjamanInventaris::labelKondisiKeluar($k->kondisi_keluar) }})</span>
                                                    @endif
                                                    @if($k->kondisi_kembali)
                                                        <span class="font-semibold {{ $k->kondisi_kembali === 'kembali' ? 'text-status-success' : ($k->kondisi_kembali === 'rusak' ? 'text-status-warning' : 'text-milano') }}">({{ ucfirst($k->kondisi_kembali) }})</span>
                                                    @endif
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-neutral-600">
                                    {{ $d->inventaris?->ruangan?->nama ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-center font-bold font-mono text-[#191919]">
                                    {{ $d->jumlah_pinjam }}
                                </td>
                                <td class="px-4 py-3 text-center font-bold font-mono text-green-700">
                                    {{ $d->jumlah_kembali_layak ?? '-' }}
                                </td>
                                <td class="px-4 py-3 text-center font-bold font-mono {{ ($d->jumlah_rusak ?? 0) > 0 ? 'text-amber-700 font-bold' : 'text-neutral-400' }}">
                                    {{ $d->jumlah_rusak ?? 0 }}
                                </td>
                                <td class="px-4 py-3 text-center font-bold font-mono {{ ($d->jumlah_hilang ?? 0) > 0 ? 'text-red-700 font-bold' : 'text-neutral-400' }}">
                                    {{ $d->jumlah_hilang ?? 0 }}
                                </td>
                                <td class="px-4 py-3 text-neutral-700 space-y-0.5">
                                    @php
                                        $kelRusak = $d->kelengkapan->where('kondisi_kembali', 'rusak');
                                        $kelHilang = $d->kelengkapan->where('kondisi_kembali', 'hilang');
                                    @endphp
                                    @if($d->kondisi_akhir)
                                        <div class="font-medium">{{ $d->kondisi_akhir }}</div>
                                    @endif
                                    @if($kelRusak->isNotEmpty())
                                        <div class="text-[11px] font-medium text-status-warning">
                                            Kelengkapan rusak: {{ $kelRusak->map(fn ($k) => $k->nama.' (x'.$k->jumlah.')')->implode(', ') }}
                                        </div>
                                    @endif
                                    @if($kelHilang->isNotEmpty())
                                        <div class="text-[11px] font-medium text-milano">
                                            Kelengkapan hilang: {{ $kelHilang->map(fn ($k) => $k->nama.' (x'.$k->jumlah.')')->implode(', ') }}
                                        </div>
                                    @endif
                                    <div class="text-[10px] text-neutral-400">Awal: {{ $d->kondisi_awal ?? 'Baik' }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </x-tabel>
                </div>

                <x-putusan-peminjaman :peminjaman="$peminjaman" jenis="inventaris" />

                <x-verifikasi-pengembalian-inventaris :peminjaman="$peminjaman" />

                <!-- Bukti Swafoto Peminjam -->
                <div class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-4 shadow-xs">
                    <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Bukti Swafoto Peminjam</h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        @foreach([
                            ['Swafoto Pengajuan', $peminjaman->selfie_mulai_berkas_id, $peminjaman->selfieMulai],
                            ['Swafoto Pengembalian', $peminjaman->selfie_selesai_berkas_id, $peminjaman->selfieSelesai],
                        ] as [$labelFoto, $idFoto, $berkasFoto])
                            <div class="space-y-1.5">
                                <span class="font-semibold text-[#191919] block">{{ $labelFoto }}</span>
                                @if($idFoto)
                                    <a href="{{ route('berkas.lihat', $idFoto) }}" target="_blank" rel="noopener" class="block">
                                        <img src="{{ route('berkas.lihat', $idFoto) }}" alt="Swafoto {{ $labelFoto }}" class="max-h-56 w-auto rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] object-contain">
                                    </a>
                                    <x-meta-swafoto :berkas="$berkasFoto" />
                                @else
                                    <p class="p-3 rounded-xl bg-[#F0EDE8]/40 border border-dashed border-[#C9C5BE] text-neutral-500">Belum diunggah</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Catatan Sirkulasi Petugas -->
                <div class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-4 shadow-xs">
                    <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Catatan Petugas Sirkulasi</h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/30 border border-[#E5E0D8] space-y-1">
                            <span class="font-bold text-[#191919] block">Serah Terima:</span>
                            <div class="text-neutral-600">Petugas: <span class="font-medium text-[#191919]">{{ $peminjaman->petugasSerahTerima?->nama ?? '-' }}</span></div>
                            <div class="text-neutral-600">Waktu: <span class="font-mono">{{ $peminjaman->diserahkan_pada ? \Carbon\Carbon::parse($peminjaman->diserahkan_pada)->format('d/m/Y H:i') : '-' }}</span></div>
                            @if($peminjaman->catatan_serah_terima)
                                <p class="text-[11px] text-neutral-500 mt-1 italic">"{{ $peminjaman->catatan_serah_terima }}"</p>
                            @endif
                        </div>

                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/30 border border-[#E5E0D8] space-y-1">
                            <span class="font-bold text-[#191919] block">Pengembalian:</span>
                            <div class="text-neutral-600">Petugas: <span class="font-medium text-[#191919]">{{ $peminjaman->petugasPengembalian?->nama ?? '-' }}</span></div>
                            <div class="text-neutral-600">Waktu: <span class="font-mono">{{ $peminjaman->tanggal_realisasi_kembali ? \Carbon\Carbon::parse($peminjaman->tanggal_realisasi_kembali)->format('d/m/Y H:i') : '-' }}</span></div>
                            @if($peminjaman->catatan_pengembalian)
                                <p class="text-[11px] text-neutral-500 mt-1 italic">"{{ $peminjaman->catatan_pengembalian }}"</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Samping: Linimasa Audit Trail Status -->
            <div class="space-y-6">
                <!-- Informasi Pemohon -->
                <div class="p-6 rounded-3xl bg-white border border-[#E5E0D8] space-y-3 shadow-xs">
                    <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider">Identitas Pemohon</h4>
                    <div class="space-y-2 text-xs">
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

                <!-- Linimasa Audit Trail -->
                <div class="p-6 rounded-3xl bg-white border border-[#E5E0D8] shadow-xs space-y-4">
                    <h4 class="text-xs font-bold text-[#191919] uppercase tracking-wider flex items-center gap-2">
                        <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Riwayat Status (Audit Trail)</span>
                    </h4>

                    <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-[#E5E0D8]">
                        @forelse($riwayat as $r)
                            <div class="relative text-xs space-y-1">
                                <div class="absolute -left-6 top-1 w-2.5 h-2.5 rounded-full bg-[#BB080B] ring-4 ring-white"></div>
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <x-badge :status="$r->ke" ukuran="sm" />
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
