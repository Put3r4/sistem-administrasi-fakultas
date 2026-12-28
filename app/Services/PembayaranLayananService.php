<?php

namespace App\Services;

use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPersyaratan;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Support\LencanaMenu;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Pengelolaan verifikasi pembayaran layanan administrasi fakultas
 * (Cuti Akademik 25% SPP, Aktif Kuliah Kembali, Ujian Remedial, dan Yudisium).
 */
class PembayaranLayananService
{
    /**
     * Kode layanan yang masuk dalam pencatatan pembayaran layanan fakultas
     * (Aktif Kuliah Kembali tidak dipungut biaya fakultas).
     *
     * @var list<string>
     */
    public const KODE_LAYANAN_FOKUS = ['10', '15_16', '17_18'];

    /**
     * Slug layanan yang masuk dalam pencatatan pembayaran layanan fakultas.
     *
     * @var list<string>
     */
    public const SLUG_LAYANAN_FOKUS = ['cuti-akademik', 'yudisium', 'remedial'];

    /**
     * Query dasar seluruh pengajuan layanan berbayar (tidak termasuk Draf/Dibatalkan).
     *
     * @return Builder<Pengajuan>
     */
    public function queryDasar(): Builder
    {
        return Pengajuan::query()
            ->with([
                'user.profilMahasiswa.prodi',
                'layanan',
                'periode',
                'dokumenKwitansi',
                'berkas.persyaratan',
                'statusPersyaratan.persyaratan',
                'statusPersyaratan.verifikator',
            ])
            ->bukanDrafAtauDibatalkan()
            ->whereDoesntHave('layanan', function (Builder $l): void {
                $l->where('kode', '13')
                    ->orWhere('slug', 'cek-turnitin');
            })
            ->where(function (Builder $q): void {
                $q->whereHas('layanan', function (Builder $l): void {
                    $l->whereIn('kode', self::KODE_LAYANAN_FOKUS)
                        ->orWhereIn('slug', self::SLUG_LAYANAN_FOKUS);
                })->orWhere(function (Builder $legacy): void {
                    // Pertahankan riwayat transaksi lama (mis. Aktif Kuliah Kembali lama) yang pernah mencatat pembayaran
                    $legacy->where('nominal_pembayaran', '>', 0)
                        ->orWhere(function (Builder $aktifLama): void {
                            $aktifLama->whereHas('layanan', function (Builder $l): void {
                                $l->where('kode', '11')
                                    ->orWhere('slug', 'aktif-kuliah-kembali');
                            })->whereHas('berkas.persyaratan', fn (Builder $p) => $p->where('kode_slot', 'aktif_bukti_bayar_spp'));
                        });
                });
            });
    }

    /**
     * Hitung jumlah pengajuan pembayaran layanan yang masih berstatus Menunggu Validasi
     * (tidak termasuk layanan Cek Turnitin / non-berbayar).
     */
    public function hitungMenungguVerifikasi(): int
    {
        $query = $this->queryDasar();
        $this->terapkanFilter($query, ['status' => 'menunggu']);

        return $query->count();
    }

