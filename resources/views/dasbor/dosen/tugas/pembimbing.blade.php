<x-layouts.app>
    <x-slot:title>Tugas Jabatan: Pembimbing Tugas Akhir - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tugas Jabatan', 'url' => route('dasbor.dosen.tugas-jabatan')],
            ['label' => 'Pembimbing Tugas Akhir']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <x-judul-halaman
            judul="Ruang Kerja Dosen Pembimbing Tugas Akhir"
            deskripsi="Pantau permohonan penelitian tugas akhir, cek plagiasi Turnitin, dan pendaftaran yudisium mahasiswa bimbingan skripsi Anda."
        >
            <x-slot:aksi>
                <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-[#F0EDE8] text-[#191919] border border-[#C9C5BE]">
                    {{ $jumlahMahasiswa }} Mahasiswa Bimbingan TA Aktif
                </span>
            </x-slot:aksi>
        </x-judul-halaman>

        <!-- Filter -->
        <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
            <form method="GET" action="{{ route('dasbor.dosen.tugas.pembimbing') }}" class="flex flex-col md:flex-row gap-3 items-stretch md:items-center">
                <input
                    type="text"
                    name="q"
                    value="{{ $kataKunci ?? '' }}"
                    placeholder="Cari nomor tiket, nama mahasiswa, atau NIM..."
                    class="flex-1 min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                <select
                    name="cakupan"
                    class="min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                >
                    <option value="ta" {{ $cakupanAktif === 'ta' ? 'selected' : '' }}>Layanan Tugas Akhir (Riset, Turnitin, Yudisium)</option>
                    <option value="semua" {{ $cakupanAktif === 'semua' ? 'selected' : '' }}>Semua Layanan Mahasiswa Bimbingan</option>
                </select>
                <select
                    name="status"
                    class="min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919]"
                >
                    <option value="semua">Semua Status</option>
                    @foreach(['Diajukan', 'Dalam Verifikasi', 'Perlu Revisi', 'Disetujui', 'Diterbitkan', 'Ditolak'] as $st)
                        <option value="{{ $st }}" {{ $statusAktif === $st ? 'selected' : '' }}>{{ $st }}</option>
                    @endforeach
                </select>
                <button
                    type="submit"
                    class="min-h-[44px] px-5 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors"
                >
                    Saring
                </button>
            </form>
        </div>

        <div class="bg-white rounded-2xl border border-[#C9C5BE] shadow-xs overflow-hidden">
            <x-tabel>
                <x-slot:header>
                    <tr>
                        <th class="px-4 py-3 text-left">Tiket</th>
                        <th class="px-4 py-3 text-left">Mahasiswa</th>
                        <th class="px-4 py-3 text-left">Peran Bimbingan</th>
                        <th class="px-4 py-3 text-left">Layanan</th>
                        <th class="px-4 py-3 text-left">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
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
                            @foreach($peranMahasiswa[$p->user_id] ?? ['Pembimbing'] as $labelPeran)
                                <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                                    {{ $labelPeran }}
                                </span>
                            @endforeach
                        </td>
                        <td class="px-4 py-3.5 text-xs font-semibold text-[#191919]">
                            {{ $p->layanan?->nama ?? '-' }}
                        </td>
                        <td class="px-4 py-3.5 whitespace-nowrap">
                            <x-badge :status="$p->status->value" ukuran="sm" />
                        </td>
                        <td class="px-4 py-3.5 text-right whitespace-nowrap">
                            <a
                                href="{{ route('dasbor.dosen.tugas.pengajuan.show', $p->id) }}"
                                class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919]"
                            >
                                Tinjau Berkas
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-xs text-neutral-500">
                            Belum ada pengajuan tugas akhir dari mahasiswa bimbingan Anda sesuai filter ini.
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
