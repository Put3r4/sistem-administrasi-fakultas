<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Perluasan tabel layanan
        Schema::table('layanan', function (Blueprint $table) {
            $table->string('mode_penandatanganan', 30)->default('AtasNama')->after('kerangka_pdf');
            $table->boolean('butuh_periode')->default(false)->after('mode_penandatanganan');
            $table->boolean('bisa_kelompok')->default(false)->after('butuh_periode');
            $table->unsignedTinyInteger('min_anggota')->default(1)->after('bisa_kelompok');
            $table->unsignedTinyInteger('max_anggota')->default(1)->after('min_anggota');
            $table->string('template_pdf', 100)->nullable()->after('max_anggota');
        });

        // 2. Perluasan tabel pengajuan (pengajuan_sebelumnya_id)
        Schema::table('pengajuan', function (Blueprint $table) {
            $table->foreignUuid('pengajuan_sebelumnya_id')
                ->nullable()
                ->after('periode_id')
                ->constrained('pengajuan')
                ->nullOnDelete();
        });

        // 3. Perluasan tabel kolom_layanan (kondisional)
        Schema::table('kolom_layanan', function (Blueprint $table) {
            $table->string('kondisi_kolom', 50)->nullable()->after('wajib');
            $table->string('kondisi_nilai', 50)->nullable()->after('kondisi_kolom');
            $table->string('kondisi_operator', 10)->default('=')->after('kondisi_nilai');
        });

        // 4. Perluasan tabel persyaratan_layanan (kondisional)
        Schema::table('persyaratan_layanan', function (Blueprint $table) {
            $table->string('kondisi_kolom', 50)->nullable()->after('ukuran_maks_mb');
            $table->string('kondisi_nilai', 50)->nullable()->after('kondisi_kolom');
            $table->string('kondisi_operator', 10)->default('=')->after('kondisi_nilai');
        });

        // 5. Perluasan tabel anggota_kelompok (user_id & peran)
        Schema::table('anggota_kelompok', function (Blueprint $table) {
            $table->foreignId('user_id')
                ->nullable()
                ->after('pengajuan_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->string('peran', 20)->default('anggota')->after('is_ketua');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('anggota_kelompok', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'peran']);
        });

        Schema::table('persyaratan_layanan', function (Blueprint $table) {
            $table->dropColumn(['kondisi_kolom', 'kondisi_nilai', 'kondisi_operator']);
        });

        Schema::table('kolom_layanan', function (Blueprint $table) {
            $table->dropColumn(['kondisi_kolom', 'kondisi_nilai', 'kondisi_operator']);
        });

        Schema::table('pengajuan', function (Blueprint $table) {
            $table->dropForeign(['pengajuan_sebelumnya_id']);
            $table->dropColumn(['pengajuan_sebelumnya_id']);
        });

        Schema::table('layanan', function (Blueprint $table) {
            $table->dropColumn([
                'mode_penandatanganan',
                'butuh_periode',
                'bisa_kelompok',
                'min_anggota',
                'max_anggota',
                'template_pdf',
            ]);
        });
    }
};
