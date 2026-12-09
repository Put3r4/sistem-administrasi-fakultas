<?php

namespace App\Notifications;

use App\Models\Dokumen;
use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NotifikasiTurnitinMahasiswa extends Notification
{
    use Queueable;

    public function __construct(
        public Pengajuan $pengajuan,
        public string $tipe,
        public ?Dokumen $dokumen = null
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
        $tiket = $this->pengajuan->nomor_tiket ?? '-';

        if ($this->tipe === 'diproses') {
            return [
                'judul' => 'Berkas Disetujui — Sedang Uji Turnitin',
                'pesan' => "Berkas persyaratan untuk {$tiket} telah disetujui dan naskah Anda sedang diproses uji plagiasi (Turnitin) oleh Admin Fakultas.",
                'pengajuan_id' => $this->pengajuan->id,
                'nomor_tiket' => $tiket,
                'tautan' => route('dasbor.mahasiswa.pengajuan.show', $this->pengajuan->id),
                'waktu' => now()->toIso8601String(),
            ];
        }

        if ($this->tipe === 'terbit') {
            $nomorSurat = $this->dokumen?->nomor_surat ?? $tiket;
            $hasil = $this->pengajuan->snapshot_data['hasil_turnitin'] ?? [];
            $status = $hasil['status_kelolosan'] ?? ($hasil['pernyataan'] ?? 'LOLOS');
            $persen = Pengajuan::bulatkanPersentaseTurnitin($hasil['persentase_similaritas'] ?? null) ?? 0;

            return [
                'judul' => 'Hasil Pemeriksaan Turnitin Terbit',
                'pesan' => "Hasil pemeriksaan Turnitin {$nomorSurat} telah terbit: {$status} ({$persen} persen).",
                'pengajuan_id' => $this->pengajuan->id,
                'nomor_dokumen' => $nomorSurat,
                'status_kelolosan' => $status,
                'persentase' => $persen,
                'tautan' => route('dasbor.mahasiswa.pengajuan.show', $this->pengajuan->id),
                'waktu' => now()->toIso8601String(),
            ];
        }

        return [
            'judul' => 'Naskah Turnitin Diterima',
            'pesan' => "Naskah untuk {$tiket} telah diterima dan menunggu pemeriksaan.",
            'pengajuan_id' => $this->pengajuan->id,
            'nomor_tiket' => $tiket,
            'tautan' => route('dasbor.mahasiswa.pengajuan.show', $this->pengajuan->id),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
