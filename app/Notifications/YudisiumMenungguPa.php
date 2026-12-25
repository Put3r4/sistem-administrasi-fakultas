<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class YudisiumMenungguPa extends Notification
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
                'judul' => 'Yudisium dikembalikan ke Dosen PA oleh Kaprodi',
                'pesan' => "Ketua Program Studi mengembalikan data yudisium {$mahasiswa} (NIM: {$nim}) untuk pemeriksaan ulang Dosen PA: {$alasan}",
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
            'judul' => 'Yudisium menunggu verifikasi PA',
            'pesan' => "{$mahasiswa} (NIM: {$nim}) mengirim data yudisium untuk verifikasi Surat Persetujuan Yudisium.",
            'pengajuan_id' => $this->pengajuan->id,
            'mahasiswa' => $mahasiswa,
            'nim' => $nim,
            'tautan' => route('dasbor.dosen.tugas.yudisium.verifikasi', $this->pengajuan->id),
            'waktu' => now()->toIso8601String(),
            'tipe' => 'info',
        ];
    }
}
