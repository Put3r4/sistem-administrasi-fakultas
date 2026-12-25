<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class YudisiumMenungguKaprodi extends Notification
{
    use Queueable;

    public function __construct(
        public Pengajuan $pengajuan,
        public ?string $catatanPengembalian = null,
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
        $mahasiswa = $this->pengajuan->user?->nama ?? $this->pengajuan->user?->name ?? 'Mahasiswa';
        $nim = $this->pengajuan->user?->profilMahasiswa?->nim ?? '-';
        $alasan = trim((string) ($this->catatanPengembalian ?? ''));

        if ($alasan !== '') {
            return [
                'judul' => 'Yudisium dikembalikan ke Kaprodi untuk pemeriksaan ulang',
                'pesan' => "Pengajuan yudisium {$mahasiswa} (NIM: {$nim}) dikembalikan oleh Fakultas untuk pemeriksaan/koreksi nilai: {$alasan}",
                'pengajuan_id' => $this->pengajuan->id,
                'mahasiswa' => $mahasiswa,
                'nim' => $nim,
                'catatan' => $alasan,
                'tautan' => route('dasbor.dosen.tugas.yudisium.verifikasi', $this->pengajuan->id),
                'waktu' => now()->toIso8601String(),
                'tipe' => 'peringatan',
            ];
        }

        return [
            'judul' => 'Yudisium menunggu verifikasi Kaprodi',
            'pesan' => "{$mahasiswa} (NIM: {$nim}) telah disetujui Dosen PA dan menunggu verifikasi serta pengesahan Ketua Program Studi.",
            'pengajuan_id' => $this->pengajuan->id,
            'mahasiswa' => $mahasiswa,
            'nim' => $nim,
            'tautan' => route('dasbor.dosen.tugas.yudisium.verifikasi', $this->pengajuan->id),
            'waktu' => now()->toIso8601String(),
            'tipe' => 'info',
        ];
    }
}
