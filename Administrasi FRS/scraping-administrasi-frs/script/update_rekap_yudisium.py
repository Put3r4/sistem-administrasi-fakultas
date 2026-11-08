with open('Rekap_Form_Administrasi_Fakultas.md', 'r', encoding='utf-8') as f:
    text = f.read()

# 1. Update Master Table row 15
old_row_15 = '| **15** | Syarat dan Prosedur Yudisium | Event/Class | Folder Google Drive (3 Dokumen PDF) | [TERVERIFIKASI] DAPAT DIAKSES |'
new_row_15 = '| **15** | Syarat dan Prosedur Yudisium | Event/Class | Folder Google Drive (18 Dokumen: 3 Berkas Fakultas + 3 Subfolder Prodi) | [TERVERIFIKASI] DAPAT DIAKSES |'
assert old_row_15 in text, "old_row_15 not found"
text = text.replace(old_row_15, new_row_15)

# 2. Update Section 15
section_15_start = "## 15 Syarat dan Prosedur Yudisium: Syarat dan Prosedur Yudisium"
pos = text.find(section_15_start)
assert pos != -1, "section_15_start not found"
end_pos = text.find('\n---\n\n## 16 Formulir Yudisium', pos)
assert end_pos != -1, "end_pos not found"

new_section_15 = """## 15 Syarat dan Prosedur Yudisium: Syarat dan Prosedur Yudisium
## 1. Identitas & Metadata Resmi
- **Kelompok:** Event/Class
- **Nama Tombol Asli:** Syarat dan Prosedur Yudisium
- **URL Asli (Bio-Link):** `https://bit.ly/49OcjIK`
- **URL Tujuan Akhir:** `https://drive.google.com/drive/folders/1Xoqlamz9Mmpv2MlRMq6qnFTqlGLScwfk`
- **Jenis Platform / Dokumen:** Folder Google Drive Resmi (*"Berkas Pendaftaran"*)
- **Total Berkas Terverifikasi:** **18 Dokumen Resmi** (3 Berkas Induk Tingkat Fakultas + 3 Subfolder Berisi 15 Template Spesifik 5 Program Studi)
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES & TERDOKUMENTASI LENGKAP**

---

## 2. Rincian Faktual Isi Folder Google Drive

Folder Google Drive ini memuat seluruh instrumen persyaratan kelulusan dan serah terima yudisium program sarjana di lingkungan Fakultas Rekayasa Sistem (FRS) UTS. Struktur repositori terdiri dari **3 dokumen induk fakultas pada root folder** dan **3 subfolder berisi dokumen spesifik untuk 5 program studi** (Informatika, Teknik Elektro, Teknik Industri, Teknik Mesin, Teknik Sistem Energi).

```text
Berkas Pendaftaran (Google Drive)/
├── 07. DAFTAR PERSYARATAN YUDISIUM.pdf
├── 06. FORM PERSETUJUAN YUDISIUM.pdf
├── 05. FORM SERAH TERIMA BERKAS SKRIPSI.pdf
├── 01. SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI/ (5 File PDF)
├── 02. BUKTI PENYERAHAN BUKU PRODI/ (5 File DOCX)
└── 03. BEBAS LABORATORIUM PRODI/ (5 File DOCX)
```

---

### A. Dokumen Induk Tingkat Fakultas (Root Folder)

#### 1. `07. DAFTAR PERSYARATAN YUDISIUM.pdf`
- **Judul Dokumen:** DAFTAR PERSYARATAN YUDISIUM *(Semua Berkas Dikirimkan Ke Link Yang Telah Dibagikan)*
- **Kolom Identitas:** Nama, NIM, Prodi, No. Hp
- **11 Butir Checklist Persyaratan Berkas yang Diperiksa Admin FRS:**
  1. Bukti Struk Pembayaran Yudisium yang telah ditukarkan dengan kwitansi di Fakultas (Biaya Yudisium **Rp. 500.000 / Orang**) (Format: Jpg).
  2. Bukti Penyerahan Skripsi (Format: Pdf - merujuk ke Dokumen `05`).
  3. Bukti Publikasi Yang Telah Disubmit berupa LoA (*Letter of Acceptance*) (Format: Pdf).
  4. Surat Keterangan Lunas SPP Dari Bagian Keuangan UTS (Loket Pelayanan Warek II) Dan Surat Keterangan Bebas Administrasi Dari UPT. Beasiswa (Khusus Mahasiswa Berbeasiswa) (Format: Jpg).
  5. Surat Keterangan Bebas Pinjam Buku Perpustakaan Universitas UTS (Format: Jpg).
  6. Surat Keterangan Bebas Pinjam Buku Program Studi (Format: Jpg - merujuk ke Subfolder `01`).
  7. Surat Keterangan Bebas Pinjam Laboratorium (Format: Jpg - merujuk ke Subfolder `03`).
  8. Bukti Penyerahan Buku Sesuai Dengan Program Studi Masing – Masing Ke Program Studi Dan Perpustakaan Universitas (Minimal 1 Buku) (Format: Pdf - merujuk ke Subfolder `02`).
  9. Bukti Penginputan Tugas Akhir/Skripsi Di SIAKAD (Format: Jpg).
  10. Sertifikat Toefl, Public Speaking, Kompetensi Program Studi.
  11. Surat Persetujuan Yudisium (merujuk ke Dokumen `06`).
- **Pengesahan Berkas:** Diverifikasi oleh **Admin FRS** (dilengkapi NIP).

#### 2. `06. FORM PERSETUJUAN YUDISIUM.pdf`
- **Judul Dokumen:** SURAT PERSETUJUAN YUDISIUM
- **Identitas Mahasiswa:** NAMA, NIM, PROGRAM STUDI
- **5 Butir Standar Kelayakan Akademik yang Diperiksa & Dicentang (√):**
  1. Tidak ada nilai mutu **D - E**.
  2. IPK $\ge$ **2,00** (mencantumkan nilai IPK riil).
  3. Total beban sks perolehan $\ge$ **144 SKS** (mencantumkan total SKS riil).
  4. Pemenuhan Kurikulum Program Studi:
     - 4.1 Telah memenuhi matakuliah wajib Universitas.
     - 4.2 Telah memenuhi matakuliah wajib Fakultas.
     - 4.3 Telah memenuhi matakuliah wajib Program Studi.
     - 4.4 Telah memenuhi matakuliah wajib Peminatan.
     - 4.5 Telah memenuhi matakuliah pilihan/*shopping around*.
     - 4.6 Telah menyelesaikan semua PKL/PPL/Magang dll.
  5. Segala kewajiban keuangan akademik telah lunas.
- **Pihak yang Menyetujui / Menandatangani:**
  - Ketua Program Studi (Kaprodi)
  - Dosen Pembimbing Akademik (PA)

#### 3. `05. FORM SERAH TERIMA BERKAS SKRIPSI.pdf`
- **Judul Dokumen:** FORM SERAH TERIMA BERKAS SKRIPSI FAKULTAS REKAYASA SISTEM UTS
- **Identitas Mahasiswa:** Nama, NIM, Program Studi
- **Tabel Unit Penerima Berkas (Kolom: No, Unit Penerima Berkas, Penerima Berkas, Tanggal Penerimaan, Tanda Tangan dan Stempel Unit Penerima):**
  1. Perpustakaan UTS
  2. Program Studi
  3. Dosen Pembimbing 1
  4. Dosen Pembimbing 2

---

### B. Dokumen Tingkat Program Studi (3 Subfolder)

#### 1. Subfolder `01. SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI` (Drive ID: `1DO7ZOmyzNCHB3781-MeV979dgNFzQPpJ`)
Memuat template resmi Surat Keterangan Bebas Pinjaman Buku dan Inventaris Program Studi (PDF) yang ditandatangani oleh Ketua Program Studi masing-masing:
1. **Teknik Informatika:** `SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI TEKNIK INFORMATIKA.pdf` — Ditandatangani Kaprodi **Rodianto, S.Kom., M.Kom** (NIDN: 0808078101).
2. **Teknik Elektro:** `SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI TEKNIK ELEKTRO.pdf` — Ditandatangani Kaprodi **Indra Darmawan, S.T., M.Eng** (NIDN: 0809018802).
3. **Teknik Industri:** `SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI TEKNIK INDUSTRI.pdf` — Ditandatangani Kaprodi **Silvia Firda Utami, S.T., M.Sc** (NIDN: 0825049202).
4. **Teknik Mesin:** `SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI TEKNIK MESIN.pdf` — Ditandatangani Kaprodi **Fadhli Dzil Ikram, M.T., S.ST** (NIDN: 0811088902).
5. **Teknik Sistem Energi:** `SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI TEKNIK SISTEM ENERGI.pdf` — Ditandatangani Kaprodi **Halid Nuryadi, SST., M.Si** (NIDN: 0820058903).

#### 2. Subfolder `02. BUKTI PENYERAHAN BUKU PRODI` (Drive ID: `1GRjfwJb7vckV1Dc1oDryooZVUzepB16i`)
Memuat template resmi Surat Tanda Terima Penyerahan Buku ke Program Studi (DOCX) untuk mencatat sumbangan minimal 1 buku bidang keilmuan prodi ke perpustakaan prodi:
1. `SURAT TANDA TERIMA BUKU INFORMATIKA.docx` (Prodi Informatika)
2. `SURAT TANDA TERIMA BUKU T ELEKTRO.docx` (Prodi Teknik Elektro)
3. `SURAT TANDA TERIMA BUKU T INDUSTRI.docx` (Prodi Teknik Industri)
4. `SURAT TANDA TERIMA BUKU T MESIN.docx` (Prodi Teknik Mesin)
5. `SURAT TANDA TERIMA BUKU T SISTEM ENERGI.docx` (Prodi Teknik Sistem Energi)
- **Format Isian Dokumen:** Nama Mahasiswa, NIM, Program Studi, Fakultas Rekayasa Sistem, Judul Buku 1 & 2, Tanggal Penyerahan, dan Tanda Tangan Penerima di Program Studi.

#### 3. Subfolder `03. BEBAS LABORATORIUM PRODI` (Drive ID: `1cPvHg7BipykfSkfHXZY2xQl2jgZbNzB6`)
Memuat template resmi Surat Keterangan Bebas Pinjaman Alat Laboratorium (DOCX) yang menerangkan mahasiswa telah menyelesaikan seluruh kewajiban praktikum dan penelitian, ditandatangani oleh Kepala Laboratorium masing-masing:
1. **Informatika:** `SURAT KETERANGAN BEBAS LABORATORIUM T INFORMATIKA.docx` — Kepala Lab: **Yuliadi, M.Kom** (NIDN: 0805018301).
2. **Teknik Elektro:** `SURAT KETERANGAN BEBAS LABORATORIUM T ELEKTRO.docx` — Kepala Lab: **Paris Ali Topan, M.Eng** (NIDN: 0803089002).
3. **Teknik Industri:** `SURAT KETERANGAN BEBAS LABORATORIUM T INDUSTRI.docx` — Kepala Lab: **Ulfaturrahmi, S.T., M.T** (NIDN: 0801019501).
4. **Teknik Mesin:** `SURAT KETERANGAN BEBAS LABORATORIUM T MESIN.docx` — Kepala Lab: **Amri Hidayat, M.T.** (NIDN: 0810079001).
5. **Teknik Sistem Energi:** `SURAT KETERANGAN BEBAS LABORATORIUM T SISTEM ENERGI.docx` — Kepala Lab: **Halid Nuryadi, SST., M.Si** (NIDN: 0820058903).

---

### C. Keterkaitan Alur Sistem
Seluruh dokumen fisik yang telah dilengkapi dan disahkan oleh unit-unit di atas dipindai (*scan*) dan digabungkan menjadi file PDF/JPG, kemudian diunggah mahasiswa pada formulir daring resmi di **[`16_Formulir_Yudisium`](#16-formulir-yudisium-formulir-yudisium)**."""

text = text[:pos] + new_section_15 + text[end_pos:]

with open('Rekap_Form_Administrasi_Fakultas.md', 'w', encoding='utf-8') as f:
    f.write(text)

print("Rekap_Form_Administrasi_Fakultas.md Section 15 updated successfully!")
