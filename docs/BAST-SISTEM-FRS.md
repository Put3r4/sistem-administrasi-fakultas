# Berita Acara Serah Terima Sistem (BAST)
## Pengembangan Sistem Administrasi Fakultas Rekayasa Sistem (FRS)
### Universitas Teknologi Sumbawa (UTS)

**Nomor Naskah:** 028/BAST-FRS/UTS/XI/2026  
**Hari / Tanggal:** Senin, 23 November 2026 *(Draf Final)*  
**Tempat:** Gedung Fakultas Rekayasa Sistem, Kampus Olat Maras, Sumbawa

---

Pada hari ini, **Senin tanggal Dua Puluh Tiga bulan November tahun Dua Ribu Dua Puluh Enam**, bertempat di Kantor Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa, kami yang bertanda tangan di bawah ini:

1. **Nama:** Tim Pengembang Perangkat Lunak FRS UTS  
   **Jabatan:** Pimpinan Tim Pengembang Aplikasi  
   **Alamat:** Jl. Raya Olat Maras Batu Alang, Moyo Hulu, Sumbawa  
   Selanjutnya disebut sebagai **PIHAK PERTAMA**.

2. **Nama:** Muhamad Hidayat, Ph.D  
   **NIDN:** 0803097102  
   **Jabatan:** Dekan Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa  
   **Alamat:** Jl. Raya Olat Maras Batu Alang, Moyo Hulu, Sumbawa  
   Bertindak untuk dan atas nama Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa, selanjutnya disebut sebagai **PIHAK KEDUA**.

PIHAK PERTAMA dan PIHAK KEDUA secara bersama-sama menerangkan bahwa:
1. PIHAK PERTAMA telah menyelesaikan seluruh pekerjaan perancangan, pengembangan, pengujian mutu, dan penyelarasan instrumen digital **Sistem Administrasi Fakultas Rekayasa Sistem (FRS) Universitas Teknologi Sumbawa** dari **Milestone 1 hingga Milestone 7** secara lengkap dan menyeluruh.
2. PIHAK KEDUA telah memeriksa, menguji kesiapan, dan menerima hasil pekerjaan pengembangan sistem tersebut dengan rincian modul, metrik penjaminan mutu, dan batasan operasional sebagaimana tertuang dalam lampiran berita acara ini.

---

## PASAL 1: RUANG LINGKUP MODUL YANG DISERAHTERIMAKAN

Sistem Administrasi FRS UTS yang diserahterimakan mencakup 7 kelompok modul terpadu:

1. **Milestone 1: Fondasi Arsitektur, Galeri Komponen UI, dan Halaman Publik**
   - Desain sistem adaptif berbasis Tailwind CSS, palet warna institusional UTS (`#BB080B`, `#191919`, `#F0EDE8`).
   - Beranda publik terintegrasi, kalender akademik ringkas, profil dekanat, katalog layanan, dan galeri komponen UI interaktif.
2. **Milestone 2: Autentikasi Modern, RBAC 6 Peran, Profil, dan Master Data**
   - Mekanisme login, pendaftaran terverifikasi, manajemen masa aktif akun, dan Autentikasi Dua Langkah (2FA TOTP).
   - Struktur peran berjenjang (*Mahasiswa, Dosen, Admin Fakultas, Dekan, Wakil Dekan, Super Admin*).
   - Pengalih peran (*switch-role*) dinamis bagi dosen dengan tugas struktural (Kaprodi, Kepala Lab, Dekanat).
   - Manajemen relasi bimbingan akademik (Dosen PA dan Pembimbing Skripsi).
3. **Milestone 3: Mesin Pengajuan Surat, Verifikasi Paralel, dan Penerbitan PDF Ber-QR**
   - Alur pengajuan surat dinas berbasis tiket unik dengan validasi berkas pendukung.
   - Antrean verifikasi terpadu untuk staf Tata Usaha.
   - Mesin penerbitan dokumen PDF resmi ber-QR Code dengan penomoran otomatis.
   - Halaman validasi QR publik untuk membuktikan keaslian dokumen di luar kampus.
