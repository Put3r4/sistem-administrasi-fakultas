<x-layouts.app>
    <x-slot:title>Detail Peminjaman Inventaris {{ $peminjaman->nomor_peminjaman }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Peminjaman Inventaris', 'url' => route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-inventaris' : 'dasbor.dosen.peminjaman-inventaris')],
            ['label' => $peminjaman->nomor_peminjaman]
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-stepper-peminjaman-inventaris :peminjaman="$peminjaman" />

        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-5">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Informasi Peminjaman Inventaris</span>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1 flex items-center gap-3">
                    <span>{{ $peminjaman->nomor_peminjaman }}</span>
                    <x-badge :status="$peminjaman->status?->value ?? (string)$peminjaman->status" :label="$peminjaman->status?->label() ?? ucfirst((string)$peminjaman->status)" :varian="$peminjaman->status?->varianBadge() ?? 'netral'" ukuran="md" />
                </h1>
                <p class="text-xs text-neutral-500 mt-1">Diajukan pada: {{ $peminjaman->created_at ? $peminjaman->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i') : '-' }} WITA</p>
            </div>

            <div class="flex items-center gap-2">
                <a 
                    href="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-inventaris' : 'dasbor.dosen.peminjaman-inventaris') }}"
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
                    <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-inventaris.batalkan' : 'dasbor.dosen.peminjaman-inventaris.batalkan', $peminjaman->id) }}" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan peminjaman inventaris ini?');" class="inline">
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

        @if($peminjaman->status === \App\Enums\StatusPeminjamanInventaris::PerluRevisi)
            <div class="p-4 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] space-y-3">
                <div>
                    <p class="text-xs font-bold">Permohonan perlu revisi berkas</p>
                    <p class="text-xs mt-1 whitespace-pre-line">{{ $peminjaman->alasan_penolakan ?: 'Silakan perbaiki berkas sesuai catatan verifikator.' }}</p>
                </div>
                <form method="POST" action="{{ route($peran === 'mahasiswa' ? 'dasbor.mahasiswa.peminjaman-inventaris.kirim-ulang' : 'dasbor.dosen.peminjaman-inventaris.kirim-ulang', $peminjaman->id) }}" enctype="multipart/form-data" class="space-y-3">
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

        <!-- Grid Rincian & Linimasa -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Kolom Kiri: Rincian Barang & Pengajuan (7 Kolom) -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Info Umum -->
                <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE] pb-3">Informasi Jadwal &amp; Keperluan</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <span class="text-neutral-500 font-medium block">Tanggal Pinjam</span>
                            <span class="text-[#191919] font-bold text-sm">{{ $peminjaman->tanggal_pinjam ? $peminjaman->tanggal_pinjam->format('d/m/Y') : '-' }}</span>
                        </div>

                        <div>
                            <span class="text-neutral-500 font-medium block">Rencana Pengembalian</span>
                            <span class="text-[#191919] font-bold text-sm">{{ $peminjaman->rencana_kembali ? $peminjaman->rencana_kembali->format('d/m/Y') : '-' }}</span>
                        </div>

                        <div>
                            <span class="text-neutral-500 font-medium block">Realisasi Pengembalian</span>
                            <span class="text-[#191919] font-medium">{{ $peminjaman->tanggal_realisasi_kembali ? $peminjaman->tanggal_realisasi_kembali->setTimezone('Asia/Makassar')->format('d/m/Y H:i') . ' WITA' : 'Belum dikembalikan' }}</span>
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
                        <span class="text-neutral-500 font-medium block">Keperluan:</span>
                        <p class="text-[#191919] leading-relaxed whitespace-pre-line">{{ $peminjaman->keperluan }}</p>
                    </div>

                    @if($peminjaman->suratPengantar)
                        <div class="pt-3 border-t border-slate-warm/60 text-xs space-y-2">
                            <span class="text-carbon-muted font-medium block">Berkas Surat Pengantar Kegiatan:</span>
                            <div class="space-y-2 rounded-md border border-slate-subtle bg-carrara/50 p-3 text-carbon-muted">
                                <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                                    <span class="font-medium text-carbon break-all">{{ $peminjaman->suratPengantar->nama_asli }}</span>
                                    <span class="font-mono text-carbon-muted tabular-nums">({{ round($peminjaman->suratPengantar->ukuran / 1024, 1) }} KB)</span>
                                </div>
                                <x-aksi-berkas
                                    :lihat-url="route('berkas.lihat', $peminjaman->suratPengantar->id)"
                                    :unduh-url="route('berkas.unduh', $peminjaman->suratPengantar->id)"
                                    label-lihat="Lihat Berkas"
                                />
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Tabel Rincian Barang yang Dipinjam -->
                <div class="bg-white rounded-3xl border border-[#C9C5BE] p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-bold text-[#191919] border-b border-[#C9C5BE] pb-3">Daftar Barang Inventaris</h2>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#F0EDE8] border-b border-[#C9C5BE] text-[11px] font-bold text-neutral-600 uppercase">
                                <tr>
                                    <th class="p-3">Kode &amp; Nama Barang</th>
                                    <th class="p-3 text-center">Jumlah</th>
                                    <th class="p-3">Kondisi Awal</th>
                                    <th class="p-3">Kondisi Akhir</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#C9C5BE]/60">
                                @foreach($peminjaman->details as $d)
                                    <tr>
                                        <td class="p-3">
                                            <p class="font-bold text-[#191919]">{{ $d->inventaris?->nama ?? '-' }}</p>
                                            <span class="text-[10px] text-neutral-500 font-mono">{{ $d->inventaris?->kode ?? '-' }}</span>
                                            <div class="mt-1.5">
                                                @if($d->kelengkapan->isNotEmpty())
                                                    <button
                                                        type="button"
                                                        onclick="window.dispatchEvent(new CustomEvent('buka-modal-kelengkapan-detail-{{ $d->id }}'))"
                                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-[#F0EDE8] hover:bg-[#E8E5DF] text-[11px] font-semibold text-[#191919] transition-all"
                                                    >
                                                        Lihat Kelengkapan ({{ $d->kelengkapan->count() }})
                                                    </button>
                                                @else
                                                    <span class="text-[10px] text-neutral-400">Tanpa kelengkapan tambahan</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="p-3 text-center font-bold">
                                            {{ $d->jumlah_pinjam }} Unit
                                        </td>
                                        <td class="p-3 text-neutral-600">
                                            {{ $d->kondisi_awal ?? 'Baik' }}
                                        </td>
                                        <td class="p-3 text-neutral-600 space-y-0.5">
                                            @php
                                                $kelRusak = $d->kelengkapan->where('kondisi_kembali', 'rusak');
                                                $kelHilang = $d->kelengkapan->where('kondisi_kembali', 'hilang');
                                            @endphp
                                            <div>{{ $d->kondisi_akhir ?? 'Menunggu pengembalian' }}</div>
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
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @foreach($peminjaman->details as $d)
                        @if($d->kelengkapan->isNotEmpty())
                            <x-modal-kelengkapan
                                :nama="'kelengkapan-detail-'.$d->id"
                                :judul="'Kelengkapan: '.($d->inventaris?->nama ?? 'Barang')"
                                :items="$d->kelengkapan"
                                :tampil-kondisi="true"
                            />
                        @endif
                    @endforeach
                </div>

                @include('dasbor.pemohon.peminjaman-inventaris._swafoto')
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
