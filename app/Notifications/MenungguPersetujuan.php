<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MenungguPersetujuan extends Notification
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
        $pemohon = $this->pengajuan->user?->name ?? 'Pemohon';
        $layanan = $this->pengajuan->layanan?->nama ?? 'Layanan FRS';
        $tiket = $this->pengajuan->nomor_tiket ?? '-';

        return [
            'judul' => 'Menunggu persetujuan Anda',
            'pesan' => "Pengajuan {$layanan} ({$tiket}) dari {$pemohon} menunggu persetujuan.",
            'pengajuan_id' => $this->pengajuan->id,
            'nomor_tiket' => $tiket,
            'pemohon' => $pemohon,
            'layanan' => $layanan,
            'tautan' => route('dasbor.dekan.persetujuan.show', $this->pengajuan->id),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
