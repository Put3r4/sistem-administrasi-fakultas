<?php

namespace Tests\Feature;

use Tests\TestCase;

class Tahap2BerandaPublikTest extends TestCase
{
    /**
     * Uji Beranda Utama (/)
     */
    public function test_beranda_utama_dapat_diakses_dengan_konten_lengkap(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Fakultas Rekayasa Sistem');
        $response->assertSee('Universitas Teknologi Sumbawa');
        $response->assertSee('Satu pintu untuk seluruh');
        $response->assertSee('administrasi fakultas');
        $response->assertSee('Masuk untuk mengajukan');
        $response->assertSee('Lihat katalog layanan');

        // Orbit Fakultas (Layanan + Program Studi)
        $response->assertSee('Layanan Digital');
        $response->assertSee('Program Studi');
        $response->assertSee('Satu Pintu Digital untuk Seluruh FRS');
        $response->assertSee('Informatika');
        $response->assertSee('Elektro');
        $response->assertSee('Industri');
        $response->assertSee('Mesin');
        $response->assertDontSee('Dokumen Terverifikasi QR');
        $response->assertDontSee('Waktu Proses Rata-rata');

        // 4 Langkah Cara Kerja
        $response->assertSee('Daftar &amp; Verifikasi Akun', false);
        $response->assertSee('Ajukan Layanan');
        $response->assertSee('Pantau Status Real-Time');
        $response->assertSee('Unduh Dokumen Ber-QR');

        // Ringkasan Kalender & Struktur Ringkas
        $response->assertSee('Kalender Semester Ganjil 2026/2027');
        $response->assertSee('Muhamad Hidayat, Ph.D');
        $response->assertSee('Ulfaturrahmi, S.T., M.T.');

        // Tidak boleh ada tautan ke SIAKAD
        $response->assertDontSee('siakad.uts.ac.id');

        // Navigasi Publik Ringkas & Tombol Register
        $response->assertSee('Kalender');
        $response->assertSee('Pinjam Ruangan');
        $response->assertSee('Register');
    }

    /**
     * Uji Halaman Tentang (/tentang)
     */
    public function test_halaman_tentang_menampilkan_visi_misi_dan_struktur(): void
    {
        $response = $this->get('/tentang');

        $response->assertStatus(200);
        $response->assertSee('Tentang Fakultas Rekayasa Sistem');

        // Visi dan 5 Kata Kunci
        $response->assertSee('Menjadi Fakultas Yang Terkemuka Di Bidang Rekayasa Teknologi');
        $response->assertSee('Terkemuka di Bidang Rekayasa Teknologi');
        $response->assertSee('Kompeten');
        $response->assertSee('Berkarakter');
        $response->assertSee('Kearifan Lokal');
        $response->assertSee('Berdaya Saing');

        // Misi dan Tujuan
        $response->assertSee('Misi Fakultas (5 Poin)');
        $response->assertSee('Tujuan Strategis (5 Poin)');

        // Struktur Organisasi
        $response->assertSee('Senat Fakultas Rekayasa Sistem');
        $response->assertSee('Dekan Fakultas Rekayasa Sistem');
        $response->assertSee('Wakil Dekan Fakultas Rekayasa Sistem');
        $response->assertSee('Ketua Unit Penjamin Mutu Fakultas');
        $response->assertSee('Manajer Penelitian dan Pengabdian');
        $response->assertSee('Manajer Inovasi dan Kerjasama');

        // 4 Program Studi
        $response->assertSee('Teknik Informatika');
        $response->assertSee('Teknik Elektro');
        $response->assertSee('Teknik Industri');
        $response->assertSee('Teknik Mesin');

        // Petunjuk Relasi Bagan telah dihapus
        $response->assertDontSee('Petunjuk Relasi Bagan Organisasi:');
        $response->assertDontSee('Garis Komando (Tegas Hitam)');
        $response->assertDontSee('Garis Koordinasi (Putus-Putus Merah)');

        $response->assertDontSee('siakad.uts.ac.id');
    }

    /**
     * Uji Katalog 13 Layanan (/layanan)
     */
    public function test_halaman_layanan_menampilkan_13_katalog_layanan(): void
    {
        $response = $this->get('/layanan');

        $response->assertStatus(200);
        $response->assertSee('Katalog 13 Layanan Administrasi Terpadu');

        // Memastikan ke-13 layanan tertera
        $response->assertSee('Surat Permohonan (Dosen &amp; Mahasiswa)', false);
        $response->assertSee('Permohonan Penelitian Tugas Akhir');
        $response->assertSee('Permohonan Observasi Tugas Mata Kuliah');
        $response->assertSee('Permohonan Magang / PKL / MBKM Mandiri');
        $response->assertSee('Surat Keterangan Aktif Kuliah');
        $response->assertSee('Permohonan Cuti Akademik');
        $response->assertSee('Permohonan Aktif Kuliah Kembali');
        $response->assertSee('Permohonan Pindah Universitas');
        $response->assertSee('Cek Plagiasi Turnitin');
        $response->assertSee('Peminjaman Ruangan &amp; Fasilitas', false);
        $response->assertSee('Pendaftaran &amp; Syarat Yudisium', false);
        $response->assertSee('Pendaftaran Ujian Remedial');
        $response->assertSee('Pendataan Prestasi Mahasiswa');

        $response->assertSee('Masuk untuk mengajukan');
        $response->assertDontSee('siakad.uts.ac.id');
    }

