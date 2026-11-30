<?php

namespace Database\Factories;

use App\Models\KontenBeranda;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<KontenBeranda>
 */
class KontenBerandaFactory extends Factory
{
    protected $model = KontenBeranda::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $judul = fake()->sentence(5);

        return [
            'judul' => $judul,
            'slug' => Str::slug($judul).'-'.Str::random(5),
            'kategori' => fake()->randomElement(['berita', 'pengumuman']),
            'ringkasan' => fake()->paragraph(2),
            'isi' => fake()->paragraphs(3, true),
            'gambar_sampul' => null,
            'status' => 'tayang',
            'disematkan' => false,
            'penulis_id' => User::factory(),
            'diterbitkan_pada' => now(),
        ];
    }

    /**
     * State untuk konten berstatus draf.
     */
    public function draf(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'draf',
            'diterbitkan_pada' => null,
        ]);
    }

    /**
     * State untuk konten yang disematkan (sticky).
     */
    public function disematkan(): static
    {
        return $this->state(fn (array $attributes) => [
            'disematkan' => true,
        ]);
    }
}
