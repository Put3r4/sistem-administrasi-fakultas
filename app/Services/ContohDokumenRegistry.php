<?php

namespace App\Services;

use App\Models\Layanan;

/**
 * Registri contoh dokumen (PDF statis) per layanan.
 *
 * Berkas PDF dihasilkan dari template Word di folder `dokumen-template`
 * (lihat `dokumen-template/_alat/ekspor-pdf.ps1`) dan tersimpan di
 * `dokumen-template/surat-terbit/pdf`. Sistem hanya menyajikan berkas ini
 * sebagai pratinjau format dokumen, tanpa watermark.
 */
class ContohDokumenRegistry
{
    public const VARIAN_UTAMA = 'utama';

    /**
     * Peta kode layanan => varian => nama berkas PDF (tanpa ekstensi).
     * Varian pertama pada setiap layanan adalah varian bawaan.
     *
     * @var array<string, array<string, string>>
     */
    protected array $registry = [
        '05_surat_tugas_dosen' => [
            self::VARIAN_UTAMA => '05-surat-tugas-dosen',
        ],
        '05_izin_penelitian_dosen' => [
            self::VARIAN_UTAMA => '05-surat-izin-penelitian-dosen',
        ],
        '05_izin_pengabdian_dosen' => [
            self::VARIAN_UTAMA => '05-surat-izin-pengabdian-dosen',
        ],
        '05_data_penelitian' => [
            self::VARIAN_UTAMA => '05-surat-permohonan-data-penelitian',
        ],
        '05_kunjungan_industri' => [
            self::VARIAN_UTAMA => '05-surat-izin-kunjungan-industri',
            'prodi' => '05-surat-izin-kunjungan-industri-prodi',
        ],
        '05_rekomendasi_prodi' => [
            self::VARIAN_UTAMA => '05-surat-rekomendasi-prodi',
            'dosen' => '05-surat-rekomendasi-prodi-dosen',
            'prodi' => '05-surat-rekomendasi-prodi-prodi',
        ],
        '05_peminjaman_gedung' => [
            // Dua lembar: permohonan peminjaman, lalu surat izin kegiatan.
            self::VARIAN_UTAMA => 'peminjaman-gedung-pratinjau',
            'permohonan' => 'peminjaman-gedung-1-surat-permohonan',
            'izin-kegiatan' => 'peminjaman-gedung-2-surat-izin-kegiatan',
        ],
        '06' => [
            self::VARIAN_UTAMA => '06-surat-pengantar-penelitian-tugas-akhir',
        ],
        '07' => [
            self::VARIAN_UTAMA => '07-surat-pengantar-observasi-mata-kuliah-personal',
            'kelompok' => '07-surat-pengantar-observasi-mata-kuliah-kelompok',
        ],
        '08' => [
            self::VARIAN_UTAMA => '08-surat-pengantar-magang-personal',
            'kelompok' => '08-surat-pengantar-magang-kelompok',
        ],
        '09' => [
            self::VARIAN_UTAMA => '09-surat-keterangan-aktif-kuliah',
        ],
        '10' => [
            self::VARIAN_UTAMA => '10-formulir-cuti-akademik',
        ],
        '11' => [
            self::VARIAN_UTAMA => '11-formulir-aktif-kembali',
        ],
        '12' => [
            self::VARIAN_UTAMA => '12-formulir-pindah-universitas',
        ],
        '13' => [
            self::VARIAN_UTAMA => '13-surat-keterangan-hasil-uji-turnitin',
        ],
        '14' => [
            self::VARIAN_UTAMA => 'disposisi-peminjaman-ruangan',
            'inventaris' => 'disposisi-peminjaman-inventaris',
        ],
        '15_16' => [
            self::VARIAN_UTAMA => '15-surat-keterangan-lulus',
        ],
    ];

    /**
     * Folder penyimpanan PDF contoh dokumen.
     */
    public function folder(): string
    {
        return base_path('dokumen-template/surat-terbit/pdf');
    }

    public function folderDocx(): string
    {
        return base_path('dokumen-template/surat-terbit/docx');
    }

    public function folderFormulir(): string
    {
        return base_path('dokumen-template/formulir-unduh');
    }

    public function folderFormulirDisk(): string
    {
        return base_path('dokumen-template');
    }

    /**
     * Seluruh varian terdaftar beserta nama berkasnya, untuk satu layanan.
     *
     * @return array<string, string>
     */
    public function varianUntuk(Layanan $layanan): array
    {
        return $this->registry[$layanan->kode] ?? [];
    }

    /**
     * Seluruh peta registri (dipakai untuk pemeriksaan kelengkapan berkas).
     *
     * @return array<string, array<string, string>>
     */
    public function semua(): array
    {
        return $this->registry;
    }

    /**
     * Path absolut PDF contoh dokumen, atau null bila varian/berkas tidak tersedia.
     */
    public function pathUntuk(Layanan $layanan, string $varian = self::VARIAN_UTAMA): ?string
    {
        $namaBerkas = $this->varianUntuk($layanan)[$varian] ?? null;

        if ($namaBerkas === null) {
            return null;
        }

        $path = $this->folder().DIRECTORY_SEPARATOR.$namaBerkas.'.pdf';

        return is_file($path) ? $path : null;
    }

    /**
     * Apakah layanan memiliki PDF contoh dokumen varian bawaan.
     */
    public function punya(Layanan $layanan): bool
    {
        return $this->pathUntuk($layanan) !== null;
    }
}
