<?php

namespace App\Notifications;

use App\Enums\StatusPermohonanPerubahanData;
use App\Models\PermohonanPerubahanData;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PermohonanPerubahanDataDiputuskan extends Notification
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
        $this->permohonan->loadMissing('items');

        $disetujui = $this->permohonan->status === StatusPermohonanPerubahanData::Disetujui;
        $daftarKolom = $this->permohonan->items
            ->map(fn ($item) => $item->labelKolom())
            ->implode(', ');

        $pesan = $disetujui
            ? "Permohonan perubahan data ({$daftarKolom}) telah disetujui dan sudah berlaku."
            : "Permohonan perubahan data ({$daftarKolom}) ditolak: ".($this->permohonan->catatan_keputusan ?: 'Tidak disertakan alasan.');

        return [
            'judul' => $disetujui ? 'Perubahan data disetujui' : 'Perubahan data ditolak',
            'pesan' => $pesan,
            'permohonan_id' => $this->permohonan->id,
            'status' => $this->permohonan->status->value,
            'tautan' => route('profil'),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
