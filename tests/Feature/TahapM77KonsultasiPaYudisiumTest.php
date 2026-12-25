<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\ModePenandatanganan;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\NormalisasiService;
use App\Services\PengajuanService;
use App\Services\TemplatePersyaratanService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM77KonsultasiPaYudisiumTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    private User $pa;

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

    private function unggahTranskripUntuk(Pengajuan $pengajuan, User $mahasiswa): void
    {
        $syarat = PersyaratanLayanan::query()
            ->where('layanan_id', $this->layananYudisium->id)
            ->where('kode_slot', YudisiumService::KODE_SLOT_TRANSKRIP_PA)
            ->firstOrFail();

        Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'diunggah_oleh' => $mahasiswa->id,
            'aktif' => true,
            'nama_asli' => 'Transkrip_Nilai.pdf',
        ]);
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
            'cuti_ket_fakultas' => 'surat-keterangan-belum-pernah-cuti.pdf',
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
        $responsDenganPengajuan->assertSee('Keputusan PA');
        $responsDenganPengajuan->assertSee('Kirim ke Dosen PA');
        $responsDenganPengajuan->assertSee('Isian formulir');
        $responsDenganPengajuan->assertSee('Judul Skripsi (Bahasa Indonesia)');
        $responsDenganPengajuan->assertSee('Nama Dosen Pembimbing Skripsi');
        $responsDenganPengajuan->assertSee('Transkrip Nilai');
        $responsDenganPengajuan->assertDontSee('Simpan Isian');
        $responsDenganPengajuan->assertDontSee('Buat Pengajuan Yudisium');
        $responsDenganPengajuan->assertSee(route('dasbor.mahasiswa.yudisium.kirim'), false);

        $mahasiswaBaru = User::factory()->mahasiswa()->create();
        $responsKosong = $this->actingAs($mahasiswaBaru)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.yudisium'));

        $responsKosong->assertOk();
        $responsKosong->assertSee('Isian formulir');
        $responsKosong->assertSee('Kirim ke Dosen PA');
        $responsKosong->assertSee('Transkrip Nilai');
        $responsKosong->assertDontSee('Simpan Isian');
        $responsKosong->assertSee(route('dasbor.mahasiswa.yudisium.kirim'), false);
        $responsKosong->assertSee('Relasi Dosen PA belum dikonfirmasi');
        $responsKosong->assertSee(route('dasbor.mahasiswa.ajukan-relasi'), false);
    }

    public function test_kirim_ke_dosen_pa_ditolak_tanpa_relasi_terkonfirmasi(): void
    {
        $mahasiswaBaru = User::factory()->mahasiswa()->create();

        $pembimbing = User::factory()->dosen()->create();
        $penguji1 = User::factory()->dosen()->create();
        $penguji2 = User::factory()->dosen()->create();

        $respons = $this->actingAs($mahasiswaBaru)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->from(route('dasbor.mahasiswa.yudisium'))
            ->post(route('dasbor.mahasiswa.yudisium.kirim'), [
                'judul_skripsi' => 'Judul Skripsi Tanpa Relasi Dosen PA',
                'judul_skripsi_en' => 'Thesis Without Advisor Relation',
                'nilai_ta' => 'B+',
                'ukuran_toga' => 'L',
                'pembimbing_nama' => $pembimbing->id,
                'penguji_1_nama' => $penguji1->id,
                'penguji_2_nama' => $penguji2->id,
            ]);

        $respons->assertRedirect(route('dasbor.mahasiswa.yudisium'));
        $respons->assertSessionHasErrors(['dosen_pa_id']);
        $this->assertStringContainsString(
            'Ajukan relasi ke dosen yang dituju',
            session('errors')->first('dosen_pa_id')
        );
        $this->assertDatabaseMissing('pengajuan', [
            'user_id' => $mahasiswaBaru->id,
            'layanan_id' => $this->layananYudisium->id,
        ]);
    }

    public function test_kirim_ke_dosen_pa_langsung_memvalidasi_dan_mengirim_isian(): void
    {
        $mahasiswaBaru = User::factory()->mahasiswa()->create();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswaBaru->id,
            'dosen_id' => $this->pa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswaBaru->id,
        ]);
        $pembimbing = User::factory()->dosen()->create();
        $penguji1 = User::factory()->dosen()->create();
        $penguji2 = User::factory()->dosen()->create();

        $responsGagal = $this->actingAs($mahasiswaBaru)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->followingRedirects()
            ->from(route('dasbor.mahasiswa.yudisium'))
            ->post(route('dasbor.mahasiswa.yudisium.kirim'), [
                'judul_skripsi' => 'abc',
                'judul_skripsi_en' => 'Hello',
                'nilai_ta' => '1.5',
                'ukuran_toga' => 'M',
                'pembimbing_nama' => $pembimbing->id,
                'penguji_1_nama' => $penguji1->id,
                'penguji_2_nama' => $penguji2->id,
            ]);

        $responsGagal->assertOk();
        $responsGagal->assertSee('id="galat-judul_skripsi"', false);
        $responsGagal->assertSee('Judul skripsi minimal 10 karakter.');
        $responsGagal->assertSee('id="galat-judul_skripsi_en"', false);
        $responsGagal->assertSee('Judul skripsi (EN) minimal 10 karakter.');
        $responsGagal->assertSee('id="galat-nilai_ta"', false);
        $responsGagal->assertSee('Nilai Tugas Akhir minimal B (pilih A, A-, B+, atau B).');
        $this->assertDatabaseMissing('pengajuan', [
            'user_id' => $mahasiswaBaru->id,
            'layanan_id' => $this->layananYudisium->id,
        ]);

        $responsTanpaDosen = $this->actingAs($mahasiswaBaru)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->from(route('dasbor.mahasiswa.yudisium'))
            ->post(route('dasbor.mahasiswa.yudisium.kirim'), [
                'judul_skripsi' => 'Judul Skripsi Siap Yudisium',
                'judul_skripsi_en' => 'Ready Thesis Title',
                'nilai_ta' => 'A-',
                'ukuran_toga' => 'L',
            ]);

        $responsTanpaDosen->assertRedirect(route('dasbor.mahasiswa.yudisium'));
        $responsTanpaDosen->assertSessionHasErrors(['pembimbing_nama', 'penguji_1_nama', 'penguji_2_nama']);

        $responsTanpaBerkas = $this->actingAs($mahasiswaBaru)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->from(route('dasbor.mahasiswa.yudisium'))
            ->post(route('dasbor.mahasiswa.yudisium.kirim'), [
                'judul_skripsi' => 'Judul Skripsi Siap Yudisium',
                'judul_skripsi_en' => 'Ready Thesis Title',
                'nilai_ta' => 'A-',
                'ukuran_toga' => 'L',
                'pembimbing_nama' => $pembimbing->id,
                'penguji_1_nama' => $penguji1->id,
                'penguji_2_nama' => $penguji2->id,
            ]);

        $responsTanpaBerkas->assertRedirect(route('dasbor.mahasiswa.yudisium'));
        $responsTanpaBerkas->assertSessionHasErrors(['berkas_'.YudisiumService::KODE_SLOT_TRANSKRIP_PA]);

        $pengajuanDraf = Pengajuan::factory()->draf()->create([
            'layanan_id' => $this->layananYudisium->id,
            'user_id' => $mahasiswaBaru->id,
        ]);
        $this->unggahTranskripUntuk($pengajuanDraf, $mahasiswaBaru);

        $responsSukses = $this->actingAs($mahasiswaBaru)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->from(route('dasbor.mahasiswa.yudisium'))
            ->post(route('dasbor.mahasiswa.yudisium.kirim'), [
                'judul_skripsi' => 'Judul Skripsi Siap Yudisium',
                'judul_skripsi_en' => 'Ready Thesis Title',
                'nilai_ta' => 'A-',
                'ukuran_toga' => 'L',
                'pembimbing_nama' => $pembimbing->id,
                'penguji_1_nama' => $penguji1->id,
                'penguji_2_nama' => $penguji2->id,
            ]);

        $responsSukses->assertRedirect(route('dasbor.mahasiswa.yudisium'));
        $responsSukses->assertSessionHas('status');
        $responsSukses->assertSessionDoesntHaveErrors();

        $pengajuan = Pengajuan::query()
            ->where('user_id', $mahasiswaBaru->id)
            ->where('layanan_id', $this->layananYudisium->id)
            ->first();

        $this->assertNotNull($pengajuan);
        $this->assertSame(TahapYudisium::VerifikasiPa, $pengajuan->fresh('yudisium')->yudisium->tahap);
        $this->assertSame('Judul Skripsi Siap Yudisium', $pengajuan->yudisium->judul_skripsi_id);
        $this->assertNotEmpty($pengajuan->yudisium->pembimbing_nama);
        $this->assertNotEmpty($pengajuan->yudisium->penguji_1_nama);
    }

    public function test_halaman_formulir_yudisium_dan_layanan_sejenis_menampilkan_tombol_lihat_dan_unduh(): void
    {
        $syaratYudisium = PersyaratanLayanan::where('kode_slot', 'form_02_tanda_terima_buku_prodi')->firstOrFail();
        $syaratCuti = PersyaratanLayanan::where('kode_slot', 'cuti_formulir_ttd')->firstOrFail();

        $this->pengajuan->fresh('yudisium')->yudisium->update([
            'tahap' => TahapYudisium::SiapDiajukan,
        ]);

        $responsYudisium = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $this->pengajuan]));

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

    public function test_alur_kirim_pa_tanpa_berkas_lalu_setujui_langsung_siap_diajukan(): void
    {
        $service = app(YudisiumService::class);
        $prodiId = $this->mahasiswa->profilMahasiswa?->prodi_id ?? Prodi::factory()->create()->id;
        if (! $this->mahasiswa->profilMahasiswa) {
            ProfilMahasiswa::factory()->create(['user_id' => $this->mahasiswa->id, 'prodi_id' => $prodiId]);
        }
        $kaprodi = User::factory()->dosen()->create();
        JabatanDosen::create([
            'dosen_id' => $kaprodi->id,
            'prodi_id' => $prodiId,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        $pengajuan = $this->pengajuan->fresh(['yudisium', 'layanan.persyaratan', 'berkas']);
        $this->unggahTranskripUntuk($pengajuan, $this->mahasiswa);

        $service->kirimKePa($pengajuan->fresh(['yudisium', 'layanan', 'berkas']), $this->mahasiswa);
        $pengajuan = $pengajuan->fresh(['yudisium', 'layanan', 'berkas']);
        $this->assertSame(TahapYudisium::VerifikasiPa, $pengajuan->yudisium->tahap);

        try {
            $service->putusPa($pengajuan, $this->pa, $this->checklistLengkap(), false, null);
            $this->fail('Kembalikan tanpa catatan harus gagal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('catatan', $e->errors());
        }

        $service->putusPa($pengajuan, $this->pa, $this->checklistLengkap(), false, 'Lengkapi judul dan data akademik.');
        $pengajuan = $pengajuan->fresh(['yudisium', 'layanan', 'berkas']);
        $this->assertSame(TahapYudisium::RevisiMahasiswa, $pengajuan->yudisium->tahap);

        $service->kirimKePa($pengajuan, $this->mahasiswa);
        $pengajuan = $pengajuan->fresh(['yudisium']);
        $service->putusPa($pengajuan, $this->pa, $this->checklistLengkap(), true);

        $pendaftaranMenunggu = $pengajuan->fresh('yudisium')->yudisium;
        $this->assertSame(TahapYudisium::MenungguKaprodi, $pendaftaranMenunggu->tahap);
        $this->assertNull($pendaftaranMenunggu->dokumen_persetujuan_id);

        $service->putusKaprodi($pengajuan->fresh(['yudisium', 'user.profilMahasiswa', 'layanan.persyaratan']), $kaprodi, true, 'Transkrip nilai dan syarat yudisium sesuai.');

        $pendaftaran = $pengajuan->fresh('yudisium')->yudisium;
        $this->assertSame(TahapYudisium::SiapDiajukan, $pendaftaran->tahap);
        $this->assertNotNull($pendaftaran->dokumen_persetujuan_id);
        $this->assertTrue(
            Route::has('dasbor.dosen.tugas.yudisium.putus-kaprodi'),
            'Rute pengesahan digital Kaprodi harus tersedia.'
        );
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
