<?php

namespace Database\Factories;

use App\Enums\JenisPrestasi;
use App\Enums\StatusPrestasi;
use App\Enums\TingkatPrestasi;
use App\Models\Berkas;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PrestasiMahasiswa>
 */
class PrestasiMahasiswaFactory extends Factory
{
    protected $model = PrestasiMahasiswa::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'prodi_id' => Prodi::factory(),
            'nama_kompetisi' => fake()->sentence(3),
            'jenis_prestasi' => JenisPrestasi::Akademik,
            'tingkat_prestasi' => TingkatPrestasi::Nasional,
            'capaian' => 'Juara 1',
            'nama_kegiatan' => fake()->sentence(4),
            'tanggal_kompetisi' => fake()->date(),
            'tempat' => fake()->city(),
            'nama_pembimbing' => fake()->name(),
            'url_kegiatan' => fake()->url(),
            'nomor_wa' => '081234567890',
            'status' => StatusPrestasi::Menunggu,
            'diverifikasi_oleh' => null,
            'diverifikasi_pada' => null,
            'berkas_sertifikat_id' => Berkas::factory(),
            'berkas_dokumentasi_id' => null,
        ];
    }

    public function disetujui(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusPrestasi::Disetujui,
            'diverifikasi_oleh' => User::factory(),
            'diverifikasi_pada' => now(),
        ]);
    }

    public function ditolak(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusPrestasi::Ditolak,
            'diverifikasi_oleh' => User::factory(),
            'diverifikasi_pada' => now(),
        ]);
    }
}
