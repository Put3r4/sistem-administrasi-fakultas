<?php

namespace App\Console\Commands;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Models\AuditLog;
use App\Models\PeminjamanInventaris;
use App\Models\RiwayatPeminjaman;
use App\Models\User;
use App\Notifications\PeminjamanTerlambatPemohon;
use App\Notifications\PeminjamanTerlambatStaf;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CekKeterlambatanPeminjaman extends Command
{
    /**
     * Nama dan signature perintah konsol.
     */
    protected $signature = 'peminjaman:cek-terlambat';

    /**
     * Deskripsi perintah konsol.
     */
    protected $description = 'Periksa peminjaman inventaris yang melewati batas tanggal rencana pengembalian dan tandai sebagai Terlambat.';

    /**
     * Eksekusi perintah konsol.
     */
    public function handle(): int
    {
        $hariIniWita = Carbon::now('Asia/Makassar')->toDateString();
        $this->info("Menjalankan pemeriksaan keterlambatan peminjaman inventaris per {$hariIniWita} WITA...");

        // Ambil peminjaman berstatus Dipinjam yang rencana kembali sudah lewat dari hari ini
        $peminjamanTerlambat = PeminjamanInventaris::with([
            'user',
            'details.inventaris.ruangan.prodis',
        ])
            ->where('status', StatusPeminjamanInventaris::Dipinjam)
            ->whereDate('rencana_kembali', '<', $hariIniWita)
            ->get();

        $jumlahDiproses = 0;

        foreach ($peminjamanTerlambat as $item) {
            DB::transaction(function () use ($item, &$jumlahDiproses) {
                /** @var PeminjamanInventaris|null $locked */
                $locked = PeminjamanInventaris::with([
                    'user',
                    'details.inventaris.ruangan.prodis',
                ])->lockForUpdate()->find($item->id);

                // Idempoten: pastikan status masih Dipinjam (jangan proses ulang yang sudah Terlambat)
                if (! $locked || $locked->status !== StatusPeminjamanInventaris::Dipinjam) {
                    return;
                }

                $statusAwal = $locked->status->value;

                $locked->update([
                    'status' => StatusPeminjamanInventaris::Terlambat,
                ]);

                // 1. Tulis riwayat peminjaman
                RiwayatPeminjaman::catat(
                    jenis: 'inventaris',
                    peminjamanId: $locked->id,
                    dari: $statusAwal,
                    ke: StatusPeminjamanInventaris::Terlambat->value,
                    pelaku: null,
                    catatan: 'Otomasi sistem: masa peminjaman telah melewati batas waktu rencana pengembalian.'
                );

                // 2. Catat audit log
                AuditLog::catat(
                    'otomasi_keterlambatan_inventaris',
                    'peminjaman_inventaris',
                    (string) $locked->id,
                    [
                        'nomor_peminjaman' => $locked->nomor_peminjaman,
                        'rencana_kembali' => $locked->rencana_kembali ? $locked->rencana_kembali->format('Y-m-d') : null,
                    ],
                    null
                );

                // 3. Notifikasi ke pemohon
                if ($locked->user) {
                    $locked->user->notify(new PeminjamanTerlambatPemohon($locked));
                }

                // 4. Notifikasi ke Admin Fakultas aktif & Kepala Lab dalam cakupan
                $stafList = collect();

                // Admin Fakultas
                $admins = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::AdminFakultas->value))
                    ->where('status_akun', StatusAkun::Aktif)
                    ->get();
                $stafList = $stafList->merge($admins);

                // Kepala Lab terkait
                $prodiIds = $locked->details->flatMap(function ($d) {
                    return $d->inventaris?->ruangan?->prodis->pluck('id') ?? collect();
                })->unique()->filter()->values()->toArray();

                if (! empty($prodiIds)) {
                    $kalabs = User::whereHas('jabatanAktif', fn ($q) => $q->where('jenis', JenisJabatan::KepalaLab->value)->whereIn('prodi_id', $prodiIds))
                        ->where('status_akun', StatusAkun::Aktif)
                        ->get();
                    $stafList = $stafList->merge($kalabs);
                }

                foreach ($stafList->unique('id') as $staf) {
                    $staf->notify(new PeminjamanTerlambatStaf($locked));
                }

                $jumlahDiproses++;
            });
        }

        $this->info("Pemeriksaan selesai. Sebanyak {$jumlahDiproses} peminjaman inventaris berhasil ditandai sebagai Terlambat.");

        return Command::SUCCESS;
    }
}
