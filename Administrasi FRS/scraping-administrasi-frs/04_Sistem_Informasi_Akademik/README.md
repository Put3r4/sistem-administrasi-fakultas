# 04_Sistem_Informasi_Akademik - Sistem Informasi Akademik

## 1. Identitas & Metadata Resmi
- **Kelompok:** Layanan dan Informasi
- **Nama Layanan Asli:** Sistem Informasi Akademik
- **URL Asli (Bio-Link):** `https://bit.ly/SIAFRSUTS`
- **URL Tujuan Akhir:** `https://siakad.uts.ac.id/`
- **Jenis Platform / Dokumen:** Web Portal
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES (Portal SIAKAD UTS)**

## 2. Rincian Faktual Isi Layanan
*Portal SIAKAD UTS untuk pengisian KRS, nilai, dan rekam akademik.*

## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    A["Mulai: Akses Sistem Informasi Akademik"] --> B["Pengecekan Persyaratan & Dokumen"]
    B --> C{"Otentikasi & Validasi Data"}
    C -->|Valid| D["Proses Verifikasi Tata Usaha / Petugas"]
    C -->|Belum Lengkap| E["Perbaiki Isian Formulir"]
    E --> B
    D --> F["Persetujuan / Penerbitan Dokumen Resmi"]
    F --> G["Selesai: Dokumen Diterima Mahasiswa/Dosen"]
```
