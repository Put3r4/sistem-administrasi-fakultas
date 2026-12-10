<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CutiMahasiswa;
use App\Models\Pengajuan;
use App\Models\User;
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

            $payload = [
                'user_id' => $pengajuan->user_id,
                'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
                'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
                'pengajuan_id' => $pengajuan->id,
                'semester_mulai' => $dataForm['semester_mulai'] ?? null,
                'tahun_akademik_mulai' => $dataForm['tahun_akademik_mulai'] ?? null,
                'durasi_semester' => $this->pengajuanService->parseDurasiSemesterCuti($dataForm['durasi_semester'] ?? '1 Semester'),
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
            $cutiBerlangsung = CutiMahasiswa::query()
                ->where('user_id', $pengajuan->user_id)
                ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($cutiBerlangsung) {
                $cutiBerlangsung->fill([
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
     * Entri manual Super Admin (termasuk dicutikan kampus).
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

        return DB::transaction(function () use ($data, $pelaku, $jenis): CutiMahasiswa {
            if ($jenis === CutiMahasiswa::JENIS_AKTIF_KEMBALI) {
                CutiMahasiswa::query()
                    ->where('user_id', (int) $data['user_id'])
                    ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
                    ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                    ->update([
                        'status' => CutiMahasiswa::STATUS_SELESAI,
                        'tahun_akademik_aktif' => $data['tahun_akademik_aktif'] ?? null,
                        'selesai_pada' => now(),
                        'catatan' => trim((string) ($data['catatan'] ?? '')) ?: 'Ditutup melalui entri manual aktif kembali.',
                    ]);
            }

            $catatan = CutiMahasiswa::create([
                'user_id' => (int) $data['user_id'],
                'jenis' => $jenis,
                'status' => $jenis === CutiMahasiswa::JENIS_AKTIF_KEMBALI
                    ? CutiMahasiswa::STATUS_SELESAI
                    : CutiMahasiswa::STATUS_BERLANGSUNG,
                'semester_mulai' => $data['semester_mulai'] ?? null,
                'tahun_akademik_mulai' => $data['tahun_akademik_mulai'] ?? null,
                'durasi_semester' => (int) ($data['durasi_semester'] ?? 1),
                'tahun_akademik_aktif' => $data['tahun_akademik_aktif'] ?? null,
                'alasan' => $data['alasan'] ?? null,
                'catatan' => $data['catatan'] ?? null,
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
     * Apakah mahasiswa sedang dalam status cuti berlangsung.
     */
    public function sedangCuti(User $mahasiswa): bool
    {
        return CutiMahasiswa::query()
            ->where('user_id', $mahasiswa->id)
            ->whereIn('jenis', [CutiMahasiswa::JENIS_CUTI_MANDIRI, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS])
            ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
            ->exists();
    }
}
