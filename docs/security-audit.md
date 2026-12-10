# Laporan Audit Keamanan Defensif — Sistem FRS UTS

| Atribut | Nilai |
| --- | --- |
| Aplikasi | Sistem Administrasi Fakultas (FRS) — Laravel |
| Lingkungan target | Produksi: `https://frs.uts.ac.id` |
| Tanggal peninjauan | 10 Desember 2026 |
| Metodologi | Review kode aplikasi, konfigurasi, dan perintah kesiapan (`produksi:periksa`, `composer audit`); **bukan** uji penetrasi atau panduan eksploitasi |
| Basis kode | Branch kerja lokal (komit belum diverifikasi ke server produksi) |

---

## 1. Ringkasan eksekutif

Setelah serangkaian penguatan di lapisan aplikasi (header HTTP, pembatasan percobaan masuk, 2FA TOTP untuk peran pimpinan bila `FRS_2FA_WAJIB=true`, audit akses ditolak, halaman galat kustom, penjaga seeder produksi, pemeriksaan kesiapan `produksi:periksa`, isolasi penyimpanan privat, dan timeout sesi), **postur keamanan aplikasi dinilai kuat untuk konteks layanan administrasi fakultas**.

**Skor risiko keseluruhan (setelah hardening aplikasi): rendah**, dengan catatan:

- Beberapa item **wajib diselesaikan di server** (Nginx, TLS, izin `.env`, `APP_DEBUG`, kebersihan `public/hot`) agar risiko operasional turun dari *sedang* (lingkungan belum diaudit langsung) menjadi **rendah** secara menyeluruh.
- **Risiko residu dependensi**: `composer audit` masih melaporkan advisori pada rantai paket WebAuthn/Passkeys (`web-auth/webauthn-lib`, `spomky-labs/cbor-php`, `spomky-labs/pki-framework`) yang masuk melalui `laravel/passkeys` / Fortify — perlu dipantau dan diperbarui saat upstream merilis perbaikan.

Dokumen ini bersifat **defensif**: daftar kontrol yang sudah ada, celah yang tersisa di ops, dan checklist hardening — bukan panduan menyerang sistem.

---

## 2. Tabel temuan

