<?php

namespace Database\Seeders;

use App\Models\KategoriInventaris;
use Illuminate\Database\Seeder;

class KategoriInventarisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $kategoriList = [
            'Komputer dan Perangkat',
            'Jaringan',
            'Alat Presentasi',
            'Perabot',
            'Elektronik dan Kelistrikan',
        ];

        foreach ($kategoriList as $nama) {
            KategoriInventaris::updateOrCreate(['nama' => $nama]);
        }
    }
}
