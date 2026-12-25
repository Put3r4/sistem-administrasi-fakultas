<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\TahapYudisium;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorSurat;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Notifications\YudisiumKeputusanKaprodi;
use App\Notifications\YudisiumMenungguKaprodi;
use App\Notifications\YudisiumMenungguPa;
use App\Services\PenerbitanService;
use App\Services\TransisiStatusService;
use App\Services\YudisiumService;
use App\Support\DataDasborNyata;
use App\Support\LencanaMenu;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RevisiYudisiumDanRegistrasiTest extends TestCase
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

        $this->prodi = Prodi::create([
            'kode' => 'IF',
            'nama' => 'Informatika',
            'jenjang' => 'S1',
            'is_active' => true,
        ]);

        $this->layananYudisium = Layanan::query()->where('kode', '15_16')->firstOrFail();
    }

    public function test_register_dan_perbaikan_akun_menolak_berkas_lebih_dari_2_mb(): void
    {
        $skenarioRegistrasi = [
            ['peran' => 'mahasiswa', 'field' => 'mhs_foto_ktm'],
            ['peran' => 'dosen', 'field' => 'dosen_identitas'],
            ['peran' => 'admin_fakultas', 'field' => 'admin_sk'],
            ['peran' => 'dekan', 'field' => 'pimpinan_sk'],
            ['peran' => 'wakil_dekan', 'field' => 'pimpinan_sk'],
        ];

        foreach ($skenarioRegistrasi as $idx => $item) {
            $payload = $this->payloadRegistrasiPeran($item['peran'], 'tolak_'.$idx, 90 + $idx);
            $payload[$item['field']] = UploadedFile::fake()->create('lampiran.pdf', 2049, 'application/pdf');

            $response = $this->post(route('register.submit'), $payload);
            $response->assertSessionHasErrors($item['field']);
            $this->assertStringContainsString(
                'maksimal 2 mb',
                strtolower((string) session('errors')?->first($item['field']))
            );
        }

        $penggunaDitolak = User::factory()->mahasiswa()->create([
            'status_akun' => StatusAkun::Ditolak->value,
        ]);

        $resPerbaikan = $this->actingAs($penggunaDitolak)
            ->post(url('/status-akun/perbaiki'), [
                'nama' => 'Mahasiswa Perbaikan',
                'no_wa' => '081234567896',
                'berkas' => UploadedFile::fake()->create('perbaikan.pdf', 2049, 'application/pdf'),
            ]);
        $resPerbaikan->assertSessionHasErrors('berkas');
        $this->assertStringContainsString('maksimal 2 mb', strtolower((string) session('errors')?->first('berkas')));

        $mahasiswaAktif = User::factory()->mahasiswa()->create([
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        $resProfil = $this->actingAs($mahasiswaAktif)
            ->post(route('profil.ktm.unggah'), [
                'foto_ktm' => UploadedFile::fake()->create('ktm_besar.pdf', 2049, 'application/pdf'),
            ]);
        $resProfil->assertSessionHasErrors('foto_ktm');
        $this->assertStringContainsString('maksimal 2 mb', strtolower((string) session('errors')?->first('foto_ktm')));
    }

    public function test_register_perbaikan_akun_dan_profil_menerima_berkas_tepat_2_mb(): void
    {
        $skenarioRegistrasi = [
            ['peran' => 'mahasiswa', 'field' => 'mhs_foto_ktm'],
            ['peran' => 'dosen', 'field' => 'dosen_identitas'],
            ['peran' => 'admin_fakultas', 'field' => 'admin_sk'],
            ['peran' => 'dekan', 'field' => 'pimpinan_sk'],
            ['peran' => 'wakil_dekan', 'field' => 'pimpinan_sk'],
        ];

        foreach ($skenarioRegistrasi as $idx => $item) {
            $payload = $this->payloadRegistrasiPeran($item['peran'], 'terima_'.$idx, 10 + $idx);
            $payload[$item['field']] = UploadedFile::fake()->create('batas_tepat.pdf', 2048, 'application/pdf');

            $this->post(route('register.submit'), $payload)->assertSessionHasNoErrors();

            $user = User::query()->where('email', $payload['email'])->firstOrFail();
            $berkas = Berkas::query()->where('diunggah_oleh', $user->id)->first();
            $this->assertNotNull($berkas, "Berkas harus tersimpan untuk peran {$item['peran']}.");
            Storage::disk('local')->assertExists($berkas->path_privat);

            Auth::logout();
        }

        $penggunaDitolak = User::factory()->mahasiswa()->create([
            'status_akun' => StatusAkun::Ditolak->value,
        ]);

        $this->actingAs($penggunaDitolak)
            ->post(url('/status-akun/perbaiki'), [
                'nama' => 'Mahasiswa Perbaikan Valid',
                'no_wa' => '081234567825',
                'berkas' => UploadedFile::fake()->create('perbaikan_2mb.pdf', 2048, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusAkun::Menunggu->value, $penggunaDitolak->fresh()->status_akun);
        $berkasPerbaikan = Berkas::query()->where('diunggah_oleh', $penggunaDitolak->id)->first();
        $this->assertNotNull($berkasPerbaikan);
        Storage::disk('local')->assertExists($berkasPerbaikan->path_privat);

        $mahasiswaAktif = User::factory()->mahasiswa()->create([
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        $this->actingAs($mahasiswaAktif)
            ->post(route('profil.ktm.unggah'), [
                'foto_ktm' => UploadedFile::fake()->create('ktm_2mb.pdf', 2048, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $berkasProfil = Berkas::query()->where('diunggah_oleh', $mahasiswaAktif->id)->first();
        $this->assertNotNull($berkasProfil);
        Storage::disk('local')->assertExists($berkasProfil->path_privat);
    }

    public function test_register_mengabaikan_berkas_milik_peran_lain_lintas_slot(): void
    {
        $payloadDosen = $this->payloadRegistrasiPeran('dosen', 'lintas_dosen', 31);
        $payloadDosen['mhs_foto_ktm'] = UploadedFile::fake()->create('ktm_bypass.pdf', 3000, 'application/pdf');

        $this->post(route('register.submit'), $payloadDosen)->assertSessionHasNoErrors();
        $dosen = User::query()->where('email', $payloadDosen['email'])->firstOrFail();
        $this->assertSame(0, Berkas::query()->where('diunggah_oleh', $dosen->id)->count());

        Auth::logout();

        $payloadMhs = $this->payloadRegistrasiPeran('mahasiswa', 'lintas_mhs', 33);
        $payloadMhs['pimpinan_sk'] = UploadedFile::fake()->create('pimpinan_bypass.pdf', 3000, 'application/pdf');

        $this->post(route('register.submit'), $payloadMhs)->assertSessionHasNoErrors();
        $mhs = User::query()->where('email', $payloadMhs['email'])->firstOrFail();
        $this->assertSame(0, Berkas::query()->where('diunggah_oleh', $mhs->id)->count());

        Auth::logout();

        $payloadDekanBesar = $this->payloadRegistrasiPeran('dekan', 'lintas_dekan_besar', 34);
        $payloadDekanBesar['admin_sk'] = UploadedFile::fake()->create('admin_sk_besar.pdf', 3000, 'application/pdf');
        $this->post(route('register.submit'), $payloadDekanBesar)->assertSessionHasErrors('admin_sk');

        $payloadDekanValid = $this->payloadRegistrasiPeran('dekan', 'lintas_dekan', 32);
        $payloadDekanValid['admin_sk'] = UploadedFile::fake()->create('admin_sk_valid.pdf', 500, 'application/pdf');

        $this->post(route('register.submit'), $payloadDekanValid)->assertSessionHasNoErrors();
        $dekan = User::query()->where('email', $payloadDekanValid['email'])->firstOrFail();
        $this->assertSame(0, Berkas::query()->where('diunggah_oleh', $dekan->id)->count());
    }

    public function test_halaman_register_status_akun_dan_profil_menampilkan_batas_2_mb_tanpa_sisa_10_mb(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('maxMb: 2', false)
            ->assertSee('data-field-error', false)
            ->assertSee('Format JPG, JPEG, PNG, atau PDF SK Rektor (Maks. 2 MB)', false)
            ->assertDontSee('Maks. 10 MB');

        $penggunaDitolak = User::factory()->mahasiswa()->create([
            'status_akun' => StatusAkun::Ditolak->value,
        ]);

        $this->actingAs($penggunaDitolak)
            ->get(route('status-akun'))
            ->assertOk()
            ->assertSee('name="berkas"', false)
            ->assertSee('maxMb: 2', false)
            ->assertSee('Maks. 2 MB', false)
            ->assertDontSee('Maks. 10 MB');

        $mahasiswaAktif = User::factory()->mahasiswa()->create([
            'status_akun' => StatusAkun::Aktif->value,
        ]);

        $this->actingAs($mahasiswaAktif)
            ->get(route('profil'))
            ->assertOk()
            ->assertSee('name="foto_ktm"', false)
            ->assertSee('maxMb: 2', false)
            ->assertSee('Maks. 2 MB', false)
            ->assertDontSee('Maks. 10 MB');
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadRegistrasiPeran(string $peran, string $sufiks, int $urut): array
    {
        $kodeUnik = str_pad((string) $urut, 2, '0', STR_PAD_LEFT);
        $base = [
            'peran' => $peran,
            'nama' => 'Pengguna Uji '.$sufiks,
            'email' => "uji.{$sufiks}@uts.ac.id",
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'no_wa' => '0812345678'.$kodeUnik,
        ];

        if ($peran === 'mahasiswa') {
            $angkatanValid = (string) ProfilMahasiswa::daftarAngkatanTersedia()[0];
            $prefixNim = substr($angkatanValid, 2, 2);

            return array_merge($base, [
                'nim' => $prefixNim.'010100'.$kodeUnik,
                'prodi_id' => $this->prodi->id,
                'tempat_lahir' => 'Sumbawa',
                'tanggal_lahir' => '2003-05-10',
                'alamat' => 'Jalan Raya Olat Maras Nomor '.$urut,
            ]);
        }

        if ($peran === 'dosen') {
            return array_merge($base, [
                'nidn' => '08112233'.$kodeUnik,
                'prodi_id' => $this->prodi->id,
            ]);
        }

        return array_merge($base, [
            'nip_nidn' => '1988010100'.$kodeUnik,
            'jabatan_struktural' => match ($peran) {
                'dekan' => 'Dekan Fakultas Rekayasa Sistem',
                'wakil_dekan' => 'Wakil Dekan Fakultas Rekayasa Sistem',
                default => 'Staf Administrasi',
            },
        ]);
    }

    public function test_kirim_ke_pa_mengirim_notifikasi_dan_mengaktifkan_lencana_dosen_pa_serta_mahasiswa(): void
    {
        [$mahasiswa, $pa, $pengajuan] = $this->siapkanYudisiumTranskrip();
        $this->tetapkanKaprodi();

        // Prime cache sebelum kirim ke PA untuk memastikan invalidasi berjalan
        LencanaMenu::bersihkanDosen($pa->id);
        Cache::put('lencana:'.$pa->id.':dosen:'.md5('Semua Jabatan'), ['verifikasi-yudisium' => 0], 45);

        $yudisiumService = app(YudisiumService::class);
        $yudisiumService->kirimKePa($pengajuan, $mahasiswa);

        $notifikasi = $pa->fresh()->unreadNotifications()->get();
        $this->assertCount(1, $notifikasi);
        $this->assertSame(YudisiumMenungguPa::class, $notifikasi->first()->type);
        $this->assertSame(
            route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan->id),
            $notifikasi->first()->data['tautan'] ?? null
        );

        $this->assertTrue($pa->fresh()->apakahDosenPaAktif());
        $this->assertNull(Cache::get('lencana:'.$pa->id.':dosen:'.md5('Semua Jabatan')));

        $lencanaDosen = LencanaMenu::hitungSemua($pa->fresh(), 'dosen', 'Semua Jabatan');
        $this->assertSame(1, $lencanaDosen['verifikasi-yudisium']);
        $this->assertSame(1, $lencanaDosen['notifikasi']);

        $dasborDosen = DataDasborNyata::dosen($pa->fresh(), 'Semua Jabatan');
        $this->assertNotEmpty($dasborDosen['form06_menunggu'] ?? []);
        $this->assertSame('Menunggu PA', $dasborDosen['form06_menunggu'][0]['nomor_tiket']);

        $this->actingAs($pa)
            ->get(route('dasbor.dosen.tugas.yudisium'))
            ->assertOk()
            ->assertSee($mahasiswa->name)
            ->assertDontSee('Pantau atau verifikasi pengajuan yudisium');

        // Jika PA mengembalikan untuk revisi, lencana mahasiswa ikut aktif meski status masih Draf
        $yudisiumService->putusPa($pengajuan->fresh(['yudisium']), $pa, [], false, 'Mohon unggah ulang transkrip yang terbaca jelas.');

        $lencanaMahasiswa = LencanaMenu::hitungSemua($mahasiswa->fresh(), 'mahasiswa');
        $this->assertSame(1, $lencanaMahasiswa['pendaftaran-yudisium']);
    }

    public function test_policy_menolak_non_pemilik_saat_draf_yudisium_masih_persiapan(): void
    {
        [$mahasiswa, $pa, $pengajuan] = $this->siapkanYudisiumTranskrip();

        $this->assertFalse($pa->can('view', $pengajuan->fresh(['yudisium', 'layanan'])));
        $this->actingAs($pa)
            ->get(route('dasbor.dosen.tugas.pengajuan.show', $pengajuan->id))
            ->assertForbidden();

        app(YudisiumService::class)->kirimKePa($pengajuan, $mahasiswa);

        $this->assertTrue($pa->can('view', $pengajuan->fresh(['yudisium', 'layanan'])));
        $this->actingAs($pa)
            ->get(route('dasbor.dosen.tugas.pengajuan.show', $pengajuan->id))
            ->assertOk()
            ->assertSee($mahasiswa->name);
    }

    public function test_kaprodi_yang_menjadi_dosen_pa_tetap_bisa_memverifikasi_dan_ui_rapi(): void
    {
        [$mahasiswa, $pa, $pengajuan] = $this->siapkanYudisiumTranskrip();
        JabatanDosen::create([
            'dosen_id' => $pa->id,
            'prodi_id' => $this->prodi->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        app(YudisiumService::class)->kirimKePa($pengajuan, $mahasiswa);

        $this->actingAs($pa)
            ->get(route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan->id))
            ->assertOk()
            ->assertDontSee('Mode pantau Kaprodi')
            ->assertDontSee('shopping around')
            ->assertSee('Ukuran Toga')
            ->assertSee('Lihat')
            ->assertSee('Unduh')
            ->assertSee('Surat Persetujuan Yudisium (checklist PA)')
            ->assertSee('Setujui Surat Persetujuan');
    }

    public function test_admin_fakultas_dapat_menyimpan_kelulusan_yudisium_dan_menerbitkan_skl(): void
    {
        [$mahasiswa, $pa, $pengajuan] = $this->siapkanYudisiumTranskrip();
        $kaprodi = $this->tetapkanKaprodi();
        $yudisiumService = app(YudisiumService::class);
        $yudisiumService->kirimKePa($pengajuan, $mahasiswa);

        $checklist = $this->checklistValid();
        $yudisiumService->putusPa($pengajuan->fresh(['yudisium']), $pa, $checklist, true, null);
        $this->assertSame(TahapYudisium::MenungguKaprodi, $pengajuan->fresh('yudisium')->yudisium->tahap);

        $yudisiumService->putusKaprodi($pengajuan->fresh(['yudisium', 'user', 'layanan.persyaratan']), $kaprodi, true, 'Transkrip dan persyaratan yudisium telah diverifikasi dan sesuai.');
        $this->assertSame(TahapYudisium::SiapDiajukan, $pengajuan->fresh('yudisium')->yudisium->tahap);

        $pengajuan->update([
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-YUD-2026-0001',
        ]);

        $admin = User::factory()->create(['name' => 'Admin FRS']);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);
        $dekan = User::factory()->create(['name' => 'Dekan FRS']);
        $dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nama_gelar' => 'Muhamad Hidayat, Ph.D',
            'nidn' => '0803097102',
            'nip_nidn' => '0803097102',
        ]);

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('id="seksi-yudisium"', false)
            ->assertSee('Simpan Data Kelulusan')
            ->assertSee('3.75')
            ->assertSee('148');

        $this->actingAs($admin)
            ->post(route('dasbor.admin-fakultas.antrean.yudisium-kelulusan', $pengajuan->id), [
                'ipk' => '3.80',
                'total_sks' => 150,
                'tanggal_lulus' => '2026-08-20',
            ])
            ->assertRedirect();

        $pengajuanSegar = $pengajuan->fresh(['yudisium', 'linimasa']);
        $this->assertSame(StatusPengajuan::Disetujui, $pengajuanSegar->status);
        $this->assertSame('3.80', (string) $pengajuanSegar->yudisium->ipk_kumulatif);
        $this->assertSame(150, $pengajuanSegar->yudisium->total_sks_lulus);

        $linimasaKelulusan = $pengajuanSegar->linimasa
            ->firstWhere('aksi', 'Input Kelulusan & Persetujuan Yudisium');
        $this->assertNotNull($linimasaKelulusan);
        $this->assertSame(StatusPengajuan::DalamVerifikasi->value, $linimasaKelulusan->status_dari);
        $this->assertSame(StatusPengajuan::Disetujui->value, $linimasaKelulusan->status_ke);

        $this->actingAs($admin)
            ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id))
            ->assertRedirect();

        $this->assertNotNull($pengajuan->fresh()->dokumenSah);
    }

    public function test_tanpa_kaprodi_aksi_pa_diblokir_dan_tampil_warning_ringkas(): void
    {
        [$mahasiswa, $pa, $pengajuan] = $this->siapkanYudisiumTranskrip();
        $yudisiumService = app(YudisiumService::class);
        $yudisiumService->kirimKePa($pengajuan, $mahasiswa);

        $this->actingAs($pa)
            ->get(route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan->id))
            ->assertOk()
            ->assertSee('Kaprodi belum ditetapkan')
            ->assertDontSee(route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan->id), false)
            ->assertDontSee('Setujui Surat Persetujuan')
            ->assertDontSee('Kembalikan untuk Revisi');

        $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.yudisium'))
            ->assertOk()
            ->assertSee('Kaprodi belum ditetapkan');

        foreach ([true, false] as $keputusan) {
            try {
                $yudisiumService->putusPa($pengajuan->fresh(['yudisium', 'user.profilMahasiswa']), $pa, $this->checklistValid(), $keputusan, 'Catatan uji');
                $this->fail('Aksi PA seharusnya diblokir saat Kaprodi belum ditetapkan.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('kaprodi', $e->errors());
            }
        }
    }

    public function test_alur_pa_ke_kaprodi_terbitkan_dua_qr_terpisah_masuk_otomatis_ke_berkas_dan_terkunci(): void
    {
        [$mahasiswa, $pa, $pengajuan] = $this->siapkanYudisiumTranskrip();
        $kaprodi = $this->tetapkanKaprodi();
        $yudisiumService = app(YudisiumService::class);

        $yudisiumService->kirimKePa($pengajuan, $mahasiswa);

        // PA menyetujui → tahap berpindah ke MenungguKaprodi tanpa menerbitkan PDF final
        $this->actingAs($pa)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-pa', $pengajuan->id), array_merge(
                ['keputusan' => 'setujui'],
                $this->checklistValid()
            ))
            ->assertRedirect()
            ->assertSessionDoesntHaveErrors();

        $pendaftaranMenunggu = $pengajuan->fresh('yudisium')->yudisium;
        $this->assertSame(TahapYudisium::MenungguKaprodi, $pendaftaranMenunggu->tahap);
        $this->assertSame('Disetujui', $pendaftaranMenunggu->status_pa);
        $this->assertSame('Menunggu', $pendaftaranMenunggu->status_kaprodi);
        $this->assertNull($pendaftaranMenunggu->dokumen_persetujuan_id);
        $this->assertNotEmpty($pendaftaranMenunggu->token_qr_pa);
        $this->assertNull($pendaftaranMenunggu->token_qr_kaprodi);

        $this->assertTrue(
            $kaprodi->fresh()->unreadNotifications()->where('type', YudisiumMenungguKaprodi::class)->exists()
        );
        $this->assertSame(1, LencanaMenu::hitungSemua($kaprodi->fresh(), 'dosen', 'Semua Jabatan')['verifikasi-yudisium']);

        // Admin tidak boleh mulai verifikasi sebelum Kaprodi menyetujui
        $admin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $admin->tetapkanPeran(PeranKode::AdminFakultas);
        $pengajuan->update(['status' => StatusPengajuan::Diajukan]);
        try {
            app(TransisiStatusService::class)->mulaiVerifikasi($pengajuan->fresh(['yudisium', 'layanan']), $admin);
            $this->fail('Verifikasi admin harus ditolak sebelum Kaprodi setuju.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('tahap_yudisium', $e->errors());
        }
        $pengajuan->update(['status' => StatusPengajuan::Draf]);

        // Kaprodi melihat halaman verifikasi & form pengesahan
        $this->actingAs($kaprodi)
            ->get(route('dasbor.dosen.tugas.yudisium.verifikasi', $pengajuan->id))
            ->assertOk()
            ->assertSee('Verifikasi &amp; Pengesahan Ketua Program Studi', false)
            ->assertSee('Setujui &amp; Terbitkan TTD Digital', false)
            ->assertSee('Kembalikan ke Mahasiswa');

        // Kaprodi mengembalikan → langsung ke Mahasiswa (RevisiMahasiswa)
        $this->actingAs($kaprodi)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan->id), [
                'keputusan' => 'tolak',
                'catatan' => 'Perbaiki terjemahan judul skripsi.',
            ])
            ->assertRedirect()
            ->assertSessionDoesntHaveErrors();

        $pendaftaranRevisi = $pengajuan->fresh('yudisium')->yudisium;
        $this->assertSame(TahapYudisium::RevisiMahasiswa, $pendaftaranRevisi->tahap);
        $this->assertSame('Ditolak', $pendaftaranRevisi->status_kaprodi);
        $this->assertSame('Perbaiki terjemahan judul skripsi.', $pendaftaranRevisi->catatan_kaprodi);
        $this->assertTrue(
            $mahasiswa->fresh()->unreadNotifications()->where('type', YudisiumKeputusanKaprodi::class)->exists()
        );

        // Mahasiswa kirim ulang ke PA → PA setuju lagi → Kaprodi wajib centang konfirmasi
        $yudisiumService->kirimKePa($pengajuan->fresh(['yudisium', 'layanan', 'berkas']), $mahasiswa);
        $yudisiumService->putusPa($pengajuan->fresh(['yudisium', 'user.profilMahasiswa']), $pa, $this->checklistValid(), true);

        $this->actingAs($kaprodi)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan->id), [
                'keputusan' => 'setujui',
            ])
            ->assertSessionHasErrors('konfirmasi_kaprodi');

        // Kaprodi menyetujui → dua QR terpisah & otomatis masuk ke slot berkas persyaratan
        $this->actingAs($kaprodi)
            ->post(route('dasbor.dosen.tugas.yudisium.putus-kaprodi', $pengajuan->id), [
                'keputusan' => 'setujui',
                'konfirmasi_kaprodi' => '1',
                'catatan' => 'Transkrip nilai, IPK, dan SKS sesuai persyaratan yudisium.',
            ])
            ->assertRedirect()
            ->assertSessionDoesntHaveErrors();

        $pyFinal = $pengajuan->fresh(['yudisium.dokumenPersetujuan'])->yudisium;
        $this->assertSame(TahapYudisium::SiapDiajukan, $pyFinal->tahap);
        $this->assertSame('Disetujui', $pyFinal->status_kaprodi);
        $this->assertNotEmpty($pyFinal->token_qr_pa);
        $this->assertNotEmpty($pyFinal->token_qr_kaprodi);
        $this->assertNotSame($pyFinal->token_qr_pa, $pyFinal->token_qr_kaprodi);

        $dokumen = $pyFinal->dokumenPersetujuan;
        $this->assertNotNull($dokumen);
        $this->assertSame(KodeSurat::SPY, $dokumen->kode_surat);
        $this->assertSame(Dokumen::JENIS_SURAT_PERSETUJUAN_YUDISIUM, $dokumen->jenis_dokumen);
        $this->assertSame('Surat Persetujuan Yudisium', $dokumen->labelJenisDokumen());
        $this->assertNull($dokumen->kategoriNomorEfektif());
        $this->assertMatchesRegularExpression('/^\d{4}\/UTS\/FRS\/SPY\/[IVX]+\/\d{4}$/', $dokumen->nomor_surat);
        $this->assertSame('qr_pa_dan_qr_kaprodi', $dokumen->penandatangan_snapshot['mode'] ?? null);
        Storage::disk('local')->assertExists($dokumen->path_berkas);

        // Tidak boleh memakan nomor urut kategori Permohonan dan tersembunyi dari Dokumen Terbit / Dokumen Saya
        $this->assertSame(
            0,
            (int) PenghitungNomorSurat::query()->where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->max('nomor_terakhir')
        );
        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit'))
            ->assertOk()
            ->assertDontSee($dokumen->nomor_surat);
        $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.dokumen'))
            ->assertOk()
            ->assertDontSee($dokumen->nomor_surat);

        // Halaman detail dokumen menampilkan klasifikasi SPY, kedua penandatangan, serta token QR terpisah
        $this->actingAs($admin)
            ->get(route('dokumen.show', $dokumen->id))
            ->assertOk()
            ->assertSee($dokumen->nomor_surat)
            ->assertSee('Surat Persetujuan Yudisium')
            ->assertSee('Formulir Prasyarat Yudisium (PA &amp; Kaprodi)', false)
            ->assertSee($pa->name)
            ->assertSee($kaprodi->name)
            ->assertSee($pyFinal->token_qr_pa)
            ->assertSee($pyFinal->token_qr_kaprodi)
            ->assertDontSee('Kwitansi Pembayaran')
            ->assertDontSee('Dekan FRS UTS')
            ->assertDontSee('Batalkan Dokumen');

        $this->actingAs($admin)
            ->post(route('dokumen.batalkan', $dokumen->id), ['alasan_pembatalan' => 'Alasan uji pembatalan'])
            ->assertForbidden();

        $syaratSurat = $yudisiumService->persyaratanSuratPersetujuan($this->layananYudisium);
        $this->assertNotNull($syaratSurat);
        $berkasOtomatis = $pengajuan->berkasAktif()->where('persyaratan_id', $syaratSurat->id)->first();
        $this->assertNotNull($berkasOtomatis);

        // Kedua QR Code dapat diverifikasi secara terpisah di endpoint publik
        $this->get(route('verifikasi', $pyFinal->token_qr_pa))
            ->assertOk()
            ->assertSee('PERSETUJUAN DOSEN PA SAH');
        $this->get(route('verifikasi', $pyFinal->token_qr_kaprodi))
            ->assertOk()
            ->assertSee('PENGESAHAN KAPRODI SAH');

        // Mahasiswa tidak dapat mengunggah timpa atau menghapus berkas otomatis
        $this->actingAs($mahasiswa)
            ->post(route('berkas.unggah', ['persyaratan' => $syaratSurat->id, 'pengajuan' => $pengajuan->id]), [
                'berkas' => UploadedFile::fake()->create('palsu.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->actingAs($mahasiswa)
            ->delete(route('berkas.hapus', $berkasOtomatis->id))
            ->assertForbidden();

        // Slot tampil otomatis & terkunci pada halaman unggah berkas fakultas
        $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.edit', ['yudisium', $pengajuan->id]))
            ->assertOk()
            ->assertSee('Terisi Otomatis');

        // Penerbitan SKL berhasil setelah PA & Kaprodi setuju serta Admin menyetujui kelulusan
        $dekan = User::factory()->create(['name' => 'Dekan Uji FRS']);
        $dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nama_gelar' => 'Dekan Uji, Ph.D',
            'nidn' => '0803097199',
            'nip_nidn' => '0803097199',
        ]);
        $pengajuan->update([
            'status' => StatusPengajuan::Disetujui,
            'nomor_tiket' => 'FRS-YUD-2026-0099',
        ]);
        $pyFinal->update([
            'ipk_kumulatif' => '3.75',
            'total_sks_lulus' => 148,
            'tanggal_lulus' => '2026-08-20',
        ]);
        // Sebelum SKL terbit, dokumenSah pada pengajuan yudisium harus null (tidak tertukar dengan form SPY)
        $this->assertNull($pengajuan->fresh()->dokumenSah);

        $skl = app(PenerbitanService::class)->terbitkan($pengajuan->fresh(['yudisium', 'layanan', 'user.profilMahasiswa.prodi']), $admin);
        $this->assertNotNull($skl);
        $this->assertSame(KodeSurat::SKL, $skl->kode_surat);
        $this->assertNotSame($dokumen->id, $skl->id);
        $this->assertStringContainsString('/SKL.', $skl->nomor_surat);

        $this->actingAs($admin)
            ->get(route('dasbor.admin-fakultas.dokumen-terbit'))
            ->assertOk()
            ->assertSee($skl->nomor_surat)
            ->assertDontSee($dokumen->nomor_surat);
        $this->actingAs($dekan)
            ->get(route('dasbor.dekan.dokumen-terbit'))
            ->assertOk()
            ->assertSee($skl->nomor_surat)
            ->assertDontSee($dokumen->nomor_surat);
        $this->actingAs($mahasiswa)
            ->get(route('dasbor.mahasiswa.dokumen'))
            ->assertOk()
            ->assertSee($skl->nomor_surat)
            ->assertDontSee($dokumen->nomor_surat);
    }

    /**
     * @return array<string, mixed>
     */
    private function checklistValid(): array
    {
        return [
            'ipk_riil' => '3.75',
            'sks_riil' => 148,
            'syarat_sks_lengkap' => true,
            'syarat_bebas_tunggakan' => true,
            'syarat_nilai_lengkap' => true,
            'syarat_naskah_skripsi' => true,
            'syarat_rekomendasi_kelulusan' => true,
            'syarat_tidak_ada_de' => true,
            'syarat_keuangan_lunas' => true,
            'kurikulum_universitas' => true,
            'kurikulum_fakultas' => true,
            'kurikulum_prodi' => true,
            'kurikulum_peminatan' => true,
            'kurikulum_pilihan' => true,
            'kurikulum_pkl_ppl_magang' => true,
        ];
    }

    private function tetapkanKaprodi(?User $dosen = null): User
    {
        $kaprodi = $dosen ?? User::factory()->dosen()->create(['name' => 'Dr. Kaprodi Informatika, M.Sc.']);
        if (! $kaprodi->profilDosen) {
            ProfilDosen::create([
                'user_id' => $kaprodi->id,
                'nidn' => '0811223377',
                'nip_nidn' => '0811223377',
                'prodi_id' => $this->prodi->id,
                'gelar' => 'M.Sc.',
            ]);
        }

        JabatanDosen::create([
            'dosen_id' => $kaprodi->id,
            'prodi_id' => $this->prodi->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        return $kaprodi;
    }

    /**
     * @return array{0: User, 1: User, 2: Pengajuan}
     */
    private function siapkanYudisiumTranskrip(): array
    {
        $mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Siti Mahasiswa Yudisium']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'nim' => '2201010123',
            'prodi_id' => $this->prodi->id,
            'angkatan' => '2022',
        ]);

        $pa = User::factory()->dosen()->create(['name' => 'Dr. PA Utama, M.T.']);
        ProfilDosen::create([
            'user_id' => $pa->id,
            'nidn' => '0811223388',
            'nip_nidn' => '0811223388',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.T.',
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
            'judul_skripsi' => 'Analisis Sistem Administrasi Fakultas',
            'ukuran_toga' => 'L',
            'nilai_ta' => '3.75',
        ], $mahasiswa);

        $syaratTranskrip = $yudisiumService->persyaratanTranskripPa($this->layananYudisium);
        $this->assertNotNull($syaratTranskrip);

        Berkas::factory()->create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratTranskrip->id,
            'aktif' => true,
            'diunggah_oleh' => $mahasiswa->id,
        ]);

        $pengajuan->load(['yudisium', 'layanan']);
        $this->assertSame(TahapYudisium::Persiapan, $pengajuan->yudisium->tahap);

        return [$mahasiswa, $pa, $pengajuan];
    }
}
