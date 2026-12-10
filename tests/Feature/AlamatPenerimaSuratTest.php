<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AlamatPenerimaSuratTest extends TestCase
{
    private const ALAMAT = 'Jl. Pendidikan No. 123, Mataram';

    /**
     * @return array<string, array{0: string, 1: array<string, string>}>
     */
    public static function suratDenganAlamatDiIsi(): array
    {
        $umum = [
            'nomor_surat' => '001/UTS/FRS/SPP/XII/2026',
            'tanggal_terbit' => '3 Desember 2026',
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'alamat_instansi' => self::ALAMAT,
        ];

        return [
            'penelitian tugas akhir' => [
                'pdf.layanan-06-penelitian-ta',
                $umum + [
                    'jabatan_tujuan' => 'Kepala Dinas',
                    'prodi' => 'Teknik Informatika',
                    'judul_penelitian' => 'Sistem Antrian Layanan',
                    'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                    'nama_mahasiswa' => 'Siti Aminah',
                    'nim' => '2201010001',
                    'periode_penelitian' => '1 s.d. 30 Desember 2026',
                    'kontak_cetak' => '081234567890',
                ],
            ],
            'observasi' => [
                'pdf.layanan-observasi',
                $umum + [
                    'jenis_pengajuan' => 'Mandiri',
                    'tujuan_surat' => 'Pimpinan Dinas Komunikasi dan Informatika',
                    'judul_tugas' => 'Observasi Layanan Publik',
                    'dosen_pengampu' => 'Dr. Budi Santoso',
                    'nama_mahasiswa' => 'Siti Aminah',
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                    'periode_observasi' => '1 s.d. 7 Desember 2026',
                    'data_observasi' => 'Alur pelayanan loket',
                    'kontak_cetak' => '081234567890',
                ],
            ],
            'izin pengabdian dosen' => [
                'pdf.layanan-izin-pengabdian-dosen',
                $umum + [
                    'jabatan_tujuan' => 'Pimpinan Mitra',
                    'nama_dosen' => 'Ahmad Dahlan, S.T., M.T.',
                    'nidn_dosen' => '0812345678',
                    'prodi_dosen' => 'Teknik Informatika',
                    'tema_pengabdian' => 'Pelatihan Layanan Digital Desa',
                    'bentuk_kegiatan' => 'Pelatihan perangkat desa',
                    'periode_kegiatan' => '10 s.d. 12 Desember 2026',
                    'kontak_cetak' => '081234567890',
                ],
            ],
        ];
    }

    /**
     * @param  array<string, string>  $data
     */
    #[DataProvider('suratDenganAlamatDiIsi')]
    public function test_blok_penerima_memakai_tempat_ketika_alamat_sudah_ada_di_isi_surat(string $view, array $data): void
    {
        $html = view($view, $data)->render();
        $blokPenerima = $this->blokPenerima($html);

        $this->assertStringContainsString('di -<br>', $blokPenerima);
        $this->assertStringContainsString('&nbsp;&nbsp;&nbsp;&nbsp;Tempat', $blokPenerima);
        $this->assertStringNotContainsString(self::ALAMAT, $blokPenerima);
        $this->assertSame(1, substr_count($html, self::ALAMAT));
    }

    private function blokPenerima(string $html): string
    {
        $awal = strpos($html, '<!-- Tujuan Surat -->');
        $this->assertNotFalse($awal);

        $akhir = strpos($html, '</div>', $awal);
        $this->assertNotFalse($akhir);

        return substr($html, $awal, $akhir - $awal);
    }
}
