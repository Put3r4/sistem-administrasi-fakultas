<?php

namespace Tests\Feature;

use App\Enums\JenisBerkas;
use App\Enums\JenisJabatan;
use App\Enums\JenisRuangan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\Berkas;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\KategoriInventaris;
use App\Models\Layanan;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDitolak;
use App\Notifications\PerluRevisi;
use App\Support\PenilaianBerkasPeminjaman;
use Database\Seeders\LayananKatalogSeeder;
use Database\Seeders\PeranSeeder;
use Database\Seeders\ProdiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class PengembalianRevisiTanpaTandaiBerkasTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected Prodi $prodiIf;

    protected Prodi $prodiTm;

    protected User $mahasiswa;

    protected User $adminFakultas;

    protected User $superAdmin;

    protected User $dekan;

    protected User $wakilDekan;

    protected User $dosenBiasa;

    protected User $kalabIf;

    protected User $kalabTm;

    protected Layanan $layanan06;

    protected Layanan $layananTurnitin;

    protected Ruangan $labIf;

    protected Inventaris $proyektorLabIf;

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
        $this->prodiTm = Prodi::where('kode', 'TM')->first()
            ?? Prodi::create(['kode' => 'TM', 'nama' => 'Teknik Mesin', 'jenjang' => 'S1']);

        $this->mahasiswa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->mahasiswa->tetapkanPeran(PeranKode::Mahasiswa);
        ProfilMahasiswa::factory()->create([
            'user_id' => $this->mahasiswa->id,
            'prodi_id' => $this->prodiIf->id,
            'nim' => '2410550199',
            'angkatan' => '2024',
            'no_wa' => '081234560001',
        ]);

        $this->adminFakultas = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->adminFakultas->tetapkanPeran(PeranKode::AdminFakultas);

        $this->superAdmin = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->superAdmin->tetapkanPeran(PeranKode::SuperAdmin);

        $this->dekan = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->dekan->tetapkanPeran(PeranKode::Dekan);

        $this->wakilDekan = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->wakilDekan->tetapkanPeran(PeranKode::WakilDekan);

        $this->dosenBiasa = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->dosenBiasa->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->dosenBiasa->id,
            'nidn' => '0811220010',
            'prodi_id' => $this->prodiIf->id,
            'no_wa' => '081234560010',
        ]);

        $this->kalabIf = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->kalabIf->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->kalabIf->id,
            'nidn' => '0811220011',
            'prodi_id' => $this->prodiIf->id,
            'no_wa' => '081234560011',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->kalabIf->id,
            'prodi_id' => $this->prodiIf->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Lab Komputasi IF',
            'mulai' => now()->subMonths(6)->toDateString(),
            'berakhir' => null,
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        $this->kalabTm = User::factory()->create(['status_akun' => StatusAkun::Aktif]);
        $this->kalabTm->tetapkanPeran(PeranKode::Dosen);
        ProfilDosen::create([
            'user_id' => $this->kalabTm->id,
            'nidn' => '0811220012',
            'prodi_id' => $this->prodiTm->id,
            'no_wa' => '081234560012',
        ]);
        JabatanDosen::create([
            'dosen_id' => $this->kalabTm->id,
            'prodi_id' => $this->prodiTm->id,
            'jenis' => JenisJabatan::KepalaLab,
            'nama_lab' => 'Lab Mesin TM',
            'mulai' => now()->subMonths(6)->toDateString(),
            'berakhir' => null,
            'ditetapkan_oleh' => $this->superAdmin->id,
        ]);

        $this->layanan06 = Layanan::where('kode', '06')->firstOrFail();
        $this->layananTurnitin = Layanan::where('kode', '13')->firstOrFail();
        $this->layananTurnitin->update(['is_active' => true]);

        $this->labIf = Ruangan::create([
            'nama' => 'Laboratorium Komputasi IF',
            'jenis' => JenisRuangan::Laboratorium,
            'keterangan' => 'Lab khusus Informatika',
            'aktif' => true,
        ]);
        $this->labIf->prodis()->sync([$this->prodiIf->id]);

        $kategori = KategoriInventaris::first() ?? KategoriInventaris::create(['nama' => 'Multimedia']);
        $this->proyektorLabIf = Inventaris::create([
            'kode' => 'INV-IF-REV-01',
            'nama' => 'Proyektor Lab IF',
            'kategori_id' => $kategori->id,
            'ruangan_id' => $this->labIf->id,
            'total' => 5,
            'tersedia' => 5,
            'aktif' => true,
        ]);
    }

    /**
     * @return array{pengajuan: Pengajuan, payload: array<string, mixed>}
     */
    protected function buatPengajuanLayanan06Diajukan(): array
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layanan06->id,
            'status' => StatusPengajuan::Draf,
        ]);

        $syaratProposal = $this->layanan06->persyaratan()
            ->where('kode_slot', 'proposal_penelitian')
            ->firstOrFail();

        $this->actingAs($this->mahasiswa)->post(route('berkas.unggah', [
            'persyaratan' => $syaratProposal->id,
            'pengajuan' => $pengajuan->id,
        ]), [
            'berkas' => UploadedFile::fake()->create('proposal_v1.pdf', 300, 'application/pdf'),
        ]);

        $payload = [
            'judul_penelitian' => 'Sistem Informasi Fakultas Berbasis Web',
            'rincian_data' => 'Kebutuhan data penelitian tugas akhir',
            'pembimbing_1_id' => $this->dosenBiasa->id,
            'nama_instansi' => 'PT Maju Bersama',
            'jabatan_tujuan' => 'Pimpinan',
            'alamat_instansi' => 'Jl. Raya Sumbawa No. 10',
            'tanggal_mulai' => now()->addDays(5)->format('Y-m-d'),
            'tanggal_selesai' => now()->addDays(30)->format('Y-m-d'),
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

    protected function verifikatorDariKode(string $kode): User
    {
        return match ($kode) {
            'admin_fakultas' => $this->adminFakultas,
            'super_admin' => $this->superAdmin,
            'dekan' => $this->dekan,
            'wakil_dekan' => $this->wakilDekan,
            default => $this->adminFakultas,
        };
    }

    #[TestWith(['admin_fakultas'])]
    #[TestWith(['super_admin'])]
    #[TestWith(['dekan'])]
    #[TestWith(['wakil_dekan'])]
    public function test_semua_verifikator_fakultas_dapat_mengembalikan_pengajuan_revisi_tanpa_menandai_berkas(string $kodePeran): void
    {
        ['pengajuan' => $pengajuan] = $this->buatPengajuanLayanan06Diajukan();
        $verifikator = $this->verifikatorDariKode($kodePeran);
        $catatanRevisi = 'Mohon perbaiki nama instansi tujuan dan tanggal mulai penelitian pada formulir.';

        $response = $this->actingAs($verifikator)
            ->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), [
                'alasan_penolakan' => $catatanRevisi,
            ]);

        $response->assertRedirect(route('dasbor.admin-fakultas.antrean.index'));
        $response->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->status);
        $this->assertSame($catatanRevisi, $pengajuan->alasan_penolakan);
        $this->assertDatabaseMissing('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'status' => StatusPersyaratan::Ditolak->value,
        ]);
        $this->assertDatabaseHas('linimasa_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'status_ke' => StatusPengajuan::PerluRevisi->value,
            'pelaku_id' => $verifikator->id,
            'peran_pelaku' => $kodePeran,
            'aksi' => 'Permintaan Revisi',
            'catatan' => $catatanRevisi,
        ]);

        Notification::assertSentTo($this->mahasiswa, PerluRevisi::class);
    }

    public function test_pengembalian_ulang_pengajuan_berkali_kali_tanpa_menandai_berkas_dan_pemohon_revisi_isian(): void
    {
        ['pengajuan' => $pengajuan, 'payload' => $payload] = $this->buatPengajuanLayanan06Diajukan();

        // Putaran 1: Admin mengembalikan tanpa menandai berkas lewat endpoint revisi
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.revisi', $pengajuan->id), [
                'alasan_revisi' => 'Perbaiki nama instansi agar sesuai kop resmi.',
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->fresh()->status);

        // Pemohon memperbaiki data formulir saja tanpa mengunggah ulang berkas
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.ajukan.kirim', [
                'layanan' => $this->layanan06->slug,
                'pengajuan' => $pengajuan->id,
            ]), array_merge($payload, [
                'nama_instansi' => 'PT Maju Bersama Nusantara',
            ]))
            ->assertRedirect(route('dasbor.mahasiswa.pengajuan.show', $pengajuan->id))
            ->assertSessionHasNoErrors();

        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->fresh()->status);

        // Putaran 2: Dekan mengembalikan ulang lagi tanpa menandai berkas lewat endpoint tolak
        $catatanPutaran2 = 'Rentang tanggal penelitian perlu disesuaikan dengan kalender akademik.';
        $this->actingAs($this->dekan)
            ->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), [
                'alasan_penolakan' => $catatanPutaran2,
            ])
            ->assertRedirect(route('dasbor.admin-fakultas.antrean.index'))
            ->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->status);
        $this->assertSame($catatanPutaran2, $pengajuan->alasan_penolakan);
        $this->assertSame('PT Maju Bersama Nusantara', $pengajuan->snapshot_data['data_form']['nama_instansi']);
    }

    public function test_pengajuan_turnitin_tahap_diproses_dapat_dikembalikan_tanpa_menandai_berkas(): void
    {
        $pengajuan = Pengajuan::create([
            'user_id' => $this->mahasiswa->id,
            'layanan_id' => $this->layananTurnitin->id,
            'status' => StatusPengajuan::Disetujui,
            'langkah_saat_ini' => 'uji_turnitin',
            'nomor_tiket' => 'FRS-2026-TRN-REV01',
            'snapshot_data' => [
                'pemohon' => ['nama' => $this->mahasiswa->name, 'nim' => '2410550199', 'prodi' => 'Informatika'],
                'data_form' => ['judul_skripsi' => 'Analisis Data Sistem Akademik'],
            ],
        ]);

        $alasan = 'Judul skripsi pada formulir tidak sesuai dengan judul yang disetujui prodi.';

        $response = $this->actingAs($this->wakilDekan)
            ->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), [
                'alasan_penolakan' => $alasan,
            ]);

        $response->assertRedirect(route('dasbor.admin-fakultas.antrean.index'));
        $response->assertSessionHasNoErrors();

        $pengajuan->refresh();
        $this->assertSame(StatusPengajuan::PerluRevisi, $pengajuan->status);
        $this->assertSame('verifikasi_admin', $pengajuan->langkah_saat_ini);
        $this->assertSame($alasan, $pengajuan->alasan_penolakan);
    }

    public function test_mengembalikan_pengajuan_tanpa_tanda_berkas_dan_tanpa_catatan_tetap_ditolak_validasi(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatPengajuanLayanan06Diajukan();

        $response = $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), [
                'alasan_penolakan' => '',
            ]);

        $response->assertSessionHasErrors([
            'alasan_penolakan' => 'Catatan revisi wajib diisi jika tidak ada berkas yang ditandai Revisi Berkas.',
        ]);
        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->fresh()->status);
        Notification::assertNotSentTo($this->mahasiswa, PerluRevisi::class);
    }

    #[TestWith(['dekan'])]
    #[TestWith(['wakil_dekan'])]
    public function test_pimpinan_fakultas_yang_berhak_verifikasi_juga_dapat_menilai_berkas_secara_opsional(string $kodePeran): void
    {
        ['pengajuan' => $pengajuan] = $this->buatPengajuanLayanan06Diajukan();
        $syaratProposal = $this->layanan06->persyaratan()
            ->where('kode_slot', 'proposal_penelitian')
            ->firstOrFail();
        $verifikator = $this->verifikatorDariKode($kodePeran);

        $response = $this->actingAs($verifikator)
            ->post(route('dasbor.admin-fakultas.antrean.nilai', [
                'pengajuan' => $pengajuan->id,
                'persyaratan' => $syaratProposal->id,
            ]), [
                'status' => 'Ditolak',
                'catatan_revisi' => 'Lampiran proposal belum terbaca jelas.',
            ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('status_persyaratan_pengajuan', [
            'pengajuan_id' => $pengajuan->id,
            'persyaratan_id' => $syaratProposal->id,
            'status' => StatusPersyaratan::Ditolak->value,
            'catatan_revisi' => 'Lampiran proposal belum terbaca jelas.',
            'diverifikasi_oleh' => $verifikator->id,
        ]);
    }

    public function test_pengguna_tanpa_hak_verifikasi_ditolak_403_saat_mengembalikan_pengajuan_revisi(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatPengajuanLayanan06Diajukan();

        foreach ([$this->mahasiswa, $this->dosenBiasa] as $bukanVerifikator) {
            $this->actingAs($bukanVerifikator)
                ->post(route('dasbor.admin-fakultas.antrean.tolak', $pengajuan->id), [
                    'alasan_penolakan' => 'Mencoba mengembalikan tanpa hak akses.',
                ])
                ->assertForbidden();

            $this->actingAs($bukanVerifikator)
                ->post(route('dasbor.admin-fakultas.antrean.revisi', $pengajuan->id), [
                    'alasan_revisi' => 'Mencoba meminta revisi tanpa hak akses.',
                ])
                ->assertForbidden();
        }

        $this->assertSame(StatusPengajuan::Diajukan, $pengajuan->fresh()->status);
    }

    public function test_halaman_detail_antrean_tidak_mewajibkan_penandaan_berkas_di_modal_revisi(): void
    {
        ['pengajuan' => $pengajuan] = $this->buatPengajuanLayanan06Diajukan();

        $response = $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.admin-fakultas.antrean.show', $pengajuan->id));

        $response->assertOk();
        $response->assertDontSee('Tandai minimal satu');
        $response->assertDontSee('Belum ada berkas bertanda Revisi');
        $response->assertSee('Anda tetap dapat mengembalikan pengajuan ini dengan mengisi catatan revisi di bawah');
    }

    public function test_verifikator_peminjaman_ruangan_dapat_mengembalikan_revisi_tanpa_menandai_berkas_meski_ada_lampiran(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(5)->toDateString();
        $suratPengantar = Berkas::factory()->create([
            'jenis' => JenisBerkas::Pengajuan,
            'diunggah_oleh' => $this->mahasiswa->id,
            'nama_asli' => 'surat_pengantar_ormawa.pdf',
        ]);

        $peminjaman = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-REV-0001',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->labIf->id,
            'tanggal_pinjam' => $tanggal,
            'jam_mulai' => '09:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Workshop Himpunan',
            'nama_organisasi' => 'HIMA IF',
            'surat_pengantar_berkas_id' => $suratPengantar->id,
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        // Putaran 1: Kepala Lab dalam cakupan mengembalikan tanpa menandai surat_pengantar sebagai revisi
        $catatan1 = 'Jadwal bentrok dengan praktikum wajib; silakan ajukan di slot sore.';
        $this->actingAs($this->kalabIf)
            ->post(route('dasbor.dosen.laboratorium.ruangan.tolak', $peminjaman), [
                'alasan_penolakan' => $catatan1,
            ])
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::PerluRevisi, $peminjaman->status);
        $this->assertSame($catatan1, $peminjaman->alasan_penolakan);
        $this->assertSame(
            PenilaianBerkasPeminjaman::STATUS_TETAP,
            $peminjaman->penilaian_berkas['surat_pengantar']['status'] ?? null
        );
        Notification::assertSentTo($this->mahasiswa, PeminjamanDitolak::class);

        // Pemohon kirim ulang tanpa mengganti surat pengantar
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.kirim-ulang', $peminjaman))
            ->assertSessionHasNoErrors();
        $this->assertSame(StatusPeminjamanRuangan::Diajukan, $peminjaman->fresh()->status);

        // Putaran 2: Admin Fakultas mengembalikan ulang lagi tanpa menandai berkas lewat rute minta-revisi
        $catatan2 = 'Mohon lengkapi rincian jumlah peserta pada keperluan kegiatan.';
        $this->actingAs($this->adminFakultas)
            ->post(route('dasbor.admin-fakultas.sarpras.ruangan.minta-revisi', $peminjaman), [
                'alasan_penolakan' => $catatan2,
            ])
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanRuangan::PerluRevisi, $peminjaman->status);
        $this->assertSame($catatan2, $peminjaman->alasan_penolakan);
        $this->assertSame(
            PenilaianBerkasPeminjaman::STATUS_TETAP,
            $peminjaman->penilaian_berkas['surat_pengantar']['status'] ?? null
        );

        // Halaman pemantauan ruangan (saat Diajukan) tidak lagi mewajibkan penandaan berkas
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-ruangan.kirim-ulang', $peminjaman))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->adminFakultas)
            ->get(route('dasbor.sarpras.pemantauan.ruangan', $peminjaman))
            ->assertOk()
            ->assertDontSee('Wajib menandai minimal satu berkas')
            ->assertSee('Tidak ada berkas yang ditandai Revisi Berkas.');
    }

    public function test_verifikator_peminjaman_inventaris_dapat_mengembalikan_revisi_tanpa_menandai_berkas_meski_ada_swafoto_dan_surat(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(6)->toDateString();
        $suratPengantar = Berkas::factory()->create([
            'jenis' => JenisBerkas::Pengajuan,
            'diunggah_oleh' => $this->mahasiswa->id,
            'nama_asli' => 'surat_inventaris.pdf',
        ]);

        $peminjaman = $this->ajukanInventarisDenganSelfie(
            $this->mahasiswa,
            [
                'tanggal_pinjam' => $tanggal,
                'rencana_kembali' => $tanggal,
                'keperluan' => 'Pelatihan Lab',
                'nama_organisasi' => 'HIMA IF',
                'surat_pengantar_berkas_id' => $suratPengantar->id,
            ],
            [['inventaris_id' => $this->proyektorLabIf->id, 'jumlah' => 2]]
        );

        // Putaran 1: Kepala Lab dalam cakupan mengembalikan tanpa menandai berkas apapun
        $catatan1 = 'Jumlah unit proyektor dibatasi maksimal 1 unit untuk kegiatan himpunan.';
        $this->actingAs($this->kalabIf)
            ->post(route('dasbor.dosen.laboratorium.inventaris.tolak', $peminjaman), [
                'alasan_penolakan' => $catatan1,
            ])
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanInventaris::PerluRevisi, $peminjaman->status);
        $this->assertSame($catatan1, $peminjaman->alasan_penolakan);
        $this->assertSame(5, $this->proyektorLabIf->fresh()->tersedia);
        $this->assertSame(
            PenilaianBerkasPeminjaman::STATUS_TETAP,
            $peminjaman->penilaian_berkas['surat_pengantar']['status'] ?? null
        );
        $this->assertSame(
            PenilaianBerkasPeminjaman::STATUS_TETAP,
            $peminjaman->penilaian_berkas['selfie_mulai']['status'] ?? null
        );
        Notification::assertSentTo($this->mahasiswa, PeminjamanDitolak::class);

        // Pemohon kirim ulang
        $this->actingAs($this->mahasiswa)
            ->post(route('dasbor.mahasiswa.peminjaman-inventaris.kirim-ulang', $peminjaman))
            ->assertSessionHasNoErrors();

        // Putaran 2: Super Admin mengembalikan ulang tanpa menandai berkas
        $catatan2 = 'Perjelas lokasi penggunaan perangkat di kolom keperluan.';
        $this->actingAs($this->superAdmin)
            ->post(route('dasbor.admin-fakultas.sarpras.inventaris.minta-revisi', $peminjaman), [
                'alasan_penolakan' => $catatan2,
            ])
            ->assertSessionHasNoErrors();

        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanInventaris::PerluRevisi, $peminjaman->status);
        $this->assertSame($catatan2, $peminjaman->alasan_penolakan);
    }

    public function test_pengguna_tanpa_hak_verifikasi_sarpras_tetap_ditolak_403_saat_mengembalikan_peminjaman(): void
    {
        $tanggal = now('Asia/Makassar')->addDays(7)->toDateString();

        $pinjamRuangan = PeminjamanRuangan::create([
            'nomor_peminjaman' => 'PINJAM-R-AUTH-0001',
            'user_id' => $this->mahasiswa->id,
            'ruangan_id' => $this->labIf->id,
            'tanggal_pinjam' => $tanggal,
            'jam_mulai' => '13:00:00',
            'jam_selesai' => '15:00:00',
            'durasi_menit' => 120,
            'keperluan' => 'Uji Otorisasi',
            'status' => StatusPeminjamanRuangan::Diajukan,
        ]);

        $pinjamInventaris = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-AUTH-0001',
            'user_id' => $this->mahasiswa->id,
            'tanggal_pinjam' => $tanggal,
            'rencana_kembali' => $tanggal,
            'keperluan' => 'Uji Otorisasi Inv',
            'status' => StatusPeminjamanInventaris::Diajukan,
            'selfie_mulai_berkas_id' => $this->buatBerkasSwafoto($this->mahasiswa)->id,
        ]);
        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $pinjamInventaris->id,
            'inventaris_id' => $this->proyektorLabIf->id,
            'jumlah_pinjam' => 1,
            'kondisi_awal' => 'Baik',
        ]);

        // Dekan, Wakil Dekan, Kalab di luar cakupan (TM), dan Mahasiswa ditolak 403
        foreach ([$this->dekan, $this->wakilDekan, $this->kalabTm, $this->mahasiswa] as $pengguna) {
            $this->actingAs($pengguna)
                ->post(route('dasbor.admin-fakultas.sarpras.ruangan.tolak', $pinjamRuangan), [
                    'alasan_penolakan' => 'Upaya tanpa hak akses ruangan.',
                ])
                ->assertForbidden();

            $this->actingAs($pengguna)
                ->post(route('dasbor.admin-fakultas.sarpras.inventaris.tolak', $pinjamInventaris), [
                    'alasan_penolakan' => 'Upaya tanpa hak akses inventaris.',
                ])
                ->assertForbidden();
        }

        // Kalab di luar cakupan (TM) pada rute laboratorium juga ditolak 403
        $this->actingAs($this->kalabTm)
            ->post(route('dasbor.dosen.laboratorium.ruangan.tolak', $pinjamRuangan), [
                'alasan_penolakan' => 'Upaya kalab luar cakupan.',
            ])
            ->assertForbidden();

        $this->actingAs($this->kalabTm)
            ->post(route('dasbor.dosen.laboratorium.inventaris.tolak', $pinjamInventaris), [
                'alasan_penolakan' => 'Upaya kalab luar cakupan.',
            ])
            ->assertForbidden();

        $this->assertSame(StatusPeminjamanRuangan::Diajukan, $pinjamRuangan->fresh()->status);
        $this->assertSame(StatusPeminjamanInventaris::Diajukan, $pinjamInventaris->fresh()->status);
    }
}
