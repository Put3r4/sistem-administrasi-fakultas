<?php

namespace Tests\Feature;

use App\Enums\KodeSurat;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\CutiMahasiswa;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\CutiMahasiswaService;
use App\Services\PengajuanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlurCutiDanAktifKembaliTtdLuarTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodiIf;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $mahasiswa;

    protected Layanan $layanan10;

    protected Layanan $layanan11;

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

        $this->adminFakultas = User::factory()->adminFakultas()->create(['name' => 'Admin Fakultas Cuti']);
        $this->dekan = User::factory()->dekan()->create(['name' => 'Muhamad Hidayat, Ph.D']);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nip_nidn' => '0803097102',
            'no_wa' => '081234560100',
        ]);

        $this->mahasiswa = User::factory()->mahasiswa()->create([
            'name' => 'Raka Pratama Putra',
            'email' => 'raka.ttdluar@mhs.uts.ac.id',
        ]);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => '2301010123',
            'angkatan' => '2023',
            'alamat' => 'Jl. Raya Olat Maras, Sumbawa',
            'no_wa' => '081234560123',
        ]);

        PeriodeAkademik::query()->updateOrCreate(
            ['nama' => 'Semester Ganjil 2026/2027'],
            [
                'tahun_mulai' => 2026,
                'tahun_selesai' => 2027,
                'semester' => 'Ganjil',
                'tanggal_mulai' => now()->subMonth(),
                'tanggal_selesai' => now()->addMonths(5),
                'is_active' => true,
            ]
        );

        $this->layanan10 = Layanan::where('kode', '10')->firstOrFail();
        $this->layanan10->update(['is_active' => true]);

        $this->layanan11 = Layanan::where('kode', '11')->firstOrFail();
        $this->layanan11->update(['is_active' => true]);
    }

    public function test_alur_penuh_cuti_akademik_empat_langkah_otomatisasi_riwayat_dan_sinkronisasi_akhir(): void
    {
        // 1. Halaman formulir menampilkan stepper 4 langkah, otomatisasi riwayat cuti, dan tidak meminta scan formulir TTD di awal
        $halamanBuat = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan10->slug));

        $halamanBuat->assertOk();
        $halamanBuat->assertSee('Kirim Persetujuan');
        $halamanBuat->assertSee('Tahap Unggah Berkas Awal');
        $halamanBuat->assertSee('Terverifikasi Otomatis dari Sistem');
        $halamanBuat->assertSee('Belum Pernah Mengambil Cuti Akademik');
        $halamanBuat->assertDontSee('Formulir cuti bertanda tangan orang tua atau wali (scan)');

        // 2. Mahasiswa unggah syarat awal wajib saja (tanpa cuti_formulir_ttd dan tanpa cuti_ket_fakultas)
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $syaratAwalWajib = $this->layanan10->persyaratan()
            ->where('is_active', true)
            ->where('wajib', true)
            ->where('tahap_unggah', 'awal')
            ->get();
        $this->assertFalse($syaratAwalWajib->contains('kode_slot', 'cuti_formulir_ttd'));

        foreach ($syaratAwalWajib as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 180, 'application/pdf')])
                ->assertSessionHasNoErrors();
        }

        // 3. Ajukan permohonan -> QR Pemohon dibuat otomatis & riwayat cuti otomatis tercatat di snapshot
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'sks_lulus' => 76,
            'ipk' => '3.55',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026',
            'alasan_cuti' => 'Alasan pribadi rahasia keluarga yang tidak boleh tampil publik.',
        ])->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertSame('disahkan', $pengajuan->snapshot_data['pengesahan_ttd_luar']['pemohon']['status'] ?? null);
        $this->assertNotEmpty($pengajuan->snapshot_data['pengesahan_ttd_luar']['pemohon']['token_qr'] ?? null);
        $this->assertArrayNotHasKey('dosen_pa', $pengajuan->snapshot_data['pengesahan_ttd_luar'] ?? []);
        $this->assertArrayNotHasKey('kaprodi', $pengajuan->snapshot_data['pengesahan_ttd_luar'] ?? []);
        $this->assertFalse((bool) ($pengajuan->snapshot_data['riwayat_cuti_sistem']['pernah_cuti'] ?? true));

        // 4. Halaman detail antrean menampilkan riwayat cuti terverifikasi sistem & tidak menampilkan pengesahan PA/Kaprodi
        $halamanAdmin = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $halamanAdmin->assertOk();
        $halamanAdmin->assertSee('Riwayat Cuti Akademik Terverifikasi Sistem');
        $halamanAdmin->assertSee('Belum Pernah Mengambil Cuti Akademik');
        $halamanAdmin->assertDontSee('Sahkan a.n. Dosen PA');
        $halamanAdmin->assertDontSee('Sahkan a.n. Kaprodi');

        // 5. Admin Fakultas langsung menyetujui (tanpa menunggu PA/Kaprodi) -> MenungguTtdLuar + dokumen provisional + kwitansi CT
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $pengajuan->refresh()->load(['dokumenTerbitAktif', 'dokumenKwitansi']);
        $this->assertSame(StatusPengajuan::MenungguTtdLuar, $pengajuan->status);
        $this->assertNotNull($pengajuan->batas_ttd_luar_pada);
        $this->assertNotNull($pengajuan->dokumenKwitansi);
        $this->assertSame(KodeSurat::CT, $pengajuan->dokumenKwitansi->kode_surat);

        $dokumen = $pengajuan->dokumenTerbitAktif;
        $this->assertNotNull($dokumen);
        $this->assertSame(StatusDokumen::MenungguPengesahanLuar, $dokumen->status);
        $this->assertStringStartsWith('CTI-', (string) $dokumen->kode_kontrol);

        // Pastikan PDF resmi tepat 1 halaman A4 dan memuat QR Dekan + QR Pemohon + Kode Kontrol
        $pdfBinary = Storage::disk('local')->get($dokumen->path_berkas);
        $this->assertIsString($pdfBinary);
        $this->assertSame(1, $this->hitungHalamanPdf($pdfBinary));
        $this->assertGreaterThanOrEqual(3, $this->hitungGambarPdf($pdfBinary), 'PDF Cuti harus memuat kop surat, QR Dekan, dan QR Pemohon.');

        // Status cuti mahasiswa BELUM boleh tercatat aktif sebelum TTD Orang Tua/Wali dikonfirmasi,
        // namun pengajuan ganda pada periode berjalan tetap diblokir.
        $cutiService = app(CutiMahasiswaService::class);
        $this->assertFalse($cutiService->sedangCuti($this->mahasiswa));
        $this->assertDatabaseCount('cuti_mahasiswa', 0);
        $this->assertNotNull($cutiService->adaCutiPadaPeriode($this->mahasiswa->id, 'Ganjil', '2026/2027'));

        // Verifikasi QR publik berstatus kuning (provisional) dan menyembunyikan alasan_cuti
        $verifProvisional = $this->get(route('verifikasi', $dokumen->token_qr));
        $verifProvisional->assertOk();
        $verifProvisional->assertSee('PERSETUJUAN FAKULTAS TERVERIFIKASI');
        $verifProvisional->assertSee((string) $dokumen->kode_kontrol);
        $verifProvisional->assertSee('1 Semester');
        $verifProvisional->assertSee('2026/2027');
        $verifProvisional->assertSee('Orang Tua / Wali Mahasiswa');
        $verifProvisional->assertDontSee('Alasan pribadi rahasia keluarga');

        // Verifikasi QR token Pemohon juga dikenali publik
        $tokenPemohon = (string) $pengajuan->snapshot_data['pengesahan_ttd_luar']['pemohon']['token_qr'];
        $this->get(route('verifikasi', $tokenPemohon))
            ->assertOk()
            ->assertSee('Mahasiswa Pemohon');

        // 6. Mahasiswa mengunduh PDF provisional & mengunggah scan bertanda tangan Orang Tua/Wali
        $this->actingAs($this->mahasiswa)
            ->get(route('dokumen.unduh', $dokumen->id))
            ->assertOk();

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-persetujuan', $pengajuan->id), [
                'berkas' => UploadedFile::fake()->create('scan_cuti_ortu_v1.pdf', 320, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPengajuan::MenungguKonfirmasiAkhir, $pengajuan->fresh()->status);

        // 7. Admin meminta unggah ulang scan (nomor surat & token QR tetap sama)
        $nomorSuratAsli = $dokumen->nomor_surat;
        $tokenQrAsli = $dokumen->token_qr;

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.ttd-luar.unggah-ulang-scan', $pengajuan->id), [
                'catatan_revisi_scan' => 'Kolom tanda tangan Orang Tua/Wali masih sedikit terpotong.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPengajuan::MenungguTtdLuar, $pengajuan->fresh()->status);
        $this->assertSame($nomorSuratAsli, $dokumen->fresh()->nomor_surat);
        $this->assertSame($tokenQrAsli, $dokumen->fresh()->token_qr);

        // 8. Mahasiswa unggah ulang scan perbaikan -> Admin konfirmasi selesai
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-persetujuan', $pengajuan->id), [
                'berkas' => UploadedFile::fake()->create('scan_cuti_ortu_v2.pdf', 350, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.ttd-luar.konfirmasi-selesai', $pengajuan->id), [
                'cek_kode_kontrol' => 1,
                'cek_data_identitas' => 1,
                'cek_paraf_lengkap' => 1,
                'cek_keterbacaan' => 1,
                'catatan_konfirmasi' => 'Tanda tangan Orang Tua/Wali lengkap dan kode kontrol cocok.',
            ])
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $dokumen->refresh();
        $this->assertSame(StatusPengajuan::Selesai, $pengajuan->status);
        $this->assertSame(StatusDokumen::Sah, $dokumen->status);

        // Setelah konfirmasi akhir selesai, CutiMahasiswa resmi tercatat berlangsung
        $this->assertTrue($cutiService->sedangCuti($this->mahasiswa));
        $this->assertDatabaseHas('cuti_mahasiswa', [
            'user_id' => $this->mahasiswa->id,
            'pengajuan_id' => $pengajuan->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
        ]);

        // Verifikasi QR publik berubah menjadi hijau (Sah Final) dan tetap menyembunyikan alasan_cuti
        $verifFinal = $this->get(route('verifikasi', $dokumen->token_qr));
        $verifFinal->assertOk();
        $verifFinal->assertSee('DOKUMEN RESMI, SAH &amp; LENGKAP', false);
        $verifFinal->assertSee('Terkonfirmasi Lengkap');
        $verifFinal->assertDontSee('Alasan pribadi rahasia keluarga');
    }

    public function test_alur_penuh_aktif_kuliah_kembali_empat_langkah_menutup_cuti_saat_konfirmasi_akhir(): void
    {
        // Prasyarat: mahasiswa sedang cuti resmi
        $catatanCuti = CutiMahasiswa::create([
            'user_id' => $this->mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
            'tahun_akademik_aktif' => '2026/2027',
            'dicatat_oleh' => $this->adminFakultas->id,
            'dimulai_pada' => now()->subMonths(2),
        ]);

        // 1. Halaman formulir Aktif Kembali menampilkan stepper 4 langkah & tidak meminta aktif_formulir_ttd di awal
        $halamanBuat = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan11->slug));

        $halamanBuat->assertOk();
        $halamanBuat->assertSee('Kirim Persetujuan');
        $halamanBuat->assertSee('Terisi Otomatis dari Sistem');
        $halamanBuat->assertDontSee('Formulir bertanda tangan orang tua atau wali (scan)');

        // 2. Mahasiswa kirim pengajuan Aktif Kembali tanpa unggah aktif_formulir_ttd
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan11->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan11->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'kategori_pemohon' => 'Cuti Resmi',
            'nomor_surat_cuti' => '0012/UTS/FRS/FCA/IX/2026',
            'semester_aktif' => 'Genap',
            'tahun_akademik_aktif' => '2026',
            'alasan_pengaktifan' => 'Keterangan pribadi rahasia kesiapan studi mahasiswa.',
        ])->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertSame('disahkan', $pengajuan->snapshot_data['pengesahan_ttd_luar']['pemohon']['status'] ?? null);

        // 3. Dekan menyetujui langsung -> MenungguTtdLuar + PDF AKT-... 1 halaman A4, cuti BELUM ditutup
        $this->actingAs($this->dekan)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $pengajuan->refresh()->load('dokumenTerbitAktif');
        $this->assertSame(StatusPengajuan::MenungguTtdLuar, $pengajuan->status);
        $dokumen = $pengajuan->dokumenTerbitAktif;
        $this->assertNotNull($dokumen);
        $this->assertSame(StatusDokumen::MenungguPengesahanLuar, $dokumen->status);
        $this->assertStringStartsWith('AKT-', (string) $dokumen->kode_kontrol);

        $pdfBinary = Storage::disk('local')->get($dokumen->path_berkas);
        $this->assertIsString($pdfBinary);
        $this->assertSame(1, $this->hitungHalamanPdf($pdfBinary));
        $this->assertGreaterThanOrEqual(3, $this->hitungGambarPdf($pdfBinary));

        // Cuti masih berlangsung sebelum TTD Orang Tua/Wali dikonfirmasi selesai
        $this->assertSame(CutiMahasiswa::STATUS_BERLANGSUNG, $catatanCuti->fresh()->status);
        $this->assertTrue(app(CutiMahasiswaService::class)->sedangCuti($this->mahasiswa));

        // 4. Mahasiswa unggah scan bertanda tangan Orang Tua/Wali -> Admin konfirmasi selesai
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-persetujuan', $pengajuan->id), [
                'berkas' => UploadedFile::fake()->create('scan_aktif_ortu.pdf', 300, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPengajuan::MenungguKonfirmasiAkhir, $pengajuan->fresh()->status);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.ttd-luar.konfirmasi-selesai', $pengajuan->id), [
                'cek_kode_kontrol' => 1,
                'cek_data_identitas' => 1,
                'cek_paraf_lengkap' => 1,
                'cek_keterbacaan' => 1,
            ])
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $dokumen->refresh();
        $this->assertSame(StatusPengajuan::Selesai, $pengajuan->status);
        $this->assertSame(StatusDokumen::Sah, $dokumen->status);

        // Setelah konfirmasi selesai, cuti sebelumnya ditutup & catatan aktif kembali dibuat
        $this->assertSame(CutiMahasiswa::STATUS_SELESAI, $catatanCuti->fresh()->status);
        $this->assertFalse(app(CutiMahasiswaService::class)->sedangCuti($this->mahasiswa));
        $this->assertDatabaseHas('cuti_mahasiswa', [
            'user_id' => $this->mahasiswa->id,
            'pengajuan_id' => $pengajuan->id,
            'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
            'status' => CutiMahasiswa::STATUS_SELESAI,
            'tahun_akademik_aktif' => '2026/2027',
        ]);

        // Verifikasi QR publik final menyembunyikan alasan_pengaktifan
        $this->get(route('verifikasi', $dokumen->token_qr))
            ->assertOk()
            ->assertSee('DOKUMEN RESMI, SAH &amp; LENGKAP', false)
            ->assertSee((string) $dokumen->kode_kontrol)
            ->assertDontSee('Keterangan pribadi rahasia kesiapan studi');
    }

    public function test_cuti_kedaluwarsa_30_hari_tidak_mengubah_status_cuti_dan_membebaskan_kuota(): void
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan10->persyaratan()->where('wajib', true)->where('tahap_unggah', 'awal')->get() as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 150, 'application/pdf')]);
        }

        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'sks_lulus' => 70,
            'ipk' => '3.40',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026',
            'alasan_cuti' => 'Pengujian kedaluwarsa otomatis 30 hari.',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $pengajuan->refresh()->load('dokumenTerbitAktif');
        $dokumen = $pengajuan->dokumenTerbitAktif;
        $this->assertNotNull($dokumen);

        // Selama Menunggu TTD Luar, kuota terpakai proses = 1
        $kuotaSaatProses = app(PengajuanService::class)->ringkasanKuotaCuti($this->mahasiswa, $this->layanan10);
        $this->assertSame(1, $kuotaSaatProses['terpakai_proses']);
        $this->assertSame(0, $kuotaSaatProses['terpakai_disetujui']);

        // Lewati batas SLA 30 hari dan jalankan command pembersihan
        $pengajuan->update(['batas_ttd_luar_pada' => now()->subDay()]);
        $this->artisan('frs:periksa-kedaluwarsa-ttd-luar')->assertSuccessful();

        $pengajuan->refresh();
        $dokumen->refresh();
        $this->assertSame(StatusPengajuan::Dibatalkan, $pengajuan->status);
        $this->assertSame(StatusDokumen::Dibatalkan, $dokumen->status);
        $this->assertDatabaseCount('cuti_mahasiswa', 0);
        $this->assertFalse(app(CutiMahasiswaService::class)->sedangCuti($this->mahasiswa));

        // Kuota kembali 0 terpakai sehingga mahasiswa tidak terkunci permanen
        $kuotaSetelahBatal = app(PengajuanService::class)->ringkasanKuotaCuti($this->mahasiswa, $this->layanan10);
        $this->assertSame(0, $kuotaSetelahBatal['total_terpakai']);

        // Pemindaian QR publik menampilkan status MERAH (Dicabut/Dibatalkan)
        $this->get(route('verifikasi', $dokumen->token_qr))
            ->assertOk()
            ->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
    }

    private function hitungHalamanPdf(string $pdf): int
    {
        preg_match_all('/\/Type\s*\/Page(?!s)/', $pdf, $halaman);

        return count($halaman[0]);
    }

    private function hitungGambarPdf(string $pdf): int
    {
        preg_match_all('/\/Subtype\s*\/Image\b/', $pdf, $gambar);

        return count($gambar[0]);
    }
}
