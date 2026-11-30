<?php

namespace App\Notifications;

use App\Models\RelasiAkademik;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RelasiDikonfirmasi extends Notification
{
    use Queueable;

    public function __construct(
        public RelasiAkademik $relasi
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
        $dosenNama = $this->relasi->dosen?->nama ?? 'Dosen';
        $jenisLabel = $this->relasi->jenis->label();

        return [
            'judul' => 'Relasi Akademik Dikonfirmasi',
            'pesan' => "Pengajuan {$jenisLabel} Anda telah dikonfirmasi oleh {$dosenNama}.",
            'relasi_id' => $this->relasi->id,
            'dosen_id' => $this->relasi->dosen_id,
            'jenis' => $this->relasi->jenis->value,
            'tautan' => route('profil'),
            'waktu' => now()->toIso8601String(),
            'tipe' => 'sukses',
        ];
    }
}
