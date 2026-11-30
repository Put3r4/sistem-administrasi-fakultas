<?php

namespace Database\Factories;

use App\Models\KategoriInventaris;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KategoriInventaris>
 */
class KategoriInventarisFactory extends Factory
{
    protected $model = KategoriInventaris::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->unique()->words(2, true),
        ];
    }
}
