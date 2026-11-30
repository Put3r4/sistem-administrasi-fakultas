<?php

namespace App\Notifications;

use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanDiajukan extends Notification
{
    use Queueable;

    public function __construct(
        public PeminjamanRuangan|PeminjamanInventaris $peminjaman,
        public string $target = 'pemohon' // 'pemohon', 'admin', 'kalab'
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

        $pesan = match ($this->target) {
            'admin' => "Permohonan peminjaman baru {$nomor} menunggu persetujuan.",
            'kalab' => "Permohonan peminjaman fasilitas laboratorium {$nomor} diteruskan kepada Anda.",
            default => "Permohonan {$nomor} telah diajukan dan menunggu persetujuan.",
        };

        $judul = match ($this->target) {
            'admin' => 'Permohonan Peminjaman Baru Masuk',
            'kalab' => 'Disposisi Laboratorium Diteruskan',
            default => 'Permohonan Berhasil Diajukan',
        };

        return [
            'judul' => $judul,
            'pesan' => $pesan,
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'jenis' => $jenis,
            'waktu' => now()->toIso8601String(),
        ];
    }
}
