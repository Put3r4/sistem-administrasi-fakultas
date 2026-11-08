# 18_Formulir_Remidial - Formulir Remidial

## 1. Identitas & Metadata Resmi
- **Kelompok:** Event/Class
- **Nama Layanan Asli:** Formulir Remidial
- **URL Asli (Bio-Link):** `https://bit.ly/3NQTqgQ`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSeiNdRoywVOIIYHISr4-l8lDEZtsNIm2RZJvAeaofg1pPkLwg/viewform`
- **Jenis Platform / Dokumen:** Google Form (Multi-Step Form: 2 Tahapan)
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** *(Terdokumentasi Lengkap melalui Scraping Manual Akun SSO Google Workspace `@uts.ac.id`)*

---

## 2. Rincian Faktual Isi Layanan

Formulir ini digunakan oleh mahasiswa Fakultas Rekayasa Sistem untuk mendaftar ujian remedial/semester perbaikan nilai mata kuliah (nilai mutu B- sampai E) dengan batas nilai akhir maksimum B.

### Panduan Resmi Header Formulir (PANDUAN DAFTAR REMIDIAL)
1. **Download Formulir:** Mahasiswa wajib terlebih dahulu mengunduh formulir di Google Docs:  
   `https://docs.google.com/document/d/1PyJEGPSJjz0o2iDULUaytVHzOiNBSVgt/edit?usp=sharing&ouid=114615525516034199006&rtpof=true&sd=tru` *(Tersimpan salinan berkas lokal [`Form-Pendaftaran-Remidial.docx`](./Form-Pendaftaran-Remidial.docx) dan [`Form-Pendaftaran-Remidial.pdf`](./Form-Pendaftaran-Remidial.pdf) di folder ini serta di folder [`17_Syarat_dan_Prosedur_Remidial`](../17_Syarat_dan_Prosedur_Remidial/README.md))*, lalu melakukan pengesahan di Program Studi.
2. **Scan & Gabung Berkas:** Scan formulir yang telah disahkan beserta bukti transfer pembayaran, digabung menjadi 1 berkas (PDF/JPEG), kemudian diunggah ke Google Form ini.
3. **Batas Beban SKS:** Maksimal **9 SKS**.
4. **Biaya & Rekening Pembayaran:** Biaya sebesar **Rp. 75.000,- / SKS** dan jumlah pembayaran sesuai dengan total SKS yang disetujui oleh Program Studi, ditransfer ke:  
   **Bank Mandiri**  
   Nomor Rekening: **`610007663755`**  
   Atas Nama: **`Fakultas Rekayasa Sistem`**

---

### A. Bagian 1/2: Konfirmasi Pemahaman Panduan
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Email** | Email Address | Wajib | - | Akun pengirim aktif (@uts.ac.id) |
| 2 | **Apa sudah paham** | Pilihan Ganda (Radio) | Wajib | ['Ya', 'Tidak'] | Konfirmasi telah membaca & memahami panduan di atas |

---

### B. Bagian 2/2: Data Pendaftaran Remedial
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 3 | **Nama** | Teks Singkat (Short Answer) | Wajib | - | Nama lengkap mahasiswa |
| 4 | **NIM** | Teks Singkat (Short Answer) | Wajib | - | Nomor Induk Mahasiswa |
| 5 | **Program Studi** | Pilihan Ganda / Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Industri', 'Teknik Mesin', 'Teknik Sistem Energi'] | Program studi asal |
| 6 | **Semester** | Dropdown | Wajib | ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12', '13', '14'] | Semester aktif saat ini |
| 7 | **Total SKS Remedial** | Dropdown | Wajib | ['1', '2', '3', '4', '5', '6', '7', '8', '9'] | Jumlah total SKS yang diajukan (maksimal 9 SKS) |
| 8 | **Mata Kuliah Remedial 1** | Teks Singkat | Wajib | - | Nama mata kuliah ke-1 |
| 9 | **Mata Kuliah Remedial 2** | Teks Singkat | Opsional | - | Nama mata kuliah ke-2 (jika ada) |
| 10 | **Mata Kuliah Remedial 3** | Teks Singkat | Opsional | - | Nama mata kuliah ke-3 (jika ada) |
| 11 | **Mata Kuliah Remedial 4** | Teks Singkat | Opsional | - | Nama mata kuliah ke-4 (jika ada) |
| 12 | **No. WhatsApp** | Teks Singkat | Wajib | - | Nomor kontak WhatsApp aktif |
| 13 | **Upload Dokumen Formulir Remidial & Bukti Pembayaran (GABUNG)** | Upload File | Wajib | Format PDF / JPEG (Max 10 MB) | Formulir pengesahan prodi & struk bayar Mandiri yang digabung |

---

## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    Start["Mulai: Mahasiswa Memiliki Nilai B- s.d. E yang Ingin Diperbaiki"] --> Download["Unduh Formulir Remedial dari Google Docs (Folder 17)"]
    Download --> Approval["Pengesahan Beban SKS & Mata Kuliah ke Ketua Program Studi"]
    Approval --> Pay["Bayar Biaya Remedial Rp 75.000 / SKS ke Bank Mandiri 610007663755 a.n. FRS"]
    Pay --> Scan["Pindai / Scan Formulir yang Telah Disahkan + Bukti Transfer (Gabung PDF/JPEG)"]
    
    Scan --> FormPage1["Buka Google Form Remedial via Akun @uts.ac.id -> Isi Email & Konfirmasi 'Apa sudah paham' = Ya"]
    FormPage1 --> FormPage2["Isi Data Diri: Nama, NIM, Prodi, Semester, Total SKS (1-9), Nama MK Remedial 1-4, No WA"]
    FormPage2 --> UploadFile["Unggah File Gabungan Dokumen & Bukti Bayar (Max 10MB)"]
    UploadFile --> Submit["Kirim Formulir Remedial"]
    
    Submit --> TUVerify["Verifikasi Administrasi & Bukti Pembayaran oleh Tata Usaha FRS"]
    TUVerify --> AssignLecturer["Pemberitahuan kepada Dosen Pengampu Mata Kuliah Remedial"]
    AssignLecturer --> ExamSchedule["Jadwal Ujian / Penugasan Remedial Disampaikan ke Mahasiswa"]
    ExamSchedule --> GradeUpdate["Pelaksanaan Remedial & Pembaruan Nilai Mutu di SIAKAD (Maksimal B)"]
    GradeUpdate --> End["Selesai"]
```
