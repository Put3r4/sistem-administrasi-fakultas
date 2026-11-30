<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PengajuanDisetujui extends Notification
{
    use Queueable;

    public function __construct(public Pengajuan $pengajuan) {}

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

        return [
            'judul' => 'Pengajuan disetujui',
            'pesan' => "Pengajuan {$layanan} ({$tiket}) disetujui. Dokumen akan diterbitkan oleh Admin Fakultas.",
            'pengajuan_id' => $this->pengajuan->id,
            'nomor_tiket' => $tiket,
            'layanan' => $layanan,
            'tautan' => route('dasbor.mahasiswa.pengajuan.show', $this->pengajuan->id),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
