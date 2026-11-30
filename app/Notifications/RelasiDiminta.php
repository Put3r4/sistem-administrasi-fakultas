<?php

namespace App\Notifications;

use App\Models\RelasiAkademik;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class RelasiDiminta extends Notification
{
    use Queueable;

    public function __construct(
        public User $mahasiswa,
        public RelasiAkademik $relasi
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
        $nim = $this->mahasiswa->profilMahasiswa?->nim ?? '-';
        $jenisLabel = $this->relasi->jenis->label();

        return [
            'judul' => "Pengajuan {$jenisLabel}",
            'pesan' => "Mahasiswa {$this->mahasiswa->nama} (NIM: {$nim}) mengajukan Anda sebagai {$jenisLabel}.",
            'mahasiswa_id' => $this->mahasiswa->id,
            'relasi_id' => $this->relasi->id,
            'jenis' => $this->relasi->jenis->value ?? 'pa',
            'tautan' => route('dasbor.dosen.konfirmasi-relasi'),
            'waktu' => now()->toIso8601String(),
            'tipe' => 'info',
        ];
    }
}
