import re

# Read Rekap file
with open('Rekap_Form_Administrasi_Fakultas.md', 'r', encoding='utf-8') as f:
    text = f.read()

# 1. Update preamble
old_preamble = """> **Status Akses Dibatasi:** Untuk formulir dengan status HTTP 401 (terproteksi akun `@uts.ac.id`), dicatat persis **TIDAK DAPAT DIAKSES** tanpa mengarang isi form."""

new_preamble = """> **Status Pembaruan Scraping:** 5 formulir yang sebelumnya berstatus HTTP 401 (terproteksi SSO Google Workspace `@uts.ac.id`) telah berhasil diekstraksi 100% secara faktual menggunakan data scraping manual resmi (`Pengisian Scraping Manual Form Administrasi FRS.docx`). Saat ini **seluruh 20 layanan administrasi FRS berstatus [TERVERIFIKASI] DAPAT DIAKSES / TERDOKUMENTASI LENGKAP**."""

assert old_preamble in text, "old_preamble not found"
text = text.replace(old_preamble, new_preamble)

# 2. Update Master Table rows
table_replacements = [
    ('| **05** | Pengajuan Surat Permohonan (Dosen) | Layanan dan Informasi | Google Form | **TIDAK DAPAT DIAKSES** (HTTP 401: Butuh Akun `@uts.ac.id`) |',
     '| **05** | Pengajuan Surat Permohonan (Dosen) | Layanan dan Informasi | Google Form | [TERVERIFIKASI] DAPAT DIAKSES (Scraping Manual Akun Kampus) |'),
    ('| **13** | Pengajuan Plagiasi (TURNITIN) | Layanan dan Informasi | Google Form | **TIDAK DAPAT DIAKSES** (HTTP 401: Butuh Akun `@uts.ac.id`) |',
     '| **13** | Pengajuan Plagiasi (TURNITIN) | Layanan dan Informasi | Google Form | [TERVERIFIKASI] DAPAT DIAKSES (Scraping Manual Akun Kampus) |'),
    ('| **16** | Formulir Yudisium | Event/Class | Google Form | **TIDAK DAPAT DIAKSES** (HTTP 401: Butuh Akun `@uts.ac.id`) |',
     '| **16** | Formulir Yudisium | Event/Class | Google Form | [TERVERIFIKASI] DAPAT DIAKSES (Scraping Manual Akun Kampus) |'),
    ('| **18** | Formulir Remidial | Event/Class | Google Form | **TIDAK DAPAT DIAKSES** (HTTP 401: Butuh Akun `@uts.ac.id`) |',
     '| **18** | Formulir Remidial | Event/Class | Google Form | [TERVERIFIKASI] DAPAT DIAKSES (Scraping Manual Akun Kampus) |'),
    ('| **19** | Pendataan Prestasi Mahasiswa | Event/Class | Google Form | **TIDAK DAPAT DIAKSES** (HTTP 401: Butuh Akun `@uts.ac.id`) |',
     '| **19** | Pendataan Prestasi Mahasiswa | Event/Class | Google Form | [TERVERIFIKASI] DAPAT DIAKSES (Scraping Manual Akun Kampus) |')
]

for old_row, new_row in table_replacements:
    assert old_row in text, f"Row not found: {old_row}"
    text = text.replace(old_row, new_row)

print("Preamble & Master Table updated.")

