<?php

namespace App\Services;

use App\Enums\KodeSurat;
use App\Models\AuditLog;
use App\Models\PenghitungNomorPeminjaman;
use App\Models\PenghitungNomorSurat;
use App\Models\PenghitungNomorTiket;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenomoranService
{
    public function __construct(
        protected NormalisasiService $normalisasiService
    ) {}

    /**
     * Alokasi nomor surat dinas resmi FRS UTS secara atomik dan concurrency-safe.
     * Pola: [Urut 3 digit]/UTS/FRS/[KODE]/[Bulan Romawi]/[Tahun]
     * Contoh: 001/UTS/FRS/SPP/XI/2026
     */
    public function alokasiNomor(KodeSurat|string $kodeSurat, ?CarbonInterface $tanggalTerbit = null, ?string $formatKhusus = null): string
    {
        $dt = $tanggalTerbit ?? Carbon::now('Asia/Makassar');
        $kodeStr = $kodeSurat instanceof KodeSurat ? $kodeSurat->value : (string) $kodeSurat;
        $tahun = $dt->year;
        $bulanRomawi = $this->normalisasiService->formatBulanRomawi($dt);

        return DB::transaction(function () use ($kodeStr, $tahun, $bulanRomawi, $formatKhusus) {
            /** @var PenghitungNomorSurat $counter */
            $counter = PenghitungNomorSurat::where('kode_surat', $kodeStr)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                $counter = PenghitungNomorSurat::create([
                    'kode_surat' => $kodeStr,
                    'tahun' => $tahun,
                    'nomor_terakhir' => 0,
                ]);

                $counter = PenghitungNomorSurat::where('kode_surat', $kodeStr)
                    ->where('tahun', $tahun)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $counter->nomor_terakhir += 1;
            $counter->save();

            if ($formatKhusus) {
                return str_replace(
                    ['{nomor}', '{bulan_romawi}', '{tahun}'],
                    [sprintf('%03d', $counter->nomor_terakhir), $bulanRomawi, $tahun],
                    $formatKhusus
                );
            }

            return sprintf('%03d/UTS/FRS/%s/%s/%d', $counter->nomor_terakhir, $kodeStr, $bulanRomawi, $tahun);
        });
    }

    /**
     * Alokasi nomor tiket pengajuan surat umum FRS secara atomik dan no-gap.
     * Format: FRS-{tahun}-{urut 6 digit}
     * Contoh: FRS-2026-000001
     */
    public function alokasiNomorTiket(?CarbonInterface $tanggal = null): string
    {
        $dt = $tanggal ?? Carbon::now('Asia/Makassar');
        $tahun = $dt->year;

        return DB::transaction(function () use ($tahun) {
            $counter = PenghitungNomorTiket::where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                $counter = PenghitungNomorTiket::create([
                    'tahun' => $tahun,
                    'nomor_terakhir' => 0,
                ]);

                $counter = PenghitungNomorTiket::where('tahun', $tahun)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $counter->nomor_terakhir += 1;
            $counter->save();

            return sprintf('FRS-%d-%06d', $tahun, $counter->nomor_terakhir);
        });
    }

    /**
     * Alokasi nomor tiket peminjaman sarpras/ruangan FRS secara atomik dan no-gap.
     * Format: PINJAM-{B|R}-{YYYYMM}-{XXXX}
     * Contoh: PINJAM-B-202611-0001
     */
    public function alokasiNomorTiketPeminjaman(string $jenis = 'inventaris', ?CarbonInterface $tanggal = null): string
    {
        $dt = $tanggal ?? Carbon::now('Asia/Makassar');
        $tahun = $dt->year;
        $bulan = $dt->month;
        $prefix = str_starts_with(strtolower($jenis), 'r') ? 'R' : 'B';
        $jenisDb = str_starts_with(strtolower($jenis), 'r') ? 'ruangan' : 'inventaris';

        return DB::transaction(function () use ($jenisDb, $tahun, $bulan, $prefix) {
            $counter = PenghitungNomorPeminjaman::where('jenis', $jenisDb)
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                $counter = PenghitungNomorPeminjaman::create([
                    'jenis' => $jenisDb,
                    'tahun' => $tahun,
                    'bulan' => $bulan,
                    'nomor_terakhir' => 0,
                ]);

                $counter = PenghitungNomorPeminjaman::where('jenis', $jenisDb)
                    ->where('tahun', $tahun)
                    ->where('bulan', $bulan)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $counter->nomor_terakhir += 1;
            $counter->save();

            $nomorUrut = str_pad((string) $counter->nomor_terakhir, 4, '0', STR_PAD_LEFT);

            return sprintf('PINJAM-%s-%04d%02d-%s', $prefix, $tahun, $bulan, $nomorUrut);
        });
    }

    /**
     * Dapatkan pratinjau nomor surat berikutnya tanpa menaikkan counter.
     */
    public function pratinjauNomorBerikutnya(KodeSurat|string $kodeSurat, ?int $tahun = null, ?string $formatKhusus = null): string
    {
        $dt = Carbon::now('Asia/Makassar');
        $kodeStr = $kodeSurat instanceof KodeSurat ? $kodeSurat->value : (string) $kodeSurat;
        $tahunAktif = $tahun ?? $dt->year;
        $bulanRomawi = $this->normalisasiService->formatBulanRomawi($dt);

        $counter = PenghitungNomorSurat::where('kode_surat', $kodeStr)
            ->where('tahun', $tahunAktif)
            ->first();

        $nomorBerikutnya = ($counter?->nomor_terakhir ?? 0) + 1;

        if ($formatKhusus) {
            return str_replace(
                ['{nomor}', '{bulan_romawi}', '{tahun}'],
                [sprintf('%03d', $nomorBerikutnya), $bulanRomawi, $tahunAktif],
                $formatKhusus
            );
        }

        return sprintf('%03d/UTS/FRS/%s/%s/%d', $nomorBerikutnya, $kodeStr, $bulanRomawi, $tahunAktif);
    }

    /**
     * Tetapkan nomor awal oleh Admin Fakultas atau Super Admin dengan jejak audit log.
     */
    public function setNomorAwal(KodeSurat|string $kodeSurat, int $tahun, int $nomorAwal, User $pelaku): void
    {
        $kodeStr = $kodeSurat instanceof KodeSurat ? $kodeSurat->value : (string) $kodeSurat;

        if ($nomorAwal < 0) {
            throw ValidationException::withMessages([
                'nomor_awal' => 'Nomor awal tidak boleh bernilai negatif.',
            ]);
        }

        DB::transaction(function () use ($kodeStr, $tahun, $nomorAwal, $pelaku) {
            $counter = PenghitungNomorSurat::where('kode_surat', $kodeStr)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            $nomorLama = $counter?->nomor_terakhir ?? 0;

            if ($counter) {
                if ($nomorAwal < $counter->nomor_terakhir) {
                    throw ValidationException::withMessages([
                        'nomor_awal' => "Nomor awal baru ({$nomorAwal}) tidak boleh lebih kecil dari nomor terakhir yang sudah dialokasikan ({$counter->nomor_terakhir}).",
                    ]);
                }
                $counter->nomor_terakhir = $nomorAwal;
                $counter->save();
            } else {
                PenghitungNomorSurat::create([
                    'kode_surat' => $kodeStr,
                    'tahun' => $tahun,
                    'nomor_terakhir' => $nomorAwal,
                ]);
            }

            AuditLog::catat(
                'set_nomor_awal_surat',
                'penghitung_nomor_surat',
                "{$kodeStr}_{$tahun}",
                [
                    'kode_surat' => $kodeStr,
                    'tahun' => $tahun,
                    'nomor_sebelumnya' => $nomorLama,
                    'nomor_baru' => $nomorAwal,
                ],
                $pelaku
            );
        });
    }
}
