# 16_Formulir_Yudisium - Formulir Yudisium

## 1. Identitas & Metadata Resmi
- **Kelompok:** Event/Class
- **Nama Layanan Asli:** Formulir Yudisium
- **URL Asli (Bio-Link):** `https://forms.gle/cADbBU7ZqbgbdZVs8`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSduIms4s7K55E4D7uK9IGd6W_HTYOFA8q87XEwxdLtuYguO7g/viewform`
- **Jenis Platform / Dokumen:** Google Form (Multi-Step Form: 4 Tahapan Halaman)
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** *(Terdokumentasi Lengkap melalui Scraping Manual Akun SSO Google Workspace `@uts.ac.id`)*

---

## 2. Rincian Faktual Isi Layanan

Formulir ini merupakan instrumen pendaftaran kelulusan dan yudisium program sarjana Fakultas Rekayasa Sistem. Formulir dibagi menjadi 4 tahapan (*step wizards*).

---

### A. Bagian 1/4: Halaman Kontak Akun
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Email** | Email Address | Wajib | - | Akun pengirim resmi (@uts.ac.id) |

---

### B. Bagian 2/4: Biodata Diri Mahasiswa
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 2 | **Nama** | Teks Singkat (Short Answer) | Wajib | - | Nama lengkap sesuai ijazah terakhir |
| 3 | **NIM** | Teks Singkat (Short Answer) | Wajib | - | Nomor Induk Mahasiswa |
| 4 | **Program Studi** | Pilihan Ganda / Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Mesin', 'Teknik Industri', 'Teknik Sistem Energi'] | Program studi asal |

---

### C. Bagian 3/4: Rincian Skripsi & Ujian Akhir
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 5 | **Judul Skripsi** | Paragraf / Teks Singkat | Wajib | - | Judul skripsi dalam Bahasa Indonesia |
| 6 | **Judul Skripsi (bahasa Inggris, US)** | Paragraf / Teks Singkat | Wajib | - | Terjemahan judul resmi dalam Bahasa Inggris |
| 7 | **Pembimbing** | Teks Singkat | Wajib | - | Nama dosen pembimbing tugas akhir |
| 8 | **Penguji 1** | Teks Singkat | Wajib | - | Nama dosen penguji 1 saat sidang |
| 9 | **Penguji 2** | Teks Singkat | Wajib | - | Nama dosen penguji 2 saat sidang |
| 10 | **Nilai Tugas Akhir** | Pilihan Ganda / Dropdown | Wajib | ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'] | Huruf mutu nilai skripsi |
| 11 | **Dokumen Skripsi** | Upload File | Wajib | Berkas PDF (Max 10 MB) | *Keterangan:* File gabung dalam bentuk PDF lengkap |

---

### D. Bagian 4/4: Berkas Persyaratan Kelulusan & Wisuda
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban / Format | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 12 | **a) Berita Acara & Bukti Bayar Yudisium** | Upload File | Wajib | Berkas PDF (Max 10 MB) | *Keterangan:* Kumpulkan dalam bentuk 1 file PDF |
| 13 | **b) Ijazah Terakhir, KTP, dan Kartu Keluarga** | Upload File | Wajib | Berkas PDF (Max 10 MB) | *Keterangan:* Kumpulkan dalam bentuk 1 file PDF |
| 14 | **c) Pas Foto Formal** | Upload File | Wajib | Gambar JPEG/PNG (Max 10 MB) | *Keterangan:* Latar Foto Merah |
| 15 | **d) No. Handphone** | Teks Singkat | Wajib | - | Nomor HP / WhatsApp pemohon |
| 16 | **e) Ukuran Baju** | Pilihan Ganda | Wajib | ['S', 'L', 'M', 'XL', 'XXL', 'XXXL', 'XXXXL'] | Ukuran toga yudisium/wisuda |
| 17 | **f) Pesan & Kesan** | Paragraf | Opsional | - | Catatan pesan dan kesan selama studi di FRS |

---

## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    Start["Mulai: Mahasiswa Dinyatakan Lulus Ujian Skripsi / Pendadaran"] --> DocPrep["Siapkan Berkas Persyaratan Fisik & Bukti Bayar Yudisium Rp 500.000"]
    DocPrep --> Step1["Halaman 1/4: Masuk via Akun Google Workspace Kampus (@uts.ac.id)"]
    Step1 --> Step2["Halaman 2/4: Isi Biodata Diri (Nama, NIM, Program Studi)"]
    Step2 --> Step3["Halaman 3/4: Isi Judul Skripsi (ID & EN), Nama Pembimbing, Penguji 1 & 2, Nilai TA, & Unggah Skripsi PDF"]
    Step3 --> Step4["Halaman 4/4: Unggah Berkas Persyaratan Kelulusan:<br/>- Berita Acara & Bukti Bayar (PDF)<br/>- Ijazah, KTP, KK (PDF)<br/>- Pas Foto Latar Merah (JPG)<br/>- No HP & Pilih Ukuran Toga (S-XXXXL)"]
    Step4 --> Submit["Kirim Formulir Yudisium"]
    
    Submit --> TUVerify["Verifikasi Kelayakan Akademik & Keuangan oleh Tim Tata Usaha FRS"]
    TUVerify --> ValidationCheck{"Semua Syarat & IPK >= 2.0 & SKS >= 144 Terpenuhi?"}
    
    ValidationCheck -->|Tidak| RejectNotice["Pemberitahuan Perbaikan Berkas / Penundaan Periode"]
    RejectNotice --> DocPrep
    
    ValidationCheck -->|Ya| SKDekan["Penerbitan SK Yudisium Kelulusan oleh Dekan FRS"]
    SKDekan --> Graduation["Mahasiswa Resmi Mengikuti Acara Yudisium & Memperoleh Gelar Sarjana"]
    Graduation --> End["Selesai"]
```