4. **Milestone 4: Manajemen Fasilitas Sarpras, Sirkulasi Laboratorium, dan Kalender Terjadwal**
   - Portal peminjaman 3 ruangan resmi (*Seminar Fakultas, Laboratorium Dasar, Laboratorium Lanjut*).
   - Sirkulasi inventaris laboratorium dengan kuota stok real-time.
   - Otomasi deteksi keterlambatan pengembalian barang dan pemutakhiran stok.
   - Hak persetujuan berjenjang Kepala Laboratorium dan Tata Usaha.
5. **Milestone 5: Perluasan Layanan Riset, Magang MBKM, Status Akademik, dan Turnitin**
   - Layanan Surat Izin Penelitian Tugas Akhir (Layanan 06).
   - Layanan Surat Pengantar Magang MBKM Mandiri dan Kelompok (Layanan 08).
   - Layanan Keterangan Aktif Kuliah, Cuti Akademik, Pindah Prodi, dan Bebas Pustaka.
   - Layanan Uji Kesamaan Naskah Ilmiah (Turnitin) dengan batas toleransi persentase.
6. **Milestone 6: Penyesuaian Katalog Faktual, Sarpras Selfie Kamera, Remedial, dan Yudisium Terpadu**
   - Penyelarasan penuh dengan 19 berkas template Word dan Google Form faktual FRS UTS.
   - Validasi remedial otomatis (batas maksimal 9 SKS, biaya Rp 75.000 / SKS).
   - Integritas peminjaman sarpras dengan swafoto (*selfie*) serah-terima dan pengembalian.
   - Pendaftaran Yudisium Terpadu dengan verifikasi Form 06 Dosen PA dan ekspor master spreadsheet 8 kolom.
7. **Milestone 7: Prestasi Mahasiswa, CMS Beranda, Pengaturan Dinamis, Layanan Observasi, dan Kesiapan Produksi**
   - Modul pelaporan dan verifikasi prestasi mahasiswa berstandar SIMKATMAWA.
   - CMS Konten Beranda publik (berita dan agenda kegiatan fakultas).
   - Modul pengaturan sistem dinamis (kontak dekanat dan konfigurasi persuratan).
   - Layanan Permohonan Observasi Tugas Mata Kuliah (Layanan 07 cabang Mandiri & Kelompok).
   - Penomoran atomik anti-tabrakan (*pessimistic locking no-gap counter*).
   - Seeder produksi idempoten 4 prodi resmi FRS, 3 ruangan, 40 item fasilitas tetap ruangan, 17 agenda kalender resmi, dan akun Super Admin bersih (dengan menu Inventaris awal bersih).
   - Perintah CLI `produksi:periksa` dan `produksi:bersihkan-demo`.

---

## PASAL 2: METRIK PENJAMINAN MUTU PERANGKAT LUNAK

Berdasarkan pengujian otomatis pada lingkungan pengujian resmi:
- **Total Pengujian Otomatis (PHPUnit Feature & Unit Test):** **394 Kasus Uji**.
- **Hasil Eksekusi:**
  - **Lulus (Passed):** **393 Uji (100% dari rangkaian uji aktif)**.
  - **Dilewati (Skipped):** **1 Uji** (*Uji konkurensi multi-proses paralel yang secara spesifik dirancang untuk basis data MySQL produksi; terdokumentasi lengkap pada `docs/UJI-KONKURENSI.md`*).
  - **Gagal (Failures / Errors):** **0 (Nol)**.
- **Total Asersi Penjaminan Mutu:** **3.624 Asersi Nyata**.
- **Standar Kode Program:** **100% Sesuai Panduan Gaya Laravel Pint / PSR-12 Clean** (0 pelanggaran gaya penulisan).
- **Performa Penomoran Surat:** Rata-rata waktu eksekusi alokasi nomor surat dinas adalah **0,49 – 0,55 milidetik per alokasi**, menjamin responsivitas tinggi pada beban transaksi bersamaan.

---

## PASAL 3: BATASAN SISTEM DAN ASUMSI YANG DIKETAHUI

