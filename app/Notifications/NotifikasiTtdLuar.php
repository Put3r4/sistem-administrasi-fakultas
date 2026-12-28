<?php

namespace App\Notifications;

use App\Models\Pengajuan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NotifikasiTtdLuar extends Notification
{
    use Queueable;

    public function __construct(
        public Pengajuan $pengajuan,
        public string $tahap,
        public ?string $catatan = null,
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
        $tiket = $this->pengajuan->nomor_tiket ?? 'Permohonan';
        $namaLayanan = $this->pengajuan->layanan?->nama ?? 'Layanan Administrasi';
        $namaPemohon = $this->pengajuan->user?->name ?? 'Mahasiswa';
        $catatanBersih = trim((string) ($this->catatan ?? ''));

        $detail = match ($this->tahap) {
            'menunggu_pengesahan_pa' => [
                'judul' => 'Menunggu Paraf Digital Dosen PA',
                'pesan' => "{$namaPemohon} mengajukan {$namaLayanan} ({$tiket}). Silakan periksa dan sahkan paraf digital Dosen PA.",
                'tautan' => route('dasbor.dosen.tugas.pengajuan.show', $this->pengajuan->id),
                'tipe' => 'info',
            ],
            'menunggu_pengesahan_kaprodi' => [
                'judul' => 'Menunggu TTD Digital Ketua Program Studi',
                'pesan' => "{$namaPemohon} mengajukan {$namaLayanan} ({$tiket}). Silakan periksa dan sahkan TTD digital Ketua Program Studi.",
                'tautan' => route('dasbor.dosen.tugas.pengajuan.show', $this->pengajuan->id),
                'tipe' => 'info',
            ],
            'pengesahan_internal_pa' => [
                'judul' => 'Paraf Digital Dosen PA Disahkan',
                'pesan' => "Dosen Pembimbing Akademik telah mengesahkan permohonan {$namaLayanan} ({$tiket}).",
                'tautan' => $this->pengajuan->tautanDetailUntuk($notifiable),
                'tipe' => 'sukses',
            ],
            'pengesahan_internal_kaprodi' => [
                'judul' => 'TTD Digital Ketua Program Studi Disahkan',
                'pesan' => "Ketua Program Studi telah mengesahkan permohonan {$namaLayanan} ({$tiket}).",
                'tautan' => $this->pengajuan->tautanDetailUntuk($notifiable),
                'tipe' => 'sukses',
            ],
            'dokumen_siap_ttd_luar' => [
                'judul' => 'Dokumen Ber-TTD Dekan Siap Diunduh',
                'pesan' => "Lembar {$namaLayanan} ({$tiket}) telah disahkan Dekan. Unduh, cetak, lengkapi TTD/paraf pihak terkait, lalu unggah hasil pindaiannya."
                    .($catatanBersih !== '' ? " {$catatanBersih}" : ''),
                'tautan' => $this->pengajuan->tautanDetailUntuk($notifiable),
                'tipe' => 'info',
            ],
            'pengingat_batas_ttd_luar' => [
                'judul' => 'Pengingat Batas Waktu Unggah Scan Persetujuan',
                'pesan' => "Segera unggah hasil scan berparaf untuk {$namaLayanan} ({$tiket}) sebelum batas waktu berakhir agar permohonan tidak kedaluwarsa."
                    .($catatanBersih !== '' ? " {$catatanBersih}" : ''),
                'tautan' => $this->pengajuan->tautanDetailUntuk($notifiable),
                'tipe' => 'peringatan',
            ],
            'scan_diunggah_pemohon' => [
                'judul' => 'Scan Persetujuan Berparaf Siap Dikonfirmasi',
                'pesan' => "{$namaPemohon} telah mengunggah hasil pindaian berparaf untuk {$namaLayanan} ({$tiket}). Silakan lakukan pemeriksaan dan konfirmasi akhir.",
                'tautan' => route('dasbor.admin-fakultas.antrean.show', $this->pengajuan->id),
                'tipe' => 'info',
            ],
            'scan_perlu_unggah_ulang' => [
                'judul' => 'Scan Persetujuan Perlu Diunggah Ulang',
                'pesan' => "Hasil pindaian persetujuan {$namaLayanan} ({$tiket}) perlu diperbaiki dan diunggah ulang."
                    .($catatanBersih !== '' ? " Catatan: {$catatanBersih}" : ''),
                'tautan' => $this->pengajuan->tautanDetailUntuk($notifiable),
                'tipe' => 'peringatan',
            ],
            'selesai_terkonfirmasi' => [
                'judul' => 'Permohonan Selesai & Dokumen Sah Lengkap',
                'pesan' => "Scan berparaf untuk {$namaLayanan} ({$tiket}) telah dikonfirmasi lengkap oleh Fakultas. Status verifikasi QR dokumen kini Sah & Lengkap.",
                'tautan' => $this->pengajuan->tautanDetailUntuk($notifiable),
                'tipe' => 'sukses',
            ],
            default => [
                'judul' => "Pembaruan {$namaLayanan}",
                'pesan' => "Ada pembaruan pada pengajuan {$namaLayanan} ({$tiket}).",
                'tautan' => $this->pengajuan->tautanDetailUntuk($notifiable),
                'tipe' => 'info',
            ],
        };

        return [
            'judul' => $detail['judul'],
            'pesan' => $detail['pesan'],
            'pengajuan_id' => $this->pengajuan->id,
            'nomor_tiket' => $tiket,
            'tahap' => $this->tahap,
            'catatan' => $catatanBersih !== '' ? $catatanBersih : null,
            'tautan' => $detail['tautan'],
            'tipe' => $detail['tipe'],
            'waktu' => now()->toIso8601String(),
        ];
    }
}
