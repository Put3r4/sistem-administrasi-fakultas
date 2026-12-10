# Panduan Deploy FRS UTS ke VPS aaPanel (Git)

Panduan ini disusun khusus untuk **Sistem Administrasi FRS** di domain **frs.uts.ac.id**, VPS aaPanel (LNMP), deploy via Git. Nama menu aaPanel mengikuti tampilan bahasa Inggris.

Ringkasan keputusan go-live proyek ini:

| Keputusan | Nilai |
| --- | --- |
| Mode data pertama kali | **Mode A** — `migrate:fresh --seed` |
| Akun admin awal | `SUPERADMIN_*` + `DatabaseSeeder` (bukan `BOOTSTRAP_*`) |
| Queue awal | `sync` (Supervisor opsional nanti) |
| Scheduler | **Wajib** (Cron `schedule:run`) |
| Front-end | Vite + Tailwind → `npm ci && npm run build` |
| Email awal | `MAIL_MAILER=log` sampai SMTP siap |

Dokumen terkait: [Urutan-Go-Live.md](../persiapan-production/Urutan-Go-Live.md), [.env.production.example](../.env.production.example), [security-audit.md](security-audit.md).

---

## Ringkasan konfigurasi

| Item | Nilai |
| --- | --- |
| Framework | Laravel 13 · PHP 8.4 |
| Web server | Nginx (LNMP aaPanel) |
| Database | MySQL utf8mb4 |
| Path aplikasi | `/www/wwwroot/frs.uts.ac.id` |
| PHP CLI | `/www/server/php/84/bin/php` |
| Domain | `frs.uts.ac.id` |
| Update | Manual `git pull` lewat script deploy |
| Akses Git | SSH Deploy key khusus FRS |

### Placeholder yang wajib diganti

| Placeholder | Arti |
| --- | --- |
| `USERNAME/REPO` | Akun dan nama repositori GitHub |
| `VPS_IP` | IP publik VPS |
| `frs_db`, `frs_user`, `PASSWORD_DB` | Database dari aaPanel |
| `/www/server/php/84/bin/php` | Ganti `84` → `85` jika memakai PHP 8.5 |

---

## Bagian 1. Alur singkat

1. Pastikan branch `main` lokal hijau (`php artisan test --compact`) dan sudah di-push.
2. Arahkan DNS `frs.uts.ac.id` ke `VPS_IP`.
3. Buat site + database di aaPanel.
4. Buat SSH key khusus FRS → Deploy key GitHub.
5. Clone repositori ke folder site.
6. Isi `.env` production (termasuk `SUPERADMIN_PASSWORD` ≥ 14 karakter).
7. `composer install` → `key:generate` → `migrate:fresh --seed` → `npm run build` → cache.
8. Izin folder, rewrite Nginx, SSL, Cron scheduler.
9. `produksi:periksa` → smoke login → ganti password Super Admin.
10. Simpan script `/root/deploy-frs.sh` untuk update berikutnya.

---

## Bagian 2. Kebutuhan FRS (sudah dicek di proyek)

| Aspek | Status FRS | Tindakan di server |
| --- | --- | --- |
| Vite / Tailwind | Ya | `npm ci` + `npm run build` |
| Queue | Awal `sync` | Supervisor **belum wajib** |
| Scheduler | Ada di `routes/console.php` (tutup peminjaman, cek terlambat, rekonsiliasi stok, dll.) | Cron tiap 1 menit |
| Email | Boleh `log` dulu | Isi SMTP bila notifikasi email dibutuhkan |
| Extensi PHP | `gd`, `fileinfo`, `opcache`, `pdo_mysql`, dll. | Pastikan aktif di PHP-84 |

---

## Bagian 3. Domain, DNS, dan firewall

### A record

Minta admin IT kampus menambahkan:

| Field | Nilai |
| --- | --- |
| Type | A |
| Name | `frs` |
| Value | `VPS_IP` |
| TTL | Auto atau 300 |

Cek IP VPS:

```bash
curl -4 ifconfig.me
```

Cek DNS:

```bash
nslookup frs.uts.ac.id
# atau
dig +short frs.uts.ac.id
```

### Cloudflare (jika dipakai)

```bash
dig NS uts.ac.id +short
```

