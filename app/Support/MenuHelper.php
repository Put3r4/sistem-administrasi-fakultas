<?php

namespace App\Support;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusRelasi;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Str;

/**
 * Pembantu Navigasi Menu & Pengalih Peran FRS UTS
 *
 * Mengelola resolusi peran aktif pengguna, menu navigasi berdasarkan peran dan Gate,
 * serta daftar entri pengalih peran dinamis berbasis basis data.
 */
class MenuHelper
{
    /**
     * Dapatkan kode peran aktif saat ini dari sesi, autentikasi, atau default.
     */
    public static function peranAktif(): string
    {
        $user = Auth::user();

        if (session()->has('peran_aktif')) {
            $peranAktif = str_replace('-', '_', strtolower((string) session('peran_aktif')));
            if ($user instanceof User) {
                if ($user->punyaPeranDiDb($peranAktif)) {
                    return $peranAktif;
                }
            } else {
                return $peranAktif;
            }
        }

        if ($user instanceof User) {
            $kode = $user->peranBawaan();
            if ($kode) {
                session(['peran_aktif' => $kode]);

                return $kode;
            }
        }

        return 'super_admin';
    }

    /**
     * Dapatkan label nama peran aktif saat ini.
     */
    public static function namaPeranAktif(?string $kode = null): string
    {
        $kode = $kode ?? static::peranAktif();
        $kode = str_replace('-', '_', strtolower($kode));

        $petaNama = [
            'super_admin' => 'Super Admin',
            'admin_fakultas' => 'Admin Fakultas',
            'mahasiswa' => 'Mahasiswa',
            'dosen' => 'Dosen',
            'dekan' => 'Dekan',
            'wakil_dekan' => 'Wakil Dekan',
        ];

        return $petaNama[$kode] ?? 'Super Admin';
    }

    /**
     * Dapatkan label nama peran ringkas 1 kata untuk header beranda publik.
     */
    public static function namaPeranRingkas(?string $kode = null): string
    {
        $kode = $kode ?? static::peranAktif();
        $kode = str_replace('-', '_', strtolower($kode));

        $petaRingkas = [
            'super_admin' => 'Superadmin',
            'admin_fakultas' => 'Admin',
            'mahasiswa' => 'Mahasiswa',
            'dosen' => 'Dosen',
            'dekan' => 'Dekan',
            'wakil_dekan' => 'Wadek',
        ];

        return $petaRingkas[$kode] ?? 'Akun';
    }

    /**
     * Dapatkan daftar grup menu untuk peran yang ditentukan,
     * disaring berdasarkan Gate otorisasi dan tampilan peran aktif.
     */
    public static function menuUntukPeran(?string $kode = null): array
    {
        $kode = $kode ?? static::peranAktif();
        $kunci = str_replace('_', '-', strtolower($kode));

        $menu = config("menu.{$kunci}") ?? config("menu.{$kode}");

        if (! is_array($menu)) {
            $menu = config('menu.super-admin') ?? [];
        }

        $user = Auth::user();

        // Saring item menu berdasarkan Gate otorisasi, lalu sisipkan lencana aksi tertunda
        $tersaring = static::saringMenuBerdasarkanGate($menu, $user);

        return LencanaMenu::sisipkan($tersaring, $user instanceof User ? $user : null, $kode);
    }

