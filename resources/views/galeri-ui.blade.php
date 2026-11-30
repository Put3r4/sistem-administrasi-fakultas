<x-layouts.app title="Galeri Komponen UI - FRS UTS">
    <div class="min-h-screen bg-[#F0EDE8] pb-16">
        <!-- Topbar Galeri -->
        <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-[#C9C5BE] px-4 sm:px-8 py-3.5 shadow-2xs">
            <div class="max-w-7xl mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-3.5 h-3.5 rounded-sm bg-[#BB080B]" aria-hidden="true"></span>
                    <div>
                        <h1 class="text-base font-bold text-[#191919]">Design System & Galeri Komponen</h1>
                        <p class="text-xs text-neutral-500">Fakultas Rekayasa Sistem · Universitas Teknologi Sumbawa</p>
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <x-pengalih-peran />
                    <x-lonceng-notifikasi />
                </div>
            </div>
        </header>

        <main class="max-w-7xl mx-auto px-4 sm:px-8 pt-8 space-y-12">
            <!-- Header Halaman & Breadcrumb -->
            <div>
                <x-breadcrumb :items="['Dokumentasi Desain', 'Galeri Komponen (/_ui)']" />
                <div class="mt-4">
                    <x-judul-halaman 
                        judul="Katalog Komponen Antarmuka" 
                        deskripsi="Seluruh komponen Blade anonim sistem administrasi FRS dengan tema visual Milano Red, Carrara, Chalk, Slate, dan Carbon Black."
                    >
                        <x-slot:aksi>
                            <x-tombol 
                                varian="utama" 
                                ukuran="sm" 
                                onclick="window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Tema desain aktif: Milano Red & Plus Jakarta Sans', tipe: 'sukses' } }))"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Uji Notifikasi Toast</span>
                            </x-tombol>
                        </x-slot:aksi>
                    </x-judul-halaman>
                </div>
            </div>

            <!-- Bagian 1: Tombol (x-tombol) -->
            <section class="space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-[#C9C5BE]">
                    <h2 class="text-lg font-bold text-[#191919]">1. Tombol (x-tombol)</h2>
                    <span class="text-xs text-neutral-500 font-mono">components/tombol.blade.php</span>
                </div>

                <x-kartu judul="Varian & Keadaan Tombol">
                    <div class="space-y-6">
                        <!-- Varian Utama -->
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-3">Varian Warna</p>
                            <div class="flex flex-wrap items-center gap-3">
                                <x-tombol varian="utama">Utama (Milano Red)</x-tombol>
                                <x-tombol varian="sekunder">Sekunder (Garis Slate)</x-tombol>
                                <x-tombol varian="hantu">Hantu (Ghost)</x-tombol>
                                <x-tombol varian="bahaya">Bahaya (Danger)</x-tombol>
                            </div>
                        </div>

                        <!-- Ukuran -->
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-3">Ukuran</p>
                            <div class="flex flex-wrap items-center gap-3">
                                <x-tombol ukuran="sm">Kecil (sm)</x-tombol>
                                <x-tombol ukuran="md">Sedang (md)</x-tombol>
                                <x-tombol ukuran="lg">Besar (lg)</x-tombol>
                            </div>
                        </div>

                        <!-- Keadaan Khusus -->
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-3">Keadaan Khusus</p>
                            <div class="flex flex-wrap items-center gap-3">
                                <x-tombol varian="utama" :disabled="true">Nonaktif (Disabled)</x-tombol>
                                <x-tombol varian="sekunder" :disabled="true">Sekunder Nonaktif</x-tombol>
                                <x-tombol varian="utama" :memuat="true">Memproses...</x-tombol>
                                <x-tombol varian="sekunder" :memuat="true">Memuat Data...</x-tombol>
                            </div>
                        </div>
                    </div>
                </x-kartu>
            </section>

            <!-- Bagian 2: Kontrol Formulir Dasar -->
            <section class="space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-[#C9C5BE]">
                    <h2 class="text-lg font-bold text-[#191919]">2. Kontrol Formulir (Input, Select, Textarea, Centang, Radio)</h2>
                    <span class="text-xs text-neutral-500 font-mono">x-input, x-pilihan, x-area-teks, x-kotak-centang, x-radio</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Text Input & Select -->
                    <x-kartu judul="Input Teks & Pilihan">
                        <div class="space-y-4">
                            <x-input 
                                label="Nama Lengkap" 
                                placeholder="cth. Budiman Saputra" 
                                bantuan="Sesuai kartu identitas resmi."
                                :wajib="true"
                            />

                            <x-input 
                                label="Nomor Induk Mahasiswa (NIM)" 
                                placeholder="cth. 210101001" 
                                awalan="NIM"
                            />

                            <x-input 
                                label="Email Pengguna (Contoh Galat)" 
                                placeholder="nama@uts.ac.id" 
                                value="email-salah.com"
                                galat="Format alamat email tidak valid."
                            />

                            <x-input 
                                label="Kolom Nonaktif" 
                                value="Data Terkunci dari Pusat" 
                                :disabled="true"
                            />

                            <x-pilihan label="Program Studi" :wajib="true">
                                <option value="ti">Teknik Informatika</option>
                                <option value="ts">Teknik Sipil</option>
                                <option value="te">Teknik Elektro</option>
                                <option value="tm">Teknik Mesin</option>
                                <option value="ti_ind">Teknik Industri</option>
                                <option value="ts_sis">Teknologi Sistem Informasi</option>
                            </x-pilihan>
                        </div>
                    </x-kartu>

                    <!-- Textarea & Pilihan Boolean -->
                    <x-kartu judul="Area Teks, Centang & Radio">
                        <div class="space-y-5">
                            <x-area-teks 
                                label="Alasan Permohonan Surat" 
                                placeholder="Jelaskan kebutuhan pengajuan surat secara rinci..." 
                                bantuan="Minimal 20 karakter."
                                :baris="3"
                                :wajib="true"
                            />

                            <x-area-teks 
                                label="Catatan Revisi (Contoh Galat)" 
                                placeholder="Catatan perbaikan..." 
                                galat="Alasan perbaikan wajib diisi secara jelas."
                                :baris="2"
                            />

                            <div class="pt-2 border-t border-[#C9C5BE]/60">
                                <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-3">Kotak Centang (Checkbox)</p>
                                <div class="space-y-3">
                                    <x-kotak-centang 
                                        name="setuju" 
                                        label="Saya menyatakan data yang saya kirimkan adalah benar dan dapat dipertanggungjawabkan." 
                                        :checked="true"
                                    />
                                    <x-kotak-centang 
                                        name="notif_email" 
                                        label="Kirimkan notifikasi perubahan status ke email pribadi" 
                                        bantuan="Pemberitahuan resmi tetap tersimpan pada lonceng sistem."
                                    />
                                    <x-kotak-centang 
                                        name="kunci" 
                                        label="Pilihan nonaktif" 
                                        :disabled="true"
                                    />
                                </div>
                            </div>

                            <div class="pt-2 border-t border-[#C9C5BE]/60">
                                <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-3">Pilihan Radio</p>
                                <div class="space-y-2">
                                    <x-radio name="semester" value="ganjil" label="Semester Ganjil 2026/2027" :checked="true" />
                                    <x-radio name="semester" value="genap" label="Semester Genap 2026/2027" />
                                    <x-radio name="semester" value="pendek" label="Semester Pendek (Nonaktif)" :disabled="true" />
                                </div>
                            </div>
                        </div>
                    </x-kartu>
                </div>
            </section>

            <!-- Bagian 3: Pemilih Tanggal & Waktu (Flatpickr Indonesia) -->
            <section class="space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-[#C9C5BE]">
                    <h2 class="text-lg font-bold text-[#191919]">3. Pemilih Tanggal & Waktu (Flatpickr Bahasa Indonesia)</h2>
                    <span class="text-xs text-neutral-500 font-mono">x-input-tanggal, x-input-waktu, x-input-rentang-tanggal</span>
                </div>

                <x-kartu judul="Konfigurasi Tanggal & Waktu WITA">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <x-input-tanggal 
                            label="Tanggal Pengajuan (dd/mm/yyyy)" 
                            bantuan="Format standar d/m/Y dengan kalender berbahasa Indonesia."
                            :wajib="true"
                        />

                        <x-input-waktu 
                            label="Waktu Pelaksanaan (24 Jam)" 
                            bantuan="Format 24 jam JJ:MM (tanpa AM/PM)."
                            :wajib="true"
                        />

                        <x-input-rentang-tanggal 
                            label="Rentang Waktu Cuti / Magang" 
                            bantuan="Pilih tanggal mulai hingga tanggal selesai."
                        />
                    </div>
                </x-kartu>
            </section>

            <!-- Bagian 4: Unggah Berkas -->
            <section class="space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-[#C9C5BE]">
                    <h2 class="text-lg font-bold text-[#191919]">4. Komponen Unggah Berkas (x-unggah-berkas)</h2>
                    <span class="text-xs text-neutral-500 font-mono">components/unggah-berkas.blade.php</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-kartu judul="Area Seret dan Lepas (Kosong)">
                        <x-unggah-berkas 
                            label="Berkas Proposal Skripsi / Magang" 
                            bantuan="Format PDF, JPG, PNG. Ukuran maksimal 10 MB"
                            :wajib="true"
                        />
                    </x-kartu>

                    <x-kartu judul="Keadaan Berkas Terunggah (Simulasi UI)">
                        <x-unggah-berkas 
                            label="Kartu Hasil Studi (KHS) Terverifikasi" 
                            :contohFile="['nama' => 'KHS_Semester_6_Final.pdf', 'ukuran' => '1.8 MB', 'jenis' => 'PDF']"
                        />
                    </x-kartu>
                </div>
            </section>

            <!-- Bagian 5: Status Badges (Peta Status Lengkap) -->
            <section class="space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-[#C9C5BE]">
                    <h2 class="text-lg font-bold text-[#191919]">5. Lencana Status (x-badge)</h2>
                    <span class="text-xs text-neutral-500 font-mono">Peta Status Dokumen, Pengajuan & Akun</span>
                </div>

                <x-kartu judul="Status Layanan & Pengajuan">
                    <div class="space-y-5">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-2.5">Alur Status Pengajuan</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge status="draf" />
                                <x-badge status="diajukan" />
                                <x-badge status="dalam_verifikasi" />
                                <x-badge status="perlu_revisi" />
                                <x-badge status="disetujui" />
                                <x-badge status="diterbitkan" />
                                <x-badge status="selesai" />
                                <x-badge status="ditolak" />
                                <x-badge status="dibatalkan" />
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[#C9C5BE]/60">
                            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-2.5">Status Akun Pengguna</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge status="menunggu" />
                                <x-badge status="aktif" />
                                <x-badge status="ditolak" />
                                <x-badge status="nonaktif" />
                            </div>
                        </div>

                        <div class="pt-4 border-t border-[#C9C5BE]/60">
                            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500 mb-2.5">Status Dokumen & Verifikasi Persyaratan</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <x-badge status="sah" />
                                <x-badge status="sesuai" />
                                <x-badge varian="sukses" label="Sukses Mandiri" />
                                <x-badge varian="peringatan" label="Peringatan Mandiri" />
                                <x-badge varian="info" label="Info Mandiri" />
                                <x-badge varian="bahaya" label="Bahaya Mandiri" />
                            </div>
                        </div>
                    </div>
                </x-kartu>
            </section>

            <!-- Bagian 6: Kartu Statistik, Tabel & Paginasi -->
            <section class="space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-[#C9C5BE]">
                    <h2 class="text-lg font-bold text-[#191919]">6. Tampilan Data (x-kartu-statistik, x-tabel, x-paginasi)</h2>
                    <span class="text-xs text-neutral-500 font-mono">Tabel responsif selang-seling Chalk</span>
                </div>

                <!-- Kartu Statistik -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <x-kartu-statistik 
                        label="Pengajuan Masuk" 
                        nilai="128" 
                        tren="+14%" 
                        trenTipe="positif" 
                        keterangan="Minggu ini"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </x-kartu-statistik>

                    <x-kartu-statistik 
                        label="Menunggu Verifikasi" 
                        nilai="19" 
                        tren="+3 berkas" 
                        trenTipe="negatif" 
                        keterangan="Perlu penanganan"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </x-kartu-statistik>

                    <x-kartu-statistik 
                        label="Dokumen Terbit" 
                        nilai="842" 
                        tren="+32%" 
                        trenTipe="positif" 
                        keterangan="Semester aktif"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </x-kartu-statistik>

                    <x-kartu-statistik 
                        label="Peminjaman Aktif" 
                        nilai="7" 
                        tren="Konstan" 
                        trenTipe="netral" 
                        keterangan="Ruangan & Alat"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                    </x-kartu-statistik>
                </div>

                <!-- Tabel & Paginasi -->
                <x-tabel :kolom="[
                    ['key' => 'nomor', 'label' => 'No. Tiket', 'sortable' => true],
                    ['key' => 'pemohon', 'label' => 'Nama Pemohon', 'sortable' => true],
                    ['key' => 'layanan', 'label' => 'Layanan', 'sortable' => false],
                    ['key' => 'tanggal', 'label' => 'Tanggal & Waktu (WITA)', 'sortable' => true],
                    ['key' => 'status', 'label' => 'Status', 'sortable' => true],
                    ['key' => 'aksi', 'label' => 'Aksi', 'sortable' => false],
                ]">
                    <tr>
                        <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#BB080B]">#FRS-2026-001</td>
                        <td class="px-5 py-3.5 font-medium">Saputra Budiman (210101001)</td>
                        <td class="px-5 py-3.5">Surat Pengantar Magang</td>
                        <td class="px-5 py-3.5 tabular-nums text-neutral-600">09/11/2026 · 09.30 WITA</td>
                        <td class="px-5 py-3.5"><x-badge status="dalam_verifikasi" /></td>
                        <td class="px-5 py-3.5">
                            <x-tombol varian="sekunder" ukuran="sm">Periksa</x-tombol>
                        </td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#BB080B]">#FRS-2026-002</td>
                        <td class="px-5 py-3.5 font-medium">Nabila Putri (210101015)</td>
                        <td class="px-5 py-3.5">Surat Keterangan Mahasiswa Aktif</td>
                        <td class="px-5 py-3.5 tabular-nums text-neutral-600">09/11/2026 · 08.45 WITA</td>
                        <td class="px-5 py-3.5"><x-badge status="disetujui" /></td>
                        <td class="px-5 py-3.5">
                            <x-tombol varian="sekunder" ukuran="sm">Unduh</x-tombol>
                        </td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#BB080B]">#FRS-2026-003</td>
                        <td class="px-5 py-3.5 font-medium">Fikri Andika (200102030)</td>
                        <td class="px-5 py-3.5">Peminjaman Ruang Lab Jaringan</td>
                        <td class="px-5 py-3.5 tabular-nums text-neutral-600">08/11/2026 · 14.15 WITA</td>
                        <td class="px-5 py-3.5"><x-badge status="perlu_revisi" /></td>
                        <td class="px-5 py-3.5">
                            <x-tombol varian="sekunder" ukuran="sm">Detail</x-tombol>
                        </td>
                    </tr>
                    <tr>
                        <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#BB080B]">#FRS-2026-004</td>
                        <td class="px-5 py-3.5 font-medium">Siti Rahma (210103004)</td>
                        <td class="px-5 py-3.5">Permohonan Ujian Remedial</td>
                        <td class="px-5 py-3.5 tabular-nums text-neutral-600">07/11/2026 · 11.20 WITA</td>
                        <td class="px-5 py-3.5"><x-badge status="ditolak" /></td>
                        <td class="px-5 py-3.5">
                            <x-tombol varian="sekunder" ukuran="sm">Alasan</x-tombol>
                        </td>
                    </tr>

                    <x-slot:paginasi>
                        <x-paginasi :total="45" :dari="1" :sampai="4" :halamanSekarang="1" :totalHalaman="5" />
                    </x-slot:paginasi>
                </x-tabel>
            </section>

            <!-- Bagian 7: Tab, Stepper & Linimasa -->
            <section class="space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-[#C9C5BE]">
                    <h2 class="text-lg font-bold text-[#191919]">7. Navigasi & Progres (x-tab, x-stepper, x-linimasa)</h2>
                    <span class="text-xs text-neutral-500 font-mono">Formulir bertahap dan pelacakan riwayat</span>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <!-- Tab & Stepper -->
                    <div class="space-y-6">
                        <x-kartu judul="Komponen Tab (x-tab)">
                            <x-tab :tabs="[
                                ['id' => 'tab1', 'label' => 'Semua Pengajuan', 'badge' => '24'],
                                ['id' => 'tab2', 'label' => 'Perlu Tindakan', 'badge' => '3'],
                                ['id' => 'tab3', 'label' => 'Selesai', 'badge' => '21'],
                            ]">
                                <div x-show="tabAktif === 'tab1'" class="text-xs text-neutral-600 p-2">
                                    Menampilkan seluruh pengajuan administrasi fakultas untuk periode aktif.
                                </div>
                                <div x-show="tabAktif === 'tab2'" x-cloak class="text-xs text-neutral-600 p-2">
                                    Terdapat 3 berkas yang memerlukan tindakan verifikasi atau perbaikan dokumen.
                                </div>
                                <div x-show="tabAktif === 'tab3'" x-cloak class="text-xs text-neutral-600 p-2">
                                    Arsip 21 permohonan yang telah terbit atau selesai diproses.
                                </div>
                            </x-tab>
                        </x-kartu>

                        <x-kartu judul="Komponen Stepper Bertahap (x-stepper)">
                            <x-stepper 
                                :langkah="[
                                    ['nomor' => 1, 'judul' => 'Informasi Diri', 'deskripsi' => 'NIM & Prodi'],
                                    ['nomor' => 2, 'judul' => 'Unggah Berkas', 'deskripsi' => 'KHS & Bukti'],
                                    ['nomor' => 3, 'judul' => 'Konfirmasi', 'deskripsi' => 'Pernyataan Sah'],
                                ]"
                                :langkahAktif="2"
                            />
                        </x-kartu>
                    </div>

                    <!-- Linimasa Riwayat -->
                    <x-kartu judul="Linimasa Status Pengajuan (x-linimasa)">
                        <x-linimasa :items="[
                            [
                                'status' => 'disetujui',
                                'judul' => 'Pengajuan Disetujui Dekan',
                                'waktu' => '09/11/2026 · 14.30 WITA',
                                'aktor' => 'Dekan Fakultas Rekayasa Sistem',
                                'catatan' => 'Dokumen resmi telah ditandatangani secara digital dengan nomor FRS/042/2026.'
                            ],
                            [
                                'status' => 'dalam_verifikasi',
                                'judul' => 'Pemeriksaan Berkas Ulang Selesai',
                                'waktu' => '09/11/2026 · 10.15 WITA',
                                'aktor' => 'Admin Fakultas',
                                'catatan' => 'Berkas proposal yang diperbaiki telah memenuhi syarat.'
                            ],
                            [
                                'status' => 'perlu_revisi',
                                'judul' => 'Permintaan Perbaikan Berkas',
                                'waktu' => '08/11/2026 · 15.00 WITA',
                                'aktor' => 'Admin Fakultas',
                                'catatan' => 'Format surat rekomendasi perlu mencantumkan stempel basah instansi magang.'
                            ],
                            [
                                'status' => 'diajukan',
                                'judul' => 'Pengajuan Dikirim Pemohon',
                                'waktu' => '08/11/2026 · 09.00 WITA',
                                'aktor' => 'Ahmad Fauzi (Mahasiswa)',
                                'catatan' => 'Pengajuan surat permohonan magang industri.'
                            ],
                        ]" />
                    </x-kartu>
                </div>
            </section>

            <!-- Bagian 8: Alert, Modal, Drawer, Dropdown & Tooltip -->
            <section class="space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-[#C9C5BE]">
                    <h2 class="text-lg font-bold text-[#191919]">8. Dialog, Peringatan & Overlay</h2>
                    <span class="text-xs text-neutral-500 font-mono">x-alert, x-modal, x-drawer, x-dropdown, x-tooltip</span>
                </div>

                <!-- Alert Variasi -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <x-alert tipe="info" judul="Informasi Periode">
                        Periode pendaftaran sidang yudisium semester ganjil ditutup pada 30/11/2026 pukul 23.59 WITA.
                    </x-alert>

                    <x-alert tipe="sukses" judul="Pengajuan Berhasil" :bisaDitutup="true">
                        Dokumen surat izin magang Anda telah terbit dan dapat diunduh.
                    </x-alert>

                    <x-alert tipe="peringatan" judul="Pemeriksaan Berkas" :bisaDitutup="true">
                        Ada 2 berkas yang membutuhkan persetujuan Kaprodi sebelum batas waktu.
                    </x-alert>

                    <x-alert tipe="bahaya" judul="Pengajuan Ditolak">
                        Permohonan remedial tidak memenuhi syarat kehadiran minimum 75%.
                    </x-alert>
                </div>

                <!-- Pemicu Modal & Drawer -->
                <x-kartu judul="Interaksi Modal, Drawer, Dropdown & Tooltip">
                    <div class="flex flex-wrap items-center gap-4">
                        <!-- Pemicu Modal -->
                        <x-tombol 
                            varian="utama" 
                            onclick="window.dispatchEvent(new CustomEvent('buka-modal-demo'))"
                        >
                            Buka Modal Dialog
                        </x-tombol>

                        <!-- Pemicu Drawer -->
                        <x-tombol 
                            varian="sekunder" 
                            onclick="window.dispatchEvent(new CustomEvent('buka-drawer-demo'))"
                        >
                            Buka Drawer Samping
                        </x-tombol>

                        <!-- Dropdown Sederhana -->
                        <x-dropdown posisi="kiri" lebar="w-56">
                            <x-slot:trigger>
                                <x-tombol varian="sekunder">
                                    <span>Pilihan Aksi</span>
                                    <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </x-tombol>
                            </x-slot:trigger>

                            <div class="py-1">
                                <a href="#" class="block px-4 py-2 text-xs text-[#191919] hover:bg-[#E8E5DF]">Cetak Berita Acara</a>
                                <a href="#" class="block px-4 py-2 text-xs text-[#191919] hover:bg-[#E8E5DF]">Kirim Notifikasi Ulang</a>
                                <div class="border-t border-[#C9C5BE]/60 my-1"></div>
                                <a href="#" class="block px-4 py-2 text-xs text-[#BB080B] font-semibold hover:bg-red-50">Batalkan Dokumen</a>
                            </div>
                        </x-dropdown>

                        <!-- Tooltip -->
                        <x-tooltip teks="QR Code resmi berstandar verifikasi publik UTS" posisi="atas">
                            <span class="px-3 py-2 bg-[#E8E5DF] border border-[#C9C5BE] rounded-xl text-xs font-semibold text-[#191919] cursor-help">
                                Arahkan Kursor ke Sini (Tooltip)
                            </span>
                        </x-tooltip>
                    </div>
                </x-kartu>

                <!-- Definisi Modal Demo -->
                <x-modal nama="demo" judul="Konfirmasi Penerbitan Dokumen Resmi">
                    <p class="text-sm text-neutral-600 leading-relaxed">
                        Anda akan menerbitkan dokumen resmi dengan QR Code bertanda tangan digital Dekan. Dokumen yang diterbitkan akan tercatat dalam audit log dan dapat diverifikasi publik.
                    </p>
                    <div class="mt-4 p-3 bg-[#E8E5DF]/50 rounded-xl border border-[#C9C5BE] text-xs space-y-1">
                        <div><strong>Jenis:</strong> Surat Keterangan Mahasiswa Aktif</div>
                        <div><strong>Penerbit:</strong> Admin Fakultas Rekayasa Sistem</div>
                        <div><strong>Waktu:</strong> 09/11/2026 · 14.30 WITA</div>
                    </div>

                    <x-slot:footer>
                        <x-tombol varian="hantu" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-demo'))">
                            Batal
                        </x-tombol>
                        <x-tombol varian="utama" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-modal-demo')); window.dispatchEvent(new CustomEvent('tampil-toast', { detail: { pesan: 'Dokumen berhasil diterbitkan!', tipe: 'sukses' } }));">
                            Konfirmasi & Terbitkan
                        </x-tombol>
                    </x-slot:footer>
                </x-modal>

                <!-- Definisi Drawer Demo -->
                <x-drawer nama="demo" judul="Detail Pengajuan Berkas" lebar="max-w-md">
                    <div class="space-y-4 text-xs text-[#191919]">
                        <div>
                            <span class="text-neutral-500 block mb-0.5">Nomor Tiket</span>
                            <span class="font-mono font-bold text-sm text-[#BB080B]">#FRS-2026-001</span>
                        </div>

                        <div>
                            <span class="text-neutral-500 block mb-0.5">Status Pengajuan</span>
                            <x-badge status="dalam_verifikasi" />
                        </div>

                        <div>
                            <span class="text-neutral-500 block mb-0.5">Mahasiswa Pemohon</span>
                            <p class="font-medium">Saputra Budiman (NIM: 210101001)</p>
                            <p class="text-neutral-500">Program Studi Teknik Informatika</p>
                        </div>

                        <div class="pt-3 border-t border-[#C9C5BE]/60">
                            <span class="text-neutral-500 block mb-1.5 font-semibold">Berkas Dilampirkan</span>
                            <div class="p-3 bg-[#E8E5DF]/40 border border-[#C9C5BE] rounded-xl flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-xs bg-[#BB080B] text-white px-1.5 py-0.5 rounded">PDF</span>
                                    <span class="font-medium truncate max-w-[180px]">Proposal_Magang.pdf</span>
                                </div>
                                <x-tombol varian="sekunder" ukuran="sm">Unduh</x-tombol>
                            </div>
                        </div>
                    </div>

                    <x-slot:footer>
                        <x-tombol varian="hantu" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-drawer-demo'))">
                            Tutup
                        </x-tombol>
                        <x-tombol varian="utama" ukuran="sm" onclick="window.dispatchEvent(new CustomEvent('tutup-drawer-demo'))">
                            Simpan Perubahan
                        </x-tombol>
                    </x-slot:footer>
                </x-drawer>
            </section>

            <!-- Bagian 9: Kosong (Empty State) & Skeleton (Loading) -->
            <section class="space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-[#C9C5BE]">
                    <h2 class="text-lg font-bold text-[#191919]">9. Keadaan Khusus (x-kosong & x-skeleton)</h2>
                    <span class="text-xs text-neutral-500 font-mono">Pemuatan animasi dan keadaan data nihil</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Komponen Kosong -->
                    <x-kartu judul="Keadaan Kosong (Empty State)">
                        <x-kosong 
                            judul="Tidak Ada Pengajuan Aktif" 
                            deskripsi="Anda belum memiliki permohonan surat atau peminjaman yang sedang diproses pada periode ini."
                            tombolTeks="Ajukan Layanan Baru"
                            tombolUrl="#"
                        />
                    </x-kartu>

                    <!-- Komponen Skeleton -->
                    <x-kartu judul="Keadaan Memuat (Skeleton Animation)">
                        <div class="space-y-4">
                            <div class="flex items-center gap-3">
                                <x-skeleton tipe="lingkaran" />
                                <div class="space-y-2 flex-1">
                                    <x-skeleton tinggi="h-4" lebar="w-3/4" />
                                    <x-skeleton tinggi="h-3" lebar="w-1/2" />
                                </div>
                            </div>
                            <x-skeleton tipe="baris" tinggi="h-10" />
                            <x-skeleton tipe="baris" tinggi="h-16" />
                            <div class="flex items-center justify-end gap-2 pt-2">
                                <x-skeleton tipe="tombol" />
                                <x-skeleton tipe="tombol" />
                            </div>
                        </div>
                    </x-kartu>
                </div>
            </section>

            <!-- Bagian 10: Templat Halaman Standar (Tahap 5) -->
            <section class="space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-[#C9C5BE]">
                    <div>
                        <h2 class="text-lg font-bold text-[#191919]">10. Templat Halaman Standar (Tahap 5: Modul M3 - M7)</h2>
                        <p class="text-xs text-neutral-500">Empat pola templat antarmuka konsisten yang dipakai ulang di seluruh modul administrasi FRS UTS.</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#BB080B]/10 text-[#BB080B]">
                        Tahap 5 Selesai
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- 1. Templat Daftar -->
                    <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B] transition-colors">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase bg-[#BB080B]/10 text-[#BB080B]">
                                    Templat 1
                                </span>
                                <span class="text-xs text-neutral-500 font-mono">templat/daftar.blade.php</span>
                            </div>
                            <h3 class="text-base font-bold text-[#191919]">Templat Daftar</h3>
                            <p class="text-xs text-neutral-600 leading-relaxed">
                                Tata letak tabel pengajuan dengan judul halaman, kontrol filter (kategori & status), kolom pencarian interaktif, zebra striping, paginasi, dan keadaan kosong (x-kosong) jika data nihil.
                            </p>
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/60 text-[11px] text-neutral-600 space-y-1">
                                <p class="font-bold text-[#191919]">Fitur Utama:</p>
                                <p>&bull; Saring berdasarkan jenis layanan & status tiket</p>
                                <p>&bull; Pencarian instan sisi klien dengan Alpine.js</p>
                                <p>&bull; Paginasi standar FRS UTS</p>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#C9C5BE]/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-neutral-500">Rute: /_ui/templat/daftar</span>
                            <x-tombol varian="utama" ukuran="sm" href="{{ route('ui.templat.daftar') }}">
                                <span>Buka Templat Daftar</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </x-tombol>
                        </div>
                    </div>

                    <!-- 2. Templat Detail Pengajuan -->
                    <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B] transition-colors">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase bg-[#BB080B]/10 text-[#BB080B]">
                                    Templat 2
                                </span>
                                <span class="text-xs text-neutral-500 font-mono">templat/detail-pengajuan.blade.php</span>
                            </div>
                            <h3 class="text-base font-bold text-[#191919]">Templat Detail Pengajuan</h3>
                            <p class="text-xs text-neutral-600 leading-relaxed">
                                Halaman detail tiket: kepala berisi no. tiket, pemohon, badge status, tombol aksi (Setujui/Tolak), bilah alert "Perlu Revisi", dan 5 tab (Ringkasan, Persyaratan dengan status Menunggu/Sesuai/Ditolak, Berkas riwayat versi, Riwayat x-linimasa, Dokumen).
                            </p>
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/60 text-[11px] text-neutral-600 space-y-1">
                                <p class="font-bold text-[#191919]">Fitur Utama:</p>
                                <p>&bull; Bilah peringatan merah revisi dengan alasan verifikator</p>
                                <p>&bull; Pemeriksaan butir persyaratan (Menunggu, Sesuai, Ditolak)</p>
                                <p>&bull; Riwayat versi berkas (v1, v2) dan linimasa perjalanan</p>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#C9C5BE]/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-neutral-500">Rute: /_ui/templat/detail-pengajuan</span>
                            <x-tombol varian="utama" ukuran="sm" href="{{ route('ui.templat.detail-pengajuan') }}">
                                <span>Buka Templat Detail</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </x-tombol>
                        </div>
                    </div>

                    <!-- 3. Templat Formulir Bertahap -->
                    <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B] transition-colors">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase bg-[#BB080B]/10 text-[#BB080B]">
                                    Templat 3
                                </span>
                                <span class="text-xs text-neutral-500 font-mono">templat/formulir-bertahap.blade.php</span>
                            </div>
                            <h3 class="text-base font-bold text-[#191919]">Templat Formulir Bertahap</h3>
                            <p class="text-xs text-neutral-600 leading-relaxed">
                                Alur formulir bertahap 4 langkah dengan stepper (x-stepper): Data Pemohon, Detail Riset/Mitra, Slot Unggah Berkas Persyaratan terpisah, dan Konfirmasi Ringkasan Akhir sebelum kirim. Dilengkapi tombol Simpan Draf.
                            </p>
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/60 text-[11px] text-neutral-600 space-y-1">
                                <p class="font-bold text-[#191919]">Fitur Utama:</p>
                                <p>&bull; Navigasi langkah mundur-maju dengan validasi</p>
                                <p>&bull; Slot x-unggah-berkas satu per satu per persyaratan</p>
                                <p>&bull; Pernyataan integritas data sebelum tombol kirim aktif</p>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#C9C5BE]/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-neutral-500">Rute: /_ui/templat/formulir-bertahap</span>
                            <x-tombol varian="utama" ukuran="sm" href="{{ route('ui.templat.formulir-bertahap') }}">
                                <span>Buka Templat Formulir</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </x-tombol>
                        </div>
                    </div>

                    <!-- 4. Templat Detail Dokumen Terbit -->
                    <div class="p-6 rounded-3xl bg-white border border-[#C9C5BE] shadow-xs flex flex-col justify-between space-y-4 hover:border-[#BB080B] transition-colors">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold uppercase bg-[#BB080B]/10 text-[#BB080B]">
                                    Templat 4
                                </span>
                                <span class="text-xs text-neutral-500 font-mono">templat/detail-dokumen.blade.php</span>
                            </div>
                            <h3 class="text-base font-bold text-[#191919]">Templat Detail Dokumen Terbit</h3>
                            <p class="text-xs text-neutral-600 leading-relaxed">
                                Halaman dokumen resmi terbit: pratinjau lembar surat PDF tiruan dengan kop surat FRS UTS, nomor SK, penandatangan Dekan, hash integritas SHA-256, QR Code verifikasi, dan tombol Lihat, Cetak, Unduh, serta Batalkan.
                            </p>
                            <div class="p-3 rounded-xl bg-[#F0EDE8]/60 border border-[#C9C5BE]/60 text-[11px] text-neutral-600 space-y-1">
                                <p class="font-bold text-[#191919]">Fitur Utama:</p>
                                <p>&bull; Mockup visual lembar kertas surat resmi berkepala surat</p>
                                <p>&bull; Kode QR otentik menautkan ke halaman /verifikasi/{token}</p>
                                <p>&bull; Modal pembatalan dokumen wajib alasan (khusus Dekan/Super Admin)</p>
                            </div>
                        </div>

                        <div class="pt-3 border-t border-[#C9C5BE]/60 flex items-center justify-between">
                            <span class="text-xs font-medium text-neutral-500">Rute: /_ui/templat/detail-dokumen</span>
                            <x-tombol varian="utama" ukuran="sm" href="{{ route('ui.templat.detail-dokumen') }}">
                                <span>Buka Templat Dokumen</span>
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </x-tombol>
                        </div>
                    </div>
                </div>
            </section>
        </main>
    </div>
</x-layouts.app>
