<?php

namespace Database\Factories;

use App\Enums\KelasBerkas;
use App\Models\Layanan;
use App\Models\PersyaratanLayanan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PersyaratanLayanan>
 */
class PersyaratanLayananFactory extends Factory
{
    protected $model = PersyaratanLayanan::class;

    public function definition(): array
    {
        return [
            'layanan_id' => Layanan::factory(),
            'kode_slot' => 'slot_'.fake()->unique()->slug(2),
            'nama_persyaratan' => 'Berkas '.fake()->words(2, true),
            'deskripsi' => fake()->sentence(),
            'wajib' => true,
            'format_diizinkan' => 'PDF, JPG, PNG',
            'kelas_berkas' => KelasBerkas::Bukti,
            'ukuran_maks_mb' => 2,
            'urutan' => fake()->numberBetween(1, 10),
        ];
    }
}
