<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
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
use App\Models\User;
use App\Notifications\NotifikasiTurnitinMahasiswa;
use App\Notifications\PengajuanDiajukan;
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
            'pengajuan_ke' => 1,
        ], $formDataTambahan);

        $response = $this->actingAs($pemohon)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan13->slug, 'pengajuan' => $draf->id]),
            $formPayload
        );

        $response->assertSessionHasNoErrors();

        return $draf->fresh();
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
        $pengajuanA = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);
        $pengajuanA->status = StatusPengajuan::DalamVerifikasi;
        $pengajuanA->save();

        // 25.0% -> LOLOS, Tidak Terindikasi Plagiat (batas default 25%)
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuanA->id),
            [
                'persentase_similaritas' => 25.0,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        )->assertSessionHasNoErrors();

        $pengajuanASegar = $pengajuanA->fresh();
        $hasilA = $pengajuanASegar->snapshot_data['hasil_turnitin'];
        $this->assertSame('LOLOS', $hasilA['status_kelolosan']);
        $this->assertSame('Tidak Terindikasi Plagiat', $hasilA['kategori']);

        // 26.0% -> TIDAK LOLOS, Revisi Minor
        $pengajuanB = $this->buatPengajuanTurnitinLengkap($this->mahasiswaLain);
        $pengajuanB->status = StatusPengajuan::DalamVerifikasi;
        $pengajuanB->save();

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuanB->id),
            [
                'persentase_similaritas' => 26.0,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        )->assertSessionHasNoErrors();

        $pengajuanBSegar = $pengajuanB->fresh();
        $hasilB = $pengajuanBSegar->snapshot_data['hasil_turnitin'];
        $this->assertSame('TIDAK LOLOS', $hasilB['status_kelolosan']);
        $this->assertSame('Revisi Minor', $hasilB['kategori']);

        // Ubah batas lolos di pengaturan menjadi 20%
        config(['frs.turnitin.ambang_batas_lolos' => 20.0]);

        $pengajuanC = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);
        $pengajuanC->status = StatusPengajuan::DalamVerifikasi;
        $pengajuanC->save();

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuanC->id),
            [
                'persentase_similaritas' => 21.0, // di atas 20% -> sekarang tidak lolos
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        )->assertSessionHasNoErrors();

        $pengajuanCSegar = $pengajuanC->fresh();
        $hasilC = $pengajuanCSegar->snapshot_data['hasil_turnitin'];
        $this->assertSame('TIDAK LOLOS', $hasilC['status_kelolosan']);
    }

    /**
     * 4. Persentase kemiripan di luar 0 sampai 100 ditolak validasi.
     */
    public function test_persentase_di_luar_0_sampai_100_ditolak(): void
    {
        $pengajuan = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);
        $pengajuan->status = StatusPengajuan::DalamVerifikasi;
        $pengajuan->save();

        // Nilai negatif (-1)
        $responseMin = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => -1,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );
        $responseMin->assertSessionHasErrors(['persentase_similaritas']);

        // Nilai melebihi 100 (105.5)
        $responseMax = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 105.5,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );
        $responseMax->assertSessionHasErrors(['persentase_similaritas']);
    }

    /**
     * 5. Dokumen resmi Turnitin terbit memuat hasil kemiripan yang benar.
     */
    public function test_dokumen_terbit_memuat_hasil_benar(): void
    {
        Notification::fake();

        $pengajuan = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);
        $pengajuan->status = StatusPengajuan::DalamVerifikasi;
        $pengajuan->save();

        // Admin catat hasil Turnitin
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 18.5,
                'tanggal_pemeriksaan' => '2026-11-14',
                'catatan' => 'Pemeriksaan Bab 1 s.d. 4 naskah skripsi.',
            ]
        );

        // Terbitkan dokumen resmi oleh Admin Fakultas (mode AtasNama)
        $response = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id)
        );

        $response->assertRedirect();
        $this->assertDatabaseHas('dokumen', [
            'pengajuan_id' => $pengajuan->id,
            'kode_surat' => KodeSurat::SKT->value,
            'status' => 'Sah',
        ]);

        $dokumen = Dokumen::where('pengajuan_id', $pengajuan->id)->firstOrFail();
        $this->assertSame(32, strlen($dokumen->token_qr));

        // Notifikasi ke mahasiswa memuat nomor surat, status LOLOS, dan persentase
        Notification::assertSentTo($this->mahasiswa, NotifikasiTurnitinMahasiswa::class, function ($notif) use ($dokumen) {
            $data = $notif->toArray($this->mahasiswa);

            return $notif->tipe === 'terbit'
                && str_contains($data['pesan'], $dokumen->nomor_surat)
                && str_contains($data['pesan'], 'LOLOS')
                && str_contains($data['pesan'], '18.5');
        });
    }

    /**
     * 6. Pengajuan ulang Turnitin mewarisi data dan tertaut ke pengajuan sebelumnya.
     */
    public function test_pengajuan_ulang_mewarisi_data_dan_tertaut(): void
    {
        $pengajuanLama = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);
        $pengajuanLama->status = StatusPengajuan::DalamVerifikasi;
        $pengajuanLama->save();

        // Catat hasil Turnitin TIDAK LOLOS (35%)
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuanLama->id),
            [
                'persentase_similaritas' => 35.0,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );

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
        $pengajuan = $this->buatPengajuanTurnitinLengkap($this->mahasiswa, [
            'judul_skripsi' => 'Pengembangan Algoritma Kriptografi Kuantum Berdaya Rendah',
        ]);
        $pengajuan->status = StatusPengajuan::DalamVerifikasi;
        $pengajuan->save();

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 15.0,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id)
        );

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
        $pengajuan = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);
        $pengajuan->status = StatusPengajuan::DalamVerifikasi;
        $pengajuan->save();

        // Catat hasil 24% (LOLOS saat batas default 25%)
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 24.0,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );

        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id)
        );

        $dokumen = Dokumen::where('pengajuan_id', $pengajuan->id)->firstOrFail();

        // Ubah batas lolos di konfigurasi menjadi 15% (24% kini menjadi di atas batas)
        config(['frs.turnitin.ambang_batas_lolos' => 15.0]);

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
        $pengajuan = $this->buatPengajuanTurnitinLengkap($this->mahasiswa);
        $pengajuan->status = StatusPengajuan::DalamVerifikasi;
        $pengajuan->save();

        // Mahasiswa mencoba mencatat hasil Turnitin secara ilegal
        $responseIllegal = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 10.0,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );

        $responseIllegal->assertForbidden();

        // Admin mencatat hasil pertama kali
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 30.0,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );

        // Koreksi hasil tanpa alasan_koreksi ditolak
        $responseTanpaAlasan = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 20.0,
                'tanggal_pemeriksaan' => '2026-11-14',
            ]
        );
        $responseTanpaAlasan->assertSessionHasErrors(['alasan_koreksi']);

        // Koreksi hasil dengan alasan_koreksi berhasil dan tercatat di audit_log dan linimasa
        $responseKoreksi = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 20.0,
                'tanggal_pemeriksaan' => '2026-11-14',
                'alasan_koreksi' => 'Salah ketik nilai kemiripan pada penginputan awal',
            ]
        );
        $responseKoreksi->assertSessionHasNoErrors();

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
}
