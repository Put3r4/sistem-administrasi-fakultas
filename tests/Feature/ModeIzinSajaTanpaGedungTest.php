<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusOrmawa;
use App\Enums\StatusPengajuan;
use App\Models\Layanan;
use App\Models\Ormawa;
use App\Models\Pengajuan;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\NormalisasiService;
use App\Services\PdfRegistry;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\PenomoranService;
use Barryvdh\DomPDF\PDF;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModeIzinSajaTanpaGedungTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected Layanan $layananGedung;

    protected Ormawa $ormawaHmit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            PeranSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Pemohon Izin Kegiatan',
            'email' => 'izin-kegiatan@uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010099',
            'angkatan' => '2022',
            'no_wa' => '081234567899',
        ]);

        $this->adminFakultas = User::factory()->create([
            'name' => 'Admin Fakultas Uji',
            'email' => 'admin-izin@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $dekan = User::factory()->create([
            'name' => 'Muhamad Hidayat',
            'email' => 'dekan-izin@uts.ac.id',
        ]);
        $dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);

        $this->layananGedung = Layanan::where('slug', 'peminjaman-gedung')->firstOrFail();

        $this->ormawaHmit = Ormawa::create([
            'nama' => 'HMIT-FRS',
            'jenis' => 'Himpunan',
            'status' => StatusOrmawa::Aktif,
            'nomor_sk' => 'SK/HMIT/FRS/2026',
        ]);
    }

    public function test_pengajuan_izin_saja_tidak_wajibkan_gedung_dan_ruangan(): void
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananGedung->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $submitted = app(PengajuanService::class)->ajukan($pengajuan, [
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
            'jenis_pemohon' => 'Ormawa',
            'ormawa_id' => $this->ormawaHmit->id,
            'nomor_surat_ormawa' => '003/SPm/PANPEL-MU/HMM-UTS/X/2026',
            'no_hp' => '081234567899',
            'tempat_kegiatan' => 'Integrated Lab (ITL)',
            'agenda_kegiatan' => 'Mechanical Upgrade HMM-UTS 2026',
            'tanggal_mulai' => '2026-10-10',
            'waktu_mulai' => '07.00',
            'tanggal_selesai' => '2026-10-10',
            'waktu_selesai' => '12.30',
        ]);

        $snapshot = $submitted->snapshot_data['data_form'];
        $this->assertSame(PenerbitanService::MODE_GEDUNG_IZIN_SAJA, $snapshot['mode_layanan_gedung']);
        $this->assertSame('Integrated Lab (ITL)', $snapshot['tempat_kegiatan']);
        $this->assertSame('HMIT-FRS', $snapshot['nama_ormawa']);
        $this->assertSame('003/SPm/PANPEL-MU/HMM-UTS/X/2026', $snapshot['nomor_surat_ormawa']);
        $this->assertTrue(
            ! array_key_exists('nama_gedung', $snapshot)
            || $snapshot['nama_gedung'] === null
            || $snapshot['nama_gedung'] === ''
        );
        $this->assertTrue(
            ! array_key_exists('ruangan_digunakan', $snapshot)
            || $snapshot['ruangan_digunakan'] === null
            || $snapshot['ruangan_digunakan'] === ''
        );
    }

    public function test_pratinjau_izin_saja_memakai_tempat_bukan_lokasi_gedung(): void
    {
        $isian = [
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
            'jenis_pemohon' => 'Ormawa',
            'nama_ormawa' => 'HMIT-FRS',
            'no_hp' => '081234567899',
            'tempat_kegiatan' => 'Ruang Publik Kreatif & Gedung CH',
            'agenda_kegiatan' => 'Kaderisasi Informatika 2026',
            'tanggal_mulai' => '2026-11-07',
            'waktu_mulai' => '07.00',
            'tanggal_selesai' => '2026-11-08',
            'waktu_selesai' => '17.00',
            'nomor_surat_ormawa' => '359/HMIT.UTS/IZK/XI/2026',
        ];

        $susunan = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $this->layananGedung,
            $isian
        );

        $this->assertSame(['izin'], array_column($susunan, 'kunci'));
        $html = view($susunan[0]['view'], $susunan[0]['data'])->render();
        $this->assertStringContainsString('Tempat', $html);
        $this->assertStringContainsString('Ruang Publik Kreatif &amp; Gedung CH', $html);
        $this->assertStringContainsString('359/HMIT.UTS/IZK/XI/2026', $html);
        $this->assertSame('359/HMIT.UTS/IZK/XI/2026', $susunan[0]['data']['nomor_surat_ormawa'] ?? null);
        $this->assertStringContainsString('>Waktu</td>', $html);
        $this->assertStringNotContainsString('Lokasi / Gedung', $html);
        $this->assertStringNotContainsString('Nama Gedung', $html);
    }

    public function test_pratinjau_admin_mode_izin_saja_memakai_template_pik_bukan_permohonan_gedung(): void
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananGedung->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Pemohon Izin Kegiatan',
                    'nim' => '2201010099',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
                    'jenis_pemohon' => 'Ormawa',
                    'nama_ormawa' => 'HMIT-FRS',
                    'nomor_surat_ormawa' => '359/HMIT.UTS/IZK/XI/2026',
                    'no_hp' => '081234567899',
                    'tempat_kegiatan' => 'Ruang Publik Kreatif & Gedung CH',
                    'agenda_kegiatan' => 'Kaderisasi Informatika 2026',
                    'tanggal_mulai' => '2026-11-07',
                    'waktu_mulai' => '07.00',
                    'tanggal_selesai' => '2026-11-08',
                    'waktu_selesai' => '17.00',
                ],
            ],
        ]);

        $this->assertSame(
            'pdf.gedung-permohonan-peminjaman',
            app(PdfRegistry::class)->viewUntuk($this->layananGedung),
            'Registry bawaan layanan gedung tetap PP; pratinjau izin saja harus override ke PIK.'
        );

        $service = new class(app(PenomoranService::class), app(NormalisasiService::class), app(PdfRegistry::class)) extends PenerbitanService
        {
            public ?string $viewTerakhir = null;

            /** @var array<string, mixed>|null */
            public ?array $dataTerakhir = null;

            protected function muatPdf(string $view, array $data): PDF
            {
                $this->viewTerakhir = $view;
                $this->dataTerakhir = $data;

                return parent::muatPdf($view, $data);
            }
        };

        $pdf = $service->pratinjau($pengajuan, $this->adminFakultas);
        $this->assertStringStartsWith('%PDF-', $pdf->output());
        $this->assertSame('pdf.gedung-izin-kegiatan', $service->viewTerakhir);
        $this->assertTrue((bool) ($service->dataTerakhir['mode_izin_saja'] ?? false));
        $this->assertStringContainsString('/PIK/', (string) ($service->dataTerakhir['nomor_surat'] ?? ''));
        $this->assertSame('Ruang Publik Kreatif & Gedung CH', $service->dataTerakhir['tempat_kegiatan'] ?? null);

        $html = view('pdf.gedung-izin-kegiatan', $service->dataTerakhir)->render();
        $this->assertStringContainsString('SURAT PEMBERIAN IZIN KEGIATAN', $html);
        $this->assertStringContainsString('Tempat', $html);
        $this->assertStringContainsString('Ruang Publik Kreatif &amp; Gedung CH', $html);
        $this->assertStringContainsString('359/HMIT.UTS/IZK/XI/2026', $html);
        $this->assertSame('359/HMIT.UTS/IZK/XI/2026', $service->dataTerakhir['nomor_surat_ormawa'] ?? null);
        $this->assertStringNotContainsString('Lokasi / Gedung', $html);
        $this->assertStringNotContainsString('SURAT PERMOHONAN PEMINJAMAN', $html);
    }
}
