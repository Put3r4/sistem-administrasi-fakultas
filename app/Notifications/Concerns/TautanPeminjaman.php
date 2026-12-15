<?php

namespace App\Notifications\Concerns;

use App\Enums\PeranKode;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\User;

trait TautanPeminjaman
{
    /**
     * Tautan notifikasi menuju antrean verifikasi atau detail pemohon.
     */
    protected function tautanPeminjaman(
        PeminjamanRuangan|PeminjamanInventaris $peminjaman,
        object $notifiable,
        string $target = 'admin'
    ): string {
        $isRuangan = $peminjaman instanceof PeminjamanRuangan;
        $tab = $isRuangan ? 'ruangan' : 'inventaris';

        if ($target === 'pemohon' && $notifiable instanceof User) {
            $prefix = $notifiable->punyaPeran(PeranKode::Mahasiswa) ? 'dasbor.mahasiswa' : 'dasbor.dosen';
            $namaRute = $isRuangan
                ? "{$prefix}.peminjaman-ruangan.show"
                : "{$prefix}.peminjaman-inventaris.show";

            return route($namaRute, $peminjaman->id);
        }

        if ($target === 'kalab' && $notifiable instanceof User && $notifiable->punyaPeran(PeranKode::Dosen)) {
            return route('dasbor.dosen.laboratorium', ['tab' => $tab]);
        }

        $ruteDetail = $isRuangan
            ? 'dasbor.sarpras.pemantauan.ruangan'
            : 'dasbor.sarpras.pemantauan.inventaris';

        // Prefer halaman Periksa (pemantauan detail) untuk staf.
        if (in_array($target, ['admin', 'staf', 'verifikator'], true)) {
            return route($ruteDetail, $peminjaman->id);
        }

        return route('dasbor.admin-fakultas.peminjaman', ['tab' => $tab]);
    }
}