    /**
     * Saring grup menu dan item menu berdasarkan Gate otorisasi.
     */
    protected static function saringMenuBerdasarkanGate(array $groups, ?User $user): array
    {
        // Dalam mode demo/testing tanpa pengguna terautentikasi, tampilkan semua
        if (! $user) {
            return $groups;
        }

        $hasil = [];
        $tampilanAktif = session('tampilan_peran', 'Semua Jabatan');
        $labelJabatanDinamis = static::petaLabelJabatanDosen($user);

        foreach ($groups as $group) {
            $filteredItems = [];

            foreach ($group['item'] ?? [] as $item) {
                // Sembunyikan tombol Pengalih Peran di sidebar jika pengguna hanya memiliki 1 peran/entri
                if (($item['kunci'] ?? '') === 'pengalih-peran' && ! static::punyaMultiPeran($user)) {
                    continue;
                }

                // Periksa Gate pada item utama jika didefinisikan
                if (! empty($item['gate']) && ! Gate::forUser($user)->allows($item['gate'])) {
                    continue;
                }

                // Periksa sub-item jika ada
                if (! empty($item['sub_items']) && is_array($item['sub_items'])) {
                    $filteredSubItems = [];

                    foreach ($item['sub_items'] as $sub) {
                        if (! empty($sub['gate']) && ! Gate::forUser($user)->allows($sub['gate'])) {
                            continue;
                        }

                        if (! empty($sub['kunci']) && isset($labelJabatanDinamis[$sub['kunci']])) {
                            $sub['label'] = $labelJabatanDinamis[$sub['kunci']];
                        }

                        // Menyaring sub-menu berdasarkan tampilan_peran jika memilih sub-jabatan dosen tertentu
                        $tampilanUtamaDasar = ['Semua Jabatan', 'Dosen', 'Super Admin', 'Admin Fakultas', 'Dekan', 'Wakil Dekan', 'Mahasiswa'];
                        if (! in_array($tampilanAktif, $tampilanUtamaDasar, true)) {
                            $subLabel = strtolower($sub['label']);
                            $tampilanKecil = strtolower($tampilanAktif);

                            $kunciSub = (string) ($sub['kunci'] ?? '');
                            $cocok = str_contains($subLabel, $tampilanKecil)
                                || str_contains($tampilanKecil, $subLabel)
                                || (str_contains($tampilanKecil, 'dosen pa') && (
                                    str_contains($subLabel, '(pa)')
                                    || str_contains($subLabel, 'dosen pa')
                                    || in_array($kunciSub, ['dosen-pa', 'verifikasi-yudisium'], true)
                                ))
                                || (str_contains($tampilanKecil, 'kepala lab') && (str_contains($subLabel, 'laboratorium') || str_contains($subLabel, 'kepala lab')))
                                || (str_contains($tampilanKecil, 'kaprodi') && (
                                    str_contains($subLabel, 'kaprodi')
                                    || $kunciSub === 'verifikasi-yudisium'
                                ))
                                || (str_contains($tampilanKecil, 'sekprodi') && str_contains($subLabel, 'sekprodi'))
                                || (str_contains($tampilanKecil, 'pembimbing') && str_contains($subLabel, 'pembimbing'));

                            // Jika tampilan spesifik dipilih, hanya tampilkan sub-item yang relevan
                            if (! $cocok) {
                                continue;
                            }
                        }

                        $filteredSubItems[] = $sub;
                    }

                    // Jika item memiliki sub_items dan seluruh sub-item disaring keluar, lewati item induk
                    if (empty($filteredSubItems)) {
                        continue;
                    }

                    $item['sub_items'] = $filteredSubItems;
                }

                $filteredItems[] = $item;
            }

            if (! empty($filteredItems)) {
                $group['item'] = $filteredItems;
                $hasil[] = $group;
            }
        }

        return $hasil;
    }

