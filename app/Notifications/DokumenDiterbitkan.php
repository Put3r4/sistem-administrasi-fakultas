<?php

namespace App\Notifications;

use App\Models\Dokumen;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DokumenDiterbitkan extends Notification
{
    use Queueable;

    public function __construct(public Dokumen $dokumen) {}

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
        $jenis = $this->dokumen->jenis_dokumen ?? 'Surat Keterangan';
        $nomor = $this->dokumen->nomor_dokumen ?? '-';

        return [
            'judul' => 'Dokumen resmi diterbitkan',
            'pesan' => "Dokumen {$jenis} ({$nomor}) telah diterbitkan dan siap diunduh.",
            'dokumen_id' => $this->dokumen->id,
            'nomor_dokumen' => $nomor,
            'jenis_dokumen' => $jenis,
            'token_verifikasi' => $this->dokumen->token_verifikasi,
            'tautan' => route('dasbor.mahasiswa.pengajuan.show', $this->dokumen->pengajuan_id),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
