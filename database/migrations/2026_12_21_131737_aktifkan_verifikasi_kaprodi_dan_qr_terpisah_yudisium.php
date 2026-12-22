<?php

use App\Models\Layanan;
use App\Models\PersyaratanLayanan;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pendaftaran_yudisium', function (Blueprint $table): void {
            if (! Schema::hasColumn('pendaftaran_yudisium', 'token_qr_pa')) {
                $table->string('token_qr_pa', 64)->nullable()->unique()->after('ttd_pa_waktu');
            }
            if (! Schema::hasColumn('pendaftaran_yudisium', 'token_qr_kaprodi')) {
                $table->string('token_qr_kaprodi', 64)->nullable()->unique()->after('ttd_kaprodi_waktu');
            }
        });

        $layanan = Layanan::query()->where('kode', '15_16')->first();
        if (! $layanan) {
            return;
        }

        PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('kode_slot', 'surat_persetujuan_yudisium_ttd')
            ->update([
                'nama_persyaratan' => 'Surat Persetujuan Yudisium (Persetujuan PA & Kaprodi)',
                'deskripsi' => 'Terisi otomatis setelah Dosen PA dan Ketua Program Studi memverifikasi serta menyetujui Surat Persetujuan Yudisium secara digital.',
            ]);
    }

    public function down(): void
    {
        Schema::table('pendaftaran_yudisium', function (Blueprint $table): void {
            if (Schema::hasColumn('pendaftaran_yudisium', 'token_qr_pa')) {
                $table->dropUnique(['token_qr_pa']);
                $table->dropColumn('token_qr_pa');
            }
            if (Schema::hasColumn('pendaftaran_yudisium', 'token_qr_kaprodi')) {
                $table->dropUnique(['token_qr_kaprodi']);
                $table->dropColumn('token_qr_kaprodi');
            }
        });

        $layanan = Layanan::query()->where('kode', '15_16')->first();
        if (! $layanan) {
            return;
        }

        PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('kode_slot', 'surat_persetujuan_yudisium_ttd')
            ->update([
                'nama_persyaratan' => 'Surat Persetujuan Yudisium (Scan TTD Basah)',
                'deskripsi' => 'Scan Surat Persetujuan Yudisium yang sudah ditandatangani basah oleh Dosen PA dan Kaprodi.',
            ]);
    }
};
