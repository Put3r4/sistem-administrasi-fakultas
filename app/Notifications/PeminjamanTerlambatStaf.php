<?php

namespace App\Notifications;

use App\Models\PeminjamanInventaris;
use App\Notifications\Concerns\TautanPeminjaman;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanTerlambatStaf extends Notification
{
    use Queueable;
    use TautanPeminjaman;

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
        $namaPemohon = $this->peminjaman->user?->name ?? 'Pemohon';

        return [
            'judul' => 'Peminjaman Inventaris Terlambat Dikembalikan',
            'pesan' => "Peminjaman {$nomor} atas nama {$namaPemohon} terlambat dikembalikan. Mohon lakukan penagihan.",
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'jenis' => 'inventaris',
            'status' => 'terlambat',
            'nama_pemohon' => $namaPemohon,
            'tipe' => 'peringatan',
            'tautan' => $this->tautanPeminjaman($this->peminjaman, $notifiable, 'admin'),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
