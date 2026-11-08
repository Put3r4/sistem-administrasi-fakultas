# 09_Permohonan_Aktif_Kuliah - Permohonan Aktif Kuliah

## 1. Identitas & Metadata Resmi
- **Kelompok:** Layanan dan Informasi
- **Nama Layanan Asli:** Permohonan Aktif Kuliah
- **URL Asli (Bio-Link):** `https://forms.gle/Dt9J88sZJXHZibS48`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLSejNxULh6e1f9joZ61cKfMDAfvgARft98pHv2oW_NOQ56aUnw/viewform`
- **Jenis Platform / Dokumen:** Google Form
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES**

## 2. Rincian Faktual Isi Layanan
- **Judul Resmi:** `SURAT KETERANGAN AKTIF KULIAH`

### Tabel Rinci Seluruh Kolom Pertanyaan & Opsi Jawaban
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Tanggal Pengajuan Surat** | Tanggal (Date) | Wajib | - | - |
| 2 | **Nama** | Teks Singkat (Short Answer) | Wajib | - | - |
| 3 | **NIM** | Teks Singkat (Short Answer) | Wajib | - | - |
| 4 | **Nomor WA** | Teks Singkat (Short Answer) | Wajib | - | - |
| 5 | **Prodi** | Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Mesin', 'Teknik Industri', 'Teknik Sistem Energi'] | - |
| 6 | **Semester** | Pilihan Ganda (Multiple Choice) | Wajib | ['Satu (I)', 'Dua (II)', 'Tiga (III)', 'Empat (IV)', 'Lima (V)', 'Enam (VI)', 'Tujuh (VII)', 'Delapan (VIII)', 'Sembilan (IX)', 'Sepuluh (X)', 'Sebelas (XI)', 'Dua Belas (XII)', 'Tiga Belas (XIII)', 'Empat Belas (XIV)'] | - |
| 7 | **Angkatan** | Teks Singkat (Short Answer) | Wajib | - | Contoh : 2025 |
| 8 | **Tahun Akademik** | Pilihan Ganda (Multiple Choice) | Wajib | ['Ganjil Tahun Akademik 2025/2026', 'Genap Tahun Akademik 2025/2026', 'Ganjil Tahun Akademik 2026/2027', 'Genap Tahun Akademik 2026/2027', 'Ganjil Tahun Akademik 2027/2028', 'Genap Tahun Akademik 2027/2028'] | - |


## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    A["Mulai: Akses Permohonan Aktif Kuliah"] --> B["Pengecekan Persyaratan & Dokumen"]
    B --> C{"Otentikasi & Validasi Data"}
    C -->|Valid| D["Proses Verifikasi Tata Usaha / Petugas"]
    C -->|Belum Lengkap| E["Perbaiki Isian Formulir"]
    E --> B
    D --> F["Persetujuan / Penerbitan Dokumen Resmi"]
    F --> G["Selesai: Dokumen Diterima Mahasiswa/Dosen"]
```
