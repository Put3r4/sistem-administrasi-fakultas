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
        Schema::create('profil_mahasiswa', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('nim', 20)->unique();
            $table->foreignId('prodi_id')->constrained('prodi')->restrictOnDelete();
            $table->string('angkatan', 4);
            $table->string('tempat_lahir');
            $table->date('tanggal_lahir');
            $table->text('alamat');
            $table->string('no_wa');
            $table->foreignId('dosen_pa_sementara_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('profil_dosen', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('nidn', 20)->unique();
            $table->foreignId('prodi_id')->constrained('prodi')->restrictOnDelete();
            $table->string('gelar')->nullable();
            $table->string('no_wa')->nullable();
            $table->timestamps();
        });

        Schema::create('profil_pejabat', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('nip_nidn', 20)->unique();
            $table->string('jabatan_struktural');
            $table->string('no_wa')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profil_pejabat');
        Schema::dropIfExists('profil_dosen');
        Schema::dropIfExists('profil_mahasiswa');
    }
};
