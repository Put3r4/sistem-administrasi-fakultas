<?php

namespace Database\Factories;

use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\StatusDokumen;
use App\Models\Dokumen;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Dokumen>
 */
class DokumenFactory extends Factory
{
    protected $model = Dokumen::class;

    public function definition(): array
    {
        $urut = fake()->unique()->numberBetween(1, 9999);
        $tahun = 2026;

        return [
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => Pengajuan::factory(),
            'nomor_surat' => sprintf('%04d/UTS/FRS/SPP/XI/%d', $urut, $tahun),
            'kode_surat' => KodeSurat::SPP,
            'kategori_nomor' => KategoriNomorSurat::Permohonan,
            'nomor_urut' => $urut,
            'tahun' => $tahun,
            'tahun_akademik' => $tahun,
            'token_qr' => Str::random(32),
            'hash_sha256' => hash('sha256', Str::random(40)),
            'path_berkas' => "private/dokumen_terbit/{$tahun}/SPP/".Str::uuid().'.pdf',
            'ukuran_bita' => fake()->numberBetween(50000, 200000),
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => [
                'nama' => 'Dr. Ir. Dekan FRS, S.T., M.T.',
                'nidn' => '0812345678',
                'jabatan' => 'Dekan Fakultas Rekayasa Sistem',
            ],
            'tembusan' => ['Arsip'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => User::factory(),
            'diterbitkan_pada' => now(),
            'dibatalkan_oleh' => null,
            'dibatalkan_pada' => null,
            'alasan_pembatalan' => null,
            'menggantikan_dokumen_id' => null,
            'dokumen_pengganti_id' => null,
            'versi_skema_qr' => 1,
        ];
    }

    public function dibatalkan(string $alasan = 'Kesalahan redaksi naskah surat'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StatusDokumen::Dibatalkan,
            'dibatalkan_pada' => now(),
            'alasan_pembatalan' => $alasan,
        ]);
    }
}
