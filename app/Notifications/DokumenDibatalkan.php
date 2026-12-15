<?php

namespace App\Notifications;

use App\Enums\PeranKode;
use App\Models\Dokumen;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DokumenDibatalkan extends Notification
{
    use Queueable;

    public function __construct(
        public Dokumen $dokumen,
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
        $nomor = $this->dokumen->nomor_dokumen ?? '-';

        $tautan = url('/dasbor');
        if ($this->dokumen->pengajuan) {
            $tautan = $this->dokumen->pengajuan->tautanDetailUntuk($notifiable);
        } elseif ($this->dokumen->pengajuan_id) {
            $tautan = route('dasbor.mahasiswa.pengajuan.show', $this->dokumen->pengajuan_id);
        } elseif ($this->dokumen->peminjamanRuangan) {
            $prefix = (method_exists($notifiable, 'punyaPeran') && $notifiable->punyaPeran(PeranKode::Mahasiswa))
                ? 'dasbor.mahasiswa'
                : 'dasbor.dosen';
            $tautan = route("{$prefix}.peminjaman-ruangan.show", $this->dokumen->peminjamanRuangan->id);
        } elseif ($this->dokumen->peminjamanInventaris) {
            $prefix = (method_exists($notifiable, 'punyaPeran') && $notifiable->punyaPeran(PeranKode::Mahasiswa))
                ? 'dasbor.mahasiswa'
                : 'dasbor.dosen';
            $tautan = route("{$prefix}.peminjaman-inventaris.show", $this->dokumen->peminjamanInventaris->id);
        }

        return [
            'judul' => 'Dokumen resmi telah dicabut/dibatalkan',
            'pesan' => "Dokumen resmi dengan nomor {$nomor} telah dibatalkan oleh pimpinan fakultas dengan alasan: {$this->alasan}",
            'dokumen_id' => $this->dokumen->id,
            'nomor_dokumen' => $nomor,
            'alasan_pembatalan' => $this->alasan,
            'tautan' => $tautan,
            'waktu' => now()->toIso8601String(),
        ];
    }
}