    /**
     * Uji Kalender Akademik (/kalender-akademik)
     */
    public function test_halaman_kalender_akademik_menampilkan_jadwal_resmi_sk_dekan(): void
    {
        $response = $this->get('/kalender-akademik');

        $response->assertStatus(200);
        $response->assertSee('Kalender Akademik Semester Ganjil 2026/2027');
        $response->assertSee('026 / UTS.FRS / SK.K / IX / 2026');
        $response->assertDontSee('Mengikuti Pengaturan Periode Akademik Fakultas');
        $response->assertSee('Juli 2026');
        $response->assertSee('Agustus 2026');
        $response->assertSee('September 2026');
        $response->assertSee('Oktober 2026');
        $response->assertSee('November 2026');
        $response->assertSee('Desember 2026');
        $response->assertSee('Januari 2027');
        $response->assertSee('Februari 2027');
        $response->assertSee('Maret 2027');
        $response->assertSee('April 2027');
        $response->assertSee('Mei 2027');

        $response->assertDontSee('siakad.uts.ac.id');
    }

    /**
     * Uji Peminjaman Ruangan (/peminjaman-ruangan)
     */
    public function test_halaman_peminjaman_ruangan_menampilkan_3_ruangan_dan_jadwal_mingguan(): void
    {
        $response = $this->get('/peminjaman-ruangan');

        $response->assertStatus(200);
        $response->assertSee('Peminjaman Ruangan Seminar &amp; Laboratorium', false);
        $response->assertSee('Laboratorium Dasar');
        $response->assertSee('Laboratorium Lanjut');
        $response->assertSee('Seminar Fakultas');

        $response->assertDontSee('siakad.uts.ac.id');
    }

    /**
     * Uji Halaman Kontak (/kontak)
     */
    public function test_halaman_kontak_menampilkan_alamat_whatsapp_dan_peta_lokal(): void
    {
        $response = $this->get('/kontak');

        $response->assertStatus(200);
        $response->assertSee('Kontak & Alamat Tata Usaha Fakultas', false);
        $response->assertSee('Jl. Raya Olat Maras Batu Alang');
        $response->assertSee('+62 813-5384-0363');
        $response->assertSee('https://wa.me/6281353840363', false);
        $response->assertSee('frs@uts.ac.id');
        $response->assertSee('08.00 &ndash; 16.00 WITA', false);
        $response->assertSee('Peta Lokasi FRS UTS');
        $response->assertSee('Kirim Pesan &amp; Pengajuan Kerja Sama', false);
        $response->assertSee('Asal Instansi / Lembaga');
        $response->assertSee('Pengajuan Kerja Sama &amp; Kemitraan', false);

        $response->assertDontSee('siakad.uts.ac.id');
    }

    /**
     * Uji Verifikasi Dokumen Publik (/verifikasi)
     */
    public function test_verifikasi_dokumen_menampilkan_tiga_contoh_keadaan(): void
    {
        // 1. Contoh Sah (Bawaan)
        $responseSah = $this->get('/verifikasi?contoh=sah');
        $responseSah->assertStatus(200);
        $responseSah->assertSee('DOKUMEN RESMI &amp; SAH', false);
        $responseSah->assertSee('045/UTS.FRS/SK.K/II/2026');
        $responseSah->assertSee('Surat Keterangan Aktif Kuliah');
        $responseSah->assertSee('09/02/2026');
        $responseSah->assertSee('Ahmad Syahrul R***');
        $responseSah->assertSee('24***1**9');
        $responseSah->assertSee('Mietra Anggara, S.T., M.T.');
        $responseSah->assertSee('Diterbitkan Admin FRS atas nama Dekan Fakultas Rekayasa Sistem');
        $responseSah->assertSee('SHA-256');

        // 2. Contoh Dibatalkan
        $responseBatal = $this->get('/verifikasi?contoh=batal');
        $responseBatal->assertStatus(200);
        $responseBatal->assertSee('DOKUMEN DIBATALKAN');
        $responseBatal->assertSee('20/01/2026');
        $responseBatal->assertSee('Alasan Pembatalan Dokumen');
        $responseBatal->assertSee('Dekan Fakultas Rekayasa Sistem');

        // 3. Contoh Tidak Ditemukan
        $responseNotFound = $this->get('/verifikasi?contoh=tidak-ditemukan');
        $responseNotFound->assertStatus(200);
        $responseNotFound->assertSee('TIDAK DITEMUKAN');
        $responseNotFound->assertSee('Dokumen Tidak Terdaftar di Pangkalan Data');

        // 4. Akses melalui Token Rute
        $responseToken = $this->get('/verifikasi/FRS-2026-AKT-0459');
        $responseToken->assertStatus(200);
        $responseToken->assertSee('DOKUMEN RESMI &amp; SAH', false);

        $responseSah->assertDontSee('siakad.uts.ac.id');
    }

    /**
     * Uji Rute Penampung Login, Register, dan Dasbor
     */
    public function test_rute_penampung_mengarah_ke_halaman_valid_tanpa_galat_404(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('Masuk ke Akun Anda');
        $this->get('/register')->assertStatus(200)->assertSee('Daftar Akun Baru');

        // Dasbor terlindungi auth; akses publik dialihkan ke login
        $this->get('/dasbor')->assertRedirect('/login');
    }
}
