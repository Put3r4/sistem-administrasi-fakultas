<?php

namespace App\Support;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification as NotificationFacade;

class NotifikasiAdministrasi
{
    /**
     * Ambil seluruh akun staf administrasi aktif (Admin Fakultas dan Super Admin).
     *
     * @return Collection<int, User>
     */
    public static function penerimaAktif(?int $kecualikanUserId = null): Collection
    {
        return User::query()
            ->where('status_akun', StatusAkun::Aktif->value)
            ->whereNull('dianonimkan_pada')
            ->when($kecualikanUserId !== null, fn ($q) => $q->whereKeyNot($kecualikanUserId))
            ->whereHas('perans', fn ($q) => $q->whereIn('kode', [
                PeranKode::AdminFakultas->value,
                PeranKode::SuperAdmin->value,
            ]))
            ->get();
    }

    /**
     * Kirim notifikasi masuk ke seluruh Admin Fakultas dan Super Admin aktif
     * sekaligus membersihkan cache lencana sidebar mereka.
     *
     * @return Collection<int, User>
     */
    public static function kirimKeStafAktif(Notification $notifikasi, ?int $kecualikanUserId = null): Collection
    {
        $penerima = self::penerimaAktif($kecualikanUserId);

        if ($penerima->isNotEmpty()) {
            NotificationFacade::send($penerima, $notifikasi);
            LencanaMenu::bersihkanStafAdministrasi($penerima);
        }

        return $penerima;
    }
}
