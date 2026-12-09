<?php

namespace App\Notifications;

use App\Models\TagihanMahasiswa;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class KwitansiTagihanDiterbitkan extends Notification
{
    use Queueable;

    public function __construct(
        public TagihanMahasiswa $tagihanMahasiswa,
        public string $nomorSurat,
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
        $this->tagihanMahasiswa->loadMissing('tagihan');
        $tagihan = $this->tagihanMahasiswa->tagihan;
        $judul = $tagihan?->judul ?? 'Tagihan Fakultas';

        return [
            'judul' => "Kwitansi tagihan diterbitkan: {$judul}",
            'pesan' => "Pembayaran tagihan \"{$judul}\" telah diverifikasi (Lunas). Kwitansi nomor {$this->nomorSurat} siap diunduh.",
            'tagihan_id' => $tagihan?->id,
            'tagihan_mahasiswa_id' => $this->tagihanMahasiswa->uuid,
            'nomor_surat' => $this->nomorSurat,
            'tautan' => route('dasbor.mahasiswa.tagihan.show', $this->tagihanMahasiswa),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
