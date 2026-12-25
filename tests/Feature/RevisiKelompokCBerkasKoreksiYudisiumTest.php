<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\BerkasProfil;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Notifications\PerluRevisi;
use App\Notifications\YudisiumMenungguKaprodi;
use App\Notifications\YudisiumMenungguPa;
use App\Services\BerkasService;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RevisiKelompokCBerkasKoreksiYudisiumTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodi;

    protected User $mahasiswa;

    protected User $dosenPa;

    protected User $kaprodi;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $superAdmin;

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

        $this->prodi = Prodi::where('kode', 'IF')->firstOrFail();

        $this->mahasiswa = User::factory()->mahasiswa()->create([
            'nama' => 'Budi Santoso',
            'email' => 'budi.c@uts.ac.id',
        ]);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2201010101',
            'angkatan' => '2022',
            'no_wa' => '081234567890',
        ]);

        $this->dosenPa = User::factory()->dosen()->create([
            'nama' => 'Dr. Andi Wijaya, M.T.',
            'email' => 'pa.c@uts.ac.id',
        ]);
        ProfilDosen::create([
            'user_id' => $this->dosenPa->id,
            'nidn' => '0811112222',
            'nip_nidn' => '0811112222',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.T.',
        ]);

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $this->mahasiswa->id,
        ]);

        $this->kaprodi = User::factory()->dosen()->create([
            'nama' => 'Dr. Citra Lestari, M.Kom.',
            'email' => 'kaprodi.c@uts.ac.id',
        ]);
        ProfilDosen::create([
            'user_id' => $this->kaprodi->id,
            'nidn' => '0833334444',
            'nip_nidn' => '0833334444',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.Kom.',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->kaprodi->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodi->id,
            'mulai' => now()->toDateString(),
        ]);

        $this->adminFakultas = User::factory()->adminFakultas()->create([
            'nama' => 'Staf Admin FRS',
        ]);

        $this->dekan = User::factory()->dekan()->create([
            'nama' => 'Muhamad Hidayat, Ph.D.',
        ]);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nama_gelar' => 'Muhamad Hidayat, Ph.D.',
            'nidn' => '0803097102',
            'nip_nidn' => '0803097102',
        ]);

        $this->superAdmin = User::factory()->superAdmin()->create([
            'nama' => 'Super Admin FRS',
        ]);
    }

    protected function buatPdfPalsu(string $nama = 'dokumen.pdf', string $isi = 'Konten PDF Uji'): UploadedFile
    {
        $kontenPdf = "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n% {$isi}\n%%EOF\n";

        return UploadedFile::fake()->createWithContent($nama, $kontenPdf);
    }

    /**
     * Siapkan pengajuan yudisium yang sudah lolos PA & Kaprodi (SPY terbit) dan sudah masuk antrean fakultas.
     *
     * @return array{pengajuan: Pengajuan, pendaftaran: PendaftaranYudisium, spy: Dokumen}
     */
    protected function siapkanYudisiumDiAntreanFakultas(): array
    {
        $layanan = Layanan::where('kode', YudisiumService::KODE_LAYANAN_YUDISIUM)->firstOrFail();
        $pengajuanService = app(PengajuanService::class);
        $yudisiumService = app(YudisiumService::class);
        $berkasService = app(BerkasService::class);

        $pengajuan = $pengajuanService->simpanDraf($this->mahasiswa, $layanan, [
            'judul_skripsi' => 'Rancang Bangun Sistem Informasi Administrasi',
            'judul_skripsi_en' => 'Design of Administrative Information System',
            'nilai_ta' => '4.00',
            'ukuran_toga' => 'L',
            'dosen_pa_id' => $this->dosenPa->id,
        ]);

        $yudisiumService->daftarkanYudisium($pengajuan, [
            'judul_skripsi' => 'Rancang Bangun Sistem Informasi Administrasi',
            'judul_skripsi_en' => 'Design of Administrative Information System',
            'nilai_ta' => '4.00',
            'ukuran_toga' => 'L',
            'dosen_pa_id' => $this->dosenPa->id,
        ], $this->mahasiswa);

        $syaratTranskrip = $yudisiumService->persyaratanTranskripPa($layanan);
        $this->assertNotNull($syaratTranskrip);
        $berkasService->simpanBerkasPengajuan(
            $this->buatPdfPalsu('transkrip.pdf', 'Transkrip Awal'),
            $syaratTranskrip,
            $pengajuan,
            $this->mahasiswa
        );

        $yudisiumService->kirimKePa($pengajuan->fresh(), $this->mahasiswa);

        $yudisiumService->putusPa($pengajuan->fresh(), $this->dosenPa, [
            'ipk_riil' => '3.55',
            'sks_riil' => 144,
            'syarat_tidak_ada_de' => true,
            'syarat_keuangan_lunas' => true,
            'kurikulum_universitas' => true,
            'kurikulum_fakultas' => true,
            'kurikulum_prodi' => true,
            'kurikulum_peminatan' => true,
            'kurikulum_pilihan' => true,
            'kurikulum_pkl_ppl_magang' => true,
        ], true, 'Lengkap sesuai transkrip.');

        $pendaftaran = $yudisiumService->putusKaprodi($pengajuan->fresh(), $this->kaprodi, 'setujui', 'Disahkan Kaprodi.');
        $spy = $pendaftaran->dokumenPersetujuan;
        $this->assertInstanceOf(Dokumen::class, $spy);

        // Lengkapi berkas wajib fakultas lainnya
        $syaratWajib = $layanan->persyaratan()
            ->where('is_active', true)
            ->where('wajib', true)
            ->get();

        foreach ($syaratWajib as $syarat) {
            if (in_array($syarat->kode_slot, [
                YudisiumService::KODE_SLOT_TRANSKRIP_PA,
                YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN,
            ], true)) {
                continue;
            }

            if ($syarat->kondisi_kolom) {
                continue;
            }

            $ext = strtolower(trim(explode(',', (string) $syarat->format_diizinkan)[0] ?? 'pdf'));
            $file = in_array($ext, ['jpg', 'jpeg', 'png'], true)
                ? UploadedFile::fake()->image("{$syarat->kode_slot}.jpg")
                : $this->buatPdfPalsu("{$syarat->kode_slot}.pdf", "Berkas {$syarat->kode_slot}");

            $berkasService->simpanBerkasPengajuan($file, $syarat, $pengajuan, $this->mahasiswa);
        }

        // Masuk antrean fakultas
        $pengajuan->update([
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'TKT-YUD-'.strtoupper(substr(uniqid(), -6)),
            'diproses_oleh' => $this->adminFakultas->id,
            'diproses_pada' => now(),
        ]);

        return [
            'pengajuan' => $pengajuan->fresh(['yudisium.dokumenPersetujuan', 'layanan.persyaratan']),
            'pendaftaran' => $pendaftaran->fresh(),
            'spy' => $spy->fresh(),
        ];
    }

    public function test_admin_fakultas_bisa_ganti_berkas_pengajuan_dan_maksimal_dua_versi_terjaga(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();
        $syarat = $layanan->persyaratan()->where('is_active', true)->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'TKT-06-C1001',
            'snapshot_data' => ['data_form' => ['judul_penelitian' => 'Uji Berkas']],
        ]);

        $berkasLama = app(BerkasService::class)->simpanBerkasPengajuan(
            $this->buatPdfPalsu('scan-lama.pdf', 'Isi Lama'),
            $syarat,
            $pengajuan,
            $this->mahasiswa
        );
        app(BerkasService::class)->tandaiBerkasPengajuanDiajukan($pengajuan);

        StatusPersyaratanPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => StatusPersyaratan::Ditolak,
            'catatan_revisi' => 'Scan buram',
        ]);

        $this->actingAs($this->adminFakultas)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.ganti-berkas', [
                'pengajuan' => $pengajuan->id,
                'persyaratan' => $syarat->id,
            ]), [
                'berkas' => $this->buatPdfPalsu('scan-perbaikan.pdf', 'Isi Baru Admin'),
                'alasan_penggantian' => 'Pemohon membawa scan warna ke loket TU',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-penilaian-berkas')
            ->assertSessionHas('status_berkas');

        $daftarBerkas = Berkas::where('pengajuan_id', $pengajuan->id)
            ->where('persyaratan_id', $syarat->id)
            ->orderBy('versi')
            ->get();

        $this->assertCount(2, $daftarBerkas);
        $this->assertFalse((bool) $daftarBerkas[0]->aktif);
        $this->assertTrue((bool) $daftarBerkas[1]->aktif);
        $this->assertSame(2, (int) $daftarBerkas[1]->versi);
        $this->assertTrue((bool) ($daftarBerkas[1]->metadata['diganti_oleh_staf'] ?? false));

        // Status persyaratan yang sebelumnya Ditolak otomatis kembali ke Menunggu
        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => StatusPersyaratan::Menunggu->value,
        ]);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'ganti_berkas_pengajuan_admin',
            'objek_tipe' => 'pengajuan',
            'objek_id' => (string) $pengajuan->id,
        ]);

        // Mahasiswa tetap berhak melihat berkas yang diganti oleh Admin
        $this->actingAs($this->mahasiswa)
            ->get(route('berkas.lihat', $daftarBerkas[1]->id))
            ->assertOk();
    }

    public function test_ganti_berkas_admin_terkunci_setelah_dokumen_terbit_atau_slot_terkunci(): void
    {
        $data = $this->siapkanYudisiumDiAntreanFakultas();
        $pengajuan = $data['pengajuan'];
        $layanan = $pengajuan->layanan;

        $syaratSpy = $layanan->persyaratan()->where('kode_slot', YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN)->firstOrFail();
        $syaratTranskrip = $layanan->persyaratan()->where('kode_slot', YudisiumService::KODE_SLOT_TRANSKRIP_PA)->firstOrFail();

        // 1. Slot SPY otomatis terkunci (403)
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.ganti-berkas', [
                'pengajuan' => $pengajuan->id,
                'persyaratan' => $syaratSpy->id,
            ]), ['berkas' => $this->buatPdfPalsu('spy-palsu.pdf')])
            ->assertForbidden();

        // 2. Transkrip Nilai yudisium setelah PA/Kaprodi menyetujui terkunci (403)
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.ganti-berkas', [
                'pengajuan' => $pengajuan->id,
                'persyaratan' => $syaratTranskrip->id,
            ]), ['berkas' => $this->buatPdfPalsu('transkrip-palsu.pdf')])
            ->assertForbidden();

        // 3. Dekan & Mahasiswa tidak boleh mengakses endpoint ganti berkas admin (403)
        $syaratBiasa = $layanan->persyaratan()
            ->where('is_active', true)
            ->whereNotIn('kode_slot', [
                YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN,
                YudisiumService::KODE_SLOT_TRANSKRIP_PA,
            ])
            ->firstOrFail();

        $this->actingAs($this->dekan)
            ->post(route('dasbor.admin-fakultas.antrean.ganti-berkas', [
                'pengajuan' => $pengajuan->id,
                'persyaratan' => $syaratBiasa->id,
            ]), ['berkas' => $this->buatPdfPalsu('biasa.pdf')])
            ->assertForbidden();

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.admin-fakultas.antrean.ganti-berkas', [
                'pengajuan' => $pengajuan->id,
                'persyaratan' => $syaratBiasa->id,
            ]), ['berkas' => $this->buatPdfPalsu('biasa.pdf')])
            ->assertForbidden();

        // 4. Setelah status Diterbitkan, slot biasa pun terkunci (403)
        $pengajuan->update(['status' => StatusPengajuan::Diterbitkan]);
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.ganti-berkas', [
                'pengajuan' => $pengajuan->id,
                'persyaratan' => $syaratBiasa->id,
            ]), ['berkas' => $this->buatPdfPalsu('biasa-terlambat.pdf')])
            ->assertForbidden();
    }

    public function test_mahasiswa_bisa_ganti_berkas_saat_diajukan_dan_terkunci_saat_dalam_verifikasi(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();
        $syarat = $layanan->persyaratan()->where('is_active', true)->firstOrFail();

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'TKT-06-C1002',
            'snapshot_data' => ['data_form' => ['judul_penelitian' => 'Uji Mahasiswa']],
        ]);

        app(BerkasService::class)->simpanBerkasPengajuan(
            $this->buatPdfPalsu('awal-mhs.pdf', 'Awal'),
            $syarat,
            $pengajuan,
            $this->mahasiswa
        );
        app(BerkasService::class)->tandaiBerkasPengajuanDiajukan($pengajuan);

        // Saat Diajukan, mahasiswa boleh mengganti berkas
        $this->actingAs($this->mahasiswa)
            ->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan->id,
            ]), [
                'berkas' => $this->buatPdfPalsu('baru-mhs.pdf', 'Pengganti'),
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(2, Berkas::where('pengajuan_id', $pengajuan->id)->where('persyaratan_id', $syarat->id)->count());
        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'aksi' => 'Ganti Berkas Persyaratan',
        ]);

        // Saat sudah masuk Dalam Verifikasi, mahasiswa tidak boleh mengganti berkas secara sepihak
        $pengajuan->update(['status' => StatusPengajuan::DalamVerifikasi]);

        $this->actingAs($this->mahasiswa)
            ->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan->id,
            ]), [
                'berkas' => $this->buatPdfPalsu('terlambat-mhs.pdf', 'Terlambat'),
            ])
            ->assertSessionHasErrors('berkas');
    }

    public function test_pendaftar_menunggu_bisa_ganti_berkas_ktm_dan_super_admin_bisa_ganti_berkas_profil(): void
    {
        $pendaftar = User::factory()->mahasiswa()->create([
            'nama' => 'Pendaftar Baru',
            'status_akun' => StatusAkun::Menunggu->value,
        ]);
        ProfilMahasiswa::factory()->create([
            'user_id' => $pendaftar->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2501010099',
            'angkatan' => '2025',
        ]);

        // 1. Pendaftar berstatus menunggu mengganti berkas KTM-nya sendiri
        $this->actingAs($pendaftar)
            ->post(route('status-akun.ganti-berkas'), [
                'berkas' => $this->buatPdfPalsu('../ktm awal!.pdf', 'KTM Versi 1'),
            ])
            ->assertRedirect(route('status-akun'))
            ->assertSessionHas('status');

        $berkasProfilV1 = BerkasProfil::where('user_id', $pendaftar->id)->latest('id')->first()?->berkas;
        $this->assertNotNull($berkasProfilV1);
        $this->assertSame(JenisBerkas::Ktm, $berkasProfilV1->jenis);
        $this->assertStringNotContainsString('..', $berkasProfilV1->nama_asli);

        // 2. Pengguna berstatus aktif tidak boleh mengakses endpoint ganti berkas registrasi menunggu (403)
        $this->actingAs($this->mahasiswa)
            ->post(route('status-akun.ganti-berkas'), [
                'berkas' => $this->buatPdfPalsu('ktm-aktif.pdf', 'Aktif'),
            ])
            ->assertForbidden();

        // 3. Super Admin mengganti berkas identitas pada halaman verifikasi akun
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.verifikasi-ganti-berkas', $pendaftar->id), [
                'berkas' => $this->buatPdfPalsu('ktm-admin-verif.pdf', 'KTM Versi 2'),
                'alasan' => 'Scan ulang di loket',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        // 4. Super Admin mengganti berkas profil pada halaman kelola akun (tetap terjaga maks 2 versi)
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.ganti-berkas-profil', $pendaftar->id), [
                'berkas' => $this->buatPdfPalsu('ktm-admin-kelola.pdf', 'KTM Versi 3'),
                'alasan' => 'Pembaruan KTM resmi',
            ])
            ->assertRedirect(route('dasbor.super-admin.kelola-akun.detail', $pendaftar->id).'#berkas-profil')
            ->assertSessionHas('status');

        $semuaProfil = BerkasProfil::where('user_id', $pendaftar->id)->with('berkas')->get();
        $this->assertCount(2, $semuaProfil);

        $aktif = $semuaProfil->pluck('berkas')->firstWhere('aktif', true);
        $this->assertNotNull($aktif);
        $this->assertSame(3, (int) $aktif->versi);
        $this->assertSame((int) $this->superAdmin->id, (int) ($aktif->metadata['diganti_oleh_id'] ?? 0));

        // Pemilik akun tetap bisa melihat berkas identitasnya sendiri
        $this->actingAs($pendaftar)
            ->get(route('berkas.lihat', $aktif->id))
            ->assertOk();

        // Halaman detail kelola akun & verifikasi akun tampil normal dengan panel berkas profil
        $this->actingAs($this->superAdmin)
            ->get(route('dasbor.super-admin.kelola-akun.detail', $pendaftar->id))
            ->assertOk()
            ->assertSee('Berkas Bukti Identitas');
    }

    public function test_mahasiswa_tidak_bisa_ubah_data_yudisium_terverifikasi_via_simpan_draf(): void
    {
        $data = $this->siapkanYudisiumDiAntreanFakultas();
        $pengajuan = $data['pengajuan'];
        $pengajuan->update(['status' => StatusPengajuan::PerluRevisi]);

        $pengajuanService = app(PengajuanService::class);
        $pengajuanService->simpanDraf($this->mahasiswa, $pengajuan->layanan, [
            'judul_skripsi' => 'Judul Direkayasa Mahasiswa',
            'nilai_ta' => '3.00',
        ], $pengajuan);

        $dataForm = $pengajuan->fresh()->snapshot_data['data_form'] ?? [];
        $this->assertSame('Rancang Bangun Sistem Informasi Administrasi', $dataForm['judul_skripsi']);
        $this->assertSame('4.00', $dataForm['nilai_ta']);
    }

    public function test_admin_kembalikan_yudisium_ke_kaprodi_membatalkan_spy_lama_dan_kaprodi_bisa_koreksi_nilai_langsung(): void
    {
        $data = $this->siapkanYudisiumDiAntreanFakultas();
        $pengajuan = $data['pengajuan'];
        $spyLama = $data['spy'];
        $tokenUtamaLama = $spyLama->token_qr;
        $tokenPaLama = $data['pendaftaran']->token_qr_pa;
        $tokenKaprodiLama = $data['pendaftaran']->token_qr_kaprodi;

        $this->assertNotNull($tokenPaLama);
        $this->assertNotNull($tokenKaprodiLama);

        // Pastikan QR SPY lama sah sebelum dikembalikan
        $this->get(route('verifikasi', $tokenKaprodiLama))
            ->assertOk()
            ->assertSee('PENGESAHAN KAPRODI SAH');

        // 1. Admin Fakultas mengembalikan pengajuan yudisium ke Kaprodi
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kembalikan-kaprodi', $pengajuan->id), [
                'alasan_pengembalian' => 'IPK Riil pada transkrip seharusnya 3.68 dan SKS Riil 146, bukan 3.55 / 144.',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-yudisium')
            ->assertSessionHas('status_yudisium');

        $pengajuan->refresh();
        $pendaftaran = $pengajuan->yudisium->fresh();
        $spyLama->refresh();

        $this->assertSame(StatusDokumen::Dibatalkan, $spyLama->status);
        $this->assertSame(TahapYudisium::MenungguKaprodi, $pendaftaran->tahap);
        $this->assertSame('Menunggu', $pendaftaran->status_kaprodi);
        $this->assertNull($pendaftaran->dokumen_persetujuan_id);
        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->status);

        // Semua token QR SPY lama langsung terdeteksi DIBATALKAN di halaman verifikasi publik
        $this->get(route('verifikasi', $tokenUtamaLama))
            ->assertOk()
            ->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
        $this->get(route('verifikasi', $tokenPaLama))
            ->assertOk()
            ->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
        $this->get(route('verifikasi', $tokenKaprodiLama))
            ->assertOk()
            ->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');

        // Mahasiswa tidak boleh bypass langsung mengirim ulang ke fakultas selama tahap MenungguKaprodi
        $this->expectExceptionIfBypassed($pengajuan);

        Notification::assertSentTo($this->kaprodi, YudisiumMenungguKaprodi::class);
        Notification::assertSentTo($this->mahasiswa, PerluRevisi::class);

        // 2. Kaprodi membuka halaman verifikasi, mengoreksi IPK Riil / SKS Riil / Nilai TA secara langsung, lalu menyetujui
        $this->actingAs($this->kaprodi)
            ->get(route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan->id))
            ->assertOk()
            ->assertSee('Koreksi Nilai Akademik (Opsional)')
            ->assertSee('Kembalikan ke Dosen PA');

        $this->actingAs($this->kaprodi)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan->id), [
                'keputusan' => 'setujui',
                'konfirmasi_kaprodi' => '1',
                'ipk_riil' => '3.68',
                'sks_riil' => 146,
                'nilai_ta' => 'A-',
                'catatan' => 'Sudah dikoreksi sesuai transkrip resmi prodi.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $pengajuan->refresh();
        $pendaftaran->refresh();
        $spyBaru = $pendaftaran->dokumenPersetujuan;

        $this->assertInstanceOf(Dokumen::class, $spyBaru);
        $this->assertNotSame($spyLama->id, $spyBaru->id);
        $this->assertSame(StatusDokumen::Sah, $spyBaru->status);
        $this->assertSame(TahapYudisium::SiapDiajukan, $pendaftaran->tahap);
        $this->assertSame('3.68', number_format((float) $pendaftaran->ipk_riil, 2, '.', ''));
        $this->assertSame(146, (int) $pendaftaran->sks_riil);
        $this->assertSame('A-', $pendaftaran->nilai_ta);
        $this->assertSame('Istimewa', $pendaftaran->predikat_ta);
        $this->assertSame('A-', $pengajuan->snapshot_data['data_form']['nilai_ta'] ?? null);

        // Karena pengajuan sudah memiliki tiket fakultas dan tanpa berkas ditolak, otomatis kembali ke antrean Diajukan
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->status);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'koreksi_nilai_yudisium_kaprodi',
            'objek_tipe' => 'pengajuan',
            'objek_id' => (string) $pengajuan->id,
        ]);

        // QR SPY baru sah, sedangkan QR SPY lama tetap dibatalkan!
        $this->get(route('verifikasi', $pendaftaran->token_qr_kaprodi))
            ->assertOk()
            ->assertSee('PENGESAHAN KAPRODI SAH');
        $this->get(route('verifikasi', $tokenKaprodiLama))
            ->assertOk()
            ->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
    }

    protected function expectExceptionIfBypassed(Pengajuan $pengajuan): void
    {
        try {
            app(PengajuanService::class)->ajukan($pengajuan->fresh());
            $this->fail('Mahasiswa seharusnya tidak bisa mengirim ulang ke fakultas saat tahap MenungguKaprodi.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tahap_yudisium', $e->errors());
        }
    }

    public function test_kaprodi_bisa_kembalikan_yudisium_ke_dosen_pa_untuk_pemeriksaan_ulang(): void
    {
        $data = $this->siapkanYudisiumDiAntreanFakultas();
        $pengajuan = $data['pengajuan'];

        app(YudisiumService::class)->kembalikanKeKaprodi(
            $pengajuan,
            $this->adminFakultas,
            'Perlu pengecekan ulang SKS transkrip bersama Dosen PA.'
        );

        Notification::fake();

        // Kaprodi mengembalikan ke Dosen PA
        $this->actingAs($this->kaprodi)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan->id), [
                'keputusan' => 'kembalikan_pa',
                'catatan' => 'Mohon Dosen PA cek ulang IPK dan total SKS pada transkrip.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $pendaftaran = $pengajuan->yudisium->fresh();
        $this->assertSame(TahapYudisium::VerifikasiPa, $pendaftaran->tahap);
        $this->assertSame('Menunggu', $pendaftaran->status_pa);
        $this->assertNull($pendaftaran->token_qr_pa);

        Notification::assertSentTo($this->dosenPa, YudisiumMenungguPa::class);

        // Dosen PA memverifikasi ulang dengan angka yang benar
        $this->actingAs($this->dosenPa)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan->id), [
                'keputusan' => 'setujui',
                'ipk_riil' => '3.72',
                'sks_riil' => 148,
                'syarat_tidak_ada_de' => '1',
                'syarat_keuangan_lunas' => '1',
                'kurikulum_universitas' => '1',
                'kurikulum_fakultas' => '1',
                'kurikulum_prodi' => '1',
                'kurikulum_peminatan' => '1',
                'kurikulum_pilihan' => '1',
                'kurikulum_pkl_ppl_magang' => '1',
            ])
            ->assertRedirect();

        $pendaftaran->refresh();
        $this->assertSame(TahapYudisium::MenungguKaprodi, $pendaftaran->tahap);
        $this->assertSame('3.72', number_format((float) $pendaftaran->ipk_riil, 2, '.', ''));
        $this->assertSame(148, (int) $pendaftaran->sks_riil);
    }

    public function test_kembalikan_ke_kaprodi_ditolak_jika_skl_sudah_terbit_atau_peran_tidak_berwenang(): void
    {
        $data = $this->siapkanYudisiumDiAntreanFakultas();
        $pengajuan = $data['pengajuan'];

        // Mahasiswa dan Dosen tidak berwenang (403)
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kembalikan-kaprodi', $pengajuan->id), [
                'alasan_pengembalian' => 'Coba akses mahasiswa',
            ])
            ->assertForbidden();

        $this->actingAs($this->dosenPa)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kembalikan-kaprodi', $pengajuan->id), [
                'alasan_pengembalian' => 'Coba akses dosen PA',
            ])
            ->assertForbidden();

        // Terbitkan SKL resmi, lalu pastikan pengembalian ke Kaprodi ditolak
        app(YudisiumService::class)->simpanDanTerbitkanSkl(
            $pengajuan->fresh(),
            $this->adminFakultas,
            3.65,
            144,
            now()->format('Y-m-d'),
            app(PenerbitanService::class)
        );

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kembalikan-kaprodi', $pengajuan->id), [
                'alasan_pengembalian' => 'Coba kembalikan setelah SKL terbit',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame(StatusDokumen::Sah, $data['spy']->fresh()->status);
    }
}
