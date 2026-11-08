# Panduan & Hasil Ekstraksi Formulir: Formulir Yudisium

- **URL Formulir Asli:** `https://forms.gle/cADbBU7ZqbgbdZVs8`
- **URL Tujuan Google Form:** `https://docs.google.com/forms/d/e/1FAIpQLSduIms4s7K55E4D7uK9IGd6W_HTYOFA8q87XEwxdLtuYguO7g/viewform`
- **Status Akses:** Terproteksi SSO Akun Google Workspace Kampus (`@uts.ac.id`).
- **Metode Scraping:** Scraping manual berbasis pengisian login akun SSO resmi yang tercatat pada `Pengisian Scraping Manual Form Administrasi FRS.docx`.

## Rangkuman Struktur Formulir (4 Tahapan / Steps)
1. **Halaman 1/4 (Email):** Verifikasi email aktif kampus.
2. **Halaman 2/4 (Biodata Diri):** Nama, NIM, Program Studi (Informatika, Teknik Elektro, Teknik Mesin, Teknik Industri, Teknik Sistem Energi).
3. **Halaman 3/4 (Data Skripsi & Akademik):**
   - Judul Skripsi (Bahasa Indonesia)
   - Judul Skripsi (Bahasa Inggris US)
   - Pembimbing, Penguji 1, Penguji 2
   - Nilai Tugas Akhir (A, A-, B+, B, B-, C+, C, D, E)
   - Unggah Dokumen Skripsi Lengkap (PDF max 10 MB)
4. **Halaman 4/4 (Kelengkapan Berkas & Wisuda):**
   - Berita Acara & Bukti Bayar Yudisium (PDF max 10 MB)
   - Ijazah Terakhir, KTP, dan Kartu Keluarga (PDF max 10 MB)
   - Pas Foto Formal Latar Merah (max 10 MB)
   - No. Handphone
   - Ukuran Baju Toga (S, L, M, XL, XXL, XXXL, XXXXL)
   - Pesan & Kesan

*Catatan Keterkaitan Dokumen:* Rincian 11 butir fisik persyaratan yudisium juga terdokumentasi pada folder `15_Syarat_dan_Prosedur_Yudisium`.

Dokumentasi lengkap dan diagram alur tersedia di [README.md](./README.md) dan representasi skema data JSON pada [form_structured.json](./form_structured.json).
