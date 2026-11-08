with open('Rekap_Form_Administrasi_Fakultas.md', 'r', encoding='utf-8') as f:
    text = f.read()

old_closing = """# CATATAN TEKNIS AKHIR DATA GAPS
Untuk 5 formulir yang berstatus **TIDAK DAPAT DIAKSES** akibat pembatasan internal Google Workspace (HTTP 401):
1. `Pengajuan Surat Permohonan (Dosen)` (`https://docs.google.com/forms/d/e/1FAIpQLSeEM0h5VDJLM-bgxWiO4jl9IzSRS7QauHlmSCTQNfB1GPURzw/viewform`)
2. `Pengajuan Plagiasi (TURNITIN)` (`https://docs.google.com/forms/d/e/1FAIpQLSe1zTQ7aVNmPXx_6Gcy8zRaCBakVsjw3d4L9YVTA5jKUx7YtQ/viewform`)
3. `Formulir Yudisium` (`https://docs.google.com/forms/d/e/1FAIpQLSduIms4s7K55E4D7uK9IGd6W_HTYOFA8q87XEwxdLtuYguO7g/viewform`)
4. `Formulir Remidial` (`https://docs.google.com/forms/d/e/1FAIpQLSeiNdRoywVOIIYHISr4-l8lDEZtsNIm2RZJvAeaofg1pPkLwg/viewform`)
5. `Pendataan Prestasi Mahasiswa` (`https://docs.google.com/forms/d/e/1FAIpQLSdQOty1c6uHlEjBw_ZXxbIEhvR_GcJne5V6ozJCYdZNFI4oIA/viewform?usp=send_form`)

Sesuai instruksi ketat, **isi pertanyaan dan opsi jawabannya TIDAK DIASUMSIKAN / TIDAK DITEBAK**. Jika Anda telah memiliki akses login akun Google resmi `@uts.ac.id`, Anda dapat membuka link tersebut pada web browser yang sedang login, mencatat kolom pertanyaannya, dan menambahkannya secara langsung ke dalam dokumentasi ini."""

new_closing = """# CATATAN TEKNIS AKHIR: RESOLUSI LENGKAP DATA GAPS (STATUS 100% TERVERIFIKASI)
Data gaps untuk 5 formulir yang sebelumnya berstatus dibatasi secara internal melalui SSO Google Workspace (HTTP 401) kini **TELAH SEPENUHNYA TERSELESAIKAN DAN TERDOKUMENTASI FAKTUAL 100%** berdasarkan file pengisian scraping manual resmi (`Pengisian Scraping Manual Form Administrasi FRS.docx`):
1. `05_Pengajuan_Surat_Permohonan_Dosen` : Telah diekstraksi seluruh percabangan (*conditional branching*) untuk Mahasiswa (11 jenis surat), Dosen (3 jenis surat), dan Program Studi.
2. `13_Pengajuan_Plagiasi_TURNITIN` : Telah diekstraksi seluruh syarat batas persentase similarity (1-25%, 26-49%, 50-74%, 75-100%) dan 10 kolom isian serta format unggahan file DOC naskah.
3. `16_Formulir_Yudisium` : Telah diekstraksi seluruh 4 tahapan (*multi-step wizard*) pengisian yudisium, data skripsi, nilai TA, dan berkas kelulusan.
4. `18_Formulir_Remidial` : Telah diekstraksi panduan resmi alur remedial, batas 9 SKS, biaya Rp 75.000/SKS ke rekening Bank Mandiri FRS (610007663755), serta butir isian 2 tahapan.
5. `19_Pendataan_Prestasi_Mahasiswa` : Telah diekstraksi 15 butir isian pendataan kejuaraan akademik & non-akademik tingkat kampus hingga internasional.

Dengan demikian, **seluruh 20 layanan administrasi Fakultas Rekayasa Sistem (FRS) Universitas Teknologi Sumbawa kini telah 100% lengkap dan tervalidasi**. Dokumentasi ini siap menjadi fondasi spesifikasi kebutuhan perangkat lunak (*Software Requirements Specification*) untuk pembangunan sistem informasi administrasi akademik fakultas terintegrasi."""

assert old_closing in text, "old_closing not found"
text = text.replace(old_closing, new_closing)

with open('Rekap_Form_Administrasi_Fakultas.md', 'w', encoding='utf-8') as f:
    f.write(text)

print("Updated concluding section in Rekap_Form_Administrasi_Fakultas.md!")