Jika nameserver Cloudflare: saat terbitkan SSL, set DNS-only sementara; setelah itu SSL/TLS mode **Full (strict)**.

### Firewall

Buka port **80** dan **443** di Security aaPanel dan firewall penyedia VPS.

---

## Bagian 4. PHP, Composer, Node di server

```bash
/www/server/php/84/bin/php -v
which composer
composer -V
node -v
npm -v
```

Selalu pakai jalur PHP lengkap `/www/server/php/84/bin/php` untuk `artisan` dan `composer` di panduan ini. Di App Store → PHP-84 → Setting → Install extensions, pastikan `fileinfo`, `opcache`, dan `gd` terpasang.

Jika Composer gagal karena fungsi dinonaktifkan, buka Disabled functions PHP-84 dan pastikan `putenv`, `proc_open`, `exec` tidak memblokir Composer (selaras dengan SIAS jika sudah berjalan).

---

## Bagian 5. Site dan database aaPanel

1. **Website** → tab **PHP Project** → **Add site**.
2. Isi:

| Field | Isian |
| --- | --- |
| Domain name | `frs.uts.ac.id` |
| Remark | FRS |
| Root directory | `/www/wwwroot/frs.uts.ac.id` |
| FTP | Do not create |
| Database | MySQL (utf8mb4) |
| DB name / user | `frs_db` / `frs_user` (boleh disesuaikan) |
| Password | Generate lalu catat |
| PHP version | PHP-84 |

3. **Confirm**. Simpan kredensial DB.
4. Buka **Site settings** → **Site directory**:
   - Matikan **Anti-XSS attack (open_basedir)**.
   - **Running directory** = `/public` → **Save**.

---

## Bagian 6. SSH key dan GitHub Deploy key

GitHub tidak mengizinkan satu Deploy key untuk dua repositori. Buat key khusus FRS.

### 6.1 Buat key

```bash
ssh-keygen -t ed25519 -C 'frs-vps' -f ~/.ssh/id_ed25519_frs -N ''
cat ~/.ssh/id_ed25519_frs.pub
```

### 6.2 Alias SSH

```bash
nano ~/.ssh/config
```

```
Host github-frs
    HostName github.com
    User git
    IdentityFile ~/.ssh/id_ed25519_frs
    IdentitiesOnly yes
```

```bash
chmod 600 ~/.ssh/config ~/.ssh/id_ed25519_frs
```

### 6.3 Deploy key di GitHub

**Settings** → **Deploy keys** → **Add deploy key** → tempel public key. **Allow write access** tidak perlu dicentang.

### 6.4 Tes

```bash
ssh -T git@github-frs
```

---

## Bagian 7. Clone dan `.env`

### 7.1 Clone

```bash
cd /www/wwwroot/frs.uts.ac.id
chattr -i .user.ini 2>/dev/null || true
rm -rf .htaccess .user.ini index.html 404.html
git clone git@github-frs:USERNAME/REPO.git .
git checkout main
```

Jika muncul *dubious ownership*:

```bash
git config --global --add safe.directory /www/wwwroot/frs.uts.ac.id
```

### 7.2 Buat `.env`

Lebih aman menyalin template produksi:

```bash
cp .env.production.example .env
# atau: cp .env.example .env lalu sesuaikan
nano .env
```

Isi minimal yang wajib benar:

```env
APP_NAME=FRS
APP_ENV=production
APP_DEBUG=false
APP_URL=https://frs.uts.ac.id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=frs_db
DB_USERNAME=frs_user
DB_PASSWORD=PASSWORD_DB

SESSION_DRIVER=database
SESSION_LIFETIME=60
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax

QUEUE_CONNECTION=sync
CACHE_STORE=database
LOG_CHANNEL=stack
LOG_STACK=daily
LOG_LEVEL=warning

MAIL_MAILER=log
MAIL_FROM_ADDRESS=noreply@uts.ac.id
MAIL_FROM_NAME=FRS

FRS_2FA_WAJIB=true

SUPERADMIN_NAMA="Super Admin FRS"
SUPERADMIN_EMAIL=superadmin.frs@uts.ac.id
SUPERADMIN_PASSWORD='ISI_PASSWORD_KUAT_MIN_14_KARAKTER'
```

Catatan:

- `SUPERADMIN_PASSWORD` wajib ≥ 14 karakter; tanpa ini `DatabaseSeeder` **ditolak** di production.
- Jangan commit `.env`. Setelah selesai: `chown www:www .env && chmod 640 .env`.

Template lengkap: [`.env.production.example`](../.env.production.example).

---

## Bagian 8. Install, seed Mode A, build, cache

```bash
cd /www/wwwroot/frs.uts.ac.id
export COMPOSER_ALLOW_SUPERUSER=1
PHP=/www/server/php/84/bin/php

$PHP /usr/bin/composer install --no-dev --optimize-autoloader --no-interaction
$PHP artisan key:generate --force
$PHP artisan storage:link

# Go-live pertama (Mode A): kosongkan skema lalu tanam master + Super Admin
$PHP artisan migrate:fresh --seed --force

rm -f public/hot
npm ci
npm run build

$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache

$PHP artisan produksi:periksa
```

### Build gagal karena memori

1. Tambah swap di VPS, atau  
2. Jalankan `npm run build` di lokal lalu unggah folder `public/build` ke server (ulangi setiap perubahan UI).

### Update berikutnya (bukan go-live pertama)

Jangan `migrate:fresh` lagi jika sudah ada data nyata. Gunakan:

```bash
$PHP artisan migrate --force
```

---

## Bagian 9. Izin folder dan Nginx

### 9.1 Kepemilikan

```bash
cd /www/wwwroot/frs.uts.ac.id
chown -R www:www .
find . -type d -not -path './node_modules/*' -not -path './.git/*' -exec chmod 755 {} +
find . -type f -not -path './node_modules/*' -not -path './.git/*' -exec chmod 644 {} +
chmod -R 775 storage bootstrap/cache
chmod 640 .env
```

### 9.2 Rewrite

**Website** → domain → **URL rewrite** → template **laravel5** → Save.

Atau:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

### 9.3 Tolak file tersembunyi

Di **Config** site, pastikan ada:

```nginx
location ~ /\.(?!well-known) {
    deny all;
}
```

Uji: `https://frs.uts.ac.id/.env` dan `https://frs.uts.ac.id/.git/config` harus **403/404**.

---

## Bagian 10. SSL Let's Encrypt

Prasyarat: DNS sudah benar, port 80 terbuka.

1. **Website** → domain → **SSL** → Let's Encrypt → File verification → Apply.  
2. Aktifkan **Force HTTPS**.  
3. Pastikan `APP_URL=https://frs.uts.ac.id` lalu `config:cache` lagi.

### Di belakang Cloudflare

Setelah sertifikat aktif, SSL/TLS Cloudflare = **Full (strict)**. Jika Laravel salah mendeteksi HTTPS/IP, di `bootstrap/app.php` pada `withMiddleware` tambahkan:

```php
$middleware->trustProxies(at: '*');
```

---

## Bagian 11. Scheduler (wajib untuk FRS)

**Cron** → **Add Task**:

| Field | Isian |
| --- | --- |
| Type | Shell Script |
| Name | FRS scheduler |
| Period | N Minutes, **1** |
| Script | lihat di bawah |

```bash
cd /www/wwwroot/frs.uts.ac.id && /www/server/php/84/bin/php artisan schedule:run >> /dev/null 2>&1
```

Supervisor / queue worker **tidak wajib** selama `QUEUE_CONNECTION=sync`.

---

## Bagian 12. Script update (`/root/deploy-frs.sh`)

Simpan di luar repositori:

```bash
nano /root/deploy-frs.sh
chmod +x /root/deploy-frs.sh
```

```bash
#!/bin/bash
set -euo pipefail
APP_DIR=/www/wwwroot/frs.uts.ac.id
PHP=/www/server/php/84/bin/php
export COMPOSER_ALLOW_SUPERUSER=1

cd "$APP_DIR"
echo "Commit sebelum deploy: $(git rev-parse --short HEAD)"

$PHP artisan down --retry=60
trap '$PHP artisan up' EXIT

git pull origin main
$PHP /usr/bin/composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
rm -f public/hot
$PHP artisan migrate --force
$PHP artisan optimize:clear
$PHP artisan config:cache
$PHP artisan route:cache
$PHP artisan view:cache

chown -R www:www "$APP_DIR"
chmod -R 775 storage bootstrap/cache
chmod 640 .env

$PHP artisan produksi:periksa || true
echo "Deploy selesai: $(git rev-parse --short HEAD)"
```

