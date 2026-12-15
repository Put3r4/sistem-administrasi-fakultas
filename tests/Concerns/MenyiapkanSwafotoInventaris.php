<?php

namespace Tests\Concerns;

use App\Enums\JenisBerkas;
use App\Models\Berkas;
use App\Models\PeminjamanInventaris;
use App\Models\User;
use App\Services\PeminjamanInventarisService;
use App\Support\PenilaianBerkasPeminjaman;

/**
 * Pembantu uji: menyiapkan bukti swafoto peminjaman inventaris.
 */
trait MenyiapkanSwafotoInventaris
{
    protected function buatBerkasSwafoto(?User $pemohon = null, ?PeminjamanInventaris $peminjaman = null): Berkas
    {
        $userId = $pemohon?->id ?? $peminjaman?->user_id;

        return Berkas::factory()->create([
            'jenis' => JenisBerkas::SelfiePeminjaman,
            'diunggah_oleh' => $userId,
            'mime' => 'image/jpeg',
            'nama_asli' => 'swafoto.jpg',
            'sensitif' => true,
        ]);
    }

    /**
     * Tandai seluruh slot berkas (termasuk swafoto pengajuan) sebagai Sesuai.
     */
    protected function tandaiBerkasInventarisSiapDisetujui(PeminjamanInventaris $peminjaman, User $petugas): PeminjamanInventaris
    {
        $penilaian = is_array($peminjaman->penilaian_berkas) ? $peminjaman->penilaian_berkas : [];

        foreach (PenilaianBerkasPeminjaman::slotTersedia($peminjaman) as $slot) {
            $penilaian = PenilaianBerkasPeminjaman::gabungPenilaian(
                $penilaian,
                $slot['kunci'],
                PenilaianBerkasPeminjaman::STATUS_SESUAI,
                null,
                $petugas
            );
        }

        $peminjaman->update(['penilaian_berkas' => $penilaian]);

        return $peminjaman->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, array{inventaris_id: int, jumlah: int}>  $items
     */
    protected function ajukanInventarisDenganSelfie(User $pemohon, array $data, array $items): PeminjamanInventaris
    {
        if (empty($data['selfie_mulai_berkas_id'])) {
            $data['selfie_mulai_berkas_id'] = $this->buatBerkasSwafoto($pemohon)->id;
        }

        return app(PeminjamanInventarisService::class)->ajukan($pemohon, $data, $items);
    }

    /**
     * Legacy helper: pastikan selfie pengajuan sudah ada (kini diisi saat ajukan).
     */
    protected function unggahSwafotoPengambilan(PeminjamanInventaris $peminjaman): PeminjamanInventaris
    {
        if ($peminjaman->selfie_mulai_berkas_id) {
            return $peminjaman->fresh();
        }

        $peminjaman->update([
            'selfie_mulai_berkas_id' => $this->buatBerkasSwafoto(peminjaman: $peminjaman)->id,
        ]);

        return $peminjaman->fresh();
    }

    /**
     * Ajukan + nilai berkas siap + setujui → Dipinjam.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, array{inventaris_id: int, jumlah: int}>  $items
     */
    protected function ajukanNilaiDanSetujuiInventaris(User $pemohon, User $petugas, array $data, array $items): PeminjamanInventaris
    {
        $pinjam = $this->ajukanInventarisDenganSelfie($pemohon, $data, $items);
        $this->tandaiBerkasInventarisSiapDisetujui($pinjam, $petugas);

        return app(PeminjamanInventarisService::class)->setujui($pinjam->fresh(), $petugas);
    }

    /**
     * Unggah swafoto pengembalian: status menjadi Dikembalikan.
     */
    protected function unggahSwafotoPengembalian(PeminjamanInventaris $peminjaman): PeminjamanInventaris
    {
        $peminjaman->loadMissing('user');

        return app(PeminjamanInventarisService::class)->unggahSelfieKembali(
            $peminjaman,
            $peminjaman->user,
            $this->buatBerkasSwafoto(peminjaman: $peminjaman)
        );
    }
}
