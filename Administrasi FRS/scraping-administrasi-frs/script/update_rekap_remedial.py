with open('Rekap_Form_Administrasi_Fakultas.md', 'r', encoding='utf-8') as f:
    text = f.read()

# 1. Update Master Table row 17
old_row_17 = '| **17** | Syarat dan Prosedur Remidial | Event/Class | Dokumen Google Docs Template | [TERVERIFIKASI] DAPAT DIAKSES |'
new_row_17 = '| **17** | Syarat dan Prosedur Remidial | Event/Class | Dokumen Word DOCX & PDF Template Resmi | [TERVERIFIKASI] DAPAT DIAKSES (Berkas Asli Terunduh) |'
assert old_row_17 in text, "old_row_17 not found"
text = text.replace(old_row_17, new_row_17)

# 2. Update Section 17
section_17_start = "## 17 Syarat dan Prosedur Remidial: Syarat dan Prosedur Remidial"
pos = text.find(section_17_start)
assert pos != -1, "section_17_start not found"
end_pos = text.find('\n---\n\n## 18 Formulir Remidial', pos)
assert end_pos != -1, "end_pos not found"

new_section_17 = """## 17 Syarat dan Prosedur Remidial: Syarat dan Prosedur Remidial
## 1. Identitas & Metadata Resmi
- **Kelompok:** Event/Class
- **Nama Tombol Asli:** Syarat dan Prosedur Remidial
- **URL Asli (Bio-Link):** `https://docs.google.com/document/d/1PyJEGPSJjz0o2iDULUaytVHzOiNBSVgt/edit?usp=sharing`
- **URL Tautan Sumber pada Header Google Form Remedial:** `https://docs.google.com/document/d/1PyJEGPSJjz0o2iDULUaytVHzOiNBSVgt/edit?usp=sharing&ouid=114615525516034199006&rtpof=true&sd=tru`
- **Jenis Platform / Dokumen:** Microsoft Word (.docx) & Google Docs Template Formulir Cetak
- **Berkas Fisik Terverifikasi & Terunduh:**
  - `Form-Pendaftaran-Remidial.docx` (119.729 bytes - Berkas Microsoft Word resmi)
  - `Form-Pendaftaran-Remidial.pdf` (173.672 bytes - Berkas PDF siap cetak resmi)
  - `dokumen_17_Syarat_dan_Prosedur_Remidial.txt` (1.315 karakter)
- **Status Aksesibilitas:** **[TERVERIFIKASI] DAPAT DIAKSES & TERUNDUH LENGKAP**

---

## 2. Rincian Faktual Isi Formulir Cetak (Berdasarkan Form-Pendaftaran-Remidial.docx)

### A. Identitas Dokumen & Mahasiswa
- **Judul Dokumen:** `FORMULIR PENDAFTARAN REMIDIAL T.A GANJIL 2025/2026`
- **Pernyataan:** `Yang bertanda tangan di bawah ini :`
- **Kolom Isian Mahasiswa:**
  - `N a m a :` ……………………………………
  - `N I M :` ……………………………………
  - `Program Studi :` _________________________________
  - `Semester :` ……………………………………
  - `Jumlah SKS :` Mendaftar untuk mengikuti REMIDIAL sebanyak ……SKS.

### B. 5 Ketentuan Akademik & Lampiran Wajib
1. Daftar hasil studi di SIAKAD yang mencantumkan Mata Kuliah yang pernah diampu.
2. Nilai yang dapat diperbaiki adalah Nilai Mutu **B- sampai E**.
3. Nilai akhir Remedial maksimum adalah **B**.
4. Lampirkan KTM (jika ada).
5. Lampirkan Kwitansi Pembayaran REMIDIAL (*Jadikan 1 File dengan Form ini*).

### C. Format Tabel Program Mata Kuliah Remedial
Tabel 4 kolom yang wajib diisi mahasiswa dan diverifikasi Ketua Program Studi:
| No. | NAMA MATA KULIAH | Nilai Lama | SKS |
|:---:|:---|:---:|:---:|
| 1. | *(Mata Kuliah 1)* | *(B- s.d. E)* | *(SKS)* |
| 2. | *(Mata Kuliah 2)* | *(B- s.d. E)* | *(SKS)* |
| 3. | *(Mata Kuliah 3)* | *(B- s.d. E)* | *(SKS)* |
| 4. | *(Mata Kuliah 4)* | *(B- s.d. E)* | *(SKS)* |
| 5. | *(Mata Kuliah 5)* | *(B- s.d. E)* | *(SKS)* |
| **J U M L A H** | *(Total SKS yang diajukan)* | — | **(Maksimal 9 SKS)** |

### D. Pengesahan & Klausul Peringatan
- **Pihak yang Menandatangani:**
  - Mahasiswa Pemohon (`Sumbawa, …………………… Mahasiswa`)
  - Menyetujui: **Ketua Program Studi** (disertai Nama Lengkap dan NIDN)
- **Klausul Perhatian:**
  > *"Perhatian: Sebelum mendaftar pastikan sudah melakukan pembayaran Remidial dan batas maksimal 9 SKS."*

### E. Biaya & Rekening Pembayaran Resmi
- **Biaya per SKS:** **Rp. 75.000,- / SKS** (sesuai total SKS yang disetujui Kaprodi).
- **Bank Tujuan:** **Bank Mandiri**
- **Nomor Rekening:** **`610007663755`**
- **Atas Nama:** **`Fakultas Rekayasa Sistem`**

---

### F. Keterkaitan dengan Portal Online [18_Formulir_Remidial]
Formulir cetak ini diunduh, disahkan oleh Kaprodi, lalu digabungkan dengan bukti transfer Bank Mandiri menjadi satu berkas PDF/JPEG (maksimal 10 MB) untuk diunggah ke Google Form **[`18_Formulir_Remidial`](#18-formulir-remidial-formulir-remidial)**."""

text = text[:pos] + new_section_17 + text[end_pos:]

# 3. Update Section 18 reference
old_s18_ref = "1. Sebelum mendaftar di G-Form ini, Download Formulir: `https://docs.google.com/document/d/1PyJEGPSJjz0o2iDULUaytVHzOiNBSVgt/edit?usp=sharing&ouid=114615525516034199006&rtpof=true&sd=tru` *(Tersimpan di folder `17_Syarat_dan_Prosedur_Remidial`)* lalu lakukan pengesahan di Prodi."
new_s18_ref = "1. Sebelum mendaftar di G-Form ini, Download Formulir: `https://docs.google.com/document/d/1PyJEGPSJjz0o2iDULUaytVHzOiNBSVgt/edit?usp=sharing&ouid=114615525516034199006&rtpof=true&sd=tru` *(Tersimpan salinan berkas lokal `Form-Pendaftaran-Remidial.docx` dan `Form-Pendaftaran-Remidial.pdf` pada folder 17 dan folder 18)*, lalu lakukan pengesahan di Prodi."

assert old_s18_ref in text, "old_s18_ref not found"
text = text.replace(old_s18_ref, new_s18_ref)

with open('Rekap_Form_Administrasi_Fakultas.md', 'w', encoding='utf-8') as f:
    f.write(text)

print("Rekap_Form_Administrasi_Fakultas.md Section 17 & 18 updated successfully!")
