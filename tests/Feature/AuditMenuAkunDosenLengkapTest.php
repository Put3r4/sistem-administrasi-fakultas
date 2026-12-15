<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRelasi;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\KontenBeranda;
use App\Models\Layanan;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanRuanganService;
use App\Services\YudisiumService;
use App\Support\MenuHelper;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditMenuAkunDosenLengkapTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodiIf;

    protected Prodi $prodiMesin;

    protected User $dosenMurni;

    protected User $dosenKaprodi;

    protected User $dosenSekprodi;

    protected User $dosenPa;

    protected User $dosenPembimbing;

    protected User $dosenKalab;

    protected User $mahasiswaIf;

    protected User $adminFakultas;

    protected Layanan $layananStd;

    protected Layanan $layananYudisium;

    protected Layanan $layanan09;

    protected Layanan $layanan06;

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

        $this->prodiIf = Prodi::where('kode', 'IF')->firstOrFail();
        $this->prodiMesin = Prodi::where('kode', 'TM')->first()
            ?? Prodi::where('kode', '!=', 'IF')->firstOrFail();

        $this->dosenMurni = $this->buatDosen('Dr. Dosen Murni', 'dosen.murni@uts.ac.id', '0801000001', $this->prodiIf);
        $this->dosenKaprodi = $this->buatDosen('Dr. Kaprodi Mesin', 'kaprodi.mesin@uts.ac.id', '0801000002', $this->prodiMesin);
        $this->dosenSekprodi = $this->buatDosen('Dr. Sekprodi IF', 'sekprodi.if@uts.ac.id', '0801000003', $this->prodiIf);
        $this->dosenPa = $this->buatDosen('Dr. Dosen PA', 'dosen.pa@uts.ac.id', '0801000004', $this->prodiIf, true);
        $this->dosenPembimbing = $this->buatDosen('Dr. Pembimbing TA', 'pembimbing.ta@uts.ac.id', '0801000005', $this->prodiIf);
        $this->dosenKalab = $this->buatDosen('Dr. Kepala Lab', 'kalab.if@uts.ac.id', '0801000006', $this->prodiIf);

        JabatanDosen::create([
            'dosen_id' => $this->dosenKaprodi->id,
            'prodi_id' => $this->prodiMesin->id,
            'jenis' => JenisJabatan::Kaprodi,
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        JabatanDosen::create([
            'dosen_id' => $this->dosenSekprodi->id,
            'prodi_id' => $this->prodiIf->id,
            'jenis' => JenisJabatan::Sekprodi,
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        JabatanDosen::create([
            'dosen_id' => $this->dosenKalab->id,
            'prodi_id' => $this->prodiIf->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Lab Jaringan',
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        $ruanganLab = Ruangan::factory()->create([
            'nama' => 'Laboratorium Jaringan IF',
            'aktif' => true,
        ]);
        $ruanganLab->prodis()->attach($this->prodiIf->id);

        $this->mahasiswaIf = User::factory()->create([
            'nama' => 'Budi Mahasiswa IF',
            'email' => 'budi.if@mhs.uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaIf->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaIf->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => '2410550101',
            'angkatan' => '2024',
            'no_wa' => '081234567801',
        ]);

        RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswaIf->id,
            'dosen_id' => $this->dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::Dikonfirmasi,
            'diajukan_oleh' => $this->mahasiswaIf->id,
            'dikonfirmasi_pada' => now(),
            'mulai' => now()->toDateString(),
        ]);

        RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswaIf->id,
            'dosen_id' => $this->dosenPembimbing->id,
            'jenis' => JenisRelasi::Pembimbing1,
            'status' => StatusRelasi::Dikonfirmasi,
            'diajukan_oleh' => $this->mahasiswaIf->id,
            'dikonfirmasi_pada' => now(),
            'mulai' => now()->toDateString(),
        ]);

        $this->adminFakultas = User::factory()->create([
            'nama' => 'Admin TU FRS',
            'email' => 'admin.tu@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);
        ProfilPejabat::create([
            'user_id' => $this->adminFakultas->id,
            'nip_nidn' => '198001012005011001',
            'jabatan_struktural' => 'Admin Fakultas',
        ]);

        $this->layananStd = Layanan::where('slug', 'surat-tugas-dosen')->firstOrFail();
        $this->layananYudisium = Layanan::where('slug', 'yudisium')->firstOrFail();
        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();
        $this->layanan06 = Layanan::where('kode', '06')->firstOrFail();
    }

    protected function buatDosen(
        string $nama,
        string $email,
        string $nidn,
        Prodi $prodi,
        bool $isPa = false
    ): User {
        $user = User::factory()->create([
            'nama' => $nama,
            'email' => $email,
            'status_akun' => StatusAkun::Aktif,
        ]);
        $user->tetapkanPeran(PeranKode::Dosen);

        ProfilDosen::create([
            'user_id' => $user->id,
            'prodi_id' => $prodi->id,
            'nidn' => $nidn,
            'gelar' => 'S.T., M.T.',
            'no_wa' => '081234567890',
            'is_pembimbing_akademik' => $isPa,
        ]);

        return $user;
    }

    public function test_siklus_penuh_pengajuan_saya_dosen_dan_notifikasi_ke_rute_dosen(): void
    {
        // 1. Buka halaman daftar Pengajuan Saya & katalog ajukan dosen
        $this->actingAs($this->dosenMurni)
            ->get(route('dasbor.dosen.pengajuan'))
            ->assertStatus(200)
            ->assertSee('Pengajuan Saya')
            ->assertSee('Portal Pelayanan Dosen');

        $this->actingAs($this->dosenMurni)
            ->get(route('dasbor.dosen.ajukan'))
            ->assertStatus(200)
            ->assertSee('Surat Tugas Dosen');

        // 2. Simpan draf via rute dosen
        $respDraf = $this->actingAs($this->dosenMurni)
            ->post(route('dasbor.dosen.ajukan.draf', $this->layananStd->slug), [
                'no_hp' => '081234567890',
                'penugasan_sebagai' => 'Pemakalah',
                'penyelenggara' => 'ITS Surabaya',
                'tempat' => 'Surabaya',
                'agenda' => 'Konferensi Nasional Rekayasa Sistem',
                'tanggal_mulai' => '2026-12-20',
                'tanggal_selesai' => '2026-12-21',
                'waktu' => '08.00 - 16.00 WITA',
            ]);

        $draf = Pengajuan::where('user_id', $this->dosenMurni->id)->firstOrFail();
        $respDraf->assertRedirect(route('dasbor.dosen.ajukan.edit', [
            'layanan' => $this->layananStd->slug,
            'pengajuan' => $draf->id,
        ]));

        // 3. Unggah berkas wajib & kirim pengajuan via rute dosen
        foreach ($this->layananStd->persyaratan as $syarat) {
            Berkas::create([
                'pengajuan_id' => $draf->id,
                'persyaratan_id' => $syarat->id,
                'jenis' => JenisBerkas::Persyaratan->value,
                'path_privat' => 'berkas/dosen/'.$syarat->kode_slot.'.pdf',
                'nama_asli' => $syarat->kode_slot.'.pdf',
                'mime' => 'application/pdf',
                'ukuran' => 20480,
                'hash_sha256' => hash('sha256', $syarat->kode_slot),
                'diunggah_oleh' => $this->dosenMurni->id,
                'aktif' => true,
            ]);
        }

        $respKirim = $this->actingAs($this->dosenMurni)
            ->post(route('dasbor.dosen.ajukan.kirim', [
                'layanan' => $this->layananStd->slug,
                'pengajuan' => $draf->id,
            ]));

        $respKirim->assertRedirect(route('dasbor.dosen.pengajuan.show', $draf->id));
        $draf->refresh();
        $this->assertSame(StatusPengajuan::Diajukan, $draf->status);
        $this->assertSame(route('dasbor.dosen.pengajuan.show', $draf->id), $draf->tautanDetailUntuk($this->dosenMurni));

        // 4. Halaman detail menampilkan NIDN & Prodi dosen, bukan NIM kosong
        $this->actingAs($this->dosenMurni)
            ->get(route('dasbor.dosen.pengajuan.show', $draf->id))
            ->assertStatus(200)
            ->assertSee('NIDN:')
            ->assertSee('0801000001')
            ->assertSee($this->prodiIf->nama);

        // 5. Batalkan via rute dosen
        $this->actingAs($this->dosenMurni)
            ->post(route('dasbor.dosen.pengajuan.batalkan', $draf->id), ['alasan' => 'Batal jadwal.'])
            ->assertRedirect(route('dasbor.dosen.pengajuan.show', $draf->id));

        $draf->refresh();
        $this->assertSame(StatusPengajuan::Dibatalkan, $draf->status);
    }

    public function test_dokumen_saya_dosen_menampilkan_std_dan_disposisi_serta_menutup_celah_unduh(): void
    {
        $pengajuanDosen = Pengajuan::create([
            'nomor_tiket' => 'TIK-DOS-001',
            'user_id' => $this->dosenMurni->id,
            'layanan_id' => $this->layananStd->id,
            'status' => StatusPengajuan::Diterbitkan,
        ]);

        Storage::disk('local')->put('dokumen/std-001.pdf', '%PDF-1.4 dummy');
        $berkasStd = Berkas::create([
            'pengajuan_id' => $pengajuanDosen->id,
            'jenis' => JenisBerkas::DokumenTerbit->value,
            'path_privat' => 'dokumen/std-001.pdf',
            'nama_asli' => 'STD-001.pdf',
            'mime' => 'application/pdf',
            'ukuran' => 14,
            'hash_sha256' => hash('sha256', '%PDF-1.4 dummy'),
            'diunggah_oleh' => $this->adminFakultas->id,
            'aktif' => true,
        ]);

        $dokStd = Dokumen::create([
            'pengajuan_id' => $pengajuanDosen->id,
            'jenis_dokumen' => 'Surat Tugas Dosen',
            'nomor_surat' => '010/UTS/FRS/STD/XII/2026',
            'kode_surat' => KodeSurat::STD,
            'nomor_urut' => 10,
            'tahun' => 2026,
            'hash_sha256' => hash('sha256', '%PDF-1.4 dummy'),
            'path_berkas' => 'dokumen/std-001.pdf',
            'ukuran_bita' => 14,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Dekan FRS UTS'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);
        $berkasStd->update(['dokumen_id' => $dokStd->id]);

        // Dokumen milik mahasiswa lain
        $pengajuanMhs = Pengajuan::create([
            'nomor_tiket' => 'TIK-MHS-999',
            'user_id' => $this->mahasiswaIf->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::Diterbitkan,
        ]);
        Storage::disk('local')->put('dokumen/mhs-999.pdf', '%PDF-1.4 secret');
        $dokMhs = Dokumen::create([
            'pengajuan_id' => $pengajuanMhs->id,
            'jenis_dokumen' => 'Surat Aktif Kuliah',
            'nomor_surat' => '099/UTS/FRS/SPP/XII/2026',
            'kode_surat' => KodeSurat::SPP,
            'nomor_urut' => 99,
            'tahun' => 2026,
            'hash_sha256' => hash('sha256', '%PDF-1.4 secret'),
            'path_berkas' => 'dokumen/mhs-999.pdf',
            'ukuran_bita' => 15,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Dekan FRS UTS'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);

        // Disposisi peminjaman ruangan dosen
        $ruangan = Ruangan::factory()->create(['nama' => 'Ruang Seminar FRS', 'aktif' => true]);
        $dokDisposisi = Dokumen::create([
            'jenis_dokumen' => 'Lembar Disposisi Ruangan',
            'nomor_surat' => '011/UTS/FRS/DISP/XII/2026',
            'kode_surat' => KodeSurat::DISP,
            'nomor_urut' => 11,
            'tahun' => 2026,
            'hash_sha256' => hash('sha256', 'disp'),
            'path_berkas' => 'dokumen/std-001.pdf',
            'ukuran_bita' => 14,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Dekan FRS UTS'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);
        PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PR-202612-0001',
            'user_id' => $this->dosenMurni->id,
            'ruangan_id' => $ruangan->id,
            'tanggal_pinjam' => now('Asia/Makassar')->addDays(2)->toDateString(),
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Rapat Kurikulum',
            'status' => StatusPeminjamanRuangan::Disetujui,
            'dokumen_id' => $dokDisposisi->id,
        ]);

        // Halaman Dokumen Saya menampilkan STD & Disposisi, tetapi tidak dokumen mahasiswa lain
        $this->actingAs($this->dosenMurni)
            ->get(route('dasbor.dosen.dokumen'))
            ->assertStatus(200)
            ->assertSee('010/UTS/FRS/STD/XII/2026')
            ->assertSee('011/UTS/FRS/DISP/XII/2026')
            ->assertDontSee('099/UTS/FRS/SPP/XII/2026');

        // Detail dokumen menampilkan NIDN dosen pemohon
        $this->actingAs($this->dosenMurni)
            ->get(route('dokumen.show', $dokStd->id))
            ->assertStatus(200)
            ->assertSee('NIDN: 0801000001');

        // Celah keamanan tertutup: Dosen dilarang mengunduh dokumen pengajuan milik mahasiswa lain
        $this->actingAs($this->dosenMurni)
            ->get(route('dokumen.unduh', $dokMhs->id))
            ->assertStatus(403);
    }

    public function test_ruang_kerja_tugas_jabatan_kaprodi_sekprodi_pa_form06_dan_pembimbing(): void
    {
        // Pengajuan Mahasiswa IF (Tugas Akhir + Yudisium)
        $pengajuanTa = Pengajuan::create([
            'nomor_tiket' => 'TIK-TA-001',
            'user_id' => $this->mahasiswaIf->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswaIf->nama, 'nim' => '2410550101', 'prodi' => $this->prodiIf->nama],
                'data_form' => ['judul_skripsi' => 'Deteksi Anomali Jaringan'],
            ],
        ]);

        $pengajuanYud = Pengajuan::create([
            'nomor_tiket' => 'TIK-YUD-001',
            'user_id' => $this->mahasiswaIf->id,
            'layanan_id' => $this->layananYudisium->id,
            'status' => StatusPengajuan::Diajukan,
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswaIf->nama, 'nim' => '2410550101', 'prodi' => $this->prodiIf->nama],
                'data_form' => ['dosen_pa_id' => $this->dosenPa->id, 'judul_skripsi' => 'Skripsi Yudisium'],
            ],
        ]);

        app(YudisiumService::class)->daftarkanYudisium($pengajuanYud, [
            'dosen_pa_id' => $this->dosenPa->id,
            'judul_skripsi' => 'Skripsi Yudisium',
            'judul_skripsi_en' => 'Yudisium Thesis',
            'nilai_ta' => 'A',
        ], $this->mahasiswaIf);

        // 1. Otorisasi sub-halaman jabatan menolak dosen murni (403), tapi indeks mengembalikan 200 kosong
        $this->actingAs($this->dosenMurni)->get(route('dasbor.dosen.tugas-jabatan'))
            ->assertStatus(200)
            ->assertSee('Belum Ada Tugas Jabatan Aktif');
        $this->actingAs($this->dosenMurni)->get(route('dasbor.dosen.tugas.kaprodi'))->assertStatus(403);
        $this->actingAs($this->dosenMurni)->get(route('dasbor.dosen.tugas.sekprodi'))->assertStatus(403);
        $this->actingAs($this->dosenMurni)->get(route('dasbor.dosen.tugas.pa'))->assertStatus(403);
        $this->actingAs($this->dosenMurni)->get(route('dasbor.dosen.tugas.pembimbing'))->assertStatus(403);

        // 2. Kaprodi Mesin tidak melihat pengajuan mahasiswa IF, tapi melihat ruang kerja prodi Mesin
        $this->actingAs($this->dosenKaprodi)
            ->get(route('dasbor.dosen.tugas.kaprodi'))
            ->assertStatus(200)
            ->assertSee($this->prodiMesin->nama)
            ->assertDontSee('TIK-TA-001');

        // 3. Sekprodi IF melihat pengajuan mahasiswa IF dan bisa meninjau detail + catatan internal (PengajuanPolicy tanpa error)
        $this->actingAs($this->dosenSekprodi)
            ->get(route('dasbor.dosen.tugas.sekprodi'))
            ->assertStatus(200)
            ->assertSee('TIK-TA-001');

        $this->actingAs($this->dosenSekprodi)
            ->get(route('dasbor.dosen.tugas.pengajuan.show', $pengajuanTa->id))
            ->assertStatus(200)
            ->assertSee('Deteksi Anomali Jaringan');

        $this->actingAs($this->dosenSekprodi)
            ->post(route('dasbor.dosen.tugas.pengajuan.catatan', $pengajuanTa->id), [
                'catatan' => 'Berkas telah dicek oleh Sekprodi Informatika.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('catatan_internal', [
            'pengajuan_id' => $pengajuanTa->id,
            'user_id' => $this->dosenSekprodi->id,
        ]);

        // 4. Pembimbing TA melihat pengajuan TA & Yudisium mahasiswa bimbingannya
        $this->actingAs($this->dosenPembimbing)
            ->get(route('dasbor.dosen.tugas.pembimbing'))
            ->assertStatus(200)
            ->assertSee('TIK-TA-001')
            ->assertSee('Pembimbing 1');

        // 5. Dosen PA melihat Form 06 Yudisium dan bisa menyetujuinya, sedangkan dosen lain ditolak 403
        $this->actingAs($this->dosenMurni)
            ->post(route('dasbor.dosen.tugas.pa.form06', $pengajuanYud->id), [
                'keputusan' => 'setujui',
                'syarat_sks_lengkap' => 1,
                'syarat_bebas_tunggakan' => 1,
                'syarat_nilai_lengkap' => 1,
                'syarat_naskah_skripsi' => 1,
                'syarat_rekomendasi_kelulusan' => 1,
            ])
            ->assertStatus(403);

        $this->actingAs($this->dosenPa)
            ->get(route('dasbor.dosen.tugas.pa'))
            ->assertStatus(200)
            ->assertSee('TIK-YUD-001');

        $this->actingAs($this->dosenPa)
            ->post(route('dasbor.dosen.tugas.pa.form06', $pengajuanYud->id), [
                'keputusan' => 'setujui',
                'syarat_sks_lengkap' => 1,
                'syarat_bebas_tunggakan' => 1,
                'syarat_nilai_lengkap' => 1,
                'syarat_naskah_skripsi' => 1,
                'syarat_rekomendasi_kelulusan' => 1,
                'catatan' => 'Memenuhi syarat akademik.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pendaftaran_yudisium', [
            'pengajuan_id' => $pengajuanYud->id,
            'status_pa' => 'Disetujui',
        ]);
    }

    public function test_sidebar_dinamis_dan_dasbor_dosen_bebas_403_serta_menyembunyikan_bagian_tanpa_peran_tambahan(): void
    {
        // 1. Dosen murni (1 peran, tanpa jabatan) tidak melihat Tugas Jabatan, Pengalih Peran, maupun Distribusi Tugas Jabatan
        $this->actingAs($this->dosenMurni);
        $menuMurni = MenuHelper::menuUntukPeran('dosen');
        $kunciMurni = collect($menuMurni)->flatMap(fn ($g) => collect($g['item'])->pluck('kunci'))->all();
        $this->assertNotContains('tugas-jabatan', $kunciMurni);
        $this->assertNotContains('pengalih-peran', $kunciMurni);

        $this->actingAs($this->dosenMurni)
            ->get(route('dasbor'))
            ->assertStatus(200)
            ->assertDontSee('Distribusi Tugas Jabatan Struktural');

        // 2. Kaprodi Teknik Mesin melihat label prodi dinamis di sidebar, tidak melihat Kepala Lab
        $this->actingAs($this->dosenKaprodi);
        $menuKaprodi = MenuHelper::menuUntukPeran('dosen');
        $tugasItem = collect($menuKaprodi)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'tugas-jabatan');
        $this->assertNotNull($tugasItem);
        $subLabels = collect($tugasItem['sub_items'])->pluck('label')->all();
        $this->assertContains('Kaprodi '.$this->prodiMesin->nama, $subLabels);
        $this->assertNotContains('Kepala Lab', $subLabels);

        // Klik chip jabatan Kaprodi di dasbor tidak menghasilkan 403
        $this->actingAs($this->dosenKaprodi)
            ->post(route('pengalih-peran'), [
                'peran' => 'dosen',
                'tampilan' => 'Kaprodi '.$this->prodiMesin->nama,
            ])
            ->assertStatus(302);

        // 3. Kepala Lab melihat panel Kepala Lab meski tampilan switched ke "Kepala Lab Lab Jaringan"
        $this->actingAs($this->dosenKalab)
            ->post(route('pengalih-peran'), [
                'peran' => 'dosen',
                'tampilan' => 'Kepala Lab Lab Jaringan',
            ])
            ->assertStatus(302);

        $this->actingAs($this->dosenKalab)
            ->get(route('dasbor'))
            ->assertStatus(200)
            ->assertSee('Tugas Kepala Laboratorium');
    }

    public function test_profil_dosen_dan_form_swafoto_peminjaman_ruangan(): void
    {
        // 1. Profil dosen tanpa profilDosen tidak menampilkan NIDN dummy
        $dosenTanpaProfil = User::factory()->create([
            'nama' => 'Dosen Tanpa Profil',
            'email' => 'tanpa.profil@uts.ac.id',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $dosenTanpaProfil->tetapkanPeran(PeranKode::Dosen);

        $this->actingAs($dosenTanpaProfil)
            ->get(route('profil'))
            ->assertStatus(200)
            ->assertDontSee('0807039002');

        // 2. Profil Kaprodi menampilkan Jabatan Struktural Aktif
        $this->actingAs($this->dosenKaprodi)
            ->get(route('profil'))
            ->assertStatus(200)
            ->assertSee('Jabatan Struktural')
            ->assertSee($this->prodiMesin->nama);

        // 3. Form swafoto muncul dan dapat dikirim oleh Dosen pada peminjaman ruangan Disetujui -> Digunakan -> MenungguVerifikasiSelesai
        $ruangan = Ruangan::factory()->create(['nama' => 'Ruang Rapat FRS', 'aktif' => true]);
        $ruanganService = app(PeminjamanRuanganService::class);
        $besok = now('Asia/Makassar')->addDay()->toDateString();

        $peminjaman = $ruanganService->ajukan($this->dosenMurni, [
            'ruangan_id' => $ruangan->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Sidang Proposal',
        ]);
        $peminjaman = $ruanganService->setujui($peminjaman, $this->adminFakultas, 'Disetujui.');

        $this->actingAs($this->dosenMurni)
            ->get(route('dasbor.dosen.peminjaman-ruangan.show', $peminjaman->id))
            ->assertStatus(200)
            ->assertSee('Verifikasi Swafoto Penggunaan Ruangan')
            ->assertSee('Unggah Swafoto &amp; Mulai Gunakan', false);

        $this->actingAs($this->dosenMurni)
            ->post(route('dasbor.dosen.peminjaman-ruangan.selfie-mulai', $peminjaman->id), [
                'foto_selfie' => UploadedFile::fake()->image('mulai.jpg', 400, 400),
            ])
            ->assertRedirect();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::Digunakan, $peminjaman->status);

        $this->actingAs($this->dosenMurni)
            ->get(route('dasbor.dosen.peminjaman-ruangan.show', $peminjaman->id))
            ->assertStatus(200)
            ->assertSee('Unggah Swafoto &amp; Selesai Gunakan', false);

        $this->actingAs($this->dosenMurni)
            ->post(route('dasbor.dosen.peminjaman-ruangan.selfie-selesai', $peminjaman->id), [
                'foto_selfie' => UploadedFile::fake()->image('selesai.jpg', 400, 400),
            ])
            ->assertRedirect();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::MenungguVerifikasiSelesai, $peminjaman->status);
    }

    public function test_status_aktif_sidebar_dasbor_tidak_menyala_di_menu_lain_dan_ringkasan_dasbor_dosen(): void
    {
        // 1. Cek MenuHelper::isItemAktif dan render HTML pada /dasbor vs menu dosen lain
        $itemDasbor = ['kunci' => 'dasbor', 'rute' => 'dasbor'];
        $itemPengajuan = ['kunci' => 'pengajuan-saya', 'rute' => 'dasbor.dosen.pengajuan'];

        $this->actingAs($this->dosenMurni)->get(route('dasbor'))->assertStatus(200);
        $this->assertTrue(MenuHelper::isItemAktif($itemDasbor));
        $this->assertFalse(MenuHelper::isItemAktif($itemPengajuan));

        $respPengajuan = $this->actingAs($this->dosenMurni)->get(route('dasbor.dosen.pengajuan'));
        $respPengajuan->assertStatus(200);
        $this->assertFalse(MenuHelper::isItemAktif($itemDasbor));
        $this->assertTrue(MenuHelper::isItemAktif($itemPengajuan));

        $htmlPengajuan = $respPengajuan->getContent();
        $this->assertMatchesRegularExpression(
            '/<a\s+href="'.preg_quote(route('dasbor'), '/').'"\s+class="[^"]*border-transparent/',
            $htmlPengajuan
        );
        $this->assertMatchesRegularExpression(
            '/<a\s+href="'.preg_quote(route('dasbor.dosen.pengajuan'), '/').'"\s+class="[^"]*border-\[#BB080B\]/',
            $htmlPengajuan
        );

        $this->actingAs($this->dosenMurni)->get(route('dasbor.dosen.dokumen'))->assertStatus(200);
        $this->assertFalse(MenuHelper::isItemAktif($itemDasbor));

        $pengumuman = KontenBeranda::create([
            'judul' => 'Rapat Senat Dosen Semester Ganjil',
            'slug' => 'rapat-senat-dosen-semester-ganjil',
            'kategori' => 'pengumuman',
            'target_peran' => ['dosen'],
            'ringkasan' => 'Undangan rapat koordinasi seluruh dosen FRS UTS.',
            'isi' => '<p>Mohon kehadiran seluruh dosen.</p>',
            'status' => 'tayang',
            'disematkan' => true,
            'penulis_id' => $this->adminFakultas->id,
            'diterbitkan_pada' => now()->subHour(),
        ]);

        $this->actingAs($this->dosenMurni)->get(route('dasbor.pengumuman.show', $pengumuman->id))->assertStatus(200);
        $this->assertFalse(MenuHelper::isItemAktif($itemDasbor));
        $this->assertTrue(MenuHelper::isItemAktif(['kunci' => 'pengumuman', 'rute' => 'dasbor.pengumuman.index']));

        // 2. Cek 3 widget ringkas di Dasbor Dosen menampilkan data nyata
        $pengajuanDosen = Pengajuan::create([
            'nomor_tiket' => 'TIK-RINGKAS-01',
            'user_id' => $this->dosenPa->id,
            'layanan_id' => $this->layananStd->id,
            'status' => StatusPengajuan::Diterbitkan,
        ]);

        Dokumen::create([
            'pengajuan_id' => $pengajuanDosen->id,
            'jenis_dokumen' => 'Surat Tugas Dosen',
            'nomor_surat' => '055/UTS/FRS/STD/XII/2026',
            'kode_surat' => KodeSurat::STD,
            'nomor_urut' => 55,
            'tahun' => 2026,
            'hash_sha256' => hash('sha256', 'ringkas-std'),
            'path_berkas' => 'dokumen/std-ringkas.pdf',
            'ukuran_bita' => 120,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Dekan FRS UTS'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->adminFakultas->id,
            'diterbitkan_pada' => now(),
        ]);

        $this->actingAs($this->dosenPa)
            ->get(route('dasbor'))
            ->assertStatus(200)
            ->assertSee('Pengajuan Saya Terbaru')
            ->assertSee('TIK-RINGKAS-01')
            ->assertSee('Dokumen Terbit Terbaru')
            ->assertSee('055/UTS/FRS/STD/XII/2026')
            ->assertSee('Ringkasan Mahasiswa Bimbingan')
            ->assertSee('Pengumuman Resmi Fakultas')
            ->assertSee('Rapat Senat Dosen Semester Ganjil');
    }
}
