<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\PembayaranLayananService;
use App\Services\PengaturanService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaturanPembayaranYudisiumDanDuplikatTest extends TestCase
{
    use RefreshDatabase;

    private Prodi $prodi;

    private Layanan $layananYudisium;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('private');

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        app(PengaturanService::class)->clearCache();

        $this->prodi = Prodi::create([
            'kode' => 'IF',
            'nama' => 'Informatika',
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $this->layananYudisium = Layanan::query()->where('kode', '15_16')->firstOrFail();
    }

    public function test_super_admin_dapat_mengubah_biaya_keterangan_dan_rekening_yudisium_lalu_tampil_dengan_tombol_salin(): void
    {
        $superAdmin = User::factory()->create(['name' => 'Super Admin']);
        $superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get(route('dasbor.admin-fakultas.pembayaran'))
            ->assertOk()
            ->assertSee('Atur Biaya &amp; Rekening', false);

        $this->actingAs($superAdmin)
            ->put(route('dasbor.super-admin.pengaturan-sistem.update'), [
                'instansi_nama_fakultas' => 'Fakultas Rekayasa Sistem',
                'instansi_nama_universitas' => 'Universitas Teknologi Sumbawa',
                'rekening_fakultas_bank' => 'Bank Mandiri',
                'rekening_fakultas_nomor' => '161-00-1234567-8',
                'rekening_fakultas_atas_nama' => 'FRS UTS Resmi',
                'yudisium_biaya' => '650.000',
                'yudisium_keterangan_pembayaran' => 'Transfer biaya yudisium periode genap lalu unggah struk asli.',
            ])
            ->assertRedirect(route('dasbor.super-admin.pengaturan-sistem'));

        $pengaturan = app(PengaturanService::class);
        $this->assertSame(650000, $pengaturan->biayaYudisium());
        $this->assertSame(
            'Transfer biaya yudisium periode genap lalu unggah struk asli.',
            $pengaturan->keteranganBayarYudisium()
        );
        $this->assertSame(
            'Bank Mandiri 161-00-1234567-8 a.n. FRS UTS Resmi',
            $pengaturan->rekeningFakultasTeks()
        );

        $slotBayar = PersyaratanLayanan::query()
            ->where('kode_slot', 'bukti_bayar_yudisium')
            ->firstOrFail();
        $this->assertSame('Bukti Struk Bayar Yudisium Rp 650.000', $slotBayar->nama_persyaratan);
        $this->assertSame(
            'Transfer biaya yudisium periode genap lalu unggah struk asli.',
            $slotBayar->deskripsi
        );

        [$mahasiswa, $pengajuan] = $this->siapkanPengajuanSiapDiajukan();

        $pembayaranService = app(PembayaranLayananService::class);
        $this->assertSame(650000, $pembayaranService->nominalPembayaran($pengajuan));
        $this->assertSame(
            'Bank Mandiri 161-00-1234567-8 a.n. FRS UTS Resmi',
            $pembayaranService->rekeningTujuanTampil($pengajuan)
        );

        $halaman = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $pengajuan]));

        $halaman->assertOk();
        $halaman->assertSee('Bukti Struk Bayar Yudisium Rp 650.000');
        $halaman->assertSee('Transfer biaya yudisium periode genap lalu unggah struk asli.');
        $halaman->assertSee('161-00-1234567-8');
        $halaman->assertSee('FRS UTS Resmi');
        $halaman->assertDontSee('data-nilai-salin="650000"', false);
        $halaman->assertSee('data-nilai-salin="1610012345678"', false);
    }

    public function test_kartu_surat_persetujuan_yudisium_tidak_menduplikasi_tombol_unduh_atau_deskripsi(): void
    {
        [$mahasiswa, $pengajuan] = $this->siapkanPengajuanSiapDiajukan();

        $syaratPersetujuan = PersyaratanLayanan::query()
            ->where('kode_slot', YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN)
            ->firstOrFail();

        Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratPersetujuan->id,
            'nama_asli' => 'Surat Persetujuan Yudisium Mahasiswa Uji.pdf',
            'aktif' => true,
            'diunggah_oleh' => $mahasiswa->id,
        ]);

        $halaman = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $pengajuan]));

        $halaman->assertOk();

        $html = $halaman->getContent();
        $this->assertSame(
            1,
            substr_count($html, $syaratPersetujuan->deskripsi),
            'Deskripsi slot Surat Persetujuan Yudisium tidak boleh tampil dua kali.'
        );
        $posisiSlot = strpos($html, 'data-slot="'.YudisiumService::KODE_SLOT_SURAT_PERSETUJUAN.'"');
        $this->assertNotFalse($posisiSlot, 'Kartu unggah Surat Persetujuan Yudisium harus tampil.');
        $potonganSlot = substr($html, $posisiSlot, 2500);
        $this->assertStringNotContainsString(
            'title="Unduh template dokumen"',
            $potonganSlot,
            'Tombol Unduh template ganda tidak boleh muncul pada kartu Surat Persetujuan Yudisium.'
        );
    }

    public function test_batas_ukuran_berkas_yudisium_2mb_kecuali_bukti_bayar_5mb_dan_surat_beasiswa_opsional(): void
    {
        [$mahasiswa, $pengajuan] = $this->siapkanPengajuanSiapDiajukan();

        $syaratAktif = $this->layananYudisium->persyaratan()->where('is_active', true)->get()->keyBy('kode_slot');

        $this->assertSame(5, $syaratAktif['bukti_bayar_yudisium']->ukuran_maks_mb);
        $this->assertTrue((bool) $syaratAktif['bukti_bayar_yudisium']->wajib);

        $this->assertSame(2, $syaratAktif['surat_lunas_spp_bebas_beasiswa']->ukuran_maks_mb);
        $this->assertFalse((bool) $syaratAktif['surat_lunas_spp_bebas_beasiswa']->wajib);

        foreach ($syaratAktif as $kodeSlot => $syarat) {
            if ($kodeSlot === 'bukti_bayar_yudisium') {
                continue;
            }
            $this->assertSame(2, $syarat->ukuran_maks_mb, "Slot {$kodeSlot} harus dibatasi 2 MB.");
        }

        // Slot biasa (2 MB) menolak berkas > 2 MB
        $slotBiasa = $syaratAktif['form_01_bebas_perpus_prodi'];
        $this->actingAs($mahasiswa)
            ->postJson(
                route('berkas.unggah', ['persyaratan' => $slotBiasa->id, 'pengajuan' => $pengajuan->id]),
                ['berkas' => UploadedFile::fake()->create('perpus.pdf', 2049, 'application/pdf')]
            )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['berkas']);

        // Slot Bukti Struk Bayar (5 MB) menerima 3 MB dan menolak > 5 MB
        $slotBayar = $syaratAktif['bukti_bayar_yudisium'];
        $this->actingAs($mahasiswa)
            ->postJson(
                route('berkas.unggah', ['persyaratan' => $slotBayar->id, 'pengajuan' => $pengajuan->id]),
                ['berkas' => UploadedFile::fake()->create('struk.pdf', 3000, 'application/pdf')]
            )
            ->assertOk()
            ->assertJsonPath('sukses', true);

        $this->actingAs($mahasiswa)
            ->postJson(
                route('berkas.unggah', ['persyaratan' => $slotBayar->id, 'pengajuan' => $pengajuan->id]),
                ['berkas' => UploadedFile::fake()->create('struk-besar.pdf', 5121, 'application/pdf')]
            )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['berkas']);

        // Halaman form menampilkan (Opsional) untuk surat beasiswa dan tidak menandainya wajib
        $halaman = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $pengajuan]));
        $halaman->assertOk();
        $halaman->assertSee('Maksimal 2 MB.');
        $halaman->assertSee('Maksimal 5 MB.');
        $halaman->assertSee('Surat Lunas SPP dan Bebas UPT Beasiswa');
        $halaman->assertSee('(Opsional)');
    }

    public function test_ajukan_yudisium_ke_fakultas_tidak_gagal_dosen_pa_wajib_diisi_dan_boleh_tanpa_surat_beasiswa(): void
    {
        [$mahasiswa, $pengajuan] = $this->siapkanPengajuanSiapDiajukan();

        $dosen1 = User::factory()->dosen()->create(['name' => 'Pembimbing Satu']);
        $dosen2 = User::factory()->dosen()->create(['name' => 'Penguji Satu']);
        $dosen3 = User::factory()->dosen()->create(['name' => 'Penguji Dua']);

        // Simulasikan draf hasil kirimKePa lama yang belum menyertakan dosen_pa_id pada snapshot_data.data_form
        $pengajuan->update([
            'snapshot_data' => [
                'data_form' => [
                    'judul_skripsi' => 'Analisis Sistem Administrasi Fakultas Berbasis Web',
                    'judul_skripsi_en' => 'Analysis of Web-Based Faculty Administration System',
                    'pembimbing_nama' => (string) $dosen1->id,
                    'penguji_1_nama' => (string) $dosen2->id,
                    'penguji_2_nama' => (string) $dosen3->id,
                    'nilai_ta' => '3.75',
                    'ukuran_toga' => 'L',
                ],
            ],
        ]);

        // Unggah semua berkas aktif WAJIB saja (sengaja tidak unggah surat_lunas_spp_bebas_beasiswa karena opsional)
        $syaratWajib = $this->layananYudisium->persyaratan()
            ->where('is_active', true)
            ->where('wajib', true)
            ->get();

        foreach ($syaratWajib as $syarat) {
            Berkas::factory()->create([
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $syarat->id,
                'aktif' => true,
                'diunggah_oleh' => $mahasiswa->id,
            ]);
        }

        $respons = $this->actingAs($mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => 'yudisium', 'pengajuan' => $pengajuan->id]), []);

        $respons->assertSessionHasNoErrors();
        $respons->assertRedirect(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));

        $pengajuanSegar = $pengajuan->fresh();
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuanSegar->status);
        $this->assertNotEmpty($pengajuanSegar->snapshot_data['data_form']['dosen_pa_id'] ?? null);
    }

    /**
     * @return array{0: User, 1: Pengajuan}
     */
    private function siapkanPengajuanSiapDiajukan(): array
    {
        $mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Uji Bayar']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'nim' => '2201010456',
            'prodi_id' => $this->prodi->id,
            'angkatan' => '2022',
        ]);

        $pa = User::factory()->dosen()->create(['name' => 'Dosen PA Uji']);
        ProfilDosen::create([
            'user_id' => $pa->id,
            'nidn' => '0811223344',
            'nip_nidn' => '0811223344',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.T.',
        ]);

        $kaprodi = User::factory()->dosen()->create(['name' => 'Kaprodi Uji']);
        ProfilDosen::create([
            'user_id' => $kaprodi->id,
            'nidn' => '0855667788',
            'nip_nidn' => '0855667788',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.Kom.',
        ]);
        JabatanDosen::create([
            'dosen_id' => $kaprodi->id,
            'prodi_id' => $this->prodi->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $pa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $pengajuan = Pengajuan::factory()->draf()->create([
            'layanan_id' => $this->layananYudisium->id,
            'user_id' => $mahasiswa->id,
        ]);

        $yudisiumService = app(YudisiumService::class);
        $yudisiumService->daftarkanYudisium($pengajuan, [
            'dosen_pa_id' => $pa->id,
            'judul_skripsi' => 'Sistem Uji Pembayaran Yudisium',
            'ukuran_toga' => 'L',
            'nilai_ta' => '3.75',
        ], $mahasiswa);

        $pengajuan->yudisium()->update([
            'tahap' => TahapYudisium::SiapDiajukan->value,
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Disetujui',
        ]);

        return [$mahasiswa, $pengajuan->fresh(['yudisium', 'layanan'])];
    }
}
