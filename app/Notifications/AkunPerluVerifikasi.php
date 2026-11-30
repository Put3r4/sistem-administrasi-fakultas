<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AkunPerluVerifikasi extends Notification
{
    use Queueable;

    public function __construct(public User $userBaru) {}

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
        $peranNama = $this->userBaru->perans->pluck('nama')->implode(', ') ?: 'Pengguna';

        return [
            'judul' => 'Pendaftaran Akun Baru Perlu Verifikasi',
            'pesan' => "Pengguna baru {$this->userBaru->nama} ({$peranNama}) telah mendaftar dan menunggu verifikasi berkas.",
            'user_id' => $this->userBaru->id,
            'email' => $this->userBaru->email,
            'peran' => $peranNama,
            'tautan' => route('dasbor.super-admin.verifikasi-akun'),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
