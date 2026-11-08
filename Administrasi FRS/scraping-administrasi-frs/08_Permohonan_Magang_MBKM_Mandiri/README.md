# 08_Permohonan_Magang_MBKM_Mandiri - Permohonan Magang MBKM/Mandiri

## 1. Identitas & Metadata Resmi
- **Kelompok:** Layanan dan Informasi
- **Nama Layanan Asli:** Permohonan Magang MBKM/Mandiri
- **URL Asli (Bio-Link):** `https://forms.gle/X5SYo4EDC6E8UB8MA`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSfGz81ZuBpi4cxpNEaf6x7CtlmeNXi-PctZH104vh7pcVSzVQ/viewform`
- **Jenis Platform / Dokumen:** Google Form
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES**

## 2. Rincian Faktual Isi Layanan
- **Judul Resmi:** `Formulir Pengajuan Magang FRS`

### Tabel Rinci Seluruh Kolom Pertanyaan & Opsi Jawaban
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Tanggal Pengajuan Surat** | Tanggal (Date) | Wajib | - | - |
| 2 | **No. WA** | Teks Singkat (Short Answer) | Wajib | - | - |
| 3 | **Jenis Pengajuan** | Pilihan Ganda (Multiple Choice) | Wajib | ['Personal', 'Kelompok'] | - |
| 4 | **Formulir Data Mandiri** | Header Bagian / Pemisah Halaman | Opsional | - | - |
| 5 | **Nama** | Teks Singkat (Short Answer) | Wajib | - | - |
| 6 | **NIM** | Teks Singkat (Short Answer) | Wajib | - | - |
| 7 | **Prodi Mandiri** | Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Mesin', 'Teknik Industri', 'Teknik Sistem Energi'] | - |
| 8 | **Periode Magang Mandiri** | Teks Singkat (Short Answer) | Wajib | - | *Contoh (26 Januari - 30 Mei 2026) |
| 9 | **Tujuan Surat / Tempat Lokasi Magang Mandiri** | Teks Singkat (Short Answer) | Wajib | - | *Contoh :  Pemimpin Cabang / Branch Manager BNI Kab. Sumbawa |
| 10 | **Nomor Telpon/Whatsapp Mandiri** | Teks Singkat (Short Answer) | Wajib | - | - |
| 11 | **Formulir Data Kelompok** | Header Bagian / Pemisah Halaman | Opsional | - | - |
| 12 | **Mahasiswa 1** | Teks Singkat (Short Answer) | Wajib | - | - |
| 13 | **NIM Mahasiswa 1** | Teks Singkat (Short Answer) | Wajib | - | - |
| 14 | **Mahasiswa 2** | Teks Singkat (Short Answer) | Wajib | - | - |
| 15 | **NIM Mahasiswa 2** | Teks Singkat (Short Answer) | Wajib | - | - |
| 16 | **Mahasiswa 3** | Teks Singkat (Short Answer) | Opsional | - | - |
| 17 | **NIM Mahasiswa 3** | Teks Singkat (Short Answer) | Opsional | - | - |
| 18 | **Mahasiswa 4** | Teks Singkat (Short Answer) | Opsional | - | - |
| 19 | **NIM Mahasiswa 4** | Teks Singkat (Short Answer) | Wajib | - | - |
| 20 | **Mahasiswa 5** | Teks Singkat (Short Answer) | Opsional | - | - |
| 21 | **NIM Mahasiswa 5** | Teks Singkat (Short Answer) | Opsional | - | - |
| 22 | **Mahasiswa 6** | Teks Singkat (Short Answer) | Opsional | - | - |
| 23 | **NIM Mahasiswa 6** | Teks Singkat (Short Answer) | Opsional | - | - |
| 24 | **Prodi Kelompok** | Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Mesin', 'Teknik Industri', 'Teknik Sistem Energi'] | - |
| 25 | **Periode Magang BerKelompok** | Teks Singkat (Short Answer) | Wajib | - | *Contoh (26 Januari - 30 Mei 2026) |
| 26 | **Tujuan Surat / Tempat Lokasi Magang Kelompok** | Teks Singkat (Short Answer) | Wajib | - | *Contoh :  Pemimpin Cabang / Branch Manager BNI Kab. Sumbawa |
| 27 | **Nomor Telpon/Whatsapp PJ** | Teks Singkat (Short Answer) | Wajib | - | - |


## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    A["Mulai: Akses Permohonan Magang MBKM/Mandiri"] --> B["Pengecekan Persyaratan & Dokumen"]
    B --> C{"Otentikasi & Validasi Data"}
    C -->|Valid| D["Proses Verifikasi Tata Usaha / Petugas"]
    C -->|Belum Lengkap| E["Perbaiki Isian Formulir"]
    E --> B
    D --> F["Persetujuan / Penerbitan Dokumen Resmi"]
    F --> G["Selesai: Dokumen Diterima Mahasiswa/Dosen"]
```
