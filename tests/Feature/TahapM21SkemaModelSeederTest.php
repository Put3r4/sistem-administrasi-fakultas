<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\JenisRuangan;
use App\Enums\PeranKode;
use App\Enums\StatusRelasi;
use App\Models\AuditLog;
use App\Models\FasilitasRuangan;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\KategoriInventaris;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\Ruangan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TahapM21SkemaModelSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Uji seeder berjalan idempoten dan menghasilkan data sesuai spesifikasi.
     */
    public function test_seeder_menghasilkan_data_lengkap_dan_idempoten(): void
    {
        // Jalankan seeder pertama kali
        $this->seed(DatabaseSeeder::class);

        // 1. Verifikasi 4 Program Studi Resmi FRS UTS
        $this->assertSame(4, Prodi::count());
        $this->assertEqualsCanonicalizing(
            ['IF', 'TE', 'TM', 'TI'],
            Prodi::pluck('kode')->all()
        );

        // 2. Verifikasi 6 Ruangan Fakultas (3 inti + Integrated Lab & sub-ruang) & Cakupan Lab
        $this->assertSame(6, Ruangan::count());
        $ruanganLabDasar = Ruangan::where('nama', 'Laboratorium Dasar')->first();
        $ruanganLabLanjut = Ruangan::where('nama', 'Laboratorium Lanjut')->first();
        $ruanganSeminar = Ruangan::where('nama', 'Seminar Fakultas')->first();

        $this->assertNotNull($ruanganLabDasar);
        $this->assertSame(JenisRuangan::Laboratorium, $ruanganLabDasar->jenis);
        $this->assertSame(4, $ruanganLabDasar->prodis()->count());
        $this->assertNotNull($ruanganLabLanjut);
        $this->assertSame(JenisRuangan::Laboratorium, $ruanganLabLanjut->jenis);
        $this->assertSame(4, $ruanganLabLanjut->prodis()->count());
        $this->assertNotNull($ruanganSeminar);
        $this->assertSame(JenisRuangan::RuangSeminar, $ruanganSeminar->jenis);
        $this->assertSame(0, $ruanganSeminar->prodis()->count());

        // 3. Verifikasi 7 Kategori, 0 Inventaris Awal Kosong & 40 Aset Ruangan Resmi
        $this->assertSame(7, KategoriInventaris::count());
        $this->assertSame(0, Inventaris::count());
        $this->assertSame(40, FasilitasRuangan::count());

        // 4. Verifikasi Tepat 1 Akun Awal (Super Admin)
        $this->assertSame(1, User::count(), 'Seeder awal hanya menanamkan 1 akun Super Admin.');
        $superAdmin = User::where('email', 'superadmin@frs.test')->first();
        $this->assertNotNull($superAdmin);
        $this->assertNull($superAdmin->berlaku_hingga, 'Akun Super Admin tidak boleh memiliki batas masa berlaku.');
        $this->assertTrue($superAdmin->punyaPeran(PeranKode::SuperAdmin));
        $this->assertTrue($superAdmin->apakahAktif());

        // 5. Uji Idempotensi: Jalankan seeder kedua kali tanpa error atau duplikasi data
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(4, Prodi::count(), 'Jumlah prodi bertambah setelah seeder dijalankan ulang.');
        $this->assertSame(6, Ruangan::count(), 'Jumlah ruangan bertambah setelah seeder dijalankan ulang.');
        $this->assertSame(7, KategoriInventaris::count(), 'Jumlah kategori inventaris bertambah setelah seeder ulang.');
        $this->assertSame(0, Inventaris::count(), 'Jumlah inventaris bertambah setelah seeder ulang.');
        $this->assertSame(40, FasilitasRuangan::count(), 'Jumlah fasilitas ruangan bertambah setelah seeder ulang.');
        $this->assertSame(1, User::count(), 'Jumlah user bertambah setelah seeder ulang.');
    }

    /**
     * Uji aturan aplikasi: hanya boleh satu jabatan aktif per jenis per program studi.
     */
    public function test_aturan_hanya_satu_jabatan_aktif_per_jenis_per_prodi(): void
    {
        $this->seed(DatabaseSeeder::class);

        $prodiIf = Prodi::where('kode', 'IF')->firstOrFail();

        // Dosen 1: Kepala Lab aktif
        $kalabIf = User::factory()->denganPeran(PeranKode::Dosen)->create();
        JabatanDosen::create([
            'dosen_id' => $kalabIf->id,
            'prodi_id' => $prodiIf->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Laboratorium Dasar',
            'mulai' => now()->subYear()->toDateString(),
            'berakhir' => null,
        ]);
        $this->assertTrue($kalabIf->punyaJabatan(JenisJabatan::KepalaLab, $prodiIf));

        // Buat dosen baru
        $dosenBaru = User::factory()->denganPeran(PeranKode::Dosen)->create();

        // Percobaan menambahkan Kepala Lab aktif kedua untuk prodi IF harus gagal
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('hanya boleh ada satu jabatan');

        JabatanDosen::create([
            'dosen_id' => $dosenBaru->id,
            'prodi_id' => $prodiIf->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Lab IF Cabang',
            'mulai' => now()->toDateString(),
            'berakhir' => null, // Aktif
        ]);
    }

    /**
     * Uji bahwa jabatan baru dapat diaktifkan setelah jabatan lama diakhiri.
     */
    public function test_jabatan_baru_dapat_aktif_setelah_jabatan_lama_berakhir(): void
    {
        $this->seed(DatabaseSeeder::class);

        $prodiTe = Prodi::where('kode', 'TE')->firstOrFail();
        $kalabLama = User::factory()->denganPeran(PeranKode::Dosen)->create();
        $jabatanLama = JabatanDosen::create([
            'dosen_id' => $kalabLama->id,
            'prodi_id' => $prodiTe->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Laboratorium Elektro Lama',
            'mulai' => now()->subYear()->toDateString(),
            'berakhir' => null,
        ]);

        // Akhiri masa jabatan lama
        $jabatanLama->update(['berakhir' => now()->subDay()->toDateString()]);

        // Sekarang buat dosen baru sebagai kalab baru
        $dosenBaru = User::factory()->denganPeran(PeranKode::Dosen)->create();
        $jabatanBaru = JabatanDosen::create([
            'dosen_id' => $dosenBaru->id,
            'prodi_id' => $prodiTe->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Laboratorium Elektro Baru',
            'mulai' => now()->toDateString(),
            'berakhir' => null,
        ]);

        $this->assertDatabaseHas('jabatan_dosen', [
            'id' => $jabatanBaru->id,
            'dosen_id' => $dosenBaru->id,
            'prodi_id' => $prodiTe->id,
        ]);
        $this->assertTrue($dosenBaru->punyaJabatan(JenisJabatan::KepalaLab, $prodiTe));
    }

    /**
     * Uji satu dosen boleh memegang lebih dari satu jabatan sekaligus (misal Kaprodi dan Kepala Lab).
     */
    public function test_satu_dosen_boleh_memegang_beberapa_jabatan_berbeda(): void
    {
        $this->seed(DatabaseSeeder::class);

        $prodiTm = Prodi::where('kode', 'TM')->firstOrFail();
        $kalabMesin = User::factory()->denganPeran(PeranKode::Dosen)->create();
        JabatanDosen::create([
            'dosen_id' => $kalabMesin->id,
            'prodi_id' => $prodiTm->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Laboratorium Mesin',
            'mulai' => now()->subYear()->toDateString(),
            'berakhir' => null,
        ]);

        // Tambahkan jabatan Kaprodi untuk dosen yang sama pada prodi yang sama
        $jabatanKaprodi = JabatanDosen::create([
            'dosen_id' => $kalabMesin->id,
            'prodi_id' => $prodiTm->id,
            'jenis' => JenisJabatan::Kaprodi,
            'mulai' => now()->toDateString(),
            'berakhir' => null,
        ]);

        $this->assertDatabaseHas('jabatan_dosen', ['id' => $jabatanKaprodi->id]);
        $this->assertTrue($kalabMesin->punyaJabatan(JenisJabatan::KepalaLab, $prodiTm));
        $this->assertTrue($kalabMesin->punyaJabatan(JenisJabatan::Kaprodi, $prodiTm));
        $this->assertSame(2, $kalabMesin->jabatanAktif()->count());
    }

    /**
     * Uji aturan relasi akademik: per mahasiswa hanya satu relasi aktif per jenis.
     */
    public function test_aturan_hanya_satu_relasi_akademik_aktif_per_jenis_per_mahasiswa(): void
    {
        $mahasiswa = User::factory()->denganPeran(PeranKode::Mahasiswa)->create();
        $dosen1 = User::factory()->denganPeran(PeranKode::Dosen)->create();
        $dosen2 = User::factory()->denganPeran(PeranKode::Dosen)->create();

        // Relasi PA pertama dikonfirmasi dan aktif
        RelasiAkademik::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen1->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::Dikonfirmasi,
            'dikonfirmasi_pada' => now(),
            'mulai' => now()->toDateString(),
            'berakhir' => null,
        ]);

        // Percobaan relasi PA aktif kedua untuk mahasiswa yang sama harus ditolak
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('hanya boleh memiliki satu relasi aktif');

        RelasiAkademik::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen2->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::Dikonfirmasi,
            'dikonfirmasi_pada' => now(),
            'mulai' => now()->toDateString(),
            'berakhir' => null,
        ]);
    }

    /**
     * Uji aturan inventaris: jumlah tersedia tidak boleh melebihi total.
     */
    public function test_inventaris_tersedia_tidak_boleh_lebih_besar_dari_total(): void
    {
        $ruangan = Ruangan::factory()->create();
        $kategori = KategoriInventaris::factory()->create();

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('tersedia tidak boleh lebih besar dari total');

        Inventaris::create([
            'kode' => 'INV-TEST-ERR',
            'nama' => 'Monitor Uji',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $ruangan->id,
            'total' => 10,
            'tersedia' => 11, // Melebihi total
            'aktif' => true,
        ]);
    }

    /**
     * Uji bahwa tabel audit_log immutable (hanya boleh ditambah, tidak boleh diubah/dihapus).
     */
    public function test_audit_log_bersifat_immutable(): void
    {
        $log = AuditLog::catat(
            aksi: 'verifikasi_akun',
            objekTipe: 'User',
            objekId: '1',
            data: ['alasan' => 'Berkas lengkap']
        );

        $this->assertDatabaseHas('audit_log', ['id' => $log->id]);

        // Coba perbarui log
        try {
            $log->update(['aksi' => 'aksi_diubah']);
            $this->fail('Audit log seharusnya tidak dapat diubah.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }

        // Coba hapus log
        try {
            $log->delete();
            $this->fail('Audit log seharusnya tidak dapat dihapus.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('immutable', $e->getMessage());
        }
    }

    /**
     * Uji helper profil dan status akun pada model User.
     */
    public function test_helper_profil_dan_status_pengguna(): void
    {
        $prodi = Prodi::factory()->create();

        // 1. Dosen
        $dosen = User::factory()->denganPeran(PeranKode::Dosen)->create();
        $profilDosen = ProfilDosen::create([
            'user_id' => $dosen->id,
            'nidn' => '0812999901',
            'prodi_id' => $prodi->id,
            'gelar' => 'M.Kom.',
        ]);
        $this->assertInstanceOf(ProfilDosen::class, $dosen->profil());

        // 2. Mahasiswa
        $mahasiswa = User::factory()->denganPeran(PeranKode::Mahasiswa)->create();
        $profilMhs = ProfilMahasiswa::create([
            'user_id' => $mahasiswa->id,
            'nim' => '2301019999',
            'prodi_id' => $prodi->id,
            'angkatan' => '2023',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2005-01-01',
            'alamat' => 'Sumbawa Besar',
            'no_wa' => '081234567899',
        ]);
        $this->assertInstanceOf(ProfilMahasiswa::class, $mahasiswa->profil());

        // 3. Pejabat Dekan
        $dekan = User::factory()->denganPeran(PeranKode::Dekan)->create();
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'nip_nidn' => '198001012005011001',
            'jabatan_struktural' => 'Dekan Fakultas',
            'no_wa' => '081298765432',
        ]);
        $this->assertInstanceOf(ProfilPejabat::class, $dekan->profil());

        // 4. Status Akun & Akses Aktif
        $this->assertTrue($dosen->aksesAktif());

        // Akun kedaluwarsa
        $userExpired = User::factory()->kedaluwarsa()->create();
        $this->assertTrue($userExpired->apakahKedaluwarsa());
        $this->assertFalse($userExpired->apakahAktif());
        $this->assertFalse($userExpired->aksesAktif());

        // Akun dianonimkan
        $dosen->update(['dianonimkan_pada' => now()]);
        $this->assertFalse($dosen->aksesAktif());
    }
}
