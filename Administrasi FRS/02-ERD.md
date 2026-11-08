# 02. ERD: Sistem Administrasi Fakultas Rekayasa Sistem UTS

Versi 0.1 (Demo) · 8 November 2026 · Laravel 13 (basis data relasional)

ERD ini dibagi empat kelompok agar terbaca dan dapat dikerjakan per modul:

| Kelompok | Isi | Dipakai modul |
|:--|:--|:--|
| ERD-1 Akun dan organisasi | Pengguna, peran, profil, jabatan dosen, relasi akademik, berkas profil | M2 |
| ERD-2 Konfigurasi dan periode | Periode akademik, jenis layanan, jadwal layanan, penomoran, konten | M2, M3, M4 |
| ERD-3 Mesin pengajuan dan dokumen | Pengajuan, persyaratan, berkas, riwayat, persetujuan jabatan, dokumen terbit, pembayaran | M3 |
| ERD-4 Layanan khusus | Turnitin, remedial, yudisium, prestasi, ruangan, inventaris, peminjaman | M5, M6, M7 |

Konvensi: nama tabel Indonesia dengan snake_case (sama dengan bagian 11 Dokumen Perancangan). Kolom `id` adalah bigint kecuali dinyatakan lain. Semua kolom waktu memakai WITA (`Asia/Makassar`). PK adalah kunci utama, FK kunci asing, UK unik.

Untuk menjaga keterbacaan, tiap diagram hanya memuat kolom penting. Kolom pencatat (`created_at`, `updated_at`, `deleted_at`) ada di semua tabel kecuali tabel riwayat yang tidak boleh diubah.

---

## ERD-1. Akun dan Organisasi

```mermaid
erDiagram
  USERS {
    bigint id PK
    string nama
    string email UK
    string password
    string status_akun "menunggu, aktif, ditolak, nonaktif"
    text alasan_penolakan
    date berlaku_hingga
    bigint diverifikasi_oleh FK
    datetime diverifikasi_pada
  }
  PERAN {
    bigint id PK
    string kode UK "super_admin, admin_fakultas, mahasiswa, dosen, dekan, wakil_dekan"
    string nama
  }
  PERAN_USER {
    bigint user_id FK
    bigint peran_id FK
  }
  PRODI {
    bigint id PK
    string kode UK
    string nama
  }
  PROFIL_MAHASISWA {
    bigint user_id PK
    string nim UK
    bigint prodi_id FK
    string angkatan
    string tempat_lahir
    date tanggal_lahir
    text alamat
    string no_wa
  }
  PROFIL_DOSEN {
    bigint user_id PK
    string nidn UK
    bigint prodi_id FK
    string gelar
    string no_wa
  }
  PROFIL_PEJABAT {
    bigint user_id PK
    string nip_nidn
    string jabatan_struktural
    string no_wa
  }
  JABATAN_DOSEN {
    bigint id PK
    bigint dosen_id FK
    string jenis "kaprodi, sekprodi, kepala_lab"
    bigint prodi_id FK
    string nama_lab
    date mulai
    date berakhir
  }
  RELASI_AKADEMIK {
    bigint id PK
    bigint mahasiswa_id FK
    bigint dosen_id FK
    string jenis "pa, pembimbing_1, pembimbing_2"
    date mulai
    date berakhir
  }
  BERKAS_PROFIL {
    bigint id PK
    bigint user_id FK
    string jenis "ktm, krs"
    bigint periode_id FK
    bigint berkas_id FK
  }
  AUDIT_LOG {
    bigint id PK
    bigint user_id FK
    string aksi
    string objek_tipe
    string objek_id
    json data
    string ip_hash
    datetime created_at
  }
  USERS ||--o{ PERAN_USER : "memiliki"
  PERAN ||--o{ PERAN_USER : "diberikan"
  USERS ||--o| PROFIL_MAHASISWA : "profil"
  USERS ||--o| PROFIL_DOSEN : "profil"
  USERS ||--o| PROFIL_PEJABAT : "profil"
  PRODI ||--o{ PROFIL_MAHASISWA : "menaungi"
  PRODI ||--o{ PROFIL_DOSEN : "homebase"
  USERS ||--o{ JABATAN_DOSEN : "menjabat"
  PRODI ||--o{ JABATAN_DOSEN : "lingkup"
  USERS ||--o{ RELASI_AKADEMIK : "sebagai mahasiswa"
  USERS ||--o{ RELASI_AKADEMIK : "sebagai dosen"
  USERS ||--o{ BERKAS_PROFIL : "mengunggah"
  USERS ||--o{ AUDIT_LOG : "melakukan"
```

