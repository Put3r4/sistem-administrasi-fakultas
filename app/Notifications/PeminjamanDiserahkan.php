<?php

namespace App\Notifications;

use App\Models\PeminjamanInventaris;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanDiserahkan extends Notification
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
        $batasKembali = $this->peminjaman->rencana_kembali
            ? Carbon::parse($this->peminjaman->rencana_kembali)->format('d/m/Y')
            : '-';

        return [
            'judul' => 'Serah Terima Barang Selesai',
            'pesan' => "Barang pada {$nomor} telah diserahkan. Batas pengembalian {$batasKembali}.",
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'jenis' => 'inventaris',
            'batas_kembali' => $batasKembali,
            'waktu' => now()->toIso8601String(),
        ];
    }
}
