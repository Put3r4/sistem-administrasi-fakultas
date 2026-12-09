<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisRelasi;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusRelasi;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\JadwalLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Notifications\NotifikasiTurnitinMahasiswa;
use App\Notifications\PengajuanDiajukan;
use App\Services\PenerbitanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM55TurnitinTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $dekan;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $pembimbing1;

    protected User $pembimbing2;

    protected Layanan $layanan13;

    protected Prodi $prodiIf;

    protected ?PeriodeAkademik $periodeAktif;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->prodiIf = Prodi::where('kode', 'IF')->first() ?? Prodi::first();

        // 1. Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator FRS',
            'email' => 'superadmin.m55@uts.ac.id',
        ]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        // 2. Dekan
        $this->dekan = User::factory()->create([
            'name' => 'Dr. H. Firmansyah, S.T., M.T.',
            'email' => 'dekan.m55@uts.ac.id',
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nip_nidn' => '0801017501',
            'no_wa' => '081234567890',
        ]);

        // 3. Admin Fakultas
        $this->adminFakultas = User::factory()->create([
            'name' => 'Staf Tata Usaha FRS',
            'email' => 'tu.m55@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // 4. Mahasiswa Pemohon
        $this->mahasiswa = User::factory()->create([
            'name' => 'Ahmad Dahlan',
            'email' => 'ahmad.m55@mhs.uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => '2201010001',
            'angkatan' => '2022',
            'no_wa' => '081234567891',
        ]);

        // 5. Mahasiswa Lain
        $this->mahasiswaLain = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti.m55@mhs.uts.ac.id',
        ]);
        $this->mahasiswaLain->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaLain->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => '2201010002',
            'angkatan' => '2022',
            'no_wa' => '081234567892',
        ]);

        // 6. Dosen Pembimbing 1
        $this->pembimbing1 = User::factory()->create(['name' => 'Ir. Muhammad Ikhsan, M.Kom.']);
        $this->pembimbing1->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->pembimbing1->id,
            'prodi_id' => $this->prodiIf->id,
            'nidn' => '0810108001',
            'nama_gelar' => 'Ir. Muhammad Ikhsan, M.Kom.',
            'no_wa' => '081298765431',
        ]);

        // 7. Dosen Pembimbing 2
        $this->pembimbing2 = User::factory()->create(['name' => 'Dr. Rina Astuti, M.Sc.']);
        $this->pembimbing2->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->pembimbing2->id,
            'prodi_id' => $this->prodiIf->id,
            'nidn' => '0830308003',
            'nama_gelar' => 'Dr. Rina Astuti, M.Sc.',
            'no_wa' => '081298765433',
        ]);

        // 8. Layanan 13 (Cek Turnitin)
        $this->layanan13 = Layanan::where('kode', '13')->firstOrFail();
        $this->layanan13->is_active = true;
        $this->layanan13->save();

        $this->periodeAktif = PeriodeAkademik::where('is_active', true)->first();
        if (! $this->periodeAktif) {
            $this->periodeAktif = PeriodeAkademik::factory()->create([
                'tahun_mulai' => 2026,
                'tahun_selesai' => 2027,
                'semester' => 'Ganjil',
                'is_active' => true,
            ]);
        }

        JadwalLayanan::updateOrCreate(
            [
                'periode_id' => $this->periodeAktif->id,
                'layanan_id' => $this->layanan13->id,
            ],
            [
                'tanggal_buka' => now()->subDay(),
                'tanggal_tutup' => now()->addMonths(3),
                'is_active' => true,
            ]
        );
    }

    /**
     * Bantu buat draf pengajuan beserta unggahan berkas lengkap.
     */
    protected function buatPengajuanTurnitinLengkap(User $pemohon, array $formDataTambahan = []): Pengajuan
    {
        $draf = Pengajuan::create([
            'user_id' => $pemohon->id,
            'layanan_id' => $this->layanan13->id,
            'status' => StatusPengajuan::Draf,
            'langkah_saat_ini' => 'isi_formulir',
        ]);

        // Unggah berkas persyaratan wajib (turnitin_naskah, turnitin_persetujuan, turnitin_krs, turnitin_bayar_ta)
        $persyaratan = $this->layanan13->persyaratan;
        foreach ($persyaratan as $syarat) {
            if ($syarat->kode_slot === 'turnitin_laporan') {
                continue; // Diunggah oleh admin, bukan mahasiswa
            }

            $namaFile = $syarat->kode_slot === 'turnitin_naskah' ? 'naskah_skripsi.pdf' : 'bukti_'.$syarat->kode_slot.'.pdf';
            $fakeFile = UploadedFile::fake()->create($namaFile, 500, 'application/pdf');

            $relPath = "pengajuan/{$draf->id}/{$namaFile}";
            Storage::disk('local')->put($relPath, file_get_contents($fakeFile->getRealPath()));

            Berkas::create([
                'pengajuan_id' => $draf->id,
                'persyaratan_id' => $syarat->id,
                'jenis' => JenisBerkas::Persyaratan->value,
                'nama_asli' => $namaFile,
                'path_privat' => $relPath,
                'mime' => 'application/pdf',
                'ukuran' => 500 * 1024,
                'hash_sha256' => hash('sha256', 'dummy content'),
                'versi' => 1,
                'aktif' => true,
                'sensitif' => $syarat->kode_slot === 'turnitin_naskah',
                'diunggah_oleh' => $pemohon->id,
            ]);
        }

        $formPayload = array_merge([
            'judul_skripsi' => 'Rancang Bangun Sistem Verifikasi Berkas Akademik Berbasis Blockchain',
            'pembimbing_1_id' => $this->pembimbing1->id,
            'pembimbing_2_id' => $this->pembimbing2->id,
        ], $formDataTambahan);

        $response = $this->actingAs($pemohon)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan13->slug, 'pengajuan' => $draf->id]),
            $formPayload
        );

        $response->assertSessionHasNoErrors();

        return $draf->fresh();
    }

    /**
     * Bantu buat file PDF tiruan laporan lengkap asli Turnitin.
     */
    protected function buatLaporanTurnitinPdf(string $nama = 'laporan_lengkap_turnitin.pdf', int $ukuranKb = 512): UploadedFile
    {
        return UploadedFile::fake()->create($nama, $ukuranKb, 'application/pdf');
    }

    /**
     * Setujui 4 berkas syarat pemohon (Tahap 1 -> Tahap 2: Diproses / Uji Turnitin).
     */
    protected function setujuiBerkasKeTahapDiproses(Pengajuan $pengajuan): Pengajuan
    {
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        return $pengajuan->fresh();
    }

    /**
     * Batalkan dokumen SKT yang sudah terbit lalu kembalikan tiket melalui alur revisi hingga Tahap 2 (Diproses).
     */
    protected function batalkanDokumenDanKembalikanKeDiproses(Pengajuan $pengajuan, string $alasan = 'Koreksi hasil uji Turnitin'): Pengajuan
    {
        $dokumenSah = Dokumen::where('pengajuan_id', $pengajuan->id)
            ->where('status', 'Sah')
            ->firstOrFail();

        app(PenerbitanService::class)->batalkanDokumen($dokumenSah, $alasan, $this->adminFakultas);

        $this->actingAs($pengajuan->user)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-revisi', $pengajuan->id))
            ->assertSessionHasNoErrors();

        return $this->setujuiBerkasKeTahapDiproses($pengajuan->fresh());
    }

    /**
     * 1. Pengajuan Turnitin dengan naskah berhasil diajukan oleh mahasiswa.
     */
    public function test_pengajuan_dengan_naskah_berhasil(): void
    {
        Notification::fake();

        $pengajuan = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);

        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertNotNull($pengajuan->nomor_tiket);
        $this->assertSame('Rancang Bangun Sistem Verifikasi Berkas Akademik Berbasis Blockchain', $pengajuan->snapshot_data['data_form']['judul_skripsi']);

        // Notifikasi ke mahasiswa & staf admin tata usaha
        Notification::assertSentTo($this->mahasiswa, NotifikasiTurnitinMahasiswa::class, function ($notif) {
            return $notif->tipe === 'diajukan' && str_contains($notif->toArray($this->mahasiswa)['pesan'], 'telah diterima');
        });

        Notification::assertSentTo($this->adminFakultas, PengajuanDiajukan::class, function ($notif) {
            return str_contains($notif->toArray($this->adminFakultas)['pesan'], 'Turnitin');
        });
    }

    /**
     * 2. Naskah melebihi 10 MB atau format tidak diizinkan ditolak server.
     */
    public function test_naskah_melebihi_10_mb_atau_format_tidak_diizinkan_ditolak(): void
    {
        $draf = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan13->id,
            'status' => StatusPengajuan::Draf,
            'langkah_saat_ini' => 'isi_formulir',
        ]);

        $slotNaskah = PersyaratanLayanan::where('layanan_id', $this->layanan13->id)
            ->where('kode_slot', 'turnitin_naskah')
            ->firstOrFail();

        // A. File melebihi batas 10 MB (11 MB)
        $fileKegedean = UploadedFile::fake()->create('naskah_jumbo.pdf', 11 * 1024, 'application/pdf');

        $responseA = $this->actingAs($this->mahasiswa)->post(
            route('berkas.unggah', ['persyaratan' => $slotNaskah->id, 'pengajuan' => $draf->id]),
            ['berkas' => $fileKegedean]
        );

        $responseA->assertSessionHasErrors(['berkas']);

        // B. Format tidak diizinkan (.exe atau .zip)
        $fileFormatSalah = UploadedFile::fake()->create('skripsi_program.zip', 500, 'application/zip');

        $responseB = $this->actingAs($this->mahasiswa)->post(
            route('berkas.unggah', ['persyaratan' => $slotNaskah->id, 'pengajuan' => $draf->id]),
            ['berkas' => $fileFormatSalah]
        );

        $responseB->assertSessionHasErrors(['berkas']);
    }

    /**
     * 3. Kategori dan pernyataan tepat di batas (25 dan 26 persen) dan mengikuti pengaturan yang diubah.
     */
    public function test_kategori_dan_pernyataan_tepat_di_batas_25_dan_26_persen_dan_mengikuti_pengaturan(): void
    {
        $pengajuanA = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswa));

        // 25% -> LOLOS, Tidak Terindikasi Plagiat (batas default 25%)
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuanA->id),
            [
                'persentase_similaritas' => 25,
                'tanggal_pemeriksaan' => '2026-11-14',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_a.pdf'),
            ]
        )->assertSessionHasNoErrors();

        $pengajuanASegar = $pengajuanA->fresh();
        $hasilA = $pengajuanASegar->snapshot_data['hasil_turnitin'];
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuanASegar->status);
        $this->assertSame(25, $hasilA['persentase_similaritas']);
        $this->assertSame('LOLOS', $hasilA['status_kelolosan']);
        $this->assertSame('Tidak Terindikasi Plagiat', $hasilA['kategori']);

        // 26% -> TIDAK LOLOS, Revisi Minor
        $pengajuanB = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswaLain));

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuanB->id),
            [
                'persentase_similaritas' => 26,
                'tanggal_pemeriksaan' => '2026-11-14',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_b.pdf'),
            ]
        )->assertSessionHasNoErrors();

        $pengajuanBSegar = $pengajuanB->fresh();
        $hasilB = $pengajuanBSegar->snapshot_data['hasil_turnitin'];
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuanBSegar->status);
        $this->assertSame(26, $hasilB['persentase_similaritas']);
        $this->assertSame('TIDAK LOLOS', $hasilB['status_kelolosan']);
        $this->assertSame('Revisi Minor', $hasilB['kategori']);

        // Ubah batas lolos di pengaturan menjadi 20%
        config(['frs.turnitin.ambang_batas_lolos' => 20]);

        $pengajuanC = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswa));

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuanC->id),
            [
                'persentase_similaritas' => 21, // di atas 20% -> sekarang tidak lolos
                'tanggal_pemeriksaan' => '2026-11-14',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_c.pdf'),
            ]
        )->assertSessionHasNoErrors();

        $pengajuanCSegar = $pengajuanC->fresh();
        $hasilC = $pengajuanCSegar->snapshot_data['hasil_turnitin'];
        $this->assertSame('TIDAK LOLOS', $hasilC['status_kelolosan']);
    }

    /**
     * 4. Persentase kemiripan di luar 0 sampai 100 atau berbentuk desimal/koma ditolak validasi.
     */
    public function test_persentase_di_luar_0_sampai_100_ditolak(): void
    {
        $pengajuan = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswa));

        // Nilai negatif (-1)
        $responseMin = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => -1,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );
        $responseMin->assertSessionHasErrors(['persentase_similaritas']);

        // Nilai melebihi 100 (105)
        $responseMax = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 105,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );
        $responseMax->assertSessionHasErrors(['persentase_similaritas']);

        // Nilai desimal dengan titik (18.5) maupun koma ('18,5') ditolak karena wajib angka bulat
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => '18.5',
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        )->assertSessionHasErrors(['persentase_similaritas']);

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => '18,5',
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        )->assertSessionHasErrors(['persentase_similaritas']);
    }

    /**
     * 5. Dokumen resmi Turnitin langsung terbit dalam 1 aksi Simpan Hasil & Terbitkan.
     */
    public function test_dokumen_terbit_memuat_hasil_benar(): void
    {
        Notification::fake();

        $pengajuan = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswa));

        // Admin simpan hasil & langsung terbitkan dokumen resmi (Tahap 2 -> Tahap 3 atomik)
        $response = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 18,
                'tanggal_pemeriksaan' => '2026-11-14',
                'catatan' => 'Pemeriksaan Bab 1 s.d. 4 naskah skripsi.',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_terbit.pdf'),
            ]
        );

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);
        $this->assertDatabaseHas('dokumen', [
            'pengajuan_id' => $pengajuan->id,
            'kode_surat' => KodeSurat::SKT->value,
            'status' => 'Sah',
        ]);

        $dokumen = Dokumen::where('pengajuan_id', $pengajuan->id)->firstOrFail();
        $this->assertSame(32, strlen($dokumen->token_qr));

        // PDF terbit tepat 1 halaman A4 dan template memuat tabel acuan kategori Turnitin 5 kolom
        $pdfBinary = Storage::disk('local')->get($dokumen->path_berkas);
        $this->assertNotEmpty($pdfBinary);
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $pdfBinary));

        $htmlPdf = view('pdf.layanan-13-turnitin', [
            'judul_dokumen' => 'Surat Keterangan Hasil Uji Kemiripan',
            'nomor_surat' => $dokumen->nomor_surat,
            'nama_mahasiswa' => $this->mahasiswa->name,
            'nim' => '2201010099',
            'prodi' => 'Informatika',
            'semester' => 'VII',
            'angkatan' => '2022',
            'judul_skripsi' => $pengajuan->fresh()->snapshot_data['data_form']['judul_skripsi'],
            'pembimbing_1_nama' => $this->pembimbing1->name,
            'pembimbing_2_nama' => $this->pembimbing2->name,
            'hasil_turnitin' => $pengajuan->fresh()->snapshot_data['hasil_turnitin'],
            'qr_base64' => '',
            'diterbitkan_pada' => now(),
            'isPratinjau' => false,
        ])->render();
        $this->assertStringContainsString('Indeks Kesamaan', $htmlPdf);
        $this->assertStringContainsString('Hasil di Aplikasi', $htmlPdf);
        $this->assertStringContainsString('Keterangan / Tindak Lanjut', $htmlPdf);
        $this->assertStringContainsString('0% - 25%', $htmlPdf);
        $this->assertStringContainsString('26% - 49%', $htmlPdf);
        $this->assertStringContainsString('50% - 74%', $htmlPdf);
        $this->assertStringContainsString('75% - 100%', $htmlPdf);
        $this->assertStringContainsString('Mahasiswa dinyatakan <strong>LOLOS</strong>', $htmlPdf);

        // Notifikasi ke mahasiswa memuat nomor surat, status LOLOS, dan persentase
        Notification::assertSentTo($this->mahasiswa, NotifikasiTurnitinMahasiswa::class, function ($notif) use ($dokumen) {
            $data = $notif->toArray($this->mahasiswa);

            return $notif->tipe === 'terbit'
                && str_contains($data['pesan'], $dokumen->nomor_surat)
                && str_contains($data['pesan'], 'LOLOS')
                && str_contains($data['pesan'], '18 persen');
        });
    }

    /**
     * 6. Pengajuan ulang Turnitin mewarisi data dan tertaut ke pengajuan sebelumnya.
     */
    public function test_pengajuan_ulang_mewarisi_data_dan_tertaut(): void
    {
        $pengajuanLama = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswa));

        // Simpan & terbitkan hasil Turnitin TIDAK LOLOS (35%) -> masuk Tahap 3 (Diterbitkan)
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuanLama->id),
            [
                'persentase_similaritas' => 35,
                'tanggal_pemeriksaan' => '2026-11-14',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_tidak_lolos.pdf'),
            ]
        )->assertSessionHasNoErrors();

        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuanLama->fresh()->status);

        // Mahasiswa menekan tombol Ajukan Ulang
        $response = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.pengajuan.ajukan-ulang', $pengajuanLama->id)
        );

        $response->assertRedirect();

        $pengajuanBaru = Pengajuan::where('pengajuan_sebelumnya_id', $pengajuanLama->id)->first();
        $this->assertNotNull($pengajuanBaru);
        $this->assertSame(StatusPengajuan::Draf, $pengajuanBaru->status);
        $this->assertSame($pengajuanLama->id, $pengajuanBaru->pengajuan_sebelumnya_id);

        // Data judul skripsi dan pembimbing diwarisi
        $this->assertSame($pengajuanLama->snapshot_data['data_form']['judul_skripsi'], $pengajuanBaru->snapshot_data['data_form']['judul_skripsi']);
        $this->assertSame($this->pembimbing1->id, (int) $pengajuanBaru->snapshot_data['data_form']['pembimbing_1_id']);
        $this->assertSame(2, (int) $pengajuanBaru->snapshot_data['data_form']['pengajuan_ke']);

        // Berkas pendukung non-naskah diwarisi, naskah wajib diunggah ulang
        $this->assertDatabaseHas('berkas', [
            'pengajuan_id' => $pengajuanBaru->id,
            'nama_asli' => 'bukti_turnitin_krs.pdf',
        ]);
        $this->assertDatabaseMissing('berkas', [
            'pengajuan_id' => $pengajuanBaru->id,
            'nama_asli' => 'naskah_skripsi.pdf',
        ]);
    }

    /**
     * 7. Halaman verifikasi publik menyamarkan data pribadi dan TIDAK menampilkan judul skripsi atau pembimbing.
     */
    public function test_halaman_publik_tidak_menampilkan_judul_dan_data_pribadi(): void
    {
        $pengajuan = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswa, [
            'judul_skripsi' => 'Pengembangan Algoritma Kriptografi Kuantum Berdaya Rendah',
        ]));

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 15,
                'tanggal_pemeriksaan' => '2026-11-14',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_rahasia_skripsi.pdf'),
            ]
        )->assertSessionHasNoErrors();

        $dokumen = Dokumen::where('pengajuan_id', $pengajuan->id)->firstOrFail();

        $response = $this->get(route('verifikasi', $dokumen->token_qr));
        $response->assertOk();

        // Memuat nomor surat, persentase, dan status
        $response->assertSee($dokumen->nomor_surat);
        $response->assertSee('15%');
        $response->assertSee('LOLOS');
        $response->assertSee('Tidak Terindikasi Plagiat');

        // Nama mahasiswa tersamar (Ah*** Da***)
        $response->assertSee('Ah*** Da***');
        $response->assertDontSee('Ahmad Dahlan');

        // Judul skripsi LENGKAP disembunyikan di verifikasi publik
        $response->assertDontSee('Pengembangan Algoritma Kriptografi Kuantum Berdaya Rendah');

        // Nama dosen pembimbing tidak ditampilkan di halaman verifikasi publik
        $response->assertDontSee('Ir. Muhammad Ikhsan, M.Kom.');
        $response->assertDontSee('Dr. Rina Astuti, M.Sc.');
    }

    /**
     * 8. Hasil Turnitin yang sudah terbit tidak berubah saat ambang batas lolos diubah.
     */
    public function test_hasil_yang_sudah_terbit_tidak_berubah_saat_batas_diubah(): void
    {
        $pengajuan = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswa));

        // Catat & terbitkan hasil 24% (LOLOS saat batas default 25%)
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 24,
                'tanggal_pemeriksaan' => '2026-11-14',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_24.pdf'),
            ]
        )->assertSessionHasNoErrors();

        $dokumen = Dokumen::where('pengajuan_id', $pengajuan->id)->firstOrFail();

        // Ubah batas lolos di konfigurasi menjadi 15% (24% kini menjadi di atas batas)
        config(['frs.turnitin.ambang_batas_lolos' => 15]);

        // Verifikasi publik dokumen yang SUDAH terbit tetap berstatus LOLOS
        $response = $this->get(route('verifikasi', $dokumen->token_qr));
        $response->assertOk();
        $response->assertSee('LOLOS');
        $response->assertSee('24%');

        // Snapshot pengajuan tidak bermutasi
        $this->assertSame('LOLOS', $pengajuan->fresh()->snapshot_data['hasil_turnitin']['status_kelolosan']);
    }

    /**
     * 9. Mahasiswa tidak dapat menginput atau mengubah hasil Turnitin (403), dan koreksi admin ber-audit log.
     */
    public function test_mahasiswa_tidak_dapat_menginput_atau_mengubah_hasil_403(): void
    {
        $pengajuan = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswa));

        // Mahasiswa mencoba mencatat hasil Turnitin secara ilegal
        $responseIllegal = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 10,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );

        $responseIllegal->assertForbidden();

        // Admin menyimpan & menerbitkan hasil pertama kali (wajib disertai PDF laporan)
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 30,
                'tanggal_pemeriksaan' => '2026-11-14',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_awal.pdf'),
            ]
        )->assertSessionHasNoErrors();

        // Setelah terbit (Tahap 3), koreksi langsung ditolak sampai dokumen dibatalkan
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 20,
                'tanggal_pemeriksaan' => '2026-11-14',
                'alasan_koreksi' => 'Coba ubah langsung setelah terbit',
            ]
        )->assertSessionHasErrors(['turnitin']);

        // Batalkan dokumen -> mahasiswa kirim ulang -> admin setujui berkas kembali ke Tahap 2
        $pengajuan = $this->batalkanDokumenDanKembalikanKeDiproses($pengajuan, 'Salah ketik digit awal');

        // Koreksi hasil tanpa alasan_koreksi ditolak
        $responseTanpaAlasan = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 20,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );
        $responseTanpaAlasan->assertSessionHasErrors(['alasan_koreksi']);

        // Koreksi hasil dengan alasan_koreksi berhasil, menerbitkan ulang SKT, dan tercatat di audit_log & linimasa
        $responseKoreksi = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 20,
                'tanggal_pemeriksaan' => '2026-11-14',
                'alasan_koreksi' => 'Salah ketik nilai kemiripan pada penginputan awal',
            ]
        );
        $responseKoreksi->assertSessionHasNoErrors();
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);

        $this->assertDatabaseHas('audit_log', [
            'objek_tipe' => 'pengajuan',
            'objek_id' => (string) $pengajuan->id,
            'aksi' => 'koreksi_hasil_turnitin',
        ]);

        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'aksi' => 'Koreksi Hasil Turnitin',
        ]);
    }

    /**
     * 10. "Pemeriksaan Ke-" dihitung otomatis tanpa input pengguna, mengabaikan draf/dibatalkan, tetap saat revisi, dan anti-manipulasi.
     */
    public function test_pemeriksaan_ke_otomatis_tanpa_input_pengguna_dan_anti_manipulasi(): void
    {
        Notification::fake();

        // Formulir awal: tampil baca-saja "Pemeriksaan ke-1", tanpa input pengguna & tanpa input ID pengajuan sebelumnya
        $resForm1 = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan13->slug));
        $resForm1->assertOk();
        $resForm1->assertSee('Pemeriksaan ke-1');
        $resForm1->assertSee('Terkunci Otomatis');
        $resForm1->assertDontSee('name="pengajuan_ke"', false);
        $resForm1->assertDontSee('name="pengajuan_sebelumnya_id"', false);
        $resForm1->assertDontSee('ID Pengajuan Sebelumnya');

        // Tiket dibatalkan tidak menambah hitungan
        $tiketBatal = $this->buatPengajuanTurnitinLengkap($this->mahasiswa, [
            'pengajuan_ke' => 99,
            'pengajuan_sebelumnya_id' => 'id-palsu-manipulasi',
        ]);
        $this->assertSame(1, (int) $tiketBatal->snapshot_data['data_form']['pengajuan_ke']);
        $this->assertArrayNotHasKey('pengajuan_sebelumnya_id', $tiketBatal->snapshot_data['data_form']);

        $tiketBatal->status = StatusPengajuan::Dibatalkan;
        $tiketBatal->save();

        // Pengajuan resmi pertama setelah pembatalan tetap Pemeriksaan ke-1
        $resFormSetelahBatal = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan13->slug));
        $resFormSetelahBatal->assertOk();
        $resFormSetelahBatal->assertSee('Pemeriksaan ke-1');

        $tiket1 = $this->buatPengajuanTurnitinLengkap($this->mahasiswa, ['pengajuan_ke' => 77]);
        $this->assertSame(1, (int) $tiket1->snapshot_data['data_form']['pengajuan_ke']);

        // Revisi pada tiket yang sama mempertahankan Pemeriksaan ke-1
        $tiket1->status = StatusPengajuan::PerluRevisi;
        $tiket1->save();
        $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan13->slug, 'pengajuan' => $tiket1->id]),
            [
                'judul_skripsi' => 'Rancang Bangun Sistem Verifikasi Berkas Akademik Revisi Minor',
                'pembimbing_1_id' => $this->pembimbing1->id,
                'pengajuan_ke' => 55,
            ]
        )->assertSessionHasNoErrors();
        $this->assertSame(1, (int) $tiket1->fresh()->snapshot_data['data_form']['pengajuan_ke']);

        // Pengajuan baru langsung dari katalog otomatis menjadi Pemeriksaan ke-2
        $resForm2 = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan13->slug));
        $resForm2->assertOk();
        $resForm2->assertSee('Pemeriksaan ke-2');

        $tiket2 = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);
        $this->assertSame(2, (int) $tiket2->snapshot_data['data_form']['pengajuan_ke']);

        // Ajukan ulang setelah TIDAK LOLOS otomatis menjadi Pemeriksaan ke-3 dan menampilkan nomor tiket sebelumnya (bukan UUID mentah)
        $tiket2 = $this->setujuiBerkasKeTahapDiproses($tiket2);
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $tiket2->id),
            [
                'persentase_similaritas' => 41,
                'tanggal_pemeriksaan' => '2026-11-15',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_t2.pdf'),
            ]
        )->assertSessionHasNoErrors();

        $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.pengajuan.ajukan-ulang', $tiket2->id)
        )->assertRedirect();

        $draf3 = Pengajuan::where('pengajuan_sebelumnya_id', $tiket2->id)->firstOrFail();
        $this->assertSame(3, (int) $draf3->snapshot_data['data_form']['pengajuan_ke']);

        $resEdit3 = $this->actingAs($this->mahasiswa)->get(
            route('dasbor.mahasiswa.ajukan.edit', ['layanan' => $this->layanan13->slug, 'pengajuan' => $draf3->id])
        );
        $resEdit3->assertOk();
        $resEdit3->assertSee('Pemeriksaan ke-3');
        $resEdit3->assertSee($tiket2->nomor_tiket);
        $resEdit3->assertDontSee('name="pengajuan_sebelumnya_id"', false);

        // Detail menampilkan "Ke-3" dan nomor tiket sebelumnya, bukan UUID mentah
        $resDetail3 = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $draf3->id));
        $resDetail3->assertOk();
        $resDetail3->assertSee('Ke-3');
        $resDetail3->assertSee('Tiket Pengajuan Sebelumnya');
        $resDetail3->assertSee($tiket2->nomor_tiket);
    }

    /**
     * 11. Laporan lengkap Turnitin (PDF) wajib saat pencatatan awal, mendukung hingga 25 MB, dan ber-versi saat koreksi.
     */
    public function test_laporan_turnitin_wajib_awal_batas_25mb_dan_versioning_saat_koreksi(): void
    {
        $pengajuan = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswa));

        // A. Tanpa file laporan saat pencatatan awal -> ditolak
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 19,
                'tanggal_pemeriksaan' => '2026-11-16',
            ]
        )->assertSessionHasErrors(['laporan_turnitin']);

        // B. Format non-PDF -> ditolak
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 19,
                'tanggal_pemeriksaan' => '2026-11-16',
                'laporan_turnitin' => UploadedFile::fake()->create('laporan.docx', 500, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            ]
        )->assertSessionHasErrors(['laporan_turnitin']);

        // C. Ukuran melebihi 25 MB (26 MB) -> ditolak
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 19,
                'tanggal_pemeriksaan' => '2026-11-16',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_26mb.pdf', 26 * 1024),
            ]
        )->assertSessionHasErrors(['laporan_turnitin']);

        // D. Ukuran 15 MB (di atas batas lama 10 MB, masih <= 25 MB) -> diterima sebagai versi 1
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 28,
                'tanggal_pemeriksaan' => '2026-11-16',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('hasil_turnitin_lengkap_v1.pdf', 15 * 1024),
            ]
        )->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $idLaporanV1 = $pengajuan->snapshot_data['hasil_turnitin']['laporan_berkas_id'];
        $laporanV1 = Berkas::findOrFail($idLaporanV1);
        $this->assertSame(1, $laporanV1->versi);
        $this->assertTrue($laporanV1->aktif);

        // E. Koreksi pasca-pembatalan tanpa unggah ulang PDF -> tetap sah dan mempertahankan versi 1 aktif
        $pengajuan = $this->batalkanDokumenDanKembalikanKeDiproses($pengajuan, 'Koreksi hasil cek');
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 27,
                'tanggal_pemeriksaan' => '2026-11-16',
                'alasan_koreksi' => 'Koreksi hasil cek Turnitin.',
            ]
        )->assertSessionHasNoErrors();

        $this->assertSame($idLaporanV1, $pengajuan->fresh()->snapshot_data['hasil_turnitin']['laporan_berkas_id']);
        $this->assertTrue($laporanV1->fresh()->aktif);

        // F. Koreksi pasca-pembatalan dengan PDF baru -> versi 1 dinonaktifkan, versi 2 aktif
        $pengajuan = $this->batalkanDokumenDanKembalikanKeDiproses($pengajuan, 'Exclude bibliography');
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 17,
                'tanggal_pemeriksaan' => '2026-11-17',
                'alasan_koreksi' => 'Unggah ulang laporan setelah exclude bibliography.',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('hasil_turnitin_lengkap_v2.pdf', 1024),
            ]
        )->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $idLaporanV2 = $pengajuan->snapshot_data['hasil_turnitin']['laporan_berkas_id'];
        $this->assertNotSame($idLaporanV1, $idLaporanV2);
        $this->assertFalse($laporanV1->fresh()->aktif);

        $laporanV2 = Berkas::findOrFail($idLaporanV2);
        $this->assertSame(2, $laporanV2->versi);
        $this->assertTrue($laporanV2->aktif);
    }

    /**
     * 12. UI laporan lengkap Turnitin dipisahkan dari berkas verifikasi dan disatukan dengan Hasil Uji Kemiripan (Turnitin), serta katalog menampilkan 4 berkas.
     */
    public function test_ui_laporan_turnitin_terpisah_dari_berkas_verifikasi_dan_katalog_4_berkas(): void
    {
        RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->pembimbing1->id,
            'jenis' => JenisRelasi::Pembimbing1->value,
            'status' => StatusRelasi::Dikonfirmasi->value,
        ]);

        // Katalog layanan menampilkan 4 berkas (tidak menghitung slot admin turnitin_laporan)
        $resKatalog = $this->actingAs($this->mahasiswa)
            ->get(route('layanan', ['q' => 'Turnitin']));
        $resKatalog->assertOk();
        $resKatalog->assertSee('4 Berkas Wajib/Kondisional');
        $resKatalog->assertDontSee('5 Berkas Wajib/Kondisional');
        $resKatalog->assertDontSee('Laporan asli Turnitin (diunggah admin)');

        $pengajuan = $this->setujuiBerkasKeTahapDiproses($this->buatPengajuanTurnitinLengkap($this->mahasiswa));

        // Unggah & terbitkan v1, batalkan dokumen, lalu ganti v2 agar riwayat versi juga teruji di sisi admin
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 29,
                'tanggal_pemeriksaan' => '2026-11-18',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('turnitin_full_v1.pdf', 1536),
            ]
        )->assertSessionHasNoErrors();

        $pengajuan = $this->batalkanDokumenDanKembalikanKeDiproses($pengajuan, 'Pembaruan exclude quotes');

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 16,
                'tanggal_pemeriksaan' => '2026-11-18',
                'alasan_koreksi' => 'Pembaruan laporan exclude quotes.',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('turnitin_full_v2.pdf', 2048),
            ]
        )->assertSessionHasNoErrors();

        $laporanV2Id = $pengajuan->fresh()->snapshot_data['hasil_turnitin']['laporan_berkas_id'];

        // Admin detail: tidak muncul di seksi penilaian berkas, menyatu di #seksi-turnitin dengan riwayat versi
        $resAdmin = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resAdmin->assertOk();
        $htmlAdmin = $resAdmin->getContent();
        $posPenilaian = strpos($htmlAdmin, 'id="seksi-penilaian-berkas"');
        $posTurnitin = strpos($htmlAdmin, 'id="seksi-turnitin"');
        $this->assertNotFalse($posPenilaian);
        $this->assertNotFalse($posTurnitin);

        $bagianPenilaian = substr($htmlAdmin, $posPenilaian, $posTurnitin - $posPenilaian);
        $this->assertStringNotContainsString('Laporan asli Turnitin (diunggah admin)', $bagianPenilaian);
        $this->assertStringNotContainsString('turnitin_full_v2.pdf', $bagianPenilaian);
        $this->assertStringContainsString('Naskah Skripsi (Bab 1 sampai 4)', $bagianPenilaian);

        $bagianTurnitin = substr($htmlAdmin, $posTurnitin);
        $this->assertStringContainsString('Hasil Uji Plagiasi Lengkap (Turnitin + Naskah)', $bagianTurnitin);
        $this->assertStringContainsString('Hasil Uji Lengkap', $bagianTurnitin);
        $this->assertStringContainsString('turnitin_full_v2.pdf', $bagianTurnitin);
        $this->assertStringContainsString('turnitin_full_v1.pdf', $bagianTurnitin);
        $this->assertStringContainsString('Riwayat Versi Laporan Sebelumnya (1)', $bagianTurnitin);

        // Admin tidak memiliki input edit manual untuk pengajuan_ke / pengajuan_sebelumnya_id
        $resAdmin->assertDontSee('name="pengajuan_ke"', false);
        $resAdmin->assertDontSee('name="pengajuan_sebelumnya_id"', false);

        // Mahasiswa detail: terpisah dari berkas verifikasi, ukuran berkas akurat (bukan 0.00 MB), laporan menyatu di Hasil Uji Kemiripan
        $resMhs = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));
        $resMhs->assertOk();
        $resMhs->assertDontSee('Laporan asli Turnitin (diunggah admin)');
        $resMhs->assertDontSee('(0.00 MB)');
        $resMhs->assertSee('500.0 KB');
        $resMhs->assertSee('Hasil Uji Kemiripan (Turnitin)');
        $resMhs->assertSee('Hasil Uji Plagiasi Lengkap (Turnitin + Naskah)');
        $resMhs->assertSee('turnitin_full_v2.pdf');
        $resMhs->assertSee('2.00 MB');

        // Mahasiswa dapat membuka & mengunduh berkas laporan lengkap Turnitin miliknya
        $this->actingAs($this->mahasiswa)
            ->get(route('berkas.lihat', $laporanV2Id))
            ->assertOk();
        $this->actingAs($this->mahasiswa)
            ->get(route('berkas.unduh', $laporanV2Id))
            ->assertOk();

        // Dosen pembimbing: turnitin_laporan dikeluarkan dari Berkas Persyaratan dan tidak menampilkan kartu Hasil Uji Kemiripan
        $resDosen = $this->actingAs($this->pembimbing1)
            ->get(route('dasbor.dosen.tugas.pengajuan.show', $pengajuan->id));
        $resDosen->assertOk();
        $resDosen->assertSee('Naskah Skripsi (Bab 1 sampai 4)');
        $resDosen->assertDontSee('Laporan asli Turnitin (diunggah admin)');
        $resDosen->assertDontSee('Hasil Uji Plagiasi Lengkap (Turnitin + Naskah)');

        // Dokumen sudah langsung terbit (Tahap 3) & pastikan verifikasi publik tidak mengekspos berkas laporan lengkap
        $dokumen = Dokumen::where('pengajuan_id', $pengajuan->id)
            ->where('status', 'Sah')
            ->firstOrFail();

        $resPublik = $this->get(route('verifikasi', $dokumen->token_qr));
        $resPublik->assertOk();
        $resPublik->assertDontSee('turnitin_full_v2.pdf');
    }

    /**
     * 13. Guard backend: slot admin tidak dibuatkan status persyaratan, tidak bisa diunggah pemohon, dan tidak bisa ditandai revisi berkas.
     */
    public function test_guard_backend_menolak_unggah_pemohon_dan_penilaian_revisi_slot_admin(): void
    {
        $slotLaporan = PersyaratanLayanan::where('layanan_id', $this->layanan13->id)
            ->where('kode_slot', 'turnitin_laporan')
            ->firstOrFail();

        $draf = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan13->id,
            'status' => StatusPengajuan::Draf,
            'langkah_saat_ini' => 'isi_formulir',
        ]);

        // Pemohon ditolak 403 saat mencoba unggah ke slot admin
        $this->actingAs($this->mahasiswa)->post(
            route('berkas.unggah', ['persyaratan' => $slotLaporan->id, 'pengajuan' => $draf->id]),
            ['berkas' => $this->buatLaporanTurnitinPdf()]
        )->assertForbidden();

        // Status persyaratan tidak diinisialisasi untuk slot admin saat pengajuan dikirim
        $pengajuan = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);
        $this->assertDatabaseMissing('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $slotLaporan->id,
        ]);

        // Admin ditolak jika mencoba menandai slot admin sebagai Revisi Berkas
        $pengajuan->status = StatusPengajuan::DalamVerifikasi;
        $pengajuan->save();

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.nilai', [
                'pengajuan' => $pengajuan->id,
                'persyaratan' => $slotLaporan->id,
            ]),
            [
                'status' => 'Ditolak',
                'catatan_revisi' => 'Coba tandai slot admin.',
            ]
        )->assertSessionHasErrors(['persyaratan']);
    }

    /**
     * 14. Stepper 3 tahap (Diajukan -> Diproses -> Selesai), revisi darurat di Tahap 2, visibilitas & proteksi unduh sebelum terbit, serta penguncian pasca-terbit.
     */
    public function test_stepper_tiga_tahap_diajukan_diproses_selesai_dan_revisi_di_tahap_diproses(): void
    {
        Notification::fake();

        $pengajuan = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);
        $slotNaskah = PersyaratanLayanan::where('layanan_id', $this->layanan13->id)
            ->where('kode_slot', 'turnitin_naskah')
            ->firstOrFail();

        // === TAHAP 1: DIAJUKAN ===
        $this->assertSame(1, $pengajuan->langkahStepperTurnitin());

        $resAdminT1 = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resAdminT1->assertOk();
        $resAdminT1->assertSee('Keputusan Verifikasi Berkas');
        $resAdminT1->assertSee('Input hasil uji Turnitin dibuka setelah berkas persyaratan disetujui.');
        $resAdminT1->assertSee('Setujui Berkas &amp; Proses Turnitin', false);
        $resAdminT1->assertDontSee('Tahap 1');
        $resAdminT1->assertDontSee('Menunggu Tahap 1');
        $resAdminT1->assertDontSee('name="persentase_similaritas"', false);

        // Input hasil Turnitin langsung di Tahap 1 ditolak backend
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 18,
                'tanggal_pemeriksaan' => '2026-11-20',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('terlalu_cepat.pdf'),
            ]
        )->assertSessionHasErrors(['turnitin']);

        // === TAHAP 1 -> TAHAP 2: DIPROSES ===
        $pengajuan = $this->setujuiBerkasKeTahapDiproses($pengajuan);
        $this->assertSame(StatusPengajuan::Disetujui, $pengajuan->status);
        $this->assertSame('uji_turnitin', $pengajuan->langkah_saat_ini);
        $this->assertSame(2, $pengajuan->langkahStepperTurnitin());
        $this->assertNull($pengajuan->dokumenSah);

        // 4 berkas syarat pemohon otomatis ditandai Sesuai
        $this->assertSame(
            4,
            $pengajuan->statusPersyaratan()->where('status', StatusPersyaratan::Sesuai->value)->count()
        );

        // Mahasiswa menerima notifikasi "diproses"
        Notification::assertSentTo($this->mahasiswa, NotifikasiTurnitinMahasiswa::class, fn ($notif) => $notif->tipe === 'diproses');

        // Badge kontekstual di antrean admin & layanan-saya mahasiswa + statistik berjalan = 1
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index'))
            ->assertOk()
            ->assertSee('Diproses (Uji Turnitin)');

        $resLayananSaya = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.layanan-saya'));
        $resLayananSaya->assertOk();
        $resLayananSaya->assertSee('Diproses (Uji Turnitin)');
        $this->assertSame(1, $resLayananSaya->viewData('statistik')['berjalan']);

        // Detail Admin Tahap 2: hanya 1 tombol Simpan Hasil & Terbitkan, tanpa Setujui Permohonan, tanpa kotak kosong belum diunggah, tanpa label Tahap
        $resAdminT2 = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resAdminT2->assertOk();
        $resAdminT2->assertSee('Simpan Hasil &amp; Terbitkan', false);
        $resAdminT2->assertSee('name="persentase_similaritas"', false);
        $resAdminT2->assertSee('step="1"', false);
        $resAdminT2->assertSee('Contoh: 18');
        $resAdminT2->assertDontSee('Setujui Permohonan');
        $resAdminT2->assertDontSee('Tahap 2');
        $resAdminT2->assertDontSee('belum diunggah oleh Admin Fakultas');
        $resAdminT2->assertDontSee('Dokumen PDF asli unduhan sistem Turnitin yang memuat');

        // Detail Mahasiswa Tahap 2: stepper Diproses tampil tanpa deskripsi, kartu hasil Turnitin belum muncul
        $resMhsT2 = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));
        $resMhsT2->assertOk();
        $resMhsT2->assertSee('Diproses (Uji Turnitin)');
        $resMhsT2->assertSee('Diajukan');
        $resMhsT2->assertSee('Diproses');
        $resMhsT2->assertSee('Selesai');
        $resMhsT2->assertDontSee('Tahap 2');
        $resMhsT2->assertDontSee('Verifikasi berkas syarat');
        $resMhsT2->assertDontSee('Uji plagiasi Turnitin');
        $resMhsT2->assertDontSee('Hasil &amp; SKT terbit', false);
        $resMhsT2->assertDontSee('id="seksi-hasil-turnitin"', false);

        // === REVISI DARURAT DI TAHAP 2 (A2) ===
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $slotNaskah->id]),
            [
                'status' => 'Ditolak',
                'catatan_revisi' => 'File naskah terkunci kata sandi.',
            ]
        )->assertSessionHasNoErrors();

        // Saat masih ada berkas bertanda revisi, Simpan Hasil & Terbitkan ditahan
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 19,
                'tanggal_pemeriksaan' => '2026-11-20',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('tertahan.pdf'),
            ]
        )->assertSessionHasErrors(['turnitin']);

        // Batalkan tanda revisi di Tahap 2 mengembalikan status berkas menjadi Sesuai
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $slotNaskah->id]),
            ['status' => 'Menunggu']
        )->assertSessionHasNoErrors();
        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $slotNaskah->id,
            'status' => StatusPersyaratan::Sesuai->value,
        ]);

        // Tandai lagi lalu kembalikan ke pemohon -> balik ke Tahap 1 (Perlu Revisi)
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $slotNaskah->id]),
            [
                'status' => 'Ditolak',
                'catatan_revisi' => 'Naskah berupa hasil scan gambar, unggah versi teks.',
            ]
        )->assertSessionHasNoErrors();

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id),
            []
        )->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->status);
        $this->assertSame('verifikasi_admin', $pengajuan->langkah_saat_ini);
        $this->assertNull($pengajuan->disetujui_oleh);
        $this->assertSame(1, $pengajuan->langkahStepperTurnitin());

        // Mahasiswa kirim ulang revisi -> Admin setujui lagi ke Tahap 2
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-revisi', $pengajuan->id))
            ->assertSessionHasNoErrors();
        $pengajuan = $this->setujuiBerkasKeTahapDiproses($pengajuan->fresh());

        // === TAHAP 2 -> TAHAP 3: SELESAI (TIDAK LOLOS tetap terbit + tombol Ajukan Ulang) ===
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 32,
                'tanggal_pemeriksaan' => '2026-11-21',
                'laporan_turnitin' => $this->buatLaporanTurnitinPdf('laporan_t3_tidak_lolos.pdf', 1024),
            ]
        )->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->status);
        $this->assertSame(3, $pengajuan->langkahStepperTurnitin());
        $laporanId = $pengajuan->snapshot_data['hasil_turnitin']['laporan_berkas_id'];

        // Admin Tahap 3: form terkunci
        $resAdminT3 = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resAdminT3->assertOk();
        $resAdminT3->assertSee('Hasil Turnitin terkunci');
        $resAdminT3->assertDontSee('Tahap 3');
        $resAdminT3->assertDontSee('name="persentase_similaritas"', false);

        // Mahasiswa Tahap 3: hasil, laporan lengkap, akses unduh, dan tombol Ajukan Ulang tampil
        $resMhsT3 = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));
        $resMhsT3->assertOk();
        $resMhsT3->assertSee('id="seksi-hasil-turnitin"', false);
        $resMhsT3->assertSee('laporan_t3_tidak_lolos.pdf');
        $resMhsT3->assertSee('Ajukan Ulang Naskah Revisi');
        $resMhsT3->assertDontSee('Tahap 3');
        $this->actingAs($this->mahasiswa)->get(route('berkas.lihat', $laporanId))->assertOk();

        // === PROTEKSI BERKAS POLICY SAAT DOKUMEN DIBATALKAN / BELUM TERBIT ULANG (A3) ===
        $dokumenLama = Dokumen::where('pengajuan_id', $pengajuan->id)->where('status', 'Sah')->firstOrFail();
        app(PenerbitanService::class)->batalkanDokumen($dokumenLama, 'Revisi ulang nilai', $this->adminFakultas);

        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->fresh()->status);
        $this->assertSame('verifikasi_admin', $pengajuan->fresh()->langkah_saat_ini);

        // Mahasiswa diblokir 403 dari file laporan lengkap & UI tidak menampilkan kartu hasil sebelum terbit ulang
        $this->actingAs($this->mahasiswa)->get(route('berkas.lihat', $laporanId))->assertForbidden();
        $this->actingAs($this->mahasiswa)->get(route('berkas.unduh', $laporanId))->assertForbidden();
        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id))
            ->assertOk()
            ->assertDontSee('id="seksi-hasil-turnitin"', false);

        // Admin tetap bisa membuka arsip laporan untuk verifikasi internal
        $this->actingAs($this->adminFakultas)->get(route('berkas.lihat', $laporanId))->assertOk();
    }
}