Catatan desain:

- Satu pengguna dapat memiliki beberapa peran dasar lewat `peran_user` (misalnya Wakil Dekan sekaligus Dosen).
- Jabatan dan relasi akademik memiliki `mulai` dan `berakhir`. Jabatan aktif adalah yang `berakhir` kosong atau belum lewat.
- `berkas_profil` menyimpan KTM (satu kali, saat registrasi) dan bukti KRS per periode. Berkas fisiknya ada di tabel `berkas` (ERD-3).
- `status_akun`: akun `menunggu` hanya melihat halaman status. `berlaku_hingga` dipakai untuk masa berlaku akun per periode.

---

## ERD-2. Konfigurasi dan Periode

```mermaid
erDiagram
  PERIODE_AKADEMIK {
    bigint id PK
    string tahun_akademik "2026/2027"
    string semester "ganjil, genap"
    date mulai
    date selesai
    boolean aktif
  }
  JENIS_LAYANAN {
    bigint id PK
    string kode UK
    string nama
    string kelompok "tentang, layanan, event, kontak"
    string mode_ttd "atas_nama, pejabat_langsung"
    string penandatangan_jabatan "dekan, kaprodi, kepala_lab, dosen_pa"
    boolean butuh_periode
    string format_nomor
    string template_view
    boolean aktif
  }
  JADWAL_LAYANAN {
    bigint id PK
    bigint jenis_layanan_id FK
    bigint periode_id FK
    datetime buka_pada
    datetime tutup_pada
  }
  AGENDA_KALENDER {
    bigint id PK
    bigint periode_id FK
    string judul
    string kategori
    date mulai
    date selesai
  }
  PENOMORAN {
    bigint id PK
    bigint jenis_layanan_id FK
    int tahun
    int urut_terakhir
  }
  KONTEN_STATIS {
    bigint id PK
    string kunci UK "visi_misi, struktur, kontak"
    string judul
    longtext isi
    int urutan
    bigint diubah_oleh FK
  }
  PERIODE_AKADEMIK ||--o{ JADWAL_LAYANAN : "mengatur"
  JENIS_LAYANAN ||--o{ JADWAL_LAYANAN : "dijadwalkan"
  PERIODE_AKADEMIK ||--o{ AGENDA_KALENDER : "memuat"
  JENIS_LAYANAN ||--o{ PENOMORAN : "bernomor"
```

Catatan desain:

- Hanya satu `periode_akademik` boleh `aktif` pada satu waktu (dijaga di aplikasi dan dengan indeks unik parsial atau transaksi).
- Layanan dengan `butuh_periode` bernilai salah dianggap selalu terbuka. Layanan dengan jadwal ditutup di luar rentang `buka_pada` sampai `tutup_pada`.
- `PENOMORAN` memiliki unik gabungan (`jenis_layanan_id`, `tahun`). Nomor berikutnya diambil dengan transaksi dan penguncian baris agar tidak ada nomor ganda saat dua Admin menerbitkan bersamaan.
- `format_nomor` kosong sampai Anda mengisinya. Penerbitan memakai pola bawaan sementara.

---

## ERD-3. Mesin Pengajuan dan Dokumen

