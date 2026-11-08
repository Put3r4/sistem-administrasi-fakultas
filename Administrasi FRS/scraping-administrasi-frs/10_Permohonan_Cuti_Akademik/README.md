# 10_Permohonan_Cuti_Akademik - Permohonan Cuti Akademik

## 1. Identitas & Metadata Resmi
- **Kelompok:** Layanan dan Informasi
- **Nama Layanan Asli:** Permohonan Cuti Akademik
- **URL Asli (Bio-Link):** `https://drive.google.com/file/d/1zvFI1MRwopSVcA_sKde37yrDJI454FcB/view?usp=sharing`
- **URL Tujuan Akhir:** `https://drive.google.com/file/d/1zvFI1MRwopSVcA_sKde37yrDJI454FcB/view`
- **Jenis Platform / Dokumen:** Drive File
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** (Berkas: `cuti.pdf` - 53,341 bytes)

## 2. Rincian Faktual Isi Layanan
*Blangko cetak formulir permohonan cuti studi sementara.*

## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    A["Mulai: Akses Permohonan Cuti Akademik"] --> B["Pengecekan Persyaratan & Dokumen"]
    B --> C{"Otentikasi & Validasi Data"}
    C -->|Valid| D["Proses Verifikasi Tata Usaha / Petugas"]
    C -->|Belum Lengkap| E["Perbaiki Isian Formulir"]
    E --> B
    D --> F["Persetujuan / Penerbitan Dokumen Resmi"]
    F --> G["Selesai: Dokumen Diterima Mahasiswa/Dosen"]
```
