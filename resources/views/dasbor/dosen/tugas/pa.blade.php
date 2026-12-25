<x-layouts.app>
    <x-slot:title>Tugas Jabatan: Dosen Pembimbing Akademik (PA) - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Tugas Jabatan', 'url' => route('dasbor.dosen.tugas-jabatan')],
            ['label' => 'Dosen PA']
        ]
    </x-slot:breadcrumbs>

    @php
        $tabQuery = request('tab');
        if (in_array($tabQuery, ['yudisium', 'pengajuan'], true)) {
            $tabAwal = $tabQuery;
        } elseif (request()->has('page_pengajuan') || request()->filled('q') || request()->filled('status')) {
            $tabAwal = 'pengajuan';
        } else {
            $tabAwal = 'yudisium';
        }
    @endphp

    <div
        class="space-y-6"
        x-data="{ tabAktif: @js($tabAwal) }"
    >
        <x-judul-halaman
            judul="Ruang Kerja Dosen Pembimbing Akademik (PA)"
        >
            <x-slot:aksi>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-[#F0EDE8] text-[#191919] border border-[#C9C5BE]">
                        {{ $jumlahMahasiswaPa }} Mahasiswa PA Aktif
                    </span>
                    @if($menungguForm06 > 0)
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                            {{ $menungguForm06 }} Yudisium Menunggu
                        </span>
                    @endif
                    <a
                        href="{{ route('dasbor.dosen.tugas.yudisium', ['belum_selesai' => 1]) }}"
                        class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-[#1B4D89] hover:bg-[#153D6D] text-white text-xs font-semibold transition-colors"
                    >
                        Buka Verifikasi Yudisium
                    </a>
                </div>
            </x-slot:aksi>
        </x-judul-halaman>

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#EAF5EA] border border-[#A3D9A5] text-xs text-[#1E6B37] font-semibold flex items-center gap-2">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                <div class="font-bold">Validasi Verifikasi Yudisium:</div>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Navigasi Tab -->
        <div class="border-b border-[#C9C5BE] flex gap-2">
            <button
                type="button"
                @click="tabAktif = 'yudisium'"
                :class="tabAktif === 'yudisium' ? 'border-[#BB080B] text-[#BB080B] font-bold' : 'border-transparent text-neutral-600 hover:text-[#191919]'"
                class="px-4 py-3 border-b-2 text-xs font-semibold transition-all flex items-center gap-2"
            >
                <span>Verifikasi Yudisium</span>
                @if($menungguForm06 > 0)
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-[#FDE8E8] text-[#BB080B] font-bold tabular-nums">{{ $menungguForm06 }}</span>
                @endif
            </button>
            <button
                type="button"
                @click="tabAktif = 'pengajuan'"
                :class="tabAktif === 'pengajuan' ? 'border-[#BB080B] text-[#BB080B] font-bold' : 'border-transparent text-neutral-600 hover:text-[#191919]'"
                class="px-4 py-3 border-b-2 text-xs font-semibold transition-all"
            >
                Pantauan Pengajuan Mahasiswa PA
            </button>
        </div>

        <!-- TAB 1: VERIFIKASI YUDISIUM -->
        <div x-show="tabAktif === 'yudisium'" class="space-y-4">
            <div class="bg-white rounded-2xl border border-[#C9C5BE] shadow-xs overflow-hidden">
                <x-tabel>
                    <x-slot:header>
                        <tr>
                            <th class="px-4 py-3 text-left">Tiket</th>
                            <th class="px-4 py-3 text-left">Mahasiswa</th>
                            <th class="px-4 py-3 text-left">Judul Skripsi &amp; Nilai Tugas Akhir</th>
                            <th class="px-4 py-3 text-left">Status PA</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </x-slot:header>

                    @forelse($daftarYudisium as $yud)
                        @php
                            $peng = $yud->pengajuan;
                            $mhs = $peng?->user;
                            $tahapVal = $yud->tahap instanceof \App\Enums\TahapYudisium
                                ? $yud->tahap->value
                                : (string) ($yud->tahap ?? '');
                            $bisaChecklist = $tahapVal === \App\Enums\TahapYudisium::VerifikasiPa->value
                                && $yud->status_pa === 'Menunggu';
                        @endphp
                        <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                            <td class="px-4 py-3.5 font-mono font-bold text-xs text-[#191919] whitespace-nowrap">
                                {{ $peng?->nomor_tiket ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <div class="font-bold text-[#191919]">{{ $mhs?->nama ?? '-' }}</div>
                                <div class="text-[11px] text-neutral-500 font-mono">
                                    {{ $mhs?->profilMahasiswa?->nim ?? '-' }} &bull; {{ $mhs?->profilMahasiswa?->prodi?->nama ?? '-' }}
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-xs max-w-md">
                                <div class="font-semibold text-[#191919] line-clamp-2">{{ $yud->judul_skripsi_id ?? '-' }}</div>
                                <div class="text-xs text-carbon-muted mt-0.5 tabular-nums">
                                    Nilai Tugas Akhir: <strong class="text-carbon">{{ \App\Models\PendaftaranYudisium::labelNilaiTa($yud->nilai_ta) }}</strong>
                                    @if($yud->ipk_riil !== null || $yud->sks_riil !== null)
                                        &bull; IPK {{ $yud->ipk_riil !== null ? number_format((float) $yud->ipk_riil, 2, '.', '') : '-' }}
                                        &bull; {{ $yud->sks_riil !== null ? $yud->sks_riil.' SKS' : '-' }}
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                @if($yud->status_pa === 'Disetujui')
                                    <x-badge varian="sukses" label="Disetujui PA" ukuran="sm" />
                                @elseif($yud->status_pa === 'Ditolak')
                                    <x-badge varian="bahaya" label="Ditolak PA" ukuran="sm" />
                                @else
                                    <x-badge varian="peringatan" label="Menunggu PA" ukuran="sm" />
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap space-x-1.5">
                                @if($peng)
                                    <a
                                        href="{{ route('dasbor.dosen.tugas.pengajuan.show', $peng->id) }}"
                                        class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                                    >
                                        Tinjau
                                    </a>
                                    <a
                                        href="{{ route('dasbor.dosen.tugas.yudisium.verifikasi', $peng) }}"
                                        class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors"
                                    >
                                        {{ $bisaChecklist ? 'Isi Checklist PA' : 'Lihat Detail' }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-xs text-neutral-500">
                                Belum ada pendaftaran yudisium mahasiswa yang ditugaskan kepada Anda sebagai Dosen PA.
                            </td>
                        </tr>
                    @endforelse
                </x-tabel>

                @if($daftarYudisium->hasPages())
                    <div class="p-4 border-t border-[#C9C5BE]">
                        {{ $daftarYudisium->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- TAB 2: PANTAUAN PENGAJUAN MAHASISWA PA -->
        <div x-show="tabAktif === 'pengajuan'" x-cloak class="space-y-4">
            <div class="bg-white p-4 rounded-2xl border border-[#C9C5BE] shadow-xs">
                <form method="GET" action="{{ route('dasbor.dosen.tugas.pa') }}" class="flex flex-col sm:flex-row gap-3">
                    <input type="hidden" name="tab" value="pengajuan">
                    <input
                        type="text"
                        name="q"
                        value="{{ $kataKunci ?? '' }}"
                        placeholder="Cari nomor tiket, nama mahasiswa bimbingan, atau NIM..."
                        class="flex-1 min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white text-xs text-[#191919] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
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
                            <th class="px-4 py-3 text-left">Layanan</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </x-slot:header>

                    @forelse($daftarPengajuan as $p)
                        <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                            <td class="px-4 py-3.5 font-mono font-bold text-xs text-[#191919] whitespace-nowrap">{{ $p->nomor_tiket }}</td>
                            <td class="px-4 py-3.5 text-xs">
                                <div class="font-bold text-[#191919]">{{ $p->user?->nama ?? '-' }}</div>
                                <div class="text-[11px] text-neutral-500 font-mono">{{ $p->user?->profilMahasiswa?->nim ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-xs">{{ $p->layanan?->nama ?? '-' }}</td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <x-badge :label="$p->status?->value ?? '-'" ukuran="sm" />
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <a
                                    href="{{ route('dasbor.dosen.tugas.pengajuan.show', $p->id) }}"
                                    class="min-h-[40px] inline-flex items-center px-3 py-1.5 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                                >
                                    Tinjau
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-xs text-neutral-500">
                                Belum ada pengajuan dari mahasiswa bimbingan PA Anda.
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
    </div>
</x-layouts.app>
