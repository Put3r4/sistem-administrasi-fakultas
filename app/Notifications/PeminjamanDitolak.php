<?php

namespace App\Notifications;

use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Notifications\Concerns\TautanPeminjaman;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanDitolak extends Notification
{
    use Queueable;
    use TautanPeminjaman;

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
        $perluRevisi = $this->peminjaman->status === StatusPeminjamanRuangan::PerluRevisi
            || $this->peminjaman->status === StatusPeminjamanInventaris::PerluRevisi;

        return [
            'judul' => $perluRevisi ? 'Permohonan Peminjaman Perlu Revisi' : 'Permohonan Peminjaman Ditolak',
            'pesan' => $perluRevisi
                ? "Permohonan {$nomor} dikembalikan untuk perbaikan. Catatan: {$this->alasan}"
                : "Permohonan {$nomor} ditolak. Alasan: {$this->alasan}.",
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'alasan' => $this->alasan,
            'jenis' => $jenis,
            'tipe' => 'peringatan',
            'tautan' => $this->tautanPeminjaman($this->peminjaman, $notifiable, 'pemohon'),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