```mermaid
erDiagram
  USERS {
    bigint id PK
  }
  JENIS_LAYANAN {
    bigint id PK
  }
  PERIODE_AKADEMIK {
    bigint id PK
  }
  PENGAJUAN {
    uuid id PK
    string nomor_tiket UK
    bigint jenis_layanan_id FK
    bigint pemohon_id FK
    bigint periode_id FK
    string status "draf, diajukan, dalam_verifikasi, perlu_revisi, disetujui, diterbitkan, selesai, ditolak, dibatalkan"
    json data "isian khusus per layanan"
    json snapshot_pemohon "nama, nim, prodi, semester saat diajukan"
    datetime diajukan_pada
    datetime selesai_pada
    date kedaluwarsa_pada "3 tahun"
  }
  PENGAJUAN_ANGGOTA {
    bigint id PK
    uuid pengajuan_id FK
    bigint mahasiswa_id FK "boleh kosong"
    string nama
    string nim
    string peran "ketua, anggota"
  }
  PENGAJUAN_PERSYARATAN {
    bigint id PK
    uuid pengajuan_id FK
    string kode
    string nama
    boolean wajib
    string status "menunggu, sesuai, ditolak"
    text alasan_terbaru
    bigint diperiksa_oleh FK
    datetime diperiksa_pada
  }
  BERKAS {
    bigint id PK
    uuid pengajuan_id FK "boleh kosong untuk berkas profil"
    bigint persyaratan_id FK "boleh kosong"
    string jenis "ktm, krs, ktp, kk, ijazah, kwitansi, bukti_transfer, naskah, laporan_turnitin, lainnya"
    int versi
    boolean aktif
    string path_privat
    string nama_asli
    string mime
    bigint ukuran
    string hash_sha256
    boolean sensitif
    bigint diunggah_oleh FK
  }
  RIWAYAT_STATUS {
    bigint id PK
    uuid pengajuan_id FK
    string dari
    string ke
    bigint oleh FK
    string jabatan_konteks "jabatan yang dipakai saat bertindak"
    text alasan
    datetime created_at
  }
  PERSETUJUAN_JABATAN {
    bigint id PK
    uuid pengajuan_id FK
    string jabatan "kaprodi, dosen_pa, pembimbing_1, pembimbing_2, kepala_lab, dekan, wakil_dekan"
    bigint pejabat_id FK
    string status "menunggu, disetujui, ditolak"
    text alasan
    datetime diputuskan_pada
  }
  DOKUMEN_TERBIT {
    bigint id PK
    uuid pengajuan_id FK
    bigint jenis_layanan_id FK
    string jenis_dokumen
    string nomor UK
    string path_pdf
    string hash_sha256
    string token_verifikasi UK
    bigint penandatangan_id FK
    string penandatangan_jabatan
    boolean atas_nama
    bigint diterbitkan_oleh FK
    datetime diterbitkan_pada
    string status "sah, dibatalkan"
    text alasan_batal
    bigint dibatalkan_oleh FK
    date kedaluwarsa_pada
  }
  VERIFIKASI_LOG {
    bigint id PK
    bigint dokumen_id FK
    datetime waktu
    string ip_hash
    string hasil_cocok_hash "cocok, berbeda, tidak_diuji"
  }
  PEMBAYARAN {
    bigint id PK
    uuid pengajuan_id FK
    string jenis "yudisium, remedial, tugas_akhir"
    decimal nominal_diharapkan
    decimal nominal_dibayar
    bigint kwitansi_berkas_id FK
    bigint bukti_transfer_berkas_id FK
    string status "menunggu, sesuai, ditolak"
    text alasan
    bigint diperiksa_oleh FK
  }
  JENIS_LAYANAN ||--o{ PENGAJUAN : "jenis"
  USERS ||--o{ PENGAJUAN : "mengajukan"
  PERIODE_AKADEMIK ||--o{ PENGAJUAN : "periode"
  PENGAJUAN ||--o{ PENGAJUAN_ANGGOTA : "beranggota"
  PENGAJUAN ||--o{ PENGAJUAN_PERSYARATAN : "memiliki"
  PENGAJUAN_PERSYARATAN ||--o{ BERKAS : "dibuktikan oleh"
  PENGAJUAN ||--o{ BERKAS : "dilampiri"
  PENGAJUAN ||--o{ RIWAYAT_STATUS : "tercatat"
  PENGAJUAN ||--o{ PERSETUJUAN_JABATAN : "membutuhkan"
  PENGAJUAN ||--o{ DOKUMEN_TERBIT : "menghasilkan"
  DOKUMEN_TERBIT ||--o{ VERIFIKASI_LOG : "diverifikasi"
  PENGAJUAN ||--o{ PEMBAYARAN : "dibayar"
  USERS ||--o{ PERSETUJUAN_JABATAN : "memutuskan"
```