| ID | Judul | Tingkat | Lokasi / bukti | Status |
| --- | --- | --- | --- | --- |
| SEC-001 | Header keamanan HTTP global | Rendah (positif) | `app/Http/Middleware/SecurityHeaders.php`; terdaftar di `bootstrap/app.php` (rantai `web`); diverifikasi `tests/Feature/SecurityHeadersTest.php` | **Diperbaiki** |
| SEC-002 | Content-Security-Policy (CSP) | Rendah–sedang | CSP memuat `style-src 'unsafe-inline'`, `script-src 'unsafe-inline' 'unsafe-eval'` (kompromi umum dengan Blade/Vite) — `SecurityHeaders.php` | **Diterima**; pertajam bertahap bila aset mengizinkan nonce/hash |
| SEC-003 | Pembatasan laju login, registrasi, 2FA | Rendah (positif) | `LoginController` (5/menit per identitas+IP), `RegisterController` (10/menit), `TwoFactorController` (5/menit); throttle route di `routes/web.php` | **Diperbaiki** |
| SEC-004 | Autentikasi dua faktor (TOTP) | Rendah (positif) | `PastikanDuaLangkahAktif`, `config/frs.php` (`FRS_2FA_WAJIB`), Fortify; wajib untuk peran pimpinan saat flag aktif | **Diperbaiki** (pastikan `FRS_2FA_WAJIB=true` di produksi sesuai kebijakan) |
| SEC-005 | Pencatatan audit respons 403 | Rendah (positif) | `bootstrap/app.php` → `AuditLog::catat` dengan deduplikasi cache 2 menit | **Diperbaiki** |
| SEC-006 | Halaman galat kustom | Rendah (positif) | `resources/views/errors/{403,404,419,429,500}.blade.php`; handler 403/419 di `bootstrap/app.php` | **Diperbaiki** |
| SEC-007 | Penjaga seeder produksi | Tinggi (mitigasi) | `DatabaseSeeder`, `AkunSuperAdminSeeder` (`SUPERADMIN_PASSWORD`, min 14 karakter); `AkunPengujianManualSeeder` menolak production; tes `DatabaseSeederProduksiGuardTest` | **Diperbaiki** |
| SEC-008 | Pemeriksaan kesiapan produksi | Rendah (positif) | `php artisan produksi:periksa` — `APP_ENV`, `APP_DEBUG`, `APP_KEY`, disk privat, akun demo, migrasi, `public/hot`, dll. | **Diperbaiki** (jalankan sebelum dan sesudah go-live) |
| SEC-009 | Versi framework | Rendah (positif) | `laravel/framework` v13.46.0 di `composer.lock` | **Diperbaiki** |
| SEC-010 | Sesi: idle timeout, CSRF 419, anti-cache form auth | Rendah (positif) | `PeriksaBatasWaktuSesi`, `CegahCacheHalamanTamu`, handler `TokenMismatchException` di `bootstrap/app.php`; `SESSION_DRIVER` default database | **Diperbaiki** |
| SEC-011 | Dokumen di penyimpanan privat | Sedang (mitigasi) | `config/filesystems.php` → disk `local` root `storage/app/private`; otorisasi unduh `DokumenController`; cek isolasi di `produksi:periksa` | **Diperbaiki** |
| SEC-012 | Advisori dependensi WebAuthn (transitif) | Rendah–sedang | `composer audit`: 22 advisori pada 5 paket, termasuk `web-auth/webauthn-lib`, `spomky-labs/*` via `laravel/passkeys` | **Rekomendasi monitor** — perbarui Composer saat patch tersedia; evaluasi apakah fitur passkeys diperlukan di produksi |
| SEC-013 | Pemindaian dependensi npm (produksi) | Rendah | Dependensi runtime front-end (build Vite) — laporan terakhir bersih untuk `--omit=dev` | **Diperbaiki** (ulangi `npm audit --omit=dev` di CI/server secara berkala) |
| SEC-014 | Penolakan dotfile di Nginx | Sedang | Dokumen ops: `docs/PANDUAN-DEPLOY-AAPANEL.md` (`location ~ /\.(?!well-known)`) | **Rekomendasi server** |
| SEC-015 | TLS / grade sertifikat | Sedang | Tidak diverifikasi dari kode; wajib HTTPS + HSTS aplikasi hanya bila `production` dan request aman | **Rekomendasi server** |
| SEC-016 | Izin file `.env` (640, pemilik www) | Sedang | Panduan: `docs/PANDUAN-DEPLOY-AAPANEL.md` / `.env.production.example` | **Rekomendasi server** |
| SEC-017 | `APP_DEBUG=false` di produksi | Tinggi bila gagal | Dicek `produksi:periksa` | **Rekomendasi server** (wajib false) |
| SEC-018 | Tidak ada `public/hot` di produksi | Sedang | Dicek `produksi:periksa`; gunakan `npm run build` | **Rekomendasi server** |

**Legenda tingkat:** *Tinggi* = dampak besar jika tidak ditangani; *Sedang* = perlu prioritas ops/konfigurasi; *Rendah* = residual atau kontrol yang sudah memadai.

---

## 3. Checklist hardening produksi (aplikasi + server)

### 3.1 Aplikasi (sudah di kode — verifikasi di server)

- [x] Middleware `SecurityHeaders` pada semua respons web
- [x] Rate limiting login, registrasi, dan verifikasi 2FA
- [x] Dukungan 2FA TOTP; kebijakan wajib via `FRS_2FA_WAJIB`
- [x] Audit log untuk akses ditolak (403) dengan pembatasan spam log
- [x] Halaman galat 403, 404, 419, 429, 500
- [x] Seeder produksi terkunci (`SUPERADMIN_PASSWORD`, panjang minimum, tanpa seeder pengujian manual)
- [x] Perintah `produksi:periksa` untuk gate rilis
- [x] Disk `local` di luar `public/`; unduh dokumen melalui controller berotorisasi
- [x] Timeout sesi idle per peran; penanganan CSRF/sesi kedaluwarsa (419)
- [ ] Set `FRS_2FA_WAJIB=true` di `.env` produksi jika kebijakan fakultas mewajibkan 2FA pimpinan
- [ ] Setelah deploy: `php artisan config:cache`, `route:cache`, `view:cache` (sesuai prosedur tim)
- [ ] Jalankan `php artisan produksi:periksa` → status **LULUS** sebelum traffic publik penuh

