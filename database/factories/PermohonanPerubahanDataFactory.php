<?php

namespace Database\Factories;

use App\Enums\StatusPermohonanPerubahanData;
use App\Models\PermohonanPerubahanData;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PermohonanPerubahanData>
 */
class PermohonanPerubahanDataFactory extends Factory
{
    protected $model = PermohonanPerubahanData::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => StatusPermohonanPerubahanData::Menunggu->value,
            'alasan' => fake()->sentence(8),
        ];
    }

    /**
     * Permohonan yang sudah disetujui.
     */
    public function disetujui(): static
    {
        return $this->state(fn () => [
            'status' => StatusPermohonanPerubahanData::Disetujui->value,
            'diputuskan_pada' => now(),
        ]);
    }

    /**
     * Permohonan yang ditolak.
     */
    public function ditolak(): static
    {
        return $this->state(fn () => [
            'status' => StatusPermohonanPerubahanData::Ditolak->value,
            'diputuskan_pada' => now(),
            'catatan_keputusan' => 'Bukti tidak sesuai.',
        ]);
    }
}
