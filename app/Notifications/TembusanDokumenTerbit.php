<?php

namespace App\Notifications;

use App\Models\Dokumen;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TembusanDokumenTerbit extends Notification
{
    use Queueable;

    public function __construct(
        public Dokumen $dokumen,
        public string $peranTembusan = 'Kaprodi'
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
        $nomor = $this->dokumen->nomor_surat ?? '-';
        $namaLayanan = $this->dokumen->pengajuan?->layanan?->nama ?? 'Status Akademik';
        $namaMahasiswa = $this->dokumen->pengajuan?->user?->name ?? 'Mahasiswa';

        return [
            'judul' => "Tembusan Dokumen: {$namaLayanan}",
            'pesan' => "Tembusan untuk {$this->peranTembusan}: Dokumen resmi {$namaLayanan} atas nama {$namaMahasiswa} ({$nomor}) telah diterbitkan.",
            'dokumen_id' => $this->dokumen->id,
            'pengajuan_id' => $this->dokumen->pengajuan_id,
            'nomor_dokumen' => $nomor,
            'peran_tembusan' => $this->peranTembusan,
            'tautan' => route('dasbor'),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
