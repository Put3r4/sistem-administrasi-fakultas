<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'audit_log';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'nama_pelaku',
        'aksi',
        'objek_tipe',
        'objek_id',
        'data',
        'ip_hash',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new DomainException('Audit log bersifat immutable dan tidak boleh diubah.');
        });

        static::deleting(function () {
            throw new DomainException('Audit log bersifat immutable dan tidak boleh dihapus.');
        });
    }

    /**
     * Pelaku aksi (jika ada).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Helper untuk mencatat log audit sistem.
     */
    public static function catat(
        string $aksi,
        ?string $objekTipe = null,
        ?string $objekId = null,
        array $data = [],
        ?User $pelaku = null,
        ?string $ip = null,
    ): self {
        $user = $pelaku ?? (auth()->check() ? auth()->user() : null);

        $ipAddress = $ip ?? request()?->ip();
        $ipHash = $ipAddress ? hash('sha256', $ipAddress) : null;

        return static::create([
            'user_id' => $user?->id,
            'nama_pelaku' => $user?->nama ?? 'Sistem',
            'aksi' => $aksi,
            'objek_tipe' => $objekTipe,
            'objek_id' => $objekId,
            'data' => $data,
            'ip_hash' => $ipHash,
            'created_at' => now(),
        ]);
    }

    /**
     * Helper khusus pencatatan log audit untuk objek Pengajuan.
     */
    public static function catatPengajuan(
        Pengajuan $pengajuan,
        string $aksi,
        array $data = [],
        ?User $pelaku = null,
    ): self {
        return static::catat(
            aksi: $aksi,
            objekTipe: 'pengajuan',
            objekId: (string) $pengajuan->id,
            data: array_merge([
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'status' => $pengajuan->status?->value ?? (string) $pengajuan->status,
                'layanan_id' => $pengajuan->layanan_id,
            ], $data),
            pelaku: $pelaku,
        );
    }

    /**
     * Helper khusus pencatatan log audit untuk objek Dokumen resmi.
     */
    public static function catatDokumen(
        Dokumen $dokumen,
        string $aksi,
        array $data = [],
        ?User $pelaku = null,
    ): self {
        return static::catat(
            aksi: $aksi,
            objekTipe: 'dokumen',
            objekId: (string) $dokumen->id,
            data: array_merge([
                'nomor_surat' => $dokumen->nomor_surat,
                'kode_surat' => $dokumen->kode_surat?->value ?? (string) $dokumen->kode_surat,
                'token_qr' => $dokumen->token_qr,
                'status' => $dokumen->status?->value ?? (string) $dokumen->status,
            ], $data),
            pelaku: $pelaku,
        );
    }
}
