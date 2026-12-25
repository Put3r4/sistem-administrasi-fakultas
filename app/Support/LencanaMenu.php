<?php

namespace App\Support;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusPrestasi;
use App\Enums\StatusRelasi;
use App\Enums\StatusTagihanMahasiswa;
use App\Enums\TahapYudisium;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PermohonanPerubahanData;
use App\Models\PrestasiMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\Ruangan;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Hitungan lencana sidebar: aksi tertunda per kunci menu dan peran aktif.
 */
class LencanaMenu
{
    private const TTL_DETIK = 45;

    /**
     * Sisipkan lencana ke grup menu yang sudah difilter Gate.
     *
     * @param  list<array<string, mixed>>  $groups
     * @return list<array<string, mixed>>
     */
    public static function sisipkan(array $groups, ?User $user, string $kodePeran): array
    {
        if (! $user) {
            return $groups;
        }

        $kode = str_replace('-', '_', strtolower($kodePeran));
        $tampilan = (string) session('tampilan_peran', 'Semua Jabatan');
        $kunciCache = 'lencana:'.$user->id.':'.$kode.':'.md5($tampilan);

        /** @var array<string, int> $hitung */
        $hitung = Cache::remember($kunciCache, self::TTL_DETIK, fn () => static::hitungSemua($user, $kode, $tampilan));

        foreach ($groups as &$group) {
            foreach ($group['item'] as &$item) {
                if (! empty($item['sub_items']) && is_array($item['sub_items'])) {
                    $jumlahAnak = 0;
                    foreach ($item['sub_items'] as &$sub) {
                        $kunciSub = (string) ($sub['kunci'] ?? '');
                        $nilaiSub = (int) ($hitung[$kunciSub] ?? 0);
                        if ($nilaiSub > 0) {
                            $sub['lencana'] = $nilaiSub;
                            $jumlahAnak += $nilaiSub;
                        }
                    }
                    unset($sub);

                    if ($jumlahAnak > 0) {
                        $item['lencana'] = $jumlahAnak;
                    }
                } else {
                    $kunci = (string) ($item['kunci'] ?? '');
                    $nilai = (int) ($hitung[$kunci] ?? 0);
                    if ($nilai > 0) {
                        $item['lencana'] = $nilai;
                    }
                }
            }
            unset($item);
        }
        unset($group);

        return $groups;
    }

    /**
     * Hapus cache lencana sidebar dosen untuk seluruh kombinasi tampilan jabatan utama.
     */
    public static function bersihkanDosen(int $userId): void
    {
        foreach (['Semua Jabatan', 'Dosen', 'Dosen PA', 'Kaprodi', ''] as $tampilan) {
            Cache::forget('lencana:'.$userId.':dosen:'.md5($tampilan));
        }
    }

    /**
     * Hapus cache lencana sidebar mahasiswa.
     */
    public static function bersihkanMahasiswa(int $userId): void
    {
        foreach (['Mahasiswa', 'Semua Jabatan', ''] as $tampilan) {
            Cache::forget('lencana:'.$userId.':mahasiswa:'.md5($tampilan));
        }
    }

    /**
     * Hapus cache lencana sidebar untuk Admin Fakultas dan Super Admin.
     */
    public static function bersihkanAdmin(int $userId): void
    {
        $daftarTampilan = array_values(array_unique(array_filter([
            'Semua Jabatan',
            'Admin Fakultas',
            'Super Admin',
            '',
            is_string(session('tampilan_peran')) ? session('tampilan_peran') : null,
        ], static fn (mixed $v): bool => is_string($v))));

        foreach (['admin_fakultas', 'super_admin'] as $kode) {
            foreach ($daftarTampilan as $tampilan) {
                Cache::forget('lencana:'.$userId.':'.$kode.':'.md5($tampilan));
            }
        }
    }

