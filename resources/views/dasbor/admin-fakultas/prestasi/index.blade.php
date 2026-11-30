<x-layouts.app>
    <x-slot:title>Verifikasi Prestasi Mahasiswa - Admin Fakultas FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Admin Fakultas', 'url' => route('dasbor')],
            ['label' => 'Verifikasi Prestasi Mahasiswa']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-5">
            <div>
                <span class="text-xs font-bold tracking-wider uppercase text-[#BB080B]">Administrasi & SIMKATMAWA</span>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight mt-1">Verifikasi Prestasi Mahasiswa</h1>
                <p class="text-xs sm:text-sm text-[#403E3B] mt-1">
                    Validasi keabsahan piagam dan sertifikat kejuaraan mahasiswa FRS UTS untuk pelaporan PD-DIKTI / SIMKATMAWA.
                </p>
            </div>
            <div>
                <a 
                    href="{{ route('dasbor.admin-fakultas.prestasi.ekspor', ['prodi_id' => request('prodi_id'), 'tingkat' => request('tingkat')]) }}"
                    class="min-h-[44px] inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-[#1E6B37] text-white text-xs font-bold hover:bg-[#155229] transition-all shadow-xs"
                    title="Ekspor hanya memuat prestasi yang telah disetujui sah"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Ekspor Spreadsheet (.xlsx)</span>
                </a>
            </div>
        </div>

        @if(session('status'))
            <div class="p-4 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-[#1E6B37] text-xs font-medium flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Kartu Ringkasan -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-[#66625C] font-medium">Total Prestasi</span>
                <p class="text-2xl font-bold text-[#191919] mt-1">{{ $ringkasan['total'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-[#66625C] font-medium">Menunggu Verifikasi</span>
                <p class="text-2xl font-bold text-amber-600 mt-1">{{ $ringkasan['menunggu'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-[#66625C] font-medium">Disetujui Sah</span>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $ringkasan['disetujui'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-[#66625C] font-medium">Ditolak</span>
                <p class="text-2xl font-bold text-rose-600 mt-1">{{ $ringkasan['ditolak'] ?? 0 }}</p>
            </div>
        </div>

        <!-- Tab Navigasi Status Prestasi (Bawaan: Disetujui Sah) -->
        @php
            $statusTab = $statusAktif ?? \App\Enums\StatusPrestasi::Disetujui->value;
            $tabsPrestasi = [
                \App\Enums\StatusPrestasi::Disetujui->value => ['label' => 'Disetujui Sah', 'jumlah' => $ringkasan['disetujui'] ?? 0],
                \App\Enums\StatusPrestasi::Menunggu->value => ['label' => 'Menunggu Verifikasi', 'jumlah' => $ringkasan['menunggu'] ?? 0],
                \App\Enums\StatusPrestasi::Ditolak->value => ['label' => 'Ditolak', 'jumlah' => $ringkasan['ditolak'] ?? 0],
            ];
        @endphp
        <div class="flex flex-wrap items-center gap-2 border-b border-[#C9C5BE] pb-3">
            @foreach($tabsPrestasi as $kodeStatus => $infoTab)
                @php $aktif = $statusTab === $kodeStatus; @endphp
                <a
                    href="{{ route('dasbor.admin-fakultas.prestasi', array_filter(['status' => $kodeStatus, 'prodi_id' => request('prodi_id'), 'q' => request('q'), 'tingkat' => request('tingkat')])) }}"
                    class="min-h-[40px] inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold transition-all {{ $aktif ? 'bg-[#BB080B] text-white shadow-xs' : 'bg-white border border-[#C9C5BE] text-[#191919] hover:bg-[#F0EDE8]' }}"
                >
                    <span>{{ $infoTab['label'] }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums {{ $aktif ? 'bg-white/20 text-white' : 'bg-[#F0EDE8] text-[#403E3B]' }}">
                        {{ $infoTab['jumlah'] }}
                    </span>
                </a>
            @endforeach
        </div>

        <!-- Filter & Pencarian -->
        <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
            <form method="GET" action="{{ route('dasbor.admin-fakultas.prestasi') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="hidden" name="status" value="{{ $statusTab }}">
                <div class="lg:col-span-2 relative">
                    <input 
                        type="text" 
                        name="q" 
                        value="{{ request('q') }}" 
                        placeholder="Cari mahasiswa, NIM, atau kompetisi..." 
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
                <div>
                    <select 
                        name="prodi_id" 
                        onchange="this.form.submit()"
                        class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <option value="">Semua Program Studi</option>
                        @foreach($daftarProdi as $p)
                            <option value="{{ $p->id }}" {{ (string)request('prodi_id') === (string)$p->id ? 'selected' : '' }}>
                                {{ $p->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <select 
                        name="status" 
                        onchange="this.form.submit()"
                        class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        @foreach(\App\Enums\StatusPrestasi::cases() as $st)
                            <option value="{{ $st->value }}" {{ $statusTab === $st->value ? 'selected' : '' }}>
                                {{ $st->label() }}
                            </option>
                        @endforeach
                        <option value="semua" {{ $statusTab === 'semua' ? 'selected' : '' }}>Semua Status</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button 
                        type="submit" 
                        class="min-h-[44px] flex-1 px-4 py-2 rounded-xl bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-colors"
                    >
                        Filter
                    </button>
                    @if(request()->hasAny(['q', 'prodi_id', 'tingkat']) || ($statusTab !== \App\Enums\StatusPrestasi::Disetujui->value))
                        <a 
                            href="{{ route('dasbor.admin-fakultas.prestasi') }}"
                            class="min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs font-medium text-[#403E3B] hover:bg-[#F0EDE8] transition-colors inline-flex items-center"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Antrean Verifikasi Prestasi -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] shadow-xs overflow-hidden">
            @if($daftarPrestasi->isEmpty())
                <div class="p-12 text-center space-y-3">
                    <div class="w-12 h-12 rounded-full bg-[#F0EDE8] text-[#66625C] flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <h3 class="text-sm font-bold text-[#191919]">Tidak Ditemukan Data Prestasi</h3>
                    <p class="text-xs text-[#66625C]">Belum ada data pengajuan prestasi yang sesuai kriteria pencarian.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-[#191919]">
                        <thead class="bg-[#F0EDE8] text-[#403E3B] uppercase text-[10px] tracking-wider border-b border-[#C9C5BE]">
                            <tr>
                                <th class="p-4">Mahasiswa / NIM</th>
                                <th class="p-4">Kompetisi & Kegiatan</th>
                                <th class="p-4">Capaian</th>
                                <th class="p-4">Tingkat</th>
                                <th class="p-4">Tanggal</th>
                                <th class="p-4">Status</th>
                                <th class="p-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#C9C5BE]">
                            @foreach($daftarPrestasi as $p)
                                <tr class="hover:bg-[#F0EDE8]/30 transition-colors">
                                    <td class="p-4">
                                        <p class="font-bold text-[#191919]">{{ $p->user?->name }}</p>
                                        <p class="text-[11px] text-[#66625C] font-mono mt-0.5">NIM: {{ $p->user?->profilMahasiswa?->nim ?? '-' }}</p>
                                        <p class="text-[10px] text-[#BB080B]">{{ $p->prodi?->nama }}</p>
                                    </td>
                                    <td class="p-4 max-w-xs">
                                        <p class="font-bold text-[#191919] line-clamp-1">{{ $p->nama_kompetisi }}</p>
                                        <p class="text-[11px] text-[#66625C] line-clamp-1 mt-0.5">{{ $p->nama_kegiatan }}</p>
                                    </td>
                                    <td class="p-4 font-semibold text-[#BB080B]">
                                        {{ $p->capaian }}
                                    </td>
                                    <td class="p-4 whitespace-nowrap">
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-medium bg-[#E8E5DF] text-[#191919]">
                                            {{ $p->tingkat_prestasi?->label() }}
                                        </span>
                                    </td>
                                    <td class="p-4 whitespace-nowrap text-[#66625C]">
                                        {{ $p->tanggal_kompetisi?->format('d/m/Y') }}
                                    </td>
                                    <td class="p-4 whitespace-nowrap">
                                        <span class="inline-block px-2.5 py-1 rounded-full text-[10px] font-bold border {{ $p->status?->badgeClass() }}">
                                            {{ $p->status?->label() }}
                                        </span>
                                    </td>
                                    <td class="p-4 text-right whitespace-nowrap">
                                        <a 
                                            href="{{ route('dasbor.admin-fakultas.prestasi.show', $p->id) }}"
                                            class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#BB080B] text-white text-xs font-bold hover:bg-[#9B0709] transition-colors shadow-2xs"
                                        >
                                            Periksa
                                        </a>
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
