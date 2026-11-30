<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuditVerifikasiQr extends Model
{
    use HasFactory;

    protected $table = 'audit_verifikasi_qr';

    public $timestamps = false;

    protected $fillable = [
        'token_qr',
        'status_hasil',
        'ip_hash',
        'user_agent',
        'accessed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'accessed_at' => 'datetime',
        ];
    }
}