# 3. Define the full detailed content for sections 05, 13, 16, 18, 19
section_05 = """## 05 Pengajuan Surat Permohonan Dosen: Pengajuan Surat Permohonan (Dosen)
## 1. Identitas & Metadata Resmi
- **Kelompok:** Layanan dan Informasi
- **Nama Tombol Asli:** Pengajuan Surat Permohonan (Dosen)
- **URL Asli (Bio-Link):** `https://forms.gle/oCUgGC23cJbiG7bL7`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSeEM0h5VDJLM-bgxWiO4jl9IzSRS7QauHlmSCTQNfB1GPURzw/viewform`
- **Jenis Platform / Dokumen:** Google Form (Percabangan Multi-Peran: Mahasiswa, Dosen, Program Studi)
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** *(Scraping Manual Akun SSO Google Workspace `@uts.ac.id`)*

## 2. Rincian Faktual Isi Formulir
Formulir ini merupakan portal layanan penerbitan berbagai surat administrasi Fakultas Rekayasa Sistem. Meskipun nama tombol bertuliskan *(Dosen)*, di dalamnya terdapat logika percabangan untuk 3 kategori pemohon: **Mahasiswa**, **Dosen**, dan **Program Studi**.

### A. Pertanyaan Percabangan Awal
1. **Email** (Email Address, Wajib) - Menggunakan akun aktif `@uts.ac.id`.
2. **Apakah Anda Mahasiswa atau Dosen?** (Pilihan Ganda: `Mahasiswa` | `Dosen` | `Program Studi`, Wajib)

---

### B. Cabang 1: Mahasiswa
**Pertanyaan Jenis Surat:** `Surat yang akan diajukan :` (11 Pilihan)

1. **Surat Keterangan Aktif Kuliah:**
   - Nama Lengkap (Teks Singkat, Wajib)
   - NIM (Teks Singkat, Wajib)
   - Tempat, Tanggal Lahir (Teks Singkat, Wajib)
   - Program Studi (Teks Singkat, Wajib)
   - Semester yang ditempuh (Teks Singkat, Wajib)
   - email (Email Address, Wajib)

2. **Surat Pengantar Magang/PKL:**
   - Nama Mahasiswa (Teks Singkat, Wajib)
   - NIM (Teks Singkat, Wajib)
   - Program Studi (Teks Singkat, Wajib)
   - Tempat Magang (Deskripsi Lengkap) (Paragraf, Wajib)
   - Alamat Instansi (Paragraf, Wajib)
   - Lama Magang – Mulai Magang (Pilihan Tanggal, Wajib)
   - Lama Magang – Selesai Magang (Pilihan Tanggal, Wajib)
   - Tema Magang (diisi jika diperlukan) (Teks Singkat, Opsional)
   - Lampiran bukti diberikan izin magang oleh Prodi (Wajib bagi seluruh Prodi) (Upload File max 10 MB, Wajib)
   - email (Email Address, Wajib)

3. **Surat Permohonan Penelitian:**
   - Nama Mahasiswa (Teks Singkat, Wajib)
   - NIM (Teks Singkat, Wajib)
   - Program Studi (Teks Singkat, Wajib)
   - Judul Penelitian (Paragraf, Wajib)
   - Tujuan Penelitian (misal : Pimpinan PT. Rekayasa Sistem/Kepala Dinas Rekayasa Sistem atau lainnya.) (Teks Singkat, Wajib)
   - Alamat Tujuan Penelitian (Paragraf, Wajib)
   - Lama Penelitian (Mulai – Akhir) (Teks Singkat, Wajib)
   - Email (Email Address, Wajib)

4. **Surat Permohonan Data Penelitian:**
   - Nama Mahasiswa (Teks Singkat, Wajib)
   - NIM (Teks Singkat, Wajib)
   - Program Studi (Teks Singkat, Wajib)
   - Judul Penelitian (Paragraf, Wajib)
   - Tujuan Penelitian (misal : Pimpinan PT. Rekayasa Sistem/Kepala Dinas Rekayasa Sistem atau lainnya.) (Teks Singkat, Wajib)
   - Alamat Tujuan Penelitian (Paragraf, Wajib)
   - Data yang dibutuhkan (Paragraf, Wajib)
   - email (Email Address, Wajib)

5. **Surat Izin Kunjungan Industri/Lapangan:**
   - Nama Lengkap (Teks Singkat, Wajib)
   - NIM (Teks Singkat, Wajib)
   - Tempat, Tanggal Lahir (Teks Singkat, Wajib)
   - Program Studi (Teks Singkat, Wajib)
   - Semester yang ditempuh (Teks Singkat, Wajib)
   - email (Email Address, Wajib)

6. **Surat Peminjaman Gedung:**
   - Nama Penanggung Jawab Peminjaman Gedung (NAMA/NIM/PRODI/NO TELEPON) (Teks Singkat, Wajib)
   - Gedung yang akan digunakan (Teks Singkat, Wajib)
   - Ruangan – Ruangan yang akan digunakan (Paragraf, Wajib)
   - Tanggal dan Waktu mulai penggunaan Gedung (Pilihan Tanggal tanpa waktu, Wajib)
   - Tanggal dan Waktu berakhir penggunaan Gedung (Pilihan Tanggal tanpa waktu, Wajib)
   - Keperluan Peminjaman Gedung (Agenda) (Paragraf, Wajib)
   - Surat Pengantar Peminjaman Gedung (Upload File max 10 MB, Wajib)
   - email (Email Address, Wajib)

7. **Surat Permohonan Semester Pendek:**
   - Nama Lengkap (Teks Singkat, Wajib)
   - NIM (Teks Singkat, Wajib)
   - Tempat, Tanggal Lahir (Teks Singkat, Wajib)
   - Program Studi (Teks Singkat, Wajib)
   - Semester yang ditempuh (Teks Singkat, Wajib)
   - email (Email Address, Wajib)

8. **Surat Rekomendasi Program Studi:**
   - Nama Lengkap (Teks Singkat, Wajib)
   - NIM (Teks Singkat, Wajib)
   - Tempat, Tanggal Lahir (Teks Singkat, Wajib)
   - Program Studi (Teks Singkat, Wajib)
   - Semester yang ditempuh (Teks Singkat, Wajib)
   - email (Email Address, Wajib)

9. **Surat Peminjaman Inventaris & Fasilitas Fakultas:**
   - Nama Penanggung Jawab Peminjaman Inventaris & Fasilitas Fakultas (NAMA/NIM/PRODI/NO TELEPON) (Teks Singkat, Wajib)
   - Jumlah Inventaris yang dipinjam (Paragraf, Wajib)
   - Lama Peminjaman (Sertakan tanggal/bulan/tahun peminjaman) (Teks Singkat, Wajib)
   - Keperluan Peminjaman Inventari (Agenda) (Paragraf, Wajib)
   - Surat Pengantar Peminjaman Inventaris (Upload File max 10 MB, Wajib)

10. **SK BEM/DPM/Himpunan:**
    - Nama Penganggung Jawab (Teks Singkat, Wajib)
    - ADRT BEM/DPM/Himpunan (Upload File max 10 MB, Wajib)
    - Struktur Organisasi (Upload File max 10 MB, Wajib)
    - LPJ (Upload File max 10 MB, Wajib)
    - Hasil Rapat Mubes (Upload File max 10 MB, Wajib)

11. **Surat Tugas:**
    - Nama Lengkap (Teks Singkat, Wajib)
    - NIM (Teks Singkat, Wajib)
    - Tempat, Tanggal Lahir (Teks Singkat, Wajib)
    - Program Studi (Teks Singkat, Wajib)
    - Semester yang ditempuh (Teks Singkat, Wajib)
    - Penugasan Sebagai (Teks Singkat, Wajib)
    - Agenda Kegiatan (Paragraf, Wajib)
    - Penyelenggara Kegiatan (Teks Singkat, Wajib)
    - Waktu Kegiatan (Teks Singkat, Wajib)
    - Tempat Kegiatan (Teks Singkat, Wajib)
    - Surat Pengatar atau Bukti Kegiatan (Poster, undangan, dll) (Upload File max 10 MB, Wajib)
    - Email (Email Address, Wajib)

---

### C. Cabang 2: Dosen
**Pertanyaan Jenis Surat:** `Surat yang diajukan:` (3 Pilihan)
1. Surat Tugas
2. Surat Pengantar Izin Penelitian
3. Surat Pengantar Izin Pengabdian

**Kolom Isian (Identik untuk Ketiga Jenis Surat Dosen):**
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Nama Dosen** | Teks Singkat | Wajib | - | Nama dosen beserta gelar |
| 2 | **No. WA** | Teks Singkat | Wajib | - | Nomor WhatsApp aktif |
| 3 | **NIDN** | Teks Singkat | Wajib | - | Nomor Induk Dosen Nasional |
| 4 | **Program Studi** | Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Mesin', 'Teknik Industri', 'Teknik Sistem energi'] | Prodi homebase |
| 5 | **Penugasan Sebagai** | Teks Singkat | Wajib | - | Posisi/peran penugasan |
| 6 | **Agenda Kegiatan** | Paragraf | Wajib | - | Uraian agenda kegiatan |
| 7 | **Penyelenggara Kegiatan** | Teks Singkat | Wajib | - | Lembaga penyelenggara |
| 8 | **Waktu Kegiatan** | Teks Singkat | Wajib | - | Jadwal pelaksanaan |
| 9 | **Tempat Kegiatan** | Teks Singkat | Wajib | - | Lokasi kegiatan |
| 10 | **Surat Pengantar Program Studi atau Bukti Kegiatan (poster, undangan, dll)** | Upload File | Wajib | Berkas PDF / Gambar (Max 10 MB) | Dokumen pendukung |
| 11 | **email** | Email Address | Wajib | - | Email aktif dosen |

---

### D. Cabang 3: Program Studi
**Pertanyaan Jenis Surat:** `Surat yang akan diajukan`  
Memuat 11 pilihan jenis surat dengan butir pertanyaan yang identik dengan cabang Mahasiswa, diajukan untuk kepentingan dinas Program Studi ke Fakultas."""

