<?php

namespace Tests\Feature;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRelasi;
use App\Models\Dokumen;
use App\Models\JabatanDosen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\ProfilPejabat;
use App\Models\RelasiAkademik;
use App\Models\User;
use App\Notifications\NotifikasiTtdLuar;
use App\Notifications\PengajuanDibatalkan;
use App\Services\PersetujuanTtdLuarService;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlurPindahUniversitasTtdLuarTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodi;

    protected User $mahasiswa;

    protected User $dosenPa;

    protected User $kaprodi;

    protected User $admin;

    protected User $dekan;

    protected Layanan $layanan12;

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

        $this->prodi = Prodi::where('kode', 'IF')->firstOrFail();

        $this->mahasiswa = User::factory()->mahasiswa()->create(['name' => 'Raka Pratama Wijaya']);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2201010077',
            'angkatan' => '2022',
            'no_wa' => '081234567890',
        ]);

        $this->dosenPa = User::factory()->dosen()->create(['name' => 'Dr. Bambang Hartono']);
        ProfilDosen::create([
            'user_id' => $this->dosenPa->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '0801018001',
            'gelar' => 'M.Kom.',
            'no_wa' => '081200000001',
        ]);
        RelasiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'dosen_id' => $this->dosenPa->id,
            'jenis' => JenisRelasi::Pa,
            'status' => StatusRelasi::Dikonfirmasi,
            'diajukan_oleh' => $this->mahasiswa->id,
            'dikonfirmasi_pada' => now()->subMonth(),
            'mulai' => now()->subMonth()->toDateString(),
        ]);

        $this->kaprodi = User::factory()->dosen()->create(['name' => 'Siti Rahmawati']);
        ProfilDosen::create([
            'user_id' => $this->kaprodi->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '0802028202',
            'gelar' => 'M.T.',
            'no_wa' => '081200000002',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->kaprodi->id,
            'jenis' => JenisJabatan::Kaprodi,
            'prodi_id' => $this->prodi->id,
            'mulai' => now()->subMonths(6)->toDateString(),
            'berakhir' => null,
            'ditetapkan_oleh' => null,
        ]);

        $this->admin = User::factory()->adminFakultas()->create(['name' => 'Admin TU FRS']);
        $this->dekan = User::factory()->dekan()->create(['name' => 'Muhamad Hidayat, Ph.D']);
        ProfilPejabat::create([
            'user_id' => $this->dekan->id,
            'nip_nidn' => '0803097102',
            'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
        ]);

        $this->layanan12 = Layanan::where('kode', '12')->firstOrFail();
        $this->layanan12->update(['is_active' => true]);

        PeriodeAkademik::firstOrCreate([
            'nama' => 'Ganjil 2026/2027',
        ], [
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
            'tanggal_mulai' => now()->subMonth(),
            'tanggal_selesai' => now()->addMonths(5),
            'is_active' => true,
        ]);
    }

    public function test_formulir_pindah_universitas_menampilkan_stepper_empat_tahap_tanpa_slot_formulir_paraf_di_awal(): void
    {
        $syaratParaf = PersyaratanLayanan::where('kode_slot', 'pindah_formulir_paraf')->firstOrFail();
        $this->assertTrue($syaratParaf->adalahPascaPersetujuan());

        $response = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.ajukan.buat', $this->layanan12->slug));

        $response->assertOk();
        $response->assertSee('Isian Formulir');
        $response->assertSee('Unggah Berkas');
        $response->assertSee('Kirim Persetujuan');
        $response->assertSee('Konfirmasi');
        $response->assertSee('Transkrip Nilai');
        $response->assertSee('Surat keterangan diterima di universitas tujuan');
        $response->assertDontSee('name="berkas_pindah_formulir_paraf"', false);
        $response->assertSee('Belum Perlu Scan Formulir Berparaf');

        // Unggah slot pasca-persetujuan pada status Draf harus ditolak
        $draf = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan12->id,
            'status' => StatusPengajuan::Draf,
        ]);
        $this->actingAs($this->mahasiswa)
            ->post(route('berkas.unggah', ['persyaratan' => $syaratParaf->id, 'pengajuan' => $draf->id]), [
                'berkas' => UploadedFile::fake()->create('scan-awal.pdf', 200, 'application/pdf'),
            ])
            ->assertSessionHasErrors('berkas');
    }

    public function test_alur_lengkap_ttd_digital_internal_terbit_provisional_scan_luar_hingga_konfirmasi_selesai(): void
    {
        $pengajuan = $this->ajukanPindahUniversitasAwal();

        // 1. Cek inisialisasi QR otomatis Pemohon & notifikasi ke PA dan Kaprodi
        $pengesahan = $pengajuan->snapshot_data[PersetujuanTtdLuarService::KUNCI_SNAPSHOT] ?? [];
        $this->assertSame('disahkan', $pengesahan['pemohon']['status'] ?? null);
        $this->assertNotEmpty($pengesahan['pemohon']['token_qr'] ?? null);
        $this->assertSame('menunggu', $pengesahan['dosen_pa']['status'] ?? null);
        $this->assertSame('menunggu', $pengesahan['kaprodi']['status'] ?? null);

        Notification::assertSentTo($this->dosenPa, NotifikasiTtdLuar::class, fn ($n) => $n->tahap === 'menunggu_pengesahan_pa');
        Notification::assertSentTo($this->kaprodi, NotifikasiTtdLuar::class, fn ($n) => $n->tahap === 'menunggu_pengesahan_kaprodi');

        // 2. Admin belum boleh menerbitkan sebelum PA dan Kaprodi mengesahkan
        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasErrors('pengesahan_internal');

        // 3. Dosen PA mengesahkan paraf digital via halaman tugas dosen
        $this->actingAs($this->dosenPa)
            ->get(route('dasbor.dosen.tugas.pengajuan.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('Sahkan Paraf Digital Dosen PA');

        $this->actingAs($this->dosenPa)
            ->post(route('dasbor.dosen.tugas.ttd-luar.sahkan-pa', $pengajuan->id), [
                'catatan' => 'Seluruh kewajiban bimbingan PA telah selesai.',
            ])
            ->assertSessionHasNoErrors();

        // 4. Kaprodi mengesahkan TTD digital via halaman tugas dosen
        $this->actingAs($this->kaprodi)
            ->get(route('dasbor.dosen.tugas.pengajuan.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('Sahkan TTD Digital Kaprodi');

        $this->actingAs($this->kaprodi)
            ->post(route('dasbor.dosen.tugas.ttd-luar.sahkan-kaprodi', $pengajuan->id), [
                'catatan' => 'Disetujui tingkat program studi.',
            ])
            ->assertSessionHasNoErrors();

        // 5. Admin Fakultas menerbitkan Lembar Persetujuan a.n. Dekan -> status Menunggu TTD Luar & dokumen provisional
        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::MenungguTtdLuar, $pengajuan->status);
        $this->assertNotNull($pengajuan->batas_ttd_luar_pada);
        $this->assertTrue($pengajuan->batas_ttd_luar_pada->between(now()->addDays(29), now()->addDays(31)));

        $dokumen = $pengajuan->dokumenTerbitAktif()->first();
        $this->assertNotNull($dokumen);
        $this->assertSame(StatusDokumen::MenungguPengesahanLuar, $dokumen->status);
        $this->assertNotNull($dokumen->kode_kontrol);
        $this->assertStringStartsWith('PND-', $dokumen->kode_kontrol);

        // Pastikan PDF terbitan 1 halaman A4 utuh
        $isiPdf = Storage::disk('local')->get($dokumen->path_berkas);
        $this->assertIsString($isiPdf);
        $this->assertStringStartsWith('%PDF-', $isiPdf);
        preg_match_all('/\/Type\s*\/Page(?!s)/', $isiPdf, $halaman);
        $this->assertCount(1, $halaman[0]);

        // Mahasiswa dapat mengunduh dokumen ber-TTD Dekan pada tahap Menunggu TTD Luar
        $this->actingAs($this->mahasiswa)
            ->get(route('dokumen.unduh', $dokumen->id))
            ->assertOk();

        // 6. Verifikasi QR publik untuk 4 token QR (Dekan, Kaprodi, PA, Pemohon) + Kode Kontrol -> status kuning provisional
        $ttdInt = $dokumen->penandatangan_snapshot['ttd_internal'] ?? [];
        foreach ([
            $dokumen->token_qr,
            $dokumen->kode_kontrol,
            $ttdInt['kaprodi']['token_qr'],
            $ttdInt['dosen_pa']['token_qr'],
            $ttdInt['pemohon']['token_qr'],
        ] as $tokenUji) {
            $respQr = $this->get(route('verifikasi', ['token' => $tokenUji]));
            $respQr->assertOk();
            $respQr->assertSee('MENUNGGU KELENGKAPAN TTD/PARAF LUAR');
            $respQr->assertSee('Institut Teknologi Sepuluh Nopember');
            $respQr->assertSee($dokumen->kode_kontrol);
            $respQr->assertDontSee('Alasan pribadi sangat rahasia keluarga.');
        }

        // 7. Mahasiswa melihat panel Kirim Persetujuan & mengunggah scan berparaf lengkap
        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('Unduh Formulir Ber-TTD Dekan (PDF)')
            ->assertSee('Kirim Persetujuan ke Fakultas');

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-persetujuan', $pengajuan->id), [
                'berkas' => UploadedFile::fake()->create('formulir-pindah-berparaf-lengkap.pdf', 800, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::MenungguKonfirmasiAkhir, $pengajuan->status);

        // Tiket muncul kembali pada antrean aktif Admin
        $this->actingAs($this->admin)
            ->get(route('dasbor.admin-fakultas.antrean.index', ['status' => 'antrean']))
            ->assertOk()
            ->assertSee($pengajuan->nomor_tiket);

        // 8. Admin melihat panel Side-by-Side & melakukan Konfirmasi Selesai
        $this->actingAs($this->admin)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('Perbandingan Dokumen Asli vs Scan Berparaf Mahasiswa')
            ->assertSee($dokumen->kode_kontrol);

        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.ttd-luar.konfirmasi-selesai', $pengajuan->id), [
                'cek_kode_kontrol' => 1,
                'cek_data_identitas' => 1,
                'cek_paraf_lengkap' => 1,
                'cek_keterbacaan' => 1,
                'catatan_konfirmasi' => 'Seluruh 4 paraf eksternal lengkap dan sesuai.',
            ])
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $dokumen->refresh();
        $this->assertSame(StatusPengajuan::Selesai, $pengajuan->status);
        $this->assertSame(StatusDokumen::Sah, $dokumen->status);
        $this->assertNotEmpty($dokumen->penandatangan_snapshot['konfirmasi_akhir']['berkas_scan_hash_sha256'] ?? null);

        // 9. QR yang sama di kertas kini otomatis berubah status menjadi Hijau Final (SAH & LENGKAP)
        $respQrFinal = $this->get(route('verifikasi', ['token' => $dokumen->token_qr]));
        $respQrFinal->assertOk();
        $respQrFinal->assertSee('DOKUMEN RESMI, SAH &amp; LENGKAP', false);
        $respQrFinal->assertSee('Terkonfirmasi Lengkap');
        $respQrFinal->assertDontSee('MENUNGGU KELENGKAPAN TTD/PARAF LUAR');
    }

    public function test_admin_dapat_sahkan_atas_nama_dan_meminta_unggah_ulang_scan_tanpa_membatalkan_ttd_dekan(): void
    {
        $pengajuan = $this->ajukanPindahUniversitasAwal();

        // Fallback admin mengesahkan a.n. PA & a.n. Kaprodi bila dosen berhalangan
        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.ttd-luar.sahkan-pa', $pengajuan->id))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.ttd-luar.sahkan-kaprodi', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->dekan)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $dokumenAwal = $pengajuan->fresh()->dokumenTerbitAktif;
        $this->assertNotNull($dokumenAwal);
        $nomorAwal = $dokumenAwal->nomor_surat;
        $tokenAwal = $dokumenAwal->token_qr;

        // Mahasiswa unggah scan pertama (kurang 1 paraf)
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-persetujuan', $pengajuan->id), [
                'berkas' => UploadedFile::fake()->create('scan-kurang-bauk.pdf', 500, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        // Admin minta unggah ulang scan -> status kembali Menunggu TTD Luar, dokumen & QR tetap utuh
        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.ttd-luar.unggah-ulang-scan', $pengajuan->id), [
                'catatan_revisi_scan' => 'Paraf Direktur Keuangan (BAUK) belum terisi.',
            ])
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $dokumenAwal->refresh();
        $this->assertSame(StatusPengajuan::MenungguTtdLuar, $pengajuan->status);
        $this->assertSame(StatusDokumen::MenungguPengesahanLuar, $dokumenAwal->status);
        $this->assertSame($nomorAwal, $dokumenAwal->nomor_surat);
        $this->assertSame($tokenAwal, $dokumenAwal->token_qr);

        // Mahasiswa unggah ulang scan v2 -> Admin konfirmasi selesai
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-persetujuan', $pengajuan->id), [
                'berkas' => UploadedFile::fake()->create('scan-lengkap-v2.pdf', 650, 'application/pdf'),
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin)
            ->post(route('dasbor.admin-fakultas.antrean.ttd-luar.konfirmasi-selesai', $pengajuan->id), [
                'cek_kode_kontrol' => 1,
                'cek_data_identitas' => 1,
                'cek_paraf_lengkap' => 1,
                'cek_keterbacaan' => 1,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPengajuan::Selesai, $pengajuan->fresh()->status);
        $this->assertSame(StatusDokumen::Sah, $dokumenAwal->fresh()->status);
    }

    public function test_otorisasi_ketat_menolak_pihak_tidak_berwenang_pada_alur_ttd_luar(): void
    {
        $pengajuan = $this->ajukanPindahUniversitasAwal();

        $mahasiswaLain = User::factory()->mahasiswa()->create();
        $dosenLain = User::factory()->dosen()->create();

        // Dosen bukan PA & bukan Kaprodi ditolak
        $this->actingAs($dosenLain)
            ->post(route('dasbor.dosen.tugas.ttd-luar.sahkan-pa', $pengajuan->id))
            ->assertForbidden();
        $this->actingAs($dosenLain)
            ->post(route('dasbor.dosen.tugas.ttd-luar.sahkan-kaprodi', $pengajuan->id))
            ->assertForbidden();

        // Mahasiswa tidak boleh mengakses rute konfirmasi admin
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.admin-fakultas.antrean.ttd-luar.konfirmasi-selesai', $pengajuan->id))
            ->assertForbidden();

        // Mahasiswa lain tidak boleh mengirim scan untuk pengajuan orang lain
        $this->actingAs($mahasiswaLain)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-persetujuan', $pengajuan->id), [
                'berkas' => UploadedFile::fake()->create('palsu.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();
    }

    public function test_kedaluwarsa_otomatis_30_hari_pengingat_dan_retensi_storage_menjaga_metadata_qr(): void
    {
        $pengajuan = $this->ajukanPindahUniversitasAwal();
        $this->actingAs($this->dosenPa)->post(route('dasbor.dosen.tugas.ttd-luar.sahkan-pa', $pengajuan->id));
        $this->actingAs($this->kaprodi)->post(route('dasbor.dosen.tugas.ttd-luar.sahkan-kaprodi', $pengajuan->id));
        $this->actingAs($this->dekan)->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id));

        $pengajuan->refresh();
        $dokumen = $pengajuan->dokumenTerbitAktif()->firstOrFail();
        $pathPdfDokumen = $dokumen->path_berkas;
        $berkasTranskrip = $pengajuan->berkas()->whereHas('persyaratan', fn ($q) => $q->where('kode_slot', 'pindah_transkrip'))->firstOrFail();
        $pathTranskrip = $berkasTranskrip->path_privat;

        $this->assertTrue(Storage::disk('local')->exists($pathPdfDokumen));
        $this->assertTrue(Storage::disk('local')->exists($pathTranskrip));

        // 1. Pengingat H-3 terkirim sekali saja
        $pengajuan->forceFill(['batas_ttd_luar_pada' => now()->addDays(2)])->save();
        $this->artisan('frs:periksa-kedaluwarsa-ttd-luar')->assertSuccessful();
        Notification::assertSentToTimes($this->mahasiswa, NotifikasiTtdLuar::class, 4); // PA + Kaprodi + Siap TTD Luar + Pengingat H-3
        $this->assertNotNull($pengajuan->fresh()->pengingat_ttd_luar_terkirim_pada);

        // Jalankan ulang command tidak mengirim pengingat ganda
        $this->artisan('frs:periksa-kedaluwarsa-ttd-luar')->assertSuccessful();
        Notification::assertSentToTimes($this->mahasiswa, NotifikasiTtdLuar::class, 4);

        // 2. Melewati batas 30 hari -> dibatalkan otomatis & QR menjadi MERAH (Dibatalkan)
        $pengajuan->forceFill(['batas_ttd_luar_pada' => now()->subDay()])->save();
        $this->artisan('frs:periksa-kedaluwarsa-ttd-luar')->assertSuccessful();

        $pengajuan->refresh();
        $dokumen->refresh();
        $this->assertSame(StatusPengajuan::Dibatalkan, $pengajuan->status);
        $this->assertSame(StatusDokumen::Dibatalkan, $dokumen->status);
        Notification::assertSentTo($this->mahasiswa, PengajuanDibatalkan::class);

        $this->get(route('verifikasi', ['token' => $dokumen->token_qr]))
            ->assertOk()
            ->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');

        // 3. Buat 1 draf terbengkalai (> 30 hari) dan 1 draf baru (< 30 hari)
        $drafLama = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan12->id,
            'status' => StatusPengajuan::Draf,
        ]);
        $syaratTranskrip = PersyaratanLayanan::where('kode_slot', 'pindah_transkrip')->firstOrFail();
        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratTranskrip->id,
            'pengajuan' => $drafLama->id,
        ]), ['berkas' => UploadedFile::fake()->create('draf-lama.pdf', 100, 'application/pdf')]);
        $berkasDrafLama = $drafLama->berkas()->firstOrFail();
        $pathDrafLama = $berkasDrafLama->path_privat;
        $drafLama->timestamps = false;
        $drafLama->forceFill(['updated_at' => now()->subDays(35)])->save();

        $drafBaru = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan12->id,
            'status' => StatusPengajuan::Draf,
        ]);

        // Geser tanggal pembatalan > 30 hari masa tenggang
        $pengajuan->timestamps = false;
        $pengajuan->forceFill(['updated_at' => now()->subDays(35)])->save();
        $dokumen->timestamps = false;
        $dokumen->forceFill(['dibatalkan_pada' => now()->subDays(35)])->save();

        // 4. Jalankan pembersihan retensi otomatis
        $this->artisan('frs:bersihkan-retensi-kedaluwarsa')->assertSuccessful();

        // File fisik pengajuan & dokumen batal terhapus untuk hemat storage
        $this->assertFalse(Storage::disk('local')->exists($pathPdfDokumen));
        $this->assertFalse(Storage::disk('local')->exists($pathTranskrip));
        $this->assertNotNull($berkasTranskrip->fresh()->dihapus_retensi_pada);
        $this->assertNotNull($dokumen->fresh()->berkas_dihapus_retensi_pada);
        $this->assertFalse($dokumen->fresh()->punyaBerkasFisik());

        // Namun baris metadata Dokumen TETAP UTUH sehingga QR kertas tetap menampilkan MERAH "Dibatalkan"
        $this->assertDatabaseHas('dokumen', ['id' => $dokumen->id, 'status' => StatusDokumen::Dibatalkan->value]);
        $this->get(route('verifikasi', ['token' => $dokumen->token_qr]))
            ->assertOk()
            ->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');

        // Draf lama dihapus penuh dari DB & storage, sedangkan draf baru tetap aman
        $this->assertFalse(Storage::disk('local')->exists($pathDrafLama));
        $this->assertDatabaseMissing('pengajuan', ['id' => $drafLama->id]);
        $this->assertDatabaseMissing('berkas', ['id' => $berkasDrafLama->id]);
        $this->assertDatabaseHas('pengajuan', ['id' => $drafBaru->id]);
    }

    private function ajukanPindahUniversitasAwal(): Pengajuan
    {
        $draf = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan12->id,
            'status' => StatusPengajuan::Draf,
        ]);

        // Hanya unggah syarat tahap awal (Transkrip & LoA), TIDAK mengunggah pindah_formulir_paraf
        $syaratAwal = $this->layanan12->persyaratan()
            ->where('wajib', true)
            ->where('tahap_unggah', 'awal')
            ->get();
        $this->assertCount(2, $syaratAwal);

        foreach ($syaratAwal as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $draf->id,
            ]), [
                'berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 180, 'application/pdf'),
            ])->assertSessionHasNoErrors();
        }

        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan12->slug,
            'pengajuan' => $draf->id,
        ]), [
            'sks_lulus' => 92,
            'ipk' => '3.65',
            'universitas_tujuan' => 'Institut Teknologi Sepuluh Nopember',
            'prodi_tujuan' => 'Teknik Informatika',
            'semester_pindah' => 'Ganjil',
            'tahun_akademik_pindah' => '2027',
            'alasan_pindah' => 'Alasan pribadi sangat rahasia keluarga.',
        ])->assertSessionHasNoErrors();

        $draf->refresh();
        $this->assertSame(StatusPengajuan::Diajukan, $draf->status);

        return $draf;
    }
}
