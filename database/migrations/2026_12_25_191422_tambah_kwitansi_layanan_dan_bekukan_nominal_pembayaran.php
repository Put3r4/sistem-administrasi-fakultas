<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan tautan kwitansi pembayaran layanan pada tabel pengajuan
     * serta bekukan nominal pembayaran historis agar tidak berubah saat tarif diperbarui.
     */
    public function up(): void
    {
        if (Schema::hasTable('pengajuan') && ! Schema::hasColumn('pengajuan', 'dokumen_kwitansi_id')) {
            Schema::table('pengajuan', function (Blueprint $table): void {
                $table->unsignedBigInteger('dokumen_kwitansi_id')
                    ->nullable()
                    ->after('nominal_pembayaran')
                    ->index();

                if (Schema::hasTable('dokumen')) {
                    $table->foreign('dokumen_kwitansi_id')
                        ->references('id')
                        ->on('dokumen')
                        ->nullOnDelete();
                }
            });
        }

        if (! Schema::hasTable('pengajuan') || ! Schema::hasTable('layanan') || ! Schema::hasColumn('pengajuan', 'nominal_pembayaran')) {
            return;
        }

        $pengaturan = Schema::hasTable('pengaturan_sistem')
            ? DB::table('pengaturan_sistem')->pluck('nilai', 'kunci')->all()
            : [];

        $angkaPositif = static function (mixed $nilai, int $default): int {
            $bersih = (int) preg_replace('/\D/', '', (string) ($nilai ?? ''));

            return $bersih > 0 ? $bersih : $default;
        };

        $biayaYudisium = $angkaPositif($pengaturan['yudisium_biaya'] ?? null, 500000);
        $tarifRemedial = $angkaPositif($pengaturan['remedial_biaya_per_sks'] ?? null, 75000);

        $bankFak = trim((string) ($pengaturan['rekening_fakultas_bank'] ?? '')) ?: 'Bank Mandiri';
        $nomorFak = trim((string) ($pengaturan['rekening_fakultas_nomor'] ?? '')) ?: '161-00-0766375-5';
        $atasNamaFak = trim((string) ($pengaturan['rekening_fakultas_atas_nama'] ?? '')) ?: 'Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa';
        $rekeningFakTeks = "{$bankFak} {$nomorFak} a.n. {$atasNamaFak}";

        $bankRem = trim((string) ($pengaturan['remedial_rekening_bank'] ?? '')) ?: $bankFak;
        $nomorRem = trim((string) ($pengaturan['remedial_rekening_nomor'] ?? '')) ?: $nomorFak;
        $atasNamaRem = trim((string) ($pengaturan['remedial_rekening_atas_nama'] ?? '')) ?: $atasNamaFak;
        $rekeningRemTeks = "{$bankRem} {$nomorRem} a.n. {$atasNamaRem}";

        $layananMap = DB::table('layanan')
            ->whereIn('kode', ['10', '15_16', '17_18'])
            ->orWhereIn('slug', ['cuti-akademik', 'yudisium', 'remedial'])
            ->get(['id', 'kode', 'slug'])
            ->keyBy('id');

        if ($layananMap->isEmpty()) {
            return;
        }

        $layananIds = $layananMap->keys()->all();

        DB::table('pengajuan')
            ->whereIn('layanan_id', $layananIds)
            ->whereNotIn('status', ['Draf', 'Dibatalkan'])
            ->where(function ($query): void {
                $query->whereNull('nominal_pembayaran')
                    ->orWhere('nominal_pembayaran', '<=', 0);
            })
            ->orderBy('id')
            ->chunk(100, function ($rows) use ($layananMap, $biayaYudisium, $tarifRemedial, $rekeningFakTeks, $rekeningRemTeks): void {
                foreach ($rows as $row) {
                    $layanan = $layananMap->get($row->layanan_id);
                    if (! $layanan) {
                        continue;
                    }

                    $snapshot = is_string($row->snapshot_data)
                        ? json_decode($row->snapshot_data, true)
                        : (is_array($row->snapshot_data) ? $row->snapshot_data : []);
                    if (! is_array($snapshot)) {
                        $snapshot = [];
                    }

                    $pembayaranSnap = is_array($snapshot['pembayaran'] ?? null) ? $snapshot['pembayaran'] : [];
                    $dataForm = is_array($snapshot['data_form'] ?? null) ? $snapshot['data_form'] : [];

                    $kode = (string) ($layanan->kode ?? '');
                    $slug = (string) ($layanan->slug ?? '');

                    $nominal = (int) ($pembayaranSnap['nominal_bayar'] ?? 0);
                    if ($nominal <= 0) {
                        $nominal = (int) ($dataForm['nominal_bayar'] ?? 0);
                    }

                    $rekening = trim((string) ($pembayaranSnap['rekening_tujuan'] ?? $dataForm['rekening_tujuan'] ?? ''));

                    if ($kode === '15_16' || $slug === 'yudisium') {
                        if ($nominal <= 0) {
                            $nominal = $biayaYudisium;
                        }
                        if ($rekening === '') {
                            $rekening = $rekeningFakTeks;
                        }
                    } elseif ($kode === '17_18' || $slug === 'remedial') {
                        $totalSks = (int) ($dataForm['total_sks'] ?? 0);
                        $tarifBeku = (int) ($pembayaranSnap['tarif_per_sks'] ?? $dataForm['biaya_per_sks'] ?? $tarifRemedial);
                        if ($nominal <= 0 && $totalSks > 0) {
                            $nominal = $totalSks * ($tarifBeku > 0 ? $tarifBeku : $tarifRemedial);
                        }
                        if ($tarifBeku > 0 && empty($pembayaranSnap['tarif_per_sks'])) {
                            $pembayaranSnap['tarif_per_sks'] = $tarifBeku;
                        }
                        if ($rekening === '') {
                            $rekening = $rekeningRemTeks;
                        }
                    } elseif ($kode === '10' || $slug === 'cuti-akademik') {
                        if ($rekening === '') {
                            $rekening = $rekeningFakTeks;
                        }
                    }

                    if ($nominal <= 0) {
                        continue;
                    }

                    $pembayaranSnap['nominal_bayar'] = $nominal;
                    if ($rekening !== '') {
                        $pembayaranSnap['rekening_tujuan'] = $rekening;
                    }
                    $pembayaranSnap['tarif_beku'] = true;
                    $snapshot['pembayaran'] = $pembayaranSnap;

                    DB::table('pengajuan')
                        ->where('id', $row->id)
                        ->update([
                            'nominal_pembayaran' => $nominal,
                            'snapshot_data' => json_encode($snapshot, JSON_UNESCAPED_UNICODE),
                        ]);
                }
            });
    }

    /**
     * Lepas kolom dokumen_kwitansi_id dari tabel pengajuan.
     */
    public function down(): void
    {
        if (Schema::hasTable('pengajuan') && Schema::hasColumn('pengajuan', 'dokumen_kwitansi_id')) {
            Schema::table('pengajuan', function (Blueprint $table): void {
                try {
                    $table->dropForeign(['dokumen_kwitansi_id']);
                } catch (Throwable) {
                    // Abaikan bila constraint tidak dibuat (mis. driver SQLite lama)
                }
                $table->dropColumn('dokumen_kwitansi_id');
            });
        }
    }
};
