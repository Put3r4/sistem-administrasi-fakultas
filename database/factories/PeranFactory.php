<?php

namespace Database\Factories;

use App\Models\Peran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Peran>
 */
class PeranFactory extends Factory
{
    protected $model = Peran::class;

    public function definition(): array
    {
        $code = fake()->unique()->word();

        return [
            'kode' => $code,
            'nama' => ucwords($code),
        ];
    }
}
