<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Super Admin Credentials
    |--------------------------------------------------------------------------
    |
    | Kredensial akun Super Admin awal hanya dari .env (SUPERADMIN_*).
    | Password tidak punya nilai bawaan; seeder menolak bila kosong.
    | Di production password wajib minimal 14 karakter.
    |
    */

    'superadmin' => [
        'nama' => env('SUPERADMIN_NAMA', 'Super Admin FRS'),
        'email' => env('SUPERADMIN_EMAIL', 'superadmin@frs.test'),
        'password' => env('SUPERADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Kata Sandi Akun Dummy / Seeder Demo
    |--------------------------------------------------------------------------
    |
    | Digunakan saat mengisi akun dummy (misalnya Kepala Lab) di lingkungan
    | non-produksi. Bila kosong, seeder akan memakai kata sandi demo standar.
    |
    */

    'dummy_password' => env('FRS_DUMMY_PASSWORD'),

    /*
    |--------------------------------------------------------------------------
    | Masa Berlaku Akun Pengguna (Tahun)
    |--------------------------------------------------------------------------
    |
    | Menentukan durasi masa aktif akun sejak dibuat atau diperpanjang.
    | Akun Super Admin tidak terikat dengan masa berlaku ini.
    |
    */

    'masa_berlaku_tahun' => (int) env('FRS_MASA_BERLAKU_TAHUN', 4),

    /*
    |--------------------------------------------------------------------------
    | Kebijakan Dua Langkah (2FA / TOTP)
    |--------------------------------------------------------------------------
    |
    | Menentukan apakah autentikasi dua langkah diwajibkan untuk seluruh akun.
    |
    */

    'dua_faktor_wajib' => (bool) env('FRS_2FA_WAJIB', false),

    /*
    |--------------------------------------------------------------------------
    | Operasional Sarana & Prasarana (M4)
    |--------------------------------------------------------------------------
    |
    | Konfigurasi operasional peminjaman ruangan, jam operasional WITA,
    | serta batas durasi peminjaman.
    |
    */

    'sarpras' => [
        'jam_buka' => env('FRS_SARPRAS_JAM_BUKA', '05:00'),
        'jam_tutup' => env('FRS_SARPRAS_JAM_TUTUP', '18:00'),
        'durasi_maksimal_menit' => env('FRS_SARPRAS_DURASI_MAX') !== null && env('FRS_SARPRAS_DURASI_MAX') !== ''
            ? (int) env('FRS_SARPRAS_DURASI_MAX')
            : null,
        'durasi_minimal_menit' => (int) env('FRS_SARPRAS_DURASI_MIN', 30),
        'batas_hari_reservasi' => env('FRS_SARPRAS_BATAS_HARI') ? (int) env('FRS_SARPRAS_BATAS_HARI') : null,
        'otomasi_tutup_kedaluwarsa' => (bool) env('FRS_SARPRAS_TUTUP_KEDALUWARSA', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pengaturan Layanan Status Akademik (M5-4)
    |--------------------------------------------------------------------------
    |
    | Batas maksimal akumulasi semester cuti akademik adalah 2 semester
    | (default: 2). Biaya registrasi cuti sebesar 25% dari SPP.
    |
    */

    'akademik' => [
        'batas_maksimal_semester_cuti' => env('FRS_BATAS_SEMESTER_CUTI') !== null
            ? (int) env('FRS_BATAS_SEMESTER_CUTI')
            : 2,
        'biaya_registrasi_cuti_persen' => (int) env('FRS_BIAYA_REGISTRASI_CUTI_PERSEN', 25),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pengaturan Layanan Turnitin (M5-5)
    |--------------------------------------------------------------------------
    |
    | Ambang batas kemiripan maksimal untuk dinyatakan lolos (bawaan 25%).
    | Kategori kemiripan:
    |   0-25%   : Tidak Terindikasi Plagiat (Lolos)
    |   26-49%  : Revisi Minor (Tidak Lolos)
    |   50-74%  : Revisi Mayor (Tidak Lolos)
    |   75-100% : Revisi Total (Tidak Lolos)
    |
    */

    'turnitin' => [
        'ambang_batas_lolos' => (int) env('FRS_TURNITIN_AMBANG_BATAS_LOLOS', 25),
    ],

    /*
    |--------------------------------------------------------------------------
    | Retensi Arsip Berkas Digital (UU PDP & Kebijakan Fakultas)
    |--------------------------------------------------------------------------
    |
    | Menentukan batas masa simpan arsip berkas sensitif dan dokumen dinas (tahun).
    |
    */

    'arsip' => [
        'masa_retensi_tahun' => (int) env('FRS_ARSIP_RETENSI_TAHUN', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Kebijakan Keamanan Sesi & Auto-Logout Idle
    |--------------------------------------------------------------------------
    |
    | Mengatur batas tidak aktif (idle timeout) berbeda per kelompok peran:
    | - Mahasiswa (& akun belum aktif): 5 menit (4 mnt hening + 60 dtk peringatan)
    | - Dosen, Admin Fakultas, Dekan, Wakil Dekan, Super Admin: 10 menit
    | - Ingat Saya (Remember Me): dikecualikan dari modal idle selama 7 hari
    |
    */

    'sesi_keamanan' => [
        'idle_mahasiswa_menit' => (int) env('FRS_IDLE_MAHASISWA_MENIT', 5),
        'idle_staf_menit' => (int) env('FRS_IDLE_STAF_MENIT', 10),
        'peringatan_detik' => (int) env('FRS_PERINGATAN_SESI_DETIK', 60),
        'heartbeat_aktif_detik' => (int) env('FRS_HEARTBEAT_AKTIF_DETIK', 60),
        'heartbeat_ingat_saya_detik' => (int) env('FRS_HEARTBEAT_INGAT_SAYA_DETIK', 120),
        'ingat_saya_hari' => (int) env('FRS_INGAT_SAYA_HARI', 7),
    ],

    /*
    |--------------------------------------------------------------------------
    | Reverse Proxy Terpercaya (HTTPS / TLS Termination)
    |--------------------------------------------------------------------------
    |
    | Daftar IP reverse proxy (Nginx/Cloudflare) yang dipercaya mengirim header
    | X-Forwarded-Proto/For agar deteksi HTTPS dan HSTS bekerja tepat.
    |
    */

    'trusted_proxies' => env('TRUSTED_PROXIES', '127.0.0.1,::1'),

    /*
    |--------------------------------------------------------------------------
    | Domain Email Resmi Kampus untuk Pendaftaran & Ubah Email Dosen
    |--------------------------------------------------------------------------
    |
    | Dipakai untuk validasi pendaftaran akun dosen baru dan perubahan email dosen.
    | Akun dosen aktif yang sudah terdaftar sebelumnya tidak diblokir saat login.
    |
    */

    'domain_email_dosen' => array_values(array_filter(array_map(
        fn (string $domain): string => mb_strtolower(trim($domain)),
        explode(',', (string) env('FRS_DOMAIN_EMAIL_DOSEN', 'uts.ac.id'))
    ))),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Web Push Notification (VAPID)
    |--------------------------------------------------------------------------
    |
    | Aktif secara opt-in per perangkat bila VAPID_PUBLIC_KEY dan VAPID_PRIVATE_KEY
    | sudah dikonfigurasi. Jalankan `php artisan push:generate-vapid` untuk membuat kunci.
    |
    */

    'web_push' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', env('APP_URL', 'mailto:admin@frs.uts.ac.id')),
    ],

];
