<?php

namespace Database\Seeders;

use App\Enums\StatusOrmawa;
use App\Models\Ormawa;
use Illuminate\Database\Seeder;

class OrmawaBakuSeeder extends Seeder
{
    /**
     * Seed 6 Organisasi Mahasiswa baku Fakultas Rekayasa Sistem secara idempoten.
     *
     * Setiap entitas baku dibuat tanpa nomor SK dan tanpa pengajuan terverifikasi
     * agar otomatis tersembunyi dari dropdown peminjaman sampai SK resminya disetujui.
     */
    public function run(): void
    {
        foreach (Ormawa::daftarOrmawaBaku() as $item) {
            $sudahAda = Ormawa::query()
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower($item['nama'])])
                ->exists();

            if ($sudahAda) {
                continue;
            }

            Ormawa::create([
                'nama' => $item['nama'],
                'jenis' => $item['jenis'],
                'status' => StatusOrmawa::Aktif,
                'nomor_sk' => null,
                'pengajuan_terakhir_id' => null,
                'catatan' => 'Entitas baku fakultas. Menunggu verifikasi SK kepengurusan resmi sebelum tampil pada pilihan layanan atas nama Ormawa.',
            ]);
        }
    }
}
