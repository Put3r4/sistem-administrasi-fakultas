<?php

namespace App\Notifications;

use App\Models\TagihanMahasiswa;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class TagihanDiterbitkan extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public TagihanMahasiswa $tagihanMahasiswa,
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
        $kategori = $tagihan?->kategori?->label() ?? 'Tagihan';
        $judul = $tagihan?->judul ?? 'Tagihan Fakultas';
        $nominal = number_format((int) $this->tagihanMahasiswa->nominal_total, 0, ',', '.');

        return [
            'judul' => "Tagihan {$kategori} baru: {$judul}",
            'pesan' => "Anda menerima tagihan {$kategori} \"{$judul}\" sebesar Rp {$nominal}. Silakan lakukan pembayaran dan unggah bukti.",
            'tagihan_id' => $tagihan?->id,
            'tagihan_mahasiswa_id' => $this->tagihanMahasiswa->uuid,
            'tautan' => route('dasbor.mahasiswa.tagihan.show', $this->tagihanMahasiswa),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
