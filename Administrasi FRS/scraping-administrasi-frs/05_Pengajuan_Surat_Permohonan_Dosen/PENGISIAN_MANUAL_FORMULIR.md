# Panduan & Hasil Ekstraksi Formulir: Pengajuan Surat Permohonan (Dosen)

- **URL Formulir Asli:** `https://forms.gle/oCUgGC23cJbiG7bL7`
- **URL Tujuan Google Form:** `https://docs.google.com/forms/d/e/1FAIpQLSeEM0h5VDJLM-bgxWiO4jl9IzSRS7QauHlmSCTQNfB1GPURzw/viewform`
- **Status Akses:** Terproteksi SSO Akun Google Workspace Kampus (`@uts.ac.id`).
- **Metode Scraping:** Scraping manual berbasis pengisian login akun SSO resmi yang tercatat pada `Pengisian Scraping Manual Form Administrasi FRS.docx`.

## Rangkuman Struktur Formulir
Formulir ini menggunakan arsitektur *conditional branching* (percabangan berbasis jawaban):
1. **Pilihan Peran Utama:**
   - Mahasiswa
   - Dosen
   - Program Studi
2. **Kategori Surat:**
   - **Mahasiswa & Prodi (11 Jenis Surat):** Surat Keterangan Aktif Kuliah, Surat Pengantar Magang/PKL, Surat Permohonan Penelitian, Surat Permohonan Data Penelitian, Surat Izin Kunjungan Industri/Lapangan, Surat Peminjaman Gedung, Surat Permohonan Semester Pendek, Surat Rekomendasi Program Studi, Surat Peminjaman Inventaris & Fasilitas Fakultas, SK BEM/DPM/Himpunan, Surat Tugas.
   - **Dosen (3 Jenis Surat):** Surat Tugas, Surat Pengantar Izin Penelitian, Surat Pengantar Izin Pengabdian.

Dokumentasi lengkap butir pertanyaan dan diagram alur tersedia di [README.md](./README.md) dan representasi skema data JSON pada [form_structured.json](./form_structured.json).
