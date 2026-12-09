<?php

namespace Database\Factories;

use App\Enums\KategoriTagihan;
use App\Models\MasterItemTagihan;
use App\Models\Prodi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MasterItemTagihan>
 */
class MasterItemTagihanFactory extends Factory
{
    protected $model = MasterItemTagihan::class;

    public function definition(): array
    {
        return [
            'prodi_id' => Prodi::factory(),
            'kategori' => KategoriTagihan::Praktikum,
            'nama_item' => 'Praktikum '.fake()->words(2, true),
            'nominal_default' => fake()->randomElement([25000, 50000, 75000, 100000]),
            'urutan' => 1,
            'aktif' => true,
        ];
    }
}
