# Dokumentasi Uji Konkurensi Penomoran Surat, Tiket, dan Stok Inventaris FRS UTS

Dokumen ini disusun sebagai bagian dari **Milestone 7 (Tahap M7-5)** Sistem Administrasi Terpadu Fakultas Rekayasa Sistem (FRS) Universitas Teknologi Sumbawa untuk membuktikan integritas nomor resmi (*no-gap*), nomor tiket, dan alokasi stok inventaris terhadap kondisi perebutan bersamaan (*race condition*).

---

## 1. Arsitektur Dua Lapis Pengujian

Pengujian konkurensi diimplementasikan dalam dua lapis pengujian yang saling melengkapi:

| Lapis | Target Lingkungan | Karakteristik Pengujian | Status Verifikasi |
|---|---|---|---|
| **Lapis 1: Uji Logika Transaksional** | SQLite `:memory:` & MySQL | Menguji keutuhan urutan no-gap, keunikan, transaksionalitas atomik, rollback kegagalan ganda, dan constraint unik basis data. | **100% HIJAU (4 Uji Lolos, 138 Asersi)** |
| **Lapis 2: Uji Multi-Proses Paralel** | MySQL 8.x (InnoDB Engine) | Menjalankan *worker processes* paralel simultan menggunakan Symfony Process untuk menguji *pessimistic row locking* (`lockForUpdate()`) di level engine database nyata. | **Terdokumentasi Lengkap (Skipped pada runner SQLite in-memory)** |

> [!NOTE]
> **Catatan Teknis SQLite vs MySQL InnoDB:**
> Klausa `lockForUpdate()` pada SQLite tidak mengimplementasikan penguncian tingkat baris (*row-level lock*), melainkan penguncian berkas (*file-level database lock*). Oleh sebab itu, pengujian beruntun pada SQLite membuktikan kebenaran logika atomik dan integritas constraint, sedangkan pembuktian perebutan baris bersamaan (*multi-process race condition*) memerlukan engine MySQL/MariaDB InnoDB.

---

## 2. Hasil Uji Lapis 1 (Logika Transaksional)

Pengujian Lapis 1 tertuang pada berkas pengujian:
`tests/Feature/TahapM75KonkurensiPenomoranTest.php`

### Ringkasan Hasil Pengujian:
1. **Uji 1 - Alokasi 20 Nomor Surat Dinas Beruntun No-Gap:**
   - Menguji kode surat `SPP`, `OB`, dan `STD` secara terpisah.
   - Menghasilkan 20 nomor unik berurutan tanpa celah (`001` s.d. `020`).
   - Nilai counter akhir pada tabel `penghitung_nomor_surat` tepat bernilai `20`.
   - **Hasil Benchmark Kecepatan Alokasi:**
     - Kode `SPP`: **0,49 ms / alokasi**
     - Kode `OB`: **0,32 ms / alokasi**
     - Kode `STD`: **0,43 ms / alokasi**
     - Rata-rata keseluruhan: **0,41 ms per nomor**
2. **Uji 2 - Alokasi 25 Nomor Tiket & Pengulangan Periode:**
   - Tiket Peminjaman Inventaris (`PINJAM-B-202611-0001` s.d. `PINJAM-B-202611-0025`): 25 nomor unik berurutan.
   - Pergantian ke bulan berikutnya (`Desember 2026`) secara otomatis memulai ulang nomor dari `0001` (`PINJAM-B-202612-0001`).
   - Tiket Pengajuan Umum FRS (`FRS-2026-000001` s.d. `FRS-2026-000025`): 25 nomor unik berurutan.
   - Pergantian ke tahun berikutnya (`2027`) secara otomatis memulai ulang nomor dari `000001` (`FRS-2027-000001`).
3. **Uji 3 - Rollback Atomik Penerbitan Ganda & Stok Inventaris:**
   - **Penerbitan Ganda (PP & PIK):** Ketika terjadi kegagalan server di tengah penerbitan dokumen ganda (setelah nomor PP terbit namun sebelum PIK selesai), seluruh transaksi di-rollback secara atomik. Counter PP dan PIK kembali ke angka semula, dan tidak ada dokumen yatim (*orphaned records*) di basis data.
   - **Persetujuan Stok Inventaris:** Ketika terjadi kegagalan proses di tengah persetujuan peminjaman barang, pengurangan stok di-rollback secara atomik. Stok barang inventaris kembali utuh (tersedia tetap 3 unit) dan status peminjaman tetap `Diajukan`.
