<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('persyaratan_layanan') && ! Schema::hasColumn('persyaratan_layanan', 'tahap_unggah')) {
            Schema::table('persyaratan_layanan', function (Blueprint $table) {
                $table->string('tahap_unggah', 30)->default('awal')->after('wajib')->index();
            });
        }

        if (Schema::hasTable('pengajuan')) {
            Schema::table('pengajuan', function (Blueprint $table) {
                $table->string('status', 40)->default('Draf')->change();
                if (! Schema::hasColumn('pengajuan', 'batas_ttd_luar_pada')) {
                    $table->dateTime('batas_ttd_luar_pada')->nullable()->after('diunduh_pertama_pada')->index();
                }
                if (! Schema::hasColumn('pengajuan', 'pengingat_ttd_luar_terkirim_pada')) {
                    $table->dateTime('pengingat_ttd_luar_terkirim_pada')->nullable()->after('batas_ttd_luar_pada');
                }
            });
        }

        if (Schema::hasTable('linimasa_pengajuan')) {
            Schema::table('linimasa_pengajuan', function (Blueprint $table) {
                $table->string('status_dari', 40)->nullable()->change();
                $table->string('status_ke', 40)->change();
            });
        }

        if (Schema::hasTable('dokumen')) {
            Schema::table('dokumen', function (Blueprint $table) {
                $table->string('status', 35)->default('Sah')->change();
                if (! Schema::hasColumn('dokumen', 'kode_kontrol')) {
                    $table->string('kode_kontrol', 24)->nullable()->unique()->after('token_qr');
                }
                if (! Schema::hasColumn('dokumen', 'berkas_dihapus_retensi_pada')) {
                    $table->dateTime('berkas_dihapus_retensi_pada')->nullable()->after('alasan_pembatalan');
                }
            });
        }

        if (Schema::hasTable('audit_verifikasi_qr')) {
            Schema::table('audit_verifikasi_qr', function (Blueprint $table) {
                $table->string('status_hasil', 35)->change();
            });
        }

        if (Schema::hasTable('berkas') && ! Schema::hasColumn('berkas', 'dihapus_retensi_pada')) {
            Schema::table('berkas', function (Blueprint $table) {
                $table->dateTime('dihapus_retensi_pada')->nullable()->after('metadata')->index();
            });
        }

        // Konfigurasi Layanan 12 (Pindah Universitas):
        // Slot Formulir berparaf 4 pejabat dipindahkan ke tahap pasca_persetujuan (setelah dokumen TTD Dekan diterbitkan).
        if (Schema::hasTable('layanan') && Schema::hasTable('persyaratan_layanan')) {
            $layanan12Id = DB::table('layanan')->where('kode', '12')->value('id');
            if ($layanan12Id !== null) {
                DB::table('persyaratan_layanan')
                    ->where('layanan_id', $layanan12Id)
                    ->where('kode_slot', 'pindah_formulir_paraf')
                    ->update([
                        'tahap_unggah' => 'pasca_persetujuan',
                        'ukuran_maks_mb' => 5,
                        'deskripsi' => 'Unggah hasil pindaian Formulir Pindah Universitas ber-TTD Dekan yang telah ditandatangani Orang Tua/Wali serta diparaf Kepala Perpustakaan, Direktur Keuangan, dan Direktur Akademik.',
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('berkas') && Schema::hasColumn('berkas', 'dihapus_retensi_pada')) {
            Schema::table('berkas', function (Blueprint $table) {
                $table->dropIndex(['dihapus_retensi_pada']);
                $table->dropColumn('dihapus_retensi_pada');
            });
        }

        if (Schema::hasTable('dokumen')) {
            Schema::table('dokumen', function (Blueprint $table) {
                if (Schema::hasColumn('dokumen', 'kode_kontrol')) {
                    $table->dropUnique(['kode_kontrol']);
                    $table->dropColumn('kode_kontrol');
                }
                if (Schema::hasColumn('dokumen', 'berkas_dihapus_retensi_pada')) {
                    $table->dropColumn('berkas_dihapus_retensi_pada');
                }
            });
        }

        if (Schema::hasTable('pengajuan')) {
            Schema::table('pengajuan', function (Blueprint $table) {
                if (Schema::hasColumn('pengajuan', 'pengingat_ttd_luar_terkirim_pada')) {
                    $table->dropColumn('pengingat_ttd_luar_terkirim_pada');
                }
                if (Schema::hasColumn('pengajuan', 'batas_ttd_luar_pada')) {
                    $table->dropIndex(['batas_ttd_luar_pada']);
                    $table->dropColumn('batas_ttd_luar_pada');
                }
            });
        }

        if (Schema::hasTable('persyaratan_layanan') && Schema::hasColumn('persyaratan_layanan', 'tahap_unggah')) {
            Schema::table('persyaratan_layanan', function (Blueprint $table) {
                $table->dropIndex(['tahap_unggah']);
                $table->dropColumn('tahap_unggah');
            });
        }
    }
};
