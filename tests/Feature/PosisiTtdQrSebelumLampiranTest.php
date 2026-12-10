<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PosisiTtdQrSebelumLampiranTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: string}>
     */
    public static function penyediaSuratBerLampiran(): array
    {
        $anggota = [
            ['nama' => 'Ahmad Syahrul Ramadhan', 'nim' => '2201010045', 'prodi' => 'Teknik Informatika', 'is_ketua' => true],
            ['nama' => 'Siti Nurhaliza', 'nim' => '2201010046', 'prodi' => 'Teknik Informatika', 'is_ketua' => false],
        ];

        $dasar = [
            'nomor_surat' => '001/UTS/FRS/MG/XII/2026',
            'tanggal_terbit' => '5 Desember 2026',
            'diterbitkan_pada' => now(),
            'nama_mahasiswa' => 'Ahmad Syahrul Ramadhan',
            'nim' => '2201010045',
            'prodi' => 'Teknik Informatika',
            'kontak_cetak' => '081234567890',
            'nama_instansi' => 'PT Telkom Indonesia',
            'alamat_instansi' => 'Jl. Merdeka No. 1',
            'nama_pejabat' => 'Muhamad Hidayat, Ph.D',
            'nidn_pejabat' => '0803097102',
            'qr_base64' => 'data:image/png;base64,QQ==',
            'token_verifikasi' => 'TOKENVERIFIKASITES123456789012',
            'anggota_kelompok' => $anggota,
        ];

        return [
            'magang kelompok' => [
                'pdf.layanan-08-magang',
                $dasar + [
                    'jenis_pengajuan' => 'Kelompok',
                    'periode_magang' => '1 Desember 2026 s.d. 28 Februari 2027',
                ],
                'Daftar Anggota Kelompok Magang',
            ],
            'observasi kelompok' => [
                'pdf.layanan-observasi',
                $dasar + [
                    'jenis_pengajuan' => 'Kelompok',
                    'judul_tugas' => 'Observasi Sistem Informasi',
                    'dosen_pengampu' => 'Dosen Pengampu',
                    'periode_observasi' => '5 s.d. 20 Desember 2026',
                    'data_observasi' => 'Alur layanan administrasi',
                ],
                'Daftar Mahasiswa Pelaksana Observasi',
            ],
        ];
    }

    #[DataProvider('penyediaSuratBerLampiran')]
    public function test_blok_ttd_qr_muncul_sebelum_lembar_lampiran(string $view, array $data, string $teksLampiran): void
    {
        $html = view($view, $data)->render();

        $posisiQr = strpos($html, 'alt="QR Code Verifikasi Dokumen Resmi"');
        $posisiTitimangsa = strpos($html, 'class="titimangsa"');
        $posisiPageBreak = strpos($html, 'class="page-break"');
        $posisiLampiran = strpos($html, $teksLampiran);

        $this->assertNotFalse($posisiQr);
        $this->assertNotFalse($posisiTitimangsa);
        $this->assertNotFalse($posisiPageBreak);
        $this->assertNotFalse($posisiLampiran);

        $this->assertLessThan($posisiPageBreak, $posisiQr);
        $this->assertLessThan($posisiPageBreak, $posisiTitimangsa);
        $this->assertLessThan($posisiLampiran, $posisiQr);
        $this->assertLessThan($posisiLampiran, $posisiTitimangsa);
    }

    /**
     * @return array<string, array{0: string, 1: array<string, mixed>}>
     */
    public static function penyediaSuratDenganTtd(): array
    {
        $waktu = now()->setTimezone('Asia/Makassar')->setTime(17, 23);
        $dasar = [
            'nomor_surat' => '001/UTS/FRS/SPP/XII/2026',
            'tanggal_terbit' => '5 Desember 2026',
            'diterbitkan_pada' => $waktu,
            'nama_mahasiswa' => 'Ahmad Syahrul Ramadhan',
            'nim' => '2201010045',
            'prodi' => 'Teknik Informatika',
            'kontak_cetak' => '081234567890',
            'nama_instansi' => 'PT Telkom Indonesia',
            'alamat_instansi' => 'Jl. Merdeka No. 1',
            'nama_pejabat' => 'Muhamad Hidayat, Ph.D',
            'nidn_pejabat' => '0803097102',
            'qr_base64' => 'data:image/png;base64,QQ==',
            'token_verifikasi' => 'TOKENVERIFIKASITES123456789012',
            'judul_penelitian' => 'Sistem Antrian',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'periode_magang' => '1 Desember 2026 s.d. 28 Februari 2027',
            'jenis_pengajuan' => 'Personal',
            'penandatangan' => [
                'nama' => 'Muhamad Hidayat, Ph.D',
                'nidn' => '0803097102',
                'keterangan_an' => null,
            ],
            'jam_mulai' => '08.00',
            'jam_selesai' => '10.00',
            'durasi_menit' => 120,
            'nama_ruangan' => 'Ruang Seminar',
            'agenda' => 'Seminar',
        ];

        return [
            'layout surat keluar' => ['pdf.layanan-05-kunjungan-industri', $dasar + [
                'tempat_kunjungan' => 'PT Uji',
                'tanggal_kunjungan' => '10 Desember 2026',
                'tujuan_kunjungan' => 'Studi lapangan',
            ]],
            'penelitian ta' => ['pdf.layanan-06-penelitian-ta', $dasar],
            'magang' => ['pdf.layanan-08-magang', $dasar],
            'cuti' => ['pdf.layanan-10-cuti-akademik', $dasar],
            'aktif kembali' => ['pdf.layanan-11-aktif-kembali', $dasar],
            'pindah universitas' => ['pdf.layanan-12-pindah-universitas', $dasar],
        ];
    }

    #[DataProvider('penyediaSuratDenganTtd')]
    public function test_titimangsa_hanya_tanggal_waktu_hanya_di_timestamp(string $view, array $data): void
    {
        $html = view($view, $data)->render();
        $this->assertMatchesRegularExpression(
            '/class="titimangsa"[^>]*>\s*Sumbawa,\s*\d{1,2}\s+\w+\s+\d{4}\s*</u',
            $html,
            "Titimangsa {$view} harus tanggal saja tanpa jam."
        );
        $this->assertDoesNotMatchRegularExpression(
            '/class="titimangsa"[^>]*>[^<]*WITA/u',
            $html,
            "Titimangsa {$view} tidak boleh memuat jam/WITA."
        );
        $this->assertMatchesRegularExpression(
            '/Waktu penandatanganan:\s*\d{1,2}\s+\w+\s+\d{4},\s*\d{2}\.\d{2}\s*WITA/u',
            $html,
            "Timestamp {$view} harus tetap memuat tanggal dan jam WITA."
        );
    }
}
