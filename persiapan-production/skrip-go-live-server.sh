#!/usr/bin/env bash
# Jalankan di server production setelah kode di-deploy ke /www/wwwroot/frs.uts.ac.id
# Contoh: bash persiapan-production/skrip-go-live-server.sh
set -euo pipefail

APP_DIR="${APP_DIR:-/www/wwwroot/frs.uts.ac.id}"
PHP_BIN="${PHP_BIN:-/www/server/php/84/bin/php}"

cd "$APP_DIR"

echo "==> Cek .env"
test -f .env || { echo "File .env belum ada. Salin dari .env.production.example"; exit 1; }

if ! grep -q '^APP_ENV=production' .env; then
  echo "APP_ENV harus production"; exit 1
fi
if grep -q '^APP_DEBUG=true' .env; then
  echo "APP_DEBUG harus false"; exit 1
fi
if ! grep -q '^SUPERADMIN_PASSWORD=.\+' .env; then
  echo "SUPERADMIN_PASSWORD wajib diisi (≥14 karakter)"; exit 1
fi

echo "==> Izin .env"
chown www:www .env 2>/dev/null || true
chmod 640 .env

echo "==> Composer & aset (jika belum)"
if [[ ! -d vendor ]]; then
  composer install --no-dev --optimize-autoloader --no-interaction
fi
if [[ ! -f public/build/manifest.json ]]; then
  npm ci && npm run build
fi

rm -f public/hot

echo "==> Cache & migrasi Mode A"
"$PHP_BIN" artisan config:clear
"$PHP_BIN" artisan key:generate --force --show >/dev/null || true
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan migrate:fresh --seed --force

echo "==> Pemeriksaan produksi"
"$PHP_BIN" artisan produksi:periksa

echo "==> Selesai. Login Super Admin, ganti password, lalu jalankan smoke checklist di Urutan-Go-Live.md"
