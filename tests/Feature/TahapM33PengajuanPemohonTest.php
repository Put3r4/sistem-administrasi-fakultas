<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\TipeKolom;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Notifications\PengajuanDiajukan;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TahapM33PengajuanPemohonTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $mahasiswa2;

    protected User $adminFakultas;

    protected Layanan $layanan09;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        // Mahasiswa aktif
        $this->mahasiswa = User::factory()->create([
            'name' => 'Ahmad Syahrul Ramadhan',
            'email' => 'ahmad@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '220101001',
            'angkatan' => '2024',
            'tempat_lahir' => 'Sumbawa',
            'tanggal_lahir' => '2004-05-10',
            'no_wa' => '081234567890',
        ]);

        // Mahasiswa 2 aktif
        $this->mahasiswa2 = User::factory()->create([
            'name' => 'Budi Pratama',
            'email' => 'budi@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa2->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa2->id,
            'nim' => '220101002',
            'angkatan' => '2024',
            'no_wa' => '081234567891',
        ]);

        // Admin Fakultas
        $this->adminFakultas = User::factory()->create([
            'name' => 'Staf Tata Usaha FRS',
            'email' => 'admin.frs@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();
    }

    public function test_katalog_layanan_menampilkan_data_live_dari_basis_data(): void
    {
        $response = $this->get(route('layanan'));

        $response->assertOk();
        $response->assertSee('Katalog 13 Layanan Administrasi Terpadu');
        $response->assertSee('Permohonan Aktif Kuliah');
        $response->assertSee('Dibuka');
        $response->assertSee('Ditutup');
    }

    public function test_simpan_draf_pengajuan_tanpa_nomor_tiket(): void
    {
        $response = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.draf', ['layanan' => $this->layanan09->slug]),
            [
                'keperluan' => 'Pendaftaran Beasiswa Unggulan Kemendikbud',
                'tujuan_surat' => 'Kementerian Pendidikan, Kebudayaan, Riset, dan Teknologi',
            ]
        );

        $response->assertRedirect();

        $this->assertDatabaseHas('pengajuan', [
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::Draf->value,
            'nomor_tiket' => null,
        ]);
    }

    public function test_alokasi_nomor_tiket_atomik_dan_berurutan_pada_pengajuan(): void
    {
        Notification::fake();

        // Pengajuan Pertama oleh Mahasiswa 1
        $res1 = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan09->slug]),
            [
                'keperluan' => 'Pendaftaran Beasiswa Bank Indonesia',
                'tujuan_surat' => 'Bank Indonesia Kantor Perwakilan NTB',
            ]
        );

        $pengajuan1 = Pengajuan::where('user_id', $this->mahasiswa->id)->first();
        $this->assertNotNull($pengajuan1);
        $this->assertSame('FRS-2026-000001', $pengajuan1->nomor_tiket);
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan1->status);

        // Pengajuan Kedua oleh Mahasiswa 2
        $res2 = $this->actingAs($this->mahasiswa2)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan09->slug]),
            [
                'keperluan' => 'Syarat Tunjangan Gaji Orang Tua PNS',
                'tujuan_surat' => 'BKPSDM Kabupaten Sumbawa',
            ]
        );

        $pengajuan2 = Pengajuan::where('user_id', $this->mahasiswa2->id)->first();
        $this->assertNotNull($pengajuan2);
        $this->assertSame('FRS-2026-000002', $pengajuan2->nomor_tiket);
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan2->status);

        // Pastikan audit log dan linimasa tercatat
        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $pengajuan1->id,
            'status_ke' => StatusPengajuan::Diajukan->value,
        ]);

        $this->assertDatabaseHas('audit_log', [
            'user_id' => $this->mahasiswa->id,
            'aksi' => 'pengajuan_diajukan',
        ]);

        Notification::assertSentTo($this->adminFakultas, PengajuanDiajukan::class);
    }

    public function test_snapshot_data_dibekukan_dan_tidak_berubah_saat_profil_mahasiswa_diubah(): void
    {
        $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan09->slug]),
            [
                'keperluan' => 'Keperluan Pembuatan Paspor Magang',
            ]
        );

        $pengajuan = Pengajuan::where('user_id', $this->mahasiswa->id)->firstOrFail();
        $this->assertSame('Ahmad Syahrul Ramadhan', $pengajuan->snapshot_data['pemohon']['nama']);
        $this->assertSame('220101001', $pengajuan->snapshot_data['pemohon']['nim']);
        $this->assertSame('V (Lima)', $pengajuan->snapshot_data['pemohon']['semester']);

        // Ubah profil mahasiswa setelah pengajuan terkirim
        $this->mahasiswa->name = 'Nama Baru Diubah';
        $this->mahasiswa->save();
        $this->mahasiswa->profilMahasiswa->update(['angkatan' => '2021']);

        // Muat ulang pengajuan dari basis data
        $pengajuanSegar = $pengajuan->fresh();

        // Snapshot data HARUS tetap data lama yang dibekukan saat submit
        $this->assertSame('Ahmad Syahrul Ramadhan', $pengajuanSegar->snapshot_data['pemohon']['nama']);
        $this->assertSame('V (Lima)', $pengajuanSegar->snapshot_data['pemohon']['semester']);
    }

    public function test_layanan_nonaktif_tidak_dapat_diajukan(): void
    {
        $layananNonaktif = Layanan::where('is_active', false)->firstOrFail();

        $response = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $layananNonaktif->slug]),
            ['alasan' => 'Ingin cuti satu semester']
        );

        $response->assertForbidden();
        $this->assertDatabaseMissing('pengajuan', [
            'layanan_id' => $layananNonaktif->id,
        ]);
    }

    public function test_akun_menunggu_verifikasi_atau_ditolak_tidak_dapat_mengajukan(): void
    {
        $akunMenunggu = User::factory()->create([
            'status_akun' => StatusAkun::Menunggu,
        ]);
        $akunMenunggu->tetapkanPeran(PeranKode::Mahasiswa);

        $response = $this->actingAs($akunMenunggu)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan09->slug]),
            ['keperluan' => 'Testing akun menunggu']
        );

        $response->assertRedirect(route('status-akun'));
        $this->assertDatabaseMissing('pengajuan', [
            'user_id' => $akunMenunggu->id,
        ]);
    }

    public function test_validasi_kolom_layanan_wajib_dan_tipe_data(): void
    {
        // 1. Gagal jika keperluan (kolom wajib) kosong
        $res1 = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan09->slug]),
            ['keperluan' => '']
        );
        $res1->assertSessionHasErrors('keperluan');

        // 2. Tambah kolom anggota kelompok ke Layanan 09 untuk menguji batas 2-5 orang
        $kolomKelompok = KolomLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'nama_kolom' => 'anggota_kelompok',
            'label' => 'Anggota Kelompok',
            'tipe_kolom' => TipeKolom::AnggotaKelompok,
            'urutan' => 8,
            'wajib' => true,
        ]);

        // Anggota hanya 1 orang (kurang dari 2) -> gagal
        $res2 = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan09->slug]),
            [
                'keperluan' => 'Uji Anggota Kelompok',
                'anggota_kelompok' => [
                    ['nama' => 'Ahmad', 'nim' => '220101001'],
                ],
            ]
        );
        $res2->assertSessionHasErrors('anggota_kelompok');

        // 3. Tambah kolom rentang tanggal
        KolomLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'nama_kolom' => 'jadwal_kegiatan',
            'label' => 'Jadwal Kegiatan',
            'tipe_kolom' => TipeKolom::RentangTanggal,
            'urutan' => 9,
            'wajib' => true,
        ]);

        // Tanggal selesai lebih awal dari tanggal mulai -> gagal
        $res3 = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan09->slug]),
            [
                'keperluan' => 'Uji Tanggal',
                'anggota_kelompok' => [
                    ['nama' => 'Ahmad', 'nim' => '220101001'],
                    ['nama' => 'Budi', 'nim' => '220101002'],
                ],
                'jadwal_kegiatan_mulai' => '2026-11-20',
                'jadwal_kegiatan_selesai' => '2026-11-15',
            ]
        );
        $res3->assertSessionHasErrors('jadwal_kegiatan');
    }

    public function test_pengajuan_gagal_bila_persyaratan_berkas_wajib_belum_diunggah(): void
    {
        // Tambahkan persyaratan berkas wajib pada layanan 09
        $syaratWajib = PersyaratanLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'kode_slot' => 'ktm_wajib',
            'nama_persyaratan' => 'Fotokopi Kartu Tanda Mahasiswa (KTM)',
            'wajib' => true,
            'format_diizinkan' => 'PDF, JPG, PNG',
            'kelas_berkas' => 'bukti',
            'ukuran_maks_mb' => 2,
            'urutan' => 1,
        ]);

        $response = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $this->layanan09->slug]),
            ['keperluan' => 'Uji Syarat Berkas']
        );

        $response->assertSessionHasErrors('berkas_ktm_wajib');
    }

    public function test_pemohon_tidak_dapat_melihat_pengajuan_orang_lain_403(): void
    {
        $pengajuanBudi = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa2->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'FRS-2026-000099',
        ]);

        // Mahasiswa Ahmad mencoba membuka pengajuan milik Budi -> 403 Forbidden
        $response = $this->actingAs($this->mahasiswa)->get(
            route('dasbor.mahasiswa.pengajuan.show', $pengajuanBudi->id)
        );
        $response->assertForbidden();

        // Admin Fakultas dapat melihat pengajuan tersebut -> 200 OK
        $responseAdmin = $this->actingAs($this->adminFakultas)->get(
            route('dasbor.mahasiswa.pengajuan.show', $pengajuanBudi->id)
        );
        $responseAdmin->assertOk();
    }

    public function test_pemohon_dapat_membatalkan_pengajuan_berstatus_draf_atau_diajukan(): void
    {
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'FRS-2026-000050',
        ]);

        $response = $this->actingAs($this->mahasiswa)->post(
            route('dasbor.mahasiswa.pengajuan.batalkan', $pengajuan->id),
            ['alasan' => 'Salah mengisi data keperluan']
        );

        $response->assertRedirect();
        $this->assertSame(StatusPengajuan::Dibatalkan, $pengajuan->fresh()->status);
        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'status_ke' => StatusPengajuan::Dibatalkan->value,
        ]);
    }
}
