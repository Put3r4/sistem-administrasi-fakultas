<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\JabatanDosen;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ValidasiRangkapKaprodiSekprodiTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodiIf;

    protected Prodi $prodiTe;

    protected User $superAdmin;

    protected User $dosen1;

    protected User $dosen2;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
        ]);

        $this->prodiIf = Prodi::where('kode', 'IF')->firstOrFail();
        $this->prodiTe = Prodi::where('kode', 'TE')->firstOrFail();

        $this->superAdmin = User::factory()->create([
            'nama' => 'Super Admin FRS',
            'email' => 'superadmin@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        $this->dosen1 = User::factory()->create([
            'nama' => 'Dr. Dosen Satu',
            'email' => 'dosen1@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dosen1->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosen1->id,
            'nidn' => '0801010101',
            'prodi_id' => $this->prodiIf->id,
        ]);

        $this->dosen2 = User::factory()->create([
            'nama' => 'Dr. Dosen Dua',
            'email' => 'dosen2@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dosen2->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosen2->id,
            'nidn' => '0802020202',
            'prodi_id' => $this->prodiIf->id,
        ]);
    }

    public function test_model_menolak_satu_dosen_merangkap_kaprodi_dan_sekprodi(): void
    {
        JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        // Kaprodi + Kepala Lab tetap diizinkan
        $kepalaLab = JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::KepalaLab,
            'prodi_id' => $this->prodiIf->id,
            'nama_lab' => 'Lab Rekayasa Perangkat Lunak',
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);
        $this->assertTrue($kepalaLab->apakahAktif());

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('tidak dapat merangkap jabatan');

        // Sekprodi di prodi lain pun ditolak bila sudah aktif Kaprodi
        JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Sekprodi,
            'prodi_id' => $this->prodiTe->id,
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);
    }

    public function test_model_menolak_kaprodi_bila_sudah_menjabat_sekprodi_dan_menolak_dua_kaprodi(): void
    {
        JabatanDosen::create([
            'dosen_id' => $this->dosen2->id,
            'jenis' => JenisJabatan::Sekprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        try {
            JabatanDosen::create([
                'dosen_id' => $this->dosen2->id,
                'jenis' => JenisJabatan::Kaprodi,
                'prodi_id' => $this->prodiIf->id,
                'mulai' => now()->toDateString(),
            ]);
            $this->fail('Harusnya melempar DomainException karena sudah aktif sebagai Sekprodi.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('tidak dapat merangkap jabatan', $e->getMessage());
        }

        // Menolak 2 Kaprodi pada 1 dosen yang sama
        JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->toDateString(),
        ]);

        $this->expectException(DomainException::class);
        JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiTe->id,
            'mulai' => now()->toDateString(),
        ]);
    }

    public function test_kelola_akun_menolak_kaprodi_dan_sekprodi_bersamaan_serta_mengizinkan_peralihan_bersih(): void
    {
        // 1. Ditolak bila kaprodi_prodi_id dan sekprodi_prodi_id diisi bersamaan
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen1), [
                'peran_kodes' => ['dosen'],
                'dosen_prodi_id' => $this->prodiIf->id,
                'kaprodi_prodi_id' => $this->prodiIf->id,
                'sekprodi_prodi_id' => $this->prodiIf->id,
            ])
            ->assertSessionHasErrors('sekprodi_prodi_id');

        $this->assertDatabaseCount('jabatan_dosen', 0);

        // 2. Tetapkan sebagai Sekprodi IF terlebih dahulu + Kepala Lab
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen1), [
                'peran_kodes' => ['dosen'],
                'dosen_prodi_id' => $this->prodiIf->id,
                'sekprodi_prodi_id' => $this->prodiIf->id,
                'kepala_lab_prodi_id' => $this->prodiIf->id,
                'nama_lab' => 'Lab Sistem Cerdas',
            ])
            ->assertSessionHas('status');

        $this->assertTrue($this->dosen1->fresh()->punyaJabatan(JenisJabatan::Sekprodi, $this->prodiIf));
        $this->assertTrue($this->dosen1->fresh()->punyaJabatan(JenisJabatan::KepalaLab, $this->prodiIf));

        // 3. Kuota Sekprodi IF hanya 1: dosen2 ditolak menempati Sekprodi IF
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen2), [
                'peran_kodes' => ['dosen'],
                'dosen_prodi_id' => $this->prodiIf->id,
                'sekprodi_prodi_id' => $this->prodiIf->id,
            ])
            ->assertSessionHasErrors('peran_kodes');

        // 4. Alihkan dosen1 secara bersih dari Sekprodi IF menjadi Kaprodi IF dalam satu simpan
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen1), [
                'peran_kodes' => ['dosen'],
                'dosen_prodi_id' => $this->prodiIf->id,
                'kaprodi_prodi_id' => $this->prodiIf->id,
                'kepala_lab_prodi_id' => $this->prodiIf->id,
                'nama_lab' => 'Lab Sistem Cerdas',
            ])
            ->assertSessionHas('status');

        $freshDosen1 = $this->dosen1->fresh();
        $this->assertFalse($freshDosen1->punyaJabatan(JenisJabatan::Sekprodi, $this->prodiIf));
        $this->assertTrue($freshDosen1->punyaJabatan(JenisJabatan::Kaprodi, $this->prodiIf));
        $this->assertTrue($freshDosen1->punyaJabatan(JenisJabatan::KepalaLab, $this->prodiIf));

        // 5. Setelah slot Sekprodi IF dilepas dosen1, dosen2 kini sah ditetapkan sebagai Sekprodi IF
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $this->dosen2), [
                'peran_kodes' => ['dosen'],
                'dosen_prodi_id' => $this->prodiIf->id,
                'sekprodi_prodi_id' => $this->prodiIf->id,
            ])
            ->assertSessionHas('status');

        $this->assertTrue($this->dosen2->fresh()->punyaJabatan(JenisJabatan::Sekprodi, $this->prodiIf));
    }

    public function test_manajemen_jabatan_dosen_menolak_tetapkan_dan_ganti_bila_dosen_sudah_menjabat_kaprodi_atau_sekprodi(): void
    {
        $jabatanKaprodi = JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        // Tidak boleh menetapkan dosen1 (Kaprodi IF) sebagai Sekprodi IF
        $this->actingAs($this->superAdmin)
            ->post(route('jabatan-dosen.simpan'), [
                'dosen_id' => $this->dosen1->id,
                'jenis' => JenisJabatan::Sekprodi->value,
                'prodi_id' => $this->prodiIf->id,
                'mulai' => now()->format('d/m/Y'),
            ])
            ->assertSessionHasErrors('dosen_id');

        // Tetapkan dosen2 sebagai Sekprodi TE
        $jabatanSekprodiTe = JabatanDosen::create([
            'dosen_id' => $this->dosen2->id,
            'jenis' => JenisJabatan::Sekprodi,
            'prodi_id' => $this->prodiTe->id,
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        // Tidak boleh mengganti Kaprodi IF dengan dosen2 karena dosen2 sedang aktif sebagai Sekprodi TE
        $this->actingAs($this->superAdmin)
            ->post(route('jabatan-dosen.ganti'), [
                'jabatan_lama_id' => $jabatanKaprodi->id,
                'dosen_baru_id' => $this->dosen2->id,
                'alasan' => 'Rotasi pimpinan program studi',
                'mulai' => now()->format('d/m/Y'),
            ])
            ->assertSessionHasErrors('dosen_baru_id');

        // Tidak boleh mengganti Sekprodi TE dengan dosen1 karena dosen1 sedang aktif sebagai Kaprodi IF
        $this->actingAs($this->superAdmin)
            ->post(route('jabatan-dosen.ganti'), [
                'jabatan_lama_id' => $jabatanSekprodiTe->id,
                'dosen_baru_id' => $this->dosen1->id,
                'alasan' => 'Rotasi sekretaris program studi',
                'mulai' => now()->format('d/m/Y'),
            ])
            ->assertSessionHasErrors('dosen_baru_id');
    }
}
