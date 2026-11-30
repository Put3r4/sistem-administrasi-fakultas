<?php

namespace App\Notifications;

use App\Models\RelasiAkademik;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RelasiDiakhiri extends Notification
{
    use Queueable;

    public function __construct(
        public RelasiAkademik $relasi,
        public string $alasan,
        public ?User $pelaku = null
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
        $jenisLabel = $this->relasi->jenis->label();
        $pihakLain = ($notifiable->id ?? null) === $this->relasi->mahasiswa_id
            ? ($this->relasi->dosen?->nama ?? 'Dosen Pembimbing')
            : ($this->relasi->mahasiswa?->nama ?? 'Mahasiswa');

        $isDosen = ($notifiable->id ?? null) === $this->relasi->dosen_id;
        $tautan = $isDosen ? route('dasbor.dosen.mahasiswa-bimbingan') : route('profil');

        return [
            'judul' => 'Relasi Akademik Diakhiri',
            'pesan' => "Relasi {$jenisLabel} dengan {$pihakLain} telah diakhiri. Alasan: {$this->alasan}",
            'relasi_id' => $this->relasi->id,
            'jenis' => $this->relasi->jenis->value,
            'alasan' => $this->alasan,
            'tautan' => $tautan,
            'waktu' => now()->toIso8601String(),
            'tipe' => 'info',
        ];
    }
}
