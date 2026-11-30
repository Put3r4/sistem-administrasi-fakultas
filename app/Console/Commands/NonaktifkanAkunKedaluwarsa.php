<?php

namespace App\Console\Commands;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Console\Command;

class NonaktifkanAkunKedaluwarsa extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'frs:nonaktifkan-akun-kedaluwarsa';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Nonaktifkan akun pengguna aktif yang telah melampaui tanggal masa berlaku (berlaku_hingga).';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Memeriksa akun pengguna yang telah kedaluwarsa...');

        // Cari akun yang statusnya aktif, memiliki berlaku_hingga di masa lalu, dan bukan Super Admin
        $akunKedaluwarsa = User::where('status_akun', StatusAkun::Aktif->value)
            ->whereNotNull('berlaku_hingga')
            ->where('berlaku_hingga', '<', now()->toDateString())
            ->whereDoesntHave('perans', fn ($q) => $q->where('kode', PeranKode::SuperAdmin->value))
            ->get();

        $jumlah = $akunKedaluwarsa->count();

        if ($jumlah === 0) {
            $this->info('Tidak ada akun kedaluwarsa yang perlu dinonaktifkan.');

            return self::SUCCESS;
        }

        foreach ($akunKedaluwarsa as $user) {
            $user->update([
                'status_akun' => StatusAkun::Nonaktif->value,
            ]);

            AuditLog::catat(
                aksi: 'akun_kedaluwarsa',
                objekTipe: 'User',
                objekId: (string) $user->id,
                data: [
                    'alasan' => 'Masa berlaku akun telah berakhir via perintah otomatis sistem.',
                    'berlaku_hingga' => $user->berlaku_hingga?->toDateString(),
                ],
                pelaku: null
            );

            $this->line("- Akun #{$user->id} ({$user->nama} / {$user->email}) berhasil dinonaktifkan.");
        }

        $this->info("Total {$jumlah} akun kedaluwarsa berhasil dinonaktifkan.");

        return self::SUCCESS;
    }
}
