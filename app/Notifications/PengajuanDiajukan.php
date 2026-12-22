<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PengajuanDiajukan extends Notification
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

        $pesan = ($this->pengajuan->layanan?->kode === '13')
            ? "Pengajuan Turnitin baru {$tiket} menunggu pemeriksaan."
            : "{$pemohon} mengajukan {$layanan} ({$tiket}). Silakan verifikasi.";

        return [
            'judul' => 'Pengajuan baru masuk',
            'pesan' => $pesan,
            'pengajuan_id' => $this->pengajuan->id,
            'nomor_tiket' => $tiket,
            'pemohon' => $pemohon,
            'layanan' => $layanan,
            'tipe' => 'info',
            'tautan' => route('dasbor.admin-fakultas.antrean.show', $this->pengajuan->id),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
