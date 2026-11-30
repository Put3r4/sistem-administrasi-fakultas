<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PengajuanDitolak extends Notification
{
    use Queueable;

    public function __construct(
        public Pengajuan $pengajuan,
        public string $alasan = ''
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
        $layanan = $this->pengajuan->layanan?->nama ?? 'Layanan FRS';
        $tiket = $this->pengajuan->nomor_tiket ?? '-';
        $alasanText = $this->alasan ?: ($this->pengajuan->alasan_penolakan ?: 'Tidak memenuhi persyaratan substantif.');

        return [
            'judul' => 'Pengajuan ditolak',
            'pesan' => "Pengajuan {$layanan} ({$tiket}) ditolak. Alasan: {$alasanText}",
            'pengajuan_id' => $this->pengajuan->id,
            'nomor_tiket' => $tiket,
            'layanan' => $layanan,
            'alasan' => $alasanText,
            'tautan' => route('dasbor.mahasiswa.pengajuan.show', $this->pengajuan->id),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