    /**
     * Terapkan filter pencarian, jenis layanan, dan status pembayaran.
     *
     * @param  Builder<Pengajuan>  $query
     * @param  array{q?: string|null, layanan?: string|null, status?: string|null}  $filter
     * @return Builder<Pengajuan>
     */
    public function terapkanFilter(Builder $query, array $filter): Builder
    {
        $cari = trim((string) ($filter['q'] ?? ''));
        if ($cari !== '') {
            $query->where(function (Builder $q) use ($cari): void {
                $q->where('nomor_tiket', 'like', "%{$cari}%")
                    ->orWhereHas('user', function (Builder $u) use ($cari): void {
                        $u->where('nama', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn (Builder $m) => $m->where('nim', 'like', "%{$cari}%"));
                    });
            });
        }

        $layananFilter = (string) ($filter['layanan'] ?? 'semua');
        if ($layananFilter !== '' && $layananFilter !== 'semua') {
            $this->terapkanFilterLayanan($query, $layananFilter);
        }

        $statusFilter = (string) ($filter['status'] ?? 'semua');
        if ($statusFilter === 'menunggu') {
            $query->whereDoesntHave('statusPersyaratan', function (Builder $sp): void {
                $sp->whereHas('persyaratan', fn (Builder $p) => $p->where('kode_slot', 'like', '%bayar%'))
                    ->whereIn('status', [StatusPersyaratan::Sesuai->value, StatusPersyaratan::Ditolak->value]);
            });
        } elseif ($statusFilter === 'lunas') {
            $query->whereHas('statusPersyaratan', function (Builder $sp): void {
                $sp->whereHas('persyaratan', fn (Builder $p) => $p->where('kode_slot', 'like', '%bayar%'))
                    ->where('status', StatusPersyaratan::Sesuai->value);
            });
        } elseif ($statusFilter === 'ditolak') {
            $query->whereHas('statusPersyaratan', function (Builder $sp): void {
                $sp->whereHas('persyaratan', fn (Builder $p) => $p->where('kode_slot', 'like', '%bayar%'))
                    ->where('status', StatusPersyaratan::Ditolak->value);
            });
        } elseif ($statusFilter === 'piutang') {
            $query->whereDoesntHave('statusPersyaratan', function (Builder $sp): void {
                $sp->whereHas('persyaratan', fn (Builder $p) => $p->where('kode_slot', 'like', '%bayar%'))
                    ->where('status', StatusPersyaratan::Sesuai->value);
            });
        }

        $periodeId = $filter['periode_id'] ?? null;
        if (filled($periodeId) && (string) $periodeId !== 'semua' && ctype_digit((string) $periodeId)) {
            $periode = PeriodeAkademik::find((int) $periodeId);
            if ($periode) {
                $query->where(function (Builder $q) use ($periode): void {
                    $q->where('periode_id', $periode->id)
                        ->orWhere(function (Builder $fallback) use ($periode): void {
                            $fallback->whereNull('periode_id');
                            if ($periode->tanggal_mulai && $periode->tanggal_selesai) {
                                $fallback->whereBetween('created_at', [
                                    $periode->tanggal_mulai->copy()->startOfDay(),
                                    $periode->tanggal_selesai->copy()->endOfDay(),
                                ]);
                            } elseif ($periode->tahun_mulai && $periode->tahun_selesai) {
                                $polaTahun = "{$periode->tahun_mulai}/{$periode->tahun_selesai}";
                                $fallback->where('snapshot_data', 'like', "%{$polaTahun}%");
                            }
                        });
                });
            }
        }

        $tahunAkademik = trim((string) ($filter['tahun_akademik'] ?? ''));
        if ($tahunAkademik !== '' && $tahunAkademik !== 'semua') {
            $bagian = explode('/', $tahunAkademik);
            $tahunMulai = isset($bagian[0]) && ctype_digit($bagian[0]) ? (int) $bagian[0] : null;
            $tahunSelesai = isset($bagian[1]) && ctype_digit($bagian[1]) ? (int) $bagian[1] : null;

            $query->where(function (Builder $q) use ($tahunAkademik, $tahunMulai, $tahunSelesai): void {
                if ($tahunMulai !== null && $tahunSelesai !== null) {
                    $q->whereHas('periode', function (Builder $p) use ($tahunMulai, $tahunSelesai): void {
                        $p->where('tahun_mulai', $tahunMulai)->where('tahun_selesai', $tahunSelesai);
                    })->orWhere('snapshot_data', 'like', "%{$tahunAkademik}%");
                } else {
                    $q->where('snapshot_data', 'like', "%{$tahunAkademik}%");
                }
            });
        }

        $tanggalMulai = $this->parseTanggalFilter($filter['tanggal_mulai'] ?? null);
        $tanggalSelesai = $this->parseTanggalFilter($filter['tanggal_selesai'] ?? null);
        if ($tanggalMulai !== null && $tanggalSelesai !== null && $tanggalMulai > $tanggalSelesai) {
            [$tanggalMulai, $tanggalSelesai] = [$tanggalSelesai, $tanggalMulai];
        }
        if ($tanggalMulai !== null) {
            $query->where('created_at', '>=', Carbon::parse($tanggalMulai, 'Asia/Makassar')->startOfDay()->utc());
        }
        if ($tanggalSelesai !== null) {
            $query->where('created_at', '<=', Carbon::parse($tanggalSelesai, 'Asia/Makassar')->endOfDay()->utc());
        }

        return $query;
    }

    /**
     * Validasi format tanggal filter YYYY-MM-DD.
     */
    protected function parseTanggalFilter(mixed $nilai): ?string
    {
        $teks = trim((string) ($nilai ?? ''));
        if ($teks === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $teks) !== 1) {
            return null;
        }

