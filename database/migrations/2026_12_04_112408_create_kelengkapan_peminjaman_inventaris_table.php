<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Snapshot kelengkapan yang ikut tercatat pada tiap detail peminjaman inventaris.
     */
    public function up(): void
    {
        Schema::create('kelengkapan_peminjaman_inventaris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('detail_peminjaman_id')
                ->constrained('detail_peminjaman_inventaris')
                ->cascadeOnDelete();
            $table->string('nama', 150);
            $table->string('kode', 50)->nullable();
            $table->unsignedInteger('jumlah')->default(1);
            $table->unsignedInteger('urutan')->default(0);
            // null = belum diperiksa; kembali | rusak | hilang
            $table->string('kondisi_kembali', 20)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelengkapan_peminjaman_inventaris');
    }
};
