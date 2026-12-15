<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kelengkapan yang melekat pada satu barang inventaris (bukan baris stok).
     */
    public function up(): void
    {
        Schema::create('kelengkapan_inventaris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventaris_id')->constrained('inventaris')->cascadeOnDelete();
            $table->string('nama', 150);
            $table->string('kode', 50)->nullable();
            $table->unsignedInteger('jumlah')->default(1);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();

            $table->unique(['inventaris_id', 'kode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelengkapan_inventaris');
    }
};
