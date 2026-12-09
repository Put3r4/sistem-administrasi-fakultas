<?php

namespace App\Notifications;

use App\Models\TagihanMahasiswa;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AksesTagihanDibukaKembali extends Notification
{
    use Queueable;

    public function __construct(
        public TagihanMahasiswa $tagihanMahasiswa,
        public ?string $batasBayarKhusus,
        public string $alasan,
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
        $infoBatas = $this->batasBayarKhusus
            ? "Batas pembayaran khusus hingga {$this->batasBayarKhusus}."
            : 'Pembayaran dapat segera dilakukan.';

        return [
            'judul' => "Akses pembayaran tagihan dibuka kembali: {$judul}",
            'pesan' => "Admin Fakultas membuka kembali akses pembayaran untuk \"{$judul}\". {$infoBatas} Keterangan: {$this->alasan}",
            'tagihan_id' => $tagihan?->id,
            'tagihan_mahasiswa_id' => $this->tagihanMahasiswa->uuid,
            'batas_bayar_khusus' => $this->batasBayarKhusus,
            'alasan' => $this->alasan,
            'tautan' => route('dasbor.mahasiswa.tagihan.show', $this->tagihanMahasiswa),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
