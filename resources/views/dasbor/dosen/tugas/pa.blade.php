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
        x-data="{
            tabAktif: @js($tabAwal),
            modalForm06: false,
            targetYudisium: null,
            keputusan: 'setujui',
            catatan: '',
            syarat_sks_lengkap: true,
            syarat_bebas_tunggakan: true,
            syarat_nilai_lengkap: true,
            syarat_naskah_skripsi: true,
            syarat_rekomendasi_kelulusan: true,
            bukaVerifikasi(item) {
                this.targetYudisium = item;
                this.keputusan = 'setujui';
                this.catatan = item.catatan_pa || '';
                this.syarat_sks_lengkap = true;
                this.syarat_bebas_tunggakan = true;
                this.syarat_nilai_lengkap = true;
                this.syarat_naskah_skripsi = true;
                this.syarat_rekomendasi_kelulusan = true;
                this.modalForm06 = true;
            }
        }"
    >
        <x-judul-halaman
            judul="Ruang Kerja Dosen Pembimbing Akademik (PA)"
            deskripsi="Verifikasi kelayakan akademik Form 06 pendaftaran yudisium serta pemantauan pengajuan layanan mahasiswa bimbingan PA Anda."
        >
            <x-slot:aksi>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-[#F0EDE8] text-[#191919] border border-[#C9C5BE]">
                        {{ $jumlahMahasiswaPa }} Mahasiswa PA Aktif
                    </span>
                    @if($menungguForm06 > 0)
                        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-[#FEF7E8] text-[#945B00] border border-[#F7DCB0]">
                            {{ $menungguForm06 }} Form 06 Menunggu
                        </span>
                    @endif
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
                <div class="font-bold">Validasi Verifikasi Form 06:</div>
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
                <span>Verifikasi Form 06 Yudisium</span>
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

        <!-- TAB 1: VERIFIKASI FORM 06 YUDISIUM -->
        <div x-show="tabAktif === 'yudisium'" class="space-y-4">
            <div class="bg-white rounded-2xl border border-[#C9C5BE] shadow-xs overflow-hidden">
                <x-tabel>
                    <x-slot:header>
                        <tr>
                            <th class="px-4 py-3 text-left">Tiket</th>
                            <th class="px-4 py-3 text-left">Mahasiswa</th>
                            <th class="px-4 py-3 text-left">Judul Skripsi &amp; Nilai TA</th>
                            <th class="px-4 py-3 text-left">Status Form 06</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </x-slot:header>

                    @forelse($daftarYudisium as $yud)
                        @php
                            $peng = $yud->pengajuan;
                            $mhs = $peng?->user;
                            $payloadModal = [
                                'pengajuan_id' => $peng?->id,
                                'nomor_tiket' => $peng?->nomor_tiket ?? '-',
                                'mahasiswa' => $mhs?->nama ?? 'Mahasiswa',
                                'nim' => $mhs?->profilMahasiswa?->nim ?? '-',
                                'judul_skripsi' => $yud->judul_skripsi_id ?? '-',
                                'nilai_ta' => $yud->nilai_ta ?? '-',
                                'catatan_pa' => $yud->catatan_pa ?? '',
                            ];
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
                                <div class="text-[11px] text-neutral-500 mt-0.5">Nilai TA: <strong>{{ $yud->nilai_ta ?? '-' }}</strong></div>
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
                                    <button
                                        type="button"
                                        @click="bukaVerifikasi({{ Js::from($payloadModal) }})"
                                        class="min-h-[40px] inline-flex items-center px-3.5 py-1.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors"
                                    >
                                        {{ $yud->status_pa === 'Menunggu' ? 'Verifikasi Form 06' : 'Ubah Keputusan' }}
                                    </button>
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
                            <th class="px-4 py-3 text-left">Mahasiswa PA</th>
                            <th class="px-4 py-3 text-left">Layanan</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-right">Detail</th>
                        </tr>
                    </x-slot:header>

                    @forelse($daftarPengajuan as $p)
                        <tr class="hover:bg-[#F0EDE8]/40 transition-colors">
                            <td class="px-4 py-3.5 font-mono font-bold text-xs text-[#191919] whitespace-nowrap">
                                {{ $p->nomor_tiket ?? '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-xs">
                                <div class="font-bold text-[#191919]">{{ $p->user?->nama ?? '-' }}</div>
                                <div class="text-[11px] text-neutral-500 font-mono">{{ $p->user?->profilMahasiswa?->nim ?? '-' }}</div>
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
                                    Tinjau
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-xs text-neutral-500">
                                Belum ada pengajuan layanan dari mahasiswa bimbingan PA Anda.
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

        <!-- MODAL VERIFIKASI FORM 06 -->
        <div
            x-show="modalForm06"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 overflow-y-auto"
            @keydown.escape.window="modalForm06 = false"
        >
            <div class="bg-white rounded-3xl p-6 max-w-lg w-full space-y-4 shadow-xl border border-[#C9C5BE] my-8">
                <div class="border-b border-[#C9C5BE] pb-3">
                    <h3 class="text-base font-extrabold text-[#191919]">Verifikasi Form 06 Yudisium (Dosen PA)</h3>
                    <p class="text-xs text-neutral-500 mt-0.5" x-text="targetYudisium ? targetYudisium.mahasiswa + ' (' + targetYudisium.nim + ') · Tiket ' + targetYudisium.nomor_tiket : ''"></p>
                </div>

                <form
                    :action="targetYudisium ? '{{ url('/dasbor/dosen/tugas/pa/yudisium') }}/' + targetYudisium.pengajuan_id + '/form-06' : '#'"
                    method="POST"
                    class="space-y-4 text-xs"
                >
                    @csrf
                    <div class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/60 space-y-1">
                        <div class="text-[11px] text-neutral-500 font-semibold">Judul Skripsi:</div>
                        <div class="font-bold text-[#191919]" x-text="targetYudisium ? targetYudisium.judul_skripsi : '-'"></div>
                    </div>

                    <div class="space-y-2">
                        <span class="block font-bold text-[#191919]">Keputusan Verifikasi Form 06</span>
                        <div class="grid grid-cols-2 gap-2">
                            <label class="flex items-center gap-2 p-3 rounded-xl border cursor-pointer" :class="keputusan === 'setujui' ? 'border-[#1E6B37] bg-[#EAF5EA] text-[#1E6B37] font-bold' : 'border-[#C9C5BE] bg-white'">
                                <input type="radio" name="keputusan" value="setujui" x-model="keputusan">
                                <span>Setujui Form 06</span>
                            </label>
                            <label class="flex items-center gap-2 p-3 rounded-xl border cursor-pointer" :class="keputusan === 'tolak' ? 'border-[#BB080B] bg-[#FDE8E8] text-[#BB080B] font-bold' : 'border-[#C9C5BE] bg-white'">
                                <input type="radio" name="keputusan" value="tolak" x-model="keputusan">
                                <span>Tolak / Perlu Perbaikan</span>
                            </label>
                        </div>
                    </div>

                    <div x-show="keputusan === 'setujui'" class="space-y-2 p-3.5 rounded-2xl bg-[#EAF5EA]/50 border border-[#A3D9A5]">
                        <span class="block font-bold text-[#1E6B37]">Checklist 5 Butir Wajib Form 06</span>
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="checkbox" name="syarat_sks_lengkap" value="1" x-model="syarat_sks_lengkap" class="mt-0.5">
                            <span>Jumlah SKS lulus minimal 144 SKS telah terpenuhi</span>
                        </label>
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="checkbox" name="syarat_bebas_tunggakan" value="1" x-model="syarat_bebas_tunggakan" class="mt-0.5">
                            <span>Mahasiswa bebas tunggakan administrasi &amp; akademik</span>
                        </label>
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="checkbox" name="syarat_nilai_lengkap" value="1" x-model="syarat_nilai_lengkap" class="mt-0.5">
                            <span>Seluruh nilai mata kuliah wajib &amp; pilihan telah lengkap</span>
                        </label>
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="checkbox" name="syarat_naskah_skripsi" value="1" x-model="syarat_naskah_skripsi" class="mt-0.5">
                            <span>Naskah skripsi final &amp; pengesahan telah sesuai</span>
                        </label>
                        <label class="flex items-start gap-2 cursor-pointer">
                            <input type="checkbox" name="syarat_rekomendasi_kelulusan" value="1" x-model="syarat_rekomendasi_kelulusan" class="mt-0.5">
                            <span>Merekomendasikan mahasiswa untuk mengikuti Yudisium FRS</span>
                        </label>
                    </div>

                    <div>
                        <label class="block font-semibold text-[#191919] mb-1">
                            Catatan Dosen PA
                            <span x-show="keputusan === 'tolak'" class="text-[#BB080B]">* Wajib (Min. 5 Karakter)</span>
                        </label>
                        <textarea
                            name="catatan"
                            x-model="catatan"
                            rows="3"
                            :required="keputusan === 'tolak'"
                            placeholder="Tuliskan catatan akademik atau alasan penolakan bila ditolak..."
                            class="w-full p-3 rounded-xl border border-[#C9C5BE] text-xs text-[#191919] focus:outline-none focus:ring-2 focus:ring-[#BB080B]"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-[#C9C5BE]">
                        <button type="button" @click="modalForm06 = false" class="min-h-[44px] px-4 py-2 rounded-xl border border-[#C9C5BE] text-xs font-semibold text-neutral-700 hover:bg-[#F0EDE8]">
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="min-h-[44px] px-4 py-2 rounded-xl text-white text-xs font-bold transition-colors"
                            :class="keputusan === 'setujui' ? 'bg-[#1E6B37] hover:bg-[#165129]' : 'bg-[#BB080B] hover:bg-[#990609]'"
                        >
                            Simpan Keputusan Form 06
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
