<?php

namespace Database\Seeders;

use App\Enums\JenisRuangan;
use App\Models\Prodi;
use App\Models\Ruangan;
use Illuminate\Database\Seeder;

class RuanganSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $daftarRuangan = [
            [
                'nama' => 'Laboratorium Dasar',
                'jenis' => JenisRuangan::Laboratorium,
                'keterangan' => 'Laboratorium komputer untuk praktikum pemrograman dasar dan algoritma dasar.',
                'aktif' => true,
                'parent_id' => null,
            ],
            [
                'nama' => 'Laboratorium Lanjut',
                'jenis' => JenisRuangan::Laboratorium,
                'keterangan' => 'Laboratorium komputasi tingkat lanjut, jaringan komputer, dan riset kecerdasan buatan.',
                'aktif' => true,
                'parent_id' => null,
            ],
            [
                'nama' => 'Seminar Fakultas',
                'jenis' => JenisRuangan::RuangSeminar,
                'keterangan' => 'Ruang seminar representatif untuk sidang tugas akhir, yudisium, dan seminar ilmiah fakultas.',
                'aktif' => true,
                'parent_id' => null,
            ],
        ];

        foreach ($daftarRuangan as $item) {
            $ruangan = Ruangan::updateOrCreate(
                ['nama' => $item['nama']],
                [
                    'jenis' => $item['jenis'],
                    'keterangan' => $item['keterangan'],
                    'aktif' => $item['aktif'],
                    'parent_id' => $item['parent_id'],
                ]
            );

            // Sinkronkan cakupan prodi untuk ruang laboratorium karena pengelolaan relasi prodi-lab tidak memiliki UI khusus
            if ($item['jenis'] === JenisRuangan::Laboratorium) {
                $prodiIds = Prodi::pluck('id')->all();

                if (! empty($prodiIds)) {
                    $ruangan->prodis()->syncWithoutDetaching($prodiIds);
                }
            }
        }

        $integrated = Ruangan::updateOrCreate(
            ['nama' => 'Integrated Lab'],
            [
                'jenis' => JenisRuangan::Gedung,
                'keterangan' => 'Lingkup gedung Integrated Lab FRS — berisi ruang kelas/sub-ruang di dalamnya.',
                'aktif' => true,
                'parent_id' => null,
            ]
        );

        foreach ([
            ['nama' => 'Integrated Lab — Kelas A', 'keterangan' => 'Ruang kelas A di dalam Integrated Lab.'],
            ['nama' => 'Integrated Lab — Kelas B', 'keterangan' => 'Ruang kelas B di dalam Integrated Lab.'],
        ] as $anak) {
            Ruangan::updateOrCreate(
                ['nama' => $anak['nama']],
                [
                    'jenis' => JenisRuangan::RuangKelas,
                    'keterangan' => $anak['keterangan'],
                    'aktif' => true,
                    'parent_id' => $integrated->id,
                ]
            );
        }
    }
}
