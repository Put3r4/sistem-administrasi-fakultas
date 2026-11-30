<?php

namespace App\Services;

use App\Enums\PeranKode;
use App\Enums\StatusPrestasi;
use App\Models\PrestasiMahasiswa;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use ZipArchive;

class PrestasiEksporService
{
    /**
     * Otorisasi hak akses ekspor: Admin Fakultas, Super Admin, Dekan, Wakil Dekan.
     * Mahasiswa dan Dosen ditolak (403).
     *
     * @throws AuthorizationException
     */
    public function otorisasi(User $user): void
    {
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan, PeranKode::WakilDekan])) {
            throw new AuthorizationException('Anda tidak memiliki wewenang untuk mengekspor rekapitulasi prestasi mahasiswa.');
        }
    }

    /**
     * Hasilkan file binary spreadsheet .xlsx murni berformat OpenXML dengan header persis berkas acuan.
     */
    public function eksporXlsx(
        User $user,
        ?string $prodiId = null,
        ?string $tingkat = null,
        ?string $tglMulai = null,
        ?string $tglSelesai = null
    ): string {
        $this->otorisasi($user);

        $query = PrestasiMahasiswa::with(['user.profilMahasiswa', 'prodi', 'sertifikat', 'dokumentasi'])
            ->where('status', StatusPrestasi::Disetujui);

        if ($prodiId && $prodiId !== 'semua') {
            $query->where('prodi_id', $prodiId);
        }

        if ($tingkat && $tingkat !== 'semua') {
            $query->where('tingkat_prestasi', $tingkat);
        }

        if ($tglMulai) {
            $query->whereDate('tanggal_kompetisi', '>=', $tglMulai);
        }

        if ($tglSelesai) {
            $query->whereDate('tanggal_kompetisi', '<=', $tglSelesai);
        }

        $daftarPrestasi = $query->orderBy('tanggal_kompetisi', 'desc')->get();

        $rows = [];
        foreach ($daftarPrestasi as $p) {
            $mhs = $p->user;
            $profil = $mhs?->profilMahasiswa;

            $timestampStr = $p->created_at ? $p->created_at->format('Y-m-d H:i:s') : '';
            $email = $mhs?->email ?? '';
            $nama = $mhs?->name ?? '';
            $nim = $profil?->nim ?? '';
            $prodi = $p->prodi?->nama ?? $profil?->prodi?->nama ?? '';
            $noWa = $p->nomor_wa ?? $profil?->no_hp ?? '';
            $namaKompetisi = $p->nama_kompetisi;
            $tanggalKompetisi = $p->tanggal_kompetisi ? $p->tanggal_kompetisi->format('Y-m-d') : '';
            $tingkatLabel = $p->tingkat_prestasi?->label() ?? (string) $p->tingkat_prestasi;
            $jenisLabel = $p->jenis_prestasi?->label() ?? (string) $p->jenis_prestasi;
            $namaKegiatan = $p->nama_kegiatan;
            $capaian = $p->capaian;
            $pembimbing = $p->nama_pembimbing ?? '';
            $url = $p->url_kegiatan ?? '';
            $sertifikatUrl = $p->berkas_sertifikat_id ? route('berkas.lihat', $p->berkas_sertifikat_id) : '';
            $dokumentasiUrl = $p->berkas_dokumentasi_id ? route('berkas.lihat', $p->berkas_dokumentasi_id) : '';

            $rows[] = [
                $timestampStr,
                $email,
                $nama,
                $nim,
                $prodi,
                $noWa,
                $namaKompetisi,
                $tanggalKompetisi,
                $tingkatLabel,
                $jenisLabel,
                $namaKegiatan,
                $capaian,
                $pembimbing,
                $url,
                $sertifikatUrl,
                $dokumentasiUrl,
            ];
        }

        return $this->buatSpreadsheetXlsx($rows);
    }

    /**
     * Membangun berkas OpenXML Spreadsheet (.xlsx) murni dengan ZipArchive.
     * Header dan nama sheet 'Form Responses 1' sama persis dengan berkas acuan.
     */
    protected function buatSpreadsheetXlsx(array $rows): string
    {
        $headers = [
            'Timestamp',
            'Email Address',
            'Nama',
            'NIM',
            'Program Studi',
            'Nomor Whatsapp',
            'Nama Kompetisi',
            'Tanggal Kompetisi',
            'Tingkat Kompetisi',
            'Jenis Kompetisi',
            'Nama/Judul Kegiatan',
            'Prestasi',
            'Nama Pembimbing',
            'Website/Laman Medsos Penyelenggara Kegiatan',
            'Sertifikat',
            'Bukti Dokumentasi Kegiatan',
        ];

        $cols = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O', 'P'];

        $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $sheetXml .= '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'."\n";
        $sheetXml .= '  <sheetData>'."\n";

        // Row 1: Headers
        $sheetXml .= '    <row r="1">'."\n";
        foreach ($headers as $idx => $h) {
            $colLetter = $cols[$idx];
            $escaped = htmlspecialchars($h, ENT_XML1, 'UTF-8');
            $sheetXml .= '      <c r="'.$colLetter.'1" t="inlineStr"><is><t>'.$escaped.'</t></is></c>'."\n";
        }
        $sheetXml .= '    </row>'."\n";

        // Row 2 .. n: Data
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

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $contentTypesXml .= '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'."\n";
        $contentTypesXml .= '  <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'."\n";
        $contentTypesXml .= '  <Default Extension="xml" ContentType="application/xml"/>'."\n";
        $contentTypesXml .= '  <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'."\n";
        $contentTypesXml .= '  <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'."\n";
        $contentTypesXml .= '</Types>';

        $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $relsXml .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'."\n";
        $relsXml .= '  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'."\n";
        $relsXml .= '</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $workbookXml .= '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'."\n";
        $workbookXml .= '  <sheets>'."\n";
        $workbookXml .= '    <sheet name="Form Responses 1" sheetId="1" r:id="rId1"/>'."\n";
        $workbookXml .= '  </sheets>'."\n";
        $workbookXml .= '</workbook>';

        $wbRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n";
        $wbRelsXml .= '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'."\n";
        $wbRelsXml .= '  <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'."\n";
        $wbRelsXml .= '</Relationships>';

        $tempFile = tempnam(sys_get_temp_dir(), 'prestasi_xlsx_');
        $zip = new ZipArchive;
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml', $contentTypesXml);
        $zip->addFromString('_rels/.rels', $relsXml);
        $zip->addFromString('xl/workbook.xml', $workbookXml);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRelsXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);

        $zip->close();

        $binary = file_get_contents($tempFile);
        @unlink($tempFile);

        return $binary;
    }
}
