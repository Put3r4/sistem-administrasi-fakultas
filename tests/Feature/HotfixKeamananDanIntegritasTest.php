<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\JenisPrestasi;
use App\Enums\JenisRuangan;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPermohonanPerubahanData;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusPrestasi;
use App\Enums\TahapYudisium;
use App\Enums\TingkatPrestasi;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\DetailPeminjamanRuangan;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\PeminjamanRuangan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PermohonanPerubahanData;
use App\Models\PersyaratanLayanan;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\Ruangan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Notifications\PerluRevisi;
use App\Services\BerkasService;
use App\Services\PembayaranLayananService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HotfixKeamananDanIntegritasTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodiIf;

    protected Prodi $prodiTi;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $dosen;

    protected User $mahasiswaA;

    protected User $mahasiswaB;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->prodiIf = Prodi::query()->where('kode', 'IF')->first()
            ?? Prodi::create(['kode' => 'IF', 'nama' => 'Teknik Informatika']);
        $this->prodiTi = Prodi::query()->where('kode', 'TI')->first()
            ?? Prodi::create(['kode' => 'TI', 'nama' => 'Teknik Industri']);

        if (! PeriodeAkademik::aktif()) {
            PeriodeAkademik::firstOrCreate(
                ['nama' => 'Ganjil 2026/2027'],
                ['tahun_mulai' => 2026, 'tahun_selesai' => 2027, 'semester' => 'Ganjil', 'aktif' => true, 'tanggal_mulai' => '2026-09-01', 'tanggal_selesai' => '2027-02-28']
            );
        }

        $this->superAdmin = $this->buatAkun(PeranKode::SuperAdmin, 'Super Admin Uji', 'sa.uji@frs.test');
        $this->adminFakultas = $this->buatAkun(PeranKode::AdminFakultas, 'Admin Fakultas Uji', 'admin.uji@frs.test');
        $this->dekan = $this->buatAkun(PeranKode::Dekan, 'Dekan Uji', 'dekan.uji@frs.test');
        $this->dosen = $this->buatAkun(PeranKode::Dosen, 'Dosen Uji', 'dosen.uji@uts.ac.id');
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'prodi_id' => $this->prodiIf->id,
            'nidn' => '0811223344',
        ]);

        $this->mahasiswaA = $this->buatAkun(PeranKode::Mahasiswa, 'Mahasiswa Satu', 'mhs1@frs.test');
        ProfilMahasiswa::create([
            'user_id' => $this->mahasiswaA->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => '241001001',
            'angkatan' => 2024,
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-01-10',
            'alamat' => 'Jl. Pendidikan No. 1',
            'no_wa' => '081234567801',
        ]);

        $this->mahasiswaB = $this->buatAkun(PeranKode::Mahasiswa, 'Mahasiswa Dua', 'mhs2@frs.test');
        ProfilMahasiswa::create([
            'user_id' => $this->mahasiswaB->id,
            'prodi_id' => $this->prodiTi->id,
            'nim' => '241002002',
            'angkatan' => 2024,
            'tempat_lahir' => 'Mataram',
            'tanggal_lahir' => '2005-02-15',
            'alamat' => 'Jl. Pendidikan No. 2',
            'no_wa' => '081234567802',
        ]);
    }

    private function buatAkun(PeranKode $peran, string $nama, string $email): User
    {
        $user = User::create([
            'nama' => $nama,
            'email' => $email,
            'password' => bcrypt('Password#2026'),
            'status_akun' => StatusAkun::Aktif->value,
        ]);
        $user->tetapkanPeran($peran);

        return $user;
    }

    private function buatBerkasLama(User $pemilik, JenisBerkas $jenis, string $path, int $umurHari = 14): Berkas
    {
        Storage::disk('local')->put($path, 'isi-berkas-uji');

        $berkas = Berkas::create([
            'pengajuan_id' => null,
            'persyaratan_id' => null,
            'jenis' => $jenis,
            'versi' => 1,
            'aktif' => true,
            'path_privat' => $path,
            'nama_asli' => basename($path),
            'mime' => 'application/pdf',
            'ukuran' => 128,
            'hash_sha256' => hash('sha256', 'isi-berkas-uji'),
            'sensitif' => true,
            'diunggah_oleh' => $pemilik->id,
        ]);

        DB::table('berkas')->where('id', $berkas->id)->update([
            'created_at' => now()->subDays($umurHari),
            'updated_at' => now()->subDays($umurHari),
        ]);

        return $berkas->fresh();
    }

    public function test_bersihkan_berkas_yatim_tidak_menghapus_ktm_swafoto_prestasi_dan_perubahan_data(): void
    {
        $berkasKtm = $this->buatBerkasLama($this->mahasiswaA, JenisBerkas::Ktm, 'berkas/identitas/ktm.pdf');
        BerkasProfil::create([
            'user_id' => $this->mahasiswaA->id,
            'jenis' => JenisBerkas::Ktm->value,
            'berkas_id' => $berkasKtm->id,
        ]);

        $ruangan = Ruangan::create([
            'kode' => 'LAB-IF-1',
            'nama' => 'Lab Komputer IF',
            'jenis' => JenisRuangan::Laboratorium->value,
            'kapasitas' => 30,
            'aktif' => true,
        ]);
        $berkasSurat = $this->buatBerkasLama($this->mahasiswaA, JenisBerkas::Persyaratan, 'berkas/peminjaman/surat.pdf');
        $berkasSelfie = $this->buatBerkasLama($this->mahasiswaA, JenisBerkas::SelfiePeminjaman, 'berkas/selfie/selesai.jpg');
        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202612-0001',
            'user_id' => $this->mahasiswaA->id,
            'ruangan_id' => $ruangan->id,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_selesai' => now()->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Praktikum',
            'surat_pengantar_berkas_id' => $berkasSurat->id,
            'selfie_selesai_berkas_id' => $berkasSelfie->id,
            'status' => StatusPeminjamanRuangan::Selesai,
        ]);

        $berkasSertifikat = $this->buatBerkasLama($this->mahasiswaA, JenisBerkas::Persyaratan, 'berkas/prestasi/sertif.pdf');
        $berkasDokumentasi = $this->buatBerkasLama($this->mahasiswaA, JenisBerkas::Persyaratan, 'berkas/prestasi/dok.pdf');
        PrestasiMahasiswa::create([
            'user_id' => $this->mahasiswaA->id,
            'prodi_id' => $this->prodiIf->id,
            'nama_kompetisi' => 'Gemastik',
            'jenis_prestasi' => JenisPrestasi::Akademik->value,
            'tingkat_prestasi' => TingkatPrestasi::Nasional->value,
            'capaian' => 'Juara 1',
            'nama_kegiatan' => 'Lomba Nasional',
            'tanggal_kompetisi' => now()->subMonth()->toDateString(),
            'berkas_sertifikat_id' => $berkasSertifikat->id,
            'berkas_dokumentasi_id' => $berkasDokumentasi->id,
            'status' => StatusPrestasi::Disetujui->value,
        ]);

        $berkasBuktiUbah = $this->buatBerkasLama($this->mahasiswaA, JenisBerkas::BuktiPerubahanData, 'berkas/perubahan/bukti.pdf');
        PermohonanPerubahanData::create([
            'user_id' => $this->mahasiswaA->id,
            'status' => StatusPermohonanPerubahanData::Disetujui->value,
            'alasan' => 'Perbaikan nama sesuai akta.',
            'berkas_bukti_id' => $berkasBuktiUbah->id,
        ]);

        $berkasYatimSejati = $this->buatBerkasLama($this->mahasiswaA, JenisBerkas::Persyaratan, 'berkas/yatim/draf-lama.pdf');

        $jumlahTerhapus = app(BerkasService::class)->bersihkanBerkasYatim(7);

        $this->assertSame(1, $jumlahTerhapus);
        $this->assertDatabaseMissing('berkas', ['id' => $berkasYatimSejati->id]);
        $this->assertDatabaseHas('berkas', ['id' => $berkasKtm->id]);
        $this->assertDatabaseHas('berkas_profil', ['berkas_id' => $berkasKtm->id]);
        $this->assertDatabaseHas('berkas', ['id' => $berkasSurat->id]);
        $this->assertDatabaseHas('berkas', ['id' => $berkasSelfie->id]);
        $this->assertDatabaseHas('berkas', ['id' => $berkasSertifikat->id]);
        $this->assertDatabaseHas('berkas', ['id' => $berkasDokumentasi->id]);
        $this->assertDatabaseHas('berkas', ['id' => $berkasBuktiUbah->id]);
    }

    public function test_pengguna_tidak_bisa_menghapus_berkas_bukti_non_pengajuan_via_endpoint_hapus(): void
    {
        $berkasKtm = $this->buatBerkasLama($this->mahasiswaA, JenisBerkas::Ktm, 'berkas/identitas/ktm-del.pdf', 1);
        BerkasProfil::create([
            'user_id' => $this->mahasiswaA->id,
            'jenis' => JenisBerkas::Ktm->value,
            'berkas_id' => $berkasKtm->id,
        ]);

        $berkasTagihan = $this->buatBerkasLama($this->mahasiswaA, JenisBerkas::BuktiPembayaranTagihan, 'berkas_privat/tagihan/bukti.pdf', 1);

        $this->actingAs($this->mahasiswaA)
            ->delete(route('berkas.hapus', $berkasKtm))
            ->assertForbidden();

        $this->actingAs($this->mahasiswaA)
            ->delete(route('berkas.hapus', $berkasTagihan))
            ->assertForbidden();

        $this->assertDatabaseHas('berkas', ['id' => $berkasKtm->id]);
        $this->assertDatabaseHas('berkas', ['id' => $berkasTagihan->id]);
    }

    public function test_dokumen_terbit_admin_dan_dekan_menolak_mahasiswa_dan_dosen(): void
    {
        foreach ([$this->mahasiswaA, $this->dosen] as $nonStaf) {
            $this->actingAs($nonStaf)->get(route('dasbor.admin-fakultas.dokumen-terbit'))->assertForbidden();
            $this->actingAs($nonStaf)->get(route('dasbor.dekan.dokumen-terbit'))->assertForbidden();
            $this->actingAs($nonStaf)->get(route('dasbor.wakil-dekan.dokumen-terbit'))->assertForbidden();
        }

        $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.dokumen-terbit'))->assertOk();
        $this->actingAs($this->dekan)->get(route('dasbor.dekan.dokumen-terbit'))->assertOk();
    }

    public function test_idor_pengajuan_dan_pilih_turnitin_diblokir(): void
    {
        $layananAktif = Layanan::query()->where('kode', '09')->firstOrFail();
        $pengajuanA = Pengajuan::create([
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $layananAktif->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);

        $this->actingAs($this->mahasiswaB)
            ->get(route('dasbor.mahasiswa.ajukan.edit', ['layanan' => $layananAktif->slug, 'pengajuan' => $pengajuanA->id]))
            ->assertForbidden();

        $this->actingAs($this->mahasiswaB)
            ->post(route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $layananAktif->slug, 'pengajuan' => $pengajuanA->id]), ['keperluan' => 'Coba ubah'])
            ->assertForbidden();

        $this->actingAs($this->mahasiswaB)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $layananAktif->slug, 'pengajuan' => $pengajuanA->id]), ['keperluan' => 'Coba kirim'])
            ->assertForbidden();

        $layananYudisium = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $yudisiumA = Pengajuan::create([
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $layananYudisium->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);
        PendaftaranYudisium::create([
            'pengajuan_id' => $yudisiumA->id,
            'dosen_pa_id' => $this->dosen->id,
            'tahap' => TahapYudisium::Persiapan->value,
        ]);

        $this->actingAs($this->mahasiswaB)
            ->post(route('dasbor.mahasiswa.yudisium.pilih-turnitin', $yudisiumA), ['pengajuan_turnitin_id' => 'fake-id'])
            ->assertForbidden();
    }

    public function test_antrean_show_dan_catatan_internal_menolak_mahasiswa_dan_dosen_biasa(): void
    {
        $layananAktif = Layanan::query()->where('kode', '09')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'FRS-2026-000101',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $layananAktif->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => ['pemohon' => ['nama' => $this->mahasiswaA->nama], 'data_form' => []],
        ]);

        $this->actingAs($this->mahasiswaA)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan))
            ->assertForbidden();

        $this->actingAs($this->dosen)
            ->post(route('dasbor.admin-fakultas.antrean.catatan', $pengajuan), ['catatan' => 'Catatan tidak sah'])
            ->assertForbidden();

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan))
            ->assertOk();
    }

    public function test_riwayat_versi_berkas_dapat_diakses_admin_dan_pemilik_serta_ditolak_orang_lain(): void
    {
        $layanan = Layanan::query()->where('kode', '06')->firstOrFail();
        $syarat = PersyaratanLayanan::query()->where('layanan_id', $layanan->id)->firstOrFail();
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'FRS-2026-000102',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => ['data_form' => []],
        ]);

        $this->actingAs($this->adminFakultas)
            ->getJson(route('berkas.riwayat', [$pengajuan, $syarat]))
            ->assertOk()
            ->assertJson(['sukses' => true]);

        $this->actingAs($this->mahasiswaA)
            ->getJson(route('berkas.riwayat', [$pengajuan, $syarat]))
            ->assertOk();

        $this->actingAs($this->mahasiswaB)
            ->getJson(route('berkas.riwayat', [$pengajuan, $syarat]))
            ->assertForbidden();
    }

    public function test_koreksi_semester_diblokir_setelah_dokumen_diterbitkan(): void
    {
        $layananAktif = Layanan::query()->where('kode', '09')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'FRS-2026-000103',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $layananAktif->id,
            'status' => StatusPengajuan::Diterbitkan,
            'snapshot_data' => ['pemohon' => ['semester' => 'V (Lima)'], 'data_form' => []],
        ]);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.koreksi-semester', $pengajuan), [
                'semester' => '6',
                'alasan_koreksi' => 'Coba ubah pasca terbit',
            ])
            ->assertForbidden();
    }

    public function test_pembayaran_yudisium_tidak_pakai_rumus_remedial_dan_tolak_ubah_ke_perlu_revisi(): void
    {
        Notification::fake();

        $layananYudisium = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuanYud = Pengajuan::create([
            'nomor_tiket' => 'FRS-2026-000104',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $layananYudisium->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'data_form' => ['total_sks' => 144],
            ],
        ]);

        $nominalYud = app(PembayaranLayananService::class)->nominalPembayaran($pengajuanYud);
        $this->assertSame(500000, $nominalYud);

        $syaratBayar = PersyaratanLayanan::query()
            ->where('layanan_id', $layananYudisium->id)
            ->where('kode_slot', 'like', '%bayar%')
            ->firstOrFail();
        StatusPersyaratanPengajuan::create([
            'pengajuan_id' => $pengajuanYud->id,
            'persyaratan_id' => $syaratBayar->id,
            'status' => StatusPersyaratan::Menunggu,
        ]);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.tolak', $pengajuanYud), [
                'alasan_penolakan' => 'Nominal transfer kurang dari tarif yudisium.',
            ])
            ->assertRedirect();

        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuanYud->fresh()->status);
        Notification::assertSentTo($this->mahasiswaA, PerluRevisi::class);

        $layananGratis = Layanan::query()->where('kode', '09')->firstOrFail();
        $pengajuanGratis = Pengajuan::create([
            'nomor_tiket' => 'FRS-2026-000105',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $layananGratis->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => ['data_form' => []],
        ]);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanGratis), ['nominal_bayar' => 50000])
            ->assertForbidden();
    }

    public function test_shortcut_dasbor_per_peran_menolak_pengguna_tanpa_peran_tersebut(): void
    {
        $this->actingAs($this->mahasiswaA)->get(route('dasbor.super-admin'))->assertForbidden();
        $this->actingAs($this->mahasiswaA)->get(route('dasbor.admin-fakultas'))->assertForbidden();
        $this->actingAs($this->mahasiswaA)->get(route('dasbor.dekan'))->assertForbidden();
        $this->actingAs($this->mahasiswaA)->get(route('dasbor.mahasiswa'))->assertOk();
    }

    public function test_super_admin_tidak_bisa_membatalkan_surat_persetujuan_yudisium_via_dokumen_policy(): void
    {
        $dokumenSpy = Dokumen::create([
            'jenis_dokumen' => Dokumen::JENIS_SURAT_PERSETUJUAN_YUDISIUM,
            'nomor_surat' => '0001/UTS/FRS/SPY/XII/2026',
            'kode_surat' => KodeSurat::SPY,
            'nomor_urut' => 1,
            'tahun' => 2026,
            'tahun_akademik' => 2026,
            'hash_sha256' => hash('sha256', 'spy-uji'),
            'path_berkas' => 'dokumen/spy.pdf',
            'ukuran_bita' => 2048,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Dosen Uji'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);

        $this->assertFalse(Gate::forUser($this->superAdmin)->allows('batalkan', $dokumenSpy));
    }

    public function test_endpoint_legacy_form06_ditolak_dan_yudisium_terkunci_pasca_pa(): void
    {
        $layananYud = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuanDiajukan = Pengajuan::create([
            'nomor_tiket' => 'FRS-2026-000106',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $layananYud->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => ['data_form' => ['nilai_ta' => '3.50']],
        ]);

        PendaftaranYudisium::create([
            'pengajuan_id' => $pengajuanDiajukan->id,
            'dosen_pa_id' => $this->dosen->id,
            'judul_skripsi_id' => 'Judul Resmi Disetujui PA',
            'nilai_ta' => '3.50',
            'tahap' => TahapYudisium::MenungguKaprodi->value,
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Menunggu',
        ]);

        $this->actingAs($this->dosen)
            ->post(route('dasbor.dosen.tugas.pa.form06', $pengajuanDiajukan), ['keputusan' => 'setujui'])
            ->assertForbidden();

        // Admin tidak boleh input kelulusan sebelum Kaprodi menyetujui pada alur modern
        try {
            app(YudisiumService::class)->inputManualKelulusanAdmin($pengajuanDiajukan, $this->adminFakultas, 3.50, 144, '2026-12-20');
            $this->fail('Harusnya ditolak sebelum Kaprodi menyetujui.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kaprodi', $e->errors());
        }

        // Mahasiswa tidak boleh menimpa nilai_ta yang sudah disetujui PA via simpanDraf pada pengajuan draf tahap MenungguKaprodi
        $pengajuanDraf = Pengajuan::create([
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $layananYud->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => ['nilai_ta' => '3.50']],
        ]);
        PendaftaranYudisium::create([
            'pengajuan_id' => $pengajuanDraf->id,
            'dosen_pa_id' => $this->dosen->id,
            'judul_skripsi_id' => 'Judul Resmi Disetujui PA',
            'nilai_ta' => '3.50',
            'tahap' => TahapYudisium::MenungguKaprodi->value,
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Menunggu',
        ]);

        $this->actingAs($this->mahasiswaA)
            ->post(route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $layananYud->slug, 'pengajuan' => $pengajuanDraf->id]), [
                'nilai_ta' => '4.00',
                'judul_skripsi' => 'Judul Palsu Diubah',
            ]);

        $pendaftaranSegar = $pengajuanDraf->fresh()->yudisium;
        $this->assertSame('3.50', $pendaftaranSegar->nilai_ta);
        $this->assertSame('Judul Resmi Disetujui PA', $pendaftaranSegar->judul_skripsi_id);
    }

    public function test_peminjaman_ruangan_policy_multi_ruang_wajib_semua_ruang_dalam_cakupan_kalab(): void
    {
        JabatanDosen::create([
            'dosen_id' => $this->dosen->id,
            'prodi_id' => $this->prodiIf->id,
            'jenis' => JenisJabatan::KepalaLab->value,
            'nama_lab' => 'Lab IF',
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        $ruangLabIf = Ruangan::create([
            'kode' => 'LAB-IF-2',
            'nama' => 'Lab Jaringan IF',
            'jenis' => JenisRuangan::Laboratorium->value,
            'kapasitas' => 30,
            'aktif' => true,
        ]);
        $ruangLabIf->prodis()->attach($this->prodiIf->id);

        $ruangUmum = Ruangan::create([
            'kode' => 'R-KELAS-1',
            'nama' => 'Ruang Kelas 1',
            'jenis' => JenisRuangan::RuangKelas->value,
            'kapasitas' => 40,
            'aktif' => true,
        ]);

        $peminjamanCampur = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-202612-0002',
            'user_id' => $this->mahasiswaA->id,
            'ruangan_id' => $ruangLabIf->id,
            'tanggal_pinjam' => now()->addDay()->toDateString(),
            'tanggal_selesai' => now()->addDay()->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Workshop',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);
        DetailPeminjamanRuangan::create(['peminjaman_ruangan_id' => $peminjamanCampur->id, 'ruangan_id' => $ruangLabIf->id]);
        DetailPeminjamanRuangan::create(['peminjaman_ruangan_id' => $peminjamanCampur->id, 'ruangan_id' => $ruangUmum->id]);

        $this->assertFalse(Gate::forUser($this->dosen)->allows('setujui', $peminjamanCampur));
        $this->assertTrue(Gate::forUser($this->adminFakultas)->allows('setujui', $peminjamanCampur));
    }
}
