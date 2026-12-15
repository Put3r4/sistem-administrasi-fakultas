<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah relasi dosen pembimbing pada pencatatan prestasi.
     * Nama teks tetap disimpan agar tampilan dan ekspor yang sudah ada tidak berubah.
     */
    public function up(): void
    {
        Schema::table('prestasi_mahasiswa', function (Blueprint $table) {
            $table->foreignId('dosen_pembimbing_id')
                ->nullable()
                ->after('nama_pembimbing')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Hapus relasi dosen pembimbing.
     */
    public function down(): void
    {
        Schema::table('prestasi_mahasiswa', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dosen_pembimbing_id');
        });
    }
};