Jalankan: `/root/deploy-frs.sh`

Jangan edit kode langsung di server. Jika `git pull` menolak karena perubahan lokal, selesaikan di mesin development lalu push.

Alternatif di dalam repo (setelah clone): sesuaikan path lalu jalankan `bash persiapan-production/skrip-go-live-server.sh` **hanya untuk go-live pertama** (script itu memakai `migrate:fresh --seed`).

---

## Bagian 13. Verifikasi pasca-deploy

```bash
/www/server/php/84/bin/php artisan produksi:periksa
```

Checklist:

- [ ] `produksi:periksa` LULUS  
- [ ] Login Super Admin → **ganti password segera**  
- [ ] Smoke per peran (lihat [test-matrix.md](test-matrix.md))  
- [ ] `/.env` dan `/.git/config` tidak terbaca browser  
- [ ] Halaman error tanpa stack trace  
- [ ] Header keamanan (CSP, `X-Frame-Options`, `nosniff`)  
- [ ] Tidak ada `public/hot`  
- [ ] SSL Force HTTPS aktif  

---

## Bagian 14. Backup dan rollback

### Backup DB sebelum update besar

```bash
mysqldump -u frs_user -p frs_db > /root/frs_db_$(date +%F).sql
```

Atau **Database** → **Backup** di aaPanel.

### Rollback kode

```bash
cd /www/wwwroot/frs.uts.ac.id
git log --oneline -5
git reset --hard HASH_COMMIT_LAMA
/www/server/php/84/bin/php /usr/bin/composer install --no-dev --optimize-autoloader
npm ci && npm run build
/www/server/php/84/bin/php artisan optimize:clear
/www/server/php/84/bin/php artisan config:cache
chown -R www:www .
```

### Rollback migrasi (hati-hati: bisa menghapus data)

```bash
# Backup dulu
/www/server/php/84/bin/php artisan migrate:rollback --step=1 --force
```

---

## Bagian 15. Troubleshooting

| Gejala | Penyebab umum | Solusi |
| --- | --- | --- |
| 500 | Izin / log milik root | Bagian 9.1; baca `storage/logs/laravel.log` |
| 404 di semua route kecuali beranda | Rewrite / Running directory | Bagian 5 & 9.2 |
| 502 | PHP-FPM mati | Restart PHP-84 di App Store |
| Seeder gagal di production | `SUPERADMIN_PASSWORD` kosong/pendek | Isi ≥14 karakter, `config:cache`, seed ulang |
| CSS/JS polos | Belum build / ada `public/hot` | `npm run build`, hapus `public/hot` |
| Perubahan `.env` tidak terbaca | Config ter-cache | `config:clear` lalu `config:cache` |
| Permission denied (publickey) | Alias/Deploy key | `ssh -T git@github-frs` |
| SSL gagal | DNS / port 80 / Cloudflare proxy | Bagian 3 & 10 |
| Maintenance terus | Deploy gagal sebelum `up` | `php artisan up` |
| Composer PHP salah versi | `php` ≠ 8.4 | Pakai `/www/server/php/84/bin/php` |

---

## Bagian 16. Daftar periksa akhir

- [ ] DNS `frs.uts.ac.id` → `VPS_IP`  
- [ ] Site + DB, Running directory `/public`, open_basedir off  
- [ ] Deploy key & `ssh -T git@github-frs` OK  
- [ ] Kode di `/www/wwwroot/frs.uts.ac.id`  
- [ ] `.env` production lengkap (`APP_DEBUG=false`, HTTPS, DB, `SUPERADMIN_*`)  
- [ ] `chmod 640` `.env`, deny dotfile Nginx  
- [ ] `composer install`, `migrate:fresh --seed`, `npm run build`, cache  
- [ ] Cron scheduler 1 menit  
- [ ] SSL + Force HTTPS  
- [ ] `produksi:periksa` LULUS  
- [ ] Password Super Admin diganti; smoke role OK  
- [ ] `/root/deploy-frs.sh` sudah diuji  
- [ ] Backup DB tersedia sebelum update besar  
