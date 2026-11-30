<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusRelasi;
use App\Models\JabatanDosen;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Notifications\JabatanDiakhiri;
use App\Notifications\JabatanDitetapkan;
use App\Notifications\RelasiDiakhiri;
use App\Notifications\RelasiDikonfirmasi;
use App\Notifications\RelasiDiminta;
use App\Notifications\RelasiDitolak;
use App\Services\RelasiAkademikService;
use App\Support\MenuHelper;
use Database\Seeders\PeranSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TahapM24JabatanDanRelasiTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $dekan;

    protected User $wakilDekan;

    protected User $adminFakultas;

    protected User $dosen1;

    protected User $dosen2;

    protected User $dosen3;

    protected User $mahasiswa1;

    protected User $mahasiswa2;

    protected Prodi $prodiIf;

    protected Prodi $prodiTe;

    protected RelasiAkademikService $relasiService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        Cache::flush();

        $this->relasiService = app(RelasiAkademikService::class);

        $this->prodiIf = Prodi::create(['kode' => 'IF', 'nama' => 'Informatika']);
        $this->prodiTe = Prodi::create(['kode' => 'TE', 'nama' => 'Teknik Elektro']);

        $this->superAdmin = $this->buatPenggunaDenganPeran('Super Admin', 'superadmin@frs.test', PeranKode::SuperAdmin);
        $this->dekan = $this->buatPenggunaDenganPeran('Dekan FRS', 'dekan@frs.test', PeranKode::Dekan);
        $this->wakilDekan = $this->buatPenggunaDenganPeran('Wadek FRS', 'wadek@frs.test', PeranKode::WakilDekan);
        $this->adminFakultas = $this->buatPenggunaDenganPeran('Admin TU', 'admintu@frs.test', PeranKode::AdminFakultas);

        $this->dosen1 = $this->buatPenggunaDenganPeran('Dosen Rodianto', 'rodianto@uts.ac.id', PeranKode::Dosen);
        $this->dosen2 = $this->buatPenggunaDenganPeran('Dosen Nora', 'nora@uts.ac.id', PeranKode::Dosen);
        $this->dosen3 = $this->buatPenggunaDenganPeran('Dosen Yuliadi', 'yuliadi@uts.ac.id', PeranKode::Dosen);

        $this->mahasiswa1 = $this->buatPenggunaDenganPeran('Mahasiswa Ahmad', 'ahmad@uts.ac.id', PeranKode::Mahasiswa);
        ProfilMahasiswa::create([
            'user_id' => $this->mahasiswa1->id,
            'nim' => '2410550001',
            'prodi_id' => $this->prodiIf->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-01-15',
            'alamat' => 'Jalan Samota No. 12',
            'no_wa' => '081234567891',
        ]);

        $this->mahasiswa2 = $this->buatPenggunaDenganPeran('Mahasiswa Budi', 'budi@uts.ac.id', PeranKode::Mahasiswa);
        ProfilMahasiswa::create([
            'user_id' => $this->mahasiswa2->id,
            'nim' => '2410550002',
            'prodi_id' => $this->prodiTe->id,
            'angkatan' => '2024',
            'tempat_lahir' => 'Mataram',
            'tanggal_lahir' => '2005-03-20',
            'alamat' => 'Jalan Garuda No. 5',
            'no_wa' => '081234567892',
        ]);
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
     * 1. Uji aturan bisnis: Hanya satu pemegang aktif per jenis per program studi.
     */
    public function test_hanya_satu_pemegang_aktif_per_jenis_per_prodi(): void
    {
        // Tetapkan dosen1 sebagai Kaprodi IF
        JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->toDateString(),
            'berakhir' => null,
            'ditetapkan_oleh' => $this->dekan->id,
        ]);

        // Percobaan menetapkan dosen2 sebagai Kaprodi IF aktif kedua harus gagal
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('hanya boleh ada satu jabatan kaprodi');

        JabatanDosen::create([
            'dosen_id' => $this->dosen2->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->toDateString(),
            'berakhir' => null,
        ]);
    }

    /**
     * 2. Uji ganti pejabat struktural bersifat atomik dalam satu transaksi.
     */
    public function test_ganti_pejabat_bersifat_atomik(): void
    {
        Notification::fake();

        // 1. Dosen1 adalah Kaprodi IF aktif
        $jabatanLama = JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->subMonths(6)->toDateString(),
            'berakhir' => null,
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        // 2. Dekan mengganti Kaprodi IF menjadi Dosen2 dengan alasan wajib
        $response = $this->actingAs($this->dekan)->post(route('jabatan-dosen.ganti'), [
            'jabatan_lama_id' => $jabatanLama->id,
            'dosen_baru_id' => $this->dosen2->id,
            'alasan' => 'Penyegaran struktur organisasi prodi',
            'mulai' => now()->format('d/m/Y'),
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('status');

        // Jabatan lama harus diakhiri
        $jabatanLamaFresh = $jabatanLama->fresh();
        $this->assertNotNull($jabatanLamaFresh->berakhir);
        $this->assertFalse($jabatanLamaFresh->apakahAktif());

        // Jabatan baru harus dibuat dan aktif
        $jabatanBaru = JabatanDosen::where('dosen_id', $this->dosen2->id)
            ->where('prodi_id', $this->prodiIf->id)
            ->where('jenis', JenisJabatan::Kaprodi->value)
            ->first();

        $this->assertNotNull($jabatanBaru);
        $this->assertTrue($jabatanBaru->apakahAktif());
        $this->assertSame($this->dekan->id, $jabatanBaru->ditetapkan_oleh);

        // Hanya boleh ada 1 jabatan Kaprodi IF aktif
        $this->assertSame(1, JabatanDosen::where('prodi_id', $this->prodiIf->id)->where('jenis', 'kaprodi')->aktif()->count());

        // Notifikasi harus terkirim ke kedua dosen
        Notification::assertSentTo($this->dosen1, JabatanDiakhiri::class);
        Notification::assertSentTo($this->dosen2, JabatanDitetapkan::class);

        // Audit log harus mencatat pengakhiran dan pergantian
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'akhiri_jabatan_dosen',
            'objek_id' => (string) $jabatanLama->id,
        ]);
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'ganti_jabatan_dosen',
            'objek_id' => (string) $jabatanBaru->id,
        ]);
    }

    /**
     * 3. Uji akhiri jabatan wajib mengisi alasan dan mengirim notifikasi.
     */
    public function test_akhiri_jabatan_wajib_alasan_dan_kirim_notifikasi(): void
    {
        Notification::fake();

        $jabatan = JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Sekprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        // Coba akhiri tanpa alasan -> Gagal validasi 302 dengan error
        $responseGagal = $this->actingAs($this->superAdmin)->post(route('jabatan-dosen.akhiri', $jabatan), [
            'alasan' => '',
        ]);
        $responseGagal->assertSessionHasErrors('alasan');
        $this->assertTrue($jabatan->fresh()->apakahAktif());

        // Akhiri dengan alasan yang valid
        $responseSukses = $this->actingAs($this->superAdmin)->post(route('jabatan-dosen.akhiri', $jabatan), [
            'alasan' => 'Masa penugasan telah selesai sesuai SK Dekan.',
        ]);
        $responseSukses->assertStatus(302);

        $this->assertFalse($jabatan->fresh()->apakahAktif());
        Notification::assertSentTo($this->dosen1, JabatanDiakhiri::class);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'akhiri_jabatan_dosen',
            'objek_id' => (string) $jabatan->id,
        ]);
    }

    /**
     * 4. Uji Dekan & Super Admin dapat menetapkan jabatan, Wakil Dekan hanya melihat.
     */
    public function test_hak_akses_kelola_dan_lihat_jabatan_dosen(): void
    {
        // 1. Wakil Dekan & Admin Fakultas mencoba menetapkan -> 403
        $this->actingAs($this->wakilDekan)->post(route('jabatan-dosen.simpan'), [
            'dosen_id' => $this->dosen1->id,
            'jenis' => 'kaprodi',
            'prodi_id' => $this->prodiIf->id,
        ])->assertStatus(403);

        $this->actingAs($this->adminFakultas)->post(route('jabatan-dosen.simpan'), [
            'dosen_id' => $this->dosen1->id,
            'jenis' => 'kaprodi',
            'prodi_id' => $this->prodiIf->id,
        ])->assertStatus(403);

        // 2. Dekan dan Super Admin menetapkan -> Berhasil (302)
        $this->actingAs($this->dekan)->post(route('jabatan-dosen.simpan'), [
            'dosen_id' => $this->dosen1->id,
            'jenis' => 'kaprodi',
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->format('d/m/Y'),
        ])->assertStatus(302);

        $this->assertDatabaseHas('jabatan_dosen', [
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'ditetapkan_oleh' => $this->dekan->id,
        ]);

        // 3. Wakil Dekan & Admin Fakultas dapat melihat halaman jabatan (200)
        $this->actingAs($this->wakilDekan)->get(route('dasbor.wakil-dekan.jabatan-dosen'))->assertStatus(200);
        $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.jabatan-dosen'))->assertStatus(200);
    }

    /**
     * 5. Uji dosen yang bukan penerima gagal mengonfirmasi relasi (403).
     */
    public function test_dosen_bukan_penerima_gagal_mengonfirmasi(): void
    {
        $relasi = RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa1->id,
            'dosen_id' => $this->dosen1->id, // Penerima adalah dosen1
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::MenungguKonfirmasi,
            'diajukan_oleh' => $this->mahasiswa1->id,
        ]);

        // Dosen2 mencoba mengonfirmasi -> 403
        $response = $this->actingAs($this->dosen2)->post(route('relasi.konfirmasi', $relasi));
        $response->assertStatus(403);

        $this->assertSame(StatusRelasi::MenungguKonfirmasi, $relasi->fresh()->status);
    }

    /**
     * 6. Uji relasi belum berlaku sebelum dikonfirmasi (apakahDosenPaDari bernilai false).
     */
    public function test_relasi_belum_berlaku_sebelum_dikonfirmasi(): void
    {
        $relasi = RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa1->id,
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::MenungguKonfirmasi,
            'diajukan_oleh' => $this->mahasiswa1->id,
        ]);

        // Status masih menunggu_konfirmasi -> belum berlaku
        $this->assertFalse($this->relasiService->apakahDosenPaDari($this->dosen1, $this->mahasiswa1));
        $this->assertFalse($this->dosen1->apakahDosenPaDari($this->mahasiswa1));
    }

    /**
     * 7. Uji konfirmasi relasi baru mengakhiri relasi lama otomatis dalam satu transaksi.
     */
    public function test_konfirmasi_relasi_baru_mengakhiri_relasi_lama(): void
    {
        Notification::fake();

        // 1. Relasi lama dengan Dosen 1 sudah dikonfirmasi dan aktif
        $relasiLama = RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa1->id,
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::Dikonfirmasi,
            'dikonfirmasi_pada' => now()->subMonths(6),
            'mulai' => now()->subMonths(6)->toDateString(),
            'berakhir' => null,
            'diajukan_oleh' => $this->mahasiswa1->id,
        ]);

        $this->assertTrue($this->relasiService->apakahDosenPaDari($this->dosen1, $this->mahasiswa1));

        // 2. Mahasiswa mengajukan relasi baru ke Dosen 2
        $relasiBaru = $this->relasiService->ajukan($this->mahasiswa1, $this->dosen2, JenisRelasi::Pa);

        // Relasi lama masih tetap berlaku selama yang baru menunggu konfirmasi
        $this->assertTrue($this->relasiService->apakahDosenPaDari($this->dosen1, $this->mahasiswa1));
        $this->assertFalse($this->relasiService->apakahDosenPaDari($this->dosen2, $this->mahasiswa1));

        // 3. Dosen 2 mengonfirmasi relasi baru
        $this->actingAs($this->dosen2)->post(route('relasi.konfirmasi', $relasiBaru))->assertStatus(302);

        // Relasi lama otomatis berstatus berakhir
        $relasiLamaFresh = $relasiLama->fresh();
        $this->assertSame(StatusRelasi::Berakhir, $relasiLamaFresh->status);
        $this->assertNotNull($relasiLamaFresh->berakhir);

        // Relasi baru sekarang aktif
        $relasiBaruFresh = $relasiBaru->fresh();
        $this->assertSame(StatusRelasi::Dikonfirmasi, $relasiBaruFresh->status);
        $this->assertNotNull($relasiBaruFresh->mulai);

        // Verifikasi method pembaca
        $this->assertFalse($this->relasiService->apakahDosenPaDari($this->dosen1, $this->mahasiswa1));
        $this->assertTrue($this->relasiService->apakahDosenPaDari($this->dosen2, $this->mahasiswa1));

        // Notifikasi RelasiDikonfirmasi dikirimkan ke mahasiswa
        Notification::assertSentTo($this->mahasiswa1, RelasiDikonfirmasi::class);
    }

    /**
     * 8. Uji apakahDosenPaDari bernilai benar hanya untuk relasi terkonfirmasi.
     */
    public function test_apakah_dosen_pa_dari_bernilai_benar_hanya_untuk_relasi_terkonfirmasi(): void
    {
        // 1. Belum ada relasi -> False
        $this->assertFalse($this->relasiService->apakahDosenPaDari($this->dosen1, $this->mahasiswa1));

        // 2. Relasi dibuat tapi menunggu konfirmasi -> False
        $relasi = RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa1->id,
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::MenungguKonfirmasi,
        ]);
        $this->assertFalse($this->relasiService->apakahDosenPaDari($this->dosen1, $this->mahasiswa1));

        // 3. Relasi ditolak -> False
        $relasi->update(['status' => StatusRelasi::Ditolak, 'alasan_penolakan' => 'Kuota penuh']);
        $this->assertFalse($this->relasiService->apakahDosenPaDari($this->dosen1, $this->mahasiswa1));

        // 4. Relasi dikonfirmasi -> True
        $relasi->update([
            'status' => StatusRelasi::Dikonfirmasi,
            'dikonfirmasi_pada' => now(),
            'mulai' => now()->toDateString(),
            'berakhir' => null,
        ]);
        $this->assertTrue($this->relasiService->apakahDosenPaDari($this->dosen1, $this->mahasiswa1));
        $this->assertTrue($this->dosen1->apakahDosenPaDari($this->mahasiswa1));

        // 5. Relasi diakhiri (berakhir) -> False
        $relasi->update([
            'status' => StatusRelasi::Berakhir,
            'berakhir' => now()->toDateString(),
        ]);
        $this->assertFalse($this->relasiService->apakahDosenPaDari($this->dosen1, $this->mahasiswa1));
    }

    /**
     * 9. Uji dosen dengan beberapa jabatan melihat semua entri di Pengalih Peran.
     */
    public function test_dosen_dengan_beberapa_jabatan_melihat_semua_entri_di_pengalih_peran(): void
    {
        // Dosen 1 memegang dua jabatan aktif sekaligus: Sekprodi Informatika dan Kepala Lab
        JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Sekprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->dekan->id,
        ]);

        JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::KepalaLab,
            'prodi_id' => $this->prodiIf->id,
            'nama_lab' => 'Lab Informatika Terpadu',
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->dekan->id,
        ]);

        $entri = MenuHelper::daftarEntriPengalih($this->dosen1);
        $tampilanList = collect($entri)->pluck('tampilan')->all();

        // Harus berisi "Semua Jabatan", peran dasar "Dosen", "Sekprodi Informatika", dan "Kepala Lab Lab Informatika Terpadu"
        $this->assertContains('Semua Jabatan', $tampilanList);
        $this->assertContains('Dosen', $tampilanList);
        $this->assertContains('Sekprodi Informatika', $tampilanList);
        $this->assertContains('Kepala Lab Lab Informatika Terpadu', $tampilanList);

        // Dosen 1 sah beralih ke masing-masing tampilan
        $this->assertTrue(MenuHelper::validasiTampilan($this->dosen1, 'Sekprodi Informatika'));
        $this->assertTrue(MenuHelper::validasiTampilan($this->dosen1, 'Kepala Lab Lab Informatika Terpadu'));
    }

    /**
     * 10. Uji mahasiswa dapat mengajukan Dosen PA mandiri dan dosen menerima notifikasi.
     */
    public function test_mahasiswa_mengajukan_dosen_pa(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->mahasiswa1)->post(route('profil.dosen-pa.ajukan'), [
            'dosen_id' => $this->dosen1->id,
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('relasi_akademik', [
            'mahasiswa_id' => $this->mahasiswa1->id,
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisRelasi::Pa->value,
            'status' => StatusRelasi::MenungguKonfirmasi->value,
        ]);

        Notification::assertSentTo($this->dosen1, RelasiDiminta::class);
    }

    /**
     * 11. Uji larangan: dosen tidak boleh menjadi relasi untuk dirinya sendiri.
     */
    public function test_dosen_tidak_bisa_menjadi_relasi_untuk_dirinya_sendiri(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('tidak boleh menjadi relasi');

        $this->relasiService->ajukan($this->dosen1, $this->dosen1, JenisRelasi::Pa);
    }

    /**
     * 12. Uji dosen dapat menolak pengajuan relasi dengan alasan wajib.
     */
    public function test_dosen_dapat_menolak_relasi_dengan_alasan_wajib(): void
    {
        Notification::fake();

        $relasi = RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa1->id,
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::MenungguKonfirmasi,
            'diajukan_oleh' => $this->mahasiswa1->id,
        ]);

        // Penolakan tanpa alasan -> Gagal
        $this->actingAs($this->dosen1)->post(route('relasi.tolak', $relasi), [
            'alasan_penolakan' => '',
        ])->assertSessionHasErrors('alasan_penolakan');

        // Penolakan dengan alasan -> Berhasil
        $response = $this->actingAs($this->dosen1)->post(route('relasi.tolak', $relasi), [
            'alasan_penolakan' => 'Kuota bimbingan PA semester genap sudah mencapai batas maksimal.',
        ]);

        $response->assertStatus(302);
        $relasiFresh = $relasi->fresh();
        $this->assertSame(StatusRelasi::Ditolak, $relasiFresh->status);
        $this->assertSame('Kuota bimbingan PA semester genap sudah mencapai batas maksimal.', $relasiFresh->alasan_penolakan);

        Notification::assertSentTo($this->mahasiswa1, RelasiDitolak::class);
    }

    /**
     * 13. Uji dosen dapat mengakhiri bimbingan dengan alasan wajib.
     */
    public function test_dosen_dapat_mengakhiri_bimbingan_dengan_alasan(): void
    {
        Notification::fake();

        $relasi = RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa1->id,
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::Dikonfirmasi,
            'dikonfirmasi_pada' => now()->subMonths(12),
            'mulai' => now()->subMonths(12)->toDateString(),
            'berakhir' => null,
            'diajukan_oleh' => $this->mahasiswa1->id,
        ]);

        $response = $this->actingAs($this->dosen1)->post(route('relasi.akhiri', $relasi), [
            'alasan' => 'Mahasiswa telah menyelesaikan studi dan yudisium.',
        ]);

        $response->assertStatus(302);
        $relasiFresh = $relasi->fresh();
        $this->assertSame(StatusRelasi::Berakhir, $relasiFresh->status);
        $this->assertNotNull($relasiFresh->berakhir);

        Notification::assertSentTo($this->mahasiswa1, RelasiDiakhiri::class);
    }

    /**
     * 14. Uji Super Admin dapat override relasi langsung dengan alasan tercatat di audit log.
     */
    public function test_super_admin_override_relasi_langsung_dengan_alasan(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->superAdmin)->post(route('relasi.override'), [
            'mahasiswa_id' => $this->mahasiswa1->id,
            'dosen_id' => $this->dosen2->id,
            'jenis' => 'pa',
            'alasan' => 'Penyesuaian distribusi dosen PA dari Dekanat FRS UTS.',
        ]);

        $response->assertStatus(302);

        $this->assertDatabaseHas('relasi_akademik', [
            'mahasiswa_id' => $this->mahasiswa1->id,
            'dosen_id' => $this->dosen2->id,
            'jenis' => JenisRelasi::Pa->value,
            'status' => StatusRelasi::Dikonfirmasi->value,
            'diajukan_oleh' => $this->superAdmin->id,
        ]);

        $this->assertTrue($this->relasiService->apakahDosenPaDari($this->dosen2, $this->mahasiswa1));

        // Audit log tercatat
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'override_relasi',
            'user_id' => $this->superAdmin->id,
        ]);
    }

    /**
     * 15. Uji method pembaca apakahPembimbingDari dan apakahKaprodiDari.
     */
    public function test_service_apakah_pembimbing_dan_apakah_kaprodi(): void
    {
        // 1. Kaprodi: dosen 1 dijadikan Kaprodi IF
        JabatanDosen::create([
            'dosen_id' => $this->dosen1->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->toDateString(),
            'ditetapkan_oleh' => $this->dekan->id,
        ]);

        // Mahasiswa 1 adalah prodi IF -> Dosen 1 adalah Kaprodinya
        $this->assertTrue($this->relasiService->apakahKaprodiDari($this->dosen1, $this->mahasiswa1));
        $this->assertTrue($this->dosen1->apakahKaprodiDari($this->mahasiswa1));

        // Mahasiswa 2 adalah prodi TE -> Dosen 1 BUKAN Kaprodinya
        $this->assertFalse($this->relasiService->apakahKaprodiDari($this->dosen1, $this->mahasiswa2));
        $this->assertFalse($this->dosen1->apakahKaprodiDari($this->mahasiswa2));

        // 2. Pembimbing 1 & Pembimbing 2
        RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa1->id,
            'dosen_id' => $this->dosen2->id,
            'jenis' => JenisRelasi::Pembimbing1,
            'status' => StatusRelasi::Dikonfirmasi,
            'dikonfirmasi_pada' => now(),
            'mulai' => now()->toDateString(),
        ]);

        $this->assertTrue($this->relasiService->apakahPembimbingDari($this->dosen2, $this->mahasiswa1));
        $this->assertTrue($this->relasiService->apakahPembimbingDari($this->dosen2, $this->mahasiswa1, 'pembimbing_1'));
        $this->assertFalse($this->relasiService->apakahPembimbingDari($this->dosen2, $this->mahasiswa1, 'pembimbing_2'));
        $this->assertTrue($this->dosen2->apakahPembimbingDari($this->mahasiswa1, JenisRelasi::Pembimbing1));
    }
}
