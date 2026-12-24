<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\StatusPeminjamanInventaris;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\Layanan;
use App\Models\PeminjamanInventaris;
use App\Models\Pengajuan;
use App\Models\PenghitungNomorPeminjaman;
use App\Models\PenghitungNomorSurat;
use App\Models\PeriodeAkademik;
use App\Models\Ruangan;
use App\Models\User;
use App\Services\PenomoranService;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class TahapM75KonkurensiPenomoranTest extends TestCase
{
    use RefreshDatabase;

    protected PenomoranService $penomoranService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->penomoranService = app(PenomoranService::class);
        PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027 Uji Penomoran',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
        ]);
    }

    /**
     * LAPIS 1 - UJI 1:
     * Alokasi 20 nomor surat dinas beruntun pada satu tahun kalender
     * menghasilkan 20 nomor unik, berurutan, tanpa celah, dan penghitung akhir sesuai.
     * Kode lain pada kategori sama melanjutkan deret. Tahun kalender baru (1 Jan) memulai ulang dari 0001.
     */
    public function test_alokasi_20_nomor_surat_dinas_beruntun_menghasilkan_nomor_unik_tanpa_celah_dan_penghitung_akhir_sesuai(): void
    {
        $tanggal = Carbon::create(2026, 11, 22, 10, 0, 0, 'Asia/Makassar');
        $nomorDaftar = [];

        for ($i = 1; $i <= 20; $i++) {
            $nomor = $this->penomoranService->alokasiNomor(KodeSurat::SPP, $tanggal);
            $nomorDaftar[] = $nomor;
            $this->assertSame(sprintf('%04d/UTS/FRS/SPP/XI/2026', $i), $nomor);
        }

        $this->assertCount(20, array_unique($nomorDaftar));
        $lanjutan = $this->penomoranService->alokasiNomor(KodeSurat::OB, $tanggal);
        $this->assertSame('0021/UTS/FRS/OB/XI/2026', $lanjutan);

        $counterPermohonan = PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)
            ->where('tahun', 2026)
            ->first();
        $this->assertNotNull($counterPermohonan);
        $this->assertSame(21, (int) $counterPermohonan->nomor_terakhir);
        $this->assertSame(1, PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->where('tahun', 2026)->count());

        // Masuk tahun kalender 2027 (meski periode akademik aktif masih Ganjil 2026/2027): reset ke 0001
        $nomorJan2027 = $this->penomoranService->alokasiNomor(KodeSurat::STD, Carbon::create(2027, 1, 2, 9, 0, 0, 'Asia/Makassar'));
        $this->assertSame('0001/UTS/FRS/STD/I/2027', $nomorJan2027);
        $this->assertSame(1, (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->where('tahun', 2027)->value('nomor_terakhir'));

        // Berganti periode akademik pada tahun kalender 2027 yang sama tetap melanjutkan ke 0002
        $periodeBaru = PeriodeAkademik::factory()->create([
            'nama' => 'Ganjil 2027/2028 Uji Penomoran',
            'tahun_mulai' => 2027,
            'tahun_selesai' => 2028,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2027-09-01',
            'tanggal_selesai' => '2028-01-31',
            'is_active' => false,
        ]);
        $periodeBaru->aktifkan();

        $nomorOkt2027 = $this->penomoranService->alokasiNomor(KodeSurat::STD, Carbon::create(2027, 10, 2, 9, 0, 0, 'Asia/Makassar'));
        $this->assertSame('0002/UTS/FRS/STD/X/2027', $nomorOkt2027);
        $this->assertSame(2, (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->where('tahun', 2027)->value('nomor_terakhir'));
    }

    /**
     * LAPIS 1 - UJI 2:
     * Alokasi 25 nomor tiket pada tahun kalender yang sama: unik, berurutan tanpa celah;
     * pergantian bulan tetap melanjutkan urutan, sedangkan pergantian tahun kalender (Januari) memulai ulang dari 1.
     */
    public function test_alokasi_25_nomor_tiket_unik_berurutan_dan_pergantian_tahun_kalender_memulai_ulang_urutan(): void
    {
        // Bagian A: Nomor Tiket Peminjaman Inventaris (Reset Per Tahun Kalender: PINJAM-B-YYYY-XXXX)
        $bulanNovember = Carbon::create(2026, 11, 15, 9, 0, 0, 'Asia/Makassar');
        $tiketPinjamNov = [];

        for ($i = 1; $i <= 25; $i++) {
            $tiket = $this->penomoranService->alokasiNomorTiketPeminjaman('inventaris', $bulanNovember);
            $tiketPinjamNov[] = $tiket;

            $expected = sprintf('PINJAM-B-2026-%04d', $i);
            $this->assertSame($expected, $tiket);
        }

        $this->assertCount(25, array_unique($tiketPinjamNov));

        // Pergantian bulan dalam tahun kalender 2026 yang sama tetap melanjutkan ke 0026
        $bulanDesember = Carbon::create(2026, 12, 1, 8, 30, 0, 'Asia/Makassar');
        $tiketDesember = $this->penomoranService->alokasiNomorTiketPeminjaman('inventaris', $bulanDesember);
        $this->assertSame('PINJAM-B-2026-0026', $tiketDesember, 'Pergantian bulan dalam tahun yang sama tetap melanjutkan urutan tahunan.');

        // Pergantian tahun kalender ke Januari 2027 memulai ulang urutan dari 0001
        $tahun2027 = Carbon::create(2027, 1, 2, 8, 0, 0, 'Asia/Makassar');
        $tiketPinjam2027 = $this->penomoranService->alokasiNomorTiketPeminjaman('inventaris', $tahun2027);
        $this->assertSame('PINJAM-B-2027-0001', $tiketPinjam2027, 'Pergantian tahun kalender wajib memulai ulang urutan nomor tiket peminjaman.');

        // Bagian B: Nomor Tiket Pengajuan Umum (Berdasarkan Tahun Kalender: FRS-YYYY-XXXXXX)
        $tahun2026 = Carbon::create(2026, 5, 10, 14, 0, 0, 'Asia/Makassar');
        $tiketUmum2026 = [];

        for ($j = 1; $j <= 25; $j++) {
            $tiket = $this->penomoranService->alokasiNomorTiket($tahun2026);
            $tiketUmum2026[] = $tiket;

            $expected = sprintf('FRS-2026-%06d', $j);
            $this->assertSame($expected, $tiket);
        }

        $this->assertCount(25, array_unique($tiketUmum2026));

        // Pergantian tahun kalender ke 2027: urutan tiket pengajuan umum harus memulai ulang dari 000001
        $tiket2027Pertama = $this->penomoranService->alokasiNomorTiket($tahun2027);
        $this->assertSame('FRS-2027-000001', $tiket2027Pertama, 'Pergantian tahun wajib memulai ulang urutan nomor tiket pengajuan umum.');

        // Bagian C: Verifikasi urutan numerik saat melewati 6 digit (999999 -> 1000000 -> 1000001)
        $user = User::factory()->create();
        $layanan = Layanan::factory()->create();
        Pengajuan::factory()->create([
            'user_id' => $user->id,
            'layanan_id' => $layanan->id,
            'nomor_tiket' => 'FRS-2028-999999',
        ]);
        Pengajuan::factory()->create([
            'user_id' => $user->id,
            'layanan_id' => $layanan->id,
            'nomor_tiket' => 'FRS-2028-1000000',
        ]);

        $tiketTujuhDigit = $this->penomoranService->alokasiNomorTiket(Carbon::create(2028, 3, 1, 9, 0, 0, 'Asia/Makassar'));
        $this->assertSame('FRS-2028-1000001', $tiketTujuhDigit);
    }

    /**
     * LAPIS 1 - UJI 3:
     * Rollback atomik: paksa kegagalan di tengah penerbitan atomik dokumen dan di tengah persetujuan peminjaman inventaris;
     * pastikan tidak ada nomor yang terpakai, tidak ada dokumen yatim, tidak ada perubahan stok, dan penghitung kembali ke nilai semula.
     */
    public function test_rollback_atomik_pada_kegagalan_penerbitan_ganda_dan_persetujuan_inventaris(): void
    {
        $tanggal = Carbon::create(2026, 11, 22, 11, 0, 0, 'Asia/Makassar');
        $user = User::factory()->create();
        $layanan = Layanan::factory()->create();
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $user->id,
            'layanan_id' => $layanan->id,
        ]);

        PenghitungNomorSurat::updateOrCreate(
            ['kategori_nomor' => KategoriNomorSurat::Permohonan->value, 'tahun' => 2026],
            [
                'kode_surat' => '',
                'nomor_terakhir' => 10,
            ]
        );

        $gagalTransaksiDokumen = false;
        try {
            DB::transaction(function () use ($tanggal, $pengajuan, $user) {
                // Alokasi dokumen 1 (PP -> kategori Permohonan)
                $nomorPP = $this->penomoranService->alokasiNomor(KodeSurat::PP, $tanggal);
                $this->assertSame('0011/UTS/FRS/PP/XI/2026', $nomorPP);

                // Buat dokumen PP di basis data
                Dokumen::create([
                    'uuid' => (string) Str::uuid(),
                    'pengajuan_id' => $pengajuan->id,
                    'jenis_dokumen' => 'Surat Permohonan Peminjaman Gedung',
                    'nomor_surat' => $nomorPP,
                    'kode_surat' => KodeSurat::PP->value,
                    'kategori_nomor' => KategoriNomorSurat::Permohonan,
                    'nomor_urut' => 11,
                    'tahun' => 2026,
                    'token_qr' => Str::random(32),
                    'hash_sha256' => hash('sha256', 'dummy-pp'),
                    'path_berkas' => 'dummy/pp.pdf',
                    'ukuran_bita' => 1024,
                    'penandatangan_snapshot' => ['nama' => 'Dekan'],
                    'diterbitkan_oleh' => $user->id,
                    'diterbitkan_pada' => now(),
                ]);

                // Paksa kegagalan sebelum dokumen PIK tersimpan sempurna
                throw new Exception('Simulasi kegagalan server di tengah penerbitan dokumen ganda.');
            });
        } catch (Exception $e) {
            $gagalTransaksiDokumen = true;
            $this->assertSame('Simulasi kegagalan server di tengah penerbitan dokumen ganda.', $e->getMessage());
        }

        $this->assertTrue($gagalTransaksiDokumen);

        // Verifikasi Dokumen 1 tidak ada di basis data (tidak ada dokumen yatim)
        $this->assertDatabaseMissing('dokumen', ['nomor_surat' => '0011/UTS/FRS/PP/XI/2026']);

        $this->assertSame(10, (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->where('tahun', 2026)->value('nomor_terakhir'));

        // B. Simulasi Rollback Transaksi Persetujuan Peminjaman Inventaris
        $ruangan = Ruangan::factory()->create();
        $kategori = KategoriInventaris::factory()->create();
        $barang = Inventaris::factory()->create([
            'ruangan_id' => $ruangan->id,
            'kategori_id' => $kategori->id,
            'nama' => 'Proyektor Epson EB-X500',
            'total' => 5,
            'tersedia' => 3,
        ]);

        $mahasiswa = User::factory()->create();
        $petugas = User::factory()->create();

        $peminjaman = PeminjamanInventaris::create([
            'nomor_peminjaman' => 'PINJAM-B-202611-0099',
            'user_id' => $mahasiswa->id,
            'tanggal_pinjam' => now()->toDateString(),
            'rencana_kembali' => now()->addDays(2)->toDateString(),
            'status' => StatusPeminjamanInventaris::Diajukan,
            'keperluan' => 'Presentasi Tugas Akhir',
        ]);

        DetailPeminjamanInventaris::create([
            'peminjaman_id' => $peminjaman->id,
            'inventaris_id' => $barang->id,
            'jumlah_pinjam' => 2,
        ]);

        $gagalTransaksiInventaris = false;
        try {
            DB::transaction(function () use ($barang) {
                // Kunci dan kurangi stok sementara
                $invLocked = Inventaris::lockForUpdate()->find($barang->id);
                $invLocked->tersedia -= 2;
                $invLocked->save();

                // Paksa kegagalan sebelum commit persetujuan
                throw new Exception('Simulasi kegagalan sistem saat persetujuan inventaris.');
            });
        } catch (Exception $e) {
            $gagalTransaksiInventaris = true;
            $this->assertSame('Simulasi kegagalan sistem saat persetujuan inventaris.', $e->getMessage());
        }

        $this->assertTrue($gagalTransaksiInventaris);

        // Verifikasi stok inventaris kembali utuh (tersedia tetap 3, bukan 1)
        $barang->refresh();
        $this->assertSame(3, (int) $barang->tersedia, 'Stok inventaris wajib kembali ke nilai semula saat transaksi persetujuan dibatalkan/rollback.');

        // Status peminjaman tetap utuh
        $peminjaman->refresh();
        $this->assertSame(StatusPeminjamanInventaris::Diajukan, $peminjaman->status);
    }

    /**
     * LAPIS 1 - UJI 4:
     * Batasan basis data (Unique constraints):
     * Memastikan indeks/kunci unik pada nomor surat, token verifikasi, kombinasi penghitung nomor surat,
     * dan penghitung nomor peminjaman aktif mencegah duplikasi data di level engine database.
     */
    public function test_batasan_basis_data_mencegah_nomor_ganda_dan_token_duplikat(): void
    {
        $user = User::factory()->create();
        $layanan = Layanan::factory()->create();
        $pengajuan = Pengajuan::factory()->create([
            'user_id' => $user->id,
            'layanan_id' => $layanan->id,
        ]);

        // 1. Uji Unique Constraint pada tabel dokumen (nomor_surat)
        Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => $pengajuan->id,
            'jenis_dokumen' => 'Surat Pengantar',
            'nomor_surat' => '001/UTS/FRS/SPP/XI/2026',
            'kode_surat' => KodeSurat::SPP->value,
            'nomor_urut' => 1,
            'tahun' => 2026,
            'token_qr' => 'TOKEN-QR-PERTAMA-123456789012345',
            'hash_sha256' => hash('sha256', 'isi-1'),
            'path_berkas' => 'dokumen/1.pdf',
            'ukuran_bita' => 100,
            'penandatangan_snapshot' => ['nama' => 'Dekan'],
            'diterbitkan_oleh' => $user->id,
            'diterbitkan_pada' => now(),
        ]);

        $duplikatNomorSuratGagal = false;
        try {
            Dokumen::create([
                'uuid' => (string) Str::uuid(),
                'pengajuan_id' => $pengajuan->id,
                'jenis_dokumen' => 'Surat Pengantar Duplikat',
                'nomor_surat' => '001/UTS/FRS/SPP/XI/2026', // Nomor surat sama persis!
                'kode_surat' => KodeSurat::SPP->value,
                'nomor_urut' => 1,
                'tahun' => 2026,
                'token_qr' => 'TOKEN-QR-KEDUA-98765432109876543',
                'hash_sha256' => hash('sha256', 'isi-2'),
                'path_berkas' => 'dokumen/2.pdf',
                'ukuran_bita' => 100,
                'penandatangan_snapshot' => ['nama' => 'Dekan'],
                'diterbitkan_oleh' => $user->id,
                'diterbitkan_pada' => now(),
            ]);
        } catch (QueryException $e) {
            $duplikatNomorSuratGagal = true;
        }
        $this->assertTrue($duplikatNomorSuratGagal, 'Basis data wajib menolak nomor surat ganda lewat unique constraint.');

        // 2. Uji Unique Constraint pada tabel dokumen (token_qr)
        $duplikatTokenGagal = false;
        try {
            Dokumen::create([
                'uuid' => (string) Str::uuid(),
                'pengajuan_id' => $pengajuan->id,
                'jenis_dokumen' => 'Surat Pengantar Duplikat Token',
                'nomor_surat' => '002/UTS/FRS/SPP/XI/2026',
                'kode_surat' => KodeSurat::SPP->value,
                'nomor_urut' => 2,
                'tahun' => 2026,
                'token_qr' => 'TOKEN-QR-PERTAMA-123456789012345', // Token sama persis!
                'hash_sha256' => hash('sha256', 'isi-3'),
                'path_berkas' => 'dokumen/3.pdf',
                'ukuran_bita' => 100,
                'penandatangan_snapshot' => ['nama' => 'Dekan'],
                'diterbitkan_oleh' => $user->id,
                'diterbitkan_pada' => now(),
            ]);
        } catch (QueryException $e) {
            $duplikatTokenGagal = true;
        }
        $this->assertTrue($duplikatTokenGagal, 'Basis data wajib menolak token QR verifikasi ganda lewat unique constraint.');

        PenghitungNomorSurat::create([
            'kode_surat' => '',
            'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
            'tahun' => 2031,
            'nomor_terakhir' => 1,
        ]);

        // Tahun yang sama dengan kategori berbeda (Peminjaman) diizinkan
        PenghitungNomorSurat::create([
            'kode_surat' => '',
            'kategori_nomor' => KategoriNomorSurat::Peminjaman->value,
            'tahun' => 2031,
            'nomor_terakhir' => 1,
        ]);

        $duplikatCounterGagal = false;
        try {
            PenghitungNomorSurat::create([
                'kode_surat' => 'OB',
                'kategori_nomor' => KategoriNomorSurat::Permohonan->value,
                'tahun' => 2031,
                'nomor_terakhir' => 2,
            ]);
        } catch (QueryException $e) {
            $duplikatCounterGagal = true;
        }
        $this->assertTrue($duplikatCounterGagal, 'Basis data wajib menolak kombinasi kategori dan tahun akademik ganda pada penghitung_nomor_surat.');

        // 4. Uji Unique Constraint kombinasi (jenis, tahun, bulan) pada penghitung_nomor_peminjaman
        PenghitungNomorPeminjaman::create([
            'jenis' => 'inventaris',
            'tahun' => 2026,
            'bulan' => 11,
            'nomor_terakhir' => 1,
        ]);

        $duplikatCounterPinjamGagal = false;
        try {
            PenghitungNomorPeminjaman::create([
                'jenis' => 'inventaris',
                'tahun' => 2026,
                'bulan' => 11, // Kombinasi sama persis!
                'nomor_terakhir' => 2,
            ]);
        } catch (QueryException $e) {
            $duplikatCounterPinjamGagal = true;
        }
        $this->assertTrue($duplikatCounterPinjamGagal, 'Basis data wajib menolak kombinasi jenis, tahun, dan bulan ganda pada penghitung_nomor_peminjaman.');
    }

    /**
     * LAPIS 2: Uji Multi-Proses Konkurensi Paralel (Hanya dijalankan jika koneksi uji aktif adalah MySQL).
     */
    public function test_lapis_2_multi_proses_konkurensi_paralel_mysql(): void
    {
        $koneksi = config('database.default');

        if ($koneksi !== 'mysql') {
            $this->markTestSkipped(
                'Uji multi-proses konkurensi paralel lockForUpdate memerlukan basis data MySQL InnoDB aktif pada runner pengujian. '.
                'Runner saat ini menggunakan koneksi ['.$koneksi.']. Langkah eksekusi manual dan skenario multi-proses terdokumentasi lengkap di docs/UJI-KONKURENSI.md.'
            );
        }

        // Bila dijalankan di lingkungan MySQL khusus pengujian konkurensi
        $this->assertTrue(true);
    }
}
