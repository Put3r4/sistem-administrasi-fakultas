# 05_Pengajuan_Surat_Permohonan_Dosen - Pengajuan Surat Permohonan (Dosen)

## 1. Identitas & Metadata Resmi
- **Kelompok:** Layanan dan Informasi
- **Nama Layanan Asli:** Pengajuan Surat Permohonan (Dosen)
- **URL Asli (Bio-Link):** `https://forms.gle/oCUgGC23cJbiG7bL7`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSeEM0h5VDJLM-bgxWiO4jl9IzSRS7QauHlmSCTQNfB1GPURzw/viewform`
- **Jenis Platform / Dokumen:** Google Form (Percabangan Multi-Peran: Mahasiswa, Dosen, Program Studi)
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** *(Terdokumentasi Lengkap melalui Scraping Manual Akun SSO Google Workspace `@uts.ac.id`)*

---

## 2. Rincian Faktual Isi Layanan

Formulir ini merupakan portal terpadu penerbitan berbagai surat dinas/akademik Fakultas Rekayasa Sistem. Meskipun tombol pada bio-link bertuliskan *(Dosen)*, di dalam Google Form ini terdapat logika percabangan (*conditional branching*) untuk 3 kategori pemohon:
1. **Mahasiswa**
2. **Dosen**
3. **Program Studi**

---

### A. Halaman Awal (Autentikasi & Seleksi Peran)
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban | Keterangan / Percabangan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Email** | Email Address | Wajib | - | Akun pengirim aktif (@uts.ac.id) |
| 2 | **Apakah Anda Mahasiswa atau Dosen?** | Pilihan Ganda (Radio) | Wajib | ['Mahasiswa', 'Dosen', 'Program Studi'] | Menentukan halaman cabang berikutnya |

---

### B. Cabang 1: Mahasiswa
**Pertanyaan Percabangan:** `Surat yang akan diajukan :`  
**Pilihan Jenis Surat (11 Pilihan):**
1. Surat Keterangan Aktif Kuliah
2. Surat Pengantar Magang/PKL
3. Surat Permohonan Penelitian
4. Surat Permohonan Data Penelitian
5. Surat Izin Kunjungan Industri/Lapangan
6. Surat Peminjaman Gedung
7. Surat Permohonan Semester Pendek
8. Surat Rekomendasi Program Studi
9. Surat Peminjaman Inventaris & Fasilitas Fakultas
10. SK BEM/DPM/Himpunan
11. Surat Tugas

#### Rincian Kolom Isian Berdasarkan Jenis Surat Mahasiswa:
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
**Pertanyaan Percabangan:** `Surat yang diajukan:`  
**Pilihan Jenis Surat (3 Pilihan):**
1. Surat Tugas
2. Surat Pengantar Izin Penelitian
3. Surat Pengantar Izin Pengabdian

#### Rincian Kolom Isian Pemohon Dosen (Identik untuk Ketiga Jenis Surat):
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Nama Dosen** | Teks Singkat | Wajib | - | Nama lengkap beserta gelar |
| 2 | **No. WA** | Teks Singkat | Wajib | - | Nomor WhatsApp aktif |
| 3 | **NIDN** | Teks Singkat | Wajib | - | Nomor Induk Dosen Nasional |
| 4 | **Program Studi** | Pilihan Ganda / Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Mesin', 'Teknik Industri', 'Teknik Sistem energi'] | Prodi homebase dosen |
| 5 | **Penugasan Sebagai** | Teks Singkat | Wajib | - | Contoh: Pemakalah / Narasumber / Peneliti / dll |
| 6 | **Agenda Kegiatan** | Paragraf | Wajib | - | Deskripsi detail agenda kegiatan |
| 7 | **Penyelenggara Kegiatan** | Teks Singkat | Wajib | - | Lembaga/instansi penyelenggara |
| 8 | **Waktu Kegiatan** | Teks Singkat | Wajib | - | Tanggal / durasi pelaksanaan |
| 9 | **Tempat Kegiatan** | Teks Singkat | Wajib | - | Lokasi / kota / gedung |
| 10 | **Surat Pengantar Program Studi atau Bukti Kegiatan (poster, undangan, dll)** | Upload File | Wajib | Berkas PDF / Gambar (Max 10 MB) | Bukti pendukung resmi |
| 11 | **email** | Email Address | Wajib | - | Email aktif (@uts.ac.id) |

---

### D. Cabang 3: Program Studi
**Pertanyaan Percabangan:** `Surat yang akan diajukan`  
Pilihan jenis surat dan butir isian identik dengan cabang Mahasiswa, namun ditujukan untuk permohonan dinas tingkat Program Studi ke Fakultas FRS.

---

## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    Start["Mulai: Akses Pengajuan Surat Permohonan"] --> Login["Otentikasi Akun Google Workspace @uts.ac.id"]
    Login --> SelectRole{"Pilih Peran: Apakah Anda Mahasiswa atau Dosen?"}
    
    SelectRole -->|Mahasiswa| MahasiswaMenu["Pilih 1 dari 11 Jenis Surat Mahasiswa"]
    MahasiswaMenu --> FillMhs["Isi Biodata Mahasiswa dan Detail Surat"]
    FillMhs --> UploadMhs{"Ada Berkas Pendukung?"}
    UploadMhs -->|Ya| AttachMhs["Unggah Surat Izin / Bukti / LPJ / Proposal (Max 10MB)"]
    UploadMhs -->|Tidak| SubmitMhs["Submit Permohonan Mahasiswa"]
    AttachMhs --> SubmitMhs

    SelectRole -->|Dosen| DosenMenu{"Pilih Jenis Surat Dosen"}
    DosenMenu -->|Surat Tugas| FormDosen["Isi Data Dosen, NIDN, Prodi, Agenda, Tempat dan Waktu"]
    DosenMenu -->|Izin Penelitian| FormDosen
    DosenMenu -->|Izin Pengabdian| FormDosen
    FormDosen --> UploadDosen["Unggah Surat Pengantar Prodi / Bukti Kegiatan (Max 10MB)"]
    UploadDosen --> SubmitDosen["Submit Permohonan Dosen"]

    SelectRole -->|Program Studi| ProdiMenu["Pilih 1 dari 11 Jenis Surat Prodi"]
    ProdiMenu --> FillProdi["Isi Data Pengajuan Kolektif Prodi"]
    FillProdi --> SubmitProdi["Submit Permohonan Prodi"]

    SubmitMhs --> TU["Verifikasi Berkas oleh Tata Usaha FRS"]
    SubmitDosen --> TU
    SubmitProdi --> TU

    TU --> ValidCheck{"Data Lengkap dan Valid?"}
    ValidCheck -->|Tidak| Reject["Konfirmasi Perbaikan via Email / WhatsApp"]
    Reject --> Start
    ValidCheck -->|Ya| Sign["Penandatanganan Dokumen Dekan / Pimpinan FRS"]
    Sign --> Archive["Penomoran Surat dan Pengarsipan FRS"]
    Archive --> Delivery["Surat Resmi Terbit dan Diterima Pemohon"]
    Delivery --> End["Selesai"]
```
