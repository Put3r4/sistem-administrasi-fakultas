<?php

namespace App\Models;

use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\TipeKolom;
use App\Services\NormalisasiService;
use App\Services\PersetujuanTtdLuarService;
use Database\Factories\PengajuanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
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
        'nominal_pembayaran',
        'dokumen_kwitansi_id',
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
        'batas_ttd_luar_pada',
        'pengingat_ttd_luar_terkirim_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusPengajuan::class,
            'snapshot_data' => 'array',
            'nominal_pembayaran' => 'integer',
            'diproses_pada' => 'datetime',
            'disetujui_pada' => 'datetime',
            'ditolak_pada' => 'datetime',
            'diunduh_pertama_pada' => 'datetime',
            'batas_ttd_luar_pada' => 'datetime',
            'pengingat_ttd_luar_terkirim_pada' => 'datetime',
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
     * Antrean verifikasi fakultas: Diajukan, Dalam Verifikasi, atau Disetujui tanpa dokumen sah (layanan butuh PDF).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeAntreanVerifikasi(Builder $query): Builder
    {
        return $query->bukanDrafAtauDibatalkan()
            ->where(function (Builder $q) {
                $q->whereIn('status', [
                    StatusPengajuan::Diajukan,
                    StatusPengajuan::DalamVerifikasi,
                    StatusPengajuan::MenungguKonfirmasiAkhir,
                ])->orWhere(function (Builder $sub) {
                    $sub->where('status', StatusPengajuan::Disetujui)
                        ->whereHas('layanan', fn ($lq) => $lq->where('kerangka_pdf', '!=', 'tanpa_dokumen'))
                        ->whereDoesntHave('dokumenTerbitAktif');
                });
            });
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

    /**
     * Cuplikan jejak linimasa untuk tampilan trail (urut kronologis, batasi entri terbaru).
     *
     * @return array{
     *     items: list<array{status: string, judul: string, waktu: string, aktor: string, catatan: ?string}>,
     *     total: int,
     *     dipotong: bool
     * }
     */
    public function cuplikanLinimasa(int $batas = 5): array
    {
        $batas = max(1, $batas);

        if ($this->relationLoaded('linimasa')) {
            $semua = $this->linimasa->sortBy('created_at')->values();
            $total = $semua->count();
            $cuplikan = $semua->slice(max(0, $total - $batas))->values();
        } else {
            $total = $this->linimasa()->count();
            $cuplikan = $this->linimasa()
                ->with('pelaku')
                ->reorder()
                ->orderByDesc('created_at')
                ->limit($batas)
                ->get()
                ->sortBy('created_at')
                ->values();
        }

        $items = $cuplikan
            ->map(fn (LinimasaPengajuan $entri): array => $this->formatEntriLinimasa($entri))
            ->all();

        return [
            'items' => $items,
            'total' => $total,
            'dipotong' => $total > $batas,
        ];
    }

    /**
     * Format satu entri linimasa untuk komponen x-linimasa dengan status tampilan yang bermakna
     * (menghindari lencana "Draf" pada aktivitas verifikasi PA / Kaprodi yudisium).
     *
     * @return array{
     *     status: string|null,
     *     label: string|null,
     *     varian: string|null,
     *     judul: string,
     *     waktu: string,
     *     aktor: string,
     *     catatan: string|null,
     * }
     */
    public function formatEntriLinimasa(LinimasaPengajuan $entri): array
    {
        $statusKe = $entri->status_ke;
        if ($statusKe instanceof \BackedEnum) {
            $statusKe = $statusKe->value;
        }
        $statusTeks = trim((string) ($statusKe ?? ''));
        $aksi = (string) ($entri->aksi ?: 'Perubahan status pengajuan');

        $statusTampil = $statusTeks !== '' ? $statusTeks : 'Proses';
        $labelTampil = null;
        $varianTampil = null;

        if ($this->adalahLayananYudisium() && strcasecmp($statusTeks, StatusPengajuan::Draf->value) === 0) {
            $aksiKecil = mb_strtolower($aksi);

            if (str_contains($aksiKecil, 'kirim data yudisium ke dosen pa')) {
                $statusTampil = 'menunggu';
                $labelTampil = 'Verifikasi PA';
                $varianTampil = 'info';
            } elseif (str_contains($aksiKecil, 'keputusan pa') && str_contains($aksiKecil, 'disetujui')) {
                $statusTampil = 'disetujui';
                $labelTampil = 'Disetujui PA';
                $varianTampil = 'sukses';
            } elseif (str_contains($aksiKecil, 'keputusan pa') && (str_contains($aksiKecil, 'ditolak') || str_contains($aksiKecil, 'revisi') || str_contains($aksiKecil, 'dikembalikan'))) {
                $statusTampil = 'perlu_revisi';
                $labelTampil = 'Revisi Mahasiswa';
                $varianTampil = 'peringatan';
            } elseif (str_contains($aksiKecil, 'keputusan kaprodi') && str_contains($aksiKecil, 'disetujui')) {
                $statusTampil = 'disetujui';
                $labelTampil = 'Disetujui Kaprodi';
                $varianTampil = 'sukses';
            } elseif (str_contains($aksiKecil, 'keputusan kaprodi') && (str_contains($aksiKecil, 'ditolak') || str_contains($aksiKecil, 'revisi') || str_contains($aksiKecil, 'dikembalikan'))) {
                $statusTampil = 'perlu_revisi';
                $labelTampil = 'Revisi Mahasiswa';
                $varianTampil = 'peringatan';
            } elseif (str_contains($aksiKecil, 'verifikasi surat persetujuan yudisium')) {
                $disetujui = str_contains($aksiKecil, 'disetujui');
                $statusTampil = $disetujui ? 'disetujui' : 'perlu_revisi';
                $labelTampil = $disetujui ? 'Disetujui PA' : 'Revisi Mahasiswa';
                $varianTampil = $disetujui ? 'sukses' : 'peringatan';
            } elseif (str_contains($aksiKecil, 'penilaian pa')) {
                $ditolak = str_contains($aksiKecil, 'ditolak');
                $statusTampil = $ditolak ? 'perlu_revisi' : 'sesuai';
                $labelTampil = $ditolak ? 'Revisi Berkas' : 'Sesuai';
                $varianTampil = $ditolak ? 'peringatan' : 'sukses';
            } else {
                $statusTampil = null;
            }
        }

        return [
            'status' => $statusTampil,
            'label' => $labelTampil,
            'varian' => $varianTampil,
            'judul' => $aksi,
            'waktu' => $entri->created_at
                ? $entri->created_at->timezone('Asia/Makassar')->format('d/m/Y · H:i').' WITA'
                : '-',
            'aktor' => $entri->pelaku?->nama ?? $entri->pelaku?->name ?? 'Sistem',
            'catatan' => $entri->catatan,
        ];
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
        return $this->hasOne(Dokumen::class, 'pengajuan_id')
            ->where('status', 'Sah')
            ->bukanSuratPersetujuanYudisium()
            ->bukanKwitansiLayanan();
    }

    /**
     * Dokumen resmi aktif (baik Sah final maupun Menunggu Pengesahan Luar).
     */
    public function dokumenTerbitAktif(): HasOne
    {
        return $this->hasOne(Dokumen::class, 'pengajuan_id')
            ->whereIn('status', ['Sah', 'Menunggu Pengesahan Luar'])
            ->bukanSuratPersetujuanYudisium()
            ->bukanKwitansiLayanan()
            ->latestOfMany();
    }

    /**
     * Seluruh dokumen resmi berstatus Sah milik pengajuan ini (mendukung penerbitan multi-dokumen seperti PP & PIK).
     */
    public function dokumenSahSemua(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'pengajuan_id')
            ->where('status', 'Sah')
            ->bukanSuratPersetujuanYudisium()
            ->bukanKwitansiLayanan()
            ->orderBy('id');
    }

    /**
     * Seluruh dokumen resmi aktif (Sah atau Menunggu Pengesahan Luar).
     */
    public function dokumenTerbitAktifSemua(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'pengajuan_id')
            ->whereIn('status', ['Sah', 'Menunggu Pengesahan Luar'])
            ->bukanSuratPersetujuanYudisium()
            ->bukanKwitansiLayanan()
            ->orderBy('id');
    }

    /**
     * Dokumen Kwitansi Pembayaran Layanan resmi ber-QR untuk pengajuan berbayar ini.
     */
    public function dokumenKwitansi(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'dokumen_kwitansi_id');
    }

    /**
     * Dokumen Formulir Pendaftaran Remedial terbaru yang masih berstatus Sah.
     */
    public function dokumenFormulirRemedial(): HasOne
    {
        return $this->hasOne(Dokumen::class, 'pengajuan_id')
            ->where('jenis_dokumen', Dokumen::JENIS_FORMULIR_REMEDIAL)
            ->where('status', 'Sah')
            ->latestOfMany();
    }

    /**
     * Cek apakah pengajuan ini merupakan layanan Pendaftaran Ujian Remedial (17_18).
     */
    public function adalahLayananRemedial(): bool
    {
        return $this->layanan?->kode === '17_18' || $this->layanan?->slug === 'remedial';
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
                    $persen = self::bulatkanPersentaseTurnitin($hasilTurnitin['persentase_similaritas'] ?? null) ?? '-';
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
            if ($kolom instanceof KolomLayanan && ! $kolom->apakahKondisiTerpenuhi($formData)) {
                continue;
            }
            if (in_array($kunciStr, ['penerima_gedung'], true)) {
                continue;
            }

            if ($kunciStr === 'pengajuan_sebelumnya_id') {
                $idSebelumnya = trim((string) ($nilai ?? ''));
                if ($idSebelumnya === '') {
                    continue;
                }

                $nomorTiketSebelumnya = ($this->pengajuan_sebelumnya_id === $idSebelumnya)
                    ? $this->pengajuanSebelumnya?->nomor_tiket
                    : self::query()->where('id', $idSebelumnya)->value('nomor_tiket');

                $rincian[] = [
                    'kunci' => $kunciStr,
                    'label' => 'Tiket Pengajuan Sebelumnya',
                    'nilai' => $nomorTiketSebelumnya ?: $idSebelumnya,
                    'lebar_penuh' => false,
                    'gunakan_capitalize' => false,
                ];

                continue;
            }

            $lebarPenuh = in_array($kunciStr, [
                'keperluan',
                'alasan',
                'judul',
                'judul_tugas',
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
            'pembimbing_1_id' => 'Dosen Pembimbing Tugas Akhir',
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

        if ($kunci === 'pengajuan_ke' && is_numeric($nilai) && (int) $nilai >= 1) {
            return 'Ke-'.(int) $nilai;
        }

        return (string) $nilai;
    }

    /**
     * Ambil berkas laporan asli Turnitin (aktif & riwayat versi sebelumnya).
     * Mendukung referensi snapshot `hasil_turnitin.laporan_berkas_id` serta fallback slot `KelasBerkas::Admin`.
     *
     * @return array{aktif: Berkas|null, riwayat: Collection<int, Berkas>}
     */
    public function resolusiLaporanTurnitin(): array
    {
        $berkasSemua = $this->relationLoaded('berkas')
            ? $this->berkas
            : $this->berkas()->with(['persyaratan', 'diunggahOleh'])->get();

        $laporanIdSnapshot = $this->snapshot_data['hasil_turnitin']['laporan_berkas_id'] ?? null;

        $kandidat = $berkasSemua
            ->filter(static function (Berkas $berkas) use ($laporanIdSnapshot): bool {
                $persyaratan = $berkas->persyaratan;
                $slotAdmin = $persyaratan !== null
                    && ($persyaratan->kelas_berkas === KelasBerkas::Admin || $persyaratan->kode_slot === 'turnitin_laporan');

                return $slotAdmin || ($laporanIdSnapshot !== null && (string) $berkas->id === (string) $laporanIdSnapshot);
            })
            ->sort(static function (Berkas $a, Berkas $b): int {
                $cmpVersi = (int) $b->versi <=> (int) $a->versi;

                return $cmpVersi !== 0 ? $cmpVersi : ((int) $b->id <=> (int) $a->id);
            })
            ->values();

        if ($laporanIdSnapshot !== null && ! $kandidat->contains(fn (Berkas $b): bool => (string) $b->id === (string) $laporanIdSnapshot)) {
            $dariDb = Berkas::with(['persyaratan', 'diunggahOleh'])
                ->where('id', $laporanIdSnapshot)
                ->where('pengajuan_id', $this->id)
                ->first();

            if ($dariDb instanceof Berkas) {
                $kandidat->prepend($dariDb);
            }
        }

        $kandidat = $kandidat
            ->unique(static fn (Berkas $b): int => (int) $b->id)
            ->values();

        $aktif = $kandidat->firstWhere('aktif', true);
        if ($laporanIdSnapshot !== null) {
            $snapshotBerkas = $kandidat->first(fn (Berkas $b): bool => (string) $b->id === (string) $laporanIdSnapshot);
            if ($snapshotBerkas instanceof Berkas && ($snapshotBerkas->aktif || ! $aktif)) {
                $aktif = $snapshotBerkas;
            }
        }

        $riwayat = $aktif instanceof Berkas
            ? $kandidat
                ->reject(fn (Berkas $b): bool => (string) $b->id === (string) $aktif->id)
                ->take(1)
                ->values()
            : collect();

        return [
            'aktif' => $aktif instanceof Berkas ? $aktif : null,
            'riwayat' => $riwayat,
        ];
    }

    /**
     * Normalisasi nilai persentase kemiripan Turnitin menjadi angka bulat tanpa koma (0-100).
     */
    public static function bulatkanPersentaseTurnitin(mixed $nilai): ?int
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        if (is_string($nilai)) {
            $nilai = str_replace(',', '.', trim($nilai));
        }

        if (! is_numeric($nilai)) {
            return null;
        }

        return max(0, min(100, (int) round((float) $nilai)));
    }

    /**
     * Tentukan apakah pengajuan ini merupakan Layanan 15_16 (Pendaftaran & Syarat Yudisium).
     */
    public function adalahLayananYudisium(): bool
    {
        return $this->layanan?->kode === '15_16' || $this->layanan?->slug === 'yudisium';
    }

    /**
     * Tentukan apakah pengajuan ini merupakan Layanan 12 (Permohonan Pindah Universitas).
     */
    public function adalahLayananPindahUniversitas(): bool
    {
        return $this->layanan?->kode === '12' || $this->layanan?->slug === 'pindah-universitas';
    }

    /**
     * Periksa apakah pengajuan ini menggunakan alur 2-tahap (TTD Dekan -> unggah scan TTD/paraf luar -> Konfirmasi).
     */
    public function butuhAlurTtdLuar(): bool
    {
        return (bool) $this->layanan?->butuhTtdLuarPascaDekan();
    }

    /**
     * Nomor langkah aktif pada Stepper 4 Tahap TTD Luar:
     * 1 = Isian Formulir, 2 = Unggah Berkas, 3 = Kirim Persetujuan, 4 = Konfirmasi, 5 = Seluruh langkah selesai.
     * Mengembalikan null jika pengajuan dibatalkan atau ditolak.
     */
    public function langkahStepperTtdLuar(): ?int
    {
        $status = $this->status instanceof StatusPengajuan
            ? $this->status
            : StatusPengajuan::tryFrom((string) $this->status);

        return match ($status) {
            StatusPengajuan::Draf => 1,
            StatusPengajuan::PerluRevisi => 2,
            StatusPengajuan::Diajukan,
            StatusPengajuan::DalamVerifikasi,
            StatusPengajuan::Disetujui,
            StatusPengajuan::MenungguTtdLuar => 3,
            StatusPengajuan::MenungguKonfirmasiAkhir => 4,
            StatusPengajuan::Selesai,
            StatusPengajuan::Diterbitkan => 5,
            default => null,
        };
    }

    /**
     * Tentukan apakah pengajuan ini merupakan Layanan 13 (Cek Plagiasi Turnitin).
     */
    public function adalahLayananTurnitin(): bool
    {
        return $this->layanan?->kode === '13' || $this->layanan?->slug === 'cek-turnitin';
    }

    /**
     * Apakah pengajuan Turnitin sedang berada di Tahap 2 (Diproses / Uji Turnitin).
     */
    public function sedangDiprosesTurnitin(): bool
    {
        return $this->adalahLayananTurnitin() && $this->status === StatusPengajuan::Disetujui;
    }

    /**
     * Apakah pengajuan Turnitin telah mencapai Tahap 3 (Selesai / Diterbitkan).
     */
    public function sudahSelesaiTurnitin(): bool
    {
        return $this->adalahLayananTurnitin()
            && in_array($this->status, [StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai], true);
    }

    /**
     * Nomor langkah stepper Turnitin (1 = Diajukan, 2 = Diproses, 3 = Selesai).
     * Mengembalikan null jika di luar alur normal (Draf / Dibatalkan).
     */
    public function langkahStepperTurnitin(): ?int
    {
        $status = $this->status instanceof StatusPengajuan
            ? $this->status
            : StatusPengajuan::tryFrom((string) $this->status);

        return match ($status) {
            StatusPengajuan::Diajukan,
            StatusPengajuan::DalamVerifikasi,
            StatusPengajuan::PerluRevisi,
            StatusPengajuan::Ditolak => 1,
            StatusPengajuan::Disetujui => 2,
            StatusPengajuan::Diterbitkan,
            StatusPengajuan::Selesai => 3,
            default => null,
        };
    }

    /**
     * Label & varian badge kontekstual untuk tampilan status (khusus Layanan 13).
     *
     * @return array{label: string|null, varian: string|null}
     */
    public function badgeStatusTampilan(): array
    {
        if ($this->butuhAlurTtdLuar()) {
            $konfigTtdLuar = app(PersetujuanTtdLuarService::class)->konfigurasiAlur($this);

            return match ($this->status) {
                StatusPengajuan::MenungguTtdLuar => [
                    'label' => $konfigTtdLuar['label_status_menunggu_ttd'],
                    'varian' => 'peringatan',
                ],
                StatusPengajuan::MenungguKonfirmasiAkhir => [
                    'label' => 'Menunggu Konfirmasi Akhir',
                    'varian' => 'info',
                ],
                StatusPengajuan::Selesai => [
                    'label' => 'Selesai · Dokumen Sah Lengkap',
                    'varian' => 'sukses',
                ],
                default => ['label' => null, 'varian' => null],
            };
        }

        if (! $this->adalahLayananTurnitin()) {
            return ['label' => null, 'varian' => null];
        }

        return match ($this->status) {
            StatusPengajuan::Disetujui => [
                'label' => 'Diproses (Uji Turnitin)',
                'varian' => 'info',
            ],
            StatusPengajuan::Diterbitkan => [
                'label' => 'Selesai · Diterbitkan',
                'varian' => 'sukses',
            ],
            default => ['label' => null, 'varian' => null],
        };
    }
}
