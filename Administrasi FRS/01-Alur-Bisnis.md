# 01. Alur Bisnis: Sistem Administrasi Fakultas Rekayasa Sistem UTS

Versi 0.1 (Demo) · 8 November 2026 · Laravel 13 + Tailwind

Dokumen ini adalah acuan alur bisnis untuk ERD, Class Diagram, dan modul M1–M7. Sumbernya adalah Dokumen Perancangan (bagian 6, 7, 10, dan 17), Rekap 20 Layanan FRS, serta keputusan perancang.

Cara membaca: setiap kotak besar (subgraph) adalah satu pelaku. Belah ketupat adalah keputusan. Semua teks memakai Bahasa Indonesia, waktu WITA (GMT+8), tanggal dd/mm/yyyy, dan jam 24 jam.

Keputusan teknis yang ditetapkan di sini:

- QR hanya berisi URL verifikasi dengan token acak (bukan hash). Karena itu hash SHA-256 dihitung dari PDF final setelah QR ditempel, tanpa lingkaran ketergantungan.
- Hak akses selalu dihitung di server dari gabungan seluruh peran dan jabatan aktif. Pengalih Peran hanya menyaring tampilan dan mencatat jabatan yang dipakai saat menyetujui.

---

## A0. Gambaran Besar Sistem

```mermaid
flowchart LR
  A(["Pengunjung"]) --> B["Beranda Fakultas"]
  B --> C{"Sudah punya akun?"}
  C -- Belum --> D["Register dan verifikasi akun (A1)"]
  C -- Sudah --> E["Login"]
  D --> E
  E --> F{"Memiliki lebih dari satu peran atau jabatan?"}
  F -- Ya --> G["Pilih entri pada Pengalih Peran"]
  F -- Tidak --> H["Dasbor sesuai peran"]
  G --> H
  H --> I["Ajukan atau proses layanan (A2 sampai A7)"]
  I --> J["Notifikasi lonceng dan pelacakan status"]
  J --> K["Dokumen terbit: lihat, cetak, unduh"]
  B --> L["Verifikasi Dokumen publik lewat QR (A3)"]
```

---

## A1. Registrasi dan Verifikasi Akun (SOP-01)

```mermaid
flowchart TD
  subgraph PNG["Pengunjung"]
    P1(["Mulai"]) --> P2["Buka halaman Register"]
    P2 --> P3["Pilih peran"]
    P3 --> P4["Isi data diri sesuai peran"]
    P4 --> P5["Unggah bukti identitas, KTM wajib untuk Mahasiswa"]
    P5 --> P6["Kirim pendaftaran"]
    P9["Baca alasan penolakan saat login lalu perbaiki data"]
  end
  subgraph SIS["Sistem"]
    S1{"Data valid dan NIM atau NIDN belum terdaftar?"}
    S2["Simpan akun berstatus Menunggu Verifikasi"]
    S3["Kirim notifikasi ke Super Admin"]
    S4["Aktifkan akun dan catat audit log"]
    S5["Simpan status Ditolak beserta alasan"]
  end
  subgraph SAD["Super Admin"]
    A1["Periksa data dan bukti identitas"]
    A2{"Disetujui?"}
    A3["Atur atribut jabatan Dosen bila ada"]
    A4["Isi alasan penolakan"]
  end
  P6 --> S1
  S1 -- Tidak --> P4
  S1 -- Ya --> S2 --> S3 --> A1 --> A2
  A2 -- Ya --> A3 --> S4 --> Z(["Pengguna dapat login"])
  A2 -- Tidak --> A4 --> S5 --> P9 --> P4
```

Catatan:

- Akun berstatus Menunggu Verifikasi dapat login, tetapi hanya melihat halaman status.
- Peran Dekan, Wakil Dekan, dan Admin Fakultas perlu dicek identitasnya di luar sistem. Hanya satu akun Dekan aktif dalam satu waktu.

---

## A2. Siklus Umum Pengajuan (berlaku untuk semua layanan)

### A2.1 Alur