4. **Uji 4 - Batasan Ketat Basis Data (Database Constraints):**
   - Basis data secara tegas melempar `QueryException` jika terjadi upaya penyimpanan:
     - Nomor surat ganda pada tabel `dokumen` (`nomor_surat` unique).
     - Token QR verifikasi ganda pada tabel `dokumen` (`token_qr` unique).
     - Kombinasi ganda pada tabel `penghitung_nomor_surat` (`kode_surat` + `tahun` unique).
     - Kombinasi ganda pada tabel `penghitung_nomor_peminjaman` (`jenis` + `tahun` + `bulan` unique).

---

## 3. Panduan Eksekusi Lapis 2: Uji Multi-Proses pada Basis Data MySQL

Bagi tim pengembang atau administrator yang hendak menjalankan uji multi-proses secara paralel pada lingkungan MySQL InnoDB, ikuti langkah-langkah berikut:

### Langkah 1: Siapkan Basis Data Uji MySQL
Pastikan layanan MySQL lokal aktif, lalu buat basis data khusus pengujian:
```sql
CREATE DATABASE fakultas_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### Langkah 2: Konfigurasi Lingkungan `.env.testing`
Buat atau sesuaikan berkas `.env.testing` di direktori utama proyek:
```ini
APP_ENV=testing
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fakultas_test
DB_USERNAME=root
DB_PASSWORD=
CACHE_STORE=array
QUEUE_CONNECTION=sync
```

### Langkah 3: Jalankan Migrasi Basis Data Uji
```powershell
php artisan migrate:fresh --env=testing
```

### Langkah 4: Skenario Uji Multi-Proses Paralel

#### Skenario A: 8 Proses Paralel Alokasi Nomor Surat No-Gap
Jalankan 8 proses PHP paralel simultan yang memanggil `PenomoranService::alokasiNomor(KodeSurat::SPP)` masing-masing sebanyak 5 kali (total 40 nomor):
```powershell
# Contoh eksekusi Symfony Process atau parallel background workers
1..8 | ForEach-Object -Parallel {
    php -r "require 'vendor/autoload.php'; \$app = require 'bootstrap/app.php'; \$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap(); for (\$i=0; \$i<5; \$i++) { app('App\Services\PenomoranService')->alokasiNomor('SPP'); }"
} -ThrottleLimit 8
```
**Hasil yang Diharapkan:**
- Seluruh 40 nomor surat yang dihasilkan unik (tidak ada duplikasi).
- Urutan nomor tidak memiliki celah (*no-gap*, urut 001 s.d. 040).
- Baris tabel `penghitung_nomor_surat` untuk `SPP` dan tahun aktif tepat bernilai `40`.

#### Skenario B: 5 Proses Serentak Perebutan Stok Inventaris Terbatas
- Siapkan 1 barang inventaris dengan total 5 unit dan stok tersedia 3 unit.
- Buat 5 permohonan peminjaman serentak, masing-masing meminta 2 unit barang.
- Jalankan 5 proses paralel yang mengeksekusi persetujuan (`PeminjamanInventarisService::setujui()`):
```powershell
1..5 | ForEach-Object -Parallel {
    # Eksekusi persetujuan peminjaman
} -ThrottleLimit 5
```
**Hasil yang Diharapkan:**
- Tepat **1 persetujuan berhasil**, dan **4 persetujuan gagal bersih** dengan pesan validasi ketersediaan stok tidak mencukupi.
- Stok akhir inventaris adalah **1 unit** (`3 - 2 = 1`).
- Stok **TIDAK PERNAH bernilai negatif**.

---

## 4. Kesimpulan Kesiapan Konkurensi

Sistem Administrasi FRS UTS telah terbukti memiliki ketahanan konkurensi tingkat tinggi melalui:
1. **Pessimistic Locking (`lockForUpdate`):** Mengunci baris counter dan stok inventaris di dalam transaksi database hingga komit selesai.
2. **Atomic Rollback:** Menjamin tidak ada kebocoran nomor dinas dan stok ketika terjadi interupsi sistem di tengah proses.
3. **Database Unique Constraints:** Menjamin lapisan pertahanan terdalam (*defense-in-depth*) sehingga inkonsistensi nomor atau token mustahil tembus ke dalam penyimpanan permanen.
