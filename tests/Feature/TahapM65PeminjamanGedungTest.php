<?php

namespace Tests\Feature;

use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\PeminjamanGedung;
use App\Models\Pengajuan;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\PdfRegistry;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\TransisiStatusService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM65PeminjamanGedungTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected Layanan $layananGedung;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private');

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Koordinator Ormawa Kampus',
            'email' => 'ormawa@uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010077',
            'angkatan' => '2022',
            'no_wa' => '081234567877',
        ]);

        $this->adminFakultas = User::factory()->create([
            'name' => 'Staf Tata Usaha Sarpras',
            'email' => 'sarpras-tu@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $dekanUser = User::factory()->create([
            'name' => 'Muhamad Hidayat',
            'email' => 'dekan@uts.ac.id',
        ]);
        $dekanUser->tetapkanPeran(PeranKode::Dekan);

        ProfilPejabat::create([
            'user_id' => $dekanUser->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);

        $this->layananGedung = Layanan::where('slug', 'peminjaman-gedung')->firstOrFail();
    }

    /**
     * Uji konfigurasi seeder layanan peminjaman gedung dan registri PDF.
     */
    public function test_layanan_peminjaman_gedung_terdaftar_pada_katalog(): void
    {
        $this->assertTrue($this->layananGedung->is_active);
        $this->assertSame(KodeSurat::PP, $this->layananGedung->kode_surat_bawaan);
        $this->assertSame('pdf.gedung-permohonan-peminjaman', $this->layananGedung->template_pdf);

        $pdfRegistry = app(PdfRegistry::class);
        $this->assertTrue($pdfRegistry->punyaView($this->layananGedung));

        $kolomList = $this->layananGedung->kolom->pluck('nama_kolom')->toArray();
        $this->assertContains('pejabat_tujuan_nama', $kolomList);
        $this->assertContains('pejabat_tujuan_jabatan', $kolomList);
        $this->assertContains('instansi_tujuan_alamat', $kolomList);
        $this->assertContains('nama_gedung', $kolomList);
        $this->assertContains('ruangan_digunakan', $kolomList);
    }

    /**
     * Uji penyerahan formulir permohonan peminjaman gedung dengan input tujuan pihak luar.
     */
    public function test_pengajuan_peminjaman_gedung_berhasil_diserahkan_dengan_input_tujuan_pengelola(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M65-GEDUNG-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananGedung->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $pengajuanService = app(PengajuanService::class);

        $dataForm = [
            'jenis_pemohon' => 'ormawa',
            'nama_ormawa' => 'Himpunan Mahasiswa Informatika (HIMATIF)',
            'no_hp' => '081234567877',
            'nama_gedung' => 'Gedung Rektorat Lantai 3',
            'ruangan_digunakan' => 'Aula Utama & Ruang VIP',
            'agenda_kegiatan' => 'Musyawarah Besar Tahunan dan Pelantikan Pengurus Baru 2026',
            'tanggal_mulai' => '2026-12-05',
            'waktu_mulai' => '08.00',
            'tanggal_selesai' => '2026-12-05',
            'waktu_selesai' => '17.00',
            'pejabat_tujuan_nama' => 'Dr. Suharli, M.Pd.',
            'pejabat_tujuan_jabatan' => 'Wakil Rektor II Bidang Sarana & Keuangan UTS',
            'instansi_tujuan_alamat' => 'Kampus Terpadu UTS, Olat Maras, Sumbawa',
        ];

        $pengajuanSubmitted = $pengajuanService->ajukan($pengajuan, $dataForm);

        $this->assertSame(StatusPengajuan::Diajukan, $pengajuanSubmitted->status);
        $snapshot = $pengajuanSubmitted->snapshot_data['data_form'];
        $this->assertSame('Gedung Rektorat Lantai 3', $snapshot['nama_gedung']);
        $this->assertSame('Wakil Rektor II Bidang Sarana & Keuangan UTS', $snapshot['pejabat_tujuan_jabatan']);
    }

    /**
     * Uji penerbitan atomik 2 dokumen dinas (PP dan PIK) secara simultan.
     */
    public function test_penerbitan_atomik_2_dokumen_dinas_pp_dan_pik(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M65-GEDUNG-002',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananGedung->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Koordinator Ormawa Kampus',
                    'nim' => '2201010077',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'jenis_pemohon' => 'ormawa',
                    'nama_ormawa' => 'HIMATIF FRS UTS',
                    'nama' => 'Koordinator Ormawa Kampus',
                    'nim' => '2201010077',
                    'prodi' => 'Teknik Informatika',
                    'no_hp' => '081234567877',
                    'nama_gedung' => 'Gedung Rektorat Lantai 3',
                    'ruangan_digunakan' => 'Aula Rektorat',
                    'agenda_kegiatan' => 'Seminar Teknologi Nasional 2026',
                    'tanggal_mulai' => '2026-12-05',
                    'waktu_mulai' => '08.30',
                    'tanggal_selesai' => '2026-12-05',
                    'waktu_selesai' => '16.00',
                    'pejabat_tujuan_nama' => 'Bapak Kepala Sarpras',
                    'pejabat_tujuan_jabatan' => 'Kepala Bagian Sarana & Prasarana Universitas',
                    'instansi_tujuan_alamat' => 'Kampus UTS Olat Maras',
                ],
            ],
        ]);

        $transisiService = app(TransisiStatusService::class);
        $transisiService->setujui($pengajuan, $this->adminFakultas, 'Jadwal dan keabsahan kegiatan disetujui.');

        $penerbitanService = app(PenerbitanService::class);
        $peminjamanGedung = $penerbitanService->terbitkanPeminjamanGedungAtomik($pengajuan, $this->adminFakultas);

        $this->assertInstanceOf(PeminjamanGedung::class, $peminjamanGedung);
        $this->assertNotNull($peminjamanGedung->dokumen_pengantar_id);
        $this->assertNotNull($peminjamanGedung->dokumen_izin_id);

        $dokumenPP = $peminjamanGedung->dokumenPengantar;
        $dokumenPIK = $peminjamanGedung->dokumenIzin;

        // Verifikasi nomor surat dan klasifikasi berbeda
        $this->assertSame(KodeSurat::PP, $dokumenPP->kode_surat);
        $this->assertStringContainsString('/PP/', $dokumenPP->nomor_surat);

        $this->assertSame(KodeSurat::PIK, $dokumenPIK->kode_surat);
        $this->assertStringContainsString('/PIK/', $dokumenPIK->nomor_surat);

        // Verifikasi status Sah
        $this->assertSame(StatusDokumen::Sah, $dokumenPP->status);
        $this->assertSame(StatusDokumen::Sah, $dokumenPIK->status);

        // Verifikasi kedua token QR unik dan 32 karakter
        $this->assertSame(32, strlen($dokumenPP->token_qr));
        $this->assertSame(32, strlen($dokumenPIK->token_qr));
        $this->assertNotSame($dokumenPP->token_qr, $dokumenPIK->token_qr);

        // Verifikasi kedua berkas PDF fisik dibuat di disk lokal/privat
        Storage::disk('local')->assertExists($dokumenPP->path_berkas);
        Storage::disk('local')->assertExists($dokumenPIK->path_berkas);

        // Verifikasi status pengajuan menjadi Diterbitkan
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);
    }

    /**
     * Uji pembatalan ganda: Pembatalan salah satu dokumen (PP atau PIK) memicu pembatalan dokumen pasangannya.
     */
    public function test_pembatalan_salah_satu_dokumen_memicu_pembatalan_otomatis_dokumen_pasangan(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M65-GEDUNG-003',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananGedung->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Koordinator Ormawa Kampus',
                    'nim' => '2201010077',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'jenis_pemohon' => 'perorangan',
                    'nama_gedung' => 'Gedung Serbaguna',
                    'ruangan_digunakan' => 'Lantai 1',
                    'agenda_kegiatan' => 'Pameran Karya Robotika Mahasiswa',
                    'tanggal_mulai' => '2026-12-15',
                    'tanggal_selesai' => '2026-12-15',
                ],
            ],
        ]);

        $penerbitanService = app(PenerbitanService::class);
        $peminjamanGedung = $penerbitanService->terbitkanPeminjamanGedungAtomik($pengajuan, $this->adminFakultas);

        $dokumenPP = $peminjamanGedung->dokumenPengantar;
        $dokumenPIK = $peminjamanGedung->dokumenIzin;

        $this->assertTrue($dokumenPP->isSah());
        $this->assertTrue($dokumenPIK->isSah());

        // Batalkan dokumen PP oleh Admin Fakultas
        $alasanBatal = 'Gedung digunakan untuk kegiatan darurat universitas.';
        $penerbitanService->batalkanDokumen($dokumenPP, $alasanBatal, $this->adminFakultas);

        // Verifikasi dokumen PP berstatus Dibatalkan
        $dokumenPPRefresh = $dokumenPP->fresh();
        $this->assertSame(StatusDokumen::Dibatalkan, $dokumenPPRefresh->status);
        $this->assertSame($alasanBatal, $dokumenPPRefresh->alasan_pembatalan);

        // Verifikasi dokumen PIK otomatis berstatus Dibatalkan
        $dokumenPIKRefresh = $dokumenPIK->fresh();
        $this->assertSame(StatusDokumen::Dibatalkan, $dokumenPIKRefresh->status);
        $this->assertStringContainsString('Dibatalkan otomatis karena dokumen pasangan', $dokumenPIKRefresh->alasan_pembatalan);

        // Verifikasi halaman verifikasi publik kedua dokumen menampilkan status dibatalkan
        $responsePP = $this->get(route('verifikasi', ['token' => $dokumenPP->token_qr]));
        $responsePP->assertStatus(200);
        $responsePP->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');

        $responsePIK = $this->get(route('verifikasi', ['token' => $dokumenPIK->token_qr]));
        $responsePIK->assertStatus(200);
        $responsePIK->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
    }
}
