<?php

namespace App\Support;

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
        $tempFile = tempnam(sys_get_temp_dir(), 'frs_xlsx_');
        $zip = new ZipArchive;
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $overrideSheets = '';
        $sheetListXml = '';
        $wbRelsListXml = '';

        foreach ($sheets as $index => $sheet) {
            $num = $index + 1;
            $sheetNameEsc = static::escapeXml($sheet['nama']);

            $overrideSheets .= '  <Override PartName="/xl/worksheets/sheet'.$num.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'."\n";
            $sheetListXml .= '    <sheet name="'.$sheetNameEsc.'" sheetId="'.$num.'" r:id="rId'.$num.'"/>'."\n";
            $wbRelsListXml .= '  <Relationship Id="rId'.$num.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$num.'.xml"/>'."\n";

            $zip->addFromString('xl/worksheets/sheet'.$num.'.xml', static::buatSheetXml($sheet['headers'], $sheet['rows']));
        }

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'."\n"
            .'  <Default Extension="rels" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.relationships+xml"/>'."\n"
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

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRelsXml);
        $zip->close();

        $binary = (string) file_get_contents($tempFile);
        @unlink($tempFile);

        return $binary;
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
            $xml .= '      <c r="'.$col.'1" t="inlineStr"><is><t>'.static::escapeXml($header).'</t></is></c>'."\n";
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
                    $xml .= '      <c r="'.$col.$barisKe.'" t="inlineStr"><is><t>'.static::escapeXml((string) $sel['nilai']).'</t></is></c>'."\n";
                }
            }
            $xml .= '    </row>'."\n";
            $barisKe++;
        }

        $xml .= '  </sheetData>'."\n"
            .'</worksheet>';

        return $xml;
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

    protected static function escapeXml(string $nilai): string
    {
        $bersih = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $nilai) ?? '';

        return htmlspecialchars($bersih, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
