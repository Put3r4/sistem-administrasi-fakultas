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
            'parent_id' => null,
            'nama' => 'Ruangan '.fake()->unique()->words(2, true),
            'jenis' => fake()->randomElement([
                JenisRuangan::Laboratorium,
                JenisRuangan::RuangSeminar,
                JenisRuangan::RuangKelas,
                JenisRuangan::Lainnya,
            ]),
            'keterangan' => fake()->sentence(),
            'aktif' => true,
        ];
    }

    public function gedung(): static
    {
        return $this->state(fn () => [
            'parent_id' => null,
            'jenis' => JenisRuangan::Gedung,
        ]);
    }

    public function anakDari(Ruangan $induk): static
    {
        return $this->state(fn () => [
            'parent_id' => $induk->id,
            'jenis' => JenisRuangan::RuangKelas,
        ]);
    }
}
