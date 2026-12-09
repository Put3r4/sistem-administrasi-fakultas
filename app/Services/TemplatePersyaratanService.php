<?php

namespace App\Services;

use App\Models\PersyaratanLayanan;
use App\Models\User;

class TemplatePersyaratanService
{
    public function __construct(
        protected ContohDokumenRegistry $contohDokumen
    ) {}

    /**
     * Folder induk dokumen-template sebagai satu-satunya folder yang dilayani sistem.
     */
    public function folder(): string
    {
        return $this->contohDokumen->folderFormulirDisk();
    }

    /**
     * Resolve path absolut template untuk pengguna tertentu.
     * Varian Prodi (kode prodi huruf kecil) dipilih otomatis dari profil pemohon;
     * bila Prodi tidak dikenal atau tidak ada di peta, kembali ke template generik.
     */
    public function pathUntuk(PersyaratanLayanan $persyaratan, ?User $pengguna = null): ?string
    {
        $varian = $this->decodeVarian($persyaratan);

        $kodeProdi = null;
        if ($pengguna) {
            $pengguna->loadMissing(['profilMahasiswa.prodi', 'profilDosen.prodi']);
            $kodeProdi = $pengguna->profilMahasiswa?->prodi?->kode
                ?? $pengguna->profilDosen?->prodi?->kode;
            $kodeProdi = $kodeProdi ? strtolower((string) $kodeProdi) : null;
        }

        if ($kodeProdi && isset($varian[$kodeProdi])) {
            $path = $this->pathAbsolut((string) $varian[$kodeProdi]);
            if ($path !== null) {
                return $path;
            }
        }

        if (isset($varian['generik'])) {
            $path = $this->pathAbsolut((string) $varian['generik']);
            if ($path !== null) {
                return $path;
            }
        }

        if ($persyaratan->template_path) {
            $path = $this->pathAbsolut((string) $persyaratan->template_path);
            if ($path !== null) {
                return $path;
            }
        }

        // Fallback varian Informatika untuk formulir Yudisium per Prodi.
        if ($kodeProdi && isset($varian['if'])) {
            return $this->pathAbsolut((string) $varian['if']);
        }

        return null;
    }

    /**
     * Resolve path absolut pratinjau PDF template untuk pengguna tertentu.
     */
    public function pathPratinjauUntuk(PersyaratanLayanan $persyaratan, ?User $pengguna = null): ?string
    {
        $pathUtama = $this->pathUntuk($persyaratan, $pengguna);
        if ($pathUtama === null) {
            return null;
        }

        if (strtolower(pathinfo($pathUtama, PATHINFO_EXTENSION)) === 'pdf') {
            return $pathUtama;
        }

        $akar = realpath(base_path('dokumen-template'));
        if ($akar !== false) {
            $kandidatSejajar = dirname($pathUtama).DIRECTORY_SEPARATOR.pathinfo($pathUtama, PATHINFO_FILENAME).'.pdf';
            $nyataSejajar = realpath($kandidatSejajar);

            if ($nyataSejajar !== false && str_starts_with($nyataSejajar, $akar.DIRECTORY_SEPARATOR) && is_file($nyataSejajar)) {
                return $nyataSejajar;
            }
        }

        $varian = $this->decodeVarian($persyaratan);
        if (isset($varian['pdf'])) {
            $pathPdf = $this->pathAbsolut((string) $varian['pdf']);
            if ($pathPdf !== null) {
                return $pathPdf;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeVarian(PersyaratanLayanan $persyaratan): array
    {
        $varian = $persyaratan->template_varian;
        if (is_string($varian)) {
            $varian = json_decode($varian, true);
        }

        return is_array($varian) ? $varian : [];
    }

    public function punya(PersyaratanLayanan $persyaratan, ?User $pengguna = null): bool
    {
        return $this->pathUntuk($persyaratan, $pengguna) !== null;
    }

    /**
     * Path relatif dari folder dokumen-template, aman dari path traversal.
     */
    public function pathAbsolut(string $relatif): ?string
    {
        $relatif = str_replace('\\', '/', trim($relatif));
        $relatif = ltrim($relatif, '/');

        if ($relatif === '' || str_contains($relatif, '..')) {
            return null;
        }

        $akar = realpath(base_path('dokumen-template'));

        if ($akar === false) {
            return null;
        }

        $kandidat = $akar.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relatif);
        $nyata = realpath($kandidat);

        if ($nyata === false || ! str_starts_with($nyata, $akar.DIRECTORY_SEPARATOR)) {
            return null;
        }

        return is_file($nyata) ? $nyata : null;
    }

    /**
     * MIME type berdasarkan ekstensi berkas template.
     */
    public function mimeUntuk(string $path): string
    {
        return match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            default => 'application/octet-stream',
        };
    }
}
