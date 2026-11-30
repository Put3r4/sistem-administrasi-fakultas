<?php

namespace Database\Factories;

use App\Enums\JenisRelasi;
use App\Enums\StatusRelasi;
use App\Models\RelasiAkademik;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RelasiAkademik>
 */
class RelasiAkademikFactory extends Factory
{
    protected $model = RelasiAkademik::class;

    public function definition(): array
    {
        return [
            'mahasiswa_id' => User::factory(),
            'dosen_id' => User::factory(),
            'jenis' => fake()->randomElement(JenisRelasi::cases()),
            'status' => StatusRelasi::MenungguKonfirmasi,
            'diajukan_oleh' => null,
            'dikonfirmasi_pada' => null,
            'alasan_penolakan' => null,
            'mulai' => null,
            'berakhir' => null,
        ];
    }

    /**
     * State untuk relasi yang telah dikonfirmasi dan aktif.
     */
    public function dikonfirmasi(): static
    {
        return $this->state(fn () => [
            'status' => StatusRelasi::Dikonfirmasi,
            'dikonfirmasi_pada' => now(),
            'mulai' => now()->toDateString(),
            'berakhir' => null,
        ]);
    }
}
