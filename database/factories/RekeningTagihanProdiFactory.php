<?php

namespace Database\Factories;

use App\Models\Prodi;
use App\Models\RekeningTagihanProdi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RekeningTagihanProdi>
 */
class RekeningTagihanProdiFactory extends Factory
{
    protected $model = RekeningTagihanProdi::class;

    public function definition(): array
    {
        return [
            'prodi_id' => Prodi::factory(),
            'nama_bank' => fake()->randomElement(['Bank Mandiri', 'BRI', 'BNI', 'BSI']),
            'nomor_rekening' => fake()->numerify('###-##-#######-#'),
            'atas_nama_rekening' => 'Laboratorium '.fake()->words(2, true),
            'catatan_pembayaran' => null,
            'aktif' => true,
        ];
    }
}
