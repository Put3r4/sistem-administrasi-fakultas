<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Enums\TipeKolom;
use App\Models\Berkas;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\PengajuanService;
use App\Services\TagihanService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FormulirYudisiumRevisiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);
    }

    public function test_persyaratan_yudisium_tanpa_prefix_form_dikelompokkan_dan_turnitin_opsional(): void
    {
        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $persyaratan = PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('is_active', true)
            ->orderBy('urutan')
            ->get();

        $this->assertTrue($persyaratan->every(fn (PersyaratanLayanan $item) => ! str_starts_with($item->nama_persyaratan, 'Form ')));

        $kodeUrut = $persyaratan->pluck('kode_slot')->values()->all();
        $idxProdi = array_search('form_01_bebas_perpus_prodi', $kodeUrut, true);
        $idxUniv = array_search('bebas_perpus_universitas', $kodeUrut, true);
        $idxScanPersetujuan = array_search('surat_persetujuan_yudisium_ttd', $kodeUrut, true);

        $this->assertNotFalse($idxProdi);
        $this->assertNotFalse($idxUniv);
        $this->assertLessThan($idxUniv, $idxProdi);
        $this->assertNotFalse($idxScanPersetujuan);
        $this->assertTrue($persyaratan->firstWhere('kode_slot', 'surat_persetujuan_yudisium_ttd')?->wajib);
        $this->assertNull($persyaratan->firstWhere('kode_slot', 'bukti_turnitin'));

        $kolomWa = KolomLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('nama_kolom', 'no_hp')
            ->firstOrFail();
        $this->assertSame(TipeKolom::OtomatisDariAkun, $kolomWa->tipe_kolom);
    }

    public function test_ajukan_yudisium_sebelum_siap_mengalihkan_ke_menu_pendaftaran(): void
    {
        $mahasiswa = $this->buatMahasiswa(['no_wa' => '081355512345']);
        $dosenPa = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $halaman = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', 'yudisium'));

        $halaman->assertRedirect(route('dasbor.mahasiswa.yudisium'));
    }

    public function test_menu_pendaftaran_yudisium_menampilkan_kolom_katalog_dan_relasi_pa(): void
    {
        $mahasiswa = $this->buatMahasiswa(['no_wa' => '081355512345']);
        $dosenPa = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $halaman = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.yudisium'));

        $halaman->assertOk();
        $halaman->assertSee('Judul Skripsi (Bahasa Indonesia)');
        $halaman->assertSee('Judul Skripsi (Bahasa Inggris / US)');
        $halaman->assertSee('Nama Dosen Pembimbing Skripsi');
        $halaman->assertSee('Nama Dosen Penguji 1');
        $halaman->assertSee('Nama Dosen Penguji 2');
        $halaman->assertSee('Nilai Tugas Akhir');
        $halaman->assertSee('Ukuran Baju Toga Wisuda');
        $halaman->assertSee('Transkrip Nilai');
        $halaman->assertSee('Dosen PA aktif');
        $halaman->assertDontSee('Nomor WhatsApp Aktif Mahasiswa');
    }

    public function test_halaman_unggah_fakultas_yudisium_setelah_siap_tanpa_form_ganda(): void
    {
        $mahasiswa = $this->buatMahasiswa(['no_wa' => '081355512345']);
        $dosenPa = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $pengajuan = $this->buatPengajuanSiapFakultas($mahasiswa, $dosenPa);

        $halaman = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $pengajuan]));

        $halaman->assertOk();
        $halaman->assertSee('Bebas Perpustakaan Program Studi');
        $halaman->assertSee('Surat Persetujuan Yudisium (Persetujuan PA &amp; Kaprodi)', false);
        $halaman->assertSee('Periksa Ringkasan', false);
        $halaman->assertDontSee('berkas_bukti_upload_repositori', false);
        $halaman->assertDontSee('Bukti Unggah Mandiri Repositori Perpustakaan UTS', false);
        $halaman->assertDontSee('Uji Plagiasi Turnitin');
        $halaman->assertDontSee('Data Permohonan & Biodata Akademik');
        $halaman->assertSee('Data formulir sudah terkunci', false);
        $halaman->assertSee(route('dasbor.mahasiswa.yudisium.unduh-surat', $pengajuan), false);
    }

    public function test_pratinjau_yudisium_mengembalikan_pdf_skl_draf(): void
    {
        $mahasiswa = $this->buatMahasiswa(['no_wa' => '081355512345']);
        $dosenPa = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $response = $this->actingAs($mahasiswa)->followingRedirects()->post(
            route('dasbor.mahasiswa.ajukan.pratinjau', 'yudisium'),
            [
                'jenis_pratinjau' => 'utama',
                'dosen_pa_id' => $dosenPa->id,
                'judul_skripsi' => 'Judul Skripsi Pratinjau Yudisium',
                'judul_skripsi_en' => 'Yudisium Preview Thesis Title',
                'pembimbing_nama' => $dosenPa->id,
                'penguji_1_nama' => $dosenPa->id,
                'penguji_2_nama' => $dosenPa->id,
                'nilai_ta' => '3.50',
                'ukuran_toga' => 'L',
                'no_hp' => '081355512345',
            ]
        );

        $response->assertOk();
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertSame(0, Pengajuan::query()->count());

        $htmlPratinjau = view('pdf.layanan-skl', [
            'nomor_surat' => '[DRAF]',
            'nama_mahasiswa' => $mahasiswa->nama,
            'nim' => $mahasiswa->profilMahasiswa?->nim,
            'prodi' => $mahasiswa->profilMahasiswa?->prodi?->nama,
            'pemohon' => ['nama' => $mahasiswa->nama, 'nim' => $mahasiswa->profilMahasiswa?->nim],
            'ipk' => '-',
            'tanggal_lulus' => '-',
            'isPratinjau' => true,
        ])->render();
        $this->assertStringContainsString('Diisi Admin Fakultas', $htmlPratinjau);
    }

    public function test_halaman_unggah_fakultas_yudisium_menampilkan_pratinjau_skl_setelah_siap(): void
    {
        $mahasiswa = $this->buatMahasiswa(['no_wa' => '081355512345']);
        $dosenPa = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $pengajuan = $this->buatPengajuanSiapFakultas($mahasiswa, $dosenPa);

        $halaman = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $pengajuan]));

        $halaman->assertOk();
        $halaman->assertSee('Surat Keterangan Lulus (draf)', false);
        $halaman->assertSee('Pendaftaran Yudisium', false);
        $halaman->assertSee('Unggah Daftar Persyaratan', false);
        $halaman->assertSee('Ajukan ke Fakultas', false);
    }

    public function test_ajukan_yudisium_menolak_tanpa_relasi_dosen_pa(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $dosenPa = $this->buatDosenAktif();
        $pembimbing = $this->buatDosenAktif();
        $penguji1 = $this->buatDosenAktif();
        $penguji2 = $this->buatDosenAktif();

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);
        PendaftaranYudisium::query()->create([
            'pengajuan_id' => $pengajuan->id,
            'dosen_pa_id' => $dosenPa->id,
            'tahap' => TahapYudisium::SiapDiajukan,
            'judul_skripsi' => 'Judul Skripsi Tanpa Relasi PA',
        ]);

        try {
            app(PengajuanService::class)->ajukan($pengajuan->fresh(['yudisium', 'layanan']), [
                'dosen_pa_id' => $dosenPa->id,
                'judul_skripsi' => 'Judul Skripsi Tanpa Relasi PA',
                'judul_skripsi_en' => 'Thesis Without Academic Advisor Relation',
                'pembimbing_nama' => $pembimbing->id,
                'penguji_1_nama' => $penguji1->id,
                'penguji_2_nama' => $penguji2->id,
                'nilai_ta' => '3.50',
                'ukuran_toga' => 'L',
                'no_hp' => '081234567890',
            ]);
            $this->fail('Seharusnya ditolak karena relasi Dosen PA belum ada.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('dosen_pa_id', $e->errors());
            $this->assertStringContainsString('relasi Dosen PA', $e->errors()['dosen_pa_id'][0]);
        }
    }

    public function test_ajukan_yudisium_lolos_gerbang_tahap_saat_siap_diajukan(): void
    {
        $mahasiswa = $this->buatMahasiswa(['no_wa' => '081355512345']);
        $dosenPa = $this->buatDosenAktif();
        $pembimbing = $this->buatDosenAktif();
        $penguji1 = $this->buatDosenAktif();
        $penguji2 = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuan = Pengajuan::factory()->draf()->create([
            'layanan_id' => $layanan->id,
            'user_id' => $mahasiswa->id,
        ]);

        app(YudisiumService::class)->daftarkanYudisium($pengajuan, [
            'judul_skripsi' => 'Judul Skripsi Siap Diajukan',
        ], $mahasiswa);
        $pengajuan->fresh('yudisium')->yudisium->update([
            'tahap' => TahapYudisium::SiapDiajukan,
        ]);

        foreach ($layanan->persyaratan()->where('is_active', true)->where('wajib', true)->get() as $syarat) {
            if ($syarat->kode_slot === 'bukti_turnitin') {
                continue;
            }
            Berkas::factory()->create([
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $syarat->id,
                'aktif' => true,
                'diunggah_oleh' => $mahasiswa->id,
            ]);
        }

        try {
            app(PengajuanService::class)->ajukan($pengajuan->fresh(['yudisium', 'layanan']), [
                'dosen_pa_id' => $dosenPa->id,
                'judul_skripsi' => 'Judul Skripsi Siap Diajukan',
                'judul_skripsi_en' => 'Thesis Ready To Submit',
                'pembimbing_nama' => $pembimbing->id,
                'penguji_1_nama' => $penguji1->id,
                'penguji_2_nama' => $penguji2->id,
                'nilai_ta' => '3.50',
                'ukuran_toga' => 'L',
                'no_hp' => '081355512345',
            ]);
        } catch (ValidationException $e) {
            $this->assertArrayNotHasKey('tahap_yudisium', $e->errors());
        }
    }

    public function test_ajukan_yudisium_ditolak_saat_tahap_persiapan(): void
    {
        $mahasiswa = $this->buatMahasiswa(['no_wa' => '081355512345']);
        $dosenPa = $this->buatDosenAktif();
        $pembimbing = $this->buatDosenAktif();
        $penguji1 = $this->buatDosenAktif();
        $penguji2 = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuan = Pengajuan::factory()->draf()->create([
            'layanan_id' => $layanan->id,
            'user_id' => $mahasiswa->id,
        ]);

        app(YudisiumService::class)->daftarkanYudisium($pengajuan, [
            'judul_skripsi' => 'Judul Skripsi Masih Persiapan',
        ], $mahasiswa);

        foreach ($layanan->persyaratan()->where('is_active', true)->where('wajib', true)->get() as $syarat) {
            if ($syarat->kode_slot === 'bukti_turnitin') {
                continue;
            }
            Berkas::factory()->create([
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $syarat->id,
                'aktif' => true,
                'diunggah_oleh' => $mahasiswa->id,
            ]);
        }

        try {
            app(PengajuanService::class)->ajukan($pengajuan->fresh(['yudisium', 'layanan']), [
                'dosen_pa_id' => $dosenPa->id,
                'judul_skripsi' => 'Judul Skripsi Masih Persiapan',
                'judul_skripsi_en' => 'Thesis Still In Preparation',
                'pembimbing_nama' => $pembimbing->id,
                'penguji_1_nama' => $penguji1->id,
                'penguji_2_nama' => $penguji2->id,
                'nilai_ta' => '3.50',
                'ukuran_toga' => 'L',
                'no_hp' => '081355512345',
            ]);
            $this->fail('Seharusnya ditolak karena tahap masih Persiapan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tahap_yudisium', $e->errors());
            $this->assertStringContainsString('Dosen PA', $e->errors()['tahap_yudisium'][0]);
        }
    }

    public function test_kirim_ke_pa_wajib_transkrip_tapi_tanpa_unggah_berkas_fakultas(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $dosenPa = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuan = Pengajuan::factory()->draf()->create([
            'layanan_id' => $layanan->id,
            'user_id' => $mahasiswa->id,
        ]);

        app(YudisiumService::class)->daftarkanYudisium($pengajuan, [
            'judul_skripsi' => 'Judul Skripsi Tanpa Berkas Fakultas',
        ], $mahasiswa);

        try {
            app(YudisiumService::class)->kirimKePa($pengajuan->fresh(['yudisium', 'layanan.persyaratan', 'berkas']), $mahasiswa);
            $this->fail('Seharusnya ditolak karena Transkrip Nilai belum diunggah.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('berkas_'.YudisiumService::KODE_SLOT_TRANSKRIP_PA, $e->errors());
        }

        $syaratTranskrip = $layanan->persyaratan()
            ->where('kode_slot', YudisiumService::KODE_SLOT_TRANSKRIP_PA)
            ->firstOrFail();
        Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratTranskrip->id,
            'diunggah_oleh' => $mahasiswa->id,
            'aktif' => true,
            'nama_asli' => 'Transkrip_Nilai.pdf',
        ]);

        $pendaftaran = app(YudisiumService::class)->kirimKePa($pengajuan->fresh(['yudisium', 'layanan', 'berkas']), $mahasiswa);

        $this->assertSame(TahapYudisium::VerifikasiPa, $pendaftaran->tahap);
        $this->assertSame(1, $pengajuan->berkasAktif()->count());
        $this->assertTrue(
            $pengajuan->berkasAktif()->where('persyaratan_id', $syaratTranskrip->id)->exists()
        );
    }

    public function test_halaman_buat_tagihan_memakai_dropdown_tahun_angkatan_dari_data_aktif(): void
    {
        $admin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);

        $prodi = Prodi::factory()->create();
        $mhsAktif = $this->buatMahasiswa([
            'prodi_id' => $prodi->id,
            'angkatan' => '2023',
        ]);
        $mhsAktif->update(['status_akun' => StatusAkun::Aktif]);

        $mhsNonaktif = $this->buatMahasiswa([
            'prodi_id' => $prodi->id,
            'angkatan' => '2018',
        ]);
        $mhsNonaktif->update(['status_akun' => StatusAkun::Nonaktif]);

        $angkatanPerProdi = app(TagihanService::class)
            ->daftarAngkatanAktifPerProdi([$prodi->id]);

        $this->assertSame(['2023'], $angkatanPerProdi[(string) $prodi->id] ?? null);

        $halaman = $this->actingAs($admin)->get(route('dasbor.tagihan.create'));
        $halaman->assertOk();
        $halaman->assertSee('— Pilih tahun angkatan —', false);
        $halaman->assertSee('Tambahkan Tahun');
        $halaman->assertSee('daftarAngkatanTersedia', false);
        $halaman->assertSee('angkatanPerProdi', false);
        $halaman->assertSee('mengikuti mahasiswa aktif pada program studi', false);
    }

    public function test_menu_pembayaran_menampilkan_tab_praktikum_skripsi(): void
    {
        $admin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);

        $halaman = $this->actingAs($admin)->get(route('dasbor.admin-fakultas.pembayaran'));
        $halaman->assertOk();
        $halaman->assertSee('Pencatatan & Verifikasi Pembayaran Layanan');
        $halaman->assertSee('Praktikum &amp; Skripsi', false);
        $halaman->assertSee('Remedial &amp; Yudisium', false);
    }

    /**
     * @param  array<string, mixed>  $profil
     */
    private function buatMahasiswa(array $profil = []): User
    {
        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create(array_merge([
            'user_id' => $mahasiswa->id,
        ], $profil));

        return $mahasiswa;
    }

    private function buatDosenAktif(): User
    {
        $dosen = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create(['user_id' => $dosen->id]);

        return $dosen;
    }

    private function buatPengajuanSiapFakultas(User $mahasiswa, User $dosenPa): Pengajuan
    {
        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuan = Pengajuan::factory()->draf()->create([
            'layanan_id' => $layanan->id,
            'user_id' => $mahasiswa->id,
            'snapshot_data' => [
                'data_form' => [
                    'judul_skripsi' => 'Judul Skripsi Siap Fakultas',
                    'judul_skripsi_en' => 'Faculty Ready Thesis Title',
                    'nilai_ta' => '3.50',
                    'ukuran_toga' => 'L',
                    'pembimbing_nama' => $dosenPa->id,
                    'penguji_1_nama' => $dosenPa->id,
                    'penguji_2_nama' => $this->buatDosenAktif()->id,
                ],
            ],
        ]);

        app(YudisiumService::class)->daftarkanYudisium($pengajuan, [
            'judul_skripsi' => 'Judul Skripsi Siap Fakultas',
            'judul_skripsi_en' => 'Faculty Ready Thesis Title',
            'nilai_ta' => '3.50',
            'ukuran_toga' => 'L',
            'pembimbing_nama' => $dosenPa->id,
            'penguji_1_nama' => $dosenPa->id,
            'penguji_2_nama' => $this->buatDosenAktif()->id,
        ], $mahasiswa);

        $pengajuan->fresh('yudisium')->yudisium->update([
            'tahap' => TahapYudisium::SiapDiajukan,
        ]);

        return $pengajuan->fresh(['yudisium', 'layanan.persyaratan', 'berkasAktif']);
    }
}
