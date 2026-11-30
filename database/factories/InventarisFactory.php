<?php

namespace Database\Factories;

use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\Ruangan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Inventaris>
 */
class InventarisFactory extends Factory
{
    protected $model = Inventaris::class;

    public function definition(): array
    {
        $total = fake()->numberBetween(5, 50);

        return [
            'kode' => 'INV-'.strtoupper(fake()->unique()->bothify('??-####')),
            'nama' => fake()->words(3, true),
            'kategori_id' => KategoriInventaris::factory(),
            'ruangan_id' => Ruangan::factory(),
            'total' => $total,
            'tersedia' => fake()->numberBetween(0, $total),
            'aktif' => true,
        ];
    }
}
