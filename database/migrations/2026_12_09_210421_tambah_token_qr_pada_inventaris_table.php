<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('inventaris', function (Blueprint $table) {
            $table->string('token_qr', 32)->nullable()->unique()->after('foto_path');
        });

        DB::table('inventaris')
            ->whereNull('token_qr')
            ->orderBy('id')
            ->select('id')
            ->chunkById(100, function ($baris): void {
                foreach ($baris as $item) {
                    DB::table('inventaris')
                        ->where('id', $item->id)
                        ->update(['token_qr' => Str::random(32)]);
                }
            });

        Schema::table('inventaris', function (Blueprint $table) {
            $table->string('token_qr', 32)->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('inventaris', function (Blueprint $table) {
            $table->dropUnique(['token_qr']);
            $table->dropColumn('token_qr');
        });
    }
};
