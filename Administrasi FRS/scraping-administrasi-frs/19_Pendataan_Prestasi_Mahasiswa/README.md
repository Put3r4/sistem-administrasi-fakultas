# 19_Pendataan_Prestasi_Mahasiswa - Pendataan Prestasi Mahasiswa

## 1. Identitas & Metadata Resmi
- **Kelompok:** Event/Class
- **Nama Layanan Asli:** Pendataan Prestasi Mahasiswa
- **URL Asli (Bio-Link):** `https://bit.ly/4a993Jb`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSdQOty1c6uHlEjBw_ZXxbIEhvR_GcJne5V6ozJCYdZNFI4oIA/viewform?usp=send_form`
- **Jenis Platform / Dokumen:** Google Form
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** *(Terdokumentasi Lengkap melalui Scraping Manual Akun SSO Google Workspace `@uts.ac.id`)*

---

## 2. Rincian Faktual Isi Layanan

Formulir ini digunakan oleh mahasiswa Fakultas Rekayasa Sistem untuk melaporkan dan mendata pencapaian prestasi akademik maupun non-akademik di tingkat internal kampus hingga internasional, sebagai dasar rekognisi fakultas dan pelaporan SIMKATMAWA Kemendikbudristek.

---

### Tabel Rinci Seluruh Kolom Pertanyaan & Opsi Jawaban
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Email** | Email Address | Wajib | - | Akun pengirim resmi (@uts.ac.id) |
| 2 | **Nama** | Teks Singkat (Short Answer) | Wajib | - | Nama lengkap mahasiswa |
| 3 | **NIM** | Teks Singkat (Short Answer) | Wajib | - | Nomor Induk Mahasiswa |
| 4 | **Program Studi** | Pilihan Ganda / Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Industri', 'Teknik Mesin', 'Teknik Sistem Energi'] | Program studi mahasiswa |
| 5 | **No. WhatsApp** | Teks Singkat (Short Answer) | Wajib | - | Nomor WhatsApp aktif untuk konfirmasi |
| 6 | **Nama Kompetisi** | Teks Singkat (Short Answer) | Wajib | - | Nama resmi lomba / kejuaraan |
| 7 | **Tanggal Kompetisi** | Pilihan Tanggal (Date) | Wajib | - | Tanggal pelaksanaan perlombaan |
| 8 | **Tingkat Kompetisi** | Pilihan Ganda / Dropdown | Wajib | ['Internal Kampus', 'Kecamatan', 'Kabupaten/Kota', 'Provinsi', 'Nasional', 'Internasional'] | Cakupan wilayah perlombaan |
| 9 | **Jenis Kompetisi** | Pilihan Ganda (Radio) | Wajib | ['Akademik', 'Non Akademik'] | Kategori bidang kejuaraan |
| 10 | **Nama/Judul Kegiatan** | Teks Singkat / Paragraf | Wajib | - | Judul karya / tim / cabang perlombaan |
| 11 | **Prestasi** | Teks Singkat (Short Answer) | Wajib | - | Contoh: Juara 1, Juara 2, Juara 3, Medali Emas, Harapan 1, Best Paper, dll |
| 12 | **Nama Pembimbing** | Teks Singkat (Short Answer) | Opsional | - | Nama dosen pembimbing lomba (jika ada) |
| 13 | **Website / Laman Medsos Penyelenggara Kegiatan** | Teks Singkat / URL | Opsional | - | Tautan informasi resmi penyelenggara |
| 14 | **Sertifikat** | Upload File | Wajib | Berkas PDF / Gambar (Max 10 MB) | Scan sertifikat / piagam penghargaan asli |
| 15 | **Bukti Dokumentasi Kegiatan** | Upload File | Wajib | Gambar JPEG/PNG / PDF (Max 10 MB) | Foto penyerahan hadiah / foto saat bertanding |

---

## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    Start["Mulai: Mahasiswa Meraih Prestasi (Akademik / Non-Akademik)"] --> Prepare["Siapkan Berkas Bukti: Piagam/Sertifikat & Foto Dokumentasi"]
    Prepare --> OpenForm["Akses Google Form Pendataan Prestasi via Akun @uts.ac.id"]
    OpenForm --> FillData["Isi Formulir:<br/>- Data Diri (Nama, NIM, Prodi, WA)<br/>- Data Lomba (Nama, Tanggal, Tingkat, Jenis, Prestasi, Pembimbing, Link)"]
    FillData --> UploadProofs["Unggah Sertifikat & Foto Dokumentasi Kegiatan (Max 10MB per file)"]
    UploadProofs --> Submit["Kirim Laporan Prestasi"]
    
    Submit --> AdminVerify["Tim Kemahasiswaan & Admin FRS Memvalidasi Bukti Kejuaraan"]
    AdminVerify --> CheckStatus{"Berkas Valid & Terverifikasi Asli?"}
    
    CheckStatus -->|Perlu Konfirmasi| Contact["Hubungi Mahasiswa via WhatsApp untuk Klarifikasi"]
    Contact --> AdminVerify
    
    CheckStatus -->|Valid| Record["Pencatatan ke Database Prestasi Mahasiswa FRS"]
    Record --> SIMKATMAWA["Sinkronisasi ke Sistem SIMKATMAWA & Rekognisi Nilai SKPI / Beasiswa Kampus"]
    SIMKATMAWA --> End["Selesai: Prestasi Mahasiswa Terdata & Terpapar Resmi"]
```
