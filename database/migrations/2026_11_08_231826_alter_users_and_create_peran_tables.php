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
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'name') && ! Schema::hasColumn('users', 'nama')) {
                    $table->renameColumn('name', 'nama');
                }
                if (! Schema::hasColumn('users', 'status_akun')) {
                    $table->string('status_akun', 20)->default('menunggu');
                }
                if (! Schema::hasColumn('users', 'alasan_penolakan')) {
                    $table->text('alasan_penolakan')->nullable();
                }
                if (! Schema::hasColumn('users', 'berlaku_hingga')) {
                    $table->date('berlaku_hingga')->nullable();
                }
                if (! Schema::hasColumn('users', 'diverifikasi_oleh')) {
                    $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('users', 'diverifikasi_pada')) {
                    $table->dateTime('diverifikasi_pada')->nullable();
                }
            });
        }

        if (! Schema::hasTable('peran')) {
            Schema::create('peran', function (Blueprint $table) {
                $table->id();
                $table->string('kode', 30)->unique();
                $table->string('nama', 60);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('peran_user')) {
            Schema::create('peran_user', function (Blueprint $table) {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('peran_id')->constrained('peran')->cascadeOnDelete();
                $table->primary(['user_id', 'peran_id']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('peran_user')) {
            Schema::dropIfExists('peran_user');
        }

        if (Schema::hasTable('peran')) {
            Schema::dropIfExists('peran');
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'diverifikasi_oleh')) {
                    $table->dropForeign(['diverifikasi_oleh']);
                    $table->dropColumn('diverifikasi_oleh');
                }
                if (Schema::hasColumn('users', 'diverifikasi_pada')) {
                    $table->dropColumn('diverifikasi_pada');
                }
                if (Schema::hasColumn('users', 'berlaku_hingga')) {
                    $table->dropColumn('berlaku_hingga');
                }
                if (Schema::hasColumn('users', 'alasan_penolakan')) {
                    $table->dropColumn('alasan_penolakan');
                }
                if (Schema::hasColumn('users', 'status_akun')) {
                    $table->dropColumn('status_akun');
                }
                if (Schema::hasColumn('users', 'nama') && ! Schema::hasColumn('users', 'name')) {
                    $table->renameColumn('nama', 'name');
                }
            });
        }
    }
};
