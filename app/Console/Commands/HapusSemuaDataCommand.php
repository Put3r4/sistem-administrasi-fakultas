<?php

namespace App\Console\Commands;

use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\PeminjamanGedung;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\PrestasiMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use Database\Seeders\AkunSuperAdminSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class HapusSemuaDataCommand extends Command
{
    /**
     * Nama dan signature perintah konsol.
     */
    protected $signature = 'frs:hapus-semua 
                            {--terapkan : Terapkan penghapusan secara nyata ke basis data}
                            {--paksa : Lewati konfirmasi interaktif teks}
                            {--kosong-total : Kosongkan seluruh pengguna (0 akun) tanpa menanamkan akun baru}
                            {--tanpa-berkas : Jangan bersihkan berkas fisik dokumen di storage privat}';

    /**
     * Deskripsi perintah konsol.
     */
    protected $description = 'Bersihkan seluruh data transaksi, berkas dokumen, dan akun pengguna di FRS UTS secara aman.';

    /**
     * Eksekusi perintah konsol.
     */
    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('DITOLAK: Perintah frs:hapus-semua dilarang dijalankan di lingkungan production.');

            return Command::FAILURE;
        }

        $terapkan = (bool) $this->option('terapkan');
        $paksa = (bool) $this->option('paksa');
        $kosongTotal = (bool) $this->option('kosong-total');
        $tanpaBerkas = (bool) $this->option('tanpa-berkas');

        $this->info('========================================================================');
        $this->info('  PERINTAH PEMBERSIHAN TOTAL DATA SISTEM ADMINISTRASI FRS UTS           ');
        $this->info('========================================================================');

        // 1. Audit status data saat ini
        $totalUser = Schema::hasTable('users') ? User::count() : 0;
        $totalPengajuan = Schema::hasTable('pengajuan') ? Pengajuan::count() : 0;
        $totalDokumen = Schema::hasTable('dokumen') ? Dokumen::count() : 0;
        $totalRuangan = Schema::hasTable('peminjaman_ruangan') ? PeminjamanRuangan::count() : 0;
        $totalInventaris = Schema::hasTable('peminjaman_inventaris') ? PeminjamanInventaris::count() : 0;
        $totalGedung = Schema::hasTable('peminjaman_gedung') ? PeminjamanGedung::count() : 0;
        $totalPrestasi = Schema::hasTable('prestasi_mahasiswa') ? PrestasiMahasiswa::count() : 0;
        $totalBerkasDb = Schema::hasTable('berkas') ? Berkas::count() : 0;
        $totalRelasi = Schema::hasTable('relasi_akademik') ? RelasiAkademik::count() : 0;
        $totalJabatan = Schema::hasTable('jabatan_dosen') ? JabatanDosen::count() : 0;

        $storageDokumen = storage_path('app/private/dokumen');
        $totalBerkasFisik = 0;
        if (File::isDirectory($storageDokumen)) {
            $totalBerkasFisik = count(File::allFiles($storageDokumen));
        }

        $ringkasanData = [
            ['Akun Pengguna (users)', $totalUser.' akun', $totalUser > 0 ? 'Siap dihapus' : 'Sudah kosong'],
            ['Pengajuan Layanan (pengajuan & linimasa)', $totalPengajuan.' berkas', $totalPengajuan > 0 ? 'Siap dihapus' : 'Sudah kosong'],
            ['Dokumen Resmi Terbit (dokumen)', $totalDokumen.' dokumen', $totalDokumen > 0 ? 'Siap dihapus' : 'Sudah kosong'],
            ['Sirkulasi Sarpras (Ruangan / Alat / Gedung)', ($totalRuangan + $totalInventaris + $totalGedung).' transaksi', ($totalRuangan + $totalInventaris + $totalGedung) > 0 ? 'Siap dihapus' : 'Sudah kosong'],
            ['Pendataan Prestasi Mahasiswa', $totalPrestasi.' prestasi', $totalPrestasi > 0 ? 'Siap dihapus' : 'Sudah kosong'],
            ['Struktur Jabatan & Relasi Pembimbing', ($totalRelasi + $totalJabatan).' data relasi', ($totalRelasi + $totalJabatan) > 0 ? 'Siap dihapus' : 'Sudah kosong'],
            ['Berkas Database & Fisik Private PDF', "{$totalBerkasDb} db / {$totalBerkasFisik} fisik", ($totalBerkasDb + $totalBerkasFisik) > 0 ? 'Siap dibersihkan' : 'Sudah bersih'],
        ];

        $this->table(['Entitas / Komponen Sistem', 'Jumlah Terdeteksi', 'Status Operasi'], $ringkasanData);

        // MODE DRY-RUN
        if (! $terapkan) {
            $this->warn("\n[MODE DRY-RUN] Tidak ada data yang dihapus dari basis data.");
            $this->line('Untuk mengeksekusi penghapusan seluruh data secara permanen, jalankan:');
            $this->line("  php artisan frs:hapus-semua --terapkan\n");
            $this->line('Pilihan tambahan:');
            $this->line('  --kosong-total  : Kosongkan seluruh pengguna tanpa membuat akun baru');
            $this->line("  --paksa         : Lewati konfirmasi interaktif teks\n");

            return Command::SUCCESS;
        }

        // KONFIRMASI INTERAKTIF
        if (! $paksa) {
            $konfirmasi = $this->ask("Ketik 'KONFIRMASI' untuk menghapus data di atas secara permanen");
            if ($konfirmasi !== 'KONFIRMASI') {
                $this->warn("\n[DIBATALKAN] Konfirmasi tidak sesuai. Penghapusan dibatalkan.");

                return Command::FAILURE;
            }
        }

        $this->info("\nMemulai proses pembersihan total...");

        // EKSEKUSI PEMBERSIHAN (TRUNCATE secara langsung tanpa transaksi karena DDL di MySQL memicu implicit commit)
        $driver = DB::getDriverName();
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
        }

        $tabelDibersihkan = [
            'linimasa_pengajuan',
            'status_persyaratan_pengajuan',
            'anggota_kelompok_pengajuan',
            'catatan_internal',
            'penilaian_persyaratan_pa',
            'pendaftaran_yudisium',
            'persetujuan_dosen_pa_yudisium',
            'peminjaman_gedung',
            'kelengkapan_peminjaman_inventaris',
            'detail_peminjaman_inventaris',
            'detail_peminjaman_ruangan',
            'riwayat_peminjaman',
            'peminjaman_inventaris',
            'peminjaman_ruangan',
            'riwayat_tagihan_mahasiswa',
            'tagihan_mahasiswa',
            'tagihan_prodi',
            'item_tagihan',
            'tagihan',
            'cuti_mahasiswa',
            'item_permohonan_perubahan_data',
            'permohonan_perubahan_data',
            'ormawa_riwayat',
            'ormawa_dokumen',
            'ormawa',
            'prestasi_riwayat',
            'prestasi_mahasiswa',
            'dokumen',
            'berkas_profil',
            'berkas',
            'pengajuan',
            'notifications',
            'audit_log',
            'relasi_akademik',
            'jabatan_dosen',
            'profil_pejabat',
            'profil_dosen',
            'profil_mahasiswa',
            'peran_user',
            'users',
        ];

        foreach ($tabelDibersihkan as $tbl) {
            if (Schema::hasTable($tbl)) {
                DB::table($tbl)->truncate();
            }
        }

        // Reset counter penomoran
        if (Schema::hasTable('penghitung_nomor_surat')) {
            DB::table('penghitung_nomor_surat')->update([
                'nomor_terakhir' => 0,
                'nomor_awal' => 1,
            ]);
        }
        if (Schema::hasTable('penghitung_nomor_tiket')) {
            DB::table('penghitung_nomor_tiket')->update(['nomor_terakhir' => 0]);
        }

        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON;');
        }

        // Bersihkan berkas fisik dokumen private PDF
        if (! $tanpaBerkas && File::isDirectory($storageDokumen)) {
            $files = File::allFiles($storageDokumen);
            foreach ($files as $f) {
                if ($f->getExtension() === 'pdf') {
                    File::delete($f->getPathname());
                }
            }
        }

        $this->info('✓ Seluruh tabel transaksi, dokumen, dan pengguna berhasil dikosongkan.');
        $this->info('✓ Counter penomoran surat dan nomor tiket berhasil direset ke 0.');
        if (! $tanpaBerkas) {
            $this->info('✓ Berkas fisik PDF pengujian di storage private berhasil dibersihkan.');
        }

        // PENANAMAN KEMBALI AKUN SUPER ADMIN AWAL
        if (! $kosongTotal) {
            $this->info("\nMenanamkan kembali akun Super Admin awal FRS UTS...");
            $this->call('db:seed', [
                '--class' => AkunSuperAdminSeeder::class,
                '--force' => true,
            ]);
            $this->info('✓ Akun Super Admin awal berhasil ditanamkan dan siap digunakan.');
        } else {
            $this->warn("\n[PERINGATAN] Opsi '--kosong-total' aktif: Tabel pengguna dibiarkan kosong (0 akun).");
        }

        $this->info("\n========================================================================");
        $this->info('  PEMBERSIHAN SELESAI DENGAN SUKSES!                                    ');
        $this->info("========================================================================\n");

        return Command::SUCCESS;
    }
}
