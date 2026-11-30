<?php

namespace Database\Factories;

use App\Enums\KodeSurat;
use App\Models\Layanan;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Layanan>
 */
class LayananFactory extends Factory
{
    protected $model = Layanan::class;

    public function definition(): array
    {
        $nama = fake()->unique()->words(3, true);

        return [
            'kode' => (string) fake()->unique()->numberBetween(100, 999),
            'nama' => ucwords($nama),
            'slug' => Str::slug($nama),
            'kelompok' => 'Layanan Umum',
            'deskripsi' => fake()->sentence(),
            'is_active' => true,
            'kode_surat_bawaan' => KodeSurat::SPP,
            'kerangka_pdf' => 'kerangka_1',
            'urutan' => fake()->numberBetween(1, 50),
        ];
    }
}
