<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\JenisPrestasi;
use App\Enums\JenisRelasi;
use App\Enums\KategoriTagihan;
use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusPrestasi;
use App\Enums\StatusTagihanMahasiswa;
use App\Enums\TingkatPrestasi;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\Ruangan;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Services\BerkasService;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use App\Services\PenerbitanService;
use App\Services\TagihanService;
use App\Services\TransisiStatusService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BatasDuaVersiBerkasRevisiTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodi;

    protected User $adminFakultas;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodi = Prodi::factory()->create();

        $this->adminFakultas = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->superAdmin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);
    }

    public function test_unggah_ganda_di_draf_sebelum_diajukan_hanya_menyimpan_satu_berkas_versi_satu(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        [$layanan, $syarat] = $this->ambilLayananDanSlotPertama();

        $draf = Pengajuan::factory()->draf()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
        ]);

        $berkasService = app(BerkasService::class);
        $berkasDraf1 = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('draf-pertama.pdf', 120, 'application/pdf'),
            $syarat,
            $draf,
            $mahasiswa
        );
        $berkasDraf2 = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('draf-final.pdf', 140, 'application/pdf'),
            $syarat,
            $draf,
            $mahasiswa
        );

        $this->assertDatabaseMissing('berkas', ['id' => $berkasDraf1->id]);
        Storage::disk('local')->assertMissing($berkasDraf1->path_privat);

        $this->assertSame(1, (int) $berkasDraf2->versi);
        $this->assertTrue($berkasDraf2->aktif);
        $this->assertSame(
            1,
            Berkas::query()->where('pengajuan_id', $draf->id)->where('persyaratan_id', $syarat->id)->count()
        );
    }

    public function test_unggah_berkali_kali_saat_perlu_revisi_sebelum_kirim_ulang_tetap_menyisakan_tepat_dua_berkas(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        [$layanan, $syarat] = $this->ambilLayananDanSlotPertama();
        $berkasService = app(BerkasService::class);
        $transisiService = app(TransisiStatusService::class);

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
        ]);

        // Putaran 1: berkas awal diajukan lalu dikembalikan admin
        $berkasV1 = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('izin-prodi-awal.pdf', 120, 'application/pdf'),
            $syarat,
            $pengajuan,
            $mahasiswa
        );
        $berkasService->tandaiBerkasPengajuanDiajukan($pengajuan);

        $transisiService->nilaiPersyaratan($pengajuan, $syarat, StatusPersyaratan::Ditolak, 'Tanda tangan belum lengkap.', $this->adminFakultas);
        $transisiService->mintaRevisi($pengajuan, 'Perbaiki surat izin prodi.', $this->adminFakultas);

        // Pemohon mengunggah dua kali berturut-turut saat masih Perlu Revisi sebelum klik Kirim Ulang
        $berkasSalah = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('izin-prodi-salah-pilih.pdf', 130, 'application/pdf'),
            $syarat,
            $pengajuan->fresh(),
            $mahasiswa
        );
        $berkasFinalRevisi1 = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('izin-prodi-revisi-1.pdf', 150, 'application/pdf'),
            $syarat,
            $pengajuan->fresh(),
            $mahasiswa
        );

        $transisiService->unggahRevisi($pengajuan->fresh(), $mahasiswa);

        // Berkas salah pilih harus terhapus; tersisa tepat 2: berkas V1 (dikembalikan) dan revisi 1 (terbaru)
        $this->assertDatabaseMissing('berkas', ['id' => $berkasSalah->id]);
        Storage::disk('local')->assertMissing($berkasSalah->path_privat);

        $slotBerkas = Berkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $syarat->id)
            ->orderBy('versi')
            ->get();

        $this->assertCount(2, $slotBerkas);
        $this->assertSame([$berkasV1->id, $berkasFinalRevisi1->id], $slotBerkas->pluck('id')->all());
        $this->assertFalse($slotBerkas[0]->aktif);
        $this->assertTrue($slotBerkas[1]->aktif);
        $this->assertSame(1, (int) $slotBerkas[0]->versi);
        $this->assertSame(2, (int) $slotBerkas[1]->versi);

        // Cek halaman verifikasi admin: tepat 2 berkas unik, tidak ganda, berkas salah tidak muncul
        $this->actingAs($this->adminFakultas);
        session(['peran_aktif' => PeranKode::AdminFakultas->value]);
        $res1 = $this->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $res1->assertOk();
        $res1->assertSee('izin-prodi-awal.pdf', false);
        $res1->assertSee('izin-prodi-revisi-1.pdf', false);
        $res1->assertDontSee('izin-prodi-salah-pilih.pdf', false);
        $this->assertSame(1, substr_count($res1->getContent(), route('berkas.lihat', $berkasV1->id)));
        $this->assertSame(1, substr_count($res1->getContent(), route('berkas.lihat', $berkasFinalRevisi1->id)));

        // Putaran 2: admin kembalikan lagi -> pemohon unggah revisi 2 -> V1 dihapus, tersisa V2 + V3
        $transisiService->nilaiPersyaratan($pengajuan->fresh(), $syarat, StatusPersyaratan::Ditolak, 'Stempel masih kurang jelas.', $this->adminFakultas);
        $transisiService->mintaRevisi($pengajuan->fresh(), 'Unggah ulang dengan stempel jelas.', $this->adminFakultas);

        $berkasRevisi2 = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('izin-prodi-revisi-2.pdf', 160, 'application/pdf'),
            $syarat,
            $pengajuan->fresh(),
            $mahasiswa
        );
        $transisiService->unggahRevisi($pengajuan->fresh(), $mahasiswa);

        $this->assertDatabaseMissing('berkas', ['id' => $berkasV1->id]);
        Storage::disk('local')->assertMissing($berkasV1->path_privat);

        $slotPutaran2 = Berkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $syarat->id)
            ->orderBy('versi')
            ->get();

        $this->assertCount(2, $slotPutaran2);
        $this->assertSame([$berkasFinalRevisi1->id, $berkasRevisi2->id], $slotPutaran2->pluck('id')->all());
        $this->assertSame(2, (int) $slotPutaran2[0]->versi);
        $this->assertSame(3, (int) $slotPutaran2[1]->versi);
        $this->assertFalse($slotPutaran2[0]->aktif);
        $this->assertTrue($slotPutaran2[1]->aktif);

        $res2 = $this->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $res2->assertOk();
        $res2->assertDontSee('izin-prodi-awal.pdf', false);
        $res2->assertSee('izin-prodi-revisi-1.pdf', false);
        $res2->assertSee('izin-prodi-revisi-2.pdf', false);
    }

    public function test_data_lama_tiga_versi_di_database_tetap_ditampilkan_maksimal_dua_berkas_unik(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        [$layanan, $syarat] = $this->ambilLayananDanSlotPertama();

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::DalamVerifikasi,
        ]);

        $v1 = Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'versi' => 1,
            'aktif' => false,
            'nama_asli' => 'legacy-v1.pdf',
            'diunggah_oleh' => $mahasiswa->id,
        ]);
        $v2 = Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'versi' => 2,
            'aktif' => false,
            'nama_asli' => 'legacy-v2.pdf',
            'diunggah_oleh' => $mahasiswa->id,
        ]);
        $v3 = Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'versi' => 3,
            'aktif' => true,
            'nama_asli' => 'legacy-v3.pdf',
            'diunggah_oleh' => $mahasiswa->id,
        ]);

        $riwayat = app(BerkasService::class)->riwayatVersi($pengajuan, $syarat);
        $this->assertCount(2, $riwayat);
        $this->assertSame([$v3->id, $v2->id], $riwayat->pluck('id')->all());

        $this->actingAs($this->adminFakultas);
        session(['peran_aktif' => PeranKode::AdminFakultas->value]);
        $res = $this->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $res->assertOk();
        $res->assertDontSee('legacy-v1.pdf', false);
        $res->assertSee('legacy-v2.pdf', false);
        $res->assertSee('legacy-v3.pdf', false);
        $this->assertSame(0, substr_count($res->getContent(), route('berkas.lihat', $v1->id)));
        $this->assertSame(1, substr_count($res->getContent(), route('berkas.lihat', $v2->id)));
        $this->assertSame(1, substr_count($res->getContent(), route('berkas.lihat', $v3->id)));
    }

    public function test_hapus_berkas_dikembalikan_saat_perlu_revisi_mempertahankan_riwayat_sebelumnya(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        [$layanan, $syarat] = $this->ambilLayananDanSlotPertama();
        $berkasService = app(BerkasService::class);
        $transisiService = app(TransisiStatusService::class);

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
        ]);

        $v1 = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('berkas-dikembalikan.pdf', 120, 'application/pdf'),
            $syarat,
            $pengajuan,
            $mahasiswa
        );
        $berkasService->tandaiBerkasPengajuanDiajukan($pengajuan);

        $transisiService->nilaiPersyaratan($pengajuan, $syarat, StatusPersyaratan::Ditolak, 'Harap ganti berkas.', $this->adminFakultas);
        $transisiService->mintaRevisi($pengajuan, 'Ganti berkas.', $this->adminFakultas);

        // Pemohon klik Hapus pada berkas yang dikembalikan sebelum unggah pengganti
        $this->actingAs($mahasiswa)
            ->deleteJson(route('berkas.hapus', $v1))
            ->assertOk();

        $v1->refresh();
        $this->assertFalse($v1->aktif);
        Storage::disk('local')->assertExists($v1->path_privat);

        // Berkas nonaktif (arsip dikembalikan) tidak boleh dihapus ulang secara manual
        $this->actingAs($mahasiswa)
            ->deleteJson(route('berkas.hapus', $v1))
            ->assertForbidden();

        // Unggah pengganti sementara lalu hapus pengganti sebelum kirim ulang -> pengganti terhapus, V1 tetap aman
        $v2Sementara = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('sementara.pdf', 120, 'application/pdf'),
            $syarat,
            $pengajuan->fresh(),
            $mahasiswa
        );
        $this->actingAs($mahasiswa)
            ->deleteJson(route('berkas.hapus', $v2Sementara))
            ->assertOk();

        $this->assertDatabaseMissing('berkas', ['id' => $v2Sementara->id]);
        $this->assertDatabaseHas('berkas', ['id' => $v1->id, 'aktif' => false]);

        // Unggah pengganti final -> tersisa tepat V1 (dikembalikan) + V2 final
        $v2Final = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('pengganti-final.pdf', 130, 'application/pdf'),
            $syarat,
            $pengajuan->fresh(),
            $mahasiswa
        );

        $slot = Berkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $syarat->id)
            ->orderBy('versi')
            ->get();

        $this->assertCount(2, $slot);
        $this->assertSame([$v1->id, $v2Final->id], $slot->pluck('id')->all());
        $this->assertSame(2, (int) $v2Final->versi);
    }

    public function test_yudisium_revisi_transkrip_dan_surat_persetujuan_tetap_maksimal_dua_berkas_dan_versi_akurat(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $dosenPa = $this->buatDosenAktif();
        $kaprodi = $this->buatDosenAktif();

        JabatanDosen::create([
            'dosen_id' => $kaprodi->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'prodi_id' => $this->prodi->id,
            'mulai' => now()->subMonths(6),
            'berakhir' => null,
        ]);

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', YudisiumService::KODE_LAYANAN_YUDISIUM)->firstOrFail();
        $yudisiumService = app(YudisiumService::class);
        $berkasService = app(BerkasService::class);
        $syaratTranskrip = $yudisiumService->persyaratanTranskripPa($layanan);
        $syaratSurat = $yudisiumService->persyaratanSuratPersetujuan($layanan);
        $this->assertNotNull($syaratTranskrip);
        $this->assertNotNull($syaratSurat);

        $pengajuan = Pengajuan::factory()->draf()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
        ]);
        $yudisiumService->daftarkanYudisium($pengajuan, [
            'judul_skripsi' => 'Optimasi Sistem Administrasi Fakultas Berbasis Web',
        ], $mahasiswa);

        // Kirim putaran 1 ke PA -> PA tolak -> mahasiswa unggah 2x sebelum kirim ulang -> tetap 2 (v1 + v2)
        $t1 = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('transkrip-v1.pdf', 120, 'application/pdf'),
            $syaratTranskrip,
            $pengajuan,
            $mahasiswa
        );
        $yudisiumService->kirimKePa($pengajuan->fresh(['yudisium', 'layanan', 'berkas']), $mahasiswa);
        $yudisiumService->putusPa($pengajuan->fresh(['yudisium', 'user.profilMahasiswa']), $dosenPa, [], false, 'Nilai SKS belum lengkap.');

        $tSalah = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('transkrip-salah.pdf', 125, 'application/pdf'),
            $syaratTranskrip,
            $pengajuan->fresh(['yudisium']),
            $mahasiswa
        );
        $t2 = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('transkrip-v2.pdf', 135, 'application/pdf'),
            $syaratTranskrip,
            $pengajuan->fresh(['yudisium']),
            $mahasiswa
        );
        $yudisiumService->kirimKePa($pengajuan->fresh(['yudisium', 'layanan', 'berkas']), $mahasiswa);

        $this->assertDatabaseMissing('berkas', ['id' => $tSalah->id]);
        $this->assertSame(
            [$t1->id, $t2->id],
            Berkas::query()->where('pengajuan_id', $pengajuan->id)->where('persyaratan_id', $syaratTranskrip->id)->orderBy('versi')->pluck('id')->all()
        );

        // PA tolak putaran 2 -> mahasiswa unggah v3 -> v1 terhapus, tersisa v2 + v3
        $yudisiumService->putusPa($pengajuan->fresh(['yudisium', 'user.profilMahasiswa']), $dosenPa, [], false, 'Lampiran halaman 2 terpotong.');
        $t3 = $berkasService->simpanBerkasPengajuan(
            UploadedFile::fake()->create('transkrip-v3.pdf', 145, 'application/pdf'),
            $syaratTranskrip,
            $pengajuan->fresh(['yudisium']),
            $mahasiswa
        );
        $yudisiumService->kirimKePa($pengajuan->fresh(['yudisium', 'layanan', 'berkas']), $mahasiswa);

        $this->assertDatabaseMissing('berkas', ['id' => $t1->id]);
        $slotTranskrip = Berkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $syaratTranskrip->id)
            ->orderBy('versi')
            ->get();
        $this->assertCount(2, $slotTranskrip);
        $this->assertSame([$t2->id, $t3->id], $slotTranskrip->pluck('id')->all());

        // Halaman verifikasi PA menampilkan v2 (Dikembalikan) & v3 (terbaru), bukan v1
        $resPa = $this->actingAs($dosenPa)->get(route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan));
        $resPa->assertOk();
        $resPa->assertSee('transkrip-v3.pdf', false);
        $resPa->assertSee('transkrip-v2.pdf', false);
        $resPa->assertDontSee('transkrip-v1.pdf', false);

        // PA & Kaprodi setuju -> Surat Persetujuan Yudisium pertama harus versi 1 (bukan count()+1!)
        $checklist = [
            'syarat_tidak_ada_de' => true,
            'syarat_keuangan_lunas' => true,
            'kurikulum_universitas' => true,
            'kurikulum_fakultas' => true,
            'kurikulum_prodi' => true,
            'kurikulum_peminatan' => true,
            'kurikulum_pilihan' => true,
            'kurikulum_pkl_ppl_magang' => true,
            'ipk_riil' => 3.75,
            'sks_riil' => 144,
        ];
        $yudisiumService->putusPa($pengajuan->fresh(['yudisium', 'user.profilMahasiswa']), $dosenPa, $checklist, true);
        $yudisiumService->putusKaprodi($pengajuan->fresh(['yudisium', 'user.profilMahasiswa', 'layanan.persyaratan']), $kaprodi, true, 'Transkrip nilai dan syarat yudisium sesuai.');

        $suratBerkas1 = Berkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $syaratSurat->id)
            ->get();
        $this->assertCount(1, $suratBerkas1);
        $this->assertSame(1, (int) $suratBerkas1->first()->versi);

        // Cetak ulang 2x lagi -> maksimal 2 baris Berkas, file PDF Dokumen arsip tetap aman di disk
        $penerbitan = app(PenerbitanService::class);
        $dok1 = Dokumen::query()->where('pengajuan_id', $pengajuan->id)->firstOrFail();
        $penerbitan->terbitkanSuratPersetujuanYudisium($pengajuan->fresh(['yudisium', 'user.profilMahasiswa.prodi', 'layanan.persyaratan']), $kaprodi, true);
        $penerbitan->terbitkanSuratPersetujuanYudisium($pengajuan->fresh(['yudisium', 'user.profilMahasiswa.prodi', 'layanan.persyaratan']), $kaprodi, true);

        $suratBerkasAkhir = Berkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $syaratSurat->id)
            ->orderBy('versi')
            ->get();
        $this->assertCount(2, $suratBerkasAkhir);
        $this->assertSame([2, 3], $suratBerkasAkhir->pluck('versi')->map(fn ($v) => (int) $v)->all());
        Storage::disk('local')->assertExists($dok1->path_berkas);
    }

    public function test_laporan_turnitin_admin_dibatasi_maksimal_dua_berkas_saat_koreksi_berulang(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $layananTurnitin = Layanan::query()->where('kode', '13')->firstOrFail();
        $slotLaporanAdmin = PersyaratanLayanan::query()
            ->where('layanan_id', $layananTurnitin->id)
            ->where('kelas_berkas', KelasBerkas::Admin->value)
            ->firstOrFail();

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layananTurnitin->id,
            'status' => StatusPengajuan::Diajukan,
            'langkah_saat_ini' => 'verifikasi_admin',
            'snapshot_data' => [
                'pemohon' => [
                    'id' => $mahasiswa->id,
                    'nama' => $mahasiswa->nama,
                    'nim' => $mahasiswa->profilMahasiswa->nim,
                    'prodi' => $this->prodi->nama,
                    'jenjang' => 'S1',
                    'semester' => '8',
                    'tahun_akademik' => '2025/2026 Genap',
                ],
                'layanan' => [
                    'id' => $layananTurnitin->id,
                    'kode' => $layananTurnitin->kode,
                    'slug' => $layananTurnitin->slug,
                    'nama' => $layananTurnitin->nama,
                    'kerangka_pdf' => $layananTurnitin->kerangka_pdf,
                ],
                'data_form' => [
                    'judul_naskah' => 'Analisis Kinerja Jaringan Kampus',
                    'tahap_pengajuan' => 'Skripsi',
                    'pengajuan_ke' => 1,
                ],
            ],
        ]);

        $transisiService = app(TransisiStatusService::class);
        $transisiService->setujui($pengajuan, $this->adminFakultas, 'Berkas sesuai.', false);

        $this->actingAs($this->adminFakultas);
        session(['peran_aktif' => PeranKode::AdminFakultas->value]);

        // Unggah laporan v1
        $this->post(route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id), [
            'persentase_similaritas' => 28,
            'tanggal_pemeriksaan' => '2026-11-10',
            'laporan_turnitin' => $this->buatPdfValid('laporan_v1.pdf'),
        ])->assertSessionHasNoErrors();
        $v1Id = (int) $pengajuan->fresh()->snapshot_data['hasil_turnitin']['laporan_berkas_id'];
        $v1Path = Berkas::findOrFail($v1Id)->path_privat;

        // Batalkan dokumen & unggah laporan v2
        $dok1 = Dokumen::query()->where('pengajuan_id', $pengajuan->id)->where('status', 'Sah')->firstOrFail();
        app(PenerbitanService::class)->batalkanDokumen($dok1, 'Koreksi 1', $this->adminFakultas);
        $transisiService->unggahRevisi($pengajuan->fresh(), $mahasiswa);
        $transisiService->setujui($pengajuan->fresh(), $this->adminFakultas, 'Lanjut uji ulang.', false);

        $this->post(route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id), [
            'persentase_similaritas' => 19,
            'tanggal_pemeriksaan' => '2026-11-11',
            'alasan_koreksi' => 'Exclude daftar pustaka.',
            'laporan_turnitin' => $this->buatPdfValid('laporan_v2.pdf'),
        ])->assertSessionHasNoErrors();
        $v2Id = (int) $pengajuan->fresh()->snapshot_data['hasil_turnitin']['laporan_berkas_id'];

        // Batalkan dokumen & unggah laporan v3 -> v1 harus terhapus, tersisa tepat v2 + v3
        $dok2 = Dokumen::query()->where('pengajuan_id', $pengajuan->id)->where('status', 'Sah')->firstOrFail();
        app(PenerbitanService::class)->batalkanDokumen($dok2, 'Koreksi 2', $this->adminFakultas);
        $transisiService->unggahRevisi($pengajuan->fresh(), $mahasiswa);
        $transisiService->setujui($pengajuan->fresh(), $this->adminFakultas, 'Lanjut uji ulang 2.', false);

        $this->post(route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id), [
            'persentase_similaritas' => 14,
            'tanggal_pemeriksaan' => '2026-11-12',
            'alasan_koreksi' => 'Exclude kutipan.',
            'laporan_turnitin' => $this->buatPdfValid('laporan_v3.pdf'),
        ])->assertSessionHasNoErrors();
        $v3Id = (int) $pengajuan->fresh()->snapshot_data['hasil_turnitin']['laporan_berkas_id'];

        $this->assertDatabaseMissing('berkas', ['id' => $v1Id]);
        Storage::disk('local')->assertMissing($v1Path);

        $semuaLaporan = Berkas::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $slotLaporanAdmin->id)
            ->orderBy('versi')
            ->get();

        $this->assertCount(2, $semuaLaporan);
        $this->assertSame([$v2Id, $v3Id], $semuaLaporan->pluck('id')->all());

        $resolusi = $pengajuan->fresh(['berkas.persyaratan'])->resolusiLaporanTurnitin();
        $this->assertSame($v3Id, $resolusi['aktif']?->id);
        $this->assertCount(1, $resolusi['riwayat']);
        $this->assertSame($v2Id, $resolusi['riwayat']->first()?->id);
    }

    public function test_peminjaman_inventaris_dan_ruangan_membatasi_dua_berkas_serta_petugas_dapat_membuka_versi_sebelumnya(): void
    {
        $pemohon = $this->buatMahasiswa();
        $mahasiswaLain = $this->buatMahasiswa();
        $berkasService = app(BerkasService::class);
        $inventarisService = app(PeminjamanInventarisService::class);
        $ruanganService = app(PeminjamanRuanganService::class);

        // --- A. Peminjaman Inventaris ---
        $sp1 = $berkasService->simpanSuratPengantar($this->buatPdfValid('sp-inv-v1.pdf'), $pemohon);
        $selfieMulai = $berkasService->simpanSelfie(UploadedFile::fake()->image('selfie-mulai.jpg'), $pemohon);

        $pinjamInv = PeminjamanInventaris::factory()->create([
            'user_id' => $pemohon->id,
            'status' => StatusPeminjamanInventaris::Diajukan,
            'surat_pengantar_berkas_id' => $sp1->id,
            'selfie_mulai_berkas_id' => $selfieMulai->id,
        ]);

        // Revisi putaran 1 (v1 -> v2)
        $inventarisService->nilaiBerkas($pinjamInv, $this->adminFakultas, 'surat_pengantar', 'revisi', 'Scan kurang jelas.');
        $inventarisService->mintaRevisi($pinjamInv->fresh(), $this->adminFakultas, 'Perbaiki surat pengantar.');
        $sp2 = $berkasService->simpanSuratPengantar($this->buatPdfValid('sp-inv-v2.pdf'), $pemohon);
        $inventarisService->kirimUlangSetelahRevisi($pinjamInv->fresh(), $pemohon, $sp2->id);

        // Admin Fakultas HARUS bisa membuka versi sebelumnya (sp1) — bukan 403!
        $this->actingAs($this->adminFakultas)
            ->get(route('berkas.lihat', $sp1))
            ->assertOk();
        $this->actingAs($mahasiswaLain)
            ->get(route('berkas.lihat', $sp1))
            ->assertForbidden();

        // Revisi putaran 2 (v2 -> v3): sp1 harus terhapus, tersisa sp2 (aktif=false) & sp3 (aktif=true)
        $inventarisService->nilaiBerkas($pinjamInv->fresh(), $this->adminFakultas, 'surat_pengantar', 'revisi', 'Nomor surat salah.');
        $inventarisService->mintaRevisi($pinjamInv->fresh(), $this->adminFakultas, 'Perbaiki nomor surat.');
        $sp3 = $berkasService->simpanSuratPengantar($this->buatPdfValid('sp-inv-v3.pdf'), $pemohon);
        $inventarisService->kirimUlangSetelahRevisi($pinjamInv->fresh(), $pemohon, $sp3->id);

        $this->assertDatabaseMissing('berkas', ['id' => $sp1->id]);
        Storage::disk('local')->assertMissing($sp1->path_privat);
        $this->assertFalse($sp2->fresh()->aktif);
        $this->assertTrue($sp3->fresh()->aktif);
        $this->actingAs($this->adminFakultas)
            ->get(route('berkas.lihat', $sp2))
            ->assertOk();

        // --- B. Peminjaman Ruangan (surat_pengantar + selfie_selesai) ---
        $ruangan = Ruangan::factory()->create(['aktif' => true]);
        $spr1 = $berkasService->simpanSuratPengantar($this->buatPdfValid('sp-ruang-v1.pdf'), $pemohon);
        $pinjamRuang = PeminjamanRuangan::factory()->create([
            'user_id' => $pemohon->id,
            'ruangan_id' => $ruangan->id,
            'status' => StatusPeminjamanRuangan::Diajukan,
            'surat_pengantar_berkas_id' => $spr1->id,
        ]);

        // Revisi 1
        $ruanganService->nilaiBerkas($pinjamRuang, $this->adminFakultas, 'surat_pengantar', 'revisi', 'Tanggal salah.');
        $ruanganService->mintaRevisi($pinjamRuang->fresh(), $this->adminFakultas, 'Sesuaikan tanggal.');
        $spr2 = $berkasService->simpanSuratPengantar($this->buatPdfValid('sp-ruang-v2.pdf'), $pemohon);
        $ruanganService->kirimUlangSetelahRevisi($pinjamRuang->fresh(), $pemohon, $spr2->id);

        // Revisi 2 -> spr1 terhapus, tersisa spr2 + spr3; Admin boleh buka spr2
        $ruanganService->nilaiBerkas($pinjamRuang->fresh(), $this->adminFakultas, 'surat_pengantar', 'revisi', 'TTD kurang.');
        $ruanganService->mintaRevisi($pinjamRuang->fresh(), $this->adminFakultas, 'Lengkapi TTD.');
        $spr3 = $berkasService->simpanSuratPengantar($this->buatPdfValid('sp-ruang-v3.pdf'), $pemohon);
        $ruanganService->kirimUlangSetelahRevisi($pinjamRuang->fresh(), $pemohon, $spr3->id);

        $this->assertDatabaseMissing('berkas', ['id' => $spr1->id]);
        Storage::disk('local')->assertMissing($spr1->path_privat);
        $this->assertFalse($spr2->fresh()->aktif);
        $this->assertTrue($spr3->fresh()->aktif);
        $this->actingAs($this->adminFakultas)->get(route('berkas.lihat', $spr2))->assertOk();

        // Selfie selesai ruangan: unggah -> tolak petugas -> unggah pengganti -> ganti lagi sebelum diverifikasi -> maksimal 2
        $pinjamRuang->update(['status' => StatusPeminjamanRuangan::Disetujui]);
        $this->travelTo($pinjamRuang->waktuMulai('Asia/Makassar')->addMinutes(15));
        $selfie1 = $berkasService->simpanSelfie(UploadedFile::fake()->image('selesai-1.jpg'), $pemohon);
        $ruanganService->selesaiGunakanRuangan($pinjamRuang->fresh(), $pemohon, $selfie1);
        $ruanganService->tolakSwafoto($pinjamRuang->fresh(), $this->adminFakultas, 'selesai', 'Ruangan belum rapi.');

        $selfie2 = $berkasService->simpanSelfie(UploadedFile::fake()->image('selesai-2.jpg'), $pemohon);
        $ruanganService->selesaiGunakanRuangan($pinjamRuang->fresh(), $pemohon, $selfie2);

        $selfie3 = $berkasService->simpanSelfie(UploadedFile::fake()->image('selesai-3.jpg'), $pemohon);
        $ruanganService->selesaiGunakanRuangan($pinjamRuang->fresh(), $pemohon, $selfie3);
        $this->travelBack();

        $this->assertDatabaseMissing('berkas', ['id' => $selfie2->id]);
        Storage::disk('local')->assertMissing($selfie2->path_privat);
        $this->assertDatabaseHas('berkas', ['id' => $selfie1->id, 'aktif' => false]);
        $this->assertDatabaseHas('berkas', ['id' => $selfie3->id, 'aktif' => true]);
    }

    public function test_tagihan_mahasiswa_revisi_berulang_menjaga_maksimal_dua_berkas_per_slot_dan_tampil_di_verifikasi(): void
    {
        $periode = PeriodeAkademik::aktif() ?? PeriodeAkademik::factory()->create([
            'nama' => 'Ganjil 2098/2099',
            'tahun_mulai' => 2098,
            'tahun_selesai' => 2099,
            'is_active' => true,
        ]);
        $mahasiswa = $this->buatMahasiswa(['angkatan' => '2024']);
        $tagihanService = app(TagihanService::class);

        $tagihan = $tagihanService->buatTagihan([
            'kategori' => KategoriTagihan::Skripsi->value,
            'judul' => 'Tagihan Skripsi Uji Revisi Berkas',
            'periode_akademik_id' => $periode->id,
            'batas_bayar' => now('Asia/Makassar')->addDays(7)->toDateString(),
            'angkatan' => ['2024'],
            'prodi' => [
                $this->prodi->id => [
                    'prodi_id' => $this->prodi->id,
                    'nama_bank' => 'Mandiri',
                    'nomor_rekening' => '111-222-333',
                    'atas_nama_rekening' => 'FRS UTS',
                    'items' => [['nama_item' => 'Biaya Skripsi', 'nominal' => 500000]],
                ],
            ],
        ], $this->adminFakultas);

        $tm = TagihanMahasiswa::query()->where('tagihan_id', $tagihan->id)->where('user_id', $mahasiswa->id)->firstOrFail();

        // Kiriman 1 (v1)
        $tm = $tagihanService->kirimPembayaran(
            $tm,
            $this->buatPdfValid('krs-v1.pdf'),
            UploadedFile::fake()->image('bukti-v1.png'),
            now('Asia/Makassar')->toDateString(),
            $mahasiswa,
            UploadedFile::fake()->image('siakad-v1.png')
        );
        $krs1Id = $tm->berkas_krs_id;
        $krs1Path = $tm->berkasKrs->path_privat;
        $bukti1Id = $tm->berkas_bukti_transfer_id;
        $siakad1Id = $tm->berkas_bukti_siakad_id;

        // Revisi 1 (v2): v1 nonaktif & tetap tersimpan
        $tagihanService->kembalikanRevisi($tm, 'Bukti transfer buram.', $this->adminFakultas);
        $tm = $tagihanService->kirimPembayaran(
            $tm->fresh(),
            $this->buatPdfValid('krs-v2.pdf'),
            UploadedFile::fake()->image('bukti-v2.png'),
            now('Asia/Makassar')->toDateString(),
            $mahasiswa,
            UploadedFile::fake()->image('siakad-v2.png')
        );
        $krs2Id = $tm->berkas_krs_id;
        $bukti2Id = $tm->berkas_bukti_transfer_id;
        $siakad2Id = $tm->berkas_bukti_siakad_id;

        $this->assertFalse(Berkas::findOrFail($krs1Id)->aktif);
        $this->assertTrue(Berkas::findOrFail($krs2Id)->aktif);
        $this->assertSame(2, (int) Berkas::findOrFail($krs2Id)->versi);

        // Revisi 2 (v3): v1 terhapus, tersisa tepat v2 + v3 untuk setiap slot
        $tagihanService->kembalikanRevisi($tm, 'KRS belum bertanda tangan.', $this->adminFakultas);
        $tm = $tagihanService->kirimPembayaran(
            $tm->fresh(),
            $this->buatPdfValid('krs-v3.pdf'),
            UploadedFile::fake()->image('bukti-v3.png'),
            now('Asia/Makassar')->toDateString(),
            $mahasiswa,
            UploadedFile::fake()->image('siakad-v3.png')
        );
        $krs3Id = $tm->berkas_krs_id;
        $bukti3Id = $tm->berkas_bukti_transfer_id;
        $siakad3Id = $tm->berkas_bukti_siakad_id;

        $this->assertSame(StatusTagihanMahasiswa::MenungguVerifikasi, $tm->status);
        $this->assertDatabaseMissing('berkas', ['id' => $krs1Id]);
        $this->assertDatabaseMissing('berkas', ['id' => $bukti1Id]);
        $this->assertDatabaseMissing('berkas', ['id' => $siakad1Id]);
        Storage::disk('local')->assertMissing($krs1Path);

        foreach (['krs' => [$krs2Id, $krs3Id], 'bukti_transfer' => [$bukti2Id, $bukti3Id], 'bukti_siakad' => [$siakad2Id, $siakad3Id]] as $slot => $expectedIds) {
            $slotRows = Berkas::query()
                ->where('metadata->tagihan_mahasiswa_id', (int) $tm->id)
                ->where('metadata->slot', $slot)
                ->orderBy('versi')
                ->get();
            $this->assertCount(2, $slotRows);
            $this->assertSame($expectedIds, $slotRows->pluck('id')->all());
            $this->assertFalse($slotRows[0]->aktif);
            $this->assertTrue($slotRows[1]->aktif);
        }

        // Halaman detail verifikasi menampilkan versi sebelumnya (v2) dan terbaru (v3), bukan v1
        $this->actingAs($this->adminFakultas);
        session(['peran_aktif' => PeranKode::AdminFakultas->value]);
        $res = $this->get(route('dasbor.tagihan.verifikasi.show', $tm));
        $res->assertOk();
        $res->assertSee('krs-v2.pdf', false);
        $res->assertSee('krs-v3.pdf', false);
        $res->assertSee(route('berkas.lihat', $krs3Id), false);
        $res->assertDontSee('krs-v1.pdf', false);
        $this->assertSame(1, substr_count($res->getContent(), route('berkas.lihat', $krs2Id)));
    }

    public function test_verifikasi_akun_dan_profil_ktm_membatasi_maksimal_dua_berkas(): void
    {
        $pendaftar = $this->buatMahasiswa(['status_akun' => StatusAkun::Ditolak->value]);
        $pendaftar->update(['status_akun' => StatusAkun::Ditolak->value, 'alasan_penolakan' => 'KTM buram.']);

        $berkasService = app(BerkasService::class);
        $ktmV1 = $berkasService->simpanBerkasProfil(UploadedFile::fake()->image('ktm-awal.jpg'), $pendaftar, JenisBerkas::Ktm);

        // Perbaikan 1 -> v2
        $this->actingAs($pendaftar)->post(route('status-akun.perbaiki'), [
            'nama' => $pendaftar->nama,
            'no_wa' => '081234567890',
            'berkas' => UploadedFile::fake()->image('ktm-revisi-1.jpg'),
        ])->assertRedirect(route('status-akun'));

        $ktmV2 = BerkasProfil::query()->where('user_id', $pendaftar->id)->latest('id')->firstOrFail()->berkas;
        $this->assertFalse($ktmV1->fresh()->aktif);
        $this->assertTrue($ktmV2->aktif);
        $this->assertSame(2, (int) $ktmV2->versi);

        // Ditolak lagi -> Perbaikan 2 -> v3 -> v1 harus terhapus, tersisa v2 + v3
        $pendaftar->update(['status_akun' => StatusAkun::Ditolak->value, 'alasan_penolakan' => 'Foto terpotong.']);
        $this->actingAs($pendaftar)->post(route('status-akun.perbaiki'), [
            'nama' => $pendaftar->nama,
            'no_wa' => '081234567890',
            'berkas' => UploadedFile::fake()->image('ktm-revisi-2.jpg'),
        ])->assertRedirect(route('status-akun'));

        $this->assertDatabaseMissing('berkas', ['id' => $ktmV1->id]);
        Storage::disk('local')->assertMissing($ktmV1->path_privat);
        $profilRows = BerkasProfil::query()->where('user_id', $pendaftar->id)->where('jenis', JenisBerkas::Ktm->value)->with('berkas')->get();
        $this->assertCount(2, $profilRows);
        $ktmV3 = $profilRows->sortByDesc('id')->first()->berkas;
        $this->assertSame(3, (int) $ktmV3->versi);
        $this->assertFalse($ktmV2->fresh()->aktif);
        $this->assertTrue($ktmV3->aktif);

        // Halaman detail verifikasi akun Super Admin hanya menampilkan v2 & v3 (maksimal 2, tanpa v1)
        $this->actingAs($this->superAdmin);
        session(['peran_aktif' => PeranKode::SuperAdmin->value]);
        $resDetail = $this->get(route('dasbor.super-admin.verifikasi-detail', $pendaftar));
        $resDetail->assertOk();
        $resDetail->assertDontSee('ktm-awal.jpg', false);
        $resDetail->assertSee('ktm-revisi-1.jpg', false);
        $resDetail->assertSee('ktm-revisi-2.jpg', false);

        // Uji juga unggah KTM di halaman profil (3x unggah -> tetap maksimal 2)
        $pendaftar->update(['status_akun' => StatusAkun::Aktif->value]);
        $this->actingAs($pendaftar)->post('/profil/ktm', [
            'foto_ktm' => UploadedFile::fake()->image('ktm-profil-v4.jpg'),
        ])->assertRedirect();

        $this->assertDatabaseMissing('berkas', ['id' => $ktmV2->id]);
        $this->assertSame(
            2,
            BerkasProfil::query()->where('user_id', $pendaftar->id)->where('jenis', JenisBerkas::Ktm->value)->count()
        );
    }

    public function test_prestasi_mahasiswa_revisi_berulang_menjaga_maksimal_dua_berkas_tanpa_menghapus_prestasi(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        // Pengajuan awal prestasi
        $this->actingAs($mahasiswa)->post(route('dasbor.mahasiswa.prestasi.store'), [
            'nama_kompetisi' => 'Lomba Robotika Nasional 2026',
            'jenis_prestasi' => JenisPrestasi::Akademik->value,
            'tingkat_prestasi' => TingkatPrestasi::Nasional->value,
            'capaian' => 'Juara 1',
            'nama_kegiatan' => 'Kontes Robot Indonesia',
            'tanggal_kompetisi' => '2026-08-17',
            'sertifikat' => $this->buatPdfValid('sertifikat-v1.pdf'),
            'dokumentasi' => UploadedFile::fake()->image('dok-v1.jpg'),
        ])->assertRedirect();

        $prestasi = PrestasiMahasiswa::query()->where('user_id', $mahasiswa->id)->firstOrFail();
        $sert1Id = $prestasi->berkas_sertifikat_id;
        $sert1Path = $prestasi->sertifikat->path_privat;
        $dok1Id = $prestasi->berkas_dokumentasi_id;

        // Admin tolak 1 -> Mahasiswa revisi 1 (v2)
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.prestasi.tolak', $prestasi), ['catatan' => 'Sertifikat belum jelas.'])
            ->assertRedirect();

        $this->actingAs($mahasiswa)->put(route('dasbor.mahasiswa.prestasi.update', $prestasi), [
            'nama_kompetisi' => $prestasi->nama_kompetisi,
            'jenis_prestasi' => JenisPrestasi::Akademik->value,
            'tingkat_prestasi' => TingkatPrestasi::Nasional->value,
            'capaian' => 'Juara 1',
            'nama_kegiatan' => $prestasi->nama_kegiatan,
            'tanggal_kompetisi' => '2026-08-17',
            'sertifikat' => $this->buatPdfValid('sertifikat-v2.pdf'),
            'dokumentasi' => UploadedFile::fake()->image('dok-v2.jpg'),
        ])->assertRedirect();

        $prestasi->refresh();
        $sert2Id = $prestasi->berkas_sertifikat_id;
        $dok2Id = $prestasi->berkas_dokumentasi_id;
        $this->assertFalse(Berkas::findOrFail($sert1Id)->aktif);
        $this->assertTrue(Berkas::findOrFail($sert2Id)->aktif);

        // Admin tolak 2 -> Mahasiswa revisi 2 (v3) -> v1 terhapus, data PrestasiMahasiswa tetap aman!
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.prestasi.tolak', $prestasi), ['catatan' => 'Unggah scan berwarna.'])
            ->assertRedirect();

        $this->actingAs($mahasiswa)->put(route('dasbor.mahasiswa.prestasi.update', $prestasi), [
            'nama_kompetisi' => $prestasi->nama_kompetisi,
            'jenis_prestasi' => JenisPrestasi::Akademik->value,
            'tingkat_prestasi' => TingkatPrestasi::Nasional->value,
            'capaian' => 'Juara 1',
            'nama_kegiatan' => $prestasi->nama_kegiatan,
            'tanggal_kompetisi' => '2026-08-17',
            'sertifikat' => $this->buatPdfValid('sertifikat-v3.pdf'),
            'dokumentasi' => UploadedFile::fake()->image('dok-v3.jpg'),
        ])->assertRedirect();

        $this->assertDatabaseHas('prestasi_mahasiswa', ['id' => $prestasi->id]);
        $prestasi->refresh();
        $this->assertSame(StatusPrestasi::Menunggu, $prestasi->status);
        $this->assertDatabaseMissing('berkas', ['id' => $sert1Id]);
        $this->assertDatabaseMissing('berkas', ['id' => $dok1Id]);
        Storage::disk('local')->assertMissing($sert1Path);

        $sertRows = Berkas::query()
            ->where('metadata->prestasi_id', (int) $prestasi->id)
            ->where('metadata->slot', 'sertifikat')
            ->orderBy('versi')
            ->get();
        $this->assertCount(2, $sertRows);
        $this->assertSame([$sert2Id, $prestasi->berkas_sertifikat_id], $sertRows->pluck('id')->all());
        $this->assertFalse($sertRows[0]->aktif);
        $this->assertTrue($sertRows[1]->aktif);

        // Admin dapat melihat versi sebelumnya dan halaman detail menampilkan v2 + v3 (bukan v1)
        $this->actingAs($this->adminFakultas)
            ->get(route('berkas.lihat', $sert2Id))
            ->assertOk();

        session(['peran_aktif' => PeranKode::AdminFakultas->value]);
        $resShow = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.prestasi.show', $prestasi));
        $resShow->assertOk();
        $resShow->assertSee('sertifikat-v3.pdf', false);
        $resShow->assertSee('sertifikat-v2.pdf', false);
        $resShow->assertDontSee('sertifikat-v1.pdf', false);
        $this->assertDatabaseHas('berkas', ['id' => $dok2Id, 'aktif' => false]);
    }

    /**
     * @return array{0: Layanan, 1: PersyaratanLayanan}
     */
    private function ambilLayananDanSlotPertama(): array
    {
        $layanan = Layanan::query()
            ->where('is_active', true)
            ->where('kode', '!=', '15_16')
            ->whereHas('persyaratan', fn ($q) => $q->where('is_active', true)->where('kelas_berkas', '!=', KelasBerkas::Admin->value))
            ->firstOrFail();

        $syarat = PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('is_active', true)
            ->where('kelas_berkas', '!=', KelasBerkas::Admin->value)
            ->orderBy('urutan')
            ->firstOrFail();

        return [$layanan, $syarat];
    }

    private function buatPdfValid(string $namaFile): UploadedFile
    {
        $kontenPdf = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($namaFile, $kontenPdf);
    }

    /**
     * @param  array<string, mixed>  $profil
     */
    private function buatMahasiswa(array $profil = []): User
    {
        $statusAkun = $profil['status_akun'] ?? StatusAkun::Aktif;
        unset($profil['status_akun']);

        $mahasiswa = User::factory()->create(['status_akun' => $statusAkun]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        ProfilMahasiswa::factory()->create(array_merge([
            'user_id' => $mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'angkatan' => '2024',
        ], $profil));

        return $mahasiswa->fresh(['profilMahasiswa.prodi']);
    }

    private function buatDosenAktif(): User
    {
        $dosen = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create([
            'user_id' => $dosen->id,
            'prodi_id' => $this->prodi->id,
        ]);

        return $dosen->fresh(['profilDosen']);
    }
}
