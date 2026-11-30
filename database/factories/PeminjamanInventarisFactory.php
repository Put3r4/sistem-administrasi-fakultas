<?php

namespace Database\Factories;

use App\Enums\StatusPeminjamanInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeminjamanInventaris>
 */
class PeminjamanInventarisFactory extends Factory
{
    protected $model = PeminjamanInventaris::class;

    public function definition(): array
    {
        return [
            'nomor_peminjaman' => 'PINJAM-B-'.date('Ym').'-'.fake()->unique()->numerify('####'),
            'user_id' => User::factory(),
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'rencana_kembali' => now()->addDays(3)->toDateString(),
            'keperluan' => 'Peminjaman Proyektor dan Toolkit Elektronika untuk Praktikum Mandiri',
            'nama_organisasi' => null,
            'status' => StatusPeminjamanInventaris::Diajukan,
        ];
    }
}
