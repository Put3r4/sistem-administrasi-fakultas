<?php

use App\Enums\KelasBerkas;
use App\Models\Layanan;
use App\Models\PersyaratanLayanan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** @var list<string> */
    private array $slotNonaktifDiLuarPdf06 = [
        'ijazah_terakhir_legalisir',
        'pas_foto_wisuda',
        'bukti_turnitin',
        'bukti_upload_repositori',
    ];

    public function up(): void
    {
        $layanan = Layanan::query()->where('kode', '15_16')->first();
        if (! $layanan) {
            return;
        }

        PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->whereIn('kode_slot', $this->slotNonaktifDiLuarPdf06)
            ->update(['is_active' => false, 'wajib' => false]);

        PersyaratanLayanan::updateOrCreate(
            [
                'layanan_id' => $layanan->id,
                'kode_slot' => 'surat_persetujuan_yudisium_ttd',
            ],
            [
                'nama_persyaratan' => 'Surat Persetujuan Yudisium (Scan TTD Basah)',
                'deskripsi' => 'Scan Form Persetujuan Yudisium yang sudah ditandatangani basah oleh Dosen PA dan Kaprodi. Cetak formulir dari menu Pendaftaran Yudisium setelah PA menyetujui.',
                'wajib' => true,
                'is_active' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => KelasBerkas::Bukti,
                'ukuran_maks_mb' => 5,
                'urutan' => 17,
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
            ->where('kode_slot', 'surat_persetujuan_yudisium_ttd')
            ->delete();

        PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->whereIn('kode_slot', [
                'ijazah_terakhir_legalisir',
                'transkrip_nilai_sementara',
                'pas_foto_wisuda',
                'bukti_turnitin',
            ])
            ->update(['is_active' => true]);

        PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->whereIn('kode_slot', ['ijazah_terakhir_legalisir', 'transkrip_nilai_sementara', 'pas_foto_wisuda'])
            ->update(['wajib' => true]);
    }
};
