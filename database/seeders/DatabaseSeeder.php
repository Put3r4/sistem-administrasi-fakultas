<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Jalankan seeder awal FRS UTS untuk memulai pengujian atau penggunaan dari akun Super Admin.
     *
     * Akun Super Admin hanya dibentuk dari SUPERADMIN_* di .env (lewat config frs.superadmin).
     * Seeder ini tidak memanggil seeder akun demo/pengujian manual.
     */
    public function run(): void
    {
        $password = config('frs.superadmin.password');

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException(
                'DatabaseSeeder ditolak: SUPERADMIN_PASSWORD wajib diisi di .env lalu jalankan config:clear/config:cache bila perlu.'
            );
        }

        $this->call([
            PeranSeeder::class,
            ProdiSeeder::class,
            RuanganSeeder::class,
            KategoriInventarisSeeder::class,
            InventarisAwalSeeder::class,
            LayananKatalogSeeder::class,
            OrmawaBakuSeeder::class,
            AkunSuperAdminSeeder::class,
        ]);
    }
}
