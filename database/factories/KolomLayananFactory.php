<?php

namespace Database\Factories;

use App\Enums\TipeKolom;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KolomLayanan>
 */
class KolomLayananFactory extends Factory
{
    protected $model = KolomLayanan::class;

    public function definition(): array
    {
        return [
            'layanan_id' => Layanan::factory(),
            'nama_kolom' => 'kolom_'.fake()->unique()->slug(2),
            'label' => ucwords(fake()->words(2, true)),
            'tipe_kolom' => TipeKolom::Teks,
            'aturan_validasi' => json_encode(['required', 'string', 'max:255']),
            'nilai_pilihan' => null,
            'urutan' => fake()->numberBetween(1, 10),
            'wajib' => true,
        ];
    }
}