        try {
            return Carbon::createFromFormat('Y-m-d', $teks)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Saring query berdasarkan kategori layanan pembayaran.
     *
     * @param  Builder<Pengajuan>  $query
     */
    protected function terapkanFilterLayanan(Builder $query, string $layananFilter): void
    {
        $peta = [
            'cuti' => ['kode' => '10', 'slug' => 'cuti-akademik'],
            'aktif_kembali' => ['kode' => '11', 'slug' => 'aktif-kuliah-kembali'],
            'remedial' => ['kode' => '17_18', 'slug' => 'remedial'],
            'yudisium' => ['kode' => '15_16', 'slug' => 'yudisium'],
        ];

        if (! isset($peta[$layananFilter])) {
            return;
        }

        $target = $peta[$layananFilter];
        $query->whereHas('layanan', function (Builder $l) use ($target): void {
            $l->where('kode', $target['kode'])
                ->orWhere('slug', $target['slug']);
        });
    }

    /**
     * Dapatkan status persyaratan slot pembayaran (memanfaatkan relasi yang sudah di-load).
     */
    public function temukanStatusSyaratBayar(Pengajuan $pengajuan): ?StatusPersyaratanPengajuan
    {
        if ($pengajuan->relationLoaded('statusPersyaratan')) {
            return $pengajuan->statusPersyaratan
                ->first(fn (StatusPersyaratanPengajuan $sp): bool => str_contains($sp->persyaratan?->kode_slot ?? '', 'bayar'));
        }

        return $pengajuan->statusPersyaratan()
            ->whereHas('persyaratan', fn (Builder $p) => $p->where('kode_slot', 'like', '%bayar%'))
            ->first();
    }

    /**
     * Dapatkan berkas bukti transfer terbaru yang masih aktif pada slot pembayaran.
     */
    public function berkasBayar(Pengajuan $pengajuan): ?Berkas
    {
        $kandidat = $pengajuan->relationLoaded('berkas')
            ? $pengajuan->berkas->filter(fn (Berkas $b): bool => str_contains($b->persyaratan?->kode_slot ?? '', 'bayar'))
            : $pengajuan->berkas()
                ->whereHas('persyaratan', fn (Builder $p) => $p->where('kode_slot', 'like', '%bayar%'))
                ->get();

        if ($kandidat->isEmpty()) {
            return null;
        }

        return $kandidat
            ->sortByDesc('id')
            ->sortByDesc('versi')
            ->sortByDesc(fn (Berkas $b): int => $b->aktif ? 1 : 0)
            ->first();
    }

    /**
     * Tentukan status pembayaran: 'lunas', 'ditolak', atau 'menunggu'.
     */
    public function statusBayar(Pengajuan $pengajuan): string
    {
        $status = $this->temukanStatusSyaratBayar($pengajuan);
        if (! $status) {
            return 'menunggu';
        }

        return match ($status->status) {
            StatusPersyaratan::Sesuai => 'lunas',
            StatusPersyaratan::Ditolak => 'ditolak',
            default => 'menunggu',
        };
    }

    /**
     * Label sumber dana terstandar untuk tampilan UI, audit, dan rekap Excel.
     */
    public function labelSumberDana(Pengajuan $pengajuan): string
    {
        $kode = $pengajuan->layanan?->kode;
        $slug = $pengajuan->layanan?->slug;

        if ($kode === '10' || $slug === 'cuti-akademik') {
            return 'Cuti Akademik (25% SPP)';
        }

        if ($kode === '11' || $slug === 'aktif-kuliah-kembali') {
            return 'Aktif Kuliah Kembali (SPP Daftar Ulang)';
        }

        if ($kode === '17_18' || $slug === 'remedial') {
            return 'Ujian Remedial';
        }

        if ($kode === '15_16' || $slug === 'yudisium') {
            return 'Yudisium';
        }

        return $pengajuan->layanan?->nama ?: 'Layanan Administrasi';
    }

    /**
     * Periksa apakah pengajuan termasuk layanan berbayar atau memiliki persyaratan bukti bayar.
     */
    public function apakahLayananBerbayar(Pengajuan $pengajuan): bool
    {
        $pengajuan->loadMissing(['layanan.persyaratan', 'statusPersyaratan.persyaratan']);

        $kode = $pengajuan->layanan?->kode;
        $slug = $pengajuan->layanan?->slug;

        // Layanan 13 (Cek Turnitin) hanya memeriksa berkas bukti bayar TA (sudah dicatat pada modul Tagihan Skripsi)
        if ($kode === '13' || $slug === 'cek-turnitin') {
            return false;
        }

        if (
            ($kode !== null && in_array($kode, self::KODE_LAYANAN_FOKUS, true))
            || ($slug !== null && in_array($slug, self::SLUG_LAYANAN_FOKUS, true))
        ) {
            return true;
        }

        // Layanan 11 (Aktif Kuliah Kembali) tidak dipungut biaya fakultas;
        // hanya riwayat lama yang sudah memiliki bukti bayar / nominal tercatat yang tetap bisa diakses.
        if ($kode === '11' || $slug === 'aktif-kuliah-kembali') {
            return ($pengajuan->nominal_pembayaran !== null && $pengajuan->nominal_pembayaran > 0)
                || $this->berkasBayar($pengajuan) !== null;
        }

        return $pengajuan->nominal_pembayaran !== null && $pengajuan->nominal_pembayaran > 0;
    }

    /**
     * Hitung/ambil nominal pembayaran layanan (kolom DB -> snapshot -> kalkulasi bawaan).
     */
    public function nominalPembayaran(Pengajuan $pengajuan): int
    {
        if ($pengajuan->nominal_pembayaran !== null && $pengajuan->nominal_pembayaran > 0) {
            return (int) $pengajuan->nominal_pembayaran;
        }

        $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];

        $nominalSnapshotBayar = (int) ($snapshot['pembayaran']['nominal_bayar'] ?? 0);
        if ($nominalSnapshotBayar > 0) {
            return $nominalSnapshotBayar;
        }

        $dataForm = is_array($snapshot['data_form'] ?? null) ? $snapshot['data_form'] : [];
        $nominalForm = (int) ($dataForm['nominal_bayar'] ?? 0);
        if ($nominalForm > 0) {
            return $nominalForm;
        }

        $kode = $pengajuan->layanan?->kode;
        $slug = $pengajuan->layanan?->slug;

        $adalahRemedial = $kode === '17_18' || $slug === 'remedial';
        if ($adalahRemedial) {
            $totalSks = (int) ($dataForm['total_sks'] ?? 0);
            if ($totalSks > 0) {
                return PengajuanService::hitungBiayaRemedial($totalSks);
            }
        }

        if ($kode === '15_16' || $slug === 'yudisium') {
            return app(PengaturanService::class)->biayaYudisium();
        }

        if ($kode === '10' || $slug === 'cuti-akademik') {
            $durasi = $this->durasiSemesterCuti($pengajuan);
            $tarif = $this->tarifPerSemesterCuti($pengajuan);

            return $tarif * $durasi;
        }

        return 0;
    }

