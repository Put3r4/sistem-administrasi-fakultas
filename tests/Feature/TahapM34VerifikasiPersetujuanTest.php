<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\ProfilMahasiswa;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Notifications\BerkasDiunggahUlang;
use App\Notifications\PengajuanDiproses;
use App\Notifications\PengajuanDitolak;
use App\Notifications\PerluRevisi;
use App\Services\TransisiStatusService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM34VerifikasiPersetujuanTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $admin1;

    protected User $admin2;

    protected User $dekan;

    protected Layanan $layanan09;

    protected TransisiStatusService $transisiService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PeranSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->transisiService = app(TransisiStatusService::class);

        // Mahasiswa
        $this->mahasiswa = User::factory()->create([
            'name' => 'Ahmad Syahrul',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '220101001',
            'angkatan' => '2024',
        ]);

        // Admin 1
        $this->admin1 = User::factory()->create([
            'name' => 'Admin Tata Usaha 1',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->admin1->tetapkanPeran(PeranKode::AdminFakultas);

        // Admin 2
        $this->admin2 = User::factory()->create([
            'name' => 'Admin Tata Usaha 2',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->admin2->tetapkanPeran(PeranKode::AdminFakultas);

        // Dekan
        $this->dekan = User::factory()->create([
            'name' => 'Prof. Dr. Dekan FRS',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);

        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();
    }

    public function test_antrean_verifikasi_hanya_dapat_diakses_oleh_staf_dan_pimpinan_fakultas(): void
    {
        // 1. Tamu -> redirect login
        $this->get(route('dasbor.admin-fakultas.antrean.index'))->assertRedirect(route('login'));

        // 2. Mahasiswa -> 403 Forbidden
        $this->actingAs($this->mahasiswa)->get(route('dasbor.admin-fakultas.antrean.index'))->assertForbidden();

        // 3. Admin Fakultas -> 200 OK
        $this->actingAs($this->admin1)->get(route('dasbor.admin-fakultas.antrean.index'))->assertOk();

        // 4. Dekan -> 200 OK
        $this->actingAs($this->dekan)->get(route('dasbor.dekan.persetujuan'))->assertOk();
    }

    public function test_penguncian_verifikator_dan_anti_balapan_dua_admin(): void
    {
        Notification::fake();

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'FRS-2026-000101',
        ]);

        // Admin 1 membuka antrean -> otomatis mengunci
        $this->actingAs($this->admin1)->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))->assertOk();

        $pengajuanSegar = $pengajuan->fresh();
        $this->assertSame($this->admin1->id, $pengajuanSegar->diproses_oleh);
        $this->assertSame(StatusPengajuan::DalamVerifikasi, $pengajuanSegar->status);

        // Notifikasi PengajuanDiproses terkirim ke pemohon
        Notification::assertSentTo($this->mahasiswa, PengajuanDiproses::class);

        // Admin 2 mencoba mulai verifikasi pengajuan yang sedang dikunci Admin 1 -> dilempar ValidationException
        $this->expectException(ValidationException::class);
        $this->transisiService->mulaiVerifikasi($pengajuanSegar, $this->admin2);
    }

    public function test_rilis_kunci_verifikator_setelah_24_jam(): void
    {
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-000102',
            'diproses_oleh' => $this->admin1->id,
            'diproses_pada' => now()->subHours(25), // Lebih dari 24 jam lalu
        ]);

        // Admin 2 sekarang dapat mengambil alih kunci karena sudah kedaluwarsa 24 jam
        $hasil = $this->transisiService->mulaiVerifikasi($pengajuan, $this->admin2);

        $this->assertSame($this->admin2->id, $hasil->diproses_oleh);
    }

    public function test_penilaian_per_butir_hanya_revisi_atau_batal(): void
    {
        $syarat = PersyaratanLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'kode_slot' => 'ktm_cek',
            'nama_persyaratan' => 'Kartu Tanda Mahasiswa',
            'wajib' => true,
            'format_diizinkan' => 'PDF, JPG',
            'kelas_berkas' => 'bukti',
            'ukuran_maks_mb' => 2,
            'urutan' => 1,
        ]);

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-000103',
        ]);

        // Sesuai per butir ditolak — hanya lewat Setujui akhir
        $this->actingAs($this->admin1)->post(
            route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $syarat->id]),
            ['status' => 'Sesuai']
        )->assertSessionHasErrors('status');

        // Revisi Berkas dengan catatan
        $this->actingAs($this->admin1)->post(
            route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $syarat->id]),
            [
                'status' => 'Ditolak',
                'catatan_revisi' => 'Foto KTM buram tidak terbaca',
            ]
        )->assertRedirect();

        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => StatusPersyaratan::Ditolak->value,
            'catatan_revisi' => 'Foto KTM buram tidak terbaca',
        ]);

        // Batalkan tanda revisi
        $this->actingAs($this->admin1)->post(
            route('dasbor.admin-fakultas.antrean.nilai', ['pengajuan' => $pengajuan->id, 'persyaratan' => $syarat->id]),
            ['status' => 'Menunggu']
        )->assertRedirect();

        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => StatusPersyaratan::Menunggu->value,
        ]);
    }

    public function test_minta_revisi_dan_siklus_unggah_ulang(): void
    {
        Notification::fake();

        $syarat = PersyaratanLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'kode_slot' => 'ktm_revisi',
            'nama_persyaratan' => 'Scan KTM Resmi',
            'wajib' => true,
            'format_diizinkan' => 'PDF',
            'kelas_berkas' => 'bukti',
            'ukuran_maks_mb' => 2,
            'urutan' => 1,
        ]);

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-000104',
            'diproses_oleh' => $this->admin1->id,
        ]);

        // Beri status Ditolak pada persyaratan
        StatusPersyaratanPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => StatusPersyaratan::Ditolak,
            'catatan_revisi' => 'Dokumen terpotong',
        ]);

        // Admin meminta revisi
        $this->actingAs($this->admin1)->post(
            route('dasbor.admin-fakultas.antrean.revisi', $pengajuan->id),
            ['alasan_revisi' => 'Perbaiki scan KTM Anda sesuai petunjuk.']
        )->assertRedirect();

        $pengajuanRevisi = $pengajuan->fresh();
        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuanRevisi->status);
        $this->assertNull($pengajuanRevisi->diproses_oleh); // Kunci dilepas
        $this->assertSame('Perbaiki scan KTM Anda sesuai petunjuk.', $pengajuanRevisi->alasan_penolakan);

        Notification::assertSentTo($this->mahasiswa, PerluRevisi::class);

        // Pemohon mengunggah ulang revisi
        $this->transisiService->unggahRevisi($pengajuanRevisi, $this->mahasiswa);

        $pengajuanDiajukanLagi = $pengajuan->fresh();
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuanDiajukanLagi->status);

        // Status persyaratan yang tadinya ditolak kembali menjadi Menunggu
        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => StatusPersyaratan::Menunggu->value,
        ]);

        Notification::assertSentTo($this->admin1, BerkasDiunggahUlang::class);
    }

    public function test_setujui_otomatis_menandai_semua_berkas_sesuai(): void
    {
        Storage::fake('local');
        Notification::fake();

        $syarat = PersyaratanLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'kode_slot' => 'syarat_cek_setuju',
            'nama_persyaratan' => 'Berkas Wajib Valid',
            'wajib' => true,
            'format_diizinkan' => 'PDF',
            'kelas_berkas' => 'bukti',
            'ukuran_maks_mb' => 2,
            'urutan' => 1,
        ]);

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-000105',
        ]);

        StatusPersyaratanPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => StatusPersyaratan::Menunggu,
        ]);

        // Setujui tanpa penilaian Sesuai manual → auto-Sesuai + terbit
        $responseSukses = $this->actingAs($this->admin1)->post(
            route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id),
            ['catatan_persetujuan' => 'Semua berkas sah.']
        );
        $responseSukses->assertRedirect();
        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->status);
        $this->assertNotNull($pengajuan->dokumenSah);
        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => StatusPersyaratan::Sesuai->value,
        ]);
    }

    public function test_tolak_ui_utama_mengembalikan_untuk_revisi(): void
    {
        Notification::fake();

        $syarat = PersyaratanLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'kode_slot' => 'ktm_tolak_revisi',
            'nama_persyaratan' => 'Scan KTM',
            'wajib' => true,
            'format_diizinkan' => 'PDF',
            'kelas_berkas' => 'bukti',
            'ukuran_maks_mb' => 2,
            'urutan' => 1,
        ]);

        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-000106',
        ]);

        // Tanpa tanda revisi → gagal
        $resGagal = $this->actingAs($this->admin1)->post(
            route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id),
            ['alasan_penolakan' => '']
        );
        $resGagal->assertSessionHasErrors('alasan_penolakan');

        StatusPersyaratanPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => StatusPersyaratan::Ditolak,
            'catatan_revisi' => 'Scan buram, unggah ulang.',
        ]);

        $resSukses = $this->actingAs($this->admin1)->post(
            route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id),
            ['alasan_penolakan' => '']
        );
        $resSukses->assertRedirect();

        $pengajuanRevisi = $pengajuan->fresh();
        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuanRevisi->status);
        $this->assertStringContainsString('Scan buram', (string) $pengajuanRevisi->alasan_penolakan);

        Notification::assertSentTo($this->mahasiswa, PerluRevisi::class);
        Notification::assertNotSentTo($this->mahasiswa, PengajuanDitolak::class);
    }

    public function test_catatan_internal_fakultas_tidak_bocor_ke_pemohon(): void
    {
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-000107',
        ]);

        $pesanRahasia = 'CATATAN_INTERNAL_RAHASIA: Mahasiswa ada tunggakan SPP semester 3.';

        // Admin menyimpan catatan internal
        $this->actingAs($this->admin1)->post(
            route('dasbor.admin-fakultas.antrean.catatan', $pengajuan->id),
            ['catatan' => $pesanRahasia]
        )->assertRedirect();

        $this->assertDatabaseHas('catatan_internal', [
            'pengajuan_id' => $pengajuan->id,
            'catatan' => $pesanRahasia,
        ]);

        // Saat mahasiswa membuka halaman pengajuannya, teks catatan internal TIDAK BOLEH ADA
        $responsePemohon = $this->actingAs($this->mahasiswa)->get(
            route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id)
        );
        $responsePemohon->assertOk();
        $responsePemohon->assertDontSee($pesanRahasia);
    }

    public function test_perintah_cron_otomatis_batalkan_pengajuan_revisi_setelah_30_hari(): void
    {
        $pengajuanRevisiTua = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::PerluRevisi,
            'nomor_tiket' => 'FRS-2026-000108',
        ]);

        // Manipulasi waktu updated_at menjadi 31 hari yang lalu
        $pengajuanRevisiTua->updated_at = now()->subDays(31);
        $pengajuanRevisiTua->save();

        // Jalankan perintah artisan terjadwal
        Artisan::call('frs:periksa-kedaluwarsa-revisi');

        $this->assertSame(StatusPengajuan::Dibatalkan, $pengajuanRevisiTua->fresh()->status);
        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $pengajuanRevisiTua->id,
            'status_ke' => StatusPengajuan::Dibatalkan->value,
            'peran_pelaku' => 'system',
        ]);
    }
}
