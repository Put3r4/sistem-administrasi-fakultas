<?php

namespace App\Console\Commands;

use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Pengajuan;
use App\Services\PengaturanService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BersihkanRetensiKedaluwarsaCommand extends Command
{
    /**
     * Nama dan tanda tangan perintah console.
     *
     * @var string
     */
    protected $signature = 'frs:bersihkan-retensi-kedaluwarsa
        {--hari-berkas= : Override masa tenggang retensi berkas fisik pengajuan/dokumen dibatalkan (hari)}
        {--hari-draf= : Override batas usia draf terbengkalai untuk dihapus penuh (hari)}';

    /**
     * Deskripsi perintah console.
     *
     * @var string
     */
    protected $description = 'Pangkas file fisik berkas/PDF kedaluwarsa setelah masa tenggang (menjaga metadata QR & audit) dan hapus penuh draf terbengkalai.';

    /**
     * Eksekusi perintah console.
     */
    public function handle(PengaturanService $pengaturanService): int
    {
        $hariBerkas = $this->option('hari-berkas') !== null
            ? max(1, (int) $this->option('hari-berkas'))
            : $pengaturanService->retensiBerkasKedaluwarsaHari();
        $hariDraf = $this->option('hari-draf') !== null
            ? max(1, (int) $this->option('hari-draf'))
            : $pengaturanService->retensiDrafHari();

        $batasBerkas = now()->subDays($hariBerkas);
        $batasDraf = now()->subDays($hariDraf);
        $disk = Storage::disk('local');

        $jumlahBerkasDipangkas = 0;
        $jumlahPdfDokumenDipangkas = 0;
        $jumlahDrafDihapus = 0;

        // 1. Pangkas file fisik berkas lampiran dari pengajuan yang telah Dibatalkan melewati masa tenggang
        $berkasDibatalkan = Berkas::query()
            ->whereNull('dihapus_retensi_pada')
            ->whereNotNull('pengajuan_id')
            ->whereHas('pengajuan', function ($query) use ($batasBerkas): void {
                $query->where('status', StatusPengajuan::Dibatalkan->value)
                    ->where('updated_at', '<=', $batasBerkas);
            })
            ->get();

        foreach ($berkasDibatalkan as $berkas) {
            // Pastikan tidak menghapus berkas fisik yang masih dirujuk oleh BerkasProfil akun (mis. KTM otomatis)
            $dirujukProfil = $berkas->berkasProfil()->exists()
                || ! empty($berkas->metadata['otomatis_ktm_profil']);

            if (! $dirujukProfil && filled($berkas->path_privat) && $disk->exists($berkas->path_privat)) {
                $disk->delete($berkas->path_privat);
            }

            $berkas->aktif = false;
            $berkas->dihapus_retensi_pada = now();
            $berkas->save();
            $jumlahBerkasDipangkas++;
        }

        // 2. Pangkas file PDF fisik dari Dokumen berstatus Dibatalkan melewati masa tenggang
        // Metadata baris dokumen (token_qr, nomor_surat, status=Dibatalkan, alasan_pembatalan) TETAP DIPERTAHANKAN.
        $dokumenDibatalkan = Dokumen::query()
            ->where('status', StatusDokumen::Dibatalkan->value)
            ->whereNull('berkas_dihapus_retensi_pada')
            ->where(function ($query) use ($batasBerkas): void {
                $query->where('dibatalkan_pada', '<=', $batasBerkas)
                    ->orWhere(function ($sub) use ($batasBerkas): void {
                        $sub->whereNull('dibatalkan_pada')
                            ->where('updated_at', '<=', $batasBerkas);
                    });
            })
            ->get();

        foreach ($dokumenDibatalkan as $dokumen) {
            if (filled($dokumen->path_berkas) && $disk->exists($dokumen->path_berkas)) {
                $disk->delete($dokumen->path_berkas);
            }

            $dokumen->berkas_dihapus_retensi_pada = now();
            $dokumen->save();
            $jumlahPdfDokumenDipangkas++;
        }

        // 3. Hapus penuh Draf terbengkalai (belum pernah diajukan, tanpa nomor tiket & tanpa dokumen) melewati batas usia draf
        $drafLama = Pengajuan::with(['berkas', 'yudisium'])
            ->where('status', StatusPengajuan::Draf->value)
            ->whereNull('nomor_tiket')
            ->where('updated_at', '<=', $batasDraf)
            ->whereDoesntHave('dokumen')
            ->get();

        foreach ($drafLama as $draf) {
            // Jangan hapus draf yudisium yang sedang dalam proses verifikasi PA / Kaprodi
            $tahapYud = $draf->yudisium?->tahap instanceof TahapYudisium
                ? $draf->yudisium->tahap->value
                : (string) ($draf->yudisium?->tahap ?? '');
            if ($draf->yudisium !== null && $tahapYud !== '' && $tahapYud !== TahapYudisium::Persiapan->value) {
                continue;
            }

            DB::transaction(function () use ($draf, $disk): void {
                foreach ($draf->berkas as $berkasDraf) {
                    $dirujukProfil = $berkasDraf->berkasProfil()->exists()
                        || ! empty($berkasDraf->metadata['otomatis_ktm_profil']);
                    if (! $dirujukProfil && filled($berkasDraf->path_privat) && $disk->exists($berkasDraf->path_privat)) {
                        $disk->delete($berkasDraf->path_privat);
                    }
                    $berkasDraf->delete();
                }

                $draf->delete();
            });

            $jumlahDrafDihapus++;
        }

        if ($jumlahBerkasDipangkas > 0 || $jumlahPdfDokumenDipangkas > 0 || $jumlahDrafDihapus > 0) {
            AuditLog::catat(
                'bersihkan_retensi_kedaluwarsa',
                'sistem',
                'retensi',
                [
                    'hari_berkas' => $hariBerkas,
                    'hari_draf' => $hariDraf,
                    'berkas_dipangkas' => $jumlahBerkasDipangkas,
                    'pdf_dokumen_dipangkas' => $jumlahPdfDokumenDipangkas,
                    'draf_dihapus' => $jumlahDrafDihapus,
                ]
            );
        }

        $this->info("Pembersihan retensi selesai. Berkas fisik dipangkas: {$jumlahBerkasDipangkas}, PDF dokumen batal dipangkas: {$jumlahPdfDokumenDipangkas}, draf terbengkalai dihapus penuh: {$jumlahDrafDihapus}.");

        return self::SUCCESS;
    }
}
