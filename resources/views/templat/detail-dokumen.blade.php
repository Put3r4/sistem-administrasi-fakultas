<x-layouts.app>
    <x-slot:title>Templat Detail Dokumen Terbit - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Templat', 'url' => route('ui.galeri')],
            ['label' => 'Detail Dokumen Terbit']
        ]
    </x-slot:breadcrumbs>

    @php
        $data = \App\Support\DataDummyUi::dataTemplatDokumenTerbit();
        $peranAktif = \App\Support\MenuHelper::peranAktif();
        $bolehBatalkan = in_array($peranAktif, ['dekan', 'super_admin', 'super-admin']);
    @endphp

    <div class="space-y-6 max-w-5xl mx-auto" x-data="{
        alasanBatalDokumen: '',
        bukaModalBatal() {
            this.alasanBatalDokumen = '';
            window.dispatchEvent(new CustomEvent('buka-modal-batal-dokumen-terbit'));
        }
    }">
        <!-- Header Aksi & Informasi Dokumen -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1.5">
                <div class="flex items-center gap-2">
                    <span class="font-mono text-xs font-bold text-[#BB080B]">{{ $data['nomor_dokumen'] }}</span>
                    <x-badge :status="$data['status']" :label="$data['status_label']" ukuran="sm" />
                </div>
                <h1 class="text-lg sm:text-xl font-extrabold text-[#191919] tracking-tight">
                    {{ $data['judul'] }}
                </h1>
                <p class="text-xs text-neutral-500">
                    Diterbitkan pada: <strong class="text-[#191919] tabular-nums">{{ $data['tanggal_terbit'] }}</strong> oleh {{ $data['metadata']['Diterbitkan Oleh'] }}
                </p>
            </div>

            <!-- Tombol: Lihat, Cetak, Unduh, dan (khusus Dekan / Super Admin) Batalkan -->
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <!-- Tombol Lihat Verifikasi Publik -->
                <a 
                    href="{{ route('verifikasi', ['token' => $data['token_verifikasi']]) }}" 
                    class="min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] active:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors flex items-center gap-2 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    <svg class="w-4 h-4 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    <span>Uji Halaman QR</span>
                </a>

                <!-- Tombol Cetak -->
                <button 
                    type="button" 
                    onclick="window.print()" 
                    class="min-h-[44px] px-3.5 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] active:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors flex items-center gap-2 shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                >
                    <svg class="w-4 h-4 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Lembar</span>
                </button>

                <!-- Tombol Unduh PDF -->
                <a 
                    href="{{ route('verifikasi', ['token' => $data['token_verifikasi']]) }}" 
                    onclick="window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Mengunduh salinan resmi: {{ $data['nomor_dokumen'] }}.pdf', tipe: 'sukses' } }))"
                    class="min-h-[44px] px-4 py-2 rounded-xl bg-[#BB080B] hover:bg-[#990609] active:bg-[#7D0507] text-white text-xs font-semibold transition-colors flex items-center gap-2 shadow-xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B] focus-visible:ring-offset-2"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    <span>Unduh PDF</span>
                </a>

                <!-- Tombol Batalkan Dokumen (Khusus Dekan atau Super Admin) -->
                @if($bolehBatalkan)
                    <button
                        type="button"
                        @click="bukaModalBatal()"
                        class="min-h-[44px] px-3.5 py-2 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] active:bg-[#FBD5D5] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        title="Batalkan dokumen resmi dan cabut keabsahan QR code"
                    >
                        Batalkan Dokumen
                    </button>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Kolom Kiri: Pratinjau PDF Tiruan (Mockup Lembar Surat Resmi Kop FRS UTS) -->
            <div class="lg:col-span-2 space-y-4">
                <div class="p-8 sm:p-12 rounded-3xl bg-white border border-[#C9C5BE] shadow-md space-y-6 relative overflow-hidden font-sans">
                    <!-- KOP SURAT RESMI UTS FRS -->
                    <div class="border-b-2 border-[#191919] pb-4 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-xl bg-[#BB080B] text-white flex items-center justify-center font-bold text-lg shrink-0 shadow-xs">
                                FRS
                            </div>
                            <div class="space-y-0.5">
                                <p class="text-xs font-semibold tracking-wider uppercase text-neutral-600">Universitas Teknologi Sumbawa</p>
                                <h2 class="text-base sm:text-lg font-extrabold text-[#191919] leading-tight">Fakultas Rekayasa Sistem</h2>
                                <p class="text-[11px] text-neutral-500">Jl. Raya Olat Maras, Batu Alang, Moyo Hulu, Sumbawa, NTB 84371</p>
                            </div>
                        </div>
                        <div class="hidden sm:block text-right text-[10px] text-neutral-500 font-mono">
                            <p>E: tu.rekayasasistem@uts.ac.id</p>
                            <p>W: frs.uts.ac.id</p>
                        </div>
                    </div>

                    <!-- Judul & Nomor Surat -->
                    <div class="text-center space-y-1 py-2">
                        <h3 class="text-sm sm:text-base font-bold text-[#191919] uppercase tracking-wide">
                            Surat Keputusan Dekan Fakultas Rekayasa Sistem
                        </h3>
                        <p class="text-xs font-mono font-bold text-[#BB080B]">
                            Nomor: {{ $data['nomor_dokumen'] }}
                        </p>
                        <p class="text-xs font-medium text-neutral-600">
                            Tentang: Izin Penelitian Tugas Akhir Mahasiswa
                        </p>
                    </div>

                    <!-- Isi Tubuh Surat Tiruan -->
                    <div class="space-y-3.5 text-xs text-[#191919] leading-relaxed text-justify">
                        <p>
                            Dekan Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa, dengan ini menerangkan dan memberikan izin penelitian kepada mahasiswa:
                        </p>

                        <div class="p-3.5 rounded-xl bg-[#F0EDE8]/50 border border-[#C9C5BE]/60 space-y-1.5 text-xs">
                            <div class="grid grid-cols-3 gap-2">
                                <span class="font-medium text-neutral-500">Nama Mahasiswa</span>
                                <span class="col-span-2 font-bold text-[#191919]">: {{ $data['metadata']['Pemohon'] }}</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <span class="font-medium text-neutral-500">Program Studi</span>
                                <span class="col-span-2 font-semibold text-[#191919]">: {{ $data['metadata']['Program Studi'] }}</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <span class="font-medium text-neutral-500">Instansi Tujuan</span>
                                <span class="col-span-2 font-semibold text-[#191919]">: {{ $data['metadata']['Instansi Tujuan'] }}</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <span class="font-medium text-neutral-500">Masa Riset</span>
                                <span class="col-span-2 font-bold text-[#BB080B]">: {{ $data['metadata']['Masa Berlaku'] }}</span>
                            </div>
                        </div>

                        <p>
                            Untuk melaksanakan pengambilan data primer lapangan dalam rangka penyusunan Skripsi/Tugas Akhir. Pihak Dekanat mengharapkan bantuan dan kerja sama pihak instansi yang bersangkutan.
                        </p>
                    </div>

                    <!-- Blok Tanda Tangan QR Code Resmi -->
                    <div class="pt-6 border-t border-[#C9C5BE]/60 flex flex-col sm:flex-row sm:items-end justify-between gap-6">
                        <div class="space-y-1 text-xs">
                            <span class="text-[11px] text-neutral-500 font-mono">Ditetapkan di Sumbawa</span>
                            <p class="text-neutral-600">Pada tanggal: <strong>09 November 2026</strong></p>
                            <p class="font-bold text-[#191919] mt-2">Dekan Fakultas Rekayasa Sistem,</p>
                            <p class="text-[11px] text-neutral-500 mt-6">{{ $data['penandatangan']['metode_ttd'] }}</p>
                            <p class="font-bold text-[#191919] text-xs pt-1">{{ $data['penandatangan']['nama'] }}</p>
                            <p class="text-[11px] text-neutral-500 font-mono">NIDN: {{ $data['penandatangan']['nidn'] }}</p>
                        </div>

                        <!-- QR Code Pratinjau Interaktif -->
                        <div class="p-3 bg-white border border-[#C9C5BE] rounded-2xl text-center space-y-1.5 shadow-2xs shrink-0 max-w-[150px]">
                            <div class="w-28 h-28 bg-[#191919] rounded-xl flex items-center justify-center p-2 mx-auto">
                                <!-- Simulasi QR Code SVG -->
                                <svg class="w-full h-full text-white" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M2 2h8v8H2V2zm2 2v4h4V4H4zm10-2h8v8h-8V2zm2 2v4h4V4h-4zM2 14h8v8H2v-8zm2 2v4h4v-4H4zm14-2h4v2h-4v-2zm-4 0h2v2h-2v-2zm2 4h4v4h-4v-4zm-4 0h2v4h-2v-4zm4-2h2v2h-2v-2zm-6-2h2v2h-2v-2zm0 4h2v2h-2v-2z"/>
                                </svg>
                            </div>
                            <span class="block text-[10px] font-mono text-[#BB080B] font-bold">PINDAI UNTUK UJI</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Kotak Informasi & Riwayat Dokumen -->
            <div class="space-y-4">
                <!-- Metadata Dokumen -->
                <div class="p-5 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
                    <h3 class="text-sm font-bold text-[#191919] pb-2 border-b border-[#C9C5BE]">
                        Keaslian & Otorisasi Dokumen
                    </h3>

                    <div class="space-y-2 text-xs">
                        <div>
                            <span class="text-neutral-500">Nomor Registrasi:</span>
                            <p class="font-mono font-bold text-[#BB080B] mt-0.5">{{ $data['nomor_dokumen'] }}</p>
                        </div>
                        <div>
                            <span class="text-neutral-500">Penandatangan Resmi:</span>
                            <p class="font-bold text-[#191919] mt-0.5">{{ $data['penandatangan']['nama'] }}</p>
                            <p class="text-[11px] text-neutral-500">{{ $data['penandatangan']['jabatan'] }}</p>
                        </div>
                        <div>
                            <span class="text-neutral-500">Hash SHA-256 Integritas:</span>
                            <p class="font-mono text-[10px] text-neutral-600 break-all bg-[#F0EDE8] p-2 rounded-lg mt-1 border border-[#C9C5BE]/60">
                                {{ $data['hash_keaslian'] }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Riwayat Penerbitan Dokumen -->
                <div class="p-5 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-3">
                    <h3 class="text-sm font-bold text-[#191919] pb-2 border-b border-[#C9C5BE]">
                        Catatan Riwayat Penerbitan
                    </h3>

                    <div class="space-y-3">
                        @foreach($data['riwayat_dokumen'] as $rd)
                            <div class="text-xs space-y-0.5">
                                <span class="font-mono text-[11px] text-[#BB080B] font-bold tabular-nums">{{ $rd['waktu'] }}</span>
                                <p class="text-neutral-700 leading-relaxed">{{ $rd['aksi'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Pembatalan Dokumen Resmi (Wajib Alasan) -->
        <x-modal nama="batal-dokumen-terbit" judul="Pembatalan Dokumen Resmi" ukuran="md">
            <form 
                action="#" 
                method="POST" 
                @submit.prevent="
                    window.dispatchEvent(new CustomEvent('tutup-modal-batal-dokumen-terbit'));
                    window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Dokumen berhasil dibatalkan secara permanen!', tipe: 'bahaya' } }));
                " 
                class="space-y-4"
            >
                <div class="p-3.5 rounded-xl bg-[#FDE8E8] border border-[#F8B4B4] text-xs text-[#BB080B] space-y-1">
                    <p class="font-bold">Membatalkan Dokumen No: {{ $data['nomor_dokumen'] }}</p>
                    <p class="text-neutral-700 text-[11px]">Tindakan ini akan langsung menonaktifkan QR Code verifikasi publik.</p>
                </div>

                <div class="space-y-1.5">
                    <label for="alasan-batal-dok-terbit" class="block text-xs font-semibold text-[#191919]">
                        Alasan Pembatalan Dokumen <span class="text-[#BB080B]">*</span>
                    </label>
                    <textarea 
                        id="alasan-batal-dok-terbit" 
                        name="alasan" 
                        x-model="alasanBatalDokumen" 
                        required 
                        minlength="5"
                        maxlength="500"
                        rows="4" 
                        placeholder="Wajib menyertakan alasan pembatalan dokumen resmi..."
                        class="w-full rounded-xl border border-[#C9C5BE] bg-white p-3 text-xs text-[#191919] placeholder-neutral-400 focus:border-[#BB080B] focus:ring-2 focus:ring-[#BB080B] focus:outline-none"
                    ></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol 
                        type="button" 
                        varian="sekunder" 
                        ukuran="sm" 
                        onclick="window.dispatchEvent(new CustomEvent('tutup-modal-batal-dokumen-terbit'))"
                    >
                        Batal
                    </x-tombol>
                    <x-tombol 
                        type="submit" 
                        varian="bahaya" 
                        ukuran="sm"
                        ::disabled="alasanBatalDokumen.trim().length < 5"
                    >
                        Konfirmasi Batalkan Dokumen
                    </x-tombol>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
