<?php

namespace Database\Factories;

use App\Enums\JenisBerkas;
use App\Models\Berkas;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Berkas>
 */
class BerkasFactory extends Factory
{
    protected $model = Berkas::class;

    public function definition(): array
    {
        return [
            'pengajuan_id' => null,
            'persyaratan_id' => null,
            'jenis' => fake()->randomElement(JenisBerkas::cases()),
            'versi' => 1,
            'aktif' => true,
            'path_privat' => 'berkas/'.Str::random(40).'.pdf',
            'nama_asli' => fake()->word().'.pdf',
            'mime' => 'application/pdf',
            'ukuran' => fake()->numberBetween(100000, 2000000),
            'hash_sha256' => hash('sha256', Str::random(32)),
            'sensitif' => false,
            'diunggah_oleh' => User::factory(),
        ];
    }
}
