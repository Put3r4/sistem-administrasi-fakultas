<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PeranSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $peranList = [
            ['kode' => 'super_admin', 'nama' => 'Super Admin'],
            ['kode' => 'admin_fakultas', 'nama' => 'Admin Fakultas'],
            ['kode' => 'mahasiswa', 'nama' => 'Mahasiswa'],
            ['kode' => 'dosen', 'nama' => 'Dosen'],
            ['kode' => 'dekan', 'nama' => 'Dekan'],
            ['kode' => 'wakil_dekan', 'nama' => 'Wakil Dekan'],
        ];

        $now = now();

        foreach ($peranList as $item) {
            $existing = DB::table('peran')->where('kode', $item['kode'])->first();

            if ($existing) {
                DB::table('peran')->where('kode', $item['kode'])->update([
                    'nama' => $item['nama'],
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('peran')->insert([
                    'kode' => $item['kode'],
                    'nama' => $item['nama'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
