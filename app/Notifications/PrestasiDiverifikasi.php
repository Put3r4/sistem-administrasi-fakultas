<?php

namespace App\Notifications;

use App\Enums\StatusPrestasi;
use App\Models\PrestasiMahasiswa;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PrestasiDiverifikasi extends Notification
{
    use Queueable;

    public function __construct(
        public PrestasiMahasiswa $prestasi,
        public ?string $alasan = null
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
        $kompetisi = $this->prestasi->nama_kompetisi;
        $status = $this->prestasi->status;
        $isDisetujui = $status === StatusPrestasi::Disetujui;

        $judul = $isDisetujui ? 'Prestasi Anda disetujui' : 'Prestasi Anda ditolak / perlu perbaikan';
        $pesan = $isDisetujui
            ? "Pencatatan prestasi \"{$kompetisi}\" telah disetujui oleh Admin Fakultas."
            : "Pencatatan prestasi \"{$kompetisi}\" ditolak: ".($this->alasan ?? 'Silakan periksa catatan dan perbaiki data Anda.');

        return [
            'judul' => $judul,
            'pesan' => $pesan,
            'prestasi_id' => $this->prestasi->id,
            'nama_kompetisi' => $kompetisi,
            'status' => $status instanceof StatusPrestasi ? $status->value : (string) $status,
            'tautan' => route('dasbor.mahasiswa.prestasi.show', $this->prestasi->id),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
