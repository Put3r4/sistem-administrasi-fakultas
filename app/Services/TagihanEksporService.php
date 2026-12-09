<?php

namespace App\Services;

use App\Enums\KategoriTagihan;
use App\Enums\PeranKode;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use ZipArchive;

class TagihanEksporService
{
    public function __construct(
        protected TagihanService $tagihanService,
    ) {}

    /**
     * Otorisasi hak akses ekspor rekapitulasi tagihan.
     *
     * @throws AuthorizationException
     */
    public function otorisasi(User $user): void
    {
        if (! $user->punyaPeran([
            PeranKode::AdminFakultas,
            PeranKode::SuperAdmin,
            PeranKode::Dekan,
            PeranKode::WakilDekan,
        ])) {
            throw new AuthorizationException('Anda tidak memiliki wewenang untuk mengekspor rekapitulasi tagihan.');
        }
    }

    /**
     * Hasilkan binary file .xlsx OpenXML murni untuk rekapitulasi tagihan.
     *
     * @param  array{
     *     periode_id?: string|int|null,
     *     prodi_id?: string|int|null,
     *     angkatan?: string|null,
     *     status?: string|null,
     *     tagihan_id?: string|int|null
     * }  $filter
     */
    public function eksporXlsx(User $user, string $kategori = 'keduanya', array $filter = []): string
    {
        $this->otorisasi($user);

        $this->tagihanService->tutupTagihanKedaluwarsa();

        $kategoriNormal = in_array($kategori, ['praktikum', 'skripsi', 'keduanya'], true)
            ? $kategori
            : 'keduanya';

        $data = $this->ambilDataTagihanMahasiswa($kategoriNormal, $filter);

        $sheets = [];
        $sheets[] = [
            'nama' => 'Ringkasan',
            'headers' => ['Metrik Rekapitulasi', 'Nilai', 'Keterangan'],
            'rows' => $this->bangunBarisRingkasan($data, $kategoriNormal),
        ];

        $headersDetail = [
            'No',
            'Kategori',
            'Judul Tagihan',
            'Periode Akademik',
            'NIM',
            'Nama Mahasiswa',
            'Program Studi',
            'Angkatan',
            'Rincian Item',
            'Nominal (Rp)',
            'Bank Tujuan',
            'No. Rekening Tujuan',
            'Status Pembayaran',
            'Tanggal Transfer',
            'Tanggal Lunas',
            'No. Kwitansi',
            'Verifikator',
        ];

        if ($kategoriNormal === 'keduanya') {
            $sheets[] = [
                'nama' => 'Semua Tagihan',
                'headers' => $headersDetail,
                'rows' => $this->formatBarisDetail($data),
            ];
            $sheets[] = [
                'nama' => 'Praktikum',
                'headers' => $headersDetail,
                'rows' => $this->formatBarisDetail(
                    $data->filter(fn (TagihanMahasiswa $tm): bool => $tm->tagihan?->kategori === KategoriTagihan::Praktikum)->values()
                ),
            ];
            $sheets[] = [
                'nama' => 'Skripsi',
                'headers' => $headersDetail,
                'rows' => $this->formatBarisDetail(
                    $data->filter(fn (TagihanMahasiswa $tm): bool => $tm->tagihan?->kategori === KategoriTagihan::Skripsi)->values()
                ),
            ];
        } elseif ($kategoriNormal === 'praktikum') {
            $sheets[] = [
                'nama' => 'Praktikum',
                'headers' => $headersDetail,
                'rows' => $this->formatBarisDetail($data),
            ];
        } else {
            $sheets[] = [
                'nama' => 'Skripsi',
                'headers' => $headersDetail,
                'rows' => $this->formatBarisDetail($data),
            ];
        }

        return $this->buatWorkbookXlsx($sheets);
    }

    /**
     * Ambil koleksi tagihan mahasiswa sesuai filter yang dipilih.
     *
     * @param  array<string, mixed>  $filter
     * @return Collection<int, TagihanMahasiswa>
     */
    protected function ambilDataTagihanMahasiswa(string $kategori, array $filter): Collection
    {
        $query = TagihanMahasiswa::query()
            ->with([
                'tagihan.periode',
                'tagihanProdi.prodi',
                'user.profilMahasiswa.prodi',
                'dokumen',
                'diverifikasiOleh',
            ]);

        if (in_array($kategori, [KategoriTagihan::Praktikum->value, KategoriTagihan::Skripsi->value], true)) {
            $query->whereHas('tagihan', fn ($q) => $q->where('kategori', $kategori));
        }

        $periodeId = $filter['periode_id'] ?? null;
        if (filled($periodeId) && $periodeId !== 'semua') {
            $query->whereHas('tagihan', fn ($q) => $q->where('periode_akademik_id', (int) $periodeId));
        }

        $tagihanId = $filter['tagihan_id'] ?? null;
        if (filled($tagihanId)) {
            $query->where('tagihan_id', (int) $tagihanId);
        }

        $prodiId = $filter['prodi_id'] ?? null;
        if (filled($prodiId) && $prodiId !== 'semua') {
            $query->whereHas('tagihanProdi', fn ($q) => $q->where('prodi_id', (int) $prodiId));
        }

        $angkatan = $filter['angkatan'] ?? null;
        if (filled($angkatan) && $angkatan !== 'semua') {
            $query->whereHas('user.profilMahasiswa', fn ($q) => $q->where('angkatan', (string) $angkatan));
        }

        $status = $filter['status'] ?? null;
        if (filled($status) && $status !== 'semua') {
            $query->where('status', (string) $status);
        }

        return $query->orderByDesc('tagihan_id')->orderBy('id')->get();
    }

