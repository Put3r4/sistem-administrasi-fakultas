# 03_Kalender_Akademik - Kalender Akademik

## 1. Identitas & Metadata Resmi
- **Kelompok:** Layanan dan Informasi
- **Nama Layanan Asli:** Kalender Akademik
- **URL Asli (Bio-Link):** `https://drive.google.com/file/d/1XYK_eysV4NwY-KKXrA0Di_BhNlOm1BQt/view?usp=sharing`
- **URL Tujuan Akhir:** `https://drive.google.com/file/d/1XYK_eysV4NwY-KKXrA0Di_BhNlOm1BQt/view`
- **Jenis Platform / Dokumen:** Drive File
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** (Berkas: `kalender.pdf` - 228,968 bytes)

## 2. Rincian Faktual Isi Layanan
*Jadwal dan kalender akademik resmi perkuliahan FRS.*

## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    A["Mulai: Akses Kalender Akademik"] --> B["Pengecekan Persyaratan & Dokumen"]
    B --> C{"Otentikasi & Validasi Data"}
    C -->|Valid| D["Proses Verifikasi Tata Usaha / Petugas"]
    C -->|Belum Lengkap| E["Perbaiki Isian Formulir"]
    E --> B
    D --> F["Persetujuan / Penerbitan Dokumen Resmi"]
    F --> G["Selesai: Dokumen Diterima Mahasiswa/Dosen"]
```
