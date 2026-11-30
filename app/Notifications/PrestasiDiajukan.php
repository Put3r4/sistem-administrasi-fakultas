<?php

namespace App\Notifications;

use App\Models\PrestasiMahasiswa;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PrestasiDiajukan extends Notification
{
    use Queueable;

    public function __construct(
        public PrestasiMahasiswa $prestasi,
        public string $tipeAksi = 'diajukan'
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
        $namaMhs = $this->prestasi->user?->name ?? 'Mahasiswa';
        $kompetisi = $this->prestasi->nama_kompetisi;
        $isRevisi = $this->tipeAksi === 'direvisi';

        return [
            'judul' => $isRevisi ? 'Perbaikan prestasi mahasiswa' : 'Prestasi baru diajukan',
            'pesan' => $isRevisi
                ? "{$namaMhs} telah memperbarui data prestasi \"{$kompetisi}\"."
                : "{$namaMhs} mengajukan pencatatan prestasi baru: \"{$kompetisi}\".",
            'prestasi_id' => $this->prestasi->id,
            'nama_kompetisi' => $kompetisi,
            'tautan' => route('dasbor.admin-fakultas.prestasi.show', $this->prestasi->id),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
