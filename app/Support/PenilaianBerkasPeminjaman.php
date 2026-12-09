<?php

namespace App\Support;

use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class PenilaianBerkasPeminjaman
{
    public const STATUS_SESUAI = 'sesuai';

    public const STATUS_REVISI = 'revisi';

    /** Berkas tidak ditandai revisi saat dikembalikan — tetap utuh, tidak perlu diganti. */
    public const STATUS_TETAP = 'tetap';

    /** Arsip penilaian setelah pemohon mengirim ulang (berkas lama tetap bisa dibuka). */
    public const STATUS_DIKEMBALIKAN = 'dikembalikan';

    /**
     * Daftar slot berkas yang tersedia pada peminjaman (hanya yang sudah diunggah).
     *
     * @return list<array{kunci: string, label: string, berkas_id: int}>
     */
    public static function slotTersedia(PeminjamanRuangan|PeminjamanInventaris $peminjaman): array
    {
        $slots = [];

        if ($peminjaman->surat_pengantar_berkas_id) {
            $slots[] = [
                'kunci' => 'surat_pengantar',
                'label' => self::labelKunci('surat_pengantar', $peminjaman),
                'berkas_id' => (int) $peminjaman->surat_pengantar_berkas_id,
            ];
        }

        // Selfie pengajuan inventaris ikut diverifikasi saat Setujui.
        // Selfie mulai/selesai ruangan dan selfie pengembalian inventaris tidak mengunci setujui.
        if ($peminjaman instanceof PeminjamanInventaris && $peminjaman->selfie_mulai_berkas_id) {
            $slots[] = [
                'kunci' => 'selfie_mulai',
                'label' => self::labelKunci('selfie_mulai', $peminjaman),
                'berkas_id' => (int) $peminjaman->selfie_mulai_berkas_id,
            ];
        }

        if ($peminjaman instanceof PeminjamanInventaris && $peminjaman->selfie_selesai_berkas_id) {
            $slots[] = [
                'kunci' => 'selfie_selesai',
                'label' => self::labelKunci('selfie_selesai', $peminjaman),
                'berkas_id' => (int) $peminjaman->selfie_selesai_berkas_id,
            ];
        }

        if ($peminjaman instanceof PeminjamanRuangan && $peminjaman->selfie_selesai_berkas_id) {
            $slots[] = [
                'kunci' => 'selfie_selesai',
                'label' => self::labelKunci('selfie_selesai', $peminjaman),
                'berkas_id' => (int) $peminjaman->selfie_selesai_berkas_id,
            ];
        }

        return $slots;
    }

    /**
     * Slot tampilan penilaian: gabungan berkas aktif + berkas dari riwayat penilaian (tetap/dikembalikan).
     *
     * @return list<array{kunci: string, label: string, berkas_id: int}>
     */
    public static function slotUntukTampilan(PeminjamanRuangan|PeminjamanInventaris $peminjaman): array
    {
        $byKunci = collect(self::slotTersedia($peminjaman))->keyBy('kunci');
        $penilaian = is_array($peminjaman->penilaian_berkas) ? $peminjaman->penilaian_berkas : [];

        foreach ($penilaian as $kunci => $item) {
            if (! is_array($item) || empty($item['berkas_id'])) {
                continue;
            }

            $kunci = (string) $kunci;
            if ($byKunci->has($kunci)) {
                continue;
            }

            $byKunci[$kunci] = [
                'kunci' => $kunci,
                'label' => self::labelKunci($kunci, $peminjaman),
                'berkas_id' => (int) $item['berkas_id'],
            ];
        }

        return $byKunci->values()->all();
    }

    public static function labelKunci(string $kunci, PeminjamanRuangan|PeminjamanInventaris $peminjaman): string
    {
        $adalahInventaris = $peminjaman instanceof PeminjamanInventaris;

        return match ($kunci) {
            'surat_pengantar' => 'Surat Pengantar Kegiatan',
            'selfie_mulai' => $adalahInventaris ? 'Swafoto Pengajuan' : 'Swafoto Mulai Penggunaan',
            'selfie_selesai' => $adalahInventaris ? 'Swafoto Pengembalian' : 'Swafoto Selesai Penggunaan',
            default => str_replace('_', ' ', ucfirst($kunci)),
        };
    }

    /**
     * @param  array<string, mixed>|null  $penilaian
     * @return array{status: string, catatan: ?string, dinilai_oleh: ?int, dinilai_pada: ?string}|null
     */
    public static function ambilSlot(?array $penilaian, string $kunci): ?array
    {
        $item = $penilaian[$kunci] ?? null;

        return is_array($item) ? $item : null;
    }

    /**
     * Legacy: sebelumnya mewajibkan penilaian Sesuai per slot sebelum setujui.
     * Kini setujui otomatis menandai semua slot Sesuai; helper tetap ada untuk kompatibilitas tes.
     */
    public static function siapDisetujui(PeminjamanRuangan|PeminjamanInventaris $peminjaman): bool
    {
        return true;
    }

    /**
     * Tandai seluruh slot berkas terunggah sebagai Sesuai (dipanggil saat Setujui).
     *
     * @return array<string, array{status: string, catatan: ?string, dinilai_oleh: int, dinilai_pada: string}>
     */
    public static function tandaiSemuaSesuai(PeminjamanRuangan|PeminjamanInventaris $peminjaman, User $petugas): array
    {
        $penilaian = is_array($peminjaman->penilaian_berkas) ? $peminjaman->penilaian_berkas : [];

        foreach (self::slotTersedia($peminjaman) as $slot) {
            $penilaian = self::gabungPenilaian(
                $penilaian,
                $slot['kunci'],
                self::STATUS_SESUAI,
                null,
                $petugas
            );
        }

        return $penilaian;
    }

    /**
     * Hapus tanda penilaian pada satu slot (untuk membatalkan Revisi Berkas).
     *
     * @param  array<string, mixed>|null  $penilaianLama
     * @return array<string, mixed>
     */
    public static function hapusPenilaianSlot(?array $penilaianLama, string $kunci): array
    {
        $penilaian = is_array($penilaianLama) ? $penilaianLama : [];
        unset($penilaian[$kunci]);

        return $penilaian;
    }

    /**
     * Validasi sebelum kembalikan revisi: jika ada berkas terunggah, wajib minimal satu bertanda revisi.
     *
     * @throws ValidationException
     */
    public static function pastikanSiapDikembalikanRevisi(PeminjamanRuangan|PeminjamanInventaris $peminjaman): void
    {
        $slots = self::slotTersedia($peminjaman);
        if ($slots === []) {
            return;
        }

        $penilaian = is_array($peminjaman->penilaian_berkas) ? $peminjaman->penilaian_berkas : [];
        if (! self::adaYangPerluRevisi($penilaian)) {
            throw ValidationException::withMessages([
                'penilaian_berkas' => 'Tandai minimal satu berkas sebagai Revisi Berkas (dengan catatan) sebelum mengembalikan ke pemohon.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>|null  $penilaian
     */
    public static function adaYangPerluRevisi(?array $penilaian): bool
    {
        if (! is_array($penilaian)) {
            return false;
        }

        foreach ($penilaian as $item) {
            if (is_array($item) && ($item['status'] ?? null) === self::STATUS_REVISI) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>|null  $penilaian
     */
    public static function ringkasCatatanRevisi(?array $penilaian, PeminjamanRuangan|PeminjamanInventaris $peminjaman): string
    {
        $labelMap = collect(self::slotTersedia($peminjaman))->pluck('label', 'kunci');
        $baris = [];

        foreach ((array) $penilaian as $kunci => $item) {
            if (! is_array($item) || ($item['status'] ?? null) !== self::STATUS_REVISI) {
                continue;
            }
            $label = $labelMap[$kunci] ?? (string) $kunci;
            $catatan = trim((string) ($item['catatan'] ?? ''));
            $baris[] = $catatan !== '' ? "{$label}: {$catatan}" : "{$label}: perlu diperbaiki.";
        }

        if ($baris === []) {
            return 'Mohon perbaiki berkas peminjaman sesuai catatan verifikator.';
        }

        return "Mohon perbaiki berkas berikut:\n".collect($baris)->values()->map(fn ($b, $i) => ($i + 1).'. '.$b)->implode("\n");
    }

    /**
     * @return array<string, array{status: string, catatan: ?string, dinilai_oleh: int, dinilai_pada: string, berkas_id?: ?int}>
     */
    public static function gabungPenilaian(
        ?array $penilaianLama,
        string $kunci,
        string $status,
        ?string $catatan,
        User $petugas,
        ?int $berkasId = null
    ): array {
        $penilaian = is_array($penilaianLama) ? $penilaianLama : [];
        $penilaian[$kunci] = [
            'status' => $status,
            'catatan' => in_array($status, [self::STATUS_REVISI, self::STATUS_DIKEMBALIKAN], true)
                ? (trim((string) $catatan) ?: null)
                : null,
            'dinilai_oleh' => $petugas->id,
            'dinilai_pada' => now()->toIso8601String(),
            'berkas_id' => $berkasId,
        ];

        return $penilaian;
    }

    /**
     * Saat kembalikan revisi: kunci seluruh slot — yang bertanda revisi tetap revisi,
     * berkas lain ditandai tetap (tidak direvisi / tidak dikembalikan) agar tetap tampil utuh.
     *
     * @return array<string, array{status: string, catatan: ?string, dinilai_oleh: ?int, dinilai_pada: string, berkas_id: ?int}>
     */
    public static function kunciBerkasSaatKembalikan(
        PeminjamanRuangan|PeminjamanInventaris $peminjaman,
        ?User $petugas = null
    ): array {
        $penilaian = is_array($peminjaman->penilaian_berkas) ? $peminjaman->penilaian_berkas : [];
        $sekarang = now()->toIso8601String();

        foreach (self::slotTersedia($peminjaman) as $slot) {
            $kunci = $slot['kunci'];
            $berkasId = (int) $slot['berkas_id'];
            $item = self::ambilSlot($penilaian, $kunci);

            if (($item['status'] ?? null) === self::STATUS_REVISI) {
                $penilaian[$kunci] = [
                    'status' => self::STATUS_REVISI,
                    'catatan' => $item['catatan'] ?? null,
                    'dinilai_oleh' => $item['dinilai_oleh'] ?? $petugas?->id,
                    'dinilai_pada' => $item['dinilai_pada'] ?? $sekarang,
                    'berkas_id' => isset($item['berkas_id']) ? (int) $item['berkas_id'] : $berkasId,
                ];

                continue;
            }

            $penilaian[$kunci] = [
                'status' => self::STATUS_TETAP,
                'catatan' => null,
                'dinilai_oleh' => $petugas?->id ?? ($item['dinilai_oleh'] ?? null),
                'dinilai_pada' => $sekarang,
                'berkas_id' => $berkasId,
            ];
        }

        return $penilaian;
    }

    /**
     * Saat pemohon kirim ulang: arsipkan tanda revisi (tetap tampil) tanpa menghapus riwayat berkas.
     * Slot "tetap" (tidak direvisi) dipertahankan apa adanya.
     *
     * @param  array<string, mixed>|null  $penilaianLama
     * @return array<string, mixed>
     */
    public static function arsipkanSetelahKirimUlang(
        ?array $penilaianLama,
        PeminjamanRuangan|PeminjamanInventaris $peminjaman
    ): array {
        $penilaian = is_array($penilaianLama) ? $penilaianLama : [];
        $slotMap = collect(self::slotTersedia($peminjaman))->keyBy('kunci');

        foreach ($penilaian as $kunci => $item) {
            if (! is_array($item)) {
                continue;
            }

            $status = $item['status'] ?? null;

            if ($status === self::STATUS_REVISI) {
                $berkasId = $item['berkas_id'] ?? ($slotMap[$kunci]['berkas_id'] ?? null);
                $penilaian[$kunci] = [
                    'status' => self::STATUS_DIKEMBALIKAN,
                    'catatan' => $item['catatan'] ?? null,
                    'dinilai_oleh' => $item['dinilai_oleh'] ?? null,
                    'dinilai_pada' => $item['dinilai_pada'] ?? now()->toIso8601String(),
                    'berkas_id' => $berkasId ? (int) $berkasId : null,
                ];

                continue;
            }

            if ($status === self::STATUS_TETAP) {
                $berkasId = $item['berkas_id'] ?? ($slotMap[$kunci]['berkas_id'] ?? null);
                $penilaian[$kunci] = [
                    'status' => self::STATUS_TETAP,
                    'catatan' => null,
                    'dinilai_oleh' => $item['dinilai_oleh'] ?? null,
                    'dinilai_pada' => $item['dinilai_pada'] ?? now()->toIso8601String(),
                    'berkas_id' => $berkasId ? (int) $berkasId : null,
                ];
            }
        }

        return $penilaian;
    }
}
