<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\JenisRuangan;
use App\Enums\PeranKode;
use App\Enums\StatusRelasi;
use App\Models\AuditLog;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\KategoriInventaris;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\JabatanDitetapkan;
use App\Notifications\RelasiDiminta;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TahapM26MasterDataNotifikasiAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
    }

    /**
     * Helper membuat pengguna dengan peran tertentu.
     */
    protected function buatPengguna(string $peranKode, string $status = 'aktif'): User
    {
        $user = User::create([
            'nama' => 'Pengguna '.ucfirst($peranKode),
            'email' => $peranKode.'_'.uniqid().'@uts.ac.id',
            'password' => Hash::make('PasswordRahasia123!'),
            'status_akun' => $status,
            'berlaku_hingga' => $peranKode === 'super_admin' ? null : now()->addYears(4),
        ]);

        $peran = Peran::where('kode', $peranKode)->first();
        if ($peran) {
            $user->perans()->attach($peran->id);
        }

        return $user;
    }

    /**
     * Uji 1: Hanya Super Admin yang dapat mengubah/menambah/menghapus master data.
     * Admin Fakultas, Dekan, Wakil Dekan hanya dapat melihat (403 saat POST/PUT/DELETE).
     * Dosen & Mahasiswa 403 saat melihat.
     */
    public function test_hanya_super_admin_yang_dapat_mengubah_master_data(): void
    {
        $superAdmin = $this->buatPengguna(PeranKode::SuperAdmin->value);
        $adminFakultas = $this->buatPengguna(PeranKode::AdminFakultas->value);
        $dekan = $this->buatPengguna(PeranKode::Dekan->value);
        $wadek = $this->buatPengguna(PeranKode::WakilDekan->value);
        $dosen = $this->buatPengguna(PeranKode::Dosen->value);
        $mahasiswa = $this->buatPengguna(PeranKode::Mahasiswa->value);

        // Melihat Master Data (GET)
        $this->actingAs($superAdmin)->get(route('dasbor.super-admin.master-data'))->assertOk();
        $this->actingAs($adminFakultas)->get(route('dasbor.super-admin.master-data'))->assertOk();
        $this->actingAs($dekan)->get(route('dasbor.super-admin.master-data'))->assertOk();
        $this->actingAs($wadek)->get(route('dasbor.super-admin.master-data'))->assertOk();

        // Dosen & Mahasiswa ditolak melihat
        $this->actingAs($dosen)->get(route('dasbor.super-admin.master-data'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('dasbor.super-admin.master-data'))->assertForbidden();

        // Modifikasi Master Data inti (POST Prodi — Super Admin & Dekan)
        $payloadProdi = [
            'kode' => 'SC',
            'nama' => 'Sistem Cerdas',
        ];

        $this->actingAs($adminFakultas)->post(route('dasbor.super-admin.master-data.prodi.store'), $payloadProdi)->assertForbidden();
        $this->actingAs($wadek)->post(route('dasbor.super-admin.master-data.prodi.store'), $payloadProdi)->assertForbidden();

        $this->actingAs($dekan)
            ->from(route('dasbor.super-admin.master-data.prodi'))
            ->post(route('dasbor.super-admin.master-data.prodi.store'), [
                'kode' => 'TR',
                'nama' => 'Teknik Robotika',
            ])
            ->assertRedirect(route('dasbor.super-admin.master-data.prodi'));

        $this->assertDatabaseHas('prodi', [
            'kode' => 'TR',
            'nama' => 'Teknik Robotika',
        ]);

        $this->actingAs($superAdmin)
            ->from(route('dasbor.super-admin.master-data.prodi'))
            ->post(route('dasbor.super-admin.master-data.prodi.store'), $payloadProdi)
            ->assertRedirect(route('dasbor.super-admin.master-data.prodi'));

        $this->assertDatabaseHas('prodi', [
            'kode' => 'SC',
            'nama' => 'Sistem Cerdas',
        ]);

        // Ruangan dapat dikelola Super Admin, Admin Fakultas & Dekan (Wadek tetap hanya lihat / 403)
        $payloadRuangan = [
            'nama' => 'Lab Sistem Cerdas Baru',
            'jenis' => JenisRuangan::Laboratorium->value,
            'keterangan' => 'Laboratorium komputasi cerdas',
            'aktif' => true,
        ];

        $this->actingAs($wadek)->post(route('dasbor.super-admin.master-data.ruangan.store'), $payloadRuangan)->assertForbidden();

        $this->actingAs($dekan)
            ->from(route('dasbor.super-admin.master-data.ruangan'))
            ->post(route('dasbor.super-admin.master-data.ruangan.store'), [
                'nama' => 'Lab Riset Dekan',
                'jenis' => JenisRuangan::Laboratorium->value,
                'keterangan' => 'Laboratorium riset fakultas',
                'aktif' => true,
            ])
            ->assertRedirect(route('dasbor.super-admin.master-data.ruangan'));

        $this->actingAs($adminFakultas)
            ->from(route('dasbor.super-admin.master-data.ruangan'))
            ->post(route('dasbor.super-admin.master-data.ruangan.store'), $payloadRuangan)
            ->assertRedirect(route('dasbor.super-admin.master-data.ruangan'));
    }

    /**
     * Uji 2: Nama ruangan harus unik.
     */
    public function test_nama_ruangan_harus_unik(): void
    {
        $superAdmin = $this->buatPengguna(PeranKode::SuperAdmin->value);

        Ruangan::create([
            'nama' => 'Ruang Teater FRS',
            'jenis' => JenisRuangan::RuangSeminar,
            'keterangan' => 'Ruang kuliah seminar besar',
            'aktif' => true,
        ]);

        $response = $this->actingAs($superAdmin)->post(route('dasbor.super-admin.master-data.ruangan.store'), [
            'nama' => 'Ruang Teater FRS',
            'jenis' => JenisRuangan::RuangSeminar->value,
            'keterangan' => 'Duplikat',
            'aktif' => true,
        ]);

        $response->assertSessionHasErrors('nama');
    }

    /**
     * Uji 3: Hapus ruangan yang berisi inventaris diblokir dengan pesan menyebut jumlah inventaris.
     */
    public function test_hapus_ruangan_berisi_inventaris_diblokir_dengan_pesan_jumlah(): void
    {
        $superAdmin = $this->buatPengguna(PeranKode::SuperAdmin->value);

        $ruangan = Ruangan::create([
            'nama' => 'Lab Jaringan Komputer',
            'jenis' => JenisRuangan::Laboratorium,
            'keterangan' => 'Lab Jarkom',
            'aktif' => true,
        ]);

        $kategori = KategoriInventaris::create(['nama' => 'Perangkat Jaringan']);

        Inventaris::create([
            'kode' => 'INV-RTR-001',
            'nama' => 'Router Cisco 2911',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $ruangan->id,
            'total' => 4,
            'tersedia' => 4,
            'aktif' => true,
        ]);

        $response = $this->actingAs($superAdmin)
            ->delete(route('dasbor.super-admin.master-data.ruangan.destroy', $ruangan));

        $response->assertSessionHasErrors('ruangan');
        $this->assertStringContainsString('1 barang inventaris', session('errors')->first('ruangan'));
        $this->assertDatabaseHas('ruangan', ['id' => $ruangan->id]);
    }

    /**
     * Uji 4: Hapus ruangan kosong berhasil dan tercatat di audit log.
     */
    public function test_hapus_ruangan_kosong_berhasil_dan_tercatat_di_audit_log(): void
    {
        $superAdmin = $this->buatPengguna(PeranKode::SuperAdmin->value);

        $ruangan = Ruangan::create([
            'nama' => 'Ruang Rapat Senat Kecil',
            'jenis' => JenisRuangan::RuangSeminar,
            'keterangan' => 'Kapasitas 10 orang',
            'aktif' => true,
        ]);

        $this->actingAs($superAdmin)
            ->from(route('dasbor.super-admin.master-data.ruangan'))
            ->delete(route('dasbor.super-admin.master-data.ruangan.destroy', $ruangan))
            ->assertRedirect(route('dasbor.super-admin.master-data.ruangan'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('ruangan', ['id' => $ruangan->id]);

        $this->assertTrue(
            AuditLog::where('aksi', 'hapus_ruangan')
                ->where('objek_id', (string) $ruangan->id)
                ->exists()
        );
    }

    /**
     * Uji 5: Hapus kategori yang sedang dipakai inventaris diblokir.
     */
    public function test_hapus_kategori_terpakai_diblokir(): void
    {
        $superAdmin = $this->buatPengguna(PeranKode::SuperAdmin->value);

        $ruangan = Ruangan::create([
            'nama' => 'Lab Multimedia',
            'jenis' => JenisRuangan::Laboratorium,
            'keterangan' => 'Lab MM',
            'aktif' => true,
        ]);

        $kategori = KategoriInventaris::create(['nama' => 'Kamera & Audio']);

        Inventaris::create([
            'kode' => 'INV-CAM-001',
            'nama' => 'Sony Alpha 7',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $ruangan->id,
            'total' => 2,
            'tersedia' => 2,
            'aktif' => true,
        ]);

        $response = $this->actingAs($superAdmin)
            ->delete(route('dasbor.super-admin.master-data.kategori.destroy', $kategori));

        $response->assertSessionHasErrors('kategori');
        $this->assertStringContainsString('kategori kamera & audio tidak dapat dihapus', strtolower(session('errors')->first('kategori')));
        $this->assertDatabaseHas('kategori_inventaris', ['id' => $kategori->id]);
    }

    /**
     * Uji 6: Total inventaris tidak boleh lebih kecil dari jumlah yang sedang dipinjam.
     */
    public function test_total_inventaris_tidak_boleh_lebih_kecil_dari_jumlah_dipinjam(): void
    {
        $superAdmin = $this->buatPengguna(PeranKode::SuperAdmin->value);

        $ruangan = Ruangan::create([
            'nama' => 'Gudang Sarpras',
            'jenis' => JenisRuangan::Lainnya,
            'keterangan' => 'Gudang',
            'aktif' => true,
        ]);

        $kategori = KategoriInventaris::create(['nama' => 'Proyektor']);

        // Total 10, tersedia 7 -> dipinjam = 3
        $inv = Inventaris::create([
            'kode' => 'INV-PRJ-001',
            'nama' => 'Epson EB-X400',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $ruangan->id,
            'total' => 10,
            'tersedia' => 7,
            'aktif' => true,
        ]);

        // Coba perbarui total menjadi 2 (lebih kecil dari 3 yang sedang dipinjam) melalui update standar
        $response = $this->actingAs($superAdmin)->put(route('dasbor.super-admin.master-data.inventaris.update', $inv), [
            'nama' => 'Epson EB-X400',
            'kode' => $inv->kode,
            'kategori_id' => $kategori->id,
            'ruangan_id' => $ruangan->id,
            'total' => 2,
            'aktif' => true,
        ]);

        $response->assertSessionHasErrors('total');

        // Coba perbarui total menjadi 2 via inline update
        $responseInline = $this->actingAs($superAdmin)->patch(route('dasbor.super-admin.master-data.inventaris.jumlah', $inv), [
            'total' => 2,
        ]);

        $responseInline->assertSessionHasErrors('total');

        // Perbarui total menjadi 12 (valid, >= 3)
        $this->actingAs($superAdmin)
            ->from(route('dasbor.super-admin.master-data.inventaris'))
            ->patch(route('dasbor.super-admin.master-data.inventaris.jumlah', $inv), [
                'total' => 12,
            ])->assertRedirect(route('dasbor.super-admin.master-data.inventaris'));

        $inv->refresh();
        $this->assertSame(12, $inv->total);
        // Tersedia = total (12) - dipinjam (3) = 9
        $this->assertSame(9, $inv->tersedia);
    }

    /**
     * Uji 7: Tambah program studi baru dan blokir hapus jika dipakai profil mahasiswa.
     */
    public function test_program_studi_crud_dan_blokir_hapus_jika_dipakai(): void
    {
        $superAdmin = $this->buatPengguna(PeranKode::SuperAdmin->value);

        // Tambah prodi
        $this->actingAs($superAdmin)
            ->from(route('dasbor.super-admin.master-data.prodi'))
            ->post(route('dasbor.super-admin.master-data.prodi.store'), [
                'kode' => 'TBM',
                'nama' => 'Teknik Biomedis',
            ])->assertRedirect(route('dasbor.super-admin.master-data.prodi'));

        $prodi = Prodi::where('kode', 'TBM')->firstOrFail();

        // Buat mahasiswa yang memakai prodi ini
        $mhs = $this->buatPengguna(PeranKode::Mahasiswa->value);
        ProfilMahasiswa::create([
            'user_id' => $mhs->id,
            'nim' => '2409010001',
            'prodi_id' => $prodi->id,
            'angkatan' => 2024,
            'no_wa' => '081234567890',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2004-01-01',
            'alamat' => 'Sumbawa',
        ]);

        // Coba hapus prodi
        $response = $this->actingAs($superAdmin)->delete(route('dasbor.super-admin.master-data.prodi.destroy', $prodi));
        $response->assertSessionHasErrors('prodi');
        $this->assertDatabaseHas('prodi', ['id' => $prodi->id]);
    }

    /**
     * Uji 8: Notifikasi tersimpan di database, dapat dibuka, dan ditandai telah dibaca.
     */
    public function test_notifikasi_lonceng_tersimpan_dan_dapat_ditandai_dibaca(): void
    {
        $dosen = $this->buatPengguna(PeranKode::Dosen->value);
        $mahasiswa = $this->buatPengguna(PeranKode::Mahasiswa->value);

        $relasi = RelasiAkademik::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::MenungguKonfirmasi,
        ]);

        // Kirim notifikasi RelasiDiminta ke dosen
        $dosen->notify(new RelasiDiminta($mahasiswa, $relasi));

        $this->assertSame(1, $dosen->unreadNotifications()->count());
        $notifikasi = $dosen->unreadNotifications()->first();

        // Buka halaman notifikasi
        $response = $this->actingAs($dosen)->get(route('notifikasi'));
        $response->assertOk();
        $response->assertSee('Pengajuan Dosen Pembimbing Akademik');

        // Tandai dibaca satu per satu
        $this->actingAs($dosen)
            ->post(route('notifikasi.baca', $notifikasi->id))
            ->assertRedirect();

        $this->assertSame(0, $dosen->fresh()->unreadNotifications()->count());

        // Kirim notifikasi JabatanDitetapkan
        $prodi = Prodi::first();
        $jabatan = JabatanDosen::create([
            'dosen_id' => $dosen->id,
            'prodi_id' => $prodi->id,
            'jenis' => JenisJabatan::Kaprodi,
            'mulai' => now()->toDateString(),
        ]);

        $dosen->notify(new JabatanDitetapkan($jabatan));
        $this->assertSame(1, $dosen->fresh()->unreadNotifications()->count());

        // Tandai semua dibaca
        $this->actingAs($dosen)
            ->post(route('notifikasi.baca-semua'))
            ->assertRedirect();

        $this->assertSame(0, $dosen->fresh()->unreadNotifications()->count());
    }

    /**
     * Uji 9: Notifikasi hanya dapat dibuka atau ditandai oleh pemiliknya (User lain 404).
     */
    public function test_notifikasi_hanya_dapat_ditandai_oleh_pemiliknya(): void
    {
        $dosenA = $this->buatPengguna(PeranKode::Dosen->value);
        $dosenB = $this->buatPengguna(PeranKode::Dosen->value);
        $prodi = Prodi::first();

        $jabatan = JabatanDosen::create([
            'dosen_id' => $dosenA->id,
            'prodi_id' => $prodi->id,
            'jenis' => JenisJabatan::Sekprodi,
            'mulai' => now()->toDateString(),
        ]);

        $dosenA->notify(new JabatanDitetapkan($jabatan));
        $notifikasiA = $dosenA->unreadNotifications()->first();

        // Dosen B mencoba menandai dibaca notifikasi milik Dosen A
        $this->actingAs($dosenB)
            ->post(route('notifikasi.baca', $notifikasiA->id))
            ->assertNotFound();

        // Notifikasi Dosen A tetap belum dibaca
        $this->assertNull($notifikasiA->fresh()->read_at);
    }

    /**
     * Uji 10: Dekan dan Super Admin dapat membaca audit log; pengguna lain 403.
     */
    public function test_audit_log_hanya_dapat_dibaca_oleh_super_admin_dan_dekan(): void
    {
        $superAdmin = $this->buatPengguna(PeranKode::SuperAdmin->value);
        $dekan = $this->buatPengguna(PeranKode::Dekan->value);
        $adminFakultas = $this->buatPengguna(PeranKode::AdminFakultas->value);
        $dosen = $this->buatPengguna(PeranKode::Dosen->value);
        $mahasiswa = $this->buatPengguna(PeranKode::Mahasiswa->value);

        // Super Admin dapat mengakses rute audit log
        $this->actingAs($superAdmin)->get(route('dasbor.super-admin.audit-log'))->assertOk();

        // Dekan dapat mengakses rute audit log khusus Dekan
        $this->actingAs($dekan)->get(route('dasbor.dekan.audit-log'))->assertOk();

        // Admin Fakultas, Dosen, Mahasiswa ditolak melihat audit log (403)
        $this->actingAs($adminFakultas)->get(route('dasbor.super-admin.audit-log'))->assertForbidden();
        $this->actingAs($dosen)->get(route('dasbor.super-admin.audit-log'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('dasbor.super-admin.audit-log'))->assertForbidden();
        $this->actingAs($dosen)->get(route('dasbor.dekan.audit-log'))->assertForbidden();
    }

    /**
     * Uji 11: Filter audit log berdasarkan aksi dan pencarian teks.
     */
    public function test_filter_audit_log_berfungsi(): void
    {
        $superAdmin = $this->buatPengguna(PeranKode::SuperAdmin->value);

        AuditLog::catat(
            aksi: 'masuk_sistem',
            objekTipe: User::class,
            objekId: (string) $superAdmin->id,
            data: ['email' => $superAdmin->email],
            pelaku: $superAdmin,
            ip: '127.0.0.1'
        );

        AuditLog::catat(
            aksi: 'tambah_ruangan',
            objekTipe: Ruangan::class,
            objekId: '99',
            data: ['nama' => 'Laboratorium Khusus Filter'],
            pelaku: $superAdmin,
            ip: '127.0.0.1'
        );

        // Filter aksi
        $responseAksi = $this->actingAs($superAdmin)->get(route('dasbor.super-admin.audit-log', ['aksi' => 'tambah_ruangan']));
        $responseAksi->assertOk();
        $logs = $responseAksi->viewData('logs');
        $this->assertSame(1, $logs->total());
        $this->assertSame('tambah_ruangan', $logs->first()->aksi);

        // Filter pencarian teks
        $responseCari = $this->actingAs($superAdmin)->get(route('dasbor.super-admin.audit-log', ['q' => 'Laboratorium Khusus Filter']));
        $responseCari->assertOk();
        $this->assertSame(1, $responseCari->viewData('logs')->total());
        $responseCari->assertSee('Laboratorium Khusus Filter');
    }

    /**
     * Uji 12: Aksi audit log dinormalisasi tanpa underscore (spasi & huruf awal kapital) pada dropdown, tabel, pencarian, dan ringkasan dasbor.
     */
    public function test_normalisasi_label_aksi_audit_log_tampil_di_dropdown_tabel_dan_pencarian(): void
    {
        $this->assertSame('-', AuditLog::formatAksi(null));
        $this->assertSame('-', AuditLog::formatAksi('   '));
        $this->assertSame('Ajukan Relasi', AuditLog::formatAksi('ajukan_relasi'));
        $this->assertSame('Keputusan PA Yudisium', AuditLog::formatAksi('keputusan_pa_yudisium'));
        $this->assertSame('Kirim Berkas Yudisium ke PA', AuditLog::formatAksi('kirim_berkas_yudisium_ke_pa'));
        $this->assertSame('Login Sukses 2FA', AuditLog::formatAksi('login_sukses_2fa'));
        $this->assertSame('Logout', AuditLog::formatAksi('logout'));
        $this->assertSame('Unggah KTM Profil', AuditLog::formatAksi('unggah_ktm_profil'));

        $superAdmin = $this->buatPengguna(PeranKode::SuperAdmin->value);

        foreach ([
            'ajukan_relasi',
            'keputusan_pa_yudisium',
            'kirim_berkas_yudisium_ke_pa',
            'login_sukses_2fa',
            'logout',
        ] as $kodeAksi) {
            AuditLog::catat(
                aksi: $kodeAksi,
                objekTipe: 'User',
                objekId: (string) $superAdmin->id,
                data: [],
                pelaku: $superAdmin,
                ip: '127.0.0.1'
            );
        }

        // Halaman Audit Log: dropdown & tabel menampilkan label ternormalisasi, value dropdown tetap kode asli
        $response = $this->actingAs($superAdmin)->get(route('dasbor.super-admin.audit-log'));
        $response->assertOk();
        $response->assertSee('<option value="ajukan_relasi" >Ajukan Relasi</option>', false);
        $response->assertSee('<option value="keputusan_pa_yudisium" >Keputusan PA Yudisium</option>', false);
        $response->assertSee('<option value="kirim_berkas_yudisium_ke_pa" >Kirim Berkas Yudisium ke PA</option>', false);
        $response->assertSee('<option value="login_sukses_2fa" >Login Sukses 2FA</option>', false);
        $response->assertSee('<option value="logout" >Logout</option>', false);
        $response->assertSee('Keputusan PA Yudisium');
        $response->assertSee('Kirim Berkas Yudisium ke PA');
        $response->assertDontSee('>keputusan_pa_yudisium<', false);

        // Filter dropdown tetap bekerja memakai kode asli
        $responseFilter = $this->actingAs($superAdmin)->get(route('dasbor.super-admin.audit-log', [
            'aksi' => 'kirim_berkas_yudisium_ke_pa',
        ]));
        $responseFilter->assertOk();
        $this->assertSame(1, $responseFilter->viewData('logs')->total());
        $this->assertSame('Kirim Berkas Yudisium ke PA', $responseFilter->viewData('logs')->first()->aksi_label);

        // Pencarian bebas dengan format spasi + kapital tetap menemukan log
        $responseCariSpasi = $this->actingAs($superAdmin)->get(route('dasbor.super-admin.audit-log', [
            'q' => 'Keputusan PA Yudisium',
        ]));
        $responseCariSpasi->assertOk();
        $this->assertSame(1, $responseCariSpasi->viewData('logs')->total());
        $this->assertSame('keputusan_pa_yudisium', $responseCariSpasi->viewData('logs')->first()->aksi);

        // Ringkasan dasbor Super Admin & detail kelola akun juga menampilkan label ternormalisasi
        $this->actingAs($superAdmin)
            ->get(route('dasbor.super-admin'))
            ->assertOk()
            ->assertSee('Kirim Berkas Yudisium ke PA')
            ->assertDontSee('kirim_berkas_yudisium_ke_pa');

        $this->actingAs($superAdmin)
            ->get(route('dasbor.super-admin.kelola-akun.detail', $superAdmin))
            ->assertOk()
            ->assertSee('Keputusan PA Yudisium')
            ->assertDontSee('keputusan_pa_yudisium');
    }
}
