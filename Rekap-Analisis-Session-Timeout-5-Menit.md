# Rekap Analisis — Keamanan Timeout Login 5 Menit (Auto Logout)

**Sistem:** SIAS Informatika UTS (Laravel 13, Livewire 4, PHP 8.3+)  
**Tanggal analisis:** 2 Desember 2026  
**Bahasa:** Indonesia  
**Metode:** Review kode statis (login, session config, route, middleware, Blade/JS, dan test) — bukan pentest dinamis  
**Kesimpulan singkat:** Batas 5 menit adalah *idle timeout* (5 menit **tanpa aktivitas**, bukan 5 menit sejak login), ditegakkan 2 lapis: server Laravel (`SESSION_LIFETIME=5`) + modal peringatan di browser (4 menit hening + 60 detik hitung mundur). Pengguna dengan **Remember Me aktif (7 hari) sengaja dikecualikan** dari modal. Desainnya sudah *defense in depth* dan cukup kuat untuk komputer bersama/lab kampus, dengan catatan utama: (1) `.env.example` masih 120 menit dan tidak sinkron, (2) Remember Me menonaktifkan idle timeout selama 7 hari, (3) belum ada *absolute timeout* (batas maksimal sesi), dan (4) cakupan test untuk logika timer JS masih kosong.

---

## Daftar Isi

