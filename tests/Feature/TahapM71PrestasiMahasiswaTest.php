<?php

namespace Tests\Feature;

use App\Enums\JenisPrestasi;
use App\Enums\PeranKode;
use App\Enums\StatusPrestasi;
use App\Enums\TingkatPrestasi;
use App\Models\Berkas;
use App\Models\PrestasiMahasiswa;
use App\Models\PrestasiRiwayat;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Notifications\PrestasiDiajukan;
use App\Notifications\PrestasiDiverifikasi;
use App\Services\BerkasService;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class TahapM71PrestasiMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswaA;

    protected User $mahasiswaB;

    protected User $adminFakultas;

    protected User $superAdmin;

    protected User $dekan;

    protected User $dosen;

    protected Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed([
            PeranSeeder::class,
        ]);

        $this->prodi = Prodi::create([
            'kode' => '55201',
            'nama' => 'Teknik Informatika',
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        // 1. Mahasiswa A
        $this->mahasiswaA = User::factory()->create([
            'name' => 'Tia Jannatul Marwanda',
            'email' => 'tiajannatul@uts.ac.id',
        ]);
        $this->mahasiswaA->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaA->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '221001024',
            'no_wa' => '083115666180',
        ]);

        // 2. Mahasiswa B (Pengguna lain untuk uji otorisasi 403)
        $this->mahasiswaB = User::factory()->create([
            'name' => 'Samsul Rizal',
            'email' => 'samsul@uts.ac.id',
        ]);
        $this->mahasiswaB->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaB->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '221001085',
            'no_wa' => '081234567891',
        ]);

        // 3. Admin Fakultas
        $this->adminFakultas = User::factory()->create([
            'name' => 'Tata Usaha FRS',
            'email' => 'tu.frs@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // 4. Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator',
            'email' => 'superadmin@frs.test',
        ]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        // 5. Dekan
        $this->dekan = User::factory()->create([
            'name' => 'Muhamad Hidayat, Ph.D',
            'email' => 'dekan.frs@uts.ac.id',
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);

        // 6. Dosen biasa
        $this->dosen = User::factory()->create([
            'name' => 'Shinta Esabella, M.TI',
            'email' => 'shinta@uts.ac.id',
        ]);
        $this->dosen->tetapkanPeran(PeranKode::Dosen);
    }

    /**
     * Uji 1: Mahasiswa dapat mengajukan prestasi baru beserta sertifikat wajib.
     */
    public function test_mahasiswa_dapat_mengajukan_prestasi_beserta_sertifikat(): void
    {
        Notification::fake();

        $fileSertifikat = UploadedFile::fake()->create('sertifikat_sinergi.pdf', 500, 'application/pdf');
        $fileDokumentasi = UploadedFile::fake()->image('dokumentasi.jpg', 600, 400);

        $response = $this->actingAs($this->mahasiswaA)
            ->post(route('dasbor.mahasiswa.prestasi.store'), [
                'nama_kompetisi' => 'SEMINAR NASIONAL SINERGI 2026',
                'jenis_prestasi' => JenisPrestasi::Akademik->value,
                'tingkat_prestasi' => TingkatPrestasi::Nasional->value,
                'capaian' => 'Raih Penghargaan Presentasi Pemakalah Terbaik',
                'nama_kegiatan' => 'Seminar Nasional SINERGI Riset Multidisiplin',
                'tanggal_kompetisi' => '2026-01-17',
                'tempat' => 'Sumbawa Besar',
                'dosen_pembimbing_id' => $this->dosen->id,
                'url_kegiatan' => 'https://simadanews.com/sinergi-2026',
                'nomor_wa' => '083115666180',
                'sertifikat' => $fileSertifikat,
                'dokumentasi' => $fileDokumentasi,
            ]);

        $response->assertRedirect(route('dasbor.mahasiswa.prestasi'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('prestasi_mahasiswa', [
            'user_id' => $this->mahasiswaA->id,
            'nama_kompetisi' => 'SEMINAR NASIONAL SINERGI 2026',
            'capaian' => 'Raih Penghargaan Presentasi Pemakalah Terbaik',
            'status' => StatusPrestasi::Menunggu->value,
        ]);

        $prestasi = PrestasiMahasiswa::where('user_id', $this->mahasiswaA->id)->first();
        $this->assertNotNull($prestasi);
        $this->assertSame($this->dosen->id, $prestasi->dosen_pembimbing_id);
        $this->assertSame('Shinta Esabella, M.TI', $prestasi->nama_pembimbing);
        $this->assertNotNull($prestasi->berkas_sertifikat_id);
        $this->assertNotNull($prestasi->berkas_dokumentasi_id);

        // Riwayat tercatat 'diajukan'
        $this->assertDatabaseHas('prestasi_riwayat', [
            'prestasi_id' => $prestasi->id,
            'aksi' => 'diajukan',
            'aktor_id' => $this->mahasiswaA->id,
        ]);

        // Audit log tercatat
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'pengajuan_prestasi_mahasiswa',
            'objek_tipe' => 'prestasi_mahasiswa',
            'objek_id' => (string) $prestasi->id,
            'user_id' => $this->mahasiswaA->id,
        ]);

        // Notifikasi ke Admin Fakultas
        Notification::assertSentTo($this->adminFakultas, PrestasiDiajukan::class);
    }

    /**
     * Uji 2: Otorisasi ketat - Mahasiswa lain tidak dapat melihat atau mengubah prestasi orang lain (403).
     */
    public function test_mahasiswa_lain_tidak_dapat_melihat_atau_mengubah_prestasi_orang_lain(): void
    {
        $fileSertifikat = UploadedFile::fake()->create('sertifikat.pdf', 300, 'application/pdf');
        $berkas = app(BerkasService::class)->simpanBerkasPrestasi($fileSertifikat, 'sertifikat', $this->mahasiswaA);

        $prestasiA = PrestasiMahasiswa::create([
            'user_id' => $this->mahasiswaA->id,
            'prodi_id' => $this->prodi->id,
            'nama_kompetisi' => 'Lomba Inovasi Mahasiswa 2026',
            'jenis_prestasi' => JenisPrestasi::Akademik,
            'tingkat_prestasi' => TingkatPrestasi::Nasional,
            'capaian' => 'Juara 1',
            'nama_kegiatan' => 'Lomba Inovasi Mahasiswa Tingkat Nasional',
            'tanggal_kompetisi' => '2026-02-10',
            'status' => StatusPrestasi::Menunggu,
            'berkas_sertifikat_id' => $berkas->id,
        ]);

        // Mahasiswa B mencoba melihat detail prestasi milik Mahasiswa A -> 403 Forbidden
        $responseShow = $this->actingAs($this->mahasiswaB)
            ->get(route('dasbor.mahasiswa.prestasi.show', $prestasiA->id));
        $responseShow->assertStatus(403);

        // Mahasiswa B mencoba membuka form edit prestasi Mahasiswa A -> 403 Forbidden
        $responseEdit = $this->actingAs($this->mahasiswaB)
            ->get(route('dasbor.mahasiswa.prestasi.edit', $prestasiA->id));
        $responseEdit->assertStatus(403);

        // Mahasiswa B mencoba update prestasi Mahasiswa A -> 403 Forbidden
        $responseUpdate = $this->actingAs($this->mahasiswaB)
            ->put(route('dasbor.mahasiswa.prestasi.update', $prestasiA->id), [
                'nama_kompetisi' => 'Hack data',
                'jenis_prestasi' => JenisPrestasi::Akademik->value,
                'tingkat_prestasi' => TingkatPrestasi::Nasional->value,
                'capaian' => 'Juara Palsu',
                'nama_kegiatan' => 'Kegiatan Palsu',
                'tanggal_kompetisi' => '2026-02-10',
            ]);
        $responseUpdate->assertStatus(403);
    }

    /**
     * Uji 3: Admin Fakultas dapat menyetujui dan menolak prestasi dengan riwayat dan catatan wajib.
     */
    public function test_admin_fakultas_dapat_menyetujui_dan_menolak_prestasi_dengan_riwayat(): void
    {
        Notification::fake();

        $fileSertifikat = UploadedFile::fake()->create('sertifikat.pdf', 300, 'application/pdf');
        $berkas = app(BerkasService::class)->simpanBerkasPrestasi($fileSertifikat, 'sertifikat', $this->mahasiswaA);

        $prestasi = PrestasiMahasiswa::create([
            'user_id' => $this->mahasiswaA->id,
            'prodi_id' => $this->prodi->id,
            'nama_kompetisi' => 'Olimpiade Sains Mahasiswa',
            'jenis_prestasi' => JenisPrestasi::Akademik,
            'tingkat_prestasi' => TingkatPrestasi::Regional,
            'capaian' => 'Juara 2',
            'nama_kegiatan' => 'Olimpiade Sains Mahasiswa Regional',
            'tanggal_kompetisi' => '2026-03-01',
            'status' => StatusPrestasi::Menunggu,
            'berkas_sertifikat_id' => $berkas->id,
        ]);

        // 1. Tolak tanpa alasan -> Validasi gagal
        $responseGagalTolak = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.prestasi.tolak', $prestasi->id), [
                'catatan' => '',
            ]);
        $responseGagalTolak->assertSessionHasErrors('catatan');

        // 2. Tolak dengan alasan wajib
        $responseTolak = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.prestasi.tolak', $prestasi->id), [
                'catatan' => 'Sertifikat tidak mencantumkan stempel basah / tanda tangan dewan juri.',
            ]);
        $responseTolak->assertRedirect();

        $prestasi->refresh();
        $this->assertEquals(StatusPrestasi::Ditolak, $prestasi->status);
        $this->assertDatabaseHas('prestasi_riwayat', [
            'prestasi_id' => $prestasi->id,
            'aksi' => 'ditolak',
            'catatan' => 'Sertifikat tidak mencantumkan stempel basah / tanda tangan dewan juri.',
            'aktor_id' => $this->adminFakultas->id,
        ]);

        Notification::assertSentTo($this->mahasiswaA, PrestasiDiverifikasi::class);

        // 3. Setujui prestasi
        $responseSetujui = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.prestasi.setujui', $prestasi->id), [
                'catatan' => 'Berkas telah divalidasi dan disetujui.',
            ]);
        $responseSetujui->assertRedirect();

        $prestasi->refresh();
        $this->assertEquals(StatusPrestasi::Disetujui, $prestasi->status);
        $this->assertDatabaseHas('prestasi_riwayat', [
            'prestasi_id' => $prestasi->id,
            'aksi' => 'disetujui',
            'catatan' => 'Berkas telah divalidasi dan disetujui.',
            'aktor_id' => $this->adminFakultas->id,
        ]);
    }

    /**
     * Uji 4: Mahasiswa dapat memperbaiki pengajuan setelah ditolak dan riwayat penolakan sebelumnya tetap terlihat.
     */
    public function test_mahasiswa_dapat_memperbaiki_pengajuan_yang_ditolak_dan_riwayat_tetap_tersimpan(): void
    {
        $fileSertifikat = UploadedFile::fake()->create('sertifikat.pdf', 300, 'application/pdf');
        $berkas = app(BerkasService::class)->simpanBerkasPrestasi($fileSertifikat, 'sertifikat', $this->mahasiswaA);

        $prestasi = PrestasiMahasiswa::create([
            'user_id' => $this->mahasiswaA->id,
            'prodi_id' => $this->prodi->id,
            'nama_kompetisi' => 'Pekan Olahraga Mahasiswa',
            'jenis_prestasi' => JenisPrestasi::NonAkademik,
            'tingkat_prestasi' => TingkatPrestasi::Provinsi,
            'capaian' => 'Medali Perunggu',
            'nama_kegiatan' => 'Pekan Olahraga Mahasiswa Provinsi',
            'tanggal_kompetisi' => '2026-04-10',
            'status' => StatusPrestasi::Ditolak,
            'berkas_sertifikat_id' => $berkas->id,
        ]);

        // Buat riwayat penolakan sebelumnya
        PrestasiRiwayat::create([
            'prestasi_id' => $prestasi->id,
            'aksi' => 'ditolak',
            'catatan' => 'Mohon unggah sertifikat dengan resolusi yang lebih jelas.',
            'aktor_id' => $this->adminFakultas->id,
            'waktu' => now()->subDay(),
        ]);

        // Mahasiswa memperbaiki berkas
        $fileBaru = UploadedFile::fake()->create('sertifikat_jelas.pdf', 800, 'application/pdf');

        $response = $this->actingAs($this->mahasiswaA)
            ->put(route('dasbor.mahasiswa.prestasi.update', $prestasi->id), [
                'nama_kompetisi' => 'Pekan Olahraga Mahasiswa 2026',
                'jenis_prestasi' => JenisPrestasi::NonAkademik->value,
                'tingkat_prestasi' => TingkatPrestasi::Provinsi->value,
                'capaian' => 'Medali Perunggu',
                'nama_kegiatan' => 'Pekan Olahraga Mahasiswa Provinsi NTB',
                'tanggal_kompetisi' => '2026-04-10',
                'sertifikat' => $fileBaru,
            ]);

        $response->assertRedirect(route('dasbor.mahasiswa.prestasi'));

        $prestasi->refresh();
        $this->assertEquals(StatusPrestasi::Menunggu, $prestasi->status);
        $this->assertEquals('Pekan Olahraga Mahasiswa 2026', $prestasi->nama_kompetisi);

        // Riwayat lama 'ditolak' tetap ada, dan riwayat baru 'direvisi' bertambah
        $this->assertDatabaseHas('prestasi_riwayat', [
            'prestasi_id' => $prestasi->id,
            'aksi' => 'ditolak',
            'catatan' => 'Mohon unggah sertifikat dengan resolusi yang lebih jelas.',
        ]);
        $this->assertDatabaseHas('prestasi_riwayat', [
            'prestasi_id' => $prestasi->id,
            'aksi' => 'direvisi',
            'aktor_id' => $this->mahasiswaA->id,
        ]);

        // Setelah disetujui, mahasiswa tidak boleh mengedit lagi (terkunci)
        $prestasi->update(['status' => StatusPrestasi::Disetujui]);
        $responseLock = $this->actingAs($this->mahasiswaA)
            ->get(route('dasbor.mahasiswa.prestasi.edit', $prestasi->id));
        $responseLock->assertStatus(403);
    }

    /**
     * Uji 5: Ekspor XLSX hanya memuat data disetujui dengan header persis acuan dan otorisasi per peran.
     */
    public function test_ekspor_hanya_memuat_data_disetujui_dengan_header_persis_acuan_dan_otorisasi(): void
    {
        $fileSertifikat = UploadedFile::fake()->create('sertifikat.pdf', 300, 'application/pdf');
        $berkas = app(BerkasService::class)->simpanBerkasPrestasi($fileSertifikat, 'sertifikat', $this->mahasiswaA);

        // Prestasi 1: Disetujui (Harus masuk ekspor)
        PrestasiMahasiswa::create([
            'user_id' => $this->mahasiswaA->id,
            'prodi_id' => $this->prodi->id,
            'nama_kompetisi' => 'Kompetisi Robotika Nasional',
            'jenis_prestasi' => JenisPrestasi::Akademik,
            'tingkat_prestasi' => TingkatPrestasi::Nasional,
            'capaian' => 'Juara 1',
            'nama_kegiatan' => 'Kontes Robot Terbang Indonesia',
            'tanggal_kompetisi' => '2026-05-01',
            'status' => StatusPrestasi::Disetujui,
            'berkas_sertifikat_id' => $berkas->id,
            'nomor_wa' => '083115666180',
        ]);

        // Prestasi 2: Menunggu (TIDAK boleh masuk ekspor)
        PrestasiMahasiswa::create([
            'user_id' => $this->mahasiswaB->id,
            'prodi_id' => $this->prodi->id,
            'nama_kompetisi' => 'Lomba UI/UX Design',
            'jenis_prestasi' => JenisPrestasi::Akademik,
            'tingkat_prestasi' => TingkatPrestasi::Regional,
            'capaian' => 'Finalis',
            'nama_kegiatan' => 'UI UX Competition 2026',
            'tanggal_kompetisi' => '2026-05-10',
            'status' => StatusPrestasi::Menunggu,
            'berkas_sertifikat_id' => $berkas->id,
        ]);

        // Mahasiswa mencoba ekspor -> 403 Forbidden
        $responseMhs = $this->actingAs($this->mahasiswaA)
            ->get(route('dasbor.admin-fakultas.prestasi.ekspor'));
        $responseMhs->assertStatus(403);

        // Dosen biasa mencoba ekspor -> 403 Forbidden
        $responseDosen = $this->actingAs($this->dosen)
            ->get(route('dasbor.admin-fakultas.prestasi.ekspor'));
        $responseDosen->assertStatus(403);

        // Admin Fakultas ekspor -> 200 OK
        $responseAdmin = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.prestasi.ekspor'));
        $responseAdmin->assertStatus(200);
        $this->assertEquals(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $responseAdmin->headers->get('Content-Type')
        );

        // Baca konten XLSX secara biner dan verifikasi struktur OpenXML
        $binary = $responseAdmin->getContent();
        $tempFile = tempnam(sys_get_temp_dir(), 'test_prestasi_');
        file_put_contents($tempFile, $binary);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tempFile));

        // Verifikasi nama sheet adalah 'Form Responses 1'
        $wbXml = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
        $this->assertEquals('Form Responses 1', (string) $wbXml->sheets->sheet[0]['name']);

        // Verifikasi 16 Kolom Header
        $sheetXml = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));
        $row1Cells = [];
        foreach ($sheetXml->sheetData->row[0]->c as $c) {
            $row1Cells[] = (string) $c->is->t;
        }

        $expectedHeaders = [
            'Timestamp',
            'Email Address',
            'Nama',
            'NIM',
            'Program Studi',
            'Nomor Whatsapp',
            'Nama Kompetisi',
            'Tanggal Kompetisi',
            'Tingkat Kompetisi',
            'Jenis Kompetisi',
            'Nama/Judul Kegiatan',
            'Prestasi',
            'Nama Pembimbing',
            'Website/Laman Medsos Penyelenggara Kegiatan',
            'Sertifikat',
            'Bukti Dokumentasi Kegiatan',
        ];

        $this->assertEquals($expectedHeaders, $row1Cells);

        // Verifikasi hanya 1 baris data (prestasi disetujui), baris data kedua adalah kompetisi robotika
        $totalRows = count($sheetXml->sheetData->row);
        $this->assertEquals(2, $totalRows); // 1 header + 1 data

        $row2Cells = [];
        foreach ($sheetXml->sheetData->row[1]->c as $c) {
            $row2Cells[] = (string) $c->is->t;
        }

        $this->assertEquals('tiajannatul@uts.ac.id', $row2Cells[1]); // Email
        $this->assertEquals('Tia Jannatul Marwanda', $row2Cells[2]); // Nama
        $this->assertEquals('221001024', $row2Cells[3]); // NIM
        $this->assertEquals('Kompetisi Robotika Nasional', $row2Cells[6]); // Nama Kompetisi
        $this->assertEquals('Juara 1', $row2Cells[11]); // Capaian Prestasi

        $zip->close();
        @unlink($tempFile);
    }

    /**
     * Uji 6: Pengajuan prestasi identik ganda ditolak dengan pesan yang jelas.
     */
    public function test_pengajuan_prestasi_identik_ganda_ditolak(): void
    {
        $fileSertifikat = UploadedFile::fake()->create('sertifikat.pdf', 300, 'application/pdf');

        // Pengajuan pertama berhasil
        $this->actingAs($this->mahasiswaA)
            ->post(route('dasbor.mahasiswa.prestasi.store'), [
                'nama_kompetisi' => 'PIMNAS 37',
                'jenis_prestasi' => JenisPrestasi::Akademik->value,
                'tingkat_prestasi' => TingkatPrestasi::Nasional->value,
                'capaian' => 'Medali Emas',
                'nama_kegiatan' => 'Pekan Ilmiah Mahasiswa Nasional 37',
                'tanggal_kompetisi' => '2026-06-20',
                'sertifikat' => $fileSertifikat,
            ]);

        // Pengajuan kedua dengan user, nama kompetisi, tanggal, dan capaian yang sama -> ditolak
        $fileKedua = UploadedFile::fake()->create('sertifikat2.pdf', 300, 'application/pdf');
        $responseGanda = $this->actingAs($this->mahasiswaA)
            ->post(route('dasbor.mahasiswa.prestasi.store'), [
                'nama_kompetisi' => 'PIMNAS 37',
                'jenis_prestasi' => JenisPrestasi::Akademik->value,
                'tingkat_prestasi' => TingkatPrestasi::Nasional->value,
                'capaian' => 'Medali Emas',
                'nama_kegiatan' => 'Pekan Ilmiah Mahasiswa Nasional 37',
                'tanggal_kompetisi' => '2026-06-20',
                'sertifikat' => $fileKedua,
            ]);

        $responseGanda->assertSessionHasErrors('nama_kompetisi');
        $this->assertEquals(1, PrestasiMahasiswa::where('nama_kompetisi', 'PIMNAS 37')->count());
    }

    /**
     * Uji 7: Perintah prestasi:impor dry-run tidak mengubah basis data.
     */
    public function test_perintah_prestasi_impor_dry_run_tidak_mengubah_basis_data(): void
    {
        $berkasJawaban = $this->buatBerkasJawabanXlsx([
            ['Cap Waktu', 'Email', 'Nama', 'NIM', 'Prodi', 'No WA', 'Nama Kompetisi', 'Tanggal', 'Tingkat', 'Jenis', 'Nama Kegiatan', 'Capaian'],
            ['2026-06-21 10:00:00', 'tiajannatul@uts.ac.id', 'Tia Jannatul Marwanda', '221001024', 'Teknik Informatika', '083115666180', 'PIMNAS 37', '2026-06-20', 'Nasional', 'Akademik', 'Pekan Ilmiah Mahasiswa Nasional 37', 'Medali Emas'],
        ]);
        $jumlahSebelum = PrestasiMahasiswa::count();

        $this->artisan('prestasi:impor', ['--berkas' => $berkasJawaban])
            ->expectsOutputToContain('Cocok: 1')
            ->expectsOutputToContain('DRY-RUN')
            ->assertExitCode(0);

        $jumlahSesudah = PrestasiMahasiswa::count();
        $this->assertEquals($jumlahSebelum, $jumlahSesudah);

        unlink($berkasJawaban);
    }

    /**
     * Buat berkas XLSX minimal (sheet pertama + shared strings) seperti ekspor jawaban Google Form.
     *
     * @param  array<int, array<int, string>>  $baris
     */
    protected function buatBerkasJawabanXlsx(array $baris): string
    {
        $daftarTeks = [];
        $xmlBaris = '';
        foreach ($baris as $indeksBaris => $sel) {
            $xmlSel = '';
            foreach ($sel as $indeksKolom => $nilai) {
                $daftarTeks[] = htmlspecialchars($nilai, ENT_XML1);
                $referensi = chr(ord('A') + $indeksKolom).($indeksBaris + 1);
                $xmlSel .= '<c r="'.$referensi.'" t="s"><v>'.(count($daftarTeks) - 1).'</v></c>';
            }
            $xmlBaris .= '<row r="'.($indeksBaris + 1).'">'.$xmlSel.'</row>';
        }

        $jalur = tempnam(sys_get_temp_dir(), 'jawaban_prestasi_');
        $zip = new ZipArchive;
        $zip->open($jalur, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('xl/sharedStrings.xml', '<?xml version="1.0" encoding="UTF-8"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>'.implode('</t></si><si><t>', $daftarTeks).'</t></si></sst>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$xmlBaris.'</sheetData></worksheet>');
        $zip->close();

        return $jalur;
    }
}
