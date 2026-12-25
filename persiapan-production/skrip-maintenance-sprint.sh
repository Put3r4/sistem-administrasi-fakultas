#!/usr/bin/env bash
# Skrip maintenance & deploy aman untuk SPRINT FRS UTS (VPS aaPanel)
#
# Cara pakai (dari SSH root setelah push ke origin/main):
#   su -s /bin/bash www -c 'bash /www/wwwroot/sprint.frs.uts.ac.id/persiapan-production/skrip-maintenance-sprint.sh'
#
# Opsi environment:
#   SKIP_BACKUP=1   -> lewati dump MySQL (gunakan jika sudah backup lewat panel VPS)
#   APP_DIR=...     -> ubah direktori aplikasi
#   PHP=...         -> ubah path binary PHP
#   COMPOSER_BIN=.. -> ubah path binary Composer

set -euo pipefail

APP_DIR="${APP_DIR:-/www/wwwroot/sprint.frs.uts.ac.id}"
PHP="${PHP:-/www/server/php/84/bin/php}"
COMPOSER_BIN="${COMPOSER_BIN:-/usr/bin/composer}"
SKIP_BACKUP="${SKIP_BACKUP:-0}"
BACKUP_DIR="${BACKUP_DIR:-$APP_DIR/storage/backups}"
BRANCH="${BRANCH:-main}"

