<?php

namespace Tests\Feature;

use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Tahap0bBasisAkunTest extends TestCase
{
    use RefreshDatabase;

    public function test_skema_tabel_users_dan_peran_sesuai_spesifikasi(): void
    {
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertTrue(Schema::hasColumn('users', 'nama'));
        $this->assertFalse(Schema::hasColumn('users', 'name'));
        $this->assertTrue(Schema::hasColumn('users', 'status_akun'));
        $this->assertTrue(Schema::hasColumn('users', 'alasan_penolakan'));
        $this->assertTrue(Schema::hasColumn('users', 'berlaku_hingga'));
        $this->assertTrue(Schema::hasColumn('users', 'diverifikasi_oleh'));
        $this->assertTrue(Schema::hasColumn('users', 'diverifikasi_pada'));

        $this->assertTrue(Schema::hasTable('peran'));
        $this->assertTrue(Schema::hasColumns('peran', ['id', 'kode', 'nama', 'created_at', 'updated_at']));

        $this->assertTrue(Schema::hasTable('peran_user'));
        $this->assertTrue(Schema::hasColumns('peran_user', ['user_id', 'peran_id']));
    }

    public function test_peran_seeder_membuat_enam_peran_dan_aman_diulang(): void
    {
        $this->seed(PeranSeeder::class);

        $peranList = DB::table('peran')->pluck('nama', 'kode')->toArray();

        $this->assertCount(6, $peranList);
        $this->assertSame([
            'super_admin' => 'Super Admin',
            'admin_fakultas' => 'Admin Fakultas',
            'mahasiswa' => 'Mahasiswa',
            'dosen' => 'Dosen',
            'dekan' => 'Dekan',
            'wakil_dekan' => 'Wakil Dekan',
        ], $peranList);

        // Ulangi seeder
        $this->seed(PeranSeeder::class);
        $this->assertCount(6, DB::table('peran')->get());
    }

    public function test_superadmin_seeder_membuat_akun_aktif_dan_tidak_menimpa_password(): void
    {
        $this->seed(PeranSeeder::class);
        $this->seed(AkunSuperAdminSeeder::class);

        $user = DB::table('users')->where('email', config('frs.superadmin.email'))->first();

        $this->assertNotNull($user);
        $this->assertSame('aktif', $user->status_akun);
        $this->assertNull($user->alasan_penolakan);
        $this->assertNull($user->berlaku_hingga);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->diverifikasi_pada);
        $this->assertTrue(Hash::check('FrsDemo#2026', $user->password));

        $role = DB::table('peran')->where('kode', 'super_admin')->first();
        $isLinked = DB::table('peran_user')
            ->where('user_id', $user->id)
            ->where('peran_id', $role->id)
            ->exists();
        $this->assertTrue($isLinked);

        // Ubah password pengguna secara sengaja
        $newHash = Hash::make('CustomPassword#2026');
        DB::table('users')->where('id', $user->id)->update(['password' => $newHash]);

        // Jalankan seeder lagi untuk membuktikan tidak menimpa kata sandi
        $this->seed(AkunSuperAdminSeeder::class);

        $userAfter = DB::table('users')->where('id', $user->id)->first();
        $this->assertSame($newHash, $userAfter->password);
        $this->assertTrue(Hash::check('CustomPassword#2026', $userAfter->password));
        $this->assertSame(1, DB::table('peran_user')->where('user_id', $user->id)->count());
    }

    public function test_database_seeder_menjalankan_seluruh_seeder_dengan_sukses(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertCount(6, DB::table('peran')->get());
        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(1, DB::table('users')->where('email', 'superadmin@frs.test')->count());

        // Jalankan kedua kali untuk memastikan idempotensi
        $this->seed(DatabaseSeeder::class);
        $this->assertCount(6, DB::table('peran')->get());
        $this->assertSame(1, DB::table('users')->count());
    }

    public function test_konfigurasi_zona_waktu_adalah_asia_makassar(): void
    {
        $this->assertSame('Asia/Makassar', config('app.timezone'));
    }
}
