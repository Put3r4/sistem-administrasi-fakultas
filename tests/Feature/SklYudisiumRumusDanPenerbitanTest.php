<?php

namespace Tests\Feature;

use App\Enums\KelasBerkas;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\TahapYudisium;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Services\PenerbitanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SklYudisiumRumusDanPenerbitanTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    private User $dosenPa;

    private User $kaprodi;

    private User $adminFakultas;

    private Layanan $layananYudisium;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $prodi = Prodi::factory()->create([
            'kode' => 'IF',
            'nama' => 'Informatika',
        ]);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Mahasiswa Uji SKL',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2210010011',
            'prodi_id' => $prodi->id,
            'angkatan' => '2022',
        ]);

        $this->dosenPa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->dosenPa->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create(['user_id' => $this->dosenPa->id, 'prodi_id' => $prodi->id]);

        $this->kaprodi = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->kaprodi->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create(['user_id' => $this->kaprodi->id, 'prodi_id' => $prodi->id]);

        $this->adminFakultas = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $dekan = User::factory()->create(['name' => 'Muhamad Hidayat, Ph.D', 'status_akun' => StatusAkun::Aktif]);
        $dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nama_gelar' => 'Muhamad Hidayat, Ph.D',
            'nidn' => '0803097102',
            'nip_nidn' => '0803097102',
        ]);

        $this->layananYudisium = Layanan::query()
            ->where('kode', '15_16')
            ->firstOrFail();
    }

    public function test_rumus_estimasi_ipk_kumulatif_memperhitungkan_bobot_enam_sks_tugas_akhir(): void
    {
        // ((2.45 * (144 - 6)) + (3.7 * 6)) / 144 = 360.30 / 144 = 2.502... -> 2.50
        $this->assertSame(2.50, PendaftaranYudisium::hitungEstimasiIpkKumulatif(2.45, '3.7', 144));
        // ((3.20 * (148 - 6)) + (4.00 * 6)) / 148 = 478.40 / 148 = 3.232... -> 3.23
        $this->assertSame(3.23, PendaftaranYudisium::hitungEstimasiIpkKumulatif(3.20, '4.00', 148));
        // ((3.00 * (150 - 6)) + (4.00 * 6)) / 150 = 456.00 / 150 = 3.04
        $this->assertSame(3.04, PendaftaranYudisium::hitungEstimasiIpkKumulatif(3.00, '4.00', 150));
        // Konversi huruf mutu lama: ((3.50 * 138) + (4.00 * 6)) / 144 = 507.00 / 144 = 3.5208... -> 3.52
        $this->assertSame(3.52, PendaftaranYudisium::hitungEstimasiIpkKumulatif(3.50, 'A', 144));
        $this->assertSame(3.40, PendaftaranYudisium::hitungEstimasiIpkKumulatif(3.40, null, 144));
        $this->assertNull(PendaftaranYudisium::hitungEstimasiIpkKumulatif(2.45, '3.70', 6));
        $this->assertNull(PendaftaranYudisium::hitungEstimasiIpkKumulatif(2.45, '3.70', null));
        $this->assertNull(PendaftaranYudisium::hitungEstimasiIpkKumulatif(null, '3.70', 144));
        $this->assertSame(2.00, PendaftaranYudisium::hitungEstimasiIpkKumulatif(2.00, '2.00', 144));
        $this->assertSame(4.00, PendaftaranYudisium::hitungEstimasiIpkKumulatif(4.00, '4.00', 144));
    }

    public function test_halaman_detail_admin_menampilkan_rumus_ipk_pratinjau_live_dan_tombol_setujui_terbitkan_skl(): void
    {
        $pengajuan = $this->buatPengajuanYudisium([
            'ipk_riil' => 3.20,
            'sks_riil' => 148,
            'nilai_ta' => '4.00',
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Disetujui',
        ]);

        $response = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $response->assertOk();
        $response->assertSee('value="3.23"', false);
        $response->assertSee('value="148"', false);
        $response->assertDontSee('Rumus bobot SKS:', false);
        $response->assertDontSee('Bawaan SKS Riil', false);
        $response->assertDontSee('Tanggal penetapan kelulusan / sidang yudisium pada SKL.', false);
        $response->assertSee('Sudah termasuk TA 6 SKS', false);
        $response->assertSee('Belum termasuk nilai TA', false);
        $response->assertSee('Bobot 6 SKS', false);
        $response->assertSee('Pratinjau Isian SKL Akhir', false);
        $response->assertSee('Pratinjau PDF SKL', false);
        $response->assertSee('Setujui &amp; Terbitkan SKL', false);
        $response->assertSee('Simpan Data Kelulusan', false);
        $response->assertSee('pratinjau?ipk=3.23', false);
    }

    public function test_tombol_setujui_terbitkan_skl_dinonaktifkan_bila_kaprodi_belum_menyetujui(): void
    {
        $pengajuan = $this->buatPengajuanYudisium([
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Menunggu',
        ]);

        $response = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $response->assertOk();
        $response->assertSee('Menunggu persetujuan', false);
        $response->assertSee('Ketua Program Studi', false);
        $response->assertSee('Setujui &amp; Terbitkan SKL', false);
        $response->assertSee('disabled', false);
    }

    public function test_pratinjau_skl_menerima_parameter_live_tanpa_mengubah_database(): void
    {
        $pengajuan = $this->buatPengajuanYudisium([
            'ipk_riil' => 2.45,
            'sks_riil' => 144,
            'nilai_ta' => '3.7',
        ]);

        $response = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.pratinjau', [
                'pengajuan' => $pengajuan->id,
                'ipk' => '2.50',
                'tanggal_lulus' => '2026-12-22',
            ]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        // Pastikan tidak ada mutasi database maupun dokumen terbit
        $pengajuan->refresh()->load('yudisium');
        $this->assertSame(StatusPengajuan::DalamVerifikasi, $pengajuan->status);
        $this->assertNull($pengajuan->yudisium->ipk_kumulatif);
        $this->assertNull($pengajuan->yudisium->tanggal_lulus);
        $this->assertSame(0, Dokumen::query()->count());

        // Parameter tidak valid diabaikan tanpa galat 500
        $responseTidakValid = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.pratinjau', [
                'pengajuan' => $pengajuan->id,
                'ipk' => '5.99',
                'tanggal_lulus' => 'bukan-tanggal',
            ]));

        $responseTidakValid->assertOk();
        $this->assertStringStartsWith('%PDF-', $responseTidakValid->getContent());
    }

    public function test_setujui_dan_terbitkan_skl_satu_langkah_menyimpan_kelulusan_menandai_berkas_dan_menerbitkan_dokumen(): void
    {
        $pengajuan = $this->buatPengajuanYudisium([
            'ipk_riil' => 2.45,
            'sks_riil' => 144,
            'nilai_ta' => '3.7',
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Disetujui',
        ]);

        $response = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kelulusan', $pengajuan->id), [
                'ipk' => '2.50',
                'total_sks' => 144,
                'tanggal_lulus' => '2026-12-22',
                'aksi' => 'terbitkan',
            ]);

        $response->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $response->assertSessionHas('status', fn (string $pesan) => str_contains($pesan, '/SKL'));

        $pengajuan->refresh()->load(['yudisium', 'dokumenSah', 'layanan.persyaratan']);
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->status);
        $this->assertSame('2.50', (string) $pengajuan->yudisium->ipk_kumulatif);
        $this->assertSame(144, $pengajuan->yudisium->total_sks_lulus);
        $this->assertSame('2026-12-22', $pengajuan->yudisium->tanggal_lulus?->format('Y-m-d'));

        $dokumen = $pengajuan->dokumenSah;
        $this->assertNotNull($dokumen);
        $this->assertSame(KodeSurat::SKL, $dokumen->kode_surat);
        $this->assertSame(StatusDokumen::Sah, $dokumen->status);
        Storage::disk('local')->assertExists($dokumen->path_berkas);

        $jumlahSyaratPemohon = $pengajuan->layanan->persyaratan
            ->where('kelas_berkas', '!=', KelasBerkas::Admin)
            ->count();
        $jumlahSesuai = StatusPersyaratanPengajuan::query()
            ->where('pengajuan_id', $pengajuan->id)
            ->where('status', StatusPersyaratan::Sesuai->value)
            ->count();
        $this->assertSame($jumlahSyaratPemohon, $jumlahSesuai);
    }

    public function test_simpan_saja_tidak_menerbitkan_skl_dan_lanjut_terbitkan_berhasil(): void
    {
        $pengajuan = $this->buatPengajuanYudisium([
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Disetujui',
        ]);

        $respSimpan = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kelulusan', $pengajuan->id), [
                'ipk' => '2.50',
                'total_sks' => 144,
                'tanggal_lulus' => '2026-12-22',
                'aksi' => 'simpan',
            ]);

        $respSimpan->assertRedirect();
        $respSimpan->assertSessionHas('status_yudisium');
        $this->assertSame(StatusPengajuan::Disetujui, $pengajuan->fresh()->status);
        $this->assertSame(0, Dokumen::query()->count());

        $respTerbitkan = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id));

        $respTerbitkan->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $respTerbitkan->assertSessionHas('status', fn (string $pesan) => str_contains($pesan, '/SKL'));
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);
        $this->assertNotNull($pengajuan->fresh()->dokumenSah);
    }

    public function test_aksi_terbitkan_skl_ditolak_jika_kaprodi_belum_menyetujui_atau_diakses_mahasiswa(): void
    {
        $pengajuan = $this->buatPengajuanYudisium([
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Menunggu',
        ]);

        $respMhs = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kelulusan', $pengajuan->id), [
                'ipk' => '2.50',
                'total_sks' => 144,
                'tanggal_lulus' => '2026-12-22',
                'aksi' => 'terbitkan',
            ]);
        $respMhs->assertForbidden();

        $respAdmin = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kelulusan', $pengajuan->id), [
                'ipk' => '2.50',
                'total_sks' => 144,
                'tanggal_lulus' => '2026-12-22',
                'aksi' => 'terbitkan',
            ]);

        $respAdmin->assertSessionHasErrors(['yudisium']);
        $pengajuan->refresh()->load('yudisium');
        $this->assertSame(StatusPengajuan::DalamVerifikasi, $pengajuan->status);
        $this->assertNull($pengajuan->yudisium->ipk_kumulatif);
        $this->assertSame(0, Dokumen::query()->count());
    }

    public function test_override_pratinjau_penerbitan_service_terrender_pada_blade_skl(): void
    {
        $pengajuan = $this->buatPengajuanYudisium();
        $this->assertNotNull(app(PenerbitanService::class)->pratinjau($pengajuan, $this->adminFakultas, [
            'ipk' => 2.50,
            'tanggal_lulus' => '2026-12-22',
        ])->output());

        $html = view('pdf.layanan-skl', [
            'nomor_surat' => '[PRATINJAU]',
            'nama_mahasiswa' => $this->mahasiswa->name,
            'nim' => '2210010011',
            'prodi' => 'Informatika',
            'ipk' => '2.50',
            'tanggal_lulus' => '22 Desember 2026',
            'isPratinjau' => true,
        ])->render();

        $this->assertStringContainsString('2.50', $html);
        $this->assertStringContainsString('22 Desember 2026', $html);
        $this->assertStringNotContainsString('Diisi Admin Fakultas', $html);
    }

    public function test_halaman_pendaftaran_yudisium_mahasiswa_menampilkan_hasil_skl_terbit_tanpa_deskripsi_judul(): void
    {
        $pengajuan = $this->buatPengajuanYudisium([
            'ipk_riil' => 2.45,
            'sks_riil' => 144,
            'nilai_ta' => '3.7',
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Disetujui',
        ]);

        // Sebelum SKL terbit (masih Dalam Verifikasi): tampil kartu status proses Fakultas tanpa deskripsi judul
        $respProses = $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.yudisium'));

        $respProses->assertOk();
        $respProses->assertDontSee('Surat Persetujuan Yudisium telah disahkan oleh Dosen PA dan Kaprodi serta masuk otomatis ke berkas persyaratan', false);
        $respProses->assertSee('Pengajuan dalam proses verifikasi Fakultas', false);
        $respProses->assertSee(route('dasbor.mahasiswa.pengajuan.show', $pengajuan), false);
        $respProses->assertDontSee('Buka unggah berkas &amp; ajukan ke Fakultas', false);

        // Terbitkan SKL resmi
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kelulusan', $pengajuan->id), [
                'ipk' => '2.50',
                'total_sks' => 144,
                'tanggal_lulus' => '2026-12-22',
                'aksi' => 'terbitkan',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $dokumenSkl = $pengajuan->fresh('dokumenSah')->dokumenSah;
        $this->assertNotNull($dokumenSkl);

        // Setelah SKL terbit: tampil kartu SKL resmi beserta tautan lihat, unduh, & verifikasi QR
        $respTerbit = $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.yudisium'));

        $respTerbit->assertOk();
        $respTerbit->assertSee('SKL Resmi Diterbitkan', false);
        $respTerbit->assertSee('Surat Keterangan Lulus (SKL)', false);
        $respTerbit->assertSee($dokumenSkl->nomor_surat, false);
        $respTerbit->assertSee('2.50', false);
        $respTerbit->assertSee('144', false);
        $respTerbit->assertSee('22/12/2026', false);
        $respTerbit->assertSee(route('dokumen.lihat', $dokumenSkl->id), false);
        $respTerbit->assertSee(route('dokumen.unduh', $dokumenSkl->id), false);
        $respTerbit->assertSee(url('/verifikasi/'.$dokumenSkl->token_qr), false);
        $respTerbit->assertDontSee('Buka unggah berkas &amp; ajukan ke Fakultas', false);
        $respTerbit->assertDontSee('Pengajuan dalam proses verifikasi Fakultas', false);
        $respTerbit->assertDontSee('Pantau status proses yudisium Anda di halaman ini.', false);
    }

    /**
     * @param  array<string, mixed>  $atributYudisium
     */
    private function buatPengajuanYudisium(array $atributYudisium = []): Pengajuan
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'FRS-2026-UJI-SKL-'.uniqid(),
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananYudisium->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2210010011',
                    'prodi' => 'Informatika',
                ],
                'data_form' => [
                    'judul_skripsi' => 'Judul Skripsi Uji SKL',
                    'nilai_ta' => $atributYudisium['nilai_ta'] ?? '3.7',
                ],
            ],
        ]);

        PendaftaranYudisium::query()->create(array_merge([
            'pengajuan_id' => $pengajuan->id,
            'dosen_pa_id' => $this->dosenPa->id,
            'kaprodi_id' => $this->kaprodi->id,
            'tahap' => TahapYudisium::SiapDiajukan,
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Disetujui',
            'judul_skripsi_id' => 'Judul Skripsi Uji SKL',
            'judul_skripsi_en' => 'SKL Test Thesis Title',
            'nilai_ta' => '3.7',
            'ipk_riil' => 2.45,
            'sks_riil' => 144,
            'ukuran_toga' => 'L',
        ], $atributYudisium));

        return $pengajuan->fresh(['yudisium', 'layanan.persyaratan']);
    }
}
