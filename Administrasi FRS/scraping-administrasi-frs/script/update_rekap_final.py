with open('Rekap_Form_Administrasi_Fakultas.md', 'r', encoding='utf-8') as f:
    text = f.read()

# Update Preamble
old_p = """> **Status Pembaruan Scraping:** 5 formulir yang sebelumnya berstatus HTTP 401 (terproteksi SSO Google Workspace `@uts.ac.id`) telah berhasil diekstraksi 100% secara faktual menggunakan data scraping manual resmi (`Pengisian Scraping Manual Form Administrasi FRS.docx`). Saat ini **seluruh 20 layanan administrasi FRS berstatus [TERVERIFIKASI] DAPAT DIAKSES / TERDOKUMENTASI LENGKAP**."""

new_p = """> **Status Pembaruan Scraping & Struktur Repositori:**
> 1. **Resolusi Google Forms SSO Kampus:** 5 formulir yang sebelumnya terproteksi SSO Google Workspace `@uts.ac.id` (HTTP 401) telah berhasil diekstraksi 100% secara faktual berdasarkan dokumen resmi `Pengisian Scraping Manual Form Administrasi FRS.docx`.
> 2. **Resolusi Google Drive Multi-Folder Yudisium:** Folder Google Drive *Syarat dan Prosedur Yudisium* telah di-scrape ulang hingga ke seluruh 3 subfolder program studi (menemukan dan mengunduh total 18 dokumen resmi: 3 berkas induk fakultas + 15 berkas template resmi prodi).
> 3. Saat ini **seluruh 20 layanan administrasi FRS berstatus [TERVERIFIKASI] DAPAT DIAKSES / TERDOKUMENTASI LENGKAP 100%**."""

assert old_p in text, "old_p not found"
text = text.replace(old_p, new_p)

# Update Closing Notes
old_c = """# CATATAN TEKNIS AKHIR: RESOLUSI LENGKAP DATA GAPS (STATUS 100% TERVERIFIKASI)
Data gaps untuk 5 formulir yang sebelumnya berstatus dibatasi secara internal melalui SSO Google Workspace (HTTP 401) kini **TELAH SEPENUHNYA TERSELESAIKAN DAN TERDOKUMENTASI FAKTUAL 100%** berdasarkan file pengisian scraping manual resmi (`Pengisian Scraping Manual Form Administrasi FRS.docx`):
1. `05_Pengajuan_Surat_Permohonan_Dosen` : Telah diekstraksi seluruh percabangan (*conditional branching*) untuk Mahasiswa (11 jenis surat), Dosen (3 jenis surat), dan Program Studi.
2. `13_Pengajuan_Plagiasi_TURNITIN` : Telah diekstraksi seluruh syarat batas persentase similarity (1-25%, 26-49%, 50-74%, 75-100%) dan 10 kolom isian serta format unggahan file DOC naskah.
3. `16_Formulir_Yudisium` : Telah diekstraksi seluruh 4 tahapan (*multi-step wizard*) pengisian yudisium, data skripsi, nilai TA, dan berkas kelulusan.
4. `18_Formulir_Remidial` : Telah diekstraksi panduan resmi alur remedial, batas 9 SKS, biaya Rp 75.000/SKS ke rekening Bank Mandiri FRS (610007663755), serta butir isian 2 tahapan.
5. `19_Pendataan_Prestasi_Mahasiswa` : Telah diekstraksi 15 butir isian pendataan kejuaraan akademik & non-akademik tingkat kampus hingga internasional.

Dengan demikian, **seluruh 20 layanan administrasi Fakultas Rekayasa Sistem (FRS) Universitas Teknologi Sumbawa kini telah 100% lengkap dan tervalidasi**. Dokumentasi ini siap menjadi fondasi spesifikasi kebutuhan perangkat lunak (*Software Requirements Specification*) untuk pembangunan sistem informasi administrasi akademik fakultas terintegrasi."""

new_c = """# CATATAN TEKNIS AKHIR: RESOLUSI LENGKAP DATA GAPS & STRUKTUR FOLDER (STATUS 100% TERVERIFIKASI)
Seluruh data gaps dan penelusuran struktur subfolder yang sebelumnya terkendala kini **TELAH SEPENUHNYA TERSELESAIKAN DAN TERDOKUMENTASI FAKTUAL 100%**:

1. `05_Pengajuan_Surat_Permohonan_Dosen` : Telah diekstraksi seluruh percabangan (*conditional branching*) untuk Mahasiswa (11 jenis surat), Dosen (3 jenis surat), dan Program Studi.
2. `13_Pengajuan_Plagiasi_TURNITIN` : Telah diekstraksi seluruh syarat batas persentase similarity (1-25%, 26-49%, 50-74%, 75-100%) dan 10 kolom isian serta format unggahan file DOC naskah skripsi Bab 1-4.
3. `15_Syarat_dan_Prosedur_Yudisium` : Telah di-scrape ulang secara mendalam pada Google Drive Berkas Pendaftaran (`1Xoqlamz9Mmpv2MlRMq6qnFTqlGLScwfk`), mengekstraksi dan mengunduh total 18 dokumen resmi:
   - 3 Berkas Induk Fakultas pada root folder (`07. DAFTAR PERSYARATAN YUDISIUM.pdf`, `06. FORM PERSETUJUAN YUDISIUM.pdf`, `05. FORM SERAH TERIMA BERKAS SKRIPSI.pdf`).
   - 3 Subfolder Berkas Tingkat Program Studi berisi 15 dokumen template:
     * `01. SURAT KETERANGAN BEBAS PERPUSTAKAAN PRODI` (5 File PDF ditandatangani Kaprodi Elektro, Industri, Informatika, Mesin, Sistem Energi).
     * `02. BUKTI PENYERAHAN BUKU PRODI` (5 File DOCX sumbangan buku ke program studi).
     * `03. BEBAS LABORATORIUM PRODI` (5 File DOCX ditandatangani Kepala Lab masing-masing 5 prodi).
4. `16_Formulir_Yudisium` : Telah diekstraksi seluruh 4 tahapan (*multi-step wizard*) pengisian yudisium, biodata diri, data skripsi, nilai TA, dan upload berkas kelulusan & ukuran baju toga.
5. `18_Formulir_Remidial` : Telah diekstraksi panduan resmi alur remedial, batas 9 SKS, biaya Rp 75.000/SKS ke rekening Bank Mandiri FRS (`610007663755`), serta butir isian 2 tahapan.
6. `19_Pendataan_Prestasi_Mahasiswa` : Telah diekstraksi 15 butir isian pendataan kejuaraan akademik & non-akademik tingkat kampus hingga internasional.

Dengan demikian, **seluruh 20 layanan administrasi Fakultas Rekayasa Sistem (FRS) Universitas Teknologi Sumbawa kini telah 100% lengkap, tervalidasi, dan memiliki salinan dokumen fisik/skema terstruktur**. Dokumentasi ini siap menjadi fondasi spesifikasi kebutuhan perangkat lunak (*Software Requirements Specification*) untuk pembangunan sistem informasi administrasi akademik fakultas terintegrasi."""

assert old_c in text, "old_c not found"
text = text.replace(old_c, new_c)

with open('Rekap_Form_Administrasi_Fakultas.md', 'w', encoding='utf-8') as f:
    f.write(text)

print("Rekap_Form_Administrasi_Fakultas.md finalized successfully!")
