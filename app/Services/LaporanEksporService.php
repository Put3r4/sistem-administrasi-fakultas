<?php

namespace App\Services;

use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Pengajuan;
use App\Models\User;
use App\Support\XlsxWorkbook;
use Illuminate\Auth\Access\AuthorizationException;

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
                    StatusPengajuan::MenungguTtdLuar->value,
                    StatusPengajuan::MenungguKonfirmasiAkhir->value,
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
     * Susun berkas arsip XLSX murni OpenXML standar melalui pembangun bersama.
     *
     * @param  list<string>  $headers
     * @param  list<list<string>>  $rows
     */
    protected function buatSpreadsheetXlsx(array $headers, array $rows): string
    {
        $barisWorkbook = array_map(
            fn (array $row): array => array_map(
                fn (string $val): array => XlsxWorkbook::selTeks($val),
                $row
            ),
            $rows
        );

        return XlsxWorkbook::buat([
            [
                'nama' => 'Rekap Pengajuan',
                'headers' => $headers,
                'rows' => $barisWorkbook,
            ],
        ]);
    }
}
