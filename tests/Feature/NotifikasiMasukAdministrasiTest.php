<?php

namespace Tests\Feature;

use App\Enums\KategoriTagihan;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\Layanan;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\Ruangan;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use App\Notifications\BerkasDiunggahUlang;
use App\Notifications\PembayaranTagihanDikirim;
use App\Notifications\PeminjamanDiajukan;
use App\Notifications\PeminjamanDibatalkan;
use App\Notifications\PeminjamanPerluAksiVerifikator;
use App\Notifications\PengajuanDibatalkan;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use App\Services\PengajuanService;
use App\Services\TagihanService;
use App\Services\TransisiStatusService;
use App\Support\MenuHelper;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Database\Seeders\RuanganSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class NotifikasiMasukAdministrasiTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected Prodi $prodi;

    protected PeriodeAkademik $periode;

    protected User $superAdmin;

    protected User $adminFakultas;

    protected User $adminMenunggu;

    protected User $mahasiswa;

    protected User $dosen;

    protected Layanan $layananMahasiswa;

    protected Layanan $layananDosen;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Cache::flush();

        $this->seed([
            PeranSeeder::class,
            ProdiSeeder::class,
            RuanganSeeder::class,
        ]);

        $this->prodi = Prodi::query()->where('kode', 'IF')->firstOrFail();

        $this->periode = PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
        ]);

        $this->superAdmin = User::factory()->superAdmin()->create([
            'nama' => 'Super Admin Uji',
            'email' => 'sa.notif@frs.test',
        ]);

        $this->adminFakultas = User::factory()->adminFakultas()->create([
            'nama' => 'Admin Fakultas Uji',
            'email' => 'admin.notif@frs.test',
        ]);

        $this->adminMenunggu = User::factory()->adminFakultas()->menunggu()->create([
            'nama' => 'Admin Belum Aktif',
            'email' => 'admin.menunggu@frs.test',
        ]);

        $this->mahasiswa = User::factory()->mahasiswa()->create([
            'nama' => 'Mahasiswa Pengaju',
            'email' => 'mhs.notif@frs.test',
        ]);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'nim' => '241001049',
            'prodi_id' => $this->prodi->id,
            'angkatan' => '2024',
        ]);

        $this->dosen = User::factory()->dosen()->create([
            'nama' => 'Dr. Dosen Pengaju',
            'email' => 'dosen.notif@frs.test',
        ]);
        ProfilDosen::create([
            'user_id' => $this->dosen->id,
            'nidn' => '0812345678',
            'prodi_id' => $this->prodi->id,
            'gelar' => 'M.Kom.',
            'no_wa' => '081234567890',
        ]);

        $this->layananMahasiswa = Layanan::factory()->create([
            'kode' => '09',
            'slug' => 'surat-aktif-kuliah',
            'nama' => 'Surat Keterangan Aktif Kuliah',
            'kelompok' => 'mahasiswa',
            'is_active' => true,
            'butuh_periode' => false,
        ]);

        $this->layananDosen = Layanan::factory()->create([
            'kode' => '01_surat_tugas',
            'slug' => 'surat-tugas-dosen',
            'nama' => 'Surat Tugas Dosen',
            'kelompok' => 'dosen',
            'is_active' => true,
            'butuh_periode' => false,
        ]);
    }

    public function test_pengajuan_mahasiswa_dan_dosen_mengirim_notifikasi_ke_admin_fakultas_dan_super_admin_dengan_tautan_antrean_dan_cache_lencana_segar(): void
    {
        // Isi cache lencana Super Admin & Admin Fakultas sebelum ada pengajuan masuk (harus 0)
        $this->actingAs($this->superAdmin);
        session(['peran_aktif' => 'super_admin', 'tampilan_peran' => 'Super Admin']);
        $menuSaSebelum = MenuHelper::menuUntukPeran('super_admin');
        $antreanSaSebelum = collect($menuSaSebelum)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'antrean-verifikasi');
        $this->assertArrayNotHasKey('lencana', $antreanSaSebelum);

        $this->actingAs($this->adminFakultas);
        session(['peran_aktif' => 'admin_fakultas', 'tampilan_peran' => 'Admin Fakultas']);
        $menuAdminSebelum = MenuHelper::menuUntukPeran('admin_fakultas');
        $antreanAdminSebelum = collect($menuAdminSebelum)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'antrean-verifikasi');
        $this->assertArrayNotHasKey('lencana', $antreanAdminSebelum);

        // 1. Pengajuan surat oleh Mahasiswa
        $pengajuanService = app(PengajuanService::class);
        $drafMhs = $pengajuanService->simpanDraf($this->mahasiswa, $this->layananMahasiswa, []);
        $pengajuanMhs = $pengajuanService->ajukan($drafMhs);

        // 2. Pengajuan surat oleh Dosen
        $this->actingAs($this->dosen);
        session(['peran_aktif' => 'dosen']);
        $drafDosen = $pengajuanService->simpanDraf($this->dosen, $this->layananDosen, []);
        $pengajuanDosen = $pengajuanService->ajukan($drafDosen);

        // Kedua akun staf aktif menerima 2 notifikasi database dengan tautan ke detail antrean
        $notifSa = $this->superAdmin->fresh()->unreadNotifications()->get();
        $notifAdmin = $this->adminFakultas->fresh()->unreadNotifications()->get();

        $this->assertCount(2, $notifSa);
        $this->assertCount(2, $notifAdmin);
        $this->assertSame(0, $this->adminMenunggu->fresh()->notifications()->count());

        $tautanSa = $notifSa->pluck('data.tautan')->all();
        $this->assertContains(route('dasbor.admin-fakultas.antrean.show', $pengajuanMhs->id), $tautanSa);
        $this->assertContains(route('dasbor.admin-fakultas.antrean.show', $pengajuanDosen->id), $tautanSa);

        foreach ($tautanSa as $tautan) {
            $this->assertStringNotContainsString('/dasbor/mahasiswa/pengajuan/', $tautan);
        }

        // Cache lencana sidebar Super Admin & Admin Fakultas langsung segar tanpa menunggu TTL 45 detik
        $this->actingAs($this->superAdmin);
        session(['peran_aktif' => 'super_admin', 'tampilan_peran' => 'Super Admin']);
        $menuSaSesudah = MenuHelper::menuUntukPeran('super_admin');
        $antreanSaSesudah = collect($menuSaSesudah)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'antrean-verifikasi');
        $notifItemSaSesudah = collect($menuSaSesudah)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'notifikasi');
        $this->assertSame(2, $antreanSaSesudah['lencana'] ?? 0);
        $this->assertSame(2, $notifItemSaSesudah['lencana'] ?? 0);

        $this->actingAs($this->adminFakultas);
        session(['peran_aktif' => 'admin_fakultas', 'tampilan_peran' => 'Admin Fakultas']);
        $menuAdminSesudah = MenuHelper::menuUntukPeran('admin_fakultas');
        $antreanAdminSesudah = collect($menuAdminSesudah)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'antrean-verifikasi');
        $this->assertSame(2, $antreanAdminSesudah['lencana'] ?? 0);

        // Antrean verifikasi menampilkan NIDN untuk pengajuan Dosen dan mendukung pencarian NIDN
        $responsAntrean = $this->actingAs($this->superAdmin)
            ->withSession(['peran_aktif' => 'super_admin'])
            ->get(route('dasbor.admin-fakultas.antrean', ['q' => '0812345678']))
            ->assertOk()
            ->assertSee($pengajuanDosen->nomor_tiket)
            ->assertSee('NIDN: 0812345678');

        $daftarAntrean = $responsAntrean->viewData('daftarAntrean');
        $this->assertSame(1, $daftarAntrean->total());
        $this->assertSame($pengajuanDosen->id, $daftarAntrean->first()->id);

        // Membaca satu notifikasi langsung menyegarkan lencana sidebar notifikasi
        $satuNotif = $notifSa->first();
        $this->actingAs($this->superAdmin)
            ->withSession(['peran_aktif' => 'super_admin', 'tampilan_peran' => 'Super Admin'])
            ->postJson(route('notifikasi.baca', $satuNotif->id))
            ->assertOk();

        $menuSaSetelahBaca = MenuHelper::menuUntukPeran('super_admin');
        $notifItemSetelahBaca = collect($menuSaSetelahBaca)->flatMap(fn ($g) => $g['item'])->firstWhere('kunci', 'notifikasi');
        $this->assertSame(1, $notifItemSetelahBaca['lencana'] ?? 0);
    }

    public function test_kirim_ulang_revisi_dan_pembatalan_pengajuan_mengirim_notifikasi_ke_staf_administrasi_aktif(): void
    {
        Notification::fake();

        $pengajuanRevisi = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananMahasiswa->id,
            'status' => StatusPengajuan::PerluRevisi,
            'nomor_tiket' => 'FRS-2026-000101',
        ]);

        app(TransisiStatusService::class)->unggahRevisi($pengajuanRevisi, $this->mahasiswa);

        Notification::assertSentTo($this->adminFakultas, BerkasDiunggahUlang::class);
        Notification::assertSentTo($this->superAdmin, BerkasDiunggahUlang::class);
        Notification::assertNotSentTo($this->adminMenunggu, BerkasDiunggahUlang::class);

        // Pembatalan pengajuan berstatus Diajukan mengirim notifikasi dengan tautan antrean aman (bukan 403)
        Notification::fake();
        $pengajuanDiajukan = Pengajuan::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananMahasiswa->id,
            'status' => StatusPengajuan::Diajukan,
            'nomor_tiket' => 'FRS-2026-000102',
        ]);

        app(PengajuanService::class)->batalkanPengajuan($pengajuanDiajukan, $this->mahasiswa, 'Salah pilih layanan');

        Notification::assertSentTo($this->adminFakultas, PengajuanDibatalkan::class, function (PengajuanDibatalkan $notif): bool {
            $data = $notif->toArray($this->adminFakultas);

            return $data['tautan'] === route('dasbor.admin-fakultas.antrean.index');
        });
        Notification::assertSentTo($this->superAdmin, PengajuanDibatalkan::class);

        // Pembatalan Draf tidak mengirim notifikasi ke staf administrasi
        Notification::fake();
        $pengajuanDraf = Pengajuan::factory()->draf()->create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananMahasiswa->id,
        ]);

        app(PengajuanService::class)->batalkanPengajuan($pengajuanDraf, $this->mahasiswa, 'Batal isi');

        Notification::assertNotSentTo($this->superAdmin, PengajuanDibatalkan::class);
        Notification::assertNotSentTo($this->adminFakultas, PengajuanDibatalkan::class);
    }

    public function test_peminjaman_ruangan_dan_inventaris_termasuk_revisi_mengirim_notifikasi_ke_super_admin_dan_admin_fakultas(): void
    {
        Notification::fake();

        $ruangan = Ruangan::query()->where('aktif', true)->firstOrFail();
        $tanggal = now('Asia/Makassar')->addDays(3)->toDateString();

        // 1. Pengajuan peminjaman ruangan baru via HTTP
        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.store'), [
                'ruangan_id' => $ruangan->id,
                'tanggal_pinjam' => $tanggal,
                'tanggal_selesai' => $tanggal,
                'jam_mulai' => '09:00',
                'jam_selesai' => '11:00',
                'keperluan' => 'Diskusi Proyek Akhir',
                'kategori' => 'pribadi',
            ])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($this->adminFakultas, PeminjamanDiajukan::class);
        Notification::assertSentTo($this->superAdmin, PeminjamanDiajukan::class);
        Notification::assertNotSentTo($this->adminMenunggu, PeminjamanDiajukan::class);

        $pinjamRuangan = PeminjamanRuangan::query()->latest('id')->firstOrFail();

        // 2. Kirim ulang setelah revisi ruangan mengirim notifikasi verifikator
        $pinjamRuangan->update(['status' => StatusPeminjamanRuangan::PerluRevisi]);
        Notification::fake();

        app(PeminjamanRuanganService::class)->kirimUlangSetelahRevisi($pinjamRuangan, $this->mahasiswa);

        Notification::assertSentTo($this->adminFakultas, PeminjamanPerluAksiVerifikator::class, fn (PeminjamanPerluAksiVerifikator $n): bool => $n->aksi === PeminjamanPerluAksiVerifikator::AKSI_REVISI_DIKIRIM_ULANG);
        Notification::assertSentTo($this->superAdmin, PeminjamanPerluAksiVerifikator::class, fn (PeminjamanPerluAksiVerifikator $n): bool => $n->aksi === PeminjamanPerluAksiVerifikator::AKSI_REVISI_DIKIRIM_ULANG);

        // 3. Pembatalan ruangan oleh pemohon juga masuk ke Super Admin & Admin Fakultas
        Notification::fake();
        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.batalkan', $pinjamRuangan), [
                'alasan' => 'Jadwal berubah',
            ])
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($this->adminFakultas, PeminjamanDibatalkan::class);
        Notification::assertSentTo($this->superAdmin, PeminjamanDibatalkan::class);

        // 4. Kirim ulang revisi peminjaman inventaris mengirim notifikasi ke Admin Fakultas & Super Admin
        $kategori = KategoriInventaris::first() ?? KategoriInventaris::create(['nama' => 'Alat Lab']);
        $inventaris = Inventaris::create([
            'kode' => 'INV-NF-01',
            'nama' => 'Proyektor Uji',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $ruangan->id,
            'total' => 2,
            'tersedia' => 2,
            'aktif' => true,
        ]);

        $pinjamInv = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => $tanggal,
                'rencana_kembali' => $tanggal,
                'keperluan' => 'Presentasi Seminar',
            ],
            [['inventaris_id' => $inventaris->id, 'jumlah' => 1]]
        );

        $pinjamInv->update(['status' => StatusPeminjamanInventaris::PerluRevisi]);
        Notification::fake();

        app(PeminjamanInventarisService::class)->kirimUlangSetelahRevisi($pinjamInv, $this->mahasiswa);

        Notification::assertSentTo($this->adminFakultas, PeminjamanPerluAksiVerifikator::class, fn (PeminjamanPerluAksiVerifikator $n): bool => $n->aksi === PeminjamanPerluAksiVerifikator::AKSI_REVISI_DIKIRIM_ULANG);
        Notification::assertSentTo($this->superAdmin, PeminjamanPerluAksiVerifikator::class, fn (PeminjamanPerluAksiVerifikator $n): bool => $n->aksi === PeminjamanPerluAksiVerifikator::AKSI_REVISI_DIKIRIM_ULANG);
    }

    public function test_pembayaran_tagihan_mengirim_notifikasi_ke_super_admin_dan_admin_fakultas_aktif(): void
    {
        Notification::fake();

        $tagihan = app(TagihanService::class)->buatTagihan([
            'kategori' => KategoriTagihan::Praktikum->value,
            'judul' => 'Praktikum Pemrograman',
            'periode_akademik_id' => $this->periode->id,
            'batas_bayar' => now('Asia/Makassar')->addDays(7)->toDateString(),
            'angkatan' => ['2024'],
            'prodi' => [
                $this->prodi->id => [
                    'prodi_id' => $this->prodi->id,
                    'nama_bank' => 'Bank Mandiri',
                    'nomor_rekening' => '161-00-0766375-5',
                    'atas_nama_rekening' => 'Prodi Informatika FRS UTS',
                    'items' => [['nama_item' => 'Modul Praktikum', 'nominal' => 150000]],
                ],
            ],
        ], $this->adminFakultas);

        $tm = TagihanMahasiswa::query()
            ->where('tagihan_id', $tagihan->id)
            ->where('user_id', $this->mahasiswa->id)
            ->firstOrFail();

        $this->actingAs($this->mahasiswa)
            ->withSession(['peran_aktif' => 'mahasiswa'])
            ->post(route('dasbor.mahasiswa.tagihan.bayar', $tm), [
                'tanggal_transfer' => now('Asia/Makassar')->toDateString(),
                'berkas_krs' => UploadedFile::fake()->create('krs.pdf', 120, 'application/pdf'),
                'berkas_bukti_transfer' => UploadedFile::fake()->image('bukti.png'),
            ])
            ->assertRedirect(route('dasbor.mahasiswa.tagihan.show', $tm));

        Notification::assertSentTo($this->adminFakultas, PembayaranTagihanDikirim::class);
        Notification::assertSentTo($this->superAdmin, PembayaranTagihanDikirim::class);
        Notification::assertNotSentTo($this->adminMenunggu, PembayaranTagihanDikirim::class);
    }
}