    /**
     * Ambil durasi cuti akademik dalam satuan semester (minimal 1).
     */
    public function durasiSemesterCuti(Pengajuan $pengajuan): int
    {
        $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
        $durasiSnap = (int) ($snapshot['pembayaran']['durasi_semester'] ?? 0);
        if ($durasiSnap > 0) {
            return $durasiSnap;
        }

        $durasiForm = $snapshot['data_form']['durasi_semester'] ?? '1 Semester';

        return app(PengajuanService::class)->parseDurasiSemesterCuti($durasiForm);
    }

    /**
     * Ambil tarif cuti akademik per semester yang berlaku untuk pengajuan ini
     * (memprioritaskan tarif terbeku pada snapshot, lalu tarif Prodi pemohon, lalu bawaan fakultas).
     */
    public function tarifPerSemesterCuti(Pengajuan $pengajuan): int
    {
        $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
        $tarifSnap = (int) ($snapshot['pembayaran']['tarif_per_semester'] ?? 0);
        if ($tarifSnap > 0) {
            return $tarifSnap;
        }

        $prodiId = $snapshot['pembayaran']['prodi_id']
            ?? $snapshot['pemohon']['prodi_id']
            ?? $pengajuan->user?->profilMahasiswa?->prodi_id;

        return app(PengaturanService::class)->biayaCutiUntukProdi(
            $prodiId !== null && (int) $prodiId > 0 ? (int) $prodiId : null
        );
    }

