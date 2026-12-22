<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\CutiMahasiswa;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Peran;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\CutiMahasiswaService;
use App\Services\TransisiStatusService;
use App\Support\MenuHelper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CutiAkademikRegistryTest extends TestCase
{
    use RefreshDatabase;

    protected function buatPenggunaPeran(PeranKode $kode, string $nama = 'Pengguna Uji'): User
    {
        $peran = Peran::firstOrCreate(
            ['kode' => $kode->value],
            ['nama' => $kode->label()]
        );

        $user = User::factory()->create([
            'name' => $nama,
            'status_akun' => 'aktif',
        ]);
        $user->perans()->attach($peran);

        return $user;
    }

    protected function buatMahasiswaDenganProfil(
        string $nama,
        string $nim,
        Prodi $prodi,
        string $angkatan = '',
    ): User {
        $mahasiswa = $this->buatPenggunaPeran(PeranKode::Mahasiswa, $nama);

        ProfilMahasiswa::factory()->create([
            'user_id' => $mahasiswa->id,
            'nim' => $nim,
            'prodi_id' => $prodi->id,
            'angkatan' => $angkatan,
        ]);

        return $mahasiswa;
    }

    public function test_super_admin_dapat_mencatat_dicutikan_kampus(): void
    {
        $peranSA = Peran::firstOrCreate(
            ['kode' => PeranKode::SuperAdmin->value],
            ['nama' => 'Super Admin']
        );
        $peranMhs = Peran::firstOrCreate(
            ['kode' => PeranKode::Mahasiswa->value],
            ['nama' => 'Mahasiswa']
        );

        $superAdmin = User::factory()->create(['status_akun' => 'aktif']);
        $superAdmin->perans()->attach($peranSA);

        $mahasiswa = User::factory()->create(['name' => 'Mahasiswa Cuti', 'status_akun' => 'aktif']);
        $mahasiswa->perans()->attach($peranMhs);

        $this->actingAs($superAdmin)
            ->post(route('dasbor.super-admin.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2026/2027',
                'durasi_semester' => 1,
                'alasan' => 'Lalai registrasi',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('cuti_mahasiswa', [
            'user_id' => $mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'tahun_akademik_aktif' => '2026/2027',
        ]);

        $this->assertTrue(app(CutiMahasiswaService::class)->sedangCuti($mahasiswa));
    }

    public function test_super_admin_melihat_opsi_mahasiswa_di_halaman_cuti(): void
    {
        $peranSA = Peran::firstOrCreate(
            ['kode' => PeranKode::SuperAdmin->value],
            ['nama' => 'Super Admin']
        );
        $peranMhs = Peran::firstOrCreate(
            ['kode' => PeranKode::Mahasiswa->value],
            ['nama' => 'Mahasiswa']
        );

        $superAdmin = User::factory()->create(['status_akun' => 'aktif']);
        $superAdmin->perans()->attach($peranSA);

        $mahasiswa = User::factory()->create(['name' => 'Sari Cuti Akademik', 'status_akun' => 'aktif']);
        $mahasiswa->perans()->attach($peranMhs);

        $this->actingAs($superAdmin)
            ->get(route('dasbor.super-admin.cuti-akademik', ['q' => 'Sari']))
            ->assertOk()
            ->assertSee('Sari Cuti Akademik');
    }

    public function test_matriks_otorisasi_gate_dan_menu_cuti_akademik_lintas_peran(): void
    {
        $superAdmin = $this->buatPenggunaPeran(PeranKode::SuperAdmin, 'Super Admin Uji');
        $adminFak = $this->buatPenggunaPeran(PeranKode::AdminFakultas, 'Admin Fakultas Uji');
        $dekan = $this->buatPenggunaPeran(PeranKode::Dekan, 'Dekan Uji');
        $wadek = $this->buatPenggunaPeran(PeranKode::WakilDekan, 'Wakil Dekan Uji');
        $dosen = $this->buatPenggunaPeran(PeranKode::Dosen, 'Dosen Uji');
        $mahasiswa = $this->buatPenggunaPeran(PeranKode::Mahasiswa, 'Mahasiswa Uji');

        // Gate lihat-cuti-akademik
        $this->assertTrue(Gate::forUser($superAdmin)->allows('lihat-cuti-akademik'));
        $this->assertTrue(Gate::forUser($adminFak)->allows('lihat-cuti-akademik'));
        $this->assertTrue(Gate::forUser($dekan)->allows('lihat-cuti-akademik'));
        $this->assertTrue(Gate::forUser($wadek)->allows('lihat-cuti-akademik'));
        $this->assertFalse(Gate::forUser($dosen)->allows('lihat-cuti-akademik'));
        $this->assertFalse(Gate::forUser($mahasiswa)->allows('lihat-cuti-akademik'));

        // Gate kelola-cuti-akademik
        $this->assertTrue(Gate::forUser($superAdmin)->allows('kelola-cuti-akademik'));
        $this->assertTrue(Gate::forUser($adminFak)->allows('kelola-cuti-akademik'));
        $this->assertTrue(Gate::forUser($dekan)->allows('kelola-cuti-akademik'));
        $this->assertFalse(Gate::forUser($wadek)->allows('kelola-cuti-akademik'));
        $this->assertFalse(Gate::forUser($dosen)->allows('kelola-cuti-akademik'));
        $this->assertFalse(Gate::forUser($mahasiswa)->allows('kelola-cuti-akademik'));

        // Cek item menu sidebar per peran
        foreach (['super_admin' => $superAdmin, 'admin_fakultas' => $adminFak, 'dekan' => $dekan, 'wakil_dekan' => $wadek] as $kodePeran => $pengguna) {
            $this->actingAs($pengguna);
            session(['peran_aktif' => $kodePeran]);

            $semuaItem = collect(MenuHelper::menuUntukPeran($kodePeran))
                ->flatMap(fn (array $grup) => $grup['item'] ?? []);

            $this->assertSame(1, $semuaItem->where('kunci', 'cuti-akademik')->count(), "Menu Cuti Akademik tidak boleh duplikat untuk peran {$kodePeran}.");
            $itemCuti = $semuaItem->firstWhere('kunci', 'cuti-akademik');
            $this->assertNotNull($itemCuti, "Menu Cuti Akademik harus tampil untuk peran {$kodePeran}.");
            $this->assertSame('dasbor.cuti-akademik', $itemCuti['rute']);

            if ($kodePeran === 'wakil_dekan') {
                $this->assertSame('Cuti Akademik (Hanya Lihat)', $itemCuti['label']);
            }
        }
    }

    public function test_admin_fakultas_dan_dekan_dapat_melihat_dan_mencatat_cuti_manual(): void
    {
        $adminFak = $this->buatPenggunaPeran(PeranKode::AdminFakultas, 'Admin Fakultas FRS');
        $dekan = $this->buatPenggunaPeran(PeranKode::Dekan, 'Dekan FRS');
        $mahasiswaAdmin = $this->buatPenggunaPeran(PeranKode::Mahasiswa, 'Budi Mahasiswa');
        $mahasiswaDekan = $this->buatPenggunaPeran(PeranKode::Mahasiswa, 'Citra Mahasiswa');

        $this->actingAs($adminFak)
            ->get(route('dasbor.cuti-akademik'))
            ->assertOk()
            ->assertSee('Tambah Pencatatan Manual')
            ->assertSee('Budi Mahasiswa');

        $this->actingAs($adminFak)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswaAdmin->id,
                'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2026',
                'durasi_semester' => 1,
                'alasan' => 'Keperluan keluarga',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('cuti_mahasiswa', [
            'user_id' => $mahasiswaAdmin->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'tahun_akademik_mulai' => '2026/2027',
            'tahun_akademik_aktif' => '2026/2027',
            'dicatat_oleh' => $adminFak->id,
        ]);

        $this->actingAs($dekan)
            ->get(route('dasbor.cuti-akademik'))
            ->assertOk()
            ->assertSee('Tambah Pencatatan Manual');

        $this->actingAs($dekan)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswaDekan->id,
                'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
                'semester_mulai' => 'Genap',
                'tahun_akademik_mulai' => '2026/2027',
                'durasi_semester' => 2,
                'alasan' => 'Tidak melakukan herregistrasi',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('cuti_mahasiswa', [
            'user_id' => $mahasiswaDekan->id,
            'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
            'semester_mulai' => 'Genap',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 2,
            'tahun_akademik_aktif' => '2027/2028',
            'dicatat_oleh' => $dekan->id,
        ]);
    }

    public function test_wakil_dekan_hanya_bisa_melihat_dan_mahasiswa_ditolak(): void
    {
        $wadek = $this->buatPenggunaPeran(PeranKode::WakilDekan, 'Wakil Dekan FRS');
        $mahasiswa = $this->buatPenggunaPeran(PeranKode::Mahasiswa, 'Dina Mahasiswa');

        $this->actingAs($wadek)
            ->get(route('dasbor.cuti-akademik'))
            ->assertOk()
            ->assertSee('Mode Hanya Lihat')
            ->assertDontSee('Tambah Pencatatan Manual');

        $this->actingAs($wadek)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2026/2027',
                'durasi_semester' => 1,
            ])
            ->assertForbidden();

        $this->actingAs($wadek)
            ->getJson(route('dasbor.cuti-akademik.mahasiswa'))
            ->assertForbidden();

        $this->actingAs($mahasiswa)
            ->get(route('dasbor.cuti-akademik'))
            ->assertForbidden();
    }

    public function test_pencarian_mahasiswa_manual_dan_filter_tabel_berdasarkan_prodi_angkatan_dan_nim(): void
    {
        $adminFak = $this->buatPenggunaPeran(PeranKode::AdminFakultas, 'Admin Filter');

        $prodiTi = Prodi::factory()->create(['kode' => 'TI', 'nama' => 'Teknik Informatika']);
        $prodiSi = Prodi::factory()->create(['kode' => 'SI', 'nama' => 'Sistem Informasi']);

        $mhsTi2024 = $this->buatMahasiswaDenganProfil('Ahmad Informatika', '241001001', $prodiTi, '2024');
        $mhsTi2023NimFallback = $this->buatMahasiswaDenganProfil('Bagus Tanpa Angkatan', '231001099', $prodiTi, '');
        $mhsSi2024 = $this->buatMahasiswaDenganProfil('Candra Sistem', '242002005', $prodiSi, '2024');

        CutiMahasiswa::create([
            'user_id' => $mhsTi2024->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
            'tahun_akademik_aktif' => '2026/2027',
            'dicatat_oleh' => $adminFak->id,
            'dimulai_pada' => now(),
        ]);

        CutiMahasiswa::create([
            'user_id' => $mhsSi2024->id,
            'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
            'tahun_akademik_aktif' => '2026/2027',
            'dicatat_oleh' => $adminFak->id,
            'dimulai_pada' => now(),
        ]);

        // Filter endpoint AJAX berdasarkan prodi + angkatan
        $this->actingAs($adminFak)
            ->getJson(route('dasbor.cuti-akademik.mahasiswa', [
                'prodi_id' => $prodiTi->id,
                'angkatan' => '2024',
            ]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $mhsTi2024->id)
            ->assertJsonPath('data.0.sedang_cuti', true);

        // Filter angkatan 2023 menangkap mahasiswa dengan fallback 2 digit awal NIM (23...)
        $this->actingAs($adminFak)
            ->getJson(route('dasbor.cuti-akademik.mahasiswa', [
                'angkatan' => '2023',
            ]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $mhsTi2023NimFallback->id)
            ->assertJsonPath('data.0.angkatan', '2023');

        // Filter berdasarkan NIM dan status sedang cuti
        $this->actingAs($adminFak)
            ->getJson(route('dasbor.cuti-akademik.mahasiswa', [
                'q' => '242002',
                'hanya_sedang_cuti' => '1',
            ]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $mhsSi2024->id);

        // Filter tabel utama berdasarkan Prodi dan Angkatan
        $responTabel = $this->actingAs($adminFak)
            ->get(route('dasbor.cuti-akademik', [
                'prodi_id' => $prodiSi->id,
                'angkatan' => '2024',
            ]))
            ->assertOk()
            ->assertSee('Candra Sistem')
            ->assertSee('Sistem Informasi');

        $daftarTersaring = $responTabel->viewData('daftar');
        $this->assertSame([$mhsSi2024->id], $daftarTersaring->pluck('user_id')->all());
    }

    public function test_nilai_bawaan_semester_dan_tahun_mengikuti_periode_akademik_aktif(): void
    {
        PeriodeAkademik::query()->update(['is_active' => false]);
        PeriodeAkademik::create([
            'nama' => 'Genap 2027/2028',
            'tahun_mulai' => 2027,
            'tahun_selesai' => 2028,
            'semester' => 'Genap',
            'tanggal_mulai' => '2028-02-01',
            'tanggal_selesai' => '2028-07-31',
            'is_active' => true,
        ]);

        $dekan = $this->buatPenggunaPeran(PeranKode::Dekan, 'Dekan Periode');

        $this->actingAs($dekan)
            ->get(route('dasbor.cuti-akademik'))
            ->assertOk()
            ->assertSee('Genap 2027/2028')
            ->assertViewHas('semesterDefault', 'Genap')
            ->assertViewHas('tahunMulaiDefault', '2027')
            ->assertViewHas('tahunAktifDefault', '2028');
    }

    #[TestWith(['Ganjil', '2026', 1, 'Genap', '2026/2027'])]
    #[TestWith(['Ganjil', '2026', 2, 'Ganjil', '2027/2028'])]
    #[TestWith(['Genap', '2026/2027', 1, 'Ganjil', '2027/2028'])]
    #[TestWith(['Genap', '2026/2027', 2, 'Genap', '2027/2028'])]
    public function test_kalkulasi_otomatis_tahun_akademik_aktif_kembali(
        string $semesterMulai,
        string $tahunMulai,
        int $durasi,
        string $semesterHarapan,
        string $tahunAktifHarapan,
    ): void {
        $hasil = app(CutiMahasiswaService::class)->hitungPerkiraanAktifKembali($semesterMulai, $tahunMulai, $durasi);

        $this->assertNotNull($hasil);
        $this->assertSame($semesterHarapan, $hasil['semester']);
        $this->assertSame($tahunAktifHarapan, $hasil['tahun_akademik']);
    }

    public function test_validasi_membatasi_durasi_cuti_satu_sampai_dua_semester_dan_format_tahun(): void
    {
        $adminFak = $this->buatPenggunaPeran(PeranKode::AdminFakultas, 'Admin Validasi');
        $mahasiswa = $this->buatPenggunaPeran(PeranKode::Mahasiswa, 'Eko Mahasiswa');

        $this->actingAs($adminFak)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2026/2027',
                'durasi_semester' => 3,
            ])
            ->assertSessionHasErrors([
                'durasi_semester' => 'Durasi cuti dibatasi 1 atau 2 semester.',
            ]);

        $this->actingAs($adminFak)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
                'semester_mulai' => 'Antara',
                'tahun_akademik_mulai' => '2026/2029',
                'durasi_semester' => 1,
            ])
            ->assertSessionHasErrors(['semester_mulai']);

        $this->actingAs($adminFak)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2026/2029',
                'durasi_semester' => 1,
            ])
            ->assertSessionHasErrors(['tahun_akademik_mulai']);
    }

    public function test_pencatatan_manual_aktif_kembali_menutup_cuti_berlangsung_dengan_normalisasi_tahun(): void
    {
        $dekan = $this->buatPenggunaPeran(PeranKode::Dekan, 'Dekan Aktifkan');
        $mahasiswa = $this->buatPenggunaPeran(PeranKode::Mahasiswa, 'Farah Mahasiswa');

        $cutiAwal = CutiMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
            'dicatat_oleh' => $dekan->id,
            'dimulai_pada' => now()->subMonth(),
        ]);

        $this->actingAs($dekan)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
                'tahun_akademik_aktif' => '2027',
                'alasan' => 'Sudah melunasi SPP daftar ulang',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('cuti_mahasiswa', [
            'id' => $cutiAwal->id,
            'status' => CutiMahasiswa::STATUS_SELESAI,
            'tahun_akademik_aktif' => '2027/2028',
        ]);

        $this->assertDatabaseHas('cuti_mahasiswa', [
            'user_id' => $mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
            'status' => CutiMahasiswa::STATUS_SELESAI,
            'tahun_akademik_aktif' => '2027/2028',
        ]);

        $this->assertFalse(app(CutiMahasiswaService::class)->sedangCuti($mahasiswa));
    }

    public function test_tautan_nomor_tiket_pengajuan_menyesuaikan_peran_aktif(): void
    {
        $dekan = $this->buatPenggunaPeran(PeranKode::Dekan, 'Dekan Tautan');
        $wadek = $this->buatPenggunaPeran(PeranKode::WakilDekan, 'Wadek Tautan');
        $adminFak = $this->buatPenggunaPeran(PeranKode::AdminFakultas, 'Admin Tautan');
        $mahasiswa = $this->buatPenggunaPeran(PeranKode::Mahasiswa, 'Gita Mahasiswa');

        $layanan = Layanan::factory()->create([
            'kode' => '10',
            'slug' => 'cuti-akademik',
            'nama' => 'Permohonan Cuti Akademik',
        ]);

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layanan->id,
            'nomor_tiket' => 'FRS-CUTI-2026-0001',
        ]);

        CutiMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'pengajuan_id' => $pengajuan->id,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
            'dimulai_pada' => now(),
        ]);

        $this->actingAs($dekan)
            ->get(route('dasbor.cuti-akademik'))
            ->assertOk()
            ->assertSee(route('dasbor.dekan.persetujuan.show', $pengajuan->id), false);

        $this->actingAs($wadek)
            ->get(route('dasbor.cuti-akademik'))
            ->assertOk()
            ->assertSee(route('dasbor.wakil-dekan.persetujuan.show', $pengajuan->id), false);

        $this->actingAs($adminFak)
            ->get(route('dasbor.cuti-akademik'))
            ->assertOk()
            ->assertSee(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id), false);
    }

    public function test_mahasiswa_yang_sudah_diverifikasi_cuti_tidak_dapat_dicutikan_ganda_oleh_peran_manapun(): void
    {
        $superAdmin = $this->buatPenggunaPeran(PeranKode::SuperAdmin, 'Super Admin Cegah Ganda');
        $adminFak = $this->buatPenggunaPeran(PeranKode::AdminFakultas, 'Admin Fakultas Cegah Ganda');
        $dekan = $this->buatPenggunaPeran(PeranKode::Dekan, 'Dekan Cegah Ganda');
        $mahasiswa = $this->buatPenggunaPeran(PeranKode::Mahasiswa, 'Saputra Budiman');

        $layananCuti = Layanan::factory()->create([
            'kode' => '10',
            'slug' => 'cuti-akademik',
            'nama' => 'Permohonan Cuti Akademik',
        ]);

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layananCuti->id,
            'nomor_tiket' => 'FRS-2026-000006',
            'status' => StatusPengajuan::Diterbitkan,
        ]);

        CutiMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'pengajuan_id' => $pengajuan->id,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
            'tahun_akademik_aktif' => '2026/2027',
            'dicatat_oleh' => $superAdmin->id,
            'dimulai_pada' => now()->subDay(),
        ]);

        // Super Admin, Admin Fakultas, dan Dekan semua ditolak saat mencoba mencutikan ulang (baik Cuti Mandiri maupun Dicutikan Kampus)
        foreach ([
            [$superAdmin, CutiMahasiswa::JENIS_CUTI_MANDIRI],
            [$adminFak, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS],
            [$dekan, CutiMahasiswa::JENIS_CUTI_MANDIRI],
            [$dekan, CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS],
        ] as [$petugas, $jenisCoba]) {
            $this->actingAs($petugas)
                ->post(route('dasbor.cuti-akademik.store'), [
                    'user_id' => $mahasiswa->id,
                    'jenis' => $jenisCoba,
                    'semester_mulai' => 'Ganjil',
                    'tahun_akademik_mulai' => '2026/2027',
                    'durasi_semester' => 1,
                    'alasan' => 'Percobaan cuti ganda',
                ])
                ->assertSessionHasErrors('user_id');
        }

        $this->assertSame(
            1,
            CutiMahasiswa::query()
                ->where('user_id', $mahasiswa->id)
                ->where('status', CutiMahasiswa::STATUS_BERLANGSUNG)
                ->count()
        );

        // Opsi mahasiswa yang sedang cuti ditandai nonaktif (disabled) pada mode cuti baru
        $this->actingAs($adminFak)
            ->get(route('dasbor.cuti-akademik'))
            ->assertOk()
            ->assertSee('Tidak Dapat Dicutikan Lagi')
            ->assertSee('disabled', false);
    }

    public function test_mahasiswa_sedang_cuti_tidak_dapat_disetujui_pengajuan_cuti_kedua_dan_bisa_cuti_lagi_setelah_aktif_kembali(): void
    {
        $adminFak = $this->buatPenggunaPeran(PeranKode::AdminFakultas, 'Admin Transisi');
        $dekan = $this->buatPenggunaPeran(PeranKode::Dekan, 'Dekan Transisi');
        $mahasiswa = $this->buatPenggunaPeran(PeranKode::Mahasiswa, 'Hendra Mahasiswa');

        $layananCuti = Layanan::factory()->create([
            'kode' => '10',
            'slug' => 'cuti-akademik',
            'nama' => 'Permohonan Cuti Akademik',
        ]);

        // Mahasiswa sudah dicutikan 1 semester (berlangsung)
        CutiMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
            'tahun_akademik_aktif' => '2026/2027',
            'dicatat_oleh' => $adminFak->id,
            'dimulai_pada' => now()->subWeek(),
        ]);

        $pengajuanKedua = Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layananCuti->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'data_form' => [
                    'semester_mulai' => 'Ganjil',
                    'tahun_akademik_mulai' => '2026/2027',
                    'durasi_semester' => '1 Semester',
                ],
            ],
        ]);

        // Persetujuan pengajuan cuti kedua harus ditolak selama cuti sebelumnya masih berlangsung
        $tertolak = false;
        try {
            app(TransisiStatusService::class)->setujui($pengajuanKedua, $dekan, 'Coba setujui ganda');
        } catch (ValidationException $e) {
            $tertolak = array_key_exists('status', $e->errors());
        }
        $this->assertTrue($tertolak, 'Persetujuan cuti kedua seharusnya ditolak selama cuti sebelumnya masih berlangsung.');

        // Pengajuan duplikat ditolak, lalu mahasiswa dicatat Aktif Akademik Kembali
        $pengajuanKedua->update(['status' => StatusPengajuan::Ditolak]);

        // Setelah dicatat Aktif Akademik Kembali, mahasiswa boleh cuti 1 semester lagi (total 2 semester)
        $this->actingAs($adminFak)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
                'tahun_akademik_aktif' => '2026/2027',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->actingAs($adminFak)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
                'semester_mulai' => 'Genap',
                'tahun_akademik_mulai' => '2026/2027',
                'durasi_semester' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        // Setelah diaktifkan lagi, kuota 2 semester sudah habis sehingga Cuti Mandiri ke-3 ditolak
        $this->actingAs($adminFak)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_AKTIF_KEMBALI,
                'tahun_akademik_aktif' => '2027/2028',
            ])
            ->assertRedirect();

        $this->actingAs($adminFak)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2027/2028',
                'durasi_semester' => 1,
            ])
            ->assertSessionHasErrors('durasi_semester');
    }

    public function test_pengajuan_cuti_terverifikasi_yang_belum_tersinkron_tetap_memblokir_cuti_ganda(): void
    {
        $adminFak = $this->buatPenggunaPeran(PeranKode::AdminFakultas, 'Admin Sinkron');
        $mahasiswa = $this->buatPenggunaPeran(PeranKode::Mahasiswa, 'Indah Mahasiswa');

        $layananCuti = Layanan::factory()->create([
            'kode' => '10',
            'slug' => 'cuti-akademik',
            'nama' => 'Permohonan Cuti Akademik',
        ]);

        Pengajuan::factory()->create([
            'user_id' => $mahasiswa->id,
            'layanan_id' => $layananCuti->id,
            'nomor_tiket' => 'FRS-2026-000099',
            'status' => StatusPengajuan::Diterbitkan,
        ]);

        $this->actingAs($adminFak)
            ->post(route('dasbor.cuti-akademik.store'), [
                'user_id' => $mahasiswa->id,
                'jenis' => CutiMahasiswa::JENIS_DICUTIKAN_KAMPUS,
                'semester_mulai' => 'Ganjil',
                'tahun_akademik_mulai' => '2026/2027',
                'durasi_semester' => 1,
            ])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('cuti_mahasiswa', 0);
    }
}
