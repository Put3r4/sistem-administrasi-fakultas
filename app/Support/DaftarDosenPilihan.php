<?php

namespace App\Support;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class DaftarDosenPilihan
{
    /**
     * Daftar dosen aktif untuk pemilih formulir, diurutkan nama, diambil sekali tiap permintaan.
     *
     * @return list<array{id: string, nama: string, nidn: string, prodi_id: string, prodi_kode: string, prodi_nama: string, label: string, label_lintas: string}>
     */
    public static function opsi(): array
    {
        return once(function (): array {
            if (! Schema::hasTable('users') || ! Schema::hasTable('peran')) {
                return [];
            }

            return User::query()
                ->whereHas('perans', fn ($query) => $query->where('kode', PeranKode::Dosen->value))
                ->where('status_akun', StatusAkun::Aktif->value)
                ->whereNull('dianonimkan_pada')
                ->with('profilDosen.prodi')
                ->orderBy('nama')
                ->get()
                ->map(fn (User $dosen): array => self::bentukOpsi($dosen))
                ->values()
                ->all();
        });
    }

    /**
     * Susun opsi dari koleksi yang sudah disiapkan pemanggil.
     *
     * @param  iterable<int, User|array<string, mixed>>  $dosenList
     * @return list<array{id: string, nama: string, nidn: string, prodi_id: string, prodi_kode: string, prodi_nama: string, label: string, label_lintas: string}>
     */
    public static function dariDaftar(iterable $dosenList): array
    {
        $hasil = [];

        foreach ($dosenList as $dosen) {
            if ($dosen instanceof User) {
                $hasil[] = self::bentukOpsi($dosen);

                continue;
            }

            if (! is_array($dosen)) {
                continue;
            }

            $nama = trim((string) ($dosen['nama'] ?? $dosen['name'] ?? ''));
            $nidn = trim((string) ($dosen['nidn'] ?? ''));
            $kode = trim((string) ($dosen['prodi_kode'] ?? ''));
            $label = $nidn !== '' ? "{$nama} (NIDN: {$nidn})" : $nama;

            $hasil[] = [
                'id' => (string) ($dosen['id'] ?? ''),
                'nama' => $nama,
                'nidn' => $nidn,
                'prodi_id' => isset($dosen['prodi_id']) && $dosen['prodi_id'] !== '' ? (string) $dosen['prodi_id'] : '',
                'prodi_kode' => $kode,
                'prodi_nama' => trim((string) ($dosen['prodi_nama'] ?? '')),
                'label' => $label,
                'label_lintas' => $kode !== '' ? "{$label} · {$kode}" : $label,
            ];
        }

        return $hasil;
    }

    /**
     * Kelompok opsi yang tampil: prodi pengaju di atas, prodi lain terpisah saat lintas prodi.
     *
     * @param  list<array{id: string, nama: string, nidn: string, prodi_id: string, prodi_kode: string, prodi_nama: string, label: string, label_lintas: string}>  $semua
     * @return list<array{grup: string|null, opsi: list<array{id: string, label: string}>}>
     */
    public static function kelompokUntukTampilan(array $semua, string $prodiId, bool $lintas): array
    {
        $punyaProdi = $prodiId !== '';
        $pakaiLintas = $lintas && $punyaProdi;

        if ($punyaProdi && ! $lintas) {
            $daftar = array_values(array_filter(
                $semua,
                fn (array $dosen): bool => $dosen['prodi_id'] === $prodiId
            ));
        } else {
            $daftar = $semua;
        }

        if (! $pakaiLintas) {
            return [[
                'grup' => null,
                'opsi' => array_map(
                    fn (array $dosen): array => ['id' => $dosen['id'], 'label' => $dosen['label']],
                    $daftar
                ),
            ]];
        }

        $milik = array_values(array_filter(
            $daftar,
            fn (array $dosen): bool => $dosen['prodi_id'] === $prodiId
        ));
        $lain = array_values(array_filter(
            $daftar,
            fn (array $dosen): bool => $dosen['prodi_id'] !== $prodiId
        ));

        $hasil = [];

        if ($milik !== []) {
            $hasil[] = [
                'grup' => 'Program studi Anda',
                'opsi' => array_map(
                    fn (array $dosen): array => ['id' => $dosen['id'], 'label' => $dosen['label_lintas']],
                    $milik
                ),
            ];
        }

        $kelompok = [];
        foreach ($lain as $dosen) {
            $namaGrup = $dosen['prodi_nama'] !== '' ? $dosen['prodi_nama'] : 'Belum ada homebase';
            $kelompok[$namaGrup][] = ['id' => $dosen['id'], 'label' => $dosen['label_lintas']];
        }

        ksort($kelompok);

        foreach ($kelompok as $namaGrup => $opsi) {
            $hasil[] = [
                'grup' => $namaGrup,
                'opsi' => $opsi,
            ];
        }

        return $hasil;
    }

