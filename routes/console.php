<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal harian otomatis nonaktifkan akun yang telah kedaluwarsa (Zona WITA / Asia/Makassar)
Schedule::command('frs:nonaktifkan-akun-kedaluwarsa')
    ->dailyAt('00:01')
    ->timezone('Asia/Makassar');

// Jadwal mingguan pembersihan berkas draf yatim yang lebih tua dari 7 hari (WITA)
Schedule::command('frs:bersihkan-berkas-yatim --hari=7')
    ->weeklyOn(0, '02:00')
    ->timezone('Asia/Makassar');

// Jadwal harian otomatis pembatalan pengajuan yang kedaluwarsa revisi 30 hari (WITA)
Schedule::command('frs:periksa-kedaluwarsa-revisi')
    ->dailyAt('00:30')
    ->timezone('Asia/Makassar');

// Jadwal harian pengingat H-3 dan pembatalan otomatis pengajuan Menunggu TTD Luar melewati batas SLA (WITA)
Schedule::command('frs:periksa-kedaluwarsa-ttd-luar')
    ->dailyAt('00:40')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();

// Jadwal harian pemangkasan file fisik kedaluwarsa (menjaga metadata QR) dan penghapusan penuh draf terbengkalai (WITA)
Schedule::command('frs:bersihkan-retensi-kedaluwarsa')
    ->dailyAt('02:30')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();

// Jadwal harian otomasi keterlambatan peminjaman inventaris (Pukul 08.00 WITA, anti tumpang tindih)
Schedule::command('peminjaman:cek-terlambat')
    ->dailyAt('08:00')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();

// Jadwal harian otomasi penutupan status reservasi ruangan & kedaluwarsa (Pukul 08.00 WITA, anti tumpang tindih)
Schedule::command('peminjaman:tutup-status')
    ->dailyAt('08:00')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();

// Jadwal harian rekonsiliasi stok fisik inventaris (Pukul 01.00 WITA, anti tumpang tindih)
Schedule::command('peminjaman:rekonsiliasi-stok --terapkan')
    ->dailyAt('01:00')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();

// Jadwal harian penutupan otomatis tagihan mahasiswa melewati batas pembayaran (Pukul 00.05 WITA)
Schedule::command('frs:tutup-tagihan-kedaluwarsa')
    ->dailyAt('00:05')
    ->timezone('Asia/Makassar')
    ->withoutOverlapping();