    /**
     * Apakah layanan ini mewajibkan input nominal manual saat verifikasi
     * (hanya untuk data historis lama yang belum memiliki nominal baku > 0).
     */
    public function wajibInputNominalManual(Pengajuan $pengajuan): bool
    {
        return $this->nominalPembayaran($pengajuan) <= 0;
    }

    /**
     * Tentukan apakah parameter nominal_bayar wajib dikirim pada permintaan verifikasi.
     * Hanya wajib untuk transaksi historis tanpa tarif baku (nominal bawaan = 0).
     */
    public function apakahNominalWajibPadaVerifikasi(Pengajuan $pengajuan, bool $kunciDikirim): bool
    {
        if ($this->nominalPembayaran($pengajuan) > 0) {
            return false;
        }

        return true;
    }

    /**
     * Tentukan kode klasifikasi surat kwitansi (kategori Keuangan) berdasarkan jenis layanan.
     */
    public function kodeSuratKwitansi(Pengajuan $pengajuan): KodeSurat
    {
        $kode = $pengajuan->layanan?->kode;
        $slug = $pengajuan->layanan?->slug;

        if ($kode === '10' || $slug === 'cuti-akademik') {
            return KodeSurat::CT;
        }

        if ($kode === '17_18' || $slug === 'remedial') {
            return KodeSurat::REM;
        }

        if ($kode === '15_16' || $slug === 'yudisium') {
            return KodeSurat::YUD;
        }

        return KodeSurat::KWT;
    }

    /**
     * Ambil tarif remedial per SKS yang terbekukan pada snapshot pengajuan (agar perubahan tarif tidak mengubah riwayat lama).
     */
    public function tarifPerSksRemedial(Pengajuan $pengajuan): int
    {
        $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
        $tarifSnap = (int) ($snapshot['pembayaran']['tarif_per_sks'] ?? $snapshot['data_form']['biaya_per_sks'] ?? 0);
        if ($tarifSnap > 0) {
            return $tarifSnap;
        }

        $totalSks = $this->totalSksRemedial($pengajuan);
        $nominal = $this->nominalPembayaran($pengajuan);
        if ($totalSks > 0 && $nominal > 0) {
            return (int) round($nominal / $totalSks);
        }

        return app(PengaturanService::class)->biayaRemedialPerSks();
    }

    /**
     * Hitung ringkasan piutang / dana belum dibayar (Menunggu Validasi + Ditolak/Perlu Revisi) untuk pembayaran layanan.
     *
     * @param  Collection<int, Pengajuan>|null  $semuaPengajuan
     * @return array{nominal: int, jumlah: int, menunggu_count: int, ditolak_count: int, tanpa_nominal_count: int}
     */
    public function hitungPiutangLayanan(?Collection $semuaPengajuan = null): array
    {
        $koleksi = $semuaPengajuan ?? $this->queryDasar()->get();

        $nominalPiutang = 0;
        $jumlahPiutang = 0;
        $menungguCount = 0;
        $ditolakCount = 0;
        $tanpaNominalCount = 0;

        foreach ($koleksi as $pengajuan) {
            $status = $this->statusBayar($pengajuan);
            if ($status === 'lunas') {
                continue;
            }

            $jumlahPiutang++;
            if ($status === 'ditolak') {
                $ditolakCount++;
            } else {
                $menungguCount++;
            }

            $nominal = $this->nominalPembayaran($pengajuan);
            if ($nominal > 0) {
                $nominalPiutang += $nominal;
            } else {
                $tanpaNominalCount++;
            }
        }

        return [
            'nominal' => $nominalPiutang,
            'jumlah' => $jumlahPiutang,
            'menunggu_count' => $menungguCount,
            'ditolak_count' => $ditolakCount,
            'tanpa_nominal_count' => $tanpaNominalCount,
        ];
    }

    /**
     * Ambil total SKS untuk layanan remedial jika tersedia.
     */
    public function totalSksRemedial(Pengajuan $pengajuan): int
    {
        return (int) ($pengajuan->snapshot_data['data_form']['total_sks'] ?? 0);
    }

