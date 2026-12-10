# Sistem Administrasi FRS UTS

Portal layanan administrasi terpadu **Fakultas Rekayasa Sistem (FRS), Universitas Teknologi Sumbawa**. Aplikasi ini mengonsolidasikan pengajuan surat dinas, verifikasi multi-peran, penerbitan dokumen PDF ber-QR, peminjaman sarana-prasarana, serta layanan akademik mahasiswa dalam satu alur kerja digital.

| | |
| --- | --- |
| **Domain produksi** | [frs.uts.ac.id](https://frs.uts.ac.id) |
| **Stack** | Laravel 13 · PHP 8.4 · MySQL · Vite · Tailwind CSS |
| **Lingkup** | Milestone 1–7 (fondasi hingga kesiapan produksi) |

---

## Fitur utama

- **Autentikasi & RBAC** — enam peran (Mahasiswa, Dosen, Admin Fakultas, Dekan, Wakil Dekan, Super Admin), pengalih peran struktural, 2FA TOTP, idle session berjenjang.
- **Pengajuan & penerbitan** — tiket unik, antrean verifikasi, revisi berkas, PDF resmi ber-QR dengan penomoran atomik, validasi QR publik.
- **Katalog layanan** — penelitian TA, magang MBKM, observasi, cuti/aktif kembali, pindah, Turnitin, remedial, yudisium, SK Ormawa, dan layanan terkait.
- **Sarana & prasarana** — peminjaman ruangan, inventaris laboratorium, gedung/izin kegiatan, kalender reservasi, swafoto serah-terima, otomasi keterlambatan & stok.
- **Operasional fakultas** — prestasi mahasiswa, CMS beranda, pengaturan sistem dinamis, audit log, perintah kesiapan produksi.

---

## Persyaratan

| Komponen | Versi / catatan |
| --- | --- |
| PHP | 8.4+ (`gd`, `pdo_mysql`, `mbstring`, `openssl`, dll.) |
| Composer | 2.7+ |
| Node.js / npm | 20 LTS atau 22 LTS / npm 10+ |
| Basis data | MySQL 8.0+ atau MariaDB 10.6+ (UTF8MB4) |
| Web server | Nginx 1.22+ atau Apache 2.4+ |

Alokasi produksi disarankan minimal **2 vCPU · 4 GB RAM · 40 GB SSD**.

---

## Instalasi cepat (pengembangan)

```bash
git clone <url-repositori> sistem-administrasi-fakultas
cd sistem-administrasi-fakultas

composer install
cp .env.example .env
php artisan key:generate

# Sesuaikan DB_* di .env, lalu:
php artisan migrate --seed
npm ci && npm run build
php artisan storage:link

php artisan serve
# atau gunakan Laravel Herd / Valet
```

Akun Super Admin awal diatur lewat variabel `SUPERADMIN_NAMA`, `SUPERADMIN_EMAIL`, dan `SUPERADMIN_PASSWORD` di `.env` (wajib diisi di production, minimal 14 karakter).

---

## Perintah berguna

| Perintah | Fungsi |
| --- | --- |
| `php artisan produksi:periksa` | Pemeriksaan kesiapan produksi (read-only) |
| `php artisan produksi:bersihkan-demo` | Bersihkan akun/data demo (dry-run bawaan) |
| `php artisan frs:hapus-semua` | Kosongkan data transaksi/akun (dry-run bawaan) |
| `php artisan test --compact` | Jalankan suite PHPUnit |
| `npm run dev` / `npm run build` | Aset frontend Vite |

---

## Pengujian

```bash
php artisan test --compact
```

Suite Feature/Unit memakai SQLite in-memory lewat `phpunit.xml`. Matriks alur kritis per peran tersedia di [`docs/test-matrix.md`](docs/test-matrix.md).

---

## Produksi

1. Salin template [`.env.production.example`](.env.production.example) → `.env` di server.
2. Ikuti panduan lengkap aaPanel: [`docs/PANDUAN-DEPLOY-AAPANEL.md`](docs/PANDUAN-DEPLOY-AAPANEL.md).
3. Ringkas go-live: [`persiapan-production/Urutan-Go-Live.md`](persiapan-production/Urutan-Go-Live.md).
4. Opsional go-live pertama: [`persiapan-production/skrip-go-live-server.sh`](persiapan-production/skrip-go-live-server.sh).
5. Pastikan `APP_DEBUG=false`, session secure, tidak ada `public/hot`, lalu `php artisan produksi:periksa`.

Ringkasan hardening aplikasi: [`docs/security-audit.md`](docs/security-audit.md).

---

## Dokumentasi

| Dokumen | Isi |
| --- | --- |
| [`docs/PANDUAN-DEPLOY-AAPANEL.md`](docs/PANDUAN-DEPLOY-AAPANEL.md) | Deploy ke VPS aaPanel + Git (frs.uts.ac.id) |
| [`docs/PANDUAN-INSTALASI-DAN-OPERASIONAL.md`](docs/PANDUAN-INSTALASI-DAN-OPERASIONAL.md) | Instalasi, backup, scheduler, DR |
| [`docs/PANDUAN-PENGGUNA-FRS.md`](docs/PANDUAN-PENGGUNA-FRS.md) | Panduan pengguna |
| [`docs/BAST-SISTEM-FRS.md`](docs/BAST-SISTEM-FRS.md) | Berita acara serah terima & lingkup modul |
| [`docs/test-matrix.md`](docs/test-matrix.md) | Matriks uji ringkas |
| [`docs/security-audit.md`](docs/security-audit.md) | Audit keamanan defensif |
| [`persiapan-production/`](persiapan-production/) | Checklist & skrip go-live |

---

## Arsitektur singkat

```
Browser (Blade + Vite/Tailwind)
        │
   Laravel 13 (web + middleware keamanan)
        │
  Services (pengajuan, penerbitan, sarpras, transisi status)
        │
   MySQL + storage privat (berkas & PDF)
```

Kebijakan akses ditegakkan lewat middleware peran, policy, dan audit pada aksi sensitif. Dokumen resmi disimpan di disk privat dan disajikan hanya melalui otorisasi aplikasi.

---

## Kontribusi & keamanan

Pengembangan mengikuti konvensi Laravel proyek ini (PHP 8.4, Pint, PHPUnit). Temuan keamanan pada instalasi FRS UTS harap dilaporkan kepada pengelola fakultas / tim pengembang, bukan dipublikasikan terbuka sebelum diperbaiki.

---

## Lisensi & atribusi

Kode kerangka memanfaatkan [Laravel](https://laravel.com) (lisensi MIT). Sistem Administrasi FRS UTS dikembangkan untuk **Fakultas Rekayasa Sistem, Universitas Teknologi Sumbawa**.
