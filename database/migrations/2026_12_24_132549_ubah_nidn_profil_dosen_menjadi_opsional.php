<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jadikan NIDN pada profil_dosen bersifat opsional (nullable) dengan tetap mempertahankan
     * indeks unik untuk nilai NIDN yang diisi.
     */
    public function up(): void
    {
        if (Schema::hasTable('profil_dosen') && Schema::hasColumn('profil_dosen', 'nidn')) {
            Schema::table('profil_dosen', function (Blueprint $table): void {
                $table->string('nidn', 20)->nullable()->change();
            });
        }
    }

    /**
     * Kembalikan perubahan (hanya aman bila tidak ada baris dengan nidn NULL).
     */
    public function down(): void
    {
        // Dibiarkan non-destruktif agar data dosen tanpa NIDN tidak rusak saat rollback.
    }
};
