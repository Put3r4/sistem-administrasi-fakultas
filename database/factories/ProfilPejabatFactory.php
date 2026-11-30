<?php

namespace Database\Factories;

use App\Models\ProfilPejabat;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfilPejabat>
 */
class ProfilPejabatFactory extends Factory
{
    protected $model = ProfilPejabat::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nip_nidn' => fake()->unique()->numerify('19850101########'),
            'jabatan_struktural' => fake()->randomElement(['Dekan', 'Wakil Dekan', 'Admin Tata Usaha Fakultas']),
            'no_wa' => fake()->numerify('08##########'),
        ];
    }
}
