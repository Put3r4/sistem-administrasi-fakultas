<?php

namespace App\Notifications;

use App\Models\PeminjamanInventaris;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanTerlambatPemohon extends Notification
{
    use Queueable;

    public function __construct(
        public PeminjamanInventaris $peminjaman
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

        return [
            'judul' => 'Peringatan: Masa Peminjaman Terlambat',
            'pesan' => "Peringatan: Masa peminjaman inventaris nomor {$nomor} telah melewati batas waktu pengembalian. Harap segera mengembalikan barang ke laboratorium/TU FRS.",
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'jenis' => 'inventaris',
            'status' => 'terlambat',
            'waktu' => now()->toIso8601String(),
        ];
    }
}
