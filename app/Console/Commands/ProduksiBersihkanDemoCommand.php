<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use App\Models\Dokumen;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProduksiBersihkanDemoCommand extends Command
{
    /**
     * Nama dan signature perintah konsol.
     */
    protected $signature = 'produksi:bersihkan-demo 
                            {--terapkan : Terapkan pembersihan nyata ke basis data}
                            {--paksa : Lewati pembatasan lingkungan eksekusi}';

    /**
     * Deskripsi perintah konsol.
     */
    protected $description = 'Bersihkan akun dan berkas data pengujian demo FRS UTS secara aman dan tercatat di audit log.';

    /**
     * Daftar email akun demo resmi dari AkunDemoSeeder.
     *
     * @var string[]
     */
    protected array $demoEmails = [
        'mahasiswa@uts.ac.id',
        'dosen@uts.ac.id',
        'admin@uts.ac.id',
        'dekan@uts.ac.id',
        'wadek@uts.ac.id',
        'superadmin@uts.ac.id',
    ];

    /**
     * Daftar nomor tiket pengajuan demo resmi dari DokumenPratinjauSeeder.
     *
     * @var string[]
     */
    protected array $demoTikets = [
        'TIK-06-202611-001',
        'TIK-08-202611-002',
        'TIK-08-202611-003',
        'TIK-09-202611-004',
        'TIK-10-202611-005',
        'TIK-11-202611-006',
        'TIK-13-202611-007',
        'TIK-09-202611-008',
    ];

    /**
     * Eksekusi perintah konsol.
     */
    public function handle(): int
    {
        $terapkan = (bool) $this->option('terapkan');
        $paksa = (bool) $this->option('paksa');

        $this->info('========================================================================');
        $this->info('  PEMBERSIHAN DATA & AKUN DEMO PENGUJIAN FRS UTS                      ');
        $this->info('========================================================================');

        // Deteksi Data Demo di Basis Data
        $akunDitemukan = Schema::hasTable('users')
            ? User::whereIn('email', $this->demoEmails)->get()
            : collect();

        $pengajuanDitemukan = Schema::hasTable('pengajuan')
            ? Pengajuan::whereIn('nomor_tiket', $this->demoTikets)->get()
            : collect();

        $dokumenDitemukan = collect();
        if (Schema::hasTable('dokumen') && $pengajuanDitemukan->isNotEmpty()) {
            $dokumenDitemukan = Dokumen::whereIn('pengajuan_id', $pengajuanDitemukan->pluck('id'))->get();
        }

        // Tampilkan Laporan Tabel
        $tabelLaporan = [
            ['Akun Pengguna Demo (AkunDemoSeeder)', $akunDitemukan->count().' akun', $akunDitemukan->pluck('email')->implode(', ') ?: 'Tidak ada'],
            ['Pengajuan Demo (DokumenPratinjauSeeder)', $pengajuanDitemukan->count().' berkas', $pengajuanDitemukan->pluck('nomor_tiket')->implode(', ') ?: 'Tidak ada'],
            ['Dokumen Resmi Terbit Terkait Demo', $dokumenDitemukan->count().' dokumen', $dokumenDitemukan->pluck('nomor_surat')->implode(', ') ?: 'Tidak ada'],
        ];

        $this->table(['Kategori Data Demo', 'Jumlah Ditemukan', 'Rincian / Entitas Terdeteksi'], $tabelLaporan);

        // MODE DRY-RUN (BAWAAN)
        if (! $terapkan) {
            $this->warn("\n[MODE LAPORAN / DRY-RUN] Tidak ada data yang dihapus dari basis data.");
            $this->line("Untuk menerapkan pembersihan secara permanen, jalankan:\n  php artisan produksi:bersihkan-demo --terapkan");

            return Command::SUCCESS;
        }

        // Validasi Lingkungan Produksi Tanpa Opsi Paksa
        if (app()->environment('production') && ! $paksa) {
            $this->error("\n[DITOLAK] Perintah pembersihan demo di lingkungan production memerlukan opsi '--paksa'.");

            return Command::FAILURE;
        }

        // Minta Konfirmasi Ketikan Teks
        $konfirmasi = $this->ask("Ketik 'KONFIRMASI' untuk menghapus data demo di atas secara permanen");
        if ($konfirmasi !== 'KONFIRMASI') {
            $this->warn("\n[DIBATALKAN] Teks konfirmasi tidak sesuai. Pembersihan dibatalkan.");

            return Command::FAILURE;
        }

        // Eksekusi Pembersihan Atomik di dalam Transaksi
        $deleted = DB::transaction(function () use ($akunDitemukan, $pengajuanDitemukan, $dokumenDitemukan) {
            $userIds = $akunDitemukan->pluck('id');

            // 1. Hapus Dokumen Terbit Terkait secara langsung di basis data (melewati model event deleting)
            if ($dokumenDitemukan->isNotEmpty()) {
                DB::table('dokumen')->whereIn('id', $dokumenDitemukan->pluck('id'))->delete();
            }
            if ($userIds->isNotEmpty() && Schema::hasTable('dokumen')) {
                DB::table('dokumen')->whereIn('diterbitkan_oleh', $userIds)->delete();
            }

            // 2. Hapus Pengajuan Demo beserta relasinya
            if ($pengajuanDitemukan->isNotEmpty()) {
                $pengajuanIds = $pengajuanDitemukan->pluck('id');
                DB::table('linimasa_pengajuan')->whereIn('pengajuan_id', $pengajuanIds)->delete();
                DB::table('status_persyaratan_pengajuan')->whereIn('pengajuan_id', $pengajuanIds)->delete();
                DB::table('pengajuan')->whereIn('id', $pengajuanIds)->delete();
            }
            if ($userIds->isNotEmpty() && Schema::hasTable('pengajuan')) {
                $userPengajuanIds = DB::table('pengajuan')->whereIn('user_id', $userIds)->pluck('id');
                if ($userPengajuanIds->isNotEmpty()) {
                    DB::table('linimasa_pengajuan')->whereIn('pengajuan_id', $userPengajuanIds)->delete();
                    DB::table('status_persyaratan_pengajuan')->whereIn('pengajuan_id', $userPengajuanIds)->delete();
                    DB::table('pengajuan')->whereIn('id', $userPengajuanIds)->delete();
                }
            }

            // Hapus peminjaman terkait user demo jika ada
            if ($userIds->isNotEmpty() && Schema::hasTable('peminjaman_ruangan')) {
                DB::table('peminjaman_ruangan')->whereIn('user_id', $userIds)->delete();
            }
            if ($userIds->isNotEmpty() && Schema::hasTable('peminjaman_inventaris')) {
                $peminjamanInvIds = DB::table('peminjaman_inventaris')->whereIn('user_id', $userIds)->pluck('id');
                if ($peminjamanInvIds->isNotEmpty() && Schema::hasTable('detail_peminjaman_inventaris')) {
                    DB::table('detail_peminjaman_inventaris')->whereIn('peminjaman_id', $peminjamanInvIds)->delete();
                }
                DB::table('peminjaman_inventaris')->whereIn('user_id', $userIds)->delete();
            }

            // 3. Hapus Akun Demo dan Profilnya
            if ($userIds->isNotEmpty()) {
                DB::table('peran_user')->whereIn('user_id', $userIds)->delete();
                if (Schema::hasTable('jabatan_dosen')) {
                    DB::table('jabatan_dosen')->whereIn('dosen_id', $userIds)->delete();
                }
                if (Schema::hasTable('relasi_akademik')) {
                    DB::table('relasi_akademik')->whereIn('mahasiswa_id', $userIds)->orWhereIn('dosen_id', $userIds)->delete();
                }
                if (Schema::hasTable('berkas_profil')) {
                    DB::table('berkas_profil')->whereIn('user_id', $userIds)->delete();
                }
                if (Schema::hasTable('berkas')) {
                    DB::table('berkas')->whereIn('diunggah_oleh', $userIds)->delete();
                }
                DB::table('profil_mahasiswa')->whereIn('user_id', $userIds)->delete();
                DB::table('profil_dosen')->whereIn('user_id', $userIds)->delete();
                DB::table('profil_pejabat')->whereIn('user_id', $userIds)->delete();
                DB::table('users')->whereIn('id', $userIds)->delete();
            }

            // 4. Catat ke Audit Log
            AuditLog::catat(
                'pembersihan_data_demo',
                'sistem',
                'produksi',
                [
                    'jumlah_akun_dihapus' => $akunDitemukan->count(),
                    'akun_dihapus' => $akunDitemukan->pluck('email')->toArray(),
                    'jumlah_pengajuan_dihapus' => $pengajuanDitemukan->count(),
                    'jumlah_dokumen_dihapus' => $dokumenDitemukan->count(),
                    'dieksekusi_oleh' => 'cli_artisan',
                ],
                null
            );
        });

        $this->info("\n[SUKSES] Seluruh data demo berhasil dibersihkan secara atomik dan dicatat ke Audit Log.");

        return Command::SUCCESS;
    }
}
