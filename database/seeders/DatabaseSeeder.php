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
     * Di production hanya boleh dijalankan bila SUPERADMIN_PASSWORD (config frs.superadmin.password) terisi.
     * Seeder ini tidak memanggil seeder akun demo/pengujian manual.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $password = config('frs.superadmin.password');

            if (! is_string($password) || trim($password) === '') {
                throw new RuntimeException(
                    'DatabaseSeeder ditolak di production: SUPERADMIN_PASSWORD wajib diisi di .env lalu jalankan config:cache.'
                );
            }
        }

        $this->call([
            PeranSeeder::class,
            ProdiSeeder::class,
            RuanganSeeder::class,
            KategoriInventarisSeeder::class,
            InventarisAwalSeeder::class,
            LayananKatalogSeeder::class,
            AkunSuperAdminSeeder::class,
        ]);
    }
}
