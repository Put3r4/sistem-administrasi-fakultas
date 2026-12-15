# Panduan Pengguna Resmi (User Manual)
## Sistem Administrasi Fakultas Rekayasa Sistem (FRS)
### Universitas Teknologi Sumbawa (UTS)

---

## Daftar Isi
1. [Pendahuluan](#pendahuluan)
2. [Panduan Mahasiswa](#1-panduan-mahasiswa)
   - [2.1 Registrasi, Verifikasi Akun, dan Login](#21-registrasi-verifikasi-akun-dan-login)
   - [2.2 Pengaktifan Autentikasi Dua Langkah (2FA TOTP)](#22-pengaktifan-autentikasi-dua-langkah-2fa-totp)
   - [2.3 Memilih Dosen PA dan Pembimbing Skripsi](#23-memilih-dosen-pa-dan-pembimbing-skripsi)
   - [2.4 Mengajukan Layanan Surat & Memantau Tiket](#24-mengajukan-layanan-surat--memantau-tiket)
   - [2.5 Mengunggah Ulang Berkas Revisi](#25-mengunggah-ulang-berkas-revisi)
   - [2.6 Peminjaman Fasilitas Sarpras (Ruangan & Inventaris)](#26-peminjaman-fasilitas-sarpras-ruangan--inventaris)
   - [2.7 Pendaftaran Yudisium Terpadu](#27-pendaftaran-yudisium-terpadu)
   - [2.8 Pencatatan Prestasi Mahasiswa (SIMKATMAWA)](#28-pencatatan-prestasi-mahasiswa-simkatmawa)
   - [2.9 Notifikasi Lonceng & Verifikasi QR Dokumen](#29-notifikasi-lonceng--verifikasi-qr-dokumen)
3. [Panduan Dosen](#2-panduan-dosen)
   - [3.1 Konfirmasi Permohonan Bimbingan Akademik & Skripsi](#31-konfirmasi-permohonan-bimbingan-akademik--skripsi)
   - [3.2 Fitur Pengalih Peran (Switch Peran)](#32-fitur-pengalih-peran-switch-peran)
   - [3.3 Pengajuan Surat Tugas Dosen (STD)](#33-pengajuan-surat-tugas-dosen-std)
   - [3.4 Verifikasi Form 06 Yudisium Mahasiswa Bimbingan](#34-verifikasi-form-06-yudisium-mahasiswa-bimbingan)
   - [3.5 Hak Akses Khusus Kaprodi dan Kepala Laboratorium](#35-hak-akses-khusus-kaprodi-dan-kepala-laboratorium)
4. [Panduan Admin Fakultas (Tata Usaha)](#3-panduan-admin-fakultas-tata-usaha)
   - [4.1 Antrean Verifikasi Paralel Dokumen Pengajuan](#41-antrean-verifikasi-paralel-dokumen-pengajuan)
   - [4.2 Penerbitan Surat Dinas & Penomoran Otomatis](#42-penerbitan-surat-dinas--penomoran-otomatis)
   - [4.3 Prosedur Pembatalan Dokumen Resmi](#43-prosedur-pembatalan-dokumen-resmi)
   - [4.4 Validasi Pembayaran Remedial](#44-validasi-pembayaran-remedial)
   - [4.5 Pengelolaan Sirkulasi Sarpras & Stok Real-Time](#45-pengelolaan-sirkulasi-sarpras--stok-real-time)
   - [4.6 Penetapan Kelulusan Yudisium & Ekspor Master Data](#46-penetapan-kelulusan-yudisium--ekspor-master-data)
   - [4.7 Verifikasi Prestasi & Ekspor SIMKATMAWA](#47-verifikasi-prestasi--ekspor-simkatmawa)
   - [4.8 Manajemen Konten Beranda (CMS) & Laporan Kinerja](#48-manajemen-konten-beranda-cms--laporan-kinerja)
5. [Panduan Dekan dan Wakil Dekan](#4-panduan-dekan-dan-wakil-dekan)
   - [5.1 Dasbor Analitik Eksekutif](#51-dasbor-analitik-eksekutif)
   - [5.2 Persetujuan Dokumen & Batas Wewenang](#52-persetujuan-dokumen--batas-wewenang)
   - [5.3 Pengaturan Periode Akademik & Kalender](#53-pengaturan-periode-akademik--kalender)
6. [Panduan Super Admin](#5-panduan-super-admin)
   - [6.1 Verifikasi & Pengelolaan Pengguna](#61-verifikasi--pengelolaan-pengguna)
   - [6.2 Pengaturan Sistem & Kontak Dekanat](#62-pengaturan-sistem--kontak-dekanat)
   - [6.3 Manajemen Master Data & Jejak Audit](#63-manajemen-master-data--jejak-audit)
7. [Tanya Jawab (FAQ) & Pemecahan Masalah](#6-tanya-jawab-faq--pemecahan-masalah)

---

## Pendahuluan

Sistem Administrasi Fakultas Rekayasa Sistem (FRS) Universitas Teknologi Sumbawa (UTS) adalah platform terpadu berbasis web yang melayani seluruh siklus birokrasi, persuratan akademik, pengelolaan sarana prasarana laboratorium, pendaftaran yudisium, pencatatan prestasi mahasiswa, dan penerbitan dokumen resmi ber-QR Code dengan tanda tangan elektronik tersertifikasi internal.

Sistem dirancang dengan arsitektur peran berbasis RBAC (*Role-Based Access Control*) yang mencakup 6 peran pengguna:
1. **Mahasiswa**
2. **Dosen** (termasuk tugas tambahan sebagai Kaprodi dan Kepala Lab)
3. **Admin Fakultas (Tata Usaha)**
4. **Dekan**
5. **Wakil Dekan**
6. **Super Admin**

---

## 1. Panduan Mahasiswa

### 2.1 Registrasi, Verifikasi Akun, dan Login
1. Buka peramban dan akses alamat portal resmi FRS UTS.
2. Klik tombol **Daftar Akun Baru** pada sudut kanan atas atau kunjungi tautan `/register`.
3. Isi data identitas meliputi:
   - **Nama Lengkap:** Sesuai identitas resmi universitas.
   - **NIM (Nomor Induk Mahasiswa):** Nomor induk mahasiswa aktif UTS.
   - **Program Studi:** Pilih satu dari 4 prodi FRS (Informatika, Teknik Elektro, Teknik Mesin, Teknik Industri).
   - **Email:** Dianjurkan menggunakan surel institusi (`@uts.ac.id`).
   - **Kata Sandi:** Minimal 8 karakter kombinasi huruf dan angka.
4. Klik **Kirim Pendaftaran**. Akun akan masuk ke status **Menunggu Verifikasi**.
5. Demi menjaga keamanan dan validitas sivitas akademika, akun mahasiswa baru harus diverifikasi terlebih dahulu oleh Super Admin sebelum dapat masuk ke dasbor.
6. Setelah akun disetujui, login melalui menu `/login` menggunakan email dan kata sandi yang telah didaftarkan.

### 2.2 Pengaktifan Autentikasi Dua Langkah (2FA TOTP)
1. Setelah login ke dasbor mahasiswa, klik avatar profil di pojok kanan atas, lalu pilih **Pengaturan Akun** (`/profil`).
2. Masuk ke tab **Keamanan & 2FA**.
3. Klik tombol **Aktifkan Autentikasi Dua Langkah**.
4. Pindai kode QR yang muncul menggunakan aplikasi autentikator di ponsel Anda (seperti Google Authenticator, Microsoft Authenticator, atau Aegis).
5. Masukkan 6 digit kode OTP yang tertera pada aplikasi untuk mengonfirmasi pengaktifan.
6. Simpan kode cadangan (*recovery codes*) yang disediakan di tempat yang aman.

### 2.3 Memilih Dosen PA dan Pembimbing Skripsi
1. Masuk ke menu **Relasi Akademik** (`/dasbor/mahasiswa/relasi-akademik`).
2. Pada bagian **Dosen Pembimbing Akademik (PA)**, klik tombol **Ajukan Relasi**, cari nama dosen yang bersangkutan dari daftar, lalu klik **Simpan Permohonan**.
3. Pada bagian **Dosen Pembimbing Skripsi/Tugas Akhir**, Anda dapat mengajukan Dosen Pembimbing Utama dan Pendamping sesuai SK penunjukan prodi.
4. Permohonan akan berstatus *Menunggu Konfirmasi* sampai dosen yang bersangkutan menyetujui melalui dasbor dosen.

### 2.4 Mengajukan Layanan Surat & Memantau Tiket
1. Akses menu **Katalog Layanan** (`/dasbor/mahasiswa/ajukan`).
2. Pilih layanan yang diinginkan (misalnya: *Surat Keterangan Aktif Kuliah*, *Surat Izin Penelitian Tugas Akhir*, *Surat Pengantar Magang MBKM*, atau *Surat Permohonan Observasi Tugas Mata Kuliah*).
3. Lengkapi formulir isian yang diminta:
   - Data otomatis dari profil mahasiswa (Nama, NIM, Prodi, Semester, Nomor Telepon) akan terisi otomatis.
   - Isi parameter kegiatan seperti instansi tujuan, alamat instansi, judul tugas/penelitian, periode pelaksanaan, dan dosen pengampu mata kuliah.
   - Untuk layanan kelompok (seperti observasi kelompok atau magang kelompok), tambahkan NIM anggota kelompok (maksimal 5 anggota; tidak boleh ada NIM ganda).
4. Unggah berkas persyaratan wajib (format PDF/JPG/PNG dengan ukuran maksimal 10 MB per berkas).
5. Klik **Ajukan Permohonan**. Sistem akan menerbitkan **Nomor Tiket Unik** berformat `TIK-XX-YYYYMM-ZZZ` (contoh: `TIK-07-202611-001`).
6. Anda dapat memantau linimasa permohonan secara real-time pada menu **Layanan Saya** (`/dasbor/mahasiswa/layanan-saya`).

### 2.5 Mengunggah Ulang Berkas Revisi
1. Apabila permohonan Anda ditolak atau memerlukan perbaikan berkas oleh verifikator Tata Usaha, status tiket akan berubah menjadi **Perlu Revisi** dengan catatan alasan penolakan yang jelas.
2. Buka detail tiket pada menu **Layanan Saya**.
3. Baca catatan revisi dari verifikator.
4. Klik tombol **Unggah Ulang Berkas**, pilih berkas baru yang telah diperbaiki, lalu klik **Kirim Revisi**. Tiket akan masuk kembali ke antrean verifikasi petugas.

### 2.6 Peminjaman Fasilitas Sarpras (Ruangan & Inventaris)
1. Akses menu **Sarpras & Fasilitas** (`/dasbor/sarpras` atau `/peminjaman-ruangan`).
2. Periksa jadwal ketersediaan ruangan (*Seminar Fakultas*, *Laboratorium Dasar*, *Laboratorium Lanjut*) melalui kalender ketersediaan real-time.
3. Klik **Ajukan Peminjaman Ruangan**:
   - Pilih ruangan, tanggal kegiatan, jam mulai, dan jam selesai (durasi maksimal 4 jam per sesi kegiatan).
   - Tuliskan keperluan kegiatan dan lampirkan surat pengantar/TOR jika diminta.
4. Jika membutuhkan peminjaman barang (*Komputer, Kursi, Meja, LCD Proyektor, Cokrol*), klik **Ajukan Peminjaman Inventaris**:
   - Pilih barang dan jumlah yang dibutuhkan (sistem memvalidasi stok tersedia secara real-time).
   - Tentukan tanggal mulai dan tanggal kembali (maksimal durasi pinjam 7 hari kalender).
5. **Saat Pengambilan Barang / Kunci:** Mahasiswa pemohon wajib melakukan **swafoto (selfie) serah-terima** bersama petugas sarpras di depan fasilitas yang dipinjam melalui kamera perangkat.
6. **Saat Pengembalian:** Petugas memeriksa fisik barang dan mahasiswa melakukan swafoto pengembalian barang untuk menutup tiket peminjaman dan mengembalikan kuota stok.

### 2.7 Pendaftaran Yudisium Terpadu
1. Mahasiswa tingkat akhir yang telah menyelesaikan sidang tugas akhir dan revisi naskah membuka menu **Pendaftaran Yudisium** (`/dasbor/yudisium/daftar`).
2. Lengkapi data skripsi, judul bahasa Indonesia dan bahasa Inggris, IPK, tanggal lulus sidang, dan nomor telepon aktif.
3. Unggah seluruh berkas persyaratan yudisium (naskah skripsi final, bebas perpustakaan, bukti pembayaran, transkrip nilai, sertifikat TOEFL/prestasi).
4. Sistem akan menerbitkan **Formulir Verifikasi Bebas Tanggungan Akademik (Form 06)**.
5. Dosen Pembimbing Akademik (PA) akan memvalidasi Form 06 melalui dasbor dosen.
6. Setelah seluruh berkas diverifikasi dan divalidasi oleh prodi dan Tata Usaha, nama mahasiswa akan masuk ke dalam penetapan SK Kelulusan Yudisium Fakultas.

### 2.8 Pencatatan Prestasi Mahasiswa (SIMKATMAWA)
1. Buka menu **Prestasi Saya** (`/dasbor/mahasiswa/prestasi`).
2. Klik tombol **Catat Prestasi Baru**.
3. Isi detail pencapaian:
   - Nama Lomba / Kejuaraan / Kegiatan.
   - Bidang Prestasi: Akademik / Non-Akademik / Rekayasa & Seni / Kewirausahaan.
   - Tingkat Kegiatan: Kabupaten / Wilayah / Nasional / Internasional.
   - Capaian Juara: Juara 1, 2, 3, Harapan, Finalis, atau Peserta Terpilih.
   - Tanggal Perolehan & Penyelenggara.
4. Unggah bukti pendukung wajib (Sertifikat Juara / Piagam Penghargaan, Surat Tugas, dan Foto Dokumentasi Kegiatan di podium).
5. Setelah diajukan, staf Tata Usaha akan memverifikasi keabsahan prestasi untuk direkap ke dalam pelaporan SIMKATMAWA FRS UTS.

### 2.9 Notifikasi Lonceng & Verifikasi QR Dokumen
1. Setiap perubahan status tiket, persetujuan peminjaman, atau revisi berkas akan mengirimkan pemberitahuan instan ke ikon **Lonceng Notifikasi** di bilah atas dasbor.
2. Setiap dokumen surat resmi yang diterbitkan memuat **QR Code Verifikasi Resmi**.
3. Mahasiswa, dosen, atau pihak luar universitas dapat memindai QR Code tersebut menggunakan kamera ponsel untuk membuktikan keaslian dokumen pada halaman verifikasi publik `/verifikasi/{token}`.

---

## 2. Panduan Dosen

### 3.1 Konfirmasi Permohonan Bimbingan Akademik & Skripsi
1. Masuk ke menu **Bimbingan Akademik** (`/dasbor/dosen/relasi-akademik`).
2. Pada tab **Permohonan Masuk**, Anda akan melihat daftar nama mahasiswa bimbingan yang mengajukan relasi PA atau Pembimbing Skripsi.
3. Tinjau data mahasiswa, lalu klik tombol **Setujui** untuk mengonfirmasi relasi, atau klik **Tolak** dengan menyertakan alasan.

### 3.2 Fitur Pengalih Peran (Switch Peran)
Bagi dosen yang mengemban tugas tambahan institusi (seperti Dekan, Wakil Dekan, Kaprodi, atau Kepala Laboratorium), sistem menyediakan tombol **Pengalih Peran** pada sudut kanan atas dasbor tanpa perlu keluar log (*logout*):
- Klik tombol nama peran aktif saat ini.
- Pilih peran yang ingin Anda gunakan (misalnya: *Beralih ke Kaprodi* atau *Beralih ke Kepala Laboratorium*).
- Dasbor akan menyesuaikan hak akses dan antarmuka kerja sesuai konteks peran yang dipilih.

### 3.3 Pengajuan Surat Tugas Dosen (STD)
1. Buka menu **Surat Tugas** (`/dasbor/dosen/surat-tugas`).
2. Klik **Buat Permohonan Surat Tugas**.
3. Isi data kegiatan tridharma: nama kegiatan, instansi penyelenggara, lokasi/tempat pelaksanaan, tanggal mulai dan selesai, serta beban penugasan.
4. Jika tugas dilaksanakan bersama rekan dosen lain, tambahkan nama dosen anggota tim.
5. Permohonan akan diverifikasi oleh Tata Usaha dan disahkan secara digital oleh Dekan FRS.

### 3.4 Verifikasi Form 06 Yudisium Mahasiswa Bimbingan
1. Buka menu **Persetujuan Yudisium** (`/dasbor/yudisium/persetujuan-pa`).
2. Dosen PA memeriksa kelengkapan persyaratan mahasiswa bimbingan yang mendaftar yudisium.
3. Berikan centang persetujuan bebas tanggungan akademik (Form 06), lalu klik **Validasi Persetujuan Form 06**. Mahasiswa yang disetujui akan melanjutkan ke tahap verifikasi akhir fakultas.

### 3.5 Hak Akses Khusus Kaprodi dan Kepala Laboratorium
- **Ketua Program Studi (Kaprodi):** Memiliki wewenang memantau data pengajuan mahasiswa di program studinya, memvalidasi rekomendasi prodi, serta meninjau kelayakan berkas yudisium program studi terkait.
- **Kepala Laboratorium (Kalab):** Memiliki hak memeriksa disposisi peminjaman fasilitas *Laboratorium Dasar* dan *Laboratorium Lanjut*, memberikan persetujuan praktikum/penelitian, serta memvalidasi pengembalian inventaris laboratorium.

---

## 3. Panduan Admin Fakultas (Tata Usaha)

### 4.1 Antrean Verifikasi Paralel Dokumen Pengajuan
1. Buka menu **Antrean Verifikasi** (`/dasbor/admin/antrean`).
2. Antrean menampilkan seluruh pengajuan surat yang masuk dari mahasiswa dan dosen secara terurut berdasarkan prioritas tanggal masuk.
3. Klik tombol **Periksa Berkas** pada tiket yang ingin diverifikasi.
4. Tinjau data formulir dan pratinjau berkas lampiran pendukung.
5. Jika berkas valid, klik **Setujui Pengajuan**. Jika ada berkas yang keliru/kurang, klik **Minta Revisi** dan ketikkan arahan perbaikan yang jelas.

### 4.2 Penerbitan Surat Dinas & Penomoran Otomatis
1. Pada pengajuan yang telah disetujui, klik tombol **Terbitkan Dokumen Resmi**.
2. Sistem melalui `PenomoranService` secara atomik mengalokasikan nomor surat dinas resmi berikutnya tanpa celah (*no-gap counter*) sesuai pola klasifikasi resmi FRS UTS:
   - Pola: `{Urut 4 digit}/UTS/FRS/{KodeSurat}/{BulanRomawi}/{Tahun}` (contoh: `0001/UTS/FRS/OB/XI/2026`).
3. Dokumen PDF ber-QR Code dengan tanda tangan digital resmi Dekan akan digenerate secara otomatis dan tersimpan aman di disk privat sistem.
4. Pemohon akan menerima notifikasi bahwa surat telah terbit dan siap diunduh.

### 4.3 Prosedur Pembatalan Dokumen Resmi
1. Apabila suatu surat dinas resmi yang telah diterbitkan ternyata memiliki kekeliruan data esensial atau kegiatan dibatalkan:
2. Buka detail dokumen pada menu **Arsip Dokumen Terbit**.
3. Klik tombol merah **Batalkan Dokumen Resmi**.
4. Wajib mengisikan **Alasan Pembatalan** secara rinci (minimal 10 karakter).
5. Dokumen akan diberi cap stempel air (*watermark*) **DIBATALKAN**.
6. Token QR Code dokumen tersebut di halaman publik akan menampilkan status **DOKUMEN TIDAK BERLAKU / TELAH DIBATALKAN RESMI** beserta tanggal dan alasan pembatalan.

### 4.4 Validasi Pembayaran Remedial
1. Buka menu **Validasi Remedial** (`/dasbor/admin/remedial`).
2. Sistem menghitung biaya remedial secara otomatis sebesar **Rp 75.000 per SKS** (maksimal 9 SKS per mahasiswa).
3. Periksa bukti setoran pembayaran bank yang diunggah mahasiswa.
4. Klik **Konfirmasi Pembayaran Sah** untuk menerbitkan lembar pendaftaran remedial yang sah.

### 4.5 Pengelolaan Sirkulasi Sarpras & Stok Real-Time
1. Akses menu **Manajemen Sarpras** (`/dasbor/admin/sarpras`).
2. Verifikasi permohonan peminjaman ruangan dan barang inventaris.
3. Jalankan prosedur **Serah Terima** dengan memastikan mahasiswa mengunggah foto selfie pengambilan.
4. Saat pengembalian, periksa kondisi fisik barang (layak / rusak / hilang), lakukan inspeksi, dan tutup status peminjaman. Sistem secara otomatis memperbarui kuota stok inventaris yang tersedia.

### 4.6 Penetapan Kelulusan Yudisium & Ekspor Master Data
1. Buka menu **Kelola Yudisium** (`/dasbor/yudisium/admin`).
2. Periksa rekap pendaftar yudisium yang telah lolos verifikasi Dosen PA dan bebas tanggungan perpustakaan/laboratorium.
3. Tetapkan nomor SK Kelulusan Yudisium dan tanggal kelulusan resmi.
4. Klik tombol **Ekspor Master Spreadsheet Yudisium (8 Kolom)** untuk mengunduh berkas rekapitulasi nilai dan ijazah siap cetak.

### 4.7 Verifikasi Prestasi & Ekspor SIMKATMAWA
1. Buka menu **Verifikasi Prestasi** (`/dasbor/admin/prestasi`).
2. Periksa keaslian sertifikat dan bukti piagam penghargaan yang dilaporkan mahasiswa.
3. Berikan status **Terverifikasi Valid**.
4. Klik **Ekspor Data SIMKATMAWA** untuk mengunduh rekapitulasi prestasi dalam format spreadsheet sesuai standar pelaporan Belmawa Kemendikbudristek.

### 4.8 Manajemen Pengumuman Fakultas & Laporan Kinerja
1. **Pengumuman Fakultas:** Buka menu **Pengumuman** (`/dasbor/pengumuman`) untuk mempublikasikan pengumuman resmi dengan target peran tertentu, rentang jadwal tayang (WITA), serta lampiran berkas.
2. **Laporan dan Ekspor:** Akses menu **Laporan dan Ekspor** untuk melihat rekapitulasi pengajuan layanan administrasi, distribusi per program studi, dan mengekspor laporan resmi.

---

## 4. Panduan Dekan dan Wakil Dekan

### 5.1 Dasbor Analitik Eksekutif
1. Masuk menggunakan akun pimpinan Dekanat.
2. Dasbor utama menyajikan visualisasi data eksekutif:
   - Volume pengajuan surat aktif dan waktu penyelesaian rata-rata.
   - Distribusi permohonan layanan per Program Studi.
   - Tingkat okupansi ruangan *Seminar Fakultas* dan pemanfaatan fasilitas laboratorium.
   - Rekapitulasi prestasi mahasiswa per tahun anggaran.

### 5.2 Persetujuan Dokumen & Batas Wewenang
- **Dekan:** Penandatangan tunggal untuk seluruh Surat Keputusan (SK) Dekan, penetapan kelulusan Yudisium, Surat Tugas Dosen (STD), dan dokumen kerja sama eksternal.
- **Wakil Dekan:** Menjalankan persetujuan operasional harian sesuai pelimpahan wewenang Dekan, persetujuan fasilitas sarpras kemahasiswaan, dan legalitas ormawa fakultas.

### 5.3 Pengaturan Periode Akademik & Kalender
1. Buka menu **Periode Akademik** (`/dasbor/super-admin/periode-akademik`).
2. Dekan bersama Super Admin menetapkan Semester Aktif (contoh: *Semester Ganjil 2026/2027*).
3. Mengelola tanggal operasional buka-tutup layanan persuratan fakultas dan agenda kalender akademik resmi.

---

## 5. Panduan Super Admin

### 6.1 Verifikasi & Pengelolaan Pengguna
1. Buka menu **Kelola Pengguna** (`/dasbor/super-admin/pengguna`).
2. **Verifikasi Pendaftar Baru:** Tinjau data pendaftar pada tab *Menunggu Verifikasi*, lalu klik **Setujui Akun** untuk mengaktifkan akun mahasiswa/dosen.
3. **Pengelolaan Akun:**
   - **Nonaktifkan Akun:** Memblokir akses sementara bagi pengguna nonaktif.
   - **Perpanjang Masa Aktif:** Menambah masa aktif akun mahasiswa sesuai masa studi.
   - **Reset 2FA:** Membantu pengguna yang kehilangan perangkat autentikator setelah verifikasi identitas fisik.
   - **Hapus Permanen:** Menghapus akun yang salah daftar (hanya dapat dilakukan bila akun belum memiliki riwayat transaksi apa pun; akun berriwayat akan dianonimkan demi integritas data).

### 6.2 Pengaturan Sistem & Kontak Dekanat
1. Akses menu **Pengaturan Sistem** (`/dasbor/super-admin/pengaturan-sistem`).
2. Tersedia 3 tab konfigurasi dinamis:
   - **Identitas Pejabat Dekanat:** Nama lengkap Dekan, NIDN/NIP Dekan, Nama Fakultas, dan Nama Universitas.
   - **Kontak & Lokasi Resmi:** Nomor WhatsApp resmi TU, surel resmi (`frs@uts.ac.id`), jam layanan, alamat kampus, koordinat peta, dan tautan Google Maps.
   - **Parameter Dokumen & Sistem:** Format nomor surat default, batas ukuran unggah berkas (default: 10 MB), dan catatan kaki dokumen.
3. Klik **Simpan Pengaturan**. Seluruh perubahan langsung tersinkronisasi ke seluruh dokumen PDF, halaman kontak publik, dan footer sistem secara instan.

### 6.3 Manajemen Master Data & Jejak Audit
1. **Master Ruangan & Inventaris:** Menambah, mengubah kuota, atau memperbarui kondisi fasilitas sarpras.
2. **Master Program Studi:** Memelihara data 4 prodi resmi FRS UTS (Informatika, Teknik Elektro, Teknik Mesin, Teknik Industri).
3. **Audit Log:** Memantau log aktivitas sistem yang bersifat *immutable* (tidak dapat diubah maupun dihapus), merekam nama pelaku, jenis aksi, alamat IP terenkripsi, dan stempel waktu detail.

---

## 6. Tanya Jawab (FAQ) & Pemecahan Masalah

### T: Mengapa akun saya belum bisa masuk setelah registrasi?
**J:** Akun baru berstatus *Menunggu Verifikasi* demi mencegah pendaftaran pihak luar yang tidak berhak. Harap menunggu verifikasi dari staf Tata Usaha / Super Admin FRS, atau konfirmasikan ke kantor TU dengan menunjukkan KTM/identitas staf.

### T: Mengapa muncul peringatan "Layanan Sedang Ditutup"?
**J:** Layanan administrasi tertentu (seperti remedial atau yudisium) terikat dengan jadwal operasional semester aktif. Jika berada di luar rentang tanggal yang ditetapkan pada kalender akademik, formulir pengajuan terkunci secara otomatis.

### T: Mengapa saya mendapatkan galat "403 Forbidden - Akses Ditolak"?
**J:** Anda mencoba mengakses rute atau modul yang bukan merupakan hak wewenang peran Anda (misalnya: mahasiswa mencoba membuka antrean verifikasi atau dasbor admin). Pastikan Anda mengakses menu yang tersedia pada bilah navigasi peran Anda.

### T: Mengapa berkas persyaratan saya gagal diunggah?
**J:** Pastikan berkas Anda memenuhi ketentuan:
1. Ukuran berkas tidak melebihi **10 MB**.
2. Format berkas wajib berupa dokumen resmi yang diizinkan: **PDF**, **JPG**, **JPEG**, atau **PNG**. Berkas bertipe `.exe`, `.zip`, atau format tidak dikenal akan ditolak secara otomatis oleh sistem keamanan.

### T: Bagaimana cara memverifikasi keaslian surat dinas yang saya terima secara cetak?
**J:** Arahkan kamera ponsel pintar Anda ke gambar **QR Code** yang tertera di pojok kiri bawah surat dinas. Peramban akan otomatis membuka halaman verifikasi resmi `sistem-administrasi-fakultas.uts.ac.id/verifikasi/{token}` yang menampilkan rincian keabsahan surat, nama penandatangan, tanggal terbit, dan status keaslian dokumen.
