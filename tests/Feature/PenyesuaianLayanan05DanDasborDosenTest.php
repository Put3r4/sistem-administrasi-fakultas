<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\KodeSurat;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\User;
use App\Services\ContohDokumenRegistry;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PenyesuaianLayanan05DanDasborDosenTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodi;

    protected User $dosen;

    protected User $kaprodi;

    protected User $sekprodi;

    protected User $mahasiswa;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Storage::fake('private');
        Notification::fake();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            LayananKatalogSeeder::class,
        ]);

        $this->prodi = Prodi::where('kode', 'IF')->firstOrFail();

        $this->dosen = User::factory()->dosen()->create(['nama' => 'Ahmad Dahlan']);
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '0812345601',
            'gelar' => 'S.T., M.T.',
            'no_wa' => '081234560001',
        ]);

        $this->kaprodi = User::factory()->dosen()->create(['nama' => 'Rodianto']);
        ProfilDosen::create([
            'user_id' => $this->kaprodi->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '0812345602',
            'gelar' => 'S.Kom., M.Kom.',
            'no_wa' => '081234560002',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->kaprodi->id,
            'prodi_id' => $this->prodi->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonths(3),
        ]);

        $this->sekprodi = User::factory()->dosen()->create(['nama' => 'Julkarnain']);
        ProfilDosen::create([
            'user_id' => $this->sekprodi->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '0812345603',
            'gelar' => 'S.Si., M.Sc.',
            'no_wa' => '081234560003',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->sekprodi->id,
            'prodi_id' => $this->prodi->id,
            'jenis' => JenisJabatan::Sekprodi->value,
            'mulai' => now()->subMonths(3),
        ]);

        $this->mahasiswa = User::factory()->mahasiswa()->create(['nama' => 'Siti Aminah']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2201010099',
            'angkatan' => '2022',
            'no_wa' => '081234560099',
        ]);

        $this->admin = User::factory()->adminFakultas()->create();
        $dekan = User::factory()->dekan()->create(['nama' => 'Muhamad Hidayat, Ph.D']);
        ProfilPejabat::create([
            'user_id' => $dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);
    }

    public function test_rekomendasi_prodi_lolos_tanpa_instansi_tujuan_dan_pdf_menyembunyikan_baris_instansi(): void
    {
        $layanan = Layanan::where('kode', '05_rekomendasi_prodi')->firstOrFail();
        $service = app(PengajuanService::class);
        $penerbitan = app(PenerbitanService::class);

        $draf = $service->simpanDraf($this->dosen, $layanan, [
            'instansi_tujuan' => '',
            'keperluan_rekomendasi' => 'Keperluan seleksi hibah riset kolaborasi internasional',
        ]);

        $diajukan = $service->ajukan($draf, []);
        $this->assertSame(StatusPengajuan::Diajukan, $diajukan->status);

        $susunanKosong = $penerbitan->susunPratinjauPemohon($this->dosen, $layanan, [
            'instansi_tujuan' => '',
            'keperluan_rekomendasi' => 'Keperluan seleksi hibah riset kolaborasi internasional',
        ], true);
        $htmlKosong = view($susunanKosong[0]['view'], $susunanKosong[0]['data'])->render();

        $this->assertStringNotContainsString('Instansi Dituju', $htmlKosong);
        $this->assertStringNotContainsString('pada <strong>-</strong>', $htmlKosong);
        $this->assertStringNotContainsString('instansi terkait', $htmlKosong);
        $this->assertStringContainsString('Nama Dosen', $htmlKosong);
        $this->assertStringContainsString('Keperluan seleksi hibah riset kolaborasi internasional', $htmlKosong);

        $susunanTerisi = $penerbitan->susunPratinjauPemohon($this->dosen, $layanan, [
            'instansi_tujuan' => 'Lembaga Pengelola Dana Pendidikan',
            'keperluan_rekomendasi' => 'Pendaftaran beasiswa riset doktoral',
        ], true);
        $htmlTerisi = view($susunanTerisi[0]['view'], $susunanTerisi[0]['data'])->render();

        $this->assertStringContainsString('Instansi Dituju', $htmlTerisi);
        $this->assertStringContainsString('Lembaga Pengelola Dana Pendidikan', $htmlTerisi);
    }

    public function test_pratinjau_contoh_dan_live_dosen_tidak_memakai_template_mahasiswa(): void
    {
        $registry = app(ContohDokumenRegistry::class);
        $layananRekomendasi = Layanan::where('kode', '05_rekomendasi_prodi')->firstOrFail();
        $layananKunjungan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();

        // Contoh statis: mahasiswa -> utama, dosen -> varian dosen, eksplisit prodi -> varian prodi
        $resMhs = $this->actingAs($this->mahasiswa)->get(route('layanan.pratinjau-template', $layananRekomendasi->slug));
        $resMhs->assertOk();
        $this->assertSame($registry->pathUntuk($layananRekomendasi, 'utama'), $resMhs->baseResponse->getFile()->getPathname());

        $resDosen = $this->actingAs($this->dosen)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('layanan.pratinjau-template', $layananRekomendasi->slug));
        $resDosen->assertOk();
        $this->assertSame($registry->pathUntuk($layananRekomendasi, 'dosen'), $resDosen->baseResponse->getFile()->getPathname());

        $resProdi = $this->actingAs($this->kaprodi)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('layanan.pratinjau-template', [$layananRekomendasi->slug, 'varian' => 'prodi']));
        $resProdi->assertOk();
        $this->assertSame($registry->pathUntuk($layananRekomendasi, 'prodi'), $resProdi->baseResponse->getFile()->getPathname());

        // Kunjungan industri: dosen (Kaprodi/Sekprodi) otomatis menerima varian prodi
        $resKunjunganProdi = $this->actingAs($this->sekprodi)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('layanan.pratinjau-template', $layananKunjungan->slug));
        $resKunjunganProdi->assertOk();
        $this->assertSame($registry->pathUntuk($layananKunjungan, 'prodi'), $resKunjunganProdi->baseResponse->getFile()->getPathname());

        // Live preview: dosen multi-peran (punya profilMahasiswa) & dosen tanpa NIDN tetap memakai blok Dosen
        $multiRole = User::factory()->dosen()->create(['nama' => 'Dosen Multi']);
        $multiRole->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilDosen::create([
            'user_id' => $multiRole->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '',
            'gelar' => 'M.Kom.',
            'no_wa' => '081299990001',
        ]);
        ProfilMahasiswa::factory()->create([
            'user_id' => $multiRole->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2101010001',
        ]);

        $penerbitan = app(PenerbitanService::class);
        $susunanMulti = $penerbitan->susunPratinjauPemohon($multiRole, $layananRekomendasi, [
            'keperluan_rekomendasi' => 'Uji pratinjau dosen multi peran',
        ], true);
        $htmlMulti = view($susunanMulti[0]['view'], $susunanMulti[0]['data'])->render();

        $this->assertStringContainsString('Nama Dosen', $htmlMulti);
        $this->assertStringContainsString('Dosen Multi, M.Kom.', $htmlMulti);
        $this->assertStringNotContainsString('Semester / Angkatan', $htmlMulti);
        $this->assertStringNotContainsString('2101010001', $htmlMulti);

        // Live preview Sekprodi atas nama Program Studi menampilkan label Sekretaris Program Studi asli
        $susunanSekprodi = $penerbitan->susunPratinjauPemohon($this->sekprodi, $layananKunjungan, [
            'tempat_kunjungan' => 'PT Amman Mineral',
            'alamat_perusahaan' => 'Batu Hijau',
            'tujuan_kunjungan' => 'Observasi sistem industri',
            'tanggal_kunjungan' => '2026-12-20',
        ], true);
        $htmlSekprodi = view($susunanSekprodi[0]['view'], $susunanSekprodi[0]['data'])->render();

        $this->assertStringContainsString('Sekretaris Program Studi', $htmlSekprodi);
        $this->assertStringContainsString('0812345603', $htmlSekprodi);
        $this->assertStringContainsString($this->prodi->nama, $htmlSekprodi);
    }

    public function test_surat_tugas_dosen_undangan_opsional_poster_wajib_dan_wa_sinkron_dari_akun(): void
    {
        $layanan = Layanan::where('kode', '05_surat_tugas_dosen')->firstOrFail();
        $service = app(PengajuanService::class);

        $this->assertSame('081234560001', $this->dosen->profilDosen->no_hp);

        $draf = $service->simpanDraf($this->dosen, $layanan, []);
        $payload = [
            'no_hp' => '089999999999', // spoof harus diabaikan
            'penugasan_sebagai' => 'Narasumber',
            'penyelenggara' => 'BRIN',
            'tempat' => 'Jakarta',
            'agenda' => 'Workshop Rekayasa Perangkat Lunak',
            'tanggal_mulai' => '2026-12-10',
            'waktu_mulai' => '08:30',
            'tanggal_selesai' => '2026-12-10',
            'waktu_selesai' => '16:00',
        ];

        // Gagal tanpa poster, tidak gagal karena undangan kosong
        try {
            $service->ajukan($draf, $payload);
            $this->fail('Seharusnya gagal karena poster kegiatan wajib.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('berkas_poster_kegiatan', $e->errors());
            $this->assertArrayNotHasKey('berkas_undangan_kegiatan', $e->errors());
        }

        // Unggah poster saja
        $posterSlot = $layanan->persyaratan()->where('kode_slot', 'poster_kegiatan')->firstOrFail();
        $this->buatBerkasAktif($draf, $this->dosen, $posterSlot->id, 'poster.pdf');

        $diajukan = $service->ajukan($draf->fresh(), $payload);
        $this->assertSame(StatusPengajuan::Diajukan, $diajukan->status);
        $this->assertSame('6281234560001', $diajukan->snapshot_data['data_form']['no_hp']);
        $this->assertSame('08.30', $diajukan->snapshot_data['data_form']['waktu_mulai']);
        $this->assertSame('16.00', $diajukan->snapshot_data['data_form']['waktu_selesai']);

        // Dosen tanpa no_wa diblokir dan melihat tautan ke /profil di form
        $dosenTanpaWa = User::factory()->dosen()->create(['nama' => 'Dosen Tanpa WA']);
        ProfilDosen::create([
            'user_id' => $dosenTanpaWa->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '0812345699',
            'no_wa' => null,
        ]);

        $this->actingAs($dosenTanpaWa)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layanan->slug))
            ->assertOk()
            ->assertSee(route('profil'))
            ->assertSee('Lengkapi di halaman Profil');

        $drafTanpaWa = $service->simpanDraf($dosenTanpaWa, $layanan, []);
        $this->buatBerkasAktif($drafTanpaWa, $dosenTanpaWa, $posterSlot->id, 'poster2.pdf');

        try {
            $service->ajukan($drafTanpaWa, $payload);
            $this->fail('Seharusnya gagal ketika profil_dosen.no_wa kosong.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('no_hp', $e->errors());
        }
    }

    public function test_surat_tugas_dosen_validasi_rentang_tanggal_dan_jam_pemohon_dan_admin(): void
    {
        $layanan = Layanan::where('kode', '05_surat_tugas_dosen')->firstOrFail();
        $service = app(PengajuanService::class);
        $posterSlot = $layanan->persyaratan()->where('kode_slot', 'poster_kegiatan')->firstOrFail();

        $dasar = [
            'penugasan_sebagai' => 'Pemakalah',
            'penyelenggara' => 'UTS',
            'tempat' => 'Aula FRS',
            'agenda' => 'Simposium Riset',
        ];

        $kasusGagal = [
            'tanggal_mundur' => ['tanggal_mulai' => '2026-12-12', 'waktu_mulai' => '08.00', 'tanggal_selesai' => '2026-12-10', 'waktu_selesai' => '16.00', 'kunci' => 'tanggal_selesai'],
            'jam_sama_hari_sama' => ['tanggal_mulai' => '2026-12-10', 'waktu_mulai' => '10.00', 'tanggal_selesai' => '2026-12-10', 'waktu_selesai' => '10.00', 'kunci' => 'waktu_selesai'],
            'jam_mundur_hari_sama' => ['tanggal_mulai' => '2026-12-10', 'waktu_mulai' => '14.00', 'tanggal_selesai' => '2026-12-10', 'waktu_selesai' => '09.00', 'kunci' => 'waktu_selesai'],
            'format_jam_invalid' => ['tanggal_mulai' => '2026-12-10', 'waktu_mulai' => '25.00', 'tanggal_selesai' => '2026-12-10', 'waktu_selesai' => '26.00', 'kunci' => 'waktu_mulai'],
        ];

        foreach ($kasusGagal as $namaKasus => $waktu) {
            $draf = $service->simpanDraf($this->dosen, $layanan, []);
            $this->buatBerkasAktif($draf, $this->dosen, $posterSlot->id, "poster-{$namaKasus}.pdf");
            $kunci = $waktu['kunci'];
            unset($waktu['kunci']);

            try {
                $service->ajukan($draf, array_merge($dasar, $waktu));
                $this->fail("Kasus {$namaKasus} seharusnya gagal validasi.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($kunci, $e->errors(), "Kunci galat salah pada kasus {$namaKasus}.");
            }
        }

        // Lintas hari dengan jam selesai lebih kecil dari jam mulai harus diterima (mis. 19.00 s.d. besok 08.00)
        $drafLintasHari = $service->simpanDraf($this->dosen, $layanan, []);
        $this->buatBerkasAktif($drafLintasHari, $this->dosen, $posterSlot->id, 'poster-lintas.pdf');
        $diajukan = $service->ajukan($drafLintasHari, array_merge($dasar, [
            'tanggal_mulai' => '2026-12-10',
            'waktu_mulai' => '19.00',
            'tanggal_selesai' => '2026-12-11',
            'waktu_selesai' => '08.00',
        ]));
        $diajukan->update(['status' => StatusPengajuan::DalamVerifikasi]);

        // Koreksi isian oleh Admin Fakultas: tolak jam mundur di hari sama
        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $diajukan), array_merge($dasar, [
                'tanggal_mulai' => '2026-12-10',
                'waktu_mulai' => '15.00',
                'tanggal_selesai' => '2026-12-10',
                'waktu_selesai' => '12.00',
            ]))
            ->assertSessionHasErrors('waktu_selesai');

        // Koreksi isian oleh Admin Fakultas: terima valid & normalisasi titik dua ke titik
        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.edit-isian', $diajukan), array_merge($dasar, [
                'tanggal_mulai' => '2026-12-10',
                'waktu_mulai' => '08:15',
                'tanggal_selesai' => '2026-12-10',
                'waktu_selesai' => '16:45',
            ]))
            ->assertSessionHasNoErrors();

        $diajukan->refresh();
        $this->assertSame('08.15', $diajukan->snapshot_data['data_form']['waktu_mulai']);
        $this->assertSame('16.45', $diajukan->snapshot_data['data_form']['waktu_selesai']);
    }

    public function test_pdf_surat_tugas_dosen_format_waktu_hari_sama_beda_hari_dan_arsip_lama(): void
    {
        $layanan = Layanan::where('kode', '05_surat_tugas_dosen')->firstOrFail();
        $penerbitan = app(PenerbitanService::class);

        $hariSama = $penerbitan->susunPratinjauPemohon($this->dosen, $layanan, [
            'tanggal_mulai' => '2026-12-10',
            'waktu_mulai' => '08.00',
            'tanggal_selesai' => '2026-12-10',
            'waktu_selesai' => '16.00',
        ], true);
        $this->assertSame('10 Desember 2026, 08.00 – 16.00 WITA', $hariSama[0]['data']['waktu']);

        $bedaHari = $penerbitan->susunPratinjauPemohon($this->dosen, $layanan, [
            'tanggal_mulai' => '2026-12-10',
            'waktu_mulai' => '08.00',
            'tanggal_selesai' => '2026-12-12',
            'waktu_selesai' => '16.00',
        ], true);
        $this->assertSame('10 Desember 2026, 08.00 WITA s.d. 12 Desember 2026, 16.00 WITA', $bedaHari[0]['data']['waktu']);

        $arsipLama = $penerbitan->susunPratinjauPemohon($this->dosen, $layanan, [
            'waktu' => '09.00 - 12.00 WITA',
        ], true);
        $this->assertSame('09.00 - 12.00 WITA', $arsipLama[0]['data']['waktu']);
    }

    public function test_izin_penelitian_dan_pengabdian_dosen_wa_otomatis_dari_akun(): void
    {
        $service = app(PengajuanService::class);

        $konfigurasi = [
            '05_izin_penelitian_dosen' => [
                'no_hp' => '088888888888',
                'nama_instansi' => 'Dinas Pertanian Sumbawa',
                'alamat_instansi' => 'Jl. Garuda No. 1, Sumbawa',
                'judul_penelitian' => 'Analisis Sensor Kelembapan Lahan',
                'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
                'kegiatan_penelitian' => 'Pengambilan sampel lapangan',
                'tanggal_mulai' => '2026-12-10',
                'tanggal_selesai' => '2026-12-20',
            ],
            '05_izin_pengabdian_dosen' => [
                'no_hp' => '088888888888',
                'nama_instansi' => 'Desa Moyo Mekar',
                'alamat_instansi' => 'Kecamatan Moyo Hilir, Sumbawa',
                'tema_pengabdian' => 'Digitalisasi Administrasi Desa',
                'bentuk_kegiatan' => 'Pelatihan operator desa',
                'tanggal_mulai' => '2026-12-10',
                'tanggal_selesai' => '2026-12-12',
            ],
        ];

        foreach ($konfigurasi as $kode => $payload) {
            $layanan = Layanan::where('kode', $kode)->firstOrFail();
            $draf = $service->simpanDraf($this->dosen, $layanan, []);
            foreach ($layanan->persyaratan()->where('wajib', true)->get() as $syarat) {
                $this->buatBerkasAktif($draf, $this->dosen, $syarat->id, $syarat->kode_slot.'.pdf');
            }

            $diajukan = $service->ajukan($draf->fresh(), $payload);
            $this->assertSame(StatusPengajuan::Diajukan, $diajukan->status);
            $this->assertSame('6281234560001', $diajukan->snapshot_data['data_form']['no_hp']);
        }
    }

    public function test_pembatasan_data_penelitian_dan_kunjungan_industri_per_peran(): void
    {
        $layananData = Layanan::where('kode', '05_data_penelitian')->firstOrFail();
        $layananKunjungan = Layanan::where('kode', '05_kunjungan_industri')->firstOrFail();
        $service = app(PengajuanService::class);

        // 05_data_penelitian dilarang untuk seluruh akun dosen (biasa, kaprodi, sekprodi)
        foreach ([$this->dosen, $this->kaprodi, $this->sekprodi] as $userDosen) {
            $this->actingAs($userDosen)->withSession(['peran_aktif' => 'dosen'])
                ->get(route('dasbor.dosen.ajukan.buat', $layananData->slug))
                ->assertForbidden();

            $this->actingAs($userDosen)->withSession(['peran_aktif' => 'dosen'])
                ->post(route('dasbor.dosen.ajukan.pratinjau', $layananData->slug), [])
                ->assertForbidden();

            try {
                $service->simpanDraf($userDosen, $layananData, []);
                $this->fail('Akun dosen tidak boleh membuat draf 05_data_penelitian.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('layanan', $e->errors());
            }
        }

        // Kaprodi/Sekprodi pada 05_kunjungan_industri ditolak bila mencoba Perorangan
        $drafKaprodi = $service->simpanDraf($this->kaprodi, $layananKunjungan, [
            'tempat_kunjungan' => 'PT Amman Mineral',
            'alamat_perusahaan' => 'Batu Hijau',
            'tujuan_kunjungan' => 'Studi ekskursi prodi',
            'tanggal_kunjungan' => '2026-12-22',
        ]);
        try {
            $service->ajukan($drafKaprodi, ['atas_nama' => 'Perorangan']);
            $this->fail('Kaprodi tidak boleh mengajukan kunjungan industri atas nama Perorangan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('atas_nama', $e->errors());
        }

        $resForm = $this->actingAs($this->kaprodi)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor.dosen.ajukan.buat', $layananKunjungan->slug));
        $resForm->assertOk();
        $resForm->assertSee('Diajukan Atas Nama Program Studi');
        $resForm->assertSee('name="atas_nama" value="Program Studi"', false);

        // Mahasiswa tetap dapat mengakses kedua layanan
        $this->actingAs($this->mahasiswa)->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.ajukan.buat', $layananData->slug))
            ->assertOk();
        $this->actingAs($this->mahasiswa)->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.ajukan.buat', $layananKunjungan->slug))
            ->assertOk();

        // Akun multi-peran yang sedang aktif sebagai mahasiswa tetap boleh mengakses 05_data_penelitian
        $multiRole = User::factory()->dosen()->create(['nama' => 'Multi Peran']);
        $multiRole->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilDosen::create(['user_id' => $multiRole->id, 'prodi_id' => $this->prodi->id, 'nidn' => '0812345688', 'no_wa' => '081234568888']);
        ProfilMahasiswa::factory()->create(['user_id' => $multiRole->id, 'prodi_id' => $this->prodi->id, 'nim' => '2301010088']);

        $this->actingAs($multiRole)->withSession(['peran_aktif' => 'mahasiswa'])
            ->get(route('dasbor.mahasiswa.ajukan.buat', $layananData->slug))
            ->assertOk();
    }

    public function test_dasbor_dosen_menampilkan_layanan_saya_di_atas_peminjaman_sarpras(): void
    {
        $layananStd = Layanan::where('kode', '05_surat_tugas_dosen')->firstOrFail();

        Pengajuan::create([
            'user_id' => $this->dosen->id,
            'layanan_id' => $layananStd->id,
            'nomor_tiket' => 'TIK-DRAF-01',
            'status' => StatusPengajuan::Draf,
        ]);

        Pengajuan::create([
            'user_id' => $this->dosen->id,
            'layanan_id' => $layananStd->id,
            'nomor_tiket' => 'TIK-REV-02',
            'status' => StatusPengajuan::PerluRevisi,
        ]);

        $terbit = Pengajuan::create([
            'user_id' => $this->dosen->id,
            'layanan_id' => $layananStd->id,
            'nomor_tiket' => 'TIK-OK-03',
            'status' => StatusPengajuan::Diterbitkan,
        ]);

        Storage::disk('local')->put('dokumen/std-terbit-uji.pdf', '%PDF-1.4 dummy');
        Dokumen::create([
            'pengajuan_id' => $terbit->id,
            'nomor_surat' => '099/UTS/FRS/STD/XII/2026',
            'kode_surat' => KodeSurat::STD,
            'nomor_urut' => 99,
            'tahun' => 2026,
            'hash_sha256' => hash('sha256', '%PDF-1.4 dummy'),
            'path_berkas' => 'dokumen/std-terbit-uji.pdf',
            'ukuran_bita' => 14,
            'mime_type' => 'application/pdf',
            'penandatangan_snapshot' => ['nama' => 'Dekan FRS UTS'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $this->admin->id,
            'diterbitkan_pada' => now(),
        ]);

        $response = $this->actingAs($this->dosen)->withSession(['peran_aktif' => 'dosen'])
            ->get(route('dasbor'));

        $response->assertOk();
        $response->assertSee('Layanan Saya');
        $response->assertSee('Daftar permohonan surat dan status penanganan administratif aktif.');
        $response->assertDontSee('Pengajuan Saya Terbaru');
        $response->assertSee('TIK-DRAF-01');
        $response->assertSee('Lanjutkan');
        $response->assertSee('TIK-REV-02');
        $response->assertSee('Unggah Ulang');
        $response->assertSee('TIK-OK-03');
        $response->assertSee('Lihat');
        $response->assertSee('Unduh');

        $response->assertSeeInOrder([
            'Layanan Saya',
            'Peminjaman Sarpras & Fasilitas Laboratorium',
        ], false);
    }

    private function buatBerkasAktif(Pengajuan $pengajuan, User $user, int $persyaratanId, string $namaFile): void
    {
        Berkas::create([
            'user_id' => $user->id,
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $persyaratanId,
            'jenis' => JenisBerkas::Persyaratan->value,
            'path_privat' => 'berkas/uji/'.$namaFile,
            'nama_asli' => $namaFile,
            'mime' => 'application/pdf',
            'ukuran' => 2048,
            'hash_sha256' => hash('sha256', $namaFile),
            'diunggah_oleh' => $user->id,
            'aktif' => true,
        ]);
    }
}
