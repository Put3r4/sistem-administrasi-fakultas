<?php

namespace App\Models;

use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\TipeKolom;
use App\Services\NormalisasiService;
use Database\Factories\PengajuanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Pengajuan extends Model
{
    /** @use HasFactory<PengajuanFactory> */
    use HasFactory, HasUuids;

    protected $table = 'pengajuan';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'nomor_tiket',
        'user_id',
        'layanan_id',
        'periode_id',
        'pengajuan_sebelumnya_id',
        'status',
        'langkah_saat_ini',
        'snapshot_data',
        'diproses_oleh',
        'diproses_pada',
        'disetujui_oleh',
        'disetujui_pada',
        'ditolak_oleh',
        'ditolak_pada',
        'alasan_penolakan',
        'permohonan_batal',
        'alasan_permohonan_batal',
        'diunduh_pertama_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusPengajuan::class,
            'snapshot_data' => 'array',
            'diproses_pada' => 'datetime',
            'disetujui_pada' => 'datetime',
            'ditolak_pada' => 'datetime',
            'diunduh_pertama_pada' => 'datetime',
            'permohonan_batal' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Pengajuan $pengajuan) {
            if (empty($pengajuan->id)) {
                $pengajuan->id = (string) Str::uuid();
            }
        });
    }

    /**
     * Saring hanya pengajuan yang sudah resmi diajukan (bukan Draf maupun Dibatalkan).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeBukanDrafAtauDibatalkan(Builder $query): Builder
    {
        return $query->whereNotIn('status', StatusPengajuan::nilaiNonVerifikasi());
    }

    /**
     * Periksa apakah pengajuan berstatus Draf atau Dibatalkan.
     */
    public function adalahDrafAtauDibatalkan(): bool
    {
        $status = $this->status instanceof StatusPengajuan
            ? $this->status
            : StatusPengajuan::tryFrom((string) $this->status);

        return $status !== null && $status->adalahDrafAtauDibatalkan();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class, 'layanan_id');
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_id');
    }

    public function pengajuanSebelumnya(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_sebelumnya_id');
    }

    public function pengajuanBerikutnya(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'pengajuan_sebelumnya_id');
    }

    public function pengajuanTurunan(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'pengajuan_sebelumnya_id');
    }

    public function diprosesOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function ditolakOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditolak_oleh');
    }

    public function anggotaKelompok(): HasMany
    {
        return $this->hasMany(AnggotaKelompok::class, 'pengajuan_id')->orderBy('urutan');
    }

    public function statusPersyaratan(): HasMany
    {
        return $this->hasMany(StatusPersyaratanPengajuan::class, 'pengajuan_id');
    }

    public function berkas(): HasMany
    {
        return $this->hasMany(Berkas::class, 'pengajuan_id');
    }

    public function peminjamanGedung(): HasOne
    {
        return $this->hasOne(PeminjamanGedung::class, 'pengajuan_id');
    }

    public function yudisium(): HasOne
    {
        return $this->hasOne(PendaftaranYudisium::class, 'pengajuan_id');
    }

    public function penilaianPa(): HasMany
    {
        return $this->hasMany(PenilaianPersyaratanPa::class, 'pengajuan_id');
    }

    public function persetujuanDosenPaYudisium(): HasOne
    {
        return $this->hasOne(PersetujuanDosenPaYudisium::class, 'pengajuan_id');
    }

    public function persetujuanDosenPa(): HasOne
    {
        return $this->hasOne(PersetujuanDosenPaYudisium::class, 'pengajuan_id');
    }

    public function berkasAktif(): HasMany
    {
        return $this->hasMany(Berkas::class, 'pengajuan_id')->where('aktif', true);
    }

    public function linimasa(): HasMany
    {
        return $this->hasMany(LinimasaPengajuan::class, 'pengajuan_id')->orderBy('created_at');
    }

    public function catatanInternal(): HasMany
    {
        return $this->hasMany(CatatanInternal::class, 'pengajuan_id')->orderBy('created_at', 'desc');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'pengajuan_id')->orderBy('created_at', 'desc');
    }

    public function dokumenSah(): HasOne
    {
        return $this->hasOne(Dokumen::class, 'pengajuan_id')->where('status', 'Sah');
    }

    /**
     * Seluruh dokumen resmi berstatus Sah milik pengajuan ini (mendukung penerbitan multi-dokumen seperti PP & PIK).
     */
    public function dokumenSahSemua(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'pengajuan_id')
            ->where('status', 'Sah')
            ->orderBy('id');
    }

    /**
     * Kumpulkan seluruh riwayat alasan revisi dan penolakan pada pengajuan ini
     * beserta rantai pengajuan sebelumnya agar tidak hilang saat pengisian ulang.
     *
     * @return list<array{
     *     tipe: string,
     *     label: string,
     *     nomor_tiket: string,
     *     alasan: string,
     *     waktu: string,
     *     aktor: string,
     *     dari_pengajuan_sebelumnya: bool,
     *     timestamp: int
     * }>
     */
    public function riwayatAlasanRevisiDanPenolakan(): array
    {
        $hasil = [];
        $terkunjungi = [];
        $current = $this;
        $kedalaman = 0;

        while ($current && $kedalaman < 10) {
            if (in_array($current->id, $terkunjungi, true)) {
                break;
            }
            $terkunjungi[] = $current->id;
            $kedalaman++;

            $current->loadMissing(['linimasa.pelaku', 'pengajuanSebelumnya']);

            $catatanTercatat = [];
            $dariSebelumnya = $current->id !== $this->id;
            $nomorTiket = $current->nomor_tiket ?? 'DRAF';

            foreach ($current->linimasa as $item) {
                $statusKe = $item->status_ke instanceof StatusPengajuan
                    ? $item->status_ke->value
                    : (string) $item->status_ke;

                if (! in_array($statusKe, [StatusPengajuan::PerluRevisi->value, StatusPengajuan::Ditolak->value], true)) {
                    continue;
                }

                $catatan = trim((string) $item->catatan);
                if ($catatan === '') {
                    continue;
                }

                $catatanTercatat[] = $catatan;
                $isDitolak = $statusKe === StatusPengajuan::Ditolak->value;

                $hasil[] = [
                    'tipe' => $isDitolak ? 'ditolak' : 'revisi',
                    'label' => $isDitolak ? 'Pengajuan Ditolak' : 'Permintaan Revisi',
                    'nomor_tiket' => $nomorTiket,
                    'alasan' => $catatan,
                    'waktu' => $item->created_at
                        ? $item->created_at->setTimezone('Asia/Makassar')->format('d/m/Y · H.i').' WITA'
                        : '-',
                    'aktor' => $item->pelaku?->nama ?? $item->pelaku?->name ?? 'Verifikator',
                    'dari_pengajuan_sebelumnya' => $dariSebelumnya,
                    'timestamp' => $item->created_at?->getTimestamp() ?? 0,
                ];
            }

            $alasanKolom = trim((string) ($current->alasan_penolakan ?? ''));
            if ($alasanKolom !== '' && ! in_array($alasanKolom, $catatanTercatat, true)) {
                $isDitolak = $current->status === StatusPengajuan::Ditolak;
                $waktuFallback = $isDitolak
                    ? ($current->ditolak_pada ?? $current->updated_at)
                    : $current->updated_at;

                $hasil[] = [
                    'tipe' => $isDitolak ? 'ditolak' : 'revisi',
                    'label' => $isDitolak ? 'Pengajuan Ditolak' : 'Permintaan Revisi',
                    'nomor_tiket' => $nomorTiket,
                    'alasan' => $alasanKolom,
                    'waktu' => $waktuFallback
                        ? $waktuFallback->setTimezone('Asia/Makassar')->format('d/m/Y · H.i').' WITA'
                        : '-',
                    'aktor' => $current->ditolakOleh?->nama ?? $current->ditolakOleh?->name ?? 'Verifikator',
                    'dari_pengajuan_sebelumnya' => $dariSebelumnya,
                    'timestamp' => $waktuFallback?->getTimestamp() ?? 0,
                ];
            }

            if ($dariSebelumnya) {
                $hasilTurnitin = $current->snapshot_data['hasil_turnitin'] ?? null;
                if (is_array($hasilTurnitin) && ($hasilTurnitin['status_kelolosan'] ?? null) && ($hasilTurnitin['status_kelolosan'] !== 'LOLOS')) {
                    $persen = $hasilTurnitin['persentase_similaritas'] ?? '-';
                    $anjuran = trim((string) ($hasilTurnitin['keterangan_anjuran'] ?? ''));
                    $teksTurnitin = "Indeks kemiripan Turnitin {$persen}% ({$hasilTurnitin['status_kelolosan']})."
                        .($anjuran !== '' ? ' '.$anjuran : '');

                    $hasil[] = [
                        'tipe' => 'ditolak',
                        'label' => 'Hasil Turnitin Belum Lolos',
                        'nomor_tiket' => $nomorTiket,
                        'alasan' => $teksTurnitin,
                        'waktu' => (string) ($hasilTurnitin['tanggal_pemeriksaan'] ?? '-'),
                        'aktor' => 'Pemeriksa Turnitin',
                        'dari_pengajuan_sebelumnya' => true,
                        'timestamp' => $current->updated_at?->getTimestamp() ?? 0,
                    ];
                }
            }

            $current = $current->pengajuanSebelumnya;
        }

        usort($hasil, static function (array $a, array $b): int {
            return $b['timestamp'] <=> $a['timestamp'];
        });

        return array_values($hasil);
    }

    /**
     * Tentukan peran pemohon pengajuan ('dosen' atau 'mahasiswa').
     */
    public function peranPemohon(?User $pemohon = null): string
    {
        if ($this->layanan?->kelompok === 'dosen') {
            return 'dosen';
        }

        $pemohon = $pemohon ?? $this->user;
        if ($pemohon instanceof User && $pemohon->punyaPeranDiDb(PeranKode::Dosen) && ! $pemohon->punyaPeranDiDb(PeranKode::Mahasiswa)) {
            return 'dosen';
        }

        return 'mahasiswa';
    }

    /**
     * Dapatkan tautan detail pengajuan sesuai konteks pemohon/penerima (Dosen atau Mahasiswa).
     */
    public function tautanDetailUntuk(?object $penerima = null): string
    {
        $isDosen = $this->peranPemohon() === 'dosen'
            || ($penerima instanceof User && $penerima->punyaPeranDiDb(PeranKode::Dosen) && ! $penerima->punyaPeranDiDb(PeranKode::Mahasiswa));

        $rute = $isDosen ? 'dasbor.dosen.pengajuan.show' : 'dasbor.mahasiswa.pengajuan.show';

        return route($rute, $this->id);
    }

    /**
     * Susun rincian isian formulir untuk tampilan detail pengajuan, mengganti ID dosen menjadi nama dosen.
     *
     * @param  list<string>  $kolomDiabaikan
     * @return list<array{kunci: string, label: string, nilai: string, lebar_penuh: bool, gunakan_capitalize: bool}>
     */
    public function rincianFormUntukTampilan(array $kolomDiabaikan = []): array
    {
        $formData = $this->snapshot_data['data_form'] ?? [];
        if (! is_array($formData) || $formData === []) {
            return [];
        }

        $this->loadMissing('layanan.kolom');
        $kolomMap = $this->layanan?->kolom?->keyBy('nama_kolom') ?? collect();

        $dosenIds = [];
        foreach ($formData as $kunci => $nilai) {
            $kunciStr = (string) $kunci;
            if (in_array($kunciStr, $kolomDiabaikan, true) || is_array($nilai)) {
                continue;
            }

            $kolom = $kolomMap->get($kunciStr);
            if ($this->apakahKolomPemilihDosen($kunciStr, $kolom) && $nilai !== null && is_numeric($nilai)) {
                $dosenIds[] = (int) $nilai;
            }
        }

        $dosenIds = array_values(array_unique(array_filter($dosenIds, static fn (int $id): bool => $id > 0)));
        $dosenMap = $dosenIds !== []
            ? User::query()->with('profilDosen')->whereIn('id', $dosenIds)->get()->keyBy('id')
            : collect();

        $pasanganTanggalJam = [
            'tanggal_mulai' => 'waktu_mulai',
            'tanggal_selesai' => 'waktu_selesai',
        ];
        $kunciJamDigabung = [];
        foreach ($pasanganTanggalJam as $kunciTanggal => $kunciJam) {
            if (array_key_exists($kunciTanggal, $formData) || array_key_exists($kunciJam, $formData)) {
                $kunciJamDigabung[] = $kunciJam;
            }
        }

        $normalisasi = app(NormalisasiService::class);
        $rincian = [];
        foreach ($formData as $kunci => $nilai) {
            $kunciStr = (string) $kunci;
            if (
                in_array($kunciStr, $kolomDiabaikan, true)
                || is_array($nilai)
                || $kunciStr === 'pencantuman_penerima'
                || in_array($kunciStr, $kunciJamDigabung, true)
            ) {
                continue;
            }

            $kolom = $kolomMap->get($kunciStr);
            if ($kolom instanceof KolomLayanan && ! $kolom->apakahAktif($formData)) {
                continue;
            }
            if (in_array($kunciStr, ['penerima_gedung'], true)) {
                continue;
            }

            $lebarPenuh = in_array($kunciStr, [
                'keperluan',
                'alasan',
                'judul',
                'instansi_tujuan_alamat',
                'tanggal_mulai',
                'tanggal_selesai',
            ], true);

            if ($this->apakahKolomPemilihDosen($kunciStr, $kolom)) {
                $nilaiTampil = '-';
                if ($nilai !== null && trim((string) $nilai) !== '') {
                    if (is_numeric($nilai)) {
                        $dosen = $dosenMap->get((int) $nilai);
                        $nilaiTampil = $dosen instanceof User ? $this->formatNamaDosen($dosen) : '-';
                    } else {
                        $nilaiTampil = trim((string) $nilai);
                    }
                }

                $rincian[] = [
                    'kunci' => $kunciStr,
                    'label' => $this->labelKolomPemilihDosen($kunciStr, $kolom),
                    'nilai' => $nilaiTampil,
                    'lebar_penuh' => $lebarPenuh,
                    'gunakan_capitalize' => false,
                ];

                continue;
            }

            $labelKolom = ($kolom && trim((string) $kolom->label) !== '')
                ? trim((string) $kolom->label)
                : $this->labelIsianFormulir($kunciStr);

            if (isset($pasanganTanggalJam[$kunciStr])) {
                $kunciJam = $pasanganTanggalJam[$kunciStr];
                $kolomJam = $kolomMap->get($kunciJam);
                if ($kolomJam instanceof KolomLayanan && ! $kolomJam->apakahAktif($formData)) {
                    // Jam tidak aktif: tampilkan tanggal saja.
                    $nilaiBiasa = $this->nilaiIsianFormulirUntukTampilan($kunciStr, $nilai);
                } else {
                    $labelKolom = $this->labelTanggalDanJam($labelKolom, $kunciStr);
                    $nilaiBiasa = $normalisasi->formatTanggalDanJam(
                        $nilai,
                        $formData[$kunciJam] ?? null
                    );
                }
            } elseif ($kolom?->tipe_kolom === TipeKolom::Tanggal) {
                $nilaiBiasa = $normalisasi->formatTanggalPanjang($nilai);
                if ($nilaiBiasa === '') {
                    $nilaiBiasa = '-';
                }
            } else {
                $nilaiBiasa = $this->nilaiIsianFormulirUntukTampilan($kunciStr, $nilai);
            }

            $rincian[] = [
                'kunci' => $kunciStr,
                'label' => $labelKolom,
                'nilai' => $nilaiBiasa,
                'lebar_penuh' => $lebarPenuh,
                'gunakan_capitalize' => $kolom === null && ! in_array($kunciStr, [
                    'pencantuman_penerima',
                    'nama_pimpinan_tujuan',
                    'jabatan_pimpinan_tujuan',
                    'penerima_gedung',
                ], true),
            ];
        }

        return $rincian;
    }

    /**
     * Label gabungan tanggal & jam untuk tampilan ringkasan.
     */
    private function labelTanggalDanJam(string $labelTanggal, string $kunciTanggal): string
    {
        $label = trim($labelTanggal);
        if (str_starts_with($label, 'Tanggal ')) {
            return 'Tanggal & Jam '.substr($label, strlen('Tanggal '));
        }

        return match ($kunciTanggal) {
            'tanggal_mulai' => 'Tanggal & Jam Mulai',
            'tanggal_selesai' => 'Tanggal & Jam Selesai',
            default => 'Tanggal & Jam '.$label,
        };
    }

    /**
     * Periksa apakah suatu kunci isian formulir merupakan kolom pemilih dosen.
     */
    private function apakahKolomPemilihDosen(string $kunci, ?KolomLayanan $kolom): bool
    {
        if ($kolom?->tipe_kolom === TipeKolom::PilihDosen) {
            return true;
        }

        return in_array($kunci, ['pembimbing_1_id', 'pembimbing_2_id', 'dosen_pa_id', 'dosen_pengampu_id'], true);
    }

    /**
     * Tentukan label tampilan yang bersih untuk kolom pemilih dosen.
     */
    private function labelKolomPemilihDosen(string $kunci, ?KolomLayanan $kolom): string
    {
        if ($kolom && trim((string) $kolom->label) !== '') {
            return trim((string) preg_replace('/\s*\(opsional\)\s*$/i', '', $kolom->label));
        }

        return match ($kunci) {
            'pembimbing_1_id' => 'Dosen Pembimbing 1',
            'pembimbing_2_id' => 'Dosen Pembimbing 2',
            'dosen_pa_id' => 'Dosen Pembimbing Akademik',
            'dosen_pengampu_id' => 'Dosen Pengampu',
            default => Str::title(str_replace('_', ' ', (string) preg_replace('/_id$/', '', $kunci))),
        };
    }

    /**
     * Format nama dosen beserta gelarnya tanpa duplikasi atau informasi ID/NIDN.
     */
    private function formatNamaDosen(User $dosen): string
    {
        $nama = trim((string) ($dosen->nama ?? $dosen->name ?? ''));
        $gelar = trim((string) ($dosen->profilDosen?->gelar ?? ''));

        if ($nama !== '' && $gelar !== '' && ! str_contains(mb_strtolower($nama), mb_strtolower($gelar))) {
            return $nama.', '.$gelar;
        }

        return $nama !== '' ? $nama : '-';
    }

    /**
     * Label tampilan untuk kunci isian yang tidak punya definisi kolom layanan.
     */
    private function labelIsianFormulir(string $kunci): string
    {
        return match ($kunci) {
            'pencantuman_penerima' => 'Pencantuman Penerima',
            'nama_pimpinan_tujuan' => 'Nama Pimpinan Tujuan',
            'jabatan_pimpinan_tujuan' => 'Jabatan Tujuan',
            'penerima_gedung' => 'Penerima Surat (Gedung)',
            default => str_replace('_', ' ', $kunci),
        };
    }

    /**
     * Nilai tampilan isian, termasuk pemetaan opsi penerima surat.
     */
    private function nilaiIsianFormulirUntukTampilan(string $kunci, mixed $nilai): string
    {
        if ($nilai === null || (is_string($nilai) && trim($nilai) === '')) {
            return '-';
        }

        if ($kunci === 'pencantuman_penerima') {
            return match ((string) $nilai) {
                'nama_pejabat' => 'Nama Pejabat',
                'instansi' => 'Instansi Tujuan',
                default => (string) $nilai,
            };
        }

        return (string) $nilai;
    }
}