- [1. Ringkasan Eksekutif](#1-ringkasan-eksekutif)
- [2. Ruang Lingkup & Metode](#2-ruang-lingkup--metode)
- [3. Cara Kerja Saat Ini](#3-cara-kerja-saat-ini)
- [4. Konfigurasi Terkait](#4-konfigurasi-terkait)
- [5. Analisis Keamanan](#5-analisis-keamanan)
- [6. Pengujian yang Sudah Ada & Celahnya](#6-pengujian-yang-sudah-ada--celahnya)
- [7. Rekomendasi Prioritas](#7-rekomendasi-prioritas)
- [8. Kesimpulan](#8-kesimpulan)
- [Lampiran A — Bukti File & Baris](#lampiran-a--bukti-file--baris)
- [Lampiran B — Diagram Alur](#lampiran-b--diagram-alur)

---

## 1. Ringkasan Eksekutif

| Aspek | Temuan |
|---|---|
| **Arti "5 menit"** | *Idle timeout*: jika pengguna **tidak berinteraksi** (mouse/keyboard/scroll/touch) selama 5 menit, sesi diakhiri otomatis. Jika masih aktif, sesi **terus diperpanjang** — bukan logout paksa 5 menit setelah login. |
| **Lapis 1 — Server (penegak utama)** | `SESSION_LIFETIME=5` menit di `.env` lokal + default `config/session.php` juga 5. Setiap request (termasuk *heartbeat*) menggeser jendela idle. Jika 5 menit tanpa request apa pun, sesi Laravel habis dan user harus login ulang. Ini tetap berlaku meski JS dimatikan. |
| **Lapis 2 — Browser (peringatan & UX)** | Komponen `<x-session-timeout-modal />` di layout portal: setelah **240 detik (4 mnt) hening** → modal peringatan muncul dengan hitung mundur **60 detik** → jika tidak diklik *Tetap Masuk*, browser memanggil `POST /logout?reason=timeout` lalu kembali ke `/login` dengan pesan *“Sesi Anda telah berakhir karena tidak ada aktivitas selama 5 menit…”*. Total 240 + 60 = **300 detik / 5 menit**. |
| **Pengecualian** | Jika login dengan **Remember Me** (`remember_me_active` / cookie *recaller*), modal **tidak ditampilkan**. Sesi mengikuti *remember token* **7 hari (10.080 menit)**. Ini kebijakan "Opsi 1" yang tertulis di kode: perangkat pribadi boleh lama, komputer umum wajib 5 menit. |
| **Penutup tutup browser** | `.env` lokal: `SESSION_EXPIRE_ON_CLOSE=true` → cookie sesi hilang saat browser ditutup. |
| **Penilaian umum** | **Kuat untuk skenario utama** (mencegah sesi tertinggal terbuka di komputer umum). Risiko sisa terkonsentrasi pada konfigurasi deploy (`.env.example` = 120 mnt) dan Remember Me 7 hari tanpa batas absolut. |

> **Klarifikasi terhadap persepsi umum:** teks modal dan pesan logout menyebut "5 menit", tetapi mekanisme sebenarnya terdiri dari **4 menit hening → 60 detik peringatan → logout**. Angka 5 menit adalah totalnya.

---

## 2. Ruang Lingkup & Metode

**Yang direview:**

1. Proses login Livewire (`Auth\Login`), logout (`routes/web.php`), dan heartbeat (`session.keep-alive`).
2. Konfigurasi sesi & auth (`config/session.php`, `config/auth.php`, `.env`, `.env.example`).
3. Komponen modal timeout (`session-timeout-modal.blade.php`), layout portal/guest, dan JS penanganan 419 (`session-expired.js`).
4. Remember Me (durasi 7 hari, event `Login`, deteksi `viaRemember`/`getRecallerName`).
5. Kontrol pendukung: regenerasi sesi, CSRF/419, `NoStoreGuestPages`, `SecurityHeaders`, rate limiter login, dan pemutusan push subscription saat logout.
6. Test terkait: `AuthTest`, `LoginFlowReproductionTest`, dan test keamanan header.

**Yang tidak dilakukan:** pengujian dinamis di browser (timer 5 menit tidak dijalankan langsung), pentest, atau pengukuran beban. Rekomendasi bersifat hasil bedah kode.

---

## 3. Cara Kerja Saat Ini

### 3.1 Saat Login

- Login dilakukan lewat komponen Livewire `App\Livewire\Auth\Login` (`email` + `password`, opsional `remember`).
- Sebelum autentikasi: validasi, *rate limiter* (maks. 5 percobaan per `email|IP`, 20 per IP; di `testing` dilonggarkan), pesan error seragam *“Email atau password salah.”* untuk mencegah *account enumeration*, dan pengecekan status akun (`nonaktif` ditolak).
- Saat sukses: `Auth::login($user, $remember)` **dilanjutkan `session()->regenerate()`** (anti *session fixation*). Jika `remember` dicentang, ditandai `session(['remember_me_active' => true])` dan durasi *recaller* diatur **7 hari** lewat `setRememberDuration(60*24*7)` — diatur ganda di `Login.php` dan `AppServiceProvider` (event `Login` juga menandai flag yang sama saat auto-login via *remember token*).
- Setelah itu pengguna diarahkan per peran (superadmin/kaprodi/sekpro/mahasiswa) ke dashboard masing-masing. Layout `portal.blade.php` kemudian me-render `<x-session-timeout-modal />` (hanya di area terautentikasi; layout `guest` untuk `/login` tidak memuat modal, tetapi membersihkan sinyal logout lama dari `localStorage`).

### 3.2 Perlindungan 2 Lapis Setelah Login

**Lapis server (Laravel session):**

- Guard `web` memakai driver `session` dengan model `Pengguna`. Cookie sesi bernama `{slug(APP_NAME)}-session`, `httpOnly=true`, `sameSite=lax`, `secure` otomatis `true` di `production`.
- `lifetime = 5` menit berarti jendela *idle* bergeser setiap request. Request apa pun (navigasi, Livewire, atau `GET /session-keep-alive`) memperbarui timestamp sesi di server.
- *Garbage collection* sesi lama memakai lotre `[2, 100]` (2% request membersihkan sesi kedaluwarsa).

**Lapis browser (Alpine.js di modal):**

```text
Mulai: localStorage['sias_last_active'] = sekarang, idleSeconds = 0
Setiap 1 detik (setInterval):
  idleSeconds = (sekarang - sias_last_active) / 1000
  Jika idle < 240s dan sudah >60 detik sejak heartbeat terakhir:
      GET /session-keep-alive   (menjaga sesi server tetap segar)
  Jika idle >= 240s:
      tampilkan modal, countdown = 60 - (idle - 240)
      Jika countdown <= 0 → performLogout()
Aktivitas (mousemove/mousedown/keydown/scroll/touchstart/wheel, throttle 1 detik):
  Jika modal belum tampil → sias_last_active = sekarang → idle kembali 0
```

Detail penting:

- **Sinkronisasi antar-tab:** event `storage` membuat semua tab berbagi `sias_last_active`; jika satu tab memicu logout, tab lain menerima `sias_session_logout_trigger` dan diarahkan ke `/login` tanpa submit ulang.
- **Sinkronisasi fokus tab:** `visibilitychange` + `focus` menghitung ulang selisih waktu saat pengguna kembali ke tab yang sempat di-background.
- **Tombol modal:** *Tetap Masuk* (`stayLoggedIn()`) me-reset timestamp lokal + ping server; *Keluar Sekarang* (`logoutNow()`) langsung `performLogout()`.
- **`performLogout()`:** menandai tab lain, lalu `fetch POST /logout?reason=timeout` dengan header CSRF + `Accept: application/json`, lalu `window.location = /login`. Dipilih `fetch` asinkron agar tidak memicu halaman error 419.
- **Cabang Remember Me:** `@else` pada komponen yang sama tidak menampilkan modal; hanya heartbeat pasif setiap ≥120 detik saat ada interaksi, agar sesi server tidak kedaluwarsa diam-diam.

Lihat [Lampiran B](#lampiran-b--diagram-alur) untuk diagram alur lengkap.

### 3.3 Timeline (Sesi Normal, Tanpa Remember Me)

| Waktu sejak aktivitas terakhir | Kondisi |
|---|---|
| 0 – 240 detik (0–4 mnt) | Sesi aktif; heartbeat 60 detik menjaga sesi server; modal tersembunyi. |
| 240 detik (tepat 4 mnt) | Modal *“Peringatan Batas Waktu Sesi”* muncul; hitung mundur 01:00 berjalan. |
| 240 – 300 detik | Pengguna masih bisa klik *Tetap Masuk* (perpanjang sesi) atau *Keluar Sekarang*. |
| ≥ 300 detik (5 mnt) | `performLogout()` otomatis → server `Auth::logout()` + `invalidate()` + `regenerateToken()` → redirect `/login` + flash *warning* 5 menit. |

**Jika aktivitas kembali sebelum 300 detik:** `idleSeconds` kembali 0, modal hilang, countdown kembali 60 — timer mulai dari nol lagi.

### 3.4 Logout Server-Side

Route `POST /logout` (di dalam grup `auth` + `wajib.ganti.password`):

1. Jika request membawa `endpoint` push, hapus *push subscription* milik user tersebut.
2. `Auth::logout()` → `session()->invalidate()` → `session()->regenerateToken()` (sesi lama tidak bisa dipakai lagi; token CSRF baru untuk sesi berikutnya).
3. Jika `reason=timeout`, flash *warning* *“tidak ada aktivitas selama 5 menit”* yang dirender di halaman login.
4. Respons JSON (`expectsJson`) atau redirect ke `/login`.

**Jaring pengaman kedua — error 419:** jika sesi/CSRF benar-benar kedaluwarsa sebelum modal sempat bertindak (mis. tab lama, JS nonaktif, atau request Livewire setelah sesi habis), `bootstrap/app.php` menangani `TokenMismatchException` (JSON/Livewire → 419; browser biasa → redirect login + warning), dan `resources/js/session-expired.js` menampilkan overlay *“Sesi Berakhir”* lalu mengarahkan ke `/login` (maks. 1,5 detik). Halaman guest (`/login`, `/register`, `/lupa-password`) juga dilindungi header `no-store` oleh `NoStoreGuestPages` agar browser tidak menyajikan token CSRF usang dari cache/bfcache.

---

## 4. Konfigurasi Terkait

| Kunci | Nilai saat ini | Sumber | Keterangan |
|---|---|---|---|
| `SESSION_LIFETIME` | **5** (menit) | `.env` lokal; default `config/session.php` juga 5 | Ini sumber angka "5 menit" di server. |
| `SESSION_LIFETIME` (contoh) | **120** | `.env.example` | **Tidak sinkron** — deploy baru dari contoh dapat 120 mnt (lihat Temuan F-01). |
| `SESSION_DRIVER` | `file` (lokal) vs `database` (contoh) | `.env` / `.env.example` | File = sesi di disk (`storage/framework/sessions`); database lebih baik untuk produksi/multi-server. |
| `SESSION_EXPIRE_ON_CLOSE` | `true` (lokal); default `false`; tidak ada di contoh | `.env` / `config/session.php` | `true` → cookie sesi (bukan persisten) hilang saat browser ditutup. |
| `SESSION_ENCRYPT` | `false` (lokal); default & contoh `true` | `.env` / `config/session.php` | Lokal tidak terenkripsi; **wajib `true` di produksi** (sudah dicatat di `audit_keamanan.md`). |
| `SESSION_SECURE_COOKIE` | default `APP_ENV === 'production'` | `config/session.php` | Cookie hanya via HTTPS di produksi. |
| `SESSION_HTTP_ONLY` / `SAME_SITE` | `true` / `lax` | `config/session.php` | Anti pencurian via JS & mitigasi CSRF dasar. |
| `SESSION_COOKIE` | `{slug(APP_NAME)}-session` | `config/session.php` | Nama default Laravel yang disesuaikan. |
| `SESSION` lottery (GC) | `[2, 100]` | `config/session.php` | Pembersihan sesi kedaluwarsa 2% request. |
| Guard `web` | driver `session`, provider Eloquent `Pengguna` | `config/auth.php` | Autentikasi web berbasis sesi; API memakai Sanctum terpisah. |
| Remember duration | **7 hari (10.080 mnt)** | `Auth\Login` + `AppServiceProvider` | Berlaku hanya jika *Remember Me* dicentang. |
| `password_timeout` | 10800 detik (3 jam) | `config/auth.php` | Konfirmasi ulang password; tidak terkait langsung dengan idle 5 menit. |
| Rate limiter login | 5x per `email\|IP`, 20x per IP (menit) | `Auth\Login` + `AppServiceProvider` | Menahan *brute force* login; bukan timer sesi. |

> **Catatan penting:** `lifetime` Laravel adalah batas *idle*, bukan batas absolut. Selama ada request (termasuk heartbeat yang sah), sesi dapat hidup jauh melebihi 5 menit. Ini perilaku yang disengaja agar pengguna aktif tidak terputus.

---

## 5. Analisis Keamanan

### 5.1 Kekuatan (Yang Sudah Bagus)

1. **Defense in depth.** Server + browser saling menutup celah: browser memberi pengalaman yang baik (peringatan, bukan logout mendadak), server tetap menegakkan walau JS dimatikan/direkayasa.
2. **Idle, bukan absolut — seimbang keamanan & kenyamanan.** Pengguna yang sedang mengisi form, mengetik, atau scroll tidak terputus karena aktivitas me-reset timer dan heartbeat 60 detik menjaga sesi server. Ini lebih baik daripada logout paksa 5 menit sejak login.
3. **Anti session fixation & pembersihan menyeluruh.** `session()->regenerate()` saat login; `invalidate()` + `regenerateToken()` saat logout; hapus push subscription terkait endpoint.
4. **Proteksi komputer bersama.** `expire_on_close=true` (lokal), halaman login `no-store`, dan peringatan eksplisit pada checkbox *Remember Me* (“Jangan aktifkan jika menggunakan komputer umum atau lab kampus”) mengurangi risiko sesi tertinggal.
5. **Ketidakaktifan ditangani lintas tab & fokus.** Sinkron `storage`/`visibilitychange`/`focus` mencegah satu tab "terlupa" sementara tab lain sudah logout.
6. **Kontrol pendukung matang.** Rate limiter login + pesan error seragam (anti-enumerasi), CSRF + penanganan 419 yang anggun, `SecurityHeaders` global (CSP, HSTS di produksi, `nosniff`, `SAMEORIGIN`, dll.), dan persistent middleware Livewire (`akun.aktif`, `role`, dsb.).
7. **Dapat diuji sebagian.** Ada test otomatis untuk heartbeat (auth/guest), flash timeout, dan Remember Me 7 hari (lihat §6).

### 5.2 Temuan Risiko

| ID | Temuan | Dampak | Tingkat* |
|---|---|---|---|
| **F-01** | **Drift konfigurasi `.env.example`:** `SESSION_LIFETIME=120`, driver `database`, tanpa `SESSION_EXPIRE_ON_CLOSE`. Jika server produksi disiapkan dari contoh tanpa override, penegakan server menjadi 120 mnt sementara modal tetap 5 mnt — pengguna JS-nonaktif atau tab yang JS-nya gagal bisa sesi 120 mnt; di sisi lain, keamanan ≠ dokumentasi. | Sesi idle jauh lebih lama dari yang dimaksud; inkonsistensi audit. | **Sedang–Tinggi** |
| **F-02** | **Remember Me (7 hari) sepenuhnya menonaktifkan idle timeout.** Cookie *recaller* dapat mengautentikasi ulang otomatis walau sesi 5 mnt habis; tidak ada modal, tidak ada batas absolut. Jika pengguna centang "Remember me" di komputer umum atau cookie recaller dicuri, jendela penyalahgunaan hingga 7 hari. Mitigasi saat ini hanya peringatan tooltip di checkbox. | Akses persisten tanpa kehadiran pengguna; risiko tertinggi pada perangkat bersama. | **Sedang** (disesuaikan dengan kebijakan "Opsi 1", tetapi wajib dipahami pengguna) |
| **F-03** | **Tidak ada batas absolut sesi.** Sesi dapat diperpanjang tanpa henti selama ada aktivitas/heartbeat sah (mis. laptop menyala semalaman dengan skrip yang menggerakkan mouse). Tidak ada misalnya "paksa login ulang tiap 8 jam". | Sesi sangat panjang untuk pengguna aktif terus-menerus; sulit deteksi anomali. | **Sedang–Rendah** |
| **F-04** | **Timer & heartbeat sepenuhnya di sisi klien, `localStorage` bukan `httpOnly`.** XSS (jika ada) atau JS yang direkayasa dapat me-reset `sias_last_active` atau memanggil heartbeat terus-menerus. Server tetap menjadi penegak akhir, **tetapi hanya sekuat `SESSION_LIFETIME` server** (kembali ke F-01). | Bypass peringatan; sesi dipertahankan paksa. | **Rendah–Sedang** |
| **F-05** | **Tidak ada throttle pada `GET /session-keep-alive` dan `POST /logout`.** Endpoint ringan, tetapi bisa di-flood untuk menggerakkan timestamp sesi atau membebani server. | Potensi DoS ringan / penyalahgunaan sesi. | **Rendah** |
| **F-06** | **`SESSION_ENCRYPT=false` + driver `file` di `.env` lokal.** Data sesi (termasuk `remember_me_active`, `active_role`) tersimpan plaintext di disk. Aman untuk dev, tetapi berbahaya jika pola ini terbawa ke produksi. | Kebocoran data sesi jika disk/file bocor. | **Rendah (lokal) / Tinggi (jika ke produksi)** |
| **F-07** | **Satu kebijakan untuk semua peran.** Superadmin/Kaprodi (hak besar) mendapatkan idle yang sama dengan mahasiswa (5 mnt). Tidak ada diferensiasi (mis. peran istimewa lebih ketat atau lebih longgar dengan alasan). | Bisa terlalu ketat (ganggu pekerjaan panjang) atau terlalu longgar untuk akun istimewa, tergantung sudut pandang. | **Rendah** |
| **F-08** | **Aksesibilitas modal terbatas.** Modal punya `role="dialog"`/`aria-modal`, tetapi tidak terlihat *focus trap* / pengembalian fokus; pengguna keyboard/screen reader mungkin tidak terarah ke hitung mundur. | UX & aksesibilitas, bukan keamanan langsung. | **Info** |

*\*Tingkat bersifat estimasi dari review statis untuk konteks SIAS (sistem akademik, banyak komputer bersama). Bukan skor CVSS.*

### 5.3 Pemetaan ke Praktik Baik (OWASP Session Management)

| Prinsip | Status | Catatan |
|---|---|---|
| Idle timeout singkat (5 mnt) jelas & ditegakkan server | ✅ Sesuai (di `.env` lokal) | Rapuh karena F-01 (contoh 120). |
| Peringatan sebelum logout | ✅ Sesuai | 60 detik + modal; bagus. |
| Regenerasi ID sesi saat login/logout | ✅ Sesuai | `regenerate()` / `invalidate()` + `regenerateToken()`. |
| Cookie `Secure`, `HttpOnly`, `SameSite` | ✅ di produksi | `httpOnly`+`lax` selalu; `secure` di production. |
| Enkripsi data sesi | ⚠️ Sebagian | Default `true`, lokal `false` (F-06). |
| Expire saat browser ditutup | ⚠️ Sebagian | `true` di lokal; default `false`, contoh tidak menyebut (F-01). |
| Batas absolut sesi / re-auth berkala | ❌ Belum ada | F-03. |
| Remember Me dengan masa terbatas & peringatan | ⚠️ Ada, tetapi 7 hari panjang | F-02; pertimbangkan 1–2 hari atau re-auth untuk aksi sensitif. |
| Invalidasi sesi di server saat logout | ✅ Sesuai | Termasuk hapus push subscription. |
| Anti fixation / anti hijack dasar | ✅ Sesuai | Regenerasi + CSRF + header. |

---

## 6. Pengujian yang Sudah Ada & Celahnya

**Sudah diuji (otomatis):**

- `AuthTest::test_authenticated_user_can_access_session_keep_alive` — heartbeat 200 + `status: alive` untuk user terautentikasi.
- `AuthTest::test_guest_cannot_access_session_keep_alive` — guest ditolak 401.
- `AuthTest::test_logout_with_timeout_reason_flashes_warning_message` — `POST /logout?reason=timeout` mengredirect ke login, flash warning 5 menit, dan `assertGuest()`.
- `AuthTest::test_login_with_remember_me_sets_7_day_duration_and_cookie` — Remember Me mengeset `remember_me_active` dan login sukses.
- `LoginFlowReproductionTest::test_login_logout_login_sequence_locally` — siklus login→logout→login.
- `LoginFlowReproductionTest::test_get_guest_form_pages_have_no_store_headers` — header anti-cache halaman guest.

**Belum teruji / perlu ditambah:**

1. Nilai konfigurasi `session.lifetime == 5` (mencegah drift `.env.example` — F-01).
2. Logika timer JS (240→60→logout), *Tetap Masuk*, sinkron antar-tab, dan cabang Remember Me yang **tidak** menampilkan modal.
3. Skenario JS nonaktif / heartbeat gagal: server harus tetap mengakhiri setelah idle (integration test dengan waktu yang dipercepat / `travel()`).
4. Aksesibilitas & fokus modal timeout.

> Uji timer JS paling baik dilakukan dengan test browser (mis. Playwright) atau unit test untuk fungsi murni; test PHP saat ini tidak masuk ke lapisan Alpine.js.

---

## 7. Rekomendasi Prioritas

### P0 — Wajib sebelum produksi (kecil, berdampak besar)

1. **Sinkronkan `.env.example` dengan kebijakan 5 menit:** `SESSION_LIFETIME=5`, `SESSION_EXPIRE_ON_CLOSE=true`, dan komentar eksplisit. Tambahkan test yang mengassert nilai ini.
2. **Kunci `.env` produksi:** `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, driver `database` (atau Redis bila skala bertambah), `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`. Verifikasi dengan `php artisan config:show session`.

### P1 — Perkuat penegakan

3. **Tambahkan throttle pada heartbeat & logout** (mis. `throttle:60,1` atau lebih longgar) untuk menutup F-05 tanpa mengganggu heartbeat 60 detik.
4. **Pertimbangkan batas absolut sesi** (mis. paksa login ulang setelah 8–12 jam aktivitas kontinu) — menutup F-03. Implementasi umum: simpan `session(['login_at' => now()])` saat login; middleware menolak jika melewati batas absolut.

### P2 — Kurangi Remember Me & perjelas kebijakan

5. **Perpendek Remember Me** (mis. 1–2 hari) atau terapkan re-autentikasi untuk aksi sensitif (ganti password, ekspor data, manajemen akun) meski Remember Me aktif.
6. **Dokumentasikan untuk pengguna:** banner/peringatan yang lebih tegas saat mencentang Remember Me di perangkat bersama; pertimbangkan deteksi "perangkat bersama" (mis. tidak menawarkan Remember Me sama sekali di subnet lab).
7. **Diferensiasi per peran (opsional):** pertimbangkan idle lebih singkat (mis. 3 mnt) untuk superadmin/kaprodi atau sebaliknya — putuskan secara eksplisit dan dokumentasikan, jangan implisit.

### P3 — Kualitas & pemeliharaan

8. **Tambah test browser untuk timer/modal** (Pest browser / Playwright) dan test konfigurasi (item 1 di §6).
9. **Perbaiki aksesibilitas modal:** *focus trap*, fokus awal ke *Tetap Masuk*, dan pengumuman hitung mundur untuk screen reader.
10. **Pantau & log (tanpa bocor data sensitif):** hitung frekuensi logout `reason=timeout` via `Log::warning/info` yang sudah tersanitasi (hindari log session ID/CSRF seperti yang pernah dibersihkan di `[TEMP-419]`), untuk memahami dampak UX.

---

## 8. Kesimpulan

- **Batas 5 menit bekerja sebagaimana dimaksud:** 5 menit *idle* (4 menit hening + 60 detik peringatan) → logout otomatis yang membersihkan sesi server secara menyeluruh, dengan pengaman 419 jika CSRF/sesi kedaluwarsa di tengah jalan.
- **Untuk komputer umum/lab kampus, ini sudah tepat.** Risiko terbesar bukan pada timer JS, melainkan pada **Remember Me 7 hari** yang menonaktifkan perlindungan ini dan pada **drift konfigurasi** (contoh 120 menit vs kebijakan 5 menit).
- **Langkah paling efisien:** sinkronkan `.env.example` + kunci `.env` produksi (P0), tambahkan throttle + batas absolut (P1), lalu perpendek/re-auth Remember Me (P2). Setelah itu, tambahkan test konfigurasi & browser agar kebijakan tidak diam-diam berubah lagi.

---

## Lampiran A — Bukti File & Baris

| # | Komponen | File | Bagian penting |
|---|---|---|---|
| A1 | Login + regenerasi sesi + Remember 7 hari | `app/Livewire/Auth/Login.php` | `Auth::login()`, `session()->regenerate()`, `setRememberDuration(60*24*7)`, `session(['remember_me_active' => true])` |
| A2 | Remember duration global + event Login | `app/Providers/AppServiceProvider.php` | `setRememberDuration(60*24*7)`, listener `Login` menandai `remember_me_active` & `active_role` |
| A3 | Heartbeat & logout (server) | `routes/web.php` | `GET /session-keep-alive` (grup `auth`), `POST /logout` (`Auth::logout`, `invalidate`, `regenerateToken`, flash `reason=timeout`) |
| A4 | Modal timeout 4+60 & cabang Remember Me | `resources/views/components/session-timeout-modal.blade.php` | `idleThreshold: 240`, `countdown: 60`, deteksi `remember_me_active`/`viaRemember`/`getRecallerName`, heartbeat 60 dtk / 120 dtk |
| A5 | Pemasangan modal di portal | `resources/views/layouts/portal.blade.php` | `<x-session-timeout-modal />` |
| A6 | Pembersihan sinyal di guest | `resources/views/layouts/guest.blade.php` | `localStorage.removeItem('sias_session_logout_trigger')` |
| A7 | Handler 419 (JS) | `resources/js/session-expired.js` | Overlay "Sesi Berakhir", hook Livewire `fail` 419, auto-reload ke `/login` |
| A8 | Handler 419 (server) | `bootstrap/app.php` | `TokenMismatchException` → JSON 419 atau redirect login + warning; log `[TEMP-419]` tersanitasi |
| A9 | Header anti-cache guest | `app/Http/Middleware/NoStoreGuestPages.php` | `Cache-Control: no-store, no-cache, must-revalidate` untuk GET guest |
| A10 | Security headers | `app/Http/Middleware/SecurityHeaders.php` | CSP, HSTS (produksi), `nosniff`, `SAMEORIGIN`, `Referrer-Policy`, `Permissions-Policy` |
| A11 | Config sesi | `config/session.php` | `lifetime = env('SESSION_LIFETIME', 5)`, `encrypt`, `secure`, `http_only`, `same_site`, `lottery` |
| A12 | Config auth | `config/auth.php` | Guard `web` (session), provider `Pengguna`, `password_timeout` |
| A13 | Nilai lokal | `.env` | `SESSION_DRIVER=file`, `SESSION_LIFETIME=5`, `SESSION_EXPIRE_ON_CLOSE=true`, `SESSION_ENCRYPT=false` |
| A14 | Nilai contoh | `.env.example` | `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`, `SESSION_ENCRYPT=true` |
| A15 | Test | `tests/Feature/AuthTest.php`, `tests/Feature/LoginFlowReproductionTest.php` | Lihat §6 |

---

## Lampiran B — Diagram Alur

### B.1 Sesi Normal (tanpa Remember Me)

```mermaid
flowchart TD
    A[Login sukses<br/>session.regenerate] --> B[Portal + modal init<br/>sias_last_active = sekarang]
    B --> C{Ada aktivitas?<br/>mousemove/keydown/scroll}
    C -->|Ya| B
    C -->|Tidak, idle < 240 dtk| D[Heartbeat 60 dtk<br/>GET /session-keep-alive]
    D --> C
    C -->|Tidak, idle ≥ 240 dtk| E[Modal peringatan 60 dtk]
    E -->|Klik Tetap Masuk| F[Reset timer + ping server]
    F --> B
    E -->|Klik Keluar / countdown habis| G[POST /logout?reason=timeout]
    G --> H[Auth::logout + invalidate<br/>+ regenerateToken]
    H --> I[Redirect /login + flash warning 5 menit]
    G -.->|JS nonaktif / gagal| J[Sesi server habis<br/>setelah 5 mnt idle]
    J --> K[Request berikut → 419 / redirect login]
```

### B.2 Sesi Remember Me (7 hari)

```mermaid
flowchart TD
    A[Login dengan Remember Me] --> B[remember_me_active = true<br/>recaller 7 hari]
    B --> C[Tidak tampilkan modal]
    C --> D[Saat ada interaksi<br/>heartbeat ≥120 dtk]
    D --> C
    C -.->|Sesi 5 mnt habis| E[Recaller mengautentikasi ulang otomatis]
    E --> C
```

---

*Dokumen ini merupakan rekap analisis statis per 2 Desember 2026. Jika kebijakan, versi framework, atau konfigurasi berubah, perbarui bagian §4–§5 dan tambahkan tanggal revisi.*
