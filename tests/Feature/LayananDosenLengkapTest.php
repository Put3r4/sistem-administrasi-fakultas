<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\PeminjamanGedung;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\ContohDokumenRegistry;
use App\Services\PenerbitanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LayananDosenLengkapTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodiIf;

    protected User $dosen;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Notification::fake();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodiIf = Prodi::where('kode', 'IF')->firstOrFail();

        $this->dosen = User::factory()->create([
            'nama' => 'Dr. Saputra Budiman',
            'email' => 'saputra.dosen@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'nidn' => '0811223344',
            'prodi_id' => $this->prodiIf->id,
            'gelar' => 'S.Kom., M.T.',
            'no_wa' => '081234567891',
        ]);

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Rina Mahasiswa',
            'email' => 'rina.mhs@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => '2301010099',
            'no_wa' => '081234567892',
        ]);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Tata Usaha FRS',
            'email' => 'admin.tu@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $dekan = User::factory()->create([
            'nama' => 'Muhamad Hidayat',
            'email' => 'dekan@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);
    }

    public function test_katalog_dosen_menampilkan_tiga_layanan_dosen_peminjaman_gedung_dan_pintasan_sarpras(): void
    {
        foreach ([route('layanan'), route('dasbor.dosen.ajukan')] as $url) {
            $response = $this->actingAs($this->dosen)
                ->withSession(['peran_aktif' => 'dosen'])
                ->get($url);

            $response->assertOk();
            $response->assertSee('Katalog Layanan Dosen &amp; Sarpras', false);
            $response->assertDontSee('Katalog 13 Layanan Administrasi Terpadu');
            $response->assertSee('Surat Tugas Dosen');
            $response->assertSee('Surat Pengantar Izin Penelitian Dosen');
            $response->assertSee('Surat Pengantar Izin Pengabdian Dosen');
            $response->assertSee('Permohonan Peminjaman Gedung &amp; Izin Kegiatan', false);
            $response->assertSee('Peminjaman Ruangan');
            $response->assertSee('Peminjaman Inventaris');
            $response->assertDontSee('Surat Keterangan Aktif Kuliah');
            $response->assertDontSee('Pendaftaran &amp; Syarat Yudisium', false);
        }

        $filterSarpras = $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->get(route('layanan', ['kelompok' => 'fasilitas']));

        $filterSarpras->assertOk();
        $filterSarpras->assertSee('Permohonan Peminjaman Gedung &amp; Izin Kegiatan', false);
        $filterSarpras->assertDontSee('Surat Tugas Dosen');
    }

    public function test_mahasiswa_tidak_melihat_atau_mengajukan_layanan_khusus_dosen_tetapi_bisa_peminjaman_gedung(): void
    {
        $response = $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.ajukan'));

        $response->assertOk();
        $response->assertSee('Permohonan Peminjaman Gedung &amp; Izin Kegiatan', false);
        $response->assertDontSee('Surat Tugas Dosen');
        $response->assertDontSee('Surat Pengantar Izin Penelitian Dosen');
        $response->assertDontSee('Surat Pengantar Izin Pengabdian Dosen');

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.ajukan.buat', 'surat-izin-penelitian-dosen'))
            ->assertForbidden();

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.ajukan.buat', 'surat-izin-pengabdian-dosen'))
            ->assertForbidden();

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.ajukan.buat', 'peminjaman-gedung'))
            ->assertOk();
    }

    public function test_alur_lengkap_surat_pengantar_izin_penelitian_dosen_terbit_dengan_kode_ak(): void
    {
        $layanan = Layanan::with('persyaratan')->where('slug', 'surat-izin-penelitian-dosen')->firstOrFail();
        $syaratWajib = $layanan->persyaratan->firstWhere('wajib', true);

        $dataForm = [
            'no_hp' => '081234567891',
            'jabatan_tujuan' => 'Kepala Laboratorium Material Teknik Mesin',
            'nama_instansi' => 'Fakultas Teknik Universitas Mataram',
            'alamat_instansi' => 'Jl. Majapahit No. 62, Mataram, NTB',
            'judul_penelitian' => 'Analisis Kekuatan Komposit Hijau Serat Sisal Sumbawa',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'kegiatan_penelitian' => 'Pengujian impak dan pengumpulan data karakterisasi material',
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-15',
        ];

        $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->post(route('dasbor.dosen.ajukan.draf', $layanan->slug), $dataForm)
            ->assertRedirect();

        $pengajuan = Pengajuan::where('user_id', $this->dosen->id)
            ->where('layanan_id', $layanan->id)
            ->latest()
            ->firstOrFail();

        $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->postJson(route('berkas.unggah', [$syaratWajib->id, $pengajuan->id]), [
                'berkas' => UploadedFile::fake()->create('pengantar-prodi.pdf', 120, 'application/pdf'),
            ])
            ->assertOk();

        $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->post(route('dasbor.dosen.ajukan.kirim', [$layanan->slug, $pengajuan->id]), $dataForm)
            ->assertRedirect(route('dasbor.dosen.pengajuan.show', $pengajuan->id));

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->status);

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->post(route('dasbor.admin-fakultas.antrean.nilai', [$pengajuan->id, $syaratWajib->id]), [
                'status' => StatusPersyaratan::Sesuai->value,
            ])
            ->assertRedirect();

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertRedirect();

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id))
            ->assertRedirect();

        $dokumen = Dokumen::with('berkas')->where('pengajuan_id', $pengajuan->id)->where('status', StatusDokumen::Sah->value)->firstOrFail();
        $this->assertStringContainsString('/UTS/FRS/AK/', $dokumen->nomor_surat);
        Storage::disk('local')->assertExists($dokumen->berkas->path_privat);

        $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.dokumen'))
            ->assertOk()
            ->assertSee($dokumen->nomor_surat)
            ->assertSee('Surat Pengantar Izin Penelitian Dosen');

        $unduh = $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dokumen.unduh', $dokumen->id));
        $unduh->assertOk();
        $this->assertSame('application/pdf', $unduh->headers->get('Content-Type'));
    }

    public function test_alur_lengkap_surat_pengantar_izin_pengabdian_dosen_terbit_dengan_kode_spp(): void
    {
        $layanan = Layanan::with('persyaratan')->where('slug', 'surat-izin-pengabdian-dosen')->firstOrFail();
        $syaratWajib = $layanan->persyaratan->firstWhere('wajib', true);

        $dataForm = [
            'no_hp' => '081234567891',
            'jabatan_tujuan' => 'Pimpinan Lembaga Penelitian dan Pengabdian Masyarakat',
            'nama_instansi' => 'Akademi Komunitas Olat Maras',
            'alamat_instansi' => 'Batu Alang, Kec. Moyo Hulu, Kab. Sumbawa',
            'tema_pengabdian' => 'Sosialisasi dan Kuliah Umum Energy IoT',
            'bentuk_kegiatan' => 'Pelatihan instalasi perangkat monitoring energi bagi mahasiswa dan mitra desa',
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-20',
            'sumber_dana' => 'Hibah DRTPM Kemendikbudristek Tahun 2026',
        ];

        $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->post(route('dasbor.dosen.ajukan.draf', $layanan->slug), $dataForm)
            ->assertRedirect();

        $pengajuan = Pengajuan::where('user_id', $this->dosen->id)
            ->where('layanan_id', $layanan->id)
            ->latest()
            ->firstOrFail();

        $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->postJson(route('berkas.unggah', [$syaratWajib->id, $pengajuan->id]), [
                'berkas' => UploadedFile::fake()->create('pengantar-pkm.pdf', 120, 'application/pdf'),
            ])
            ->assertOk();

        $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->post(route('dasbor.dosen.ajukan.kirim', [$layanan->slug, $pengajuan->id]), $dataForm)
            ->assertRedirect(route('dasbor.dosen.pengajuan.show', $pengajuan->id));

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->post(route('dasbor.admin-fakultas.antrean.nilai', [$pengajuan->id, $syaratWajib->id]), [
                'status' => StatusPersyaratan::Sesuai->value,
            ])
            ->assertRedirect();

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertRedirect();

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->get(route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id))
            ->assertRedirect();

        $dokumen = Dokumen::with('berkas')->where('pengajuan_id', $pengajuan->id)->where('status', StatusDokumen::Sah->value)->firstOrFail();
        $this->assertStringContainsString('/UTS/FRS/SPP/', $dokumen->nomor_surat);
        Storage::disk('local')->assertExists($dokumen->berkas->path_privat);

        $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.dokumen'))
            ->assertOk()
            ->assertSee($dokumen->nomor_surat)
            ->assertSee('Surat Pengantar Izin Pengabdian Dosen');

        $unduh = $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dokumen.unduh', $dokumen->id));
        $unduh->assertOk();
        $this->assertSame('application/pdf', $unduh->headers->get('Content-Type'));
    }

    public function test_dosen_dapat_mengajukan_peminjaman_gedung_dengan_autofill_nidn_dan_terbit_atomik_pp_pik(): void
    {
        $layananGedung = Layanan::where('slug', 'peminjaman-gedung')->firstOrFail();

        $halamanForm = $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layananGedung->slug));

        $halamanForm->assertOk();
        $halamanForm->assertSee('0811223344');

        $dataForm = [
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
            'jenis_pemohon' => 'Perorangan',
            'no_hp' => '081234567891',
            'nama_gedung' => 'Gedung Rektorat UTS',
            'ruangan_digunakan' => 'Ruang Rapat Rektorat Lantai 2',
            'agenda_kegiatan' => 'Pendampingan Penyusunan LKPS Program Studi Informatika',
            'tanggal_mulai' => '2026-12-22',
            'waktu_mulai' => '09.00',
            'tanggal_selesai' => '2026-12-22',
            'waktu_selesai' => '15.00',
            'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
        ];

        $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->post(route('dasbor.dosen.ajukan.kirim', $layananGedung->slug), $dataForm)
            ->assertRedirect();

        $pengajuan = Pengajuan::where('user_id', $this->dosen->id)
            ->where('layanan_id', $layananGedung->id)
            ->latest()
            ->firstOrFail();

        $this->assertSame('0811223344', $pengajuan->snapshot_data['data_form']['nim'] ?? null);

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertRedirect();

        $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas'])
            ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id))
            ->assertRedirect();

        $peminjamanGedung = PeminjamanGedung::where('pengajuan_id', $pengajuan->id)->firstOrFail();
        $this->assertNotNull($peminjamanGedung->dokumenPengantar);
        $this->assertNotNull($peminjamanGedung->dokumenIzin);
        $this->assertStringContainsString('/UTS/FRS/PP/', $peminjamanGedung->dokumenPengantar->nomor_surat);
        $this->assertStringContainsString('/UTS/FRS/PIK/', $peminjamanGedung->dokumenIzin->nomor_surat);

        $this->actingAs($this->dosen)
            ->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.dokumen'))
            ->assertOk()
            ->assertSee($peminjamanGedung->dokumenPengantar->nomor_surat);
    }

    public function test_pratinjau_template_pdf_untuk_izin_penelitian_dan_pengabdian_dosen_tersedia(): void
    {
        $registry = app(ContohDokumenRegistry::class);

        $petaBerkas = [
            'surat-izin-penelitian-dosen' => '05-surat-izin-penelitian-dosen.pdf',
            'surat-izin-pengabdian-dosen' => '05-surat-izin-pengabdian-dosen.pdf',
        ];

        foreach ($petaBerkas as $slug => $namaBerkas) {
            $layanan = Layanan::where('slug', $slug)->firstOrFail();
            $pathPdf = $registry->pathUntuk($layanan);

            $this->assertNotNull($pathPdf);
            $this->assertFileExists($pathPdf);
            $this->assertSame(realpath($registry->folder().DIRECTORY_SEPARATOR.$namaBerkas), realpath($pathPdf));

            $response = $this->get(route('layanan.pratinjau-template', $slug));
            $response->assertOk();
            $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
            $this->assertSame(
                file_get_contents($pathPdf),
                file_get_contents($response->baseResponse->getFile()->getPathname())
            );
        }
    }

    public function test_template_blade_surat_dosen_baru_selaras_memakai_yth_tanpa_kepada(): void
    {
        $dataUmum = [
            'nomor_surat' => '0129/UTS/FRS/AK/XII/2026',
            'tanggal_terbit' => '02 Desember 2026',
            'jabatan_tujuan' => 'Pimpinan Lembaga / Perusahaan',
            'nama_instansi' => 'PT Teknologi Sistem Indonesia',
            'alamat_instansi' => 'Mataram, NTB',
            'nama_dosen' => 'Ahmad Dahlan, S.T., M.T.',
            'nidn_dosen' => '0812345678',
            'prodi_dosen' => 'Teknik Informatika',
            'kontak_cetak' => '081234567890',
        ];

        $htmlPenelitian = view('pdf.layanan-izin-penelitian-dosen', $dataUmum + [
            'judul_penelitian' => 'Analisis Komposit Sisal',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'periode_penelitian' => '10 s.d. 15 Desember 2026',
            'kegiatan_penelitian' => 'Uji impak laboratorium',
        ])->render();

        $this->assertStringContainsString('Yth.<br>', $htmlPenelitian);
        $this->assertStringNotContainsString('Kepada Yth.', $htmlPenelitian);

        $htmlPengabdian = view('pdf.layanan-izin-pengabdian-dosen', $dataUmum + [
            'tema_pengabdian' => 'Energy IoT untuk Desa Mitra',
            'bentuk_kegiatan' => 'Pelatihan instalasi perangkat monitoring energi',
            'periode_kegiatan' => '18 s.d. 20 Desember 2026',
            'sumber_dana' => 'Hibah DRTPM 2026',
        ])->render();

        $this->assertStringContainsString('Yth.<br>', $htmlPengabdian);
        $this->assertStringNotContainsString('Kepada Yth.', $htmlPengabdian);
    }
}
