<?php

namespace App\Services;

use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\AuditLog;
use App\Models\LinimasaPengajuan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PersetujuanDosenPaYudisium;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class YudisiumService
{
    /**
     * Daftarkan data yudisium dari pengajuan mahasiswa.
     */
    public function daftarkanYudisium(Pengajuan $pengajuan, array $data, User $pemohon): PendaftaranYudisium
    {
        return DB::transaction(function () use ($pengajuan, $data) {
            $pendaftaran = PendaftaranYudisium::updateOrCreate(
                ['pengajuan_id' => $pengajuan->id],
                [
                    'dosen_pa_id' => $data['dosen_pa_id'],
                    'judul_skripsi_id' => $data['judul_skripsi'] ?? $data['judul_skripsi_id'] ?? null,
                    'judul_skripsi_en' => $data['judul_skripsi_en'] ?? null,
                    'pembimbing_nama' => $data['pembimbing_nama'] ?? null,
                    'penguji_1_nama' => $data['penguji_1_nama'] ?? null,
                    'penguji_2_nama' => $data['penguji_2_nama'] ?? null,
                    'nilai_ta' => $data['nilai_ta'] ?? null,
                    'predikat_ta' => $data['predikat_ta'] ?? null,
                    'ukuran_toga' => $data['ukuran_toga'] ?? null,
                    'pesan_kesan' => $data['pesan_kesan'] ?? null,
                    'status_pa' => 'Menunggu',
                ]
            );

            PersetujuanDosenPaYudisium::updateOrCreate(
                ['pengajuan_id' => $pengajuan->id],
                [
                    'dosen_id' => $data['dosen_pa_id'],
                    'status' => 'Menunggu',
                ]
            );

            return $pendaftaran;
        });
    }

    /**
     * Verifikasi Form 06 oleh Dosen PA (portal privat).
     */
    public function verifikasiForm06(
        Pengajuan $pengajuan,
        User $dosenPa,
        array $checklist,
        bool $setujui,
        ?string $catatan = null
    ): PersetujuanDosenPaYudisium {
        $pendaftaran = $pengajuan->yudisium;

        if (! $pendaftaran) {
            throw ValidationException::withMessages([
                'yudisium' => 'Data pendaftaran yudisium tidak ditemukan.',
            ]);
        }

        // Pastikan hanya Dosen PA bersangkutan yang berhak memverifikasi Form 06
        if ($dosenPa->id !== (int) $pendaftaran->dosen_pa_id && ! $dosenPa->punyaPeran([PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Dosen PA pembimbing akademik yang berwenang mengisi Form 06 yudisium.');
        }

        return DB::transaction(function () use ($pengajuan, $pendaftaran, $dosenPa, $checklist, $setujui, $catatan) {
            $sksLengkap = (bool) ($checklist['syarat_sks_lengkap'] ?? false);
            $bebasTunggakan = (bool) ($checklist['syarat_bebas_tunggakan'] ?? false);
            $nilaiLengkap = (bool) ($checklist['syarat_nilai_lengkap'] ?? false);
            $naskahSkripsi = (bool) ($checklist['syarat_naskah_skripsi'] ?? false);
            $rekomendasi = (bool) ($checklist['syarat_rekomendasi_kelulusan'] ?? false);

            if ($setujui) {
                // Semua 5 poin wajib terpenuhi
                if (! ($sksLengkap && $bebasTunggakan && $nilaiLengkap && $naskahSkripsi && $rekomendasi)) {
                    throw ValidationException::withMessages([
                        'checklist' => 'Seluruh 5 butir persyaratan Form 06 wajib dipenuhi untuk menyetujui rekomendasi yudisium.',
                    ]);
                }
                $statusStr = 'Disetujui';
            } else {
                $statusStr = 'Ditolak';
            }

            $persetujuan = PersetujuanDosenPaYudisium::updateOrCreate(
                ['pengajuan_id' => $pengajuan->id],
                [
                    'dosen_id' => $dosenPa->id,
                    'syarat_sks_lengkap' => $sksLengkap,
                    'syarat_bebas_tunggakan' => $bebasTunggakan,
                    'syarat_nilai_lengkap' => $nilaiLengkap,
                    'syarat_naskah_skripsi' => $naskahSkripsi,
                    'syarat_rekomendasi_kelulusan' => $rekomendasi,
                    'status' => $statusStr,
                    'catatan' => $catatan,
                    'disetujui_pada' => $setujui ? now() : null,
                ]
            );

            $pendaftaran->update([
                'syarat_sks_lengkap' => $sksLengkap,
                'syarat_bebas_tunggakan' => $bebasTunggakan,
                'syarat_nilai_lengkap' => $nilaiLengkap,
                'syarat_naskah_skripsi' => $naskahSkripsi,
                'syarat_rekomendasi_kelulusan' => $rekomendasi,
                'status_pa' => $statusStr,
                'catatan_pa' => $catatan,
                'diverifikasi_pa_pada' => now(),
            ]);

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $dosenPa->id,
                'peran_pelaku' => 'dosen',
                'aksi' => 'Verifikasi Form 06 Dosen PA: '.$statusStr,
                'catatan' => $catatan ?? "Form 06 telah diverifikasi oleh {$dosenPa->name}.",
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'verifikasi_form_06_dosen_pa',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'status' => $statusStr,
                    'dosen_id' => $dosenPa->id,
                    'checklist' => $checklist,
                ],
                $dosenPa
            );

            return $persetujuan;
        });
    }

    /**
     * Input manual kelulusan oleh Admin Fakultas setelah sidang yudisium.
     */
    public function inputManualKelulusanAdmin(
        Pengajuan $pengajuan,
        User $admin,
        float $ipk,
        int $totalSks,
        string $tanggalLulus
    ): PendaftaranYudisium {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            throw new AuthorizationException('Hanya Admin Fakultas atau Dekan yang berwenang memasukkan nilai kelulusan.');
        }

        $pendaftaran = $pengajuan->yudisium;
        if (! $pendaftaran) {
            throw ValidationException::withMessages([
                'yudisium' => 'Data yudisium pengajuan tidak ditemukan.',
            ]);
        }

        // Validasi Dosen PA sudah menyetujui
        if ($pendaftaran->status_pa !== 'Disetujui') {
            throw ValidationException::withMessages([
                'dosen_pa' => 'Kelulusan yudisium belum dapat diproses sebelum disetujui Dosen PA pada Form 06.',
            ]);
        }

        // Validasi IPK: 2.00 s.d. 4.00
        if ($ipk < 2.00 || $ipk > 4.00) {
            throw ValidationException::withMessages([
                'ipk' => 'Nilai IPK Kumulatif harus berada pada rentang 2.00 sampai dengan 4.00.',
            ]);
        }

        // Validasi SKS minimal 144
        if ($totalSks < 144) {
            throw ValidationException::withMessages([
                'total_sks' => 'Total SKS kelulusan program sarjana minimal 144 SKS.',
            ]);
        }

        return DB::transaction(function () use ($pengajuan, $pendaftaran, $admin, $ipk, $totalSks, $tanggalLulus) {
            $pendaftaran->update([
                'ipk_kumulatif' => $ipk,
                'total_sks_lulus' => $totalSks,
                'tanggal_lulus' => $tanggalLulus,
            ]);

            // Sinkronkan ke snapshot data pengajuan
            $snapshot = $pengajuan->snapshot_data ?? [];
            $snapshot['data_form']['ipk'] = $ipk;
            $snapshot['data_form']['total_sks'] = $totalSks;
            $snapshot['data_form']['tanggal_lulus'] = $tanggalLulus;
            $pengajuan->snapshot_data = $snapshot;
            $pengajuan->status = StatusPengajuan::Disetujui;
            $pengajuan->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->getOriginal('status')?->value ?? $pengajuan->status->value,
                'status_ke' => StatusPengajuan::Disetujui->value,
                'pelaku_id' => $admin->id,
                'peran_pelaku' => 'admin_fakultas',
                'aksi' => 'Input Kelulusan & Persetujuan Yudisium',
                'catatan' => "IPK: {$ipk}, SKS: {$totalSks}, Tanggal Lulus: {$tanggalLulus}.",
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'input_kelulusan_yudisium',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'ipk' => $ipk,
                    'total_sks' => $totalSks,
                    'tanggal_lulus' => $tanggalLulus,
                ],
                $admin
            );

            return $pendaftaran;
        });
    }
}
