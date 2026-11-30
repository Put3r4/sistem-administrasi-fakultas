<?php

namespace Database\Factories;

use App\Models\PeriodeAkademik;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PeriodeAkademik>
 */
class PeriodeAkademikFactory extends Factory
{
    protected $model = PeriodeAkademik::class;

    public function definition(): array
    {
        $tahun = fake()->unique()->numberBetween(2025, 2035);

        return [
            'nama' => "Ganjil {$tahun}/".($tahun + 1),
            'tahun_mulai' => $tahun,
            'tahun_selesai' => $tahun + 1,
            'semester' => 'ganjil',
            'tanggal_mulai' => "{$tahun}-09-01",
            'tanggal_selesai' => ($tahun + 1).'-01-31',
            'is_active' => false,
        ];
    }

    public function aktif(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => true,
        ]);
    }
}
