<?php

namespace App\Console\Commands;

use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\AuditLog;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\RiwayatPeminjaman;
use App\Notifications\PeminjamanDibatalkan;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TutupStatusPeminjaman extends Command
{
    /**
     * Nama dan signature perintah konsol.
     */
    protected $signature = 'peminjaman:tutup-status';

    /**
     * Deskripsi perintah konsol.
     */
    protected $description = 'Tutup status reservasi ruangan yang telah selesai dan batalkan permohonan yang kedaluwarsa.';

    /**
     * Eksekusi perintah konsol.
     */
    public function handle(): int
    {
        $sekarangWita = Carbon::now('Asia/Makassar');
        $this->info("Menjalankan penutupan status otomatis per {$sekarangWita->toDateTimeString()} WITA...");

        $jumlahRuanganSelesai = 0;
        $jumlahRuanganKedaluwarsa = 0;
        $jumlahInventarisKedaluwarsa = 0;

        // 1. Reservasi Ruangan Disetujui -> Selesai
        $reservasiDisetujui = PeminjamanRuangan::where('status', StatusPeminjamanRuangan::Disetujui)->get();

        foreach ($reservasiDisetujui as $item) {
            $waktuSelesai = $item->waktuSelesai();

            if ($waktuSelesai->lessThanOrEqualTo($sekarangWita)) {
                DB::transaction(function () use ($item, &$jumlahRuanganSelesai) {
                    $locked = PeminjamanRuangan::lockForUpdate()->find($item->id);

                    if (! $locked || $locked->status !== StatusPeminjamanRuangan::Disetujui) {
                        return;
                    }

                    $statusLama = $locked->status->value;
                    $locked->update([
                        'status' => StatusPeminjamanRuangan::Selesai,
                    ]);

                    RiwayatPeminjaman::catat(
                        jenis: 'ruangan',
                        peminjamanId: $locked->id,
                        dari: $statusLama,
                        ke: StatusPeminjamanRuangan::Selesai->value,
                        pelaku: null,
                        catatan: 'Otomasi sistem: masa pemakaian ruangan telah selesai.'
                    );

                    AuditLog::catat(
                        'otomasi_ruangan_selesai',
                        'peminjaman_ruangan',
                        (string) $locked->id,
                        [
                            'nomor_peminjaman' => $locked->nomor_peminjaman,
                        ],
                        null
                    );

                    DB::afterCommit(function () use ($locked): void {
                        $ruanganService = app(PeminjamanRuanganService::class);
                        $ruanganService->tandaiNotifikasiVerifikatorDibaca($locked);
                        $ruanganService->bersihkanLencanaTerkait($locked);
                    });

                    $jumlahRuanganSelesai++;
                });
            }
        }

        // 2. Permohonan Diajukan yang Sudah Lewat Waktu -> Dibatalkan (Kedaluwarsa)
        $otomasiKedaluwarsaAktif = (bool) config('frs.sarpras.otomasi_tutup_kedaluwarsa', true);

        if ($otomasiKedaluwarsaAktif) {
            // A. Ruangan: waktu mulai telah terlewati
            $ruanganDiajukan = PeminjamanRuangan::where('status', StatusPeminjamanRuangan::Diajukan)->get();

            foreach ($ruanganDiajukan as $item) {
                $waktuMulai = $item->waktuMulai();

                if ($waktuMulai->lessThanOrEqualTo($sekarangWita)) {
                    DB::transaction(function () use ($item, &$jumlahRuanganKedaluwarsa) {
                        $locked = PeminjamanRuangan::with('user')->lockForUpdate()->find($item->id);

                        if (! $locked || $locked->status !== StatusPeminjamanRuangan::Diajukan) {
                            return;
                        }

                        $statusLama = $locked->status->value;
                        $alasan = 'Kedaluwarsa: tidak diproses sebelum tanggal pakai';

                        $locked->update([
                            'status' => StatusPeminjamanRuangan::Dibatalkan,
                            'alasan_penolakan' => $alasan,
                        ]);

                        RiwayatPeminjaman::catat(
                            jenis: 'ruangan',
                            peminjamanId: $locked->id,
                            dari: $statusLama,
                            ke: StatusPeminjamanRuangan::Dibatalkan->value,
                            pelaku: null,
                            catatan: $alasan
                        );

                        AuditLog::catat(
                            'otomasi_ruangan_kedaluwarsa',
                            'peminjaman_ruangan',
                            (string) $locked->id,
                            [
                                'nomor_peminjaman' => $locked->nomor_peminjaman,
                                'alasan' => $alasan,
                            ],
                            null
                        );

                        if ($locked->user) {
                            $locked->user->notify(new PeminjamanDibatalkan($locked, $alasan));
                        }

                        DB::afterCommit(fn () => app(PeminjamanRuanganService::class)->bersihkanLencanaTerkait($locked));

                        $jumlahRuanganKedaluwarsa++;
                    });
                }
            }

            // B. Inventaris: tanggal pinjam telah terlewati (lebih awal dari hari ini WITA)
            $inventarisDiajukan = PeminjamanInventaris::where('status', StatusPeminjamanInventaris::Diajukan)
                ->whereDate('tanggal_pinjam', '<', $sekarangWita->toDateString())
                ->get();

            foreach ($inventarisDiajukan as $item) {
                DB::transaction(function () use ($item, &$jumlahInventarisKedaluwarsa) {
                    $locked = PeminjamanInventaris::with('user')->lockForUpdate()->find($item->id);

                    if (! $locked || $locked->status !== StatusPeminjamanInventaris::Diajukan) {
                        return;
                    }

                    $statusLama = $locked->status->value;
                    $alasan = 'Kedaluwarsa: tidak diproses sebelum tanggal pakai';

                    $locked->update([
                        'status' => StatusPeminjamanInventaris::Dibatalkan,
                    ]);

                    RiwayatPeminjaman::catat(
                        jenis: 'inventaris',
                        peminjamanId: $locked->id,
                        dari: $statusLama,
                        ke: StatusPeminjamanInventaris::Dibatalkan->value,
                        pelaku: null,
                        catatan: $alasan
                    );

                    AuditLog::catat(
                        'otomasi_inventaris_kedaluwarsa',
                        'peminjaman_inventaris',
                        (string) $locked->id,
                        [
                            'nomor_peminjaman' => $locked->nomor_peminjaman,
                            'alasan' => $alasan,
                        ],
                        null
                    );

                    if ($locked->user) {
                        $locked->user->notify(new PeminjamanDibatalkan($locked, $alasan));
                    }

                    DB::afterCommit(fn () => app(PeminjamanInventarisService::class)->bersihkanLencanaTerkait($locked));

                    $jumlahInventarisKedaluwarsa++;
                });
            }
        }

        $this->info('Penutupan status selesai:');
        $this->line("- Reservasi ruangan selesai: {$jumlahRuanganSelesai}");
        $this->line("- Permohonan ruangan kedaluwarsa: {$jumlahRuanganKedaluwarsa}");
        $this->line("- Permohonan inventaris kedaluwarsa: {$jumlahInventarisKedaluwarsa}");

        return Command::SUCCESS;
    }
}
