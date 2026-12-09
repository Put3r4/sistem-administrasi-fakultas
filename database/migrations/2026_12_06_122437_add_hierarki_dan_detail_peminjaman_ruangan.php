<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ruangan', function (Blueprint $table) {
            $table->foreignId('parent_id')
                ->nullable()
                ->after('id')
                ->constrained('ruangan')
                ->nullOnDelete();
        });

        Schema::table('peminjaman_ruangan', function (Blueprint $table) {
            $table->string('mode_lingkup', 20)->default('sebagian')->after('ruangan_id');
        });

        Schema::create('detail_peminjaman_ruangan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_ruangan_id')->constrained('peminjaman_ruangan')->cascadeOnDelete();
            $table->foreignId('ruangan_id')->constrained('ruangan')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['peminjaman_ruangan_id', 'ruangan_id'], 'detail_pinjam_ruangan_unik');
        });

        // Backfill: setiap peminjaman lama punya satu baris detail dari ruangan_id header
        DB::table('peminjaman_ruangan')->orderBy('id')->chunkById(100, function ($rows) {
            $now = now();
            $insert = [];
            foreach ($rows as $row) {
                $insert[] = [
                    'peminjaman_ruangan_id' => $row->id,
                    'ruangan_id' => $row->ruangan_id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            if ($insert !== []) {
                DB::table('detail_peminjaman_ruangan')->insert($insert);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detail_peminjaman_ruangan');

        Schema::table('peminjaman_ruangan', function (Blueprint $table) {
            $table->dropColumn('mode_lingkup');
        });

        Schema::table('ruangan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
        });
    }
};
