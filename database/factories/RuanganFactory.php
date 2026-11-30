<?php

namespace Database\Factories;

use App\Enums\JenisRuangan;
use App\Models\Ruangan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ruangan>
 */
class RuanganFactory extends Factory
{
    protected $model = Ruangan::class;

    public function definition(): array
    {
        return [
            'nama' => 'Ruangan '.fake()->unique()->words(2, true),
            'jenis' => fake()->randomElement(JenisRuangan::cases()),
            'keterangan' => fake()->sentence(),
            'aktif' => true,
        ];
    }
}
