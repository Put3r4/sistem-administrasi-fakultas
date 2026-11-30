<x-layouts.app>
    <x-slot:title>Templat Formulir Bertahap - FRS UTS</x-slot:title>

    <x-slot:breadcrumbs>
        [
            ['label' => 'Dasbor', 'url' => route('dasbor')],
            ['label' => 'Templat', 'url' => route('ui.galeri')],
            ['label' => 'Formulir Bertahap']
        ]
    </x-slot:breadcrumbs>

    @php
        $data = \App\Support\DataDummyUi::dataTemplatFormulir();
    @endphp

    <div class="space-y-6 max-w-4xl mx-auto" x-data="{
        langkahAktif: 1,
        form: {
            nama: '{{ $data['data_awal']['nama'] }}',
            nim: '{{ $data['data_awal']['nim'] }}',
            prodi: '{{ $data['data_awal']['prodi'] }}',
            email: '{{ $data['data_awal']['email'] }}',
            telepon: '{{ $data['data_awal']['telepon'] }}',
            semester: '{{ $data['data_awal']['semester'] }}',
            dosen_pa: '{{ $data['data_awal']['dosen_pa'] }}',
            judul_riset: '{{ $data['data_awal']['judul_riset'] }}',
            nama_instansi: '{{ $data['data_awal']['nama_instansi'] }}',
            tujuan_surat: '{{ $data['data_awal']['tujuan_surat'] }}',
            alamat_instansi: '{{ $data['data_awal']['alamat_instansi'] }}',
            tanggal_mulai: '{{ $data['data_awal']['tanggal_mulai'] }}',
            tanggal_selesai: '{{ $data['data_awal']['tanggal_selesai'] }}',
            setuju_pernyataan: false
        },
        lanjutLangkah() {
            if (this.langkahAktif < 4) {
                this.langkahAktif++;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
        kembaliLangkah() {
            if (this.langkahAktif > 1) {
                this.langkahAktif--;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        },
        simpanDraf() {
            window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Draf formulir berhasil disimpan! Anda dapat melanjutkannya nanti.', tipe: 'sukses' } }));
        },
        kirimPengajuan() {
            if (!this.form.setuju_pernyataan) {
                window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Harap centang persetujuan kebenaran data sebelum mengirim.', tipe: 'bahaya' } }));
                return;
            }
            window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Permohonan berhasil diajukan dengan nomor tiket FRS-TA-2026-11-0021!', tipe: 'sukses' } }));
            setTimeout(() => {
                window.location.href = '{{ route('ui.templat.detail-pengajuan') }}';
            }, 1200);
        }
    }">
        <!-- Header Formulir -->
        <div class="space-y-1 pb-2 border-b border-[#C9C5BE]">
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#191919] tracking-tight">
                {{ $data['judul_formulir'] }}
            </h1>
            <p class="text-xs sm:text-sm text-neutral-600">
                {{ $data['deskripsi'] }}
            </p>
        </div>

        <!-- Komponen x-stepper (4 Langkah) -->
        <div class="p-4 sm:p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs">
            <x-stepper :langkah="$data['langkah']" alpineLangkah="langkahAktif" />
        </div>

        <!-- Wadah Formulir Bertahap -->
        <div class="p-6 sm:p-8 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs space-y-6">
            <!-- LANGKAH 1: Data Pemohon -->
            <div x-show="langkahAktif === 1" class="space-y-5">
                <div class="border-b border-[#C9C5BE] pb-3">
                    <h2 class="text-base font-bold text-[#191919]">Langkah 1: Konfirmasi Data Diri Pemohon</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Data terisi otomatis dari profil akun mahasiswa yang diverifikasi.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-input 
                        label="Nama Lengkap" 
                        name="nama" 
                        x-model="form.nama" 
                        :wajib="true"
                    />
                    <x-input 
                        label="Nomor Induk Mahasiswa (NIM)" 
                        name="nim" 
                        x-model="form.nim" 
                        :wajib="true"
                    />
                    <x-input 
                        label="Program Studi" 
                        name="prodi" 
                        x-model="form.prodi" 
                        :wajib="true"
                    />
                    <x-input 
                        label="Surel Institusi (@uts.ac.id)" 
                        type="email" 
                        name="email" 
                        x-model="form.email" 
                        :wajib="true"
                    />
                    <x-input 
                        label="Nomor WhatsApp Aktif" 
                        name="telepon" 
                        x-model="form.telepon" 
                        :wajib="true"
                    />
                    <x-input 
                        label="Dosen Pembimbing Akademik (PA)" 
                        name="dosen_pa" 
                        x-model="form.dosen_pa" 
                        :wajib="true"
                    />
                </div>
            </div>

            <!-- LANGKAH 2: Detail Penelitian & Mitra -->
            <div x-show="langkahAktif === 2" class="space-y-5" x-cloak>
                <div class="border-b border-[#C9C5BE] pb-3">
                    <h2 class="text-base font-bold text-[#191919]">Langkah 2: Detail Instansi dan Rencana Penelitian</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Tuliskan instansi tujuan surat dan judul naskah tugas akhir.</p>
                </div>

                <div class="space-y-4">
                    <x-area-teks 
                        label="Judul Rencana Skripsi / Tugas Akhir" 
                        name="judul_riset" 
                        x-model="form.judul_riset" 
                        :wajib="true"
                        baris="3"
                        placeholder="Tuliskan judul penelitian lengkap sesuai lembar proposal yang disetujui..."
                    />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input 
                            label="Nama Instansi / Lembaga / Perusahaan Tujuan" 
                            name="nama_instansi" 
                            x-model="form.nama_instansi" 
                            :wajib="true"
                            placeholder="Contoh: Dinas Pertanian dan Perkebunan Kab. Sumbawa"
                        />
                        <x-input 
                            label="Pejabat Tujuan Surat" 
                            name="tujuan_surat" 
                            x-model="form.tujuan_surat" 
                            :wajib="true"
                            placeholder="Contoh: Kepala Dinas / Direktur Utama"
                        />
                    </div>

                    <x-area-teks 
                        label="Alamat Lengkap Instansi Tujuan" 
                        name="alamat_instansi" 
                        x-model="form.alamat_instansi" 
                        :wajib="true"
                        baris="2"
                        placeholder="Jl. Raya Moyo Hilir, Sumbawa Besar, NTB"
                    />

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-input-tanggal 
                            label="Tanggal Mulai Riset" 
                            id="tgl-mulai-riset"
                            name="tanggal_mulai" 
                            x-model="form.tanggal_mulai" 
                            :wajib="true"
                            nilai="15/11/2026"
                        />
                        <x-input-tanggal 
                            label="Tanggal Selesai Riset" 
                            id="tgl-selesai-riset"
                            name="tanggal_selesai" 
                            x-model="form.tanggal_selesai" 
                            :wajib="true"
                            nilai="15/01/2027"
                        />
                    </div>
                </div>
            </div>

            <!-- LANGKAH 3: Slot Unggah Berkas Satu Per Persyaratan -->
            <div x-show="langkahAktif === 3" class="space-y-5" x-cloak>
                <div class="border-b border-[#C9C5BE] pb-3">
                    <h2 class="text-base font-bold text-[#191919]">Langkah 3: Unggah Berkas Persyaratan Administratif</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Unggah setiap dokumen persyaratan satu per satu sesuai ketentuan berkas.</p>
                </div>

                <div class="space-y-6">
                    @foreach($data['persyaratan_unggah'] as $pu)
                        <div class="p-4 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/60 space-y-2">
                            <x-unggah-berkas 
                                :id="$pu['id']"
                                :label="$pu['label']"
                                :bantuan="$pu['bantuan']"
                                :wajib="$pu['wajib']"
                                :contohFile="$pu['contoh']"
                            />
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- LANGKAH 4: Ringkasan Konfirmasi Sebelum Kirim -->
            <div x-show="langkahAktif === 4" class="space-y-5" x-cloak>
                <div class="border-b border-[#C9C5BE] pb-3">
                    <h2 class="text-base font-bold text-[#191919]">Langkah 4: Tinjauan dan Konfirmasi Akhir</h2>
                    <p class="text-xs text-neutral-500 mt-0.5">Periksa seluruh data sebelum pengajuan dikirimkan ke antrean verifikasi fakultas.</p>
                </div>

                <div class="p-5 rounded-2xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/60 space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-3 border-b border-[#C9C5BE]/60">
                        <div>
                            <span class="text-neutral-500 font-medium">Nama Mahasiswa:</span>
                            <p class="font-bold text-[#191919] mt-0.5" x-text="form.nama"></p>
                        </div>
                        <div>
                            <span class="text-neutral-500 font-medium">NIM & Program Studi:</span>
                            <p class="font-bold text-[#191919] mt-0.5" x-text="form.nim + ' · ' + form.prodi"></p>
                        </div>
                        <div>
                            <span class="text-neutral-500 font-medium">Surel & Kontak:</span>
                            <p class="font-bold text-[#191919] mt-0.5" x-text="form.email + ' · ' + form.telepon"></p>
                        </div>
                        <div>
                            <span class="text-neutral-500 font-medium">Dosen Pembimbing Akademik:</span>
                            <p class="font-bold text-[#191919] mt-0.5" x-text="form.dosen_pa"></p>
                        </div>
                    </div>

                    <div class="space-y-2 pb-3 border-b border-[#C9C5BE]/60">
                        <div>
                            <span class="text-neutral-500 font-medium">Judul Penelitian:</span>
                            <p class="font-bold text-[#191919] mt-0.5" x-text="form.judul_riset"></p>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                            <div>
                                <span class="text-neutral-500 font-medium">Instansi & Pejabat Tujuan:</span>
                                <p class="font-bold text-[#191919] mt-0.5" x-text="form.nama_instansi + ' (' + form.tujuan_surat + ')'"></p>
                            </div>
                            <div>
                                <span class="text-neutral-500 font-medium">Rentang Waktu Riset:</span>
                                <p class="font-bold text-[#BB080B] mt-0.5" x-text="form.tanggal_mulai + ' s.d. ' + form.tanggal_selesai"></p>
                            </div>
                        </div>
                    </div>

                    <!-- Ringkasan Berkas yang Terunggah -->
                    <div class="space-y-1">
                        <span class="text-neutral-500 font-medium">Berkas Persyaratan yang Disertakan:</span>
                        <ul class="list-disc list-inside space-y-0.5 text-neutral-700">
                            <li>Proposal Penelitian CNN Jagung.pdf (2.4 MB) - Sah</li>
                            <li>Transkrip Nilai 2101010031.pdf (540 KB) - Sah</li>
                            <li>KRS Genap 2025/2026.pdf (320 KB) - Sah</li>
                        </ul>
                    </div>
                </div>

                <!-- Kotak Centang Pernyataan Kebenaran Data -->
                <div class="p-4 rounded-2xl bg-white border border-[#C9C5BE] flex items-start gap-3">
                    <input 
                        type="checkbox" 
                        id="centang-pernyataan" 
                        x-model="form.setuju_pernyataan" 
                        class="w-4 h-4 mt-0.5 rounded text-[#BB080B] focus:ring-[#BB080B] border-[#C9C5BE]"
                    >
                    <label for="centang-pernyataan" class="text-xs text-[#191919] leading-relaxed cursor-pointer select-none">
                        Saya menyatakan dengan sebenarnya bahwa data dan dokumen yang saya unggah adalah sah dan benar. Apabila di kemudian hari ditemukan pemalsuan, saya bersedia menerima sanksi akademik sesuai peraturan Fakultas Rekayasa Sistem UTS.
                    </label>
                </div>
            </div>

            <!-- Tombol Navigasi Formulir (Simpan Draf, Kembali, Lanjut / Kirim) -->
            <div class="pt-4 border-t border-[#C9C5BE] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <x-tombol 
                        type="button" 
                        varian="sekunder" 
                        ukuran="sm" 
                        @click="simpanDraf()"
                    >
                        <svg class="w-4 h-4 text-neutral-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                        <span>Simpan Draf</span>
                    </x-tombol>
                </div>

                <div class="flex items-center gap-2.5">
                    <button
                        type="button"
                        x-show="langkahAktif > 1"
                        @click="kembaliLangkah()"
                        class="min-h-[44px] px-4 py-2 rounded-xl border border-[#C9C5BE] bg-white hover:bg-[#F0EDE8] text-xs font-semibold text-[#191919] transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        Kembali
                    </button>

                    <button
                        type="button"
                        x-show="langkahAktif < 4"
                        @click="lanjutLangkah()"
                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-[#BB080B] hover:bg-[#990609] text-white text-xs font-semibold transition-colors shadow-2xs flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#BB080B]"
                    >
                        <span>Langkah Berikutnya</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>

                    <button
                        type="button"
                        x-show="langkahAktif === 4"
                        @click="kirimPengajuan()"
                        :disabled="!form.setuju_pernyataan"
                        :class="form.setuju_pernyataan ? 'bg-[#1E6B37] hover:bg-[#165129]' : 'bg-neutral-300 cursor-not-allowed'"
                        class="min-h-[44px] px-6 py-2.5 rounded-xl text-white text-xs font-bold transition-colors shadow-xs flex items-center gap-2 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#1E6B37]"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                        <span>Kirim Permohonan Sekarang</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
