<?php

namespace App\Services;

use App\Enums\KategoriNomorSurat;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenomoranService
{
    /**
     * Lebar segmen nomor urut surat dinas. Volume saat ini masih di bawah 10.000.
     */
    public const LEBAR_NOMOR_URUT = 4;

    /**
     * Batas maksimal nilai nomor urut terakhir yang dapat ditetapkan melalui pengaturan.
     */
    public const BATAS_MAKSIMAL_NOMOR_TERAKHIR = 99999;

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
     * Tentukan kategori deret nomor surat berdasarkan kode surat.
     */
    public function kategoriUntuk(KodeSurat|string $kodeSurat): KategoriNomorSurat
    {
        if ($kodeSurat instanceof KodeSurat) {
            return $kodeSurat->kategoriNomor();
        }

        $kode = strtoupper(trim((string) $kodeSurat));

        return KodeSurat::tryFrom($kode)?->kategoriNomor() ?? KategoriNomorSurat::Permohonan;
    }

    /**
     * Nomor urut berikutnya pada satu tahun kalender dan kategori, tanpa menaikkan penghitung.
     */
    public function nomorUrutBerikutnya(int $tahun, KategoriNomorSurat $kategori = KategoriNomorSurat::Permohonan): int
    {
        $counter = PenghitungNomorSurat::query()
            ->where('kategori_nomor', $kategori->value)
            ->where('tahun', $tahun)
            ->value('nomor_terakhir');

        return max((int) $counter, $this->nomorUrutTertinggi($tahun, $kategori)) + 1;
    }

    /**
     * Segmen kode klasifikasi untuk pratinjau format surat pada masing-masing kategori.
     */
    public function kodeSegmenContoh(KategoriNomorSurat $kategori): string
    {
        if ($kategori === KategoriNomorSurat::Skl) {
            $tahunAkademikBersih = str_replace(
                [' ', '/'],
                ['.', '-'],
                $this->normalisasiService->formatTahunAkademik()
            );

            return "SKL.{$tahunAkademikBersih}";
        }

        return $kategori->kodeContoh()->value;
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
     * Terpisah menjadi 4 deret kategori (Permohonan, Peminjaman, SKL, Keuangan) per tahun kalender (12 bulan, Jan-Des).
     * Pola: [Urut 4 digit]/UTS/FRS/[KODE]/[Bulan Romawi]/[Tahun kalender]
     * Contoh: 0001/UTS/FRS/SPP/XI/2026
     */
    public function alokasiNomor(
        KodeSurat|string $kodeSurat,
        ?CarbonInterface $tanggalTerbit = null,
        ?string $formatKhusus = null,
        ?KategoriNomorSurat $kategori = null
    ): string {
        $dt = $tanggalTerbit ?? Carbon::now('Asia/Makassar');
        $kodeStr = $kodeSurat instanceof KodeSurat ? $kodeSurat->value : (string) $kodeSurat;
        $kategoriAktif = $kategori ?? $this->kategoriUntuk($kodeStr);
        $tahunKalender = (int) $dt->year;
        $bulanRomawi = $this->normalisasiService->formatBulanRomawi($dt);

        return DB::transaction(function () use ($kodeStr, $kategoriAktif, $tahunKalender, $bulanRomawi, $formatKhusus) {
            $counter = $this->kunciPenghitung($tahunKalender, $kategoriAktif);
            $nomorBerikutnya = max((int) $counter->nomor_terakhir, $this->nomorUrutTertinggi($tahunKalender, $kategoriAktif)) + 1;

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
     * Alokasi nomor dokumen Surat Persetujuan Yudisium mengikuti pola penomoran layanan FRS UTS
     * dengan deret urut tersendiri per tahun kalender (12 bulan, Jan-Des) agar tidak menggeser deret surat keluar fakultas.
     * Contoh: 0001/UTS/FRS/SPY/XII/2026
     */
    public function alokasiNomorSuratPersetujuanYudisium(?CarbonInterface $tanggalTerbit = null): string
    {
        $dt = $tanggalTerbit ?? Carbon::now('Asia/Makassar');
        $tahunKalender = (int) $dt->year;
        $bulanRomawi = $this->normalisasiService->formatBulanRomawi($dt);

        return DB::transaction(function () use ($tahunKalender, $bulanRomawi): string {
            $urutTertinggi = (int) (Dokumen::query()
                ->where('tahun', $tahunKalender)
                ->where('kode_surat', KodeSurat::SPY->value)
                ->lockForUpdate()
                ->max('nomor_urut') ?? 0);

            $nomorBerikutnya = $urutTertinggi + 1;

            do {
                $nomorSurat = sprintf(
                    '%s/UTS/FRS/%s/%s/%d',
                    $this->formatNomorUrut($nomorBerikutnya),
                    KodeSurat::SPY->value,
                    $bulanRomawi,
                    $tahunKalender
                );

                if (! Dokumen::where('nomor_surat', $nomorSurat)->exists()) {
                    break;
                }

                $nomorBerikutnya++;
            } while (true);

            return $nomorSurat;
        });
    }

    /**
     * Alokasi nomor dokumen Formulir Pendaftaran Remedial (FRM) dengan deret urut tersendiri
     * per tahun kalender agar tidak menggeser deret nomor surat dinas fakultas.
     * Contoh: 0001/UTS/FRS/FRM/XII/2026
     */
    public function alokasiNomorFormulirRemedial(?CarbonInterface $tanggalTerbit = null): string
    {
        $dt = $tanggalTerbit ?? Carbon::now('Asia/Makassar');
        $tahunKalender = (int) $dt->year;
        $bulanRomawi = $this->normalisasiService->formatBulanRomawi($dt);

        return DB::transaction(function () use ($tahunKalender, $bulanRomawi): string {
            $urutTertinggi = (int) (Dokumen::query()
                ->where('tahun', $tahunKalender)
                ->where('kode_surat', KodeSurat::FRM->value)
                ->lockForUpdate()
                ->max('nomor_urut') ?? 0);

            $nomorBerikutnya = $urutTertinggi + 1;

            do {
                $nomorSurat = sprintf(
                    '%s/UTS/FRS/%s/%s/%d',
                    $this->formatNomorUrut($nomorBerikutnya),
                    KodeSurat::FRM->value,
                    $bulanRomawi,
                    $tahunKalender
                );

                if (! Dokumen::where('nomor_surat', $nomorSurat)->exists()) {
                    break;
                }

                $nomorBerikutnya++;
            } while (true);

            return $nomorSurat;
        });
    }

    /**
     * Alokasi nomor tiket pengajuan surat umum FRS secara atomik dan no-gap (reset per tahun kalender).
     * Format: FRS-{tahun}-{urut 6 digit}
     * Contoh: FRS-2026-000001
     */
    public function alokasiNomorTiket(?CarbonInterface $tanggal = null): string
    {
        $dt = $tanggal ?? Carbon::now('Asia/Makassar');
        $tahun = (int) $dt->year;

        return DB::transaction(function () use ($tahun) {
            $sekarang = now();
            DB::table('penghitung_nomor_tiket')->insertOrIgnore([
                'tahun' => $tahun,
                'nomor_terakhir' => 0,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

            $counter = PenghitungNomorTiket::where('tahun', $tahun)
                ->lockForUpdate()
                ->firstOrFail();

            $prefix = "FRS-{$tahun}-";
            $tiketTerakhir = Pengajuan::where('nomor_tiket', 'like', $prefix.'%')
                ->orderByRaw('LENGTH(nomor_tiket) DESC')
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
     * Direset per tahun kalender 12 bulan (Jan-Des) menggunakan penanda bulan = 0.
     * Format: PINJAM-{B|R}-{YYYY}-{XXXX}
     * Contoh: PINJAM-B-2026-0001
     */
    public function alokasiNomorTiketPeminjaman(string $jenis = 'inventaris', ?CarbonInterface $tanggal = null): string
    {
        $dt = $tanggal ?? Carbon::now('Asia/Makassar');
        $tahun = (int) $dt->year;
        $bulanTahunan = 0;
        $prefix = str_starts_with(strtolower($jenis), 'r') ? 'R' : 'B';
        $jenisDb = str_starts_with(strtolower($jenis), 'r') ? 'ruangan' : 'inventaris';

        return DB::transaction(function () use ($jenisDb, $tahun, $bulanTahunan, $prefix) {
            $sekarang = now();
            DB::table('penghitung_nomor_peminjaman')->insertOrIgnore([
                'jenis' => $jenisDb,
                'tahun' => $tahun,
                'bulan' => $bulanTahunan,
                'nomor_terakhir' => 0,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ]);

            $counter = PenghitungNomorPeminjaman::where('jenis', $jenisDb)
                ->where('tahun', $tahun)
                ->where('bulan', $bulanTahunan)
                ->lockForUpdate()
                ->firstOrFail();

            $prefixLengkap = sprintf('PINJAM-%s-%04d-', $prefix, $tahun);
            $modelClass = $jenisDb === 'ruangan' ? PeminjamanRuangan::class : PeminjamanInventaris::class;

            $nomorTerakhirTabel = $modelClass::where('nomor_peminjaman', 'like', $prefixLengkap.'%')
                ->orderByRaw('LENGTH(nomor_peminjaman) DESC')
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
     * Parameter tahun adalah tahun kalender. Bila kosong, dipakai tahun kalender berjalan.
     */
    public function pratinjauNomorBerikutnya(
        KodeSurat|string $kodeSurat,
        ?int $tahun = null,
        ?string $formatKhusus = null,
        ?KategoriNomorSurat $kategori = null
    ): string {
        $dt = Carbon::now('Asia/Makassar');
        $kodeStr = $kodeSurat instanceof KodeSurat ? $kodeSurat->value : (string) $kodeSurat;
        $kategoriAktif = $kategori ?? $this->kategoriUntuk($kodeStr);
        $tahunKalender = $tahun ?? (int) $dt->year;
        $bulanRomawi = $this->normalisasiService->formatBulanRomawi($dt);
        $nomorBerikutnya = $this->nomorUrutBerikutnya($tahunKalender, $kategoriAktif);

        if ($formatKhusus) {
            return str_replace(
                ['{nomor}', '{bulan_romawi}', '{tahun}'],
                [$this->formatNomorUrut($nomorBerikutnya), $bulanRomawi, $tahunKalender],
                $formatKhusus
            );
        }

        $kodeSegmen = $kategoriAktif === KategoriNomorSurat::Skl
            ? $this->kodeSegmenContoh(KategoriNomorSurat::Skl)
            : $kodeStr;

        return sprintf('%s/UTS/FRS/%s/%s/%d', $this->formatNomorUrut($nomorBerikutnya), $kodeSegmen, $bulanRomawi, $tahunKalender);
    }

    /**
     * Ringkasan status penghitung nomor surat untuk seluruh kategori pada satu tahun kalender.
     *
     * @return list<array{
     *     kategori: KategoriNomorSurat,
     *     kunci: string,
     *     label: string,
     *     label_singkat: string,
     *     deskripsi: string,
     *     kode_surat: list<string>,
     *     kode_contoh: string,
     *     nomor_terakhir: int,
     *     nomor_terakhir_efektif: int,
     *     nomor_awal: int,
     *     dokumen_tertinggi: int,
     *     jumlah_dokumen: int,
     *     nomor_berikutnya: int,
     *     nomor_berikutnya_format: string,
     *     pratinjau_surat: string,
     *     bulan_romawi: string,
     *     tahun_kalender: int,
     *     diperbarui_pada: ?CarbonInterface
     * }>
     */
    public function ringkasanPenghitungPerTahun(int $tahun, ?CarbonInterface $acuanTanggal = null): array
    {
        $dt = $acuanTanggal ?? Carbon::now('Asia/Makassar');
        $bulanRomawi = $this->normalisasiService->formatBulanRomawi($dt);
        $tahunKalender = $tahun;

        $daftarCounter = PenghitungNomorSurat::query()
            ->where('tahun', $tahun)
            ->get()
            ->keyBy(fn (PenghitungNomorSurat $item): string => $item->kategori_nomor->value);

        $ringkasan = [];

        foreach (KategoriNomorSurat::cases() as $kategori) {
            /** @var PenghitungNomorSurat|null $counter */
            $counter = $daftarCounter->get($kategori->value);

            $statDokumen = $this->queryDokumenKategori($tahun, $kategori)
                ->selectRaw('COUNT(*) as jumlah, COALESCE(MAX(nomor_urut), 0) as tertinggi')
                ->first();

            $jumlahDokumen = (int) ($statDokumen->jumlah ?? 0);
            $dokumenTertinggi = (int) ($statDokumen->tertinggi ?? 0);
            $nomorTerakhirCounter = (int) ($counter?->nomor_terakhir ?? 0);
            $nomorTerakhirEfektif = max($nomorTerakhirCounter, $dokumenTertinggi);
            $nomorBerikutnya = $nomorTerakhirEfektif + 1;
            $kodeContoh = $this->kodeSegmenContoh($kategori);

            $ringkasan[] = [
                'kategori' => $kategori,
                'kunci' => $kategori->value,
                'label' => $kategori->label(),
                'label_singkat' => $kategori->labelSingkat(),
                'deskripsi' => $kategori->deskripsiCakupan(),
                'kode_surat' => array_map(
                    static fn (KodeSurat $kode): string => $kode->value,
                    $kategori->kodeSuratTercakup()
                ),
                'kode_contoh' => $kodeContoh,
                'nomor_terakhir' => $nomorTerakhirCounter,
                'nomor_terakhir_efektif' => $nomorTerakhirEfektif,
                'nomor_awal' => (int) ($counter?->nomor_awal ?? 1),
                'dokumen_tertinggi' => $dokumenTertinggi,
                'jumlah_dokumen' => $jumlahDokumen,
                'nomor_berikutnya' => $nomorBerikutnya,
                'nomor_berikutnya_format' => $this->formatNomorUrut($nomorBerikutnya),
                'pratinjau_surat' => sprintf(
                    '%s/UTS/FRS/%s/%s/%d',
                    $this->formatNomorUrut($nomorBerikutnya),
                    $kodeContoh,
                    $bulanRomawi,
                    $tahunKalender
                ),
                'bulan_romawi' => $bulanRomawi,
                'tahun_kalender' => $tahunKalender,
                'diperbarui_pada' => $counter?->updated_at,
            ];
        }

        return $ringkasan;
    }

    /**
     * Ambil riwayat penyesuaian nomor surat terakhir pada tahun kalender tertentu dari audit log.
     *
     * @return Collection<int, AuditLog>
     */
    public function riwayatPenyesuaianNomor(int $tahun, int $batas = 15): Collection
    {
        $objekIds = array_map(
            static fn (KategoriNomorSurat $kategori): string => "{$kategori->value}:{$tahun}",
            KategoriNomorSurat::cases()
        );

        return AuditLog::query()
            ->with('user')
            ->where('aksi', 'set_nomor_awal_surat')
            ->where('objek_tipe', 'penghitung_nomor_surat')
            ->whereIn('objek_id', $objekIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($batas)
            ->get();
    }

    /**
     * Tetapkan nomor urut terakhir pada tahun kalender dan kategori deret terkait.
     *
     * Nilai baru boleh dinaikkan maupun dikoreksi turun selama tidak lebih kecil dari
     * nomor urut tertinggi dokumen yang sudah pernah diterbitkan sistem pada tahun
     * kalender dan kategori tersebut.
     *
     * @return array{
     *     tahun: int,
     *     tahun_akademik: int,
     *     kategori_nomor: string,
     *     nomor_sebelumnya: int,
     *     nomor_baru: int,
     *     nomor_berikutnya: int,
     *     dokumen_tertinggi_sistem: int,
     *     alasan: ?string
     * }
     */
    public function aturNomorTerakhir(
        KategoriNomorSurat $kategori,
        int $tahunAkademik,
        int $nomorTerakhir,
        User $pelaku,
        ?string $alasan = null,
        ?string $kodePemanggil = null
    ): array {
        $tahun = $tahunAkademik;

        if ($nomorTerakhir < 0) {
            throw ValidationException::withMessages([
                'nomor_terakhir' => 'Nomor urut terakhir tidak boleh bernilai negatif.',
            ]);
        }

        if ($nomorTerakhir > self::BATAS_MAKSIMAL_NOMOR_TERAKHIR) {
            throw ValidationException::withMessages([
                'nomor_terakhir' => 'Nomor urut terakhir tidak boleh melebihi '.number_format(self::BATAS_MAKSIMAL_NOMOR_TERAKHIR, 0, ',', '.').'.',
            ]);
        }

        return DB::transaction(function () use ($kategori, $tahun, $nomorTerakhir, $pelaku, $alasan, $kodePemanggil): array {
            $counter = $this->kunciPenghitung($tahun, $kategori);
            $nomorLama = (int) $counter->nomor_terakhir;
            $dokumenTertinggi = $this->nomorUrutTertinggi($tahun, $kategori);

            if ($nomorTerakhir < $dokumenTertinggi) {
                throw ValidationException::withMessages([
                    'nomor_terakhir' => "Nomor urut terakhir ({$this->formatNomorUrut($nomorTerakhir)}) tidak boleh lebih kecil dari nomor tertinggi dokumen yang sudah diterbitkan sistem ({$this->formatNomorUrut($dokumenTertinggi)}).",
                ]);
            }

            $counter->nomor_terakhir = $nomorTerakhir;

            if ($dokumenTertinggi === 0) {
                $counter->nomor_awal = $nomorTerakhir + 1;
            }

            $counter->save();

            $alasanBersih = $alasan !== null ? trim($alasan) : null;
            $alasanFinal = $alasanBersih !== '' ? $alasanBersih : null;
            $nomorBerikutnya = max($nomorTerakhir, $dokumenTertinggi) + 1;

            $dataAudit = [
                'tahun' => $tahun,
                'tahun_akademik' => $tahun,
                'kategori_nomor' => $kategori->value,
                'kode_pemanggil' => $kodePemanggil ?? $kategori->kodeContoh()->value,
                'nomor_sebelumnya' => $nomorLama,
                'nomor_baru' => $nomorTerakhir,
                'nomor_berikutnya' => $nomorBerikutnya,
                'dokumen_tertinggi_sistem' => $dokumenTertinggi,
            ];

            if ($alasanFinal !== null) {
                $dataAudit['alasan'] = $alasanFinal;
            }

            AuditLog::catat(
                'set_nomor_awal_surat',
                'penghitung_nomor_surat',
                "{$kategori->value}:{$tahun}",
                $dataAudit,
                $pelaku
            );

            return [
                'tahun' => $tahun,
                'tahun_akademik' => $tahun,
                'kategori_nomor' => $kategori->value,
                'nomor_sebelumnya' => $nomorLama,
                'nomor_baru' => $nomorTerakhir,
                'nomor_berikutnya' => $nomorBerikutnya,
                'dokumen_tertinggi_sistem' => $dokumenTertinggi,
                'alasan' => $alasanFinal,
            ];
        });
    }

    /**
     * Tetapkan nomor terakhir penghitung pada tahun kalender dan kategori terkait.
     */
    public function setNomorAwal(
        KodeSurat|string $kodeSurat,
        int $tahun,
        int $nomorAwal,
        User $pelaku,
        ?KategoriNomorSurat $kategori = null,
        ?string $alasan = null
    ): void {
        $kodeStr = $kodeSurat instanceof KodeSurat ? $kodeSurat->value : (string) $kodeSurat;
        $kategoriAktif = $kategori ?? $this->kategoriUntuk($kodeStr);

        try {
            $this->aturNomorTerakhir(
                kategori: $kategoriAktif,
                tahunAkademik: $tahun,
                nomorTerakhir: $nomorAwal,
                pelaku: $pelaku,
                alasan: $alasan,
                kodePemanggil: $kodeStr
            );
        } catch (ValidationException $e) {
            $pesan = $e->errors()['nomor_terakhir'] ?? ['Nomor awal tidak valid.'];

            throw ValidationException::withMessages([
                'nomor_awal' => $pesan,
            ]);
        }
    }

    /**
     * Kunci satu baris penghitung untuk tahun kalender dan kategori nomor secara aman dari race condition.
     */
    private function kunciPenghitung(int $tahun, KategoriNomorSurat $kategori): PenghitungNomorSurat
    {
        $sekarang = now();
        DB::table('penghitung_nomor_surat')->insertOrIgnore([
            'kode_surat' => '',
            'kategori_nomor' => $kategori->value,
            'tahun' => $tahun,
            'nomor_terakhir' => 0,
            'nomor_awal' => 1,
            'created_at' => $sekarang,
            'updated_at' => $sekarang,
        ]);

        return PenghitungNomorSurat::query()
            ->where('kategori_nomor', $kategori->value)
            ->where('tahun', $tahun)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Query dasar dokumen bernomor pada tahun kalender dan kategori tertentu.
     *
     * @return Builder<Dokumen>
     */
    private function queryDokumenKategori(int $tahun, KategoriNomorSurat $kategori): Builder
    {
        return Dokumen::query()
            ->where('tahun', $tahun)
            ->whereNotNull('nomor_surat')
            ->whereNotIn('kode_surat', [KodeSurat::SPY->value, KodeSurat::FRM->value])
            ->where(function (Builder $query) use ($kategori): void {
                $query->where('kategori_nomor', $kategori->value)
                    ->orWhere(function (Builder $fallback) use ($kategori): void {
                        $fallback->whereNull('kategori_nomor');
                        match ($kategori) {
                            KategoriNomorSurat::Peminjaman => $fallback->where('kode_surat', KodeSurat::DISP->value),
                            KategoriNomorSurat::Skl => $fallback->where('kode_surat', KodeSurat::SKL->value),
                            KategoriNomorSurat::Keuangan => $fallback->whereIn('kode_surat', [
                                KodeSurat::PA->value,
                                KodeSurat::SR->value,
                                KodeSurat::CT->value,
                                KodeSurat::REM->value,
                                KodeSurat::YUD->value,
                                KodeSurat::KWT->value,
                            ]),
                            KategoriNomorSurat::Permohonan => $fallback->whereNotIn('kode_surat', [
                                KodeSurat::DISP->value,
                                KodeSurat::SKL->value,
                                KodeSurat::PA->value,
                                KodeSurat::SR->value,
                                KodeSurat::CT->value,
                                KodeSurat::REM->value,
                                KodeSurat::YUD->value,
                                KodeSurat::KWT->value,
                            ]),
                        };
                    });
            });
    }

    /**
     * Nomor urut tertinggi surat dinas yang sudah tercatat pada tahun kalender dan kategori tertentu.
     */
    private function nomorUrutTertinggi(int $tahun, KategoriNomorSurat $kategori): int
    {
        return (int) ($this->queryDokumenKategori($tahun, $kategori)->max('nomor_urut') ?? 0);
    }
}
