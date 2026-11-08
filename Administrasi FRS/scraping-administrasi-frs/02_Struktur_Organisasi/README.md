# 02_Struktur_Organisasi - Struktur Organisasi

## 1. Identitas & Metadata Resmi
- **Kelompok:** Tentang
- **Nama Layanan Asli:** Struktur Organisasi
- **URL Asli (Bio-Link):** `https://drive.google.com/file/d/1FpM1Y5g-RhYP3ZCdRwQhOBQaXCOcgZcz/view?usp=sharing`
- **URL Tujuan Akhir:** `https://drive.google.com/file/d/1FpM1Y5g-RhYP3ZCdRwQhOBQaXCOcgZcz/view`
- **Jenis Platform / Dokumen:** Drive File
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES** (Berkas: `struktur_organisasi.jpeg` - 195,697 bytes)

## 2. Rincian Faktual Isi Layanan
*Bagan struktur pimpinan dan tata pamong FRS UTS.*

## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    A["Mulai: Akses Struktur Organisasi"] --> B["Pengecekan Persyaratan & Dokumen"]
    B --> C{"Otentikasi & Validasi Data"}
    C -->|Valid| D["Proses Verifikasi Tata Usaha / Petugas"]
    C -->|Belum Lengkap| E["Perbaiki Isian Formulir"]
    E --> B
    D --> F["Persetujuan / Penerbitan Dokumen Resmi"]
    F --> G["Selesai: Dokumen Diterima Mahasiswa/Dosen"]
```
