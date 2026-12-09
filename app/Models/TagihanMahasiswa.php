<?php

namespace App\Models;

use App\Enums\StatusTagihan;
use App\Enums\StatusTagihanMahasiswa;
use Carbon\CarbonInterface;
use Database\Factories\TagihanMahasiswaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class TagihanMahasiswa extends Model
{
    /** @use HasFactory<TagihanMahasiswaFactory> */
    use HasFactory;

    protected $table = 'tagihan_mahasiswa';

    protected $fillable = [
        'uuid',
        'tagihan_id',
        'tagihan_prodi_id',
        'user_id',
        'rincian_snapshot',
        'nominal_total',
        'status',
        'tanggal_transfer',
        'berkas_krs_id',
        'berkas_bukti_transfer_id',
        'berkas_bukti_siakad_id',
        'diajukan_pada',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'catatan_verifikasi',
        'dokumen_id',
        'batas_bayar_khusus',
        'dibuka_kembali_oleh',
        'dibuka_kembali_pada',
        'alasan_buka_kembali',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rincian_snapshot' => 'array',
            'nominal_total' => 'integer',
            'status' => StatusTagihanMahasiswa::class,
            'tanggal_transfer' => 'date',
            'diajukan_pada' => 'datetime',
            'diverifikasi_pada' => 'datetime',
            'batas_bayar_khusus' => 'date',
            'dibuka_kembali_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TagihanMahasiswa $tagihanMahasiswa): void {
            if (empty($tagihanMahasiswa->uuid)) {
                $tagihanMahasiswa->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }

    public function tagihanProdi(): BelongsTo
    {
        return $this->belongsTo(TagihanProdi::class, 'tagihan_prodi_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function berkasKrs(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_krs_id');
    }

    public function berkasBuktiTransfer(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_bukti_transfer_id');
    }

    public function berkasBuktiSiakad(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_bukti_siakad_id');
    }

    public function diverifikasiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function dibukaKembaliOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuka_kembali_oleh');
    }

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'dokumen_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatTagihanMahasiswa::class, 'tagihan_mahasiswa_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Tanggal batas bayar efektif (memprioritaskan perpanjangan khusus mahasiswa bila ada).
     */
    public function batasBayarEfektif(): ?Carbon
    {
        return $this->batas_bayar_khusus ?? $this->tagihan?->batas_bayar;
    }

    /**
     * Periksa apakah tanggal acuan sudah melewati batas bayar efektif (zona WITA).
     */
    public function sudahMelewatiBatasBayar(?CarbonInterface $acuan = null): bool
    {
        $batas = $this->batasBayarEfektif();
        if (! $batas) {
            return false;
        }

        $tanggalAcuan = ($acuan ?? now('Asia/Makassar'))->copy()->timezone('Asia/Makassar')->toDateString();

        return $tanggalAcuan > $batas->toDateString();
    }

    /**
     * Apakah mahasiswa diperbolehkan mengirim / mengunggah ulang bukti pembayaran saat ini.
     */
    public function bisaDikirimPembayaran(): bool
    {
        return $this->tagihan?->status === StatusTagihan::Aktif
            && $this->status->apakahBisaDibayar()
            && ! $this->sudahMelewatiBatasBayar();
    }

    /**
     * Gabungkan nama item dari snapshot menjadi satu teks ringkas.
     */
    public function ringkasanItemTeks(): string
    {
        $items = is_array($this->rincian_snapshot) ? $this->rincian_snapshot : [];

        return collect($items)
            ->pluck('nama_item')
            ->filter(fn ($nama): bool => filled($nama))
            ->implode(', ');
    }
}
