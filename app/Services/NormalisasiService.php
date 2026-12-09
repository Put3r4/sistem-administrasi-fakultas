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
     * Nilai kosong/invalid tidak melempar — dipakai aman di pratinjau isian parsial.
     */
    public function formatTanggalPanjang(CarbonInterface|string|null $date): string
    {
        $dt = $this->parseTanggalAman($date);
        if ($dt === null) {
            return $this->teksTanggalCadangan($date);
        }

        $hari = $dt->day;
        $bulan = $this->namaBulanIndonesia[$dt->month] ?? $dt->format('F');
        $tahun = $dt->year;

        return "{$hari} {$bulan} {$tahun}";
    }

    /** Tanggal + jam WITA, mis. "4 Desember 2026, 15.45 WITA". */
    public function formatTanggalWaktu(CarbonInterface|string|null $date): string
    {
        $dt = $this->parseTanggalAman($date);
        if ($dt === null) {
            return '';
        }

        return $dt->copy()->setTimezone('Asia/Makassar')->translatedFormat('d F Y, H.i').' WITA';
    }

    /**
     * Gabungkan tanggal isian dan jam (HH.MM / HH:MM) menjadi teks tampilan lengkap.
     * Contoh: "5 Desember 2026, 08.00 WITA".
     */
    public function formatTanggalDanJam(CarbonInterface|string|null $tanggal, mixed $jam = null): string
    {
        $tanggalFmt = trim($this->formatTanggalPanjang($tanggal));
        if ($tanggalFmt === '' || $tanggalFmt === '-') {
            $tanggalFmt = '';
        }

        $jamFmt = trim((string) ($jam ?? ''));
        if ($jamFmt !== '') {
            $jamFmt = str_replace(':', '.', $jamFmt);
            if (! str_ends_with(mb_strtoupper($jamFmt), 'WITA')) {
                $jamFmt .= ' WITA';
            }
        }

        if ($tanggalFmt !== '' && $jamFmt !== '') {
            return "{$tanggalFmt}, {$jamFmt}";
        }

        if ($tanggalFmt !== '') {
            return $tanggalFmt;
        }

        if ($jamFmt !== '') {
            return $jamFmt;
        }

        return '-';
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
            $dt = $this->parseTanggalAman((string) $bulan);
            $angkaBulan = $dt?->month ?? 1;
        }

        return $this->petaRomawiBulan[$angkaBulan] ?? 'I';
    }

    /**
     * Format rentang tanggal resmi sesuai aturan R-32 s.d. R-35 pada 20-Aturan-Penyesuaian.md.
     */
    public function formatRentangTanggal(CarbonInterface|string|null $mulai, CarbonInterface|string|null $selesai): string
    {
        $dtMulai = $this->parseTanggalAman($mulai);
        $dtSelesai = $this->parseTanggalAman($selesai);

        if ($dtMulai === null && $dtSelesai === null) {
            return '-';
        }
        if ($dtMulai === null) {
            return $this->formatTanggalPanjang($dtSelesai);
        }
        if ($dtSelesai === null) {
            return $this->formatTanggalPanjang($dtMulai);
        }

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

    /**
     * Parse tanggal tanpa melempar; mendukung Y-m-d dan d/m/Y dari Flatpickr.
     */
    protected function parseTanggalAman(CarbonInterface|string|null $date): ?CarbonInterface
    {
        if ($date instanceof CarbonInterface) {
            return $date;
        }

        if ($date === null) {
            return null;
        }

        $nilai = trim((string) $date);
        if ($nilai === '') {
            return null;
        }

        // Utamakan format lokal (d/m/Y) agar "10/12/2026" tidak terbaca m/d/Y (12 Oktober).
        if (preg_match('/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4}$/', $nilai) === 1) {
            foreach (['d/m/Y', 'd-m-Y'] as $format) {
                try {
                    $dt = Carbon::createFromFormat($format, $nilai);
                    if ($dt instanceof CarbonInterface) {
                        return $dt;
                    }
                } catch (\Throwable) {
                    // coba format berikutnya
                }
            }
        }

        try {
            return Carbon::parse($nilai);
        } catch (\Throwable) {
            // lanjut ke format eksplisit lain
        }

        foreach (['Y/m/d', 'Y-m-d'] as $format) {
            try {
                $dt = Carbon::createFromFormat($format, $nilai);
                if ($dt instanceof CarbonInterface) {
                    return $dt;
                }
            } catch (\Throwable) {
                // coba format berikutnya
            }
        }

        return null;
    }

    /**
     * Ubah bilangan bulat Rupiah menjadi teks terbilang bahasa Indonesia.
     */
    public function formatTerbilang(int $angka): string
    {
        if ($angka === 0) {
            return 'Nol rupiah';
        }

        $prefiks = '';
        if ($angka < 0) {
            $prefiks = 'minus ';
            $angka = abs($angka);
        }

        $teks = $this->bersihkanSpasi($prefiks.$this->terbilangInt($angka));

        return ucfirst(strtolower($teks)).' rupiah';
    }

    /**
     * Konversi rekursif bilangan bulat non-negatif menjadi rangkaian kata bahasa Indonesia.
     */
    protected function terbilangInt(int $angka): string
    {
        $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

        if ($angka < 12) {
            return $satuan[$angka];
        }

        if ($angka < 20) {
            return $this->terbilangInt($angka - 10).' belas';
        }

        if ($angka < 100) {
            $puluh = intdiv($angka, 10);
            $sisa = $angka % 10;

            return trim($this->terbilangInt($puluh).' puluh '.$this->terbilangInt($sisa));
        }

        if ($angka < 200) {
            return trim('seratus '.$this->terbilangInt($angka - 100));
        }

        if ($angka < 1000) {
            $ratus = intdiv($angka, 100);
            $sisa = $angka % 100;

            return trim($this->terbilangInt($ratus).' ratus '.$this->terbilangInt($sisa));
        }

        if ($angka < 2000) {
            return trim('seribu '.$this->terbilangInt($angka - 1000));
        }

        if ($angka < 1000000) {
            $ribu = intdiv($angka, 1000);
            $sisa = $angka % 1000;

            return trim($this->terbilangInt($ribu).' ribu '.$this->terbilangInt($sisa));
        }

        if ($angka < 1000000000) {
            $juta = intdiv($angka, 1000000);
            $sisa = $angka % 1000000;

            return trim($this->terbilangInt($juta).' juta '.$this->terbilangInt($sisa));
        }

        if ($angka < 1000000000000) {
            $miliar = intdiv($angka, 1000000000);
            $sisa = $angka % 1000000000;

            return trim($this->terbilangInt($miliar).' miliar '.$this->terbilangInt($sisa));
        }

        $triliun = intdiv($angka, 1000000000000);
        $sisa = $angka % 1000000000000;

        return trim($this->terbilangInt($triliun).' triliun '.$this->terbilangInt($sisa));
    }

    /**
     * Cadangan tampilan bila parse gagal: teks mentah yang disanitasi, atau '-'.
     */
    protected function teksTanggalCadangan(CarbonInterface|string|null $date): string
    {
        if (! is_string($date)) {
            return '-';
        }

        $aman = preg_replace('/[^\p{L}\p{N}\s\.\,\-\/]/u', '', trim($date)) ?? '';

        return $aman !== '' ? $aman : '-';
    }
}