Catatan desain:

- `pengajuan.data` menyimpan isian khusus tiap layanan sebagai JSON, divalidasi Form Request per layanan. Layanan dengan perilaku khusus memakai tabel di ERD-4.
- `snapshot_pemohon` adalah salinan identitas saat pengajuan, sehingga dokumen lama tidak berubah bila profil diubah kemudian.
- `berkas` bersifat versi: unggah ulang membuat baris baru dengan `versi` bertambah dan baris lama `aktif` salah. Berkas sensitif (KTP, KK) memiliki `sensitif` benar.
- `riwayat_status` hanya boleh ditambah, tidak boleh diubah atau dihapus. Alasan penolakan dari `pengajuan_persyaratan.alasan_terbaru` tidak pernah menggantikan riwayat.
- Sebuah pengajuan dapat memiliki beberapa dokumen terbit (misalnya yudisium menerbitkan surat persetujuan, surat bebas, dan form serah terima).
- `dokumen_terbit.token_verifikasi` acak dan tidak berurutan. `hash_sha256` dihitung dari PDF final setelah QR ditempel.

---

## ERD-4. Layanan Khusus

```mermaid
erDiagram
  PENGAJUAN {
    uuid id PK
  }
  USERS {
    bigint id PK
  }
  TURNITIN_CEK {
    bigint id PK
    uuid pengajuan_id FK
    string judul_skripsi
    decimal skor_input
    string kategori "tidak_terindikasi, revisi_minor, revisi_mayor, revisi_total"
    boolean skor_cocok "boleh kosong sampai Admin memeriksa"
    bigint diperiksa_oleh FK
  }
  REMEDIAL_ITEM {
    bigint id PK
    uuid pengajuan_id FK
    string nama_mata_kuliah
    string nilai_lama "B-, C+, C, D, E"
    int sks
  }
  YUDISIUM_DATA {
    bigint id PK
    uuid pengajuan_id FK
    text judul_indonesia
    text judul_inggris
    bigint pembimbing_id FK
    bigint penguji_1_id FK
    bigint penguji_2_id FK
    string nilai_ta
    string ukuran_toga
    text pesan_kesan
  }
  PRESTASI {
    bigint id PK
    uuid pengajuan_id FK
    string nama_kompetisi
    date tanggal_kompetisi
    string tingkat "internal_kampus, kecamatan, kabupaten_kota, provinsi, nasional, internasional"
    string jenis "akademik, non_akademik"
    string judul_kegiatan
    string capaian
    string nama_pembimbing
    string tautan_penyelenggara
  }
  RUANGAN {
    bigint id PK
    string nama UK
    boolean aktif
  }
  BOOKING_RUANGAN {
    bigint id PK
    uuid pengajuan_id FK
    bigint ruangan_id FK
    datetime mulai
    datetime selesai
    string keperluan
  }
  INVENTARIS {
    bigint id PK
    string kode UK
    string nama
    int total
    int tersedia
    boolean aktif
  }
  PEMINJAMAN {
    bigint id PK
    uuid pengajuan_id FK
    string status "diajukan, disetujui, dipinjam, terlambat, menunggu_konfirmasi, selesai, selesai_catatan, ditolak"
    date tanggal_pinjam
    date tenggat
    datetime dikembalikan_pada
    boolean flag_terlambat
  }
  PEMINJAMAN_ITEM {
    bigint id PK
    bigint peminjaman_id FK
    bigint inventaris_id FK
    int jumlah
    int jumlah_kembali_layak
    string kondisi_kembali "lengkap, rusak, komponen_hilang, hilang"
    text keterangan
  }
  PENGAJUAN ||--o| TURNITIN_CEK : "memiliki"
  PENGAJUAN ||--o{ REMEDIAL_ITEM : "memuat"
  PENGAJUAN ||--o| YUDISIUM_DATA : "memiliki"
  USERS ||--o{ YUDISIUM_DATA : "sebagai pembimbing atau penguji"
  PENGAJUAN ||--o| PRESTASI : "memiliki"
  PENGAJUAN ||--o| BOOKING_RUANGAN : "memesan"
  RUANGAN ||--o{ BOOKING_RUANGAN : "dipesan"
  PENGAJUAN ||--o| PEMINJAMAN : "memiliki"
  PEMINJAMAN ||--o{ PEMINJAMAN_ITEM : "berisi"
  INVENTARIS ||--o{ PEMINJAMAN_ITEM : "dipinjam"
```

