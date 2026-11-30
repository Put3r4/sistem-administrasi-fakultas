<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PerluRevisi extends Notification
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
        $tiket = $this->pengajuan->nomor_tiket ?? '-';
        $alasanText = $this->alasan ?: ($this->pengajuan->alasan_penolakan ?: 'Terdapat berkas yang tidak sesuai');

        return [
            'judul' => 'Pengajuan perlu diperbaiki',
            'pesan' => "{$tiket}: {$alasanText}. Perbaiki dan unggah ulang berkas yang ditolak.",
            'pengajuan_id' => $this->pengajuan->id,
            'nomor_tiket' => $tiket,
            'alasan' => $alasanText,
            'tautan' => route('dasbor.mahasiswa.pengajuan.show', $this->pengajuan->id),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
