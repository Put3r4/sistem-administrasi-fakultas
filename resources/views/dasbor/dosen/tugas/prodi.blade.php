<x-layouts.app>
    <x-slot:title>Tugas Jabatan: {{ $peranJabatan }} - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tugas Jabatan', 'url' => route('dasbor.dosen.tugas-jabatan')],
            ['label' => $peranJabatan]
        ]
    </x-slot:breadcrumbs>

    @php
        $namaProdis = $prodiList->pluck('nama')->implode(', ') ?: 'Program Studi';
    @endphp

    <div class="space-y-6">
        <x-judul-halaman
            :judul="'Ruang Kerja ' . $peranJabatan . ': ' . $namaProdis"
            :deskripsi="$deskripsi"
        >
            <x-slot:aksi>
                <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-[#FDE8E8] text-[#BB080B] border border-[#F8B4B4]">
                    Cakupan: {{ $namaProdis }}
                </span>
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Ringkasan Statistik Prodi -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Total Pengajuan Prodi</span>
                <p class="text-2xl font-bold text-[#191919] mt-1 tabular-nums">{{ $statistik['total'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Sedang Berjalan</span>
                <p class="text-2xl font-bold text-[#1B4D89] mt-1 tabular-nums">{{ $statistik['berjalan'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Pendaftar Yudisium</span>
                <p class="text-2xl font-bold text-[#945B00] mt-1 tabular-nums">{{ $statistik['yudisium'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Dokumen Terbit</span>
                <p class="text-2xl font-bold text-[#1E6B37] mt-1 tabular-nums">{{ $statistik['diterbitkan'] ?? 0 }}</p>
            </div>
        </div>

        <!-- Filter & Pencarian -->
        <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
            <form method="GET" action="{{ route($ruteFilter) }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center">
                <div class="md:col-span-5">
                    <input
                        type="text"
                        name="q"
                        value="{{ $kataKunci ?? '' }}"
                        placeholder="Cari nomor tiket, nama mahasiswa, atau NIM..."
                        class="w-full min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                </div>
                <div class="md:col-span-3">
                    <select
                        name="layanan_id"
                        class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <option value="semua">Semua Layanan</option>
                        @foreach($daftarLayanan as $lay)
                            <option value="{{ $lay->id }}" {{ (string) $layananDipilih === (string) $lay->id ? 'selected' : '' }}>
                                {{ $lay->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <select
                        name="status"
                        class="w-full min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <option value="semua">Semua Status</option>
                        @foreach(['Diajukan', 'Dalam Verifikasi', 'Perlu Revisi', 'Disetujui', 'Diterbitkan', 'Ditolak'] as $st)
                            <option value="{{ $st }}" {{ $statusAktif === $st ? 'selected' : '' }}>{{ $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2 flex gap-2">
                    <button
                        type="submit"
                        class="flex-1 min-h-[44px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Saring
                    </button>
                </div>
            </form>
        </div>

        <!-- Tabel Pengajuan Prodi -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] shadow-xs overflow-hidden">
            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Tiket</th>
                        <th class="px-4 py-3 text-left">Mahasiswa</th>
                        <th class="px-4 py-3 text-left">Layanan</th>
                        <th class="px-4 py-3 text-left">Tanggal</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Tindakan</th>
                    </tr>
                </x-slot:header>

                @forelse($daftarPengajuan as $p)
                    <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                        <td class="px-4 py-3.5 font-mono font-bold text-xs text-[#191919] whitespace-nowrap">
                            {{ $p->nomor_tiket ?? '-' }}
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="font-bold text-[#191919]">{{ $p->user?->nama ?? '-' }}</div>
                            <div class="text-[11px] text-neutral-500 font-mono">
                                {{ $p->user?->profilMahasiswa?->nim ?? '-' }} &bull; {{ $p->user?->profilMahasiswa?->prodi?->nama ?? '-' }}
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-xs">
                            <div class="font-semibold text-[#191919]">{{ $p->layanan?->nama ?? '-' }}</div>
                            @if($p->yudisium)
                                <span class="text-[10px] font-semibold text-neutral-500">Form 06 PA: {{ $p->yudisium->status_pa }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 text-xs text-neutral-600 tabular-nums whitespace-nowrap">
                            {{ $p->created_at ? $p->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i') : '-' }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <x-badge :status="$p->status->value" ukuran="sm" />
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <a
                                href="{{ route('dasbor.dosen.tugas.pengajuan.show', $p->id) }}"
                                class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                            >
                                Tinjau Berkas
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-xs text-neutral-500">
                            Belum ada pengajuan mahasiswa pada cakupan {{ $namaProdis }} sesuai filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </x-tabel>

            @if($daftarPengajuan->hasPages())
                <div class="p-4 border-t border-[#C9C5BE]">
                    {{ $daftarPengajuan->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
