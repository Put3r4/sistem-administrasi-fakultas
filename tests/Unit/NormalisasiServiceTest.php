<?php

namespace Tests\Unit;

use App\Models\PeriodeAkademik;
use App\Services\NormalisasiService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NormalisasiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected NormalisasiService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new NormalisasiService;
    }

    public function test_kapitalisasi_nama_dan_gelar(): void
    {
        $nama1 = 'ahmad   syahrul  ramadhan';
        $this->assertSame('Ahmad Syahrul Ramadhan', $this->service->kapitalisasiNama($nama1));

        $namaGelar = 'muhammad ikhsan, s.kom., m.eng.';
        $this->assertSame('Muhammad Ikhsan, S.Kom., M.Eng.', $this->service->kapitalisasiNama($namaGelar));
    }

    public function test_kapitalisasi_judul_dengan_kata_hubung(): void
    {
        $judul = 'analisis perancangan sistem informasi dan administrasi di fakultas rekayasa sistem untuk masa depan';
        $hasil = $this->service->kapitalisasiJudul($judul);

        // Kata 'dan', 'di', 'untuk' tetap huruf kecil karena di tengah
        $this->assertSame('Analisis Perancangan Sistem Informasi dan Administrasi di Fakultas Rekayasa Sistem untuk Masa Depan', $hasil);
    }

    public function test_format_whatsapp_simpan_dan_cetak(): void
    {
        $nomor1 = '0812-3456-7890';
        $nomor2 = '+62 819 8765 4321';
        $nomor3 = '6285200001111';

        $this->assertSame('6281234567890', $this->service->formatWhatsAppSimpan($nomor1));
        $this->assertSame('6281987654321', $this->service->formatWhatsAppSimpan($nomor2));
        $this->assertSame('6285200001111', $this->service->formatWhatsAppSimpan($nomor3));

        $this->assertSame('081234567890', $this->service->formatWhatsAppCetak($nomor1));
        $this->assertSame('081987654321', $this->service->formatWhatsAppCetak($nomor2));
        $this->assertSame('085200001111', $this->service->formatWhatsAppCetak($nomor3));
    }

    public function test_format_semester_angka_ke_romawi_ordinal(): void
    {
        $this->assertSame('I (Satu)', $this->service->formatSemester(1));
        $this->assertSame('V (Lima)', $this->service->formatSemester(5));
        $this->assertSame('VIII (Delapan)', $this->service->formatSemester(8));
        $this->assertSame('X (Sepuluh)', $this->service->formatSemester(10));
    }

    public function test_format_tahun_akademik_dan_tanggal_panjang(): void
    {
        PeriodeAkademik::create([
            'nama' => 'Genap 2025/2026',
            'tahun_mulai' => 2025,
            'tahun_selesai' => 2026,
            'semester' => 'genap',
            'tanggal_mulai' => '2026-02-01',
            'tanggal_selesai' => '2026-07-31',
            'is_active' => true,
        ]);

        $this->assertSame('Genap 2025/2026', $this->service->formatTahunAkademik());

        $tanggal = Carbon::create(2026, 11, 13);
        $this->assertSame('13 November 2026', $this->service->formatTanggalPanjang($tanggal));
        $this->assertSame('XI', $this->service->formatBulanRomawi($tanggal));
    }

    public function test_format_tanggal_dan_jam_menggabungkan_isian_pemohon(): void
    {
        $this->assertSame(
            '5 Desember 2026, 08.00 WITA',
            $this->service->formatTanggalDanJam('2026-12-05', '08.00')
        );
        $this->assertSame(
            '18 Desember 2026, 09.30 WITA',
            $this->service->formatTanggalDanJam('2026-12-18', '09:30')
        );
        $this->assertSame(
            '5 Desember 2026',
            $this->service->formatTanggalDanJam('2026-12-05', '')
        );
        $this->assertSame('08.00 WITA', $this->service->formatTanggalDanJam(null, '08.00'));
        $this->assertSame('-', $this->service->formatTanggalDanJam(null, null));
    }

    public function test_format_rentang_tanggal_sesuai_aturan_r32_sd_r35(): void
    {
        // R-32: Tanggal sama (1 hari)
        $tglSama = $this->service->formatRentangTanggal('2026-03-20', '2026-03-20');
        $this->assertSame('20 Maret 2026', $tglSama);

        // R-33: Bulan dan tahun sama
        $tglBulanSama = $this->service->formatRentangTanggal('2026-03-20', '2026-03-25');
        $this->assertSame('20 s.d. 25 Maret 2026', $tglBulanSama);

        // R-34: Beda bulan, tahun sama
        $tglBulanBeda = $this->service->formatRentangTanggal('2026-03-03', '2026-05-30');
        $this->assertSame('03 Maret s.d. 30 Mei 2026', $tglBulanBeda);

        // R-35: Lintas tahun
        $tglLintasTahun = $this->service->formatRentangTanggal('2025-12-15', '2026-02-15');
        $this->assertSame('15 Desember 2025 s.d. 15 Februari 2026', $tglLintasTahun);
    }

    public function test_format_tanggal_panjang_aman_untuk_nilai_kosong_dan_invalid(): void
    {
        $this->assertSame('-', $this->service->formatTanggalPanjang(null));
        $this->assertSame('-', $this->service->formatTanggalPanjang(''));
        $this->assertSame('-', $this->service->formatTanggalPanjang('   '));
        $this->assertSame('bukan-tanggal', $this->service->formatTanggalPanjang('bukan-tanggal'));
        $this->assertSame('10 Desember 2026', $this->service->formatTanggalPanjang('10/12/2026'));
        $this->assertSame('10 Desember 2026', $this->service->formatTanggalPanjang('2026-12-10'));
    }

    public function test_format_rentang_tanggal_aman_untuk_nilai_invalid(): void
    {
        $this->assertSame('-', $this->service->formatRentangTanggal(null, null));
        $this->assertSame('1 Desember 2026', $this->service->formatRentangTanggal('2026-12-01', 'bukan-tanggal'));
        $this->assertSame('20 Desember 2026', $this->service->formatRentangTanggal('rusak', '2026-12-20'));
        $this->assertSame('-', $this->service->formatRentangTanggal('rusak', 'juga-rusak'));
    }
}
