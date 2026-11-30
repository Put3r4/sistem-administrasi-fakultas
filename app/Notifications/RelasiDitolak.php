<?php

namespace App\Notifications;

use App\Models\RelasiAkademik;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RelasiDitolak extends Notification
{
    use Queueable;

    public function __construct(
        public RelasiAkademik $relasi,
        public string $alasan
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
            'judul' => 'Pengajuan Relasi Ditolak',
            'pesan' => "Pengajuan {$jenisLabel} Anda ditolak oleh {$dosenNama}. Alasan: {$this->alasan}",
            'relasi_id' => $this->relasi->id,
            'dosen_id' => $this->relasi->dosen_id,
            'jenis' => $this->relasi->jenis->value,
            'alasan' => $this->alasan,
            'tautan' => route('profil'),
            'waktu' => now()->toIso8601String(),
            'tipe' => 'peringatan',
        ];
    }
}
