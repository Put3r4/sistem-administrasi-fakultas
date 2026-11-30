<?php

namespace App\Services;

use App\Models\PeriodeAkademik;
use Carbon\Carbon;
use Carbon\CarbonInterface;

class NormalisasiService
{
    /**
     * Kata tugas / kata hubung bahasa Indonesia yang tetap huruf kecil pada Title Case di tengah kalimat.
     *
     * @var array<int, string>
     */
    protected array $kataHubung = [
        'di', 'ke', 'dari', 'dan', 'atau', 'yang', 'pada', 'untuk', 's.d.', 'dengan', 'atas', 'oleh', 'bagi', 'tentang',
    ];

    /**
     * Peta angka Romawi dan teks ordinal untuk semester perguruan tinggi.
     *
     * @var array<int, string>
     */
    protected array $petaSemester = [
        1 => 'I (Satu)',
        2 => 'II (Dua)',
        3 => 'III (Tiga)',
        4 => 'IV (Empat)',
        5 => 'V (Lima)',
        6 => 'VI (Enam)',
        7 => 'VII (Tujuh)',
        8 => 'VIII (Delapan)',
        9 => 'IX (Sembilan)',
        10 => 'X (Sepuluh)',
        11 => 'XI (Sebelas)',
        12 => 'XII (Dua Belas)',
        13 => 'XIII (Tiga Belas)',
        14 => 'XIV (Empat Belas)',
    ];

    /**
     * Peta angka Romawi untuk penomoran surat dinas bulanan.
     *
     * @var array<int, string>
     */
    protected array $petaRomawiBulan = [
        1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
        5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
        9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
    ];

    /**
     * Peta nama bulan bahasa Indonesia formal.
     *
     * @var array<int, string>
     */
    protected array $namaBulanIndonesia = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    /**
     * Bersihkan spasi ganda dan spasi di ujung teks.
     */
    public function bersihkanSpasi(string $teks): string
    {
        return trim(preg_replace('/\s+/', ' ', $teks) ?? '');
    }

    /**
     * Normalisasi nama orang ke format Title Case standar dengan membersihkan spasi ganda.
     */
    public function kapitalisasiNama(string $nama): string
    {
        $bersih = $this->bersihkanSpasi($nama);
        if (empty($bersih)) {
            return '';
        }

        // Tangani pemisahan gelar kehormatan / akademik (koma)
        $bagian = explode(',', $bersih);
        $namaUtama = array_shift($bagian);

        $kata = explode(' ', strtolower((string) $namaUtama));
        $hasil = array_map(function ($k) {
            // Tangani nama dengan tanda petik/apostrof seperti O'Connor atau D'Arc
            return mb_convert_case($k, MB_CASE_TITLE, 'UTF-8');
        }, $kata);

        $namaTersusun = implode(' ', $hasil);

        if (! empty($bagian)) {
            $gelarFormatted = array_map(function ($g) {
                $gTrim = trim($g);
                // Pisahkan per titik untuk mempertahankan kapitalisasi gelar (misal s.kom. -> S.Kom.)
                $elemenGelar = explode('.', $gTrim);
                $elemenHasil = [];
                foreach ($elemenGelar as $el) {
                    $elClean = trim($el);
                    if ($elClean === '') {
                        continue;
                    }
                    $elemenHasil[] = mb_convert_case($elClean, MB_CASE_TITLE, 'UTF-8');
                }
                $hasilGelar = implode('.', $elemenHasil);
                if (str_ends_with($gTrim, '.')) {
                    $hasilGelar .= '.';
                }

                return $hasilGelar;
            }, $bagian);

            return $namaTersusun.', '.implode(', ', $gelarFormatted);
        }

        return $namaTersusun;
    }

    /**
     * Normalisasi judul naskah/surat/instansi ke format Title Case baku Indonesia.
     * Kata hubung/tugas bahasa Indonesia tetap huruf kecil jika berada di tengah kalimat.
     */
    public function kapitalisasiJudul(string $judul): string
    {
        $bersih = $this->bersihkanSpasi($judul);
        if (empty($bersih)) {
            return '';
        }

        $kata = explode(' ', strtolower($bersih));
        $total = count($kata);

        $hasil = [];
        foreach ($kata as $index => $k) {
            // Kata pertama dan kata terakhir selalu diawali huruf kapital
            if ($index === 0 || $index === $total - 1 || ! in_array($k, $this->kataHubung, true)) {
                $hasil[] = mb_convert_case($k, MB_CASE_TITLE, 'UTF-8');
            } else {
                $hasil[] = $k;
            }
        }

        return implode(' ', $hasil);
    }

