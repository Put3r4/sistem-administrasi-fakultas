<?php

namespace Database\Factories;

use App\Enums\StatusPengajuan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Pengajuan>
 */
class PengajuanFactory extends Factory
{
    protected $model = Pengajuan::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'nomor_tiket' => 'FRS-2026-'.str_pad((string) fake()->unique()->numberBetween(1, 999999), 6, '0', STR_PAD_LEFT),
            'user_id' => User::factory(),
            'layanan_id' => Layanan::factory(),
            'periode_id' => null,
            'status' => StatusPengajuan::Diajukan,
            'langkah_saat_ini' => 'verifikasi_admin',
            'snapshot_data' => [
                'nama' => fake()->name(),
                'nim' => fake()->numerify('2210#####'),
                'keperluan' => fake()->sentence(),
            ],
            'diproses_oleh' => null,
            'diproses_pada' => null,
            'disetujui_oleh' => null,
            'disetujui_pada' => null,
            'ditolak_oleh' => null,
            'ditolak_pada' => null,
            'alasan_penolakan' => null,
            'permohonan_batal' => false,
            'alasan_permohonan_batal' => null,
            'diunduh_pertama_pada' => null,
        ];
    }

    public function draf(): static
    {
        return $this->state(fn (array $attributes) => [
            'nomor_tiket' => null,
            'status' => StatusPengajuan::Draf,
            'langkah_saat_ini' => 'isi_formulir',
        ]);
    }

    public function disetujui(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusPengajuan::Disetujui,
            'disetujui_pada' => now(),
        ]);
    }
}
