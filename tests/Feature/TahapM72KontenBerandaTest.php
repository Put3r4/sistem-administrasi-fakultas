<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Models\HalamanStatis;
use App\Models\KontenBeranda;
use App\Models\Peran;
use App\Models\User;
use App\Notifications\PengumumanDiterbitkan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM72KontenBerandaTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wakilDekan;

    protected User $dosen;

    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');

        $peranSA = Peran::firstOrCreate(['kode' => PeranKode::SuperAdmin->value], ['nama' => 'Super Admin']);
        $peranAF = Peran::firstOrCreate(['kode' => PeranKode::AdminFakultas->value], ['nama' => 'Admin Fakultas']);
        $peranDekan = Peran::firstOrCreate(['kode' => PeranKode::Dekan->value], ['nama' => 'Dekan']);
        $peranWadek = Peran::firstOrCreate(['kode' => PeranKode::WakilDekan->value], ['nama' => 'Wakil Dekan']);
        $peranDsn = Peran::firstOrCreate(['kode' => PeranKode::Dosen->value], ['nama' => 'Dosen']);
        $peranMhs = Peran::firstOrCreate(['kode' => PeranKode::Mahasiswa->value], ['nama' => 'Mahasiswa']);

        $this->superAdmin = User::factory()->create(['status_akun' => 'aktif']);
        $this->superAdmin->perans()->attach($peranSA);

        $this->adminFakultas = User::factory()->create(['status_akun' => 'aktif']);
        $this->adminFakultas->perans()->attach($peranAF);

        $this->dekan = User::factory()->create(['status_akun' => 'aktif']);
        $this->dekan->perans()->attach($peranDekan);

        $this->wakilDekan = User::factory()->create(['status_akun' => 'aktif']);
        $this->wakilDekan->perans()->attach($peranWadek);

        $this->dosen = User::factory()->create(['status_akun' => 'aktif']);
        $this->dosen->perans()->attach($peranDsn);

        $this->mahasiswa = User::factory()->create(['status_akun' => 'aktif']);
        $this->mahasiswa->perans()->attach($peranMhs);
    }

    /**
     * 1. Super Admin, Admin Fakultas, Dekan, dan Wakil Dekan dapat mengelola (lihat + buat/edit/hapus) pengumuman.
     */
    public function test_empat_peran_pengelola_dapat_melihat_dan_membuat_pengumuman(): void
    {
        Notification::fake();

        // A. Admin Fakultas membuat pengumuman baru dengan lampiran & rentang WITA
        $lampiranPdf = UploadedFile::fake()->create('edaran-yudisium.pdf', 300, 'application/pdf');
        $responseStore = $this->actingAs($this->adminFakultas)->post(route('dasbor.pengumuman.store'), [
            'judul' => 'Jadwal Yudisium Periode Genap 2026',
            'kategori' => 'pengumuman',
            'target_peran' => ['mahasiswa', 'dosen'],
            'ringkasan' => 'Pendaftaran yudisium telah dibuka mulai 1 Maret 2026.',
            'isi' => "## Ketentuan Yudisium\n- Bebas pustaka\n- Transkrip akhir",
            'status' => 'tayang',
            'mulai_tayang' => now('Asia/Makassar')->subHour()->format('d/m/Y H:i'),
            'selesai_tayang' => now('Asia/Makassar')->addDays(7)->format('d/m/Y H:i'),
            'disematkan' => 1,
            'lampiran' => $lampiranPdf,
        ]);

        $responseStore->assertRedirect(route('dasbor.pengumuman.index', ['tampilan' => 'kelola']));
        $this->assertDatabaseHas('konten_beranda', [
            'judul' => 'Jadwal Yudisium Periode Genap 2026',
            'kategori' => 'pengumuman',
            'disematkan' => 1,
            'status' => 'tayang',
            'lampiran_nama' => 'edaran-yudisium.pdf',
        ]);

        // Notifikasi dikirim ke Mahasiswa & Dosen (bukan Dekan karena target_peran spesifik)
        Notification::assertSentTo($this->mahasiswa, PengumumanDiterbitkan::class);
        Notification::assertSentTo($this->dosen, PengumumanDiterbitkan::class);
        Notification::assertNotSentTo($this->dekan, PengumumanDiterbitkan::class);

        $konten = KontenBeranda::where('judul', 'Jadwal Yudisium Periode Genap 2026')->firstOrFail();
        Storage::disk('local')->assertExists($konten->lampiran_path);

        // B. Dekan & Wakil Dekan juga dapat membuka mode Lihat & Kelola serta menyunting pengumuman
        $this->actingAs($this->dekan)->get(route('dasbor.pengumuman.index'))->assertOk()->assertSee('Buat Pengumuman');
        $this->actingAs($this->wakilDekan)->get(route('dasbor.pengumuman.index'))->assertOk()->assertSee('Buat Pengumuman');

        $responseUpdate = $this->actingAs($this->superAdmin)->put(route('dasbor.pengumuman.update', $konten), [
            'judul' => 'Jadwal Yudisium Periode Genap 2026 (Diperbarui)',
            'kategori' => 'pengumuman',
            'target_peran' => ['mahasiswa'],
            'ringkasan' => 'Pendaftaran yudisium diperpanjang hingga 15 Maret 2026.',
            'isi' => "## Ketentuan Yudisium Revisi\n- Bebas pustaka\n- Transkrip akhir",
            'status' => 'tayang',
            'disematkan' => 0,
        ]);

        $responseUpdate->assertRedirect(route('dasbor.pengumuman.index', ['tampilan' => 'kelola']));
        $this->assertDatabaseHas('konten_beranda', [
            'id' => $konten->id,
            'judul' => 'Jadwal Yudisium Periode Genap 2026 (Diperbarui)',
            'disematkan' => 0,
        ]);

        // C. Penghapusan membersihkan lampiran fisik dan baris basis data
        $responseDelete = $this->actingAs($this->dekan)->delete(route('dasbor.pengumuman.destroy', $konten));
        $responseDelete->assertRedirect(route('dasbor.pengumuman.index', ['tampilan' => 'kelola']));
        $this->assertDatabaseMissing('konten_beranda', ['id' => $konten->id]);
        Storage::disk('local')->assertMissing($konten->lampiran_path);
    }

    /**
     * 2. Simpan sebagai draf tidak mengirim notifikasi; terbitkan mengirim notifikasi & dapat diunduh peran target.
     */
    public function test_simpan_draf_dan_terbitkan_pengumuman_dengan_rentang_wita(): void
    {
        Notification::fake();

        $this->actingAs($this->wakilDekan)->post(route('dasbor.pengumuman.store'), [
            'judul' => 'Draf Jadwal Wisuda November',
            'target_peran' => ['mahasiswa'],
            'ringkasan' => 'Disimpan sebagai draf terlebih dahulu.',
            'isi' => 'Rincian draf wisuda.',
            'status' => 'draf',
            'aksi_simpan' => 'draf',
            'mulai_tayang' => now('Asia/Makassar')->subMinutes(30)->format('d/m/Y H:i'),
            'selesai_tayang' => now('Asia/Makassar')->addDays(5)->format('d/m/Y H:i'),
        ])->assertRedirect(route('dasbor.pengumuman.index', ['tampilan' => 'kelola']));

        Notification::assertNothingSent();

        // Bersihkan flash sesi pengelola sebelum mengecek tampilan sebagai Mahasiswa (sesi terpisah)
        $this->flushSession();

        // Mahasiswa belum melihat draf
        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.pengumuman.index'))
            ->assertOk()
            ->assertSee('Belum Ada Pengumuman Aktif')
            ->assertDontSee('Draf Jadwal Wisuda November');

        $draf = KontenBeranda::where('judul', 'Draf Jadwal Wisuda November')->firstOrFail();

        $this->flushSession();

        // Terbitkan sekarang
        $this->actingAs($this->wakilDekan)
            ->post(route('dasbor.pengumuman.terbitkan', $draf))
            ->assertRedirect(route('dasbor.pengumuman.index', ['tampilan' => 'kelola']));

        Notification::assertSentTo($this->mahasiswa, PengumumanDiterbitkan::class);
        Notification::assertNotSentTo($this->dosen, PengumumanDiterbitkan::class);

        $this->flushSession();

        // Mahasiswa melihat pengumuman tayang, sedangkan Dosen tidak melihat pengumuman khusus Mahasiswa
        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.pengumuman.index'))
            ->assertOk()
            ->assertSee('Draf Jadwal Wisuda November');

        $this->flushSession();

        $this->actingAs($this->dosen)
            ->get(route('dasbor.pengumuman.index'))
            ->assertOk()
            ->assertSee('Belum Ada Pengumuman Aktif')
            ->assertDontSee('Draf Jadwal Wisuda November');
    }

    /**
     * 3. Dosen & Mahasiswa hanya memiliki fungsi Lihat Pengumuman (403 untuk create/store/edit/update/delete).
     */
    public function test_dosen_dan_mahasiswa_hanya_lihat_dan_dilarang_kelola_pengumuman(): void
    {
        $konten = KontenBeranda::factory()->create([
            'status' => 'tayang',
            'target_peran' => ['mahasiswa', 'dosen'],
            'diterbitkan_pada' => now(),
        ]);

        foreach ([$this->mahasiswa, $this->dosen] as $user) {
            // Index (Lihat saja) -> 200 tanpa tombol Buat Pengumuman
            $this->actingAs($user)
                ->get(route('dasbor.pengumuman.index'))
                ->assertOk()
                ->assertDontSee('Buat Pengumuman');

            // Detail pengumuman -> 200
            $this->actingAs($user)
                ->get(route('dasbor.pengumuman.show', $konten))
                ->assertOk();

            // Aksi kelola -> 403 Forbidden
            $this->actingAs($user)->get(route('dasbor.pengumuman.create'))->assertForbidden();
            $this->actingAs($user)->post(route('dasbor.pengumuman.store'), [
                'judul' => 'Tes Terlarang',
                'ringkasan' => 'Ringkasan',
                'isi' => 'Isi',
                'status' => 'tayang',
            ])->assertForbidden();
            $this->actingAs($user)->get(route('dasbor.pengumuman.edit', $konten))->assertForbidden();
            $this->actingAs($user)->delete(route('dasbor.pengumuman.destroy', $konten))->assertForbidden();
        }
    }

    /**
     * 4. Beranda publik (/) tidak lagi menampilkan blok Konten Berita & Pengumuman Dekanat.
     */
    public function test_beranda_publik_tidak_menampilkan_seksi_konten_beranda(): void
    {
        KontenBeranda::factory()->create([
            'judul' => 'Pengumuman Internal Dasbor Saja',
            'status' => 'tayang',
            'target_peran' => ['mahasiswa', 'dosen'],
            'diterbitkan_pada' => now(),
        ]);

        $respBeranda = $this->get(route('beranda'));
        $respBeranda->assertOk();
        $respBeranda->assertDontSee('Berita &amp; Pengumuman Dekanat', false);
        $respBeranda->assertDontSee('Pengumuman Internal Dasbor Saja');
    }

    /**
     * 5. Uji Keamanan Sanitasi Markdown: Skrip berbahaya <script> tidak dieksekusi / di-strip.
     */
    public function test_sanitasi_markdown_menolak_skrip_html_berbahaya(): void
    {
        $kontenXss = KontenBeranda::factory()->create([
            'judul' => 'Pengumuman Keamanan Siber',
            'status' => 'tayang',
            'target_peran' => ['mahasiswa'],
            'isi' => "Berikut petunjuk keamanan:\n\n<script>alert('XSS-ATTACK');</script>\n\n**Harap patuhi.**",
        ]);

        $htmlRendered = $kontenXss->renderMarkdown();

        $this->assertStringNotContainsString('<script>', $htmlRendered);
        $this->assertStringNotContainsString("alert('XSS-ATTACK');", $htmlRendered);
        $this->assertStringContainsString('<strong>Harap patuhi.</strong>', $htmlRendered);

        $resp = $this->actingAs($this->mahasiswa)->get(route('dasbor.pengumuman.show', $kontenXss));
        $resp->assertOk();
        $resp->assertDontSee("<script>alert('XSS-ATTACK');</script>", false);
    }

    /**
     * 6. Uji Validasi Gambar Sampul: Tipe file (JPG, PNG, WEBP) dan batasan ukuran 2 MB.
     */
    public function test_validasi_berkas_gambar_sampul_dan_penyimpanan_storage(): void
    {
        $fileBukanGambar = UploadedFile::fake()->create('dokumen.pdf', 500, 'application/pdf');
        $respBukanGambar = $this->actingAs($this->adminFakultas)->post(route('dasbor.pengumuman.store'), [
            'judul' => 'Uji Gambar Gagal',
            'ringkasan' => 'Ringkasan',
            'isi' => 'Isi berita',
            'status' => 'tayang',
            'gambar_sampul' => $fileBukanGambar,
        ]);
        $respBukanGambar->assertSessionHasErrors('gambar_sampul');

        $gambarTerlaluBesar = UploadedFile::fake()->image('besar.jpg')->size(2500);
        $respBesar = $this->actingAs($this->adminFakultas)->post(route('dasbor.pengumuman.store'), [
            'judul' => 'Uji Gambar Terlalu Besar',
            'ringkasan' => 'Ringkasan',
            'isi' => 'Isi berita',
            'status' => 'tayang',
            'gambar_sampul' => $gambarTerlaluBesar,
        ]);
        $respBesar->assertSessionHasErrors('gambar_sampul');

        $gambarValid = UploadedFile::fake()->image('sampul.png')->size(1024);
        $respValid = $this->actingAs($this->adminFakultas)->post(route('dasbor.pengumuman.store'), [
            'judul' => 'Berita Gambar Sah',
            'ringkasan' => 'Ringkasan berita dengan sampul resmi',
            'isi' => 'Isi berita lengkap',
            'status' => 'tayang',
            'gambar_sampul' => $gambarValid,
        ]);
        $respValid->assertRedirect(route('dasbor.pengumuman.index', ['tampilan' => 'kelola']));

        $konten = KontenBeranda::where('judul', 'Berita Gambar Sah')->firstOrFail();
        $this->assertNotNull($konten->gambar_sampul);
        Storage::disk('public')->assertExists($konten->gambar_sampul);
    }

    /**
     * 7. Uji Batasan Sematan: Maksimal 3 pengumuman disematkan sekaligus.
     */
    public function test_maksimal_tiga_konten_yang_dapat_disematkan_di_beranda(): void
    {
        KontenBeranda::factory()->count(3)->create([
            'status' => 'tayang',
            'disematkan' => true,
        ]);

        $this->assertEquals(3, KontenBeranda::where('disematkan', true)->where('status', 'tayang')->count());

        $respStoreKeempat = $this->actingAs($this->adminFakultas)->post(route('dasbor.pengumuman.store'), [
            'judul' => 'Konten Sematan Keempat',
            'kategori' => 'pengumuman',
            'ringkasan' => 'Ringkasan',
            'isi' => 'Isi artikel',
            'status' => 'tayang',
            'disematkan' => 1,
        ]);

        $respStoreKeempat->assertSessionHasErrors('disematkan');

        $kontenBiasa = KontenBeranda::factory()->create([
            'status' => 'tayang',
            'disematkan' => false,
        ]);

        $respToggle = $this->actingAs($this->superAdmin)
            ->post(route('dasbor.pengumuman.sematkan', $kontenBiasa));

        $respToggle->assertSessionHas('bahaya');
        $this->assertFalse($kontenBiasa->fresh()->disematkan);
    }

    /**
     * 8. Uji Halaman Statis: Staf dapat menyunting profil (Visi Misi, Struktur, Kontak) dan perubahan tampil publik.
     */
    public function test_pengelolaan_halaman_statis_dan_penampilan_publik(): void
    {
        $halamanVisi = HalamanStatis::firstOrCreate(
            ['slug' => 'visi-misi'],
            ['judul' => 'Visi Misi Awal', 'isi' => 'Narasi awal']
        );

        $this->actingAs($this->mahasiswa)->put(route('dasbor.admin-fakultas.halaman-statis.update', $halamanVisi), [
            'judul' => 'Coba Ubah Visi',
            'isi' => 'Narasi ilegal',
        ])->assertForbidden();

        $respUpdate = $this->actingAs($this->superAdmin)->put(route('dasbor.super-admin.halaman-statis.update', $halamanVisi), [
            'judul' => 'Visi, Misi & Sasaran Strategis 2026-2030',
            'isi' => "### Visi Baru FRS UTS\n\nMenjadi fakultas pelopor riset teknologi maritim dan kearifan lokal berkelas dunia.",
        ]);

        $respUpdate->assertRedirect(route('dasbor.super-admin.halaman-statis.index'));
        $this->assertDatabaseHas('halaman_statis', [
            'slug' => 'visi-misi',
            'judul' => 'Visi, Misi & Sasaran Strategis 2026-2030',
        ]);

        $respPublik = $this->get(route('tentang'));
        $respPublik->assertOk();
        $respPublik->assertSee('Menjadi fakultas pelopor riset teknologi maritim dan kearifan lokal berkelas dunia.');
    }

    /**
     * 9. Uji Regresi Anti-Duplikasi Struktur Organisasi:
     * Bawaan migrasi halaman_statis tidak boleh menampilkan blok Markdown ganda di atas Bagan Visual Bertingkat,
     * dan saat disunting staf hanya konten kustom yang ditampilkan (mutually exclusive).
     */
    public function test_struktur_organisasi_tidak_menampilkan_data_ganda_baik_bawaan_maupun_setelah_disunting(): void
    {
        // A. Kondisi bawaan (seperti setelah migrasi, diperbarui_oleh = null): hanya tampilkan Bagan Visual Bertingkat
        $respDefault = $this->get(route('tentang', ['tab' => 'struktur']));
        $respDefault->assertOk();
        $respDefault->assertSee('Unsur Pelaksana Akademik (4 Program Studi)');
        $respDefault->assertDontSee('Petunjuk Relasi Bagan Organisasi:');
        $respDefault->assertDontSee('Garis Komando (Tegas Hitam)');
        $respDefault->assertDontSee('Garis Koordinasi (Putus-Putus Merah)');
        $respDefault->assertSee('Muhamad Hidayat, Ph.D');
        $respDefault->assertSee('Ulfaturrahmi, S.T., M.T.');
        $respDefault->assertDontSee('Struktur Pimpinan &amp; Tata Pamong', false);
        $respDefault->assertDontSee('Struktur Pimpinan & Tata Pamong');
        $respDefault->assertDontSee('Program Studi di Bawah Fakultas');
        $respDefault->assertDontSee('Unit Penjaminan Mutu &amp; Riset', false);
        $respDefault->assertDontSee('Unit Penjaminan Mutu & Riset');

        // Pastikan nama Dekan dan Wakil Dekan hanya muncul tepat satu kali di halaman /tentang
        $htmlDefault = $respDefault->getContent();
        $this->assertSame(1, substr_count($htmlDefault, 'Muhamad Hidayat, Ph.D'));
        $this->assertSame(1, substr_count($htmlDefault, 'Ulfaturrahmi, S.T., M.T.'));

        // B. Kondisi setelah disunting staf: hanya konten kustom yang tampil, tidak ganda dengan Bagan Visual bawaan
        $halamanStruktur = HalamanStatis::where('slug', 'struktur-organisasi')->firstOrFail();

        $this->actingAs($this->superAdmin)->put(route('dasbor.super-admin.halaman-statis.update', $halamanStruktur), [
            'judul' => 'Struktur Organisasi FRS Periode 2026-2030',
            'isi' => "### Bagan Pimpinan Resmi 2026\n\n- **Dekan**: Muhamad Hidayat, Ph.D",
        ])->assertRedirect(route('dasbor.super-admin.halaman-statis.index'));

        $respKustom = $this->get(route('tentang', ['tab' => 'struktur']));
        $respKustom->assertOk();
        $respKustom->assertSee('Bagan Pimpinan Resmi 2026');
        $respKustom->assertDontSee('Unsur Pelaksana Akademik (4 Program Studi)');
        $this->assertSame(1, substr_count($respKustom->getContent(), 'Muhamad Hidayat, Ph.D'));
    }

    /**
     * 10. Uji Regresi Anti-Duplikasi Visi Misi & Konsistensi Halaman Beranda / Kontak / Halaman Statis Admin.
     */
    public function test_halaman_visi_misi_beranda_dan_kontak_bebas_duplikasi(): void
    {
        $halamanVisi = HalamanStatis::where('slug', 'visi-misi')->firstOrFail();

        $this->actingAs($this->superAdmin)->put(route('dasbor.super-admin.halaman-statis.update', $halamanVisi), [
            'judul' => 'Visi & Misi Resmi Terbaru',
            'isi' => "### Visi Utama Fakultas\n\n> \"Visi kustom terbaru FRS UTS.\"\n\n---\n\n### Misi Fakultas\n1. Misi kustom pertama.\n2. Misi kustom kedua.",
        ])->assertRedirect(route('dasbor.super-admin.halaman-statis.index'));

        $respTentang = $this->get(route('tentang'));
        $respTentang->assertOk();
        $respTentang->assertSee('Visi kustom terbaru FRS UTS.');
        $respTentang->assertSee('Misi Fakultas (2 Poin)');
        $respTentang->assertSee('Misi kustom pertama.');
        $respTentang->assertSee('Misi kustom kedua.');
        $this->assertSame(1, substr_count($respTentang->getContent(), 'Visi kustom terbaru FRS UTS.'));

        // Halaman Kontak tidak merender ulang blok Markdown bawaan halaman_statis
        $respKontak = $this->get(route('kontak'));
        $respKontak->assertOk();
        $respKontak->assertDontSee('Informasi Kontak Resmi Tata Usaha');

        // Admin Fakultas dapat membuka daftar halaman statis dan melihat tautan pengumuman yang sah
        $respHalamanStatisAf = $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.halaman-statis.index'));
        $respHalamanStatisAf->assertOk();
        $respHalamanStatisAf->assertSee(route('dasbor.pengumuman.index'), false);
    }
}
