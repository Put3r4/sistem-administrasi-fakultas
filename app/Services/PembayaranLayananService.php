<?php

namespace App\Services;

use App\Enums\StatusPersyaratan;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Support\LencanaMenu;
use Illuminate\Database\Eloquent\Builder;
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
                'berkas.persyaratan',
                'statusPersyaratan.persyaratan',
                'statusPersyaratan.verifikator',
            ])
            ->bukanDrafAtauDibatalkan()
            ->where(function (Builder $q): void {
                $q->whereHas('layanan', function (Builder $l): void {
                    $l->whereIn('kode', self::KODE_LAYANAN_FOKUS)
                        ->orWhereIn('slug', self::SLUG_LAYANAN_FOKUS);
                })->orWhere(function (Builder $legacy): void {
                    // Pertahankan riwayat transaksi lama yang pernah mencatat pembayaran/bukti bayar aktif
                    $legacy->where(function (Builder $sub): void {
                        $sub->where('nominal_pembayaran', '>', 0)
                            ->orWhereHas('berkas.persyaratan', fn (Builder $p) => $p->where('kode_slot', 'like', '%bayar%'));
                    });
                });
            });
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
        }

        return $query;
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

        if ($this->temukanStatusSyaratBayar($pengajuan) !== null) {
            return true;
        }

        return (bool) $pengajuan->layanan?->persyaratan?->contains(
            fn (PersyaratanLayanan $p): bool => $p->is_active !== false && str_contains((string) ($p->kode_slot ?? ''), 'bayar')
        );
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

        $adalahRemedial = $pengajuan->layanan?->kode === '17_18' || $pengajuan->layanan?->slug === 'remedial';
        if ($adalahRemedial) {
            $totalSks = (int) ($dataForm['total_sks'] ?? 0);
            if ($totalSks > 0) {
                return PengajuanService::hitungBiayaRemedial($totalSks);
            }
        }

        if ($pengajuan->layanan?->kode === '15_16' || $pengajuan->layanan?->slug === 'yudisium') {
            return app(PengaturanService::class)->biayaYudisium();
        }

        return 0;
    }

    /**
     * Apakah layanan ini mewajibkan input nominal manual saat verifikasi (nominal bawaan 0 / Cuti / Aktif).
     */
    public function wajibInputNominalManual(Pengajuan $pengajuan): bool
    {
        if ($this->nominalPembayaran($pengajuan) === 0) {
            return true;
        }

        $kode = $pengajuan->layanan?->kode;
        $slug = $pengajuan->layanan?->slug;

        return $kode === '10' || $slug === 'cuti-akademik';
    }

    /**
     * Tentukan apakah parameter nominal_bayar wajib ada dan minimal Rp 1 pada permintaan verifikasi.
     */
    public function apakahNominalWajibPadaVerifikasi(Pengajuan $pengajuan, bool $kunciDikirim): bool
    {
        if ($kunciDikirim) {
            return true;
        }

        $kode = $pengajuan->layanan?->kode;
        $slug = $pengajuan->layanan?->slug;

        return ! in_array($kode, ['15_16', '17_18'], true)
            && ! in_array($slug, ['yudisium', 'remedial'], true);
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
        if ($kode === '15_16' || $slug === 'yudisium') {
            return app(PengaturanService::class)->rekeningFakultasTeks();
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
            $peranPelaku = $pelaku->perans->first()?->kode ?? 'admin_fakultas';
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

        LencanaMenu::bersihkanStafAdministrasi();

        return $nominalFinal;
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
    }
}