    /**
     * Hapus cache lencana sidebar seluruh staf administrasi aktif (Admin Fakultas & Super Admin).
     *
     * @param  iterable<int, User|int>|null  $pengguna
     */
    public static function bersihkanStafAdministrasi(?iterable $pengguna = null): void
    {
        if ($pengguna === null) {
            $ids = User::query()
                ->where('status_akun', StatusAkun::Aktif->value)
                ->whereHas('perans', fn (Builder $q) => $q->whereIn('kode', [
                    PeranKode::AdminFakultas->value,
                    PeranKode::SuperAdmin->value,
                ]))
                ->pluck('id');

            foreach ($ids as $id) {
                static::bersihkanAdmin((int) $id);
            }

            return;
        }

        foreach ($pengguna as $item) {
            $id = $item instanceof User ? (int) $item->id : (int) $item;
            if ($id > 0) {
                static::bersihkanAdmin($id);
            }
        }
    }

    /**
     * Hapus cache lencana sidebar untuk pengguna tertentu di seluruh peran aktifnya.
     */
    public static function bersihkanUntukUser(User $user): void
    {
        $id = (int) $user->id;
        static::bersihkanAdmin($id);
        static::bersihkanDosen($id);
        static::bersihkanMahasiswa($id);

        $daftarTampilan = array_values(array_unique(array_filter([
            'Semua Jabatan',
            'Dekan',
            'Wakil Dekan',
            '',
            is_string(session('tampilan_peran')) ? session('tampilan_peran') : null,
        ], static fn (mixed $v): bool => is_string($v))));

        $peranAktif = session()->has('peran_aktif')
            ? str_replace('-', '_', strtolower((string) session('peran_aktif')))
            : null;

        $daftarKode = array_values(array_unique(array_filter([
            'dekan',
            'wakil_dekan',
            $peranAktif,
        ])));

        foreach ($daftarKode as $kode) {
            foreach ($daftarTampilan as $tampilan) {
                Cache::forget('lencana:'.$id.':'.$kode.':'.md5($tampilan));
            }
        }
    }

    /**
     * @return array<string, int>
     */
    public static function hitungSemua(User $user, string $kodePeran, string $tampilan = 'Semua Jabatan'): array
    {
        return match ($kodePeran) {
            'mahasiswa' => static::hitungMahasiswa($user),
            'dosen' => static::hitungDosen($user, $tampilan),
            'admin_fakultas' => static::hitungAdminFakultas($user),
            'super_admin' => static::hitungSuperAdmin($user),
            'dekan', 'wakil_dekan' => static::hitungPimpinan($user),
            default => ['notifikasi' => static::unread($user)],
        };
    }

