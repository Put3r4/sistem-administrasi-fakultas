<?php

namespace Database\Factories;

use App\Models\DetailPeminjamanInventaris;
use App\Models\Inventaris;
use App\Models\PeminjamanInventaris;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DetailPeminjamanInventaris>
 */
class DetailPeminjamanInventarisFactory extends Factory
{
    protected $model = DetailPeminjamanInventaris::class;

    public function definition(): array
    {
        return [
            'peminjaman_id' => PeminjamanInventaris::factory(),
            'inventaris_id' => Inventaris::factory(),
            'jumlah_pinjam' => 1,
            'jumlah_kembali_layak' => 0,
            'jumlah_rusak' => 0,
            'jumlah_hilang' => 0,
            'kondisi_awal' => 'Kondisi baik, segel utuh',
            'kondisi_akhir' => null,
        ];
    }
}
