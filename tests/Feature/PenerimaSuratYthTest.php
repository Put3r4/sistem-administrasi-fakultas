<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\PenerbitanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PenerimaSuratYthTest extends TestCase
{
    use RefreshDatabase;

    private const ALAMAT = 'Jl. Pendidikan No. 123, Mataram';

    protected User $mahasiswa;

    protected User $dosen;

    protected User $admin;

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

        $prodi = Prodi::where('kode', 'IF')->firstOrFail();

        $this->mahasiswa = User::factory()->mahasiswa()->create(['nama' => 'Siti Aminah']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $prodi->id,
            'nim' => '2201010001',
            'angkatan' => '2022',
        ]);

        $this->dosen = User::factory()->dosen()->create(['nama' => 'Ahmad Dahlan']);
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'nidn' => '0812345678',
            'prodi_id' => $prodi->id,
            'gelar' => 'S.T., M.T.',
            'no_wa' => '081234567890',
        ]);

        $this->admin = User::factory()->adminFakultas()->create();
        $dekan = User::factory()->dekan()->create(['nama' => 'Muhamad Hidayat, Ph.D']);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);
    }

    public function test_form_pemohon_tidak_memiliki_kolom_jabatan_atau_pejabat_tujuan(): void
    {
        foreach (['06', '08', '05_izin_penelitian_dosen', '05_izin_pengabdian_dosen'] as $kode) {
            $layanan = Layanan::where('kode', $kode)->firstOrFail();
            $kolom = $layanan->kolom->pluck('nama_kolom')->toArray();
            $this->assertNotContains('jabatan_tujuan', $kolom, "Layanan {$kode} masih memiliki jabatan_tujuan.");
        }

        $gedung = Layanan::where('kode', '05_peminjaman_gedung')->firstOrFail();
        $kolomGedung = $gedung->kolom->pluck('nama_kolom')->toArray();
        $this->assertNotContains('pejabat_tujuan_nama', $kolomGedung);
        $this->assertNotContains('pejabat_tujuan_jabatan', $kolomGedung);
    }

    public function test_yth_instansi_saja_tanpa_jabatan_dan_tanpa_alamat_di_blok_penerima(): void
    {
        $html = view('pdf.layanan-06-penelitian-ta', [
            'nomor_surat' => '001/UTS/FRS/SPP/XII/2026',
            'tanggal_terbit' => '3 Desember 2026',
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'alamat_instansi' => self::ALAMAT,
            'judul_penelitian' => 'Sistem Antrian Layanan',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'prodi' => 'Teknik Informatika',
            'nama_mahasiswa' => 'Siti Aminah',
            'nim' => '2201010001',
            'periode_penelitian' => '1 s.d. 30 Desember 2026',
            'kontak_cetak' => '081234567890',
            'pencantuman_penerima' => 'instansi',
            'penerima_jabatan' => '',
            'penerima_nama' => '',
        ])->render();

        $blok = $this->blokPenerima($html);
        $this->assertStringContainsString('Dinas Komunikasi dan Informatika', $blok);
        $this->assertStringContainsString('Tempat', $blok);
        $this->assertStringNotContainsString('Kepala Dinas', $blok);
        $this->assertStringNotContainsString(self::ALAMAT, $blok);
        $this->assertSame(1, substr_count($html, self::ALAMAT));
    }

    public function test_yth_nama_pejabat_menampilkan_jabatan_dan_nama_di_atas_instansi(): void
    {
        $html = view('pdf.layanan-06-penelitian-ta', [
            'nomor_surat' => '001/UTS/FRS/SPP/XII/2026',
            'tanggal_terbit' => '3 Desember 2026',
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'alamat_instansi' => self::ALAMAT,
            'judul_penelitian' => 'Sistem Antrian Layanan',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'prodi' => 'Teknik Informatika',
            'nama_mahasiswa' => 'Siti Aminah',
            'nim' => '2201010001',
            'periode_penelitian' => '1 s.d. 30 Desember 2026',
            'kontak_cetak' => '081234567890',
            'pencantuman_penerima' => 'nama_pejabat',
            'penerima_jabatan' => 'Kepala Direktorat',
            'penerima_nama' => 'Ir. Bambang',
        ])->render();

        $blok = $this->blokPenerima($html);
        $this->assertStringContainsString('Kepala Direktorat', $blok);
        $this->assertStringContainsString('Ir. Bambang', $blok);
        $this->assertStringContainsString('Dinas Komunikasi dan Informatika', $blok);
        $this->assertLessThan(strpos($blok, 'Dinas Komunikasi'), strpos($blok, 'Kepala Direktorat'));
    }

    public function test_data_penelitian_dan_kunjungan_tidak_memakai_awalan_pimpinan(): void
    {
        $dataPenelitian = view('pdf.layanan-05-data-penelitian', [
            'nomor_surat' => '001/UTS/FRS/SPP/XII/2026',
            'tanggal_terbit' => '3 Desember 2026',
            'instansi_tujuan' => 'Dinas Komunikasi dan Informatika',
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'alamat_instansi' => self::ALAMAT,
            'judul_penelitian' => 'Sistem Antrian',
            'rincian_data' => 'Data layanan',
            'pencantuman_penerima' => 'instansi',
            'penerima_jabatan' => '',
            'penerima_nama' => '',
        ])->render();
        $blokPenelitian = $this->blokPenerima($dataPenelitian);
        $this->assertStringContainsString('Dinas Komunikasi dan Informatika', $blokPenelitian);
        $this->assertStringNotContainsString('Pimpinan / Kepala', $blokPenelitian);
        $this->assertStringNotContainsString('Pimpinan Dinas', $blokPenelitian);

        $kunjungan = view('pdf.layanan-05-kunjungan-industri', [
            'nomor_surat' => '001/UTS/FRS/SPP/XII/2026',
            'tanggal_terbit' => '3 Desember 2026',
            'tempat_kunjungan' => 'Dinas Komunikasi dan Informatika',
            'nama_instansi' => 'Dinas Komunikasi dan Informatika',
            'alamat_perusahaan' => self::ALAMAT,
            'alamat_instansi' => self::ALAMAT,
            'tujuan_kunjungan' => 'Studi lapangan',
            'tanggal_kunjungan' => '10 Desember 2026',
            'pencantuman_penerima' => 'instansi',
            'penerima_jabatan' => '',
            'penerima_nama' => '',
        ])->render();
        $blokKunjungan = $this->blokPenerima($kunjungan);
        $this->assertStringContainsString('Dinas Komunikasi dan Informatika', $blokKunjungan);
        $this->assertStringNotContainsString('Pimpinan Dinas', $blokKunjungan);
        $this->assertStringContainsString('di Tempat', $blokKunjungan);
        $this->assertStringNotContainsString(self::ALAMAT, $blokKunjungan);
        $this->assertStringContainsString('Alamat Instansi', $kunjungan);
        $this->assertSame(1, substr_count($kunjungan, self::ALAMAT));
    }

    public function test_gedung_default_dppf_di_tempat_saja_tanpa_alamat_di_blok_penerima(): void
    {
        $html = view('pdf.gedung-permohonan-peminjaman', [
            'nomor_surat' => '001/UTS/FRS/PP/XII/2026',
            'tanggal_terbit' => '3 Desember 2026',
            'agenda_kegiatan' => 'Seminar Nasional',
            'nama_penyelenggara' => 'HIMATIF',
            'nama_gedung' => 'Gedung Rektorat',
            'ruangan_digunakan' => 'Aula Utama',
            'rentang_tanggal' => '18 Desember 2026',
            'waktu' => '08.00 - 12.00 WITA',
            'instansi_tujuan_alamat' => self::ALAMAT,
            'pencantuman_penerima' => 'instansi',
            'penerima_jabatan' => '',
            'penerima_nama' => '',
            'penerima_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
            'tujuan_gedung_kustom' => false,
        ])->render();

        $blok = $this->blokPenerima($html);
        $this->assertStringContainsString(PenerbitanService::PENERIMA_GEDUNG_DEFAULT, $blok);
        $this->assertStringContainsString('di -', $blok);
        $this->assertStringContainsString('Tempat', $blok);
        $this->assertStringNotContainsString(self::ALAMAT, $blok);
        $this->assertStringNotContainsString('Pimpinan Instansi Pengelola', $blok);
    }

    public function test_gedung_lainnya_menampilkan_alamat_kustom_di_bawah_yth_tanpa_di_tempat(): void
    {
        $alamatKustom = "Kepala Bagian Sarpras\nUniversitas Teknologi Sumbawa";
        $html = view('pdf.gedung-permohonan-peminjaman', [
            'nomor_surat' => '001/UTS/FRS/PP/XII/2026',
            'tanggal_terbit' => '3 Desember 2026',
            'agenda_kegiatan' => 'Seminar Nasional',
            'nama_penyelenggara' => 'HIMATIF',
            'nama_gedung' => 'Gedung Rektorat',
            'ruangan_digunakan' => 'Aula Utama',
            'rentang_tanggal' => '18 Desember 2026',
            'waktu' => '08.00 - 12.00 WITA',
            'instansi_tujuan_alamat' => $alamatKustom,
            'pencantuman_penerima' => 'instansi',
            'penerima_jabatan' => '',
            'penerima_nama' => '',
            'penerima_gedung' => $alamatKustom,
            'tujuan_gedung_kustom' => true,
        ])->render();

        $blok = $this->blokPenerima($html);
        $this->assertStringContainsString('Kepala Bagian Sarpras', $blok);
        $this->assertStringContainsString('Universitas Teknologi Sumbawa', $blok);
        $this->assertStringNotContainsString(PenerbitanService::PENERIMA_GEDUNG_DEFAULT, $blok);
        $this->assertStringNotContainsString('di -', $blok);
        $this->assertStringNotContainsString('Tempat', $blok);
    }

    public function test_gedung_nama_pejabat_menampilkan_jabatan_dan_nama_di_atas_dppf(): void
    {
        $html = view('pdf.gedung-permohonan-peminjaman', [
            'nomor_surat' => '001/UTS/FRS/PP/XII/2026',
            'tanggal_terbit' => '3 Desember 2026',
            'agenda_kegiatan' => 'Seminar Nasional',
            'nama_penyelenggara' => 'HIMATIF',
            'nama_gedung' => 'Gedung Rektorat',
            'ruangan_digunakan' => 'Aula Utama',
            'rentang_tanggal' => '18 Desember 2026',
            'waktu' => '08.00 - 12.00 WITA',
            'instansi_tujuan_alamat' => self::ALAMAT,
            'pencantuman_penerima' => 'nama_pejabat',
            'penerima_jabatan' => 'Kepala Direktorat',
            'penerima_nama' => 'Ir. Bambang',
            'penerima_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
        ])->render();

        $blok = $this->blokPenerima($html);
        $this->assertStringContainsString('Kepala Direktorat', $blok);
        $this->assertStringContainsString('Ir. Bambang', $blok);
        $this->assertStringContainsString(PenerbitanService::PENERIMA_GEDUNG_DEFAULT, $blok);
    }

    public function test_formulir_internal_tetap_hardcode_jabatan_universitas(): void
    {
        $cuti = view('pdf.layanan-10-cuti-akademik', [
            'nomor_surat' => '001/UTS/FRS/FCA/XII/2026',
            'nama_mahasiswa' => 'Siti Aminah',
            'pemohon' => ['nama' => 'Siti Aminah'],
        ])->render();
        $this->assertStringContainsString('Direktur Akademik', $cuti);

        $aktif = view('pdf.layanan-11-aktif-kembali', [
            'nomor_surat' => '001/UTS/FRS/FAK/XII/2026',
            'nama_mahasiswa' => 'Siti Aminah',
            'pemohon' => ['nama' => 'Siti Aminah'],
        ])->render();
        $this->assertStringContainsString('Wakil Rektor I Bidang Akademik dan Kemahasiswaan', $aktif);

        $pindah = view('pdf.layanan-12-pindah-universitas', [
            'nomor_surat' => '001/UTS/FRS/SPP/XII/2026',
            'nama_mahasiswa' => 'Siti Aminah',
            'pemohon' => ['nama' => 'Siti Aminah'],
        ])->render();
        $this->assertStringContainsString('Rektor Universitas Teknologi Sumbawa', $pindah);
    }

    public function test_pratinjau_pemohon_default_instansi_dan_gedung_default_dppf(): void
    {
        $layanan06 = Layanan::where('kode', '06')->firstOrFail();
        $susunan06 = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $layanan06,
            [
                'judul_penelitian' => 'Sistem Antrian',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'nama_instansi' => 'Dinas Komunikasi dan Informatika',
                'alamat_instansi' => self::ALAMAT,
            ]
        );
        $this->assertSame('instansi', $susunan06[0]['data']['pencantuman_penerima']);
        $this->assertSame('', $susunan06[0]['data']['penerima_jabatan']);

        $gedung = Layanan::where('kode', '05_peminjaman_gedung')->firstOrFail();
        $susunanGedung = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $gedung,
            [
                'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
                'jenis_pemohon' => 'Perorangan',
                'nama_gedung' => 'Gedung Rektorat',
                'ruangan_digunakan' => 'Aula Utama',
                'agenda_kegiatan' => 'Seminar Nasional',
                'tanggal_mulai' => '2026-12-18',
                'tanggal_selesai' => '2026-12-18',
                'waktu_mulai' => '08.00',
                'waktu_selesai' => '12.00',
                'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
            ]
        );
        $this->assertSame(['permohonan', 'izin'], array_column($susunanGedung, 'kunci'));
        $this->assertSame(PenerbitanService::PENERIMA_GEDUNG_DEFAULT, $susunanGedung[0]['data']['penerima_gedung']);
        $this->assertFalse($susunanGedung[0]['data']['tujuan_gedung_kustom']);
        $this->assertSame('instansi', $susunanGedung[0]['data']['pencantuman_penerima']);

        $susunanLainnya = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $gedung,
            [
                'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
                'jenis_pemohon' => 'Perorangan',
                'nama_gedung' => 'Gedung Rektorat',
                'ruangan_digunakan' => 'Aula Utama',
                'agenda_kegiatan' => 'Seminar Nasional',
                'tanggal_mulai' => '2026-12-18',
                'tanggal_selesai' => '2026-12-18',
                'waktu_mulai' => '08.00',
                'waktu_selesai' => '12.00',
                'jenis_tujuan_gedung' => PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
                'instansi_tujuan_alamat' => "Bagian Sarpras\nKampus UTS",
            ]
        );
        $this->assertTrue($susunanLainnya[0]['data']['tujuan_gedung_kustom']);
        $this->assertSame("Bagian Sarpras\nKampus UTS", $susunanLainnya[0]['data']['penerima_gedung']);

        $susunanIzinSaja = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $gedung,
            [
                'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_IZIN_SAJA,
                'jenis_pemohon' => 'Perorangan',
                'tempat_kegiatan' => 'Integrated Lab (ITL)',
                'agenda_kegiatan' => 'Seminar Nasional',
                'tanggal_mulai' => '2026-12-18',
                'tanggal_selesai' => '2026-12-18',
                'waktu_mulai' => '08.00',
                'waktu_selesai' => '12.00',
            ]
        );
        $this->assertSame(['izin'], array_column($susunanIzinSaja, 'kunci'));
        $this->assertSame('pdf.gedung-izin-kegiatan', $susunanIzinSaja[0]['view']);
        $htmlIzin = view($susunanIzinSaja[0]['view'], $susunanIzinSaja[0]['data'])->render();
        $this->assertStringContainsString('Tempat', $htmlIzin);
        $this->assertStringContainsString('Integrated Lab (ITL)', $htmlIzin);
        $this->assertStringNotContainsString('Lokasi / Gedung', $htmlIzin);
    }

    public function test_data_lama_jabatan_tujuan_dipetakan_menjadi_nama_pejabat(): void
    {
        $layanan06 = Layanan::where('kode', '06')->firstOrFail();
        $susunan = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $layanan06,
            [
                'judul_penelitian' => 'Sistem Antrian',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'jabatan_tujuan' => 'Kepala Dinas',
                'nama_instansi' => 'Dinas Komunikasi dan Informatika',
                'alamat_instansi' => self::ALAMAT,
            ]
        );

        $this->assertSame('nama_pejabat', $susunan[0]['data']['pencantuman_penerima']);
        $this->assertSame('Kepala Dinas', $susunan[0]['data']['penerima_jabatan']);
    }

    public function test_admin_bisa_simpan_instansi_dan_nama_pejabat_saat_verifikasi(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => ['nama' => 'Siti Aminah', 'nim' => '2201010001', 'prodi' => 'Teknik Informatika'],
                'data_form' => [
                    'judul_penelitian' => 'Sistem Antrian',
                    'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                    'nama_instansi' => 'Dinas Komunikasi dan Informatika',
                    'alamat_instansi' => self::ALAMAT,
                ],
            ],
        ]);

        $this->actingAs($this->admin)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.simpan-penerima', $pengajuan->id), [
                'pencantuman_penerima' => 'nama_pejabat',
                'jabatan_pimpinan_tujuan' => 'Kepala Direktorat',
                'nama_pimpinan_tujuan' => 'Ir. Bambang',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-penerima-surat')
            ->assertSessionHas('status_penerima');

        $dataForm = $pengajuan->fresh()->snapshot_data['data_form'];
        $this->assertSame('nama_pejabat', $dataForm['pencantuman_penerima']);
        $this->assertSame('Kepala Direktorat', $dataForm['jabatan_pimpinan_tujuan']);
        $this->assertSame('Ir. Bambang', $dataForm['nama_pimpinan_tujuan']);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'ubah_penerima_surat', 'objek_id' => (string) $pengajuan->id]);

        $this->actingAs($this->admin)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.simpan-penerima', $pengajuan->id), [
                'pencantuman_penerima' => 'instansi',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-penerima-surat')
            ->assertSessionHas('status_penerima');

        $this->assertSame('instansi', $pengajuan->fresh()->snapshot_data['data_form']['pencantuman_penerima']);
    }

    public function test_nama_pejabat_tanpa_nama_dan_jabatan_ditolak(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => ['pemohon' => ['nama' => 'Siti Aminah'], 'data_form' => ['nama_instansi' => 'Dinas']],
        ]);

        $this->actingAs($this->admin)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.simpan-penerima', $pengajuan->id), [
                'pencantuman_penerima' => 'nama_pejabat',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-penerima-surat')
            ->assertSessionHasErrors('nama_pimpinan_tujuan')
            ->assertSessionMissing('status_penerima');
    }

    public function test_mahasiswa_tidak_bisa_ubah_penerima_dan_layanan_tanpa_yth_ditolak(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => ['pemohon' => ['nama' => 'Siti Aminah'], 'data_form' => ['nama_instansi' => 'Dinas']],
        ]);

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.admin-fakultas.antrean.simpan-penerima', $pengajuan->id), [
                'pencantuman_penerima' => 'instansi',
            ])
            ->assertForbidden();

        $layananTanpaYth = Layanan::where('kode', '09')->firstOrFail();
        $pengajuanTanpaYth = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananTanpaYth->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => ['pemohon' => ['nama' => 'Siti Aminah'], 'data_form' => []],
        ]);

        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.simpan-penerima', $pengajuanTanpaYth->id), [
                'pencantuman_penerima' => 'instansi',
            ])
            ->assertStatus(400);
    }

    public function test_pengajuan_diterbitkan_tidak_bisa_ubah_penerima(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diterbitkan,
            'snapshot_data' => ['pemohon' => ['nama' => 'Siti Aminah'], 'data_form' => ['nama_instansi' => 'Dinas']],
        ]);

        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.simpan-penerima', $pengajuan->id), [
                'pencantuman_penerima' => 'instansi',
            ])
            ->assertForbidden();
    }

    public function test_admin_bisa_ubah_tujuan_gedung_ke_lainnya(): void
    {
        $gedung = Layanan::where('kode', '05_peminjaman_gedung')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $gedung->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => ['nama' => 'Siti Aminah'],
                'data_form' => [
                    'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
                    'jenis_pemohon' => 'Perorangan',
                    'nama_gedung' => 'Gedung Rektorat',
                    'ruangan_digunakan' => 'Aula Utama',
                    'agenda_kegiatan' => 'Seminar Nasional',
                    'tanggal_mulai' => '2026-12-18',
                    'tanggal_selesai' => '2026-12-18',
                    'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
                ],
            ],
        ]);

        $alamatKustom = "Direktorat Pengelolaan dan Pemeliharaan Fasilitas UTS\nKampus Olat Maras";
        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.simpan-penerima', $pengajuan->id), [
                'pencantuman_penerima' => 'instansi',
                'jenis_tujuan_gedung' => PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
                'instansi_tujuan_alamat' => $alamatKustom,
            ])
            ->assertRedirect();

        $dataForm = $pengajuan->fresh()->snapshot_data['data_form'];
        $this->assertSame(PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA, $dataForm['jenis_tujuan_gedung']);
        $this->assertSame($alamatKustom, $dataForm['instansi_tujuan_alamat']);
        $this->assertSame($alamatKustom, $dataForm['penerima_gedung']);
    }

    public function test_alur_penuh_tanpa_jabatan_sampai_terbit_dengan_nama_pejabat_dari_admin(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();
        $layanan->update(['is_active' => true]);

        $dosenPembimbing = User::factory()->dosen()->create(['nama' => 'Dosen Pembimbing Uji']);
        $prodi = Prodi::where('kode', 'IF')->firstOrFail();
        ProfilDosen::create(['user_id' => $dosenPembimbing->id, 'nidn' => '0812345699', 'prodi_id' => $prodi->id, 'gelar' => 'M.Kom']);

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.mahasiswa.ajukan.kirim', ['layanan' => $layanan->slug]), [
                'judul_penelitian' => 'Sistem Antrian Layanan',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'pembimbing_1_id' => $dosenPembimbing->id,
                'nama_instansi' => 'Dinas Komunikasi dan Informatika',
                'alamat_instansi' => self::ALAMAT,
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-20',
            ])
            ->assertSessionHasNoErrors();

        $pengajuan = Pengajuan::where('layanan_id', $layanan->id)->where('user_id', $this->mahasiswa->id)->firstOrFail();
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertArrayNotHasKey('jabatan_tujuan', $pengajuan->snapshot_data['data_form']);

        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.simpan-penerima', $pengajuan->id), [
                'pencantuman_penerima' => 'nama_pejabat',
                'jabatan_pimpinan_tujuan' => 'Kepala Direktorat',
                'nama_pimpinan_tujuan' => 'Ir. Bambang',
            ])
            ->assertRedirect();

        $pratinjau = $this->actingAs($this->admin)->get(route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id));
        $pratinjau->assertOk();
        $teksPratinjau = $this->teksPdf($pratinjau->getContent());
        $this->assertStringContainsString('Kepala Direktorat', $teksPratinjau);
        $this->assertStringContainsString('Ir. Bambang', $teksPratinjau);
        $this->assertStringContainsString('Dinas Komunikasi dan Informatika', $teksPratinjau);

        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id), ['catatan_persetujuan' => 'Lengkap.'])
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->status);
        $dokumen = $pengajuan->dokumenSah;
        $this->assertNotNull($dokumen);
        $teksTerbit = $this->teksPdf(Storage::disk('local')->get($dokumen->path_berkas));
        $this->assertStringContainsString('Kepala Direktorat', $teksTerbit);
        $this->assertStringContainsString('Ir. Bambang', $teksTerbit);
        $this->assertStringContainsString('Dinas Komunikasi dan Informatika', $teksTerbit);
    }

    public function test_pratinjau_pemohon_instansi_saja_dan_gedung_dppf(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();

        $resp = $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->followingRedirects()
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', $layanan->slug), [
                'judul_penelitian' => 'Sistem Antrian',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'nama_instansi' => 'Dinas Komunikasi dan Informatika',
                'alamat_instansi' => self::ALAMAT,
            ]);
        $resp->assertOk();
        $teks = $this->teksPdf($resp->getContent());
        $this->assertStringContainsString('Dinas Komunikasi dan Informatika', $teks);
        $this->assertStringNotContainsString('Kepala Dinas', $teks);

        $gedung = Layanan::where('kode', '05_peminjaman_gedung')->firstOrFail();
        $isianGedung = [
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
            'jenis_pemohon' => 'Perorangan',
            'no_hp' => '081234567890',
            'nama_gedung' => 'Gedung Rektorat',
            'ruangan_digunakan' => 'Aula Utama',
            'agenda_kegiatan' => 'Seminar Nasional',
            'tanggal_mulai' => '2026-12-18',
            'tanggal_selesai' => '2026-12-18',
            'waktu_mulai' => '08.00',
            'waktu_selesai' => '12.00',
            'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
        ];
        $respGedung = $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->followingRedirects()
            ->post(route('dasbor.mahasiswa.ajukan.pratinjau', $gedung->slug), $isianGedung + [
                'jenis_pratinjau' => 'permohonan',
            ]);
        $respGedung->assertOk();
        $this->assertSame('application/pdf', $respGedung->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $respGedung->getContent());

        $susunan = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $gedung,
            $isianGedung
        );
        $htmlPermohonan = view($susunan[0]['view'], $susunan[0]['data'])->render();
        $blok = $this->blokPenerima($htmlPermohonan);
        $this->assertStringContainsString(PenerbitanService::PENERIMA_GEDUNG_DEFAULT, $blok);
        $this->assertStringContainsString('di -', $blok);
        $this->assertStringContainsString('Tempat', $blok);

        $isianIzinSaja = $isianGedung;
        $isianIzinSaja['mode_layanan_gedung'] = PenerbitanService::MODE_GEDUNG_IZIN_SAJA;
        $isianIzinSaja['tempat_kegiatan'] = 'Aula Fakultas';
        unset($isianIzinSaja['jenis_tujuan_gedung'], $isianIzinSaja['nama_gedung'], $isianIzinSaja['ruangan_digunakan']);
        $susunanIzin = app(PenerbitanService::class)->susunPratinjauPemohon(
            $this->mahasiswa->fresh(['profilMahasiswa.prodi']),
            $gedung,
            $isianIzinSaja
        );
        $this->assertSame(['izin'], array_column($susunanIzin, 'kunci'));
        $this->assertNotSame('pdf.gedung-permohonan-peminjaman', $susunanIzin[0]['view']);
        $htmlIzinSaja = view($susunanIzin[0]['view'], $susunanIzin[0]['data'])->render();
        $this->assertStringContainsString('Aula Fakultas', $htmlIzinSaja);
        $this->assertStringNotContainsString('Lokasi / Gedung', $htmlIzinSaja);
    }

    public function test_contoh_template_pdf_sesuai_aturan_penerima(): void
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();
        $resp = $this->get(route('layanan.pratinjau-template', $layanan->slug));
        $resp->assertOk();
        $this->assertSame('application/pdf', $resp->headers->get('Content-Type'));

        $docx06 = base_path('dokumen-template/surat-terbit/docx/06-surat-pengantar-penelitian-tugas-akhir.docx');
        $this->assertFileExists($docx06);
        $teksDocx06 = $this->teksDocx($docx06);
        $this->assertStringContainsString('PT Teknologi Sistem Indonesia', $teksDocx06);
        $this->assertStringNotContainsString('Pimpinan Lembaga', $teksDocx06);

        $gedung = Layanan::where('kode', '05_peminjaman_gedung')->firstOrFail();
        $respGedung = $this->get(route('layanan.pratinjau-template', $gedung->slug));
        $respGedung->assertOk();
        $teksDocxGedung = $this->teksDocx(base_path('dokumen-template/surat-terbit/docx/peminjaman-gedung-1-surat-permohonan.docx'));
        $this->assertStringContainsString(PenerbitanService::PENERIMA_GEDUNG_DEFAULT, $teksDocxGedung);
        $this->assertStringNotContainsString('Pimpinan Pengelola', $teksDocxGedung);
        $this->assertStringNotContainsString('Kepala Bagian Umum', $teksDocxGedung);

        $kunjungan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();
        $respKunjungan = $this->get(route('layanan.pratinjau-template', $kunjungan->slug));
        $respKunjungan->assertOk();
        $docxKunjungan = base_path('dokumen-template/surat-terbit/docx/05-surat-izin-kunjungan-industri.docx');
        $this->assertFileExists($docxKunjungan);
        $teksDocxKunjungan = $this->teksDocx($docxKunjungan);
        $this->assertStringContainsString('Alamat Instansi', $teksDocxKunjungan);
        $this->assertStringContainsString('Kawasan Industri Batu Hijau, Sumbawa Barat, Nusa Tenggara Barat', $teksDocxKunjungan);
    }

    public function test_kunjungan_industri_menyinkronkan_alamat_perusahaan_dari_form_ke_dokumen(): void
    {
        $layanan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();
        $penerbitanService = app(PenerbitanService::class);
        $pemohon = $this->mahasiswa->fresh(['profilMahasiswa.prodi']);

        $susunan = $penerbitanService->susunPratinjauPemohon($pemohon, $layanan, [
            'atas_nama' => 'Perorangan',
            'tempat_kunjungan' => 'PT Sumbawa Industri',
            'alamat_perusahaan' => self::ALAMAT,
            'tujuan_kunjungan' => 'Observasi proses manufaktur',
            'tanggal_kunjungan' => '2026-12-20',
        ]);

        $html = view($susunan[0]['view'], $susunan[0]['data'])->render();
        $blok = $this->blokPenerima($html);
        $this->assertStringContainsString('PT Sumbawa Industri', $blok);
        $this->assertStringContainsString('di Tempat', $blok);
        $this->assertStringNotContainsString(self::ALAMAT, $blok);
        $this->assertStringContainsString('Tempat', $html);
        $this->assertStringContainsString('Alamat Instansi', $html);
        $this->assertSame(1, substr_count($html, self::ALAMAT));

        $susunanKosong = $penerbitanService->susunPratinjauPemohon($pemohon, $layanan, [
            'atas_nama' => 'Perorangan',
            'tempat_kunjungan' => 'PT Sumbawa Industri',
            'alamat_perusahaan' => '   ',
            'tujuan_kunjungan' => 'Observasi proses manufaktur',
            'tanggal_kunjungan' => '2026-12-20',
        ]);

        $this->assertSame('-', $susunanKosong[0]['data']['alamat_perusahaan']);
        $htmlKosong = view($susunanKosong[0]['view'], $susunanKosong[0]['data'])->render();
        $this->assertMatchesRegularExpression('/Alamat Instansi.*?:\s*<\/td>\s*<td[^>]*>-<\/td>/s', $htmlKosong);

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'TKT-KJN-'.strtoupper(substr(uniqid(), -6)),
            'snapshot_data' => [
                'pemohon' => ['nama' => 'Siti Aminah', 'nim' => '2201010001', 'prodi' => 'Teknik Informatika'],
                'data_form' => [
                    'atas_nama' => 'Perorangan',
                    'pencantuman_penerima' => 'instansi',
                    'tempat_kunjungan' => 'PT Sumbawa Industri',
                    'alamat_perusahaan' => 'Alamat Lama Sumbawa',
                    'tujuan_kunjungan' => 'Observasi proses manufaktur',
                    'tanggal_kunjungan' => '2026-12-20',
                ],
            ],
        ]);

        $alamatBaru = 'Kawasan Industri Benete No. 88, Sumbawa Barat';
        $this->actingAs($this->admin)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id), [
                'pencantuman_penerima' => 'instansi',
                'atas_nama' => 'Perorangan',
                'tempat_kunjungan' => 'PT Sumbawa Industri',
                'alamat_perusahaan' => $alamatBaru,
                'tujuan_kunjungan' => 'Observasi proses manufaktur',
                'tanggal_kunjungan' => '2026-12-20',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-rincian-isian')
            ->assertSessionHas('status_isian');

        $pratinjau = $this->actingAs($this->admin)->get(route('dasbor.admin-fakultas.antrean.pratinjau', $pengajuan->id));
        $pratinjau->assertOk();
        $teksPdf = $this->teksPdf($pratinjau->getContent());
        $this->assertStringContainsString('PT Sumbawa Industri', $teksPdf);
        $this->assertStringContainsString($alamatBaru, $teksPdf);
        $this->assertStringNotContainsString('Alamat Lama Sumbawa', $teksPdf);
    }

    private function teksDocx(string $path): string
    {
        $zip = new \ZipArchive;
        $zip->open($path);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        return strip_tags((string) $xml);
    }

    private function teksPdf(string $berkas): string
    {
        $teks = '';
        if (! preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $berkas, $aliran)) {
            return $berkas;
        }
        foreach ($aliran[1] as $isi) {
            $terbaca = @gzuncompress($isi);
            $teks .= $terbaca === false ? $isi : $terbaca;
        }

        return $teks;
    }

    private function blokPenerima(string $html): string
    {
        $awal = strpos($html, '<!-- Tujuan Surat -->');
        $this->assertNotFalse($awal);
        $akhir = strpos($html, '</div>', $awal);
        $this->assertNotFalse($akhir);

        return substr($html, $awal, $akhir - $awal);
    }
}
