<?php

namespace App\Services;

use App\Models\Layanan;
use DomainException;
use Illuminate\Support\Facades\View;

class PdfRegistry
{
    /**
     * Peta registri kode / slug layanan ke path view Blade PDF.
     *
     * @var array<string, string>
     */
    protected array $registry = [
        '05_data_penelitian' => 'pdf.layanan-05-data-penelitian',
        'surat-permohonan-data-penelitian' => 'pdf.layanan-05-data-penelitian',
        '05_kunjungan_industri' => 'pdf.layanan-05-kunjungan-industri',
        'surat-izin-kunjungan-industri' => 'pdf.layanan-05-kunjungan-industri',
        '05_rekomendasi_prodi' => 'pdf.layanan-05-rekomendasi-prodi',
        'surat-rekomendasi-prodi' => 'pdf.layanan-05-rekomendasi-prodi',
        '06' => 'pdf.layanan-06-penelitian-ta',
        'penelitian-tugas-akhir' => 'pdf.layanan-06-penelitian-ta',
        '08' => 'pdf.layanan-08-magang',
        'magang-mbkm' => 'pdf.layanan-08-magang',
        '09' => 'pdf.layanan-09-aktif-kuliah',
        'aktif-kuliah' => 'pdf.layanan-09-aktif-kuliah',
        '10' => 'pdf.layanan-10-cuti-akademik',
        'cuti-akademik' => 'pdf.layanan-10-cuti-akademik',
        '11' => 'pdf.layanan-11-aktif-kembali',
        'aktif-kuliah-kembali' => 'pdf.layanan-11-aktif-kembali',
        '12' => 'pdf.layanan-12-pindah-universitas',
        'pindah-universitas' => 'pdf.layanan-12-pindah-universitas',
        '13' => 'pdf.layanan-13-turnitin',
        'cek-turnitin' => 'pdf.layanan-13-turnitin',
        '05_surat_tugas_dosen' => 'pdf.layanan-surat-tugas-dosen',
        'surat-tugas-dosen' => 'pdf.layanan-surat-tugas-dosen',
        '05_izin_penelitian_dosen' => 'pdf.layanan-izin-penelitian-dosen',
        'surat-izin-penelitian-dosen' => 'pdf.layanan-izin-penelitian-dosen',
        '05_izin_pengabdian_dosen' => 'pdf.layanan-izin-pengabdian-dosen',
        'surat-izin-pengabdian-dosen' => 'pdf.layanan-izin-pengabdian-dosen',
        '05_peminjaman_gedung' => 'pdf.gedung-permohonan-peminjaman',
        'peminjaman-gedung' => 'pdf.gedung-permohonan-peminjaman',
        'gedung_pp' => 'pdf.gedung-permohonan-peminjaman',
        'gedung_pik' => 'pdf.gedung-izin-kegiatan',
        '15_16' => 'pdf.layanan-skl',
        'yudisium' => 'pdf.layanan-skl',
        'surat-persetujuan-yudisium' => 'pdf.surat-persetujuan-yudisium',
        'layanan-skl' => 'pdf.layanan-skl',
        '07' => 'pdf.layanan-observasi',
        'observasi-mata-kuliah' => 'pdf.layanan-observasi',
        'layanan-observasi' => 'pdf.layanan-observasi',
    ];

    /**
     * Daftarkan view PDF untuk layanan tertentu.
     */
    public function daftarkan(string $kodeAtauSlug, string $viewPath): void
    {
        $this->registry[$kodeAtauSlug] = $viewPath;
    }

    /**
     * Dapatkan path view Blade PDF untuk layanan terkait.
     * Menolak (melempar DomainException) bila view belum terdaftar atau berkas Blade belum ada.
     *
     * @throws DomainException
     */
    public function viewUntuk(Layanan $layanan): string
    {
        $view = $layanan->template_pdf;

        if (! $view) {
            $view = $this->registry[$layanan->kode] ?? $this->registry[$layanan->slug] ?? null;
        }

        if (! $view || ! View::exists($view)) {
            throw new DomainException("Tampilan PDF untuk layanan '{$layanan->nama}' ({$layanan->kode}) belum terdaftar.");
        }

        return $view;
    }

    /**
     * Periksa apakah layanan memiliki view PDF yang valid dan terdaftar.
     */
    public function punyaView(Layanan $layanan): bool
    {
        try {
            $this->viewUntuk($layanan);

            return true;
        } catch (DomainException) {
            return false;
        }
    }
}
