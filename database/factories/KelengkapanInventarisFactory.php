<?php

namespace Database\Factories;

use App\Models\Inventaris;
use App\Models\KelengkapanInventaris;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KelengkapanInventaris>
 */
class KelengkapanInventarisFactory extends Factory
{
    protected $model = KelengkapanInventaris::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'inventaris_id' => Inventaris::factory(),
            'nama' => fake()->randomElement(['Kabel HDMI', 'Remote', 'Kabel Power', 'Tas Pelindung']),
            'kode' => null,
            'jumlah' => 1,
            'urutan' => 0,
        ];
    }
}
