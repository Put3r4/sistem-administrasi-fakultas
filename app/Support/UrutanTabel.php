<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class UrutanTabel
{
    /**
     * Terapkan orderBy dari query string sort/dir dengan whitelist kolom.
     *
     * @param  array<string, string>  $kolomDiizinkan  map key permintaan => nama kolom SQL
     */
    public static function terapkan(Builder $query, Request $request, array $kolomDiizinkan, string $bawaan = 'id', string $arahBawaan = 'desc'): Builder
    {
        $sort = (string) $request->query('sort', $bawaan);
        $dir = strtolower((string) $request->query('dir', $arahBawaan)) === 'asc' ? 'asc' : 'desc';

        if (! array_key_exists($sort, $kolomDiizinkan)) {
            $sort = $bawaan;
            $dir = $arahBawaan === 'asc' ? 'asc' : 'desc';
        }

        $kolom = $kolomDiizinkan[$sort] ?? $bawaan;

        return $query->orderBy($kolom, $dir);
    }

    /**
     * URL untuk toggle sort pada heading tabel (pertahankan query lain).
     *
     * @param  array<string, mixed>  $queryTambahan
     */
    public static function url(string $kolom, Request $request, array $queryTambahan = []): string
    {
        $sortSekarang = (string) $request->query('sort', '');
        $dirSekarang = strtolower((string) $request->query('dir', 'asc'));
        $dirBerikut = ($sortSekarang === $kolom && $dirSekarang === 'asc') ? 'desc' : 'asc';

        return $request->fullUrlWithQuery(array_merge(
            $request->query(),
            $queryTambahan,
            ['sort' => $kolom, 'dir' => $dirBerikut],
        ));
    }

    public static function ariaSort(string $kolom, Request $request): string
    {
        if ((string) $request->query('sort') !== $kolom) {
            return 'none';
        }

        return strtolower((string) $request->query('dir', 'asc')) === 'desc' ? 'descending' : 'ascending';
    }
}
