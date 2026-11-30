<x-layouts.app>
    <x-slot:title>Pencatatan Prestasi Mahasiswa - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Mahasiswa', 'url' => route('dasbor')],
            ['label' => 'Prestasi Mahasiswa']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-5">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Portofolio Kejuaraan & Rekognisi</span>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1">Prestasi Mahasiswa</h1>
                <p class="text-xs sm:text-sm text-[#403E3B] mt-1">
                    Catat dan laporkan capaian kompetisi ilmiah, lomba minat bakat, dan penghargaan akademik untuk pelaporan resmi PD-DIKTI / SIMKATMAWA.
                </p>
            </div>
            <div>
                <a 
                    href="{{ route('dasbor.mahasiswa.prestasi.create') }}"
                    class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-all shadow-xs"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    <span>Ajukan Prestasi Baru</span>
                </a>
            </div>
        </div>

        @if(session('status'))
            <div class="p-4 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-[#1E6B37] text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Kartu Statistik -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-[#66625C] font-medium">Total Diajukan</span>
                <p class="text-2xl font-bold text-[#191919] mt-1">{{ $ringkasan['total'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-[#66625C] font-medium">Menunggu Verifikasi</span>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ $ringkasan['menunggu'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-[#66625C] font-medium">Disetujui</span>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $ringkasan['disetujui'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-[#66625C] font-medium">Perlu Perbaikan / Ditolak</span>
                <p class="text-2xl font-bold text-rose-600 mt-1">{{ $ringkasan['ditolak'] ?? 0 }}</p>
            </div>
        </div>

        <!-- Tabel Daftar Prestasi -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] shadow-xs overflow-hidden">
            <div class="p-4 border-b border-[#C9C5BE] flex items-center justify-between">
                <h2 class="text-sm font-bold text-[#191919]">Daftar Riwayat Prestasi Saya</h2>
            </div>

            @if($daftarPrestasi->isEmpty())
                <div class="p-12 text-center space-y-3">
                    <div class="w-12 h-12 rounded-full bg-[#F0EDE8] text-[#66625C] flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <h3 class="text-sm font-bold text-[#191919]">Belum Ada Catatan Prestasi</h3>
                    <p class="text-xs text-[#66625C] max-w-sm mx-auto">
                        Anda belum pernah melaporkan perolehan prestasi kejuaraan. Klik tombol di atas untuk mencatatkan prestasi Anda.
                    </p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-[#191919]">
                        <thead class="bg-[#F0EDE8] text-[#403E3B] uppercase text-[10px] tracking-wider border-b border-[#C9C5BE]">
                            <tr>
                                <th class="p-4">Kompetisi & Kegiatan</th>
                                <th class="p-4">Capaian</th>
                                <th class="p-4">Tingkat & Bidang</th>
                                <th class="p-4">Tanggal</th>
                                <th class="p-4">Status</th>
                                <th class="p-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#C9C5BE]">
                            @foreach($daftarPrestasi as $prestasi)
                                <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                    <td class="p-4">
                                        <p class="font-bold text-[#191919]">{{ $prestasi->nama_kompetisi }}</p>
                                        <p class="text-[11px] text-[#66625C] mt-0.5 line-clamp-1">{{ $prestasi->nama_kegiatan }}</p>
                                    </td>
                                    <td class="p-4 font-semibold text-[#BB080B]">
                                        {{ $prestasi->capaian }}
                                    </td>
                                    <td class="p-4">
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-medium bg-[#E8E5DF] text-[#191919]">
                                            {{ $prestasi->tingkat_prestasi?->label() }}
                                        </span>
                                        <p class="text-[10px] text-[#66625C] mt-1">{{ $prestasi->jenis_prestasi?->label() }}</p>
                                    </td>
                                    <td class="p-4 whitespace-nowrap text-[#66625C]">
                                        {{ $prestasi->tanggal_kompetisi?->format('d/m/Y') }}
                                    </td>
                                    <td class="p-4 whitespace-nowrap">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $prestasi->status?->badgeClass() }}">
                                            {{ $prestasi->status?->label() }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right whitespace-nowrap space-x-1">
                                        <a 
                                            href="{{ route('dasbor.mahasiswa.prestasi.show', $prestasi->id) }}"
                                            class="inline-flex items-center px-2.5 py-1.5 rounded-lg border border-[#C9C5BE] bg-white text-xs font-medium hover:bg-[#F0EDE8] transition-colors"
                                        >
                                            Detail
                                        </a>
                                        @if($prestasi->status === \App\Enums\StatusPrestasi::Ditolak)
                                            <a 
                                                href="{{ route('dasbor.mahasiswa.prestasi.edit', $prestasi->id) }}"
                                                class="inline-flex items-center px-2.5 py-1.5 rounded-lg bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-colors"
                                            >
                                                Perbaiki
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($daftarPrestasi->hasPages())
                    <div class="p-4 border-t border-[#C9C5BE]">
                        {{ $daftarPrestasi->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-layouts.app>
