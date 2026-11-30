<?php

namespace App\Console\Commands;

use App\Enums\StatusPeminjamanInventaris;
use App\Models\AuditLog;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Inventaris;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RekonsiliasiStokInventaris extends Command
{
    /**
     * Nama dan signature perintah konsol.
     */
    protected $signature = 'peminjaman:rekonsiliasi-stok {--terapkan : Terapkan perbaikan nilai stok ke basis data}';

    /**
     * Deskripsi perintah konsol.
     */
    protected $description = 'Rekonsiliasi ketersediaan stok fisik inventaris dengan peminjaman aktif dan barang rusak/hilang.';

    /**
     * Eksekusi perintah konsol.
     */
    public function handle(): int
    {
        $terapkan = (bool) $this->option('terapkan');

        $this->info($terapkan
            ? 'Menjalankan Rekonsiliasi Stok Inventaris (MODE EKSEKUSI / TERAPKAN)...'
            : 'Menjalankan Rekonsiliasi Stok Inventaris (MODE DRY-RUN / SIMULASI)...'
        );

        $daftarInventaris = Inventaris::orderBy('id')->get();
        $barisTabel = [];
        $totalSelisih = 0;
        $daftarPerbaikan = [];

        foreach ($daftarInventaris as $inv) {
            // 1. Jumlah sedang dipinjam aktif (Disetujui, Dipinjam, MenungguKonfirmasi, Terlambat)
            $sedangDipinjam = (int) DetailPeminjamanInventaris::where('inventaris_id', $inv->id)
                ->whereHas('peminjaman', fn ($q) => $q->whereIn('status', [
                    StatusPeminjamanInventaris::Disetujui->value,
                    StatusPeminjamanInventaris::Dipinjam->value,
                    StatusPeminjamanInventaris::MenungguKonfirmasi->value,
                    StatusPeminjamanInventaris::Terlambat->value,
                ]))
                ->sum('jumlah_pinjam');

            // 2. Akumulasi rusak dan hilang dari peminjaman selesai dengan catatan
            $rusakHilang = (int) DetailPeminjamanInventaris::where('inventaris_id', $inv->id)
                ->whereHas('peminjaman', fn ($q) => $q->where('status', StatusPeminjamanInventaris::SelesaiCatatan->value))
                ->sum(DB::raw('jumlah_rusak + jumlah_hilang'));

            // 3. Stok tersedia yang seharusnya
            $tersediaSeharusnya = max(0, $inv->total - $sedangDipinjam - $rusakHilang);
            $tersediaTersimpan = $inv->tersedia;
            $selisih = $tersediaTersimpan - $tersediaSeharusnya;

            $adaSelisih = ($selisih !== 0);
            if ($adaSelisih) {
                $totalSelisih++;
                $daftarPerbaikan[] = [
                    'inventaris_id' => $inv->id,
                    'kode' => $inv->kode,
                    'nama' => $inv->nama,
                    'total' => $inv->total,
                    'tersedia_lama' => $tersediaTersimpan,
                    'tersedia_baru' => $tersediaSeharusnya,
                    'selisih' => $selisih,
                ];
            }

            $barisTabel[] = [
                'kode' => $inv->kode,
                'nama' => $inv->nama,
                'total' => $inv->total,
                'dipinjam' => $sedangDipinjam,
                'rusak_hilang' => $rusakHilang,
                'tersimpan' => $tersediaTersimpan,
                'seharusnya' => $tersediaSeharusnya,
                'selisih' => $selisih === 0 ? '0' : ($selisih > 0 ? "+{$selisih}" : (string) $selisih),
                'status' => $adaSelisih ? 'SELISIH' : 'SESUAI',
            ];
        }

        $this->table(
            ['Kode', 'Nama Barang', 'Total', 'Dipinjam', 'Rusak/Hilang', 'Tersimpan', 'Seharusnya', 'Selisih', 'Status'],
            $barisTabel
        );

        if ($totalSelisih === 0) {
            $this->info('Seluruh data stok inventaris SUDAH KONSISTEN (tidak ditemukan selisih).');

            return Command::SUCCESS;
        }

        $this->warn("Ditemukan {$totalSelisih} barang dengan selisih stok!");

        if (! $terapkan) {
            $this->line('');
            $this->warn('[DRY-RUN] Basis data TIDAK diubah. Jalankan dengan opsi --terapkan untuk memperbaiki selisih.');

            return Command::SUCCESS;
        }

        // Terapkan perbaikan dalam satu transaksi atomik
        DB::transaction(function () use ($daftarPerbaikan) {
            // Urutkan id inventaris untuk menghindari deadlock
            $ids = collect($daftarPerbaikan)->pluck('inventaris_id')->sort()->values()->all();
            $lockedMap = Inventaris::whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($daftarPerbaikan as $item) {
                $inv = $lockedMap->get($item['inventaris_id']);
                if ($inv) {
                    $inv->update([
                        'tersedia' => $item['tersedia_baru'],
                    ]);

                    AuditLog::catat(
                        aksi: 'rekonsiliasi_stok_inventaris',
                        objekTipe: 'inventaris',
                        objekId: (string) $inv->id,
                        data: [
                            'kode' => $item['kode'],
                            'nama' => $item['nama'],
                            'total' => $item['total'],
                            'tersedia_sebelum' => $item['tersedia_lama'],
                            'tersedia_sesudah' => $item['tersedia_baru'],
                            'selisih' => $item['selisih'],
                        ],
                        pelaku: null
                    );
                }
            }
        });

        $this->info("Perbaikan berhasil diterapkan pada {$totalSelisih} barang inventaris beserta pencatatan audit log.");

        return Command::SUCCESS;
    }
}
