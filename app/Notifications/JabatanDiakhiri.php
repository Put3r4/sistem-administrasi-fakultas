<?php

namespace App\Notifications;

use App\Models\JabatanDosen;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class JabatanDiakhiri extends Notification
{
    use Queueable;

    public function __construct(
        public JabatanDosen $jabatan,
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
        $jenisLabel = $this->jabatan->jenis->label();
        $prodiNama = $this->jabatan->prodi?->nama ?? 'Program Studi';

        return [
            'judul' => 'Pengakhiran Jabatan Struktural',
            'pesan' => "Masa jabatan Anda sebagai {$jenisLabel} {$prodiNama} telah diakhiri. Alasan: {$this->alasan}",
            'jabatan_id' => $this->jabatan->id,
            'jenis' => $this->jabatan->jenis->value,
            'prodi_id' => $this->jabatan->prodi_id,
            'alasan' => $this->alasan,
            'tautan' => route('dasbor'),
            'waktu' => now()->toIso8601String(),
            'tipe' => 'info',
        ];
    }
}
