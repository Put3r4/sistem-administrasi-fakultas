# DOKUMENTASI LENGKAP HASIL SCRAPING & REKAYASA KEBUTUHAN ADMINISTRASI FAKULTAS REKAYASA SISTEM (FRS) UNIVERSITAS TEKNOLOGI SUMBAWA

> **Sumber Data:** Bio-Link Resmi [s.id/PusatAdministrasiFakultasFRS](https://s.id/PusatAdministrasiFakultasFRS)  
> **Status Audit:** 20 Layanan / Tombol Terdokumentasi Lengkap (100% Lengkap: 15 Layanan Publik + 5 Layanan SSO Kampus Terverifikasi via Scraping Manual)  
> **Struktur Penyimpanan:** Masing-masing layanan dikonfigurasi ke dalam folder terpisah dengan nama tombol, memuat berkas asli, alur proses bisnis rinci (SOP & Mermaid Diagram), dan ekstraksi struktur formulir.

---

## 📂 DAFTAR DIREKTORI LAYANAN & TOMBOL ADMINISTRASI FRS

Berikut adalah indeks folder yang telah dibuat dan siap dibuka untuk dipelajari:

| No | Nama Folder Direktori | Nama Tombol Asli | Kategori | Jenis Tujuan Akhir | Status Akses |
|:--:|:---|:---|:---|:---|:---|
| **01** | [`01_Visi_Misi`](./01_Visi_Misi/README.md) | Visi Misi | Tentang | PDF (Google Drive) | [TERVERIFIKASI] Dapat Diakses |
| **02** | [`02_Struktur_Organisasi`](./02_Struktur_Organisasi/README.md) | Struktur Organisasi | Tentang | JPEG Flyer (Google Drive) | [TERVERIFIKASI] Dapat Diakses |
| **03** | [`03_Kalender_Akademik`](./03_Kalender_Akademik/README.md) | Kalender Akademik | Layanan dan Informasi | PDF SK Dekan (Google Drive) | [TERVERIFIKASI] Dapat Diakses |
| **04** | [`04_Sistem_Informasi_Akademik`](./04_Sistem_Informasi_Akademik/README.md) | Sistem Informasi Akademik | Layanan dan Informasi | Portal Web SIAKAD | [TERVERIFIKASI] Dapat Diakses |
| **05** | [`05_Pengajuan_Surat_Permohonan_Dosen`](./05_Pengajuan_Surat_Permohonan_Dosen/README.md) | Pengajuan Surat Permohonan (Dosen) | Layanan dan Informasi | Google Form (Internal SSO) | [TERVERIFIKASI] Dapat Diakses (Scraping Manual) |
| **06** | [`06_Permohonan_Penelitian_Tugas_Akhir`](./06_Permohonan_Penelitian_Tugas_Akhir/README.md) | Permohonan Penelitian Tugas Akhir | Layanan dan Informasi | Google Form Terbuka | [TERVERIFIKASI] Dapat Diakses |
| **07** | [`07_Permohonan_Observasi_Tugas_Mata_Kuliah`](./07_Permohonan_Observasi_Tugas_Mata_Kuliah/README.md) | Permohonan Observasi Tugas Mata Kuliah | Layanan dan Informasi | Google Form Terbuka (Branching) | [TERVERIFIKASI] Dapat Diakses |
| **08** | [`08_Permohonan_Magang_MBKM_Mandiri`](./08_Permohonan_Magang_MBKM_Mandiri/README.md) | Permohonan Magang MBKM/Mandiri | Layanan dan Informasi | Google Form Terbuka (Branching) | [TERVERIFIKASI] Dapat Diakses |
| **09** | [`09_Permohonan_Aktif_Kuliah`](./09_Permohonan_Aktif_Kuliah/README.md) | Permohonan Aktif Kuliah | Layanan dan Informasi | Google Form Terbuka | [TERVERIFIKASI] Dapat Diakses |
| **10** | [`10_Permohonan_Cuti_Akademik`](./10_Permohonan_Cuti_Akademik/README.md) | Permohonan Cuti Akademik | Layanan dan Informasi | PDF Formulir Cetak Resmi | [TERVERIFIKASI] Dapat Diakses |
| **11** | [`11_Permohonan_Aktif_Akademik`](./11_Permohonan_Aktif_Akademik/README.md) | Permohonan Aktif Akademik | Layanan dan Informasi | Google Docs Template Cetak | [TERVERIFIKASI] Dapat Diakses |
| **12** | [`12_Permohonan_Pindah_Universitas`](./12_Permohonan_Pindah_Universitas/README.md) | Permohonan Pindah Universitas | Layanan dan Informasi | Google Docs Template Cetak | [TERVERIFIKASI] Dapat Diakses |
| **13** | [`13_Pengajuan_Plagiasi_TURNITIN`](./13_Pengajuan_Plagiasi_TURNITIN/README.md) | Pengajuan Plagiasi (TURNITIN) | Layanan dan Informasi | Google Form (Internal SSO) | [TERVERIFIKASI] Dapat Diakses (Scraping Manual) |
| **14** | [`14_Peminjaman_Ruangan_Seminar`](./14_Peminjaman_Ruangan_Seminar/README.md) | Peminjaman Ruangan Seminar | Event/Class | JotForm Online Booking | [TERVERIFIKASI] Dapat Diakses |
| **15** | [`15_Syarat_dan_Prosedur_Yudisium`](./15_Syarat_dan_Prosedur_Yudisium/README.md) | Syarat dan Prosedur Yudisium | Event/Class | Google Drive Folder (18 Dokumen: 3 File Utama + 3 Subfolder Prodi) | [TERVERIFIKASI] Dapat Diakses |
| **16** | [`16_Formulir_Yudisium`](./16_Formulir_Yudisium/README.md) | Formulir Yudisium | Event/Class | Google Form (Internal SSO) | [TERVERIFIKASI] Dapat Diakses (Scraping Manual) |
| **17** | [`17_Syarat_dan_Prosedur_Remidial`](./17_Syarat_dan_Prosedur_Remidial/README.md) | Syarat dan Prosedur Remidial | Event/Class | Dokumen Word DOCX & PDF Template Resmi | [TERVERIFIKASI] Dapat Diakses (Berkas Asli Terunduh) |
| **18** | [`18_Formulir_Remidial`](./18_Formulir_Remidial/README.md) | Formulir Remidial | Event/Class | Google Form (Internal SSO) | [TERVERIFIKASI] Dapat Diakses (Scraping Manual) |
| **19** | [`19_Pendataan_Prestasi_Mahasiswa`](./19_Pendataan_Prestasi_Mahasiswa/README.md) | Pendataan Prestasi Mahasiswa | Event/Class | Google Form (Internal SSO) | [TERVERIFIKASI] Dapat Diakses (Scraping Manual) |
| **20** | [`20_Informasi_Kontak_dan_Alamat`](./20_Informasi_Kontak_dan_Alamat/README.md) | WhatsApp & Alamat Kami | Informasi Kontak | Direct WA Link & Alamat Fisik | [TERVERIFIKASI] Dapat Diakses |

---

## 📌 PANDUAN PENGGUNAAN HASIL DOKUMENTASI

Setiap folder di atas telah dilengkapi dengan file `README.md` berstruktur standar:
1. **Metadata Informasi:** Menjelaskan nama tombol, kategori, URL asal & akhir, jenis formulir/dokumen, status keterbukaan, dan target pengguna.
2. **Deskripsi Alur Bisnis Lengkap:**
   - Pra-kondisi & Persyaratan Awal.
   - Langkah demi langkah proses (Mahasiswa -> Staf TU -> Kaprodi/DPA -> Dekan/Pimpinan).
   - Titik keputusan (*decision points*), kondisi penolakan/revisi, estimasi SLA waktu pengerjaan, dan biaya.
   - Diagram Alur Bisnis format **Mermaid Flowchart** yang siap dipasang pada editor Mermaid / skripsi sistem informasi Anda.
3. **Deskripsi Isi Formulir Lengkap:**
   - Judul & petunjuk pengisian resmi.
   - Tabel rinci seluruh butir pertanyaan (nomor, teks pertanyaan, tipe isian, wajib/opsional, pilihan jawaban lengkap, placeholder panduan).
   - Daftar dokumen/lampiran yang diminta untuk diunggah (JPG/PDF).
   - Catatan kritis analisis sistem informasi (seperti bug form Google Form, kebutuhan auto-fill profil, single sign-on).
4. **Berkas Terkait:** Salinan berkas asli PDF, JPG, template teks dokumen, serta kode mentah HTML formulir yang relevan sudah disimpan langsung di dalam masing-masing folder terkait.

---

## 🛠️ REKOMENDASI UNTUK PENGEMBANGAN SISTEM INFORMASI TERINTEGRASI

Hasil ekstraksi ini menunjukkan bahwa sistem bio-link saat ini sangat terfragmentasi (terpecah ke Google Forms, JotForm, Google Docs yang harus dicetak manual, dan PDF statis). Kelemahan utamanya adalah:
- **Redundansi Data:** Mahasiswa harus mengetik ulang Nama, NIM, No HP, dan Prodi di setiap form.
- **Ketiadaan Pelacakan Status:** Mahasiswa tidak tahu apakah suratnya sedang diverifikasi, ditolak, atau sudah selesai dicetak.
- **Hambatan Tanda Tangan Fisik:** Pada Cuti dan Pindah Kampus, mahasiswa harus mencari 4–6 paraf basah secara manual ke berbagai gedung.

**Saran Arsitektur Baru:**
Gunakan arsitektur **Single Sign-On (SSO)** Google Workspace `@uts.ac.id`, basis data relasional terintegrasi (PostgreSQL / MySQL), antarmuka web responsif (Next.js / React / Vue), generator dokumen PDF otomatis ber-QR Code (Tanda Tangan Elektronik Dekan), dan WhatsApp Gateway Notifikasi Otomatis.