    /**
     * Petakan label sub-menu jabatan dosen berdasarkan jabatan aktif pada basis data.
     *
     * @return array<string, string>
     */
    protected static function petaLabelJabatanDosen(User $user): array
    {
        if (! $user->punyaPeranDiDb(PeranKode::Dosen)) {
            return [];
        }

        $peta = [];
        $jabatanAktif = $user->jabatanAktif()->with('prodi')->get();

        foreach ($jabatanAktif as $jab) {
            $jenisEnum = $jab->jenis instanceof JenisJabatan ? $jab->jenis : JenisJabatan::tryFrom((string) $jab->jenis);
            $namaProdi = $jab->prodi?->nama ?? '';

            if ($jenisEnum === JenisJabatan::Kaprodi && ! isset($peta['kaprodi'])) {
                $peta['kaprodi'] = $namaProdi ? "Kaprodi {$namaProdi}" : 'Kaprodi';
            } elseif ($jenisEnum === JenisJabatan::Sekprodi && ! isset($peta['sekprodi'])) {
                $peta['sekprodi'] = $namaProdi ? "Sekprodi {$namaProdi}" : 'Sekprodi';
            } elseif ($jenisEnum === JenisJabatan::KepalaLab && ! isset($peta['kepala-lab'])) {
                $peta['kepala-lab'] = $jab->nama_lab
                    ? "Kepala Lab {$jab->nama_lab}"
                    : ($namaProdi ? "Kepala Lab {$namaProdi}" : 'Kepala Lab');
            }
        }

        return $peta;
    }

    /**
     * Dapatkan penanda sesi autentikasi yang tersimpan pada sesi pengguna untuk
     * menyinkronkan dan mereset posisi gulir menu navigasi saat awal login atau logout.
     */
    public static function tokenSesiNavigasi(): string
    {
        $token = session('frs_nav_session_token');

        if (! is_string($token) || $token === '') {
            return static::buatTokenSesiNavigasiBaru();
        }

        return $token;
    }

    /**
     * Buat dan simpan penanda sesi navigasi baru saat autentikasi masuk.
     */
    public static function buatTokenSesiNavigasiBaru(): string
    {
        $token = substr(
            hash_hmac('sha256', Str::uuid()->toString().'|'.(Auth::id() ?? 'guest'), (string) config('app.key')),
            0,
            24
        );
        session()->put('frs_nav_session_token', $token);

        return $token;
    }

