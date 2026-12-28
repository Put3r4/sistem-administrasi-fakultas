<?php

namespace App\Services;

use App\Enums\JenisBerkas;
use App\Enums\KategoriTagihan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusTagihan;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\CutiMahasiswa;
use App\Models\ItemTagihan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\RiwayatTagihanMahasiswa;
use App\Models\Tagihan;
use App\Models\TagihanMahasiswa;
use App\Models\TagihanProdi;
use App\Models\User;
use App\Notifications\TagihanDiterbitkan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CutiMahasiswaService
{
    public function __construct(
        protected PengajuanService $pengajuanService,
    ) {}

    /**
     * Catat cuti dari pengajuan layanan 10 yang disetujui/diterbitkan.
     */
    public function sinkronkanDariPengajuanCuti(Pengajuan $pengajuan, User $pelaku): ?CutiMahasiswa
    {
        $pengajuan->loadMissing('layanan');
        if (! in_array($pengajuan->layanan?->kode, ['10'], true) && $pengajuan->layanan?->slug !== 'cuti-akademik') {
            return null;
        }

        $dataForm = is_array($pengajuan->snapshot_data['data_form'] ?? null)
            ? $pengajuan->snapshot_data['data_form']
            : [];

        return DB::transaction(function () use ($pengajuan, $pelaku, $dataForm): CutiMahasiswa {
            $existing = CutiMahasiswa::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->where('jenis', '!=', CutiMahasiswa::JENIS_AKTIF_KEMBALI)
                ->lockForUpdate()
                ->first();

            $durasi = $this->pengajuanService->parseDurasiSemesterCuti($dataForm['durasi_semester'] ?? '1 Semester');
            $semesterMulai = $this->normalisasiSemester(isset($dataForm['semester_mulai']) ? (string) $dataForm['semester_mulai'] : null)
                ?? ($dataForm['semester_mulai'] ?? null);
            $tahunMulai = isset($dataForm['tahun_akademik_mulai']) && trim((string) $dataForm['tahun_akademik_mulai']) !== ''
                ? ($this->pengajuanService->normalisasiTahunAkademikCuti($dataForm['tahun_akademik_mulai']) ?? $dataForm['tahun_akademik_mulai'])
                : null;
            $perkiraanAktif = $this->hitungPerkiraanAktifKembali($semesterMulai, $tahunMulai, $durasi);

            $payload = [
                'user_id' => $pengajuan->user_id,
                'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
                'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
                'pengajuan_id' => $pengajuan->id,
                'semester_mulai' => $semesterMulai,
                'tahun_akademik_mulai' => $tahunMulai,
                'durasi_semester' => $durasi,
                'tahun_akademik_aktif' => $existing?->tahun_akademik_aktif ?? ($perkiraanAktif['tahun_akademik'] ?? null),
                'alasan' => $dataForm['alasan_cuti'] ?? null,
                'dicatat_oleh' => $pelaku->id,
                'dimulai_pada' => $pengajuan->disetujui_pada ?? now(),
            ];

            if ($existing) {
                $existing->fill($payload)->save();
                $catatan = $existing;
            } else {
                $catatan = CutiMahasiswa::create($payload);
            }

            AuditLog::catat(
                'sinkron_cuti_mahasiswa',
                'cuti_mahasiswa',
                (string) $catatan->id,
                ['pengajuan_id' => $pengajuan->id, 'jenis' => $catatan->jenis],
                $pelaku
            );

            return $catatan;
        });
    }

    /**
     * Tutup cuti berlangsung dan catat aktif kembali dari layanan 11.
     */
    public function sinkronkanDariPengajuanAktifKembali(Pengajuan $pengajuan, User $pelaku): ?CutiMahasiswa
    {
        $pengajuan->loadMissing('layanan');
        if (! in_array($pengajuan->layanan?->kode, ['11'], true) && $pengajuan->layanan?->slug !== 'aktif-kuliah-kembali') {
            return null;
        }

        $dataForm = is_array($pengajuan->snapshot_data['data_form'] ?? null)
            ? $pengajuan->snapshot_data['data_form']
            : [];

        return DB::transaction(function () use ($pengajuan, $pelaku, $dataForm): CutiMahasiswa {
            $daftarCutiBerlangsung = CutiMahasiswa::query()
                ->where('user_id', $pengajuan->user_id)
                ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->get();

            $cutiBerlangsung = $daftarCutiBerlangsung->first();

            foreach ($daftarCutiBerlangsung as $cutiAktifItem) {
                $cutiAktifItem->fill([
                    'status' => CutiMahasiswa::STATUS_SELESAI,
                    'pengajuan_aktif_kembali_id' => $pengajuan->id,
                    'tahun_akademik_aktif' => $dataForm['tahun_akademik_aktif'] ?? null,
                    'selesai_pada' => $pengajuan->disetujui_pada ?? now(),
                ])->save();
            }

            $catatanAktif = CutiMahasiswa::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->where('jenis', CutiMahasiswa::JENIS_AKTIF_KEMBALI)
                ->lockForUpdate()
                ->first();

            $payloadAktif = [
                'user_id' => $pengajuan->user_id,
                'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
                'status' => CutiMahasiswa::STATUS_SELESAI,
                'pengajuan_id' => $pengajuan->id,
                'pengajuan_aktif_kembali_id' => $pengajuan->id,
                'tahun_akademik_aktif' => $dataForm['tahun_akademik_aktif'] ?? null,
                'alasan' => $dataForm['alasan_pengaktifan'] ?? ($dataForm['alasan_aktif'] ?? ($dataForm['catatan'] ?? null)),
                'catatan' => $cutiBerlangsung ? 'Menutup catatan cuti #'.$cutiBerlangsung->id : null,
                'dicatat_oleh' => $pelaku->id,
                'dimulai_pada' => $pengajuan->disetujui_pada ?? now(),
                'selesai_pada' => $pengajuan->disetujui_pada ?? now(),
            ];

            if ($catatanAktif) {
                $catatanAktif->fill($payloadAktif)->save();
            } else {
                $catatanAktif = CutiMahasiswa::create($payloadAktif);
            }

            AuditLog::catat(
                'sinkron_aktif_kembali_mahasiswa',
                'cuti_mahasiswa',
                (string) $catatanAktif->id,
                ['pengajuan_id' => $pengajuan->id, 'cuti_ditutup_id' => $cutiBerlangsung?->id],
                $pelaku
            );

            return $catatanAktif;
        });
    }

    /**
     * Hitung perkiraan semester dan tahun akademik aktif kembali berdasarkan
     * semester mulai, tahun akademik mulai (YYYY atau YYYY/YYYY), dan durasi cuti (1-2 semester).
     *
     * @return array{semester: string, tahun_akademik: string, tahun_awal: int}|null
     */
    public function hitungPerkiraanAktifKembali(?string $semesterMulai, ?string $tahunAkademikMulai, int $durasiSemester = 1): ?array
    {
        $semesterBersih = $this->normalisasiSemester($semesterMulai);
        $tahunNormal = $this->pengajuanService->normalisasiTahunAkademikCuti($tahunAkademikMulai);

        if ($semesterBersih === null || $tahunNormal === null) {
            return null;
        }

        $durasi = max(1, min(2, $durasiSemester));
        $tahunAwal = (int) substr($tahunNormal, 0, 4);
        $offset = $semesterBersih === 'Genap' ? 1 : 0;
        $indeksAktif = ($tahunAwal * 2) + $offset + $durasi;
        $tahunAktifAwal = intdiv($indeksAktif, 2);

        return [
            'semester' => ($indeksAktif % 2) === 0 ? 'Ganjil' : 'Genap',
            'tahun_akademik' => $tahunAktifAwal.'/'.($tahunAktifAwal + 1),
            'tahun_awal' => $tahunAktifAwal,
        ];
    }

    /**
     * Normalisasi label semester (Ganjil / Genap).
     */
    public function normalisasiSemester(?string $semester): ?string
    {
        $bersih = strtolower(trim((string) $semester));

        return match ($bersih) {
            'ganjil' => 'Ganjil',
            'genap' => 'Genap',
            default => null,
        };
    }

    /**
     * Entri manual petugas berwenang (termasuk dicutikan kampus).
     *
     * @param  array<string, mixed>  $data
     */
    public function catatManual(array $data, User $pelaku): CutiMahasiswa
    {
        $jenis = (string) ($data['jenis'] ?? '');
        if (! in_array($jenis, [
            CutiMahasiswa::JENIS_CUTI_MANDIRI,
            CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
            CutiMahasiswa::JENIS_AKTIF_KEMBALI,
        ], true)) {
            throw ValidationException::withMessages([
                'jenis' => 'Jenis pencatatan cuti tidak valid.',
            ]);
        }

        $semesterMulai = $this->normalisasiSemester(isset($data['semester_mulai']) ? (string) $data['semester_mulai'] : null);
        $tahunMulai = isset($data['tahun_akademik_mulai']) && trim((string) $data['tahun_akademik_mulai']) !== ''
            ? $this->pengajuanService->normalisasiTahunAkademikCuti($data['tahun_akademik_mulai'])
            : null;
        $tahunAktif = isset($data['tahun_akademik_aktif']) && trim((string) $data['tahun_akademik_aktif']) !== ''
            ? $this->pengajuanService->normalisasiTahunAkademikCuti($data['tahun_akademik_aktif'])
            : null;
        $durasi = max(1, min(2, (int) ($data['durasi_semester'] ?? 1)));

        if ($jenis !== CutiMahasiswa::JENIS_AKTIF_KEMBALI && $tahunAktif === null) {
            $perkiraan = $this->hitungPerkiraanAktifKembali($semesterMulai, $tahunMulai, $durasi);
            $tahunAktif = $perkiraan['tahun_akademik'] ?? null;
        }

        return DB::transaction(function () use ($data, $pelaku, $jenis, $semesterMulai, $tahunMulai, $tahunAktif, $durasi): CutiMahasiswa {
            $userId = (int) $data['user_id'];
            $fileSk = ($data['berkas_sk'] ?? null) instanceof UploadedFile ? $data['berkas_sk'] : null;
            $nominalBiayaCutiInput = isset($data['nominal_biaya_cuti']) && is_numeric($data['nominal_biaya_cuti'])
                ? (int) $data['nominal_biaya_cuti']
                : null;

            if ($jenis !== CutiMahasiswa::JENIS_AKTIF_KEMBALI) {
                $cutiBerlangsung = CutiMahasiswa::query()
                    ->with('pengajuan:id,nomor_tiket')
                    ->where('user_id', $userId)
                    ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                    ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->first();

                if ($cutiBerlangsung !== null) {
                    $detailPeriode = trim(implode(' ', array_filter([
                        $cutiBerlangsung->semester_mulai,
                        $cutiBerlangsung->tahun_akademik_mulai,
                    ])));
                    $sumber = $cutiBerlangsung->pengajuan?->nomor_tiket
                        ? 'tiket '.$cutiBerlangsung->pengajuan->nomor_tiket
                        : 'pencatatan manual';

                    throw ValidationException::withMessages([
                        'user_id' => 'Mahasiswa ini masih berstatus sedang '.$cutiBerlangsung->labelJenis()
                            .($detailPeriode !== '' ? " ({$detailPeriode})" : '')
                            ." dari {$sumber} dan tidak dapat dicutikan ganda. Catat Aktif Akademik Kembali terlebih dahulu sebelum mencatat cuti baru.",
                    ]);
                }

                $pengajuanCutiAktif = $this->pengajuanCutiDisetujuiBelumTersinkron($userId);
                if ($pengajuanCutiAktif !== null) {
                    throw ValidationException::withMessages([
                        'user_id' => "Mahasiswa ini sudah memiliki pengajuan Cuti Akademik terverifikasi ({$pengajuanCutiAktif->nomor_tiket}) dan tidak dapat dicutikan ganda.",
                    ]);
                }

                $pesanDuplikatPeriode = $this->adaCutiPadaPeriode($userId, $semesterMulai, $tahunMulai);
                if ($pesanDuplikatPeriode !== null) {
                    throw ValidationException::withMessages([
                        'tahun_akademik_mulai' => $pesanDuplikatPeriode,
                    ]);
                }

                if ($jenis === CutiMahasiswa::JENIS_CUTI_MANDIRI) {
                    $mahasiswa = User::find($userId);
                    if ($mahasiswa !== null) {
                        $kuota = $this->pengajuanService->ringkasanKuotaCuti($mahasiswa);
                        if ($kuota['batas_maksimal'] !== null && ($kuota['total_terpakai'] + $durasi) > $kuota['batas_maksimal']) {
                            throw ValidationException::withMessages([
                                'durasi_semester' => "Akumulasi cuti akademik maksimal adalah {$kuota['batas_maksimal']} semester. Riwayat cuti mahasiswa ini sudah mencapai {$kuota['total_terpakai']} semester.",
                            ]);
                        }
                    }
                }
            }

            if ($jenis === CutiMahasiswa::JENIS_AKTIF_KEMBALI) {
                $jumlahCutiBerlangsung = CutiMahasiswa::query()
                    ->where('user_id', $userId)
                    ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                    ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                    ->lockForUpdate()
                    ->count();

                $pengajuanCutiBelumTersinkron = $this->pengajuanCutiDisetujuiBelumTersinkron($userId);

                if ($jumlahCutiBerlangsung === 0 && $pengajuanCutiBelumTersinkron === null) {
                    throw ValidationException::withMessages([
                        'user_id' => 'Mahasiswa ini tidak tercatat sedang cuti akademik sehingga tidak dapat dicatat Aktif Akademik Kembali.',
                    ]);
                }

                if ($jumlahCutiBerlangsung > 0) {
                    CutiMahasiswa::query()
                        ->where('user_id', $userId)
                        ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                        ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                        ->update([
                            'status' => CutiMahasiswa::STATUS_SELESAI,
                            'tahun_akademik_aktif' => $tahunAktif,
                            'selesai_pada' => now(),
                            'catatan' => trim((string) ($data['catatan'] ?? '')) ?: 'Ditutup melalui entri manual aktif kembali.',
                        ]);
                }

                if ($pengajuanCutiBelumTersinkron !== null) {
                    $formLama = is_array($pengajuanCutiBelumTersinkron->snapshot_data['data_form'] ?? null)
                        ? $pengajuanCutiBelumTersinkron->snapshot_data['data_form']
                        : [];
                    CutiMahasiswa::create([
                        'user_id' => $userId,
                        'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
                        'status' => CutiMahasiswa::STATUS_SELESAI,
                        'pengajuan_id' => $pengajuanCutiBelumTersinkron->id,
                        'semester_mulai' => $this->normalisasiSemester(isset($formLama['semester_mulai']) ? (string) $formLama['semester_mulai'] : null),
                        'tahun_akademik_mulai' => isset($formLama['tahun_akademik_mulai'])
                            ? ($this->pengajuanService->normalisasiTahunAkademikCuti($formLama['tahun_akademik_mulai']) ?? $formLama['tahun_akademik_mulai'])
                            : null,
                        'durasi_semester' => $this->pengajuanService->parseDurasiSemesterCuti($formLama['durasi_semester'] ?? '1 Semester'),
                        'tahun_akademik_aktif' => $tahunAktif,
                        'dicatat_oleh' => $pelaku->id,
                        'dimulai_pada' => $pengajuanCutiBelumTersinkron->disetujui_pada ?? now(),
                        'selesai_pada' => now(),
                        'catatan' => 'Disinkronkan dan ditutup melalui entri manual aktif kembali.',
                    ]);
                }
            }

            $berkasSk = null;
            if ($jenis !== CutiMahasiswa::JENIS_AKTIF_KEMBALI && $fileSk !== null) {
                $berkasSk = $this->simpanBerkasSkCuti($fileSk, $userId, $pelaku);
            }

            $atributCatatan = [
                'user_id' => $userId,
                'jenis' => $jenis,
                'status' => $jenis === CutiMahasiswa::JENIS_AKTIF_KEMBALI
                    ? CutiMahasiswa::STATUS_SELESAI
                    : CutiMahasiswa::STATUS_BERLANGSUNG,
                'semester_mulai' => $jenis === CutiMahasiswa::JENIS_AKTIF_KEMBALI ? null : $semesterMulai,
                'tahun_akademik_mulai' => $jenis === CutiMahasiswa::JENIS_AKTIF_KEMBALI ? null : $tahunMulai,
                'durasi_semester' => $jenis === CutiMahasiswa::JENIS_AKTIF_KEMBALI ? 1 : $durasi,
                'tahun_akademik_aktif' => $tahunAktif,
                'alasan' => isset($data['alasan']) && trim((string) $data['alasan']) !== '' ? trim((string) $data['alasan']) : null,
                'catatan' => isset($data['catatan']) && trim((string) $data['catatan']) !== '' ? trim((string) $data['catatan']) : null,
                'dicatat_oleh' => $pelaku->id,
                'dimulai_pada' => now(),
                'selesai_pada' => $jenis === CutiMahasiswa::JENIS_AKTIF_KEMBALI ? now() : null,
            ];

            if ($berkasSk !== null && Schema::hasColumn('cuti_mahasiswa', 'berkas_sk_id')) {
                $atributCatatan['berkas_sk_id'] = $berkasSk->id;
            }

            $catatan = CutiMahasiswa::create($atributCatatan);

            $tagihanMahasiswaOtomatis = null;
            if ($jenis === CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS) {
                $tagihanMahasiswaOtomatis = $this->terbitkanTagihanDicutikanKampus(
                    $catatan,
                    $pelaku,
                    $nominalBiayaCutiInput
                );
            }

            AuditLog::catat(
                'catat_manual_cuti_mahasiswa',
                'cuti_mahasiswa',
                (string) $catatan->id,
                [
                    'jenis' => $catatan->jenis,
                    'user_id' => $catatan->user_id,
                    'berkas_sk_id' => $berkasSk?->id,
                    'tagihan_mahasiswa_id' => $tagihanMahasiswaOtomatis?->id,
                ],
                $pelaku
            );

            return $catatan->fresh();
        });
    }

    /**
     * Periksa apakah mahasiswa sudah memiliki cuti pada periode (semester + tahun akademik) yang sama
     * atau pengajuan cuti (Layanan 10) yang masih dalam proses antrean.
     */
    public function adaCutiPadaPeriode(
        int $userId,
        ?string $semesterMulai,
        ?string $tahunAkademikMulai,
        ?string $kecualikanPengajuanId = null
    ): ?string {
        $semesterNorm = $this->normalisasiSemester($semesterMulai);
        $tahunNorm = $tahunAkademikMulai !== null && trim($tahunAkademikMulai) !== ''
            ? ($this->pengajuanService->normalisasiTahunAkademikCuti($tahunAkademikMulai) ?? trim($tahunAkademikMulai))
            : null;

        // 1. Cek catatan cuti pada registry (termasuk yang sudah selesai) pada periode yang sama persis
        if ($semesterNorm !== null && $tahunNorm !== null) {
            $duplikatRegistry = CutiMahasiswa::query()
                ->where('user_id', $userId)
                ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                ->where('semester_mulai', $semesterNorm)
                ->where('tahun_akademik_mulai', $tahunNorm)
                ->when(
                    $kecualikanPengajuanId !== null,
                    fn (Builder $q) => $q->where(function (Builder $inner) use ($kecualikanPengajuanId): void {
                        $inner->whereNull('pengajuan_id')
                            ->orWhere('pengajuan_id', '!=', $kecualikanPengajuanId);
                    })
                )
                ->first();

            if ($duplikatRegistry !== null) {
                return "Mahasiswa ini sudah memiliki catatan {$duplikatRegistry->labelJenis()} pada periode {$semesterNorm} {$tahunNorm} dan tidak dapat diajukan ganda pada periode yang sama.";
            }
        }

        // 2. Cek pengajuan Layanan 10 yang sedang dalam proses (termasuk Menunggu TTD Luar / Konfirmasi Akhir) atau periode sama
        $pengajuanAktif = Pengajuan::query()
            ->where('user_id', $userId)
            ->whereHas('layanan', fn (Builder $l) => $l->where('kode', '10')->orWhere('slug', 'cuti-akademik'))
            ->when($kecualikanPengajuanId !== null, fn (Builder $q) => $q->where('id', '!=', $kecualikanPengajuanId))
            ->whereIn('status', [
                StatusPengajuan::Diajukan,
                StatusPengajuan::DalamVerifikasi,
                StatusPengajuan::PerluRevisi,
                StatusPengajuan::MenungguTtdLuar,
                StatusPengajuan::MenungguKonfirmasiAkhir,
                StatusPengajuan::Disetujui,
                StatusPengajuan::Diterbitkan,
                StatusPengajuan::Selesai,
            ])
            ->orderByDesc('created_at')
            ->get();

        foreach ($pengajuanAktif as $item) {
            if (in_array($item->status, [
                StatusPengajuan::Diajukan,
                StatusPengajuan::DalamVerifikasi,
                StatusPengajuan::PerluRevisi,
                StatusPengajuan::MenungguTtdLuar,
                StatusPengajuan::MenungguKonfirmasiAkhir,
            ], true)) {
                return "Sudah terdapat pengajuan Cuti Akademik yang masih diproses ({$item->nomor_tiket} — {$item->status->value}). Selesaikan atau batalkan pengajuan tersebut terlebih dahulu.";
            }

            if ($semesterNorm !== null && $tahunNorm !== null) {
                $formItem = is_array($item->snapshot_data['data_form'] ?? null) ? $item->snapshot_data['data_form'] : [];
                $semItem = $this->normalisasiSemester(isset($formItem['semester_mulai']) ? (string) $formItem['semester_mulai'] : null);
                $thnItem = isset($formItem['tahun_akademik_mulai'])
                    ? ($this->pengajuanService->normalisasiTahunAkademikCuti($formItem['tahun_akademik_mulai']) ?? trim((string) $formItem['tahun_akademik_mulai']))
                    : null;

                if ($semItem === $semesterNorm && $thnItem === $tahunNorm) {
                    return "Mahasiswa ini sudah memiliki pengajuan Cuti Akademik ({$item->nomor_tiket}) pada periode {$semesterNorm} {$tahunNorm}.";
                }
            }
        }

        return null;
    }

    /**
     * Terbitkan tagihan biaya registrasi cuti secara otomatis saat mahasiswa dicatat Dicutikan Kampus.
     */
    protected function terbitkanTagihanDicutikanKampus(
        CutiMahasiswa $catatan,
        User $pelaku,
        ?int $nominalOverride = null
    ): ?TagihanMahasiswa {
        if (! Schema::hasTable('tagihan') || ! Schema::hasTable('tagihan_mahasiswa')) {
            return null;
        }

        $mahasiswa = User::with('profilMahasiswa.prodi')->find($catatan->user_id);
        $prodiId = $mahasiswa?->profilMahasiswa?->prodi_id;
        if (! $mahasiswa || ! $prodiId) {
            return null;
        }

        $periode = PeriodeAkademik::aktif() ?? PeriodeAkademik::query()->orderByDesc('id')->first();
        if (! $periode) {
            return null;
        }

        $pengaturan = app(PengaturanService::class);
        $rekeningFakultas = $pengaturan->rekeningCuti();
        $durasi = max(1, (int) ($catatan->durasi_semester ?? 1));
        $nominalTotal = ($nominalOverride !== null && $nominalOverride > 0)
            ? $nominalOverride
            : ($pengaturan->biayaCutiUntukProdi((int) $prodiId) * $durasi);

        if ($nominalTotal <= 0) {
            return null;
        }

        $labelPeriode = trim(implode(' ', array_filter([
            $catatan->semester_mulai,
            $catatan->tahun_akademik_mulai,
        ])));
        $judulTagihan = 'Biaya Cuti Akademik (Dicutikan Kampus)'
            .($labelPeriode !== '' ? " — {$labelPeriode}" : '')
            ." ({$mahasiswa->nama})";

        $tagihan = Tagihan::create([
            'kategori' => KategoriTagihan::Cuti,
            'judul' => Str::limit($judulTagihan, 180, ''),
            'periode_akademik_id' => $periode->id,
            'keterangan' => 'Tagihan biaya registrasi cuti akademik yang diterbitkan otomatis saat pencatatan Dicutikan Kampus.'
                .($catatan->alasan ? " Alasan: {$catatan->alasan}" : ''),
            'batas_bayar' => null,
            'status' => StatusTagihan::Aktif,
            'dibuat_oleh' => $pelaku->id,
        ]);

        $tagihanProdi = TagihanProdi::create([
            'tagihan_id' => $tagihan->id,
            'prodi_id' => $prodiId,
            'nama_bank' => $rekeningFakultas['nama_bank'],
            'nomor_rekening' => $rekeningFakultas['nomor_rekening'],
            'atas_nama_rekening' => $rekeningFakultas['atas_nama_rekening'],
            'catatan_pembayaran' => 'Biaya registrasi cuti akademik mahasiswa yang dicutikan kampus.',
        ]);

        $namaItem = $durasi > 1
            ? "Biaya Registrasi Cuti Akademik ({$durasi} Semester)"
            : 'Biaya Registrasi Cuti Akademik (1 Semester)';

        ItemTagihan::create([
            'tagihan_prodi_id' => $tagihanProdi->id,
            'nama_item' => $namaItem,
            'nominal' => $nominalTotal,
            'urutan' => 1,
        ]);

        $tm = TagihanMahasiswa::create([
            'tagihan_id' => $tagihan->id,
            'tagihan_prodi_id' => $tagihanProdi->id,
            'user_id' => $mahasiswa->id,
            'rincian_snapshot' => [
                ['nama_item' => $namaItem, 'nominal' => $nominalTotal],
            ],
            'nominal_total' => $nominalTotal,
            'status' => StatusTagihanMahasiswa::BelumLunas,
        ]);

        RiwayatTagihanMahasiswa::create([
            'tagihan_mahasiswa_id' => $tm->id,
            'status_dari' => null,
            'status_ke' => StatusTagihanMahasiswa::BelumLunas->value,
            'catatan' => 'Tagihan biaya cuti diterbitkan otomatis dari pencatatan Dicutikan Kampus.',
            'dilakukan_oleh' => $pelaku->id,
            'created_at' => now(),
        ]);

        if (Schema::hasColumn('cuti_mahasiswa', 'tagihan_mahasiswa_id')) {
            $catatan->update(['tagihan_mahasiswa_id' => $tm->id]);
        }

        AuditLog::catat(
            'terbitkan_tagihan_dicutikan_kampus',
            'tagihan_mahasiswa',
            (string) $tm->id,
            [
                'cuti_mahasiswa_id' => $catatan->id,
                'tagihan_id' => $tagihan->id,
                'user_id' => $mahasiswa->id,
                'nominal_total' => $nominalTotal,
            ],
            $pelaku
        );

        DB::afterCommit(function () use ($mahasiswa, $tm): void {
            $mahasiswa->notify(new TagihanDiterbitkan($tm->fresh(['tagihan', 'tagihanProdi.prodi'])));
        });

        return $tm;
    }

    /**
     * Simpan berkas SK Cuti / surat dicutikan kampus yang diunggah petugas secara privat.
     */
    protected function simpanBerkasSkCuti(UploadedFile $file, int $mahasiswaId, User $pelaku): Berkas
    {
        $berkasService = app(BerkasService::class);
        $ext = strtolower($file->getClientOriginalExtension() ?: 'pdf');
        $sanitizedName = $berkasService->sanitasiNamaBerkas($file->getClientOriginalName(), $ext);
        $namaFisikAcak = (string) Str::uuid().'.bin';
        $pathPrivat = $file->storeAs("berkas_privat/cuti_sk/{$mahasiswaId}", $namaFisikAcak, 'local');
        $hashSha256 = hash_file('sha256', $file->getRealPath());

        return Berkas::create([
            'pengajuan_id' => null,
            'persyaratan_id' => null,
            'jenis' => JenisBerkas::DokumenTerbit,
            'versi' => 1,
            'aktif' => true,
            'path_privat' => $pathPrivat,
            'nama_asli' => $sanitizedName,
            'mime' => $file->getMimeType() ?: ($file->getClientMimeType() ?: 'application/pdf'),
            'ukuran' => $file->getSize(),
            'hash_sha256' => $hashSha256,
            'sensitif' => false,
            'metadata' => [
                'sk_cuti_manual' => true,
                'mahasiswa_id' => $mahasiswaId,
                BerkasService::META_PERNAH_DIAJUKAN => true,
            ],
            'diunggah_oleh' => $pelaku->id,
        ]);
    }

    /**
     * Cari data dan dokumen resmi cuti terakhir milik mahasiswa (dari SK manual dicutikan kampus
     * atau surat cuti terbit Layanan 10) untuk otomatisasi persyaratan Layanan 10 & 11.
     *
     * @return array{
     *     sumber: string,
     *     jenis: string,
     *     label_jenis: string,
     *     semester_mulai: string|null,
     *     tahun_akademik_mulai: string|null,
     *     nomor_surat: string|null,
     *     nomor_tiket: string|null,
     *     path_privat: string|null,
     *     nama_asli: string|null,
     *     mime: string|null,
     *     ukuran: int|null,
     *     hash_sha256: string|null,
     *     berkas_sumber_id: int|null,
     *     dokumen_sumber_id: int|null,
     *     pengajuan_sumber_id: string|null,
     *     cuti_id: int|null
     * }|null
     */
    public function cariDokumenCutiResmiTerakhir(User $mahasiswa, ?string $kecualikanPengajuanId = null): ?array
    {
        $catatanCuti = CutiMahasiswa::query()
            ->with(['berkasSk', 'pengajuan.dokumenSah.berkas'])
            ->where('user_id', $mahasiswa->id)
            ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
            ->when(
                $kecualikanPengajuanId !== null,
                fn (Builder $q) => $q->where(function (Builder $inner) use ($kecualikanPengajuanId): void {
                    $inner->whereNull('pengajuan_id')
                        ->orWhere('pengajuan_id', '!=', $kecualikanPengajuanId);
                })
            )
            ->orderByRaw("CASE WHEN status = 'berlangsung' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->first();

        if ($catatanCuti !== null) {
            $dokumenSah = $catatanCuti->pengajuan?->dokumenSah;
            $berkasSk = $catatanCuti->berkasSk;

            if ($berkasSk !== null && $berkasSk->path_privat && Storage::disk('local')->exists($berkasSk->path_privat)) {
                return [
                    'sumber' => 'berkas_sk',
                    'jenis' => $catatanCuti->jenis,
                    'label_jenis' => $catatanCuti->labelJenis(),
                    'semester_mulai' => $catatanCuti->semester_mulai,
                    'tahun_akademik_mulai' => $catatanCuti->tahun_akademik_mulai,
                    'nomor_surat' => $dokumenSah?->nomor_surat,
                    'nomor_tiket' => $catatanCuti->pengajuan?->nomor_tiket,
                    'path_privat' => $berkasSk->path_privat,
                    'nama_asli' => $berkasSk->nama_asli,
                    'mime' => $berkasSk->mime,
                    'ukuran' => (int) $berkasSk->ukuran,
                    'hash_sha256' => $berkasSk->hash_sha256,
                    'berkas_sumber_id' => (int) $berkasSk->id,
                    'dokumen_sumber_id' => $dokumenSah?->id !== null ? (int) $dokumenSah->id : null,
                    'pengajuan_sumber_id' => $catatanCuti->pengajuan_id,
                    'cuti_id' => (int) $catatanCuti->id,
                ];
            }

            if ($dokumenSah !== null && $dokumenSah->path_berkas && Storage::disk('local')->exists($dokumenSah->path_berkas)) {
                $namaFile = 'Surat_Cuti_Resmi_'.str_replace(['/', ' '], '_', (string) ($dokumenSah->nomor_surat ?? $catatanCuti->pengajuan?->nomor_tiket ?? $catatanCuti->id)).'.pdf';

                return [
                    'sumber' => 'dokumen_cuti',
                    'jenis' => $catatanCuti->jenis,
                    'label_jenis' => $catatanCuti->labelJenis(),
                    'semester_mulai' => $catatanCuti->semester_mulai,
                    'tahun_akademik_mulai' => $catatanCuti->tahun_akademik_mulai,
                    'nomor_surat' => $dokumenSah->nomor_surat,
                    'nomor_tiket' => $catatanCuti->pengajuan?->nomor_tiket,
                    'path_privat' => $dokumenSah->path_berkas,
                    'nama_asli' => $namaFile,
                    'mime' => $dokumenSah->mime_type ?: 'application/pdf',
                    'ukuran' => (int) ($dokumenSah->ukuran_bita ?: Storage::disk('local')->size($dokumenSah->path_berkas)),
                    'hash_sha256' => $dokumenSah->hash_sha256,
                    'berkas_sumber_id' => null,
                    'dokumen_sumber_id' => (int) $dokumenSah->id,
                    'pengajuan_sumber_id' => $catatanCuti->pengajuan_id,
                    'cuti_id' => (int) $catatanCuti->id,
                ];
            }

            return [
                'sumber' => 'catatan_sistem',
                'jenis' => $catatanCuti->jenis,
                'label_jenis' => $catatanCuti->labelJenis(),
                'semester_mulai' => $catatanCuti->semester_mulai,
                'tahun_akademik_mulai' => $catatanCuti->tahun_akademik_mulai,
                'nomor_surat' => $dokumenSah?->nomor_surat,
                'nomor_tiket' => $catatanCuti->pengajuan?->nomor_tiket,
                'path_privat' => null,
                'nama_asli' => null,
                'mime' => null,
                'ukuran' => null,
                'hash_sha256' => null,
                'berkas_sumber_id' => null,
                'dokumen_sumber_id' => $dokumenSah?->id !== null ? (int) $dokumenSah->id : null,
                'pengajuan_sumber_id' => $catatanCuti->pengajuan_id,
                'cuti_id' => (int) $catatanCuti->id,
            ];
        }

        // Fallback: pengajuan Layanan 10 yang disetujui/diterbitkan/selesai (data lama sebelum registry cuti)
        $pengajuanLama = Pengajuan::query()
            ->with('dokumenSah')
            ->where('user_id', $mahasiswa->id)
            ->whereHas('layanan', fn (Builder $l) => $l->where('kode', '10')->orWhere('slug', 'cuti-akademik'))
            ->when($kecualikanPengajuanId !== null, fn (Builder $q) => $q->where('id', '!=', $kecualikanPengajuanId))
            ->whereIn('status', [StatusPengajuan::Disetujui, StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai])
            ->orderByDesc('disetujui_pada')
            ->orderByDesc('id')
            ->first();

        if ($pengajuanLama === null) {
            return null;
        }

        $formLama = is_array($pengajuanLama->snapshot_data['data_form'] ?? null) ? $pengajuanLama->snapshot_data['data_form'] : [];
        $dokumenSah = $pengajuanLama->dokumenSah;
        $adaFile = $dokumenSah !== null && $dokumenSah->path_berkas && Storage::disk('local')->exists($dokumenSah->path_berkas);

        return [
            'sumber' => $adaFile ? 'dokumen_cuti' : 'catatan_sistem',
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'label_jenis' => 'Cuti Mandiri',
            'semester_mulai' => $formLama['semester_mulai'] ?? null,
            'tahun_akademik_mulai' => $formLama['tahun_akademik_mulai'] ?? null,
            'nomor_surat' => $dokumenSah?->nomor_surat,
            'nomor_tiket' => $pengajuanLama->nomor_tiket,
            'path_privat' => $adaFile ? $dokumenSah->path_berkas : null,
            'nama_asli' => $adaFile ? 'Surat_Cuti_Resmi_'.str_replace(['/', ' '], '_', (string) ($dokumenSah->nomor_surat ?? $pengajuanLama->nomor_tiket ?? $pengajuanLama->id)).'.pdf' : null,
            'mime' => $adaFile ? ($dokumenSah->mime_type ?: 'application/pdf') : null,
            'ukuran' => $adaFile ? (int) ($dokumenSah->ukuran_bita ?: Storage::disk('local')->size($dokumenSah->path_berkas)) : null,
            'hash_sha256' => $adaFile ? $dokumenSah->hash_sha256 : null,
            'berkas_sumber_id' => null,
            'dokumen_sumber_id' => $dokumenSah?->id !== null ? (int) $dokumenSah->id : null,
            'pengajuan_sumber_id' => $pengajuanLama->id,
            'cuti_id' => null,
        ];
    }

    /**
     * Tautkan dokumen bukti cuti resmi sebelumnya secara otomatis ke slot persyaratan
     * pada pengajuan Cuti Akademik (Layanan 10) atau Aktif Kuliah Kembali (Layanan 11).
     */
    public function tautkanBerkasCutiOtomatisKePengajuan(
        Pengajuan $pengajuan,
        PersyaratanLayanan $syarat,
        User $pemohon
    ): ?Berkas {
        $eksisting = $pengajuan->berkas()
            ->where('persyaratan_id', $syarat->id)
            ->where('aktif', true)
            ->first();

        if ($eksisting instanceof Berkas) {
            return $eksisting;
        }

        $info = $this->cariDokumenCutiResmiTerakhir($pemohon, $pengajuan->id);
        if ($info === null) {
            return null;
        }

        if ($info['pengajuan_sumber_id'] !== null && empty($pengajuan->pengajuan_sebelumnya_id)) {
            $pengajuan->pengajuan_sebelumnya_id = $info['pengajuan_sumber_id'];
            $pengajuan->save();
        }

        if ($info['path_privat'] === null) {
            return null;
        }

        return Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'jenis' => JenisBerkas::Pengajuan,
            'versi' => 1,
            'aktif' => true,
            'path_privat' => $info['path_privat'],
            'nama_asli' => $info['nama_asli'] ?? 'Bukti_Cuti_Resmi_Sistem.pdf',
            'mime' => $info['mime'] ?? 'application/pdf',
            'ukuran' => $info['ukuran'] ?? 0,
            'hash_sha256' => $info['hash_sha256'],
            'sensitif' => false,
            'metadata' => [
                'otomatis_dari_cuti_sistem' => true,
                'sumber_cuti' => $info['sumber'],
                'cuti_id' => $info['cuti_id'],
                'dokumen_sumber_id' => $info['dokumen_sumber_id'],
                'berkas_sumber_id' => $info['berkas_sumber_id'],
                BerkasService::META_PERNAH_DIAJUKAN => true,
            ],
            'diunggah_oleh' => $pemohon->id,
        ]);
    }

    /**
     * Cari pengajuan cuti akademik (Layanan 10) yang sudah disetujui/diterbitkan namun belum tercatat di registry.
     */
    public function pengajuanCutiDisetujuiBelumTersinkron(int $userId, ?string $kecualikanPengajuanId = null): ?Pengajuan
    {
        $sudahTersinkronIds = CutiMahasiswa::query()
            ->where('user_id', $userId)
            ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
            ->whereNotNull('pengajuan_id')
            ->pluck('pengajuan_id')
            ->all();

        return Pengajuan::query()
            ->where('user_id', $userId)
            ->whereIn('status', [StatusPengajuan::Disetujui, StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai])
            ->whereHas('layanan', function (Builder $layanan) {
                $layanan->where('kode', '10')->orWhere('slug', 'cuti-akademik');
            })
            ->when($kecualikanPengajuanId !== null, fn (Builder $q) => $q->where('id', '!=', $kecualikanPengajuanId))
            ->when($sudahTersinkronIds !== [], fn (Builder $q) => $q->whereNotIn('id', $sudahTersinkronIds))
            ->orderByDesc('disetujui_pada')
            ->first();
    }

    /**
     * Susun ringkasan riwayat cuti terverifikasi otomatis dari sistem (CutiMahasiswa + riwayat pengajuan)
     * untuk menggantikan kebutuhan unggah manual surat keterangan belum/sudah pernah cuti pada Layanan 10.
     *
     * @return array{
     *     pernah_cuti: bool,
     *     total_semester_terpakai: int,
     *     batas_maksimal: int|null,
     *     sisa_kuota: int|null,
     *     status_label: string,
     *     keterangan_ringkas: string,
     *     daftar_riwayat: list<array{jenis: string, periode: string, durasi: int, nomor_surat: string|null, status: string}>,
     *     diverifikasi_otomatis_pada: string
     * }
     */
    public function ringkasanRiwayatCutiOtomatis(User $mahasiswa, ?string $kecualikanPengajuanId = null): array
    {
        $catatanRegistry = CutiMahasiswa::query()
            ->with(['pengajuan.dokumenSah'])
            ->where('user_id', $mahasiswa->id)
            ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
            ->when(
                $kecualikanPengajuanId !== null,
                fn (Builder $q) => $q->where(function (Builder $inner) use ($kecualikanPengajuanId): void {
                    $inner->whereNull('pengajuan_id')
                        ->orWhere('pengajuan_id', '!=', $kecualikanPengajuanId);
                })
            )
            ->orderByDesc('id')
            ->get();

        $pengajuanRegistryIds = $catatanRegistry->pluck('pengajuan_id')->filter()->all();
        $daftarRiwayat = [];

        foreach ($catatanRegistry as $catatan) {
            $periode = trim(implode(' ', array_filter([$catatan->semester_mulai, $catatan->tahun_akademik_mulai])));
            $daftarRiwayat[] = [
                'jenis' => $catatan->labelJenis(),
                'periode' => $periode !== '' ? $periode : '-',
                'durasi' => max(1, (int) ($catatan->durasi_semester ?? 1)),
                'nomor_surat' => $catatan->pengajuan?->dokumenSah?->nomor_surat,
                'status' => $catatan->status === CutiMahasiswa::STATUS_BERLANGSUNG ? 'Berlangsung' : 'Selesai',
            ];
        }

        // Sertakan pengajuan Layanan 10 lama yang sudah terbit/selesai namun belum tercatat di registry
        $pengajuanFallback = Pengajuan::query()
            ->with('dokumenSah')
            ->where('user_id', $mahasiswa->id)
            ->whereHas('layanan', fn (Builder $l) => $l->where('kode', '10')->orWhere('slug', 'cuti-akademik'))
            ->whereIn('status', [StatusPengajuan::Disetujui, StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai])
            ->when($kecualikanPengajuanId !== null, fn (Builder $q) => $q->where('id', '!=', $kecualikanPengajuanId))
            ->when($pengajuanRegistryIds !== [], fn (Builder $q) => $q->whereNotIn('id', $pengajuanRegistryIds))
            ->orderByDesc('disetujui_pada')
            ->get();

        foreach ($pengajuanFallback as $item) {
            $formItem = is_array($item->snapshot_data['data_form'] ?? null) ? $item->snapshot_data['data_form'] : [];
            $periode = trim(implode(' ', array_filter([
                $formItem['semester_mulai'] ?? null,
                $formItem['tahun_akademik_mulai'] ?? null,
            ])));
            $daftarRiwayat[] = [
                'jenis' => 'Cuti Mandiri',
                'periode' => $periode !== '' ? $periode : '-',
                'durasi' => $this->pengajuanService->parseDurasiSemesterCuti($formItem['durasi_semester'] ?? '1 Semester'),
                'nomor_surat' => $item->dokumenSah?->nomor_surat,
                'status' => 'Tercatat Sistem',
            ];
        }

        $kuota = $this->pengajuanService->ringkasanKuotaCuti($mahasiswa, null, $kecualikanPengajuanId);
        $totalTerpakai = (int) $kuota['terpakai_disetujui'];
        $pernahCuti = $daftarRiwayat !== [] || $totalTerpakai > 0;
        $batasTeks = $kuota['batas_maksimal'] !== null ? " dari {$kuota['batas_maksimal']} semester" : '';

        if ($pernahCuti) {
            $periodeRingkas = collect($daftarRiwayat)
                ->pluck('periode')
                ->filter(static fn (string $p): bool => $p !== '-')
                ->implode(', ');
            $keteranganRingkas = "Pernah mengambil cuti akademik ({$totalTerpakai}{$batasTeks} terpakai"
                .($periodeRingkas !== '' ? " — {$periodeRingkas}" : '')
                .').';
        } else {
            $keteranganRingkas = "Belum pernah mengambil cuti akademik (0{$batasTeks} terpakai).";
        }

        return [
            'pernah_cuti' => $pernahCuti,
            'total_semester_terpakai' => $totalTerpakai,
            'batas_maksimal' => $kuota['batas_maksimal'],
            'sisa_kuota' => $kuota['sisa_kuota'],
            'status_label' => $pernahCuti ? 'Pernah Mengambil Cuti Akademik' : 'Belum Pernah Mengambil Cuti Akademik',
            'keterangan_ringkas' => $keteranganRingkas,
            'daftar_riwayat' => $daftarRiwayat,
            'diverifikasi_otomatis_pada' => now('Asia/Makassar')->toIso8601String(),
        ];
    }

    /**
     * Apakah mahasiswa sedang dalam status cuti berlangsung (termasuk pengajuan cuti terverifikasi).
     */
    public function sedangCuti(User $mahasiswa, ?string $kecualikanPengajuanId = null): bool
    {
        $adaDiRegistry = CutiMahasiswa::query()
            ->where('user_id', $mahasiswa->id)
            ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
            ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
            ->when(
                $kecualikanPengajuanId !== null,
                fn (Builder $q) => $q->where(function (Builder $inner) use ($kecualikanPengajuanId) {
                    $inner->whereNull('pengajuan_id')
                        ->orWhere('pengajuan_id', '!=', $kecualikanPengajuanId);
                })
            )
            ->exists();

        if ($adaDiRegistry) {
            return true;
        }

        return $this->pengajuanCutiDisetujuiBelumTersinkron($mahasiswa->id, $kecualikanPengajuanId) !== null;
    }
}
