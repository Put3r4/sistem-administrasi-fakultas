<?php

namespace App\Notifications;

use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Notifications\Concerns\TautanPeminjaman;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanDiajukan extends Notification
{
    use Queueable;
    use TautanPeminjaman;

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

        $pesanInventarisAdmin = "Permohonan inventaris {$nomor} masuk antrean verifikasi pinjam (berkas, form, dan swafoto).";

        $pesan = match ($this->target) {
            'admin' => $isRuangan
                ? "Permohonan peminjaman baru {$nomor} menunggu persetujuan."
                : $pesanInventarisAdmin,
            'kalab' => $isRuangan
                ? "Permohonan peminjaman fasilitas laboratorium {$nomor} diteruskan kepada Anda."
                : "Permohonan inventaris laboratorium {$nomor} menunggu verifikasi pinjam (berkas, form, swafoto).",
            default => $isRuangan
                ? "Permohonan {$nomor} telah diajukan dan menunggu persetujuan."
                : "Permohonan inventaris {$nomor} diajukan lengkap dengan swafoto dan menunggu verifikasi.",
        };

        $judul = match ($this->target) {
            'admin' => $isRuangan ? 'Permohonan Peminjaman Baru Masuk' : 'Perlu Verifikasi Peminjaman Inventaris',
            'kalab' => $isRuangan ? 'Disposisi Laboratorium Diteruskan' : 'Verifikasi Inventaris Laboratorium',
            default => 'Permohonan Berhasil Diajukan',
        };

        return [
            'judul' => $judul,
            'pesan' => $pesan,
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'jenis' => $jenis,
            'tipe' => $this->target === 'pemohon' ? 'info' : 'peringatan',
            'tautan' => $this->tautanPeminjaman($this->peminjaman, $notifiable, $this->target),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
