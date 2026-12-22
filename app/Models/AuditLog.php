<?php

namespace App\Models;

use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    use HasFactory;

    /**
     * Daftar singkatan/akronim yang tetap ditulis kapital penuh saat dinormalisasi.
     *
     * @var array<string, string>
     */
    private const AKRONIM_AKSI = [
        '2fa' => '2FA',
        'frs' => 'FRS',
        'ip' => 'IP',
        'khs' => 'KHS',
        'krs' => 'KRS',
        'ktm' => 'KTM',
        'ktp' => 'KTP',
        'nidn' => 'NIDN',
        'nim' => 'NIM',
        'nip' => 'NIP',
        'pa' => 'PA',
        'pdf' => 'PDF',
        'qr' => 'QR',
        'sk' => 'SK',
        'ta' => 'TA',
        'uts' => 'UTS',
        'wa' => 'WA',
    ];

    /**
     * Kata hubung/depan bahasa Indonesia yang tetap huruf kecil bila bukan kata pertama.
     *
     * @var list<string>
     */
    private const KATA_PENGHUBUNG_AKSI = [
        'atau',
        'dan',
        'dari',
        'di',
        'ke',
        'oleh',
        'pada',
        'untuk',
        'yang',
    ];

    protected $table = 'audit_log';

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $appends = [
        'aksi_label',
    ];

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
     * Label aksi log yang ramah dibaca (tanpa underscore, dipisahkan spasi, huruf awal kapital).
     */
    public function getAksiLabelAttribute(): string
    {
        return self::formatAksi($this->aksi);
    }

    /**
     * Normalisasi kode aksi snake_case menjadi teks spasi dengan huruf awal kapital.
     */
    public static function formatAksi(?string $aksi): string
    {
        $bersih = trim((string) $aksi);
        if ($bersih === '') {
            return '-';
        }

        $bagian = preg_split('/[\s_]+/', $bersih, -1, PREG_SPLIT_NO_EMPTY);
        if (! is_array($bagian) || $bagian === []) {
            return '-';
        }

        $hasil = [];
        foreach ($bagian as $indeks => $kata) {
            $kecil = mb_strtolower($kata, 'UTF-8');

            if (isset(self::AKRONIM_AKSI[$kecil])) {
                $hasil[] = self::AKRONIM_AKSI[$kecil];

                continue;
            }

            if ($indeks > 0 && in_array($kecil, self::KATA_PENGHUBUNG_AKSI, true)) {
                $hasil[] = $kecil;

                continue;
            }

            $hasil[] = Str::ucfirst($kecil);
        }

        return implode(' ', $hasil);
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
