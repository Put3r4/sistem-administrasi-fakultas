# Urutan Go-Live FRS (terkunci)

Keputusan: Mode A, uji lokal, smoke manual, queue `sync`, admin awal lewat **SUPERADMIN_*** + `DatabaseSeeder` (bukan `BOOTSTRAP_*`).

## Lokal (sebelum deploy)

1. Suite test hijau: `php artisan test --compact`
2. Hardening: header keamanan aktif, `composer audit` / `npm audit` dinilai
3. Matriks smoke: lihat `docs/test-matrix.md`

## Server

1. Deploy kode ke `/www/wwwroot/frs.uts.ac.id`
2. Isi `.env` production (salin dari `.env.production.example`)
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://frs.uts.ac.id`
   - `SUPERADMIN_NAMA`, `SUPERADMIN_EMAIL`, `SUPERADMIN_PASSWORD` (≥14 karakter)
   - Session secure + encrypt; queue `sync` (atau `database` jika Supervisor siap)
3. `chmod 640 .env` (pemilik www), pastikan `/.env` dan `/.git` tidak terbaca browser
4. `php artisan key:generate` (sekali), lalu `config:cache`
5. Mode A data:
   - `php artisan migrate:fresh --seed --force`
   - atau `php artisan migrate --force` lalu `php artisan db:seed --force`
6. `php artisan produksi:periksa` → harus LULUS
7. Login Super Admin → ganti password segera; aktifkan 2FA bila kebijakan mengharuskan
8. Smoke manual per role; cek header/TLS dan halaman error tanpa stack

## Mode A pembersihan (lokal/staging sebelum seed production)

```bash
# Dry-run dulu
php artisan frs:hapus-semua
php artisan produksi:bersihkan-demo

# Jika perlu kosongkan lalu tanam Super Admin lagi (bukan --kosong-total)
php artisan frs:hapus-semua --terapkan

# Atau total fresh + seed (disarankan go-live pertama)
php artisan migrate:fresh --seed --force
```

## Verifikasi pasca go-live (Fase 7)

- [ ] `produksi:periksa` LULUS
- [ ] Login Super Admin OK; password diganti
- [ ] Smoke tiap role (lihat `docs/test-matrix.md`)
- [ ] `https://frs.uts.ac.id/.env` dan `/.git/config` → 403/404
- [ ] Halaman error acak tanpa stack trace
- [ ] Header keamanan terkirim (CSP, X-Frame-Options, nosniff)
- [ ] Tidak ada `public/hot`

## Larangan

- Jangan menjalankan seeder demo/pengujian di production (`AkunPengujianManualSeeder` sudah menolak)
- Jangan biarkan `APP_DEBUG=true` atau `public/hot` di server
- Jangan commit `.env` / dump SQL