    /**
     * @return array<string, int>
     */
    private static function hitungMahasiswa(User $user): array
    {
        $layananSaya = Pengajuan::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak])
            ->count();

        $yudisium = PendaftaranYudisium::query()
            ->whereHas('pengajuan', fn (Builder $q) => $q->where('user_id', $user->id)->where('status', '!=', StatusPengajuan::Dibatalkan->value))
            ->where(function (Builder $q) {
                $q->where('tahap', TahapYudisium::RevisiMahasiswa->value)
                    ->orWhereHas('pengajuan', fn (Builder $pq) => $pq->where('status', StatusPengajuan::PerluRevisi));
            })
            ->count();

        $ruangan = PeminjamanRuangan::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                StatusPeminjamanRuangan::PerluRevisi,
                StatusPeminjamanRuangan::Disetujui,
                StatusPeminjamanRuangan::Digunakan,
            ])
            ->count();

        $inventaris = PeminjamanInventaris::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                StatusPeminjamanInventaris::PerluRevisi,
                StatusPeminjamanInventaris::Terlambat,
            ])
            ->count();

        $prestasi = PrestasiMahasiswa::query()
            ->where('user_id', $user->id)
            ->where('status', StatusPrestasi::Ditolak)
            ->count();

        $tagihanAktif = Schema::hasTable('tagihan_mahasiswa')
            ? TagihanMahasiswa::query()
                ->where('user_id', $user->id)
                ->whereIn('status', [
                    StatusTagihanMahasiswa::BelumLunas->value,
                    StatusTagihanMahasiswa::PerluRevisi->value,
                ])
                ->count()
            : 0;

        return [
            'layanan-saya' => $layananSaya,
            'pendaftaran-yudisium' => $yudisium,
            'peminjaman-ruangan' => $ruangan,
            'peminjaman-inventaris' => $inventaris,
            'prestasi' => $prestasi,
            'tagihan-mahasiswa' => $tagihanAktif,
            'notifikasi' => static::unread($user),
        ];
    }

    /**
     * @return array<string, int>
     */
    private static function hitungDosen(User $user, string $tampilan): array
    {
        $pengajuanSaya = Pengajuan::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak])
            ->count();

        $relasiMenunggu = RelasiAkademik::query()
            ->where('dosen_id', $user->id)
            ->where('status', StatusRelasi::MenungguKonfirmasi)
            ->count();

        $yudisiumMenungguPa = PendaftaranYudisium::query()
            ->where('dosen_pa_id', $user->id)
            ->where('status_pa', 'Menunggu')
            ->where('tahap', TahapYudisium::VerifikasiPa)
            ->whereHas('pengajuan', fn (Builder $q) => $q->where('status', '!=', StatusPengajuan::Dibatalkan->value))
            ->count();

        $yudisiumMenungguKaprodi = 0;
        if (method_exists($user, 'punyaJabatan') && $user->punyaJabatan(JenisJabatan::Kaprodi)) {
            $prodiKaprodiIds = $user->cakupanProdiJabatanIds(JenisJabatan::Kaprodi);
            if ($prodiKaprodiIds !== []) {
                $yudisiumMenungguKaprodi = PendaftaranYudisium::query()
                    ->where('status_kaprodi', 'Menunggu')
                    ->where('tahap', TahapYudisium::MenungguKaprodi)
                    ->whereHas('pengajuan', function (Builder $q) use ($prodiKaprodiIds) {
                        $q->where('status', '!=', StatusPengajuan::Dibatalkan->value)
                            ->whereHas('user.profilMahasiswa', fn (Builder $mq) => $mq->whereIn('prodi_id', $prodiKaprodiIds));
                    })
                    ->count();
            }
        }

        $relasiPa = RelasiAkademik::query()
            ->where('dosen_id', $user->id)
            ->where('status', StatusRelasi::MenungguKonfirmasi)
            ->where('jenis', JenisRelasi::Pa)
            ->count();

        $kepalaLab = static::hitungKepalaLab($user);

        $ruangan = PeminjamanRuangan::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                StatusPeminjamanRuangan::PerluRevisi,
                StatusPeminjamanRuangan::Disetujui,
                StatusPeminjamanRuangan::Digunakan,
            ])
            ->count();

        $inventaris = PeminjamanInventaris::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                StatusPeminjamanInventaris::PerluRevisi,
                StatusPeminjamanInventaris::Terlambat,
            ])
            ->count();

        return [
            'pengajuan-saya' => $pengajuanSaya,
            'konfirmasi-relasi' => $relasiMenunggu,
            'dosen-pa' => $relasiPa,
            'verifikasi-yudisium' => $yudisiumMenungguPa + $yudisiumMenungguKaprodi,
            // Antrean pengesahan yudisium Kaprodi ditampilkan pada menu Verifikasi Yudisium agar tidak dihitung ganda.
            'kaprodi' => 0,
            'kepala-lab' => $kepalaLab,
            'peminjaman-ruangan' => $ruangan,
            'peminjaman-inventaris' => $inventaris,
            'notifikasi' => static::unread($user),
        ];
    }

    private static function hitungKepalaLab(User $user): int
    {
        if (! method_exists($user, 'apakahKepalaLabAktif') || ! $user->apakahKepalaLabAktif()) {
            return 0;
        }

        $prodiIds = method_exists($user, 'cakupanProdiKepalaLabIds')
            ? $user->cakupanProdiKepalaLabIds()
            : [];

        if ($prodiIds === []) {
            return 0;
        }

        $ruanganLabIds = Ruangan::query()
            ->whereHas('prodis', fn (Builder $q) => $q->whereIn('prodi.id', $prodiIds))
            ->pluck('id')
            ->all();

        if ($ruanganLabIds === []) {
            return 0;
        }

        $ruangan = PeminjamanRuangan::query()
            ->whereIn('ruangan_id', $ruanganLabIds)
            ->whereIn('status', [
                StatusPeminjamanRuangan::Diajukan,
                StatusPeminjamanRuangan::MenungguVerifikasiSelesai,
            ])
            ->count();

        $inventaris = PeminjamanInventaris::query()
            ->whereHas('details.inventaris', fn (Builder $q) => $q->whereIn('ruangan_id', $ruanganLabIds))
            ->whereIn('status', [
                StatusPeminjamanInventaris::Diajukan,
                StatusPeminjamanInventaris::Dikembalikan,
                StatusPeminjamanInventaris::MenungguKonfirmasi,
            ])
            ->count();

        return $ruangan + $inventaris;
    }

    /**
     * @return array<string, int>
     */
    private static function hitungAdminFakultas(User $user): array
    {
        $antreanTagihan = Schema::hasTable('tagihan_mahasiswa')
            ? TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::MenungguVerifikasi->value)
                ->count()
            : 0;

        return [
            'antrean-verifikasi' => Pengajuan::query()->antreanVerifikasi()->count(),
            'perubahan-data' => static::hitungPerubahanData($user),
            'pembayaran' => static::hitungPembayaranMenunggu(),
            'tagihan' => $antreanTagihan,
            'peminjaman' => static::hitungPeminjamanSarpras(),
            'prestasi' => PrestasiMahasiswa::query()->where('status', StatusPrestasi::Menunggu)->count(),
            'notifikasi' => static::unread($user),
        ];
    }

    /**
     * @return array<string, int>
     */
    private static function hitungSuperAdmin(User $user): array
    {
        $antreanTagihan = Schema::hasTable('tagihan_mahasiswa')
            ? TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::MenungguVerifikasi->value)
                ->count()
            : 0;

        return [
            'antrean-verifikasi' => Pengajuan::query()->antreanVerifikasi()->count(),
            'perubahan-data' => static::hitungPerubahanData($user),
            'pembayaran' => static::hitungPembayaranMenunggu(),
            'tagihan' => $antreanTagihan,
            'peminjaman' => static::hitungPeminjamanSarpras(),
            'prestasi' => PrestasiMahasiswa::query()->where('status', StatusPrestasi::Menunggu)->count(),
            'verifikasi-akun' => User::query()->where('status_akun', StatusAkun::Menunggu)->count(),
            'notifikasi' => static::unread($user),
        ];
    }

    /**
     * @return array<string, int>
     */
    private static function hitungPimpinan(User $user): array
    {
        return [
            'persetujuan' => Pengajuan::query()
                ->where('status', StatusPengajuan::DalamVerifikasi)
                ->count(),
            'notifikasi' => static::unread($user),
        ];
    }

    private static function hitungPerubahanData(User $user): int
    {
        $kueri = PermohonanPerubahanData::query()
            ->where('user_id', '!=', $user->id)
            ->menunggu();

        if (! $user->punyaPeran(PeranKode::SuperAdmin) && ! $user->punyaPeranDiDb(PeranKode::SuperAdmin)) {
            $kueri->whereDoesntHave('user.perans', fn (Builder $q) => $q->whereIn('kode', [
                PeranKode::SuperAdmin->value,
                PeranKode::AdminFakultas->value,
            ]));
        }

        return $kueri->count();
    }

    private static function hitungPembayaranMenunggu(): int
    {
        return Pengajuan::query()
            ->bukanDrafAtauDibatalkan()
            ->whereHas('statusPersyaratan', function (Builder $sp) {
                $sp->where('status', StatusPersyaratan::Menunggu->value)
                    ->whereHas('persyaratan', fn (Builder $p) => $p->where('kode_slot', 'like', '%bayar%'));
            })
            ->count();
    }

    private static function hitungPeminjamanSarpras(): int
    {
        $ruangan = PeminjamanRuangan::query()
            ->whereIn('status', [
                StatusPeminjamanRuangan::Diajukan,
                StatusPeminjamanRuangan::MenungguVerifikasiSelesai,
            ])
            ->count();

        $inventaris = PeminjamanInventaris::query()
            ->whereIn('status', [
                StatusPeminjamanInventaris::Diajukan,
                StatusPeminjamanInventaris::Dikembalikan,
                StatusPeminjamanInventaris::MenungguKonfirmasi,
                StatusPeminjamanInventaris::Terlambat,
            ])
            ->count();

        return $ruangan + $inventaris;
    }

    private static function unread(User $user): int
    {
        return $user->unreadNotifications()->count();
    }
}
