<?php

namespace App\Notifications;

use App\Models\JabatanDosen;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class JabatanDitetapkan extends Notification
{
    use Queueable;

    public function __construct(
        public JabatanDosen $jabatan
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
        $labTeks = $this->jabatan->nama_lab ? " ({$this->jabatan->nama_lab})" : '';

        return [
            'judul' => 'Penetapan Jabatan Struktural',
            'pesan' => "Anda telah ditetapkan sebagai {$jenisLabel} {$prodiNama}{$labTeks}.",
            'jabatan_id' => $this->jabatan->id,
            'jenis' => $this->jabatan->jenis->value,
            'prodi_id' => $this->jabatan->prodi_id,
            'tautan' => route('dasbor.dosen.tugas-jabatan'),
            'waktu' => now()->toIso8601String(),
            'tipe' => 'sukses',
        ];
    }
}
