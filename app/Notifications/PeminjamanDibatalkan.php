<?php

namespace App\Notifications;

use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Notifications\Concerns\TautanPeminjaman;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanDibatalkan extends Notification
{
    use Queueable;
    use TautanPeminjaman;

    public function __construct(
        public PeminjamanRuangan|PeminjamanInventaris $peminjaman,
        public ?string $alasan = null,
        public string $tautanUntuk = 'admin'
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

        if ($this->alasan) {
            $pesan = "Permohonan peminjaman {$nomor} dibatalkan. Alasan: {$this->alasan}";
        } else {
            $pesan = "Permohonan peminjaman {$nomor} telah dibatalkan oleh pemohon.";
        }

        return [
            'judul' => 'Permohonan Peminjaman Dibatalkan',
            'pesan' => $pesan,
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'jenis' => $jenis,
            'tipe' => 'info',
            'tautan' => $this->tautanPeminjaman($this->peminjaman, $notifiable, $this->tautanUntuk),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
