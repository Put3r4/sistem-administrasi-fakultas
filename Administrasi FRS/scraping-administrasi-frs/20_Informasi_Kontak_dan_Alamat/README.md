# 20_Informasi_Kontak_dan_Alamat - Informasi Kontak dan Alamat

## 1. Identitas & Metadata Resmi
- **Kelompok:** Informasi Kontak
- **Nama Layanan Asli:** Informasi Kontak dan Alamat
- **URL Asli (Bio-Link):** `http://wa.me/+6281353840363`
- **URL Tujuan Akhir:** `https://api.whatsapp.com/send/?phone=%2B6281353840363`
- **Jenis Platform / Dokumen:** Contact Info
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES (WhatsApp: +62 813-5384-0363)**

## 2. Rincian Faktual Isi Layanan
*Kanal resmi Tata Usaha FRS via WhatsApp & lokasi fisik gedung fakultas.*

## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    A["Mulai: Akses Informasi Kontak dan Alamat"] --> B["Pengecekan Persyaratan & Dokumen"]
    B --> C{"Otentikasi & Validasi Data"}
    C -->|Valid| D["Proses Verifikasi Tata Usaha / Petugas"]
    C -->|Belum Lengkap| E["Perbaiki Isian Formulir"]
    E --> B
    D --> F["Persetujuan / Penerbitan Dokumen Resmi"]
    F --> G["Selesai: Dokumen Diterima Mahasiswa/Dosen"]
```
