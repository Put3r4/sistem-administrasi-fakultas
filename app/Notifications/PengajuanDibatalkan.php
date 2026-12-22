<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PengajuanDibatalkan extends Notification
{
    use Queueable;

    public function __construct(
        public Pengajuan $pengajuan,
        public ?string $alasan = null,
        public string $target = 'pemohon',
        public bool $hanyaPermintaan = false,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $pemohon = $this->pengajuan->user?->name ?? 'Pemohon';
        $layanan = $this->pengajuan->layanan?->nama ?? 'Layanan FRS';
        $tiket = $this->pengajuan->nomor_tiket ?? '-';
        $alasanSuffix = $this->alasan ? " Alasan: {$this->alasan}" : '';

        if ($this->target === 'admin') {
            $judul = $this->hanyaPermintaan
                ? 'Permintaan pembatalan pengajuan'
                : 'Pengajuan dibatalkan pemohon';
            $pesan = $this->hanyaPermintaan
                ? "{$pemohon} mengajukan pembatalan {$layanan} ({$tiket}) yang sedang diverifikasi.{$alasanSuffix}"
                : "{$pemohon} membatalkan pengajuan {$layanan} ({$tiket}).{$alasanSuffix}";
            $tautan = $this->hanyaPermintaan
                ? route('dasbor.admin-fakultas.antrean.show', $this->pengajuan->id)
                : route('dasbor.admin-fakultas.antrean.index');

            return [
                'judul' => $judul,
                'pesan' => $pesan,
                'pengajuan_id' => $this->pengajuan->id,
                'nomor_tiket' => $tiket,
                'pemohon' => $pemohon,
                'layanan' => $layanan,
                'tipe' => $this->hanyaPermintaan ? 'peringatan' : 'info',
                'tautan' => $tautan,
                'waktu' => now()->toIso8601String(),
            ];
        }

        return [
            'judul' => 'Pengajuan dibatalkan',
            'pesan' => "Pengajuan {$layanan} ({$tiket}) telah dibatalkan.",
            'pengajuan_id' => $this->pengajuan->id,
            'nomor_tiket' => $tiket,
            'layanan' => $layanan,
            'tautan' => $this->pengajuan->tautanDetailUntuk($notifiable),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
