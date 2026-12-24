<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\JenisRuangan;
use App\Enums\KategoriTagihan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRelasi;
use App\Models\FiturProdi;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\PushSubscription;
use App\Models\RekeningTagihanProdi;
use App\Models\RelasiAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\RelasiDiminta;
use App\Services\PengajuanService;
use App\Services\PerubahanDataService;
use App\Services\RelasiAkademikService;
use App\Services\TagihanService;
use App\Services\WebPushService;
use App\Services\YudisiumService;
use App\Support\DaftarDosenPilihan;
use App\Support\DataDasborNyata;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Minishlink\WebPush\MessageSentReport;
use Minishlink\WebPush\WebPush;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UriInterface;
use Tests\TestCase;

class RevisiKelompokBAkunDosenProdiPushTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodiIf;

    protected Prodi $prodiTm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->prodiIf = Prodi::query()->where('kode', 'IF')->firstOrFail();
        $this->prodiTm = Prodi::query()->where('kode', 'TM')->firstOrFail();
    }

    public function test_b1_registrasi_dan_ubah_email_dosen_wajib_domain_kampus_tanpa_memblokir_akun_lama(): void
    {
        Notification::fake();

        // Pendaftaran dosen baru dengan email non-kampus ditolak
        $respTolak = $this->post('/register', [
            'peran' => 'dosen',
            'nama' => 'Dosen Uji Gmail',
            'email' => 'dosen.uji@gmail.com',
            'password' => 'PasswordKuat123',
            'password_confirmation' => 'PasswordKuat123',
            'prodi_id' => $this->prodiIf->id,
            'no_wa' => '081234567890',
        ]);
        $respTolak->assertSessionHasErrors('email');

        // Pendaftaran dosen baru dengan email kampus (@uts.ac.id) diterima
        $respLolos = $this->post('/register', [
            'peran' => 'dosen',
            'nama' => 'Dosen Uji Kampus',
            'email' => 'dosen.kampus@uts.ac.id',
            'password' => 'PasswordKuat123',
            'password_confirmation' => 'PasswordKuat123',
            'prodi_id' => $this->prodiIf->id,
            'no_wa' => '081234567891',
        ]);
        $respLolos->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'dosen.kampus@uts.ac.id']);

        // Akun dosen lama yang sudah aktif dengan email lama tetap aktif & tidak diblokir
        $dosenLama = $this->buatDosenAktif('dosen.lama@gmail.com', '081122334455', '0801010101');
        $this->assertTrue($dosenLama->aksesAktif());

        // Permohonan ubah email dosen ke domain non-kampus ditolak
        $this->actingAs($dosenLama)
            ->post(route('profil.perubahan-data.store'), [
                'kolom' => ['email'],
                'perubahan' => ['email' => 'baru.pribadi@yahoo.com'],
                'alasan' => 'Ingin mengganti email pribadi',
                'password' => 'password',
            ])
            ->assertSessionHasErrors('perubahan.email');
    }

    public function test_b2_b3_sinkron_angkatan_saat_ubah_nim_dan_wa_unik_saat_perbaiki_akun_ditolak(): void
    {
        $superAdmin = $this->buatUserPeran(PeranKode::SuperAdmin);
        $mahasiswa = $this->buatMahasiswaAktif('2201010010', '2022', '081200001111');

        app(PerubahanDataService::class)->ubahLangsung(
            $mahasiswa,
            ['nim' => '2401010099'],
            'Koreksi NIM sesuai SK pindah angkatan.',
            $superAdmin,
        );

        $mahasiswa->refresh()->load('profilMahasiswa');
        $this->assertSame('2401010099', $mahasiswa->profilMahasiswa->nim);
        $this->assertSame('2024', (string) $mahasiswa->profilMahasiswa->angkatan);

        // Akun ditolak tidak boleh mengambil nomor WhatsApp milik akun lain saat perbaikan
        $pemilikWa = $this->buatDosenAktif('pemilik.wa@uts.ac.id', '081355556666', '0802020202');
        $akunDitolak = User::factory()->create([
            'status_akun' => StatusAkun::Ditolak->value,
            'alasan_penolakan' => 'Perbaiki nomor WA',
            'berlaku_hingga' => now()->addYears(4)->toDateString(),
        ]);
        $akunDitolak->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $akunDitolak->id,
            'prodi_id' => $this->prodiIf->id,
            'no_wa' => '081399990000',
        ]);

        $this->actingAs($akunDitolak)
            ->post(route('status-akun.perbaiki'), [
                'nama' => 'Mahasiswa Ditolak',
                'no_wa' => $pemilikWa->profilDosen->no_wa,
            ])
            ->assertSessionHasErrors('no_wa');
    }

    public function test_b4_nidn_opsional_saat_registrasi_dan_kelola_akun_tanpa_dummy_nidn(): void
    {
        Notification::fake();

        // Dua dosen baru mendaftar tanpa NIDN (harus sama-sama lolos, tersimpan NULL)
        foreach (['dosen.tanpa.nidn1@uts.ac.id' => '081234560001', 'dosen.tanpa.nidn2@uts.ac.id' => '081234560002'] as $email => $wa) {
            $this->post('/register', [
                'peran' => 'dosen',
                'nama' => 'Dosen Tanpa NIDN',
                'email' => $email,
                'password' => 'PasswordKuat123',
                'password_confirmation' => 'PasswordKuat123',
                'dosen_nidn' => '',
                'prodi_id' => $this->prodiIf->id,
                'no_wa' => $wa,
            ])->assertSessionHasNoErrors();

            auth()->logout();
        }

        $dosen1 = User::where('email', 'dosen.tanpa.nidn1@uts.ac.id')->with('profilDosen')->firstOrFail();
        $dosen2 = User::where('email', 'dosen.tanpa.nidn2@uts.ac.id')->with('profilDosen')->firstOrFail();
        $this->assertNull($dosen1->profilDosen->nidn);
        $this->assertNull($dosen2->profilDosen->nidn);

        // Kelola akun: menetapkan peran Dosen dengan dosen_nidn kosong TIDAK membuat dummy 'NIDN-{id}'
        $superAdmin = $this->buatUserPeran(PeranKode::SuperAdmin);
        $staf = $this->buatUserPeran(PeranKode::AdminFakultas);

        $this->actingAs($superAdmin)
            ->post(route('dasbor.super-admin.kelola-akun.peran', $staf), [
                'peran_kodes' => [PeranKode::AdminFakultas->value, PeranKode::Dosen->value],
                'dosen_prodi_id' => $this->prodiIf->id,
                'dosen_nidn' => '',
            ])
            ->assertSessionHasNoErrors();

        $staf->refresh()->load('profilDosen');
        $this->assertNotNull($staf->profilDosen);
        $this->assertNull($staf->profilDosen->nidn);
    }

    public function test_b6_dosen_nonaktif_dan_kedaluwarsa_diblokir_di_semua_jalur(): void
    {
        Notification::fake();

        $dosenAktif = $this->buatDosenAktif('aktif.b6@uts.ac.id', '081277770001', '0806000001');
        $dosenKedaluwarsa = $this->buatDosenAktif('expired.b6@uts.ac.id', '081277770002', '0806000002');
        $dosenKedaluwarsa->update(['berlaku_hingga' => now()->subDay()->toDateString()]);

        $dosenNonaktif = $this->buatDosenAktif('nonaktif.b6@uts.ac.id', '081277770003', '0806000003');
        $dosenNonaktif->update(['status_akun' => StatusAkun::Nonaktif->value]);

        // DaftarDosenPilihan hanya memuat dosen aktif & belum kedaluwarsa
        $this->assertTrue(DaftarDosenPilihan::adalahDosenAktif($dosenAktif->id));
        $this->assertFalse(DaftarDosenPilihan::adalahDosenAktif($dosenKedaluwarsa->id));
        $this->assertFalse(DaftarDosenPilihan::adalahDosenAktif($dosenNonaktif->id));

        // RelasiAkademikService menolak dosen kedaluwarsa
        $mahasiswa = $this->buatMahasiswaAktif('2301010011', '2023', '081277770099');
        try {
            app(RelasiAkademikService::class)->ajukan($mahasiswa, $dosenKedaluwarsa, JenisRelasi::Pa);
            $this->fail('Dosen kedaluwarsa seharusnya ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('kedaluwarsa', mb_strtolower($e->getMessage()));
        }

        // Penetapan jabatan dosen menolak dosen kedaluwarsa
        $superAdmin = $this->buatUserPeran(PeranKode::SuperAdmin);
        $this->actingAs($superAdmin)
            ->post(route('jabatan-dosen.simpan'), [
                'dosen_id' => $dosenKedaluwarsa->id,
                'jenis' => JenisJabatan::Kaprodi->value,
                'prodi_id' => $this->prodiIf->id,
            ])
            ->assertSessionHasErrors('dosen_id');

        // YudisiumService::cariKaprodi mengabaikan Kaprodi yang sudah kedaluwarsa
        JabatanDosen::create([
            'dosen_id' => $dosenKedaluwarsa->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodiIf->id,
            'mulai' => now()->subMonths(2)->toDateString(),
        ]);
        $layananYudisium = Layanan::where('kode', '15_16')->firstOrFail();
        $pengajuanYudisium = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layananYudisium->id,
            'status' => StatusPengajuan::Draf,
        ]);
        $this->assertNull(app(YudisiumService::class)->cariKaprodi($pengajuanYudisium));
    }

    public function test_b7_hanya_satu_pembimbing_ta_dan_tidak_ada_relasi_ganda_otomatis_dengan_pa(): void
    {
        Notification::fake();

        $mahasiswa = $this->buatMahasiswaAktif('2201010077', '2022', '081288880001');
        $dosen = $this->buatDosenAktif('pa.ta@uts.ac.id', '081288880002', '0807000001');

        // 1. Mahasiswa mengajukan Dosen PA -> hanya 1 relasi PA tercipta
        app(RelasiAkademikService::class)->ajukan($mahasiswa, $dosen, JenisRelasi::Pa);
        $this->assertSame(1, RelasiAkademik::where('mahasiswa_id', $mahasiswa->id)->count());
        $this->assertDatabaseHas('relasi_akademik', [
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'jenis' => JenisRelasi::Pa->value,
        ]);

        // 2. Dasbor dosen tidak mencampurkan permintaan relasi ke tabel Antrean Tugas Jabatan
        $dataDasbor = DataDasborNyata::dosen($dosen, 'Semua Jabatan');
        $this->assertSame([], $dataDasbor['tugas_jabatan']);
        $this->assertSame(1, $dataDasbor['ringkasan_bimbingan']['menunggu_konfirmasi']);

        // 3. Formulir Layanan 06 hanya menampilkan 1 kolom Pembimbing TA (tanpa pembimbing_2_id)
        $layanan06 = Layanan::where('kode', '06')->firstOrFail();
        $respForm = $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', ['layanan' => $layanan06->slug]));
        $respForm->assertOk();
        $respForm->assertSee('Dosen Pembimbing Tugas Akhir');
        $respForm->assertDontSee('name="pembimbing_2_id"', false);

        // 4. Mengajukan Layanan 06 dengan dosen yang sama TIDAK membuat relasi Pembimbing1 ganda
        $pengajuan = Pengajuan::create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan06->id,
            'status' => StatusPengajuan::Draf,
        ]);
        app(PengajuanService::class)->ajukan($pengajuan, [
            'judul_penelitian' => 'Rancang Bangun Sistem Informasi Fakultas Terpadu',
            'rincian_data' => 'Data administrasi layanan mahasiswa tahun 2026.',
            'pembimbing_1_id' => $dosen->id,
            'nama_instansi' => 'Dinas Pendidikan',
            'alamat_instansi' => 'Sumbawa Besar',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addWeeks(2)->toDateString(),
        ]);

        $this->assertSame(
            0,
            RelasiAkademik::where('mahasiswa_id', $mahasiswa->id)
                ->whereIn('jenis', [JenisRelasi::Pembimbing1->value, JenisRelasi::Pembimbing2->value])
                ->count()
        );
    }

    public function test_b8_validasi_prodi_fitur_prodi_dan_hak_kelola_master_data_dekan(): void
    {
        Notification::fake();

        $dekan = $this->buatUserPeran(PeranKode::Dekan);
        $wadek = $this->buatUserPeran(PeranKode::WakilDekan);

        // Dekan dapat membuka Master Data (tanpa label Hanya Lihat pada menu) dan mengatur fitur prodi
        $menuDekan = collect(config('menu.dekan'))->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'master-data');
        $this->assertSame('Master Data', $menuDekan['label']);
        $this->assertNotEmpty($menuDekan['sub_items'] ?? []);

        $this->actingAs($dekan)
            ->get(route('dasbor.super-admin.master-data'))
            ->assertOk()
            ->assertDontSee('Dasbor Super Admin');

        // Nama prodi > 100 karakter ditolak (sesuai kolom varchar(100))
        $this->actingAs($dekan)
            ->post(route('dasbor.super-admin.master-data.prodi.store'), [
                'kode' => 'P101',
                'nama' => str_repeat('A', 101),
            ])
            ->assertSessionHasErrors('nama');

        // Hapus prodi diblokir bila masih punya ruangan / rekening tagihan
        $prodiBaru = Prodi::create(['kode' => 'TR', 'nama' => 'Teknik Robotika']);
        $ruangan = Ruangan::create([
            'nama' => 'Lab Robotika',
            'jenis' => JenisRuangan::Laboratorium,
            'aktif' => true,
        ]);
        $ruangan->prodis()->attach($prodiBaru->id);

        $this->actingAs($dekan)
            ->delete(route('dasbor.super-admin.master-data.prodi.destroy', $prodiBaru))
            ->assertSessionHasErrors('prodi');
        $this->assertDatabaseHas('prodi', ['id' => $prodiBaru->id]);

        // Lepas ruangan, pasang rekening tagihan -> masih diblokir
        $ruangan->prodis()->detach($prodiBaru->id);
        RekeningTagihanProdi::create([
            'prodi_id' => $prodiBaru->id,
            'nama_bank' => 'Bank Mandiri',
            'nomor_rekening' => '1610001234567',
            'atas_nama_rekening' => 'Prodi Robotika',
        ]);
        $this->actingAs($dekan)
            ->delete(route('dasbor.super-admin.master-data.prodi.destroy', $prodiBaru))
            ->assertSessionHasErrors('prodi');

        // Dekan menonaktifkan fitur Magang & Pembayaran Praktikum pada Prodi Informatika; Wadek 403
        $this->actingAs($wadek)
            ->put(route('dasbor.super-admin.master-data.prodi.fitur', $this->prodiIf), [
                'fitur' => [],
            ])
            ->assertForbidden();

        $this->actingAs($dekan)
            ->put(route('dasbor.super-admin.master-data.prodi.fitur', $this->prodiIf), [
                'fitur' => [],
            ])
            ->assertSessionHasNoErrors();

        $this->assertFalse(FiturProdi::aktifUntukProdi($this->prodiIf->id, FiturProdi::FITUR_SEMINAR_MAGANG));
        $this->assertFalse(FiturProdi::aktifUntukProdi($this->prodiIf->id, FiturProdi::FITUR_PEMBAYARAN_PRAKTIKUM));

        // Mahasiswa Prodi IF ditolak mengajukan Layanan 08 (Magang) baru
        $mahasiswaIf = $this->buatMahasiswaAktif('2201010088', '2022', '081299990001');
        $layanan08 = Layanan::where('kode', '08')->firstOrFail();
        try {
            app(PengajuanService::class)->simpanDraf($mahasiswaIf, $layanan08, []);
            $this->fail('Layanan Magang seharusnya diblokir saat fitur prodi nonaktif.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('layanan', $e->errors());
        }

        // Tagihan Praktikum untuk Prodi IF ditolak saat fitur Pembayaran Praktikum nonaktif
        $admin = $this->buatUserPeran(PeranKode::AdminFakultas);
        $periode = PeriodeAkademik::aktif();
        try {
            app(TagihanService::class)->buatTagihan([
                'kategori' => KategoriTagihan::Praktikum->value,
                'judul' => 'Praktikum Basis Data',
                'periode_akademik_id' => $periode->id,
                'angkatan' => ['2022'],
                'prodi' => [
                    [
                        'prodi_id' => $this->prodiIf->id,
                        'nama_bank' => 'Mandiri',
                        'nomor_rekening' => '161000999999',
                        'atas_nama_rekening' => 'Lab IF',
                        'items' => [
                            ['nama_item' => 'Modul Praktikum', 'nominal' => 150000],
                        ],
                    ],
                ],
            ], $admin);
            $this->fail('Tagihan Praktikum seharusnya diblokir untuk prodi yang menonaktifkan fitur pembayaran_praktikum.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('prodi', $e->errors());
        }
    }

    public function test_web_push_opt_in_langganan_hapus_dan_pembersihan_endpoint_kedaluwarsa(): void
    {
        config([
            'frs.web_push.public_key' => 'BTestPublicKeyUntukPengujianWebPush1234567890',
            'frs.web_push.private_key' => 'TestPrivateKeyUntukPengujianWebPush1234567890',
            'frs.web_push.subject' => 'mailto:admin@frs.uts.ac.id',
        ]);

        $mahasiswa = $this->buatMahasiswaAktif('2201010055', '2022', '081255551111');
        $dosen = $this->buatDosenAktif('push.dosen@uts.ac.id', '081255552222', '0805555511');

        // Tamu tidak bisa mengakses endpoint push
        $this->get(route('notifikasi.push.konfigurasi'))->assertRedirect(route('login'));

        // Pengguna login dapat membaca konfigurasi
        $this->actingAs($mahasiswa)
            ->getJson(route('notifikasi.push.konfigurasi'))
            ->assertOk()
            ->assertJson([
                'tersedia' => true,
                'public_key' => 'BTestPublicKeyUntukPengujianWebPush1234567890',
                'jumlah_perangkat' => 0,
            ]);

        // Simpan langganan Web Push (opt-in)
        $endpoint = 'https://fcm.googleapis.com/fcm/send/test-token-device-1';
        $this->actingAs($mahasiswa)
            ->postJson(route('notifikasi.push.simpan'), [
                'endpoint' => $endpoint,
                'keys' => [
                    'p256dh' => 'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
                    'auth' => 'tBHItJI5svbpez7KI4CCXg',
                ],
                'content_encoding' => 'aes128gcm',
            ])
            ->assertCreated()
            ->assertJson(['jumlah_perangkat' => 1]);

        $this->assertDatabaseHas('push_subscriptions', [
            'user_id' => $mahasiswa->id,
            'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
        ]);

        // Pengguna lain tidak dapat menghapus langganan milik mahasiswa
        $this->actingAs($dosen)
            ->deleteJson(route('notifikasi.push.hapus'), ['endpoint' => $endpoint])
            ->assertOk()
            ->assertJson(['dihapus' => 0]);
        $this->assertDatabaseCount('push_subscriptions', 1);

        // Listener memanggil WebPushService saat notifikasi database dikirim, dan endpoint 410 dihapus otomatis
        $fakeWebPush = $this->createMock(WebPush::class);
        $fakeWebPush->expects($this->once())->method('queueNotification');

        $reqMock = $this->createMock(RequestInterface::class);
        $uriMock = $this->createMock(UriInterface::class);
        $uriMock->method('__toString')->willReturn($endpoint);
        $reqMock->method('getUri')->willReturn($uriMock);

        $respMock = $this->createMock(ResponseInterface::class);
        $respMock->method('getStatusCode')->willReturn(410);

        $expiredReport = new MessageSentReport($reqMock, $respMock, false, '410 Gone');
        $fakeWebPush->method('flush')->willReturn((function () use ($expiredReport) {
            yield $expiredReport;
        })());

        $serviceStub = new class($fakeWebPush) extends WebPushService
        {
            public function __construct(private WebPush $mockClient) {}

            protected function buatKlienWebPush(): WebPush
            {
                return $this->mockClient;
            }
        };
        $this->app->instance(WebPushService::class, $serviceStub);

        $relasi = RelasiAkademik::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::MenungguKonfirmasi,
            'diajukan_oleh' => $mahasiswa->id,
        ]);

        $mahasiswa->notify(new RelasiDiminta($mahasiswa, $relasi));

        // Endpoint 410 Gone harus otomatis terhapus dari basis data
        $this->assertDatabaseCount('push_subscriptions', 0);

        // Perintah artisan pembuat VAPID key berjalan sukses
        $this->artisan('push:generate-vapid')
            ->expectsOutputToContain('VAPID_PUBLIC_KEY=')
            ->expectsOutputToContain('VAPID_PRIVATE_KEY=')
            ->assertSuccessful();
    }

    private function buatUserPeran(PeranKode $peran): User
    {
        $user = User::factory()->create([
            'status_akun' => StatusAkun::Aktif->value,
            'berlaku_hingga' => $peran === PeranKode::SuperAdmin ? null : now()->addYears(4)->toDateString(),
        ]);
        $user->tetapkanPeran($peran);

        return $user;
    }

    private function buatDosenAktif(string $email, string $noWa, ?string $nidn = null): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'status_akun' => StatusAkun::Aktif->value,
            'berlaku_hingga' => now()->addYears(4)->toDateString(),
        ]);
        $user->tetapkanPeran(PeranKode::Dosen);

        ProfilDosen::create([
            'user_id' => $user->id,
            'prodi_id' => $this->prodiIf->id,
            'nidn' => $nidn,
            'gelar' => 'M.Kom.',
            'no_wa' => $noWa,
        ]);

        return $user->fresh('profilDosen');
    }

    private function buatMahasiswaAktif(string $nim, string $angkatan, string $noWa): User
    {
        $user = User::factory()->create([
            'status_akun' => StatusAkun::Aktif->value,
            'berlaku_hingga' => now()->addYears(4)->toDateString(),
        ]);
        $user->tetapkanPeran(PeranKode::Mahasiswa);

        ProfilMahasiswa::factory()->create([
            'user_id' => $user->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => $nim,
            'angkatan' => $angkatan,
            'no_wa' => $noWa,
        ]);

        return $user->fresh('profilMahasiswa');
    }
}