    /**
     * Bangun baris ringkasan statistik dan rekap per prodi untuk sheet pertama.
     *
     * @param  Collection<int, TagihanMahasiswa>  $data
     * @return list<list<array{nilai: string|int, tipe: string}>>
     */
    protected function bangunBarisRingkasan(Collection $data, string $kategori): array
    {
        $lunas = $data->where('status', StatusTagihanMahasiswa::Lunas);
        $belumLunas = $data->where('status', StatusTagihanMahasiswa::BelumLunas);
        $perluRevisi = $data->where('status', StatusTagihanMahasiswa::PerluRevisi);
        $menunggu = $data->where('status', StatusTagihanMahasiswa::MenungguVerifikasi);
        $tidakBayar = $data->where('status', StatusTagihanMahasiswa::TidakBayar);
        $dibatalkan = $data->where('status', StatusTagihanMahasiswa::Dibatalkan);

        $danaMasuk = (int) $lunas->sum('nominal_total');
        $danaBelumDibayar = (int) $data
            ->whereIn('status', [
                StatusTagihanMahasiswa::BelumLunas,
                StatusTagihanMahasiswa::PerluRevisi,
                StatusTagihanMahasiswa::MenungguVerifikasi,
                StatusTagihanMahasiswa::TidakBayar,
            ])
            ->sum('nominal_total');

        $labelKategori = match ($kategori) {
            'praktikum' => 'Praktikum Saja',
            'skripsi' => 'Skripsi Saja',
            default => 'Keduanya (Praktikum & Skripsi)',
        };

        $baris = [
            [$this->selTeks('Cakupan Kategori'), $this->selTeks($labelKategori), $this->selTeks('Filter ekspor')],
            [$this->selTeks('Waktu Ekspor'), $this->selTeks(now('Asia/Makassar')->format('d/m/Y H:i').' WITA'), $this->selTeks('Zona waktu fakultas')],
            [$this->selTeks('Total Tagihan Mahasiswa'), $this->selAngka($data->count()), $this->selTeks('Orang / record sesuai filter')],
            [$this->selTeks('Sudah Lunas'), $this->selAngka($lunas->count()), $this->selTeks('Kwitansi telah terbit')],
            [$this->selTeks('Belum Lunas'), $this->selAngka($belumLunas->count()), $this->selTeks('Menunggu unggah bukti bayar')],
            [$this->selTeks('Perlu Revisi'), $this->selAngka($perluRevisi->count()), $this->selTeks('Diminta unggah ulang berkas')],
            [$this->selTeks('Antrean Verifikasi'), $this->selAngka($menunggu->count()), $this->selTeks('Menunggu pemeriksaan Admin Fakultas')],
            [$this->selTeks('Tidak Bayar (Kedaluwarsa)'), $this->selAngka($tidakBayar->count()), $this->selTeks('Ditutup otomatis melewati batas bayar')],
            [$this->selTeks('Dibatalkan'), $this->selAngka($dibatalkan->count()), $this->selTeks('Dikeluarkan oleh Admin')],
            [$this->selTeks('Total Dana Masuk (Rp)'), $this->selAngka($danaMasuk), $this->selTeks('Akumulasi nominal berstatus Lunas')],
            [$this->selTeks('Total Dana Belum Dibayar (Rp)'), $this->selAngka($danaBelumDibayar), $this->selTeks('Akumulasi nominal belum lunas & tidak bayar')],
        ];

        $perProdi = $data->groupBy(fn (TagihanMahasiswa $tm): string => $tm->tagihanProdi?->prodi?->nama ?? $tm->user?->profilMahasiswa?->prodi?->nama ?? 'Lainnya');
        foreach ($perProdi as $namaProdi => $items) {
            $lunasProdi = $items->where('status', StatusTagihanMahasiswa::Lunas);
            $baris[] = [
                $this->selTeks('Prodi: '.$namaProdi),
                $this->selAngka((int) $lunasProdi->sum('nominal_total')),
                $this->selTeks($lunasProdi->count().' lunas dari '.$items->count().' mahasiswa tertagih'),
            ];
        }

        return $baris;
    }

