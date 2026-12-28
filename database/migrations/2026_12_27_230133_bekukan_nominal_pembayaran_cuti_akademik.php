<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bekukan nominal pembayaran Cuti Akademik (Layanan 10) yang sudah ada di basis data
     * menggunakan tarif Cuti per Prodi (atau bawaan fakultas) agar transaksi historis tidak bernilai Rp 0
     * dan tidak ikut berubah ketika tarif diperbarui di masa mendatang.
     */
    public function up(): void
    {
        if (
            ! Schema::hasTable('pengajuan')
            || ! Schema::hasTable('layanan')
            || ! Schema::hasColumn('pengajuan', 'nominal_pembayaran')
        ) {
            return;
        }

        $layananCutiIds = DB::table('layanan')
            ->where('kode', '10')
            ->orWhere('slug', 'cuti-akademik')
            ->pluck('id')
            ->all();

        if ($layananCutiIds === []) {
            return;
        }

        $pengaturan = Schema::hasTable('pengaturan_sistem')
            ? DB::table('pengaturan_sistem')->pluck('nilai', 'kunci')->all()
            : [];

        $angkaPositif = static function (mixed $nilai, int $default = 0): int {
            $bersih = (int) preg_replace('/\D/', '', (string) ($nilai ?? ''));

            return $bersih > 0 ? $bersih : $default;
        };

        $biayaCutiDefault = $angkaPositif($pengaturan['cuti_biaya'] ?? null, 500000);

        $bankFak = trim((string) ($pengaturan['rekening_fakultas_bank'] ?? '')) ?: 'Bank Mandiri';
        $nomorFak = trim((string) ($pengaturan['rekening_fakultas_nomor'] ?? '')) ?: '161-00-0766375-5';
        $atasNamaFak = trim((string) ($pengaturan['rekening_fakultas_atas_nama'] ?? '')) ?: 'Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa';

        $bankCuti = trim((string) ($pengaturan['cuti_rekening_bank'] ?? '')) ?: $bankFak;
        $nomorCuti = trim((string) ($pengaturan['cuti_rekening_nomor'] ?? '')) ?: $nomorFak;
        $atasNamaCuti = trim((string) ($pengaturan['cuti_rekening_atas_nama'] ?? '')) ?: $atasNamaFak;
        $rekeningCutiTeks = "{$bankCuti} {$nomorCuti} a.n. {$atasNamaCuti}";

        $profilProdiMap = Schema::hasTable('profil_mahasiswa')
            ? DB::table('profil_mahasiswa')->pluck('prodi_id', 'user_id')->all()
            : [];

        DB::table('pengajuan')
            ->whereIn('layanan_id', $layananCutiIds)
            ->whereNotIn('status', ['Draf', 'Dibatalkan'])
            ->where(function ($query): void {
                $query->whereNull('nominal_pembayaran')
                    ->orWhere('nominal_pembayaran', '<=', 0);
            })
            ->orderBy('id')
            ->chunk(100, function ($rows) use ($pengaturan, $angkaPositif, $biayaCutiDefault, $rekeningCutiTeks, $profilProdiMap): void {
                foreach ($rows as $row) {
                    $snapshot = is_string($row->snapshot_data)
                        ? json_decode($row->snapshot_data, true)
                        : (is_array($row->snapshot_data) ? $row->snapshot_data : []);
                    if (! is_array($snapshot)) {
                        $snapshot = [];
                    }

                    $pembayaranSnap = is_array($snapshot['pembayaran'] ?? null) ? $snapshot['pembayaran'] : [];
                    $dataForm = is_array($snapshot['data_form'] ?? null) ? $snapshot['data_form'] : [];
                    $pemohonSnap = is_array($snapshot['pemohon'] ?? null) ? $snapshot['pemohon'] : [];

                    $prodiId = $pembayaranSnap['prodi_id']
                        ?? $pemohonSnap['prodi_id']
                        ?? ($profilProdiMap[$row->user_id] ?? null);

                    $durasiRaw = (string) ($pembayaranSnap['durasi_semester'] ?? $dataForm['durasi_semester'] ?? '1 Semester');
                    $durasi = preg_match('/\d+/', $durasiRaw, $cocok) ? max(1, (int) $cocok[0]) : 1;

                    $tarifPerSemester = $angkaPositif($pembayaranSnap['tarif_per_semester'] ?? null, 0);
                    if ($tarifPerSemester <= 0 && $prodiId !== null && (int) $prodiId > 0) {
                        $tarifPerSemester = $angkaPositif($pengaturan['cuti_biaya_prodi_'.(int) $prodiId] ?? null, 0);
                    }
                    if ($tarifPerSemester <= 0) {
                        $tarifPerSemester = $biayaCutiDefault;
                    }

                    $nominal = $angkaPositif($pembayaranSnap['nominal_bayar'] ?? $dataForm['nominal_bayar'] ?? null, 0);
                    if ($nominal <= 0) {
                        $nominal = $tarifPerSemester * $durasi;
                    }

                    $rekening = trim((string) ($pembayaranSnap['rekening_tujuan'] ?? $dataForm['rekening_tujuan'] ?? ''));
                    if ($rekening === '') {
                        $rekening = $rekeningCutiTeks;
                    }

                    $pembayaranSnap['nominal_bayar'] = $nominal;
                    $pembayaranSnap['tarif_per_semester'] = $tarifPerSemester;
                    $pembayaranSnap['durasi_semester'] = $durasi;
                    if ($prodiId !== null && (int) $prodiId > 0) {
                        $pembayaranSnap['prodi_id'] = (int) $prodiId;
                    }
                    $pembayaranSnap['rekening_tujuan'] = $rekening;
                    $pembayaranSnap['sumber_dana'] = $pembayaranSnap['sumber_dana'] ?? 'Cuti Akademik (25% SPP)';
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
     * Migrasi backfill aditif — tidak menghapus nominal yang telah dibekukan.
     */
    public function down(): void
    {
        // Sengaja dikosongkan agar pembekuan nominal historis tidak terhapus saat rollback parsial.
    }
};
