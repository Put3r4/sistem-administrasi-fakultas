<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Layanan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\TransisiStatusService;
use App\Services\YudisiumService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ResidualPutusanKaprodiHilangTest extends TestCase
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

    public function test_rute_dan_method_putusan_digital_kaprodi_tersedia(): void
    {
        $this->assertTrue(Route::has('dasbor.dosen.tugas.yudisium.putus-kaprodi'));
        $this->assertTrue(method_exists(YudisiumService::class, 'putusKaprodi'));
    }

    public function test_admin_wajib_menunggu_status_kaprodi_disetujui(): void
    {
        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create(['user_id' => $mahasiswa->id]);

        $dosenPa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $dosenPa->tetapkanPeran(PeranKode::Dosen);

        $admin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
        ]);

        $pendaftaran = PendaftaranYudisium::query()->create([
            'pengajuan_id' => $pengajuan->id,
            'dosen_pa_id' => $dosenPa->id,
            'tahap' => TahapYudisium::SiapDiajukan,
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Menunggu',
            'judul_skripsi' => 'Judul Residual Kaprodi',
        ]);

        try {
            app(TransisiStatusService::class)->mulaiVerifikasi($pengajuan->fresh(['yudisium', 'layanan']), $admin);
            $this->fail('Verifikasi admin seharusnya ditolak sebelum Kaprodi menyetujui.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tahap_yudisium', $e->errors());
        }

        $pendaftaran->update(['status_kaprodi' => 'Disetujui']);
        $hasil = app(TransisiStatusService::class)->mulaiVerifikasi($pengajuan->fresh(['yudisium', 'layanan']), $admin);

        $this->assertSame(StatusPengajuan::DalamVerifikasi, $hasil->status);
    }

    public function test_migration_normalisasi_menunggu_kaprodi_ke_tahap_aktif(): void
    {
        $mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create(['user_id' => $mahasiswa->id]);

        $dosenPa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $dosenPa->tetapkanPeran(PeranKode::Dosen);

        $layanan = Layanan::query()->where('kode', '15_16')->firstOrFail();
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $pendaftaran = PendaftaranYudisium::query()->create([
            'pengajuan_id' => $pengajuan->id,
            'dosen_pa_id' => $dosenPa->id,
            'tahap' => TahapYudisium::MenungguKaprodi,
            'status_pa' => 'Disetujui',
            'status_kaprodi' => 'Menunggu',
            'judul_skripsi' => 'Judul Legacy Menunggu Kaprodi',
        ]);

        DB::table('migrations')
            ->where('migration', 'like', '%normalisasi_tahap_menunggu_kaprodi_yudisium%')
            ->delete();

        $this->artisan('migrate', [
            '--path' => 'database/migrations/2026_12_14_000854_normalisasi_tahap_menunggu_kaprodi_yudisium.php',
            '--force' => true,
        ])->assertSuccessful();

        $this->assertSame(
            TahapYudisium::SiapDiajukan,
            $pendaftaran->fresh()->tahap
        );
    }
}
