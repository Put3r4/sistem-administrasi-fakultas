<?php

namespace App\Notifications;

use App\Models\TagihanMahasiswa;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PembayaranTagihanPerluRevisi extends Notification
{
    use Queueable;

    public function __construct(
        public TagihanMahasiswa $tagihanMahasiswa,
        public string $catatan,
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
            'judul' => "Pembayaran tagihan perlu revisi: {$judul}",
            'pesan' => "Berkas pembayaran tagihan \"{$judul}\" dikembalikan untuk diperbaiki. Catatan: {$this->catatan}",
            'tagihan_id' => $tagihan?->id,
            'tagihan_mahasiswa_id' => $this->tagihanMahasiswa->uuid,
            'catatan' => $this->catatan,
            'tautan' => route('dasbor.mahasiswa.tagihan.show', $this->tagihanMahasiswa),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
