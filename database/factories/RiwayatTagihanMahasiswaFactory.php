<?php

namespace Database\Factories;

use App\Enums\StatusTagihanMahasiswa;
use App\Models\RiwayatTagihanMahasiswa;
use App\Models\TagihanMahasiswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RiwayatTagihanMahasiswa>
 */
class RiwayatTagihanMahasiswaFactory extends Factory
{
    protected $model = RiwayatTagihanMahasiswa::class;

    public function definition(): array
    {
        return [
            'tagihan_mahasiswa_id' => TagihanMahasiswa::factory(),
            'status_dari' => null,
            'status_ke' => StatusTagihanMahasiswa::BelumLunas->value,
            'catatan' => null,
            'dilakukan_oleh' => null,
            'created_at' => now(),
        ];
    }
}