Catatan desain:

- Setiap layanan khusus tetap melekat pada satu `pengajuan`, sehingga status, riwayat, berkas, notifikasi, dan dokumen memakai mesin yang sama.
- `booking_ruangan`: bentrok dicegah di aplikasi dalam transaksi (cek tumpang tindih `mulai` sampai `selesai` untuk ruangan yang sama) dan didukung indeks gabungan (`ruangan_id`, `mulai`).
- `inventaris.tersedia` bertambah dan berkurang mengikuti `peminjaman_item`: berkurang saat disetujui, bertambah sebesar `jumlah_kembali_layak` saat pengembalian dikonfirmasi. Barang hilang tidak menambah stok.
- Prestasi kelompok dicatat per mahasiswa (satu pengajuan per mahasiswa) agar rekap Excel akurat.
- `remedial_item` dibatasi sampai 5 baris, jumlah SKS paling banyak 9, nilai lama B- sampai E (aturan di aplikasi).

---

## Tabel Bawaan Laravel yang Ikut Dipakai

| Tabel | Kegunaan |
|:--|:--|
| `notifications` | Notifikasi lonceng (jenis `database`) |
| `sessions` | Sesi login |
| `password_reset_tokens` | Pengaturan ulang kata sandi |
| `jobs`, `failed_jobs`, `job_batches` | Antrian tugas (pembuatan PDF, tugas harian) |
| `cache`, `cache_locks` | Cache dan penguncian untuk penomoran |

## Daftar Indeks dan Batasan Penting

- Unik: `users.email`, `profil_mahasiswa.nim`, `profil_dosen.nidn`, `dokumen_terbit.nomor`, `dokumen_terbit.token_verifikasi`, `penomoran (jenis_layanan_id, tahun)`, `jenis_layanan.kode`.
- Indeks pencarian antrean Admin: `pengajuan (status, jenis_layanan_id, diajukan_pada)`.
- Indeks tugas jabatan: `persetujuan_jabatan (pejabat_id, status)`.
- Indeks peminjaman terlambat: `peminjaman (status, tenggat)`.
- `riwayat_status` dan `audit_log` hanya menerima penambahan (tanpa pembaruan atau penghapusan di aplikasi).
- Berkas disimpan di penyimpanan privat dan tidak pernah memakai nama asli sebagai nama berkas di disk.
- Retensi 3 tahun: tugas harian menandai `kedaluwarsa_pada`, lalu Super Admin meninjau sebelum menghapus.

## Keputusan yang Memengaruhi ERD Ini

Bila salah satu berubah, tabel terkait direvisi:

1. Atribut jabatan (Kaprodi, Sekprodi, Kepala Lab) pada akun Dosen, bukan peran terpisah (`jabatan_dosen`).
2. Anggota kelompok dapat berasal dari akun atau diisi manual (`pengajuan_anggota.mahasiswa_id` boleh kosong).
3. Bukti KRS disimpan per periode di profil (`berkas_profil`).
4. Formulir yang dulu diunggah dan kini diterbitkan sistem (surat persetujuan yudisium, bebas perpustakaan, bebas lab) menjadi baris `dokumen_terbit`, bukan `berkas`.
