<?php

namespace Database\Factories;

use App\Enums\StatusTagihanMahasiswa;
use App\Models\Tagihan;
use App\Models\TagihanMahasiswa;
use App\Models\TagihanProdi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<TagihanMahasiswa>
 */
class TagihanMahasiswaFactory extends Factory
{
    protected $model = TagihanMahasiswa::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'tagihan_id' => Tagihan::factory(),
            'tagihan_prodi_id' => TagihanProdi::factory(),
            'user_id' => User::factory(),
            'rincian_snapshot' => [
                ['nama_item' => 'Praktikum Dasar', 'nominal' => 50000],
            ],
            'nominal_total' => 50000,
            'status' => StatusTagihanMahasiswa::BelumLunas,
        ];
    }
}
