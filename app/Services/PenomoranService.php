<?php

namespace App\Services;

use App\Enums\KodeSurat;
use App\Models\AuditLog;
use App\Models\Dokumen;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorPeminjaman;
use App\Models\PenghitungNomorSurat;
use App\Models\PenghitungNomorTiket;
use App\Models\PeriodeAkademik;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenomoranService
{
    /**
     * Lebar segmen nomor urut surat dinas. Volume saat ini masih di bawah 10.000.
     */
    public const LEBAR_NOMOR_URUT = 4;

    public function __construct(
        protected NormalisasiService $normalisasiService
    ) {}

    /**
     * Tahun mulai dari periode akademik yang sedang berjalan.
     */
    public function tahunAkademikAktif(): int
    {
        $periode = PeriodeAkademik::aktif();

        if (! $periode) {
            throw ValidationException::withMessages([
                'periode' => 'Tidak ada periode akademik aktif. Nomor surat tidak dapat dialokasikan.',
            ]);
        }

        return (int) $periode->tahun_mulai;
    }

    /**
     * Nomor urut berikutnya pada satu tahun akademik, tanpa menaikkan penghitung.
     */
    public function nomorUrutBerikutnya(int $tahunAkademik): int
    {
        $counter = PenghitungNomorSurat::query()
            ->where('tahun', $tahunAkademik)
            ->value('nomor_terakhir');

        return max((int) $counter, $this->nomorUrutTertinggi($tahunAkademik)) + 1;
    }

    /**
     * Segmen nomor urut surat dinas, diisi nol di depan sampai empat digit.
     */
    public function formatNomorUrut(int $urut): string
    {
        return sprintf('%0'.self::LEBAR_NOMOR_URUT.'d', $urut);
    }

    /**
     * Ganti segmen angka di depan nomor surat. Kode, bulan, dan tahun kalender tetap.
     */
    public function gantiSegmenAwal(string $nomorSurat, int $urut): string
    {
        $hasil = preg_replace('/^\d+/', $this->formatNomorUrut($urut), $nomorSurat, 1);

        return is_string($hasil) ? $hasil : $nomorSurat;
    }

    /**
     * Alokasi nomor surat dinas resmi FRS UTS secara atomik dan concurrency-safe.
     * Satu deret untuk semua kode pada tahun akademik yang sama.
     * Pola: [Urut 4 digit]/UTS/FRS/[KODE]/[Bulan Romawi]/[Tahun kalender]
     * Contoh: 0001/UTS/FRS/SPP/XI/2026
     */
    public function alokasiNomor(KodeSurat|string $kodeSurat, ?CarbonInterface $tanggalTerbit = null, ?string $formatKhusus = null): string
    {
        $dt = $tanggalTerbit ?? Carbon::now('Asia/Makassar');
        $kodeStr = $kodeSurat instanceof KodeSurat ? $kodeSurat->value : (string) $kodeSurat;
        $tahunKalender = $dt->year;
        $tahunAkademik = $this->tahunAkademikAktif();
        $bulanRomawi = $this->normalisasiService->formatBulanRomawi($dt);

        return DB::transaction(function () use ($kodeStr, $tahunKalender, $tahunAkademik, $bulanRomawi, $formatKhusus) {
            $counter = $this->kunciPenghitung($tahunAkademik);
            $nomorBerikutnya = max((int) $counter->nomor_terakhir, $this->nomorUrutTertinggi($tahunAkademik)) + 1;

            do {
                $nomorSurat = $formatKhusus
                    ? str_replace(
                        ['{nomor}', '{bulan_romawi}', '{tahun}'],
                        [$this->formatNomorUrut($nomorBerikutnya), $bulanRomawi, $tahunKalender],
                        $formatKhusus
                    )
                    : sprintf('%s/UTS/FRS/%s/%s/%d', $this->formatNomorUrut($nomorBerikutnya), $kodeStr, $bulanRomawi, $tahunKalender);

                if (! Dokumen::where('nomor_surat', $nomorSurat)->exists()) {
                    break;
                }

                $nomorBerikutnya++;
            } while (true);

            $counter->nomor_terakhir = $nomorBerikutnya;
            $counter->save();

            return $nomorSurat;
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

            $prefix = "FRS-{$tahun}-";
            $tiketTerakhir = Pengajuan::where('nomor_tiket', 'like', $prefix.'%')
                ->orderByDesc('nomor_tiket')
                ->value('nomor_tiket');

            $maxNomorTiket = 0;
            if (is_string($tiketTerakhir) && str_starts_with($tiketTerakhir, $prefix)) {
                $suffix = substr($tiketTerakhir, strlen($prefix));
                if (ctype_digit($suffix)) {
                    $maxNomorTiket = (int) $suffix;
                }
            }

            $nomorBerikutnya = max((int) $counter->nomor_terakhir, $maxNomorTiket) + 1;

            do {
                $nomorTiket = sprintf('FRS-%d-%06d', $tahun, $nomorBerikutnya);

                if (! Pengajuan::where('nomor_tiket', $nomorTiket)->exists()) {
                    break;
                }

                $nomorBerikutnya++;
            } while (true);

            $counter->nomor_terakhir = $nomorBerikutnya;
            $counter->save();

            return $nomorTiket;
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

            $prefixLengkap = sprintf('PINJAM-%s-%04d%02d-', $prefix, $tahun, $bulan);
            $modelClass = $jenisDb === 'ruangan' ? PeminjamanRuangan::class : PeminjamanInventaris::class;

            $nomorTerakhirTabel = $modelClass::where('nomor_peminjaman', 'like', $prefixLengkap.'%')
                ->orderByDesc('nomor_peminjaman')
                ->value('nomor_peminjaman');

            $maxNomorTabel = 0;
            if (is_string($nomorTerakhirTabel) && str_starts_with($nomorTerakhirTabel, $prefixLengkap)) {
                $suffix = substr($nomorTerakhirTabel, strlen($prefixLengkap));
                if (ctype_digit($suffix)) {
                    $maxNomorTabel = (int) $suffix;
                }
            }

            $nomorBerikutnya = max((int) $counter->nomor_terakhir, $maxNomorTabel) + 1;

            do {
                $nomorUrut = str_pad((string) $nomorBerikutnya, 4, '0', STR_PAD_LEFT);
                $nomorPeminjaman = $prefixLengkap.$nomorUrut;

                if (! $modelClass::where('nomor_peminjaman', $nomorPeminjaman)->exists()) {
                    break;
                }

                $nomorBerikutnya++;
            } while (true);

            $counter->nomor_terakhir = $nomorBerikutnya;
            $counter->save();

            return $nomorPeminjaman;
        });
    }

    /**
     * Dapatkan pratinjau nomor surat berikutnya tanpa menaikkan counter.
     * Parameter tahun adalah tahun mulai akademik. Bila kosong, dipakai periode aktif.
     */
    public function pratinjauNomorBerikutnya(KodeSurat|string $kodeSurat, ?int $tahun = null, ?string $formatKhusus = null): string
    {
        $dt = Carbon::now('Asia/Makassar');
        $kodeStr = $kodeSurat instanceof KodeSurat ? $kodeSurat->value : (string) $kodeSurat;
        $tahunAkademik = $tahun ?? $this->tahunAkademikAktif();
        $bulanRomawi = $this->normalisasiService->formatBulanRomawi($dt);
        $nomorBerikutnya = $this->nomorUrutBerikutnya($tahunAkademik);

        if ($formatKhusus) {
            return str_replace(
                ['{nomor}', '{bulan_romawi}', '{tahun}'],
                [$this->formatNomorUrut($nomorBerikutnya), $bulanRomawi, $dt->year],
                $formatKhusus
            );
        }

        return sprintf('%s/UTS/FRS/%s/%s/%d', $this->formatNomorUrut($nomorBerikutnya), $kodeStr, $bulanRomawi, $dt->year);
    }

    /**
     * Tetapkan nomor terakhir penghitung bersama satu tahun akademik.
     * Argumen kode surat dipertahankan agar pemanggil lama tetap sah, tetapi tidak memecah deret.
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
            $counter = $this->kunciPenghitung($tahun);
            $nomorLama = (int) $counter->nomor_terakhir;

            if ($nomorAwal < $nomorLama) {
                throw ValidationException::withMessages([
                    'nomor_awal' => "Nomor awal baru ({$nomorAwal}) tidak boleh lebih kecil dari nomor terakhir yang sudah dialokasikan ({$nomorLama}).",
                ]);
            }

            $counter->nomor_terakhir = $nomorAwal;
            $counter->save();

            AuditLog::catat(
                'set_nomor_awal_surat',
                'penghitung_nomor_surat',
                (string) $tahun,
                [
                    'tahun_akademik' => $tahun,
                    'kode_pemanggil' => $kodeStr,
                    'nomor_sebelumnya' => $nomorLama,
                    'nomor_baru' => $nomorAwal,
                ],
                $pelaku
            );
        });
    }

    /**
     * Kunci satu baris penghitung untuk tahun mulai akademik.
     */
    private function kunciPenghitung(int $tahunAkademik): PenghitungNomorSurat
    {
        $counter = PenghitungNomorSurat::query()
            ->where('tahun', $tahunAkademik)
            ->lockForUpdate()
            ->first();

        if (! $counter) {
            PenghitungNomorSurat::query()->create([
                'kode_surat' => '',
                'tahun' => $tahunAkademik,
                'nomor_terakhir' => 0,
                'nomor_awal' => 1,
            ]);

            $counter = PenghitungNomorSurat::query()
                ->where('tahun', $tahunAkademik)
                ->lockForUpdate()
                ->firstOrFail();
        }

        return $counter;
    }

    /**
     * Nomor urut tertinggi surat dinas yang sudah tercatat pada tahun akademik.
     */
    private function nomorUrutTertinggi(int $tahunAkademik): int
    {
        return (int) (Dokumen::query()
            ->where('tahun_akademik', $tahunAkademik)
            ->where('kode_surat', '!=', KodeSurat::DISP->value)
            ->max('nomor_urut') ?? 0);
    }
}
