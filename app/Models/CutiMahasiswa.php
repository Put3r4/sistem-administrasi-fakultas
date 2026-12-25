<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CutiMahasiswa extends Model
{
    use HasFactory;

    public const JENIS_CUTI_MANDIRI = 'cuti_mandiri';

    public const JENIS_DICUTIKAN_KAMPUS = 'dicutikan_kampus';

    public const JENIS_AKTIF_KEMBALI = 'aktif_kembali';

    public const STATUS_BERLANGSUNG = 'berlangsung';

    public const STATUS_SELESAI = 'selesai';

    protected $table = 'cuti_mahasiswa';

    protected $fillable = [
        'user_id',
        'jenis',
        'status',
        'pengajuan_id',
        'pengajuan_aktif_kembali_id',
        'berkas_sk_id',
        'tagihan_mahasiswa_id',
        'semester_mulai',
        'tahun_akademik_mulai',
        'durasi_semester',
        'tahun_akademik_aktif',
        'alasan',
        'catatan',
        'dicatat_oleh',
        'dimulai_pada',
        'selesai_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'durasi_semester' => 'integer',
            'dimulai_pada' => 'datetime',
            'selesai_pada' => 'datetime',
        ];
    }

    /**
     * Mahasiswa pemilik catatan cuti.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Pengajuan cuti yang menelurkan catatan ini.
     */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    /**
     * Pengajuan aktif kuliah kembali yang menutup cuti.
     */
    public function pengajuanAktifKembali(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_aktif_kembali_id');
    }

    /**
     * Berkas SK Cuti / surat dicutikan kampus yang diunggah saat pencatatan manual.
     */
    public function berkasSk(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_sk_id');
    }

    /**
     * Tagihan biaya cuti akademik yang diterbitkan otomatis saat dicutikan kampus.
     */
    public function tagihanMahasiswa(): BelongsTo
    {
        return $this->belongsTo(TagihanMahasiswa::class, 'tagihan_mahasiswa_id');
    }

    /**
     * Petugas yang mencatat entri (manual atau sistem).
     */
    public function dicatatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }

    /**
     * Label jenis catatan cuti untuk tampilan UI.
     */
    public function labelJenis(): string
    {
        return match ($this->jenis) {
            self::JENIS_CUTI_MANDIRI => 'Cuti Mandiri',
            self::JENIS_DICUTIKAN_KAMPUS => 'Dicutikan Kampus',
            self::JENIS_AKTIF_KEMBALI => 'Aktif Akademik Kembali',
            default => $this->jenis,
        };
    }

    /**
     * Label status catatan cuti.
     */
    public function labelStatus(): string
    {
        return match ($this->status) {
            self::STATUS_BERLANGSUNG => 'Berlangsung',
            self::STATUS_SELESAI => 'Selesai',
            default => $this->status,
        };
    }
}
