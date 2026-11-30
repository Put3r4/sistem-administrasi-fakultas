<x-layouts.app>
    <x-slot:title>Dasbor Dosen - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor Dosen']
        ]
    </x-slot:breadcrumbs>

    @php
        $tampilanAktif = session('tampilan_peran', 'Semua Jabatan');
        $data = \App\Support\DataDummyUi::dasborDosen($tampilanAktif);
        $user = auth()->user();
        $namaPengguna = $user ? $user->nama : 'Rodianto, S.Kom., M.Kom';
        $isPratinjau = $isPratinjau ?? (request()->routeIs('pratinjau*') || session('mode_pratinjau', false));

        // Statistik dosen riil jika bukan mode pratinjau
        $statistikDosen = $data['statistik'];
        $peminjamanTerlambatDosen = collect();
        $isKepalaLab = false;
        $tugasKalab = [
            'permohonan_menunggu' => 0,
            'pengembalian_menunggu' => 0,
            'ruangan_cakupan' => 0,
        ];

        if (! $isPratinjau && $user) {
            if (\Illuminate\Support\Facades\Schema::hasTable('relasi_akademik')) {
                try {
                    $jumlahBimbinganPa = \App\Models\RelasiAkademik::where('dosen_id', $user->id)
                        ->where('status', \App\Enums\StatusRelasiAkademik::Dikonfirmasi->value)
                        ->whereNull('berakhir')
                        ->count();
                    $permintaanMenunggu = \App\Models\RelasiAkademik::where('dosen_id', $user->id)
                        ->where('status', \App\Enums\StatusRelasiAkademik::Menunggu->value)
                        ->count();

                    if ($permintaanMenunggu > 0) {
                        $statistikDosen[1]['nilai'] = $permintaanMenunggu;
                        $statistikDosen[1]['satuan'] = 'Permintaan Relasi';
                        $statistikDosen[1]['keterangan'] = 'Menunggu konfirmasi Anda';
                        $statistikDosen[1]['tren'] = $permintaanMenunggu . ' Menunggu';
                    }
                } catch (\Throwable) {
                    $statistikDosen = $data['statistik'];
                }
            }

            // Peminjaman Sarpras Milik Dosen Sendiri (M4)
            $peminjamanTerlambatDosen = \App\Models\PeminjamanInventaris::where('user_id', $user->id)
                ->where('status', \App\Enums\StatusPeminjamanInventaris::Terlambat->value)
                ->get();

            // Tugas Kepala Laboratorium (M4)
            if (method_exists($user, 'apakahKepalaLabAktif') && $user->apakahKepalaLabAktif()) {
                $isKepalaLab = true;
                $prodiIds = $user->cakupanProdiKepalaLabIds();
                $ruanganLabIds = \App\Models\Ruangan::whereHas('prodis', fn ($q) => $q->whereIn('prodi.id', $prodiIds))->pluck('id')->toArray();
                $tugasKalab['ruangan_cakupan'] = count($ruanganLabIds);

                $antreanRuanganLab = \App\Models\PeminjamanRuangan::whereIn('ruangan_id', $ruanganLabIds)
                    ->where('status', \App\Enums\StatusPeminjamanRuangan::Diajukan->value)
                    ->count();
                $antreanInventarisLab = \App\Models\PeminjamanInventaris::whereHas('details.inventaris', fn ($q) => $q->whereIn('ruangan_id', $ruanganLabIds))
                    ->where('status', \App\Enums\StatusPeminjamanInventaris::Diajukan->value)
                    ->count();
                $tugasKalab['permohonan_menunggu'] = $antreanRuanganLab + $antreanInventarisLab;

                $tugasKalab['pengembalian_menunggu'] = \App\Models\PeminjamanInventaris::whereHas('details.inventaris', fn ($q) => $q->whereIn('ruangan_id', $ruanganLabIds))
                    ->whereIn('status', [
                        \App\Enums\StatusPeminjamanInventaris::Dipinjam->value,
                        \App\Enums\StatusPeminjamanInventaris::Terlambat->value,
                    ])
                    ->count();
            }
        }
    @endphp

    <div class="space-y-6" x-data="{
        filterPilihan: '{{ $tampilanAktif }}',
        tugasTerpilih: null,
        alasanTolak: '',
        bukaModalTolak(tugas) {
            this.tugasTerpilih = tugas;
            this.alasanTolak = '';
            window.dispatchEvent(new CustomEvent('buka-modal-tolak-tugas'));
        },
        bukaModalSetujui(tugas) {
            this.tugasTerpilih = tugas;
            window.dispatchEvent(new CustomEvent('buka-modal-setujui-tugas'));
        }
    }">
        @if($isPratinjau)
            <!-- Pita Peringatan Mode Pratinjau (Mode Simulasi) -->
            <div class="p-4 rounded-2xl bg-[#FEF7E8] border border-[#F7DCB0] text-[#945B00] flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-[#945B00] shrink-0 animate-pulse" aria-hidden="true"></span>
                    <div class="text-xs">
                        <span class="font-bold">Mode pratinjau: data contoh</span>
                        <span class="text-neutral-700 ml-1">· Anda sedang memeriksa antarmuka Dasbor Dosen dengan data simulasi FRS UTS.</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#945B00]/10 text-[#945B00]">Super Admin Demo</span>
                    <a href="{{ route('dasbor') }}" class="text-xs font-semibold text-[#BB080B] hover:underline">Keluar Pratinjau</a>
                </div>
            </div>
        @endif

        <!-- Banner Sambutan Dosen -->
        <div class="p-6 sm:p-8 rounded-3xl bg-[#191919] text-white shadow-md relative overflow-hidden">
            <div class="absolute top-0 left-0 right-0 h-1.5 bg-[#BB080B]"></div>
            
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 relative z-10">
                <div class="space-y-2 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/10 text-white border border-white/20">
                        <span class="w-2 h-2 rounded-full bg-[#BB080B]"></span>
                        <span>Ruang Kerja Dosen: {{ $tampilanAktif }}</span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Selamat Datang, {{ $namaPengguna }}!
                    </h1>

                    <p class="text-xs sm:text-sm text-neutral-300 leading-relaxed">
                        Kelola permohonan persuratan dosen serta selesaikan tugas jabatan struktural (Kaprodi, Dosen PA, Pembimbing Skripsi, dan Kepala Lab) dalam satu portal terpadu.
                    </p>
                </div>

                <div class="flex flex-wrap gap-2.5 shrink-0">
                    <a 
                        href="{{ route('dasbor.dosen.pengajuan') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-all shadow-xs flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span>Ajukan Surat Dosen</span>
                    </a>
                    <a 
                        href="{{ route('dasbor.dosen.dokumen') }}" 
                        class="min-h-[44px] px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-semibold transition-all flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Arsip SK & Tugas</span>
                    </a>
                </div>
            </div>
        </div>

        <!-- Banner Peringatan Keterlambatan Pengembalian (Dosen Pemohon Sarpras) -->
        @if(isset($peminjamanTerlambatDosen) && $peminjamanTerlambatDosen->isNotEmpty())
            <div class="p-5 rounded-2xl bg-[#FDE8E8] border-2 border-[#BB080B] text-[#BB080B] shadow-sm space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-[#BB080B] animate-ping shrink-0" aria-hidden="true"></span>
                        <h3 class="text-sm font-bold uppercase tracking-wide">
                            Peringatan: Terdapat {{ $peminjamanTerlambatDosen->count() }} Peminjaman Fasilitas/Alat yang Terlambat Dikembalikan!
                        </h3>
                    </div>
                    <span class="px-2.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider bg-[#BB080B] text-white">
                        Jatuh Tempo
                    </span>
                </div>
                <p class="text-xs text-neutral-700">
                    Mohon segera melakukan konfirmasi pengembalian barang atau penyelesaian pemakaian ruangan kepada pengelola sarpras fakultas.
                </p>
            </div>
        @endif

        <!-- Panel Tugas Kepala Laboratorium (Milestone 4) -->
        @if($isKepalaLab && ($tampilanAktif === 'Semua Jabatan' || $tampilanAktif === 'Kepala Lab'))
            <div class="p-6 rounded-3xl bg-white border-2 border-[#BB080B]/30 shadow-xs space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                    <div class="space-y-0.5">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider bg-[#BB080B] text-white">
                                Tugas Kepala Laboratorium
                            </span>
                            <span class="text-xs text-neutral-500 font-medium">
                                Cakupan: {{ $tugasKalab['ruangan_cakupan'] }} Laboratorium Terdaftar
                            </span>
                        </div>
                        <h2 class="text-base font-bold text-[#191919]">Antrean Otorisasi Fasilitas & Inspeksi Alat Lab</h2>
                    </div>
                    <a 
                        href="{{ route('dasbor.dosen.laboratorium') }}" 
                        class="min-h-[44px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs flex items-center gap-2 shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <span>Buka Ruang Kerja Lab</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] flex items-center justify-between">
                        <div>
                            <span class="text-xs text-neutral-500 font-medium">Permohonan Menunggu Persetujuan</span>
                            <div class="flex items-baseline gap-2 mt-1">
                                <span class="text-2xl font-black text-[#191919] tabular-nums">{{ $tugasKalab['permohonan_menunggu'] }}</span>
                                <span class="text-xs text-neutral-600 font-semibold">Pengajuan Baru</span>
                            </div>
                        </div>
                        <span class="p-2.5 rounded-xl bg-white border border-[#C9C5BE] text-[#BB080B]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </span>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#F0EDE8]/50 border border-[#C9C5BE] flex items-center justify-between">
                        <div>
                            <span class="text-xs text-neutral-500 font-medium">Barang Menunggu Pengembalian & Inspeksi</span>
                            <div class="flex items-baseline gap-2 mt-1">
                                <span class="text-2xl font-black text-[#191919] tabular-nums">{{ $tugasKalab['pengembalian_menunggu'] }}</span>
                                <span class="text-xs text-neutral-600 font-semibold">Transaksi Fisik</span>
                            </div>
                        </div>
                        <span class="p-2.5 rounded-xl bg-white border border-[#C9C5BE] text-[#1E6B37]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Kartu Statistik Dosen: Pengajuan Saya, Tugas Jabatan, Dokumen -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach($statistikDosen as $stat)
                <x-kartu-statistik 
                    :judul="$stat['judul']"
                    :nilai="(string)$stat['nilai']"
                    :satuan="$stat['satuan']"
                    :keterangan="$stat['keterangan']"
                    :tren="$stat['tren'] ?? null"
                    :trenPositif="$stat['trenPositif'] ?? true"
                />
            @endforeach
        </div>

        <!-- Chip Jumlah Tugas Per Jabatan -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Distribusi Tugas Jabatan Struktural</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Daftar beban verifikasi persetujuan berdasarkan peran jabatan yang diemban.</p>
                </div>
                <span class="text-xs text-neutral-500 font-mono">Pilihan Tampilan: <strong>{{ $tampilanAktif }}</strong></span>
            </div>

            <!-- Deretan Chip Jabatan Interaktif -->
            <div class="flex flex-wrap items-center gap-2.5 pt-1">
                @foreach($data['chip_jabatan'] as $chip)
                    @php
                        $isSelected = ($tampilanAktif === $chip['kode']) || ($tampilanAktif === 'Semua Jabatan');
                    @endphp
                    <form action="{{ route('pengalih-peran') }}" method="POST" class="m-0 inline-block">
                        @csrf
                        <input type="hidden" name="peran" value="dosen">
                        <input type="hidden" name="tampilan" value="{{ $chip['kode'] }}">
                        <button
                            type="submit"
                            class="min-h-[40px] px-3.5 py-1.5 rounded-xl border text-xs font-semibold flex items-center gap-2 transition-all shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] {{ $chip['warna'] }} {{ $tampilanAktif === $chip['kode'] ? 'ring-2 ring-[#BB080B] ring-offset-1 font-bold' : 'hover:opacity-90' }}"
                        >
                            <span>{{ $chip['jabatan'] }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-white text-[#191919] shadow-2xs tabular-nums">
                                {{ $chip['jumlah'] }}
                            </span>
                        </button>
                    </form>
                @endforeach

                <!-- Tombol Reset ke Semua Jabatan -->
                <form action="{{ route('pengalih-peran') }}" method="POST" class="m-0 inline-block">
                    @csrf
                    <input type="hidden" name="peran" value="dosen">
                    <input type="hidden" name="tampilan" value="Semua Jabatan">
                    <button
                        type="submit"
                        class="min-h-[40px] px-3.5 py-1.5 rounded-xl border border-[#C9C5BE] bg-[#F0EDE8] hover:bg-[#E8E5DF] text-xs font-semibold text-neutral-700 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Tampilkan Semua ({{ count($data['tugas_jabatan']) }})
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabel "Tugas Jabatan" Mengikuti Pilihan Pengalih Peran -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-[#C9C5BE]">
                <div>
                    <h2 class="text-base font-bold text-[#191919]">Antrean Tugas Jabatan: {{ $tampilanAktif }}</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Persetujuan kelayakan yudisium, rekomendasi cuti, pengesahan remedial, dan bimbingan skripsi.</p>
                </div>
                <div class="text-xs text-neutral-500">
                    Menampilkan <span class="font-bold text-[#191919] tabular-nums">{{ count($data['tugas_jabatan']) }}</span> permohonan menunggu tindakan
                </div>
            </div>

            @if(count($data['tugas_jabatan']) > 0)
                <x-tabel>
                    <x-slot:header>
                        <tr>
                            <th class="px-4 py-3 text-left">Jabatan</th>
                            <th class="px-4 py-3 text-left">Mahasiswa</th>
                            <th class="px-4 py-3 text-left">Layanan Diajukan</th>
                            <th class="px-4 py-3 text-left">Tenggat Otorisasi</th>
                            <th class="px-4 py-3 text-right">Keputusan</th>
                        </tr>
                    </x-slot:header>

                    @foreach($data['tugas_jabatan'] as $tgs)
                        <tr>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2 py-1 rounded-md text-[11px] font-bold bg-[#E8E5DF] text-[#191919] border border-[#C9C5BE]">
                                    {{ $tgs['jabatan'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-xs text-[#191919]">{{ $tgs['mahasiswa'] }}</p>
                                <p class="text-[11px] text-neutral-500 font-mono">{{ $tgs['nim'] }} &bull; {{ $tgs['prodi'] }}</p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-xs text-[#191919] leading-snug">{{ $tgs['layanan'] }}</p>
                                <p class="text-[11px] text-neutral-600 mt-0.5 line-clamp-1 italic">{{ $tgs['catatan'] }}</p>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="text-xs tabular-nums {{ $tgs['prioritas'] === 'tinggi' ? 'text-[#BB080B] font-bold' : 'text-neutral-600' }}">
                                    {{ $tgs['tenggat'] }}
                                </div>
                                @if($tgs['prioritas'] === 'tinggi')
                                    <span class="inline-block px-1.5 py-0.2 rounded text-[10px] font-bold uppercase bg-[#FDE8E8] text-[#BB080B]">Segera</span>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <!-- Tombol Tolak (Modal Alasan Wajib) -->
                                    <button
                                        type="button"
                                        @click="bukaModalTolak({{ json_encode($tgs) }})"
                                        class="min-h-[40px] px-3 py-1.5 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                                    >
                                        Tolak
                                    </button>

                                    <!-- Tombol Setujui -->
                                    <button
                                        type="button"
                                        @click="bukaModalSetujui({{ json_encode($tgs) }})"
                                        class="min-h-[40px] px-3.5 py-1.5 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white text-xs font-semibold transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                                    >
                                        Setujui
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-tabel>
            @else
                <x-kosong 
                    judul="Tidak Ada Tugas Menunggu" 
                    :deskripsi="'Seluruh tugas jabatan pada filter ' . $tampilanAktif . ' telah diselesaikan.'"
                />
            @endif
        </div>
    </div>

    <!-- Modal Alasan Tolak Wajib -->
    <x-modal nama="tolak-tugas" judul="Tolak Permohonan Mahasiswa" ukuran="md">
        <form 
            action="#" 
            method="POST" 
            @submit.prevent="
                window.dispatchEvent(new CustomEvent('tutup-modal-tolak-tugas'));
                window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Permohonan berhasil ditolak dengan alasan yang diteruskan ke mahasiswa.', tipe: 'bahaya' } }));
            " 
            class="space-y-4"
        >
            <div class="p-3 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1" x-show="tugasTerpilih">
                <p class="font-bold" x-text="tugasTerpilih ? tugasTerpilih.layanan : ''"></p>
                <p class="text-neutral-700 text-[11px]" x-text="tugasTerpilih ? 'Pemohon: ' + tugasTerpilih.mahasiswa + ' (' + tugasTerpilih.nim + ')' : ''"></p>
            </div>

            <div class="space-y-1.5">
                <label for="alasan-penolakan-dosen" class="block text-xs font-semibold text-[#191919]">
                    Alasan Penolakan / Catatan Perbaikan <span class="text-[#BB080B]">*</span>
                </label>
                <textarea 
                    id="alasan-penolakan-dosen" 
                    name="alasan" 
                    x-model="alasanTolak" 
                    required 
                    rows="4" 
                    placeholder="Tuliskan secara jelas alasan penolakan atau butir berkas yang harus diperbaiki mahasiswa..."
                    class="w-full rounded-xl border border-[#C9C5BE] bg-white p-3 text-xs text-[#191919] placeholder-neutral-400 focus:border-[#BB080B] focus:ring-2 focus:ring-[#BB080B] focus:outline-none"
                ></textarea>
                <p class="text-[11px] text-neutral-500">Catatan ini akan langsung tampil pada Banner Merah di dasbor mahasiswa.</p>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                <x-tombol 
                    type="button" 
                    varian="sekunder" 
                    ukuran="sm" 
                    onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tolak-tugas'))"
                >
                    Batal
                </x-tombol>
                <x-tombol 
                    type="submit" 
                    varian="bahaya" 
                    ukuran="sm"
                    ::disabled="!alasanTolak.trim()"
                >
                    Konfirmasi Penolakan
                </x-tombol>
            </div>
        </form>
    </x-modal>

    <!-- Modal Konfirmasi Setujui Tugas -->
    <x-modal nama="setujui-tugas" judul="Konfirmasi Persetujuan Jabatan" ukuran="md">
        <form 
            action="#" 
            method="POST" 
            @submit.prevent="
                window.dispatchEvent(new CustomEvent('tutup-modal-setujui-tugas'));
                window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Pengesahan berhasil disetujui! Berkas diteruskan ke Tata Usaha Fakultas.', tipe: 'sukses' } }));
            " 
            class="space-y-4"
        >
            <div class="p-3.5 rounded-xl bg-[#EAF5ED] border border-[#B6DFCA] text-xs text-[#1E6B37] space-y-1" x-show="tugasTerpilih">
                <p class="font-bold" x-text="tugasTerpilih ? tugasTerpilih.layanan : ''"></p>
                <p class="text-neutral-700 text-[11px]" x-text="tugasTerpilih ? 'Mahasiswa: ' + tugasTerpilih.mahasiswa + ' (' + tugasTerpilih.nim + ')' : ''"></p>
            </div>

            <p class="text-xs text-neutral-600 leading-relaxed">
                Dengan menyetujui, Anda menyatakan berkas akademik dan persyaratan yang diajukan telah diverifikasi dan memenuhi standar program studi.
            </p>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                <x-tombol 
                    type="button" 
                    varian="sekunder" 
                    ukuran="sm" 
                    onclick="window.dispatchEvent(new CustomEvent('tutup-modal-setujui-tugas'))"
                >
                    Batal
                </x-tombol>
                <x-tombol 
                    type="submit" 
                    varian="utama" 
                    ukuran="sm"
                >
                    Setujui Sekarang
                </x-tombol>
            </div>
        </form>
    </x-modal>
</x-layouts.app>
