<?php

namespace Database\Factories;

use App\Enums\JenisJabatan;
use App\Models\JabatanDosen;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JabatanDosen>
 */
class JabatanDosenFactory extends Factory
{
    protected $model = JabatanDosen::class;

    public function definition(): array
    {
        return [
            'dosen_id' => User::factory(),
            'jenis' => fake()->randomElement(JenisJabatan::cases()),
            'prodi_id' => Prodi::factory(),
            'nama_lab' => null,
            'mulai' => now()->toDateString(),
            'berakhir' => null,
            'ditetapkan_oleh' => null,
        ];
    }

    /**
     * State untuk jabatan Kepala Lab.
     */
    public function kepalaLab(?string $namaLab = null): static
    {
        return $this->state(fn () => [
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => $namaLab ?? ('Laboratorium '.fake()->word()),
        ]);
    }
}
