<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\KategoriInventaris;
use App\Models\PeminjamanInventaris;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\Ruangan;
use App\Models\User;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PelestarianScrollDanTabTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodiIf;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $dosenKalab;

    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            RuanganSeeder::class,
            AkunSuperAdminSeeder::class,
        ]);

        $this->prodiIf = Prodi::where('kode', 'IF')->firstOrFail();
        $this->superAdmin = User::where('email', 'superadmin@frs.test')->firstOrFail();

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Fakultas Scroll',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->dekan = User::factory()->create([
            'nama' => 'Dekan Scroll',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'nip_nidn' => '197001011999011002',
            'jabatan_struktural' => 'Dekan',
            'no_wa' => '081234567890',
        ]);

        $this->dosenKalab = User::factory()->create([
            'nama' => 'Dosen Kalab Scroll',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dosenKalab->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosenKalab->id,
            'nidn' => '0899887700',
            'prodi_id' => $this->prodiIf->id,
            'no_wa' => '081234567891',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->dosenKalab->id,
            'jenis' => JenisJabatan::KepalaLab,
            'prodi_id' => $this->prodiIf->id,
            'nama_lab' => 'Lab Dasar',
            'mulai' => now()->subMonth()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Mahasiswa Scroll',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => '2410550999',
            'angkatan' => '2024',
            'no_wa' => '081234567892',
        ]);
    }

    public function test_layanan_saya_dan_antrean_memuat_skrip_scroll_global_serta_mempertahankan_status_saat_cari(): void
    {
        $resMhs = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.layanan-saya', ['status' => 'Perlu Revisi']));

        $resMhs->assertStatus(200);
        $resMhs->assertSee('FrsPageScroll', false);
        $resMhs->assertSee('frs_page_scroll_restore', false);
        $resMhs->assertSee('HTMLFormElement.prototype.submit', false);
        $resMhs->assertSee('<input type="hidden" name="status" value="Perlu Revisi">', false);
        $resMhs->assertSee('data-skip-submit-lock="true"', false);
        $resMhs->assertSee('status=Diajukan', false);
        $resMhs->assertDontSee("this.form.querySelector('input[name=status]'); if (h) h.disabled = true;", false);

        $resAntrean = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index', ['status' => 'Perlu Revisi']));

        $resAntrean->assertStatus(200);
        $resAntrean->assertSee('FrsPageScroll', false);
        $resAntrean->assertSee('<input type="hidden" name="status" value="Perlu Revisi">', false);
        $resAntrean->assertSee('data-skip-submit-lock="true"', false);
        $resAntrean->assertSee('status=Diajukan', false);
        $resAntrean->assertDontSee("this.form.querySelector('input[name=status]'); if (h) h.disabled = true;", false);
    }

    public function test_pembayaran_memakai_skrip_scroll_global_tanpa_duplikasi_inline(): void
    {
        $res = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran'));

        $res->assertStatus(200);
        $res->assertSee('FrsPageScroll', false);
        $res->assertDontSee('frs_pembayaran_scroll_y');
        $res->assertDontSee('data-simpan-scroll-pembayaran');
        $res->assertDontSee('data-simpan-scroll-form-pembayaran');
    }

    public function test_sarpras_dan_laboratorium_mempertahankan_tab_aktif_dan_query_paginasi(): void
    {
        $labDasar = Ruangan::where('nama', 'Laboratorium Dasar')->firstOrFail();
        $kategori = KategoriInventaris::first() ?? KategoriInventaris::create(['nama' => 'Elektronik']);
        $inventaris = Inventaris::create([
            'kode' => 'INV-SCROLL-01',
            'nama' => 'Oscilloscope Digital',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $labDasar->id,
            'total' => 20,
            'tersedia' => 20,
            'aktif' => true,
        ]);

        $tanggal = now('Asia/Makassar')->addDays(3)->toDateString();
        for ($i = 1; $i <= 12; $i++) {
            $pinjam = PeminjamanInventaris::create([
                'nomor_peminjaman' => sprintf('PINJAM-B-202612-%04d', $i),
                'user_id' => $this->mahasiswa->id,
                'tanggal_pinjam' => $tanggal,
                'rencana_kembali' => $tanggal,
                'keperluan' => "Praktikum #{$i}",
                'status' => StatusPeminjamanInventaris::Diajukan,
            ]);
            DetailPeminjamanInventaris::create([
                'peminjaman_id' => $pinjam->id,
                'inventaris_id' => $inventaris->id,
                'jumlah_pinjam' => 1,
                'kondisi_awal' => 'Baik',
            ]);
        }

        // Sarpras Admin
        $resSarprasTab = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.sarpras', ['tab' => 'inventaris']));
        $resSarprasTab->assertStatus(200);
        $resSarprasTab->assertSee("tabAktif: 'inventaris'", false);
        $resSarprasTab->assertSee('page_inventaris=2', false);
        $resSarprasTab->assertSee('tab=inventaris', false);

        $resSarprasPage = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.sarpras', ['page_inventaris' => 2]));
        $resSarprasPage->assertStatus(200);
        $resSarprasPage->assertSee("tabAktif: 'inventaris'", false);

        // Laboratorium Kalab
        $resLabTab = $this->actingAs($this->dosenKalab)
            ->get(route('dasbor.dosen.laboratorium', ['tab' => 'inventaris']));
        $resLabTab->assertStatus(200);
        $resLabTab->assertSee("tabAktif: 'inventaris'", false);
        $resLabTab->assertSee('page_inventaris=2', false);
        $resLabTab->assertSee('tab=inventaris', false);

        $resLabPage = $this->actingAs($this->dosenKalab)
            ->get(route('dasbor.dosen.laboratorium', ['page_inventaris' => 2]));
        $resLabPage->assertStatus(200);
        $resLabPage->assertSee("tabAktif: 'inventaris'", false);
    }

    public function test_periode_akademik_dan_jabatan_dosen_mempertahankan_tab_aktif(): void
    {
        $resPeriode = $this->actingAs($this->dekan)
            ->get(route('dasbor.dekan.periode-akademik', ['tab' => 'jadwal']));

        $resPeriode->assertStatus(200);
        $resPeriode->assertSee("tabAktif: 'jadwal'", false);
        $resPeriode->assertSee('<input type="hidden" name="tab" :value="tabAktif">', false);

        $resJabatan = $this->actingAs($this->superAdmin)
            ->get(route('dasbor.super-admin.jabatan-dosen'));

        $resJabatan->assertStatus(200);
        $resJabatan->assertSee('frs_tab_jabatan_dosen_prodi', false);
    }
}
