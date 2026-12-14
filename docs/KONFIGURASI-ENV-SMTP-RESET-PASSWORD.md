# Konfigurasi `.env` untuk SMTP & Reset Kata Sandi

Panduan ini mendukung **Pendekatan A**: pengguna meminta tautan reset ke **email yang sudah terdaftar** di sistem. Ini **bukan** login Google/OAuth dan **bukan** sinkronisasi akun Gmail.

Nilai di bawah adalah **contoh**. Sesuaikan host, port, kredensial, dan alamat pengirim dengan data SMTP yang Anda miliki (misalnya untuk subdomain `sprint.frs.uts.ac.id`). Tidak semua baris harus identik dengan contoh.

## Variabel wajib terkait pengiriman email reset

Salin blok berikut ke `.env` server (sprint/staging), lalu isi nilai yang benar:

```env
# URL publik aplikasi — dipakai untuk tautan di email reset
# Sesuaikan: lokal / sprint / produksi
APP_URL=https://sprint.frs.uts.ac.id

# --- Mail (SMTP) ---
# Lokal/dev tanpa SMTP: boleh tetap MAIL_MAILER=log (email hanya ke storage/logs)
# Sprint/produksi agar reset sampai ke inbox: smtp
MAIL_MAILER=smtp

# Host SMTP dari panel/kampus (sesuaikan; jangan salin buta)
MAIL_HOST=mail.contoh-kampus.ac.id

# Port umum: 587 (STARTTLS) atau 465 (SMTPS). Sesuaikan penyedia.
MAIL_PORT=587

# Kredensial akun SMTP (jangan commit ke Git)
MAIL_USERNAME=akun-smtp-anda
MAIL_PASSWORD=rahasia-smtp-anda

# Enkripsi transport (Laravel 11+):
# - null atau kosong + port 587 sering memakai STARTTLS otomatis tergantung server
# - "smtps" biasanya untuk port 465
# Sesuaikan dengan dokumentasi SMTP Anda
MAIL_SCHEME=null

# Alamat pengirim harus diizinkan oleh SMTP / SPF domain pengirim.
# Jika SMTP hanya untuk sprint, gunakan subdomain sprint — jangan paksa @frs.uts.ac.id
# bila server tidak berwenang mengirim atas nama domain itu.
MAIL_FROM_ADDRESS="noreply@sprint.frs.uts.ac.id"
MAIL_FROM_NAME="Sistem Administrasi FRS"

# Opsional: domain EHLO/HELO. Default mengikuti host dari APP_URL.
# MAIL_EHLO_DOMAIN=sprint.frs.uts.ac.id
```

### Ringkas makna variabel

| Variabel | Wajib untuk SMTP reset? | Keterangan |
|---|---|---|
| `APP_URL` | Ya | Basis URL tautan reset di email |
| `MAIL_MAILER` | Ya | `smtp` agar terkirim; `log` hanya untuk lokal |
| `MAIL_HOST` | Ya (smtp) | Host server SMTP |
| `MAIL_PORT` | Ya (smtp) | Biasanya `587` atau `465` |
| `MAIL_USERNAME` | Ya (smtp) | User SMTP |
| `MAIL_PASSWORD` | Ya (smtp) | Password SMTP |
| `MAIL_SCHEME` | Sesuaikan | `null` / `smtps` sesuai penyedia |
| `MAIL_FROM_ADDRESS` | Ya | Harus selaras izin kirim domain |
| `MAIL_FROM_NAME` | Disarankan | Nama tampilan pengirim |
| `MAIL_EHLO_DOMAIN` | Opsional | Override domain EHLO |

Broker reset (`password_reset_tokens`, masa berlaku token, throttle) sudah dikonfigurasi di `config/auth.php` — **tidak perlu** baris `.env` tambahan untuk itu kecuali Anda sengaja mengubah nama tabel lewat `AUTH_PASSWORD_RESET_TOKEN_TABLE`.

## Lingkungan lokal vs sprint

| Lingkungan | Saran |
|---|---|
| Lokal (Herd/XAMPP) | `MAIL_MAILER=log` aman; uji alur dengan `Notification::fake` / log |
| Sprint `sprint.frs.uts.ac.id` | `MAIL_MAILER=smtp` + kredensial subdomain |
| Produksi `frs.uts.ac.id` (nanti) | Sesuaikan `APP_URL` + `MAIL_FROM_*` + SPF/DKIM domain produksi |

## Checklist uji setelah mengubah `.env`

1. Jangan commit file `.env` (berisi rahasia).
2. Di server:
   ```bash
   php artisan config:clear
   # setelah nilai final di production/sprint:
   php artisan config:cache
   ```
3. Buka `/lupa-kata-sandi`, kirim permintaan dengan email akun uji yang valid.
4. Cek **inbox** dan folder **spam** penerima.
5. Pastikan tautan di email memakai host yang sama dengan `APP_URL` (mis. `https://sprint.frs.uts.ac.id/reset-kata-sandi/...`).
6. Selesaikan form password baru, lalu login dengan kata sandi baru.

## Catatan go-live ke `frs.uts.ac.id`

Ketika aplikasi pindah ke domain produksi:

- Perbarui `APP_URL=https://frs.uts.ac.id`
- Pastikan SMTP mengizinkan pengirim di domain produksi (atau tetap memakai subdomain pengirim yang sudah lolos SPF — kurang ideal untuk branding, tetapi secara teknis bisa)
- Uji ulang satu siklus lupa kata sandi end-to-end

## Yang tidak termasuk di sini

- Login dengan Google / OAuth
- Reset kata sandi oleh Super Admin (alur terpisah)
- Setup DNS SPF/DKIM di sisi kampus (prasyarat operasional di luar kode aplikasi)
