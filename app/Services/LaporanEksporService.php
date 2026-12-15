<?php

namespace App\Services;

use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use ZipArchive;

class LaporanEksporService
{
    public function __construct(
        protected NormalisasiService $normalisasiService
    ) {}

    /**
     * Otorisasi ekspor laporan: Admin Fakultas, Dekan, Wakil Dekan, Super Admin.
     */
    public function otorisasi(User $user): void
    {
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Anda tidak memiliki wewenang untuk mengunduh laporan administrasi.');
        }
    }

    /**
     * Generate file spreadsheet XLSX rekapitulasi pengajuan layanan FRS.
     */
    public function eksporPengajuanXlsx(User $user, ?string $prodiId = null, ?string $status = null): string
    {
        $this->otorisasi($user);

        $query = Pengajuan::with([
            'user.profilMahasiswa.prodi',
            'user.profilDosen.prodi',
            'layanan',
            'dokumen',
        ])->bukanDrafAtauDibatalkan();

        if ($status && $status !== 'semua') {
            match ($status) {
                'diajukan' => $query->where('status', StatusPengajuan::Diajukan->value),
                'diproses' => $query->whereIn('status', [
                    StatusPengajuan::DalamVerifikasi->value,
                    StatusPengajuan::PerluRevisi->value,
                    StatusPengajuan::Disetujui->value,
                    StatusPengajuan::Diterbitkan->value,
                ]),
                'selesai' => $query->where('status', StatusPengajuan::Selesai->value),
                'ditolak' => $query->where('status', StatusPengajuan::Ditolak->value),
                default => $query->where('status', $status),
            };
        }

        if ($prodiId && $prodiId !== 'semua') {
            $query->where(function ($q) use ($prodiId) {
                $q->whereHas('user.profilMahasiswa', fn ($mq) => $mq->where('prodi_id', $prodiId))
                    ->orWhereHas('user.profilDosen', fn ($dq) => $dq->where('prodi_id', $prodiId));
            });
        }

        $pengajuanList = $query->latest()->get();

        $rows = [];
        $no = 1;

        foreach ($pengajuanList as $p) {
            $pemohon = $p->user;
            $identitas = $pemohon?->profilMahasiswa?->nim ?? $pemohon?->profilDosen?->nidn ?? '-';
            $prodi = $pemohon?->profilMahasiswa?->prodi?->nama ?? $pemohon?->profilDosen?->prodi?->nama ?? '-';
            $tglAjukan = $p->created_at ? $this->normalisasiService->formatTanggalPanjang($p->created_at) : '-';
            $dokumenTampil = $p->dokumen->firstWhere('status', StatusDokumen::Sah) ?? $p->dokumen->first();
            $noSurat = $dokumenTampil?->nomor_surat ?? '-';
            $statusNilai = $p->status instanceof StatusPengajuan ? $p->status->value : (string) $p->status;

            $rows[] = [
                (string) $no++,
                (string) $p->nomor_tiket,
                (string) ($p->layanan?->nama ?? '-'),
                (string) ($pemohon?->nama ?? '-'),
                (string) $identitas,
                (string) $prodi,
                (string) ucfirst($statusNilai),
                (string) $tglAjukan,
                (string) $noSurat,
            ];
        }

        $headers = [
            'NO',
            'NO TIKET',
            'LAYANAN ADMINISTRASI',
            'NAMA PEMOHON',
            'NIM / NIDN',
            'PROGRAM STUDI',
            'STATUS PERMOHONAN',
            'TANGGAL PENGAJUAN',
            'NOMOR SURAT SAH',
        ];

        return $this->buatSpreadsheetXlsx($headers, $rows);
    }

    /**
     * Susun berkas arsip XLSX murni OpenXML standar.
     */
    protected function buatSpreadsheetXlsx(array $headers, array $rows): string
    {
        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L'];

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'."\n";
        $sheetXml .= '  <sheetData>'."\n";

        // Baris Header
        $sheetXml .= '    <row r="1">'."\n";
        foreach ($headers as $idx => $h) {
            $colLetter = $cols[$idx] ?? 'A';
            $escaped = htmlspecialchars($h, ENT_XML1, 'UTF-8');
            $sheetXml .= '      <c r="'.$colLetter.'1" t="inlineStr"><is><t>'.$escaped.'</t></is></c>'."\n";
        }
        $sheetXml .= '    </row>'."\n";

        // Baris Data
        $rNum = 2;
        foreach ($rows as $row) {
            $sheetXml .= '    <row r="'.$rNum.'">'."\n";
            foreach ($row as $idx => $val) {
                $colLetter = $cols[$idx] ?? 'A';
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
            .'    <sheet name="Rekap Pengajuan" sheetId="1" r:id="rId1"/>'."\n"
            .'  </sheets>'."\n"
            .'</workbook>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'."\n"
            .'  <fonts count="1"><font><name val="Calibri"/><sz val="11"/></font></fonts>'."\n"
            .'  <fills count="1"><fill><patternFill patternType="none"/></fill></fills>'."\n"
            .'  <borders count="1"><border><left/><right/><top/><bottom/></border></borders>'."\n"
            .'  <cellStyleXfs count="1"><xf/></cellStyleXfs>'."\n"
            .'  <cellXfs count="1"><xf/></cellXfs>'."\n"
            .'</styleSheet>';

        $tempFile = tempnam(sys_get_temp_dir(), 'laporan_frs_');
        $zip = new ZipArchive;
        $zip->open($tempFile, ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

        $zip->close();

        $content = file_get_contents($tempFile);
        @unlink($tempFile);

        return (string) $content;
    }
}
