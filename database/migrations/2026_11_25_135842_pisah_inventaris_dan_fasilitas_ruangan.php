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
        if (Schema::hasTable('inventaris')) {
            Schema::table('inventaris', function (Blueprint $table) {
                $table->dropForeign(['ruangan_id']);
            });

            Schema::table('inventaris', function (Blueprint $table) {
                $table->unsignedBigInteger('ruangan_id')->nullable()->change();
                $table->foreign('ruangan_id')
                    ->references('id')
                    ->on('ruangan')
                    ->cascadeOnUpdate()
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasTable('fasilitas_ruangan')) {
            Schema::create('fasilitas_ruangan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ruangan_id')->constrained('ruangan')->cascadeOnDelete();
                $table->string('nama', 150);
                $table->unsignedInteger('jumlah')->default(1);
                $table->string('kondisi', 50)->default('Baik');
                $table->string('keterangan', 255)->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('peminjaman_ruangan') && ! Schema::hasColumn('peminjaman_ruangan', 'aset_terlampir')) {
            Schema::table('peminjaman_ruangan', function (Blueprint $table) {
                $table->json('aset_terlampir')->nullable()->after('catatan_admin');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('peminjaman_ruangan') && Schema::hasColumn('peminjaman_ruangan', 'aset_terlampir')) {
            Schema::table('peminjaman_ruangan', function (Blueprint $table) {
                $table->dropColumn('aset_terlampir');
            });
        }

        Schema::dropIfExists('fasilitas_ruangan');

        if (Schema::hasTable('inventaris')) {
            Schema::table('inventaris', function (Blueprint $table) {
                $table->dropForeign(['ruangan_id']);
            });

            Schema::table('inventaris', function (Blueprint $table) {
                $table->unsignedBigInteger('ruangan_id')->nullable(false)->change();
                $table->foreign('ruangan_id')
                    ->references('id')
                    ->on('ruangan')
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();
            });
        }
    }
};