# Sertakan path umum Node.js/npm pada aaPanel bila tidak ada di PATH non-interaktif
export PATH="$PATH:/usr/local/bin:/usr/bin"
for node_bin in /www/server/nodejs/*/bin; do
  if [[ -d "$node_bin" ]]; then
    export PATH="$node_bin:$PATH"
  fi
done

cd "$APP_DIR"

echo "==> [1/9] Verifikasi lingkungan & berkas .env"
test -x "$PHP" || { echo "GAGAL: PHP binary tidak ditemukan di $PHP"; exit 1; }
test -f .env || { echo "GAGAL: Berkas .env tidak ditemukan di $APP_DIR"; exit 1; }
test -f "$COMPOSER_BIN" || { echo "GAGAL: Composer tidak ditemukan di $COMPOSER_BIN"; exit 1; }

if ! grep -q '^APP_ENV=production' .env; then
  echo "GAGAL: APP_ENV di .env harus bernilai 'production'"; exit 1
fi
if grep -q '^APP_DEBUG=true' .env; then
  echo "GAGAL: APP_DEBUG di .env harus bernilai 'false'"; exit 1
fi

PREV_SHA="$(git rev-parse HEAD)"
PREV_LOCK_HASH=""
if [[ -f package-lock.json ]]; then
  PREV_LOCK_HASH="$(sha256sum package-lock.json | awk '{print $1}')"
fi

CNF_TMP=""
cleanup_tmp() {
  if [[ -n "$CNF_TMP" && -f "$CNF_TMP" ]]; then
    rm -f "$CNF_TMP"
  fi
}

on_error() {
  local exit_code=$?
  cleanup_tmp
  echo ""
  echo "=================================================================="
  echo "GAGAL pada proses deploy (exit code: $exit_code)."
  echo "Aplikasi tetap berada dalam mode maintenance agar data aman."
  echo "Commit sebelum deploy : $PREV_SHA"
  echo "Log aplikasi          : $APP_DIR/storage/logs/laravel.log"
  echo "Setelah diperbaiki, jalankan: $PHP artisan up"
  echo "=================================================================="
  exit "$exit_code"
}
trap on_error ERR
trap cleanup_tmp EXIT

echo "==> [2/9] Mengaktifkan mode maintenance"
"$PHP" artisan down --retry=60 --refresh=15 || true

echo "==> [3/9] Backup basis data pra-deploy"
if [[ "$SKIP_BACKUP" == "1" ]]; then
  echo "    Dilewati (SKIP_BACKUP=1)."
else
  DB_CONN="$("$PHP" -r '
    $lines = file(".env", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $val = "mysql";
    foreach ($lines as $line) {
      $line = trim($line);
      if (str_starts_with($line, "DB_CONNECTION=")) {
        $val = trim(substr($line, 14), " \"'\''");
      }
    }
    echo $val;
  ')"

  if [[ "$DB_CONN" == "mysql" || "$DB_CONN" == "mariadb" ]] && command -v mysqldump >/dev/null 2>&1; then
    umask 077
    mkdir -p "$BACKUP_DIR"
    BACKUP_FILE="$BACKUP_DIR/db-predeploy-$(date +%Y%m%d-%H%M%S)-${PREV_SHA:0:7}.sql.gz"
    CNF_TMP="$(mktemp)"
    chmod 600 "$CNF_TMP"

    "$PHP" -r '
      $target = $argv[1];
      $env = [];
      foreach (file(".env", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === "" || str_starts_with($line, "#") || !str_contains($line, "=")) continue;
        [$k, $v] = explode("=", $line, 2);
        $v = trim($v);
        if ((str_starts_with($v, "\"") && str_ends_with($v, "\"")) || (str_starts_with($v, "'\''") && str_ends_with($v, "'\''"))) {
          $v = substr($v, 1, -1);
        }
        $env[trim($k)] = $v;
      }
      $host = $env["DB_HOST"] ?? "127.0.0.1";
      $port = $env["DB_PORT"] ?? "3306";
      $user = $env["DB_USERNAME"] ?? "";
      $pass = $env["DB_PASSWORD"] ?? "";
      $escape = fn(string $s): string => "\"" . str_replace(["\\", "\""], ["\\\\", "\\\""], $s) . "\"";
      $content = "[client]\nhost={$host}\nport={$port}\nuser={$user}\npassword=" . $escape($pass) . "\n";
      file_put_contents($target, $content);
    ' "$CNF_TMP"

    DB_NAME="$("$PHP" -r '
      foreach (file(".env", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if (str_starts_with($line, "DB_DATABASE=")) {
          echo trim(substr($line, 12), " \"'\''");
          break;
        }
      }
    ')"

    echo "    Menyimpan dump ke $BACKUP_FILE ..."
    mysqldump --defaults-extra-file="$CNF_TMP" --single-transaction --routines --triggers --quick "$DB_NAME" | gzip -9 > "$BACKUP_FILE"
    rm -f "$CNF_TMP"
    CNF_TMP=""
    echo "    Backup selesai."
  else
    echo "    Catatan: mysqldump tidak tersedia atau DB_CONNECTION=$DB_CONN; pastikan sudah backup DB manual sebelum lanjut."
  fi
fi

echo "==> [4/9] Menarik kode terbaru dari origin/$BRANCH (fast-forward only)"
git fetch origin "$BRANCH"
git pull --ff-only origin "$BRANCH"

echo "==> [5/9] Memasang dependensi Composer produksi"
"$PHP" "$COMPOSER_BIN" install --no-dev --optimize-autoloader --no-interaction

echo "==> [6/9] Membersihkan sisa dev & cache lama, lalu migrasi aditif"
rm -f public/hot
if [[ ! -e public/storage ]]; then
  "$PHP" artisan storage:link
fi
"$PHP" artisan optimize:clear
"$PHP" artisan migrate --force

echo "==> [7/9] Membangun aset frontend (Vite)"
NEW_LOCK_HASH=""
if [[ -f package-lock.json ]]; then
  NEW_LOCK_HASH="$(sha256sum package-lock.json | awk '{print $1}')"
fi
if [[ ! -d node_modules || "$PREV_LOCK_HASH" != "$NEW_LOCK_HASH" ]]; then
  echo "    package-lock.json berubah atau node_modules belum ada -> menjalankan npm ci"
  npm ci --no-audit --no-fund
fi
npm run build

echo "==> [8/9] Membangun ulang cache & me-restart worker queue"
"$PHP" artisan optimize
"$PHP" artisan queue:restart

echo "==> [9/9] Pemeriksaan kesiapan produksi & membuka aplikasi kembali"
PERIKSA_OK=1
if ! "$PHP" artisan produksi:periksa; then
  PERIKSA_OK=0
  echo ""
  echo "PERINGATAN: Beberapa indikator produksi:periksa belum lulus. Tinjau tabel di atas segera."
fi

"$PHP" artisan up
trap - ERR

NEW_SHA="$(git rev-parse HEAD)"
echo ""
echo "=================================================================="
echo "Deploy selesai: $PREV_SHA -> $NEW_SHA"
if [[ "$PERIKSA_OK" == "0" ]]; then
  echo "Status produksi:periksa: PERLU TINJAUAN (cek peringatan di atas)."
else
  echo "Status produksi:periksa: LULUS."
fi
echo "=================================================================="
