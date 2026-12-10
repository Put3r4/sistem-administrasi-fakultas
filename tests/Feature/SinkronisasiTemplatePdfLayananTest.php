<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorSurat;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\PdfRegistry;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SinkronisasiTemplatePdfLayananTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->admin = User::factory()->create([
            'name' => 'Admin Fakultas Uji',
            'email' => 'admin.pdf@frs.uts.ac.id',
        ]);
        $this->admin->tetapkanPeran(PeranKode::AdminFakultas);

        $this->mahasiswa = User::factory()->create([
            'name' => 'Mahasiswa Uji PDF',
            'email' => 'mhs.pdf@mhs.uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);

        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '2201010123',
            'angkatan' => '2022',
            'no_wa' => '081234567890',
        ]);
    }

    public function test_semua_layanan_aktif_berdokumen_tersinkronisasi_dengan_pdf_registry_dan_view_blade(): void
    {
        /** @var PdfRegistry $pdfRegistry */
        $pdfRegistry = app(PdfRegistry::class);

        $layananAktifBerdokumen = Layanan::query()
            ->where('is_active', true)
            ->where('kerangka_pdf', '!=', 'tanpa_dokumen')
            ->get();

        $this->assertGreaterThan(0, $layananAktifBerdokumen->count());

        foreach ($layananAktifBerdokumen as $layanan) {
            $this->assertNotEmpty(
                $layanan->template_pdf,
                "Layanan '{$layanan->nama}' ({$layanan->kode}) wajib memiliki template_pdf di katalog."
            );

            $view = $pdfRegistry->viewUntuk($layanan);
            $this->assertSame($layanan->template_pdf, $view);
            $this->assertTrue(
                View::exists($view),
                "Berkas Blade '{$view}' untuk layanan '{$layanan->nama}' ({$layanan->kode}) tidak ditemukan."
            );

            // Pastikan fallback PdfRegistry juga terdaftar saat template_pdf null
            $layananTanpaKolomTemplate = clone $layanan;
            $layananTanpaKolomTemplate->template_pdf = null;
            $this->assertSame(
                $view,
                $pdfRegistry->viewUntuk($layananTanpaKolomTemplate),
                "PdfRegistry wajib memiliki fallback terdaftar untuk layanan '{$layanan->nama}' ({$layanan->kode})."
            );
        }
    }

    public function test_pratinjau_pdf_berhasil_untuk_semua_layanan_aktif_berdokumen(): void
    {
        /** @var PenerbitanService $penerbitanService */
        $penerbitanService = app(PenerbitanService::class);

        $layananAktifBerdokumen = Layanan::query()
            ->where('is_active', true)
            ->where('kerangka_pdf', '!=', 'tanpa_dokumen')
            ->get();

        foreach ($layananAktifBerdokumen as $layanan) {
            $pengajuan = Pengajuan::create([
                'user_id' => $this->mahasiswa->id,
                'layanan_id' => $layanan->id,
                'nomor_tiket' => 'FRS-2026-'.strtoupper(substr(md5($layanan->kode), 0, 6)),
                'status' => StatusPengajuan::Disetujui,
                'snapshot_data' => [
                    'pemohon' => [
                        'nama' => $this->mahasiswa->name,
                        'nim' => '2201010123',
                        'nidn' => '0801019001',
                        'prodi' => 'Teknik Informatika',
                        'semester' => 'V (Lima)',
                        'angkatan' => '2022',
                        'tahun_akademik' => 'Ganjil 2026/2027',
                        'no_hp' => '081234567890',
                    ],
                    'data_form' => [
                        'judul_penelitian' => 'Analisis Sistem Informasi Akademik',
                        'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                        'instansi_tujuan' => 'BPS Kabupaten Sumbawa',
                        'nama_instansi' => 'BPS Kabupaten Sumbawa',
                        'alamat_instansi' => 'Jl. Garuda No. 10 Sumbawa',
                        'rincian_data' => 'Data statistik pendidikan 2024-2026',
                        'tempat_kunjungan' => 'PT Amman Mineral Nusa Tenggara',
                        'alamat_perusahaan' => 'Batu Hijau, Sumbawa Barat',
                        'tujuan_kunjungan' => 'Studi lapangan otomasi industri',
                        'tanggal_kunjungan' => '2026-12-15',
                        'keperluan_rekomendasi' => 'Pendaftaran Beasiswa Unggulan 2026',
                        'tanggal_mulai' => '2026-12-10',
                        'tanggal_selesai' => '2026-12-20',
                        'nama_gedung' => 'Gedung Rektorat UTS',
                        'ruangan_digunakan' => 'Aula Utama',
                        'agenda_kegiatan' => 'Seminar Nasional Teknologi',
                    ],
                ],
            ]);

            $pdf = $penerbitanService->pratinjau($pengajuan, $this->admin);
            $binary = $pdf->output();

            $this->assertStringStartsWith(
                '%PDF-',
                $binary,
                "Pratinjau PDF layanan '{$layanan->nama}' ({$layanan->kode}) gagal menghasilkan berkas PDF valid."
            );
        }
    }

    public function test_pratinjau_dan_terbitkan_tiga_layanan_kartu_mandiri_05_berhasil(): void
    {
        /** @var PenerbitanService $penerbitanService */
        $penerbitanService = app(PenerbitanService::class);

        $kasus = [
            '05_data_penelitian' => [
                'judul_penelitian' => 'Prediksi Curah Hujan Sumbawa',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'instansi_tujuan' => 'BMKG Stasiun Meteorologi Sumbawa',
                'alamat_instansi' => 'Jl. Raya Bandara Sultan Kaharuddin',
                'rincian_data' => 'Data curah hujan harian 2020-2025',
            ],
            '05_kunjungan_industri' => [
                'tempat_kunjungan' => 'PLTMG Sumbawa',
                'alamat_perusahaan' => 'Labuhan Badas, Sumbawa',
                'tujuan_kunjungan' => 'Kunjungan studi pembangkit listrik',
                'tanggal_kunjungan' => '2026-12-18',
            ],
            '05_rekomendasi_prodi' => [
                'instansi_tujuan' => 'Kementerian Pendidikan Tinggi',
                'keperluan_rekomendasi' => 'Beasiswa Prestasi Akademik Nasional',
            ],
        ];

        foreach ($kasus as $kode => $dataForm) {
            $layanan = Layanan::where('kode', $kode)->firstOrFail();

            $pengajuan = Pengajuan::create([
                'user_id' => $this->mahasiswa->id,
                'layanan_id' => $layanan->id,
                'nomor_tiket' => 'FRS-2026-'.strtoupper(substr(md5($kode.'-terbit'), 0, 6)),
                'status' => StatusPengajuan::Disetujui,
                'snapshot_data' => [
                    'pemohon' => [
                        'nama' => $this->mahasiswa->name,
                        'nim' => '2201010123',
                        'prodi' => 'Teknik Informatika',
                        'semester' => 'VII (Tujuh)',
                        'angkatan' => '2022',
                        'tahun_akademik' => 'Ganjil 2026/2027',
                        'kontak_cetak' => '081234567890',
                    ],
                    'data_form' => $dataForm,
                ],
            ]);

            $dokumen = $penerbitanService->terbitkan($pengajuan, $this->admin);

            $this->assertNotEmpty($dokumen->nomor_surat);
            $this->assertTrue(Storage::disk('local')->exists($dokumen->path_berkas));
            $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);
        }
    }

    public function test_berkas_residu_kerangka_pdf_tak_terpakai_sudah_dihapus(): void
    {
        $this->assertFalse(View::exists('pdf.layouts.kerangka-2'));
        $this->assertFalse(View::exists('pdf.layouts.kerangka-3'));
    }

    public function test_seeding_ulang_katalog_tidak_mereset_penghitung_nomor_dan_penomoran_bebas_duplikat(): void
    {
        /** @var PenerbitanService $penerbitanService */
        $penerbitanService = app(PenerbitanService::class);
        $layanan = Layanan::where('kode', '05_data_penelitian')->firstOrFail();

        $buatPengajuan = function (string $suffix) use ($layanan): Pengajuan {
            return Pengajuan::create([
                'user_id' => $this->mahasiswa->id,
                'layanan_id' => $layanan->id,
                'nomor_tiket' => 'FRS-2026-'.strtoupper(substr(md5('urut-'.$suffix), 0, 6)),
                'status' => StatusPengajuan::Disetujui,
                'snapshot_data' => [
                    'pemohon' => [
                        'nama' => $this->mahasiswa->name,
                        'nim' => '2201010123',
                        'prodi' => 'Teknik Informatika',
                    ],
                    'data_form' => [
                        'judul_penelitian' => 'Uji Penomoran '.$suffix,
                        'instansi_tujuan' => 'Instansi Uji',
                        'alamat_instansi' => 'Sumbawa',
                        'rincian_data' => 'Data Uji',
                    ],
                ],
            ]);
        };

        $dok1 = $penerbitanService->terbitkan($buatPengajuan('1'), $this->admin);
        $this->assertSame(1, $dok1->nomor_urut);

        // Jalankan ulang seeder katalog — counter tidak boleh tereset ke 0
        $this->seed(LayananKatalogSeeder::class);

        $dok2 = $penerbitanService->terbitkan($buatPengajuan('2'), $this->admin);
        $this->assertSame(2, $dok2->nomor_urut);
        $this->assertNotSame($dok1->nomor_surat, $dok2->nomor_surat);

        // Simulasikan counter tertinggal / tereset manual ke 0 — PenomoranService tetap aman dari duplikat
        PenghitungNomorSurat::where('tahun', 2026)->update(['nomor_terakhir' => 0]);

        $dok3 = $penerbitanService->terbitkan($buatPengajuan('3'), $this->admin);
        $this->assertSame(3, $dok3->nomor_urut);
        $this->assertNotSame($dok2->nomor_surat, $dok3->nomor_surat);
    }

    public function test_terbitkan_semua_layanan_aktif_berdokumen_sukses_tanpa_duplikat_nomor(): void
    {
        /** @var PenerbitanService $penerbitanService */
        $penerbitanService = app(PenerbitanService::class);

        $layananAktifBerdokumen = Layanan::query()
            ->where('is_active', true)
            ->where('kerangka_pdf', '!=', 'tanpa_dokumen')
            ->orderBy('urutan')
            ->get();

        $nomorSuratTerbit = [];

        foreach ($layananAktifBerdokumen as $idx => $layanan) {
            $pengajuan = Pengajuan::create([
                'user_id' => $this->mahasiswa->id,
                'layanan_id' => $layanan->id,
                'nomor_tiket' => sprintf('FRS-2026-9%05d', $idx + 1),
                'status' => StatusPengajuan::Disetujui,
                'snapshot_data' => [
                    'pemohon' => [
                        'nama' => $this->mahasiswa->name,
                        'nim' => '2201010123',
                        'nidn' => '0801019001',
                        'prodi' => 'Teknik Informatika',
                        'semester' => 'VII (Tujuh)',
                        'angkatan' => '2022',
                        'tahun_akademik' => 'Ganjil 2026/2027',
                        'kontak_cetak' => '081234567890',
                    ],
                    'data_form' => [
                        'judul_penelitian' => 'Penelitian Uji '.$layanan->kode,
                        'instansi_tujuan' => 'BPS Kabupaten Sumbawa',
                        'nama_instansi' => 'BPS Kabupaten Sumbawa',
                        'alamat_instansi' => 'Jl. Garuda No. 10 Sumbawa',
                        'rincian_data' => 'Data statistik 2025-2026',
                        'tempat_kunjungan' => 'PT Amman Mineral',
                        'alamat_perusahaan' => 'Batu Hijau, Sumbawa Barat',
                        'tujuan_kunjungan' => 'Kunjungan industri',
                        'tanggal_kunjungan' => '2026-12-20',
                        'keperluan_rekomendasi' => 'Beasiswa Prestasi',
                        'tanggal_mulai' => '2026-12-10',
                        'tanggal_selesai' => '2026-12-20',
                        'nama_gedung' => 'Gedung Rektorat UTS',
                        'ruangan_digunakan' => 'Aula Utama',
                        'agenda_kegiatan' => 'Seminar Nasional',
                    ],
                ],
            ]);

            if ($layanan->kode === '15_16') {
                PendaftaranYudisium::create([
                    'pengajuan_id' => $pengajuan->id,
                    'dosen_pa_id' => $this->admin->id,
                    'status_pa' => 'Disetujui',
                    'ipk_kumulatif' => 3.75,
                    'total_sks_lulus' => 144,
                    'tanggal_lulus' => '2026-12-01',
                    'judul_skripsi' => 'Sistem Administrasi Fakultas Terpadu',
                ]);
            }

            if ($layanan->kode === '13') {
                $snapshot = $pengajuan->snapshot_data;
                $snapshot['hasil_turnitin'] = [
                    'persentase_similaritas' => 12,
                    'status_kelolosan' => 'LOLOS',
                    'kategori' => 'Layak Sidang',
                    'tanggal_pemeriksaan' => '03/12/2026',
                    'keterangan_anjuran' => 'Memenuhi syarat uji kemiripan.',
                ];
                $pengajuan->update(['snapshot_data' => $snapshot]);

                $slotLaporan = $layanan->persyaratan()->where('kode_slot', 'turnitin_laporan')->first();
                Storage::disk('local')->put("turnitin/2026/12/laporan_uji_{$idx}.pdf", '%PDF-1.4 dummy');
                $laporan = Berkas::create([
                    'pengajuan_id' => $pengajuan->id,
                    'persyaratan_id' => $slotLaporan?->id,
                    'jenis' => JenisBerkas::Persyaratan->value,
                    'nama_asli' => 'laporan_turnitin_lengkap.pdf',
                    'path_privat' => "turnitin/2026/12/laporan_uji_{$idx}.pdf",
                    'mime' => 'application/pdf',
                    'ukuran' => 14,
                    'hash_sha256' => hash('sha256', '%PDF-1.4 dummy'),
                    'versi' => 1,
                    'aktif' => true,
                    'sensitif' => true,
                    'diunggah_oleh' => $this->admin->id,
                ]);
                $snapshot = $pengajuan->fresh()->snapshot_data;
                $snapshot['hasil_turnitin']['laporan_berkas_id'] = $laporan->id;
                $pengajuan->update(['snapshot_data' => $snapshot]);
            }

            $dokumen = $penerbitanService->terbitkan($pengajuan, $this->admin);

            $this->assertNotEmpty($dokumen->nomor_surat, "Layanan {$layanan->kode} harus menghasilkan nomor surat.");
            $this->assertNotContains($dokumen->nomor_surat, $nomorSuratTerbit, "Nomor surat {$dokumen->nomor_surat} duplikat pada layanan {$layanan->kode}.");
            $nomorSuratTerbit[] = $dokumen->nomor_surat;
            $this->assertTrue(Storage::disk('local')->exists($dokumen->path_berkas), "Berkas PDF layanan {$layanan->kode} harus tersimpan.");
            $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);
        }

        $this->assertCount($layananAktifBerdokumen->count(), $nomorSuratTerbit);
    }

    public function test_katalog_dosen_melihat_tiga_layanan_05_dan_hak_atas_nama_prodi(): void
    {
        $prodi = Prodi::where('kode', 'IF')->firstOrFail();
        $kaprodi = User::factory()->create(['name' => 'Ir. Muhammad Ikhsan, M.Kom.']);
        $kaprodi->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create(['user_id' => $kaprodi->id, 'prodi_id' => $prodi->id, 'nidn' => '0810108001', 'no_wa' => '081298765431']);
        JabatanDosen::create(['dosen_id' => $kaprodi->id, 'prodi_id' => $prodi->id, 'jenis' => JenisJabatan::Kaprodi->value, 'mulai' => now()->subMonths(6)]);

        $sekprodi = User::factory()->create(['name' => 'Siti Rahmawati, S.Kom.']);
        $sekprodi->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create(['user_id' => $sekprodi->id, 'prodi_id' => $prodi->id, 'nidn' => '0810108002', 'no_wa' => '081298765432']);
        JabatanDosen::create(['dosen_id' => $sekprodi->id, 'prodi_id' => $prodi->id, 'jenis' => JenisJabatan::Sekprodi->value, 'mulai' => now()->subMonths(6)]);

        $dosenBiasa = User::factory()->create(['name' => 'Dosen Biasa, S.T.']);
        $dosenBiasa->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create(['user_id' => $dosenBiasa->id, 'prodi_id' => $prodi->id, 'nidn' => '0810108003', 'no_wa' => '081298765433']);

        // Semua dosen tidak lagi melihat Surat Permohonan Data Penelitian; tetap melihat Rekomendasi Prodi
        foreach ([$kaprodi, $sekprodi, $dosenBiasa] as $dosen) {
            $response = $this->actingAs($dosen)->withSession(['peran_aktif' => 'dosen'])->get(route('layanan'));
            $response->assertOk();
            $response->assertDontSee('Surat Permohonan Data Penelitian');
            $response->assertSee('Surat Rekomendasi Program Studi');
        }

        // Kunjungan Industri hanya tampil untuk Kaprodi & Sekprodi aktif, tidak untuk dosen biasa
        $this->actingAs($dosenBiasa)->withSession(['peran_aktif' => 'dosen'])->get(route('layanan'))
            ->assertDontSee('Surat Izin Kunjungan Industri / Lapangan');
        $this->actingAs($kaprodi)->withSession(['peran_aktif' => 'dosen'])->get(route('layanan'))
            ->assertSee('Surat Izin Kunjungan Industri / Lapangan');
        $this->actingAs($sekprodi)->withSession(['peran_aktif' => 'dosen'])->get(route('layanan'))
            ->assertSee('Surat Izin Kunjungan Industri / Lapangan');

        $layananData = Layanan::where('kode', '05_data_penelitian')->firstOrFail();
        $layananKunjungan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();
        $layananRekomendasi = Layanan::where('kode', '05_rekomendasi_prodi')->firstOrFail();

        // Data Penelitian diblokir (403) untuk seluruh akun dosen termasuk Kaprodi & Sekprodi
        foreach ([$kaprodi, $sekprodi, $dosenBiasa] as $dosen) {
            $this->actingAs($dosen)->withSession(['peran_aktif' => 'dosen'])
                ->get(route('dasbor.dosen.ajukan.buat', $layananData->slug))
                ->assertForbidden();
        }

        // Kunjungan Industri diblokir (403) bagi dosen biasa; Kaprodi & Sekprodi terkunci ke Program Studi
        $this->actingAs($dosenBiasa)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layananKunjungan->slug))
            ->assertForbidden();
        $this->actingAs($kaprodi)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layananKunjungan->slug))
            ->assertOk()
            ->assertSee('Diajukan Atas Nama Program Studi');
        $this->actingAs($sekprodi)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layananKunjungan->slug))
            ->assertOk()
            ->assertSee('Diajukan Atas Nama Program Studi');

        // Rekomendasi Prodi tetap dapat memilih Atas Nama bagi Kaprodi & Sekprodi, tidak untuk dosen biasa
        $this->actingAs($dosenBiasa)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layananRekomendasi->slug))
            ->assertOk()
            ->assertDontSee('Atas Nama Pengajuan');
        $this->actingAs($kaprodi)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layananRekomendasi->slug))
            ->assertOk()
            ->assertSee('Atas Nama Pengajuan');
        $this->actingAs($sekprodi)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layananRekomendasi->slug))
            ->assertOk()
            ->assertSee('Atas Nama Pengajuan');
    }

    public function test_hanya_kaprodi_dan_sekprodi_aktif_yang_melihat_pilihan_atas_nama_prodi(): void
    {
        $prodi = Prodi::where('kode', 'IF')->firstOrFail();
        $layananKunjungan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();

        $dosenKedaluarsa = User::factory()->create(['name' => 'Dosen Kedaluarsa, S.T.']);
        $dosenKedaluarsa->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create(['user_id' => $dosenKedaluarsa->id, 'prodi_id' => $prodi->id, 'nidn' => '0810108004', 'no_wa' => '081298765434']);
        JabatanDosen::create(['dosen_id' => $dosenKedaluarsa->id, 'prodi_id' => $prodi->id, 'jenis' => JenisJabatan::Kaprodi->value, 'mulai' => now()->subYear(), 'berakhir' => now()->subDay()->toDateString()]);

        $layananRekomendasi = Layanan::where('kode', '05_rekomendasi_prodi')->firstOrFail();

        $this->actingAs($dosenKedaluarsa)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layananKunjungan->slug))
            ->assertForbidden();

        $this->actingAs($dosenKedaluarsa)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layananRekomendasi->slug))
            ->assertOk()
            ->assertDontSee('Atas Nama Pengajuan');

        $this->actingAs($this->mahasiswa)->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.ajukan.buat', $layananKunjungan->slug))
            ->assertOk()
            ->assertSee('Surat Izin Kunjungan Industri / Lapangan')
            ->assertDontSee('Atas Nama Pengajuan');

        auth()->logout();
        $this->get(route('dasbor.dosen.ajukan.buat', $layananKunjungan->slug))
            ->assertRedirectContains('/login');
    }

    public function test_dosen_biasa_dan_mahasiswa_ditolak_atas_nama_program_studi(): void
    {
        $prodi = Prodi::where('kode', 'IF')->firstOrFail();
        $dosenBiasa = User::factory()->create(['name' => 'Dosen Biasa, S.T.']);
        $dosenBiasa->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create(['user_id' => $dosenBiasa->id, 'prodi_id' => $prodi->id, 'nidn' => '0810108003', 'no_wa' => '081298765433']);

        $layanan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();
        $dataForm = [
            'atas_nama' => 'Program Studi',
            'tempat_kunjungan' => 'PT Amman Mineral',
            'alamat_perusahaan' => 'Batu Hijau, Sumbawa Barat',
            'tujuan_kunjungan' => 'Kunjungan studi',
            'tanggal_kunjungan' => '2026-12-20',
        ];

        $layananRekomendasi = Layanan::where('kode', '05_rekomendasi_prodi')->firstOrFail();

        try {
            $this->pengajuanService()->simpanDraf($dosenBiasa, $layanan, $dataForm);
            $this->fail('Dosen biasa tidak boleh menyimpan draf kunjungan industri.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('layanan', $e->errors());
        }

        $pengajuanDosen = $this->pengajuanService()->simpanDraf($dosenBiasa, $layananRekomendasi, [
            'atas_nama' => 'Program Studi',
            'keperluan_rekomendasi' => 'Mengikuti seleksi hibah penelitian',
        ]);
        try {
            $this->pengajuanService()->ajukan($pengajuanDosen, []);
            $this->fail('Dosen biasa tidak boleh lolos atas nama Program Studi.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('atas_nama', $e->errors());
        }

        $pengajuanMhs = $this->pengajuanService()->simpanDraf($this->mahasiswa, $layanan, $dataForm);
        try {
            $this->pengajuanService()->ajukan($pengajuanMhs, []);
            $this->fail('Mahasiswa tidak boleh lolos atas nama Program Studi.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('atas_nama', $e->errors());
        }
    }

    public function test_kaprodi_dan_sekprodi_bisa_atas_nama_program_studi_dengan_jabatan_lengkap(): void
    {
        $prodi = Prodi::where('kode', 'IF')->firstOrFail();
        $kasus = [];

        foreach ([JenisJabatan::Kaprodi, JenisJabatan::Sekprodi] as $jabatan) {
            $pejabat = User::factory()->create(['name' => $jabatan->label().' Uji']);
            $pejabat->tetapkanPeran(PeranKode::Dosen);
            ProfilDosen::create(['user_id' => $pejabat->id, 'prodi_id' => $prodi->id, 'nidn' => '08101080'.str_pad((string) count($kasus) + 1, 2, '0', STR_PAD_LEFT), 'no_wa' => '08129876543'.count($kasus)]);
            JabatanDosen::create(['dosen_id' => $pejabat->id, 'prodi_id' => $prodi->id, 'jenis' => $jabatan->value, 'mulai' => now()->subMonths(6)]);
            $kasus[$jabatan->value] = $pejabat;
        }

        $layanan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();

        foreach ($kasus as $kodeJabatan => $pejabat) {
            $pengajuan = $this->pengajuanService()->simpanDraf($pejabat, $layanan, [
                'atas_nama' => 'Program Studi',
                'tempat_kunjungan' => 'PT Amman Mineral',
                'alamat_perusahaan' => 'Batu Hijau, Sumbawa Barat',
                'tujuan_kunjungan' => $kodeJabatan === 'kaprodi' ? 'Kunjungan resmi Program Studi' : 'Kunjungan resmi Sekretariat Program Studi',
                'tanggal_kunjungan' => '2026-12-20',
            ]);
            $pengajuan = $pengajuan->fresh(['user.profilDosen']);

            $diajukan = $this->pengajuanService()->ajukan($pengajuan, []);
            $this->assertSame('Program Studi', $diajukan->snapshot_data['data_form']['atas_nama']);
            $this->assertSame(JenisJabatan::from($kodeJabatan)->label(), $diajukan->snapshot_data['data_form']['jabatan_pengaju']);
            $this->assertNotEmpty($diajukan->snapshot_data['data_form']['nama_program_studi']);

            $pengajuan->status = StatusPengajuan::Disetujui;
            $pengajuan->save();
            $dokumen = app(PenerbitanService::class)->terbitkan($pengajuan->fresh(['user.profilDosen']), $this->admin);
            $html = view(app(PdfRegistry::class)->viewUntuk($layanan), $this->dataViewProdi($diajukan))->render();
            $this->assertStringContainsString(JenisJabatan::from($kodeJabatan)->label(), $html);
            $this->assertStringNotContainsString('Kaprodi', $html);
            $this->assertStringNotContainsString('Sekprodi', $html);
            $this->assertNotEmpty($dokumen->nomor_surat);
        }
    }

    private function pengajuanService(): PengajuanService
    {
        return app(PengajuanService::class);
    }

    private function dataViewProdi(Pengajuan $pengajuan): array
    {
        $reflection = new \ReflectionMethod(PenerbitanService::class, 'bangunDataViewSurat');
        $reflection->setAccessible(true);
        $pengajuan->loadMissing(['layanan', 'user.profilMahasiswa.prodi', 'user.profilDosen.prodi', 'anggotaKelompok.prodi', 'pengajuanSebelumnya.dokumenSah', 'yudisium']);

        return $reflection->invoke(app(PenerbitanService::class), $pengajuan, '001/UTS/FRS/SPP/XII/2026', 'CONTOHTOKENVERIFIKASI', 'data:image/png;base64,iVBORw0KGgo=', false, null);
    }
}