section_13 = """## 13 Pengajuan Plagiasi TURNITIN: Pengajuan Plagiasi (TURNITIN)
## 1. Identitas & Metadata Resmi
- **Kelompok:** Layanan dan Informasi
- **Nama Tombol Asli:** Pengajuan Plagiasi (TURNITIN)
- **URL Asli (Bio-Link):** `https://bit.ly/4sVRELq`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSe1zTQ7aVNmPXx_6Gcy8zRaCBakVsjw3d4L9YVTA5jKUx7YtQ/viewform`
- **Jenis Platform / Dokumen:** Google Form
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** *(Scraping Manual Akun SSO Google Workspace `@uts.ac.id`)*

## 2. Rincian Faktual Isi Formulir
- **Judul Formulir:** `PENGAJUAN CEK TURNITIN`
- **Petunjuk & Standar Ambang Batas Skor Similarity Turnitin FRS:**
  1. `1 - 25%` : *"Tidak Terindikasi Plagiat"*
  2. `26 - 49%` : *"Revisi Minor, Silahkan konsultasi dengan Dosen Pembimbing"*
  3. `50 - 74%` : *"Revisi Mayor, Silahkan konsultasi dengan Dosen Pembimbing"*
  4. `75 - 100%` : *"Revisi Total"*

### Tabel Rinci Seluruh Kolom Pertanyaan & Opsi Jawaban
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan / Contoh Isian Form |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Email** | Email Address | Wajib | - | Akun pengirim resmi (@uts.ac.id) |
| 2 | **Nama** | Teks Singkat | Wajib | - | Nama lengkap mahasiswa |
| 3 | **NIM** | Teks Singkat | Wajib | - | Nomor Induk Mahasiswa |
| 4 | **No. WhatsApp** | Teks Singkat | Wajib | - | Kontak WA aktif |
| 5 | **Program Studi** | Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Mesin', 'Teknik Industri', 'Teknik Sistem energi'] | Prodi asal mahasiswa |
| 6 | **Judul Skripsi** | Paragraf / Teks Singkat | Wajib | - | Menggunakan huruf kapital di awal setiap kata |
| 7 | **Surat Persetujuan Pembimbing TA** | Upload File | Wajib | File PDF / Gambar (Max 10 MB) | Lembar persetujuan pembimbing tugas akhir |
| 8 | **Bukti KRS** | Upload File | Wajib | File PDF / Gambar (Max 10 MB) | Bukti KRS semester berjalan memprogramkan Skripsi |
| 9 | **Bukti Bayar Tugas Akhir** | Upload File | Wajib | File PDF / Gambar (Max 10 MB) | Struk pembayaran biaya tugas akhir |
| 10 | **Naskah Skripsi FULL** | Upload File | Wajib | Format DOC (Max 10 MB) | Bab 1 - Bab 4 format DOC (lengkap Cover s.d. daftar pustaka), Penamaan file: `Nama_NIM_Prodi` |"""

