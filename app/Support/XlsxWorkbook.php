<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Pembangun workbook OpenXML (.xlsx) multi-sheet menggunakan ZipArchive.
 */
class XlsxWorkbook
{
    /**
     * Bangun sel bertipe teks.
     *
     * @return array{nilai: string, tipe: string}
     */
    public static function selTeks(string $nilai): array
    {
        return ['nilai' => $nilai, 'tipe' => 's'];
    }

    /**
     * Bangun sel bertipe angka bulat.
     *
     * @return array{nilai: int, tipe: string}
     */
    public static function selAngka(int $nilai): array
    {
        return ['nilai' => $nilai, 'tipe' => 'n'];
    }

    /**
     * Susun berkas .xlsx multi-sheet dan kembalikan isi binary-nya.
     *
     * @param  list<array{nama: string, headers: list<string>, rows: list<list<array{nilai: string|int, tipe: string}>>}>  $sheets
     */
    public static function buat(array $sheets): string
    {
        if ($sheets === []) {
            throw new RuntimeException('Workbook ekspor Excel wajib memiliki minimal satu lembar kerja.');
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'frs_xlsx_');
        if ($tempFile === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk ekspor Excel.');
        }

        try {
            $zip = new ZipArchive;
            $statusBuka = $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($statusBuka !== true) {
                throw new RuntimeException('Gagal membuka arsip ekspor Excel.');
            }

            $overrideSheets = '';
            $sheetListXml = '';
            $wbRelsListXml = '';
            $namaTerpakai = [];

            foreach ($sheets as $index => $sheet) {
                $num = $index + 1;
                $sheetNameEsc = static::escapeXml(static::normalisasiNamaSheet($sheet['nama'], $namaTerpakai));

                $overrideSheets .= '  <Override PartName="/xl/worksheets/sheet'.$num.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'."\n";
                $sheetListXml .= '    <sheet name="'.$sheetNameEsc.'" sheetId="'.$num.'" r:id="rId'.$num.'"/>'."\n";
                $wbRelsListXml .= '  <Relationship Id="rId'.$num.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$num.'.xml"/>'."\n";

                $zip->addFromString('xl/worksheets/sheet'.$num.'.xml', static::buatSheetXml($sheet['headers'], $sheet['rows']));
            }

            $stylesRid = count($sheets) + 1;
            $overrideSheets .= '  <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'."\n";
            $wbRelsListXml .= '  <Relationship Id="rId'.$stylesRid.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'."\n";

            $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'."\n"
                .'  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'."\n"
                .'  <Default Extension="xml" ContentType="application/xml"/>'."\n"
                .'  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'."\n"
                .$overrideSheets
                .'</Types>';

            $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'."\n"
                .'  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'."\n"
                .'</Relationships>';

            $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'."\n"
                .'  <sheets>'."\n"
                .$sheetListXml
                .'  </sheets>'."\n"
                .'</workbook>';

            $wbRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'."\n"
                .$wbRelsListXml
                .'</Relationships>';

            $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
                .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'."\n"
                .'  <fonts count="1">'."\n"
                .'    <font><sz val="11"/><name val="Calibri"/></font>'."\n"
                .'  </fonts>'."\n"
                .'  <fills count="2">'."\n"
                .'    <fill><patternFill patternType="none"/></fill>'."\n"
                .'    <fill><patternFill patternType="gray125"/></fill>'."\n"
                .'  </fills>'."\n"
                .'  <borders count="1">'."\n"
                .'    <border><left/><right/><top/><bottom/><diagonal/></border>'."\n"
                .'  </borders>'."\n"
                .'  <cellStyleXfs count="1">'."\n"
                .'    <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>'."\n"
                .'  </cellStyleXfs>'."\n"
                .'  <cellXfs count="1">'."\n"
                .'    <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'."\n"
                .'  </cellXfs>'."\n"
                .'  <cellStyles count="1">'."\n"
                .'    <cellStyle name="Normal" xfId="0" builtinId="0"/>'."\n"
                .'  </cellStyles>'."\n"
                .'</styleSheet>';

            $zip->addFromString('[Content_Types].xml', $contentTypesXml);
            $zip->addFromString('_rels/.rels', $relsXml);
            $zip->addFromString('xl/workbook.xml', $workbookXml);
            $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRelsXml);
            $zip->addFromString('xl/styles.xml', $stylesXml);

            if ($zip->close() !== true) {
                throw new RuntimeException('Gagal menutup arsip ekspor Excel.');
            }

            $binary = file_get_contents($tempFile);
            if ($binary === false || $binary === '') {
                throw new RuntimeException('Gagal membaca hasil arsip ekspor Excel.');
            }

            return $binary;
        } finally {
            @unlink($tempFile);
        }
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<array{nilai: string|int, tipe: string}>>  $rows
     */
    protected static function buatSheetXml(array $headers, array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'."\n"
            .'  <sheetData>'."\n";

        $xml .= '    <row r="1">'."\n";
        foreach ($headers as $idx => $header) {
            $col = static::kolomExcel($idx);
            $xml .= '      <c r="'.$col.'1" t="inlineStr"><is>'.static::tagTeks($header).'</is></c>'."\n";
        }
        $xml .= '    </row>'."\n";

        $barisKe = 2;
        foreach ($rows as $row) {
            $xml .= '    <row r="'.$barisKe.'">'."\n";
            foreach ($row as $idx => $sel) {
                $col = static::kolomExcel($idx);
                if ($sel['tipe'] === 'n') {
                    $xml .= '      <c r="'.$col.$barisKe.'"><v>'.((int) $sel['nilai']).'</v></c>'."\n";
                } else {
                    $xml .= '      <c r="'.$col.$barisKe.'" t="inlineStr"><is>'.static::tagTeks((string) $sel['nilai']).'</is></c>'."\n";
                }
            }
            $xml .= '    </row>'."\n";
            $barisKe++;
        }

        $xml .= '  </sheetData>'."\n"
            .'</worksheet>';

        return $xml;
    }

