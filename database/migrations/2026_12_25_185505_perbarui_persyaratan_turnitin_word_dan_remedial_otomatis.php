<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F1: Batasi naskah Turnitin khusus format Word (DOC, DOCX — bukan PDF).
     * F3/F4: Sesuaikan slot persyaratan Remedial (formulir otomatis, Bukti KRS wajib,
     * KHS SIAKAD wajib, Bukti Bayar Rekening Mandiri 161-00-0766375-5 wajib, KTM opsional otomatis).
     */
    public function up(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('persyaratan_layanan')) {
            return;
        }

        // 1. Turnitin (13): Naskah Skripsi khusus Word (DOC, DOCX)
        $layananTurnitinId = DB::table('layanan')->where('kode', '13')->value('id');
        if ($layananTurnitinId !== null) {
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananTurnitinId)
                ->where('kode_slot', 'turnitin_naskah')
                ->update([
                    'deskripsi' => 'Dokumen naskah skripsi lengkap format Microsoft Word (.doc/.docx) tanpa cover & lampiran (bukan PDF)',
                    'format_diizinkan' => 'DOC, DOCX',
                    'updated_at' => now(),
                ]);
        }

        // 2. Remedial (17_18): Formulir otomatis + KRS wajib + KHS wajib + Bukti Bayar 161-00-0766375-5 + KTM opsional
        $layananRemedialId = DB::table('layanan')->where('kode', '17_18')->value('id');
        if ($layananRemedialId !== null) {
            $upsertSlot = function (string $kodeSlot, array $atribut) use ($layananRemedialId): void {
                $eksisting = DB::table('persyaratan_layanan')
                    ->where('layanan_id', $layananRemedialId)
                    ->where('kode_slot', $kodeSlot)
                    ->first();

                if ($eksisting) {
                    DB::table('persyaratan_layanan')
                        ->where('id', $eksisting->id)
                        ->update(array_merge($atribut, ['updated_at' => now()]));
                } else {
                    DB::table('persyaratan_layanan')->insert(array_merge([
                        'layanan_id' => $layananRemedialId,
                        'kode_slot' => $kodeSlot,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ], $atribut));
                }
            };

            $upsertSlot('remedial_formulir', [
                'nama_persyaratan' => 'Formulir Pendaftaran Remedial (Otomatis dari Sistem)',
                'deskripsi' => 'Formulir pendaftaran remedial dibuat otomatis dari isian formulir online lengkap dengan TTD digital Mahasiswa dan pengesahan Kaprodi.',
                'wajib' => true,
                'format_diizinkan' => 'PDF',
                'kelas_berkas' => 'naskah',
                'ukuran_maks_mb' => 2,
                'template_path' => null,
                'template_varian' => null,
                'is_active' => true,
                'urutan' => 1,
            ]);

            $upsertSlot('remedial_krs', [
                'nama_persyaratan' => 'Bukti KRS Mata Kuliah Remedial',
                'deskripsi' => 'Salinan atau tangkapan layar KRS SIAKAD yang mencantumkan mata kuliah remedial yang diprogram.',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => 'bukti',
                'ukuran_maks_mb' => 2,
                'template_path' => null,
                'template_varian' => null,
                'is_active' => true,
                'urutan' => 2,
            ]);

            $upsertSlot('remedial_khs', [
                'nama_persyaratan' => 'KHS SIAKAD',
                'deskripsi' => 'Kartu Hasil Studi (KHS) dari SIAKAD yang mencantumkan nilai lama (B- s.d. E) mata kuliah yang akan diremedial.',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => 'bukti',
                'ukuran_maks_mb' => 2,
                'is_active' => true,
                'urutan' => 3,
            ]);

            $upsertSlot('remedial_bukti_bayar', [
                'nama_persyaratan' => 'Bukti Pembayaran Rekening Mandiri',
                'deskripsi' => 'Bukti transfer pembayaran ujian remedial ke Bank Mandiri 161-00-0766375-5 a.n. Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa (tarif per SKS × total SKS).',
                'wajib' => true,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => 'bukti',
                'ukuran_maks_mb' => 2,
                'is_active' => true,
                'urutan' => 4,
            ]);

            $upsertSlot('remedial_ktm', [
                'nama_persyaratan' => 'Kartu Tanda Mahasiswa (KTM) (Opsional)',
                'deskripsi' => 'Otomatis diambil dari berkas KTM profil akun Anda bila sudah tersedia; Anda juga dapat mengunggah KTM secara opsional.',
                'wajib' => false,
                'format_diizinkan' => 'PDF, JPG, PNG',
                'kelas_berkas' => 'bukti',
                'ukuran_maks_mb' => 2,
                'template_path' => null,
                'template_varian' => null,
                'is_active' => true,
                'urutan' => 5,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('layanan') || ! Schema::hasTable('persyaratan_layanan')) {
            return;
        }

        $layananTurnitinId = DB::table('layanan')->where('kode', '13')->value('id');
        if ($layananTurnitinId !== null) {
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananTurnitinId)
                ->where('kode_slot', 'turnitin_naskah')
                ->update([
                    'deskripsi' => 'Dokumen naskah skripsi lengkap format .docx/.doc/.pdf tanpa cover & lampiran',
                    'format_diizinkan' => 'DOC, DOCX, PDF',
                    'updated_at' => now(),
                ]);
        }

        $layananRemedialId = DB::table('layanan')->where('kode', '17_18')->value('id');
        if ($layananRemedialId !== null) {
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananRemedialId)
                ->where('kode_slot', 'remedial_formulir')
                ->update([
                    'nama_persyaratan' => 'Formulir Pendaftaran Remedial Bertanda Tangan Kaprodi & Dosen Pengampu',
                    'deskripsi' => 'Formulir pendaftaran remedial resmi yang disahkan Kaprodi & Dosen Pengampu',
                    'format_diizinkan' => 'PDF, DOC, DOCX',
                    'template_path' => 'formulir-unduh/remedial/form-pendaftaran-remedial.docx',
                    'template_varian' => json_encode(['pdf' => 'formulir-unduh/remedial/form-pendaftaran-remedial.pdf']),
                    'urutan' => 1,
                    'updated_at' => now(),
                ]);

            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananRemedialId)
                ->where('kode_slot', 'remedial_bukti_bayar')
                ->update([
                    'deskripsi' => 'Bukti transfer pembayaran SKS ujian remedial ke Bank Mandiri 610007663755 FRS UTS (Rp 75.000/SKS)',
                    'urutan' => 2,
                    'updated_at' => now(),
                ]);

            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananRemedialId)
                ->where('kode_slot', 'remedial_khs')
                ->update([
                    'deskripsi' => 'Kartu Hasil Studi mata kuliah yang akan diremedial (Opsional)',
                    'wajib' => false,
                    'urutan' => 3,
                    'updated_at' => now(),
                ]);

            // Nonaktifkan slot baru tanpa menghapus berkas historis
            DB::table('persyaratan_layanan')
                ->where('layanan_id', $layananRemedialId)
                ->whereIn('kode_slot', ['remedial_krs', 'remedial_ktm'])
                ->update([
                    'is_active' => false,
                    'updated_at' => now(),
                ]);
        }
    }
};
