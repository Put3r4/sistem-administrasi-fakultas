<?php

namespace Database\Factories;

use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfilMahasiswa>
 */
class ProfilMahasiswaFactory extends Factory
{
    protected $model = ProfilMahasiswa::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nim' => fake()->unique()->numerify('230101####'),
            'prodi_id' => Prodi::factory(),
            'angkatan' => (string) fake()->numberBetween(2021, 2026),
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->dateTimeBetween('-24 years', '-18 years')->format('Y-m-d'),
            'alamat' => fake()->address(),
            'no_wa' => fake()->numerify('08##########'),
        ];
    }
}
