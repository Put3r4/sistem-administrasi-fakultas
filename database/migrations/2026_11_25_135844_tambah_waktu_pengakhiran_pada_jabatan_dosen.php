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
        if (Schema::hasTable('jabatan_dosen')) {
            Schema::table('jabatan_dosen', function (Blueprint $table) {
                if (! Schema::hasColumn('jabatan_dosen', 'diakhiri_pada')) {
                    $table->dateTime('diakhiri_pada')->nullable()->after('berakhir');
                }
                if (! Schema::hasColumn('jabatan_dosen', 'diakhiri_oleh')) {
                    $table->foreignId('diakhiri_oleh')->nullable()->after('diakhiri_pada')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('jabatan_dosen', 'alasan_pengakhiran')) {
                    $table->text('alasan_pengakhiran')->nullable()->after('diakhiri_oleh');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('jabatan_dosen')) {
            Schema::table('jabatan_dosen', function (Blueprint $table) {
                if (Schema::hasColumn('jabatan_dosen', 'diakhiri_oleh')) {
                    $table->dropForeign(['diakhiri_oleh']);
                    $table->dropColumn('diakhiri_oleh');
                }
                if (Schema::hasColumn('jabatan_dosen', 'diakhiri_pada')) {
                    $table->dropColumn('diakhiri_pada');
                }
                if (Schema::hasColumn('jabatan_dosen', 'alasan_pengakhiran')) {
                    $table->dropColumn('alasan_pengakhiran');
                }
            });
        }
    }
};
