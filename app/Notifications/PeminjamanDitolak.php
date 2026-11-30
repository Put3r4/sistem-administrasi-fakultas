<?php

namespace App\Notifications;

use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanDitolak extends Notification
{
    use Queueable;

    public function __construct(
        public PeminjamanRuangan|PeminjamanInventaris $peminjaman,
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
        $nomor = $this->peminjaman->nomor_peminjaman;
        $isRuangan = $this->peminjaman instanceof PeminjamanRuangan;
        $jenis = $isRuangan ? 'ruangan' : 'inventaris';

        return [
            'judul' => 'Permohonan Peminjaman Ditolak',
            'pesan' => "Permohonan {$nomor} ditolak. Alasan: {$this->alasan}.",
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'alasan' => $this->alasan,
            'jenis' => $jenis,
            'waktu' => now()->toIso8601String(),
        ];
    }
}
