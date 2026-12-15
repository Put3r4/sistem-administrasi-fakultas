<?php

namespace App\Support;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SesiKeamananHelper
{
    public const SESSION_KEY_INGAT_SAYA = 'remember_me_active';

    public const SESSION_KEY_AKTIVITAS_SERVER = 'frs_aktivitas_terakhir_server';

    /**
     * Daftar kode peran kelompok staf, dosen, dan pimpinan yang mendapat durasi idle lebih panjang.
     *
     * @var array<int, string>
     */
    private const PERAN_DURASI_PANJANG = [
        PeranKode::Dosen->value,
        PeranKode::AdminFakultas->value,
        PeranKode::Dekan->value,
        PeranKode::WakilDekan->value,
        PeranKode::SuperAdmin->value,
    ];

    /**
     * Hitung batas waktu tidak aktif (idle timeout) dalam satuan menit berdasarkan pengguna & peran aktif.
     */
    public static function durasiIdleMenit(?User $user = null): int
    {
        $idleMahasiswa = max(1, (int) config('frs.sesi_keamanan.idle_mahasiswa_menit', 5));
        $idleStaf = max($idleMahasiswa, (int) config('frs.sesi_keamanan.idle_staf_menit', 10));

        $pengguna = $user ?? (Auth::check() ? Auth::user() : null);
        if (! $pengguna instanceof User) {
            return $idleMahasiswa;
        }

        $statusAkun = is_string($pengguna->status_akun)
            ? $pengguna->status_akun
            : $pengguna->status_akun?->value;

        if ($statusAkun !== StatusAkun::Aktif->value && ! $pengguna->punyaPeranDiDb(PeranKode::SuperAdmin)) {
            return $idleMahasiswa;
        }

        $peranAktif = static::resolusiKodePeranAktif($pengguna);
        if ($peranAktif !== null && in_array($peranAktif, self::PERAN_DURASI_PANJANG, true)) {
            return $idleStaf;
        }

        return $idleMahasiswa;
    }

    /**
     * Dapatkan konfigurasi lengkap timer sesi untuk dikirim ke komponen Alpine.js di browser.
     *
     * @return array{
     *     user_id: int|null,
     *     ingat_saya: bool,
     *     total_idle_detik: int,
     *     ambang_hening_detik: int,
     *     peringatan_detik: int,
     *     heartbeat_aktif_detik: int,
     *     heartbeat_ingat_saya_detik: int,
     *     batas_menit: int
     * }
     */
    public static function konfigurasiBrowser(?Request $request = null): array
    {
        $user = Auth::user();
        $batasMenit = static::durasiIdleMenit($user instanceof User ? $user : null);
        $totalIdleDetik = $batasMenit * 60;
        $peringatanDetik = min(
            max(10, (int) config('frs.sesi_keamanan.peringatan_detik', 60)),
            max(10, $totalIdleDetik - 10)
        );
        $ambangHeningDetik = max(10, $totalIdleDetik - $peringatanDetik);

        return [
            'user_id' => $user?->getAuthIdentifier() ? (int) $user->getAuthIdentifier() : null,
            'ingat_saya' => static::apakahIngatSayaAktif($request),
            'total_idle_detik' => $totalIdleDetik,
            'ambang_hening_detik' => $ambangHeningDetik,
            'peringatan_detik' => $peringatanDetik,
            'heartbeat_aktif_detik' => max(15, (int) config('frs.sesi_keamanan.heartbeat_aktif_detik', 60)),
            'heartbeat_ingat_saya_detik' => max(30, (int) config('frs.sesi_keamanan.heartbeat_ingat_saya_detik', 120)),
            'batas_menit' => $batasMenit,
        ];
    }

    /**
     * Periksa apakah sesi saat ini dilindungi oleh fitur "Ingat saya" (Remember Me).
     */
    public static function apakahIngatSayaAktif(?Request $request = null): bool
    {
        if (session()->get(self::SESSION_KEY_INGAT_SAYA, false) === true) {
            return true;
        }

        $guard = Auth::guard('web');
        if ($guard instanceof SessionGuard) {
            if ($guard->viaRemember()) {
                return true;
            }

            $req = $request ?? request();
            if ($req instanceof Request && $req->cookies->has($guard->getRecallerName())) {
                return true;
            }
        }

        return false;
    }

    /**
     * Dapatkan durasi cookie Remember Me dalam satuan menit (bawaan 7 hari = 10.080 menit).
     */
    public static function durasiIngatSayaMenit(): int
    {
        $hari = max(1, (int) config('frs.sesi_keamanan.ingat_saya_hari', 7));

        return $hari * 24 * 60;
    }

    /**
     * Tandai metadata keamanan sesi segera setelah autentikasi login / 2FA berhasil.
     */
    public static function tandaiSesiBaruLogin(Request $request, bool $remember): void
    {
        if ($remember) {
            $request->session()->put(self::SESSION_KEY_INGAT_SAYA, true);
        } else {
            $request->session()->forget(self::SESSION_KEY_INGAT_SAYA);
        }

        $request->session()->put(self::SESSION_KEY_AKTIVITAS_SERVER, now()->getTimestamp());
    }

    /**
     * Format pesan peringatan standar saat sesi diakhiri otomatis karena tidak aktif.
     */
    public static function pesanTimeout(int $batasMenit): string
    {
        return "Sesi Anda telah berakhir karena tidak ada aktivitas selama {$batasMenit} menit. Silakan masuk kembali untuk melanjutkan.";
    }

    /**
     * Resolusi kode peran aktif pengguna secara aman tanpa fallback palsu ke super_admin.
     */
    private static function resolusiKodePeranAktif(User $user): ?string
    {
        if (
            Auth::check()
            && (int) Auth::id() === (int) $user->id
            && session()->has('peran_aktif')
        ) {
            $peranSesi = str_replace('-', '_', strtolower((string) session('peran_aktif')));
            if ($user->punyaPeranDiDb($peranSesi)) {
                return $peranSesi;
            }
        }

        return $user->peranBawaan();
    }
}
