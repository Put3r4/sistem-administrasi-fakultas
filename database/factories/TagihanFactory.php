<?php

namespace Database\Factories;

use App\Enums\KategoriTagihan;
use App\Enums\StatusTagihan;
use App\Models\PeriodeAkademik;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tagihan>
 */
class TagihanFactory extends Factory
{
    protected $model = Tagihan::class;

    public function definition(): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'kategori' => KategoriTagihan::Praktikum,
            'judul' => 'Tagihan Praktikum '.fake()->words(3, true),
            'periode_akademik_id' => PeriodeAkademik::factory()->aktif(),
            'keterangan' => null,
            'batas_bayar' => now('Asia/Makassar')->addDays(14)->toDateString(),
            'status' => StatusTagihan::Aktif,
            'dibuat_oleh' => User::factory(),
            'ditutup_oleh' => null,
            'ditutup_pada' => null,
        ];
    }

    public function skripsi(): static
    {
        return $this->state(fn (array $attributes): array => [
            'kategori' => KategoriTagihan::Skripsi,
            'judul' => 'Tagihan Skripsi '.fake()->words(2, true),
        ]);
    }
}
