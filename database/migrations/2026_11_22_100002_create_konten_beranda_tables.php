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
        Schema::create('konten_beranda', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->string('kategori')->default('berita'); // 'berita', 'pengumuman'
            $table->text('ringkasan');
            $table->longText('isi');
            $table->string('gambar_sampul')->nullable();
            $table->string('status')->default('tayang'); // 'draf', 'tayang'
            $table->boolean('disematkan')->default(false);
            $table->foreignId('penulis_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('diterbitkan_pada')->nullable();
            $table->timestamps();

            $table->index(['status', 'disematkan', 'diterbitkan_pada']);
            $table->index('kategori');
        });

        Schema::create('halaman_statis', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique(); // 'visi-misi', 'struktur-organisasi', 'kontak'
            $table->string('judul');
            $table->longText('isi');
            $table->string('gambar')->nullable();
            $table->foreignId('diperbarui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Isi awal halaman statis dari data profil fakultas yang ada (Audit M7-0)
        $now = now();
        DB::table('halaman_statis')->insert([
            [
                'slug' => 'visi-misi',
                'judul' => 'Visi, Misi & Tujuan Fakultas Rekayasa Sistem',
                'isi' => "### Visi Utama Fakultas\n\n> \"Menjadi Fakultas Yang Terkemuka Di Bidang Rekayasa Teknologi Berbasis Kearifan lokal Yang Menghasilkan Lulusan Berkompeten Dan Berkarakter Serta Memiliki Daya Saing Di Tingkat Nasional\"\n\n---\n\n### Misi Fakultas\n1. Melaksanakan Sistem Penjaminan Mutu internal sesuai Standar Nasional Pendidikan Tinggi (SN Dikti).\n2. Mengkoordinasi dan membina seluruh sivitas akademika fakultas dalam penyelenggaraan Tridharma Perguruan Tinggi yang berkesinambungan.\n3. Meningkatkan pembinaan softskill dan hardskill dalam pengembangan potensi diri serta prestasi mahasiswa di berbagai tingkatan.\n4. Menghasilkan lulusan sarjana teknik yang berkompeten, berkarakter luhur, dan berdaya saing tinggi di dunia kerja.",
                'gambar' => null,
                'diperbarui_oleh' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'struktur-organisasi',
                'judul' => 'Struktur Organisasi Fakultas Rekayasa Sistem',
                'isi' => "### Struktur Pimpinan & Tata Pamong\n\n- **Dekan**: Muhamad Hidayat, Ph.D (NIDN. 0803097102)\n- **Wakil Dekan**: Nora Dery Sofya, S.Kom., M.M.Inov\n\n### Program Studi di Bawah Fakultas\n1. S1 Informatika\n2. S1 Teknik Elektro\n3. S1 Teknik Mesin\n4. S1 Teknik Industri\n\n### Unit Penjaminan Mutu & Riset\n- **Ketua Unit Penjamin Mutu Fakultas (UPMF)**: Yudi Mulyanto, S.Kom., M.Kom\n- **Manajer Riset & Pengabdian**: Shinta Esabella, S.T., M.TI",
                'gambar' => null,
                'diperbarui_oleh' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'slug' => 'kontak',
                'judul' => 'Pusat Informasi & Layanan Tata Usaha FRS',
                'isi' => "### Informasi Kontak Resmi Tata Usaha\n\n- **Lembaga**: Fakultas Rekayasa Sistem, Universitas Teknologi Sumbawa\n- **Alamat**: Jl. Raya Olat Maras Batu Alang, Pernek, Kec. Moyo Hulu, Kab. Sumbawa, NTB 84371\n- **Surel Resmi**: frs@uts.ac.id\n- **WhatsApp Resmi**: +62 813-5384-0363\n\n### Jam Operasional Layanan\n- **Senin - Kamis**: 08.00 - 16.00 WITA (Istirahat 12.00 - 13.30 WITA)\n- **Jumat**: 08.00 - 16.00 WITA (Istirahat 11.30 - 13.30 WITA)",
                'gambar' => null,
                'diperbarui_oleh' => null,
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
        Schema::dropIfExists('halaman_statis');
        Schema::dropIfExists('konten_beranda');
    }
};
