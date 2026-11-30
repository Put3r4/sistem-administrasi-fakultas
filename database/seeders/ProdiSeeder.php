<?php

namespace Database\Seeders;

use App\Models\Prodi;
use Illuminate\Database\Seeder;

class ProdiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $daftarProdi = [
            ['kode' => 'IF', 'nama' => 'Informatika'],
            ['kode' => 'TE', 'nama' => 'Teknik Elektro'],
            ['kode' => 'TM', 'nama' => 'Teknik Mesin'],
            ['kode' => 'TI', 'nama' => 'Teknik Industri'],
        ];

        foreach ($daftarProdi as $item) {
            Prodi::updateOrCreate(
                ['kode' => $item['kode']],
                ['nama' => $item['nama']]
            );
        }
    }
}
