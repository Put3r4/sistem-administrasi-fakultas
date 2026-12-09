@php
    $isDosen = $isDosen ?? false;
    $rutePrefix = $rutePrefix ?? ($isDosen ? 'dasbor.dosen' : 'dasbor.mahasiswa');
    $ruteDaftar = $ruteDaftar ?? ($isDosen ? 'dasbor.dosen.pengajuan' : 'dasbor.mahasiswa.layanan-saya');
    $ruteKatalog = $ruteKatalog ?? ($isDosen ? 'dasbor.dosen.ajukan' : 'layanan');
    $judulHalaman = $isDosen ? 'Pengajuan Saya' : 'Layanan Saya';
@endphp
<x-layouts.app>
    <x-slot:title>{{ $judulHalaman }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => $judulHalaman]
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <!-- Header Halaman & Aksi Cepat -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-5">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">
                    {{ $isDosen ? 'Portal Pelayanan Dosen' : 'Portal Pelayanan Mahasiswa' }}
                </span>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1">{{ $judulHalaman }}</h1>
                <p class="text-xs sm:text-sm text-neutral-600 mt-1">
                    @if($isDosen)
                        Pantau status permohonan Surat Tugas Dosen (STD) dan pengajuan administrasi kelembagaan Anda.
                    @else
                        Pantau status verifikasi berkas permohonan surat keterangan aktif kuliah, izin riset, dan administrasi akademik Anda.
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a 
                    href="{{ route($ruteKatalog) }}" 
                    class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Ajukan Layanan Baru</span>
                </a>
            </div>
        </div>

        <!-- Ringkasan Statistik -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Total Pengajuan</span>
                <p class="text-2xl font-bold text-[#191919] mt-1 tabular-nums">{{ $statistik['total'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Sedang Diproses</span>
                <p class="text-2xl font-bold text-[#1B4D89] mt-1 tabular-nums">{{ $statistik['berjalan'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Perlu Perbaikan</span>
                <p class="text-2xl font-bold text-[#945B00] mt-1 tabular-nums">{{ $statistik['perlu_revisi'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Dokumen Diterbitkan</span>
                <p class="text-2xl font-bold text-[#1E6B37] mt-1 tabular-nums">{{ $statistik['selesai'] ?? 0 }}</p>
            </div>
        </div>

        <!-- Filter & Pencarian -->
        <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
            <form method="GET" action="{{ route($ruteDaftar) }}" class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
                <input type="hidden" name="status" value="{{ $statusAktif }}">
                <div class="relative flex-1 max-w-md">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-neutral-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input 
                        type="text" 
                        name="q" 
                        value="{{ $kataKunci ?? '' }}" 
                        placeholder="Cari nomor tiket (FRS-2026-...) atau layanan..." 
                        class="w-full min-h-[44px] pl-9 pr-4 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] placeholder:text-neutral-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>

                <!-- Tombol Filter Status -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
                    @php
                        $opsiStatus = [
                            'semua' => 'Semua',
                            'Diajukan' => 'Diajukan',
                            'Dalam Verifikasi' => 'Dalam Verifikasi',
                            'Perlu Revisi' => 'Perlu Revisi',
                            'Diterbitkan' => 'Diterbitkan',
                            'Dibatalkan' => 'Dibatalkan',
                        ];
                    @endphp
                    @foreach($opsiStatus as $key => $label)
                        <button 
                            type="submit" 
                            name="status" 
                            value="{{ $key }}"
                            onclick="const h = this.form.querySelector('input[name=status]'); if (h) h.disabled = true;"
                            class="min-h-[38px] px-3.5 py-1.5 rounded-xl text-xs font-medium whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ ($statusAktif === $key) ? 'bg-[#BB080B] text-white font-semibold' : 'bg-[#F0EDE8] text-neutral-700 hover:bg-[#E8E5DF]' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </form>
        </div>

        <!-- Tabel Daftar Permohonan -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-neutral-600">
                    <thead class="bg-[#F0EDE8] text-[#191919] font-bold uppercase tracking-wider text-[11px] border-b border-[#C9C5BE]">
                        <tr>
                            <th scope="col" class="py-3 px-4">Nomor Tiket</th>
                            <th scope="col" class="py-3 px-4">Nama Layanan</th>
                            <th scope="col" class="py-3 px-4">Tanggal Pengajuan</th>
                            <th scope="col" class="py-3 px-4">Status Permohonan</th>
                            <th scope="col" class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/60">
                        @forelse($daftarPengajuan as $p)
                            <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-[#191919]">
                                    @if($p->nomor_tiket)
                                        {{ $p->nomor_tiket }}
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-semibold bg-neutral-200 text-neutral-600">
                                            DRAF
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 font-medium text-[#191919]">
                                    <div class="font-semibold">{{ $p->layanan?->nama ?? 'Layanan FRS' }}</div>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    {{ $p->created_at ? $p->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    @php $badgeBaris = $p->badgeStatusTampilan(); @endphp
                                    <x-badge :status="$p->status->value" :label="$badgeBaris['label']" :varian="$badgeBaris['varian']" />
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap space-x-2">
                                    @if($p->status->value === 'Draf')
                                        <a 
                                            href="{{ route($rutePrefix . '.ajukan.edit', ['layanan' => $p->layanan->slug, 'pengajuan' => $p->id]) }}" 
                                            class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#1B4D89] text-white hover:bg-[#153D6D] transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1B4D89]"
                                        >
                                            <span>Lanjutkan</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        </a>
                                    @else
                                        <a 
                                            href="{{ route($rutePrefix . '.pengajuan.show', $p->id) }}" 
                                            class="min-h-[44px] inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-medium border border-[#C9C5BE] bg-white text-[#191919] hover:bg-[#E8E5DF] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        >
                                            <span>Buka Detail</span>
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-12 text-center text-neutral-500">
                                    <div class="max-w-sm mx-auto space-y-3">
                                        <div class="w-10 h-10 rounded-full bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center mx-auto">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        </div>
                                        <p class="font-medium text-[#191919]">Belum ada permohonan layanan</p>
                                        <p class="text-xs text-neutral-500">
                                            Anda belum pernah mengajukan permohonan surat atau berkas pada periode ini.
                                        </p>
                                        <a 
                                            href="{{ route($ruteKatalog) }}" 
                                            class="min-h-[44px] inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-semibold hover:bg-[#990609] transition-all shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                        >
                                            Pilih Layanan di Katalog
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Paginasi -->
            @if($daftarPengajuan->hasPages())
                <div class="p-4 border-t border-[#C9C5BE]">
                    {{ $daftarPengajuan->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
