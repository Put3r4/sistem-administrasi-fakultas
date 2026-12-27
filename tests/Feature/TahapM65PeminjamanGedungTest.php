<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusOrmawa;
use App\Enums\StatusPengajuan;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Ormawa;
use App\Models\PeminjamanGedung;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\PdfRegistry;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\TransisiStatusService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TahapM65PeminjamanGedungTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected Layanan $layananGedung;

    protected Ormawa $ormawaHimatif;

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

        $this->ormawaHimatif = Ormawa::create([
            'nama' => 'Himpunan Mahasiswa Informatika (HIMATIF)',
            'jenis' => 'Himpunan',
            'status' => StatusOrmawa::Aktif,
            'nomor_sk' => '001/HIMATIF/FRS/XII/2026',
        ]);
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
        $this->assertNotContains('pejabat_tujuan_nama', $kolomList);
        $this->assertNotContains('pejabat_tujuan_jabatan', $kolomList);
        $this->assertContains('mode_layanan_gedung', $kolomList);
        $this->assertContains('jenis_tujuan_gedung', $kolomList);
        $this->assertContains('instansi_tujuan_alamat', $kolomList);
        $this->assertContains('nama_gedung', $kolomList);
        $this->assertContains('ruangan_digunakan', $kolomList);
        $this->assertContains('tempat_kegiatan', $kolomList);
        $this->assertContains('nomor_surat_ormawa', $kolomList);

        $kolomGedung = $this->layananGedung->kolom->firstWhere('nama_kolom', 'nama_gedung');
        $kolomRuangan = $this->layananGedung->kolom->firstWhere('nama_kolom', 'ruangan_digunakan');
        $kolomTempat = $this->layananGedung->kolom->firstWhere('nama_kolom', 'tempat_kegiatan');
        $this->assertTrue($kolomGedung->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
        ]));
        $this->assertFalse($kolomGedung->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
        ]));
        $this->assertFalse($kolomRuangan->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
        ]));
        $this->assertTrue($kolomTempat->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
        ]));
        $this->assertFalse($kolomTempat->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
        ]));

        $kolomKategori = $this->layananGedung->kolom->firstWhere('nama_kolom', 'jenis_pemohon');
        $this->assertSame(['Perorangan', 'Ormawa'], $kolomKategori->opsiPilihan());

        $kolomMode = $this->layananGedung->kolom->firstWhere('nama_kolom', 'mode_layanan_gedung');
        $this->assertSame([
            PenerbitanService::MODE_GEDUNG_GABUNGAN,
            PenerbitanService::MODE_GEDUNG_SAJA,
            PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
        ], $kolomMode->opsiPilihan());

        $this->assertTrue($kolomGedung->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_SAJA,
        ]));
        $this->assertTrue($kolomRuangan->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_SAJA,
        ]));
        $this->assertFalse($kolomTempat->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_SAJA,
        ]));

        $kolomTujuan = $this->layananGedung->kolom->firstWhere('nama_kolom', 'jenis_tujuan_gedung');
        $this->assertSame([
            PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
            PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
        ], $kolomTujuan->opsiPilihan());
        $this->assertTrue($kolomTujuan->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
        ]));
        $this->assertTrue($kolomTujuan->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_SAJA,
        ]));
        $this->assertFalse($kolomTujuan->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
        ]));

        $kolomAlamatTujuan = $this->layananGedung->kolom->firstWhere('nama_kolom', 'instansi_tujuan_alamat');
        $this->assertFalse($kolomAlamatTujuan->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
            'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
        ]));
        $this->assertTrue($kolomAlamatTujuan->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
            'jenis_tujuan_gedung' => PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
        ]));
        $this->assertFalse($kolomAlamatTujuan->apakahAktif([
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
            'jenis_tujuan_gedung' => PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
        ]));

        $kolomOrmawa = $this->layananGedung->kolom->firstWhere('nama_kolom', 'ormawa_id');
        $this->assertTrue($kolomOrmawa->wajib);
        $this->assertFalse($kolomOrmawa->apakahAktif(['jenis_pemohon' => 'Perorangan']));
        $this->assertTrue($kolomOrmawa->apakahAktif(['jenis_pemohon' => 'Ormawa']));

        $kolomNomorSuratOrmawa = $this->layananGedung->kolom->firstWhere('nama_kolom', 'nomor_surat_ormawa');
        $this->assertTrue($kolomNomorSuratOrmawa->wajib);
        $this->assertFalse($kolomNomorSuratOrmawa->apakahAktif(['jenis_pemohon' => 'Perorangan']));
        $this->assertTrue($kolomNomorSuratOrmawa->apakahAktif(['jenis_pemohon' => 'Ormawa']));

        $halamanForm = $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.ajukan.buat', 'peminjaman-gedung'));

        $halamanForm->assertOk();
        $halamanForm->assertDontSee('type="time"', false);
        $halamanForm->assertDontSee('type="datetime-local"', false);
        $halamanForm->assertDontSee('type="date"', false);
        $halamanForm->assertDontSee('window.initTanggalIndonesia($el)', false);
        $halamanForm->assertSee('Tanggal &amp; Jam Mulai Penggunaan (WITA)', false);
        $halamanForm->assertSee('Tanggal &amp; Jam Selesai Penggunaan (WITA)', false);
        $halamanForm->assertSee('name="waktu_mulai"', false);
        $halamanForm->assertSee('name="waktu_selesai"', false);
        $halamanForm->assertSee('placeholder="dd/mm/yyyy HH:mm"', false);
        $halamanForm->assertSee('window.initDateTimePicker($el)', false);
        $halamanForm->assertDontSee('window.initTimePicker($el)', false);
        $halamanForm->assertSee('Jenis Permohonan', false);
        $halamanForm->assertSee(PenerbitanService::MODE_GEDUNG_GABUNGAN, false);
        $halamanForm->assertSee(PenerbitanService::MODE_GEDUNG_SAJA, false);
        $halamanForm->assertSee(PenerbitanService::MODE_GEDUNG_IZIN_SAJA, false);
        $halamanForm->assertSee('name="mode_layanan_gedung"', false);
        $halamanForm->assertSee('nilai.mode_layanan_gedung ===', false);
        $halamanForm->assertSee('name="nama_gedung"', false);
        $halamanForm->assertSee('name="ruangan_digunakan"', false);
        $halamanForm->assertSee('name="tempat_kegiatan"', false);
        $halamanForm->assertSee('Tujuan Surat (Yth.)', false);
        $halamanForm->assertSee(PenerbitanService::PENERIMA_GEDUNG_DEFAULT, false);
        $halamanForm->assertSee('>Lainnya</option>', false);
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
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
            'jenis_pemohon' => 'Ormawa',
            'ormawa_id' => $this->ormawaHimatif->id,
            'nomor_surat_ormawa' => '001/HIMATIF/FRS/XII/2026',
            'no_hp' => '081234567877',
            'nama_gedung' => 'Gedung Rektorat Lantai 3',
            'ruangan_digunakan' => 'Aula Utama & Ruang VIP',
            'agenda_kegiatan' => 'Musyawarah Besar Tahunan dan Pelantikan Pengurus Baru 2026',
            'tanggal_mulai' => '2026-12-05',
            'waktu_mulai' => '08.00',
            'tanggal_selesai' => '2026-12-05',
            'waktu_selesai' => '17.00',
            'jenis_tujuan_gedung' => PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
            'instansi_tujuan_alamat' => "Wakil Rektor II Bidang Sarana & Keuangan UTS\nKampus Terpadu UTS, Olat Maras, Sumbawa",
        ];

        $pengajuanSubmitted = $pengajuanService->ajukan($pengajuan, $dataForm);

        $this->assertSame(StatusPengajuan::Diajukan, $pengajuanSubmitted->status);
        $snapshot = $pengajuanSubmitted->snapshot_data['data_form'];
        $this->assertSame('Gedung Rektorat Lantai 3', $snapshot['nama_gedung']);
        $this->assertSame(PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA, $snapshot['jenis_tujuan_gedung']);
        $this->assertStringContainsString('Kampus Terpadu UTS, Olat Maras, Sumbawa', $snapshot['instansi_tujuan_alamat']);
    }

    /**
     * @return array<string, string>
     */
    protected function dataFormGedungDasar(): array
    {
        return [
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
            'jenis_pemohon' => 'Ormawa',
            'ormawa_id' => $this->ormawaHimatif->id,
            'nomor_surat_ormawa' => '001/HIMATIF/FRS/XII/2026',
            'no_hp' => '081234567877',
            'nama_gedung' => 'Gedung Rektorat Lantai 3',
            'ruangan_digunakan' => 'Aula Utama',
            'agenda_kegiatan' => 'Musyawarah Besar Tahunan 2026',
            'tanggal_mulai' => '2026-12-05',
            'tanggal_selesai' => '2026-12-05',
            'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
        ];
    }

    public function test_pengajuan_ormawa_wajib_nama_organisasi_dan_nomor_surat(): void
    {
        $service = app(PengajuanService::class);

        try {
            $tanpaNama = $this->dataFormGedungDasar() + [
                'waktu_mulai' => '08.00',
                'waktu_selesai' => '12.00',
            ];
            unset($tanpaNama['ormawa_id']);
            $service->ajukan($this->buatDrafGedung(), $tanpaNama);
            $this->fail('Pengajuan Ormawa tanpa organisasi terverifikasi seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ormawa_id', $e->errors());
        }

        try {
            $tanpaNomor = $this->dataFormGedungDasar() + [
                'waktu_mulai' => '08.00',
                'waktu_selesai' => '12.00',
            ];
            unset($tanpaNomor['nomor_surat_ormawa']);
            $service->ajukan($this->buatDrafGedung(), $tanpaNomor);
            $this->fail('Pengajuan Ormawa tanpa nomor surat seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nomor_surat_ormawa', $e->errors());
        }
    }

    protected function buatDrafGedung(): Pengajuan
    {
        return Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananGedung->id,
            'status' => StatusPengajuan::Draf,
        ]);
    }

    public function test_jam_peminjaman_gedung_format_titik_dua_dinormalisasi_ke_format_titik(): void
    {
        $pengajuan = app(PengajuanService::class)->ajukan($this->buatDrafGedung(), $this->dataFormGedungDasar() + [
            'waktu_mulai' => '8:30',
            'waktu_selesai' => '16:00',
        ]);

        $snapshot = $pengajuan->snapshot_data['data_form'];
        $this->assertSame('08.30', $snapshot['waktu_mulai']);
        $this->assertSame('16.00', $snapshot['waktu_selesai']);
    }

    public function test_jam_peminjaman_gedung_tidak_valid_atau_terbalik_ditolak(): void
    {
        $service = app(PengajuanService::class);

        $kasus = [
            'waktu_mulai' => ['waktu_mulai' => '25:00', 'waktu_selesai' => '16.00'],
            'waktu_selesai' => ['waktu_mulai' => '14.00', 'waktu_selesai' => '09.00'],
        ];

        foreach ($kasus as $kolomGalat => $jam) {
            try {
                $service->ajukan($this->buatDrafGedung(), $this->dataFormGedungDasar() + $jam);
                $this->fail("Pengajuan dengan jam tidak valid pada {$kolomGalat} seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($kolomGalat, $e->errors());
            }
        }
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
                    'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
                    'jenis_pemohon' => 'Ormawa',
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
                    'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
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

        // Verifikasi nomor surat, keduanya tergabung di kategori Layanan Permohonan dengan klasifikasi berbeda
        $this->assertSame(KodeSurat::PP, $dokumenPP->kode_surat);
        $this->assertSame(KategoriNomorSurat::Permohonan, $dokumenPP->kategori_nomor);
        $this->assertSame(1, $dokumenPP->nomor_urut);
        $this->assertStringContainsString('/PP/', $dokumenPP->nomor_surat);

        $this->assertSame(KodeSurat::PIK, $dokumenPIK->kode_surat);
        $this->assertSame(KategoriNomorSurat::Permohonan, $dokumenPIK->kategori_nomor);
        $this->assertSame(2, $dokumenPIK->nomor_urut);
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

        // Dasbor mahasiswa (panel Layanan Saya) menampilkan kedua lembar surat pada aksi Lihat/Unduh
        $respDasbor = $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor'));
        $respDasbor->assertOk()
            ->assertSee('2 lembar surat terbit')
            ->assertSee('Lihat (2)')
            ->assertSee('Unduh (2)')
            ->assertSee($dokumenPP->nomor_surat)
            ->assertSee($dokumenPIK->nomor_surat)
            ->assertSee(route('dokumen.lihat', $dokumenPP->id), false)
            ->assertSee(route('dokumen.lihat', $dokumenPIK->id), false);

        // Halaman Layanan Saya menampilkan informasi 2 dokumen terbit
        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.layanan-saya'))
            ->assertOk()
            ->assertSee('2 dokumen terbit');
    }

    public function test_penerbitan_mode_gedung_saja_hanya_menerbitkan_pp_tanpa_pik(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M65-GEDUNG-PP-ONLY',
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
                    'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_SAJA,
                    'jenis_pemohon' => 'Ormawa',
                    'nama_ormawa' => 'HIMATIF FRS UTS',
                    'nama' => 'Koordinator Ormawa Kampus',
                    'nim' => '2201010077',
                    'prodi' => 'Teknik Informatika',
                    'no_hp' => '081234567877',
                    'nama_gedung' => 'Gedung Rektorat Lantai 3',
                    'ruangan_digunakan' => 'Aula Rektorat',
                    'agenda_kegiatan' => 'Rapat Kerja Tahunan 2026',
                    'tanggal_mulai' => '2026-12-06',
                    'waktu_mulai' => '09.00',
                    'tanggal_selesai' => '2026-12-06',
                    'waktu_selesai' => '15.00',
                    'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
                ],
            ],
        ]);

        app(TransisiStatusService::class)->setujui($pengajuan, $this->adminFakultas, 'Disetujui hanya surat permohonan gedung.');

        $peminjamanGedung = app(PenerbitanService::class)
            ->terbitkanPeminjamanGedungAtomik($pengajuan, $this->adminFakultas);

        $this->assertNotNull($peminjamanGedung->dokumen_pengantar_id);
        $this->assertNull($peminjamanGedung->dokumen_izin_id);
        $this->assertSame(KodeSurat::PP, $peminjamanGedung->dokumenPengantar->kode_surat);
        $this->assertSame(StatusDokumen::Sah, $peminjamanGedung->dokumenPengantar->status);
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);

        $susunan = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $this->layananGedung,
            $pengajuan->fresh()->snapshot_data['data_form']
        );
        $this->assertSame(['permohonan'], array_column($susunan, 'kunci'));
        $this->assertSame(1, $pengajuan->fresh()->dokumenSahSemua()->count());
    }

    public function test_penerbitan_mode_izin_saja_hanya_menerbitkan_pik(): void
    {
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-M65-GEDUNG-PIK',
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
                    'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
                    'jenis_pemohon' => 'Ormawa',
                    'nama_ormawa' => 'HIMATIF FRS UTS',
                    'nama' => 'Koordinator Ormawa Kampus',
                    'nim' => '2201010077',
                    'prodi' => 'Teknik Informatika',
                    'no_hp' => '081234567877',
                    'tempat_kegiatan' => 'Ruang Publik Kreatif & Gedung CH',
                    'agenda_kegiatan' => 'Seminar Teknologi Nasional 2026',
                    'tanggal_mulai' => '2026-12-05',
                    'waktu_mulai' => '08.30',
                    'tanggal_selesai' => '2026-12-05',
                    'waktu_selesai' => '16.00',
                ],
            ],
        ]);

        app(TransisiStatusService::class)->setujui($pengajuan, $this->adminFakultas, 'Disetujui untuk izin kegiatan.');

        $peminjamanGedung = app(PenerbitanService::class)
            ->terbitkanPeminjamanGedungAtomik($pengajuan, $this->adminFakultas);

        $this->assertNull($peminjamanGedung->dokumen_pengantar_id);
        $this->assertNotNull($peminjamanGedung->dokumen_izin_id);
        $this->assertSame(KodeSurat::PIK, $peminjamanGedung->dokumenIzin->kode_surat);
        $this->assertSame(StatusDokumen::Sah, $peminjamanGedung->dokumenIzin->status);
        $this->assertSame('', $peminjamanGedung->nama_gedung);
        $this->assertSame('', $peminjamanGedung->ruangan_digunakan);
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);

        $susunan = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $this->layananGedung,
            $pengajuan->fresh()->snapshot_data['data_form']
        );
        $this->assertSame(['izin'], array_column($susunan, 'kunci'));
        $htmlIzin = view($susunan[0]['view'], $susunan[0]['data'])->render();
        $this->assertStringContainsString('Tempat', $htmlIzin);
        $this->assertStringContainsString('Ruang Publik Kreatif &amp; Gedung CH', $htmlIzin);
        $this->assertStringNotContainsString('Lokasi / Gedung', $htmlIzin);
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
                    'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
                    'jenis_pemohon' => 'Perorangan',
                    'nama_gedung' => 'Gedung Serbaguna',
                    'ruangan_digunakan' => 'Lantai 1',
                    'agenda_kegiatan' => 'Pameran Karya Robotika Mahasiswa',
                    'tanggal_mulai' => '2026-12-15',
                    'tanggal_selesai' => '2026-12-15',
                    'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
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

    public function test_surat_izin_kegiatan_label_identitas_mengikuti_peran_pemohon(): void
    {
        $this->seed(ProdiSeeder::class);
        $prodi = Prodi::where('kode', 'IF')->firstOrFail();
        $isian = [
            'jenis_pemohon' => 'Perorangan',
            'nama_gedung' => 'Gedung Rektorat',
            'ruangan_digunakan' => 'Aula Utama',
            'agenda_kegiatan' => 'Seminar Nasional',
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-18',
            'waktu_mulai' => '08.00',
            'waktu_selesai' => '12.00',
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
            'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
        ];

        $susunanMahasiswa = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $this->layananGedung,
            $isian
        );
        $izinMahasiswa = collect($susunanMahasiswa)->firstWhere('kunci', 'izin');
        $this->assertNotNull($izinMahasiswa);
        $htmlMahasiswa = view($izinMahasiswa['view'], $izinMahasiswa['data'])->render();
        $this->assertStringContainsString('>NIM</td>', $htmlMahasiswa);
        $this->assertStringContainsString('2201010077', $htmlMahasiswa);
        $this->assertStringNotContainsString('NIM / NIDN', $htmlMahasiswa);
        $this->assertStringNotContainsString('>NIDN/NIP</td>', $htmlMahasiswa);

        $dosen = User::factory()->create(['name' => 'Dosen Pengaju Gedung']);
        $dosen->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::factory()->create([
            'user_id' => $dosen->id,
            'nidn' => '0812345678',
            'prodi_id' => $prodi->id,
        ]);

        $susunanDosen = app(PenerbitanService::class)->susunPratinjauPemohon(
            $dosen->fresh(['profilDosen.prodi']),
            $this->layananGedung,
            $isian
        );
        $izinDosen = collect($susunanDosen)->firstWhere('kunci', 'izin');
        $this->assertNotNull($izinDosen);
        $htmlDosen = view($izinDosen['view'], $izinDosen['data'])->render();
        $this->assertStringContainsString('>NIDN/NIP</td>', $htmlDosen);
        $this->assertStringContainsString('0812345678', $htmlDosen);
        $this->assertStringNotContainsString('NIM / NIDN', $htmlDosen);
        $this->assertStringNotContainsString('>NIM</td>', $htmlDosen);
    }
}
