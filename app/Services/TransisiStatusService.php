<?php

namespace App\Services;

use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\AuditLog;
use App\Models\CatatanInternal;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Notifications\BerkasDiunggahUlang;
use App\Notifications\PengajuanDiproses;
use App\Notifications\PengajuanDisetujui;
use App\Notifications\PengajuanDitolak;
use App\Notifications\PerluRevisi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransisiStatusService
{
    /**
     * Kunci pengajuan untuk verifikasi aktif oleh Admin Fakultas.
     * Mencegah balapan (race condition) verifikasi oleh dua admin sekaligus.
     */
    public function mulaiVerifikasi(Pengajuan $pengajuan, User $admin): Pengajuan
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas atau Super Admin yang berwenang memverifikasi pengajuan.');
        }

        return DB::transaction(function () use ($pengajuan, $admin) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [StatusPengajuan::Diajukan, StatusPengajuan::DalamVerifikasi], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$locked->status->value}' tidak dapat diverifikasi.",
                ]);
            }

            // Periksa penguncian oleh verifikator lain
            if ($locked->diproses_oleh && $locked->diproses_oleh !== $admin->id) {
                $batasKunci = now()->subHours(24);
                // Jika masih kurang dari 24 jam dan admin lain sedang memproses
                if ($locked->diproses_pada && $locked->diproses_pada->gt($batasKunci)) {
                    $namaVerifikator = $locked->diprosesOleh?->name ?? 'Admin lain';
                    throw ValidationException::withMessages([
                        'penguncian' => "Pengajuan ini sedang diverifikasi aktif oleh {$namaVerifikator}. Kunci verifikasi otomatis lepas setelah 24 jam tidak aktif.",
                    ]);
                }
            }

            $statusAwal = $locked->status;

            // Kunci ke admin saat ini
            $locked->diproses_oleh = $admin->id;
            $locked->diproses_pada = now();

            if ($locked->status === StatusPengajuan::Diajukan) {
                $locked->status = StatusPengajuan::DalamVerifikasi;
                $locked->save();

                LinimasaPengajuan::create([
                    'pengajuan_id' => $locked->id,
                    'status_dari' => $statusAwal->value,
                    'status_ke' => StatusPengajuan::DalamVerifikasi->value,
                    'pelaku_id' => $admin->id,
                    'peran_pelaku' => 'admin_fakultas',
                    'aksi' => 'Mulai Verifikasi',
                    'catatan' => 'Admin Fakultas mulai memeriksa kelengkapan berkas dan substantif permohonan.',
                    'created_at' => now(),
                ]);

                AuditLog::catat(
                    'mulai_verifikasi_pengajuan',
                    'pengajuan',
                    (string) $locked->id,
                    ['nomor_tiket' => $locked->nomor_tiket],
                    $admin
                );

                // Kirim notifikasi ke pemohon bahwa permohonan sedang diperiksa
                $locked->user?->notify(new PengajuanDiproses($locked));
            } else {
                $locked->save();
            }

            return $locked;
        });
    }

    /**
     * Lepaskan kunci verifikasi jika admin membatalkan pemeriksaan.
     */
    public function lepaskanKunci(Pengajuan $pengajuan, User $admin): Pengajuan
    {
        if ($pengajuan->diproses_oleh === $admin->id || $admin->punyaPeran(PeranKode::SuperAdmin)) {
            $pengajuan->diproses_oleh = null;
            $pengajuan->diproses_pada = null;
            $pengajuan->save();
        }

        return $pengajuan;
    }

    /**
     * Beri penilaian status per butir persyaratan (Sesuai atau Ditolak beserta catatan).
     */
    public function nilaiPersyaratan(
        Pengajuan $pengajuan,
        PersyaratanLayanan $persyaratan,
        StatusPersyaratan $status,
        ?string $catatanRevisi,
        User $admin
    ): StatusPersyaratanPengajuan {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki wewenang untuk menilai persyaratan berkas.');
        }

        if ($status === StatusPersyaratan::Ditolak && empty(trim((string) $catatanRevisi))) {
            throw ValidationException::withMessages([
                'catatan_revisi' => "Alasan penolakan wajib diisi untuk persyaratan '{$persyaratan->nama_persyaratan}'.",
            ]);
        }

        $record = StatusPersyaratanPengajuan::updateOrCreate(
            [
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $persyaratan->id,
            ],
            [
                'status' => $status,
                'catatan_revisi' => $status === StatusPersyaratan::Ditolak ? trim((string) $catatanRevisi) : null,
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now(),
            ]
        );

        AuditLog::catat(
            'nilai_persyaratan',
            'persyaratan_layanan',
            (string) $persyaratan->id,
            [
                'pengajuan_id' => $pengajuan->id,
                'status' => $status->value,
                'catatan_revisi' => $catatanRevisi,
            ],
            $admin
        );

        return $record;
    }

    /**
     * Minta perbaikan (Revisi) kepada pemohon.
     * Prasyarat: Minimal 1 butir persyaratan berstatus Ditolak dan alasan revisi terisi.
     */
    public function mintaRevisi(Pengajuan $pengajuan, string $alasanRevisi, User $admin): Pengajuan
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak berwenang meminta revisi pengajuan.');
        }

        $alasanBersih = trim($alasanRevisi);
        if (empty($alasanBersih)) {
            throw ValidationException::withMessages([
                'alasan_revisi' => 'Alasan permintaan revisi wajib diisi secara jelas.',
            ]);
        }

        return DB::transaction(function () use ($pengajuan, $alasanBersih, $admin) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            // Cek apakah ada minimal 1 persyaratan yang ditolak jika layanan memiliki berkas
            if ($locked->layanan->persyaratan->count() > 0) {
                $adaDitolak = $locked->statusPersyaratan()
                    ->where('status', StatusPersyaratan::Ditolak)
                    ->exists();

                if (! $adaDitolak) {
                    throw ValidationException::withMessages([
                        'revisi' => 'Permintaan revisi memerlukan minimal satu berkas persyaratan yang ditandai Ditolak.',
                    ]);
                }
            }

            $statusAwal = $locked->status->value;
            $locked->status = StatusPengajuan::PerluRevisi;
            $locked->alasan_penolakan = $alasanBersih;
            $locked->diproses_oleh = null;
            $locked->diproses_pada = null;
            $locked->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::PerluRevisi->value,
                'pelaku_id' => $admin->id,
                'peran_pelaku' => 'admin_fakultas',
                'aksi' => 'Permintaan Revisi Berkas',
                'catatan' => $alasanBersih,
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'minta_revisi_pengajuan',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'alasan_revisi' => $alasanBersih,
                ],
                $admin
            );

            // Kirim notifikasi lonceng ke pemohon
            $locked->user?->notify(new PerluRevisi($locked, $alasanBersih));

            return $locked;
        });
    }

    /**
     * Tandai pengajuan telah diunggah ulang perbaikannya oleh pemohon.
     */
    public function unggahRevisi(Pengajuan $pengajuan, User $pemohon): Pengajuan
    {
        return DB::transaction(function () use ($pengajuan, $pemohon) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== StatusPengajuan::PerluRevisi) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan tidak sedang dalam status Perlu Revisi.',
                ]);
            }

            // Kembalikan status persyaratan yang ditolak menjadi Menunggu
            $locked->statusPersyaratan()
                ->where('status', StatusPersyaratan::Ditolak)
                ->update(['status' => StatusPersyaratan::Menunggu]);

            $locked->status = StatusPengajuan::Diajukan;
            $locked->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => StatusPengajuan::PerluRevisi->value,
                'status_ke' => StatusPengajuan::Diajukan->value,
                'pelaku_id' => $pemohon->id,
                'peran_pelaku' => 'mahasiswa',
                'aksi' => 'Berkas Diunggah Ulang',
                'catatan' => 'Pemohon telah mengunggah ulang berkas perbaikan dan siap diverifikasi kembali.',
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'unggah_ulang_revisi',
                'pengajuan',
                (string) $locked->id,
                ['nomor_tiket' => $locked->nomor_tiket],
                $pemohon
            );

            // Beritahu Admin Fakultas bahwa berkas telah diperbarui
            $admins = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::AdminFakultas->value))->get();
            foreach ($admins as $adm) {
                $adm->notify(new BerkasDiunggahUlang($locked));
            }

            return $locked;
        });
    }

    /**
     * Setujui permohonan.
     * Prasyarat: Seluruh persyaratan berkas wajib harus berstatus Sesuai.
     */
    public function setujui(Pengajuan $pengajuan, User $penyetuju, ?string $catatan = null): Pengajuan
    {
        if (! $penyetuju->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyetujui pengajuan ini.');
        }

        return DB::transaction(function () use ($pengajuan, $penyetuju, $catatan) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with(['layanan.persyaratan', 'statusPersyaratan'])->where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [StatusPengajuan::DalamVerifikasi, StatusPengajuan::Diajukan], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$locked->status->value}' tidak dapat disetujui.",
                ]);
            }

            // Validasi kelayakan persyaratan wajib
            $syaratWajib = $locked->layanan->persyaratan->where('wajib', true);
            foreach ($syaratWajib as $syarat) {
                $statusItem = $locked->statusPersyaratan->firstWhere('persyaratan_id', $syarat->id);
                if (! $statusItem || $statusItem->status !== StatusPersyaratan::Sesuai) {
                    throw ValidationException::withMessages([
                        'persyaratan' => "Persyaratan wajib '{$syarat->nama_persyaratan}' belum berstatus Sesuai.",
                    ]);
                }
            }

            $statusAwal = $locked->status->value;
            $locked->status = StatusPengajuan::Disetujui;
            $locked->disetujui_oleh = $penyetuju->id;
            $locked->disetujui_pada = now();
            $locked->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::Disetujui->value,
                'pelaku_id' => $penyetuju->id,
                'peran_pelaku' => $penyetuju->perans->first()?->kode ?? 'pejabat',
                'aksi' => 'Pengajuan Disetujui',
                'catatan' => $catatan ?: 'Seluruh persyaratan dinyatakan sesuai dan permohonan telah disetujui untuk diterbitkan.',
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'setujui_pengajuan',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'catatan' => $catatan,
                ],
                $penyetuju
            );

            // Beritahu pemohon
            $locked->user?->notify(new PengajuanDisetujui($locked));

            return $locked;
        });
    }

    /**
     * Tolak pengajuan secara permanen dengan alasan substantif tertulis.
     */
    public function tolak(Pengajuan $pengajuan, string $alasanPenolakan, User $penolak): Pengajuan
    {
        if (! $penolak->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak berwenang menolak permohonan pengajuan.');
        }

        $alasanBersih = trim($alasanPenolakan);
        if (empty($alasanBersih)) {
            throw ValidationException::withMessages([
                'alasan_penolakan' => 'Alasan penolakan pengajuan wajib diisi secara terperinci.',
            ]);
        }

        return DB::transaction(function () use ($pengajuan, $alasanBersih, $penolak) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [StatusPengajuan::Diterbitkan, StatusPengajuan::Ditolak, StatusPengajuan::Dibatalkan], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$locked->status->value}' tidak dapat ditolak.",
                ]);
            }

            $statusAwal = $locked->status->value;
            $locked->status = StatusPengajuan::Ditolak;
            $locked->ditolak_oleh = $penolak->id;
            $locked->ditolak_pada = now();
            $locked->alasan_penolakan = $alasanBersih;
            $locked->diproses_oleh = null;
            $locked->diproses_pada = null;
            $locked->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::Ditolak->value,
                'pelaku_id' => $penolak->id,
                'peran_pelaku' => $penolak->perans->first()?->kode ?? 'pejabat',
                'aksi' => 'Pengajuan Ditolak',
                'catatan' => $alasanBersih,
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'tolak_pengajuan',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'alasan_penolakan' => $alasanBersih,
                ],
                $penolak
            );

            // Beritahu pemohon
            $locked->user?->notify(new PengajuanDitolak($locked, $alasanBersih));

            return $locked;
        });
    }

    /**
     * Tambahkan catatan internal (hanya terlihat oleh internal fakultas).
     */
    public function tambahCatatanInternal(Pengajuan $pengajuan, User $penulis, string $isiCatatan): CatatanInternal
    {
        if (! $penulis->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin, PeranKode::Dosen])) {
            abort(403, 'Anda tidak berwenang menambahkan catatan internal.');
        }

        $isiBersih = trim($isiCatatan);
        if (empty($isiBersih)) {
            throw ValidationException::withMessages([
                'catatan' => 'Isi catatan internal tidak boleh kosong.',
            ]);
        }

        $catatan = CatatanInternal::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $penulis->id,
            'catatan' => $isiBersih,
        ]);

        AuditLog::catat(
            'tambah_catatan_internal',
            'pengajuan',
            (string) $pengajuan->id,
            ['catatan_id' => $catatan->id],
            $penulis
        );

        return $catatan;
    }
}
