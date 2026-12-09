<?php

namespace Tests\Feature;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\JabatanDosen;
use App\Models\KategoriInventaris;
use App\Models\Layanan;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\Peran;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PeminjamanInventarisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MenyiapkanSwafotoInventaris;
use Tests\TestCase;

class TahapM47IntegrasiDasborSarprasTest extends TestCase
{
    use MenyiapkanSwafotoInventaris;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranKode::cases() as $peran) {
            Peran::firstOrCreate(
                ['kode' => $peran->value],
                ['nama' => $peran->label()]
            );
        }

        PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
        ]);
    }

    protected function buatUserDenganPeran(PeranKode $peranKode, string $nama = 'Pengguna Uji'): User
    {
        $user = User::factory()->create([
            'nama' => $nama,
            'status_akun' => StatusAkun::Aktif,
        ]);

        $user->tetapkanPeran($peranKode);

        return $user;
    }

    public function test_dasbor_mahasiswa_menampilkan_ringkasan_peminjaman_aktif_dan_peringatan_terlambat(): void
    {
        $mhs = $this->buatUserDenganPeran(PeranKode::Mahasiswa, 'Mahasiswa Sarpras');
        ProfilMahasiswa::factory()->create(['user_id' => $mhs->id]);

        $ruangan = Ruangan::factory()->create(['nama' => 'Lab Software Engineering']);
        PeminjamanRuangan::factory()->create([
            'user_id' => $mhs->id,
            'ruangan_id' => $ruangan->id,
            'status' => StatusPeminjamanRuangan::Disetujui,
            'nomor_peminjaman' => 'PINJAM-RNG-001',
            'tanggal_pinjam' => now()->addDay(),
            'jam_mulai' => '08:00',
            'jam_selesai' => '10:00',
        ]);

        $peminjamanTerlambat = PeminjamanInventaris::factory()->create([
            'user_id' => $mhs->id,
            'status' => StatusPeminjamanInventaris::Terlambat,
            'nomor_peminjaman' => 'PINJAM-INV-TLB',
            'rencana_kembali' => now()->subDay(),
        ]);

        $response = $this->actingAs($mhs)
            ->withSession(['peran_aktif' => 'mahasiswa', 'tampilan_peran' => 'Mahasiswa'])
            ->get('/dasbor/mahasiswa');

        $response->assertStatus(200);
        $response->assertSee('Peringatan: Anda Memiliki');
        $response->assertSee('PINJAM-INV-TLB');
        $response->assertSee('Peminjaman Sarpras');
        $response->assertSee('Peminjaman Aktif');
    }

    public function test_dasbor_dosen_menampilkan_tugas_kepala_lab_untuk_fasilitas_dalam_cakupan(): void
    {
        $dosen = $this->buatUserDenganPeran(PeranKode::Dosen, 'Dosen Kepala Lab');
        $prodi = Prodi::factory()->create(['nama' => 'Teknologi Informasi']);

        JabatanDosen::factory()->kepalaLab()->create([
            'dosen_id' => $dosen->id,
            'prodi_id' => $prodi->id,
            'mulai' => now()->subMonths(2),
            'berakhir' => null,
        ]);

        $lab = Ruangan::factory()->create(['nama' => 'Laboratorium Komputer Jaringan']);
        $lab->prodis()->attach($prodi->id);

        $pemohon = $this->buatUserDenganPeran(PeranKode::Mahasiswa, 'Pemohon Lab');
        PeminjamanRuangan::factory()->create([
            'user_id' => $pemohon->id,
            'ruangan_id' => $lab->id,
            'status' => StatusPeminjamanRuangan::Diajukan,
            'nomor_peminjaman' => 'LAB-REQ-001',
        ]);

        $response = $this->actingAs($dosen)
            ->withSession(['peran_aktif' => 'dosen', 'tampilan_peran' => 'Semua Jabatan'])
            ->get('/dasbor/dosen');

        $response->assertStatus(200);
        $response->assertSee('Tugas Kepala Laboratorium');
        $response->assertSee('Antrean Otorisasi Fasilitas');
        $response->assertSee('Buka Ruang Kerja Lab');
        $response->assertSee(route('dasbor.dosen.laboratorium'));
    }

    public function test_dasbor_admin_fakultas_menampilkan_metrik_sarpras_dan_tautan_antrean(): void
    {
        $admin = $this->buatUserDenganPeran(PeranKode::AdminFakultas, 'Staf Sarpras');

        $ruangan = Ruangan::factory()->create();
        $pemohon = $this->buatUserDenganPeran(PeranKode::Mahasiswa, 'Mahasiswa Sarpras');

        PeminjamanRuangan::factory()->create([
            'user_id' => $pemohon->id,
            'ruangan_id' => $ruangan->id,
            'status' => StatusPeminjamanRuangan::Disetujui,
        ]);

        PeminjamanInventaris::factory()->create([
            'user_id' => $pemohon->id,
            'status' => StatusPeminjamanInventaris::Terlambat,
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['peran_aktif' => 'admin_fakultas', 'tampilan_peran' => 'Admin Fakultas'])
            ->get('/dasbor/admin-fakultas');

        $response->assertStatus(200);
        $response->assertDontSee('Modul Sarpras &amp; Fasilitas', false);
        $response->assertDontSee('Ringkasan Sirkulasi Fasilitas');
        $response->assertSee('Reservasi Ruangan Aktif');
        $response->assertSee('Kelola Antrean Sarpras');
        $response->assertSee('Pemantauan');
        $response->assertSee(route('dasbor.admin-fakultas.sarpras'));
        $response->assertSee(route('dasbor.sarpras.pemantauan'));
    }

    public function test_dasbor_dekan_dan_wakil_dekan_menampilkan_pemantauan_sarpras_fakultas(): void
    {
        $dekan = $this->buatUserDenganPeran(PeranKode::Dekan, 'Dekan FRS');
        $wadek = $this->buatUserDenganPeran(PeranKode::WakilDekan, 'Wakil Dekan FRS');

        $responseDekan = $this->actingAs($dekan)
            ->withSession(['peran_aktif' => 'dekan', 'tampilan_peran' => 'Dekan'])
            ->get('/dasbor/dekan');

        $responseDekan->assertStatus(200);
        $responseDekan->assertSee('Sirkulasi Penggunaan Ruang');
        $responseDekan->assertSee(route('dasbor.sarpras.pemantauan'));

        $responseWadek = $this->actingAs($wadek)
            ->withSession(['peran_aktif' => 'wakil_dekan', 'tampilan_peran' => 'Wakil Dekan'])
            ->get('/dasbor/wakil-dekan');

        $responseWadek->assertStatus(200);
        $responseWadek->assertSee('Sirkulasi Penggunaan Ruang');
        $responseWadek->assertSee(route('dasbor.sarpras.pemantauan'));
    }

    public function test_halaman_layanan_publik_mengarahkan_ke_fitur_peminjaman_ruangan(): void
    {
        $layanan = Layanan::factory()->create([
            'kode' => '14',
            'slug' => 'peminjaman-ruangan',
            'nama' => 'Peminjaman Ruangan & Fasilitas',
            'kelompok' => 'fasilitas',
            'is_active' => true,
        ]);

        // Pengunjung Tamu (Guest)
        $responseGuest = $this->get('/layanan');
        $responseGuest->assertStatus(200);
        $responseGuest->assertSee('Masuk untuk mengajukan');

        // Pengguna Mahasiswa Terautentikasi
        $mhs = $this->buatUserDenganPeran(PeranKode::Mahasiswa, 'Mahasiswa Login');
        $responseAuth = $this->actingAs($mhs)->get('/layanan');
        $responseAuth->assertStatus(200);
        $responseAuth->assertSee(route('dasbor.mahasiswa.peminjaman-ruangan'));
    }

    public function test_skenario_end_to_end_siklus_hidup_penuh_peminjaman_inventaris_sampai_pengembalian_inspeksi(): void
    {
        $pemohon = $this->buatUserDenganPeran(PeranKode::Mahasiswa, 'Pemohon Alur Penuh');
        ProfilMahasiswa::factory()->create(['user_id' => $pemohon->id, 'nim' => '2101010099']);

        $admin = $this->buatUserDenganPeran(PeranKode::AdminFakultas, 'Admin Eksekusi');

        $kategori = KategoriInventaris::factory()->create(['nama' => 'Alat Elektronik Lab']);
        $ruangan = Ruangan::factory()->create(['nama' => 'Ruang Sarpras Dekanat']);

        $barangA = Inventaris::factory()->create([
            'kategori_id' => $kategori->id,
            'ruangan_id' => $ruangan->id,
            'nama' => 'Proyektor Epson HD-1080',
            'kode' => 'INV-PRJ-01',
            'total' => 5,
            'tersedia' => 5,
        ]);

        $barangB = Inventaris::factory()->create([
            'kategori_id' => $kategori->id,
            'ruangan_id' => $ruangan->id,
            'nama' => 'Pointer Laser Wireless',
            'kode' => 'INV-PTR-02',
            'total' => 10,
            'tersedia' => 10,
        ]);

        $inventarisService = app(PeminjamanInventarisService::class);

        // 1. Mahasiswa Mengajukan Peminjaman Inventaris
        $peminjaman = $this->ajukanInventarisDenganSelfie(
            $pemohon,
            [
                'keperluan' => 'Presentasi Tugas Akhir & Seminar Nasional',
                'tanggal_pinjam' => now()->toDateString(),
                'rencana_kembali' => now()->addDays(2)->toDateString(),
                'kontak_darurat' => '081234567890',
            ],
            [
                ['inventaris_id' => $barangA->id, 'jumlah' => 2, 'catatan' => 'Kabel power lengkap'],
                ['inventaris_id' => $barangB->id, 'jumlah' => 1, 'catatan' => 'Baterai terpasang'],
            ]
        );

        $this->assertEquals(StatusPeminjamanInventaris::Diajukan, $peminjaman->status);
        $this->assertEquals(5, $barangA->fresh()->tersedia, 'Stok belum berkurang saat masih diajukan');

        // 2. Admin Fakultas Menyetujui Permohonan -> Lembar Disposisi Ber-QR Terbit Otomatis
        $this->tandaiBerkasInventarisSiapDisetujui($peminjaman, $admin);
        $inventarisService->setujui($peminjaman->fresh(), $admin);
        $peminjaman->refresh();

        $this->assertEquals(StatusPeminjamanInventaris::Dipinjam, $peminjaman->status);
        $this->assertNotNull($peminjaman->dokumen_id);

        $dokumen = Dokumen::find($peminjaman->dokumen_id);
        $this->assertNotNull($dokumen);
        $this->assertEquals(StatusDokumen::Sah, $dokumen->status);
        $this->assertNotNull($dokumen->token_qr);
        $this->assertNotNull($dokumen->hash_sha256);

        // 3. Stok sudah berkurang saat Setujui (gabung serah terima)
        $this->assertEquals(3, $barangA->fresh()->tersedia, 'Stok berkurang sebesar 2 unit');
        $this->assertEquals(9, $barangB->fresh()->tersedia, 'Stok berkurang sebesar 1 unit');

        // 4. Perintah Terjadwal Memeriksa Keterlambatan (Simulasikan Rencana Kembali Lewat Waktu)
        $peminjaman->update([
            'rencana_kembali' => now()->subDay()->toDateString(),
        ]);

        $this->artisan('peminjaman:cek-terlambat')->assertExitCode(0);
        $peminjaman->refresh();

        $this->assertEquals(StatusPeminjamanInventaris::Terlambat, $peminjaman->status);

        // 5. Pemohon Mengembalikan Barang dengan Inspeksi Fisik Bertingkat (Barang A: 1 Layak, 1 Rusak)
        $detailA = $peminjaman->details->where('inventaris_id', $barangA->id)->first();
        $detailB = $peminjaman->details->where('inventaris_id', $barangB->id)->first();

        $this->unggahSwafotoPengembalian($peminjaman);
        $inventarisService->prosesPengembalian(
            $peminjaman,
            $admin,
            [
                [
                    'detail_id' => $detailA->id,
                    'layak' => 1,
                    'rusak' => 1,
                    'hilang' => 0,
                    'catatan' => 'Lensa retak saat pengangkutan',
                ],
                [
                    'detail_id' => $detailB->id,
                    'layak' => 1,
                    'rusak' => 0,
                    'hilang' => 0,
                    'catatan' => 'Baik',
                ],
            ],
            'Pengembalian selesai dengan catatan 1 unit proyektor rusak.'
        );

        $peminjaman->refresh();
        $this->assertEquals(StatusPeminjamanInventaris::SelesaiCatatan, $peminjaman->status);

        // Verifikasi Pemulihan Stok: Hanya barang layak yang menambah stok tersedia
        // Barang A semula sisa 3, kembali layak 1 -> harus menjadi 4 (bukan 5)
        $this->assertEquals(4, $barangA->fresh()->tersedia);
        $this->assertEquals(1, $detailA->fresh()->jumlah_rusak);

        // Barang B semula sisa 9, kembali layak 1 -> harus menjadi 10
        $this->assertEquals(10, $barangB->fresh()->tersedia);
        $this->assertEquals(0, $detailB->fresh()->jumlah_rusak);

        // 6. Verifikasi Publik Lembar Disposisi Ber-QR (UU PDP Proteksi Nama & Kontak)
        $responsePublik = $this->get('/verifikasi/'.$dokumen->token_qr);
        $responsePublik->assertStatus(200);
        $responsePublik->assertSee('DOKUMEN RESMI');
        $responsePublik->assertSee($dokumen->nomor_dokumen);
        // Memastikan nama pemohon disamarkan sesuai privasi UU PDP (bukan teks lengkap "Pemohon Alur Penuh")
        $responsePublik->assertDontSee('Pemohon Alur Penuh');
    }
}
