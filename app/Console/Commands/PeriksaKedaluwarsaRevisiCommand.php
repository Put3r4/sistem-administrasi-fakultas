<?php

namespace App\Console\Commands;

use App\Enums\StatusPengajuan;
use App\Models\AuditLog;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Notifications\PengajuanDibatalkan;
use Illuminate\Console\Command;

class PeriksaKedaluwarsaRevisiCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'frs:periksa-kedaluwarsa-revisi';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Otomatis membatalkan pengajuan yang berstatus Perlu Revisi lebih dari 30 hari tanpa perbaikan.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $batas30Hari = now()->subDays(30);

        $daftarKedaluwarsa = Pengajuan::where('status', StatusPengajuan::PerluRevisi)
            ->where('updated_at', '<=', $batas30Hari)
            ->get();

        $jumlahBatal = 0;

        foreach ($daftarKedaluwarsa as $pengajuan) {
            $pengajuan->status = StatusPengajuan::Dibatalkan;
            $pengajuan->alasan_penolakan = 'Kedaluwarsa revisi 30 hari tanpa respons perbaikan dari pemohon.';
            $pengajuan->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => StatusPengajuan::PerluRevisi->value,
                'status_ke' => StatusPengajuan::Dibatalkan->value,
                'pelaku_id' => null,
                'peran_pelaku' => 'system',
                'aksi' => 'Kedaluwarsa Revisi Otomatis',
                'catatan' => 'Sistem otomatis membatalkan pengajuan karena pemohon tidak mengunggah ulang perbaikan berkas dalam 30 hari.',
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'auto_batal_revisi',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'alasan' => 'Batas waktu revisi 30 hari telah berakhir.',
                ]
            );

            // Beritahu pemohon
            $pengajuan->user?->notify(new PengajuanDibatalkan($pengajuan));

            $jumlahBatal++;
        }

        $this->info("Pemeriksaan selesai. Sebanyak {$jumlahBatal} pengajuan kedaluwarsa berhasil dibatalkan otomatis.");

        return Command::SUCCESS;
    }
}
