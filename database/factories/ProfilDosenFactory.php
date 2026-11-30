<?php

namespace Database\Factories;

use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfilDosen>
 */
class ProfilDosenFactory extends Factory
{
    protected $model = ProfilDosen::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nidn' => fake()->unique()->numerify('08########'),
            'prodi_id' => Prodi::factory(),
            'gelar' => fake()->randomElement(['M.Kom.', 'M.T.', 'M.Eng.', 'M.Sc.', 'Dr.']),
            'no_wa' => fake()->numerify('08##########'),
        ];
    }
}
