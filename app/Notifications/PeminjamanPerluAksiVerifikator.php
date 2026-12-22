<?php

namespace App\Notifications;

use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Notifications\Concerns\TautanPeminjaman;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PeminjamanPerluAksiVerifikator extends Notification
{
    use Queueable;
    use TautanPeminjaman;

    public const AKSI_SERAH_TERIMA = 'serah_terima';

    public const AKSI_KONFIRMASI_KEMBALI = 'konfirmasi_kembali';

    public const AKSI_VERIFIKASI_SELESAI_RUANGAN = 'verifikasi_selesai_ruangan';

    public const AKSI_MULAI_RUANGAN = 'mulai_ruangan';

    public const AKSI_REVISI_DIKIRIM_ULANG = 'revisi_dikirim_ulang';

    public function __construct(
        public PeminjamanRuangan|PeminjamanInventaris $peminjaman,
        public string $aksi,
        public string $target = 'admin'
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
        $nomor = $this->peminjaman->nomor_peminjaman;
        $isRuangan = $this->peminjaman instanceof PeminjamanRuangan;
        $jenis = $isRuangan ? 'ruangan' : 'inventaris';

        [$judul, $pesan] = match ($this->aksi) {
            self::AKSI_SERAH_TERIMA => [
                'Perlu Verifikasi Peminjaman',
                "Permohonan {$nomor} siap diverifikasi (berkas, form, dan swafoto pengajuan). Setujui untuk menyerahkan barang.",
            ],
            self::AKSI_KONFIRMASI_KEMBALI => [
                'Perlu Verifikasi Pengembalian',
                "Peminjam mengirim pengembalian + swafoto untuk {$nomor}. Status Dikembalikan — periksa barang lalu sahkan.",
            ],
            self::AKSI_MULAI_RUANGAN => [
                'Ruangan Mulai Digunakan',
                "Peminjam mengunggah swafoto mulai penggunaan untuk {$nomor}. Ruangan tercatat sedang digunakan.",
            ],
            self::AKSI_VERIFIKASI_SELESAI_RUANGAN => [
                'Swafoto Selesai Ruangan Menunggu Verifikasi',
                "Peminjam mengunggah swafoto selesai untuk {$nomor}. Silakan periksa dan verifikasi penyelesaian.",
            ],
            self::AKSI_REVISI_DIKIRIM_ULANG => [
                $isRuangan ? 'Revisi Peminjaman Ruangan Dikirim Ulang' : 'Revisi Peminjaman Inventaris Dikirim Ulang',
                "Peminjam mengirim ulang perbaikan berkas untuk {$nomor}. Permohonan kembali menunggu verifikasi.",
            ],
            default => [
                'Peminjaman Memerlukan Pemeriksaan',
                "Peminjaman {$nomor} memerlukan tindakan verifikasi.",
            ],
        };

        return [
            'judul' => $judul,
            'pesan' => $pesan,
            'peminjaman_id' => $this->peminjaman->id,
            'nomor_peminjaman' => $nomor,
            'jenis' => $jenis,
            'aksi' => $this->aksi,
            'tipe' => 'peringatan',
            'tautan' => $this->tautanPeminjaman($this->peminjaman, $notifiable, $this->target),
            'waktu' => now()->toIso8601String(),
        ];
    }
}
