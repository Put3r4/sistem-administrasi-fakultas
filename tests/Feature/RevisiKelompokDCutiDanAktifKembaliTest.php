<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\KategoriTagihan;
use App\Enums\KodeSurat;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\Berkas;
use App\Models\CutiMahasiswa;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Notifications\PerluRevisi;
use App\Notifications\TagihanDiterbitkan;
use App\Services\BerkasService;
use App\Services\CutiMahasiswaService;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RevisiKelompokDCutiDanAktifKembaliTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodi;

    protected PeriodeAkademik $periode;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected Layanan $layananCuti;

    protected Layanan $layananAktif;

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
        $this->periode = PeriodeAkademik::aktif() ?? PeriodeAkademik::firstOrFail();

        $this->superAdmin = User::factory()->superAdmin()->create(['nama' => 'Super Admin Cuti']);
        $this->adminFakultas = User::factory()->adminFakultas()->create(['nama' => 'Admin Fakultas Cuti']);

        $this->mahasiswa = User::factory()->mahasiswa()->create([
            'nama' => 'Andi Pratama',
            'email' => 'andi.cuti@uts.ac.id',
        ]);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2301010202',
            'angkatan' => '2023',
            'no_wa' => '081234560001',
        ]);

        $this->layananCuti = Layanan::where('kode', '10')->firstOrFail();
        $this->layananAktif = Layanan::where('kode', '11')->firstOrFail();
    }

    protected function buatPdfPalsu(string $nama = 'dokumen.pdf', string $isi = 'Konten PDF Uji'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $nama,
            "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\n% {$isi}\n%%EOF\n"
        );
    }

    protected function lengkapiBerkasWajibLayanan(Pengajuan $pengajuan, Layanan $layanan, array $kecualiSlot = []): void
    {
        $berkasService = app(BerkasService::class);
        $syaratWajib = $layanan->persyaratan()
            ->where('is_active', true)
            ->where('wajib', true)
            ->get();

        foreach ($syaratWajib as $syarat) {
            if (in_array($syarat->kode_slot, $kecualiSlot, true)) {
                continue;
            }
            $berkasService->simpanBerkasPengajuan(
                $this->buatPdfPalsu("{$syarat->kode_slot}.pdf", "Berkas {$syarat->kode_slot}"),
                $syarat,
                $pengajuan,
                $this->mahasiswa
            );
        }
    }

    public function test_catat_manual_aktif_kembali_ditolak_jika_mahasiswa_tidak_sedang_cuti_dan_berhasil_jika_sedang_cuti(): void
    {
        // 1. Mahasiswa belum sedang cuti -> ditolak
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $this->mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
                'tahun_akademik_aktif' => '2026/2027',
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('cuti_mahasiswa', 0);

        // 2. Catat cuti berlangsung, lalu catat aktif kembali -> berhasil dan menutup cuti berlangsung
        app(CutiMahasiswaService::class)->catatManual([
            'user_id' => $this->mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
        ], $this->adminFakultas);

        $this->assertTrue(app(CutiMahasiswaService::class)->sedangCuti($this->mahasiswa));

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $this->mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
                'tahun_akademik_aktif' => '2026/2027',
                'alasan' => 'Sudah melunasi daftar ulang semester Genap.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertFalse(app(CutiMahasiswaService::class)->sedangCuti($this->mahasiswa));
        $this->assertDatabaseHas('cuti_mahasiswa', [
            'user_id' => $this->mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'status' => CutiMahasiswa::STATUS_SELESAI,
        ]);
        $this->assertDatabaseHas('cuti_mahasiswa', [
            'user_id' => $this->mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
            'status' => CutiMahasiswa::STATUS_SELESAI,
        ]);
    }

    public function test_blokir_cuti_ganda_pada_periode_yang_sama_dan_saat_pengajuan_cuti_masih_diproses(): void
    {
        $pengajuanService = app(PengajuanService::class);
        $cutiService = app(CutiMahasiswaService::class);

        // 1. Pengajuan cuti pertama masih Diajukan -> pengajuan cuti kedua & pencatatan manual ditolak
        Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananCuti->id,
            'periode_id' => $this->periode->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'FRS-2026-000101',
            'snapshot_data' => [
                'data_form' => [
                    'semester_mulai' => 'Ganjil',
                    'tahun_akademik_mulai' => '2026/2027',
                    'durasi_semester' => '1 Semester',
                ],
            ],
        ]);

        $drafKedua = $pengajuanService->simpanDraf($this->mahasiswa, $this->layananCuti, [
            'sks_lulus' => 84,
            'ipk' => '3.45',
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => '1 Semester',
            'alasan_cuti' => 'Alasan uji duplikat',
        ]);
        $this->lengkapiBerkasWajibLayanan($drafKedua, $this->layananCuti);

        try {
            $pengajuanService->ajukan($drafKedua->fresh());
            $this->fail('Pengajuan cuti kedua saat pengajuan pertama masih diproses seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tahun_akademik_mulai', $e->errors());
        }

        // Pencatatan manual juga ditolak saat ada pengajuan Layanan 10 dalam antrean
        try {
            $cutiService->catatManual([
                'user_id' => $this->mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
                'semester_mulai' => 'Genap',
                'tahun_akademik_mulai' => '2026/2027',
                'durasi_semester' => 1,
            ], $this->adminFakultas);
            $this->fail('Pencatatan manual cuti seharusnya ditolak saat ada pengajuan Layanan 10 yang masih diproses.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tahun_akademik_mulai', $e->errors());
        }

        // 2. Hapus antrean lama, lalu buat cuti Ganjil 2026/2027 yang sudah selesai via Aktif Kembali.
        // Cuti baru pada periode SAMA (Ganjil 2026/2027) wajib ditolak; periode BERBEDA (Genap 2026/2027) diizinkan.
        Pengajuan::where('nomor_tiket', 'FRS-2026-000101')->delete();

        $cutiService->catatManual([
            'user_id' => $this->mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
        ], $this->adminFakultas);
        $cutiService->catatManual([
            'user_id' => $this->mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
            'tahun_akademik_aktif' => '2026/2027',
        ], $this->adminFakultas);

        try {
            $pengajuanService->ajukan($drafKedua->fresh(), [
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2026/2027',
            ]);
            $this->fail('Cuti pada periode Ganjil 2026/2027 yang sudah pernah diambil seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tahun_akademik_mulai', $e->errors());
        }

        // Periode berbeda (Genap 2026/2027) lolos!
        $pengajuanBaru = $pengajuanService->ajukan($drafKedua->fresh(), [
            'semester_mulai' => 'Genap',
            'tahun_akademik_mulai' => '2026/2027',
        ]);
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuanBaru->status);
    }

    public function test_aktif_kembali_tanpa_biaya_fakultas_dan_tolak_bayar_cuti_kembalikan_ke_perlu_revisi(): void
    {
        // 1. Slot pembayaran Aktif Kembali dinonaktifkan
        $slotBayarAktif = PersyaratanLayanan::where('kode_slot', 'aktif_bukti_bayar_spp')->first();
        $this->assertNotNull($slotBayarAktif);
        $this->assertFalse((bool) $slotBayarAktif->is_active);
        $this->assertFalse((bool) $slotBayarAktif->wajib);

        // Pengajuan Aktif Kembali baru TIDAK masuk antrean Pembayaran Fakultas & endpoint verifikasi mengembalikan 403
        $pengajuanAktif = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananAktif->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'FRS-2026-AKT01',
            'snapshot_data' => ['data_form' => ['kategori_pemohon' => 'Cuti Resmi']],
        ]);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran'))
            ->assertOk()
            ->assertDontSee('FRS-2026-AKT01')
            ->assertDontSee('Aktif Kuliah Kembali (SPP)');

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.verifikasi', $pengajuanAktif->id), [
                'nominal_bayar' => 500000,
            ])
            ->assertForbidden();

        // 2. Tolak pembayaran pada Cuti Akademik (Layanan 10) -> status menjadi PerluRevisi & mahasiswa ternotifikasi
        $pengajuanCuti = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananCuti->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-CUTI01',
            'snapshot_data' => ['data_form' => ['durasi_semester' => '1 Semester']],
        ]);
        $syaratBayarCuti = $this->layananCuti->persyaratan()->where('kode_slot', 'cuti_bukti_bayar_25')->firstOrFail();
        app(BerkasService::class)->simpanBerkasPengajuan(
            $this->buatPdfPalsu('bukti-bayar-cuti.pdf', 'Resi Buram'),
            $syaratBayarCuti,
            $pengajuanCuti,
            $this->mahasiswa
        );

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.tolak', $pengajuanCuti->id), [
                'alasan_penolakan' => 'Resi transfer terpotong dan nominal tidak terbaca.',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuanCuti->fresh()->status);
        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuanCuti->id,
            'persyaratan_id' => $syaratBayarCuti->id,
            'status' => StatusPersyaratan::Ditolak->value,
        ]);
        Notification::assertSentTo($this->mahasiswa, PerluRevisi::class);

        // Setelah dokumen terbit, tolak pembayaran diblokir (403)
        $pengajuanCuti->update(['status' => StatusPengajuan::Diterbitkan]);
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.pembayaran.tolak', $pengajuanCuti->id), [
                'alasan_penolakan' => 'Coba tolak setelah terbit',
            ])
            ->assertForbidden();
    }

    public function test_dicutikan_kampus_otomatis_terbitkan_tagihan_biaya_cuti_dan_bisa_dibayar_tanpa_krs(): void
    {
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $this->mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2026/2027',
                'durasi_semester' => 1,
                'nominal_biaya_cuti' => '625.000',
                'berkas_sk' => $this->buatPdfPalsu('sk-dicutikan-kampus.pdf', 'SK Resmi Kampus'),
                'alasan' => 'Tidak melakukan herregistrasi tepat waktu.',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $catatan = CutiMahasiswa::with(['berkasSk', 'tagihanMahasiswa.tagihan'])
            ->where('user_id', $this->mahasiswa->id)
            ->firstOrFail();

        $this->assertSame(CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS, $catatan->jenis);
        $this->assertNotNull($catatan->berkasSk);
        $this->assertNotNull($catatan->tagihanMahasiswa);

        /** @var TagihanMahasiswa $tm */
        $tm = $catatan->tagihanMahasiswa;
        $this->assertSame(KategoriTagihan::Cuti, $tm->tagihan->kategori);
        $this->assertSame(625000, (int) $tm->nominal_total);
        $this->assertSame(StatusTagihanMahasiswa::BelumLunas, $tm->status);
        Notification::assertSentTo($this->mahasiswa, TagihanDiterbitkan::class);

        // Mahasiswa melihat halaman tagihan cuti (tanpa input KRS) dan membayar hanya dengan bukti transfer
        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.tagihan.show', $tm))
            ->assertOk()
            ->assertDontSee('name="berkas_krs"', false);

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.tagihan.bayar', $tm), [
                'tanggal_transfer' => now('Asia/Makassar')->toDateString(),
                'berkas_bukti_transfer' => $this->buatPdfPalsu('transfer-cuti.pdf', 'Transfer 625000'),
            ])
            ->assertRedirect(route('dasbor.mahasiswa.tagihan.show', $tm))
            ->assertSessionHas('status');

        $tm->refresh();
        $this->assertSame(StatusTagihanMahasiswa::MenungguVerifikasi, $tm->status);
        $this->assertNull($tm->berkas_krs_id);
        $this->assertNotNull($tm->berkas_bukti_transfer_id);

        // Admin memverifikasi tagihan cuti -> kwitansi terbit dengan KodeSurat::CT (Kategori Keuangan)
        $dokumenKwitansi = app(PenerbitanService::class)->terbitkanKwitansiTagihan($tm, $this->adminFakultas);
        $this->assertSame(KodeSurat::CT, $dokumenKwitansi->kode_surat);
        $this->assertSame(KategoriNomorSurat::Keuangan, $dokumenKwitansi->kategori_nomor);
        $this->assertSame(StatusTagihanMahasiswa::Lunas, $tm->fresh()->status);
    }

    public function test_otomatisasi_bukti_cuti_resmi_masuk_langsung_di_layanan_aktif_kembali_dan_cuti_berikutnya(): void
    {
        $cutiService = app(CutiMahasiswaService::class);
        $pengajuanService = app(PengajuanService::class);

        // Skenario 1: Mahasiswa dicutikan kampus dengan SK PDF resmi -> otomatis masuk pada Layanan 11 (Aktif Kembali)
        $catatanKampus = $cutiService->catatManual([
            'user_id' => $this->mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
            'berkas_sk' => $this->buatPdfPalsu('sk-cuti-kampus-resmi.pdf', 'SK Kampus 2026'),
            'alasan' => 'Dicutikan kampus',
        ], $this->adminFakultas);

        $this->assertNotNull($catatanKampus->berkas_sk_id);

        // Halaman formulir Aktif Kembali menampilkan badge otomatis & tidak menampilkan slot pembayaran fakultas
        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layananAktif->slug))
            ->assertOk()
            ->assertSee('Terisi Otomatis dari Sistem')
            ->assertDontSee('Bukti Pembayaran SPP Daftar Ulang Semester Baru');

        // Mahasiswa mengajukan Layanan 11 dengan kategori Cuti Resmi tanpa unggah manual aktif_surat_cuti
        $drafAktif = $pengajuanService->simpanDraf($this->mahasiswa, $this->layananAktif, [
            'kategori_pemohon' => 'Cuti Resmi',
            'nomor_surat_cuti' => '001/FCA/FRS-UTS/2026',
            'semester_aktif' => 'Genap',
            'tahun_akademik_aktif' => '2026/2027',
            'alasan_pengaktifan' => 'Siap aktif kembali untuk perkuliahan.',
        ]);
        $syaratFormAktif = $this->layananAktif->persyaratan()->where('kode_slot', 'aktif_formulir_ttd')->firstOrFail();
        app(BerkasService::class)->simpanBerkasPengajuan(
            $this->buatPdfPalsu('form-aktif-ttd.pdf', 'Form TTD Ortu'),
            $syaratFormAktif,
            $drafAktif,
            $this->mahasiswa
        );

        $pengajuanAktif = $pengajuanService->ajukan($drafAktif->fresh());
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuanAktif->status);

        $syaratSuratCuti = $this->layananAktif->persyaratan()->where('kode_slot', 'aktif_surat_cuti')->firstOrFail();
        $berkasAutoAktif = Berkas::where('pengajuan_id', $pengajuanAktif->id)
            ->where('persyaratan_id', $syaratSuratCuti->id)
            ->where('aktif', true)
            ->first();
        $this->assertNotNull($berkasAutoAktif);
        $this->assertTrue((bool) ($berkasAutoAktif->metadata['otomatis_dari_cuti_sistem'] ?? false));

        // Skenario 2: Tutup cuti pertama via Aktif Kembali, lalu simulasikan surat cuti resmi terbit untuk pengajuan cuti kedua (Layanan 10)
        $cutiService->catatManual([
            'user_id' => $this->mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
            'tahun_akademik_aktif' => '2026/2027',
        ], $this->adminFakultas);

        $drafCutiKedua = $pengajuanService->simpanDraf($this->mahasiswa, $this->layananCuti, [
            'sks_lulus' => 84,
            'ipk' => '3.45',
            'semester_mulai' => 'Genap',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => '1 Semester',
            'alasan_cuti' => 'Keperluan keluarga yang mendesak',
        ]);
        $this->lengkapiBerkasWajibLayanan($drafCutiKedua, $this->layananCuti, ['cuti_ket_fakultas']);

        $pengajuanCutiKedua = $pengajuanService->ajukan($drafCutiKedua->fresh());
        $syaratKetFakultas = $this->layananCuti->persyaratan()->where('kode_slot', 'cuti_ket_fakultas')->firstOrFail();
        $berkasAutoCuti = Berkas::where('pengajuan_id', $pengajuanCutiKedua->id)
            ->where('persyaratan_id', $syaratKetFakultas->id)
            ->where('aktif', true)
            ->first();

        $this->assertNotNull($berkasAutoCuti);
        $this->assertTrue((bool) ($berkasAutoCuti->metadata['otomatis_dari_cuti_sistem'] ?? false));
    }
}
