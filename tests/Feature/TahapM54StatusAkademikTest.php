<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusRelasi;
use App\Models\Berkas;
use App\Models\CutiMahasiswa;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\JadwalLayanan;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Notifications\TembusanDokumenTerbit;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TahapM54StatusAkademikTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $dekan;

    protected User $adminFakultas;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $kaprodiIf;

    protected User $kaprodiTe;

    protected User $dosenPa;

    protected User $dosenLain;

    protected Layanan $layanan10;

    protected Layanan $layanan11;

    protected Layanan $layanan12;

    protected Layanan $layanan09;

    protected Prodi $prodiIf;

    protected Prodi $prodiTe;

    protected ?PeriodeAkademik $periodeAktif;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->seed(PeranSeeder::class);
        $this->seed(ProdiSeeder::class);
        $this->seed(LayananKatalogSeeder::class);

        $this->prodiIf = Prodi::where('kode', 'IF')->first() ?? Prodi::first();
        $this->prodiTe = Prodi::where('kode', 'TE')->first() ?? Prodi::skip(1)->first();

        // 1. Super Admin
        $this->superAdmin = User::factory()->create([
            'name' => 'Super Administrator FRS',
            'email' => 'superadmin.m54@uts.ac.id',
        ]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        // 2. Dekan FRS
        $this->dekan = User::factory()->create([
            'name' => 'Dr. H. Firmansyah, S.T., M.T.',
            'email' => 'dekan.m54@uts.ac.id',
        ]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
            'nip_nidn' => '0801017501',
            'no_wa' => '081234567890',
        ]);

        // 3. Admin Fakultas
        $this->adminFakultas = User::factory()->create([
            'name' => 'Staf Tata Usaha FRS',
            'email' => 'tu.m54@uts.ac.id',
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        // 4. Mahasiswa Utama (Informatika)
        $this->mahasiswa = User::factory()->create([
            'name' => 'Ahmad Dahlan',
            'email' => 'ahmad.m54@mhs.uts.ac.id',
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => '2201010001',
            'angkatan' => '2022',
            'no_wa' => '081234567891',
        ]);

        // 5. Mahasiswa Lain
        $this->mahasiswaLain = User::factory()->create([
            'name' => 'Siti Aminah',
            'email' => 'siti.m54@mhs.uts.ac.id',
        ]);
        $this->mahasiswaLain->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaLain->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => '2201010002',
            'angkatan' => '2022',
            'no_wa' => '081234567892',
        ]);

        // 6. Kaprodi Informatika
        $this->kaprodiIf = User::factory()->create(['name' => 'Ir. Muhammad Ikhsan, M.Kom.']);
        $this->kaprodiIf->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->kaprodiIf->id,
            'prodi_id' => $this->prodiIf->id,
            'nidn' => '0810108001',
            'no_wa' => '081298765431',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->kaprodiIf->id,
            'prodi_id' => $this->prodiIf->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonths(6),
        ]);

        // 7. Kaprodi Teknik Elektro (Beda Prodi)
        $this->kaprodiTe = User::factory()->create(['name' => 'Hendra Setiawan, S.T., M.T.']);
        $this->kaprodiTe->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->kaprodiTe->id,
            'prodi_id' => $this->prodiTe->id,
            'nidn' => '0820208002',
            'no_wa' => '081298765432',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->kaprodiTe->id,
            'prodi_id' => $this->prodiTe->id,
            'jenis' => JenisJabatan::Kaprodi->value,
            'mulai' => now()->subMonths(6),
        ]);

        // 8. Dosen Pembimbing Akademik (Dosen PA) Mahasiswa
        $this->dosenPa = User::factory()->create(['name' => 'Dr. Rina Astuti, M.Sc.']);
        $this->dosenPa->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosenPa->id,
            'prodi_id' => $this->prodiIf->id,
            'nidn' => '0830308003',
            'no_wa' => '081298765433',
        ]);
        RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosenPa->id,
            'jenis' => JenisRelasi::Pa->value,
            'status' => StatusRelasi::Dikonfirmasi->value,
            'dikonfirmasi_pada' => now()->subMonths(3),
        ]);

        // 9. Dosen Lain (Tidak Terkait)
        $this->dosenLain = User::factory()->create(['name' => 'Bambang Kusuma, M.Eng.']);
        $this->dosenLain->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosenLain->id,
            'prodi_id' => $this->prodiTe->id,
            'nidn' => '0840408004',
            'no_wa' => '081298765434',
        ]);

        $this->layanan10 = Layanan::where('kode', '10')->firstOrFail();
        $this->layanan11 = Layanan::where('kode', '11')->firstOrFail();
        $this->layanan12 = Layanan::where('kode', '12')->firstOrFail();
        $this->layanan09 = Layanan::where('kode', '09')->firstOrFail();

        $this->periodeAktif = PeriodeAkademik::aktif() ?? PeriodeAkademik::first();
    }

    /**
     * 1. Uji ketiga layanan status akademik berhasil diajukan sampai terbit dokumen resmi dan QR valid.
     */
    public function test_ketiga_layanan_status_akademik_berhasil_sampai_terbit(): void
    {
        $this->layanan10->update(['is_active' => true]);
        $this->layanan11->update(['is_active' => true]);
        $this->layanan12->update(['is_active' => true]);

        // A. Layanan 10: Permohonan Cuti Akademik (Alur 2-Tahap TTD Orang Tua/Wali)
        $pengajuan10 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan10->persyaratan()->where('wajib', true)->where('tahap_unggah', 'awal')->get() as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan10->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 250, 'application/pdf')]);
        }

        $resp10 = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuan10->id,
        ]), [
            'sks_lulus' => 84,
            'ipk' => '3.45',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Genap',
            'tahun_akademik_mulai' => '2026/2027',
            'alasan_cuti' => 'Membantu usaha keluarga di kampung halaman selama satu semester.',
        ]);
        $resp10->assertSessionHasNoErrors();
        $pengajuan10->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan10->status);

        // Admin menilai seluruh berkas awal Sesuai
        foreach ($this->layanan10->persyaratan()->where('wajib', true)->where('tahap_unggah', 'awal')->get() as $syarat) {
            $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
                'pengajuan' => $pengajuan10->id,
                'persyaratan' => $syarat->id,
            ]), ['status' => 'Sesuai']);
        }

        // Dekan menyetujui -> terbit Formulir Cuti ber-TTD Dekan (Menunggu TTD Orang Tua/Wali)
        $this->actingAs($this->dekan)->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan10->id))->assertSessionHasNoErrors();
        $pengajuan10->refresh();
        $this->assertEquals(StatusPengajuan::MenungguTtdLuar, $pengajuan10->status);
        $this->assertNotNull($pengajuan10->dokumenTerbitAktif);
        $this->assertTrue(Storage::disk('local')->exists($pengajuan10->dokumenTerbitAktif->path_berkas));

        // Mahasiswa unggah scan TTD Orang Tua/Wali lalu Admin konfirmasi selesai -> Selesai & Sah final
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.pengajuan.kirim-persetujuan', $pengajuan10->id), [
            'berkas' => UploadedFile::fake()->create('cuti_formulir_ttd.pdf', 250, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.ttd-luar.konfirmasi-selesai', $pengajuan10->id), [
            'cek_kode_kontrol' => 1,
            'cek_data_identitas' => 1,
            'cek_paraf_lengkap' => 1,
            'cek_keterbacaan' => 1,
        ])->assertSessionHasNoErrors();
        $pengajuan10->refresh();
        $this->assertEquals(StatusPengajuan::Selesai, $pengajuan10->status);
        $this->assertNotNull($pengajuan10->dokumenSah);
        $this->assertTrue(Storage::disk('local')->exists($pengajuan10->dokumenSah->path_berkas));

        // B. Layanan 11: Permohonan Aktif Kuliah Kembali (Alur 2-Tahap TTD Orang Tua/Wali)
        $pengajuan11 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan11->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan11->persyaratan()->where('wajib', true)->where('tahap_unggah', 'awal')->get() as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan11->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 250, 'application/pdf')]);
        }

        $resp11 = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan11->slug,
            'pengajuan' => $pengajuan11->id,
        ]), [
            'kategori_pemohon' => 'Cuti Resmi',
            'nomor_surat_cuti' => $pengajuan10->dokumenSah->nomor_surat,
            'semester_aktif' => 'Ganjil',
            'tahun_akademik_aktif' => '2027/2028',
            'alasan_pengaktifan' => 'Telah menyelesaikan masa cuti dan siap registrasi perkuliahan kembali.',
        ]);
        $resp11->assertSessionHasNoErrors();
        $pengajuan11->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan11->status);

        foreach ($this->layanan11->persyaratan()->where('wajib', true)->where('tahap_unggah', 'awal')->get() as $syarat) {
            $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
                'pengajuan' => $pengajuan11->id,
                'persyaratan' => $syarat->id,
            ]), ['status' => 'Sesuai']);
        }

        $this->actingAs($this->dekan)->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan11->id))->assertSessionHasNoErrors();
        $pengajuan11->refresh();
        $this->assertEquals(StatusPengajuan::MenungguTtdLuar, $pengajuan11->status);
        $this->assertNotNull($pengajuan11->dokumenTerbitAktif);

        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.pengajuan.kirim-persetujuan', $pengajuan11->id), [
            'berkas' => UploadedFile::fake()->create('aktif_formulir_ttd.pdf', 250, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.ttd-luar.konfirmasi-selesai', $pengajuan11->id), [
            'cek_kode_kontrol' => 1,
            'cek_data_identitas' => 1,
            'cek_paraf_lengkap' => 1,
            'cek_keterbacaan' => 1,
        ])->assertSessionHasNoErrors();
        $pengajuan11->refresh();
        $this->assertEquals(StatusPengajuan::Selesai, $pengajuan11->status);
        $this->assertNotNull($pengajuan11->dokumenSah);

        // C. Layanan 12: Permohonan Pindah Universitas (Alur 2-Tahap TTD Luar + TTD Digital PA & Kaprodi)
        $pengajuan12 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan12->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan12->persyaratan()->where('wajib', true)->where('tahap_unggah', 'awal')->get() as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan12->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 250, 'application/pdf')]);
        }

        $resp12 = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan12->slug,
            'pengajuan' => $pengajuan12->id,
        ]), [
            'sks_lulus' => 90,
            'ipk' => '3.50',
            'universitas_tujuan' => 'Universitas Brawijaya',
            'prodi_tujuan' => 'Teknik Informatika',
            'semester_pindah' => 'Ganjil',
            'tahun_akademik_pindah' => '2027/2028',
            'alasan_pindah' => 'Mengikuti domisili orang tua yang pindah tugas dinas ke Jawa Timur.',
        ]);
        $resp12->assertSessionHasNoErrors();
        $pengajuan12->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan12->status);

        // Sahkan TTD digital internal (a.n. PA & a.n. Kaprodi) lalu Dekan terbitkan Lembar Persetujuan
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.ttd-luar.sahkan-pa', $pengajuan12->id))->assertSessionHasNoErrors();
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.ttd-luar.sahkan-kaprodi', $pengajuan12->id))->assertSessionHasNoErrors();

        $this->actingAs($this->dekan)->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan12->id))->assertSessionHasNoErrors();
        $pengajuan12->refresh();
        $this->assertEquals(StatusPengajuan::MenungguTtdLuar, $pengajuan12->status);
        $this->assertNotNull($pengajuan12->dokumenTerbitAktif);
        $this->assertStringContainsString('/UTS/FRS/SPP/', $pengajuan12->dokumenTerbitAktif->nomor_surat);

        // Mahasiswa unggah scan berparaf lengkap lalu Admin konfirmasi selesai -> dokumen Sah final
        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.pengajuan.kirim-persetujuan', $pengajuan12->id), [
            'berkas' => UploadedFile::fake()->create('pindah_formulir_paraf.pdf', 300, 'application/pdf'),
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.ttd-luar.konfirmasi-selesai', $pengajuan12->id), [
            'cek_kode_kontrol' => 1,
            'cek_data_identitas' => 1,
            'cek_paraf_lengkap' => 1,
            'cek_keterbacaan' => 1,
        ])->assertSessionHasNoErrors();
        $pengajuan12->refresh();
        $this->assertEquals(StatusPengajuan::Selesai, $pengajuan12->status);
        $this->assertNotNull($pengajuan12->dokumenSah);
        $this->assertStringContainsString('/UTS/FRS/SPP/', $pengajuan12->dokumenSah->nomor_surat);
    }

    /**
     * 2. Uji checklist paralel: satu butir ditolak tidak memblokir butir lain, tetapi pengajuan baru disetujui bila semua butir sesuai.
     */
    public function test_checklist_paralel_dan_hanya_disetujui_bila_seluruh_butir_wajib_sesuai(): void
    {
        $this->layanan10->update(['is_active' => true]);

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $syaratWajibList = $this->layanan10->persyaratan()->where('wajib', true)->where('tahap_unggah', 'awal')->get();
        foreach ($syaratWajibList as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 200, 'application/pdf')]);
        }

        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'sks_lulus' => 70,
            'ipk' => '3.20',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'alasan_cuti' => 'Alasan cuti untuk pengujian checklist paralel.',
        ]);

        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);

        $syaratPertama = $syaratWajibList->first();
        $syaratKedua = $syaratWajibList->skip(1)->first();

        // Admin menilai butir 1 Ditolak
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratPertama->id,
        ]), [
            'status' => 'Ditolak',
            'catatan_revisi' => 'Hasil pindai buram tidak terbaca.',
        ]);

        // Butir 2 tetap dapat ditandai Revisi Berkas (tidak terblokir oleh butir 1)
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratKedua->id,
        ]), [
            'status' => 'Ditolak',
            'catatan_revisi' => 'Nomor rekening pada bukti pembayaran tidak terbaca.',
        ]);

        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratPertama->id,
            'status' => StatusPersyaratan::Ditolak->value,
        ]);
        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratKedua->id,
            'status' => StatusPersyaratan::Ditolak->value,
        ]);
        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::Diajukan, $pengajuan->status);

        // Batalkan tanda revisi pada seluruh berkas wajib (kembali Menunggu) sebelum persetujuan akhir
        foreach ($syaratWajibList as $syarat) {
            $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
                'pengajuan' => $pengajuan->id,
                'persyaratan' => $syarat->id,
            ]), ['status' => 'Menunggu']);
        }

        // Dekan menyetujui menandai semua berkas awal Sesuai otomatis lalu menerbitkan formulir ber-TTD Dekan (Menunggu TTD Luar)
        $respSetujuiSukses = $this->actingAs($this->dekan)->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id));
        $respSetujuiSukses->assertSessionHasNoErrors();
        $pengajuan->refresh();
        $this->assertEquals(StatusPengajuan::MenungguTtdLuar, $pengajuan->status);
    }

    /**
     * 3. Uji pengajuan di luar jendela jadwal ditolak server.
     */
    public function test_pengajuan_di_luar_jendela_jadwal_ditolak_server(): void
    {
        $this->layanan10->update([
            'is_active' => true,
            'butuh_periode' => true,
        ]);

        // Tutup jadwal layanan
        JadwalLayanan::updateOrCreate(
            [
                'periode_id' => $this->periodeAktif->id,
                'layanan_id' => $this->layanan10->id,
            ],
            [
                'tanggal_buka' => now()->subDays(30),
                'tanggal_tutup' => now()->subDay(),
                'is_active' => true,
            ]
        );

        $payload = [
            'sks_lulus' => 60,
            'ipk' => '3.10',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'alasan_cuti' => 'Pengajuan saat jadwal layanan telah ditutup.',
        ];

        $resp = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan10->slug,
        ]), $payload);

        $resp->assertStatus(403);
    }

    /**
     * 4. Uji tautan otomatis ke cuti sebelumnya pada permohonan Aktif Kuliah Kembali.
     */
    public function test_tautan_otomatis_ke_pengajuan_cuti_sebelumnya_pada_aktif_kembali(): void
    {
        $this->layanan10->update(['is_active' => true]);
        $this->layanan11->update(['is_active' => true]);

        CutiMahasiswa::query()->create([
            'user_id' => $this->mahasiswa->id,
            'jenis' => CutiMahasiswa::JENIS_CUTI_MANDIRI,
            'status' => CutiMahasiswa::STATUS_BERLANGSUNG,
            'semester_mulai' => 'Ganjil',
            'tahun_akademik_mulai' => '2026/2027',
            'durasi_semester' => 1,
            'alasan' => 'Cuti uji tautan aktif kembali',
            'dimulai_pada' => now()->subMonth(),
        ]);

        // Buat pengajuan cuti sebelumnya yang sudah disetujui / terbit
        $pengajuanCuti = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'nomor_tiket' => 'FRS-2026-CUTI-001',
            'status' => StatusPengajuan::Diterbitkan,
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name],
                'data_form' => ['durasi_semester' => '1 Semester'],
            ],
        ]);

        // Mahasiswa mengajukan Aktif Kuliah Kembali
        $pengajuanAktif = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan11->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($this->layanan11->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuanAktif->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 200, 'application/pdf')]);
        }

        $resp = $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan11->slug,
            'pengajuan' => $pengajuanAktif->id,
        ]), [
            'kategori_pemohon' => 'Cuti Resmi',
            'nomor_surat_cuti' => '0101/UTS/FRS/FCA/IX/2026',
            'semester_aktif' => 'Ganjil',
            'tahun_akademik_aktif' => '2027/2028',
            'alasan_pengaktifan' => 'Mengaktifkan kembali perkuliahan.',
        ]);
        $resp->assertSessionHasNoErrors();

        $pengajuanAktif->refresh();
        $this->assertEquals($pengajuanCuti->id, $pengajuanAktif->pengajuan_sebelumnya_id);
    }

    /**
     * 5. Uji notifikasi tembusan terkirim ke Kaprodi dan Dosen PA yang tepat dan bukan ke yang lain.
     */
    public function test_notifikasi_tembusan_terkirim_ke_kaprodi_dan_dosen_pa_yang_tepat(): void
    {
        Notification::fake();

        $this->layanan10->update(['is_active' => true]);

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Disetujui,
            'nomor_tiket' => 'FRS-2026-NOTIF-01',
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'durasi_semester' => '1 Semester',
                    'tahun_akademik_mulai' => '2026/2027',
                ],
            ],
        ]);

        $this->actingAs($this->dekan)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id));

        // Tembusan terkirim ke Kaprodi IF dan Dosen PA Mahasiswa
        Notification::assertSentTo($this->kaprodiIf, TembusanDokumenTerbit::class);
        Notification::assertSentTo($this->dosenPa, TembusanDokumenTerbit::class);

        // Tembusan TIDAK terkirim ke Kaprodi prodi lain atau dosen lain yang tidak terkait
        Notification::assertNotSentTo($this->kaprodiTe, TembusanDokumenTerbit::class);
        Notification::assertNotSentTo($this->dosenLain, TembusanDokumenTerbit::class);
    }

    /**
     * 6. Uji alasan tidak tampil di halaman verifikasi publik.
     */
    public function test_alasan_tidak_tampil_di_halaman_verifikasi(): void
    {
        $this->layanan10->update(['is_active' => true]);
        $this->layanan12->update(['is_active' => true]);

        // Dokumen Cuti
        $pengajuan10 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Disetujui,
            'nomor_tiket' => 'FRS-2026-VERIF-10',
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Ahmad Dahlan',
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'durasi_semester' => '2 Semester',
                    'tahun_akademik_mulai' => '2026/2027',
                    'alasan_cuti' => 'Rahasia Masalah Hutang Piutang Keluarga Mendesak',
                ],
            ],
        ]);
        $this->actingAs($this->dekan)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan10->id));
        $dokumen10 = $pengajuan10->fresh()->dokumenTerbitAktif;

        $resp10 = $this->get(route('verifikasi', ['token' => $dokumen10->token_qr]));
        $resp10->assertStatus(200);
        $resp10->assertSee('Ah*** Da***');
        $resp10->assertSee('22***1***1');
        $resp10->assertSee('2 Semester');
        $resp10->assertSee('2026/2027');

        // ALASAN CUTI TIDAK BOLEH TAMPIL DI HALAMAN PUBLIK
        $resp10->assertDontSee('Rahasia Masalah Hutang Piutang Keluarga Mendesak');

        // Dokumen Pindah Universitas
        $pengajuan12 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan12->id,
            'status' => StatusPengajuan::Disetujui,
            'nomor_tiket' => 'FRS-2026-VERIF-12',
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => 'Ahmad Dahlan',
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'universitas_tujuan' => 'Institut Teknologi Bandung',
                    'prodi_tujuan' => 'Sistem Informasi',
                    'alasan_pindah' => 'Rahasia Konflik Internal Mahasiswa',
                ],
            ],
        ]);
        $this->actingAs($this->dekan)->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan12->id));
        $dokumen12 = $pengajuan12->fresh()->dokumenTerbitAktif;

        $resp12 = $this->get(route('verifikasi', ['token' => $dokumen12->token_qr]));
        $resp12->assertStatus(200);
        $resp12->assertSee('Institut Teknologi Bandung');

        // ALASAN PINDAH TIDAK BOLEH TAMPIL DI HALAMAN PUBLIK
        $resp12->assertDontSee('Rahasia Konflik Internal Mahasiswa');
    }

    /**
     * 7. Uji semester terhitung otomatis dan dapat dikoreksi Admin dengan jejak audit.
     */
    public function test_semester_terhitung_otomatis_dan_dapat_dikoreksi_admin_dengan_jejak_audit(): void
    {
        $this->layanan10->update(['is_active' => true]);

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'FRS-2026-KOR-01',
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'semester' => 'V (Lima)',
                ],
            ],
        ]);

        // Admin melakukan koreksi semester
        $respKoreksi = $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.koreksi-semester', $pengajuan->id),
            [
                'semester' => 7,
                'alasan_koreksi' => 'Penyesuaian riwayat cuti masa lalu yang belum tercatat di sistem.',
            ]
        );
        $respKoreksi->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertEquals('VII (Tujuh)', $pengajuan->snapshot_data['pemohon']['semester']);

        // Verifikasi jejak Audit Log
        $this->assertDatabaseHas('audit_log', [
            'aksi' => 'koreksi_semester',
            'objek_tipe' => 'pengajuan',
            'objek_id' => (string) $pengajuan->id,
            'user_id' => $this->adminFakultas->id,
        ]);

        // Verifikasi Linimasa
        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'aksi' => 'Koreksi Semester',
        ]);
    }

    /**
     * 8. Uji hak akses: mahasiswa lain tidak dapat melihat atau membatalkan pengajuan milik orang lain (403).
     */
    public function test_hak_akses_mahasiswa_lain_tidak_dapat_melihat_atau_membatalkan_403(): void
    {
        $this->layanan10->update(['is_active' => true]);

        $pengajuanMhsA = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'FRS-2026-AKSES-01',
        ]);

        // Mahasiswa B mencoba membuka detail pengajuan Mahasiswa A
        $respShow = $this->actingAs($this->mahasiswaLain)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuanMhsA->id));
        $respShow->assertStatus(403);

        // Mahasiswa B mencoba membatalkan pengajuan Mahasiswa A
        $respBatal = $this->actingAs($this->mahasiswaLain)
            ->post(route('dasbor.mahasiswa.pengajuan.batalkan', $pengajuanMhsA->id), [
                'alasan' => 'Mencoba batalkan milik orang lain',
            ]);
        $respBatal->assertStatus(403);
    }

    /**
     * 9. Uji dokumen dan layanan M3 (Layanan 09) tetap utuh dan berfungsi normal (uji regresi).
     */
    public function test_dokumen_dan_layanan_m3_tetap_utuh_regresi(): void
    {
        $this->layanan09->update(['is_active' => true]);

        $pengajuan09 = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan09->id,
            'status' => StatusPengajuan::Disetujui,
            'nomor_tiket' => 'FRS-2026-REG-09',
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                    'semester' => 'V (Lima)',
                    'tahun_akademik' => '2026/2027 Ganjil',
                ],
                'data_form' => [
                    'keperluan' => 'Pengurusan Tunjangan Kerja Orang Tua',
                ],
            ],
        ]);

        // Admin Fakultas menerbitkan dokumen Layanan 09 (Mode AtasNama a.n. Dekan)
        $respTerbit = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan09->id));
        $respTerbit->assertSessionHasNoErrors();

        $pengajuan09->refresh();
        $this->assertEquals(StatusPengajuan::Diterbitkan, $pengajuan09->status);
        $this->assertNotNull($pengajuan09->dokumenSah);
        $this->assertEquals(StatusDokumen::Sah, $pengajuan09->dokumenSah->status);
        $this->assertTrue(Storage::disk('local')->exists($pengajuan09->dokumenSah->path_berkas));
    }

    /**
     * 10. Uji mode penandatanganan dan penomoran resmi berjalan sesuai spesifikasi masing-masing layanan.
     */
    public function test_mode_penandatanganan_dan_penomoran_resmi_sesuai_spesifikasi(): void
    {
        $this->layanan10->update(['is_active' => true]);

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan10->id,
            'status' => StatusPengajuan::Disetujui,
            'nomor_tiket' => 'FRS-2026-TTD-01',
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2201010001',
                    'prodi' => 'Teknik Informatika',
                ],
                'data_form' => [
                    'durasi_semester' => '1 Semester',
                ],
            ],
        ]);

        // Admin Fakultas kini diizinkan langsung menerbitkan semua layanan termasuk PejabatLangsung
        $respAdmin = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.terbitkan', $pengajuan->id));
        $respAdmin->assertSessionHasNoErrors();

        $dokumen = $pengajuan->fresh()->dokumenTerbitAktif;
        $this->assertNotNull($dokumen);

        // Snapshot tanda tangan PejabatLangsung tidak mencantumkan klausul a.n.
        $this->assertEmpty($dokumen->penandatangan_snapshot['keterangan_an'] ?? '');
    }
}
