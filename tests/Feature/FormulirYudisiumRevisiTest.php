<?php

namespace Tests\Feature;

use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Enums\TipeKolom;
use App\Models\Berkas;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Services\PengajuanService;
use App\Services\TagihanService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FormulirYudisiumRevisiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);
    }

    public function test_persyaratan_yudisium_tanpa_prefix_form_dikelompokkan_dan_turnitin_opsional(): void
    {
        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $persyaratan = PersyaratanLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('is_active', true)
            ->orderBy('urutan')
            ->get();

        $this->assertTrue($persyaratan->every(fn (PersyaratanLayanan $item) => ! str_starts_with($item->nama_persyaratan, 'Form ')));

        $kodeUrut = $persyaratan->pluck('kode_slot')->values()->all();
        $idxProdi = array_search('form_01_bebas_perpus_prodi', $kodeUrut, true);
        $idxUniv = array_search('bebas_perpus_universitas', $kodeUrut, true);
        $idxTurnitin = array_search('bukti_turnitin', $kodeUrut, true);

        $this->assertNotFalse($idxProdi);
        $this->assertNotFalse($idxUniv);
        $this->assertLessThan($idxUniv, $idxProdi);
        $this->assertFalse($persyaratan->firstWhere('kode_slot', 'bukti_turnitin')?->wajib);
        $this->assertNotFalse($idxTurnitin);

        $kolomWa = KolomLayanan::query()
            ->where('layanan_id', $layanan->id)
            ->where('nama_kolom', 'no_hp')
            ->firstOrFail();
        $this->assertSame(TipeKolom::OtomatisDariAkun, $kolomWa->tipe_kolom);
    }

    public function test_halaman_formulir_yudisium_menampilkan_wa_dari_akun_dan_relasi_pa(): void
    {
        $mahasiswa = $this->buatMahasiswa(['no_wa' => '081355512345']);
        $dosenPa = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $halaman = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', 'yudisium'));

        $halaman->assertOk();
        $halaman->assertSee('Nomor WhatsApp Aktif Mahasiswa');
        $halaman->assertSee('(Otomatis dari Akun)', false);
        $halaman->assertSee('Dari Relasi Akademik', false);
        $halaman->assertSee('Bebas Perpustakaan Program Studi');
        $halaman->assertDontSee('Form 01 -');
        $halaman->assertSee('(Opsional)', false);
        $halaman->assertSee('Uji Plagiasi Turnitin');
    }

    public function test_ajukan_yudisium_menolak_tanpa_relasi_dosen_pa(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $dosenPa = $this->buatDosenAktif();
        $pembimbing = $this->buatDosenAktif();
        $penguji1 = $this->buatDosenAktif();
        $penguji2 = $this->buatDosenAktif();

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
            'snapshot_data' => ['data_form' => []],
        ]);

        try {
            app(PengajuanService::class)->ajukan($pengajuan, [
                'dosen_pa_id' => $dosenPa->id,
                'judul_skripsi' => 'Judul Skripsi Tanpa Relasi PA',
                'judul_skripsi_en' => 'Thesis Without Academic Advisor Relation',
                'pembimbing_nama' => $pembimbing->id,
                'penguji_1_nama' => $penguji1->id,
                'penguji_2_nama' => $penguji2->id,
                'nilai_ta' => 'A',
                'ukuran_toga' => 'L',
                'no_hp' => '081234567890',
            ]);
            $this->fail('Seharusnya ditolak karena relasi Dosen PA belum ada.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('dosen_pa_id', $e->errors());
            $this->assertStringContainsString('relasi Dosen PA', $e->errors()['dosen_pa_id'][0]);
        }
    }

    public function test_kirim_ke_pa_boleh_tanpa_pilih_turnitin_opsional(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $dosenPa = $this->buatDosenAktif();
        RelasiAkademik::factory()->dikonfirmasi()->create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuan = Pengajuan::factory()->draf()->create([
            'layanan_id' => $layanan->id,
            'user_id' => $mahasiswa->id,
        ]);

        app(YudisiumService::class)->daftarkanYudisium($pengajuan, [
            'judul_skripsi' => 'Judul Skripsi Tanpa Turnitin',
        ], $mahasiswa);

        foreach ($layanan->persyaratan()->where('is_active', true)->where('wajib', true)->get() as $syarat) {
            if ($syarat->kode_slot === 'bukti_turnitin') {
                continue;
            }
            Berkas::factory()->create([
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $syarat->id,
                'aktif' => true,
                'diunggah_oleh' => $mahasiswa->id,
            ]);
        }

        $pendaftaran = app(YudisiumService::class)->kirimKePa($pengajuan->fresh(['yudisium', 'layanan.persyaratan']), $mahasiswa);

        $this->assertSame(TahapYudisium::VerifikasiPa, $pendaftaran->tahap);
        $this->assertNull($pendaftaran->pengajuan_turnitin_id);
    }

    public function test_halaman_buat_tagihan_memakai_dropdown_tahun_angkatan_dari_data_aktif(): void
    {
        $admin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);

        $prodi = Prodi::factory()->create();
        $mhsAktif = $this->buatMahasiswa([
            'prodi_id' => $prodi->id,
            'angkatan' => '2023',
        ]);
        $mhsAktif->update(['status_akun' => StatusAkun::Aktif]);

        $mhsNonaktif = $this->buatMahasiswa([
            'prodi_id' => $prodi->id,
            'angkatan' => '2018',
        ]);
        $mhsNonaktif->update(['status_akun' => StatusAkun::Nonaktif]);

        $angkatanPerProdi = app(TagihanService::class)
            ->daftarAngkatanAktifPerProdi([$prodi->id]);

        $this->assertSame(['2023'], $angkatanPerProdi[(string) $prodi->id] ?? null);

        $halaman = $this->actingAs($admin)->get(route('dasbor.tagihan.create'));
        $halaman->assertOk();
        $halaman->assertSee('— Pilih tahun angkatan —', false);
        $halaman->assertSee('Tambahkan Tahun');
        $halaman->assertSee('daftarAngkatanTersedia', false);
        $halaman->assertSee('angkatanPerProdi', false);
        $halaman->assertSee('mengikuti mahasiswa aktif pada program studi', false);
    }

    public function test_menu_pembayaran_menampilkan_tab_praktikum_skripsi(): void
    {
        $admin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);

        $halaman = $this->actingAs($admin)->get(route('dasbor.admin-fakultas.pembayaran'));
        $halaman->assertOk();
        $halaman->assertSee('Remedial, Yudisium, serta Tagihan Praktikum/Skripsi');
        $halaman->assertSee('Praktikum &amp; Skripsi', false);
        $halaman->assertSee('Remedial &amp; Yudisium', false);
    }

    /**
     * @param  array<string, mixed>  $profil
     */
    private function buatMahasiswa(array $profil = []): User
    {
        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create(array_merge([
            'user_id' => $mahasiswa->id,
        ], $profil));

        return $mahasiswa;
    }

    private function buatDosenAktif(): User
    {
        $dosen = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create(['user_id' => $dosen->id]);

        return $dosen;
    }
}
