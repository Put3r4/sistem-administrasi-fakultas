<?php

namespace App\Notifications;

use App\Models\PeminjamanInventaris;
use App\Notifications\Concerns\TautanPeminjaman;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanDikembalikan extends Notification
{
    use Queueable;
    use TautanPeminjaman;

    public function __construct(
        public PeminjamanInventaris $peminjaman,
        public bool $adaCatatan = false,
        public ?string $ringkasanCatatan = null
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

        if ($this->adaCatatan) {
            $ringkasan = $this->ringkasanCatatan ?: ($this->peminjaman->catatan_pengembalian ?: 'Kerusakan/kehilangan barang');
            $pesan = "Pengembalian {$nomor} dikonfirmasi dengan catatan: {$ringkasan}. Fakultas akan menindaklanjuti.";
            $judul = 'Pengembalian Selesai dengan Catatan';
        } else {
            $pesan = "Pengembalian {$nomor} telah dikonfirmasi.";
            $judul = 'Pengembalian Selesai Dikonfirmasi';
        }

        return [
            'judul' => $judul,
            'pesan' => $pesan,
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'ada_catatan' => $this->adaCatatan,
            'ringkasan_catatan' => $this->ringkasanCatatan,
            'jenis' => 'inventaris',
            'tipe' => $this->adaCatatan ? 'peringatan' : 'sukses',
            'tautan' => $this->tautanPeminjaman($this->peminjaman, $notifiable, 'pemohon'),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
