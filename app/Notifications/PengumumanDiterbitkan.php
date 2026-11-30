<?php

namespace App\Notifications;

use App\Models\KontenBeranda;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PengumumanDiterbitkan extends Notification
{
    use Queueable;

    public function __construct(
        public KontenBeranda $pengumuman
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
        $mulai = $this->pengumuman->mulai_tayang?->setTimezone('Asia/Makassar')->format('d/m/Y H.i');
        $selesai = $this->pengumuman->selesai_tayang?->setTimezone('Asia/Makassar')->format('d/m/Y H.i');
        $rentangWita = ($mulai && $selesai) ? "{$mulai} – {$selesai} WITA" : ($mulai ? "Mulai {$mulai} WITA" : null);

        $tautan = route('dasbor.pengumuman.show', $this->pengumuman->id);

        $ringkasan = trim((string) ($this->pengumuman->ringkasan ?? ''));
        $pesan = $ringkasan !== ''
            ? $ringkasan
            : 'Pengumuman resmi baru telah diterbitkan oleh Fakultas Rekayasa Sistem.';

        if ($rentangWita) {
            $pesan .= " ({$rentangWita})";
        }

        return [
            'judul' => 'Pengumuman: '.$this->pengumuman->judul,
            'pesan' => $pesan,
            'pengumuman_id' => $this->pengumuman->id,
            'lampiran_nama' => $this->pengumuman->lampiran_nama,
            'tautan' => $tautan,
            'waktu' => now('Asia/Makassar')->toIso8601String(),
            'tipe' => 'info',
        ];
    }
}
