<?php

use App\Enums\KelasBerkas;
use App\Models\Layanan;
use App\Models\PersyaratanLayanan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $layanan = Layanan::query()->where('kode', '15_16')->first();
        if (! $layanan) {
            return;
        }

        PersyaratanLayanan::updateOrCreate(
            [
                'layanan_id' => $layanan->id,
                'kode_slot' => 'transkrip_nilai_sementara',
            ],
            [
                'nama_persyaratan' => 'Transkrip Nilai',
                'deskripsi' => 'Unggah transkrip nilai akademik sementara yang disahkan program studi. Berkas ini wajib dilampirkan saat mengisi data yudisium sebelum dikirim ke Dosen PA.',
                'wajib' => true,
                'is_active' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 5,
                'urutan' => 12,
            ]
        );
    }

    public function down(): void
    {
        $layanan = Layanan::query()->where('kode', '15_16')->first();
        if (! $layanan) {
            return;
        }

        PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('kode_slot', 'transkrip_nilai_sementara')
            ->update([
                'nama_persyaratan' => 'Transkrip Nilai Sementara',
                'deskripsi' => 'Tidak tercantum pada Daftar Persyaratan Yudisium resmi (PDF 06).',
                'wajib' => false,
                'is_active' => false,
            ]);
    }
};