    /**
     * Periksa apakah suatu item menu sedang aktif pada URL saat ini.
     */
    public static function isItemAktif(array $item): bool
    {
        $rute = $item['rute'] ?? '';
        if ($rute === 'dasbor') {
            return Request::routeIs([
                'dasbor',
                'dasbor.dosen',
                'dasbor.mahasiswa',
                'dasbor.admin-fakultas',
                'dasbor.dekan',
                'dasbor.wakil-dekan',
                'dasbor.super-admin',
            ]);
        }

        if ($rute === 'dasbor.pengumuman.index') {
            return Request::routeIs('dasbor.pengumuman.*');
        }

        if ($rute === 'dasbor.cuti-akademik') {
            return Request::routeIs([
                'dasbor.cuti-akademik',
                'dasbor.cuti-akademik.*',
                'dasbor.super-admin.cuti-akademik',
                'dasbor.super-admin.cuti-akademik.*',
            ]);
        }

        if (
            $rute === 'dasbor.super-admin.master-data'
            && in_array(static::peranAktif(), ['admin_fakultas', 'super_admin'], true)
            && Request::routeIs([
                'dasbor.super-admin.master-data.inventaris',
                'dasbor.super-admin.master-data.inventaris.*',
                'dasbor.super-admin.master-data.ruangan',
                'dasbor.super-admin.master-data.ruangan.*',
                'dasbor.admin-fakultas.inventaris',
                'dasbor.admin-fakultas.inventaris.*',
                'dasbor.admin-fakultas.ruangan',
                'dasbor.admin-fakultas.ruangan.*',
            ])
        ) {
            return false;
        }

        if (
            $rute === 'dasbor.admin-fakultas.inventaris'
            && Request::routeIs([
                'dasbor.admin-fakultas.inventaris',
                'dasbor.admin-fakultas.inventaris.*',
                'dasbor.super-admin.master-data.inventaris',
                'dasbor.super-admin.master-data.inventaris.*',
            ])
        ) {
            return true;
        }

        if (
            $rute === 'dasbor.admin-fakultas.ruangan'
            && Request::routeIs([
                'dasbor.admin-fakultas.ruangan',
                'dasbor.admin-fakultas.ruangan.*',
                'dasbor.super-admin.master-data.ruangan',
                'dasbor.super-admin.master-data.ruangan.*',
            ])
        ) {
            return true;
        }

        if (! empty($rute) && $rute !== '#' && ! str_starts_with($rute, '#') && (Request::routeIs($rute) || Request::routeIs($rute.'.*'))) {
            return true;
        }

        if (($item['kunci'] ?? '') === 'pengajuan-saya' && Request::routeIs('dasbor.dosen.ajukan*')) {
            return true;
        }

        if (($item['kunci'] ?? '') === 'tugas-jabatan' && Request::routeIs('dasbor.dosen.tugas*')) {
            return true;
        }

        // Cek sub-item jika ada (termasuk bila rute induk berupa anchor #...)
        if (! empty($item['sub_items']) && is_array($item['sub_items'])) {
            foreach ($item['sub_items'] as $sub) {
                if (! empty($sub['rute']) && (Request::routeIs($sub['rute']) || Request::routeIs($sub['rute'].'.*'))) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Dapatkan daftar entri tampilan spesifik pengguna dari basis data:
     * - Tiap peran dasar akun
     * - Tiap jabatan_dosen yang aktif
     * - Tiap relasi bimbingan aktif (PA / Pembimbing)
     *
     * @return array<int, array{tampilan: string, peran: string, label: string, jenis: string}>
     */
    public static function daftarEntriSpesifik(?User $user = null): array
    {
        $user = $user ?? Auth::user();

        if (! $user) {
            return [];
        }

        $entri = [];

        // 1. Entri Peran Dasar Akun (misal: Wakil Dekan, Dosen)
        $perans = $user->relationLoaded('perans') ? $user->perans : $user->perans()->get();
        foreach ($perans as $peran) {
            $kode = str_replace('-', '_', strtolower($peran->kode));
            $entri[] = [
                'tampilan' => $peran->nama,
                'peran' => $kode,
                'label' => $peran->nama,
                'jenis' => 'dasar',
            ];
        }

        // 2. Entri Jabatan Dosen Aktif (Kaprodi, Sekprodi, Kepala Lab) & Penugasan PA/Pembimbing
        if ($user->punyaPeranDiDb(PeranKode::Dosen)) {
            $jabatanAktif = $user->jabatanAktif()->with('prodi')->get();

            foreach ($jabatanAktif as $jab) {
                $jenisEnum = $jab->jenis instanceof JenisJabatan ? $jab->jenis : JenisJabatan::tryFrom((string) $jab->jenis);
                $namaProdi = $jab->prodi?->nama ?? '';

                $tampilan = match ($jenisEnum) {
                    JenisJabatan::Kaprodi => $namaProdi ? "Kaprodi {$namaProdi}" : 'Kaprodi',
                    JenisJabatan::Sekprodi => $namaProdi ? "Sekprodi {$namaProdi}" : 'Sekprodi',
                    JenisJabatan::KepalaLab => $jab->nama_lab ? "Kepala Lab {$jab->nama_lab}" : ($namaProdi ? "Kepala Lab {$namaProdi}" : 'Kepala Lab'),
                    default => 'Pejabat Struktural',
                };

                $entri[] = [
                    'tampilan' => $tampilan,
                    'peran' => 'dosen',
                    'label' => $tampilan,
                    'jenis' => 'jabatan',
                ];
            }

            // 3. Penetapan Pembimbing Akademik (PA) dari profil dosen ATAU relasi terkonfirmasi
            $punyaPa = (bool) ($user->profilDosen?->is_pembimbing_akademik)
                || $user->relasiSebagaiDosen()
                    ->where('jenis', JenisRelasi::Pa->value)
                    ->where('status', StatusRelasi::Dikonfirmasi->value)
                    ->where(function ($q) {
                        $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
                    })
                    ->exists();

            if ($punyaPa) {
                $entri[] = [
                    'tampilan' => 'Dosen PA',
                    'peran' => 'dosen',
                    'label' => 'Dosen Pembimbing Akademik (PA)',
                    'jenis' => 'relasi',
                ];
            }

            $punyaPembimbing = $user->relasiSebagaiDosen()
                ->whereIn('jenis', [JenisRelasi::Pembimbing1->value, JenisRelasi::Pembimbing2->value])
                ->where('status', StatusRelasi::Dikonfirmasi->value)
                ->where(function ($q) {
                    $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
                })
                ->exists();

            if ($punyaPembimbing) {
                $entri[] = [
                    'tampilan' => 'Pembimbing',
                    'peran' => 'dosen',
                    'label' => 'Pembimbing Tugas Akhir',
                    'jenis' => 'relasi',
                ];
            }
        }

        // Pastikan daftar unik berdasarkan tampilan
        return collect($entri)->unique('tampilan')->values()->all();
    }

    /**
     * Dapatkan daftar lengkap entri pengalih peran:
     * - 1 peran: 1 entri (tidak tampil tombol switch)
     * - 2 peran: 2 entri (tampil tombol langsung "Ganti Akun")
     * - >= 3 peran: opsi "Semua Jabatan (Bawaan)" bila relevan + daftar peran dalam dropdown
     *
     * @return array<int, array{tampilan: string, peran: string, label: string, jenis: string}>
     */
    public static function daftarEntriPengalih(?User $user = null): array
    {
        $user = $user ?? Auth::user();

        if (! $user) {
            $peranAktif = static::peranAktif();

            return [
                ['tampilan' => 'Semua Jabatan', 'peran' => $peranAktif, 'label' => 'Semua Jabatan (Bawaan)', 'jenis' => 'bawaan'],
                ['tampilan' => static::namaPeranAktif($peranAktif), 'peran' => $peranAktif, 'label' => static::namaPeranAktif($peranAktif), 'jenis' => 'dasar'],
            ];
        }

        $spesifik = static::daftarEntriSpesifik($user);

        // Jika <= 2 peran, kembalikan tepat apa adanya agar 2 peran menjadi tombol langsung "Ganti Akun"
        if (count($spesifik) <= 2) {
            return $spesifik;
        }

        // Jika >= 3 dan memiliki jabatan/relasi dosen, sertakan "Semua Jabatan" di awal dropdown
        $punyaSubDosen = collect($spesifik)->contains(fn ($item) => in_array($item['jenis'] ?? '', ['jabatan', 'relasi'], true));
        if ($punyaSubDosen) {
            array_unshift($spesifik, [
                'tampilan' => 'Semua Jabatan',
                'peran' => 'dosen',
                'label' => 'Semua Jabatan (Bawaan)',
                'jenis' => 'bawaan',
            ]);
        }

        return $spesifik;
    }

    /**
     * Validasi apakah suatu nama tampilan sah dan dimiliki oleh pengguna.
     */
    public static function validasiTampilan(User $user, string $tampilan): bool
    {
        $daftar = static::daftarEntriPengalih($user);

        foreach ($daftar as $item) {
            if ($item['tampilan'] === $tampilan) {
                return true;
            }
        }

        return false;
    }

    /**
     * Periksa apakah pengguna memiliki lebih dari satu entri tampilan
     * (misal multi-peran dasar, atau punya jabatan dosen / relasi bimbingan aktif).
     */
    public static function punyaMultiPeran(?User $user = null): bool
    {
        $user = $user ?? Auth::user();

        if (! $user) {
            return session('mode_pratinjau', false);
        }

        $daftar = static::daftarEntriPengalih($user);

        return count($daftar) > 1;
    }

    /**
     * Dapatkan chip tampilan aktif (misal "Tampilan: Dosen PA").
     */
    public static function tampilanAktif(): ?string
    {
        $tampilan = session('tampilan_peran');
        if ($tampilan && $tampilan !== 'Semua Jabatan') {
            return $tampilan;
        }

        return null;
    }
}
