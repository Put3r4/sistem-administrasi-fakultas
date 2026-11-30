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
        Schema::create('pengaturan_sistem', function (Blueprint $table) {
            $table->id();
            $table->string('kunci')->unique();
            $table->text('nilai')->nullable();
            $table->string('kategori')->default('identitas'); // 'identitas', 'kontak', 'tampilan'
            $table->string('deskripsi')->nullable();
            $table->string('tipe_data')->default('string'); // 'string', 'text', 'email', 'number', 'boolean'
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('kategori');
        });

        $now = now();
        DB::table('pengaturan_sistem')->insert([
            [
                'kunci' => 'instansi_nama_fakultas',
                'nilai' => 'Fakultas Rekayasa Sistem',
                'kategori' => 'identitas',
                'deskripsi' => 'Nama resmi fakultas dalam dokumen dan kop surat',
                'tipe_data' => 'string',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'instansi_nama_universitas',
                'nilai' => 'Universitas Teknologi Sumbawa',
                'kategori' => 'identitas',
                'deskripsi' => 'Nama resmi universitas naungan fakultas',
                'tipe_data' => 'string',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'kontak_whatsapp_tu',
                'nilai' => '6281353840363',
                'kategori' => 'kontak',
                'deskripsi' => 'Nomor WhatsApp resmi Tata Usaha FRS untuk layanan cepat',
                'tipe_data' => 'string',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'kontak_email_tu',
                'nilai' => 'frs@uts.ac.id',
                'kategori' => 'kontak',
                'deskripsi' => 'Surel resmi Tata Usaha Fakultas Rekayasa Sistem',
                'tipe_data' => 'email',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'kontak_alamat',
                'nilai' => 'Jl. Raya Olat Maras Batu Alang, Pernek, Kec. Moyo Hulu, Kabupaten Sumbawa, Nusa Tenggara Barat 84371, Indonesia',
                'kategori' => 'kontak',
                'deskripsi' => 'Alamat kampus fisik Fakultas Rekayasa Sistem',
                'tipe_data' => 'text',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'kontak_peta_lat',
                'nilai' => '-8.570304281531843',
                'kategori' => 'kontak',
                'deskripsi' => 'Titik koordinat lintang (latitude) kampus FRS',
                'tipe_data' => 'number',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'kontak_peta_lng',
                'nilai' => '117.43166316314387',
                'kategori' => 'kontak',
                'deskripsi' => 'Titik koordinat bujur (longitude) kampus FRS',
                'tipe_data' => 'number',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'kontak_peta_tautan',
                'nilai' => 'https://maps.app.goo.gl/WHgEa5Gvd6cE2tDf7',
                'kategori' => 'kontak',
                'deskripsi' => 'Tautan langsung Google Maps resmi kampus',
                'tipe_data' => 'string',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'footer_teks',
                'nilai' => 'Sistem Administrasi Terpadu Fakultas Rekayasa Sistem (FRS) Universitas Teknologi Sumbawa',
                'kategori' => 'tampilan',
                'deskripsi' => 'Teks ringkas hak cipta dan nama sistem pada footer halaman dan dokumen',
                'tipe_data' => 'string',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kunci' => 'bantuan_jam_layanan',
                'nilai' => 'Senin - Jumat: 08.00 - 16.00 WITA (Istirahat: 12.00 - 13.30 WITA, Jumat: 11.30 - 13.30 WITA)',
                'kategori' => 'kontak',
                'deskripsi' => 'Jam operasional layanan konsultasi dan verifikasi Tata Usaha',
                'tipe_data' => 'string',
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pengaturan_sistem');
    }
};