```mermaid
flowchart TD
  subgraph PEM["Pemohon"]
    P1(["Pilih layanan"])
    P3["Isi form, identitas terisi otomatis dari profil"]
    P4["Unggah berkas persyaratan"]
    P5["Simpan Draf atau Ajukan"]
    P8["Baca alasan terbaru dan unggah ulang berkas yang ditolak"]
    P12(["Unduh atau cetak dokumen"])
  end
  subgraph SIS["Sistem"]
    S1{"Layanan dibuka sesuai Periode Akademik?"}
    S2["Tampilkan rentang tanggal buka, tombol Ajukan nonaktif"]
    S3["Salin snapshot identitas dan buat checklist persyaratan"]
    S4["Catat riwayat status dan kirim notifikasi"]
    S5["Status Perlu Revisi, kirim notifikasi ke pemohon"]
    S6["Status Ditolak final"]
    S9{"Semua persyaratan Sesuai?"}
    S10{"Perlu persetujuan jabatan?"}
    S11{"Layanan menghasilkan dokumen?"}
    S12["Status Selesai tanpa dokumen"]
  end
  subgraph ADM["Admin Fakultas"]
    A1["Periksa tiap persyaratan"]
    A2{"Sesuai?"}
    A3["Tandai Ditolak dengan alasan wajib"]
    A4["Terbitkan dokumen (A3)"]
    A5["Tolak final dengan alasan"]
  end
  subgraph JAB["Pejabat atau Dosen berjabatan"]
    J1{"Setujui?"}
  end
  P1 --> S1
  S1 -- Tidak --> S2
  S1 -- Ya --> P3 --> P4 --> P5 --> S3 --> S4 --> A1 --> A2
  A1 -- Tidak memenuhi syarat sama sekali --> A5 --> S6
  A2 -- Tidak --> A3 --> S5 --> P8 --> A1
  A2 -- Ya --> S9
  S9 -- Belum --> A1
  S9 -- Ya --> S10
  S10 -- Ya --> J1
  J1 -- Tolak dengan alasan --> S5
  J1 -- Setuju --> S11
  S10 -- Tidak --> S11
  S11 -- Ya --> A4 --> P12
  S11 -- Tidak --> S12
```

Aturan:

- Alasan penolakan wajib diisi. Alasan terbaru tampil menonjol, riwayat lengkap tidak pernah dihapus.
- Pemohon mengunggah ulang pada pengajuan yang sama. Versi lama berkas tetap tersimpan.
- Setiap perubahan status menulis riwayat dan audit log, serta mengirim notifikasi ke lonceng.

### A2.2 Status pengajuan

```mermaid
stateDiagram-v2
  state "Dalam Verifikasi" as DalamVerifikasi
  state "Perlu Revisi" as PerluRevisi
  [*] --> Draf
  Draf --> Diajukan: Pemohon menekan Ajukan
  Draf --> Dibatalkan: Pemohon membatalkan draf
  Diajukan --> DalamVerifikasi: Admin mulai memeriksa
  DalamVerifikasi --> PerluRevisi: Ada persyaratan ditolak
  PerluRevisi --> DalamVerifikasi: Pemohon unggah ulang
  DalamVerifikasi --> Disetujui: Semua persyaratan Sesuai
  DalamVerifikasi --> Ditolak: Ditolak final dengan alasan
  Disetujui --> Diterbitkan: Admin menerbitkan dokumen
  Disetujui --> Selesai: Layanan tanpa dokumen
  Diterbitkan --> Dibatalkan: Dekan atau Super Admin membatalkan
  Ditolak --> [*]
  Selesai --> [*]
  Diterbitkan --> [*]
  Dibatalkan --> [*]
```

---

## A3. Penerbitan Dokumen dan Verifikasi QR (SOP-02 dan bagian 7 dokumen perancangan)