section_16 = """## 16 Formulir Yudisium: Formulir Yudisium
## 1. Identitas & Metadata Resmi
- **Kelompok:** Event/Class
- **Nama Tombol Asli:** Formulir Yudisium
- **URL Asli (Bio-Link):** `https://forms.gle/cADbBU7ZqbgbdZVs8`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSduIms4s7K55E4D7uK9IGd6W_HTYOFA8q87XEwxdLtuYguO7g/viewform`
- **Jenis Platform / Dokumen:** Google Form (Multi-Step Form: 4 Tahapan)
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** *(Scraping Manual Akun SSO Google Workspace `@uts.ac.id`)*

## 2. Rincian Faktual Isi Formulir

### Halaman 1/4: Kontak Awal
- **Email** (Email Address, Wajib) - Menggunakan akun Google Kampus `@uts.ac.id`.

### Halaman 2/4: Biodata Diri
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Nama** | Teks Singkat | Wajib | - | Nama lengkap sesuai ijazah terakhir |
| 2 | **NIM** | Teks Singkat | Wajib | - | Nomor Induk Mahasiswa |
| 3 | **Program Studi** | Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Mesin', 'Teknik Industri', 'Teknik Sistem Energi'] | Program studi mahasiswa |

### Halaman 3/4: Rincian Skripsi & Ujian Akhir
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 4 | **Judul Skripsi** | Paragraf | Wajib | - | Judul skripsi dalam Bahasa Indonesia |
| 5 | **Judul Skripsi (bahasa Inggris, US)** | Paragraf | Wajib | - | Judul skripsi dalam Bahasa Inggris |
| 6 | **Pembimbing** | Teks Singkat | Wajib | - | Nama dosen pembimbing tugas akhir |
| 7 | **Penguji 1** | Teks Singkat | Wajib | - | Nama dosen penguji 1 |
| 8 | **Penguji 2** | Teks Singkat | Wajib | - | Nama dosen penguji 2 |
| 9 | **Nilai Tugas Akhir** | Dropdown | Wajib | ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'] | Huruf mutu nilai skripsi |
| 10 | **Dokumen Skripsi** | Upload File | Wajib | Berkas PDF (Max 10 MB) | File gabung lengkap dalam bentuk PDF |

### Halaman 4/4: Berkas Persyaratan Kelulusan & Wisuda
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 11 | **a) Berita Acara & Bukti Bayar Yudisium** | Upload File | Wajib | Berkas PDF (Max 10 MB) | Kumpulkan dalam bentuk 1 file PDF |
| 12 | **b) Ijazah Terakhir, KTP, dan Kartu Keluarga** | Upload File | Wajib | Berkas PDF (Max 10 MB) | Kumpulkan dalam bentuk 1 file PDF |
| 13 | **c) Pas Foto Formal** | Upload File | Wajib | Berkas JPEG/PNG (Max 10 MB) | Latar Foto Merah |
| 14 | **d) No. Handphone** | Teks Singkat | Wajib | - | Kontak HP / WhatsApp aktif |
| 15 | **e) Ukuran Baju** | Pilihan Ganda | Wajib | ['S', 'L', 'M', 'XL', 'XXL', 'XXXL', 'XXXXL'] | Ukuran toga wisuda/yudisium |
| 16 | **f) Pesan & Kesan** | Paragraf | Opsional | - | Catatan pesan dan kesan |

### Catatan Dokumen Terkait
Persyaratan berkas yang wajib diunggah pada formulir ini sinkron dengan berkas persyaratan fisik pada folder `15_Syarat_dan_Prosedur_Yudisium` (biaya yudisium Rp. 500.000 / orang)."""

