<?php

namespace Database\Factories;

use App\Models\Prodi;
use App\Models\Tagihan;
use App\Models\TagihanProdi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TagihanProdi>
 */
class TagihanProdiFactory extends Factory
{
    protected $model = TagihanProdi::class;

    public function definition(): array
    {
        return [
            'tagihan_id' => Tagihan::factory(),
            'prodi_id' => Prodi::factory(),
            'nama_bank' => 'Bank Mandiri',
            'nomor_rekening' => fake()->numerify('###-##-#######-#'),
            'atas_nama_rekening' => 'Fakultas Rekayasa Sistem',
            'catatan_pembayaran' => null,
        ];
    }
}
