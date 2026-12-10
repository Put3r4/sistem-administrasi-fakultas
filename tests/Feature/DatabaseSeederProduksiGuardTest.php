<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederProduksiGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        App::detectEnvironment(fn () => 'testing');
        parent::tearDown();
    }

    public function test_database_seeder_ditolak_di_production_tanpa_superadmin_password(): void
    {
        App::detectEnvironment(fn () => 'production');
        config(['frs.superadmin.password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('DatabaseSeeder ditolak di production');

        (new DatabaseSeeder)->run();
    }

    public function test_akun_super_admin_seeder_menolak_password_pendek_di_production(): void
    {
        $this->seed(PeranSeeder::class);

        App::detectEnvironment(fn () => 'production');
        config([
            'frs.superadmin.nama' => 'Super Admin FRS',
            'frs.superadmin.email' => 'superadmin.frs@uts.ac.id',
            'frs.superadmin.password' => 'pendek-123',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('minimal 14 karakter');

        (new AkunSuperAdminSeeder)->run();
    }

    public function test_database_seeder_berhasil_di_production_dengan_password_kuat(): void
    {
        App::detectEnvironment(fn () => 'production');
        config([
            'frs.superadmin.nama' => 'Super Admin FRS',
            'frs.superadmin.email' => 'superadmin.frs@uts.ac.id',
            'frs.superadmin.password' => 'KataSandiProduksi#2026',
        ]);

        (new DatabaseSeeder)->run();

        $this->assertSame(1, User::count());
        $this->assertDatabaseHas('users', [
            'email' => 'superadmin.frs@uts.ac.id',
        ]);
    }
}