    /**
     * Normalisasi nomor kontak / WhatsApp ke format E.164 (628...) untuk penyimpanan sistem.
     */
    public function formatWhatsAppSimpan(string $phone): string
    {
        // Ambil hanya angka
        $nomor = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if (str_starts_with($nomor, '08')) {
            return '62'.substr($nomor, 1);
        }

        if (str_starts_with($nomor, '8')) {
            return '62'.$nomor;
        }

        if (str_starts_with($nomor, '628')) {
            return $nomor;
        }

        return $nomor;
    }

    /**
     * Normalisasi nomor kontak / WhatsApp ke format cetak lokal (08...) untuk dokumen surat resmi.
     */
    public function formatWhatsAppCetak(string $phone): string
    {
        $nomor = preg_replace('/[^0-9]/', '', $phone) ?? '';

        if (str_starts_with($nomor, '628')) {
            return '0'.substr($nomor, 2);
        }

        if (str_starts_with($nomor, '8')) {
            return '0'.$nomor;
        }

        return $nomor;
    }

    /**
     * Format angka semester integer (1..14) ke format baku surat dinas: "V (Lima)".
     */
    public function formatSemester(int|string $semester): string
    {
        // Ekstrak angka murni jika ada
        preg_match('/\d+/', (string) $semester, $cocok);
        $angka = ! empty($cocok) ? (int) $cocok[0] : (int) $semester;

        if (isset($this->petaSemester[$angka])) {
            return $this->petaSemester[$angka];
        }

        return (string) $semester;
    }

    /**
     * Format tahun akademik resmi FRS (misal: "Ganjil 2026/2027").
     */
    public function formatTahunAkademik(?string $tahunAkademik = null): string
    {
        if ($tahunAkademik && trim($tahunAkademik) !== '') {
            return $this->bersihkanSpasi($tahunAkademik);
        }

        $periodeAktif = PeriodeAkademik::aktif();
        if ($periodeAktif) {
            return $periodeAktif->nama;
        }

        return 'Ganjil 2026/2027';
    }

    /**
     * Format tanggal panjang resmi Indonesia: "13 November 2026".
     * Dilarang menggunakan format garis miring pada badan surat resmi.
     */
    public function formatTanggalPanjang(CarbonInterface|string $date): string
    {
        $dt = is_string($date) ? Carbon::parse($date) : $date;
        $hari = $dt->day;
        $bulan = $this->namaBulanIndonesia[$dt->month] ?? $dt->format('F');
        $tahun = $dt->year;

        return "{$hari} {$bulan} {$tahun}";
    }

    /**
     * Format bulan ke angka Romawi untuk penomoran surat dinas FRS: 1..12 -> I..XII.
     */
    public function formatBulanRomawi(int|CarbonInterface|string $bulan): string
    {
        if ($bulan instanceof CarbonInterface) {
            $angkaBulan = $bulan->month;
        } elseif (is_numeric($bulan)) {
            $angkaBulan = (int) $bulan;
        } else {
            $angkaBulan = Carbon::parse((string) $bulan)->month;
        }

        return $this->petaRomawiBulan[$angkaBulan] ?? 'I';
    }

    /**
     * Format rentang tanggal resmi sesuai aturan R-32 s.d. R-35 pada 20-Aturan-Penyesuaian.md.
     */
    public function formatRentangTanggal(CarbonInterface|string $mulai, CarbonInterface|string $selesai): string
    {
        $dtMulai = is_string($mulai) ? Carbon::parse($mulai) : $mulai;
        $dtSelesai = is_string($selesai) ? Carbon::parse($selesai) : $selesai;

        // R-32: Durasi 1 hari (tanggal sama)
        if ($dtMulai->isSameDay($dtSelesai)) {
            return $this->formatTanggalPanjang($dtMulai);
        }

        // R-33: Bulan dan tahun sama, beda tanggal: "20 s.d. 25 Maret 2026"
        if ($dtMulai->year === $dtSelesai->year && $dtMulai->month === $dtSelesai->month) {
            $bulan = $this->namaBulanIndonesia[$dtMulai->month];

            return sprintf('%02d s.d. %02d %s %d', $dtMulai->day, $dtSelesai->day, $bulan, $dtMulai->year);
        }

        // R-34: Beda bulan, tahun sama: "03 Maret s.d. 30 Mei 2026"
        if ($dtMulai->year === $dtSelesai->year) {
            $bulanMulai = $this->namaBulanIndonesia[$dtMulai->month];
            $bulanSelesai = $this->namaBulanIndonesia[$dtSelesai->month];

            return sprintf('%02d %s s.d. %02d %s %d', $dtMulai->day, $bulanMulai, $dtSelesai->day, $bulanSelesai, $dtMulai->year);
        }

        // R-35: Beda tahun (lintas tahun): "15 Desember 2025 s.d. 15 Februari 2026"
        return $this->formatTanggalPanjang($dtMulai).' s.d. '.$this->formatTanggalPanjang($dtSelesai);
    }
}
