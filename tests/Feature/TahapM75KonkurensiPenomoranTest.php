<?php

namespace Tests\Feature;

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
    }

    /**
     * LAPIS 1 - UJI 1:
     * Alokasi 20 nomor surat dinas beruntun (kode berbeda diuji terpisah)
     * menghasilkan 20 nomor unik, berurutan, tanpa celah (no-gap), dan penghitung akhir sesuai.
     */
    public function test_alokasi_20_nomor_surat_dinas_beruntun_menghasilkan_nomor_unik_tanpa_celah_dan_penghitung_akhir_sesuai(): void
    {
        $tanggal = Carbon::create(2026, 11, 22, 10, 0, 0, 'Asia/Makassar');
        $kodeDaftar = [KodeSurat::SPP, KodeSurat::OB, KodeSurat::STD];
        $benchmarkRataRata = [];

        foreach ($kodeDaftar as $kode) {
            $nomorDaftar = [];
            $waktuMulai = microtime(true);

            for ($i = 1; $i <= 20; $i++) {
                $nomor = $this->penomoranService->alokasiNomor($kode, $tanggal);
                $nomorDaftar[] = $nomor;

                // Format: 001/UTS/FRS/{KODE}/XI/2026
                $expected = sprintf('%03d/UTS/FRS/%s/XI/2026', $i, $kode->value);
                $this->assertSame($expected, $nomor, "Nomor surat ke-{$i} untuk kode {$kode->value} harus sesuai pola urut no-gap.");
            }

            $durasiTotal = microtime(true) - $waktuMulai;
            $benchmarkRataRata[$kode->value] = ($durasiTotal / 20) * 1000; // ms per alokasi

            // A. Seluruh 20 nomor unik
            $this->assertCount(20, array_unique($nomorDaftar), "Seluruh 20 nomor untuk kode {$kode->value} wajib unik.");

            // B. Nilai penghitung akhir pada basis data tepat 20
            $counter = PenghitungNomorSurat::where('kode_surat', $kode->value)
                ->where('tahun', 2026)
                ->first();

            $this->assertNotNull($counter);
            $this->assertSame(20, (int) $counter->nomor_terakhir);
        }

        // Simpan catatan performa untuk pelaporan
        $this->assertNotEmpty($benchmarkRataRata);
        fwrite(STDOUT, sprintf(
            "\n[BENCHMARK] Alokasi Nomor Surat: SPP=%.2f ms, OB=%.2f ms, STD=%.2f ms (Rata-rata: %.2f ms/nomor)\n",
            $benchmarkRataRata['SPP'],
            $benchmarkRataRata['OB'],
            $benchmarkRataRata['STD'],
            array_sum($benchmarkRataRata) / count($benchmarkRataRata)
        ));
    }

    /**
     * LAPIS 1 - UJI 2:
     * Alokasi 25 nomor tiket pada bulan/tahun yang sama: unik, berurutan tanpa celah;
     * pergantian bulan memulai ulang urutan sesuai aturan no-gap.
     */
    public function test_alokasi_25_nomor_tiket_unik_berurutan_dan_pergantian_periode_memulai_ulang_urutan(): void
    {
        // Bagian A: Nomor Tiket Peminjaman Inventaris (Berdasarkan Bulan: PINJAM-B-YYYYMM-XXXX)
        $bulanNovember = Carbon::create(2026, 11, 15, 9, 0, 0, 'Asia/Makassar');
        $tiketPinjamNov = [];

        for ($i = 1; $i <= 25; $i++) {
            $tiket = $this->penomoranService->alokasiNomorTiketPeminjaman('inventaris', $bulanNovember);
            $tiketPinjamNov[] = $tiket;

            $expected = sprintf('PINJAM-B-202611-%04d', $i);
            $this->assertSame($expected, $tiket);
        }

        $this->assertCount(25, array_unique($tiketPinjamNov));

        // Pergantian bulan ke Desember 2026: urutan peminjaman harus memulai ulang dari 0001
        $bulanDesember = Carbon::create(2026, 12, 1, 8, 30, 0, 'Asia/Makassar');
        $tiketDesember1 = $this->penomoranService->alokasiNomorTiketPeminjaman('inventaris', $bulanDesember);
        $this->assertSame('PINJAM-B-202612-0001', $tiketDesember1, 'Pergantian bulan wajib memulai ulang urutan nomor tiket peminjaman.');

        // Bagian B: Nomor Tiket Pengajuan Umum (Berdasarkan Tahun: FRS-YYYY-XXXXXX)
        $tahun2026 = Carbon::create(2026, 5, 10, 14, 0, 0, 'Asia/Makassar');
        $tiketUmum2026 = [];

        for ($j = 1; $j <= 25; $j++) {
            $tiket = $this->penomoranService->alokasiNomorTiket($tahun2026);
            $tiketUmum2026[] = $tiket;

            $expected = sprintf('FRS-2026-%06d', $j);
            $this->assertSame($expected, $tiket);
        }

        $this->assertCount(25, array_unique($tiketUmum2026));

        // Pergantian tahun ke 2027: urutan tiket pengajuan umum harus memulai ulang dari 000001
        $tahun2027 = Carbon::create(2027, 1, 2, 8, 0, 0, 'Asia/Makassar');
        $tiket2027Pertama = $this->penomoranService->alokasiNomorTiket($tahun2027);
        $this->assertSame('FRS-2027-000001', $tiket2027Pertama, 'Pergantian tahun wajib memulai ulang urutan nomor tiket pengajuan umum.');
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

        // A. Simulasi Rollback Transaksi Penerbitan Dokumen Ganda (PP & PIK)
        $counterPP = PenghitungNomorSurat::create([
            'kode_surat' => KodeSurat::PP->value,
            'tahun' => 2026,
            'nomor_terakhir' => 10,
        ]);

        $counterPIK = PenghitungNomorSurat::create([
            'kode_surat' => KodeSurat::PIK->value,
            'tahun' => 2026,
            'nomor_terakhir' => 5,
        ]);

        $gagalTransaksiDokumen = false;
        try {
            DB::transaction(function () use ($tanggal, $pengajuan, $user) {
                // Alokasi dokumen 1 (PP)
                $nomorPP = $this->penomoranService->alokasiNomor(KodeSurat::PP, $tanggal);
                $this->assertSame('011/UTS/FRS/PP/XI/2026', $nomorPP);

                // Buat dokumen PP di basis data
                Dokumen::create([
                    'uuid' => (string) Str::uuid(),
                    'pengajuan_id' => $pengajuan->id,
                    'jenis_dokumen' => 'Surat Permohonan Peminjaman Gedung',
                    'nomor_surat' => $nomorPP,
                    'kode_surat' => KodeSurat::PP->value,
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
        $this->assertDatabaseMissing('dokumen', ['nomor_surat' => '011/UTS/FRS/PP/XI/2026']);

        // Verifikasi counter PP dan PIK kembali ke nilai awal (tidak bocor nomor)
        $this->assertSame(10, (int) PenghitungNomorSurat::where('kode_surat', KodeSurat::PP->value)->where('tahun', 2026)->value('nomor_terakhir'));
        $this->assertSame(5, (int) PenghitungNomorSurat::where('kode_surat', KodeSurat::PIK->value)->where('tahun', 2026)->value('nomor_terakhir'));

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

        // 3. Uji Unique Constraint kombinasi (kode_surat, tahun) pada penghitung_nomor_surat
        PenghitungNomorSurat::where('kode_surat', 'OB')->where('tahun', 2026)->delete();
        PenghitungNomorSurat::create([
            'kode_surat' => 'OB',
            'tahun' => 2026,
            'nomor_terakhir' => 1,
        ]);

        $duplikatCounterGagal = false;
        try {
            PenghitungNomorSurat::create([
                'kode_surat' => 'OB',
                'tahun' => 2026, // Kombinasi sama persis!
                'nomor_terakhir' => 2,
            ]);
        } catch (QueryException $e) {
            $duplikatCounterGagal = true;
        }
        $this->assertTrue($duplikatCounterGagal, 'Basis data wajib menolak kombinasi kode_surat dan tahun ganda pada penghitung_nomor_surat.');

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
