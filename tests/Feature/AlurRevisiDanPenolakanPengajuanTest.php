<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\BerkasDiunggahUlang;
use App\Notifications\DokumenDibatalkan;
use App\Notifications\DokumenDiterbitkan;
use App\Notifications\PengajuanDisetujui;
use App\Notifications\PerluRevisi;
use App\Services\PeminjamanInventarisService;
use App\Services\PeminjamanRuanganService;
use App\Support\DataDasborNyata;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class AlurRevisiDanPenolakanPengajuanTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected Prodi $prodi;

    protected User $mahasiswa;

    protected User $mahasiswaLain;

    protected User $adminFakultas;

    protected User $dosenPembimbing;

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

        $this->prodi = Prodi::where('kode', 'IF')->firstOrFail();

        $this->mahasiswa = User::factory()->create([
            'name' => 'Budi Mahasiswa',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2410550011',
            'angkatan' => '2024',
            'no_wa' => '081234567890',
        ]);

        $this->mahasiswaLain = User::factory()->create([
            'name' => 'Siti Mahasiswa Lain',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->mahasiswaLain->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswaLain->id,
            'prodi_id' => $this->prodi->id,
            'nim' => '2410550022',
            'angkatan' => '2024',
            'no_wa' => '081234567899',
        ]);

        $this->adminFakultas = User::factory()->create([
            'name' => 'Admin Tata Usaha',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->dosenPembimbing = User::factory()->create([
            'name' => 'Dr. Pembimbing Satu',
            'status_akun' => StatusAkun::Aktif,
        ]);
        $this->dosenPembimbing->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosenPembimbing->id,
            'nidn' => '0811223344',
            'prodi_id' => $this->prodi->id,
            'no_wa' => '081298765432',
        ]);

        $this->layanan06 = Layanan::where('kode', '06')->firstOrFail();
    }

    /**
     * @return array{pengajuan: Pengajuan, payload: array<string, mixed>}
     */
    protected function buatDanAjukanLayanan06(): array
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $syaratProposal = $this->layanan06->persyaratan()->where('kode_slot', 'proposal_penelitian')->firstOrFail();

        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratProposal->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => UploadedFile::fake()->create('proposal_v1.pdf', 500, 'application/pdf')]);

        $payload = [
            'judul_penelitian' => 'Analisis Sistem Informasi Akademik Terpadu',
            'rincian_data' => 'Data penelitian uji otomatis untuk kelengkapan formulir',
            'pembimbing_1_id' => $this->dosenPembimbing->id,
            'nama_instansi' => 'PT Teknologi Nusantara',
            'jabatan_tujuan' => 'Pimpinan Perusahaan',
            'alamat_instansi' => 'Jl. Merdeka No. 1, Sumbawa Besar',
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(35)->format('Y-m-d'),
        ];

        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan06->slug,
            'pengajuan' => $pengajuan->id,
        ]), $payload)->assertSessionHasNoErrors();

        return [
            'pengajuan' => $pengajuan->fresh(),
            'payload' => $payload,
        ];
    }

    public function test_halaman_admin_menyatukan_keputusan_dan_menghilangkan_tiket_ditolak_dari_antrean_aktif(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatDanAjukanLayanan06();
        $tiket = $pengajuan->nomor_tiket;

        // 1. Saat Dalam Verifikasi: Setujui Permohonan & Kembalikan untuk Revisi (tanpa Tolak Butir terpisah)
        $resVerif = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resVerif->assertOk();
        $resVerif->assertSee('Kembalikan untuk Revisi');
        $resVerif->assertDontSee('Tolak Butir');
        $resVerif->assertSee('Setujui Permohonan');
        $resVerif->assertDontSee('Minta Revisi ke Pemohon');

        // Pastikan sebelum ditolak tampil di antrean aktif & dasbor admin
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index'))
            ->assertSee($tiket);
        $this->assertTrue(collect(DataDasborNyata::adminFakultas()['antrean_verifikasi'])->contains('nomor_tiket', $tiket));

        $syaratProposal = $this->layanan06->persyaratan()->where('kode_slot', 'proposal_penelitian')->firstOrFail();
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratProposal->id,
        ]), [
            'status' => 'Ditolak',
            'catatan_revisi' => 'Alamat instansi belum lengkap dan lembar pengesahan buram.',
        ]);

        // 2. Admin mengembalikan pengajuan untuk revisi (Kembalikan untuk Revisi)
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), [
                'alasan_penolakan' => 'Alamat instansi belum lengkap dan lembar pengesahan buram.',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.index'));

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->status);
        $this->assertSame($tiket, $pengajuan->nomor_tiket);
        Notification::assertSentTo($this->mahasiswa, PerluRevisi::class);

        // 3. Tiket hilang dari daftar tungguan default (antrean aktif) dan dasbor admin
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index'))
            ->assertDontSee($tiket);
        $this->assertFalse(collect(DataDasborNyata::adminFakultas()['antrean_verifikasi'])->contains('nomor_tiket', $tiket));

        // 4. Namun tiket tidak terhapus: tetap dapat diakses lewat filter Perbaikan / Ditolak dengan status penilaian terkunci
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index', ['status' => 'Ditolak']))
            ->assertSee($tiket);
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index', ['status' => StatusPengajuan::PerluRevisi->value]))
            ->assertSee($tiket);

        $resDitolakAdmin = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resDitolakAdmin->assertOk();
        $resDitolakAdmin->assertSee('Pengajuan Ditolak — Menunggu Perbaikan Pemohon');
        $resDitolakAdmin->assertDontSee('Setujui Permohonan');
        $resDitolakAdmin->assertSee('Penilaian Terkunci');
    }

    public function test_pemohon_dapat_memperbaiki_data_dan_mengirim_ulang_tiket_ditolak_hingga_kembali_ke_antrean(): void
    {
        ['pengajuan' => $pengajuan, 'payload' => $payload] = $this->buatDanAjukanLayanan06();
        $tiketAwal = $pengajuan->nomor_tiket;
        $syaratProposal = $this->layanan06->persyaratan()->where('kode_slot', 'proposal_penelitian')->firstOrFail();

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratProposal->id,
        ]), [
            'status' => 'Ditolak',
            'catatan_revisi' => 'Proposal belum bertanda tangan pembimbing.',
        ]);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), [
            'alasan_penolakan' => 'Perbaiki nama instansi dan unggah proposal bertanda tangan.',
        ]);

        // Pemohon melihat aksi perbaikan di halaman detail
        $resDetail = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));
        $resDetail->assertOk();
        $resDetail->assertSee('Perlu Revisi');
        $resDetail->assertSee('Pengajuan Perlu Perbaikan (Revisi)');
        $resDetail->assertSee('Perbaiki Data &amp; Berkas', false);
        $resDetail->assertSee('Kirim Ulang Pengajuan Sekarang');
        $resDetail->assertSee('Unggah Ulang');

        // Pemohon mengedit data formulir pada tiket yang sama
        $resEdit = $this->actingAs($this->mahasiswa)->get(route('dasbor.mahasiswa.ajukan.edit', [
            'layanan' => $this->layanan06->slug,
            'pengajuan' => $pengajuan->id,
        ]));
        $resEdit->assertOk();
        $resEdit->assertSee('Mode Perbaikan Pengajuan');
        $resEdit->assertSee('Kirim Ulang Pengajuan');

        $payloadBaru = array_merge($payload, [
            'nama_instansi' => 'PT Teknologi Nusantara Tbk',
        ]);

        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $this->layanan06->slug,
            'pengajuan' => $pengajuan->id,
        ]), $payloadBaru)->assertRedirect(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertSame($tiketAwal, $pengajuan->nomor_tiket);
        $this->assertSame('PT Teknologi Nusantara Tbk', $pengajuan->snapshot_data['data_form']['nama_instansi']);

        // Status persyaratan yang ditolak kembali Menunggu
        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratProposal->id,
            'status' => StatusPersyaratan::Menunggu->value,
        ]);

        // Tiket muncul kembali di antrean aktif & dasbor admin
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index'))
            ->assertSee($tiketAwal);
        $this->assertTrue(collect(DataDasborNyata::adminFakultas()['antrean_verifikasi'])->contains('nomor_tiket', $tiketAwal));

        Notification::assertSentTo($this->adminFakultas, BerkasDiunggahUlang::class);
    }

    public function test_pemohon_dapat_kirim_ulang_langsung_dari_detail_atau_membatalkan_tiket_ditolak(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatDanAjukanLayanan06();
        $tiketAwal = $pengajuan->nomor_tiket;
        $syaratProposal = $this->layanan06->persyaratan()->where('kode_slot', 'proposal_penelitian')->firstOrFail();

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratProposal->id,
        ]), [
            'status' => 'Ditolak',
            'catatan_revisi' => 'Scan buram.',
        ]);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), [
            'alasan_penolakan' => 'Unggah ulang scan proposal yang jelas.',
        ]);

        // Pengguna lain ditolak
        $this->actingAs($this->mahasiswaLain)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-revisi', $pengajuan->id))
            ->assertForbidden();

        // Unggah ulang berkas & kirim ulang langsung dari halaman detail
        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratProposal->id,
            'pengajuan' => $pengajuan->id,
        ]), ['berkas' => UploadedFile::fake()->create('proposal_v2.pdf', 600, 'application/pdf')]);

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-revisi', $pengajuan->id))
            ->assertRedirect(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->status);
        $this->assertSame($tiketAwal, $pengajuan->nomor_tiket);
        Notification::assertSentTo($this->adminFakultas, BerkasDiunggahUlang::class);

        // Jika dikembalikan untuk revisi lagi, pemohon bisa memilih untuk membatalkan pengajuan tersebut
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratProposal->id,
        ]), [
            'status' => 'Ditolak',
            'catatan_revisi' => 'Data masih belum sesuai.',
        ]);
        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), [
            'alasan_penolakan' => 'Data masih belum sesuai.',
        ]);

        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.batalkan', $pengajuan->id))
            ->assertRedirect(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));

        $this->assertSame(StatusPengajuan::Dibatalkan, $pengajuan->fresh()->status);
    }

    public function test_kompatibilitas_belakang_minta_revisi_tetap_berjalan_dan_hilang_dari_antrean_aktif(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatDanAjukanLayanan06();
        $tiket = $pengajuan->nomor_tiket;
        $syaratProposal = $this->layanan06->persyaratan()->where('kode_slot', 'proposal_penelitian')->firstOrFail();

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratProposal->id,
        ]), [
            'status' => 'Ditolak',
            'catatan_revisi' => 'Periksa kembali tanggal penelitian.',
        ]);

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.revisi', $pengajuan->id), [
            'alasan_revisi' => 'Periksa kembali tanggal penelitian.',
        ])->assertRedirect(route('dasbor.admin-fakultas.antrean.index'));

        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->fresh()->status);
        Notification::assertSentTo($this->mahasiswa, PerluRevisi::class);

        // Hilang dari antrean aktif, tampil di filter Ditolak / Perbaikan
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index'))
            ->assertDontSee($tiket);
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index', ['status' => 'Ditolak']))
            ->assertSee($tiket);
    }

    public function test_konteks_minta_revisi_per_butir_merangkum_catatan_dan_tampil_pada_pemohon_serta_dasbor(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatDanAjukanLayanan06();
        $syaratProposal = $this->layanan06->persyaratan()->where('kode_slot', 'proposal_penelitian')->firstOrFail();

        $this->assertSame('Perlu Revisi', StatusPersyaratan::Ditolak->label());
        $this->assertSame('peringatan', StatusPersyaratan::Ditolak->badgeVarian());

        $catatanButir = 'Proposal wajib dibubuhi tanda tangan basah pembimbing.';
        $resNilai = $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratProposal->id,
        ]), [
            'status' => 'Ditolak',
            'catatan_revisi' => $catatanButir,
        ]);
        $resNilai->assertSessionHas('status_berkas', fn (string $pesan) => str_contains($pesan, 'Perlu Revisi'));

        $resAdminShow = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resAdminShow->assertOk();
        $resAdminShow->assertSee('Perlu Revisi');
        $resAdminShow->assertSee('Catatan Revisi:');
        $resAdminShow->assertSee($catatanButir);
        $resAdminShow->assertSee('Terdapat 1 butir berkas bertanda Perlu Revisi.');
        $resAdminShow->assertSee('Rangkuman Berkas Perlu Revisi:');
        $resAdminShow->assertDontSee('Tolak Butir');
        $resAdminShow->assertDontSee('Catatan Penolakan:');

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), [
            'alasan_penolakan' => "Mohon perbaiki berkas berikut:\n1. {$syaratProposal->nama_persyaratan}: {$catatanButir}",
        ])->assertRedirect(route('dasbor.admin-fakultas.antrean.index'));

        // Dasbor mahasiswa harus menghitung & menampilkan alert revisi untuk pengajuan Perlu Revisi
        $resDasbor = $this->actingAs($this->mahasiswa)->get(route('dasbor'));
        $resDasbor->assertOk();
        $resDasbor->assertSee('Perhatian: Berkas Pengajuan Memerlukan Revisi!');
        $resDasbor->assertSee($pengajuan->nomor_tiket);
        $resDasbor->assertSee('Tindakan Segera');

        // Halaman detail & form edit Langkah 2 menampilkan badge Perlu Revisi + Catatan Revisi per slot
        $resDetail = $this->actingAs($this->mahasiswa)
            ->get(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id));
        $resDetail->assertOk();
        $resDetail->assertSee('Perlu Revisi');
        $resDetail->assertSee('Catatan Revisi:');
        $resDetail->assertSee($catatanButir);

        $resEdit = $this->actingAs($this->mahasiswa)->get(route('dasbor.mahasiswa.ajukan.edit', [
            'layanan' => $this->layanan06->slug,
            'pengajuan' => $pengajuan->id,
        ]));
        $resEdit->assertOk();
        $resEdit->assertSee('Perlu Revisi');
        $resEdit->assertSee('Silakan ganti berkas ini sesuai catatan verifikator:');
        $resEdit->assertSee('Catatan Revisi:');
        $resEdit->assertSee($catatanButir);
    }

    public function test_persetujuan_satu_langkah_langsung_terbit_tanpa_notifikasi_ganda_dan_memuat_modal_ya_tidak(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatDanAjukanLayanan06();
        $syaratProposal = $this->layanan06->persyaratan()->where('kode_slot', 'proposal_penelitian')->firstOrFail();

        $resShow = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resShow->assertOk();
        $resShow->assertSee('Konfirmasi Persetujuan Permohonan');
        $resShow->assertSee('Dokumen resmi akan langsung diterbitkan dan dikirimkan ke pemohon.');
        $resShow->assertSee('Tidak');
        $resShow->assertSee('Ya');
        $resShow->assertDontSee('Siap Diterbitkan');
        $resShow->assertDontSee('Terbitkan Dokumen Resmi Sekarang');

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratProposal->id,
        ]), ['status' => 'Sesuai']);

        $resSetujui = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id));
        $resSetujui->assertRedirect(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resSetujui->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->status);
        $this->assertNotNull($pengajuan->dokumenSah);

        // Tidak ada langkah kedua "Siap Diterbitkan": langsung terbit dan keluar dari antrean aktif
        $resSetelahSetujui = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resSetelahSetujui->assertOk();
        $resSetelahSetujui->assertSee('DOKUMEN TELAH DITERBITKAN');
        $resSetelahSetujui->assertDontSee('SIAP DITERBITKAN');
        $resSetelahSetujui->assertDontSee('Terbitkan Dokumen Resmi Sekarang');

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index'))
            ->assertOk()
            ->assertDontSee($pengajuan->nomor_tiket)
            ->assertDontSee('Siap Diterbitkan');

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index', ['status' => 'Diterbitkan']))
            ->assertOk()
            ->assertSee($pengajuan->nomor_tiket);

        // Tidak ada notifikasi ganda: hanya DokumenDiterbitkan yang dikirim
        Notification::assertSentTo($this->mahasiswa, DokumenDiterbitkan::class);
        Notification::assertNotSentTo($this->mahasiswa, PengajuanDisetujui::class);
    }

    public function test_admin_fakultas_dapat_langsung_menerbitkan_layanan_pejabat_langsung_dalam_satu_langkah(): void
    {
        $layanan10 = Layanan::where('kode', '10')->firstOrFail();
        $layanan10->update(['is_active' => true, 'butuh_periode' => false]);

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan10->id,
            'status' => StatusPengajuan::Draf,
        ]);

        foreach ($layanan10->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
                'persyaratan' => $syarat->id,
                'pengajuan' => $pengajuan->id,
            ]), ['berkas' => UploadedFile::fake()->create("{$syarat->kode_slot}.pdf", 200, 'application/pdf')]);
        }

        $this->actingAs($this->mahasiswa)->post(route('dasbor.mahasiswa.ajukan.kirim', [
            'layanan' => $layanan10->slug,
            'pengajuan' => $pengajuan->id,
        ]), [
            'sks_lulus' => 84,
            'ipk' => '3.45',
            'durasi_semester' => '1 Semester',
            'semester_mulai' => 'Genap',
            'tahun_akademik_mulai' => '2026/2027',
            'alasan_cuti' => 'Mengurus keluarga dan pemulihan kesehatan di kampung halaman.',
        ])->assertSessionHasNoErrors();

        foreach ($layanan10->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
                'pengajuan' => $pengajuan->id,
                'persyaratan' => $syarat->id,
            ]), ['status' => 'Sesuai']);
        }

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->status);
        $this->assertNotNull($pengajuan->dokumenSah);
        // Layanan 10 PejabatLangsung: keterangan kosong, keterangan 'oleh Dekan' ditampilkan di bawah
        $this->assertEmpty($pengajuan->dokumenSah->penandatangan_snapshot['keterangan_an'] ?? '');
    }

    public function test_rollback_atomik_jika_prasyarat_turnitin_kosong_dan_layanan_tanpa_dokumen(): void
    {
        // A. Turnitin belum dicatat hasil uji kemiripannya -> wajib rollback (tidak nyangkut di Disetujui)
        $layanan13 = Layanan::where('kode', '13')->firstOrFail();
        $layanan13->update(['is_active' => true]);

        $pengajuanTurnitin = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan13->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-TRN-01',
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name, 'nim' => '2410550011', 'prodi' => 'Informatika'],
                'data_form' => ['judul_skripsi' => 'Deteksi Anomali Jaringan Berbasis Pembelajaran Mesin'],
            ],
        ]);

        foreach ($layanan13->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
                'pengajuan' => $pengajuanTurnitin->id,
                'persyaratan' => $syarat->id,
            ]), ['status' => 'Sesuai']);
        }

        // Tahap 1 -> Tahap 2: Setujui berkas memindahkan Turnitin ke Disetujui (Diproses) tanpa menerbitkan dokumen
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuanTurnitin->id))
            ->assertSessionHasNoErrors();
        $this->assertSame(StatusPengajuan::Disetujui, $pengajuanTurnitin->fresh()->status);
        $this->assertNull($pengajuanTurnitin->fresh()->dokumenSah);

        // Tahap 2 -> Tahap 3 tanpa hasil & laporan Turnitin wajib ditolak (rollback atomik)
        $resTurnitin = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuanTurnitin->id));
        $resTurnitin->assertSessionHasErrors('turnitin');
        $this->assertSame(StatusPengajuan::Disetujui, $pengajuanTurnitin->fresh()->status);
        $this->assertNull($pengajuanTurnitin->fresh()->dokumenSah);

        // B. Layanan tanpa_dokumen (remedial) disetujui tanpa error penerbitan
        $layananRemedial = Layanan::where('kode', '17_18')->firstOrFail();
        $pengajuanRemedial = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananRemedial->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-REM-01',
        ]);

        foreach ($layananRemedial->persyaratan()->where('wajib', true)->get() as $syarat) {
            $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
                'pengajuan' => $pengajuanRemedial->id,
                'persyaratan' => $syarat->id,
            ]), ['status' => 'Sesuai']);
        }

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuanRemedial->id))
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPengajuan::Disetujui, $pengajuanRemedial->fresh()->status);
        $this->assertNull($pengajuanRemedial->fresh()->dokumenSah);
        Notification::assertSentTo($this->mahasiswa, PengajuanDisetujui::class);
    }

    public function test_halaman_verifikasi_lain_memakai_modal_konfirmasi_ya_tidak(): void
    {
        $superAdmin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.pembayaran'))
            ->assertOk()
            ->assertSee('Konfirmasi Verifikasi Pembayaran');

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.sarpras'))
            ->assertOk()
            ->assertSee('Konfirmasi Persetujuan Sarpras')
            ->assertDontSee('return confirm(');

        $this->actingAs($superAdmin)
            ->get(route('dasbor.super-admin.verifikasi-akun'))
            ->assertOk()
            ->assertSee('Konfirmasi Persetujuan Akun')
            ->assertDontSee('return confirm(');
    }

    public function test_pengajuan_berstatus_disetujui_tetap_langsung_terbit_lewat_tombol_setujui(): void
    {
        $layanan13 = Layanan::where('kode', '13')->firstOrFail();
        $layanan13->update(['is_active' => true]);

        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layanan13->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'nomor_tiket' => 'FRS-2026-TRN-02',
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name, 'nim' => '2410550011', 'prodi' => 'Informatika'],
                'data_form' => ['judul_skripsi' => 'Optimasi Klasifikasi Citra Medis'],
            ],
        ]);

        // Tahap 1 -> Tahap 2: Setujui berkas dahulu -> status menjadi Disetujui (Diproses Uji Turnitin), belum terbit
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPengajuan::Disetujui, $pengajuan->fresh()->status);
        $this->assertNull($pengajuan->fresh()->dokumenSah);

        // Pada Tahap 2 (Diproses), hanya ada 1 tombol Simpan Hasil & Terbitkan (tanpa Setujui Permohonan / SIAP DITERBITKAN)
        $resShow = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));
        $resShow->assertOk();
        $resShow->assertSee('Simpan Hasil & Terbitkan');
        $resShow->assertDontSee('SIAP DITERBITKAN');
        $resShow->assertDontSee('Terbitkan Dokumen Resmi Sekarang');

        // Tahap 2 -> Tahap 3: Simpan Hasil & Terbitkan (1 langkah atomik) -> langsung Diterbitkan
        $this->actingAs($this->adminFakultas)->post(
            route('dasbor.admin-fakultas.antrean.catat-turnitin', $pengajuan->id),
            [
                'persentase_similaritas' => 14.0,
                'tanggal_pemeriksaan' => now()->format('Y-m-d'),
                'laporan_turnitin' => UploadedFile::fake()->create('laporan_turnitin.pdf', 512, 'application/pdf'),
            ]
        )->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->status);
        $this->assertNotNull($pengajuan->dokumenSah);
    }

    public function test_pembatalan_dokumen_layanan_surat_dikembalikan_sebagai_perlu_revisi_dan_diterbitkan_ulang(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatDanAjukanLayanan06();
        $syaratProposal = $this->layanan06->persyaratan()->where('kode_slot', 'proposal_penelitian')->firstOrFail();

        $this->actingAs($this->adminFakultas)->post(route('dasbor.admin-fakultas.antrean.nilai', [
            'pengajuan' => $pengajuan->id,
            'persyaratan' => $syaratProposal->id,
        ]), ['status' => 'Sesuai']);

        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $dokumenPertama = $pengajuan->fresh()->dokumenSah;
        $this->assertNotNull($dokumenPertama);

        // Halaman detail antrean menampilkan tombol Batalkan Dokumen beserta tindak lanjut Perlu Revisi
        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('Batalkan Dokumen')
            ->assertSee('Kembalikan sebagai Perlu Revisi');

        // Batalkan dokumen #1 -> pengajuan kembali sebagai Perlu Revisi (tanpa opsi permanen)
        $this->actingAs($this->adminFakultas)
            ->post(route('dokumen.batalkan', $dokumenPertama->id), [
                'alasan_pembatalan' => 'Terdapat kesalahan nama instansi tujuan, perlu diperbaiki pemohon.',
            ])
            ->assertSessionHasNoErrors();

        $dokumenPertama->refresh();
        $this->assertSame(StatusDokumen::Dibatalkan, $dokumenPertama->status);
        Notification::assertSentTo($this->mahasiswa, DokumenDibatalkan::class);

        // QR lama tetap berstatus Dibatalkan secara publik
        $this->get(route('verifikasi', $dokumenPertama->token_qr))
            ->assertOk()
            ->assertSee('DOKUMEN TELAH DICABUT / DIBATALKAN');

        // Pengajuan kembali berstatus Perlu Revisi (bukan Dibatalkan permanen) dan belum tampil di antrean aktif
        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->status);
        $this->assertNotNull($pengajuan->alasan_penolakan);
        $this->assertStringContainsString($dokumenPertama->nomor_surat, $pengajuan->alasan_penolakan);
        $this->assertNull($pengajuan->dokumenSah);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index'))
            ->assertOk()
            ->assertDontSee($pengajuan->nomor_tiket);

        // Pemohon mengirim ulang revisi -> tiket kembali berstatus Diajukan (siap diverifikasi kembali)
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-revisi', $pengajuan->id))
            ->assertSessionHasNoErrors();
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->fresh()->status);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.index'))
            ->assertOk()
            ->assertSee($pengajuan->nomor_tiket);

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id))
            ->assertOk()
            ->assertSee('Riwayat Dokumen Dibatalkan')
            ->assertSee($dokumenPertama->nomor_surat)
            ->assertSee('Setujui Permohonan');

        // Admin menyetujui ulang -> terbit dokumen #2 dengan nomor surat & token QR baru yang sah
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->status);
        $dokumenKedua = $pengajuan->dokumenSah;
        $this->assertNotNull($dokumenKedua);
        $this->assertNotSame($dokumenPertama->id, $dokumenKedua->id);
        $this->assertNotSame($dokumenPertama->nomor_surat, $dokumenKedua->nomor_surat);
        $this->assertNotSame($dokumenPertama->token_qr, $dokumenKedua->token_qr);
        $this->assertSame(StatusDokumen::Sah, $dokumenKedua->status);
        $this->assertSame(StatusDokumen::Dibatalkan, $dokumenPertama->fresh()->status);

        $this->get(route('verifikasi', $dokumenKedua->token_qr))
            ->assertOk()
            ->assertSee('DOKUMEN RESMI &amp; SAH', false);
    }

    public function test_pembatalan_dokumen_peminjaman_gedung_luar_memungkinkan_penerbitan_ulang_atomik(): void
    {
        $layananGedung = Layanan::where('slug', 'peminjaman-gedung')->firstOrFail();

        $pengajuan = Pengajuan::create([
            'nomor_tiket' => 'TIK-GEDUNG-VERIF-01',
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $layananGedung->id,
            'status' => StatusPengajuan::DalamVerifikasi,
            'snapshot_data' => [
                'pemohon' => [
                    'nama' => $this->mahasiswa->name,
                    'nim' => '2410550011',
                    'prodi' => 'Informatika',
                ],
                'data_form' => [
                    'jenis_pemohon' => 'Perorangan',
                    'nama_gedung' => 'Gedung Serbaguna UTS',
                    'ruangan_digunakan' => 'Aula Utama',
                    'agenda_kegiatan' => 'Seminar Nasional Teknologi Sistem',
                    'tanggal_mulai' => now()->addDays(10)->format('Y-m-d'),
                    'tanggal_selesai' => now()->addDays(10)->format('Y-m-d'),
                ],
            ],
        ]);

        // Terbitkan pasangan dokumen pertama (PP & PIK #1)
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $gedung1 = $pengajuan->fresh()->peminjamanGedung;
        $this->assertNotNull($gedung1);
        $pp1 = Dokumen::findOrFail($gedung1->dokumen_pengantar_id);
        $pik1 = Dokumen::findOrFail($gedung1->dokumen_izin_id);

        // Batalkan PP #1 -> PP #1 & PIK #1 dibatalkan, tiket kembali sebagai Perlu Revisi
        $this->actingAs($this->adminFakultas)
            ->post(route('dokumen.batalkan', $pp1->id), [
                'alasan_pembatalan' => 'Perlu penyesuaian jadwal penggunaan gedung.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusDokumen::Dibatalkan, $pp1->fresh()->status);
        $this->assertSame(StatusDokumen::Dibatalkan, $pik1->fresh()->status);
        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->fresh()->status);

        // Pemohon mengirim ulang revisi -> tiket kembali berstatus Diajukan (siap diverifikasi kembali)
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.pengajuan.kirim-revisi', $pengajuan->id))
            ->assertSessionHasNoErrors();
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->fresh()->status);

        // Setujui ulang -> terbit pasangan dokumen kedua (PP & PIK #2) yang sah
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.setujui', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $gedung2 = $pengajuan->fresh()->peminjamanGedung;
        $pp2 = Dokumen::findOrFail($gedung2->dokumen_pengantar_id);
        $pik2 = Dokumen::findOrFail($gedung2->dokumen_izin_id);

        $this->assertNotSame($pp1->id, $pp2->id);
        $this->assertNotSame($pik1->id, $pik2->id);
        $this->assertSame(StatusDokumen::Sah, $pp2->status);
        $this->assertSame(StatusDokumen::Sah, $pik2->status);
        $this->assertSame(StatusPengajuan::Diterbitkan, $pengajuan->fresh()->status);
    }

    public function test_pembatalan_disposisi_sarpras_ruangan_dan_inventaris_dikembalikan_ke_antrean(): void
    {
        $ruangan = Ruangan::factory()->create(['nama' => 'Ruang Seminar C1', 'aktif' => true]);
        $kategori = KategoriInventaris::factory()->create(['nama' => 'Multimedia']);
        $barang = Inventaris::factory()->create([
            'kategori_id' => $kategori->id,
            'ruangan_id' => $ruangan->id,
            'nama' => 'Proyektor DLP',
            'kode' => 'INV-VERIF-01',
            'total' => 5,
            'tersedia' => 5,
        ]);

        $tanggalUji = now('Asia/Makassar')->addDays(2)->next('Wednesday')->toDateString();

        // A. Disposisi Peminjaman Ruangan
        $ruanganService = app(PeminjamanRuanganService::class);
        $pRuangan = $ruanganService->ajukan($this->mahasiswa, [
            'ruangan_id' => $ruangan->id,
            'tanggal_pinjam' => $tanggalUji,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'keperluan' => 'Sidang Proposal Uji Coba',
        ]);

        $ruanganService->setujui($pRuangan, $this->adminFakultas);
        $dokRuangan1 = Dokumen::findOrFail($pRuangan->fresh()->dokumen_id);
        $this->assertSame(StatusDokumen::Sah, $dokRuangan1->status);

        $this->actingAs($this->adminFakultas)
            ->post(route('dokumen.batalkan', $dokRuangan1->id), [
                'alasan_pembatalan' => 'Ruang disesuaikan ulang oleh tata usaha.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusDokumen::Dibatalkan, $dokRuangan1->fresh()->status);
        $this->assertSame(StatusPeminjamanRuangan::Diajukan, $pRuangan->fresh()->status);
        $this->assertNull($pRuangan->fresh()->dokumen_id);

        // Setujui ulang -> terbit disposisi #2 dengan nomor urut berikutnya tanpa bentrok unique nomor_surat
        $ruanganService->setujui($pRuangan->fresh(), $this->adminFakultas);
        $dokRuangan2 = Dokumen::findOrFail($pRuangan->fresh()->dokumen_id);
        $this->assertSame(StatusDokumen::Sah, $dokRuangan2->status);
        $this->assertNotSame($dokRuangan1->id, $dokRuangan2->id);
        $this->assertSame($dokRuangan1->nomor_urut + 1, $dokRuangan2->nomor_urut);
        $this->assertStringContainsString('/UTS/FRS/DISP/', $dokRuangan2->nomor_surat);

        // B. Disposisi Peminjaman Inventaris (termasuk pemulihan & realokasi stok)
        $inventarisService = app(PeminjamanInventarisService::class);
        $pInv = $this->ajukanInventarisDenganSelfie($this->mahasiswa, [
            'tanggal_pinjam' => $tanggalUji,
            'rencana_kembali' => now('Asia/Makassar')->parse($tanggalUji)->addDays(2)->toDateString(),
            'keperluan' => 'Presentasi Karya Mahasiswa',
        ], [
            ['inventaris_id' => $barang->id, 'jumlah' => 2],
        ]);

        $this->tandaiBerkasInventarisSiapDisetujui($pInv, $this->adminFakultas);
        $inventarisService->setujui($pInv->fresh(), $this->adminFakultas);
        $this->assertSame(3, $barang->fresh()->tersedia);
        $dokInv1 = Dokumen::findOrFail($pInv->fresh()->dokumen_id);

        $this->actingAs($this->adminFakultas)
            ->post(route('dokumen.batalkan', $dokInv1->id), [
                'alasan_pembatalan' => 'Koreksi daftar barang sebelum serah terima.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusDokumen::Dibatalkan, $dokInv1->fresh()->status);
        $this->assertSame(3, $barang->fresh()->tersedia);
        $this->assertSame(StatusPeminjamanInventaris::Dipinjam, $pInv->fresh()->status);

        // Pencabutan disposisi saat barang sudah Dipinjam tidak memulihkan stok; permohonan baru dapat disetujui & terbit disposisi #2
        $pInv2 = $this->ajukanInventarisDenganSelfie($this->mahasiswa, [
            'tanggal_pinjam' => $tanggalUji,
            'rencana_kembali' => now('Asia/Makassar')->parse($tanggalUji)->addDays(2)->toDateString(),
            'keperluan' => 'Presentasi Karya Mahasiswa (ulang)',
        ], [
            ['inventaris_id' => $barang->id, 'jumlah' => 2],
        ]);
        $this->tandaiBerkasInventarisSiapDisetujui($pInv2, $this->adminFakultas);
        $inventarisService->setujui($pInv2->fresh(), $this->adminFakultas);
        $this->assertSame(1, $barang->fresh()->tersedia);
        $dokInv2 = Dokumen::findOrFail($pInv2->fresh()->dokumen_id);
        $this->assertSame(StatusDokumen::Sah, $dokInv2->status);
        $this->assertSame($dokInv1->nomor_urut + 1, $dokInv2->nomor_urut);
        $this->assertStringContainsString('/UTS/FRS/DISP/', $dokInv2->nomor_surat);
    }
}
