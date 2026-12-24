<?php

namespace App\Services;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusRelasi;
use App\Models\AuditLog;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Notifications\RelasiDiakhiri;
use App\Notifications\RelasiDikonfirmasi;
use App\Notifications\RelasiDiminta;
use App\Notifications\RelasiDitolak;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RelasiAkademikService
{
    /**
     * Mahasiswa mengajukan relasi akademik kepada dosen.
     */
    public function ajukan(User $mahasiswa, User $dosen, JenisRelasi|string $jenis = JenisRelasi::Pa): RelasiAkademik
    {
        $jenisEnum = $jenis instanceof JenisRelasi ? $jenis : JenisRelasi::from($jenis);

        // Larangan: dosen tidak boleh menjadi relasi bagi dirinya sendiri
        if ((int) $mahasiswa->id === (int) $dosen->id) {
            throw new DomainException('Dosen tidak boleh menjadi relasi akademik untuk dirinya sendiri.');
        }

        // Hanya akun mahasiswa aktif yang dapat mengajukan
        if (! $mahasiswa->punyaPeran(PeranKode::Mahasiswa) || ! $mahasiswa->aksesAktif()) {
            throw new DomainException('Hanya akun mahasiswa aktif yang dapat mengajukan relasi akademik.');
        }

        // Hanya akun dosen aktif dan belum kedaluwarsa yang dapat dituju
        if (! $dosen->punyaPeranDiDb(PeranKode::Dosen) || ! $dosen->aksesAktif()) {
            throw new DomainException('Hanya akun dosen aktif dan belum kedaluwarsa yang dapat dipilih sebagai relasi akademik.');
        }

        // Cek pengajuan yang masih menunggu konfirmasi untuk jenis ini
        $pengajuanMenunggu = RelasiAkademik::where('mahasiswa_id', $mahasiswa->id)
            ->where('jenis', $jenisEnum->value)
            ->where('status', StatusRelasi::MenungguKonfirmasi->value)
            ->first();

        if ($pengajuanMenunggu) {
            if ((int) $pengajuanMenunggu->dosen_id === (int) $dosen->id) {
                throw new DomainException("Pengajuan {$jenisEnum->label()} Anda ke dosen ini masih menunggu konfirmasi.");
            }
            // Batalkan pengajuan lama yang masih menunggu jika mengajukan ke dosen berbeda
            $pengajuanMenunggu->update([
                'status' => StatusRelasi::Ditolak,
                'alasan_penolakan' => 'Dibatalkan otomatis karena mahasiswa mengajukan ke dosen lain.',
            ]);
        }

        return DB::transaction(function () use ($mahasiswa, $dosen, $jenisEnum) {
            $relasi = RelasiAkademik::create([
                'mahasiswa_id' => $mahasiswa->id,
                'dosen_id' => $dosen->id,
                'jenis' => $jenisEnum,
                'status' => StatusRelasi::MenungguKonfirmasi,
                'diajukan_oleh' => $mahasiswa->id,
            ]);

            // Kirim notifikasi RelasiDiminta ke dosen
            $dosen->notify(new RelasiDiminta($mahasiswa, $relasi));

            // Tulis audit log
            AuditLog::catat(
                aksi: 'ajukan_relasi',
                objekTipe: RelasiAkademik::class,
                objekId: (string) $relasi->id,
                data: [
                    'mahasiswa_id' => $mahasiswa->id,
                    'dosen_id' => $dosen->id,
                    'jenis' => $jenisEnum->value,
                ],
                pelaku: $mahasiswa
            );

            return $relasi;
        });
    }

    /**
     * Dosen target mengonfirmasi pengajuan relasi akademik.
     */
    public function konfirmasi(RelasiAkademik $relasi, ?User $dosen = null): RelasiAkademik
    {
        $dosen = $dosen ?? auth()->user();

        if ($dosen && (int) $dosen->id !== (int) $relasi->dosen_id) {
            throw new DomainException('Hanya dosen yang dituju yang dapat mengonfirmasi pengajuan ini.');
        }

        return DB::transaction(function () use ($relasi, $dosen) {
            $jenisValue = $relasi->jenis instanceof JenisRelasi ? $relasi->jenis->value : (string) $relasi->jenis;

            // Bila mahasiswa sudah punya relasi aktif jenis yang sama, relasi lama diakhiri otomatis dalam transaksi yang sama
            $relasiLamaAktif = RelasiAkademik::where('mahasiswa_id', $relasi->mahasiswa_id)
                ->where('jenis', $jenisValue)
                ->where('status', StatusRelasi::Dikonfirmasi->value)
                ->where('id', '!=', $relasi->id)
                ->where(function ($q) {
                    $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
                })
                ->get();

            foreach ($relasiLamaAktif as $relasiLama) {
                $relasiLama->update([
                    'status' => StatusRelasi::Berakhir,
                    'berakhir' => now()->toDateString(),
                ]);

                AuditLog::catat(
                    aksi: 'akhiri_relasi_otomatis',
                    objekTipe: RelasiAkademik::class,
                    objekId: (string) $relasiLama->id,
                    data: [
                        'mahasiswa_id' => $relasiLama->mahasiswa_id,
                        'dosen_id' => $relasiLama->dosen_id,
                        'jenis' => $jenisValue,
                        'keterangan' => 'Diakhiri otomatis karena ada relasi baru yang dikonfirmasi',
                    ],
                    pelaku: $dosen
                );
            }

            $relasi->update([
                'status' => StatusRelasi::Dikonfirmasi,
                'dikonfirmasi_pada' => now(),
                'mulai' => now()->toDateString(),
                'berakhir' => null,
            ]);

            // Kirim notifikasi RelasiDikonfirmasi ke mahasiswa
            if ($relasi->mahasiswa) {
                $relasi->mahasiswa->notify(new RelasiDikonfirmasi($relasi));
            }

            AuditLog::catat(
                aksi: 'konfirmasi_relasi',
                objekTipe: RelasiAkademik::class,
                objekId: (string) $relasi->id,
                data: [
                    'mahasiswa_id' => $relasi->mahasiswa_id,
                    'dosen_id' => $relasi->dosen_id,
                    'jenis' => $jenisValue,
                ],
                pelaku: $dosen
            );

            return $relasi->fresh();
        });
    }

    /**
     * Dosen menolak pengajuan relasi dengan alasan wajib.
     */
    public function tolak(RelasiAkademik $relasi, string $alasan, ?User $dosen = null): RelasiAkademik
    {
        $dosen = $dosen ?? auth()->user();

        if ($dosen && (int) $dosen->id !== (int) $relasi->dosen_id) {
            throw new DomainException('Hanya dosen yang dituju yang dapat menolak pengajuan ini.');
        }

        if (trim($alasan) === '') {
            throw new InvalidArgumentException('Alasan penolakan pengajuan relasi wajib diisi.');
        }

        return DB::transaction(function () use ($relasi, $alasan, $dosen) {
            $relasi->update([
                'status' => StatusRelasi::Ditolak,
                'alasan_penolakan' => $alasan,
            ]);

            // Kirim notifikasi RelasiDitolak ke mahasiswa
            if ($relasi->mahasiswa) {
                $relasi->mahasiswa->notify(new RelasiDitolak($relasi, $alasan));
            }

            AuditLog::catat(
                aksi: 'tolak_relasi',
                objekTipe: RelasiAkademik::class,
                objekId: (string) $relasi->id,
                data: [
                    'mahasiswa_id' => $relasi->mahasiswa_id,
                    'dosen_id' => $relasi->dosen_id,
                    'alasan' => $alasan,
                ],
                pelaku: $dosen
            );

            return $relasi->fresh();
        });
    }

    /**
     * Mengakhiri relasi akademik aktif dengan alasan wajib.
     */
    public function akhiri(RelasiAkademik $relasi, string $alasan, ?User $pelaku = null): RelasiAkademik
    {
        $pelaku = $pelaku ?? auth()->user();

        if (trim($alasan) === '') {
            throw new InvalidArgumentException('Alasan pengakhiran relasi bimbingan wajib diisi.');
        }

        return DB::transaction(function () use ($relasi, $alasan, $pelaku) {
            $relasi->update([
                'status' => StatusRelasi::Berakhir,
                'berakhir' => now()->toDateString(),
            ]);

            // Kirim notifikasi RelasiDiakhiri ke pihak lain
            $targetNotifikasi = null;
            if ($pelaku && (int) $pelaku->id === (int) $relasi->dosen_id) {
                $targetNotifikasi = $relasi->mahasiswa;
            } elseif ($pelaku && (int) $pelaku->id === (int) $relasi->mahasiswa_id) {
                $targetNotifikasi = $relasi->dosen;
            } else {
                if ($relasi->mahasiswa) {
                    $relasi->mahasiswa->notify(new RelasiDiakhiri($relasi, $alasan, $pelaku));
                }
                if ($relasi->dosen) {
                    $relasi->dosen->notify(new RelasiDiakhiri($relasi, $alasan, $pelaku));
                }
            }

            if ($targetNotifikasi) {
                $targetNotifikasi->notify(new RelasiDiakhiri($relasi, $alasan, $pelaku));
            }

            AuditLog::catat(
                aksi: 'akhiri_relasi',
                objekTipe: RelasiAkademik::class,
                objekId: (string) $relasi->id,
                data: [
                    'mahasiswa_id' => $relasi->mahasiswa_id,
                    'dosen_id' => $relasi->dosen_id,
                    'alasan' => $alasan,
                ],
                pelaku: $pelaku
            );

            return $relasi->fresh();
        });
    }

    /**
     * Super Admin menetapkan atau mengubah relasi langsung (override) dengan alasan wajib.
     */
    public function override(
        User $mahasiswa,
        User $dosen,
        JenisRelasi|string $jenis,
        string $alasan,
        ?User $pelaku = null
    ): RelasiAkademik {
        $pelaku = $pelaku ?? auth()->user();
        $jenisEnum = $jenis instanceof JenisRelasi ? $jenis : JenisRelasi::from($jenis);

        if ((int) $mahasiswa->id === (int) $dosen->id) {
            throw new DomainException('Dosen tidak boleh menjadi relasi akademik untuk dirinya sendiri.');
        }

        if (! $mahasiswa->punyaPeranDiDb(PeranKode::Mahasiswa) || ! $mahasiswa->aksesAktif()) {
            throw new DomainException('Hanya akun mahasiswa aktif yang dapat ditetapkan relasi akademik.');
        }

        if (! $dosen->punyaPeranDiDb(PeranKode::Dosen) || ! $dosen->aksesAktif()) {
            throw new DomainException('Hanya akun dosen aktif dan belum kedaluwarsa yang dapat dituju.');
        }

        if (trim($alasan) === '') {
            throw new InvalidArgumentException('Alasan penetapan override relasi wajib diisi.');
        }

        return DB::transaction(function () use ($mahasiswa, $dosen, $jenisEnum, $alasan, $pelaku) {
            // Akhiri relasi aktif lama jika ada
            RelasiAkademik::where('mahasiswa_id', $mahasiswa->id)
                ->where('jenis', $jenisEnum->value)
                ->where('status', StatusRelasi::Dikonfirmasi->value)
                ->where(function ($q) {
                    $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
                })
                ->update([
                    'status' => StatusRelasi::Berakhir,
                    'berakhir' => now()->toDateString(),
                ]);

            $relasiBaru = RelasiAkademik::create([
                'mahasiswa_id' => $mahasiswa->id,
                'dosen_id' => $dosen->id,
                'jenis' => $jenisEnum,
                'status' => StatusRelasi::Dikonfirmasi,
                'diajukan_oleh' => $pelaku?->id ?? auth()->id(),
                'dikonfirmasi_pada' => now(),
                'mulai' => now()->toDateString(),
                'berakhir' => null,
            ]);

            // Dosen yang dituju dan mahasiswa tetap menerima notifikasi
            $dosen->notify(new RelasiDiminta($mahasiswa, $relasiBaru));
            $mahasiswa->notify(new RelasiDikonfirmasi($relasiBaru));

            AuditLog::catat(
                aksi: 'override_relasi',
                objekTipe: RelasiAkademik::class,
                objekId: (string) $relasiBaru->id,
                data: [
                    'alasan' => $alasan,
                    'mahasiswa_id' => $mahasiswa->id,
                    'dosen_id' => $dosen->id,
                    'jenis' => $jenisEnum->value,
                    'tindakan' => 'override_super_admin',
                ],
                pelaku: $pelaku
            );

            return $relasiBaru;
        });
    }

    /**
     * Ambil Dosen PA aktif (dikonfirmasi) milik mahasiswa, atau null bila belum ada relasi.
     */
    public function dosenPaAktifMahasiswa(User $mahasiswa): ?User
    {
        $relasi = RelasiAkademik::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('jenis', JenisRelasi::Pa->value)
            ->aktif()
            ->whereHas('dosen', fn ($q) => $q->aktifUntukPilihan())
            ->with('dosen.profilDosen')
            ->first();

        return $relasi?->dosen;
    }

    /**
     * Ambil permintaan relasi Dosen PA yang masih menunggu konfirmasi dosen.
     */
    public function relasiPaMenungguMahasiswa(User $mahasiswa): ?RelasiAkademik
    {
        return RelasiAkademik::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('jenis', JenisRelasi::Pa->value)
            ->where('status', StatusRelasi::MenungguKonfirmasi->value)
            ->with('dosen.profilDosen')
            ->first();
    }

    /**
     * Method Pembaca: apakah dosen tertentu adalah Dosen PA aktif dari mahasiswa.
     */
    public function apakahDosenPaDari(User $dosen, User $mahasiswa): bool
    {
        return RelasiAkademik::where('mahasiswa_id', $mahasiswa->id)
            ->where('dosen_id', $dosen->id)
            ->where('jenis', JenisRelasi::Pa->value)
            ->where('status', StatusRelasi::Dikonfirmasi->value)
            ->where(function ($q) {
                $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
            })
            ->exists();
    }

    /**
     * Method Pembaca: apakah dosen tertentu adalah Pembimbing aktif dari mahasiswa.
     */
    public function apakahPembimbingDari(User $dosen, User $mahasiswa, JenisRelasi|string|null $jenis = null): bool
    {
        $query = RelasiAkademik::where('mahasiswa_id', $mahasiswa->id)
            ->where('dosen_id', $dosen->id)
            ->where('status', StatusRelasi::Dikonfirmasi->value)
            ->where(function ($q) {
                $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
            });

        if ($jenis !== null) {
            $jenisVal = $jenis instanceof JenisRelasi ? $jenis->value : (string) $jenis;
            if ($jenisVal === 'pembimbing') {
                $query->whereIn('jenis', [JenisRelasi::Pembimbing1->value, JenisRelasi::Pembimbing2->value]);
            } else {
                $query->where('jenis', $jenisVal);
            }
        } else {
            $query->whereIn('jenis', [JenisRelasi::Pembimbing1->value, JenisRelasi::Pembimbing2->value]);
        }

        return $query->exists();
    }

    /**
     * Method Pembaca: apakah dosen tertentu adalah Kaprodi aktif dari program studi mahasiswa.
     */
    public function apakahKaprodiDari(User $dosen, User $mahasiswa): bool
    {
        $prodiId = $mahasiswa->profilMahasiswa?->prodi_id;
        if (! $prodiId) {
            return false;
        }

        return $dosen->punyaJabatan(JenisJabatan::Kaprodi, $prodiId);
    }
}
