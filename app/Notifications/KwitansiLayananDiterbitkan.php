<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class KwitansiLayananDiterbitkan extends Notification
{
    use Queueable;

    public function __construct(
        public Pengajuan $pengajuan,
        public string $nomorSurat,
        public string $sumberDana,
        public int $nominal,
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
        $nominalFormat = 'Rp '.number_format($this->nominal, 0, ',', '.');

        return [
            'judul' => "Kwitansi pembayaran diterbitkan: {$this->sumberDana}",
            'pesan' => "Pembayaran {$this->sumberDana} ({$this->pengajuan->nomor_tiket}) sebesar {$nominalFormat} telah diverifikasi Lunas. Kwitansi nomor {$this->nomorSurat} siap diunduh di menu Tagihan dan detail pengajuan.",
            'pengajuan_id' => $this->pengajuan->id,
            'nomor_tiket' => $this->pengajuan->nomor_tiket,
            'nomor_surat' => $this->nomorSurat,
            'tautan' => route('dasbor.mahasiswa.tagihan.index'),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