Kedua belah pihak memahami dan menyepakati batasan operasional sistem saat ini:
1. **Notifikasi Sistem:** Sistem saat ini menggunakan **In-App Notification (Lonceng Dasbor)** terpadu. Pengiriman notifikasi via email SMTP universitas atau WhatsApp Gateway otomatis belum terhubung (dapat dikembangkan pada fase lanjutan).
2. **Kemandirian Basis Data:** Sistem beroperasi secara mandiri (*standalone*) di lingkungan FRS dan belum terintegrasi API secara dua arah dengan SIAKAD Utama Universitas Teknologi Sumbawa.
3. **Infrastruktur Penempatan:** Sistem diuji dan siap dioperasikan pada infrastruktur server lokal (*on-premise*) maupun peladen web institusi.
4. **Butir yang Perlu Dikonfirmasi / Diverifikasi Lanjutan oleh Fakultas:**
   - **Kode PD-DIKTI:** 4 program studi FRS (Informatika, Teknik Elektro, Teknik Mesin, Teknik Industri) telah aktif di sistem; kode numerik PD-DIKTI disarankan dicocokkan dengan data resmi PDDikti Kemendikbudristek saat sinkronisasi universitas.
   - **Ejaan Inventaris "Cokrol":** Sistem mencatat nama inventaris "Cokrol" persis sesuai berkas resmi universitas; fakultas dapat memperbarui ejaan menjadi "Kabel Rol" sewaktu-waktu melalui menu Master Inventaris.
   - **Anomali Tahun Kalender Akademik SK 2026-026-SK:** Teridentifikasi kekeliruan cetak tahun pada SK resmi (halaman 4 tertulis Januari 2026 yang seharusnya 2027; halaman 5 tertulis November 2025 yang seharusnya 2026); sistem telah mengoreksi penanggalan agenda secara logis pada Semester Ganjil 2026/2027.

---

## PASAL 4: DOKUMEN PENDUKUNG YANG DISERAHKAN

Bersama dengan penyerahan repositori kode sumber, PIHAK PERTAMA menyerahkan dokumen operasional lengkap:
1. `docs/PANDUAN-PENGGUNA-FRS.md` (Buku Panduan Pengguna untuk 6 Peran & FAQ).
2. `docs/PANDUAN-INSTALASI-DAN-OPERASIONAL.md` (Pedoman Instalasi, Cadangan Data, Scheduler, dan Pemulihan).
3. `docs/UJI-KONKURENSI.md` (Laporan Pengujian Integritas Nomor Surat dan Stok Sarpras).
4. `REKAP-MILESTONE-7.md` (Rekapitulasi Teknis Penutupan Milestone 7).

---

## LEMBAR PENGESAHAN

Demikian Berita Acara Serah Terima Sistem ini dibuat rangkap 2 (dua) bermaterai cukup dan memiliki kekuatan hukum yang sama, untuk dipergunakan sebagaimana mestinya.

<br>

| PIHAK PERTAMA <br> Tim Pengembang Sistem FRS UTS | PIHAK KEDUA <br> Dekan Fakultas Rekayasa Sistem |
| :---: | :---: |
| <br><br><br><br> | <br><br><br><br> |
| **<u>Tim Pengembang Perangkat Lunak</u>** <br> Koordinator Pengembang Sistem | **<u>Muhamad Hidayat, Ph.D</u>** <br> NIDN. 0803097102 |

<br>

**Mengetahui / Saksi-Saksi Pejabat Dekanat:**

| Saksi I <br> Wakil Dekan FRS UTS *(contoh)* | Saksi II <br> Kepala Bagian Tata Usaha FRS UTS *(contoh)* |
| :---: | :---: |
| <br><br><br><br> | <br><br><br><br> |
| **<u>Ahmad Fauzi, S.T., M.T. *(contoh)*</u>** <br> NIP. 198507122015041001 *(contoh)* | **<u>Siti Rahmawati, S.Sos. *(contoh)*</u>** <br> NIP. 198809202018012002 *(contoh)* |
