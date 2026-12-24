<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\JadwalLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TahapM53SuratRisetDanMagangTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $dekan;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $dosen1;

    protected User $dosen2;

    protected Layanan $layanan06;

    protected Layanan $layanan08;

    protected PeriodeAkademik $periodeAktif;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();

        $this->seed(PeranSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        // Dekan & Profil Pejabat
        $this->dekan = User::factory()->create(['name' => 'Muhamad Hidayat, S.T., M.T., Ph.D.']);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nip_nidn' => '0803097102',
            'no_wa' => '081234567890',
        ]);

        // Admin Fakultas
        $this->adminFakultas = User::factory()->create(['name' => 'Staf Tata Usaha FRS']);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // Super Admin
        $this->superAdmin = User::factory()->create(['name' => 'Super Administrator']);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        // Mahasiswa Utama
        $this->mahasiswa = User::factory()->create([
            'name' => 'Ahmad Dahlan',
            'email' => 'ahmad@mhs.uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010001',
            'angkatan' => '2022',
            'no_wa' => '081234567891',
        ]);

        // Mahasiswa Lain
        $this->mahasiswaLain = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti@mhs.uts.ac.id',
        ]);
        $this->mahasiswaLain->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaLain->id,
            'nim' => '2201010002',
            'angkatan' => '2022',
            'no_wa' => '081234567892',
        ]);

        $prodiId = Prodi::first()?->id ?? 1;

        // Dosen 1 & 2
        $this->dosen1 = User::factory()->create(['name' => 'Dr. Ir. Budi Raharjo, M.T.']);
        $this->dosen1->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosen1->id,
            'nidn' => '0811223344',
            'prodi_id' => $prodiId,
            'no_wa' => '081298765432',
        ]);

        $this->dosen2 = User::factory()->create(['name' => 'Citra Dewi, S.T., M.Kom.']);
        $this->dosen2->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosen2->id,
            'nidn' => '0822334455',
            'prodi_id' => $prodiId,
            'no_wa' => '081298765433',
        ]);

        $this->layanan06 = Layanan::where('kode', '06')->firstOrFail();
        $this->layanan08 = Layanan::where('kode', '08')->firstOrFail();

        $this->periodeAktif = PeriodeAkademik::aktif() ?? PeriodeAkademik::first();
    }

    /**
     * 1. Uji pengajuan penelitian berhasil sampai terbit dengan PDF dan QR.
     */
    public function test_pengajuan_penelitian_berhasil_sampai_terbit_dengan_pdf_dan_qr(): void
    {
        $this->layanan06->update(['is_active' => true]);

        // 1. Mahasiswa mengajukan Permohonan Penelitian TA
        $payload = [
            'judul_penelitian' => 'Analisis Performa Sistem Antigravity Berbasis LLM',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'pembimbing_1_id' => $this->dosen1->id,
            'pembimbing_2_id' => $this->dosen2->id,
            'jabatan_tujuan' => 'Kepala Balai Riset',
            'nama_instansi' => 'Balai Standardisasi Sumbawa',
            'alamat_instansi' => 'Jl. Garuda No. 10 Sumbawa Besar',
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2026-12-20',
        ];

        $response = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan06->slug]), $payload);

        $response->assertSessionHasNoErrors();
        $pengajuan = Pengajuan::where('layanan_id', $this->layanan06->id)
            ->where('user_id', $this->mahasiswa->id)
            ->firstOrFail();

        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertNotNull($pengajuan->nomor_tiket);
        $this->assertStringStartsWith('FRS-2026-', $pengajuan->nomor_tiket);

        // Pengajuan layanan 06 tidak lagi membuat relasi akademik pembimbing secara otomatis (B7: pisah relasi PA dari form surat)
        $this->assertDatabaseMissing('relasi_akademik', [
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosen1->id,
            'jenis' => 'pembimbing_1',
        ]);

        // 2. Admin Fakultas menyetujui pengajuan (langsung 1 langkah menerbitkan dokumen resmi)
        $setujuiResp = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id), [
                'catatan_persetujuan' => 'Berkas dan parameter penelitian lengkap.',
            ]);
        $setujuiResp->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Diterbitkan, $pengajuan->status);

        // Dokumen fisik dan catatan dokumen terbit
        $dokumen = $pengajuan->dokumenSah;
        $this->assertNotNull($dokumen);
        $this->assertEquals(StatusDokumen::Sah, $dokumen->status);
        $this->assertEquals(32, strlen($dokumen->token_qr));
        $this->assertStringContainsString('/UTS/FRS/SPP/', $dokumen->nomor_surat);
        $this->assertTrue(Storage::disk('local')->exists($dokumen->path_berkas));

        // Snapshot TTD: jabatan tanpa a.n. di atas QR; keterangan pelaku diletakkan di bawah
        $this->assertSame('Dekan Fakultas Rekayasa Sistem', $dokumen->penandatangan_snapshot['jabatan']);
        $this->assertSame('a.n. Dekan Fakultas Rekayasa Sistem oleh Admin Fakultas', $dokumen->penandatangan_snapshot['keterangan_an']);
    }

    /**
     * 2. Uji persetujuan pembimbing opsional (berhasil dengan dan tanpa berkas).
     */
    public function test_persetujuan_pembimbing_opsional_dengan_dan_tanpa(): void
    {
        $this->layanan06->update(['is_active' => true]);

        // Kasus A: Tanpa berkas persetujuan pembimbing
        $payloadA = [
            'judul_penelitian' => 'Optimasi Routing Jaringan Tanpa Berkas Pembimbing',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'pembimbing_1_id' => $this->dosen1->id,
            'jabatan_tujuan' => 'Direktur Operasional',
            'nama_instansi' => 'PT Telkom Sumbawa',
            'alamat_instansi' => 'Jl. Kartini No. 5',
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2026-12-20',
        ];

        $respA = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan06->slug]), $payloadA);
        $respA->assertSessionHasNoErrors();

        $pengajuanA = Pengajuan::where('user_id', $this->mahasiswa->id)->latest()->first();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuanA->status);

        // Kasus B: Dengan berkas persetujuan pembimbing (opsional diunggah)
        $syaratPembimbing = $this->layanan06->persyaratan()
            ->where('kode_slot', 'surat_persetujuan_pembimbing')
            ->firstOrFail();
        $this->assertFalse($syaratPembimbing->wajib);

        // Buat pengajuan draf B
        $pengajuanB = Pengajuan::create([
            'user_id' => $this->mahasiswaLain->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $fileDummy = UploadedFile::fake()->create('persetujuan.pdf', 500, 'application/pdf');
        $unggahResp = $this->actingAs($this->mahasiswaLain)
            ->post(route('berkas.unggah', [
                'persyaratan' => $syaratPembimbing->id,
                'pengajuan' => $pengajuanB->id,
            ]), ['berkas' => $fileDummy]);
        $unggahResp->assertSessionHasNoErrors();

        $payloadB = [
            'judul_penelitian' => 'Studi Etnografi Digital Masyarakat Pesisir',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'pembimbing_1_id' => $this->dosen2->id,
            'jabatan_tujuan' => 'Kepala Lab',
            'nama_instansi' => 'Lab Kelautan UTS',
            'alamat_instansi' => 'Kecamatan Moyo Utara',
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2026-12-20',
        ];

        $respB = $this->actingAs($this->mahasiswaLain)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan06->slug,
                'pengajuan' => $pengajuanB->id,
            ]), $payloadB);
        $respB->assertSessionHasNoErrors();

        $pengajuanB->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuanB->status);
        $this->assertTrue($pengajuanB->berkas()->where('persyaratan_id', $syaratPembimbing->id)->exists());
    }

    /**
     * 3. Uji magang individu dan kelompok berhasil.
     */
    public function test_magang_individu_dan_kelompok_berhasil(): void
    {
        $this->layanan08->update(['is_active' => true]);
        $syaratIzinProdi = $this->layanan08->persyaratan()->where('kode_slot', 'izin_prodi')->firstOrFail();

        // 3a. Magang Personal (Individu)
        $pengajuanIndividu = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan08->id,
            'status' => StatusPengajuan::Draf,
        ]);

        // Unggah izin prodi wajib
        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratIzinProdi->id,
            'pengajuan' => $pengajuanIndividu->id,
        ]), ['berkas' => UploadedFile::fake()->create('izin_prodi.pdf', 300, 'application/pdf')]);

        $payloadIndividu = [
            'jenis_pengajuan' => 'Personal',
            'jabatan_tujuan' => 'Manager HRD',
            'nama_instansi' => 'PT Bank Mandiri KC Sumbawa',
            'alamat_instansi' => 'Jl. Diponegoro No. 4',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ];

        $respIndividu = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan08->slug,
            'pengajuan' => $pengajuanIndividu->id,
        ]), $payloadIndividu);
        $respIndividu->assertSessionHasNoErrors();

        $pengajuanIndividu->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuanIndividu->status);

        // Admin menilai berkas izin prodi Sesuai, lalu setujui -> langsung terbit 1 langkah
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuanIndividu->id,
            'persyaratan' => $syaratIzinProdi->id,
        ]), ['status' => 'Sesuai']);
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuanIndividu->id));
        $pengajuanIndividu->refresh();
        $this->assertNotNull($pengajuanIndividu->dokumenSah);

        // 3b. Magang Kelompok (3 Mahasiswa: Ketua + 2 Anggota)
        $pengajuanKelompok = Pengajuan::create([
            'user_id' => $this->mahasiswaLain->id,
            'layanan_id' => $this->layanan08->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $this->actingAs($this->mahasiswaLain)->post(route('berkas.unggah', [
            'persyaratan' => $syaratIzinProdi->id,
            'pengajuan' => $pengajuanKelompok->id,
        ]), ['berkas' => UploadedFile::fake()->create('izin_prodi_tim.pdf', 300, 'application/pdf')]);

        $payloadKelompok = [
            'jenis_pengajuan' => 'Kelompok',
            'jumlah_anggota' => 3,
            'anggota_kelompok' => [
                ['nama' => $this->mahasiswaLain->name, 'nim' => '2201010002', 'is_ketua' => true],
                ['nama' => 'Budi Santoso', 'nim' => '2201010003', 'is_ketua' => false],
                ['nama' => 'Citra Lestari', 'nim' => '2201010004', 'is_ketua' => false],
            ],
            'jabatan_tujuan' => 'Pimpinan General Affair',
            'nama_instansi' => 'PT Amman Mineral Nusa Tenggara',
            'alamat_instansi' => 'Benete, Sumbawa Barat',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-02-28',
        ];

        $respKelompok = $this->actingAs($this->mahasiswaLain)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan08->slug,
            'pengajuan' => $pengajuanKelompok->id,
        ]), $payloadKelompok);
        $respKelompok->assertSessionHasNoErrors();

        $pengajuanKelompok->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuanKelompok->status);
        $this->assertEquals(3, $pengajuanKelompok->anggotaKelompok()->count());

        // Admin menilai berkas izin prodi Sesuai, lalu setujui -> langsung terbit magang kelompok
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuanKelompok->id,
            'persyaratan' => $syaratIzinProdi->id,
        ]), ['status' => 'Sesuai']);
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuanKelompok->id));
        $pengajuanKelompok->refresh();
        $this->assertNotNull($pengajuanKelompok->dokumenSah);
    }

    /**
     * 4. Uji anggota ganda atau melebihi batas ditolak.
     */
    public function test_anggota_ganda_atau_melebihi_batas_ditolak(): void
    {
        $this->layanan08->update(['is_active' => true]);
        $syaratIzinProdi = $this->layanan08->persyaratan()->where('kode_slot', 'izin_prodi')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan08->id,
            'status' => StatusPengajuan::Draf,
        ]);
        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratIzinProdi->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => UploadedFile::fake()->create('izin_prodi.pdf', 300, 'application/pdf')]);

        // Kasus 1: Anggota ganda (NIM sama)
        $respDuplikat = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan08->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'jenis_pengajuan' => 'Kelompok',
            'anggota_kelompok' => [
                ['nama' => 'Ahmad Dahlan', 'nim' => '2201010001'],
                ['nama' => 'Ahmad Kloning', 'nim' => '2201010001'], // Duplikat
            ],
            'jabatan_tujuan' => 'Pimpinan',
            'nama_instansi' => 'PT Semen Sumbawa',
            'alamat_instansi' => 'Jl. Labuhan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ]);
        $respDuplikat->assertSessionHasErrors('anggota_kelompok');

        // Kasus 2: Melebihi batas maksimal (7 orang, batas 6)
        $respLebih = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan08->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'jenis_pengajuan' => 'Kelompok',
            'anggota_kelompok' => [
                ['nama' => 'Mhs 1', 'nim' => '2201010001'],
                ['nama' => 'Mhs 2', 'nim' => '2201010002'],
                ['nama' => 'Mhs 3', 'nim' => '2201010003'],
                ['nama' => 'Mhs 4', 'nim' => '2201010004'],
                ['nama' => 'Mhs 5', 'nim' => '2201010005'],
                ['nama' => 'Mhs 6', 'nim' => '2201010006'],
                ['nama' => 'Mhs 7', 'nim' => '2201010007'], // 7 orang
            ],
            'jabatan_tujuan' => 'Pimpinan',
            'nama_instansi' => 'PT Semen Sumbawa',
            'alamat_instansi' => 'Jl. Labuhan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ]);
        $respLebih->assertSessionHasErrors('anggota_kelompok');

        // Kasus 3: Kurang dari batas minimal (hanya 1 orang untuk kelompok)
        $respKurang = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan08->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'jenis_pengajuan' => 'Kelompok',
            'anggota_kelompok' => [
                ['nama' => 'Ahmad Dahlan', 'nim' => '2201010001'],
            ],
            'jabatan_tujuan' => 'Pimpinan',
            'nama_instansi' => 'PT Semen Sumbawa',
            'alamat_instansi' => 'Jl. Labuhan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ]);
        $respKurang->assertSessionHasErrors('anggota_kelompok');
    }

    public function test_jumlah_anggota_tim_harus_sama_dengan_daftar_anggota_kelompok(): void
    {
        $this->layanan08->update(['is_active' => true]);
        $syaratIzinProdi = $this->layanan08->persyaratan()->where('kode_slot', 'izin_prodi')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan08->id,
            'status' => StatusPengajuan::Draf,
        ]);
        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratIzinProdi->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => UploadedFile::fake()->create('izin_prodi.pdf', 300, 'application/pdf')]);

        $response = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan08->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'jenis_pengajuan' => 'Kelompok',
            'jumlah_anggota' => 4,
            'anggota_kelompok' => [
                ['nama' => 'Ahmad Dahlan', 'nim' => '2201010001', 'is_ketua' => true],
                ['nama' => 'Budi Santoso', 'nim' => '2201010002'],
                ['nama' => 'Citra Lestari', 'nim' => '2201010003'],
            ],
            'jabatan_tujuan' => 'Pimpinan',
            'nama_instansi' => 'PT Semen Sumbawa',
            'alamat_instansi' => 'Jl. Labuhan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ]);

        $response->assertSessionHasErrors('jumlah_anggota');
        $this->assertEquals(StatusPengajuan::Draf, $pengajuan->refresh()->status);
    }

    /**
     * Kirim pengajuan Magang (layanan 08) dengan berkas izin prodi terunggah dan isian dasar yang sah.
     *
     * @param  array<string, mixed>  $isian
     */
    protected function kirimPengajuanMagang(array $isian): TestResponse
    {
        $this->layanan08->update(['is_active' => true]);
        $syaratIzinProdi = $this->layanan08->persyaratan()->where('kode_slot', 'izin_prodi')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan08->id,
            'status' => StatusPengajuan::Draf,
        ]);
        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratIzinProdi->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => UploadedFile::fake()->create('izin_prodi.pdf', 300, 'application/pdf')]);

        return $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan08->slug,
            'pengajuan' => $pengajuan->id,
        ]), $isian + [
            'jabatan_tujuan' => 'Pimpinan',
            'nama_instansi' => 'PT Semen Sumbawa',
            'alamat_instansi' => 'Jl. Labuhan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ]);
    }

    /**
     * @return list<array{nama: string, nim: string, is_ketua?: bool}>
     */
    protected function daftarAnggotaMagang(int $jumlah): array
    {
        $daftar = [];
        for ($i = 1; $i <= $jumlah; $i++) {
            $daftar[] = ['nama' => 'Mhs '.$i, 'nim' => '22010100'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'is_ketua' => $i === 1];
        }

        return $daftar;
    }

    /**
     * @return array<string, array{0: int|string}>
     */
    public static function jumlahAnggotaDiLuarBatasProvider(): array
    {
        return [
            'nol' => [0],
            'negatif' => [-1],
            'satu' => [1],
            'di atas maksimal' => [7],
            'bukan bilangan bulat' => ['2.5'],
        ];
    }

    #[DataProvider('jumlahAnggotaDiLuarBatasProvider')]
    public function test_jumlah_anggota_tim_di_luar_batas_ditolak_server(int|string $jumlah): void
    {
        $response = $this->kirimPengajuanMagang([
            'jenis_pengajuan' => 'Kelompok',
            'jumlah_anggota' => $jumlah,
            'anggota_kelompok' => $this->daftarAnggotaMagang(2),
        ]);

        $response->assertSessionHasErrors('jumlah_anggota');
        $this->assertSame(0, Pengajuan::where('status', StatusPengajuan::Diajukan)->count());
    }

    public function test_pesan_galat_jumlah_anggota_menyebut_batas_minimal_dan_maksimal(): void
    {
        $this->kirimPengajuanMagang([
            'jenis_pengajuan' => 'Kelompok',
            'jumlah_anggota' => 0,
            'anggota_kelompok' => $this->daftarAnggotaMagang(2),
        ])->assertSessionHasErrors(['jumlah_anggota' => 'Jumlah anggota tim minimal 2 orang.']);

        $this->kirimPengajuanMagang([
            'jenis_pengajuan' => 'Kelompok',
            'jumlah_anggota' => 7,
            'anggota_kelompok' => $this->daftarAnggotaMagang(2),
        ])->assertSessionHasErrors(['jumlah_anggota' => 'Jumlah anggota tim maksimal 6 orang.']);
    }

    public function test_jumlah_anggota_tim_kosong_untuk_kelompok_ditolak(): void
    {
        $response = $this->kirimPengajuanMagang([
            'jenis_pengajuan' => 'Kelompok',
            'jumlah_anggota' => '',
            'anggota_kelompok' => $this->daftarAnggotaMagang(2),
        ]);

        $response->assertSessionHasErrors('jumlah_anggota');
    }

    public function test_jumlah_anggota_tim_dua_dengan_dua_anggota_diterima(): void
    {
        $response = $this->kirimPengajuanMagang([
            'jenis_pengajuan' => 'Kelompok',
            'jumlah_anggota' => 2,
            'anggota_kelompok' => $this->daftarAnggotaMagang(2),
        ]);

        $response->assertSessionHasNoErrors();
        $pengajuan = Pengajuan::where('layanan_id', $this->layanan08->id)->firstOrFail();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertSame(2, $pengajuan->anggotaKelompok()->count());
    }

    public function test_batas_jumlah_anggota_mengikuti_layanan_bukan_aturan_tersimpan(): void
    {
        $this->layanan08->update(['max_anggota' => 4]);

        $this->kirimPengajuanMagang([
            'jenis_pengajuan' => 'Kelompok',
            'jumlah_anggota' => 5,
            'anggota_kelompok' => $this->daftarAnggotaMagang(5),
        ])->assertSessionHasErrors(['jumlah_anggota' => 'Jumlah anggota tim maksimal 4 orang.']);
    }

    public function test_pengajuan_personal_dengan_jumlah_anggota_nol_tidak_menimbulkan_galat(): void
    {
        $response = $this->kirimPengajuanMagang([
            'jenis_pengajuan' => 'Personal',
            'jumlah_anggota' => 0,
        ]);

        $response->assertSessionHasNoErrors();
        $pengajuan = Pengajuan::where('layanan_id', $this->layanan08->id)->firstOrFail();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertArrayNotHasKey('jumlah_anggota', $pengajuan->snapshot_data['data_form']);
    }

    public function test_halaman_formulir_magang_membatasi_input_jumlah_anggota_dengan_min_dan_max(): void
    {
        $this->layanan08->update(['is_active' => true]);

        $halaman = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', ['layanan' => $this->layanan08->slug]));

        $halaman->assertOk();
        $halaman->assertSee('name="jumlah_anggota"', false);
        $halaman->assertSee('min="2"', false);
        $halaman->assertSee('max="6"', false);
        $halaman->assertSee('step="1"', false);
    }

    public function test_pengajuan_personal_membuang_sisa_isian_anggota_kelompok_yang_tidak_aktif(): void
    {
        $this->layanan08->update(['is_active' => true]);
        $syaratIzinProdi = $this->layanan08->persyaratan()->where('kode_slot', 'izin_prodi')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan08->id,
            'status' => StatusPengajuan::Draf,
        ]);
        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratIzinProdi->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => UploadedFile::fake()->create('izin_prodi.pdf', 300, 'application/pdf')]);

        $response = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan08->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'jenis_pengajuan' => 'Personal',
            'jumlah_anggota' => 3,
            'anggota_kelompok' => [
                ['nama' => 'Ahmad Dahlan', 'nim' => '2201010001', 'is_ketua' => true],
                ['nama' => 'Budi Santoso', 'nim' => '2201010002'],
                ['nama' => 'Citra Lestari', 'nim' => '2201010003'],
            ],
            'jabatan_tujuan' => 'Pimpinan',
            'nama_instansi' => 'PT Semen Sumbawa',
            'alamat_instansi' => 'Jl. Labuhan',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ]);

        $response->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertSame(0, $pengajuan->anggotaKelompok()->count());
        $this->assertArrayNotHasKey('jumlah_anggota', $pengajuan->snapshot_data['data_form']);
        $this->assertArrayNotHasKey('anggota_kelompok', $pengajuan->snapshot_data['data_form']);
        $this->assertSame([], $pengajuan->snapshot_data['anggota_kelompok']);
    }

    /**
     * 5. Uji bukti izin Program Studi WAJIB diunggah untuk Magang.
     */
    public function test_izin_prodi_wajib(): void
    {
        $this->layanan08->update(['is_active' => true]);

        // Submit Magang tanpa mengunggah berkas izin_prodi
        $resp = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan08->slug,
        ]), [
            'jenis_pengajuan' => 'Personal',
            'jabatan_tujuan' => 'Pimpinan',
            'nama_instansi' => 'Kantor Pajak Pratama',
            'alamat_instansi' => 'Sumbawa',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ]);

        $resp->assertSessionHasErrors('berkas_izin_prodi');
    }

    /**
     * 6. Uji tanggal selesai sebelum tanggal mulai ditolak.
     */
    public function test_tanggal_selesai_sebelum_mulai_ditolak(): void
    {
        $this->layanan06->update(['is_active' => true]);

        // Tanggal selesai (2026-11-10) lebih awal dari tanggal mulai (2026-11-20)
        $payload = [
            'judul_penelitian' => 'Uji Validasi Rentang Tanggal Penelitian',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'pembimbing_1_id' => $this->dosen1->id,
            'jabatan_tujuan' => 'Kepala Balai',
            'nama_instansi' => 'Balai Riset',
            'alamat_instansi' => 'Sumbawa',
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2026-11-10',
        ];

        $resp = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan06->slug,
        ]), $payload);

        $resp->assertSessionHasErrors('tanggal_selesai');
    }

    /**
     * 7. Uji unggah ulang pada permintaan revisi menyimpan versi lama.
     */
    public function test_unggah_ulang_menyimpan_versi_lama(): void
    {
        $this->layanan08->update(['is_active' => true]);
        $syaratIzinProdi = $this->layanan08->persyaratan()->where('kode_slot', 'izin_prodi')->firstOrFail();

        // 1. Buat draf dan unggah versi 1
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan08->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratIzinProdi->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => UploadedFile::fake()->create('izin_prodi_v1.pdf', 300, 'application/pdf')]);

        // Submit pengajuan
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan08->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'jenis_pengajuan' => 'Personal',
            'jabatan_tujuan' => 'Pimpinan',
            'nama_instansi' => 'Instansi A',
            'alamat_instansi' => 'Jl. A',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ]);

        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);

        // 2. Admin Fakultas menilai Ditolak lalu meminta revisi
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratIzinProdi->id,
        ]), [
            'status' => 'Ditolak',
            'catatan_revisi' => 'Pindaian tanda tangan Kaprodi pada berkas izin prodi terpotong.',
        ]);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.revisi', $pengajuan->id), [
            'alasan_revisi' => 'Pindaian tanda tangan Kaprodi pada berkas izin prodi terpotong.',
        ]);

        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::PerluRevisi, $pengajuan->status);

        // 3. Mahasiswa mengunggah ulang berkas izin prodi versi baru
        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratIzinProdi->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => UploadedFile::fake()->create('izin_prodi_v2_jelas.pdf', 450, 'application/pdf')]);

        // 4. Verifikasi di basis data
        $daftarBerkas = Berkas::where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $syaratIzinProdi->id)
            ->orderBy('versi')
            ->get();

        $this->assertCount(2, $daftarBerkas);

        $berkasV1 = $daftarBerkas->where('versi', 1)->first();
        $berkasV2 = $daftarBerkas->where('versi', 2)->first();

        $this->assertFalse((bool) $berkasV1->aktif);
        $this->assertTrue((bool) $berkasV2->aktif);
        $this->assertEquals('izin_prodi_v1.pdf', $berkasV1->nama_asli);
        $this->assertEquals('izin_prodi_v2_jelas.pdf', $berkasV2->nama_asli);
    }

    /**
     * 8. Uji halaman verifikasi menyamarkan data pribadi dan tidak menampilkan judul penelitian.
     */
    public function test_halaman_verifikasi_menyamarkan_data_pribadi_dan_tidak_menampilkan_judul(): void
    {
        $this->layanan06->update(['is_active' => true]);
        $this->layanan08->update(['is_active' => true]);

        // --- Verifikasi Dokumen Layanan 06 (Penelitian TA) ---
        $pengajuan06 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Ahmad Dahlan',
                    'nim' => '2201010001',
                    'prodi' => 'Informatika',
                ],
                'data_form' => [
                    'judul_penelitian' => 'Rahasia Algoritma Quantum Cryptography Sangat Sensitif',
                    'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                    'nama_instansi' => 'Lembaga Sandi Negara',
                    'tanggal_mulai' => '2026-11-20',
                    'tanggal_selesai' => '2026-12-20',
                ],
            ],
        ]);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan06->id));
        $pengajuan06->refresh();
        $dokumen06 = $pengajuan06->dokumenSah;

        $resp06 = $this->get(route('verifikasi', ['token' => $dokumen06->token_qr]));
        $resp06->assertStatus(200);

        // Data disamarkan & instansi tampil
        $resp06->assertSee('Ah*** Da***');
        $resp06->assertSee('22***1***1');
        $resp06->assertSee('Lembaga Sandi Negara');

        // JUDUL PENELITIAN TIDAK BOLEH TAMPIL DI HALAMAN PUBLIK
        $resp06->assertDontSee('Rahasia Algoritma Quantum Cryptography Sangat Sensitif');

        // --- Verifikasi Dokumen Layanan 08 (Magang Kelompok) ---
        $pengajuan08 = Pengajuan::create([
            'user_id' => $this->mahasiswaLain->id,
            'layanan_id' => $this->layanan08->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Siti Aminah',
                    'nim' => '2201010002',
                    'prodi' => 'Teknik Elektro',
                ],
                'data_form' => [
                    'jenis_pengajuan' => 'Kelompok',
                    'nama_instansi' => 'PT PLN Indonesia Power',
                    'tanggal_mulai' => '2026-12-01',
                    'tanggal_selesai' => '2027-01-31',
                ],
            ],
        ]);

        // Buat 3 anggota kelompok di database
        $pengajuan08->anggotaKelompok()->createMany([
            ['nama' => 'Siti Aminah', 'nim' => '2201010002', 'is_ketua' => true, 'urutan' => 1],
            ['nama' => 'Bambang Sudarsono', 'nim' => '2201010008', 'is_ketua' => false, 'urutan' => 2],
            ['nama' => 'Cantika Putri', 'nim' => '2201010009', 'is_ketua' => false, 'urutan' => 3],
        ]);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan08->id));
        $pengajuan08->refresh();
        $dokumen08 = $pengajuan08->dokumenSah;

        $resp08 = $this->get(route('verifikasi', ['token' => $dokumen08->token_qr]));
        $resp08->assertStatus(200);

        // Menampilkan jumlah anggota dan instansi tujuan
        $resp08->assertSee('3 Orang Mahasiswa');
        $resp08->assertSee('PT PLN Indonesia Power');

        // Tidak menampilkan nama lengkap anggota kelompok di publik
        $resp08->assertDontSee('Bambang Sudarsono');
        $resp08->assertDontSee('Cantika Putri');
    }

    /**
     * 9. Uji pemohon lain tidak dapat membuka pengajuan milik orang lain (403 Forbidden).
     */
    public function test_pemohon_lain_tidak_dapat_membuka_pengajuan_orang_lain_403(): void
    {
        $this->layanan06->update(['is_active' => true]);

        $pengajuanMhsA = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'FRS-2026-009999',
        ]);

        // Mahasiswa B mencoba membuka detail pengajuan Mahasiswa A
        $respLihat = $this->actingAs($this->mahasiswaLain)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuanMhsA->id));
        $respLihat->assertStatus(403);

        // Mahasiswa B mencoba membatalkan pengajuan Mahasiswa A
        $respBatal = $this->actingAs($this->mahasiswaLain)
            ->post(route('dasbor.mahasiswa.pengajuan.batalkan', $pengajuanMhsA->id), [
                'alasan' => 'Mencoba batalkan milik orang lain',
            ]);
        $respBatal->assertStatus(403);
    }

    /**
     * 10. Uji pengajuan di luar jadwal layanan ditolak di sisi server.
     */
    public function test_pengajuan_di_luar_jadwal_layanan_ditolak_server(): void
    {
        $this->layanan06->update([
            'is_active' => true,
            'butuh_periode' => true,
        ]);

        // Jadwal layanan ditutup (tanggal_tutup sudah lewat)
        JadwalLayanan::updateOrCreate(
            [
                'periode_id' => $this->periodeAktif->id,
                'layanan_id' => $this->layanan06->id,
            ],
            [
                'tanggal_buka' => now()->subDays(30),
                'tanggal_tutup' => now()->subDay(),
                'is_active' => true,
            ]
        );

        $payload = [
            'judul_penelitian' => 'Pengajuan Saat Layanan Tutup',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'pembimbing_1_id' => $this->dosen1->id,
            'jabatan_tujuan' => 'Pimpinan',
            'nama_instansi' => 'Instansi',
            'alamat_instansi' => 'Alamat',
            'tanggal_mulai' => '2026-11-20',
            'tanggal_selesai' => '2026-12-20',
        ];

        // Mahasiswa mencoba mengajukan saat jadwal tertutup
        $resp = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan06->slug]), $payload);

        // Ditolak oleh server (Policy create memeriksa butuh_periode dan apakahTerbuka -> 403 Forbidden)
        $resp->assertStatus(403);
    }

    public function test_simpan_draf_magang_mempertahankan_tanggal_mulai_dan_selesai(): void
    {
        $this->layanan08->update(['is_active' => true]);

        $payload = [
            'jenis_pengajuan' => 'Personal',
            'nama_instansi' => 'PT Telkom Indonesia',
            'alamat_instansi' => 'Jl. Merdeka No. 1',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-02-28',
        ];

        $response = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $this->layanan08->slug]),
            $payload
        );

        $response->assertRedirect();
        $response->assertSessionHas('status');

        $draf = Pengajuan::query()
            ->where('user_id', $this->mahasiswa->id)
            ->where('layanan_id', $this->layanan08->id)
            ->where('status', StatusPengajuan::Draf)
            ->first();

        $this->assertNotNull($draf);
        $this->assertSame('2026-12-01', $draf->snapshot_data['data_form']['tanggal_mulai'] ?? null);
        $this->assertSame('2027-02-28', $draf->snapshot_data['data_form']['tanggal_selesai'] ?? null);

        $lanjut = $this->actingAs($this->mahasiswa)->get(
            route('dasbor.mahasiswa.ajukan.edit', [
                'layanan' => $this->layanan08->slug,
                'pengajuan' => $draf->id,
            ])
        );

        $lanjut->assertOk();
        $lanjut->assertSee('value="2026-12-01"', false);
        $lanjut->assertSee('value="2027-02-28"', false);
    }
}
