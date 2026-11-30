<?php

namespace Tests\Feature;

use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Dokumen;
use App\Models\JadwalLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM56IntegrasiLayananTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $dekan;

    protected User $wakilDekan;

    protected User $adminFakultas;

    protected User $mahasiswaA;

    protected User $mahasiswaB;

    protected User $dosenPembimbing;

    protected Prodi $prodiIf;

    protected Prodi $prodiTm;

    protected PeriodeAkademik $periodeAktif;

    protected Layanan $layanan06;

    protected Layanan $layanan08;

    protected Layanan $layanan10;

    protected Layanan $layanan11;

    protected Layanan $layanan12;

    protected Layanan $layanan13;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->prodiIf = Prodi::where('kode', 'IF')->first() ?? Prodi::first();
        $this->prodiTm = Prodi::where('kode', 'TM')->first() ?? Prodi::where('id', '!=', $this->prodiIf->id)->first();

        // 1. Dekan & Profil Pejabat
        $this->dekan = User::factory()->create([
            'name' => 'Muhamad Hidayat, S.T., M.T., Ph.D.',
            'email' => 'dekan@uts.ac.id',
            'email_verified_at' => now(),
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nip_nidn' => '0803097102',
            'no_wa' => '081234567890',
        ]);

        // 2. Wakil Dekan
        $this->wakilDekan = User::factory()->create([
            'name' => 'Dr. Ahmad Joni, M.T.',
            'email' => 'wadek@uts.ac.id',
            'email_verified_at' => now(),
        ]);
        $this->wakilDekan->tetapkanPeran(PeranKode::WakilDekan);

        // 3. Admin Fakultas
        $this->adminFakultas = User::factory()->create([
            'name' => 'Staf Tata Usaha FRS',
            'email' => 'admin@uts.ac.id',
            'email_verified_at' => now(),
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // 4. Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator FRS',
            'email' => 'superadmin@uts.ac.id',
            'email_verified_at' => now(),
        ]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        // 5. Mahasiswa A (Prodi IF)
        $this->mahasiswaA = User::factory()->create([
            'name' => 'Ahmad Syahrul Ramadhan',
            'email' => 'ahmad@mhs.uts.ac.id',
            'email_verified_at' => now(),
        ]);
        $this->mahasiswaA->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaA->id,
            'nim' => '2201010001',
            'prodi_id' => $this->prodiIf->id,
            'angkatan' => '2022',
            'no_wa' => '081234567891',
        ]);

        // 6. Mahasiswa B (Prodi TM)
        $this->mahasiswaB = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@mhs.uts.ac.id',
            'email_verified_at' => now(),
        ]);
        $this->mahasiswaB->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaB->id,
            'nim' => '2202010002',
            'prodi_id' => $this->prodiTm->id,
            'angkatan' => '2022',
            'no_wa' => '081234567892',
        ]);

        // 7. Dosen Pembimbing
        $this->dosenPembimbing = User::factory()->create([
            'name' => 'Dr. Ir. Budi Raharjo, M.T.',
            'email' => 'budi.raharjo@uts.ac.id',
            'email_verified_at' => now(),
        ]);
        $this->dosenPembimbing->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosenPembimbing->id,
            'nidn' => '0811223344',
            'prodi_id' => $this->prodiIf->id,
            'no_wa' => '081298765432',
        ]);

        // Layanan M5
        $this->layanan06 = Layanan::where('kode', '06')->firstOrFail();
        $this->layanan08 = Layanan::where('kode', '08')->firstOrFail();
        $this->layanan10 = Layanan::where('kode', '10')->firstOrFail();
        $this->layanan11 = Layanan::where('kode', '11')->firstOrFail();
        $this->layanan12 = Layanan::where('kode', '12')->firstOrFail();
        $this->layanan13 = Layanan::where('kode', '13')->firstOrFail();

        // Pastikan seluruh layanan M5 berstatus aktif
        Layanan::whereIn('kode', ['06', '08', '10', '11', '12', '13'])->update(['is_active' => true]);

        // Pastikan ada periode akademik aktif
        $this->periodeAktif = PeriodeAkademik::aktif() ?? PeriodeAkademik::firstOrCreate(
            ['kode' => '20261'],
            [
                'tahun_ajaran' => '2026/2027',
                'semester' => 'Ganjil',
                'tanggal_mulai' => now()->startOfYear(),
                'tanggal_selesai' => now()->endOfYear(),
                'is_active' => true,
            ]
        );
    }

    /**
     * Uji 1: Integrasi Dasbor Mahasiswa - Menampilkan layanan M5 aktif dan banner revisi dengan alasan nyata.
     */
    public function test_integrasi_dasbor_mahasiswa_katalog_layanan_m5_dan_banner_revisi(): void
    {
        // 1. Buat jadwal aktif untuk layanan M5
        JadwalLayanan::updateOrCreate(
            ['layanan_id' => $this->layanan06->id, 'periode_id' => $this->periodeAktif->id],
            ['tanggal_buka' => now()->subDays(5), 'tanggal_tutup' => now()->addDays(20), 'is_active' => true]
        );

        // 2. Akses dasbor mahasiswa awal
        $response = $this->actingAs($this->mahasiswaA)
            ->withSession(['peran_aktif' => 'mahasiswa', 'tampilan_peran' => 'Mahasiswa'])
            ->get(route('dasbor'));

        $response->assertStatus(200);
        $response->assertSee('Dasbor Mahasiswa');

        // 3. Buat pengajuan berstatus PerluRevisi dengan alasan spesifik
        $pengajuanRevisi = Pengajuan::create([
            'nomor_tiket' => 'TIK-06-202611-0099',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::PerluRevisi,
            'alasan_penolakan' => 'Proposal penelitian belum dilengkapi lembar persetujuan Dosen Pembimbing.',
            'snapshot_data' => [
                'judul_penelitian' => 'Analisis IoT Smart Campus UTS',
            ],
        ]);

        // 4. Buka kembali dasbor mahasiswa
        $responseRevisi = $this->actingAs($this->mahasiswaA)
            ->withSession(['peran_aktif' => 'mahasiswa', 'tampilan_peran' => 'Mahasiswa'])
            ->get(route('dasbor'));

        $responseRevisi->assertStatus(200);
        $responseRevisi->assertSee('Perhatian: Berkas Pengajuan Memerlukan Revisi!');
        $responseRevisi->assertSee('TIK-06-202611-0099');
        $responseRevisi->assertSee('Proposal penelitian belum dilengkapi lembar persetujuan Dosen Pembimbing.');
        $responseRevisi->assertSee('Unggah Ulang Berkas Revisi');
    }

    /**
     * Uji 2: Antrean Admin Fakultas - Filter per jenis layanan dan penanda status Turnitin.
     */
    public function test_antrean_admin_fakultas_filter_layanan_dan_penanda_turnitin(): void
    {
        // Pengajuan A: Layanan 06 (Riset TA)
        $pengajuanRiset = Pengajuan::create([
            'nomor_tiket' => 'TIK-06-202611-0001',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => ['judul_penelitian' => 'Riset Bioinformatika'],
        ]);

        // Pengajuan B: Layanan 13 (Turnitin Menunggu Hasil)
        $pengajuanTurnitinMenunggu = Pengajuan::create([
            'nomor_tiket' => 'TIK-13-202611-0002',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $this->layanan13->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => ['judul_naskah' => 'Skripsi Bab 1-5'],
        ]);

        // Pengajuan C: Layanan 13 (Turnitin Telah Dinilai 18% Lolos)
        $pengajuanTurnitinSelesai = Pengajuan::create([
            'nomor_tiket' => 'TIK-13-202611-0003',
            'user_id' => $this->mahasiswaB->id,
            'layanan_id' => $this->layanan13->id,
            'status' => StatusPengajuan::Disetujui,
            'snapshot_data' => [
                'judul_naskah' => 'Tugas Akhir Mesin Konversi Energi',
                'hasil_turnitin' => [
                    'persentase_similaritas' => 18.5,
                    'status_kelolosan' => 'Lolos',
                    'catatan' => 'Similaritas aman di bawah batas 25%.',
                ],
            ],
        ]);

        // Akses antrean oleh Admin Fakultas
        $response = $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas', 'tampilan_peran' => 'Admin Fakultas'])
            ->get(route('dasbor.admin-fakultas.antrean.index'));

        $response->assertStatus(200);
        $response->assertSee('TIK-06-202611-0001');
        $response->assertSee('TIK-13-202611-0002');
        $response->assertSee('TIK-13-202611-0003');

        // Verifikasi badge penanda Turnitin
        $response->assertSee('Menunggu Hasil Turnitin');
        $response->assertSee('Turnitin: 18.5% (Lolos)');

        // Verifikasi filter layanan_id
        $responseFilterLayanan = $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas', 'tampilan_peran' => 'Admin Fakultas'])
            ->get(route('dasbor.admin-fakultas.antrean.index', ['layanan_id' => $this->layanan13->id]));

        $responseFilterLayanan->assertStatus(200);
        $responseFilterLayanan->assertSee('TIK-13-202611-0002');
        $responseFilterLayanan->assertSee('TIK-13-202611-0003');
        $responseFilterLayanan->assertDontSee('TIK-06-202611-0001');

        // Verifikasi filter status
        $responseFilterStatus = $this->actingAs($this->adminFakultas)
            ->withSession(['peran_aktif' => 'admin_fakultas', 'tampilan_peran' => 'Admin Fakultas'])
            ->get(route('dasbor.admin-fakultas.antrean.index', ['status' => 'Diajukan']));

        $responseFilterStatus->assertStatus(200);
        $responseFilterStatus->assertSee('TIK-06-202611-0001');
        $responseFilterStatus->assertDontSee('TIK-13-202611-0002');
    }

    /**
     * Uji 3: Dasbor Dekan dan Wakil Dekan - Menampilkan statistik nyata per prodi dan per layanan.
     */
    public function test_dasbor_dekan_dan_wakil_dekan_statistik_nyata_prodi_dan_layanan(): void
    {
        // Buat pengajuan untuk Mahasiswa A (Prodi IF)
        $pengajuanIf = Pengajuan::create([
            'nomor_tiket' => 'TIK-06-202611-0010',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Diterbitkan,
        ]);

        // Buat dokumen sah untuk pengajuan IF
        Dokumen::factory()->create([
            'pengajuan_id' => $pengajuanIf->id,
            'nomor_surat' => '001/UTS/FRS/SPP/XI/2026',
            'token_qr' => str_repeat('A', 32),
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);

        // Buat pengajuan untuk Mahasiswa B (Prodi TM)
        $pengajuanTm = Pengajuan::create([
            'nomor_tiket' => 'TIK-10-202611-0011',
            'user_id' => $this->mahasiswaB->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Diajukan,
        ]);

        // 1. Pengujian Akses Dasbor Dekan
        $responseDekan = $this->actingAs($this->dekan)
            ->withSession(['peran_aktif' => 'dekan', 'tampilan_peran' => 'Dekan'])
            ->get(route('dasbor'));

        $responseDekan->assertStatus(200);
        $responseDekan->assertSee('Statistik Pengajuan');
        $responseDekan->assertSee('Penerbitan Dokumen Per Layanan');
        $responseDekan->assertSee($this->prodiIf->nama);
        $responseDekan->assertSee($this->layanan06->nama);

        // 2. Pengujian Akses Dasbor Wakil Dekan
        $responseWadek = $this->actingAs($this->wakilDekan)
            ->withSession(['peran_aktif' => 'wakil_dekan', 'tampilan_peran' => 'Wakil Dekan'])
            ->get(route('dasbor'));

        $responseWadek->assertStatus(200);
        $responseWadek->assertSee('Statistik Pengajuan');
        $responseWadek->assertSee('Penerbitan Dokumen Per Layanan');
        $responseWadek->assertSee($this->prodiIf->nama);
        $responseWadek->assertSee($this->layanan10->nama);
    }

    /**
     * Uji 4: Halaman Publik /layanan - Kartu layanan M5 dengan badge periode dan tombol sesuai status login.
     */
    public function test_halaman_publik_katalog_layanan_m5_dengan_badge_periode_dan_tombol_login(): void
    {
        // Set jadwal Layanan 06 terbuka
        JadwalLayanan::updateOrCreate(
            ['layanan_id' => $this->layanan06->id, 'periode_id' => $this->periodeAktif->id],
            ['tanggal_buka' => now()->subDays(2), 'tanggal_tutup' => now()->addDays(10), 'is_active' => true]
        );

        // Set jadwal Layanan 10 tertutup (sudah lewat)
        JadwalLayanan::updateOrCreate(
            ['layanan_id' => $this->layanan10->id, 'periode_id' => $this->periodeAktif->id],
            ['tanggal_buka' => now()->subDays(20), 'tanggal_tutup' => now()->subDays(2), 'is_active' => true]
        );

        // Kasus 1: Tamu (Belum Login)
        $respTamu = $this->get(route('layanan'));
        $respTamu->assertStatus(200);
        $respTamu->assertSee($this->layanan06->nama);
        $respTamu->assertSee($this->layanan10->nama);
        $respTamu->assertSee('Masuk untuk mengajukan');

        // Kasus 2: Mahasiswa Login
        $respMhs = $this->actingAs($this->mahasiswaA)
            ->withSession(['peran_aktif' => 'mahasiswa', 'tampilan_peran' => 'Mahasiswa'])
            ->get(route('layanan'));

        $respMhs->assertStatus(200);
        // Layanan 06 yang terbuka memiliki tombol aktif "Ajukan Sekarang"
        $respMhs->assertSee('Ajukan Sekarang');
        // Layanan 10 yang tertutup memiliki badge/status ditutup
        $respMhs->assertSee('Ditutup');
    }

    /**
     * Uji 5: Alur End-to-End Lengkap Layanan M5 (Pengajuan -> Kunci -> Minta Revisi -> Unggah Ulang -> Setujui -> Terbitkan -> Verifikasi Publik -> Pembatalan Dekan).
     */
    public function test_alur_end_to_end_lengkap_layanan_m5_dari_pengajuan_sampai_pencabutan_dekan(): void
    {
        // 1. Mahasiswa membuat draf pengajuan Layanan 06 (Riset TA)
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $syaratProposal = $this->layanan06->persyaratan()->where('kode_slot', 'proposal_penelitian')->firstOrFail();

        // 2. Unggah berkas proposal awal
        $berkasAwal = UploadedFile::fake()->create('proposal_v1.pdf', 800, 'application/pdf');
        $this->actingAs($this->mahasiswaA)->post(route('berkas.unggah', [
            'persyaratan' => $syaratProposal->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => $berkasAwal]);

        // 3. Kirim pengajuan
        $payloadKirim = [
            'judul_penelitian' => 'Pengembangan Sistem Pertanian Presisi Berbasis Kecerdasan Buatan',
            'pembimbing_1_id' => $this->dosenPembimbing->id,
            'nama_instansi' => 'Dinas Pertanian Kabupaten Sumbawa',
            'jabatan_tujuan' => 'Kepala Dinas',
            'alamat_instansi' => 'Jl. Garuda No. 10 Sumbawa Besar',
            'tanggal_mulai' => now()->addDays(7)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(37)->format('Y-m-d'),
        ];

        $respKirim = $this->actingAs($this->mahasiswaA)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan06->slug,
            'pengajuan' => $pengajuan->id,
        ]), $payloadKirim);
        $respKirim->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertNotNull($pengajuan->nomor_tiket);

        // 4. Admin membuka antrean (otomatis mulai verifikasi) dan memeriksa: berkas ditolak & meminta revisi
        $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratProposal->id,
        ]), [
            'status' => 'Ditolak',
            'catatan_revisi' => 'Lembar pengesahan belum ditandatangani basah oleh Dosen Pembimbing 1.',
        ]);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.revisi', $pengajuan->id), [
            'alasan_revisi' => 'Mohon perbarui lembar pengesahan dengan tanda tangan Dosen Pembimbing.',
        ]);

        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::PerluRevisi, $pengajuan->status);

        // 5. Mahasiswa mengunggah proposal revisi dan mengirim ulang
        $berkasRevisi = UploadedFile::fake()->create('proposal_revisi_ttd.pdf', 900, 'application/pdf');
        $this->actingAs($this->mahasiswaA)->post(route('berkas.unggah', [
            'persyaratan' => $syaratProposal->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => $berkasRevisi]);

        $this->actingAs($this->mahasiswaA)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan06->slug,
            'pengajuan' => $pengajuan->id,
        ]), $payloadKirim);

        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);

        // 6. Admin memeriksa ulang, menyetujui, dan menerbitkan dokumen
        $this->actingAs($this->adminFakultas)->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratProposal->id,
        ]), ['status' => 'Sesuai']);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id));
        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Disetujui, $pengajuan->status);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id));
        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Diterbitkan, $pengajuan->status);

        $dokumen = $pengajuan->dokumenSah;
        $this->assertNotNull($dokumen);
        $this->assertEquals(StatusDokumen::Sah, $dokumen->status);
        $this->assertEquals(32, strlen($dokumen->token_qr));

        // 7. Verifikasi Keabsahan Publik
        $respVerifikasi = $this->get(route('verifikasi', ['token' => $dokumen->token_qr]));
        $respVerifikasi->assertStatus(200);
        $respVerifikasi->assertSee('DOKUMEN RESMI &amp; SAH', false);
        $respVerifikasi->assertSee($dokumen->nomor_surat);

        // 8. Dekan Mencabut / Membatalkan Dokumen
        $respBatal = $this->actingAs($this->dekan)->post(route('dokumen.batalkan', $dokumen->id), [
            'alasan_pembatalan' => 'Dibatalkan atas permohonan instansi tujuan karena kendala perizinan wilayah riset.',
        ]);
        $respBatal->assertSessionHasNoErrors();

        $dokumen->refresh();
        $this->assertEquals(StatusDokumen::Dibatalkan, $dokumen->status);

        // 9. Verifikasi Publik Menampilkan Dokumen Dibatalkan
        $respVerifikasiBatal = $this->get(route('verifikasi', ['token' => $dokumen->token_qr]));
        $respVerifikasiBatal->assertStatus(200);
        $respVerifikasiBatal->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');
        $respVerifikasiBatal->assertSee('Dibatalkan atas permohonan instansi tujuan');
    }

    /**
     * Uji 6: Audit Keamanan Singkat - IDOR, eskalasi peran, wewenang pembatalan, proteksi berkas privat, dan penyamaran data.
     */
    public function test_audit_keamanan_idor_dan_akses_terlarang_seluruh_layanan_m5(): void
    {
        // 1. Pengajuan milik Mahasiswa A
        $pengajuanA = Pengajuan::create([
            'nomor_tiket' => 'TIK-06-202611-0088',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => ['judul_penelitian' => 'Keamanan Siber di IoT'],
        ]);

        // Cek IDOR 1: Mahasiswa B mencoba melihat detail pengajuan Mahasiswa A (Harus 403)
        $respIdorShow = $this->actingAs($this->mahasiswaB)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuanA->id));
        $respIdorShow->assertStatus(403);

        // Cek IDOR 2: Mahasiswa B mencoba membatalkan pengajuan Mahasiswa A (Harus 403)
        $respIdorBatal = $this->actingAs($this->mahasiswaB)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.mahasiswa.pengajuan.batalkan', $pengajuanA->id), [
                'alasan_pembatalan' => 'Mencoba membatalkan pengajuan rekan.',
            ]);
        $respIdorBatal->assertStatus(403);

        // Cek Hak Akses 3: Mahasiswa mencoba mengakses antrean verifikasi Admin Fakultas (Harus 403)
        $respAdminAntrean = $this->actingAs($this->mahasiswaA)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.admin-fakultas.antrean.index'));
        $respAdminAntrean->assertStatus(403);

        // Cek Hak Akses 4: Mahasiswa mencoba menyetujui pengajuan (Harus 403)
        $respSetujui = $this->actingAs($this->mahasiswaA)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuanA->id));
        $respSetujui->assertStatus(403);

        // Cek Hak Akses 5: Wakil Dekan mencoba mengubah jadwal layanan (Harus 403, hanya Dekan & SuperAdmin yang boleh)
        $respWadekJadwal = $this->actingAs($this->wakilDekan)
            ->withSession(['peran_aktif' => 'wakil_dekan'])
            ->post(route('dasbor.periode-akademik.jadwal', $this->periodeAktif->id), [
                'layanan_id' => $this->layanan06->id,
                'tanggal_buka' => now()->format('Y-m-d H:i:s'),
                'tanggal_tutup' => now()->addDays(30)->format('Y-m-d H:i:s'),
            ]);
        $respWadekJadwal->assertStatus(403);

        // Cek Hak Akses 6: Dekan sah mengubah jadwal layanan (Harus Berhasil)
        $respDekanJadwal = $this->actingAs($this->dekan)
            ->withSession(['peran_aktif' => 'dekan'])
            ->post(route('dasbor.periode-akademik.jadwal', $this->periodeAktif->id), [
                'layanan_id' => $this->layanan06->id,
                'tanggal_buka' => now()->format('Y-m-d H:i:s'),
                'tanggal_tutup' => now()->addDays(30)->format('Y-m-d H:i:s'),
            ]);
        $respDekanJadwal->assertStatus(302);

        // Cek Hak Akses 7: Mahasiswa mencoba membatalkan dokumen resmi (Harus 403)
        $dokumenSah = Dokumen::factory()->create([
            'pengajuan_id' => $pengajuanA->id,
            'nomor_surat' => '099/UTS/FRS/SPP/XI/2026',
            'token_qr' => str_repeat('B', 32),
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);

        $respMhsBatalDokumen = $this->actingAs($this->mahasiswaA)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dokumen.batalkan', $dokumenSah->id), [
                'alasan_pembatalan' => 'Mencoba membatalkan tanpa wewenang dekan.',
            ]);
        $respMhsBatalDokumen->assertStatus(403);

        // Cek Privasi 8: Pengajuan Turnitin pada verifikasi publik tidak membocorkan identitas pembimbing atau judul naskah
        $pengajuanTurnitin = Pengajuan::create([
            'nomor_tiket' => 'TIK-13-202611-0077',
            'user_id' => $this->mahasiswaA->id,
            'layanan_id' => $this->layanan13->id,
            'status' => StatusPengajuan::Diterbitkan,
            'snapshot_data' => [
                'judul_naskah' => 'Algoritma Kriptografi Kuantum Rahasia Negara',
                'pembimbing_1_id' => $this->dosenPembimbing->id,
                'hasil_turnitin' => [
                    'persentase_similaritas' => 12.0,
                    'status_kelolosan' => 'Lolos',
                    'catatan' => 'Uji similaritas berhasil',
                ],
            ],
        ]);

        $dokumenTurnitin = Dokumen::factory()->create([
            'pengajuan_id' => $pengajuanTurnitin->id,
            'nomor_surat' => '100/UTS/FRS/SKT/XI/2026',
            'kode_surat' => KodeSurat::SKT,
            'token_qr' => str_repeat('T', 32),
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);

        $respPublikTurnitin = $this->get(route('verifikasi', ['token' => $dokumenTurnitin->token_qr]));
        $respPublikTurnitin->assertStatus(200);
        $respPublikTurnitin->assertSee('12%');
        $respPublikTurnitin->assertSee('Lolos');
        // Pastikan judul naskah sensitif dan pembimbing TIDAK bocor ke publik
        $respPublikTurnitin->assertDontSee('Algoritma Kriptografi Kuantum Rahasia Negara');
        $respPublikTurnitin->assertDontSee($this->dosenPembimbing->name);
    }
}
