<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class YudisiumMenungguKaprodi extends Notification
{
    use Queueable;

    public function __construct(public Pengajuan $pengajuan) {}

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
        $mahasiswa = $this->pengajuan->user?->nama ?? $this->pengajuan->user?->name ?? 'Mahasiswa';
        $nim = $this->pengajuan->user?->profilMahasiswa?->nim ?? '-';

        return [
            'judul' => 'Yudisium menunggu verifikasi Kaprodi',
            'pesan' => "{$mahasiswa} (NIM: {$nim}) telah disetujui Dosen PA dan menunggu verifikasi serta pengesahan Ketua Program Studi.",
            'pengajuan_id' => $this->pengajuan->id,
            'mahasiswa' => $mahasiswa,
            'nim' => $nim,
            'tautan' => route('dasbor.dosen.tugas.yudisium.verifikasi', $this->pengajuan->id),
            'waktu' => now()->toIso8601String(),
            'tipe' => 'info',
        ];
    }
}