    protected static function tagTeks(string $nilai): string
    {
        $bersih = str_replace(["\r\n", "\r"], "\n", static::bersihkanTeks($nilai));
        if (mb_strlen($bersih, 'UTF-8') > 32767) {
            $bersih = mb_substr($bersih, 0, 32767, 'UTF-8');
        }
        $perluPreserve = preg_match('/^\s|\s$|\n/u', $bersih) === 1;
        $atribut = $perluPreserve ? ' xml:space="preserve"' : '';

        return '<t'.$atribut.'>'.htmlspecialchars($bersih, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t>';
    }

    /**
     * Pastikan nama worksheet valid menurut spesifikasi OpenXML (<= 31 karakter, tanpa karakter terlarang, unik).
     *
     * @param  list<string>  $namaTerpakai
     */
    protected static function normalisasiNamaSheet(string $nama, array &$namaTerpakai): string
    {
        $bersih = str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', static::bersihkanTeks($nama));
        $bersih = trim($bersih, " \t\n\r\0\x0B'");
        if ($bersih === '') {
            $bersih = 'Sheet';
        }

        $kandidat = mb_substr($bersih, 0, 31, 'UTF-8');
        $dasar = $kandidat;
        $urutan = 2;

        while (in_array(mb_strtolower($kandidat, 'UTF-8'), $namaTerpakai, true)) {
            $akhiran = ' ('.$urutan.')';
            $kandidat = mb_substr($dasar, 0, 31 - mb_strlen($akhiran, 'UTF-8'), 'UTF-8').$akhiran;
            $urutan++;
        }

        $namaTerpakai[] = mb_strtolower($kandidat, 'UTF-8');

        return $kandidat;
    }

    protected static function kolomExcel(int $index): string
    {
        $nama = '';
        $num = $index + 1;
        while ($num > 0) {
            $sisa = ($num - 1) % 26;
            $nama = chr(65 + $sisa).$nama;
            $num = intdiv($num - 1, 26);
        }

        return $nama;
    }

    protected static function bersihkanTeks(string $nilai): string
    {
        if (! mb_check_encoding($nilai, 'UTF-8')) {
            $nilai = mb_convert_encoding($nilai, 'UTF-8', 'Windows-1252,ISO-8859-1');
            $nilai = mb_scrub($nilai, 'UTF-8');
        }

        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x{FFFE}\x{FFFF}]/u', '', $nilai) ?? '';
    }

    protected static function escapeXml(string $nilai): string
    {
        return htmlspecialchars(static::bersihkanTeks($nilai), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