### 3.2 Server & infrastruktur (open checklist — bukan eksploitasi)

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://frs.uts.ac.id`
- [ ] `APP_KEY` unik, tercadangkan aman (bukan di Git)
- [ ] `.env`: `chown www:www`, `chmod 640`; uji browser ke `/.env` dan `/.git/*` → 403/404
- [ ] Nginx: `server_tokens off`; blokir path dotfile (`location ~ /\.(?!well-known) { deny all; }`)
- [ ] TLS aktif, sertifikat valid, konfigurasi modern (TLS 1.2+); verifikasi grade (mis. SSL Labs) secara berkala
- [ ] Tidak ada berkas `public/hot`; aset dari `npm run build` / manifest Vite
- [ ] PHP-FPM: `expose_php Off`; batas `upload_max_filesize` / `post_max_size` selaras kebijakan upload FRS
- [ ] MySQL/MariaDB hanya mendengarkan localhost; akun DB hak minimum
- [ ] Firewall: hanya 80/443 (dan SSH terbatas); SSH key-only, nonaktifkan login root
- [ ] Cron scheduler Laravel aktif (`* * * * * php artisan schedule:run`)
- [ ] Backup basis data + `storage/app/private` terenkripsi; uji restore berkala
- [ ] Pantau log aplikasi dan audit; alerting untuk kegagalan auth masal

### 3.3 Dependensi

- [ ] `composer update` terjadwal; pantau `composer audit` khusus rantai Passkeys/WebAuthn
- [ ] `npm audit --omit=dev` pada pipeline build front-end

---

## 4. Yang masih menjadi tanggung jawab ops di `frs.uts.ac.id`

Berikut ringkasan tindakan di sisi hosting (aaPanel/Nginx/PHP 8.4), mengacu pada `persiapan-production/Urutan-Go-Live.md` dan `docs/PANDUAN-DEPLOY-AAPANEL.md`:

1. **Konfigurasi lingkungan**  
   Pastikan variabel produksi (termasuk `SUPERADMIN_*`, `FRS_2FA_WAJIB`, kredensial DB, mail, WhatsApp TU) hanya di `.env` server, lalu `config:cache`.

2. **Nginx & permukaan serangan**  
   Terapkan penolakan dotfile; konfirmasi tidak ada eksposur direktori sensitif. Uji manual URL `/.env` dan `/.git/config` dari internet.

3. **TLS & HSTS**  
   Terminasi HTTPS di reverse proxy/load balancer. Header HSTS dari aplikasi hanya terpasang jika request dianggap aman (`SecurityHeaders`); pastikan tidak ada mixed content.

4. **Hardening berkas**  
   `chmod 640 .env`, kepemilikan user proses web. Pastikan `storage/` dan `bootstrap/cache/` writable hanya untuk user yang perlu.

5. **Build aset produksi**  
   Hapus `public/hot` jika ada; deploy hasil `npm run build`. Jalankan `produksi:periksa` sebagai gate akhir.

6. **Akun dan seed**  
   Hanya `DatabaseSeeder` (bukan `AkunPengujianManualSeeder`) dengan password Super Admin kuat (≥14 karakter). Ganti password Super Admin segera setelah login pertama; aktifkan 2FA.

7. **Pemantauan berkelanjutan**  
   Jadwalkan `composer audit` dan tinjau advisori WebAuthn; rencanakan upgrade `laravel/passkeys` / `web-auth/webauthn-lib` ketika versi aman tersedia. Pantau login gagal dan entri `akses_ditolak` di `audit_log`.

---

## 5. Referensi uji otomatis (regresi keamanan)

| Area | Berkas tes (contoh) |
| --- | --- |
| Header keamanan | `tests/Feature/SecurityHeadersTest.php` |
| Penjaga seeder produksi | `tests/Feature/DatabaseSeederProduksiGuardTest.php` |
| Sesi & timeout | `tests/Feature/KeamananTimeoutSesiTest.php` |
| Login / registrasi / throttle | `tests/Feature/TahapM22RegistrasiLoginVerifikasiTest.php`, `IdentitasAkunUnikTest.php` |
| Halaman galat | `tests/Feature/Tahap6PolesDanPenjaminanMutuTest.php` |

---

## 6. Catatan penutup

Postur **defensif aplikasi FRS** sudah selaras dengan praktik Laravel produksi pada area autentikasi, sesi, header, audit, dan isolasi dokumen. **Risiko utama yang tersisa** berada di lapisan **deploy dan server** (konfigurasi Nginx/TLS/`.env`/`APP_DEBUG`) serta **dependensi transitif Passkeys**. Penyelesaian checklist ops di atas, ditambah `produksi:periksa` rutin, menargetkan **skor risiko keseluruhan rendah** untuk operasi `frs.uts.ac.id`.

*Dokumen ini boleh diperbarui setelah setiap rilis besar atau audit infrastruktur berkala.*