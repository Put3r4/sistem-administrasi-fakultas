<?php

namespace Tests\Feature;

use App\Enums\JenisPrestasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusPrestasi;
use App\Enums\TingkatPrestasi;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\PrestasiMahasiswa;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Services\BerkasService;
use App\Services\TransisiStatusService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModalDanRiwayatRevisiTahap2Test extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected Prodi $prodi;

    protected Layanan $layanan09;

    protected TransisiStatusService $transisiService;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->transisiService = app(TransisiStatusService::class);
        $this->prodi = Prodi::where('kode', 'IF')->firstOrFail();

        $this->mahasiswa = User::factory()->create([
            'nama' => 'Siti Mahasiswa',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2410550123',
            'angkatan' => '2024',
            'no_wa' => '081234567890',
        ]);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin Tata Usaha',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();
    }

    public function test_halaman_pembayaran_merender_modal_tolak_bayar_di_dalam_x_data_dengan_validasi_min_lima(): void
    {
        $response = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran'));

        $response->assertStatus(200);
        $content = $response->getContent();

        $posWrapper = strpos($content, 'pengajuanTerpilih: null');
        $posModal = strpos($content, 'namaModal: \'tolak-bayar\'');
        $posEndHtml = strpos($content, '</html>');

        $this->assertNotFalse($posWrapper);
        $this->assertNotFalse($posModal);
        $this->assertNotFalse($posEndHtml);
        $this->assertGreaterThan($posWrapper, $posModal);
        $this->assertLessThan($posEndHtml, $posModal);

        $this->assertStringContainsString('FrsPageScroll', $content);
        $this->assertStringNotContainsString('frs_pembayaran_scroll_y', $content);

        $this->assertStringContainsString('tutup-modal-tolak-bayar', $content);
        $this->assertStringNotContainsString("\$dispatch('tutup-modal')", $content);
        $this->assertStringContainsString('minlength="5"', $content);
        $this->assertStringContainsString(':disabled="alasanTolak.trim().length < 5"', $content);
    }

    public function test_riwayat_alasan_revisi_dan_penolakan_berulang_tetap_tampil_pada_detail_pengajuan(): void
    {
        $syarat = PersyaratanLayanan::create([
            'layanan_id' => $this->layanan09->id,
            'kode_slot' => 'ktm_ulang',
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
            'nomor_tiket' => 'FRS-2026-000901',
            'diproses_oleh' => $this->adminFakultas->id,
        ]);

        StatusPersyaratanPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syarat->id,
            'status' => StatusPersyaratan::Ditolak,
            'catatan_revisi' => 'Lampiran buram',
        ]);

        $alasanRevisi1 = 'Revisi #1: Mohon unggah ulang KTM asli berwarna.';
        $alasanRevisi2 = 'Revisi #2: Halaman belakang KTM masih terpotong.';
        $alasanTolakAkhir = 'Penolakan Definitif: Mahasiswa tercatat cuti aktif pada semester berjalan.';

        // Revisi #1
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.revisi', $pengajuan->id),
            ['alasan_revisi' => $alasanRevisi1]
        )->assertRedirect();

        // Mahasiswa unggah ulang -> status kembali Diajukan
        $this->transisiService->unggahRevisi($pengajuan->fresh(), $this->mahasiswa);

        $resSetelahUnggah = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));
        $resSetelahUnggah->assertStatus(200);
        $resSetelahUnggah->assertSee('Riwayat Catatan Revisi & Penolakan', false);
        $resSetelahUnggah->assertSee($alasanRevisi1);

        // Revisi #2
        $this->transisiService->nilaiPersyaratan(
            $pengajuan->fresh(),
            $syarat,
            StatusPersyaratan::Ditolak,
            'Masih terpotong',
            $this->adminFakultas
        );
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.revisi', $pengajuan->id),
            ['alasan_revisi' => $alasanRevisi2]
        )->assertRedirect();

        // Unggah ulang ke-2 lalu Ditolak definitif
        $this->transisiService->unggahRevisi($pengajuan->fresh(), $this->mahasiswa);
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id),
            ['alasan_penolakan' => $alasanTolakAkhir]
        )->assertRedirect();

        $resDitolak = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));
        $resDitolak->assertStatus(200);
        $resDitolak->assertSee('Pengajuan Ditolak');
        $resDitolak->assertSee($alasanTolakAkhir);
        $resDitolak->assertSee($alasanRevisi2);
        $resDitolak->assertSee($alasanRevisi1);
    }

    public function test_form_pengajuan_ulang_menampilkan_catatan_penolakan_dan_revisi_sebelumnya(): void
    {
        $pengajuanLama = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-000902',
            'snapshot_data' => [
                'data_form' => [
                    'keperluan' => 'Keperluan beasiswa',
                ],
                'hasil_turnitin' => [
                    'status_kelolosan' => 'TIDAK LOLOS',
                    'persentase_similaritas' => 42,
                    'tanggal_pemeriksaan' => '01/12/2026',
                    'keterangan_anjuran' => 'Lakukan parafrase pada Bab II dan III.',
                ],
            ],
        ]);

        $alasanTolakLama = 'Naskah melebihi batas kemiripan dan lampiran pengesahan belum lengkap.';
        $this->transisiService->tolak($pengajuanLama, $alasanTolakLama, $this->adminFakultas);

        $resAjukanUlang = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.ajukan-ulang', $pengajuanLama->id));
        $resAjukanUlang->assertRedirect();

        $drafBaru = Pengajuan::where('pengajuan_sebelumnya_id', $pengajuanLama->id)->firstOrFail();

        $resFormEdit = $this->actingAs($this->mahasiswa)->get(
            route('dasbor.mahasiswa.ajukan.edit', [
                'layanan' => $this->layanan09->slug,
                'pengajuan' => $drafBaru->id,
            ])
        );

        $resFormEdit->assertStatus(200);
        $resFormEdit->assertSee('Catatan Revisi / Penolakan Sebelumnya');
        $resFormEdit->assertSee($alasanTolakLama);
        $resFormEdit->assertSee('Indeks kemiripan Turnitin 42%');
    }

    public function test_prestasi_ditolak_berulang_menampilkan_seluruh_riwayat_penolakan_di_edit_dan_show(): void
    {
        $fileSertifikat = UploadedFile::fake()->create('sertifikat.pdf', 300, 'application/pdf');
        $berkas = app(BerkasService::class)->simpanBerkasPrestasi($fileSertifikat, 'sertifikat', $this->mahasiswa);

        $prestasi = PrestasiMahasiswa::create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nama_kompetisi' => 'Gemastik XIX',
            'jenis_prestasi' => JenisPrestasi::Akademik,
            'tingkat_prestasi' => TingkatPrestasi::Nasional,
            'capaian' => 'Finalis Nasional',
            'nama_kegiatan' => 'Pagelaran Mahasiswa Nasional Bidang TIK',
            'tanggal_kompetisi' => '2026-08-15',
            'status' => StatusPrestasi::Menunggu,
            'berkas_sertifikat_id' => $berkas->id,
        ]);

        $catatanTolak1 = 'Penolakan #1: Scan sertifikat buram dan tanggal lomba tidak terbaca.';
        $catatanTolak2 = 'Penolakan #2: Nama peserta pada sertifikat belum sesuai KTM.';

        // Penolakan #1
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.prestasi.tolak', $prestasi->id), [
                'catatan' => $catatanTolak1,
            ])
            ->assertRedirect();

        // Mahasiswa perbaiki
        $this->actingAs($this->mahasiswa)
            ->put(route('dasbor.mahasiswa.prestasi.update', $prestasi->id), [
                'nama_kompetisi' => 'Gemastik XIX 2026',
                'jenis_prestasi' => JenisPrestasi::Akademik->value,
                'tingkat_prestasi' => TingkatPrestasi::Nasional->value,
                'capaian' => 'Finalis Nasional',
                'nama_kegiatan' => 'Pagelaran Mahasiswa Nasional Bidang TIK',
                'tanggal_kompetisi' => '2026-08-15',
            ])
            ->assertRedirect(route('dasbor.mahasiswa.prestasi'));

        // Saat status Menunggu setelah perbaikan, halaman edit & show tetap menampilkan Penolakan #1
        $resEditMenunggu = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.prestasi.edit', $prestasi->id));
        $resEditMenunggu->assertStatus(200);
        $resEditMenunggu->assertSee($catatanTolak1);

        // Penolakan #2
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.prestasi.tolak', $prestasi->id), [
                'catatan' => $catatanTolak2,
            ])
            ->assertRedirect();

        // Saat ditolak #2, halaman edit dan show menampilkan kedua catatan penolakan
        $resEdit2 = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.prestasi.edit', $prestasi->id));
        $resEdit2->assertStatus(200);
        $resEdit2->assertSee($catatanTolak2);
        $resEdit2->assertSee($catatanTolak1);

        $resShow2 = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.prestasi.show', $prestasi->id));
        $resShow2->assertStatus(200);
        $resShow2->assertSee($catatanTolak2);
        $resShow2->assertSee($catatanTolak1);
    }
}
