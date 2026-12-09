<?php

namespace App\Notifications;

use App\Models\TagihanMahasiswa;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;

class PembayaranTagihanDikirim extends Notification
{
    use Queueable;

    public function __construct(
        public TagihanMahasiswa $tagihanMahasiswa,
        public bool $adalahRevisi = false,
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
        $this->tagihanMahasiswa->loadMissing(['tagihan', 'user']);
        $tagihan = $this->tagihanMahasiswa->tagihan;
        $namaMhs = $this->tagihanMahasiswa->user?->name ?? 'Mahasiswa';
        $judul = $tagihan?->judul ?? 'Tagihan Fakultas';

        $tautan = Route::has('dasbor.tagihan.verifikasi.show')
            ? route('dasbor.tagihan.verifikasi.show', $this->tagihanMahasiswa)
            : ($tagihan ? route('dasbor.tagihan.show', $tagihan) : url('/dasbor'));

        return [
            'judul' => $this->adalahRevisi
                ? 'Perbaikan bukti pembayaran tagihan dikirim'
                : 'Bukti pembayaran tagihan baru masuk',
            'pesan' => $this->adalahRevisi
                ? "{$namaMhs} telah mengunggah ulang berkas pembayaran untuk \"{$judul}\"."
                : "{$namaMhs} mengirim bukti pembayaran tagihan \"{$judul}\" untuk diverifikasi.",
            'tagihan_id' => $tagihan?->id,
            'tagihan_mahasiswa_id' => $this->tagihanMahasiswa->uuid,
            'tautan' => $tautan,
            'waktu' => now()->toIso8601String(),
        ];
    }
}
