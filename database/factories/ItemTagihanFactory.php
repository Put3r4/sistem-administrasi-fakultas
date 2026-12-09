<?php

namespace Database\Factories;

use App\Models\ItemTagihan;
use App\Models\TagihanProdi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemTagihan>
 */
class ItemTagihanFactory extends Factory
{
    protected $model = ItemTagihan::class;

    public function definition(): array
    {
        return [
            'tagihan_prodi_id' => TagihanProdi::factory(),
            'nama_item' => 'Praktikum '.fake()->words(2, true),
            'nominal' => 50000,
            'urutan' => 1,
        ];
    }
}
