<x-layouts.app>
    <x-slot:title>Templat Detail Pengajuan - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Templat', 'url' => route('ui.galeri')],
            ['label' => 'Detail Pengajuan']
        ]
    </x-slot:breadcrumbs>

    @php
        $data = \App\Support\DataDummyUi::dataTemplatDetailPengajuan();
        $tabs = [
            ['id' => 'ringkasan', 'label' => 'Ringkasan'],
            ['id' => 'persyaratan', 'label' => 'Persyaratan Berkas', 'badge' => '4'],
            ['id' => 'berkas', 'label' => 'Riwayat Versi Berkas'],
            ['id' => 'riwayat', 'label' => 'Linimasa Riwayat', 'badge' => '3'],
            ['id' => 'dokumen', 'label' => 'Dokumen Terbit'],
        ];
    @endphp

    <div class="space-y-6" x-data="{
        tabAktif: 'ringkasan',
        alasanTolak: '',
        bukaModalTolak() {
            this.alasanTolak = '';
            window.dispatchEvent(new CustomEvent('buka-modal-tolak-detail'));
        },
        bukaModalSetujui() {
            window.dispatchEvent(new CustomEvent('buka-modal-setujui-detail'));
        }
    }">
        <!-- Bilah "Perlu Revisi" Menampilkan Alasan Terbaru di Bagian Atas -->
        @if($data['status'] === 'perlu_revisi')
            <x-alert tipe="bahaya" judul="Status Pengajuan: Memerlukan Revisi Berkas!">
                <div class="space-y-2 mt-1">
                    <p class="text-xs text-neutral-800 leading-relaxed font-medium">
                        <strong class="text-[#BB080B]">Catatan Verifikator:</strong> {{ $data['alasan_revisi_terbaru'] }}
                    </p>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                        <span class="text-[11px] text-neutral-500 font-mono">
                            Batas akhir unggah perbaikan: <strong class="text-[#BB080B]">{{ $data['tenggat_revisi'] }}</strong>
                        </span>
                        <x-tombol 
                            varian="bahaya" 
                            ukuran="sm" 
                            type="button" 
                            onclick="window.dispatchEvent(new CustomEvent('buka-modal-unggah-revisi-detail'))"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span>Unggah Berkas Revisi</span>
                        </x-tombol>
                    </div>
                </div>
            </x-alert>
        @endif

        <!-- Kepala Pengajuan: Nomor Tiket, Layanan, Pemohon, Badge Status, Tombol Aksi Sesuai Peran -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="px-2.5 py-1 rounded-lg bg-[#BB080B]/10 text-[#BB080B] font-mono text-xs font-bold">
                            {{ $data['nomor_tiket'] }}
                        </span>
                        <x-badge :status="$data['status']" :label="$data['status_label']" ukuran="md" />
                        <span class="text-xs text-neutral-500 tabular-nums">
                            Diajukan: {{ $data['tanggal_pengajuan'] }}
                        </span>
                    </div>

                    <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] tracking-tight">
                        {{ $data['layanan'] }}
                    </h1>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-neutral-600">
                        <span>Pemohon: <strong class="text-[#191919]">{{ $data['pemohon']['nama'] }}</strong></span>
                        <span>&bull;</span>
                        <span>NIM: <strong class="text-[#191919] font-mono">{{ $data['pemohon']['nim'] }}</strong></span>
                        <span>&bull;</span>
                        <span>Prodi: <strong class="text-[#191919]">{{ $data['pemohon']['prodi'] }}</strong></span>
                        <span>&bull;</span>
                        <span>Dosen PA: <strong class="text-[#191919]">{{ $data['pemohon']['dosen_pa'] }}</strong></span>
                    </div>
                </div>

                <!-- Tombol Aksi Sesuai Peran (Setujui, Tolak, Cetak) -->
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <x-tombol 
                        varian="sekunder" 
                        ukuran="sm" 
                        onclick="window.print()"
                    >
                        <svg class="w-3.5 h-3.5 text-neutral-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Ringkasan</span>
                    </x-tombol>

                    <button
                        type="button"
                        @click="bukaModalTolak()"
                        class="min-h-[40px] px-4 py-2 rounded-xl border border-[#BB080B]/40 text-[#BB080B] hover:bg-[#FDE8E8] text-xs font-semibold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Tolak Berkas
                    </button>

                    <button
                        type="button"
                        @click="bukaModalSetujui()"
                        class="min-h-[40px] px-4 py-2 rounded-xl bg-[#1E6B37] hover:bg-[#165129] text-white text-xs font-semibold transition-colors shadow-2xs focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                    >
                        Setujui Permohonan
                    </button>
                </div>
            </div>
        </div>

        <!-- Panel Konten Bertab: Ringkasan, Persyaratan, Berkas, Riwayat, Dokumen -->
        <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-6">
            <!-- Header Tab Nav -->
            <div class="border-b border-[#C9C5BE]">
                <nav class="-mb-px flex space-x-6 overflow-x-auto scrollbar-none" aria-label="Tabs" role="tablist">
                    @foreach($tabs as $t)
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="tabAktif === '{{ $t['id'] }}'"
                            @click="tabAktif = '{{ $t['id'] }}'"
                            :class="tabAktif === '{{ $t['id'] }}' 
                                ? 'border-[#BB080B] text-[#BB080B] font-bold' 
                                : 'border-transparent text-neutral-600 hover:text-[#191919] hover:border-[#C9C5BE] font-medium'"
                            class="whitespace-nowrap py-3 px-1 border-b-2 text-xs sm:text-sm transition-all duration-150 flex items-center gap-2 outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                        >
                            <span>{{ $t['label'] }}</span>
                            @if(isset($t['badge']))
                                <span 
                                    :class="tabAktif === '{{ $t['id'] }}' ? 'bg-[#FDE8E8] text-[#BB080B]' : 'bg-[#E8E5DF] text-neutral-700'"
                                    class="px-2 py-0.5 text-[11px] font-semibold rounded-full tabular-nums"
                                >
                                    {{ $t['badge'] }}
                                </span>
                            @endif
                        </button>
                    @endforeach
                </nav>
            </div>

            <!-- Isi Tab 1: Ringkasan Pengajuan -->
            <div x-show="tabAktif === 'ringkasan'" class="space-y-4">
                <h3 class="text-sm font-bold text-[#191919]">Informasi Pengajuan & Metadata Riset</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($data['ringkasan'] as $label => $val)
                        <div class="p-3.5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/60 space-y-1">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-neutral-500">{{ $label }}</span>
                            <p class="text-xs sm:text-sm font-semibold text-[#191919] leading-snug">{{ $val }}</p>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Isi Tab 2: Persyaratan Berkas (Menunggu, Sesuai, Ditolak + Alasan Menonjol) -->
            <div x-show="tabAktif === 'persyaratan'" class="space-y-4" x-cloak>
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-[#191919]">Daftar Butir Persyaratan Berkas</h3>
                        <p class="text-xs text-neutral-500">Pemeriksaan kelengkapan dokumen administratif wajib dan pendukung.</p>
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($data['persyaratan'] as $syarat)
                        <div class="p-4 rounded-2xl border transition-all {{ $syarat['status'] === 'ditolak' ? 'bg-[#FDE8E8]/40 border-[#F8B4B4]' : ($syarat['status'] === 'sesuai' ? 'bg-[#EAF5ED]/30 border-[#B6DFCA]' : 'bg-[#FEF7E8]/30 border-[#F7DCB0]') }}">
                            <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                <div class="space-y-1.5 flex-1">
                                    <div class="flex items-center gap-2">
                                        <h4 class="text-xs sm:text-sm font-bold text-[#191919]">{{ $syarat['nama'] }}</h4>
                                        @if($syarat['wajib'])
                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-bold uppercase bg-[#BB080B]/10 text-[#BB080B]">Wajib</span>
                                        @endif
                                    </div>

                                    <!-- Status Alasan Menonjol -->
                                    <div class="text-xs text-neutral-700">
                                        <span class="font-bold">Hasil Verifikasi:</span> {{ $syarat['alasan'] }}
                                    </div>

                                    <div class="flex items-center gap-3 text-[11px] text-neutral-500 font-mono pt-1">
                                        <span>Berkas: {{ $syarat['file'] }}</span>
                                        <span>&bull;</span>
                                        <span>{{ $syarat['ukuran'] }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <x-badge :status="$syarat['status']" :label="$syarat['status_label']" ukuran="sm" />
                                    <button 
                                        type="button" 
                                        onclick="window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Membuka pratinjau berkas: {{ $syarat['file'] }}', tipe: 'info' } }))"
                                        class="px-2.5 py-1 rounded-lg border border-[#C9C5BE] bg-white hover:bg-[#E8E5DF] text-xs font-semibold text-[#191919] transition-colors"
                                    >
                                        Tinjau
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Isi Tab 3: Berkas (Riwayat Versi Tiap Berkas) -->
            <div x-show="tabAktif === 'berkas'" class="space-y-4" x-cloak>
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-bold text-[#191919]">Riwayat Versi Berkas Unggahan</h3>
                        <p class="text-xs text-neutral-500">Setiap perubahan berkas tercatat dengan riwayat nomor versi dan stempel waktu.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    @foreach($data['berkas'] as $b)
                        <div class="p-4 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/60 space-y-3">
                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-bold text-[#191919]">{{ $b['nama_dokumen'] }}</h4>
                                <span class="text-xs text-neutral-500 font-mono">{{ $b['versi_terbaru'] }}</span>
                            </div>

                            <div class="divide-y divide-[#C9C5BE]/40 bg-white rounded-xl border border-[#C9C5BE]/60 overflow-hidden">
                                @foreach($b['riwayat_versi'] as $rv)
                                    <div class="p-3 flex items-center justify-between gap-3 text-xs">
                                        <div class="flex items-center gap-2.5">
                                            <span class="px-2 py-0.5 rounded font-mono font-bold text-[10px] bg-[#E8E5DF] text-[#191919]">{{ $rv['versi'] }}</span>
                                            <span class="font-medium text-[#191919]">{{ $rv['file'] }}</span>
                                            <span class="text-[11px] text-neutral-500 tabular-nums">({{ $rv['tanggal'] }})</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-[11px] font-semibold {{ $rv['status'] === 'Ditolak' ? 'text-[#BB080B]' : 'text-[#1E6B37]' }}">
                                                {{ $rv['status'] }}
                                            </span>
                                            <button 
                                                type="button" 
                                                onclick="window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Mengunduh salinan berkas versi: {{ $rv['file'] }}', tipe: 'sukses' } }))"
                                                class="px-2 py-1 rounded bg-[#F0EDE8] hover:bg-[#E8E5DF] text-[11px] font-semibold text-neutral-700"
                                            >
                                                Unduh
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- Isi Tab 4: Riwayat (x-linimasa) -->
            <div x-show="tabAktif === 'riwayat'" class="space-y-4" x-cloak>
                <h3 class="text-sm font-bold text-[#191919]">Linimasa Perjalanan Permohonan</h3>
                <x-linimasa :items="$data['riwayat']" />
            </div>

            <!-- Isi Tab 5: Dokumen Terbit -->
            <div x-show="tabAktif === 'dokumen'" class="space-y-4" x-cloak>
                <h3 class="text-sm font-bold text-[#191919]">Dokumen Resmi Terbit</h3>
                <div class="p-6 rounded-2xl border-2 border-dashed border-[#C9C5BE] bg-[#F0EDE8]/40 text-center space-y-3">
                    <div class="w-12 h-12 rounded-2xl bg-[#E8E5DF] text-[#BB080B] flex items-center justify-center mx-auto">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </div>
                    <p class="text-xs font-semibold text-[#191919]">Dokumen Belum Diterbitkan</p>
                    <p class="text-xs text-neutral-500 max-w-md mx-auto leading-relaxed">
                        {{ $data['dokumen']['keterangan'] }}
                    </p>
                    <div class="pt-2">
                        <x-tombol varian="utama" ukuran="sm" href="{{ route('ui.templat.detail-dokumen') }}">
                            Lihat Contoh Dokumen Terbit Ber-QR
                        </x-tombol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tolak Pengajuan Berkas Wajib Alasan -->
        <x-modal nama="tolak-detail" judul="Tolak / Minta Revisi Berkas" ukuran="md">
            <form 
                action="#" 
                method="POST" 
                @submit.prevent="
                    window.dispatchEvent(new CustomEvent('tutup-modal-tolak-detail'));
                    window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Berkas pengajuan ditolak! Catatan revisi telah disampaikan ke pemohon.', tipe: 'bahaya' } }));
                " 
                class="space-y-4"
            >
                <div class="space-y-1.5">
                    <label for="alasan-tolak-detail" class="block text-xs font-semibold text-[#191919]">
                        Alasan Penolakan / Butir yang Harus Direvisi <span class="text-[#BB080B]">*</span>
                    </label>
                    <textarea 
                        id="alasan-tolak-detail" 
                        name="alasan" 
                        x-model="alasanTolak" 
                        required 
                        minlength="5"
                        maxlength="500"
                        rows="4" 
                        placeholder="Sebutkan berkas dan nomor halaman yang perlu diperbaiki oleh mahasiswa..."
                        class="w-full rounded-xl border border-[#C9C5BE] bg-white p-3 text-xs text-[#191919] placeholder-neutral-400 focus:border-[#BB080B] focus:ring-2 focus:ring-[#BB080B] focus:outline-none"
                    ></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol 
                        type="button" 
                        varian="sekunder" 
                        ukuran="sm" 
                        onclick="window.dispatchEvent(new CustomEvent('tutup-modal-tolak-detail'))"
                    >
                        Batal
                    </x-tombol>
                    <x-tombol 
                        type="submit" 
                        varian="bahaya" 
                        ukuran="sm"
                        ::disabled="alasanTolak.trim().length < 5"
                    >
                        Konfirmasi Penolakan
                    </x-tombol>
                </div>
            </form>
        </x-modal>

        <!-- Modal Setujui Permohonan -->
        <x-modal nama="setujui-detail" judul="Konfirmasi Persetujuan Pengajuan" ukuran="md">
            <form 
                action="#" 
                method="POST" 
                @submit.prevent="
                    window.dispatchEvent(new CustomEvent('tutup-modal-setujui-detail'));
                    window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Permohonan berhasil disetujui dan dokumen resmi langsung diterbitkan.', tipe: 'sukses' } }));
                " 
                class="space-y-4"
            >
                <p class="text-xs text-neutral-600 leading-relaxed">
                    Anda akan menyetujui tiket <strong class="text-[#191919] font-mono">{{ $data['nomor_tiket'] }}</strong> untuk diteruskan ke tahap penomoran dan penerbitan dokumen resmi ber-QR Code.
                </p>

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol 
                        type="button" 
                        varian="sekunder" 
                        ukuran="sm" 
                        onclick="window.dispatchEvent(new CustomEvent('tutup-modal-setujui-detail'))"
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

        <!-- Modal Unggah Revisi Detail -->
        <x-modal nama="unggah-revisi-detail" judul="Unggah Berkas Revisi" ukuran="lg">
            <form 
                action="#" 
                method="POST" 
                @submit.prevent="
                    window.dispatchEvent(new CustomEvent('tutup-modal-unggah-revisi-detail'));
                    window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Berkas perbaikan berhasil diunggah! Status tiket kembali Dalam Verifikasi.', tipe: 'sukses' } }));
                " 
                class="space-y-4"
            >
                <x-unggah-berkas 
                    label="Unggah Berkas Proposal / Surat Revisi yang Telah Disahkan"
                    bantuan="Format PDF, ukuran maksimal 10 MB. Wajib mencantumkan stempel basah."
                    :wajib="true"
                />

                <div class="pt-2 flex items-center justify-end gap-2 border-t border-[#C9C5BE]">
                    <x-tombol 
                        type="button" 
                        varian="sekunder" 
                        ukuran="sm" 
                        onclick="window.dispatchEvent(new CustomEvent('tutup-modal-unggah-revisi-detail'))"
                    >
                        Batal
                    </x-tombol>
                    <x-tombol 
                        type="submit" 
                        varian="utama" 
                        ukuran="sm"
                    >
                        Kirim Berkas Revisi
                    </x-tombol>
                </div>
            </form>
        </x-modal>
    </div>
</x-layouts.app>
