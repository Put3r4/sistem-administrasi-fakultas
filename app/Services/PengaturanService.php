<?php

namespace App\Services;

use App\Models\PengaturanSistem;
use App\Models\Prodi;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class PengaturanService
{
    /**
     * Cache memori per-permintaan (request-scoped in-memory cache).
     *
     * @var array<string, mixed>
     */
    protected static array $inMemoryCache = [];

    /**
     * Nilai default sistem jika belum disetel di basis data.
     *
     * @var array<string, string>
     */
    protected static array $defaultValues = [
        'instansi_nama_fakultas' => 'Fakultas Rekayasa Sistem',
        'instansi_nama_universitas' => 'Universitas Teknologi Sumbawa',
        'kontak_whatsapp_tu' => '6281353840363',
        'kontak_email_tu' => 'frs@uts.ac.id',
        'kontak_alamat' => 'Jl. Raya Olat Maras Batu Alang, Moyo Hulu, Sumbawa, NTB 84371',
        'kontak_peta_lat' => '-8.570304281531843',
        'kontak_peta_lng' => '117.43166316314387',
        'kontak_peta_tautan' => 'https://maps.app.goo.gl/WHgEa5Gvd6cE2tDf7',
        'footer_teks' => 'Dokumen ini diterbitkan secara sah melalui Sistem Informasi Administrasi Terpadu FRS UTS.',
        'bantuan_jam_layanan' => '08.00 - 16.00 WITA',
        'rekening_fakultas_bank' => 'Bank Mandiri',
        'rekening_fakultas_nomor' => '161-00-0766375-5',
        'rekening_fakultas_atas_nama' => 'Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa',
        'yudisium_biaya' => '500000',
        'yudisium_rekening_bank' => '',
        'yudisium_rekening_nomor' => '',
        'yudisium_rekening_atas_nama' => '',
        'yudisium_keterangan_pembayaran' => 'Bukti struk pembayaran yudisium yang diverifikasi melalui Pencatatan & Verifikasi Pembayaran Layanan.',
        'cuti_biaya' => '500000',
        'cuti_rekening_bank' => '',
        'cuti_rekening_nomor' => '',
        'cuti_rekening_atas_nama' => '',
        'skripsi_biaya_default' => '500000',
        'remedial_biaya_per_sks' => '75000',
        'remedial_rekening_bank' => 'Bank Mandiri',
        'remedial_rekening_nomor' => '161-00-0766375-5',
        'remedial_rekening_atas_nama' => 'Fakultas Rekayasa Sistem Universitas Teknologi Sumbawa',
        'ttd_luar_sla_hari' => '30',
        'retensi_berkas_kedaluwarsa_hari' => '30',
        'retensi_draf_hari' => '30',
    ];

    /**
     * Dapatkan nilai pengaturan berdasarkan kunci.
     */
    public function get(string $kunci, mixed $default = null): mixed
    {
        if (array_key_exists($kunci, static::$inMemoryCache)) {
            return static::$inMemoryCache[$kunci];
        }

        if (! Schema::hasTable('pengaturan_sistem')) {
            $defaultFinal = $default ?? (static::$defaultValues[$kunci] ?? null);
            static::$inMemoryCache[$kunci] = $defaultFinal;

            return $defaultFinal;
        }

        $data = Cache::rememberForever("pengaturan_sistem_entry_{$kunci}", function () use ($kunci) {
            $row = PengaturanSistem::where('kunci', $kunci)->first(['nilai']);

            if (! $row) {
                return ['exists' => false, 'nilai' => null];
            }

            return ['exists' => true, 'nilai' => $row->nilai];
        });

        if (is_array($data) && ($data['exists'] ?? false)) {
            $nilai = $data['nilai'];
            static::$inMemoryCache[$kunci] = $nilai;

            return $nilai;
        }

        $defaultFinal = $default ?? (static::$defaultValues[$kunci] ?? null);
        static::$inMemoryCache[$kunci] = $defaultFinal;

        return $defaultFinal;
    }

    /**
     * Simpan atau perbarui nilai pengaturan berdasarkan kunci.
     */
    public function set(string $kunci, mixed $nilai, ?int $userId = null): void
    {
        if (! Schema::hasTable('pengaturan_sistem')) {
            return;
        }

        $pengaturan = PengaturanSistem::where('kunci', $kunci)->first();

        if ($pengaturan) {
            $pengaturan->update([
                'nilai' => $nilai,
                'updated_by' => $userId ?? auth()->id(),
            ]);
        } else {
            PengaturanSistem::create([
                'kunci' => $kunci,
                'nilai' => $nilai,
                'updated_by' => $userId ?? auth()->id(),
            ]);
        }

        $this->forget($kunci);
    }

    /**
     * Hapus kunci tertentu dari cache memori dan cache persistent.
     */
    public function forget(string $kunci): void
    {
        unset(static::$inMemoryCache[$kunci]);
        Cache::forget("pengaturan_sistem_{$kunci}");
        Cache::forget("pengaturan_sistem_rec_{$kunci}");
        Cache::forget("pengaturan_sistem_entry_{$kunci}");
        Cache::forget('pengaturan_sistem_all');
    }

    /**
     * Bersihkan seluruh cache pengaturan.
     */
    public function clearCache(): void
    {
        static::$inMemoryCache = [];
        Cache::forget('pengaturan_sistem_all');

        if (Schema::hasTable('pengaturan_sistem')) {
            $kuncis = PengaturanSistem::pluck('kunci');
            foreach ($kuncis as $k) {
                Cache::forget("pengaturan_sistem_{$k}");
                Cache::forget("pengaturan_sistem_rec_{$k}");
                Cache::forget("pengaturan_sistem_entry_{$k}");
            }
        }
    }

    /**
     * Ambil seluruh pengaturan dalam bentuk array asosiatif [kunci => nilai].
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if (! Schema::hasTable('pengaturan_sistem')) {
            return [];
        }

        return Cache::rememberForever('pengaturan_sistem_all', function () {
            return PengaturanSistem::pluck('nilai', 'kunci')->toArray();
        });
    }

    /**
     * URL tautan langsung ke obrolan WhatsApp Tata Usaha.
     */
    public function whatsappUrl(?string $pesan = null): ?string
    {
        $nomor = $this->get('kontak_whatsapp_tu');

        if (! $nomor) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', (string) $nomor);

        if (empty($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        $baseUrl = "https://wa.me/{$digits}";

        if ($pesan) {
            $baseUrl .= '?text='.urlencode($pesan);
        }

        return $baseUrl;
    }

    /**
     * Format tampilan nomor WhatsApp rapi (+62 813-5384-0363).
     */
    public function whatsappLabel(): ?string
    {
        $nomor = $this->get('kontak_whatsapp_tu');

        if (! $nomor) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', (string) $nomor);

        if (empty($digits)) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        // Format 6281353840363 -> +62 813-5384-0363
        if (str_starts_with($digits, '62') && strlen($digits) >= 11) {
            $prefix = '+62';
            $sisa = substr($digits, 2);
            $part1 = substr($sisa, 0, 3);
            $part2 = substr($sisa, 3, 4);
            $part3 = substr($sisa, 7);

            return "{$prefix} {$part1}-{$part2}".($part3 ? "-{$part3}" : '');
        }

        return "+{$digits}";
    }

    /**
     * URL iframe sematan Google Maps dari koordinat lintang & bujur.
     * Tanpa kunci API, format: https://www.google.com/maps?q=LAT,LNG&z=17&output=embed
     */
    public function googleMapsEmbedUrl(): ?string
    {
        $lat = $this->get('kontak_peta_lat');
        $lng = $this->get('kontak_peta_lng');

        if ($lat === null || $lng === null || $lat === '' || $lng === '') {
            return null;
        }

        return "https://www.google.com/maps?q={$lat},{$lng}&z=17&output=embed";
    }

    /**
     * Tautan buka Google Maps langsung.
     */
    public function googleMapsTautan(): ?string
    {
        $tautan = $this->get('kontak_peta_tautan');

        if (! $tautan) {
            return null;
        }

        // Pastikan hanya menuju maps.app.goo.gl atau google.com/maps
        if (str_contains($tautan, 'maps.app.goo.gl') || str_contains($tautan, 'google.com/maps')) {
            return $tautan;
        }

        return null;
    }

    /**
     * Hitung jarak Haversine dalam meter dari titik koordinat kampus pada pengaturan sistem.
     */
    public function jarakDariKampusMeter(float $lat, float $lng): ?int
    {
        $kampusLat = $this->get('kontak_peta_lat');
        $kampusLng = $this->get('kontak_peta_lng');

        if (! is_numeric($kampusLat) || ! is_numeric($kampusLng)) {
            return null;
        }

        $lat1 = deg2rad((float) $kampusLat);
        $lng1 = deg2rad((float) $kampusLng);
        $lat2 = deg2rad($lat);
        $lng2 = deg2rad($lng);

        $dLat = $lat2 - $lat1;
        $dLng = $lng2 - $lng1;

        $a = sin($dLat / 2) ** 2 + cos($lat1) * cos($lat2) * (sin($dLng / 2) ** 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        $radiusBumi = 6371000.0;

        return (int) round($radiusBumi * $c);
    }

    /**
     * Ambil konfigurasi rekening default Fakultas Rekayasa Sistem (khusus tagihan Skripsi).
     *
     * @return array{nama_bank: string, nomor_rekening: string, atas_nama_rekening: string}
     */
    public function rekeningFakultas(): array
    {
        $bank = trim((string) $this->get('rekening_fakultas_bank', static::$defaultValues['rekening_fakultas_bank']));
        $nomor = trim((string) $this->get('rekening_fakultas_nomor', static::$defaultValues['rekening_fakultas_nomor']));
        $atasNama = trim((string) $this->get('rekening_fakultas_atas_nama', static::$defaultValues['rekening_fakultas_atas_nama']));

        return [
            'nama_bank' => $bank !== '' ? $bank : static::$defaultValues['rekening_fakultas_bank'],
            'nomor_rekening' => $nomor !== '' ? $nomor : static::$defaultValues['rekening_fakultas_nomor'],
            'atas_nama_rekening' => $atasNama !== '' ? $atasNama : static::$defaultValues['rekening_fakultas_atas_nama'],
        ];
    }

    /**
     * Format rekening default fakultas sebagai satu baris teks ringkas.
     */
    public function rekeningFakultasTeks(): string
    {
        $rekening = $this->rekeningFakultas();

        return "{$rekening['nama_bank']} {$rekening['nomor_rekening']} a.n. {$rekening['atas_nama_rekening']}";
    }

    /**
     * Ambil nominal biaya yudisium aktif dalam Rupiah (default Rp 500.000).
     */
    public function biayaYudisium(): int
    {
        $nilai = (int) preg_replace('/\D/', '', (string) $this->get('yudisium_biaya', static::$defaultValues['yudisium_biaya']));

        return $nilai > 0 ? $nilai : (int) static::$defaultValues['yudisium_biaya'];
    }

    /**
     * Ambil nominal default biaya registrasi cuti akademik dalam Rupiah (default Rp 500.000).
     */
    public function biayaCuti(): int
    {
        $nilai = (int) preg_replace('/\D/', '', (string) $this->get('cuti_biaya', static::$defaultValues['cuti_biaya']));

        return $nilai > 0 ? $nilai : (int) static::$defaultValues['cuti_biaya'];
    }

    /**
     * Kunci pengaturan biaya cuti akademik untuk satu program studi.
     */
    public function kunciBiayaCutiProdi(int $prodiId): string
    {
        return "cuti_biaya_prodi_{$prodiId}";
    }

    /**
     * Ambil nominal biaya registrasi cuti akademik per semester untuk program studi tertentu
     * (jatuh ke tarif bawaan fakultas bila prodi belum disetel khusus).
     */
    public function biayaCutiUntukProdi(?int $prodiId): int
    {
        if ($prodiId !== null && $prodiId > 0) {
            $nilaiMentah = $this->get($this->kunciBiayaCutiProdi($prodiId), '');
            $nilai = (int) preg_replace('/\D/', '', (string) $nilaiMentah);
            if ($nilai > 0) {
                return $nilai;
            }
        }

        return $this->biayaCuti();
    }

    /**
     * Daftar konfigurasi tarif biaya cuti akademik per program studi (per semester).
     *
     * @param  Collection<int, Prodi>|null  $daftarProdi
     * @return array<string, array{prodi_id: int, kode: string, nama: string, nominal: int, kustom: bool}>
     */
    public function daftarBiayaCutiPerProdi(?Collection $daftarProdi = null): array
    {
        $prodiList = $daftarProdi ?? (
            Schema::hasTable('prodi')
                ? Prodi::query()->orderBy('nama')->get(['id', 'kode', 'nama'])
                : collect()
        );

        $defaultBiaya = $this->biayaCuti();
        $hasil = [];

        foreach ($prodiList as $prodi) {
            $nilaiMentah = $this->get($this->kunciBiayaCutiProdi((int) $prodi->id), '');
            $nilaiKustom = (int) preg_replace('/\D/', '', (string) $nilaiMentah);

            $hasil[(string) $prodi->id] = [
                'prodi_id' => (int) $prodi->id,
                'kode' => (string) ($prodi->kode ?? ''),
                'nama' => (string) $prodi->nama,
                'nominal' => $nilaiKustom > 0 ? $nilaiKustom : $defaultBiaya,
                'kustom' => $nilaiKustom > 0,
            ];
        }

        return $hasil;
    }

    /**
     * Ambil nominal default tagihan skripsi dalam Rupiah (default Rp 500.000).
     */
    public function biayaSkripsiDefault(): int
    {
        $nilai = (int) preg_replace('/\D/', '', (string) $this->get('skripsi_biaya_default', static::$defaultValues['skripsi_biaya_default']));

        return $nilai > 0 ? $nilai : (int) static::$defaultValues['skripsi_biaya_default'];
    }

    /**
     * Ambil konfigurasi rekening tujuan pembayaran Cuti Akademik (fallback ke rekening default fakultas).
     *
     * @return array{nama_bank: string, nomor_rekening: string, atas_nama_rekening: string}
     */
    public function rekeningCuti(): array
    {
        $fallback = $this->rekeningFakultas();
        $bank = trim((string) $this->get('cuti_rekening_bank', ''));
        $nomor = trim((string) $this->get('cuti_rekening_nomor', ''));
        $atasNama = trim((string) $this->get('cuti_rekening_atas_nama', ''));

        return [
            'nama_bank' => $bank !== '' ? $bank : $fallback['nama_bank'],
            'nomor_rekening' => $nomor !== '' ? $nomor : $fallback['nomor_rekening'],
            'atas_nama_rekening' => $atasNama !== '' ? $atasNama : $fallback['atas_nama_rekening'],
        ];
    }

    /**
     * Format rekening pembayaran Cuti Akademik sebagai satu baris teks ringkas.
     */
    public function rekeningCutiTeks(): string
    {
        $rekening = $this->rekeningCuti();

        return "{$rekening['nama_bank']} {$rekening['nomor_rekening']} a.n. {$rekening['atas_nama_rekening']}";
    }

    /**
     * Ambil konfigurasi rekening tujuan pembayaran Yudisium (fallback ke rekening default fakultas).
     *
     * @return array{nama_bank: string, nomor_rekening: string, atas_nama_rekening: string}
     */
    public function rekeningYudisium(): array
    {
        $fallback = $this->rekeningFakultas();
        $bank = trim((string) $this->get('yudisium_rekening_bank', ''));
        $nomor = trim((string) $this->get('yudisium_rekening_nomor', ''));
        $atasNama = trim((string) $this->get('yudisium_rekening_atas_nama', ''));

        return [
            'nama_bank' => $bank !== '' ? $bank : $fallback['nama_bank'],
            'nomor_rekening' => $nomor !== '' ? $nomor : $fallback['nomor_rekening'],
            'atas_nama_rekening' => $atasNama !== '' ? $atasNama : $fallback['atas_nama_rekening'],
        ];
    }

    /**
     * Format rekening pembayaran Yudisium sebagai satu baris teks ringkas.
     */
    public function rekeningYudisiumTeks(): string
    {
        $rekening = $this->rekeningYudisium();

        return "{$rekening['nama_bank']} {$rekening['nomor_rekening']} a.n. {$rekening['atas_nama_rekening']}";
    }

    /**
     * Ringkasan konfigurasi seluruh pembayaran layanan & tagihan untuk panel terpadu di menu Pembayaran
     * (tidak mencakup Aktif Kuliah Kembali karena tidak ada biaya masuk ke fakultas).
     *
     * @return array<string, array<string, mixed>>
     */
    public function ringkasanPengaturanPembayaran(): array
    {
        $rekCuti = $this->rekeningCuti();
        $rekYudisium = $this->rekeningYudisium();
        $rekRemedial = $this->rekeningRemedial();
        $rekSkripsi = $this->rekeningFakultas();
        $cutiPerProdi = $this->daftarBiayaCutiPerProdi();

        return [
            'cuti' => [
                'label' => 'Cuti Akademik',
                'satuan' => 'per semester (per prodi)',
                'nominal' => $this->biayaCuti(),
                'per_prodi' => $cutiPerProdi,
                'nama_bank' => $rekCuti['nama_bank'],
                'nomor_rekening' => $rekCuti['nomor_rekening'],
                'atas_nama_rekening' => $rekCuti['atas_nama_rekening'],
            ],
            'yudisium' => [
                'label' => 'Yudisium',
                'satuan' => 'per pengajuan',
                'nominal' => $this->biayaYudisium(),
                'nama_bank' => $rekYudisium['nama_bank'],
                'nomor_rekening' => $rekYudisium['nomor_rekening'],
                'atas_nama_rekening' => $rekYudisium['atas_nama_rekening'],
            ],
            'remedial' => [
                'label' => 'Ujian Remedial (per SKS)',
                'satuan' => 'per SKS',
                'nominal' => $this->biayaRemedialPerSks(),
                'nama_bank' => $rekRemedial['nama_bank'],
                'nomor_rekening' => $rekRemedial['nomor_rekening'],
                'atas_nama_rekening' => $rekRemedial['atas_nama_rekening'],
            ],
            'skripsi' => [
                'label' => 'Tagihan Skripsi',
                'satuan' => 'nominal default',
                'nominal' => $this->biayaSkripsiDefault(),
                'nama_bank' => $rekSkripsi['nama_bank'],
                'nomor_rekening' => $rekSkripsi['nomor_rekening'],
                'atas_nama_rekening' => $rekSkripsi['atas_nama_rekening'],
            ],
        ];
    }

    /**
     * Ambil ambang batas kelolosan Turnitin aktif dalam persen (default mengikuti config/pengaturan: 25%).
     */
    public function ambangBatasTurnitin(): int
    {
        $nilaiPengaturan = $this->get('turnitin_ambang_batas_lolos');
        if ($nilaiPengaturan !== null && $nilaiPengaturan !== '' && is_numeric($nilaiPengaturan)) {
            $persen = (int) round((float) $nilaiPengaturan);
            if ($persen >= 1 && $persen <= 100) {
                return $persen;
            }
        }

        $dariConfig = (int) round((float) config('frs.turnitin.ambang_batas_lolos', 25));

        return max(1, min(100, $dariConfig));
    }

    /**
     * Ambil tarif ujian remedial per SKS dalam Rupiah (default Rp 75.000).
     */
    public function biayaRemedialPerSks(): int
    {
        $nilai = (int) preg_replace('/\D/', '', (string) $this->get('remedial_biaya_per_sks', static::$defaultValues['remedial_biaya_per_sks']));

        return $nilai > 0 ? $nilai : (int) static::$defaultValues['remedial_biaya_per_sks'];
    }

    /**
     * Ambil konfigurasi rekening tujuan pembayaran Ujian Remedial (default Bank Mandiri 161-00-0766375-5).
     *
     * @return array{nama_bank: string, nomor_rekening: string, atas_nama_rekening: string}
     */
    public function rekeningRemedial(): array
    {
        $fallback = $this->rekeningFakultas();
        $bank = trim((string) $this->get('remedial_rekening_bank', static::$defaultValues['remedial_rekening_bank']));
        $nomor = trim((string) $this->get('remedial_rekening_nomor', static::$defaultValues['remedial_rekening_nomor']));
        $atasNama = trim((string) $this->get('remedial_rekening_atas_nama', static::$defaultValues['remedial_rekening_atas_nama']));

        return [
            'nama_bank' => $bank !== '' ? $bank : $fallback['nama_bank'],
            'nomor_rekening' => $nomor !== '' ? $nomor : $fallback['nomor_rekening'],
            'atas_nama_rekening' => $atasNama !== '' ? $atasNama : $fallback['atas_nama_rekening'],
        ];
    }

    /**
     * Format rekening pembayaran remedial sebagai satu baris teks ringkas.
     */
    public function rekeningRemedialTeks(): string
    {
        $rekening = $this->rekeningRemedial();

        return "{$rekening['nama_bank']} {$rekening['nomor_rekening']} a.n. {$rekening['atas_nama_rekening']}";
    }

    /**
     * Ambil keterangan/penjelasan pembayaran yudisium yang tampil pada formulir mahasiswa.
     */
    public function keteranganBayarYudisium(): string
    {
        $keterangan = trim((string) $this->get('yudisium_keterangan_pembayaran', static::$defaultValues['yudisium_keterangan_pembayaran']));

        return $keterangan !== '' ? $keterangan : static::$defaultValues['yudisium_keterangan_pembayaran'];
    }

    /**
     * Ambil batas waktu (SLA) pengembalian scan persetujuan pihak luar dalam hari kalender (default 30 hari).
     */
    public function slaTtdLuarHari(): int
    {
        $nilai = (int) $this->get('ttd_luar_sla_hari', static::$defaultValues['ttd_luar_sla_hari']);

        return max(1, min(365, $nilai > 0 ? $nilai : 30));
    }

    /**
     * Ambil masa tenggang retensi berkas fisik pengajuan/dokumen dibatalkan dalam hari kalender (default 30 hari).
     */
    public function retensiBerkasKedaluwarsaHari(): int
    {
        $nilai = (int) $this->get('retensi_berkas_kedaluwarsa_hari', static::$defaultValues['retensi_berkas_kedaluwarsa_hari']);

        return max(1, min(365, $nilai > 0 ? $nilai : 30));
    }

    /**
     * Ambil batas usia draf pengajuan terbengkalai sebelum dihapus penuh dari database dan storage (default 30 hari).
     */
    public function retensiDrafHari(): int
    {
        $nilai = (int) $this->get('retensi_draf_hari', static::$defaultValues['retensi_draf_hari']);

        return max(1, min(365, $nilai > 0 ? $nilai : 30));
    }

    /**
     * Format jarak dalam meter menjadi label ringkas (m atau km).
     */
    public static function formatJarakMeter(?int $meter): ?string
    {
        if ($meter === null || $meter < 0) {
            return null;
        }

        if ($meter < 1000) {
            return "{$meter} m";
        }

        return number_format($meter / 1000, 1, ',', '.').' km';
    }
}
