<?php

namespace App\Services;

use App\Enums\StatusPengajuan;
use App\Models\AuditLog;
use App\Models\CutiMahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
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

            $catatan = CutiMahasiswa::create([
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
            ]);

            AuditLog::catat(
                'catat_manual_cuti_mahasiswa',
                'cuti_mahasiswa',
                (string) $catatan->id,
                ['jenis' => $catatan->jenis, 'user_id' => $catatan->user_id],
                $pelaku
            );

            return $catatan;
        });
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
            ->whereIn('status', [StatusPengajuan::Disetujui, StatusPengajuan::Diterbitkan])
            ->whereHas('layanan', function (Builder $layanan) {
                $layanan->where('kode', '10')->orWhere('slug', 'cuti-akademik');
            })
            ->when($kecualikanPengajuanId !== null, fn (Builder $q) => $q->where('id', '!=', $kecualikanPengajuanId))
            ->when($sudahTersinkronIds !== [], fn (Builder $q) => $q->whereNotIn('id', $sudahTersinkronIds))
            ->orderByDesc('disetujui_pada')
            ->first();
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
