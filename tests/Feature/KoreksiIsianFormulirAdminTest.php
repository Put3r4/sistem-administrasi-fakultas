<?php

namespace Tests\Feature;

use App\Enums\StatusPengajuan;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Services\PenerbitanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KoreksiIsianFormulirAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $mahasiswa;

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

        $this->admin = User::factory()->adminFakultas()->create();
    }

    /**
     * @return array<string, mixed>
     */
    protected function dataFormPenelitianTa(): array
    {
        return [
            'judul_penelitian' => 'Analisis Sistem Lama dengan Typo',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'nama_instansi' => 'Dinas Komunikasi',
            'alamat_instansi' => 'Jl. Pendidikan No. 1',
            'tanggal_mulai' => '2026-01-10',
            'tanggal_selesai' => '2026-03-10',
            'pembimbing_1_id' => 1,
        ];
    }

    protected function buatPengajuanPenelitianTa(StatusPengajuan $status = StatusPengajuan::Diajukan): Pengajuan
    {
        $layanan = Layanan::where('kode', '06')->firstOrFail();

        return Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => $status,
            'nomor_tiket' => 'TKT-06-'.strtoupper(substr(uniqid(), -6)),
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Siti Aminah',
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                    'semester' => 'V',
                ],
                'data_form' => $this->dataFormPenelitianTa(),
            ],
        ]);
    }

    public function test_admin_bisa_koreksi_isian_formulir_penelitian_ta_dengan_audit(): void
    {
        $pengajuan = $this->buatPengajuanPenelitianTa();

        $this->actingAs($this->admin)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id), [
                'pencantuman_penerima' => 'nama_pejabat',
                'nama_pimpinan_tujuan' => 'Ir. Bambang',
                'jabatan_pimpinan_tujuan' => 'Kepala Direktorat',
                'judul_penelitian' => 'Analisis Sistem Administrasi Fakultas',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'nama_instansi' => 'Dinas Komunikasi dan Informatika',
                'alamat_instansi' => 'Jl. Pendidikan No. 1',
                'tanggal_mulai' => '2026-01-10',
                'tanggal_selesai' => '2026-03-10',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-rincian-isian')
            ->assertSessionHas('status_isian');

        $dataForm = $pengajuan->fresh()->snapshot_data['data_form'];
        $this->assertSame('Analisis Sistem Administrasi Fakultas', $dataForm['judul_penelitian']);
        $this->assertSame('Dinas Komunikasi dan Informatika', $dataForm['nama_instansi']);
        $this->assertSame('nama_pejabat', $dataForm['pencantuman_penerima']);
        $this->assertSame('Ir. Bambang', $dataForm['nama_pimpinan_tujuan']);
        $this->assertSame('Kepala Direktorat', $dataForm['jabatan_pimpinan_tujuan']);
        $this->assertSame(1, $dataForm['pembimbing_1_id']);

        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'koreksi_isian_formulir',
            'objek_id' => (string) $pengajuan->id,
        ]);

        $this->assertTrue(
            LinimasaPengajuan::query()
                ->where('pengajuan_id', $pengajuan->id)
                ->where('aksi', 'Koreksi Isian Formulir')
                ->exists()
        );
    }

    public function test_koreksi_tanpa_perubahan_ditolak_lokal(): void
    {
        $pengajuan = $this->buatPengajuanPenelitianTa();
        $snapshot = $pengajuan->snapshot_data;
        $snapshot['data_form']['pencantuman_penerima'] = 'instansi';
        $snapshot['data_form']['nama_pimpinan_tujuan'] = null;
        $snapshot['data_form']['jabatan_pimpinan_tujuan'] = null;
        $pengajuan->snapshot_data = $snapshot;
        $pengajuan->save();

        $this->actingAs($this->admin)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id), [
                'pencantuman_penerima' => 'instansi',
                'judul_penelitian' => 'Analisis Sistem Lama dengan Typo',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'nama_instansi' => 'Dinas Komunikasi',
                'alamat_instansi' => 'Jl. Pendidikan No. 1',
                'tanggal_mulai' => '2026-01-10',
                'tanggal_selesai' => '2026-03-10',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-rincian-isian')
            ->assertSessionHasErrors('isian_formulir')
            ->assertSessionHas('buka_edit_isian');
    }

    public function test_halaman_detail_menampilkan_isian_pejabat_setelah_disimpan(): void
    {
        $pengajuan = $this->buatPengajuanPenelitianTa();
        $snapshot = $pengajuan->snapshot_data;
        $snapshot['data_form']['pencantuman_penerima'] = 'nama_pejabat';
        $snapshot['data_form']['nama_pimpinan_tujuan'] = 'Ir. Bambang';
        $snapshot['data_form']['jabatan_pimpinan_tujuan'] = 'Kepala Direktorat';
        $pengajuan->snapshot_data = $snapshot;
        $pengajuan->save();

        $this->actingAs($this->admin)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('Nama Pimpinan Tujuan', false)
            ->assertSee('Ir. Bambang', false)
            ->assertSee('Kepala Direktorat', false)
            ->assertDontSee('Pencantuman Penerima', false);
    }

    public function test_mahasiswa_dan_status_diterbitkan_tidak_bisa_koreksi_isian(): void
    {
        $pengajuan = $this->buatPengajuanPenelitianTa();

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id), [
                'pencantuman_penerima' => 'instansi',
                'judul_penelitian' => 'Judul Baru',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'nama_instansi' => 'Dinas Komunikasi',
                'alamat_instansi' => 'Jl. Pendidikan No. 1',
                'tanggal_mulai' => '2026-01-10',
                'tanggal_selesai' => '2026-03-10',
            ])
            ->assertForbidden();

        $pengajuanTerbit = $this->buatPengajuanPenelitianTa(StatusPengajuan::Diterbitkan);

        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuanTerbit->id), [
                'pencantuman_penerima' => 'instansi',
                'judul_penelitian' => 'Judul Baru',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'nama_instansi' => 'Dinas Komunikasi',
                'alamat_instansi' => 'Jl. Pendidikan No. 1',
                'tanggal_mulai' => '2026-01-10',
                'tanggal_selesai' => '2026-03-10',
            ])
            ->assertForbidden();
    }

    public function test_admin_bisa_koreksi_isian_layanan_magang_ber_yth(): void
    {
        $layanan = Layanan::where('kode', '08')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'TKT-08-'.strtoupper(substr(uniqid(), -6)),
            'snapshot_data' => [
                'pemohon' => ['nama' => 'Siti Aminah'],
                'data_form' => [
                    'pencantuman_penerima' => 'instansi',
                    'jenis_pengajuan' => 'Personal',
                    'nama_instansi' => 'PT Contoh',
                    'alamat_instansi' => 'Jl. Industri No. 1',
                    'tanggal_mulai' => '2026-02-01',
                    'tanggal_selesai' => '2026-05-01',
                ],
            ],
        ]);

        $this->actingAs($this->admin)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id), [
                'pencantuman_penerima' => 'instansi',
                'jenis_pengajuan' => 'Personal',
                'nama_instansi' => 'PT Teknologi Sistem',
                'alamat_instansi' => 'Jl. Industri No. 1',
                'tanggal_mulai' => '2026-02-01',
                'tanggal_selesai' => '2026-05-01',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-rincian-isian')
            ->assertSessionHas('status_isian');

        $this->assertSame(
            'PT Teknologi Sistem',
            $pengajuan->fresh()->snapshot_data['data_form']['nama_instansi']
        );
    }

    public function test_admin_bisa_koreksi_isian_layanan_tanpa_yth(): void
    {
        $layanan = Layanan::where('kode', '09')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'TKT-09-'.strtoupper(substr(uniqid(), -6)),
            'snapshot_data' => [
                'pemohon' => ['nama' => 'Siti Aminah'],
                'data_form' => [
                    'keperluan' => 'Melamar beasiswa',
                    'tujuan_surat' => 'Bank NTB',
                ],
            ],
        ]);

        $this->actingAs($this->admin)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id), [
                'keperluan' => 'Melamar beasiswa pendidikan',
                'tujuan_surat' => 'Bank NTB Syariah',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-rincian-isian')
            ->assertSessionHas('status_isian');

        $dataForm = $pengajuan->fresh()->snapshot_data['data_form'];
        $this->assertSame('Melamar beasiswa pendidikan', $dataForm['keperluan']);
        $this->assertSame('Bank NTB Syariah', $dataForm['tujuan_surat']);
        $this->assertArrayNotHasKey('pencantuman_penerima', $dataForm);
    }

    public function test_halaman_detail_menampilkan_tombol_edit_isian_untuk_penelitian_ta(): void
    {
        $pengajuan = $this->buatPengajuanPenelitianTa();

        $this->actingAs($this->admin)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('seksi-rincian-isian', false)
            ->assertSee('Edit', false)
            ->assertSee(route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id), false)
            ->assertDontSee('Alasan Koreksi', false);
    }

    public function test_admin_bisa_koreksi_tujuan_gedung_dppf_dan_lainnya(): void
    {
        $layanan = Layanan::where('kode', '05_peminjaman_gedung')->firstOrFail();
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'TKT-GED-'.strtoupper(substr(uniqid(), -6)),
            'snapshot_data' => [
                'pemohon' => ['nama' => 'Siti Aminah', 'nim' => '2201010001'],
                'data_form' => [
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
                    'pencantuman_penerima' => 'instansi',
                ],
            ],
        ]);

        $halaman = $this->actingAs($this->admin)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $halaman->assertOk();
        $halaman->assertSee('name="mode_layanan_gedung"', false);
        $halaman->assertSee('name="jenis_tujuan_gedung"', false);
        $halaman->assertSee('isian_jenis_tujuan_gedung', false);
        $halaman->assertSee(PenerbitanService::PENERIMA_GEDUNG_DEFAULT, false);
        $halaman->assertSee('>Lainnya</option>', false);
        $halaman->assertSee('Tanggal &amp; Jam Mulai Penggunaan', false);
        $halaman->assertSee('18 Desember 2026, 08.00 WITA', false);
        $halaman->assertSee('Tanggal &amp; Jam Selesai Penggunaan', false);
        $halaman->assertSee('18 Desember 2026, 12.00 WITA', false);
        $halaman->assertDontSee('>Jam Mulai (WITA):</span>', false);
        $halaman->assertDontSee('>Jam Selesai (WITA):</span>', false);

        $rincian = collect($pengajuan->rincianFormUntukTampilan())->keyBy('kunci');
        $this->assertSame('Tanggal & Jam Mulai Penggunaan', $rincian->get('tanggal_mulai')['label']);
        $this->assertSame('18 Desember 2026, 08.00 WITA', $rincian->get('tanggal_mulai')['nilai']);
        $this->assertSame('Tanggal & Jam Selesai Penggunaan', $rincian->get('tanggal_selesai')['label']);
        $this->assertSame('18 Desember 2026, 12.00 WITA', $rincian->get('tanggal_selesai')['nilai']);
        $this->assertArrayNotHasKey('waktu_mulai', $rincian->all());
        $this->assertArrayNotHasKey('waktu_selesai', $rincian->all());

        $halamanEdit = $this->actingAs($this->admin)
            ->withSession(['buka_edit_isian' => true])
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $halamanEdit->assertOk();
        $halamanEdit->assertSee('value="18/12/2026 08:00"', false);
        $halamanEdit->assertSee('value="18/12/2026 12:00"', false);
        $halamanEdit->assertSee('name="tanggal_mulai"', false);
        $halamanEdit->assertSee('name="waktu_mulai"', false);
        $halamanEdit->assertSee('window.initDateTimePicker', false);
        $halamanEdit->assertDontSee('x-model="nilai.tanggal_mulai"', false);

        $alamatKustom = "Bagian Sarpras UTS\nKampus Olat Maras";
        $this->actingAs($this->admin)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id), [
                'pencantuman_penerima' => 'instansi',
                'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
                'jenis_pemohon' => 'Perorangan',
                'no_hp' => '081234567890',
                'nama_gedung' => 'Gedung Rektorat',
                'ruangan_digunakan' => 'Aula Utama',
                'agenda_kegiatan' => 'Seminar Nasional Revisi',
                'tanggal_mulai' => '2026-12-18',
                'tanggal_selesai' => '2026-12-18',
                'waktu_mulai' => '08.00',
                'waktu_selesai' => '12.00',
                'jenis_tujuan_gedung' => PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
                'instansi_tujuan_alamat' => $alamatKustom,
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-rincian-isian')
            ->assertSessionHas('status_isian');

        $dataForm = $pengajuan->fresh()->snapshot_data['data_form'];
        $this->assertSame(PenerbitanService::MODE_GEDUNG_GABUNGAN, $dataForm['mode_layanan_gedung']);
        $this->assertSame(PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA, $dataForm['jenis_tujuan_gedung']);
        $this->assertSame($alamatKustom, $dataForm['instansi_tujuan_alamat']);
        $this->assertSame($alamatKustom, $dataForm['penerima_gedung']);
        $this->assertSame('Seminar Nasional Revisi', $dataForm['agenda_kegiatan']);

        $this->actingAs($this->admin)
            ->from(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $pengajuan->id), [
                'pencantuman_penerima' => 'instansi',
                'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
                'jenis_pemohon' => 'Perorangan',
                'no_hp' => '081234567890',
                'nama_gedung' => 'Gedung Rektorat',
                'ruangan_digunakan' => 'Aula Utama',
                'agenda_kegiatan' => 'Seminar Nasional Revisi',
                'tanggal_mulai' => '2026-12-18',
                'tanggal_selesai' => '2026-12-18',
                'waktu_mulai' => '08.00',
                'waktu_selesai' => '12.00',
                'jenis_tujuan_gedung' => PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
                'instansi_tujuan_alamat' => $alamatKustom,
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id).'#seksi-rincian-isian')
            ->assertSessionHas('status_isian');

        $dataFormDppf = $pengajuan->fresh()->snapshot_data['data_form'];
        $this->assertSame(PenerbitanService::PENERIMA_GEDUNG_DEFAULT, $dataFormDppf['jenis_tujuan_gedung']);
        $this->assertSame(PenerbitanService::PENERIMA_GEDUNG_DEFAULT, $dataFormDppf['penerima_gedung']);
        $this->assertTrue(
            ! array_key_exists('instansi_tujuan_alamat', $dataFormDppf)
            || $dataFormDppf['instansi_tujuan_alamat'] === null
            || $dataFormDppf['instansi_tujuan_alamat'] === ''
        );
    }
}
