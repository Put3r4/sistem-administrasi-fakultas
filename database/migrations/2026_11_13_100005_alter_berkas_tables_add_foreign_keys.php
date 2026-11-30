<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('berkas', function (Blueprint $table) {
            $table->foreign('pengajuan_id')->references('id')->on('pengajuan')->cascadeOnDelete();
            $table->foreign('persyaratan_id')->references('id')->on('persyaratan_layanan')->restrictOnDelete();
        });

        Schema::table('berkas_profil', function (Blueprint $table) {
            $table->foreign('periode_id')->references('id')->on('periode_akademik')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('berkas', function (Blueprint $table) {
                $table->dropForeign(['pengajuan_id']);
                $table->dropForeign(['persyaratan_id']);
            });

            Schema::table('berkas_profil', function (Blueprint $table) {
                $table->dropForeign(['periode_id']);
            });
        }
    }
};