    /**
     * Periksa apakah nilai isian menunjuk akun dosen yang masih aktif.
     * Prodi homebase tidak dibatasi, karena pemohon boleh memilih lintas prodi.
     */
    public static function adalahDosenAktif(mixed $id): bool
    {
        if (! is_numeric($id) || (int) $id <= 0) {
            return false;
        }

        $cari = (string) (int) $id;

        foreach (self::opsi() as $dosen) {
            if ($dosen['id'] === $cari) {
                return true;
            }
        }

        return false;
    }

    /**
     * Nama dosen untuk arsip dan surat, beserta gelar bila belum tertulis di nama.
     */
    public static function namaUntukArsip(User $dosen): string
    {
        $nama = trim((string) ($dosen->nama ?? $dosen->name ?? ''));
        $gelar = trim((string) ($dosen->profilDosen?->gelar ?? ''));

        if ($nama !== '' && $gelar !== '' && ! str_contains(mb_strtolower($nama), mb_strtolower($gelar))) {
            return $nama.', '.$gelar;
        }

        return $nama !== '' ? $nama : '-';
    }

    /**
     * Cari id dosen aktif dari nama arsip (atau nama tanpa gelar) untuk mengisi ulang pemilih.
     */
    public static function idDariNamaArsip(?string $namaArsip): ?string
    {
        $cari = trim((string) $namaArsip);
        if ($cari === '' || $cari === '-') {
            return null;
        }

        $cariLower = mb_strtolower($cari);

        foreach (self::opsi() as $dosen) {
            if (mb_strtolower($dosen['nama']) === $cariLower) {
                return $dosen['id'];
            }

            $labelArsip = $dosen['nidn'] !== ''
                ? $dosen['nama']
                : $dosen['nama'];
            if (mb_strtolower($labelArsip) === $cariLower) {
                return $dosen['id'];
            }

            if (str_starts_with($cariLower, mb_strtolower($dosen['nama']))) {
                return $dosen['id'];
            }
        }

        $cocok = User::query()
            ->whereHas('perans', fn ($query) => $query->where('kode', PeranKode::Dosen->value))
            ->where('status_akun', StatusAkun::Aktif->value)
            ->whereNull('dianonimkan_pada')
            ->with('profilDosen')
            ->get()
            ->first(fn (User $dosen): bool => mb_strtolower(self::namaUntukArsip($dosen)) === $cariLower);

        return $cocok ? (string) $cocok->id : null;
    }

    /**
     * @return array{id: string, nama: string, nidn: string, prodi_id: string, prodi_kode: string, prodi_nama: string, label: string, label_lintas: string}
     */
    public static function bentukOpsi(User $dosen): array
    {
        $nama = trim((string) ($dosen->nama ?? $dosen->name ?? ''));
        $nidn = trim((string) ($dosen->profilDosen?->nidn ?? ''));
        $prodi = $dosen->profilDosen?->prodi;
        $kode = trim((string) ($prodi?->kode ?? ''));
        $label = $nidn !== '' ? "{$nama} (NIDN: {$nidn})" : $nama;

        return [
            'id' => (string) $dosen->id,
            'nama' => $nama,
            'nidn' => $nidn,
            'prodi_id' => $dosen->profilDosen?->prodi_id ? (string) $dosen->profilDosen->prodi_id : '',
            'prodi_kode' => $kode,
            'prodi_nama' => trim((string) ($prodi?->nama ?? '')),
            'label' => $label,
            'label_lintas' => $kode !== '' ? "{$label} · {$kode}" : $label,
        ];
    }
}