    /**
     * Rekening tujuan yang relevan untuk ditampilkan (tidak memaksakan rekening Remedial ke Cuti).
     */
    public function rekeningTujuanTampil(Pengajuan $pengajuan): ?string
    {
        $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
        $rekeningSnapshot = $snapshot['pembayaran']['rekening_tujuan']
            ?? $snapshot['data_form']['rekening_tujuan']
            ?? null;

        if (is_string($rekeningSnapshot) && trim($rekeningSnapshot) !== '') {
            return trim($rekeningSnapshot);
        }

        $kode = $pengajuan->layanan?->kode;
        $slug = $pengajuan->layanan?->slug;
        if ($kode === '10' || $slug === 'cuti-akademik') {
            return app(PengaturanService::class)->rekeningCutiTeks();
        }
        if ($kode === '15_16' || $slug === 'yudisium') {
            return app(PengaturanService::class)->rekeningYudisiumTeks();
        }
        if ($kode === '17_18' || $slug === 'remedial') {
            return app(PengaturanService::class)->rekeningRemedialTeks();
        }

        return null;
    }

    /**
     * Ambil catatan verifikasi pembayaran yang tersimpan pada snapshot.
     */
    public function catatanPembayaran(Pengajuan $pengajuan): ?string
    {
        $catatan = $pengajuan->snapshot_data['pembayaran']['catatan'] ?? null;
        if (! is_string($catatan)) {
            return null;
        }

        $bersih = trim($catatan);

        return $bersih !== '' ? $bersih : null;
    }

    /**
     * Bersihkan format input nominal Rupiah yang ditulis dengan pemisah ribuan (titik/spasi/Rp).
     * Mengembalikan string asli bila mengandung tanda minus atau karakter tak terduga agar ditolak validator.
     */
    public function normalisasiInputNominal(mixed $nilai): mixed
    {
        if ($nilai === null || $nilai === '' || is_int($nilai)) {
            return $nilai;
        }

        if (! is_string($nilai)) {
            return $nilai;
        }

        $trimmed = trim($nilai);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^(?:Rp\s*)?\d{1,3}(?:[.\s]\d{3})+$/i', $trimmed) === 1
            || preg_match('/^(?:Rp\s*)?\d+$/i', $trimmed) === 1) {
            return (int) preg_replace('/\D/', '', $trimmed);
        }

