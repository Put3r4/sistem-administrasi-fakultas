<?php

namespace App\Notifications;

use App\Models\PermohonanPerubahanData;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PermohonanPerubahanDataDiajukan extends Notification
{
    use Queueable;

    public function __construct(public PermohonanPerubahanData $permohonan) {}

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
        $this->permohonan->loadMissing(['user', 'items']);

        $namaPemohon = $this->permohonan->user?->nama ?? 'Pengguna';
        $daftarKolom = $this->permohonan->items
            ->map(fn ($item) => $item->labelKolom())
            ->implode(', ');

        return [
            'judul' => 'Permohonan perubahan data identitas',
            'pesan' => "{$namaPemohon} mengajukan perubahan data: {$daftarKolom}.",
            'permohonan_id' => $this->permohonan->id,
            'tautan' => route('dasbor.perubahan-data.show', $this->permohonan->id),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