section_18 = """## 18 Formulir Remidial: Formulir Remidial
## 1. Identitas & Metadata Resmi
- **Kelompok:** Event/Class
- **Nama Tombol Asli:** Formulir Remidial
- **URL Asli (Bio-Link):** `https://bit.ly/3NQTqgQ`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSeiNdRoywVOIIYHISr4-l8lDEZtsNIm2RZJvAeaofg1pPkLwg/viewform`
- **Jenis Platform / Dokumen:** Google Form (Multi-Step Form: 2 Tahapan)
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** *(Scraping Manual Akun SSO Google Workspace `@uts.ac.id`)*

## 2. Rincian Faktual Isi Formulir
- **Petunjuk Header Resmi:**
  > PANDUAN DAFTAR REMIDIAL. MOHON BACA DULU SEBELUM SUBMIT....  
  > 1. Sebelum mendaftar di G-Form ini, Download Formulir: `https://docs.google.com/document/d/1PyJEGPSJjz0o2iDULUaytVHzOiNBSVgt/edit?usp=sharing&ouid=114615525516034199006&rtpof=true&sd=tru` *(Tersimpan di folder `17_Syarat_dan_Prosedur_Remidial`)* lalu lakukan pengesahan di Prodi.  
  > 2. Scan Formulir dan Bukti Pembayaran (digabung). Lalu kunjungi dan diupload Ke G-form ini.  
  > 3. Maksimal 9 SKS.  
  > 4. Membayar Rp. 75.000,- /SKS dan pembayaran sesuai dengan SKS yang disetujui oleh prodi ke **Bank Mandiri nomor : 610007663755 a.n Fakultas Rekayasa Sistem**.

### Halaman 1/2: Konfirmasi Panduan
- **Email** (Email Address, Wajib)
- **Apa sudah paham** (Pilihan Radio: `['Ya', 'Tidak']`, Wajib)

### Halaman 2/2: Data Pendaftaran Remedial
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Nama** | Teks Singkat | Wajib | - | Nama lengkap mahasiswa |
| 2 | **NIM** | Teks Singkat | Wajib | - | Nomor Induk Mahasiswa |
| 3 | **Program Studi** | Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Industri', 'Teknik Mesin', 'Teknik Sistem Energi'] | Prodi mahasiswa |
| 4 | **Semester** | Dropdown | Wajib | ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14'] | Semester aktif saat ini |
| 5 | **Total SKS Remedial** | Dropdown | Wajib | ['1', '2', '3', '4', '5', '6', '7', '8', '9'] | Beban SKS remedial (max 9 SKS) |
| 6 | **Mata Kuliah Remedial 1** | Teks Singkat | Wajib | - | Nama mata kuliah remedial 1 |
| 7 | **Mata Kuliah Remedial 2** | Teks Singkat | Opsional | - | Nama mata kuliah remedial 2 |
| 8 | **Mata Kuliah Remedial 3** | Teks Singkat | Opsional | - | Nama mata kuliah remedial 3 |
| 9 | **Mata Kuliah Remedial 4** | Teks Singkat | Opsional | - | Nama mata kuliah remedial 4 |
| 10 | **No. WhatsApp** | Teks Singkat | Wajib | - | Nomor kontak WhatsApp aktif |
| 11 | **Upload Dokumen Formulir Remidial & Bukti Pembayaran (GABUNG)** | Upload File | Wajib | Format PDF / JPEG (Max 10 MB) | File scan gabungan formulir pengesahan prodi & struk bayar Mandiri |"""

