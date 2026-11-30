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
        if (Schema::hasTable('profil_dosen') && ! Schema::hasColumn('profil_dosen', 'is_pembimbing_akademik')) {
            Schema::table('profil_dosen', function (Blueprint $table) {
                $table->boolean('is_pembimbing_akademik')->default(false)->after('no_wa');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('profil_dosen') && Schema::hasColumn('profil_dosen', 'is_pembimbing_akademik')) {
            Schema::table('profil_dosen', function (Blueprint $table) {
                $table->dropColumn('is_pembimbing_akademik');
            });
        }
    }
};
