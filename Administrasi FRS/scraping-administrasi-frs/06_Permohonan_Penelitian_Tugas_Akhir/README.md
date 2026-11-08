# 06_Permohonan_Penelitian_Tugas_Akhir - Permohonan Penelitian Tugas Akhir

## 1. Identitas & Metadata Resmi
- **Kelompok:** Layanan dan Informasi
- **Nama Layanan Asli:** Permohonan Penelitian Tugas Akhir
- **URL Asli (Bio-Link):** `https://forms.gle/G2wdbJ9rLgTpFeMQ9`
- **URL Tujuan Akhir:** `https://docs.google.com/forms/d/e/1FAIpQLScZzDHTX7inZ3eqMCoHSInnz-lLlu2yHt5feANISs24dBo9lQ/viewform`
- **Jenis Platform / Dokumen:** Google Form
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES**

## 2. Rincian Faktual Isi Layanan
- **Judul Resmi:** `Formulir Pengajuan Penelitian Tugas Akhir`

### Tabel Rinci Seluruh Kolom Pertanyaan & Opsi Jawaban
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Tanggal Pengajuan Surat** | Tanggal (Date) | Wajib | - | - |
| 2 | **Nama** | Teks Singkat (Short Answer) | Wajib | - | - |
| 3 | **NIM** | Teks Singkat (Short Answer) | Wajib | - | - |
| 4 | **Nomor HP/Whatsapp** | Teks Singkat (Short Answer) | Wajib | - | - |
| 5 | **Prodi** | Dropdown | Wajib | ['Informatika', 'Teknik Elektro', 'Teknik Mesin', 'Teknik Industri', 'Teknik Sistem Energi'] | - |
| 6 | **Judul Peneltian** | Teks Singkat (Short Answer) | Wajib | - | - |
| 7 | **Jabatan Pimpinan Perusahaan/Tujuan Surat Permohonan** | Teks Singkat (Short Answer) | Wajib | - | * Direktur Utama / President Director / Chief Executive Officer (CEO) |
| 8 | **Periode Penelitian** | Teks Singkat (Short Answer) | Wajib | - | *Contoh : (03 Maret - 30 Mei 2026) |
| 9 | **Alamat Lengkap Tempat Penelitian** | Paragraf (Paragraph) | Wajib | - | - |
| 10 | **Uraikan Data Peneltian Yang dibutuhkan** | Paragraf (Paragraph) | Wajib | - | - |


## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    A["Mulai: Akses Permohonan Penelitian Tugas Akhir"] --> B["Pengecekan Persyaratan & Dokumen"]
    B --> C{"Otentikasi & Validasi Data"}
    C -->|Valid| D["Proses Verifikasi Tata Usaha / Petugas"]
    C -->|Belum Lengkap| E["Perbaiki Isian Formulir"]
    E --> B
    D --> F["Persetujuan / Penerbitan Dokumen Resmi"]
    F --> G["Selesai: Dokumen Diterima Mahasiswa/Dosen"]
```
