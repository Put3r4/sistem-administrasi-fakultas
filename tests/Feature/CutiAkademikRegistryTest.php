<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Models\CutiMahasiswa;
use App\Models\Peran;
use App\Models\User;
use App\Services\CutiMahasiswaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CutiAkademikRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_dapat_mencatat_dicutikan_kampus(): void
    {
        $peranSA = Peran::firstOrCreate(
            ['kode' => PeranKode::SuperAdmin->value],
            ['nama' => 'Super Admin']
        );
        $peranMhs = Peran::firstOrCreate(
            ['kode' => PeranKode::Mahasiswa->value],
            ['nama' => 'Mahasiswa']
        );

        $superAdmin = User::factory()->create(['status_akun' => 'aktif']);
        $superAdmin->perans()->attach($peranSA);

        $mahasiswa = User::factory()->create(['name' => 'Mahasiswa Cuti', 'status_akun' => 'aktif']);
        $mahasiswa->perans()->attach($peranMhs);

        $this->actingAs($superAdmin)
            ->post(route('dasbor.super-admin.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2026/2027',
                'durasi_semester' => 1,
                'alasan' => 'Lalai registrasi',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('cuti_mahasiswa', [
            'user_id' => $mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
        ]);

        $this->assertTrue(app(CutiMahasiswaService::class)->sedangCuti($mahasiswa));
    }

    public function test_super_admin_melihat_opsi_mahasiswa_di_halaman_cuti(): void
    {
        $peranSA = Peran::firstOrCreate(
            ['kode' => PeranKode::SuperAdmin->value],
            ['nama' => 'Super Admin']
        );
        $peranMhs = Peran::firstOrCreate(
            ['kode' => PeranKode::Mahasiswa->value],
            ['nama' => 'Mahasiswa']
        );

        $superAdmin = User::factory()->create(['status_akun' => 'aktif']);
        $superAdmin->perans()->attach($peranSA);

        $mahasiswa = User::factory()->create(['name' => 'Sari Cuti Akademik', 'status_akun' => 'aktif']);
        $mahasiswa->perans()->attach($peranMhs);

        $this->actingAs($superAdmin)
            ->get(route('dasbor.super-admin.cuti-akademik', ['q' => 'Sari']))
            ->assertOk()
            ->assertSee('Sari Cuti Akademik');
    }
}
