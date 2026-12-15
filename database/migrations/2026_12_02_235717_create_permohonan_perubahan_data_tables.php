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
        Schema::create('permohonan_perubahan_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('menunggu')->index();
            $table->text('alasan');
            $table->foreignId('berkas_bukti_id')->nullable()->constrained('berkas')->nullOnDelete();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->text('catatan_keputusan')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('item_permohonan_perubahan_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan_perubahan_data')->cascadeOnDelete();
            $table->string('kolom', 30);
            $table->text('nilai_lama')->nullable();
            $table->text('nilai_baru');
            $table->timestamps();

            $table->index(['permohonan_id', 'kolom']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('item_permohonan_perubahan_data');
        Schema::dropIfExists('permohonan_perubahan_data');
    }
};
