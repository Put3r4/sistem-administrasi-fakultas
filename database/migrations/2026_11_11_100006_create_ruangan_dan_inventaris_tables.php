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
        Schema::create('ruangan', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('jenis', 30);
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('kategori_inventaris', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        Schema::create('inventaris', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('nama');
            $table->foreignId('kategori_id')->constrained('kategori_inventaris')->cascadeOnUpdate()->restrictOnDelete();
            $table->foreignId('ruangan_id')->constrained('ruangan')->cascadeOnUpdate()->restrictOnDelete();
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('tersedia')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventaris');
        Schema::dropIfExists('kategori_inventaris');
        Schema::dropIfExists('ruangan');
    }
};