```mermaid
flowchart TD
  subgraph PEN["Penerbit"]
    N1(["Pengajuan berstatus Disetujui"])
    N2{"Mode penandatanganan jenis dokumen"}
    N3["Admin menekan Terbitkan atas nama pejabat"]
    N4["Pejabat menekan Setujui di akunnya"]
  end
  subgraph SIS["Sistem"]
    Y1["Ambil nomor dokumen dalam transaksi basis data"]
    Y2["Buat token acak 128 bit"]
    Y3["Render PDF dari template dan snapshot data, tempel QR berisi URL verifikasi dan token"]
    Y4["Hitung SHA-256 dari PDF final"]
    Y5["Simpan dokumen terbit: nomor, hash, token, penandatangan, penerbit, status Sah"]
    Y6["Catat audit log dan kirim notifikasi ke pemohon, Dekan, dan Wakil Dekan"]
    Y7["Batasi laju akses dan catat setiap verifikasi"]
  end
  subgraph PUB["Pemeriksa dokumen"]
    V1(["Scan QR atau buka halaman Verifikasi Dokumen"])
    V3{"Token ditemukan?"}
    V4["Tampilkan: dokumen tidak ditemukan"]
    V5{"Status dokumen"}
    V6["Tampilkan data minimum dan status Sah"]
    V7["Tampilkan status Dibatalkan, tanggal, dan alasan"]
    V8{"Unggah PDF untuk pencocokan?"}
    V9{"Hash sama dengan arsip?"}
    V10["Berkas utuh dan sama dengan arsip"]
    V11["Berkas berbeda dari arsip"]
  end
  N1 --> N2
  N2 -- Atas nama --> N3 --> Y1
  N2 -- Pejabat langsung --> N4 --> Y1
  Y1 --> Y2 --> Y3 --> Y4 --> Y5 --> Y6
  V1 --> Y7 --> V3
  V3 -- Tidak --> V4
  V3 -- Ya --> V5
  V5 -- Sah --> V6 --> V8
  V5 -- Dibatalkan --> V7
  V8 -- Ya --> V9
  V9 -- Ya --> V10
  V9 -- Tidak --> V11
  V8 -- Tidak --> Z(["Selesai"])
```

Catatan:

- Halaman verifikasi hanya menampilkan data minimum, misalnya NIM disamarkan dan tanpa alasan atau judul lengkap.
- Pencocokan hash hanya berlaku untuk berkas digital. Dokumen yang sudah dicetak diperiksa dengan membandingkan nomor, nama, dan tanggal di kertas dengan halaman verifikasi.

---

## A4. Persyaratan Paralel dan Persetujuan Jabatan (contoh: Yudisium, SOP-07)

```mermaid
flowchart TD
  subgraph MHS["Mahasiswa"]
    M1(["Periode yudisium dibuka"]) --> M2["Isi formulir yudisium 4 tahap, simpan draf"]
    M2 --> M3["Unggah 11 persyaratan, satu slot per butir, ditambah transkrip"]
    M3 --> M4["Ajukan"]
    M5["Perbaiki dan unggah ulang berkas yang ditolak"]
    M6["Perbaiki data untuk Kaprodi atau Dosen PA"]
    M7["Perbaiki data untuk Kepala Lab atau Pembimbing"]
  end
  subgraph SIS["Sistem"]
    S1["Buat checklist 11 butir dan tugas persetujuan jabatan"]
    S2["Jalankan tiga cabang sekaligus"]
    S3{"Semua cabang selesai?"}
    S4["Menunggu cabang lain"]
    S5["Status Disetujui"]
    S6["Terbitkan Surat Persetujuan Yudisium, Form Serah Terima, dan surat bebas dengan QR"]
  end
  subgraph ADM["Admin Fakultas"]
    A1["Periksa 11 berkas satu per satu"]
    A2{"Sesuai?"}
    A3["Tolak butir dengan alasan"]
    A5["Ekspor daftar calon yudisium ke Excel"]
  end
  subgraph KPA["Kaprodi dan Dosen PA"]
    K1["Periksa 5 butir kelayakan: nilai D atau E, IPK, SKS, kurikulum, keuangan"]
    K2{"Setuju?"}
    K3["Tolak dengan alasan"]
  end
  subgraph LAB["Kepala Lab dan Pembimbing"]
    L1["Kaprodi menyetujui surat bebas perpustakaan prodi, Kepala Lab menyetujui surat bebas laboratorium, Pembimbing 1 dan 2 mengonfirmasi serah terima skripsi"]
    L2{"Setuju?"}
    L3["Tolak dengan alasan"]
  end
  M4 --> S1 --> S2
  S2 --> A1 --> A2
  S2 --> K1 --> K2
  S2 --> L1 --> L2
  A2 -- Tidak --> A3 --> M5 --> A1
  K2 -- Tidak --> K3 --> M6 --> K1
  L2 -- Tidak --> L3 --> M7 --> L1
  A2 -- Ya --> S3
  K2 -- Ya --> S3
  L2 -- Ya --> S3
  S3 -- Belum --> S4
  S3 -- Ya --> S5 --> S6 --> A5
```

Catatan:

- Pola yang sama dipakai untuk Cuti, Aktif Kembali, dan Pindah Universitas (checklist berkas paralel, paraf clearance sebagai butir), dengan jumlah cabang yang lebih sedikit.
- Dokumen yang diterbitkan oleh Kaprodi, Kepala Lab, atau Pembimbing tidak diunggah lagi oleh mahasiswa. Sistem menerbitkannya dengan QR setelah pejabat menyetujui.

---

## A5. Pengajuan Cek Turnitin (SOP-05)

```mermaid
flowchart TD
  subgraph MHS["Mahasiswa"]
    M1(["Mulai pengajuan"]) --> M2["Isi data dan judul skripsi"]
    M2 --> M3["Unggah Surat Persetujuan Pembimbing TA, Bukti KRS, Bukti Bayar TA"]
    M3 --> M4["Minta pengecekan Turnitin ke UPT Perpustakaan"]
    M4 --> M5["Terima laporan hasil uji"]
    M5 --> M6["Input persentase similarity"]
    M7["Unggah naskah dan laporan hasil uji dalam satu layar"]
    M8["Baca alasan terbaru dan unggah ulang"]
    M9["Ajukan"]
  end
  subgraph SIS["Sistem"]
    S1["Kunci unggah hasil sampai persentase terisi"]
    S2["Tentukan kategori otomatis"]
    S3["Simpan naskah dan laporan sebagai dua berkas"]
    S4["Kirim notifikasi dengan kategori hasil"]
  end
  subgraph ADM["Admin Fakultas"]
    A1["Buka naskah dan laporan"]
    A2{"Skor di sistem sama dengan skor di laporan?"}
    A3["Tolak dengan alasan"]
    A4["Tandai Sesuai, layanan selesai tanpa surat"]
  end
  M3 --> S1
  M4 -.-> UPT["UPT Perpustakaan UTS memeriksa di luar sistem"]
  UPT -.-> M5
  M6 --> S2 --> M7 --> S3 --> M9 --> A1 --> A2
  A2 -- Tidak --> A3 --> M8 --> A1
  A2 -- Ya --> A4 --> S4
```

Kategori similarity: 0 sampai 25 persen Tidak Terindikasi Plagiat · 26 sampai 49 Revisi Minor · 50 sampai 74 Revisi Mayor · 75 sampai 100 Revisi Total. Untuk Revisi Minor atau lebih berat, mahasiswa menerima anjuran konsultasi dengan Dosen Pembimbing.

---

## A6. Remedial dan Pembayaran (SOP-08, SOP-10)

```mermaid
flowchart TD
  subgraph MHS["Mahasiswa"]
    M1(["Periode remedial dibuka"]) --> M2["Baca ketentuan: nilai B minus sampai E, nilai akhir maksimum B, maksimum 9 SKS, Rp 75.000 per SKS"]
    M2 --> M3["Isi sampai 5 mata kuliah dengan nilai lama dan SKS"]
    M3 --> M4["Ajukan"]
    M5["Transfer ke Bank Mandiri sesuai total biaya"]
    M6["Unggah kwitansi dan bukti transfer sebagai dua berkas"]
    M7["Perbaiki dan unggah ulang"]
  end
  subgraph SIS["Sistem"]
    S1{"Nilai lama B minus sampai E dan total SKS paling banyak 9?"}
    S2["Hitung total biaya otomatis: SKS dikali Rp 75.000"]
    S3["Terbitkan formulir remedial disahkan dengan QR"]
  end
  subgraph KPR["Kaprodi"]
    K1["Periksa daftar mata kuliah"]
    K2{"Setuju?"}
    K3["Tolak dengan alasan"]
  end
  subgraph ADM["Admin Fakultas"]
    A1["Cocokkan nominal dan tanggal transfer dengan total biaya"]
    A2{"Sesuai?"}
    A3["Tolak pembayaran dengan alasan"]
  end
  M3 --> S1
  S1 -- Tidak --> M3
  S1 -- Ya --> S2
  M4 --> K1 --> K2
  K2 -- Tidak --> K3 --> M3
  K2 -- Ya --> M5 --> M6 --> A1 --> A2
  A2 -- Tidak --> A3 --> M7 --> A1
  A2 -- Ya --> S3
```

---

## A7. Peminjaman Inventaris dan Ruangan (SOP-06)

### A7.1 Status peminjaman inventaris

