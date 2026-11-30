<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Jalankan seeder awal FRS UTS untuk memulai pengujian atau penggunaan dari akun Super Admin.
     */
    public function run(): void
    {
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
