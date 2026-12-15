<?php

namespace App\Support;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\User;
use App\Notifications\PeminjamanPerluAksiVerifikator;
use Illuminate\Support\Collection;

class NotifikasiPeminjaman
{
    /**
     * Kirim notifikasi aksi verifikasi ke Admin Fakultas (+ Kalab relevan untuk inventaris lab).
     */
    public static function keVerifikator(
        PeminjamanRuangan|PeminjamanInventaris $peminjaman,
        string $aksi
    ): void {
        foreach (self::adminsAktif() as $admin) {
            $admin->notify(new PeminjamanPerluAksiVerifikator($peminjaman, $aksi, 'admin'));
        }

        if ($peminjaman instanceof PeminjamanInventaris) {
            foreach (self::kalabUntukInventaris($peminjaman) as $kalab) {
                $kalab->notify(new PeminjamanPerluAksiVerifikator($peminjaman, $aksi, 'kalab'));
            }
        }

        if ($peminjaman instanceof PeminjamanRuangan) {
            foreach (self::kalabUntukRuangan($peminjaman) as $kalab) {
                $kalab->notify(new PeminjamanPerluAksiVerifikator($peminjaman, $aksi, 'kalab'));
            }
        }
    }

    /**
     * @return Collection<int, User>
     */
    public static function adminsAktif(): Collection
    {
        return User::query()
            ->whereHas('perans', fn ($q) => $q->where('kode', PeranKode::AdminFakultas->value))
            ->where('status_akun', StatusAkun::Aktif)
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    public static function kalabUntukInventaris(PeminjamanInventaris $peminjaman): Collection
    {
        $peminjaman->loadMissing('details.inventaris.ruangan.prodis');
        $prodiIds = $peminjaman->details->flatMap(function ($d) {
            return $d->inventaris?->ruangan?->prodis->pluck('id') ?? collect();
        })->unique()->filter()->values()->all();

        if ($prodiIds === []) {
            return collect();
        }

        return User::query()
            ->whereHas('jabatanAktif', fn ($q) => $q->where('jenis', JenisJabatan::KepalaLab)->whereIn('prodi_id', $prodiIds))
            ->where('status_akun', StatusAkun::Aktif)
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    public static function kalabUntukRuangan(PeminjamanRuangan $peminjaman): Collection
    {
        $peminjaman->loadMissing('ruangan.prodis');
        $prodiIds = $peminjaman->ruangan?->prodis->pluck('id')->all() ?? [];

        if ($prodiIds === []) {
            return collect();
        }

        return User::query()
            ->whereHas('jabatanAktif', fn ($q) => $q->where('jenis', JenisJabatan::KepalaLab)->whereIn('prodi_id', $prodiIds))
            ->where('status_akun', StatusAkun::Aktif)
            ->get();
    }
}
