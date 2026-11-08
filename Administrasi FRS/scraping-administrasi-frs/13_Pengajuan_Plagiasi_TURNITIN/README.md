# 13_Pengajuan_Plagiasi_TURNITIN - Pengajuan Plagiasi (TURNITIN)

## 1. Identitas & Metadata Resmi
- **Kelompok:** Layanan dan Informasi
- **Nama Layanan Asli:** Pengajuan Plagiasi (TURNITIN)
- **URL Asli (Bio-Link):** `https://bit.ly/4sVRELq`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSe1zTQ7aVNmPXx_6Gcy8zRaCBakVsjw3d4L9YVTA5jKUx7YtQ/viewform`
- **Jenis Platform / Dokumen:** Google Form
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** *(Terdokumentasi Lengkap melalui Scraping Manual Akun SSO Google Workspace `@uts.ac.id`)*

---

## 2. Rincian Faktual Isi Layanan

Formulir ini digunakan oleh mahasiswa tingkat akhir Fakultas Rekayasa Sistem untuk mengajukan uji orisinalitas/similarity naskah skripsi/tugas akhir menggunakan software Turnitin resmi fakultas.

### Petunjuk & Ketentuan Ambang Batas Skor Turnitin (Prosedur Cek Turnitin)
Sesuai deskripsi resmi header formulir:
- **1 – 25%** : *"Tidak Terindikasi Plagiat"* (Memenuhi syarat kelulusan uji plagiasi)
- **26 – 49%** : *"Revisi Minor, Silahkan konsultasi dengan Dosen Pembimbing"*
- **50 – 74%** : *"Revisi Mayor, Silahkan konsultasi dengan Dosen Pembimbing"*
- **75 – 100%** : *"Revisi Total"*

---

### Tabel Rinci Seluruh Kolom Pertanyaan & Opsi Jawaban
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan / Contoh Isian Form |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Email** | Email Address | Wajib | - | Akun pengirim aktif (@uts.ac.id) |
| 2 | **Nama** | Teks Singkat (Short Answer) | Wajib | - | Nama lengkap mahasiswa |
| 3 | **NIM** | Teks Singkat (Short Answer) | Wajib | - | Nomor Induk Mahasiswa |
| 4 | **No. WhatsApp** | Teks Singkat (Short Answer) | Wajib | - | Nomor kontak WhatsApp aktif untuk notifikasi |
| 5 | **Program Studi** | Pilihan Ganda / Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Mesin', 'Teknik Industri', 'Teknik Sistem energi'] | Prodi pemohon |
| 6 | **Judul Skripsi** | Paragraf / Teks Singkat | Wajib | - | *Keterangan:* Menggunakan huruf kapital di awal setiap kata |
| 7 | **Surat Persetujuan Pembimbing TA** | Upload File | Wajib | Berkas PDF / Gambar (Max 10 MB) | Lembar persetujuan yang telah ditandatangani pembimbing |
| 8 | **Bukti KRS** | Upload File | Wajib | Berkas PDF / Gambar (Max 10 MB) | Kartu Rencana Studi semester berjalan yang memprogramkan TA/Skripsi |
| 9 | **Bukti Bayar Tugas Akhir** | Upload File | Wajib | Berkas PDF / Gambar (Max 10 MB) | Struk/bukti pembayaran biaya tugas akhir |
| 10 | **Naskah Skripsi FULL** | Upload File | Wajib | Dokumen DOC/DOCX (Max 10 MB) | *Keterangan resmi:* Bab 1 - Bab 4 format DOC (lengkap dengan Cover sampai daftar pustaka). Penamaan file: `Nama_NIM_Prodi` |

---

## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    Start["Mulai: Mahasiswa Menyiapkan Naskah Skripsi & Berkas"] --> Login["Akses Google Form via Akun @uts.ac.id"]
    Login --> FillForm["Isi Data Diri: Email, Nama, NIM, No WA, Prodi, Judul Skripsi"]
    FillForm --> UploadDocs["Unggah Berkas Pendukung (Max 10MB per file):<br/>1. Persetujuan Pembimbing TA<br/>2. Bukti KRS Berjalan<br/>3. Bukti Bayar Tugas Akhir<br/>4. File Naskah DOC Bab 1-4 (Nama_NIM_Prodi)"]
    UploadDocs --> Submit["Kirim Pengajuan Cek Turnitin"]
    
    Submit --> TU["Operator Turnitin FRS Memeriksa Naskah"]
    TU --> RunTurnitin["Menjalankan Naskah pada Akun Turnitin FRS UTS"]
    RunTurnitin --> ScoreCheck{"Berapa Similarity Score Turnitin?"}
    
    ScoreCheck -->|1% - 25%| Pass["Status: TIDAK TERINDIKASI PLAGIAT (Lolos)"]
    ScoreCheck -->|26% - 49%| Minor["Status: REVISI MINOR (Konsultasi Dosen Pembimbing)"]
    ScoreCheck -->|50% - 74%| Major["Status: REVISI MAYOR (Konsultasi Dosen Pembimbing)"]
    ScoreCheck -->|75% - 100%| Total["Status: REVISI TOTAL (Parafrase & Tulis Ulang)"]
    
    Minor --> Revise["Mahasiswa Melakukan Perbaikan & Cek Ulang"]
    Major --> Revise
    Total --> Revise
    Revise --> Start
    
    Pass --> Certificate["Penerbitan Surat Keterangan Bebas Plagiasi FRS"]
    Certificate --> End["Selesai: Dokumen Bebas Plagiasi Diterima Mahasiswa"]
```
