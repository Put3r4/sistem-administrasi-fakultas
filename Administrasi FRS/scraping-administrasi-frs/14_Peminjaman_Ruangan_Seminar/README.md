# 14_Peminjaman_Ruangan_Seminar - Peminjaman Ruangan Seminar

## 1. Identitas & Metadata Resmi
- **Kelompok:** Event/Class
- **Nama Layanan Asli:** Peminjaman Ruangan Seminar
- **URL Asli (Bio-Link):** `https://form.jotform.com/Fakultas_frs/pengelolaan-ruangan-frs`
- **URL Tujuan Akhir:** `https://form.jotform.com/Fakultas_frs/pengelolaan-ruangan-frs`
- **Jenis Platform / Dokumen:** Jotform
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES**

## 2. Rincian Faktual Isi Layanan
- **Judul Resmi:** `Pengelolaan Ruangan FRS`
- **Deskripsi / Petunjuk Header:** > Formulir reservasi dan manajemen peminjaman fasilitas ruangan FRS UTS.

### Tabel Rinci Seluruh Kolom Pertanyaan & Opsi Jawaban
| No | Teks Pertanyaan Resmi | Tipe Isian Form | Wajib / Opsional | Seluruh Opsi Jawaban | Keterangan Tambahan |
|:--:|:---|:---|:---:|:---|:---|
| 1 | **Email Coorporate** | Teks | Wajib | - | - |
| 2 | **Nama Lengkap** | Teks | Wajib | - | - |
| 3 | **No Kontak/HP** | Teks | Wajib | - | - |
| 4 | **Program Studi** | Dropdown | Wajib | ['Silahkan Pilih', 'Informatika', 'Teknik Industri', 'Teknik Mesin', 'Teknik Elektro', 'Teknik Sistem Energi'] | - |
| 5 | **Ruangan** | Dropdown | Wajib | ['Silahkan Pilih', 'Ruangan Seminar Dekanat FRS', 'Laboratorium Komputer Dasar', 'Laboratorium Komputer Lanjut'] | - |
| 6 | **Permintaan Lain / Diperuntukan** | Paragraf | Opsional | - | - |


## 3. Diagram Alur Kerja (Business Process Workflow)
```mermaid
flowchart TD
    A["Mulai: Akses Peminjaman Ruangan Seminar"] --> B["Pengecekan Persyaratan & Dokumen"]
    B --> C{"Otentikasi & Validasi Data"}
    C -->|Valid| D["Proses Verifikasi Tata Usaha / Petugas"]
    C -->|Belum Lengkap| E["Perbaiki Isian Formulir"]
    E --> B
    D --> F["Persetujuan / Penerbitan Dokumen Resmi"]
    F --> G["Selesai: Dokumen Diterima Mahasiswa/Dosen"]
```
