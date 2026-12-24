<?php

namespace Tests\Feature;

use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\StatusDokumen;
use App\Models\Dokumen;
use App\Models\PenghitungNomorSurat;
use App\Models\PeriodeAkademik;
use App\Models\User;
use App\Services\PenomoranService;
use App\Services\PenomoranUlangService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PenomoranUlangSuratTest extends TestCase
{
    use RefreshDatabase;

    public function test_surat_beda_kode_diurutkan_ulang_per_tahun_kalender_dan_empat_kategori(): void
    {
        $penerbit = User::factory()->create();

        PeriodeAkademik::factory()->aktif()->create([
            'nama' => 'Ganjil 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
        ]);
        PeriodeAkademik::factory()->create([
            'nama' => 'Genap 2026/2027',
            'tahun_mulai' => 2026,
            'tahun_selesai' => 2027,
            'semester' => 'genap',
            'tanggal_mulai' => '2027-02-01',
            'tanggal_selesai' => '2027-06-30',
        ]);
        PeriodeAkademik::factory()->create([
            'nama' => 'Ganjil 2027/2028',
            'tahun_mulai' => 2027,
            'tahun_selesai' => 2028,
            'semester' => 'ganjil',
            'tanggal_mulai' => '2027-09-01',
            'tanggal_selesai' => '2028-01-31',
        ]);

        $observasi = $this->buatDokumen($penerbit, KodeSurat::OB, '001/UTS/FRS/OB/IX/2026', '2026-09-02 08:00:00');
        $peminjamanGedung = $this->buatDokumen($penerbit, KodeSurat::PP, '001/UTS/FRS/PP/IX/2026', '2026-09-03 08:00:00');
        $disposisi = $this->buatDokumen($penerbit, KodeSurat::DISP, 'PINJAM-B-202609-0001', '2026-09-04 08:00:00', 'disposisi_inventaris');
        $skl = $this->buatDokumen($penerbit, KodeSurat::SKL, '009/UTS/FRS/SKL.Ganjil.2026-2027/IX/2026', '2026-09-05 08:00:00');
        $genap2027 = $this->buatDokumen($penerbit, KodeSurat::SPP, '001/UTS/FRS/SPP/III/2027', '2027-03-01 08:00:00');
        $ganjil2027 = $this->buatDokumen($penerbit, KodeSurat::STD, '001/UTS/FRS/STD/X/2027', '2027-10-01 08:00:00');
        $tokenAwal = $observasi->token_qr;

        $hasil = app(PenomoranUlangService::class)->jalankan(gambarUlangPdf: false);

        // Tahun kalender 2026: Permohonan = OB (#1) + PP (#2), Peminjaman = DISP (#1), SKL = SKL (#1)
        $this->assertSame('0001/UTS/FRS/OB/IX/2026', $observasi->fresh()->nomor_surat);
        $this->assertSame(1, $observasi->fresh()->nomor_urut);
        $this->assertSame(2026, $observasi->fresh()->tahun);
        $this->assertSame(KategoriNomorSurat::Permohonan, $observasi->fresh()->kategori_nomor);
        $this->assertSame($tokenAwal, $observasi->fresh()->token_qr);

        $this->assertSame('0002/UTS/FRS/PP/IX/2026', $peminjamanGedung->fresh()->nomor_surat);
        $this->assertSame(2, $peminjamanGedung->fresh()->nomor_urut);
        $this->assertSame(KategoriNomorSurat::Permohonan, $peminjamanGedung->fresh()->kategori_nomor);

        $this->assertSame('0001/UTS/FRS/DISP/IX/2026', $disposisi->fresh()->nomor_surat);
        $this->assertSame(1, $disposisi->fresh()->nomor_urut);
        $this->assertSame(KategoriNomorSurat::Peminjaman, $disposisi->fresh()->kategori_nomor);

        $this->assertSame('0001/UTS/FRS/SKL.Ganjil.2026-2027/IX/2026', $skl->fresh()->nomor_surat);
        $this->assertSame(1, $skl->fresh()->nomor_urut);
        $this->assertSame(KategoriNomorSurat::Skl, $skl->fresh()->kategori_nomor);

        // Tahun kalender 2027: Maret 2027 (#1, reset Jan 2027 walau TA Genap 2026/2027) -> Oktober 2027 (#2)
        $this->assertSame('0001/UTS/FRS/SPP/III/2027', $genap2027->fresh()->nomor_surat);
        $this->assertSame(2027, $genap2027->fresh()->tahun);
        $this->assertSame(2026, $genap2027->fresh()->tahun_akademik);
        $this->assertSame(KategoriNomorSurat::Permohonan, $genap2027->fresh()->kategori_nomor);

        $this->assertSame('0002/UTS/FRS/STD/X/2027', $ganjil2027->fresh()->nomor_surat);
        $this->assertSame(2027, $ganjil2027->fresh()->tahun);
        $this->assertSame(2027, $ganjil2027->fresh()->tahun_akademik);
        $this->assertSame(KategoriNomorSurat::Permohonan, $ganjil2027->fresh()->kategori_nomor);

        $this->assertSame(
            2,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
        $this->assertSame(
            1,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Peminjaman->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
        $this->assertSame(
            1,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Skl->value)->where('tahun', 2026)->value('nomor_terakhir')
        );
        $this->assertSame(
            2,
            (int) PenghitungNomorSurat::where('kategori_nomor', KategoriNomorSurat::Permohonan->value)->where('tahun', 2027)->value('nomor_terakhir')
        );
        $this->assertGreaterThan(0, $hasil['diubah']);

        $penomoran = app(PenomoranService::class);
        $this->assertSame(3, $penomoran->nomorUrutBerikutnya(2026, KategoriNomorSurat::Permohonan));
        $this->assertSame(2, $penomoran->nomorUrutBerikutnya(2026, KategoriNomorSurat::Peminjaman));
        $this->assertSame(2, $penomoran->nomorUrutBerikutnya(2026, KategoriNomorSurat::Skl));
        $this->assertSame(3, $penomoran->nomorUrutBerikutnya(2027, KategoriNomorSurat::Permohonan));
    }

    private function buatDokumen(User $penerbit, KodeSurat $kode, string $nomor, string $terbit, string $jenis = 'pengajuan'): Dokumen
    {
        return Dokumen::create([
            'uuid' => (string) Str::uuid(),
            'pengajuan_id' => null,
            'jenis_dokumen' => $jenis,
            'nomor_surat' => $nomor,
            'kode_surat' => $kode,
            'nomor_urut' => 1,
            'tahun' => 2026,
            'token_qr' => Str::random(32),
            'hash_sha256' => hash('sha256', $nomor),
            'path_berkas' => 'dokumen/uji/'.$kode->value.'.pdf',
            'ukuran_bita' => 100,
            'penandatangan_snapshot' => ['nama' => 'Dekan'],
            'status' => StatusDokumen::Sah,
            'diterbitkan_oleh' => $penerbit->id,
            'diterbitkan_pada' => $terbit,
        ]);
    }
}
