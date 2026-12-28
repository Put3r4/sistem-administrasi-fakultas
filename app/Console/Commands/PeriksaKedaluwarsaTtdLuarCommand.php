<?php

namespace App\Console\Commands;

use App\Enums\JenisBerkas;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Notifications\NotifikasiTtdLuar;
use App\Notifications\PengajuanDibatalkan;
use App\Services\PengaturanService;
use App\Support\LencanaMenu;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PeriksaKedaluwarsaTtdLuarCommand extends Command
{
    /**
     * Nama dan tanda tangan perintah console.
     *
     * @var string
     */
    protected $signature = 'frs:periksa-kedaluwarsa-ttd-luar';

    /**
     * Deskripsi perintah console.
     *
     * @var string
     */
    protected $description = 'Kirim pengingat H-3 dan batalkan otomatis pengajuan Menunggu TTD Luar yang melewati batas waktu SLA.';

    /**
     * Eksekusi perintah console.
     */
    public function handle(PengaturanService $pengaturanService): int
    {
        $slaHari = $pengaturanService->slaTtdLuarHari();
        $sekarang = now();
        $batasPengingat = $sekarang->copy()->addDays(3);

        // 1. Pengingat H-3 sebelum batas waktu kedaluwarsa
        $daftarPengingat = Pengajuan::with(['user', 'layanan'])
            ->where('status', StatusPengajuan::MenungguTtdLuar->value)
            ->whereNotNull('batas_ttd_luar_pada')
            ->whereNull('pengingat_ttd_luar_terkirim_pada')
            ->where('batas_ttd_luar_pada', '>', $sekarang)
            ->where('batas_ttd_luar_pada', '<=', $batasPengingat)
            ->get();

        $jumlahPengingat = 0;
        foreach ($daftarPengingat as $pengajuan) {
            $batasTeks = $pengajuan->batas_ttd_luar_pada?->copy()->setTimezone('Asia/Makassar')->format('d/m/Y') ?? '-';
            $pengajuan->user?->notify(new NotifikasiTtdLuar(
                $pengajuan,
                'pengingat_batas_ttd_luar',
                "Batas akhir unggah scan: {$batasTeks}."
            ));
            $pengajuan->pengingat_ttd_luar_terkirim_pada = $sekarang;
            $pengajuan->save();
            $jumlahPengingat++;
        }

        // 2. Pembatalan otomatis pengajuan & pencabutan dokumen provisional yang melewati batas waktu
        $daftarKedaluwarsa = Pengajuan::with(['user', 'layanan'])
            ->where('status', StatusPengajuan::MenungguTtdLuar->value)
            ->whereNotNull('batas_ttd_luar_pada')
            ->where('batas_ttd_luar_pada', '<', $sekarang)
            ->get();

        $jumlahBatal = 0;
        foreach ($daftarKedaluwarsa as $pengajuan) {
            $alasan = "Kedaluwarsa otomatis: pemohon tidak mengunggah scan persetujuan berparaf dalam batas waktu {$slaHari} hari.";

            DB::transaction(function () use ($pengajuan, $alasan, $sekarang): void {
                /** @var Pengajuan $locked */
                $locked = Pengajuan::whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== StatusPengajuan::MenungguTtdLuar) {
                    return;
                }

                $statusDari = $locked->status->value;
                $locked->status = StatusPengajuan::Dibatalkan;
                $locked->alasan_penolakan = $alasan;
                $locked->save();

                // Cabut dokumen provisional agar pemindaian QR kertas menampilkan status MERAH (Dibatalkan)
                Dokumen::query()
                    ->where('pengajuan_id', $locked->id)
                    ->where('status', StatusDokumen::MenungguPengesahanLuar->value)
                    ->update([
                        'status' => StatusDokumen::Dibatalkan->value,
                        'dibatalkan_pada' => $sekarang,
                        'alasan_pembatalan' => $alasan,
                    ]);

                Berkas::query()
                    ->where('pengajuan_id', $locked->id)
                    ->where('jenis', JenisBerkas::DokumenTerbit->value)
                    ->update(['aktif' => false]);

                LinimasaPengajuan::create([
                    'pengajuan_id' => $locked->id,
                    'status_dari' => $statusDari,
                    'status_ke' => StatusPengajuan::Dibatalkan->value,
                    'pelaku_id' => null,
                    'peran_pelaku' => 'system',
                    'aksi' => 'Kedaluwarsa TTD Luar Otomatis',
                    'catatan' => $alasan,
                    'created_at' => $sekarang,
                ]);

                AuditLog::catat(
                    'auto_batal_ttd_luar',
                    'pengajuan',
                    (string) $locked->id,
                    [
                        'nomor_tiket' => $locked->nomor_tiket,
                        'alasan' => $alasan,
                    ]
                );
            });

            $pengajuan->refresh();
            $pengajuan->user?->notify(new PengajuanDibatalkan($pengajuan));
            if ($pengajuan->user) {
                LencanaMenu::bersihkanUntukUser($pengajuan->user);
            }

            $jumlahBatal++;
        }

        if ($jumlahBatal > 0) {
            LencanaMenu::bersihkanStafAdministrasi();
        }

        $this->info("Pemeriksaan TTD luar selesai. Pengingat terkirim: {$jumlahPengingat}, dibatalkan otomatis: {$jumlahBatal}.");

        return self::SUCCESS;
    }
}
