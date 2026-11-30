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
        if (Schema::hasTable('konten_beranda')) {
            Schema::table('konten_beranda', function (Blueprint $table) {
                if (! Schema::hasColumn('konten_beranda', 'target_peran')) {
                    $table->json('target_peran')->nullable()->after('kategori');
                }
                if (! Schema::hasColumn('konten_beranda', 'lampiran_path')) {
                    $table->string('lampiran_path')->nullable()->after('gambar_sampul');
                }
                if (! Schema::hasColumn('konten_beranda', 'lampiran_nama')) {
                    $table->string('lampiran_nama')->nullable()->after('lampiran_path');
                }
                if (! Schema::hasColumn('konten_beranda', 'mulai_tayang')) {
                    $table->dateTime('mulai_tayang')->nullable()->after('diterbitkan_pada');
                }
                if (! Schema::hasColumn('konten_beranda', 'selesai_tayang')) {
                    $table->dateTime('selesai_tayang')->nullable()->after('mulai_tayang');
                }
                if (! Schema::hasColumn('konten_beranda', 'notifikasi_terkirim_pada')) {
                    $table->dateTime('notifikasi_terkirim_pada')->nullable()->after('selesai_tayang');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('konten_beranda')) {
            Schema::table('konten_beranda', function (Blueprint $table) {
                foreach (['notifikasi_terkirim_pada', 'selesai_tayang', 'mulai_tayang', 'lampiran_nama', 'lampiran_path', 'target_peran'] as $kolom) {
                    if (Schema::hasColumn('konten_beranda', $kolom)) {
                        $table->dropColumn($kolom);
                    }
                }
            });
        }
    }
};
