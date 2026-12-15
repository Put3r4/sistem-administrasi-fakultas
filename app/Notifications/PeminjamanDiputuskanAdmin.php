<?php

namespace App\Notifications;

use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Notifications\Concerns\TautanPeminjaman;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanDiputuskanAdmin extends Notification
{
    use Queueable;
    use TautanPeminjaman;

    public function __construct(
        public PeminjamanRuangan|PeminjamanInventaris $peminjaman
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
            'judul' => 'Disposisi Laboratorium Diputuskan Admin',
            'pesan' => "Peminjaman {$nomor} pada fasilitas laboratorium telah diputuskan oleh Admin Fakultas.",
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'jenis' => $jenis,
            'tipe' => 'info',
            'tautan' => $this->tautanPeminjaman($this->peminjaman, $notifiable, 'kalab'),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
