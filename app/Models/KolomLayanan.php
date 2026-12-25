<?php

namespace App\Models;

use App\Enums\TipeKolom;
use Database\Factories\KolomLayananFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class KolomLayanan extends Model
{
    /** @use HasFactory<KolomLayananFactory> */
    use HasFactory;

    protected $table = 'kolom_layanan';

    public const POLA_IPK = '/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/';

    protected $fillable = [
        'layanan_id',
        'nama_kolom',
        'label',
        'tipe_kolom',
        'aturan_validasi',
        'nilai_pilihan',
        'urutan',
        'wajib',
        'aktif',
        'kondisi_kolom',
        'kondisi_nilai',
        'kondisi_operator',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe_kolom' => TipeKolom::class,
            'nilai_pilihan' => 'array',
            'urutan' => 'integer',
            'wajib' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    /**
     * Daftar opsi untuk kolom bertipe pilihan. Menoleransi data lama yang tersimpan sebagai string JSON.
     *
     * @return list<string>
     */
    public function opsiPilihan(): array
    {
        $opsi = $this->nilai_pilihan;

        if (is_string($opsi)) {
            $opsi = json_decode($opsi, true);
        }

        return is_array($opsi) ? array_values(array_map('strval', $opsi)) : [];
    }

    /**
     * Daftar aturan validasi mentah (mis. "max:150") dari kolom `aturan_validasi`.
     *
     * @return list<string>
     */
    public function daftarAturanValidasi(): array
    {
        $aturan = $this->aturan_validasi;

        if (is_string($aturan)) {
            $aturan = json_decode($aturan, true);
        }

        return is_array($aturan) ? array_values(array_filter($aturan, 'is_string')) : [];
    }

    /**
     * Kolom IPK numerik yang wajib mengikuti format desimal titik (.) tanpa nol di depan.
     */
    public function apakahKolomIpk(): bool
    {
        return $this->nama_kolom === 'ipk' && $this->ringkasanAturan()['numerik'];
    }

    /**
     * Validasi format dan rentang nilai IPK (pemisah titik, maks 2 desimal, tanpa nol di depan).
     */
    public static function pesanGalatIpk(mixed $nilai, string $label, float $min = 0.0, float $max = 4.0): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        if (is_bool($nilai) || ! is_scalar($nilai)) {
            return "{$label} hanya boleh berisi angka dengan pemisah titik (.) maksimal 2 desimal tanpa nol di depan, contoh 3.75.";
        }

        $teksIpk = trim((string) $nilai);
        if ($teksIpk === '') {
            return null;
        }

        if (! preg_match(self::POLA_IPK, $teksIpk)) {
            return "{$label} hanya boleh berisi angka dengan pemisah titik (.) maksimal 2 desimal tanpa nol di depan, contoh 3.75.";
        }

        $nilaiIpk = (float) $teksIpk;
        if ($nilaiIpk < $min || $nilaiIpk > $max) {
            $minTeks = number_format($min, 2, '.', '');
            $maxTeks = number_format($max, 2, '.', '');

            return "{$label} harus bernilai antara {$minTeks} sampai {$maxTeks}.";
        }

        return null;
    }

    /**
     * Kolom "Jumlah Anggota Tim" memakai batas dari layanan (bukan aturan tersimpan) agar selalu konsisten.
     */
    public function apakahKolomJumlahAnggota(): bool
    {
        return $this->nama_kolom === 'jumlah_anggota'
            && $this->tipe_kolom === TipeKolom::Angka
            && $this->layanan !== null;
    }

    /**
     * Ringkasan aturan isian yang dipakai bersama oleh validasi server dan validasi klien (Alpine).
     * Hanya tipe kolom yang berupa isian bebas yang memiliki aturan nilai.
     *
     * @return array{min: int|float|null, max: int|float|null, bulat: bool, numerik: bool, tanggal: bool, pilihan: list<string>|null, pola: string|null, digitMin: int|null, digitMaks: int|null}
     */
    public function ringkasanAturan(): array
    {
        $ringkasan = [
            'min' => null,
            'max' => null,
            'bulat' => false,
            'numerik' => false,
            'tanggal' => false,
            'pilihan' => null,
            'pola' => null,
            'digitMin' => null,
            'digitMaks' => null,
        ];

        $tipeBerlaku = [
            TipeKolom::Teks,
            TipeKolom::AreaTeks,
            TipeKolom::Angka,
            TipeKolom::Tanggal,
            TipeKolom::Pilihan,
        ];

        if (! in_array($this->tipe_kolom, $tipeBerlaku, true)) {
            return $ringkasan;
        }

        foreach ($this->daftarAturanValidasi() as $aturan) {
            [$nama, $parameter] = array_pad(explode(':', $aturan, 2), 2, null);

            switch ($nama) {
                case 'min':
                    $ringkasan['min'] = is_numeric($parameter) ? $parameter + 0 : null;
                    break;
                case 'max':
                    $ringkasan['max'] = is_numeric($parameter) ? $parameter + 0 : null;
                    break;
                case 'integer':
                    $ringkasan['bulat'] = true;
                    $ringkasan['numerik'] = true;
                    break;
                case 'numeric':
                    $ringkasan['numerik'] = true;
                    break;
                case 'date':
                    $ringkasan['tanggal'] = true;
                    break;
                case 'in':
                    $ringkasan['pilihan'] = $parameter === null ? null : explode(',', $parameter);
                    break;
                case 'regex':
                    if (is_string($parameter)) {
                        $pola = trim($parameter);
                        if (strlen($pola) >= 2 && $pola[0] === '/' && str_ends_with($pola, '/')) {
                            $pola = substr($pola, 1, -1);
                            $pola = str_replace('\/', '/', $pola);
                        }
                        $ringkasan['pola'] = $pola !== '' ? $pola : null;
                    }
                    break;
                case 'digits_between':
                    if (is_string($parameter)) {
                        $batasDigit = array_map('intval', explode(',', $parameter));
                        if (count($batasDigit) === 2) {
                            $ringkasan['digitMin'] = $batasDigit[0];
                            $ringkasan['digitMaks'] = $batasDigit[1];
                        }
                    }
                    break;
            }
        }

        if ($this->tipe_kolom === TipeKolom::Angka) {
            $ringkasan['numerik'] = true;
        }

        if ($this->apakahKolomJumlahAnggota()) {
            $batas = $this->layanan->batasAnggota();
            $ringkasan['min'] = $batas['min'];
            $ringkasan['max'] = $batas['max'];
            $ringkasan['bulat'] = true;
        }

        if ($this->tipe_kolom === TipeKolom::Tanggal) {
            $ringkasan['tanggal'] = true;
        }

        if ($this->tipe_kolom === TipeKolom::Pilihan && $this->opsiPilihan() !== []) {
            $ringkasan['pilihan'] = $this->opsiPilihan();
        }

        return $ringkasan;
    }

    /**
     * Konfigurasi kolom untuk validasi sisi klien pada formulir pengajuan.
     *
     * @return array<string, mixed>
     */
    public function konfigurasiKlien(): array
    {
        return [
            'label' => $this->label,
            'tipe' => $this->tipe_kolom->value,
            'wajib' => (bool) $this->wajib,
            'kondisi' => empty($this->kondisi_kolom) ? null : [
                'kolom' => $this->kondisi_kolom,
                'nilai' => is_array($this->kondisi_nilai) ? implode(',', $this->kondisi_nilai) : (string) $this->kondisi_nilai,
                'operator' => $this->kondisi_operator ?: '=',
            ],
        ] + $this->ringkasanAturan();
    }

    /**
     * Periksa nilai terisi terhadap aturan kolom (panjang, rentang angka, tanggal, pilihan).
     * Mengembalikan pesan galat berbahasa Indonesia, atau null bila nilai sah.
     */
    public function pesanGalatAturan(mixed $nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        $ringkasan = $this->ringkasanAturan();

        if ($this->nama_kolom === 'ipk' && $ringkasan['numerik']) {
            return self::pesanGalatIpk(
                $nilai,
                $this->label,
                (float) ($ringkasan['min'] ?? 0),
                (float) ($ringkasan['max'] ?? 4),
            );
        }

        if (is_array($nilai)) {
            return null;
        }

        if ($this->apakahKolomJumlahAnggota()) {
            return $this->pesanGalatJumlahAnggota($nilai, $ringkasan['min'], $ringkasan['max']);
        }

        if (in_array($this->nama_kolom, ['tahun_akademik_mulai', 'tahun_akademik_aktif', 'tahun_akademik_pindah'], true) && $ringkasan['pola'] !== null) {
            $teksTahun = trim((string) $nilai);
            if (preg_match('/^\d{4}$/', $teksTahun)) {
                $tahunAwal = (int) $teksTahun;
                if ($tahunAwal >= 2000 && $tahunAwal <= 2100) {
                    return null;
                }
            } elseif (preg_match('/^(\d{4})\/(\d{4})$/', $teksTahun, $cocokTahun)) {
                $tahunAwal = (int) $cocokTahun[1];
                $tahunAkhir = (int) $cocokTahun[2];
                if ($tahunAwal >= 2000 && $tahunAwal <= 2100 && $tahunAkhir === $tahunAwal + 1) {
                    return null;
                }
            }

            return "{$this->label} harus berupa angka tahun yang valid (contoh 2026/2027).";
        }

        $aturan = [];
        if ($ringkasan['numerik']) {
            $aturan[] = 'numeric';
        }
        if ($ringkasan['bulat']) {
            $aturan[] = 'integer';
        }
        if ($ringkasan['tanggal']) {
            $aturan[] = 'date';
        }

        if (! $ringkasan['tanggal']) {
            if ($ringkasan['min'] !== null) {
                $aturan[] = 'min:'.$ringkasan['min'];
            }
            if ($ringkasan['max'] !== null) {
                $aturan[] = 'max:'.$ringkasan['max'];
            }
        }

        if ($ringkasan['pilihan'] !== null) {
            $aturan[] = Rule::in($ringkasan['pilihan']);
        }

        if ($ringkasan['digitMin'] !== null && $ringkasan['digitMaks'] !== null) {
            $aturan[] = 'digits_between:'.$ringkasan['digitMin'].','.$ringkasan['digitMaks'];
        }

        if ($ringkasan['pola'] !== null) {
            $aturan[] = 'regex:~'.str_replace('~', '\~', $ringkasan['pola']).'~';
        }

        $validator = Validator::make(
            [$this->nama_kolom => $nilai],
            [$this->nama_kolom => $aturan],
            [
                'numeric' => ':attribute harus berupa angka.',
                'integer' => ':attribute harus berupa bilangan bulat.',
                'date' => ':attribute harus berupa tanggal yang valid.',
                'min' => [
                    'string' => ':attribute minimal :min karakter.',
                    'numeric' => ':attribute minimal :min.',
                ],
                'max' => [
                    'string' => ':attribute maksimal :max karakter.',
                    'numeric' => ':attribute maksimal :max.',
                ],
                'in' => $this->nama_kolom === 'nilai_ta'
                    ? 'Nilai Tugas Akhir minimal B (pilih A, A-, B+, atau B).'
                    : 'Pilihan pada :attribute tidak valid.',
                'digits_between' => ':attribute harus berupa deretan angka sebanyak :min sampai :max digit.',
                'regex' => ':attribute hanya boleh berisi angka.',
            ],
            [$this->nama_kolom => $this->label],
        );

        return $validator->fails() ? $validator->errors()->first($this->nama_kolom) : null;
    }

    /**
     * Pesan galat untuk isian jumlah anggota tim terhadap batas minimal dan maksimal layanan.
     */
    protected function pesanGalatJumlahAnggota(mixed $nilai, int|float|null $min, int|float|null $max): ?string
    {
        $teks = trim((string) $nilai);

        if (! preg_match('/^[+-]?\d+$/', $teks)) {
            return 'Jumlah anggota tim harus berupa bilangan bulat.';
        }

        $jumlah = (int) $teks;

        if ($min !== null && $jumlah < $min) {
            return "Jumlah anggota tim minimal {$min} orang.";
        }

        if ($max !== null && $jumlah > $max) {
            return "Jumlah anggota tim maksimal {$max} orang.";
        }

        return null;
    }

    /**
     * Periksa apakah kolom ini aktif dievaluasi berdasarkan status aktif kolom dan data masukan formulir.
     * Kondisi berantai: induk bersyarat harus aktif dulu (mis. alamat → jenis tujuan → mode).
     *
     * @param  array<string, mixed>  $formData
     * @param  list<string>  $dikunjungi
     */
    public function apakahAktif(array $formData = [], array $dikunjungi = []): bool
    {
        if ($this->aktif === false) {
            return false;
        }

        return $this->apakahKondisiTerpenuhi($formData, $dikunjungi);
    }

    /**
     * Periksa apakah kondisi tampilan/evaluasi kolom terpenuhi tanpa mengecualikan kolom arsip nonaktif.
     * Digunakan untuk tetap menampilkan data tersimpan lama pada halaman detail pengajuan.
     *
     * @param  array<string, mixed>  $formData
     * @param  list<string>  $dikunjungi
     */
    public function apakahKondisiTerpenuhi(array $formData = [], array $dikunjungi = []): bool
    {
        if (empty($this->kondisi_kolom)) {
            return true;
        }

        if (in_array($this->nama_kolom, $dikunjungi, true)) {
            return true;
        }

        $this->loadMissing('layanan.kolom');
        $induk = $this->layanan?->kolom?->firstWhere('nama_kolom', $this->kondisi_kolom);
        if ($induk instanceof self
            && ! $induk->apakahKondisiTerpenuhi($formData, [...$dikunjungi, $this->nama_kolom])) {
            return false;
        }

        $nilaiAktual = $formData[$this->kondisi_kolom] ?? null;
        $operator = $this->kondisi_operator ?: '=';

        return match ($operator) {
            '=', '==' => (string) $nilaiAktual === (string) $this->kondisi_nilai,
            '!=', '<>' => (string) $nilaiAktual !== (string) $this->kondisi_nilai,
            'in' => in_array($nilaiAktual, is_array($this->kondisi_nilai) ? $this->kondisi_nilai : array_map('trim', explode(',', (string) $this->kondisi_nilai)), true),
            default => (string) $nilaiAktual === (string) $this->kondisi_nilai,
        };
    }
}
