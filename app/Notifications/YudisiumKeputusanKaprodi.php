<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class YudisiumKeputusanKaprodi extends Notification
{
    use Queueable;

    public function __construct(
        public Pengajuan $pengajuan,
        public bool $disetujui,
        public ?string $catatan = null,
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
        if ($this->disetujui) {
            return [
                'judul' => 'Surat Persetujuan Yudisium disahkan Kaprodi',
                'pesan' => 'Ketua Program Studi telah menyetujui pendaftaran yudisium Anda. Surat Persetujuan Yudisium ber-QR PA dan Kaprodi sudah masuk otomatis ke berkas persyaratan.',
                'pengajuan_id' => $this->pengajuan->id,
                'disetujui' => true,
                'tautan' => route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $this->pengajuan->id]),
                'waktu' => now()->toIso8601String(),
                'tipe' => 'sukses',
            ];
        }

        $alasan = trim((string) ($this->catatan ?? ''));
        $pesan = $alasan !== ''
            ? "Ketua Program Studi mengembalikan data yudisium Anda untuk revisi: {$alasan}"
            : 'Ketua Program Studi mengembalikan data yudisium Anda untuk diperbaiki.';

        return [
            'judul' => 'Yudisium dikembalikan oleh Kaprodi',
            'pesan' => $pesan,
            'pengajuan_id' => $this->pengajuan->id,
            'disetujui' => false,
            'catatan' => $alasan !== '' ? $alasan : null,
            'tautan' => route('dasbor.mahasiswa.yudisium'),
            'waktu' => now()->toIso8601String(),
            'tipe' => 'peringatan',
        ];
    }
}
