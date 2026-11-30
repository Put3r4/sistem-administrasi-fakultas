<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusRelasi;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\JabatanDosen;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\RelasiAkademik;
use App\Models\User;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM23HakAksesDanPengalihPeranTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wakilDekan;

    protected User $dosenBiasa;

    protected User $dosenKaprodi;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $akunMenunggu;

    protected User $akunDitolak;

    protected User $akunNonaktif;

    protected Prodi $prodiIf;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        Cache::flush();

        $this->prodiIf = Prodi::create([
            'kode' => 'IF',
            'nama' => 'Informatika',
        ]);

        $this->superAdmin = $this->buatPenggunaDenganPeran('Super Admin', 'superadmin@frs.test', PeranKode::SuperAdmin);
        $this->adminFakultas = $this->buatPenggunaDenganPeran('Admin TU', 'admintu@frs.test', PeranKode::AdminFakultas);
        $this->dekan = $this->buatPenggunaDenganPeran('Dekan FRS', 'dekan@frs.test', PeranKode::Dekan);
        $this->wakilDekan = $this->buatPenggunaDenganPeran('Wadek FRS', 'wadek@frs.test', PeranKode::WakilDekan);
        $this->dosenBiasa = $this->buatPenggunaDenganPeran('Dosen Rodianto', 'rodianto@uts.ac.id', PeranKode::Dosen);
        $this->dosenKaprodi = $this->buatPenggunaDenganPeran('Kaprodi Nora', 'nora@uts.ac.id', PeranKode::Dosen);
        $this->mahasiswa = $this->buatPenggunaDenganPeran('Mahasiswa Ahmad', 'ahmad@uts.ac.id', PeranKode::Mahasiswa);
        $this->mahasiswaLain = $this->buatPenggunaDenganPeran('Mahasiswa Budi', 'budi@uts.ac.id', PeranKode::Mahasiswa);

        // Jabatan struktural untuk Kaprodi Nora
        JabatanDosen::create([
            'dosen_id' => $this->dosenKaprodi->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        // Akun khusus status
        $this->akunMenunggu = $this->buatPenggunaDenganPeran('Menunggu', 'menunggu@frs.test', PeranKode::Mahasiswa, StatusAkun::Menunggu);
        $this->akunDitolak = $this->buatPenggunaDenganPeran('Ditolak', 'ditolak@frs.test', PeranKode::Mahasiswa, StatusAkun::Ditolak);
        $this->akunNonaktif = $this->buatPenggunaDenganPeran('Nonaktif', 'nonaktif@frs.test', PeranKode::Mahasiswa, StatusAkun::Nonaktif);
    }

    protected function buatPenggunaDenganPeran(
        string $nama,
        string $email,
        PeranKode $peranKode,
        StatusAkun $status = StatusAkun::Aktif,
    ): User {
        $user = User::create([
            'nama' => $nama,
            'email' => $email,
            'password' => bcrypt('Password123#'),
            'status_akun' => $status,
            'berlaku_hingga' => $peranKode === PeranKode::SuperAdmin ? null : now()->addYears(4),
        ]);

        $peran = Peran::where('kode', $peranKode->value)->first();
        if ($peran) {
            $user->perans()->attach($peran);
        }

        return $user;
    }

    /**
     * 1. Data-driven Matriks Hak Akses: Verifikasi Akun (/dasbor/super-admin/verifikasi-akun).
     * Hanya Super Admin yang berhak (200), pengguna lain 403, tamu/akun tidak aktif 302.
     */
    public function test_matriks_akses_rute_verifikasi_akun(): void
    {
        $url = route('dasbor.super-admin.verifikasi-akun');

        // Tamu -> 302 ke login
        $this->get($url)->assertStatus(302)->assertRedirect(route('login'));

        // Status akun non-aktif -> 302
        $this->actingAs($this->akunMenunggu)->get($url)->assertStatus(302)->assertRedirect(route('status-akun'));
        $this->actingAs($this->akunDitolak)->get($url)->assertStatus(302)->assertRedirect(route('status-akun'));
        $this->actingAs($this->akunNonaktif)->get($url)->assertStatus(302)->assertRedirect(route('login'));

        // Peran tidak berwenang -> 403
        $this->actingAs($this->mahasiswa)->get($url)->assertStatus(403);
        $this->actingAs($this->dosenBiasa)->get($url)->assertStatus(403);
        $this->actingAs($this->dosenKaprodi)->get($url)->assertStatus(403);
        $this->actingAs($this->adminFakultas)->get($url)->assertStatus(403);
        $this->actingAs($this->dekan)->get($url)->assertStatus(403);
        $this->actingAs($this->wakilDekan)->get($url)->assertStatus(403);

        // Super Admin -> 200
        $this->actingAs($this->superAdmin)->get($url)->assertStatus(200);
    }

    /**
     * 2. Data-driven Matriks Hak Akses: Kelola Akun (/dasbor/super-admin/kelola-akun).
     * Hanya Super Admin yang berhak (200).
     */
    public function test_matriks_akses_rute_kelola_akun(): void
    {
        $url = route('dasbor.super-admin.kelola-akun');

        $this->get($url)->assertStatus(302)->assertRedirect(route('login'));
        $this->actingAs($this->mahasiswa)->get($url)->assertStatus(403);
        $this->actingAs($this->dosenBiasa)->get($url)->assertStatus(403);
        $this->actingAs($this->adminFakultas)->get($url)->assertStatus(403);
        $this->actingAs($this->wakilDekan)->get($url)->assertStatus(403);
        $this->actingAs($this->dekan)->get($url)->assertStatus(403);

        $this->actingAs($this->superAdmin)->get($url)->assertStatus(200);
    }

    /**
     * 3. Data-driven Matriks Hak Akses: Kelola Jabatan Dosen.
     * Super Admin dan Dekan berhak (200), Wakil Dekan dan lainnya 403.
     */
    public function test_matriks_akses_kelola_jabatan_dosen(): void
    {
        $urlSuperAdmin = route('dasbor.super-admin.jabatan-dosen');
        $urlDekan = route('dasbor.dekan.jabatan-dosen');

        // Wakil Dekan tidak boleh mengelola jabatan (403)
        $this->actingAs($this->wakilDekan)->get($urlSuperAdmin)->assertStatus(403);
        $this->actingAs($this->wakilDekan)->get($urlDekan)->assertStatus(403);

        // Mahasiswa, Dosen biasa, Admin Fakultas -> 403
        $this->actingAs($this->mahasiswa)->get($urlDekan)->assertStatus(403);
        $this->actingAs($this->dosenBiasa)->get($urlDekan)->assertStatus(403);
        $this->actingAs($this->adminFakultas)->get($urlDekan)->assertStatus(403);

        // Super Admin dan Dekan boleh (200)
        $this->actingAs($this->superAdmin)->get($urlSuperAdmin)->assertStatus(200);
        $this->actingAs($this->dekan)->get($urlDekan)->assertStatus(200);
        $this->actingAs($this->superAdmin)->get($urlDekan)->assertStatus(200);
    }

    /**
     * 4. Data-driven Matriks Hak Akses: Lihat Jabatan Dosen.
     * Super Admin, Dekan, Wakil Dekan, dan Admin Fakultas berhak (200).
     * Mahasiswa dan Dosen biasa 403.
     */
    public function test_matriks_akses_lihat_jabatan_dosen(): void
    {
        $url = route('dasbor.wakil-dekan.jabatan-dosen');

        $this->get($url)->assertStatus(302)->assertRedirect(route('login'));
        $this->actingAs($this->mahasiswa)->get($url)->assertStatus(403);
        $this->actingAs($this->dosenBiasa)->get($url)->assertStatus(403);

        $this->actingAs($this->adminFakultas)->get($url)->assertStatus(200);
        $this->actingAs($this->wakilDekan)->get($url)->assertStatus(200);
        $this->actingAs($this->dekan)->get($url)->assertStatus(200);
        $this->actingAs($this->superAdmin)->get($url)->assertStatus(200);
    }

    /**
     * 5. Data-driven Matriks Hak Akses: Lihat Master Data.
     * Super Admin, Admin Fakultas, Dekan, Wakil Dekan berhak (200).
     * Mahasiswa dan Dosen biasa 403.
     */
    public function test_matriks_akses_lihat_master_data(): void
    {
        $url = route('dasbor.super-admin.master-data');

        $this->actingAs($this->mahasiswa)->get($url)->assertStatus(403);
        $this->actingAs($this->dosenBiasa)->get($url)->assertStatus(403);

        $this->actingAs($this->adminFakultas)->get($url)->assertStatus(200);
        $this->actingAs($this->wakilDekan)->get($url)->assertStatus(200);
        $this->actingAs($this->dekan)->get($url)->assertStatus(200);
        $this->actingAs($this->superAdmin)->get($url)->assertStatus(200);
    }

    /**
     * 6. Data-driven Matriks Hak Akses: Audit Log.
     * Super Admin (lihat semua: 200) dan Dekan (lihat saja: 200).
     * Wakil Dekan, Admin Fakultas, Dosen, Mahasiswa 403.
     */
    public function test_matriks_akses_audit_log(): void
    {
        $urlSa = route('dasbor.super-admin.audit-log');
        $urlDekan = route('dasbor.dekan.audit-log');

        $this->actingAs($this->mahasiswa)->get($urlSa)->assertStatus(403);
        $this->actingAs($this->dosenBiasa)->get($urlSa)->assertStatus(403);
        $this->actingAs($this->adminFakultas)->get($urlSa)->assertStatus(403);
        $this->actingAs($this->wakilDekan)->get($urlSa)->assertStatus(403);

        $this->actingAs($this->dekan)->get($urlDekan)->assertStatus(200);
        $this->actingAs($this->superAdmin)->get($urlSa)->assertStatus(200);
    }

    /**
     * 7. Data-driven Matriks Hak Akses: Konfirmasi Relasi.
     * Halaman antrean dosen berhak dibuka oleh Dosen (200).
     * Super Admin, Mahasiswa, Admin Fak, Dekan, Wadek 403.
     */
    public function test_matriks_akses_halaman_konfirmasi_relasi(): void
    {
        $url = route('dasbor.dosen.konfirmasi-relasi');

        $this->actingAs($this->mahasiswa)->get($url)->assertStatus(403);
        $this->actingAs($this->adminFakultas)->get($url)->assertStatus(403);
        $this->actingAs($this->dekan)->get($url)->assertStatus(403);
        $this->actingAs($this->wakilDekan)->get($url)->assertStatus(403);
        $this->actingAs($this->superAdmin)->get($url)->assertStatus(403);

        $this->actingAs($this->dosenBiasa)->get($url)->assertStatus(200);
    }

    /**
     * 8. Uji Khusus: Dosen Non-Target TIDAK BISA Konfirmasi Relasi Orang Lain (403).
     * Super Admin juga TIDAK BISA konfirmasi relasi dosen (403).
     * HANYA Dosen yang dituju yang berhasil (302).
     */
    public function test_dosen_non_target_dan_super_admin_tidak_bisa_konfirmasi_relasi_orang_lain(): void
    {
        $relasi = RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosenBiasa->id, // Dosen target adalah Rodianto
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::MenungguKonfirmasi,
            'diajukan_oleh' => $this->mahasiswa->id,
        ]);

        $url = route('relasi.konfirmasi', $relasi);

        // 1. Dosen lain (Kaprodi Nora) mencoba konfirmasi -> 403
        $respDosenLain = $this->actingAs($this->dosenKaprodi)->post($url);
        $respDosenLain->assertStatus(403);

        // 2. Super Admin mencoba konfirmasi relasi dosen -> 403
        $respSuperAdmin = $this->actingAs($this->superAdmin)->post($url);
        $respSuperAdmin->assertStatus(403);

        // 3. Mahasiswa mencoba konfirmasi -> 403
        $respMahasiswa = $this->actingAs($this->mahasiswa)->post($url);
        $respMahasiswa->assertStatus(403);

        // 4. Dosen target (Rodianto) konfirmasi -> Berhasil 302
        $respDosenTarget = $this->actingAs($this->dosenBiasa)->post($url);
        $respDosenTarget->assertStatus(302);

        $this->assertDatabaseHas('relasi_akademik', [
            'id' => $relasi->id,
            'status' => StatusRelasi::Dikonfirmasi->value,
        ]);
    }

    /**
     * 9. Uji Khusus: Mahasiswa & Admin Fakultas TIDAK BISA Unduh Berkas Identitas Orang Lain (403).
     * Pemilik berkas dan Super Admin Boleh (200).
     */
    public function test_akses_berkas_identitas_dilindungi_ketat(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('ktm_ahmad.pdf', 500, 'application/pdf');
        $path = $file->store('berkas/identitas', 'local');

        $berkas = Berkas::create([
            'jenis' => JenisBerkas::Ktm,
            'versi' => 1,
            'aktif' => true,
            'path_privat' => $path,
            'nama_asli' => 'ktm_ahmad.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 500000,
            'hash_sha256' => hash('sha256', 'dummy'),
            'sensitif' => true,
            'diunggah_oleh' => $this->mahasiswa->id,
        ]);

        $url = route('berkas.lihat', $berkas);

        // Mahasiswa lain -> 403
        $this->actingAs($this->mahasiswaLain)->get($url)->assertStatus(403);

        // Admin Fakultas -> 403 (Sesuai matriks M2-3, Admin Fak TIDAK boleh unduh KTM/SK orang lain)
        $this->actingAs($this->adminFakultas)->get($url)->assertStatus(403);

        // Dosen biasa -> 403
        $this->actingAs($this->dosenBiasa)->get($url)->assertStatus(403);

        // Pemilik -> 200
        $this->actingAs($this->mahasiswa)->get($url)->assertStatus(200);

        // Super Admin -> 200
        $this->actingAs($this->superAdmin)->get($url)->assertStatus(200);
    }

    /**
     * 10. Uji Khusus: Wakil Dekan TIDAK BISA Kelola Jabatan Dosen atau Nonaktifkan Akun (403).
     */
    public function test_wakil_dekan_tidak_bisa_kelola_jabatan_atau_nonaktifkan_akun(): void
    {
        // 1. Coba tetapkan jabatan dosen -> 403
        $respJabatan = $this->actingAs($this->wakilDekan)->post(route('jabatan-dosen.simpan'), [
            'dosen_id' => $this->dosenBiasa->id,
            'jenis' => 'kaprodi',
            'prodi_id' => $this->prodiIf->id,
        ]);
        $respJabatan->assertStatus(403);

        // 2. Coba nonaktifkan akun pengguna -> 403
        $respNonaktif = $this->actingAs($this->wakilDekan)->post(
            route('dasbor.super-admin.kelola-akun.nonaktifkan', $this->mahasiswa)
        );
        $respNonaktif->assertStatus(403);
    }

    /**
     * 11. Uji Khusus: Dekan BISA Menetapkan Jabatan Dosen.
     */
    public function test_dekan_bisa_tetapkan_jabatan_dosen(): void
    {
        $response = $this->actingAs($this->dekan)->post(route('jabatan-dosen.simpan'), [
            'dosen_id' => $this->dosenBiasa->id,
            'jenis' => 'sekprodi',
            'prodi_id' => $this->prodiIf->id,
        ]);

        $response->assertStatus(302);
        $this->assertDatabaseHas('jabatan_dosen', [
            'dosen_id' => $this->dosenBiasa->id,
            'jenis' => JenisJabatan::Sekprodi->value,
            'prodi_id' => $this->prodiIf->id,
            'ditetapkan_oleh' => $this->dekan->id,
        ]);
    }

    /**
     * 12. Uji Khusus: Pengalih Peran Menolak Entri Ilegal (403).
     */
    public function test_pengalih_peran_menolak_entri_ilegal(): void
    {
        // Mahasiswa mencoba beralih ke "Dekan" -> 403
        $respMhs = $this->actingAs($this->mahasiswa)->post(route('pengalih-peran'), [
            'tampilan' => 'Dekan',
            'peran' => 'dekan',
        ]);
        $respMhs->assertStatus(403);

        // Dosen biasa mencoba beralih ke "Super Admin" -> 403
        $respDosen = $this->actingAs($this->dosenBiasa)->post(route('pengalih-peran'), [
            'tampilan' => 'Super Admin',
            'peran' => 'super_admin',
        ]);
        $respDosen->assertStatus(403);

        // Dosen biasa mencoba beralih ke "Kaprodi Informatika" (padahal bukan kaprodi) -> 403
        $respDosenIlegal = $this->actingAs($this->dosenBiasa)->post(route('pengalih-peran'), [
            'tampilan' => 'Kaprodi Informatika',
            'peran' => 'dosen',
        ]);
        $respDosenIlegal->assertStatus(403);

        // Kaprodi Nora (yang sah menjabat) beralih ke "Kaprodi Informatika" -> 302 Sukses
        $respKaprodiSah = $this->actingAs($this->dosenKaprodi)->post(route('pengalih-peran'), [
            'tampilan' => 'Kaprodi Informatika',
            'peran' => 'dosen',
        ]);
        $respKaprodiSah->assertStatus(302);
        $respKaprodiSah->assertSessionHas('tampilan_peran', 'Kaprodi Informatika');
    }

    /**
     * 13. Uji Khusus: Mengubah Peran di Pengalih Peran Secara Riil Mengubah Hak Akses Gate & Route.
     */
    public function test_mengubah_peran_pengalih_secara_riil_mengubah_hak_akses_gate(): void
    {
        // Berikan peran ganda: Wakil Dekan sekaligus Dosen
        $peranDosen = Peran::where('kode', 'dosen')->first();
        $this->wakilDekan->perans()->attach($peranDosen);

        // Awal sebagai Wakil Dekan -> dapat mengakses rute Wakil Dekan, ditolak di rute tugas Dosen
        $this->actingAs($this->wakilDekan)->get(route('dasbor.wakil-dekan.jabatan-dosen'))->assertStatus(200);
        $this->actingAs($this->wakilDekan)->get(route('dasbor.dosen.tugas-jabatan'))->assertStatus(403);

        // Alihkan peran aktif ke "Dosen" (2 peran => muncul tombol Ganti Akun di UI)
        $respGanti = $this->actingAs($this->wakilDekan)->post(route('pengalih-peran'), [
            'tampilan' => 'Dosen',
            'peran' => 'dosen',
        ]);
        $respGanti->assertRedirect(route('dasbor'));
        $respGanti->assertSessionHas('peran_aktif', 'dosen');

        // Saat berperan aktif sebagai Dosen: rute Wakil Dekan ditolak (403) dan rute Dosen diizinkan (200)
        $this->actingAs($this->wakilDekan)->get(route('dasbor.wakil-dekan.jabatan-dosen'))->assertStatus(403);
        $this->actingAs($this->wakilDekan)->get(route('dasbor.dosen.tugas-jabatan'))->assertStatus(200);

        // Tetap DITOLAK membuka verifikasi akun Super Admin (karena tidak memiliki peran Super Admin)
        $this->actingAs($this->wakilDekan)->get(route('dasbor.super-admin.verifikasi-akun'))->assertStatus(403);
    }

    /**
     * 14. Uji Halaman 403: Merender Pesan Indonesia, Tombol Kembali, dan Throttling Audit Log.
     */
    public function test_halaman_403_mencatat_audit_log_dengan_throttling(): void
    {
        AuditLog::query()->delete();
        Cache::flush();

        // 1. Akses terlarang pertama
        $resp = $this->actingAs($this->mahasiswa)->get(route('dasbor.super-admin.kelola-akun'));
        $resp->assertStatus(403);
        $resp->assertSee('Akses Tidak Diizinkan');
        $resp->assertSee('Kembali ke Dasbor');

        // Audit log harus mencatat aksi akses_ditolak
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'akses_ditolak',
            'user_id' => $this->mahasiswa->id,
            'objek_id' => 'dasbor/super-admin/kelola-akun',
        ]);
        $this->assertSame(1, AuditLog::where('aksi', 'akses_ditolak')->count());

        // 2. Akses terlarang berulang dalam waktu singkat (Throttled)
        $resp2 = $this->actingAs($this->mahasiswa)->get(route('dasbor.super-admin.kelola-akun'));
        $resp2->assertStatus(403);

        // Jumlah log tetap 1 karena ter-throttle
        $this->assertSame(1, AuditLog::where('aksi', 'akses_ditolak')->count());
    }

    /**
     * 15. Rute yang Tidak Ada Tetap Menghasilkan 404 (Bukan 403).
     */
    public function test_rute_tidak_ada_tetap_404(): void
    {
        $response = $this->actingAs($this->mahasiswa)->get('/dasbor/halaman-yang-pasti-tidak-ada-12345');
        $response->assertStatus(404);
    }
}
