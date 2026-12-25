<?php

namespace App\Services;

use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Models\Dokumen;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use ZipArchive;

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
     * Susun arsip XLSX murni OpenXML standar.
     */
    protected function buatSpreadsheetXlsx(array $rows): string
    {
        $headers = ['NO', 'NAMA', 'NIM', 'PRODI', 'IPK', 'TANGGAL LULUS', 'TANGGAL SURAT', 'NO SURAT'];
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'];

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'."\n";
        $sheetXml .= '  <sheetData>'."\n";

        // Baris Header (Row 1)
        $sheetXml .= '    <row r="1">'."\n";
        foreach ($headers as $idx => $h) {
            $colLetter = $cols[$idx];
            $escaped = htmlspecialchars($h, ENT_XML1, 'UTF-8');
            $sheetXml .= '      <c r="'.$colLetter.'1" t="inlineStr"><is><t>'.$escaped.'</t></is></c>'."\n";
        }
        $sheetXml .= '    </row>'."\n";

        // Baris Data (Row 2 .. n)
        $rNum = 2;
        foreach ($rows as $row) {
            $sheetXml .= '    <row r="'.$rNum.'">'."\n";
            foreach ($row as $idx => $val) {
                $colLetter = $cols[$idx];
                $escaped = htmlspecialchars((string) $val, ENT_XML1, 'UTF-8');
                $sheetXml .= '      <c r="'.$colLetter.$rNum.'" t="inlineStr"><is><t>'.$escaped.'</t></is></c>'."\n";
            }
            $sheetXml .= '    </row>'."\n";
            $rNum++;
        }

        $sheetXml .= '  </sheetData>'."\n";
        $sheetXml .= '</worksheet>';

        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'."\n"
            .'  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'."\n"
            .'  <Default Extension="xml" ContentType="application/xml"/>'."\n"
            .'  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'."\n"
            .'  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'."\n"
            .'  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'."\n"
            .'</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'."\n"
            .'  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'."\n"
            .'</Relationships>';

        $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'."\n"
            .'  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'."\n"
            .'  <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'."\n"
            .'</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'."\n"
            .'  <sheets>'."\n"
            .'    <sheet name="page 1" sheetId="1" r:id="rId1"/>'."\n"
            .'  </sheets>'."\n"
            .'</workbook>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'."\n"
            .'  <fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'."\n"
            .'  <fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'."\n"
            .'  <borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'."\n"
            .'  <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'."\n"
            .'  <cellXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs>'."\n"
            .'</styleSheet>';

        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        $zip = new ZipArchive;
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

        $zip->close();

        $binary = file_get_contents($tempFile);
        @unlink($tempFile);

        return $binary ?: '';
    }
}
