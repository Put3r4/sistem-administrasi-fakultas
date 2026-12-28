<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusOrmawa;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Models\Berkas;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\KelengkapanInventaris;
use App\Models\KelengkapanPeminjamanInventaris;
use App\Models\Layanan;
use App\Models\Ormawa;
use App\Models\PeminjamanInventaris;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanPerluAksiVerifikator;
use App\Notifications\PeminjamanTerlambatPemohon;
use App\Notifications\PeminjamanTerlambatStaf;
use App\Services\BerkasService;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use App\Services\PenerbitanService;
use App\Services\PengajuanService;
use App\Services\TransisiStatusService;
use App\Support\LencanaMenu;
use Carbon\Carbon;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\OrmawaBakuSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RevisiKelompokHOrmawaDanSarprasTest extends TestCase
{
    use RefreshDatabase;

    protected Prodi $prodi;

    protected Ruangan $ruangan;

    protected Inventaris $inventaris;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $dekan;

    protected User $wadek;

    protected User $dosen;

    protected User $kalab;

    protected User $mahasiswa;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            RuanganSeeder::class,
            LayananKatalogSeeder::class,
            OrmawaBakuSeeder::class,
        ]);

        PeriodeAkademik::query()->updateOrCreate(
            ['nama' => 'Ganjil 2026/2027'],
            [
                'tahun_mulai' => 2026,
                'tahun_selesai' => 2027,
                'semester' => 'ganjil',
                'is_active' => true,
            ]
        );

        $this->prodi = Prodi::firstOrFail();
        $this->ruangan = Ruangan::where('nama', 'Seminar Fakultas')->firstOrFail();
        $this->ruangan->prodis()->syncWithoutDetaching([$this->prodi->id]);

        $this->inventaris = Inventaris::factory()->create([
            'nama' => 'Proyektor Epson EB-X500',
            'ruangan_id' => $this->ruangan->id,
            'total' => 5,
            'tersedia' => 5,
            'aktif' => true,
        ]);

        KelengkapanInventaris::factory()->create([
            'inventaris_id' => $this->inventaris->id,
            'nama' => 'Kabel HDMI',
            'jumlah' => 1,
            'urutan' => 1,
        ]);
        KelengkapanInventaris::factory()->create([
            'inventaris_id' => $this->inventaris->id,
            'nama' => 'Kabel Power',
            'jumlah' => 1,
            'urutan' => 2,
        ]);

        $this->superAdmin = $this->buatUser(PeranKode::SuperAdmin, 'Super Admin Uji', 'superadmin.h@uts.ac.id');
        $this->adminFakultas = $this->buatUser(PeranKode::AdminFakultas, 'Admin Fakultas Uji', 'admin.h@uts.ac.id');
        $this->dekan = $this->buatUser(PeranKode::Dekan, 'Dekan Uji', 'dekan.h@uts.ac.id');
        $this->wadek = $this->buatUser(PeranKode::WakilDekan, 'Wadek Uji', 'wadek.h@uts.ac.id');
        $this->dosen = $this->buatUser(PeranKode::Dosen, 'Dosen Biasa Uji', 'dosen.h@uts.ac.id');
        $this->kalab = $this->buatUser(PeranKode::Dosen, 'Kepala Lab Uji', 'kalab.h@uts.ac.id');
        $this->mahasiswa = $this->buatUser(PeranKode::Mahasiswa, 'Mahasiswa Uji H', 'mhs.h@mhs.uts.ac.id');

        ProfilDosen::factory()->create([
            'user_id' => $this->dosen->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '0801018801',
        ]);
        ProfilDosen::factory()->create([
            'user_id' => $this->kalab->id,
            'prodi_id' => $this->prodi->id,
            'nidn' => '0801018802',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->kalab->id,
            'jenis' => JenisJabatan::KepalaLab,
            'prodi_id' => $this->prodi->id,
            'nama_lab' => 'Lab Informatika',
            'mulai' => now()->subMonth()->toDateString(),
            'berakhir' => null,
        ]);

        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2301010011',
            'angkatan' => '2023',
            'no_wa' => '081234567890',
        ]);
    }

    protected function buatUser(PeranKode $peran, string $nama, string $email): User
    {
        $user = User::factory()->create([
            'nama' => $nama,
            'name' => $nama,
            'email' => $email,
            'status_akun' => StatusAkun::Aktif,
        ]);
        $user->tetapkanPeran($peran);

        return $user;
    }

    public function test_h1_h2_seeder_ormawa_baku_tersembunyi_sampai_sk_terverifikasi_dan_slot_sk_pengurus_wajib(): void
    {
        // Idempoten: jalankan ulang seeder tidak menggandakan 6 Ormawa baku
        $this->seed(OrmawaBakuSeeder::class);
        $this->assertSame(6, Ormawa::count());
        $this->assertSame([], Ormawa::opsiTerverifikasi(), 'Ormawa baku tanpa SK terverifikasi tidak boleh muncul pada dropdown peminjaman.');

        $bem = Ormawa::where('nama', 'Badan Eksekutif Mahasiswa FRS')->firstOrFail();

        // Peminjaman ruangan memakai ormawa belum terverifikasi wajib ditolak (defense-in-depth)
        $besok = now('Asia/Makassar')->addDay()->toDateString();
        try {
            app(PeminjamanRuanganService::class)->ajukan($this->mahasiswa, [
                'ruangan_id' => $this->ruangan->id,
                'tanggal_pinjam' => $besok,
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'keperluan' => 'Rapat BEM tanpa SK',
                'ormawa_id' => $bem->id,
                'surat_pengantar_berkas_id' => Berkas::factory()->create(['diunggah_oleh' => $this->mahasiswa->id])->id,
            ]);
            $this->fail('Ormawa tanpa SK terverifikasi seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ormawa_id', $e->errors());
        }

        // Cek slot persyaratan sk-ormawa: sk_pengurus wajib & aktif; lpj_kegiatan nonaktif (tidak dihapus)
        $layananSk = Layanan::where('slug', 'sk-ormawa')->firstOrFail();
        $slotSkPengurus = $layananSk->persyaratan()->where('kode_slot', 'sk_pengurus')->firstOrFail();
        $slotLpj = $layananSk->persyaratan()->where('kode_slot', 'lpj_kegiatan')->firstOrFail();
        $this->assertTrue((bool) $slotSkPengurus->wajib);
        $this->assertTrue((bool) $slotSkPengurus->is_active);
        $this->assertFalse((bool) $slotLpj->wajib);
        $this->assertFalse((bool) $slotLpj->is_active);

        // Ajukan SK Ormawa tanpa lpj_kegiatan namun dengan 4 berkas wajib termasuk sk_pengurus
        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-SKORM-H1-001',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananSk->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach (['ad_art', 'struktur_organisasi', 'sk_pengurus', 'notula_mubes'] as $kodeSlot) {
            $syarat = $layananSk->persyaratan()->where('kode_slot', $kodeSlot)->firstOrFail();
            Berkas::create([
                'user_id' => $this->mahasiswa->id,
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $syarat->id,
                'jenis' => JenisBerkas::Persyaratan->value,
                'path_privat' => "berkas/ormawa/{$kodeSlot}.pdf",
                'nama_asli' => "{$kodeSlot}.pdf",
                'mime' => 'application/pdf',
                'ukuran' => 12000,
                'hash_sha256' => hash('sha256', $kodeSlot),
                'diunggah_oleh' => $this->mahasiswa->id,
                'aktif' => true,
            ]);
        }

        $diajukan = app(PengajuanService::class)->ajukan($pengajuan, [
            'nama_ormawa' => 'Badan Eksekutif Mahasiswa FRS',
            'periode_kepengurusan' => '2026/2027',
        ]);
        $this->assertSame(StatusPengajuan::Diajukan, $diajukan->status);

        // Admin Fakultas memverifikasi & menyetujui pengajuan SK Ormawa -> BEM menjadi terverifikasi & tampil di dropdown
        $transisi = app(TransisiStatusService::class);
        $transisi->mulaiVerifikasi($diajukan, $this->adminFakultas);
        $transisi->setujui($diajukan->fresh(), $this->adminFakultas, 'SK resmi lengkap.');

        $opsiTerverifikasi = Ormawa::opsiTerverifikasi();
        $this->assertArrayHasKey($bem->id, $opsiTerverifikasi);
        $this->assertSame('Badan Eksekutif Mahasiswa FRS', $opsiTerverifikasi[$bem->id]);
        $this->assertCount(1, $opsiTerverifikasi, 'Lima Ormawa baku lainnya tetap tersembunyi karena SK belum terverifikasi.');
    }

    public function test_h3_koreksi_master_data_ormawa_hanya_super_admin_dan_dekan(): void
    {
        $ormawa = Ormawa::where('nama', 'Badan Eksekutif Mahasiswa FRS')->firstOrFail();
        $payload = [
            'nama' => 'Badan Eksekutif Mahasiswa FRS',
            'jenis' => 'BEM',
            'periode_kepengurusan' => '2026/2027',
            'nomor_sk' => '009/SK/FRS/XII/2026',
            'status' => StatusOrmawa::Aktif->value,
        ];

        // Admin Fakultas tetap boleh MELIHAT Master Data Ormawa (200), namun DILARANG koreksi/ubah/tambah/hapus (403)
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.super-admin.master-data.ormawa'))
            ->assertOk();
        $this->actingAs($this->adminFakultas)
            ->put(route('dasbor.super-admin.master-data.ormawa.update', $ormawa), $payload)
            ->assertForbidden();
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.super-admin.master-data.ormawa.store'), array_merge($payload, ['nama' => 'UKM Baru Admin']))
            ->assertForbidden();

        // Dekan BOLEH mengoreksi Master Data Ormawa
        $this->actingAs($this->dekan)
            ->put(route('dasbor.super-admin.master-data.ormawa.update', $ormawa), $payload)
            ->assertRedirect();
        $this->assertSame('009/SK/FRS/XII/2026', $ormawa->fresh()->nomor_sk);

        // Super Admin juga tetap BOLEH mengoreksi
        $this->actingAs($this->superAdmin)
            ->put(route('dasbor.super-admin.master-data.ormawa.update', $ormawa), array_merge($payload, ['nomor_sk' => '010/SK/FRS/XII/2026']))
            ->assertRedirect();
        $this->assertSame('010/SK/FRS/XII/2026', $ormawa->fresh()->nomor_sk);
    }

    public function test_h4_h5_ruangan_tanpa_batas_4_jam_maksimal_1800_dan_override_validator_dengan_peringatan(): void
    {
        Notification::fake();
        $service = app(PeminjamanRuanganService::class);
        $besok = now('Asia/Makassar')->addDay()->toDateString();

        // 1. Pagi setelah subuh sampai sore 12 jam (05:30 - 17:30) DIIZINKAN (batas 4 jam dihapus)
        $peminjamanPanjang = $service->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangan->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '05:30',
            'jam_selesai' => '17:30',
            'keperluan' => 'Pelatihan Seharian Penuh',
        ]);
        $this->assertSame(720, $peminjamanPanjang->durasi_menit);
        $this->assertFalse((bool) $peminjamanPanjang->lewati_batas_jam);

        // 2. Melewati pukul 18:00 oleh mahasiswa -> DITOLAK dengan pesan persis
        $lusa = now('Asia/Makassar')->addDays(2)->toDateString();
        try {
            $service->ajukan($this->mahasiswa, [
                'ruangan_id' => $this->ruangan->id,
                'tanggal_pinjam' => $lusa,
                'jam_mulai' => '15:00',
                'jam_selesai' => '19:00',
                'keperluan' => 'Acara Malam',
            ]);
            $this->fail('Pengajuan melewati 18:00 seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame(
                'Durasi peminjaman Anda lebih dari ketentuan yang berlaku',
                $e->errors()['jam_selesai'][0] ?? ''
            );
        }

        // 3. Validator dapat memperpanjang jam selesai melewati 18:00 hanya bila mencentang konfirmasi peringatan
        $peminjamanNormal = $service->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangan->id,
            'tanggal_pinjam' => $lusa,
            'jam_mulai' => '15:00',
            'jam_selesai' => '18:00',
            'keperluan' => 'Seminar Sore',
        ]);

        // Tanpa centang peringatan -> ditolak
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.setujui', $peminjamanNormal), [
                'jam_selesai_override' => '19:30',
            ])
            ->assertSessionHasErrors('lewati_batas_jam');

        // Dengan centang peringatan -> disetujui & tercatat peringatan
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.setujui', $peminjamanNormal), [
                'jam_selesai_override' => '19:30',
                'lewati_batas_jam' => 1,
                'catatan_admin' => 'Kegiatan resmi fakultas.',
            ])
            ->assertRedirect();

        $peminjamanNormal->refresh();
        $this->assertSame(StatusPeminjamanRuangan::Disetujui, $peminjamanNormal->status);
        $this->assertSame('19:30:00', $peminjamanNormal->jam_selesai);
        $this->assertTrue((bool) $peminjamanNormal->lewati_batas_jam);
        $this->assertStringContainsString('Di luar batas waktu yang disarankan', (string) $peminjamanNormal->catatan_lewati_batas);
    }

    public function test_penyesuaian_jam_selesai_persetujuan_ruangan_memakai_flatpickr_24_jam(): void
    {
        Notification::fake();
        $service = app(PeminjamanRuanganService::class);
        $besok = now('Asia/Makassar')->addDay()->toDateString();

        $peminjaman = $service->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangan->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '09:00',
            'jam_selesai' => '15:00',
            'keperluan' => 'Uji Input Jam 24 Jam Flatpickr',
        ]);

        // 1. Kartu Konfirmasi Persetujuan Ruangan di halaman detail pemantauan (x-putusan-peminjaman)
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.sarpras.pemantauan.ruangan', $peminjaman))
            ->assertOk()
            ->assertSee('Konfirmasi Persetujuan Ruangan', false)
            ->assertSee('Penyesuaian Jam Selesai (Opsional, Khusus Validator)', false)
            ->assertSee('name="jam_selesai_override"', false)
            ->assertSee('window.initTimePicker', false)
            ->assertSee('placeholder="HH:MM"', false)
            ->assertDontSee('type="time"', false);

        // 2. Modal Konfirmasi Persetujuan Ruangan di antrean Sarpras Admin Fakultas
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.sarpras'))
            ->assertOk()
            ->assertSee('name="jam_selesai_override"', false)
            ->assertSee('initJamSelesaiPicker($el)', false)
            ->assertSee('placeholder="HH:MM"', false)
            ->assertDontSee('type="time"', false);

        // 3. Modal Konfirmasi Persetujuan Ruangan di Ruang Kerja Kepala Laboratorium
        $this->actingAs($this->kalab)
            ->get(route('dasbor.dosen.laboratorium'))
            ->assertOk()
            ->assertSee('name="jam_selesai_override"', false)
            ->assertSee('initJamSelesaiPicker($el)', false)
            ->assertSee('placeholder="HH:MM"', false)
            ->assertDontSee('type="time"', false);
    }

    public function test_h6_peminjaman_inventaris_pengembalian_hari_yang_sama_berhasil(): void
    {
        Notification::fake();
        $hariIni = now('Asia/Makassar')->toDateString();

        $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.peminjaman-inventaris'))
            ->assertOk()
            ->assertSee('Bisa dikembalikan di hari yang sama', false);

        $response = $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-inventaris.store'), [
                'tanggal_pinjam' => $hariIni,
                'rencana_kembali' => $hariIni,
                'keperluan' => 'Presentasi hari ini dan dikembalikan hari ini juga',
                'kategori' => 'pribadi',
                'items' => [
                    ['inventaris_id' => $this->inventaris->id, 'jumlah' => 1],
                ],
                'foto_selfie' => UploadedFile::fake()->image('selfie_hari_sama.jpg', 400, 400),
            ]);

        $peminjaman = PeminjamanInventaris::where('keperluan', 'Presentasi hari ini dan dikembalikan hari ini juga')->firstOrFail();
        $response->assertRedirect(route('dasbor.mahasiswa.peminjaman-inventaris.show', $peminjaman->id));
        $this->assertSame($hariIni, $peminjaman->tanggal_pinjam->toDateString());
        $this->assertSame($hariIni, $peminjaman->rencana_kembali->toDateString());
    }

    public function test_qr_inventaris_terbatas_untuk_admin_dekan_wadek_superadmin_dan_tombol_unduh_tersedia(): void
    {
        // Tamu -> redirect login
        $this->get(route('inventaris.publik', $this->inventaris->token_qr))
            ->assertRedirect(route('login'));

        // Mahasiswa, Dosen, Kepala Lab -> 403 pada scan QR maupun endpoint PNG QR
        foreach ([$this->mahasiswa, $this->dosen, $this->kalab] as $dilarang) {
            $this->actingAs($dilarang)
                ->get(route('inventaris.publik', $this->inventaris->token_qr))
                ->assertForbidden();
            $this->actingAs($dilarang)
                ->get(route('dasbor.super-admin.master-data.inventaris.qr', ['inventaris' => $this->inventaris, 'unduh' => 1]))
                ->assertForbidden();
        }

        // Super Admin, Admin Fakultas, Dekan, Wakil Dekan -> 200 OK & unduh PNG QR berhasil
        foreach ([$this->superAdmin, $this->adminFakultas, $this->dekan, $this->wadek] as $diizinkan) {
            $this->actingAs($diizinkan)
                ->get(route('inventaris.publik', $this->inventaris->token_qr))
                ->assertOk()
                ->assertSee($this->inventaris->nama);

            $respQr = $this->actingAs($diizinkan)
                ->get(route('dasbor.super-admin.master-data.inventaris.qr', ['inventaris' => $this->inventaris, 'unduh' => 1]));
            $respQr->assertOk();
            $respQr->assertHeader('content-type', 'image/png');
            $this->assertStringContainsString('attachment', (string) $respQr->headers->get('content-disposition'));
        }

        // Daftar Master Data Inventaris menampilkan tombol langsung "Unduh QR" pada setiap baris
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.inventaris'))
            ->assertOk()
            ->assertSee('Unduh QR', false)
            ->assertSee('/qr?unduh=1', false);
    }

    public function test_h8_pemeriksaan_keluar_barang_dan_kelengkapan_berlaku_untuk_mahasiswa_dan_dosen(): void
    {
        Notification::fake();
        $berkasService = app(BerkasService::class);
        $inventarisService = app(PeminjamanInventarisService::class);
        $hariIni = now('Asia/Makassar')->toDateString();

        foreach ([$this->mahasiswa, $this->dosen] as $pemohon) {
            $selfie = $berkasService->simpanSelfie(UploadedFile::fake()->image('ambil.jpg', 400, 400), $pemohon);
            $peminjaman = $inventarisService->ajukan($pemohon, [
                'tanggal_pinjam' => $hariIni,
                'rencana_kembali' => $hariIni,
                'keperluan' => 'Uji inspeksi keluar oleh '.$pemohon->nama,
                'selfie_mulai_berkas_id' => $selfie->id,
            ], [
                ['inventaris_id' => $this->inventaris->id, 'jumlah' => 1],
            ]);

            $detail = $peminjaman->details()->with('kelengkapan')->firstOrFail();
            $kelengkapanHdmi = $detail->kelengkapan->firstWhere('nama', 'Kabel HDMI');
            $kelengkapanPower = $detail->kelengkapan->firstWhere('nama', 'Kabel Power');

            $this->actingAs($this->adminFakultas)
                ->post(route('dasbor.admin-fakultas.sarpras.inventaris.setujui', $peminjaman), [
                    'kondisi_awal' => [$detail->id => 'Lensa bersih, bodi mulus'],
                    'kelengkapan_keluar' => [
                        $kelengkapanHdmi->id => KelengkapanPeminjamanInventaris::KONDISI_KELUAR_BAIK,
                        $kelengkapanPower->id => KelengkapanPeminjamanInventaris::KONDISI_KELUAR_RUSAK_RINGAN,
                    ],
                    'catatan_serah_terima' => 'Kabel power agak longgar di ujung konektor.',
                ])
                ->assertRedirect();

            $this->assertSame(StatusPeminjamanInventaris::Dipinjam, $peminjaman->fresh()->status);
            $this->assertSame('Lensa bersih, bodi mulus', $detail->fresh()->kondisi_awal);
            $this->assertSame(KelengkapanPeminjamanInventaris::KONDISI_KELUAR_BAIK, $kelengkapanHdmi->fresh()->kondisi_keluar);
            $this->assertSame(KelengkapanPeminjamanInventaris::KONDISI_KELUAR_RUSAK_RINGAN, $kelengkapanPower->fresh()->kondisi_keluar);
            $this->assertSame('Kabel power agak longgar di ujung konektor.', $peminjaman->fresh()->catatan_serah_terima);
        }
    }

    public function test_bug1_pratinjau_peminjaman_gedung_ormawa_menampilkan_nama_ormawa_bukan_nama_pengaju(): void
    {
        $ormawa = Ormawa::where('nama', 'Himpunan Mahasiswa Informatika (HMIT)')->firstOrFail();
        $ormawa->update(['nomor_sk' => '020/SK/FRS/XII/2026']);

        $layananGedung = Layanan::where('kode', '05_peminjaman_gedung')->firstOrFail();
        $penerbitan = app(PenerbitanService::class);

        // Simulasi payload form pratinjau langsung: hanya jenis_pemohon + ormawa_id (tanpa nama_ormawa)
        $susunan = $penerbitan->susunPratinjauPemohon($this->mahasiswa, $layananGedung, [
            'mode_layanan_gedung' => PenerbitanService::MODE_GEDUNG_GABUNGAN,
            'jenis_pemohon' => 'Ormawa',
            'ormawa_id' => $ormawa->id,
            'nama_gedung' => 'Gedung Rektorat UTS',
            'ruangan_digunakan' => 'Aula Utama',
            'agenda_kegiatan' => 'Seminar Nasional Informatika',
            'tanggal_mulai' => now('Asia/Makassar')->addDays(5)->toDateString(),
            'tanggal_selesai' => now('Asia/Makassar')->addDays(5)->toDateString(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '12:00',
        ]);

        $permohonan = collect($susunan)->firstWhere('kunci', 'permohonan');
        $izin = collect($susunan)->firstWhere('kunci', 'izin');

        $this->assertNotNull($permohonan);
        $this->assertNotNull($izin);
        $this->assertSame('Himpunan Mahasiswa Informatika (HMIT)', $permohonan['data']['nama_penyelenggara']);
        $this->assertSame('Himpunan Mahasiswa Informatika (HMIT)', $izin['data']['nama_penyelenggara']);

        $htmlPermohonan = view($permohonan['view'], $permohonan['data'])->render();
        $this->assertStringContainsString('diselenggarakan oleh <strong>Himpunan Mahasiswa Informatika (HMIT)</strong>', $htmlPermohonan);
        $this->assertStringNotContainsString('diselenggarakan oleh <strong>Mahasiswa Uji H</strong>', $htmlPermohonan);
    }

    public function test_bug2_lencana_notifikasi_menu_peminjaman_ruangan_mati_seketika_setelah_selesai(): void
    {
        $ruanganService = app(PeminjamanRuanganService::class);
        $berkasService = app(BerkasService::class);
        $besok = now('Asia/Makassar')->addDay()->toDateString();

        $peminjaman = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $this->ruangan->id,
            'tanggal_pinjam' => $besok,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Rapat Koordinasi',
        ]);
        $peminjaman = $ruanganService->setujui($peminjaman, $this->adminFakultas);

        $fotoSelesai = UploadedFile::fake()->image('selesai_ruang.jpg', 400, 400);
        $berkasSelesai = $berkasService->simpanSelfie($fotoSelesai, $this->mahasiswa);
        $this->travelTo($peminjaman->waktuMulai('Asia/Makassar')->addMinutes(15));
        $peminjaman = $ruanganService->selesaiGunakanRuangan($peminjaman, $this->mahasiswa, $berkasSelesai);
        $this->travelBack();

        // Isi cache lencana admin sebelum verifikasi selesai (harus >= 1)
        $menuSebelum = LencanaMenu::sisipkan([
            ['item' => [['kunci' => 'peminjaman', 'label' => 'Peminjaman']]],
        ], $this->adminFakultas, 'admin_fakultas');
        $this->assertSame(1, $menuSebelum[0]['item'][0]['lencana'] ?? 0);

        // Verifikasi selesai oleh Admin
        $ruanganService->verifikasiSelesai($peminjaman, $this->adminFakultas, 'Ruangan bersih dan aman.');

        // Lencana admin & pemohon langsung 0 (cache terhapus seketika)
        $menuSesudahAdmin = LencanaMenu::sisipkan([
            ['item' => [['kunci' => 'peminjaman', 'label' => 'Peminjaman']]],
        ], $this->adminFakultas, 'admin_fakultas');
        $this->assertSame(0, $menuSesudahAdmin[0]['item'][0]['lencana'] ?? 0);

        $menuSesudahMhs = LencanaMenu::sisipkan([
            ['item' => [['kunci' => 'peminjaman-ruangan', 'label' => 'Peminjaman Ruangan']]],
        ], $this->mahasiswa, 'mahasiswa');
        $this->assertSame(0, $menuSesudahMhs[0]['item'][0]['lencana'] ?? 0);

        // Notifikasi aksi tertunda verifikator untuk peminjaman ini juga sudah ditandai dibaca
        $this->assertSame(
            0,
            $this->adminFakultas->unreadNotifications()
                ->where('type', PeminjamanPerluAksiVerifikator::class)
                ->count()
        );
    }

    public function test_bug3_deteksi_peminjaman_inventaris_terlambat_berjalan_reaktif_dan_idempoten(): void
    {
        Notification::fake();
        Carbon::setTestNow(Carbon::parse('2026-11-20 10:00:00', 'Asia/Makassar'));

        $peminjaman = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-2026-9901',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => '2026-11-15',
            'rencana_kembali' => '2026-11-18',
            'keperluan' => 'Uji Keterlambatan Reaktif',
            'status' => StatusPeminjamanInventaris::Dipinjam,
        ]);

        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $peminjaman->id,
            'inventaris_id' => $this->inventaris->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'Baik',
        ]);

        // Membuka halaman operasional sarpras langsung mendeteksi keterlambatan secara reaktif
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.sarpras'))
            ->assertOk();

        $this->assertSame(StatusPeminjamanInventaris::Terlambat, $peminjaman->fresh()->status);
        Notification::assertSentTo($this->mahasiswa, PeminjamanTerlambatPemohon::class);
        Notification::assertSentTo($this->adminFakultas, PeminjamanTerlambatStaf::class);
        Notification::assertSentTo($this->kalab, PeminjamanTerlambatStaf::class);

        // Panggilan kedua bersifat idempoten (0 diproses ulang)
        $this->assertSame(0, app(PeminjamanInventarisService::class)->sinkronkanKeterlambatan());
        Carbon::setTestNow();
    }

    public function test_h7_h9_kamera_accept_jpg_png_dan_produksi_periksa_validasi_https_dan_cookie_aman(): void
    {
        $htmlKamera = view('components.partials.kamera-swafoto-isi', [
            'nama' => 'foto_selfie',
            'wajib' => true,
            'tanpaForm' => true,
            'petunjuk' => '',
            'tombol' => 'Kirim',
            'kelasTombol' => '',
        ])->render();

        $this->assertStringContainsString('accept="image/jpeg,image/png"', $htmlKamera);
        $this->assertStringNotContainsString('accept="image/*"', $htmlKamera);

        config([
            'app.url' => 'http://sprint.frs.uts.ac.id',
            'session.secure' => false,
        ]);

        Artisan::call('produksi:periksa');
        $output = Artisan::output();

        $this->assertStringContainsString('Protokol HTTPS Aplikasi (APP_URL)', $output);
        $this->assertStringContainsString('Cookie Sesi Aman (SESSION_SECURE_COOKIE)', $output);
        $this->assertStringContainsString('Tautan Penyimpanan Publik (public/storage)', $output);
    }
}
