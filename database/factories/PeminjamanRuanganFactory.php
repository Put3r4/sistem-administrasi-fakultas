<?php

namespace Database\Factories;

use App\Enums\StatusPeminjamanRuangan;
use App\Models\PeminjamanRuangan;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeminjamanRuangan>
 */
class PeminjamanRuanganFactory extends Factory
{
    protected $model = PeminjamanRuangan::class;

    public function definition(): array
    {
        $tanggal = now()->addDays(2)->toDateString();

        return [
            'nomor_peminjaman' => 'PINJAM-R-'.date('Ym').'-'.fake()->unique()->numerify('####'),
            'user_id' => User::factory(),
            'ruangan_id' => Ruangan::factory(),
            'tanggal_pinjam' => $tanggal,
            'tanggal_selesai' => $tanggal,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Kegiatan Workshop Pemrograman Web Mahasiswa FRS',
            'nama_organisasi' => 'Himpunan Mahasiswa Informatika (HMTI)',
            'jumlah_peserta' => 35,
            'status' => StatusPeminjamanRuangan::Diajukan,
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (PeminjamanRuangan $peminjaman): void {
            if ($peminjaman->tanggal_selesai === null && $peminjaman->tanggal_pinjam !== null) {
                $peminjaman->tanggal_selesai = $peminjaman->tanggal_pinjam;
            }
        });
    }
}
