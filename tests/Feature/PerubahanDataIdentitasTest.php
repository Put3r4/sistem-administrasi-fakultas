<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Enums\StatusPermohonanPerubahanData;
use App\Models\AuditLog;
use App\Models\Pengajuan;
use App\Models\PermohonanPerubahanData;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\PerubahanDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerubahanDataIdentitasTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI = 'Sandi#12345';

    private Prodi $prodi;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->prodi = Prodi::factory()->create(['nama' => 'Teknologi Informasi']);
    }

    private function buatMahasiswa(string $nim = '2310550001'): User
    {
        $user = User::factory()->mahasiswa()->create([
            'nama' => 'Mahasiswa Awal',
            'email' => $nim.'@kampus.test',
            'password' => Hash::make(self::SANDI),
        ]);

        ProfilMahasiswa::factory()->create([
            'user_id' => $user->id,
            'nim' => $nim,
            'prodi_id' => $this->prodi->id,
            'angkatan' => (string) max(ProfilMahasiswa::daftarAngkatanTersedia()),
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2003-05-05',
            'alamat' => 'Alamat Awal',
            'no_wa' => '081234567890',
        ]);

        return $user->fresh();
    }

    private function buatDosen(): User
    {
        $user = User::factory()->dosen()->create([
            'nama' => 'Dosen Awal',
            'password' => Hash::make(self::SANDI),
        ]);

        ProfilDosen::factory()->create([
            'user_id' => $user->id,
            'nidn' => '0811223344',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.Kom.',
        ]);

        return $user->fresh();
    }

    private function buatAdminFakultas(): User
    {
        $user = User::factory()->adminFakultas()->create([
            'nama' => 'Admin Fakultas',
            'password' => Hash::make(self::SANDI),
        ]);
        ProfilPejabat::factory()->create(['user_id' => $user->id, 'jabatan_struktural' => 'Admin Tata Usaha Fakultas']);

        return $user->fresh();
    }

    private function buatSuperAdmin(): User
    {
        return User::factory()->superAdmin()->create([
            'nama' => 'Super Admin',
            'password' => Hash::make(self::SANDI),
        ]);
    }

    /**
     * @param  array<string, mixed>  $ganti
     * @return array<string, mixed>
     */
    private function muatanPermohonan(array $ganti = []): array
    {
        return array_merge([
            'kolom' => ['nama', 'nim'],
            'perubahan' => [
                'nama' => 'Mahasiswa Baru Sesuai KTP',
                'nim' => '2310550999',
            ],
            'alasan' => 'Terdapat kesalahan pengetikan saat pendaftaran.',
            'bukti' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf'),
            'password' => self::SANDI,
        ], $ganti);
    }

    private function ajukanLewatLayanan(User $pemohon, array $nilai, string $alasan = 'Koreksi data sesuai dokumen resmi.'): PermohonanPerubahanData
    {
        return app(PerubahanDataService::class)->ajukan(
            $pemohon,
            $nilai,
            $alasan,
            UploadedFile::fake()->create('bukti.pdf', 80, 'application/pdf')
        );
    }

    public function test_mahasiswa_mengajukan_permohonan_dan_data_tidak_langsung_berubah(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $admin = $this->buatAdminFakultas();

        $respons = $this->actingAs($mahasiswa)->post(route('profil.perubahan-data.store'), $this->muatanPermohonan());

        $respons->assertRedirect();
        $respons->assertSessionHasNoErrors();

        $mahasiswa->refresh();
        $this->assertSame('Mahasiswa Awal', $mahasiswa->nama);
        $this->assertSame('2310550001', $mahasiswa->profilMahasiswa->nim);

        $permohonan = PermohonanPerubahanData::with('items')->firstOrFail();
        $this->assertSame(StatusPermohonanPerubahanData::Menunggu, $permohonan->status);
        $this->assertSame($mahasiswa->id, $permohonan->user_id);
        $this->assertEqualsCanonicalizing(['nama', 'nim'], $permohonan->items->pluck('kolom')->all());
        $this->assertNotNull($permohonan->berkas_bukti_id);
        $this->assertSame('2310550001', $permohonan->items->firstWhere('kolom', 'nim')->nilai_lama);

        $this->assertSame(1, $admin->notifications()->count());
        $this->assertDatabaseHas('audit_log', ['aksi' => 'ajukan_perubahan_data', 'user_id' => $mahasiswa->id]);
    }

    public function test_pengajuan_wajib_bukti_kata_sandi_benar_dan_nilai_valid(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa)
            ->post(route('profil.perubahan-data.store'), $this->muatanPermohonan(['bukti' => null]))
            ->assertSessionHasErrors('bukti');

        $this->actingAs($mahasiswa)
            ->post(route('profil.perubahan-data.store'), $this->muatanPermohonan(['password' => 'SandiSalah#1']))
            ->assertSessionHasErrors('password');

        $this->actingAs($mahasiswa)
            ->post(route('profil.perubahan-data.store'), $this->muatanPermohonan([
                'perubahan' => ['nama' => 'AB', 'nim' => 'ABC123'],
            ]))
            ->assertSessionHasErrors(['perubahan.nama', 'perubahan.nim']);

        $this->actingAs($mahasiswa)
            ->post(route('profil.perubahan-data.store'), $this->muatanPermohonan(['kolom' => [], 'perubahan' => []]))
            ->assertSessionHasErrors('kolom');

        $this->assertSame(0, PermohonanPerubahanData::count());
    }

    public function test_nilai_baru_yang_sama_dan_kolom_menunggu_ganda_ditolak(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa)
            ->post(route('profil.perubahan-data.store'), $this->muatanPermohonan([
                'kolom' => ['nama'],
                'perubahan' => ['nama' => 'Mahasiswa Awal'],
            ]))
            ->assertSessionHasErrors('perubahan.nama');

        $this->actingAs($mahasiswa)
            ->post(route('profil.perubahan-data.store'), $this->muatanPermohonan(['kolom' => ['nama'], 'perubahan' => ['nama' => 'Nama Pertama Baru']]))
            ->assertSessionHasNoErrors();

        $this->actingAs($mahasiswa)
            ->post(route('profil.perubahan-data.store'), $this->muatanPermohonan(['kolom' => ['nama'], 'perubahan' => ['nama' => 'Nama Kedua Baru']]))
            ->assertSessionHasErrors('kolom');

        $this->assertSame(1, PermohonanPerubahanData::count());
    }

    public function test_kolom_langsung_tidak_dapat_diajukan_lewat_permohonan_dan_kolom_asing_ditolak(): void
    {
        $mahasiswa = $this->buatMahasiswa();

        $this->actingAs($mahasiswa)
            ->post(route('profil.perubahan-data.store'), $this->muatanPermohonan([
                'kolom' => ['no_wa', 'nidn'],
                'perubahan' => ['no_wa' => '081999999999', 'nidn' => '123'],
            ]))
            ->assertSessionHasErrors('kolom.0')
            ->assertSessionHasErrors('kolom.1');

        $this->assertSame(0, PermohonanPerubahanData::count());
    }

    public function test_admin_fakultas_menyetujui_dan_data_berubah(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $admin = $this->buatAdminFakultas();
        $permohonan = $this->ajukanLewatLayanan($mahasiswa, [
            'nama' => 'Mahasiswa Baru Sesuai KTP',
            'nim' => '2310550999',
            'tanggal_lahir' => '2002-04-04',
            'email' => 'Baru@Kampus.Test',
        ]);

        $this->actingAs($admin)
            ->get(route('dasbor.perubahan-data'))
            ->assertOk()
            ->assertSee('Mahasiswa Awal');

        $this->actingAs($admin)
            ->get(route('dasbor.perubahan-data.show', $permohonan))
            ->assertOk()
            ->assertSee('2310550999');

        $this->actingAs($admin)
            ->post(route('dasbor.perubahan-data.setujui', $permohonan), ['catatan' => 'Sesuai KTP.'])
            ->assertRedirect(route('dasbor.perubahan-data'));

        $mahasiswa->refresh()->load('profilMahasiswa');
        $this->assertSame('Mahasiswa Baru Sesuai KTP', $mahasiswa->nama);
        $this->assertSame('baru@kampus.test', $mahasiswa->email);
        $this->assertSame('2310550999', $mahasiswa->profilMahasiswa->nim);
        $this->assertSame('2002-04-04', $mahasiswa->profilMahasiswa->tanggal_lahir->format('Y-m-d'));

        $permohonan->refresh();
        $this->assertSame(StatusPermohonanPerubahanData::Disetujui, $permohonan->status);
        $this->assertSame($admin->id, $permohonan->diputuskan_oleh);

        $this->assertSame(1, $mahasiswa->notifications()->count());
        $log = AuditLog::where('aksi', 'setujui_perubahan_data')->firstOrFail();
        $this->assertSame('2310550001', $log->data['perubahan']['nim']['lama']);
        $this->assertSame('2310550999', $log->data['perubahan']['nim']['baru']);
    }

    public function test_keunikan_nim_diperiksa_ulang_saat_persetujuan(): void
    {
        $mahasiswa = $this->buatMahasiswa('2310550001');
        $admin = $this->buatAdminFakultas();
        $permohonan = $this->ajukanLewatLayanan($mahasiswa, ['nim' => '2310550777']);

        $this->buatMahasiswa('2310550777');

        $this->actingAs($admin)
            ->post(route('dasbor.perubahan-data.setujui', $permohonan))
            ->assertSessionHasErrors('keputusan');

        $this->assertSame(StatusPermohonanPerubahanData::Menunggu, $permohonan->fresh()->status);
        $this->assertSame('2310550001', $mahasiswa->fresh()->profilMahasiswa->nim);
    }

    public function test_pemohon_tidak_dapat_memutuskan_sendiri_dan_permohonan_staf_hanya_oleh_super_admin(): void
    {
        $adminPemohon = $this->buatAdminFakultas();
        $adminLain = $this->buatAdminFakultas();
        $superAdmin = $this->buatSuperAdmin();
        $permohonan = $this->ajukanLewatLayanan($adminPemohon, ['nama' => 'Admin Fakultas Baru']);

        $this->actingAs($adminPemohon)
            ->get(route('dasbor.perubahan-data.show', $permohonan))
            ->assertForbidden();

        $this->actingAs($adminLain)
            ->post(route('dasbor.perubahan-data.setujui', $permohonan))
            ->assertForbidden();

        $this->actingAs($adminLain)
            ->get(route('dasbor.perubahan-data'))
            ->assertOk()
            ->assertDontSee('Admin Fakultas Baru');

        $this->actingAs($superAdmin)
            ->post(route('dasbor.perubahan-data.setujui', $permohonan))
            ->assertRedirect(route('dasbor.perubahan-data'));

        $this->assertSame('Admin Fakultas Baru', $adminPemohon->fresh()->nama);
    }

    public function test_peringatan_pengajuan_berjalan_wajib_dikonfirmasi_saat_persetujuan(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $admin = $this->buatAdminFakultas();
        Pengajuan::factory()->create(['user_id' => $mahasiswa->id, 'status' => StatusPengajuan::DalamVerifikasi]);
        $permohonan = $this->ajukanLewatLayanan($mahasiswa, ['nama' => 'Mahasiswa Nama Baru']);

        $this->actingAs($admin)
            ->get(route('dasbor.perubahan-data.show', $permohonan))
            ->assertOk()
            ->assertSee('ada pengajuan layanan berjalan');

        $this->actingAs($admin)
            ->post(route('dasbor.perubahan-data.setujui', $permohonan))
            ->assertSessionHasErrors('konfirmasi_peringatan');
        $this->assertSame('Mahasiswa Awal', $mahasiswa->fresh()->nama);

        $this->actingAs($admin)
            ->post(route('dasbor.perubahan-data.setujui', $permohonan), ['konfirmasi_peringatan' => '1'])
            ->assertRedirect(route('dasbor.perubahan-data'));
        $this->assertSame('Mahasiswa Nama Baru', $mahasiswa->fresh()->nama);
    }

    public function test_perubahan_email_tidak_memicu_peringatan_pengajuan(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $admin = $this->buatAdminFakultas();
        Pengajuan::factory()->create(['user_id' => $mahasiswa->id, 'status' => StatusPengajuan::Diajukan]);
        $permohonan = $this->ajukanLewatLayanan($mahasiswa, ['email' => 'email.baru@kampus.test']);

        $this->actingAs($admin)
            ->post(route('dasbor.perubahan-data.setujui', $permohonan))
            ->assertRedirect(route('dasbor.perubahan-data'));

        $this->assertSame('email.baru@kampus.test', $mahasiswa->fresh()->email);
    }

    public function test_penolakan_wajib_alasan_dan_data_tetap(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $admin = $this->buatAdminFakultas();
        $permohonan = $this->ajukanLewatLayanan($mahasiswa, ['nama' => 'Nama Tidak Disetujui']);

        $this->actingAs($admin)
            ->post(route('dasbor.perubahan-data.tolak', $permohonan), ['catatan' => ''])
            ->assertSessionHasErrors('catatan');

        $this->actingAs($admin)
            ->post(route('dasbor.perubahan-data.tolak', $permohonan), ['catatan' => 'Bukti tidak terbaca jelas.'])
            ->assertRedirect(route('dasbor.perubahan-data'));

        $permohonan->refresh();
        $this->assertSame(StatusPermohonanPerubahanData::Ditolak, $permohonan->status);
        $this->assertSame('Bukti tidak terbaca jelas.', $permohonan->catatan_keputusan);
        $this->assertSame('Mahasiswa Awal', $mahasiswa->fresh()->nama);
        $this->assertSame(1, $mahasiswa->notifications()->count());

        $this->actingAs($admin)
            ->post(route('dasbor.perubahan-data.setujui', $permohonan))
            ->assertSessionHasErrors('keputusan');
    }

    public function test_pemohon_dapat_membatalkan_dan_orang_lain_tidak(): void
    {
        $mahasiswa = $this->buatMahasiswa('2310550001');
        $lain = $this->buatMahasiswa('2310550002');
        $permohonan = $this->ajukanLewatLayanan($mahasiswa, ['nama' => 'Nama Akan Dibatalkan']);

        $this->actingAs($lain)
            ->post(route('profil.perubahan-data.batal', $permohonan))
            ->assertForbidden();

        $this->actingAs($mahasiswa)
            ->post(route('profil.perubahan-data.batal', $permohonan))
            ->assertRedirect();

        $this->assertSame(StatusPermohonanPerubahanData::Dibatalkan, $permohonan->fresh()->status);
    }

    public function test_hanya_pemutus_berwenang_yang_mengakses_antrean_dan_bukti(): void
    {
        $mahasiswa = $this->buatMahasiswa('2310550001');
        $lain = $this->buatMahasiswa('2310550002');
        $admin = $this->buatAdminFakultas();
        $dekan = User::factory()->dekan()->create();
        $permohonan = $this->ajukanLewatLayanan($mahasiswa, ['nama' => 'Nama Bukti Rahasia']);

        $this->actingAs($lain)->get(route('dasbor.perubahan-data'))->assertForbidden();
        $this->actingAs($dekan)->get(route('dasbor.perubahan-data'))->assertForbidden();
        $this->actingAs($lain)->get(route('dasbor.perubahan-data.show', $permohonan))->assertForbidden();

        $idBerkas = $permohonan->berkas_bukti_id;
        $this->actingAs($lain)->get(route('berkas.lihat', $idBerkas))->assertForbidden();
        $this->actingAs($dekan)->get(route('berkas.lihat', $idBerkas))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('berkas.lihat', $idBerkas))->assertOk();
        $this->actingAs($admin)->get(route('berkas.lihat', $idBerkas))->assertOk();
    }

    public function test_dosen_mengajukan_perubahan_nidn_prodi_dan_gelar_disetujui_super_admin(): void
    {
        $dosen = $this->buatDosen();
        $superAdmin = $this->buatSuperAdmin();
        $prodiBaru = Prodi::factory()->create(['nama' => 'Sistem Informasi']);

        $this->actingAs($dosen)
            ->post(route('profil.perubahan-data.store'), $this->muatanPermohonan([
                'kolom' => ['nidn', 'prodi_dosen', 'gelar'],
                'perubahan' => ['nidn' => '0899887766', 'prodi_dosen' => (string) $prodiBaru->id, 'gelar' => 'Dr.'],
            ]))
            ->assertSessionHasNoErrors();

        $permohonan = PermohonanPerubahanData::firstOrFail();

        $this->actingAs($superAdmin)
            ->post(route('dasbor.perubahan-data.setujui', $permohonan))
            ->assertRedirect();

        $dosen->refresh()->load('profilDosen');
        $this->assertSame('0899887766', $dosen->profilDosen->nidn);
        $this->assertSame($prodiBaru->id, (int) $dosen->profilDosen->prodi_id);
        $this->assertSame('Dr.', $dosen->profilDosen->gelar);
    }

    public function test_halaman_profil_menampilkan_kartu_dinamis_dan_riwayat(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $this->ajukanLewatLayanan($mahasiswa, ['nama' => 'Nama Pada Riwayat']);

        $this->actingAs($mahasiswa)
            ->get(route('profil'))
            ->assertOk()
            ->assertSee('Ajukan Perubahan Data Identitas')
            ->assertSee('name="kolom[]"', false)
            ->assertSee('value="nim"', false)
            ->assertSee('name="perubahan[tanggal_lahir]"', false)
            ->assertSee('Nama Pada Riwayat')
            ->assertSee('Menunggu Keputusan');
    }

    public function test_pembaruan_kontak_langsung_tidak_dapat_mengubah_identitas(): void
    {
        $dosen = $this->buatDosen();

        $this->actingAs($dosen)
            ->put(route('profil.update'), [
                'nama' => 'Nama Diam-diam',
                'gelar' => 'Prof.',
                'nidn' => '9999',
                'no_wa' => '08123456789012',
            ])
            ->assertSessionHasErrors('no_wa');

        $this->actingAs($dosen)
            ->put(route('profil.update'), [
                'nama' => 'Nama Diam-diam',
                'gelar' => 'Prof.',
                'nidn' => '9999',
                'no_wa' => '081234567890',
            ])
            ->assertSessionHasNoErrors();

        $dosen->refresh()->load('profilDosen');
        $this->assertSame('Dosen Awal', $dosen->nama);
        $this->assertSame('M.Kom.', $dosen->profilDosen->gelar);
        $this->assertSame('0811223344', $dosen->profilDosen->nidn);
        $this->assertSame('081234567890', $dosen->profilDosen->no_wa);
    }

    public function test_super_admin_mengubah_langsung_dengan_log_khusus_super_admin(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $superAdmin = $this->buatSuperAdmin();
        $dekan = User::factory()->dekan()->create(['nama' => 'Dekan Uji']);

        $this->actingAs($superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.ubah-identitas', $mahasiswa), [
                'kolom' => ['nama', 'nim', 'no_wa'],
                'perubahan' => ['nama' => 'Nama Koreksi Super Admin', 'nim' => '2310550555', 'no_wa' => '081200000001'],
                'alasan' => 'Koreksi atas laporan kesalahan data.',
                'password' => 'SandiSalah#1',
            ])
            ->assertSessionHasErrors('password');

        $this->actingAs($superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.ubah-identitas', $mahasiswa), [
                'kolom' => ['nama', 'nim', 'no_wa'],
                'perubahan' => ['nama' => 'Nama Koreksi Super Admin', 'nim' => '2310550555', 'no_wa' => '081200000001'],
                'alasan' => 'Koreksi atas laporan kesalahan data.',
                'password' => self::SANDI,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $mahasiswa->refresh()->load('profilMahasiswa');
        $this->assertSame('Nama Koreksi Super Admin', $mahasiswa->nama);
        $this->assertSame('2310550555', $mahasiswa->profilMahasiswa->nim);
        $this->assertSame('081200000001', $mahasiswa->profilMahasiswa->no_wa);
        $this->assertSame(0, $mahasiswa->notifications()->count());

        $log = AuditLog::where('aksi', PerubahanDataService::AKSI_UBAH_LANGSUNG)->firstOrFail();
        $this->assertSame('Koreksi atas laporan kesalahan data.', $log->data['alasan']);
        $this->assertSame('2310550001', $log->data['perubahan']['nim']['lama']);

        $this->actingAs($superAdmin)
            ->get(route('dasbor.super-admin.audit-log'))
            ->assertOk()
            ->assertSee(PerubahanDataService::AKSI_UBAH_LANGSUNG);

        $this->actingAs($dekan)
            ->get(route('dasbor.dekan.audit-log'))
            ->assertOk()
            ->assertDontSee(PerubahanDataService::AKSI_UBAH_LANGSUNG);

        $this->actingAs($superAdmin)
            ->get(route('dasbor.super-admin.kelola-akun.detail', $mahasiswa))
            ->assertOk()
            ->assertSee('Ubah Identitas Langsung')
            ->assertSee('Log Perubahan Langsung');
    }

    public function test_ubah_langsung_hanya_untuk_super_admin_dan_tanpa_perubahan_ditolak(): void
    {
        $mahasiswa = $this->buatMahasiswa();
        $admin = $this->buatAdminFakultas();
        $superAdmin = $this->buatSuperAdmin();

        $muatan = [
            'kolom' => ['nama'],
            'perubahan' => ['nama' => 'Mahasiswa Awal'],
            'alasan' => 'Koreksi atas laporan kesalahan data.',
            'password' => self::SANDI,
        ];

        $this->actingAs($admin)
            ->post(route('dasbor.super-admin.kelola-akun.ubah-identitas', $mahasiswa), $muatan)
            ->assertForbidden();

        $this->actingAs($mahasiswa)
            ->post(route('dasbor.super-admin.kelola-akun.ubah-identitas', $mahasiswa), $muatan)
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.ubah-identitas', $mahasiswa), $muatan)
            ->assertSessionHasErrors('kolom');

        $this->assertSame(0, AuditLog::where('aksi', PerubahanDataService::AKSI_UBAH_LANGSUNG)->count());
    }
}
