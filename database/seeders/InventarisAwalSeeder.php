<?php

namespace Database\Seeders;

use App\Enums\JenisRuangan;
use App\Models\FasilitasRuangan;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\Ruangan;
use Illuminate\Database\Seeder;

class InventarisAwalSeeder extends Seeder
{
    /**
     * Jalankan seeder awal FRS UTS:
     * 1. Aset/fasilitas tetap di dalam ruangan -> tabel fasilitas_ruangan (ikut terpinjam bersama ruangan).
     * 2. Inventaris lepas milik fakultas (kamera, LCD portable, mikrofon, dll.) -> tabel inventaris (tanpa ruangan_id).
     */
    public function run(): void
    {
        // 1. Pastikan Ruangan Resmi FRS Tersedia
        $labDasar = Ruangan::firstOrCreate(
            ['nama' => 'Laboratorium Dasar'],
            [
                'jenis' => JenisRuangan::Laboratorium,
                'keterangan' => 'Laboratorium komputer untuk praktikum pemrograman dasar dan algoritma dasar.',
                'aktif' => true,
            ]
        );

        $labLanjut = Ruangan::firstOrCreate(
            ['nama' => 'Laboratorium Lanjut'],
            [
                'jenis' => JenisRuangan::Laboratorium,
                'keterangan' => 'Laboratorium komputasi tingkat lanjut, jaringan komputer, dan riset kecerdasan buatan.',
                'aktif' => true,
            ]
        );

        $seminar = Ruangan::firstOrCreate(
            ['nama' => 'Seminar Fakultas'],
            [
                'jenis' => JenisRuangan::RuangSeminar,
                'keterangan' => 'Ruang seminar representatif untuk sidang tugas akhir, yudisium, dan seminar ilmiah fakultas.',
                'aktif' => true,
            ]
        );

        // 2. Isi Fasilitas / Inventaris Tetap Di Dalam Ruangan (Terpisah dari Barang Pinjam Fakultas)
        // Sumber resmi: Inventaris Lab Informatika 2026.xlsx (Lab Dasar & Lab Lanjut) + Seminar Fakultas
        $this->simpanFasilitasRuangan($labDasar->id, [
            ['nama' => 'Komputer', 'jumlah' => 20, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 20, Rusak: 0'],
            ['nama' => 'Meja Dosen', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Meja Mahasiswa', 'jumlah' => 20, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 20, Rusak: 0'],
            ['nama' => 'Kursi Dosen', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Kursi Biru', 'jumlah' => 20, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 18, Rusak: 2'],
            ['nama' => 'Kursi Plastik', 'jumlah' => 6, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 1, Rusak: 5'],
            ['nama' => 'Wifi', 'jumlah' => 1, 'kondisi' => 'Rusak', 'keterangan' => 'Bagus: 0, Rusak: 1'],
            ['nama' => 'Mouse', 'jumlah' => 17, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 15, Rusak: 2'],
            ['nama' => 'PC', 'jumlah' => 20, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 20, Rusak: 0'],
            ['nama' => 'Cokrol', 'jumlah' => 3, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 3, Rusak: 0'],
            ['nama' => 'Papan Tulis', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Penghapus Papan', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Kipas Angin', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'AC', 'jumlah' => 2, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 1, Rusak: 1'],
            ['nama' => 'LCD', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Keyboard', 'jumlah' => 20, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 18, Rusak: 2'],
            ['nama' => 'Spidol', 'jumlah' => 0, 'kondisi' => 'Tidak Ada', 'keterangan' => 'Tidak Ada'],
            ['nama' => 'Rak Barang', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
        ]);

        $this->simpanFasilitasRuangan($labLanjut->id, [
            ['nama' => 'Komputer', 'jumlah' => 25, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 20, Rusak: 5'],
            ['nama' => 'Meja Dosen', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Meja Mahasiswa', 'jumlah' => 25, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 23, Rusak: 2'],
            ['nama' => 'Kursi Dosen', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Kursi Biru', 'jumlah' => 4, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 2, Rusak: 2'],
            ['nama' => 'Kursi Plastik', 'jumlah' => 12, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 2, Rusak: 10'],
            ['nama' => 'Wifi', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Mouse', 'jumlah' => 17, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 10, Rusak: 7'],
            ['nama' => 'PC', 'jumlah' => 25, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 25, Rusak: 0'],
            ['nama' => 'Cokrol', 'jumlah' => 2, 'kondisi' => 'Rusak', 'keterangan' => 'Bagus: 0, Rusak: 2'],
            ['nama' => 'Papan Tulis', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Penghapus Papan', 'jumlah' => 2, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 2, Rusak: 0'],
            ['nama' => 'Kipas Angin', 'jumlah' => 3, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 3, Rusak: 0'],
            ['nama' => 'AC', 'jumlah' => 2, 'kondisi' => 'Rusak', 'keterangan' => 'Bagus: 0, Rusak: 2'],
            ['nama' => 'LCD', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Keyboard', 'jumlah' => 25, 'kondisi' => 'Sebagian Rusak', 'keterangan' => 'Bagus: 20, Rusak: 5'],
            ['nama' => 'Spidol', 'jumlah' => 0, 'kondisi' => 'Tidak Ada', 'keterangan' => 'Tidak Ada'],
            ['nama' => 'Rak Barang', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
        ]);

        $this->simpanFasilitasRuangan($seminar->id, [
            ['nama' => 'Kursi', 'jumlah' => 14, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 14, Rusak: 0'],
            ['nama' => 'Meja', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'LCD', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
            ['nama' => 'Cokrol', 'jumlah' => 1, 'kondisi' => 'Baik', 'keterangan' => 'Bagus: 1, Rusak: 0'],
        ]);

        // 3. Pastikan Kategori Inventaris Fakultas Tersedia (Data barang inventaris dikosongkan sesuai kebijakan awal)
        KategoriInventaris::firstOrCreate(['nama' => 'Alat Presentasi']);
        KategoriInventaris::firstOrCreate(['nama' => 'Kamera & Dokumentasi']);
        KategoriInventaris::firstOrCreate(['nama' => 'Audio & Multimedia']);
        KategoriInventaris::firstOrCreate(['nama' => 'Elektronik dan Kelistrikan']);
        KategoriInventaris::firstOrCreate(['nama' => 'Komputer dan Perangkat']);
        KategoriInventaris::firstOrCreate(['nama' => 'Jaringan']);
        KategoriInventaris::firstOrCreate(['nama' => 'Perabot']);
    }

    /**
     * Simpan fasilitas/inventaris tetap ruangan secara idempoten dan sinkronkan daftar item resmi.
     *
     * @param  array<int, array{nama: string, jumlah: int, kondisi: string, keterangan: ?string}>  $daftarItem
     */
    protected function simpanFasilitasRuangan(int $ruanganId, array $daftarItem): void
    {
        $namaResmi = collect($daftarItem)->pluck('nama')->all();
        FasilitasRuangan::where('ruangan_id', $ruanganId)
            ->whereNotIn('nama', $namaResmi)
            ->delete();

        foreach ($daftarItem as $item) {
            FasilitasRuangan::updateOrCreate(
                [
                    'ruangan_id' => $ruanganId,
                    'nama' => $item['nama'],
                ],
                [
                    'jumlah' => $item['jumlah'],
                    'kondisi' => $item['kondisi'],
                    'keterangan' => $item['keterangan'],
                ]
            );
        }
    }
}
