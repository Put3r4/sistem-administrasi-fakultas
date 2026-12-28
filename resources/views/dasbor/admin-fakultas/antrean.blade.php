<x-layouts.app>
    <x-slot:title>Antrean Verifikasi Permohonan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Admin Fakultas', 'url' => route('dasbor')],
            ['label' => 'Antrean Verifikasi']
        ]
    </x-slot:breadcrumbs>

    <div class="space-y-6">
        <!-- Header Halaman -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#C9C5BE] pb-5">
            <div>
                <h1 class="text-2xl font-extrabold text-[#191919] tracking-tight">Antrean Verifikasi Permohonan</h1>
            </div>
        </div>

        <!-- Kartu Statistik Antrean -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Menunggu Verifikasi</span>
                <p class="text-2xl font-bold text-[#1B4D89] mt-1 tabular-nums">{{ $statistik['menunggu'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Sedang Diproses</span>
                <p class="text-2xl font-bold text-[#945B00] mt-1 tabular-nums">{{ $statistik['sedang_proses'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Ditolak / Perbaikan</span>
                <p class="text-2xl font-bold text-neutral-600 mt-1 tabular-nums">{{ $statistik['perlu_revisi'] ?? 0 }}</p>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <span class="text-xs text-neutral-500 font-medium">Dokumen Diterbitkan</span>
                <p class="text-2xl font-bold text-[#1E6B37] mt-1 tabular-nums">{{ $statistik['diterbitkan'] ?? 0 }}</p>
            </div>
        </div>

        <!-- Filter & Pencarian -->
        <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs space-y-4">
            <form method="GET" action="{{ route('dasbor.admin-fakultas.antrean.index') }}" data-skip-submit-lock="true" class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 flex-1 max-w-xl">
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-neutral-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <input 
                            type="text" 
                            name="q" 
                            value="{{ $kataKunci ?? '' }}" 
                            placeholder="Cari tiket, nama pemohon, atau NIM/NIDN..." 
                            class="w-full min-h-[44px] pl-9 pr-4 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] placeholder:text-neutral-400 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                    </div>

                    <input type="hidden" name="status" value="{{ $statusAktif }}">

                    <select 
                        name="layanan_id" 
                        onchange="this.form.submit()"
                        class="min-h-[44px] px-3 py-2 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <option value="semua">Semua Layanan</option>
                        @foreach($daftarLayanan as $layanan)
                            <option value="{{ $layanan->id }}" {{ ((string)$layananDipilih === (string)$layanan->id) ? 'selected' : '' }}>
                                {{ $layanan->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Filter Status (tautan GET) -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0">
                    @php
                        $opsiStatus = [
                            'antrean' => 'Antrean Aktif',
                            'Diajukan' => 'Diajukan',
                            'Dalam Verifikasi' => 'Dalam Verifikasi',
                            'Menunggu TTD Luar' => 'Menunggu TTD Luar',
                            'Menunggu Konfirmasi Akhir' => 'Konfirmasi Akhir',
                            'Ditolak' => 'Ditolak / Perbaikan',
                            'Diterbitkan' => 'Diterbitkan',
                            'Selesai' => 'Selesai',
                            'semua' => 'Semua Riwayat',
                        ];
                    @endphp
                    @foreach($opsiStatus as $key => $label)
                        <a 
                            href="{{ request()->fullUrlWithQuery(['status' => $key, 'page' => null]) }}"
                            class="min-h-[40px] px-3.5 py-2 rounded-xl text-xs whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] inline-flex items-center {{ ($statusAktif === $key) ? 'bg-[#BB080B] text-white font-bold' : 'bg-[#F0EDE8] text-neutral-700 font-medium hover:bg-[#E8E5DF]' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </form>
        </div>

        <!-- Tabel Antrean Verifikasi -->
        <div class="bg-white rounded-2xl border border-[#C9C5BE] shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-neutral-600">
                    <thead class="bg-[#F0EDE8] text-[#191919] font-bold uppercase tracking-wider text-[11px] border-b border-[#C9C5BE]">
                        <tr>
                            <th scope="col" class="py-3 px-4">Nomor Tiket</th>
                            <th scope="col" class="py-3 px-4">Pemohon</th>
                            <th scope="col" class="py-3 px-4">Layanan</th>
                            <th scope="col" class="py-3 px-4">Tanggal Masuk</th>
                            <th scope="col" class="py-3 px-4">Status</th>
                            <th scope="col" class="py-3 px-4">Verifikator Aktif</th>
                            <th scope="col" class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C9C5BE]/60">
                        @forelse($daftarAntrean as $a)
                            <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                                <td class="py-3.5 px-4 font-mono font-bold text-[#191919]">
                                    {{ $a->nomor_tiket }}
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-semibold text-[#191919]">{{ $a->user?->name }}</div>
                                    <div class="text-[11px] font-mono text-neutral-500">
                                        @if($a->user?->profilMahasiswa?->nim)
                                            NIM: {{ $a->user->profilMahasiswa->nim }}
                                        @elseif($a->user?->profilDosen?->nidn)
                                            NIDN: {{ $a->user->profilDosen->nidn }}
                                        @else
                                            -
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-4">
                                    <div class="font-medium text-[#191919]">{{ $a->layanan?->nama }}</div>
                                    @if($a->layanan?->kode === '13')
                                        <div class="text-[10px] text-neutral-500 flex flex-wrap items-center gap-1.5 mt-0.5">
                                            @php
                                                $hasilTurnitin = $a->snapshot_data['hasil_turnitin'] ?? null;
                                            @endphp
                                            @if(!$hasilTurnitin)
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                                                    Menunggu Hasil Turnitin
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-1.5 py-0.2 rounded text-[10px] font-bold bg-[#EBF7EE] text-[#1E7E34]">
                                                    Turnitin: {{ \App\Models\Pengajuan::bulatkanPersentaseTurnitin($hasilTurnitin['persentase_similaritas'] ?? null) ?? 0 }}% ({{ $hasilTurnitin['status_kelolosan'] }})
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    {{ $a->created_at ? $a->created_at->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-' }}
                                </td>
                                <td class="py-3.5 px-4">
                                    @php $badgeBaris = $a->badgeStatusTampilan(); @endphp
                                    <x-badge :status="$a->status->value" :label="$badgeBaris['label']" :varian="$badgeBaris['varian']" />
                                </td>
                                <td class="py-3.5 px-4">
                                    @if($a->diprosesOleh)
                                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded text-[11px] font-medium bg-[#BCD8FA] text-[#1B4D89]">
                                            <span class="w-1.5 h-1.5 rounded-full bg-[#1B4D89]"></span>
                                            <span>{{ $a->diprosesOleh->name }}</span>
                                        </span>
                                    @else
                                        <span class="text-neutral-400 italic text-[11px]">Belum dikunci</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <a 
                                        href="{{ route('dasbor.admin-fakultas.antrean.show', $a->id) }}" 
                                        class="min-h-[40px] inline-flex items-center gap-1 px-3.5 py-2 rounded-xl text-xs font-semibold bg-[#BB080B] text-white hover:bg-[#990609] transition-all shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                        <span>Periksa Berkas</span>
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-neutral-500">
                                    <p class="font-medium text-[#191919]">Antrean verifikasi kosong</p>
                                    <p class="text-xs text-neutral-500 mt-1">Tidak ada permohonan yang perlu diverifikasi pada kriteria filter ini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($daftarAntrean->hasPages())
                <div class="p-4 border-t border-[#C9C5BE]">
                    {{ $daftarAntrean->links() }}
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
