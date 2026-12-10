<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\ModePenandatanganan;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\NormalisasiService;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\TemplatePersyaratanService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM77KonsultasiPaYudisiumTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    private User $pa;

    private User $kaprodi;

    private Layanan $layananYudisium;

    private Pengajuan $pengajuan;

    private Pengajuan $pengajuanTurnitin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->layananYudisium = Layanan::where('kode', '15_16')->firstOrFail();

        $this->mahasiswa = User::factory()->mahasiswa()->create();
        $this->pa = User::factory()->dosen()->create();
        $this->kaprodi = User::factory()->dosen()->create();

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->pa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $this->mahasiswa->id,
        ]);

        $this->pengajuan = Pengajuan::factory()
            ->draf()
            ->create(['layanan_id' => $this->layananYudisium->id, 'user_id' => $this->mahasiswa->id]);

        $layananTurnitin = Layanan::where('kode', '13')->firstOrFail();
        $this->pengajuanTurnitin = Pengajuan::factory()
            ->create(['layanan_id' => $layananTurnitin->id, 'user_id' => $this->mahasiswa->id, 'status' => StatusPengajuan::Diterbitkan,
                'snapshot_data' => [
                    'data_form' => ['judul_dokumen' => 'Judul Skripsi Yudisium'],
                    'hasil_turnitin' => ['status_kelolosan' => 'LOLOS'],
                ],
            ]);

        app(YudisiumService::class)->daftarkanYudisium($this->pengajuan, [
            'dosen_pa_id' => $this->pa->id,
            'judul_skripsi' => 'Judul Skripsi Yudisium',
        ], $this->mahasiswa);
    }

    private function aktifkanSemuaBerkas(): void
    {
        foreach ($this->layananYudisium->persyaratan()->where('is_active', true)->get() as $syarat) {
            if ($syarat->kode_slot === 'bukti_turnitin') {
                continue;
            }
            Berkas::factory()->create(['pengajuan_id' => $this->pengajuan->id, 'persyaratan_id' => $syarat->id, 'aktif' => true, 'diunggah_oleh' => $this->mahasiswa->id]);
        }
    }

    private function checklistLengkap(): array
    {
        return [
            'syarat_sks_lengkap' => true,
            'syarat_bebas_tunggakan' => true,
            'syarat_nilai_lengkap' => true,
            'syarat_naskah_skripsi' => true,
            'syarat_rekomendasi_kelulusan' => true,
            'syarat_tidak_ada_de' => true,
            'syarat_keuangan_lunas' => true,
            'kurikulum_universitas' => true,
            'kurikulum_fakultas' => true,
            'kurikulum_prodi' => true,
            'kurikulum_peminatan' => true,
            'kurikulum_pilihan' => true,
            'kurikulum_pkl_ppl_magang' => true,
            'ipk_riil' => 3.80,
            'sks_riil' => 150,
        ];
    }

    public function test_template_per_slot_varian_prodi_otomatis_dan_404(): void
    {
        $service = app(TemplatePersyaratanService::class);
        $syarat = PersyaratanLayanan::where('kode_slot', 'form_01_bebas_perpus_prodi')->firstOrFail();

        $this->assertNotNull($service->pathUntuk($syarat, $this->mahasiswa));

        $tanpaTemplate = PersyaratanLayanan::where('kode_slot', 'ijazah_terakhir_legalisir')->firstOrFail();
        $this->assertNull($service->pathUntuk($tanpaTemplate, $this->mahasiswa));

        $this->actingAs($this->mahasiswa)
            ->get(route('layanan.template-unduh', $syarat))
            ->assertOk();
        $this->actingAs($this->mahasiswa)
            ->get(route('layanan.template-unduh', $tanpaTemplate))
            ->assertNotFound();
    }

    public function test_pratinjau_pdf_template_per_slot_sesuai_prodi_dan_keamanan_akses(): void
    {
        $prodiTe = Prodi::factory()->create(['kode' => 'TE', 'nama' => 'Teknik Elektro']);
        $mahasiswaTe = User::factory()->mahasiswa()->create();
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswaTe->id,
            'prodi_id' => $prodiTe->id,
        ]);

        $service = app(TemplatePersyaratanService::class);

        $slotUji = [
            'form_01_bebas_perpus_prodi' => DIRECTORY_SEPARATOR.'te.pdf',
            'form_02_tanda_terima_buku_prodi' => DIRECTORY_SEPARATOR.'te.pdf',
            'cuti_formulir_ttd' => 'formulir-cuti-akademik.pdf',
            'turnitin_persetujuan' => 'surat-persetujuan-pembimbing-ta.pdf',
            'remedial_formulir' => 'form-pendaftaran-remedial.pdf',
        ];

        foreach ($slotUji as $kodeSlot => $akhiranPath) {
            $syarat = PersyaratanLayanan::where('kode_slot', $kodeSlot)->firstOrFail();

            $pathPratinjau = $service->pathPratinjauUntuk($syarat, $mahasiswaTe);
            $this->assertNotNull($pathPratinjau, "Path pratinjau untuk {$kodeSlot} tidak boleh null.");
            $this->assertStringEndsWith($akhiranPath, $pathPratinjau);

            $response = $this->actingAs($mahasiswaTe)
                ->get(route('layanan.template-lihat', $syarat));

            $response->assertOk();
            $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
            $this->assertStringStartsWith('inline;', (string) $response->headers->get('Content-Disposition'));
        }

        $tanpaTemplate = PersyaratanLayanan::where('kode_slot', 'ijazah_terakhir_legalisir')->firstOrFail();
        $this->assertNull($service->pathPratinjauUntuk($tanpaTemplate, $mahasiswaTe));
        $this->actingAs($mahasiswaTe)
            ->get(route('layanan.template-lihat', $tanpaTemplate))
            ->assertNotFound();

        Auth::logout();

        $syaratPerpus = PersyaratanLayanan::where('kode_slot', 'form_01_bebas_perpus_prodi')->firstOrFail();
        $this->get(route('layanan.template-lihat', $syaratPerpus))
            ->assertRedirect(route('login'));
    }

    public function test_halaman_menu_pendaftaran_yudisium_menampilkan_konten_bukan_halaman_kosong(): void
    {
        $responsDenganPengajuan = $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.yudisium'));

        $responsDenganPengajuan->assertOk();
        $responsDenganPengajuan->assertSee('Pendaftaran Yudisium');
        $responsDenganPengajuan->assertSee('Tahap saat ini');
        $responsDenganPengajuan->assertSee('Bukti Turnitin');
        $responsDenganPengajuan->assertDontSee('Belum ada pengajuan yudisium');

        $mahasiswaBaru = User::factory()->mahasiswa()->create();
        $responsKosong = $this->actingAs($mahasiswaBaru)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.yudisium'));

        $responsKosong->assertOk();
        $responsKosong->assertSee('Belum ada pengajuan yudisium');
        $responsKosong->assertSee('Buat Pengajuan Yudisium');
        $responsKosong->assertSee(route('dasbor.mahasiswa.ajukan.buat', 'yudisium'), false);
    }

    public function test_halaman_formulir_yudisium_dan_layanan_sejenis_menampilkan_tombol_lihat_dan_unduh(): void
    {
        $syaratYudisium = PersyaratanLayanan::where('kode_slot', 'form_02_tanda_terima_buku_prodi')->firstOrFail();
        $syaratCuti = PersyaratanLayanan::where('kode_slot', 'cuti_formulir_ttd')->firstOrFail();

        $responsYudisium = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', 'yudisium'));

        $responsYudisium->assertOk();
        $responsYudisium->assertSee(route('layanan.template-lihat', $syaratYudisium), false);
        $responsYudisium->assertSee(route('layanan.template-unduh', $syaratYudisium), false);
        $responsYudisium->assertSee('<span>Lihat</span>', false);
        $responsYudisium->assertSee('<span>Unduh</span>', false);
        $responsYudisium->assertDontSee('Unduh Template');

        $responsCuti = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', 'cuti-akademik'));

        $responsCuti->assertOk();
        $responsCuti->assertSee(route('layanan.template-lihat', $syaratCuti), false);
        $responsCuti->assertSee(route('layanan.template-unduh', $syaratCuti), false);
        $responsCuti->assertSee('<span>Lihat</span>', false);
        $responsCuti->assertSee('<span>Unduh</span>', false);
        $responsCuti->assertDontSee('Unduh Template');
    }

    public function test_alur_kirim_pa_revisi_dan_setujui_auto_sesuai(): void
    {
        $service = app(YudisiumService::class);
        $this->aktifkanSemuaBerkas();

        $pengajuan = $this->pengajuan->fresh(['yudisium', 'layanan.persyaratan']);
        $service->pilihTurnitin($pengajuan, $this->mahasiswa, (string) $this->pengajuanTurnitin->id);
        $pengajuan = $pengajuan->fresh(['yudisium']);

        $service->kirimKePa($pengajuan, $this->mahasiswa);
        $this->assertSame(TahapYudisium::VerifikasiPa, $pengajuan->fresh('yudisium')->yudisium->tahap);

        $syarat = PersyaratanLayanan::where('kode_slot', 'ijazah_terakhir_legalisir')->firstOrFail();

        // Sesuai per butir ditolak
        try {
            $service->nilaiBerkasPa($pengajuan, $syarat->id, 'Sesuai', $this->pa);
            $this->fail('Sesuai per berkas harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        // Revisi Berkas + kembalikan tanpa tanda → gagal
        try {
            $service->putusPa($pengajuan, $this->pa, $this->checklistLengkap(), false, 'Perbaiki berkas');
            $this->fail('Kembalikan tanpa Revisi Berkas harus gagal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('penilaian', $e->errors());
        }

        $service->nilaiBerkasPa($pengajuan, $syarat->id, 'Ditolak', $this->pa, 'Scan ijazah buram');
        $this->assertDatabaseHas('penilaian_persyaratan_pa', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => 'Ditolak',
        ]);

        // Batalkan tanda lalu Setujui tanpa penilaian manual → auto-Sesuai
        $service->nilaiBerkasPa($pengajuan, $syarat->id, 'Menunggu', $this->pa);
        $service->putusPa($pengajuan, $this->pa, $this->checklistLengkap(), true);
        $this->assertSame(TahapYudisium::MenungguKaprodi, $pengajuan->fresh('yudisium')->yudisium->tahap);
        $this->assertDatabaseHas('penilaian_persyaratan_pa', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => 'Sesuai',
        ]);

        // Kaprodi: kunci kaprodi_id dulu
        $pengajuan->fresh(['yudisium'])->yudisium->update(['kaprodi_id' => $this->kaprodi->id]);
        $pengajuan->yudisium->refresh();
        $service->putusKaprodi($pengajuan, $this->kaprodi, true, null, mock(PenerbitanService::class, function ($m) {
            $m->shouldReceive('terbitkanSuratPersetujuanYudisium')->once()->andReturn(app(Dokumen::class)->make(['id' => 999, 'uuid' => (string) Str::uuid()]));
        }));
        $this->assertSame(TahapYudisium::SiapDiajukan, $pengajuan->fresh('yudisium')->yudisium->tahap);
    }

    public function test_ajukan_terkunci_sampai_siap_diajukan_dan_picker_turnitin_validasi(): void
    {
        $service = app(YudisiumService::class);
        $pengajuan = $this->pengajuan->fresh(['yudisium']);

        $daftar = $service->daftarTurnitinPilihan($this->mahasiswa, 'Judul Skripsi Yudisium');
        $this->assertArrayHasKey(0, $daftar);
        $this->assertArrayHasKey('layak', $daftar[0]);
        $this->assertTrue($daftar[0]['layak']);

        $this->assertThrows(fn () => app(PengajuanService::class)->ajukan($pengajuan), ValidationException::class);
    }

    public function test_label_dekan_dan_timestamp_wita(): void
    {
        $this->assertSame('Atas Nama Dekan oleh Admin / Penandatangan Fakultas', ModePenandatanganan::AtasNama->label());
        $this->assertStringContainsString('WITA', app(NormalisasiService::class)->formatTanggalWaktu('2026-12-04 07:45'));
    }
}
