<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Peran;
use App\Models\User;
use App\Services\PengajuanService;
use Database\Seeders\LayananKatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RemedialRincianMataKuliahTest extends TestCase
{
    use RefreshDatabase;

    public function test_rincian_mk_berulang_tersimpan_pada_snapshot(): void
    {
        $this->seed(LayananKatalogSeeder::class);

        $peranMhs = Peran::firstOrCreate(
            ['kode' => PeranKode::Mahasiswa->value],
            ['nama' => 'Mahasiswa']
        );

        $mahasiswa = User::factory()->create(['status_akun' => 'aktif']);
        $mahasiswa->perans()->attach($peranMhs);

        $layanan = Layanan::query()->where('kode', '17_18')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);

        $syaratFormulir = $layanan->persyaratan()->where('kode_slot', 'remedial_formulir')->firstOrFail();
        $syaratBayar = $layanan->persyaratan()->where('kode_slot', 'remedial_bukti_bayar')->firstOrFail();

        Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratFormulir->id,
            'jenis' => JenisBerkas::Persyaratan->value,
            'path_privat' => 'berkas/formulir.pdf',
            'nama_asli' => 'formulir.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 1024,
            'hash_sha256' => hash('sha256', 'formulir'),
            'diunggah_oleh' => $mahasiswa->id,
            'aktif' => true,
        ]);

        Berkas::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratBayar->id,
            'jenis' => JenisBerkas::Persyaratan->value,
            'path_privat' => 'berkas/struk.png',
            'nama_asli' => 'struk.png',
            'mime' => 'image/png',
            'ukuran' => 2048,
            'hash_sha256' => hash('sha256', 'struk'),
            'diunggah_oleh' => $mahasiswa->id,
            'aktif' => true,
        ]);

        $hasil = app(PengajuanService::class)->ajukan($pengajuan, [
            'semester_aktif' => '5',
            'total_sks' => 4,
            'rincian_mk' => [
                ['nama' => 'Kalkulus', 'kode' => 'MTK101', 'sks' => 2],
                ['nama' => 'Algoritma', 'kode' => 'INF102', 'sks' => 2],
            ],
        ]);

        $dataForm = $hasil->snapshot_data['data_form'] ?? [];
        $this->assertIsArray($dataForm['rincian_mk'] ?? null);
        $this->assertCount(2, $dataForm['rincian_mk']);
        $this->assertStringContainsString('Kalkulus', (string) ($dataForm['mata_kuliah'] ?? ''));
        $this->assertStringContainsString('Algoritma', (string) ($dataForm['mata_kuliah'] ?? ''));
    }
}
