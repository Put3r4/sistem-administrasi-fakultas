# Matriks Uji Ringkas FRS (Pra-Produksi)

Dokumen ini merangkum cakupan uji otomatis dan smoke manual sebelum go-live. Bukan inventaris setiap tombol UI.

## Role × alur kritis

| Role | Alur kritis | Cakupan utama |
| --- | --- | --- |
| Guest | Login, register, reset password | Feature auth + rate limit |
| Mahasiswa | Ajukan layanan, revisi, unduh dokumen, peminjaman | Suite M5/M4 + validasi form |
| Dosen | Tugas verifikasi/persetujuan, 2FA | Feature dosen + policy |
| Admin Fakultas | Antrean, setujui/kembalikan revisi, terbitkan | Feature antrean + workflow |
| Super Admin | Master data, kelola akun, pengaturan | Feature master data + otorisasi |
| Pimpinan (Dekan/Wadek) | Persetujuan disposisi | Feature peran pimpinan |

## Suite otomatis

- PHPUnit Feature di `tests/Feature` (DB SQLite in-memory lewat `phpunit.xml`).
- Fake: mail, notification, HTTP, storage sesuai kebutuhan tiap tes.
- Gate pra-rilis: `php artisan test --compact` harus hijau.

## Smoke manual per role (wajib sebelum deploy)

1. Login tiap role → dasbor terbuka, idle timeout tampil.
2. Mahasiswa: buat 1 pengajuan layanan surat sampai terbit (atau sampai antrean).
3. Admin: buka antrean → Setujui / Kembalikan untuk Revisi.
4. Super Admin: buka 1 menu master data + kelola akun.
5. Cek mobile: login + 1 halaman dasbor.

## Di luar cakupan otomatis saat ini

- Uji browser penuh (Dusk/Playwright) semua tombol.
- SMTP sungguhan dan antrean Supervisor (ikut konfigurasi server).
