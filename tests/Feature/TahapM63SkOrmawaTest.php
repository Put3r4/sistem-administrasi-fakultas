<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorSurat;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\TransisiStatusService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM63SkOrmawaTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected Layanan $layananOrmawa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Ketua Ormawa BEM',
            'email' => 'bem@uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010099',
            'angkatan' => '2022',
            'no_wa' => '081234567899',
        ]);

        $this->adminFakultas = User::factory()->create([
            'name' => 'Staf Tata Usaha Ormawa',
            'email' => 'tu-ormawa@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->layananOrmawa = Layanan::where('slug', 'sk-ormawa')->firstOrFail();
    }

    /**
     * Uji konfigurasi seeder layanan SK Ormawa berstatus aktif, kerangka tanpa dokumen, dan 4 slot berkas.
     */
    public function test_layanan_sk_ormawa_terdaftar_pada_seeder_dengan_kerangka_tanpa_dokumen(): void
    {
        $this->assertTrue($this->layananOrmawa->is_active);
        $this->assertSame('tanpa_dokumen', $this->layananOrmawa->kerangka_pdf);
        $this->assertNull($this->layananOrmawa->kode_surat_bawaan);

        $slots = $this->layananOrmawa->persyaratan;
        $this->assertCount(4, $slots);

        $expectedSlots = ['ad_art', 'struktur_organisasi', 'lpj_kegiatan', 'notula_mubes'];
        $this->assertEqualsCanonicalizing($expectedSlots, $slots->pluck('kode_slot')->toArray());

        foreach ($slots as $slot) {
            $this->assertTrue((bool) $slot->wajib);
            $this->assertSame(10, (int) $slot->ukuran_maks_mb);
        }
    }

    /**
     * Uji validasi penyerahan pengajuan ormawa: menolak jika 4 berkas belum diunggah.
     */
    public function test_validasi_kewajiban_unggah_4_berkas_sk_ormawa(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M63-ORMAWA-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananOrmawa->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $pengajuanService = app(PengajuanService::class);

        $dataForm = [
            'nama_ormawa' => 'BEM Fakultas Rekayasa Sistem',
            'periode_kepengurusan' => '2026/2027',
            'catatan' => 'Permohonan pengesahan kepengurusan resmi periode baru.',
        ];

        // 1. Submit tanpa berkas -> harus gagal validasi 4 slot berkas
        try {
            $pengajuanService->ajukan($pengajuan, $dataForm);
            $this->fail('Pengajuan seharusnya gagal karena 4 berkas wajib belum diunggah.');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $this->assertArrayHasKey('berkas_ad_art', $errors);
            $this->assertArrayHasKey('berkas_struktur_organisasi', $errors);
            $this->assertArrayHasKey('berkas_lpj_kegiatan', $errors);
            $this->assertArrayHasKey('berkas_notula_mubes', $errors);
        }

        // 2. Unggah berkas lengkap
        foreach ($this->layananOrmawa->persyaratan as $syarat) {
            Berkas::create([
                'user_id' => $this->mahasiswa->id,
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $syarat->id,
                'jenis' => JenisBerkas::Persyaratan->value,
                'path_privat' => 'berkas/ormawa/'.$syarat->kode_slot.'.pdf',
                'nama_asli' => $syarat->kode_slot.'.pdf',
                'mime' => 'application/pdf',
                'ukuran' => 1024 * 100,
                'hash_sha256' => hash('sha256', 'konten-'.$syarat->kode_slot),
                'diunggah_oleh' => $this->mahasiswa->id,
                'aktif' => true,
            ]);
        }

        $pengajuanSubmitted = $pengajuanService->ajukan($pengajuan, $dataForm);
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuanSubmitted->status);
    }

    /**
     * Uji persetujuan oleh Admin Fakultas tidak menghasilkan record dokumen dan tidak mengubah counter surat dinas.
     */
    public function test_persetujuan_admin_fakultas_tidak_menghasilkan_dokumen_dan_tidak_mengubah_counter_surat(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M63-ORMAWA-002',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananOrmawa->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010099',
                ],
                'layanan' => [
                    'slug' => $this->layananOrmawa->slug,
                    'kerangka_pdf' => 'tanpa_dokumen',
                ],
            ],
        ]);

        $transisiService = app(TransisiStatusService::class);

        // Tandai seluruh berkas Sesuai
        foreach ($this->layananOrmawa->persyaratan as $syarat) {
            $transisiService->nilaiPersyaratan(
                $pengajuan,
                $syarat,
                StatusPersyaratan::Sesuai,
                null,
                $this->adminFakultas
            );
        }

        // Simpan baseline counter surat
        $counterAwal = PenghitungNomorSurat::all()->mapWithKeys(fn ($item) => [
            ($item->kode_surat instanceof \BackedEnum ? $item->kode_surat->value : (string) $item->kode_surat) => $item->nomor_terakhir,
        ])->toArray();

        // Admin menyetujui pengajuan
        $disetujui = $transisiService->setujui($pengajuan, $this->adminFakultas, 'Berkas legalitas ormawa lengkap dan sah.');
        $this->assertSame(StatusPengajuan::Disetujui, $disetujui->status);

        // Verifikasi tidak ada record dokumen yang dibuat
        $this->assertSame(0, Dokumen::where('pengajuan_id', $pengajuan->id)->count());

        // Verifikasi counter surat dinas tidak berubah
        $counterAkhir = PenghitungNomorSurat::all()->mapWithKeys(fn ($item) => [
            ($item->kode_surat instanceof \BackedEnum ? $item->kode_surat->value : (string) $item->kode_surat) => $item->nomor_terakhir,
        ])->toArray();
        $this->assertEquals($counterAwal, $counterAkhir);
    }

    /**
     * Uji PenerbitanService::terbitkan() menolak permohonan berkerangka tanpa_dokumen.
     */
    public function test_penerbitan_service_terbitkan_menolak_layanan_tanpa_dokumen(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M63-ORMAWA-003',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananOrmawa->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010099',
                ],
            ],
        ]);

        $penerbitanService = app(PenerbitanService::class);

        $this->expectException(ValidationException::class);
        $penerbitanService->terbitkan($pengajuan, $this->adminFakultas);
    }

    /**
     * Uji pratinjau PDF menolak layanan tanpa_dokumen dengan kode status 400.
     */
    public function test_pratinjau_menolak_layanan_tanpa_dokumen(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M63-ORMAWA-004',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananOrmawa->id,
            'status' => StatusPengajuan::DalamVerifikasi,
        ]);

        $this->actingAs($this->adminFakultas);

        $response = $this->get(route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id));
        $response->assertStatus(400);
    }
}
