<?php

namespace Tests\Feature;

use App\Enums\StatusAkun;
use App\Models\AuditLog;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Notifications\RelasiDiminta;
use Database\Seeders\AkunSuperAdminSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SetujuiAkunMassalTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected Prodi $prodiInformatika;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(AkunSuperAdminSeeder::class);

        $this->superAdmin = User::where('email', 'superadmin@frs.test')->firstOrFail();
        $this->prodiInformatika = Prodi::where('kode', 'IF')->firstOrFail();
    }

    public function test_super_admin_menyetujui_mahasiswa_dan_dosen_sekaligus(): void
    {
        $mahasiswa = $this->buatMenunggu('mahasiswa', 'Sari Mahasiswa');
        $dosen = $this->buatMenunggu('dosen', 'Budi Dosen');
        $admin = $this->buatMenunggu('adminFakultas', 'Admin Tidak Ikut');

        $response = $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.verifikasi-setujui-massal'), [
                'ids' => [$mahasiswa->id, $dosen->id],
            ]);

        $response->assertRedirect(route('dasbor.super-admin.verifikasi-akun'));
        $response->assertSessionHas('status', '2 akun Mahasiswa dan Dosen berhasil disetujui dan telah aktif.');

        $this->assertSame(StatusAkun::Aktif->value, $mahasiswa->fresh()->status_akun);
        $this->assertSame(StatusAkun::Aktif->value, $dosen->fresh()->status_akun);
        $this->assertSame(StatusAkun::Menunggu->value, $admin->fresh()->status_akun);
        $this->assertSame(2, AuditLog::where('aksi', 'verifikasi_akun_disetujui')->count());
    }

    public function test_persetujuan_massal_mahasiswa_membuat_relasi_pa_yang_menunggu_konfirmasi(): void
    {
        Notification::fake();

        $dosenPa = User::factory()->dosen()->create([
            'status_akun' => StatusAkun::Aktif->value,
        ]);
        $mahasiswa = $this->buatMenunggu('mahasiswa', 'Ani Berelasi');
        ProfilMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2410550099',
            'prodi_id' => $this->prodiInformatika->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-03-10',
            'alamat' => 'Jl. Pendidikan No. 1',
            'no_wa' => '081234567890',
            'dosen_pa_sementara_id' => $dosenPa->id,
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.super-admin.verifikasi-setujui-massal'), [
                'ids' => [$mahasiswa->id],
            ])
            ->assertRedirect(route('dasbor.super-admin.verifikasi-akun'))
            ->assertSessionHas('status', '1 akun Mahasiswa dan Dosen berhasil disetujui dan telah aktif.');

        $this->assertDatabaseHas('relasi_akademik', [
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosenPa->id,
            'jenis' => 'pa',
            'status' => 'menunggu_konfirmasi',
        ]);
        $relasi = RelasiAkademik::where('mahasiswa_id', $mahasiswa->id)->firstOrFail();
        Notification::assertSentTo($dosenPa, RelasiDiminta::class, function (RelasiDiminta $notifikasi) use ($mahasiswa, $relasi): bool {
            return $notifikasi->mahasiswa->is($mahasiswa) && $notifikasi->relasi->is($relasi);
        });
    }

    #[DataProvider('peranDiLuarPersetujuanMassal')]
    public function test_persetujuan_massal_menolak_campuran_dengan_peran_lain_tanpa_mengaktifkan_siapa_pun(string $state, string $nama): void
    {
        $mahasiswa = $this->buatMenunggu('mahasiswa', 'Mahasiswa Aman');
        $lain = $this->buatMenunggu($state, $nama);

        $response = $this->actingAs($this->superAdmin)
            ->from(route('dasbor.super-admin.verifikasi-akun'))
            ->post(route('dasbor.super-admin.verifikasi-setujui-massal'), [
                'ids' => [$mahasiswa->id, $lain->id],
            ]);

        $response->assertRedirect(route('dasbor.super-admin.verifikasi-akun'));
        $response->assertSessionHasErrors([
            'ids' => 'Persetujuan massal hanya untuk akun Mahasiswa dan Dosen yang masih menunggu verifikasi. Akun lain harus diverifikasi satu per satu.',
        ]);
        $this->assertSame(StatusAkun::Menunggu->value, $mahasiswa->fresh()->status_akun);
        $this->assertSame(StatusAkun::Menunggu->value, $lain->fresh()->status_akun);
        $this->assertSame(0, AuditLog::where('aksi', 'verifikasi_akun_disetujui')->count());
    }

    public function test_dosen_yang_juga_memegang_peran_struktural_tidak_bisa_disetujui_massal(): void
    {
        $dosen = $this->buatMenunggu('dosen', 'Dosen Sekaligus Dekan');
        $dosen->tetapkanPeran('dekan');

        $response = $this->actingAs($this->superAdmin)
            ->from(route('dasbor.super-admin.verifikasi-akun'))
            ->post(route('dasbor.super-admin.verifikasi-setujui-massal'), [
                'ids' => [$dosen->id],
            ]);

        $response->assertRedirect(route('dasbor.super-admin.verifikasi-akun'));
        $response->assertSessionHasErrors('ids');
        $this->assertSame(StatusAkun::Menunggu->value, $dosen->fresh()->status_akun);
    }

    public function test_akun_yang_sudah_aktif_tidak_ikut_tersetujui_massal(): void
    {
        $menunggu = $this->buatMenunggu('mahasiswa', 'Masih Menunggu');
        $aktif = User::factory()->dosen()->create([
            'nama' => 'Sudah Aktif',
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->from(route('dasbor.super-admin.verifikasi-akun'))
            ->post(route('dasbor.super-admin.verifikasi-setujui-massal'), [
                'ids' => [$menunggu->id, $aktif->id],
            ]);

        $response->assertRedirect(route('dasbor.super-admin.verifikasi-akun'));
        $response->assertSessionHasErrors('ids');
        $this->assertSame(StatusAkun::Menunggu->value, $menunggu->fresh()->status_akun);
        $this->assertSame(StatusAkun::Aktif->value, $aktif->fresh()->status_akun);
    }

    public function test_permintaan_tanpa_pilihan_gagal_validasi(): void
    {
        $response = $this->actingAs($this->superAdmin)
            ->from(route('dasbor.super-admin.verifikasi-akun'))
            ->post(route('dasbor.super-admin.verifikasi-setujui-massal'), []);

        $response->assertRedirect(route('dasbor.super-admin.verifikasi-akun'));
        $response->assertSessionHasErrors([
            'ids' => 'Pilih minimal satu akun Mahasiswa atau Dosen untuk disetujui.',
        ]);
    }

    public function test_tamu_yang_mengirim_persetujuan_massal_diarahkan_ke_login(): void
    {
        $mahasiswa = $this->buatMenunggu('mahasiswa', 'Tidak Boleh Tamu');

        $this->post(route('dasbor.super-admin.verifikasi-setujui-massal'), [
            'ids' => [$mahasiswa->id],
        ])->assertRedirect(route('login'));

        $this->assertSame(StatusAkun::Menunggu->value, $mahasiswa->fresh()->status_akun);
    }

    public function test_mahasiswa_aktif_tidak_boleh_menyetujui_akun_massal(): void
    {
        $pemohon = $this->buatMenunggu('dosen', 'Menunggu Dosen');
        $mahasiswa = User::factory()->mahasiswa()->create([
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        $this->actingAs($mahasiswa)
            ->post(route('dasbor.super-admin.verifikasi-setujui-massal'), [
                'ids' => [$pemohon->id],
            ])
            ->assertForbidden();

        $this->assertSame(StatusAkun::Menunggu->value, $pemohon->fresh()->status_akun);
    }

    public function test_halaman_antrean_hanya_menampilkan_centang_untuk_mahasiswa_dan_dosen(): void
    {
        $mahasiswa = $this->buatMenunggu('mahasiswa', 'Centang Mahasiswa');
        $dosen = $this->buatMenunggu('dosen', 'Centang Dosen');
        $dekan = $this->buatMenunggu('dekan', 'Tanpa Centang Dekan');
        $wakil = $this->buatMenunggu('wakilDekan', 'Tanpa Centang Wakil');
        $admin = $this->buatMenunggu('adminFakultas', 'Tanpa Centang Admin');

        $response = $this->actingAs($this->superAdmin)
            ->get(route('dasbor.super-admin.verifikasi-akun'));

        $response->assertOk();
        $response->assertSee('Setujui Terpilih');
        $response->assertSee('Persetujuan massal hanya untuk Mahasiswa dan Dosen pada halaman ini.');
        $response->assertSee('data-pilih-massal="'.$mahasiswa->id.'"', false);
        $response->assertSee('data-pilih-massal="'.$dosen->id.'"', false);
        $response->assertDontSee('data-pilih-massal="'.$dekan->id.'"', false);
        $response->assertDontSee('data-pilih-massal="'.$wakil->id.'"', false);
        $response->assertDontSee('data-pilih-massal="'.$admin->id.'"', false);
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function peranDiLuarPersetujuanMassal(): array
    {
        return [
            'dekan' => ['dekan', 'Calon Dekan'],
            'wakil dekan' => ['wakilDekan', 'Calon Wakil Dekan'],
            'admin fakultas' => ['adminFakultas', 'Calon Admin Fakultas'],
        ];
    }

    private function buatMenunggu(string $state, string $nama): User
    {
        return User::factory()->{$state}()->create([
            'nama' => $nama,
            'status_akun' => StatusAkun::Menunggu->value,
        ]);
    }
}