        return $trimmed;
    }

    /**
     * Verifikasi pembayaran lunas sekaligus mencatat nominal uang masuk, linimasa, dan audit log.
     */
    public function verifikasiLunas(
        Pengajuan $pengajuan,
        User $pelaku,
        ?int $nominalInput = null,
        ?string $catatan = null
    ): int {
        $pengajuan->loadMissing(['layanan.persyaratan', 'statusPersyaratan.persyaratan']);

        $nominalFinal = $nominalInput !== null && $nominalInput > 0
            ? $nominalInput
            : $this->nominalPembayaran($pengajuan);

        $sumberDana = $this->labelSumberDana($pengajuan);
        $catatanBersih = filled($catatan) ? trim((string) $catatan) : null;

        DB::transaction(function () use ($pengajuan, $pelaku, $nominalFinal, $sumberDana, $catatanBersih): void {
            $statusBayar = $this->temukanStatusSyaratBayar($pengajuan);
            if ($statusBayar) {
                $statusBayar->update([
                    'status' => StatusPersyaratan::Sesuai,
                    'catatan_revisi' => null,
                    'diverifikasi_oleh' => $pelaku->id,
                    'diverifikasi_pada' => now(),
                ]);
            } else {
                $persyaratanBayar = $pengajuan->layanan?->persyaratan
                    ?->first(fn (PersyaratanLayanan $p): bool => str_contains($p->kode_slot ?? '', 'bayar'));

                if ($persyaratanBayar) {
                    StatusPersyaratanPengajuan::updateOrCreate(
                        [
                            'pengajuan_id' => $pengajuan->id,
                            'persyaratan_id' => $persyaratanBayar->id,
                        ],
                        [
                            'status' => StatusPersyaratan::Sesuai,
                            'catatan_revisi' => null,
                            'diverifikasi_oleh' => $pelaku->id,
                            'diverifikasi_pada' => now(),
                        ]
                    );
                }
            }

            $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
            $snapshotBayarLama = is_array($snapshot['pembayaran'] ?? null) ? $snapshot['pembayaran'] : [];
            $snapshot['pembayaran'] = array_merge($snapshotBayarLama, [
                'nominal_bayar' => $nominalFinal,
                'sumber_dana' => $sumberDana,
                'catatan' => $catatanBersih ?? ($snapshotBayarLama['catatan'] ?? null),
                'diverifikasi_oleh' => $pelaku->id,
                'diverifikasi_oleh_nama' => $pelaku->nama,
                'diverifikasi_pada' => now()->toIso8601String(),
            ]);

            $pengajuan->forceFill([
                'nominal_pembayaran' => $nominalFinal > 0 ? $nominalFinal : $pengajuan->nominal_pembayaran,
                'snapshot_data' => $snapshot,
            ])->save();

            $nominalFormatted = number_format($nominalFinal, 0, ',', '.');
            $peranPelaku = $this->kodePeranPelaku($pelaku);
            $tambahanCatatan = $catatanBersih ? " Catatan: {$catatanBersih}." : '';

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'pelaku_id' => $pelaku->id,
                'peran_pelaku' => $peranPelaku,
                'aksi' => 'Verifikasi Pembayaran',
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'catatan' => "Pembayaran {$sumberDana} sebesar Rp {$nominalFormatted} telah diverifikasi lunas oleh {$pelaku->nama}.{$tambahanCatatan}",
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'verifikasi_pembayaran_lunas',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'sumber_dana' => $sumberDana,
                    'nominal' => $nominalFinal,
                    'catatan' => $catatanBersih,
                    'keterangan' => "Memvalidasi lunas bukti pembayaran {$sumberDana} ({$pengajuan->nomor_tiket}) sebesar Rp {$nominalFormatted}",
                ],
                $pelaku
            );
        });

        if ($nominalFinal > 0) {
            app(PenerbitanService::class)->terbitkanKwitansiLayanan($pengajuan->fresh(), $pelaku);
        }

        LencanaMenu::bersihkanStafAdministrasi();

        return $nominalFinal;
    }

    /**
     * Otomatis catat pelunasan pembayaran & terbitkan kwitansi layanan ketika dokumen pengajuan
     * disetujui dari Antrean Verifikasi. Bersifat idempoten bila pembayaran telah diverifikasi sebelumnya.
     */
    public function sinkronkanVerifikasiOtomatisDariPengajuan(
        Pengajuan $pengajuan,
        User $pelaku,
        ?string $catatan = null
    ): ?int {
        $pengajuan->loadMissing([
            'layanan.persyaratan',
            'statusPersyaratan.persyaratan',
            'dokumenKwitansi',
            'user.profilMahasiswa',
        ]);

        if (! $this->apakahLayananBerbayar($pengajuan)) {
            return null;
        }

        $nominalBaku = $this->nominalPembayaran($pengajuan);
        if ($nominalBaku <= 0) {
            return null;
        }

        $snapshotBayar = is_array($pengajuan->snapshot_data['pembayaran'] ?? null)
            ? $pengajuan->snapshot_data['pembayaran']
            : [];
        $sudahTercatatVerifikasi = ! empty($snapshotBayar['diverifikasi_pada'])
            && ($pengajuan->nominal_pembayaran ?? 0) > 0;
        $sudahAdaKwitansiSah = $pengajuan->dokumenKwitansi !== null && $pengajuan->dokumenKwitansi->isSah();

        if ($sudahTercatatVerifikasi && $sudahAdaKwitansiSah) {
            return (int) $pengajuan->nominal_pembayaran;
        }

        return $this->verifikasiLunas(
            pengajuan: $pengajuan,
            pelaku: $pelaku,
            nominalInput: $nominalBaku,
            catatan: $catatan ?? 'Terverifikasi otomatis saat persetujuan dokumen pengajuan.',
        );
    }

    /**
     * Tentukan kode peran pelaku untuk pencatatan linimasa pembayaran.
     */
    protected function kodePeranPelaku(User $pelaku): string
    {
        if ($pelaku->punyaPeran(PeranKode::SuperAdmin)) {
            return PeranKode::SuperAdmin->value;
        }

        if ($pelaku->punyaPeran(PeranKode::AdminFakultas)) {
            return PeranKode::AdminFakultas->value;
        }

        if ($pelaku->punyaPeran(PeranKode::Dekan)) {
            return PeranKode::Dekan->value;
        }

        if ($pelaku->punyaPeran(PeranKode::WakilDekan)) {
            return PeranKode::WakilDekan->value;
        }

        return $pelaku->perans->first()?->kode ?? 'admin_fakultas';
    }

    /**
     * Perbarui atau lengkapi nominal pembayaran pada pengajuan yang sudah berstatus Lunas Sah.
     */
    public function perbaruiNominal(
        Pengajuan $pengajuan,
        User $pelaku,
        int $nominalBaru,
        ?string $alasanKoreksi = null,
        ?string $catatan = null
    ): void {
        $pengajuan->loadMissing(['layanan', 'statusPersyaratan.persyaratan']);

        $nominalLama = $this->nominalPembayaran($pengajuan);
        $sumberDana = $this->labelSumberDana($pengajuan);
        $alasanBersih = filled($alasanKoreksi) ? trim((string) $alasanKoreksi) : null;
        $catatanBersih = filled($catatan) ? trim((string) $catatan) : null;

        DB::transaction(function () use ($pengajuan, $pelaku, $nominalLama, $nominalBaru, $sumberDana, $alasanBersih, $catatanBersih): void {
            $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
            $snapshotBayarLama = is_array($snapshot['pembayaran'] ?? null) ? $snapshot['pembayaran'] : [];
            $riwayat = is_array($snapshotBayarLama['riwayat_koreksi'] ?? null) ? $snapshotBayarLama['riwayat_koreksi'] : [];

            $riwayat[] = [
                'nominal_lama' => $nominalLama,
                'nominal_baru' => $nominalBaru,
                'alasan' => $alasanBersih,
                'oleh_id' => $pelaku->id,
                'oleh_nama' => $pelaku->nama,
                'pada' => now()->toIso8601String(),
            ];

            $snapshot['pembayaran'] = array_merge($snapshotBayarLama, [
                'nominal_bayar' => $nominalBaru,
                'sumber_dana' => $sumberDana,
                'catatan' => $catatanBersih ?? ($snapshotBayarLama['catatan'] ?? null),
                'diperbarui_oleh' => $pelaku->id,
                'diperbarui_pada' => now()->toIso8601String(),
                'riwayat_koreksi' => $riwayat,
            ]);

            $pengajuan->forceFill([
                'nominal_pembayaran' => $nominalBaru,
                'snapshot_data' => $snapshot,
            ])->save();

            $lamaFormatted = number_format($nominalLama, 0, ',', '.');
            $baruFormatted = number_format($nominalBaru, 0, ',', '.');
            $peranPelaku = $pelaku->perans->first()?->kode ?? 'admin_fakultas';
            $pesanAlasan = $alasanBersih ? " Alasan: {$alasanBersih}." : '';

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'pelaku_id' => $pelaku->id,
                'peran_pelaku' => $peranPelaku,
                'aksi' => 'Perbarui Nominal Pembayaran',
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'catatan' => $nominalLama > 0
                    ? "Nominal pembayaran {$sumberDana} diperbarui dari Rp {$lamaFormatted} menjadi Rp {$baruFormatted} oleh {$pelaku->nama}.{$pesanAlasan}"
                    : "Nominal pembayaran {$sumberDana} sebesar Rp {$baruFormatted} diinput oleh {$pelaku->nama}.{$pesanAlasan}",
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'perbarui_nominal_pembayaran',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'sumber_dana' => $sumberDana,
                    'nominal_lama' => $nominalLama,
                    'nominal_baru' => $nominalBaru,
                    'alasan' => $alasanBersih,
                    'catatan' => $catatanBersih,
                ],
                $pelaku
            );
        });

        if ($nominalBaru > 0) {
            $pengajuanSegar = $pengajuan->fresh(['dokumenKwitansi']);
            if ($pengajuanSegar) {
                $kwitansiLama = $pengajuanSegar->dokumenKwitansi;
                $penerbitan = app(PenerbitanService::class);
                if (! $kwitansiLama || ! $kwitansiLama->isSah()) {
                    $penerbitan->terbitkanKwitansiLayanan($pengajuanSegar, $pelaku);
                } elseif ($nominalBaru !== $nominalLama) {
                    $kwitansiLama->update([
                        'status' => StatusDokumen::Dibatalkan,
                        'dibatalkan_oleh' => $pelaku->id,
                        'dibatalkan_pada' => now(),
                        'alasan_pembatalan' => 'Diganti otomatis karena koreksi nominal pembayaran dari Rp '
                            .number_format($nominalLama, 0, ',', '.').' menjadi Rp '
                            .number_format($nominalBaru, 0, ',', '.').'.',
                    ]);
                    $penerbitan->terbitkanKwitansiLayanan($pengajuanSegar, $pelaku, $kwitansiLama);
                }
            }
        }
    }
}