section_19 = """## 19 Pendataan Prestasi Mahasiswa: Pendataan Prestasi Mahasiswa
## 1. Identitas & Metadata Resmi
- **Kelompok:** Event/Class
- **Nama Tombol Asli:** Pendataan Prestasi Mahasiswa
- **URL Asli (Bio-Link):** `https://bit.ly/4a993Jb`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSdQOty1c6uHlEjBw_ZXxbIEhvR_GcJne5V6ozJCYdZNFI4oIA/viewform?usp=send_form`
- **Jenis Platform / Dokumen:** Google Form
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** *(Scraping Manual Akun SSO Google Workspace `@uts.ac.id`)*

## 2. Rincian Faktual Isi Formulir
Formulir ini digunakan untuk pelaporan dan inventarisasi capaian prestasi kejuaraan mahasiswa Fakultas Rekayasa Sistem di tingkat kampus hingga internasional sebagai basis SIMKATMAWA.

### Tabel Rinci Seluruh Kolom Pertanyaan & Opsi Jawaban
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Email** | Email Address | Wajib | - | Akun pengirim resmi (@uts.ac.id) |
| 2 | **Nama** | Teks Singkat | Wajib | - | Nama lengkap mahasiswa |
| 3 | **NIM** | Teks Singkat | Wajib | - | Nomor Induk Mahasiswa |
| 4 | **Program Studi** | Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Industri', 'Teknik Mesin', 'Teknik Sistem Energi'] | Program studi |
| 5 | **No. WhatsApp** | Teks Singkat | Wajib | - | Kontak WA aktif |
| 6 | **Nama Kompetisi** | Teks Singkat | Wajib | - | Nama lomba / kejuaraan |
| 7 | **Tanggal Kompetisi** | Pilihan Tanggal (Date) | Wajib | - | Tanggal pelaksanaan lomba |
| 8 | **Tingkat Kompetisi** | Dropdown / Radio | Wajib | ['Internal Kampus', 'Kecamatan', 'Kabupaten/Kota', 'Provinsi', 'Nasional', 'Internasional'] | Cakupan wilayah perlombaan |
| 9 | **Jenis Kompetisi** | Radio | Wajib | ['Akademik', 'Non Akademik'] | Kategori bidang perlombaan |
| 10 | **Nama/Judul Kegiatan** | Teks Singkat / Paragraf | Wajib | - | Judul karya / tim perlombaan |
| 11 | **Prestasi** | Teks Singkat | Wajib | - | Capaian (Juara 1, 2, 3, Emas, dll) |
| 12 | **Nama Pembimbing** | Teks Singkat | Opsional | - | Nama dosen pembimbing lomba |
| 13 | **Website / Laman Medsos Penyelenggara Kegiatan** | Teks Singkat / URL | Opsional | - | Tautan publikasi pihak penyelenggara |
| 14 | **Sertifikat** | Upload File | Wajib | Berkas PDF / Gambar (Max 10 MB) | Scan sertifikat penghargaan |
| 15 | **Bukti Dokumentasi Kegiatan** | Upload File | Wajib | Berkas PDF / Gambar (Max 10 MB) | Foto kegiatan atau penyerahan piagam |"""

# Helper function to replace a section in text
def replace_section(full_text, sec_header, new_sec_content):
    pos = full_text.find(sec_header)
    assert pos != -1, f"Header not found: {sec_header}"
    # find next section separator '\n---\n\n## '
    end_pos = full_text.find('\n---\n', pos)
    assert end_pos != -1, f"End separator not found after: {sec_header}"
    return full_text[:pos] + new_sec_content + '\n\n' + full_text[end_pos:]

text = replace_section(text, "## 05 Pengajuan Surat Permohonan Dosen: Pengajuan Surat Permohonan (Dosen)", section_05)
text = replace_section(text, "## 13 Pengajuan Plagiasi TURNITIN: Pengajuan Plagiasi (TURNITIN)", section_13)
text = replace_section(text, "## 16 Formulir Yudisium: Formulir Yudisium", section_16)
text = replace_section(text, "## 18 Formulir Remidial: Formulir Remidial", section_18)
text = replace_section(text, "## 19 Pendataan Prestasi Mahasiswa: Pendataan Prestasi Mahasiswa", section_19)

with open('Rekap_Form_Administrasi_Fakultas.md', 'w', encoding='utf-8') as f:
    f.write(text)

print("Successfully updated Rekap_Form_Administrasi_Fakultas.md!")
