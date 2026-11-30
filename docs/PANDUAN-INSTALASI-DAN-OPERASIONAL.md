# Panduan Instalasi dan Operasional Sistem
## Sistem Administrasi Fakultas Rekayasa Sistem (FRS)
### Universitas Teknologi Sumbawa (UTS)

---

## Daftar Isi
1. [Kebutuhan Perangkat Lunak dan Server](#1-kebutuhan-perangkat-lunak-dan-server)
2. [Langkah-Langkah Instalasi Awal](#2-langkah-langkah-instalasi-awal)
3. [Konfigurasi Lingkungan (.env)](#3-konfigurasi-lingkungan-env)
4. [Migrasi dan Inisialisasi Data Produksi](#4-migrasi-dan-inisialisasi-data-produksi)
5. [Pemeriksaan Kesiapan Produksi (produksi:periksa)](#5-pemeriksaan-kesiapan-produksi-produksiperiksa)
6. [Otomasi Jadwal Tugas (Scheduler & Background Worker)](#6-otomasi-jadwal-tugas-scheduler--background-worker)
7. [Prosedur Pencadangan (Backup) Basis Data & Berkas](#7-prosedur-pencadangan-backup-basis-data--berkas)
8. [Kebijakan Retensi Arsip Digital (3 Tahun)](#8-kebijakan-retensi-arsip-digital-3-tahun)
9. [Prosedur Pembaruan Versi (Update / Deployment)](#9-prosedur-pembaruan-versi-update--deployment)
10. [Prosedur Pemulihan Bencana (Disaster Recovery)](#10-prosedur-pemulihan-bencana-disaster-recovery)
11. [Daftar Periksa Pengujian Manual Lintas Peran](#11-daftar-periksa-pengujian-manual-lintas-peran)

---

## 1. Kebutuhan Perangkat Lunak dan Server

Sistem Administrasi FRS UTS dibangun di atas arsitektur Laravel versi terbaru dengan PHP 8.4 modern. Untuk menjalankan sistem ini, infrastruktur server wajib memenuhi persyaratan berikut:

### Kebutuhan Server (Produksi / Staging)
- **Sistem Operasi:** Linux Ubuntu Server 22.04 / 24.04 LTS (atau Windows Server / macOS dengan lingkungan Herd / Laragon untuk pengembangan lokal).
- **PHP:** Versi **8.4** atau lebih baru dengan ekstensi wajib:
  - `ext-bcmath`
  - `ext-ctype`
  - `ext-curl`
  - `ext-dom`
  - `ext-fileinfo`
  - `ext-gd` (wajib untuk render QR Code PNG & pemrosesan selfie sarpras)
  - `ext-json`
  - `ext-mbstring`
  - `ext-openssl`
  - `ext-pcre`
  - `ext-pdo`
  - `ext-pdo_mysql` (atau `ext-pdo_sqlite` untuk pengujian)
  - `ext-tokenizer`
  - `ext-xml`
  - `ext-zip`
- **Basis Data:** MySQL 8.0+ / MariaDB 10.6+ (pengaturan karakter UTF8MB4).
- **Web Server:** Nginx 1.22+ atau Apache 2.4+ dengan modul `mod_rewrite` aktif.
- **Node.js:** Versi 20 LTS atau 22 LTS (disertai NPM 10+).
- **Composer:** Versi 2.7+.
- **Alokasi Sumber Daya Minimum:** 2 vCPU, RAM 4 GB (disarankan 8 GB untuk kompilasi PDF Dompdf), Ruang Penyimpanan 40 GB SSD.

---

## 2. Langkah-Langkah Instalasi Awal

Ikuti urutan langkah berikut untuk menginstal sistem pada peladen baru:

### 1. Kloning Repositori
```bash
git clone https://github.com/universitas-teknologi-sumbawa/sistem-administrasi-fakultas.git
cd sistem-administrasi-fakultas
```

### 2. Pasang Ketergantungan PHP (Composer)
```bash
composer install --no-dev --optimize-autoloader
```
*(Catatan: Untuk lingkungan pengembangan lokal, gunakan `composer install` tanpa argumen `--no-dev`).*

### 3. Pasang Ketergantungan Frontend & Kompilasi Aset
```bash
npm ci
npm run build
```

### 4. Salin Berkas Konfigurasi Lingkungan
```bash
cp .env.example .env
php artisan key:generate
```

### 5. Buat Tautan Simbolik Storage Publik
```bash
php artisan storage:link
```

---

## 3. Konfigurasi Lingkungan (.env)

Buka berkas `.env` dan sesuaikan parameter berikut:

```dotenv
APP_NAME="Sistem Administrasi Fakultas Rekayasa Sistem UTS"
APP_ENV=production
APP_KEY=base64:GENERATE_DENGAN_PHP_ARTISAN_KEY_GENERATE
APP_DEBUG=false
APP_URL=https://sistem-administrasi-fakultas.uts.ac.id
APP_TIMEZONE=Asia/Makassar

LOG_CHANNEL=daily
LOG_LEVEL=info

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=frs_administrasi_prod
DB_USERNAME=frs_user
DB_PASSWORD=KATA_SANDI_BASIS_DATA_KUAT

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true

FILESYSTEM_DISK=local

# Kredensial Inisialisasi Akun Super Admin Produksi
PRODUKSI_SUPERADMIN_NAMA="Super Admin FRS UTS"
PRODUKSI_SUPERADMIN_EMAIL="superadmin.frs@uts.ac.id"
# PRODUKSI_SUPERADMIN_PASSWORD="KATA_SANDI_OPSIONAL_JIKA_TIDAK_INGIN_ACAK"

# Konfigurasi Pengaturan Identitas Fakultas
FRS_DEKAN_NAMA="Muhamad Hidayat, Ph.D"
FRS_DEKAN_NIP="0803097102"
FRS_EMAIL="frs@uts.ac.id"
FRS_WHATSAPP="+6281353840363"
```

---

## 4. Migrasi dan Inisialisasi Data Produksi

Jalankan perintah migrasi dan seeder produksi resmi (idempoten dan bebas data palsu):

### 1. Eksekusi Migrasi Skema Basis Data
```bash
php artisan migrate --force
```

### 2. Eksekusi Seeder Produksi Resmi
```bash
php artisan db:seed --class=ProduksiFrsSeeder --force
```
Perintah ini akan secara otomatis:
- Menyiapkan 6 peran baku sistem (*super_admin, admin_fakultas, mahasiswa, dosen, dekan, wakil_dekan*).
- Menyiapkan 4 Program Studi resmi FRS UTS (Informatika, Teknik Elektro, Teknik Mesin, Teknik Industri).
- Menyiapkan 3 Ruangan resmi (*Seminar Fakultas, Laboratorium Dasar, Laboratorium Lanjut*).
- Menyinkronkan data inventaris tetap ruangan dari berkas resmi *Inventaris Lab Informatika 2026* (18 jenis item Lab Dasar, 18 jenis item Lab Lanjut, serta 4 jenis item Seminar Fakultas) dan menyiapkan kategori inventaris peminjaman mandiri fakultas secara bersih.
- Mengaktifkan seluruh katalog layanan administrasi.
- Mengisikan Semester Ganjil 2026/2027 beserta 17 agenda kalender akademik resmi dari SK Dekan No. 2026-026-SK.
- Menerbitkan akun tunggal Super Admin dan menampilkan kredensial login awal di konsol.

---

## 5. Pemeriksaan Kesiapan Produksi (produksi:periksa)

Sebelum membuka sistem ke publik, jalankan perintah pemeriksaan mandiri sistem:

```bash
php artisan produksi:periksa
```

Perintah ini akan memverifikasi 10 parameter kesiapan produksi:
1. `APP_ENV` bernilai `production`.
2. `APP_DEBUG` bernilai `false`.
3. `APP_KEY` terisi dan valid.
4. Zona waktu terkonfigurasi ke WITA (`Asia/Makassar`).
5. Direktori penyimpanan berkas privat (`storage/app/private`) terisolasi dari akses web publik.
6. Direktori `storage` dan `bootstrap/cache` memiliki izin tulis oleh server web.
7. Tiga jadwal tugas otomasi sarpras terdaftar di penjadwal tugas.
8. Basis data bersih dari akun demo (`AkunDemoSeeder`).
9. Parameter pengaturan identitas dan kontak institusi terisi lengkap.
10. Seluruh berkas migrasi telah dijalankan penuh tanpa ada yang tertunda.

Pastikan seluruh indikator berstatus **LULUS** sebelum peluncuran resmi.

---

## 6. Otomasi Jadwal Tugas (Scheduler & Background Worker)

Sistem FRS UTS memiliki 3 tugas terjadwal kritis untuk otomasi sarpras dan inventaris:
1. `peminjaman:tutup-status`: Menutup otomatis tiket peminjaman ruangan yang telah melewati jam selesai kegiatan.
2. `peminjaman:cek-terlambat`: Mendeteksi peminjaman inventaris yang melewati batas 7 hari dan menandai status terlambat.
3. `peminjaman:rekonsiliasi-stok`: Menghitung ulang dan mencocokkan stok fisik barang inventaris dengan transaksi sirkulasi aktif.

### Konfigurasi Crontab pada Linux Server
Tambahkan baris berikut ke crontab pengguna server web (`crontab -e`):
```cron
* * * * * cd /path/to/sistem-administrasi-fakultas && php artisan schedule:run >> /dev/null 2>&1
```

### Konfigurasi pada Mesin Pengembangan Lokal
Untuk pengujian jadwal otomasi di mesin lokal:
```bash
php artisan schedule:work
```

---

## 7. Prosedur Pencadangan (Backup) Basis Data & Berkas

Untuk memastikan kelangsungan data (*business continuity*), jadwalkan pencadangan rutin harian:

### 1. Pencadangan Basis Data (MySQL Dump)
```bash
mysqldump -u frs_user -p frs_administrasi_prod --single-transaction --routines --triggers | gzip > /backup/db/frs_db_$(date +\%Y\%m\%d_\%H\%M\%S).sql.gz
```

### 2. Pencadangan Berkas Fisik Privat (Storage)
Arsip berkas privat memuat lampiran mahasiswa, naskah skripsi yudisium, bukti bayar remedial, dan swafoto sarpras:
```bash
tar -czf /backup/storage/frs_storage_$(date +\%Y\%m\%d_\%H\%M\%S).tar.gz -C /path/to/sistem-administrasi-fakultas storage/app/private
```

---

## 8. Kebijakan Retensi Arsip Digital (3 Tahun)

Sesuai tata kelola administrasi akademik FRS UTS, seluruh berkas digital dan dokumen resmi memiliki ketentuan retensi sebagai berikut:
1. **Dokumen Surat Resmi Terbit (.pdf ber-QR):** Bersifat **permanen** dan tidak boleh dihapus fisik untuk menjamin fungsi validasi QR publik selamanya.
2. **Berkas Pendukung Pengajuan (Lampiran Persyaratan):** Wajib disimpan aktif selama **3 (tiga) tahun** sejak tanggal pengajuan. Setelah 3 tahun, berkas pendukung dapat diarsipkan ke media penyimpanan dingin (*cold storage*).
3. **Audit Log:** Log jejak aktivitas sistem bersifat *immutable* dan disimpan permanen untuk kebutuhan audit kelembagaan.

---

## 9. Prosedur Pembaruan Versi (Update / Deployment)

Saat merilis pembaruan kode ke server produksi, jalankan prosedur standar zero-downtime:

```bash
# 1. Masuk ke mode pemeliharaan
php artisan down --secret="kunci-rahasia-akses-admin"

# 2. Ambil pembaruan kode
git pull origin main

# 3. Perbarui paket dependensi
composer install --no-dev --optimize-autoloader
npm ci
npm run build

# 4. Jalankan migrasi basis data (bila ada skema baru)
php artisan migrate --force

# 5. Bersihkan dan segarkan cache konfigurasi
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 6. Nonaktifkan mode pemeliharaan
php artisan up
```

---

## 10. Prosedur Pemulihan Bencana (Disaster Recovery)

Jika terjadi kerusakan perangkat keras atau kegagalan fatal pada server utama:

1. **Siapkan Server Pengganti:** Pastikan PHP 8.4, MySQL, Nginx, dan Composer terpasang sesuai Bab 1.
2. **Kloning Kode Sumber:** Kloning repositori dan pasang dependensi.
3. **Pulihkan Basis Data:**
   ```bash
   gunzip < /backup/db/frs_db_TERAKHIR.sql.gz | mysql -u frs_user -p frs_administrasi_prod
   ```
4. **Pulihkan Direktori Berkas:**
   ```bash
   tar -xzf /backup/storage/frs_storage_TERAKHIR.tar.gz -C /path/to/sistem-administrasi-fakultas
   ```
5. **Jalankan Verifikasi Integritas:**
   ```bash
   php artisan produksi:periksa
   ```

---

## 11. Daftar Periksa Pengujian Manual Lintas Peran

Gunakan daftar periksa (*checklist*) berikut saat melakukan pengujian penerimaan pengguna (*User Acceptance Testing / UAT*) sebelum sistem dinyatakan aktif beroperasi penuh:

- [ ] **Skenario 1: Registrasi hingga Verifikasi Akun Pengguna**
  - Calon pengguna mendaftar di `/register` dengan NIM, email, dan prodi.
  - Akun tertahan di status *Menunggu Verifikasi* dan tidak bisa mengakses dasbor.
  - Super Admin login di `/login`, membuka menu *Kelola Pengguna*, lalu menyetujui akun pendaftar.
  - Pengguna berhasil login ke dasbor peran masing-masing.

- [ ] **Skenario 2: Siklus Pengajuan, Verifikasi, Penerbitan Surat, dan Validasi QR**
  - Mahasiswa mengajukan salah satu layanan (misal: *Surat Keterangan Aktif Kuliah* atau *Surat Observasi Tugas Mata Kuliah*).
  - Sistem menerbitkan nomor tiket unik (`TIK-...`).
  - Staf Tata Usaha membuka antrean verifikasi, memeriksa berkas lampiran, dan menyetujui pengajuan.
  - Staf menerbitkan dokumen resmi; nomor surat dinas teralokasi otomatis tanpa celah (*no-gap*).
  - Mahasiswa mengunduh berkas PDF surat dinas resmi ber-QR.
  - Pindai QR Code menggunakan ponsel pintar; halaman `/verifikasi/{token}` memvalidasi surat berstatus *DOKUMEN RESMI & SAH*.

- [ ] **Skenario 3: Peminjaman Inventaris, Kamera Selfie, hingga Pengembalian Stok**
  - Mahasiswa mengajukan peminjaman barang inventaris (misal: 2 unit Mouse dan 1 unit Kabel Rol).
  - Kuota stok berkurang secara atomik.
  - Petugas sarpras menyerahkan barang dan mewajibkan swafoto (selfie) serah-terima kamera perangkat.
  - Saat kegiatan selesai, barang dikembalikan, kondisi diperiksa, dan swafoto pengembalian diunggah.
  - Status peminjaman selesai dan stok inventaris kembali pulih utuh.

- [ ] **Skenario 4: Pendaftaran Yudisium hingga Ekspor Master Spreadsheet**
  - Mahasiswa tingkat akhir mendaftar yudisium dan mengunggah berkas Form 06 serta naskah skripsi.
  - Dosen Pembimbing Akademik memvalidasi Form 06 di dasbor dosen.
  - Tata Usaha memverifikasi berkas, menetapkan SK Kelulusan, dan mengekspor master spreadsheet yudisium 8 kolom.

- [ ] **Skenario 5: Pelaporan Prestasi Mahasiswa hingga Ekspor SIMKATMAWA**
  - Mahasiswa menginput data juara lomba dan sertifikat bukti prestasi.
  - Staf verifikator memeriksa keaslian bukti dan memberikan verifikasi valid.
  - Admin mengekspor rekapitulasi data prestasi berformat spreadsheet SIMKATMAWA.

- [ ] **Skenario 6: Prosedur Pembatalan Dokumen Resmi**
  - Dokumen resmi yang telah terbit dibatalkan oleh Tata Usaha dengan menyertakan alasan pembatalan.
  - Pindai ulang QR Code dokumen terkait; halaman publik langsung menampilkan status merah bertuliskan *DOKUMEN TIDAK BERLAKU / TELAH DIBATALKAN RESMI*.
