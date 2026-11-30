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
        Schema::create('berkas', function (Blueprint $table) {
            $table->id();
            $table->uuid('pengajuan_id')->nullable();
            $table->unsignedBigInteger('persyaratan_id')->nullable();
            $table->string('jenis', 30);
            $table->integer('versi')->default(1);
            $table->boolean('aktif')->default(true);
            $table->string('path_privat');
            $table->string('nama_asli');
            $table->string('mime', 100);
            $table->unsignedBigInteger('ukuran');
            $table->string('hash_sha256', 64);
            $table->boolean('sensitif')->default(false);
            $table->foreignId('diunggah_oleh')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('berkas_profil', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->unsignedBigInteger('periode_id')->nullable();
            $table->foreignId('berkas_id')->constrained('berkas')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('berkas_profil');
        Schema::dropIfExists('berkas');
    }
};
