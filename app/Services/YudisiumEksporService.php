<?php

namespace App\Services;

use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Models\Dokumen;
use App\Models\User;
use App\Support\XlsxWorkbook;
use Illuminate\Auth\Access\AuthorizationException;

class YudisiumEksporService
{
    public function __construct(
        protected NormalisasiService $normalisasiService
    ) {}

    /**
     * Pastikan hanya Admin Fakultas, Dekan, atau SuperAdmin yang berwenang mengekspor master yudisium.
     */
    public function otorisasi(User $user): void
    {
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Admin Fakultas atau Dekan yang berwenang mengunduh master yudisium.');
        }
    }

    /**
     * Hasilkan berkas spreadsheet .xlsx murni dengan sheet 'page 1' dan tepat 8 kolom:
     * NO, NAMA, NIM, PRODI, IPK, TANGGAL LULUS, TANGGAL SURAT, NO SURAT.
     */
    public function eksporExcelBinary(User $user): string
    {
        $this->otorisasi($user);

        // Ambil seluruh dokumen SKL yang sah
        $dokumenList = Dokumen::with(['pengajuan.user.profilMahasiswa.prodi', 'pengajuan.yudisium'])
            ->where('kode_surat', KodeSurat::SKL)
            ->where('status', StatusDokumen::Sah)
            ->orderBy('id', 'asc')
            ->get();

        $rows = [];
        $no = 1;

        foreach ($dokumenList as $dok) {
            $pengajuan = $dok->pengajuan;
            $mhs = $pengajuan?->user;
            $profilMhs = $mhs?->profilMahasiswa;
            $yudisium = $pengajuan?->yudisium;
            $snapshot = $pengajuan?->snapshot_data ?? [];
            $pemohonSnapshot = $snapshot['pemohon'] ?? [];

            $nama = $pemohonSnapshot['nama'] ?? $profilMhs?->user?->name ?? $mhs?->name ?? '-';
            $nim = $pemohonSnapshot['nim'] ?? $profilMhs?->nim ?? '-';
            $prodi = $pemohonSnapshot['prodi'] ?? $profilMhs?->prodi?->nama ?? '-';
            $ipk = $yudisium?->ipk_kumulatif ? number_format((float) $yudisium->ipk_kumulatif, 2, '.', '') : ($snapshot['data_form']['ipk'] ?? '-');
            $tglLulus = $yudisium?->tanggal_lulus ? $this->normalisasiService->formatTanggalPanjang($yudisium->tanggal_lulus) : '-';
            $tglSurat = $dok->diterbitkan_pada ? $this->normalisasiService->formatTanggalPanjang($dok->diterbitkan_pada) : '-';
            $noSurat = $dok->nomor_surat;

            $rows[] = [
                (string) $no++,
                (string) $nama,
                (string) $nim,
                (string) $prodi,
                (string) $ipk,
                (string) $tglLulus,
                (string) $tglSurat,
                (string) $noSurat,
            ];
        }

        return $this->buatSpreadsheetXlsx($rows);
    }

    /**
     * Susun arsip XLSX murni OpenXML standar melalui pembangun bersama.
     *
     * @param  list<list<string>>  $rows
     */
    protected function buatSpreadsheetXlsx(array $rows): string
    {
        $headers = ['NO', 'NAMA', 'NIM', 'PRODI', 'IPK', 'TANGGAL LULUS', 'TANGGAL SURAT', 'NO SURAT'];

        $barisWorkbook = array_map(
            fn (array $row): array => array_map(
                fn (string $val): array => XlsxWorkbook::selTeks($val),
                $row
            ),
            $rows
        );

        return XlsxWorkbook::buat([
            [
                'nama' => 'page 1',
                'headers' => $headers,
                'rows' => $barisWorkbook,
            ],
        ]);
    }
}
