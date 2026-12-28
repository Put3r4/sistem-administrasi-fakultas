<?php

namespace App\Models;

use App\Enums\JenisBerkas;
use App\Enums\KategoriNomorSurat;
use App\Enums\KodeSurat;
use App\Enums\StatusDokumen;
use Database\Factories\DokumenFactory;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Dokumen extends Model
{
    /** @use HasFactory<DokumenFactory> */
    use HasFactory;

    protected $table = 'dokumen';

    public const JENIS_SURAT_PERSETUJUAN_YUDISIUM = 'surat_persetujuan_yudisium';

    public const JENIS_FORMULIR_REMEDIAL = 'formulir_pendaftaran_remedial';

    public const JENIS_KWITANSI_LAYANAN = 'kwitansi_layanan';

    protected $fillable = [
        'uuid',
        'pengajuan_id',
        'jenis_dokumen',
        'nomor_surat',
        'kode_surat',
        'kategori_nomor',
        'nomor_urut',
        'tahun',
        'tahun_akademik',
        'token_qr',
        'kode_kontrol',
        'hash_sha256',
        'path_berkas',
        'ukuran_bita',
        'mime_type',
        'penandatangan_snapshot',
        'tembusan',
        'status',
        'diterbitkan_oleh',
        'diterbitkan_pada',
        'dibatalkan_oleh',
        'dibatalkan_pada',
        'alasan_pembatalan',
        'berkas_dihapus_retensi_pada',
        'menggantikan_dokumen_id',
        'dokumen_pengganti_id',
        'versi_skema_qr',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusDokumen::class,
            'kode_surat' => KodeSurat::class,
            'kategori_nomor' => KategoriNomorSurat::class,
            'penandatangan_snapshot' => 'array',
            'tembusan' => 'array',
            'diterbitkan_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
            'berkas_dihapus_retensi_pada' => 'datetime',
            'nomor_urut' => 'integer',
            'tahun' => 'integer',
            'tahun_akademik' => 'integer',
            'ukuran_bita' => 'integer',
            'versi_skema_qr' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Dokumen $dokumen) {
            if (empty($dokumen->uuid)) {
                $dokumen->uuid = (string) Str::uuid();
            }
            if (empty($dokumen->token_qr)) {
                $dokumen->token_qr = Str::random(32);
            }
        });

        static::deleting(function () {
            throw new DomainException('Dokumen terbit bersifat permanen dan tidak boleh dihapus fisik.');
        });
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function peminjamanRuangan(): HasOne
    {
        return $this->hasOne(PeminjamanRuangan::class, 'dokumen_id');
    }

    public function peminjamanInventaris(): HasOne
    {
        return $this->hasOne(PeminjamanInventaris::class, 'dokumen_id');
    }

    public function tagihanMahasiswa(): HasOne
    {
        return $this->hasOne(TagihanMahasiswa::class, 'dokumen_id');
    }

    public function peminjamanGedungPengantar(): HasOne
    {
        return $this->hasOne(PeminjamanGedung::class, 'dokumen_pengantar_id');
    }

    public function peminjamanGedungIzin(): HasOne
    {
        return $this->hasOne(PeminjamanGedung::class, 'dokumen_izin_id');
    }

    public function diterbitkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterbitkan_oleh');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function menggantikan(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'menggantikan_dokumen_id');
    }

    public function dokumenPengganti(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'dokumen_pengganti_id');
    }

    public function getNomorDokumenAttribute(): string
    {
        return $this->nomor_surat;
    }

    public function getTokenVerifikasiAttribute(): string
    {
        return $this->token_qr;
    }

    public function getTanggalTerbitAttribute(): ?Carbon
    {
        return $this->diterbitkan_pada;
    }

    public function getBerkasIdAttribute(): ?int
    {
        return $this->berkas?->id;
    }

    public function berkas(): HasOne
    {
        return $this->hasOne(Berkas::class, 'pengajuan_id', 'pengajuan_id')
            ->where('jenis', JenisBerkas::DokumenTerbit->value)
            ->latestOfMany();
    }

    /**
     * Cek apakah dokumen masih sah dan berlaku.
     */
    public function isSah(): bool
    {
        return $this->status === StatusDokumen::Sah;
    }

    /**
     * Cek apakah dokumen berstatus provisional (persetujuan fakultas terbit, menunggu kelengkapan TTD/paraf luar).
     */
    public function isMenungguPengesahanLuar(): bool
    {
        return $this->status === StatusDokumen::MenungguPengesahanLuar;
    }

    /**
     * Cek apakah dokumen sedang aktif (baik final Sah maupun menunggu kelengkapan TTD/paraf luar).
     */
    public function isAktifAtauMenungguPengesahanLuar(): bool
    {
        return in_array($this->status, [StatusDokumen::Sah, StatusDokumen::MenungguPengesahanLuar], true);
    }

    /**
     * Cek apakah dokumen telah dibatalkan.
     */
    public function isDibatalkan(): bool
    {
        return $this->status === StatusDokumen::Dibatalkan;
    }

    /**
     * Cek apakah dokumen ini merupakan formulir prasyarat Surat Persetujuan Yudisium (PA & Kaprodi).
     */
    public function isSuratPersetujuanYudisium(): bool
    {
        $kodeRaw = $this->kode_surat instanceof KodeSurat
            ? $this->kode_surat->value
            : (string) ($this->getRawOriginal('kode_surat') ?? '');
        $kode = strtoupper($kodeRaw);
        $jenis = strtolower((string) ($this->jenis_dokumen ?? ''));
        $nomor = (string) ($this->nomor_surat ?? '');

        return $jenis === self::JENIS_SURAT_PERSETUJUAN_YUDISIUM
            || $kode === KodeSurat::SPY->value
            || str_starts_with($nomor, 'FORM-PERSETUJUAN-YUDISIUM/')
            || str_contains($nomor, '/UTS/FRS/SPY/');
    }

    /**
     * Cek apakah dokumen ini merupakan Formulir Pendaftaran Remedial otomatis (Mahasiswa & Kaprodi).
     */
    public function isFormulirRemedial(): bool
    {
        $kodeRaw = $this->kode_surat instanceof KodeSurat
            ? $this->kode_surat->value
            : (string) ($this->getRawOriginal('kode_surat') ?? '');
        $kode = strtoupper($kodeRaw);
        $jenis = strtolower((string) ($this->jenis_dokumen ?? ''));
        $nomor = (string) ($this->nomor_surat ?? '');

        return $jenis === self::JENIS_FORMULIR_REMEDIAL
            || $kode === KodeSurat::FRM->value
            || str_contains($nomor, '/UTS/FRS/FRM/');
    }

    /**
     * Cek apakah dokumen ini merupakan Kwitansi Pembayaran Layanan Administrasi (Cuti, Remedial, Yudisium, dst.).
     */
    public function isKwitansiLayanan(): bool
    {
        $jenis = strtolower((string) ($this->jenis_dokumen ?? ''));
        if ($jenis === self::JENIS_KWITANSI_LAYANAN) {
            return true;
        }

        $kodeRaw = $this->kode_surat instanceof KodeSurat
            ? $this->kode_surat->value
            : (string) ($this->getRawOriginal('kode_surat') ?? '');
        $kode = strtoupper($kodeRaw);

        if (in_array($kode, [KodeSurat::REM->value, KodeSurat::YUD->value, KodeSurat::KWT->value], true)) {
            return true;
        }

        return $kode === KodeSurat::CT->value && $this->pengajuan_id !== null;
    }

    /**
     * Kecualikan kwitansi pembayaran layanan dari relasi surat dinas utama milik pengajuan
     * (agar penerbitan kwitansi tidak dianggap telah menerbitkan surat resmi seperti SKL/FCA).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeBukanKwitansiLayanan(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNull('jenis_dokumen')
                ->orWhere('jenis_dokumen', '!=', self::JENIS_KWITANSI_LAYANAN);
        })->where(function (Builder $q): void {
            $q->whereNull('kode_surat')
                ->orWhereNotIn('kode_surat', [
                    KodeSurat::REM->value,
                    KodeSurat::YUD->value,
                    KodeSurat::KWT->value,
                ]);
        });
    }

    /**
     * Kecualikan form prasyarat (Surat Persetujuan Yudisium & Formulir Remedial) dari arsip dan status surat dinas resmi fakultas.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeBukanSuratPersetujuanYudisium(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereNull('jenis_dokumen')
                ->orWhereNotIn('jenis_dokumen', [
                    self::JENIS_SURAT_PERSETUJUAN_YUDISIUM,
                    self::JENIS_FORMULIR_REMEDIAL,
                ]);
        })
            ->where(function (Builder $q): void {
                $q->whereNull('kode_surat')
                    ->orWhereNotIn('kode_surat', [
                        KodeSurat::SPY->value,
                        KodeSurat::FRM->value,
                    ]);
            })
            ->where(function (Builder $q): void {
                $q->whereNull('nomor_surat')
                    ->orWhere(function (Builder $nomor): void {
                        $nomor->where('nomor_surat', 'not like', 'FORM-PERSETUJUAN-YUDISIUM%')
                            ->where('nomor_surat', 'not like', '%/UTS/FRS/SPY/%')
                            ->where('nomor_surat', 'not like', '%/UTS/FRS/FRM/%');
                    });
            });
    }

    /**
     * Tentukan kategori deret nomor surat efektif untuk dokumen bernomor.
     */
    public function kategoriNomorEfektif(): ?KategoriNomorSurat
    {
        if (! filled($this->nomor_surat) || $this->isSuratPersetujuanYudisium() || $this->isFormulirRemedial()) {
            return null;
        }

        if ($this->kategori_nomor instanceof KategoriNomorSurat) {
            return $this->kategori_nomor;
        }

        if ($this->kode_surat instanceof KodeSurat) {
            return $this->kode_surat->kategoriNomor();
        }

        $jenis = strtolower((string) $this->jenis_dokumen);
        if (in_array($jenis, ['disposisi_ruangan', 'disposisi_inventaris'], true)) {
            return KategoriNomorSurat::Peminjaman;
        }
        if (in_array($jenis, ['kwitansi_tagihan', self::JENIS_KWITANSI_LAYANAN], true)) {
            return KategoriNomorSurat::Keuangan;
        }

        $kode = strtoupper((string) $this->getRawOriginal('kode_surat'));

        return KodeSurat::tryFrom($kode)?->kategoriNomor() ?? KategoriNomorSurat::Permohonan;
    }

    /**
     * Cek apakah dokumen memiliki berkas fisik PDF yang dapat dilihat/diunduh.
     */
    public function punyaBerkasFisik(): bool
    {
        if ($this->berkas_dihapus_retensi_pada !== null) {
            return false;
        }

        return filled($this->path_berkas) || $this->berkas !== null;
    }

    /**
     * Susun label jenis dokumen yang deskriptif untuk seluruh jenis layanan dan disposisi sarpras.
     */
    public function labelJenisDokumen(): string
    {
        if ($this->isSuratPersetujuanYudisium()) {
            return 'Surat Persetujuan Yudisium';
        }

        if ($this->isFormulirRemedial()) {
            return 'Formulir Pendaftaran Remedial';
        }

        if ($this->peminjamanRuangan) {
            return 'Lembar Disposisi Peminjaman Ruangan - '.($this->peminjamanRuangan->ruangan?->nama ?? 'Sarpras');
        }

        if ($this->peminjamanInventaris) {
            // Nomor peminjaman sudah menjadi segmen pertama namaFileUnduhan(); jangan diulang di kategori.
            return 'Lembar Disposisi Peminjaman Inventaris';
        }

        if ($this->isKwitansiLayanan()) {
            $snapshot = is_array($this->penandatangan_snapshot) ? $this->penandatangan_snapshot : [];
            $sumberDana = trim((string) ($snapshot['sumber_dana'] ?? ''));
            if ($sumberDana !== '') {
                return "Kwitansi Pembayaran {$sumberDana}";
            }

            $namaLayanan = trim((string) ($this->pengajuan?->layanan?->nama ?? ''));

            return $namaLayanan !== ''
                ? "Kwitansi Pembayaran {$namaLayanan}"
                : 'Kwitansi Pembayaran Layanan';
        }

        if ($this->tagihanMahasiswa || strtolower((string) ($this->jenis_dokumen ?? '')) === 'kwitansi_tagihan') {
            $tm = $this->tagihanMahasiswa;
            $kategoriTagihan = $tm?->tagihan?->kategori?->label();

            return $kategoriTagihan
                ? "Kwitansi {$kategoriTagihan}"
                : 'Kwitansi Pembayaran Tagihan';
        }

        $jenisTersimpan = trim((string) ($this->jenis_dokumen ?? ''));
        $kodeSurat = $this->kode_surat instanceof KodeSurat ? $this->kode_surat->value : (string) $this->kode_surat;

        // Untuk layanan multi-dokumen (Peminjaman Gedung: PP & PIK), tampilkan judul spesifik tiap surat.
        if (in_array($kodeSurat, [KodeSurat::PP->value, KodeSurat::PIK->value], true)
            && $this->pengajuan?->layanan?->kode === '05_peminjaman_gedung'
            && $jenisTersimpan !== '') {
            return $jenisTersimpan;
        }

        if ($this->pengajuan?->layanan?->nama) {
            return $this->pengajuan->layanan->nama;
        }

        if ($jenisTersimpan !== '' && ! in_array(strtolower($jenisTersimpan), ['disposisi_ruangan', 'disposisi_inventaris', 'surat_keterangan', 'surat_resmi', 'surat_dinas'], true)) {
            return $jenisTersimpan;
        }

        return 'Surat Resmi';
    }

    /**
     * Ambil pengguna pemohon utama dari dokumen (pengajuan layanan maupun disposisi sarpras).
     */
    public function pemohonUtama(): ?User
    {
        return $this->pengajuan?->user
            ?? $this->peminjamanRuangan?->user
            ?? $this->peminjamanInventaris?->user
            ?? $this->tagihanMahasiswa?->user;
    }

    /**
     * Nama berkas unduhan: [Nomor Surat]_[Kategori Surat]_[Nama Pemohon].pdf
     * Contoh: 0002-UTS-FRS-SPP-XII-2026_Surat Permohonan Data Penelitian_Saputra Budiman.pdf
     */
    public function namaFileUnduhan(): string
    {
        $this->loadMissing([
            'pengajuan.layanan',
            'pengajuan.user',
            'peminjamanRuangan.ruangan',
            'peminjamanRuangan.user',
            'peminjamanInventaris.user',
            'tagihanMahasiswa.tagihan',
            'tagihanMahasiswa.user',
        ]);

        $nomor = $this->bersihkanSegmenNamaFile(
            str_replace('/', '-', (string) ($this->nomor_surat ?: 'tanpa-nomor')),
            gantiSpasiDengan: '-'
        );
        $kategori = $this->bersihkanSegmenNamaFile($this->labelJenisDokumen());
        $pemohon = $this->bersihkanSegmenNamaFile($this->namaPemohonUntukBerkas());

        $nama = trim($nomor.'_'.$kategori.'_'.$pemohon, '._ ');

        return ($nama !== '' ? $nama : 'dokumen').'.pdf';
    }

    protected function namaPemohonUntukBerkas(): string
    {
        $dariSnapshot = trim((string) data_get($this->pengajuan?->snapshot_data, 'pemohon.nama', ''));
        if ($dariSnapshot !== '') {
            return $dariSnapshot;
        }

        $pemohon = $this->pemohonUtama();
        if ($pemohon) {
            return trim((string) ($pemohon->nama ?: $pemohon->name ?: ''));
        }

        return 'Pemohon';
    }

    /**
     * Nama berkas unduhan aman untuk Surat Persetujuan Yudisium yang memuat nama akun & NIM.
     */
    public static function namaFileSuratPersetujuanYudisium(Pengajuan $pengajuan): string
    {
        $pengajuan->loadMissing('user.profilMahasiswa');
        $pemohon = $pengajuan->user;

        $bersih = static function (string $teks): string {
            $teks = preg_replace('/[<>:"\/\\\\|?*\x00-\x1F]+/u', ' ', $teks) ?? $teks;
            $teks = str_replace('-', ' ', $teks);
            $teks = preg_replace('/\s+/u', ' ', trim($teks)) ?? trim($teks);

            return trim($teks, " ._\t\n\r\0\x0B");
        };

        $nama = $bersih((string) ($pemohon?->nama ?: $pemohon?->name ?: 'Mahasiswa'));
        $nim = $bersih((string) ($pemohon?->profilMahasiswa?->nim ?? ''));

        $bagian = array_values(array_filter([
            'Surat Persetujuan Yudisium',
            $nama !== '' ? $nama : 'Mahasiswa',
            $nim,
        ], static fn (string $nilai): bool => $nilai !== ''));

        return implode(' ', $bagian).'.pdf';
    }

    /**
     * Buang karakter tidak aman untuk nama berkas lintas OS, tanpa menghapus spasi (kecuali diminta).
     */
    protected function bersihkanSegmenNamaFile(string $teks, string $gantiSpasiDengan = ' '): string
    {
        $teks = preg_replace('/[<>:"\/\\\\|?*\x00-\x1F]+/u', ' ', $teks) ?? $teks;
        $teks = preg_replace('/\s+/u', $gantiSpasiDengan === ' ' ? ' ' : $gantiSpasiDengan, trim($teks)) ?? trim($teks);

        return trim($teks, " ._\t\n\r\0\x0B");
    }
}
