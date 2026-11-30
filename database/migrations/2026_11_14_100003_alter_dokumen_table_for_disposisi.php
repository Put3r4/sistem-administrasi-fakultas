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
        Schema::table('dokumen', function (Blueprint $table) {
            $table->uuid('pengajuan_id')->nullable()->change();
            $table->string('jenis_dokumen', 50)->default('pengajuan')->after('pengajuan_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dokumen', function (Blueprint $table) {
            $table->dropColumn('jenis_dokumen');
            $table->uuid('pengajuan_id')->nullable(false)->change();
        });
    }
};