```mermaid
stateDiagram-v2
  state "Menunggu Konfirmasi" as MenungguKonfirmasi
  state "Selesai dengan Catatan" as SelesaiCatatan
  [*] --> Diajukan
  Diajukan --> Disetujui: Admin menyetujui, stok tersedia berkurang
  Diajukan --> Ditolak: Admin menolak dengan alasan
  Disetujui --> Dipinjam: Serah terima dicatat beserta kondisi barang
  Dipinjam --> MenungguKonfirmasi: Pengembalian dicatat
  Dipinjam --> Terlambat: Lewat tenggat tanpa pengembalian tercatat
  Terlambat --> MenungguKonfirmasi: Pengembalian dicatat
  MenungguKonfirmasi --> Selesai: Lengkap dan layak, stok bertambah
  MenungguKonfirmasi --> SelesaiCatatan: Ada rusak atau hilang, hanya yang layak menambah stok
  Ditolak --> [*]
  Selesai --> [*]
  SelesaiCatatan --> [*]
```

### A7.2 Alur peminjaman inventaris

```mermaid
flowchart TD
  subgraph PEM["Pemohon"]
    P1(["Pilih barang, jumlah, dan periode pinjam"])
    P2["Terima barang"]
    P3["Kembalikan barang"]
  end
  subgraph SIS["Sistem"]
    S1{"Jumlah tidak melebihi ketersediaan?"}
    S2["Kurangi stok tersedia"]
    S3["Tugas harian: tandai Terlambat bila melewati tenggat"]
    S4["Kirim notifikasi ke pemohon dan Admin, tampilkan flag di dasbor Admin"]
    S5["Tambah stok sesuai jumlah yang kembali dalam kondisi layak"]
  end
  subgraph ADM["Admin Fakultas"]
    A1{"Disetujui?"}
    A2["Catat serah terima dan kondisi barang"]
    A3["Konfirmasi pengembalian dan catat kondisi serta keterangan"]
  end
  P1 --> S1
  S1 -- Tidak --> P1
  S1 -- Ya --> A1
  A1 -- Tidak --> Z1(["Ditolak dengan alasan"])
  A1 -- Ya --> S2 --> A2 --> P2 --> S3 --> S4
  P2 --> P3 --> A3 --> S5 --> Z2(["Selesai"])
```

### A7.3 Peminjaman ruangan (slot 2 jam)

```mermaid
flowchart TD
  subgraph PEM["Pemohon"]
    P1(["Pilih ruangan"]) --> P2["Pilih tanggal dd/mm/yyyy dan jam mulai 24 jam dengan menit"]
    P6(["Unduh atau cetak bukti peminjaman"])
  end
  subgraph SIS["Sistem"]
    S1["Jam selesai terisi otomatis, mulai ditambah 120 menit"]
    S2{"Bentrok dengan peminjaman lain?"}
    S3["Tampilkan jadwal terisi dan minta pilih slot lain"]
    S4["Terbitkan bukti peminjaman dengan QR"]
  end
  subgraph ADM["Admin Fakultas"]
    A1{"Disetujui?"}
    A2["Tolak dengan alasan"]
  end
  P2 --> S1 --> S2
  S2 -- Ya --> S3 --> P2
  S2 -- Tidak --> A1
  A1 -- Tidak --> A2
  A1 -- Ya --> S4 --> P6
```

Ruangan yang tersedia: Ruangan Seminar Dekanat FRS, Laboratorium Komputer Dasar, dan Laboratorium Komputer Lanjut. Peminjaman gedung memakai Surat Peminjaman Gedung (A2) dengan pilihan ruangan dari master yang sama.

---

## Asumsi yang masih berlaku

Dari bagian 15 Dokumen Perancangan, diagram di atas memakai asumsi sementara berikut. Bila ada yang berubah, hanya diagram terkait yang direvisi.

- Kaprodi, Dosen PA, Pembimbing, dan Kepala Lab adalah atribut jabatan pada akun Dosen.
- Seluruh jenis dokumen memakai mode penandatanganan Atas Nama; dapat diubah per jenis oleh Super Admin atau Dekan.
- Anggota kelompok observasi dan magang dipilih dari akun terdaftar atau diisi manual bila belum terdaftar.
- Peminjam dengan flag Terlambat hanya ditandai; pemblokiran pengajuan baru dapat diaktifkan di pengaturan.
- Format nomor dokumen dan template surat diisi kemudian; proses penomoran dan penerbitan sudah menyediakan tempatnya.