    /**
     * Format baris detail tagihan mahasiswa untuk sheet tabel.
     *
     * @param  Collection<int, TagihanMahasiswa>  $data
     * @return list<list<array{nilai: string|int, tipe: string}>>
     */
    protected function formatBarisDetail(Collection $data): array
    {
        $rows = [];
        $nomor = 1;

        foreach ($data as $tm) {
            $tagihan = $tm->tagihan;
            $tp = $tm->tagihanProdi;
            $user = $tm->user;
            $profil = $user?->profilMahasiswa;

            $rincian = collect($tm->rincian_snapshot ?? [])
                ->map(fn (array $item): string => ($item['nama_item'] ?? '-').' (Rp '.number_format((int) ($item['nominal'] ?? 0), 0, ',', '.').')')
                ->implode('; ');

            $rows[] = [
                $this->selAngka($nomor++),
                $this->selTeks($tagihan?->kategori?->label() ?? '-'),
                $this->selTeks($tagihan?->judul ?? '-'),
                $this->selTeks($tagihan?->periode?->nama ?? '-'),
                $this->selTeks($profil?->nim ?? '-'),
                $this->selTeks($user?->nama ?? '-'),
                $this->selTeks($tp?->prodi?->nama ?? $profil?->prodi?->nama ?? '-'),
                $this->selTeks((string) ($profil?->angkatan ?? '-')),
                $this->selTeks($rincian !== '' ? $rincian : '-'),
                $this->selAngka((int) $tm->nominal_total),
                $this->selTeks($tp?->nama_bank ?? '-'),
                $this->selTeks($tp?->nomor_rekening ?? '-'),
                $this->selTeks($tm->status->label()),
                $this->selTeks($tm->tanggal_transfer?->format('Y-m-d') ?? '-'),
                $this->selTeks($tm->diverifikasi_pada?->timezone('Asia/Makassar')->format('Y-m-d H:i') ?? '-'),
                $this->selTeks($tm->dokumen?->nomor_surat ?? '-'),
                $this->selTeks($tm->diverifikasiOleh?->nama ?? '-'),
            ];
        }

        return $rows;
    }

    /**
     * @return array{nilai: string, tipe: string}
     */
    protected function selTeks(string $nilai): array
    {
        return ['nilai' => $nilai, 'tipe' => 's'];
    }

    /**
     * @return array{nilai: int, tipe: string}
     */
    protected function selAngka(int $nilai): array
    {
        return ['nilai' => $nilai, 'tipe' => 'n'];
    }

    /**
     * Susun paket OpenXML (.xlsx) multi-sheet menggunakan ZipArchive.
     *
     * @param  list<array{nama: string, headers: list<string>, rows: list<list<array{nilai: string|int, tipe: string}>>}>  $sheets
     */
    protected function buatWorkbookXlsx(array $sheets): string
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'tagihan_xlsx_');
        $zip = new ZipArchive;
        $zip->open($tempFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $overrideSheets = '';
        $sheetListXml = '';
        $wbRelsListXml = '';

        foreach ($sheets as $index => $sheet) {
            $num = $index + 1;
            $sheetNameEsc = $this->escapeXml($sheet['nama']);

            $overrideSheets .= '  <Override PartName="/xl/worksheets/sheet'.$num.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'."\n";
            $sheetListXml .= '    <sheet name="'.$sheetNameEsc.'" sheetId="'.$num.'" r:id="rId'.$num.'"/>'."\n";
            $wbRelsListXml .= '  <Relationship Id="rId'.$num.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$num.'.xml"/>'."\n";

            $zip->addFromString('xl/worksheets/sheet'.$num.'.xml', $this->buatSheetXml($sheet['headers'], $sheet['rows']));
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
    protected function buatSheetXml(array $headers, array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'."\n"
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'."\n"
            .'  <sheetData>'."\n";

        $xml .= '    <row r="1">'."\n";
        foreach ($headers as $idx => $header) {
            $col = $this->kolomExcel($idx);
            $xml .= '      <c r="'.$col.'1" t="inlineStr"><is><t>'.$this->escapeXml($header).'</t></is></c>'."\n";
        }
        $xml .= '    </row>'."\n";

        $barisKe = 2;
        foreach ($rows as $row) {
            $xml .= '    <row r="'.$barisKe.'">'."\n";
            foreach ($row as $idx => $sel) {
                $col = $this->kolomExcel($idx);
                if ($sel['tipe'] === 'n') {
                    $xml .= '      <c r="'.$col.$barisKe.'"><v>'.((int) $sel['nilai']).'</v></c>'."\n";
                } else {
                    $xml .= '      <c r="'.$col.$barisKe.'" t="inlineStr"><is><t>'.$this->escapeXml((string) $sel['nilai']).'</t></is></c>'."\n";
                }
            }
            $xml .= '    </row>'."\n";
            $barisKe++;
        }

        $xml .= '  </sheetData>'."\n"
            .'</worksheet>';

        return $xml;
    }

    protected function kolomExcel(int $index): string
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

    protected function escapeXml(string $nilai): string
    {
        $bersih = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $nilai) ?? '';

        return htmlspecialchars($bersih, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
