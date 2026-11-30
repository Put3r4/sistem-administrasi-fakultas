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
        Schema::create('jabatan_dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->string('nama_lab')->nullable();
            $table->date('mulai');
            $table->date('berakhir')->nullable();
            $table->foreignId('ditetapkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('relasi_akademik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('users')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->string('status', 30)->default('menunggu_konfirmasi');
            $table->foreignId('diajukan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('dikonfirmasi_pada')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->date('mulai')->nullable();
            $table->date('berakhir')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('relasi_akademik');
        Schema::dropIfExists('jabatan_dosen');
    }
};
