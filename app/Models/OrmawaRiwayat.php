<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrmawaRiwayat extends Model
{
    use HasFactory;

    protected $table = 'ormawa_riwayat';

    protected $fillable = [
        'ormawa_id',
        'pengajuan_id',
        'jenis_perubahan',
        'ringkasan',
        'perubahan_data',
        'daftar_dokumen',
        'catatan',
        'pelaku_id',
        'waktu',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'perubahan_data' => 'array',
            'daftar_dokumen' => 'array',
            'waktu' => 'datetime',
        ];
    }

    /**
     * Petakan kunci kolom database ke label bahasa Indonesia yang ramah dibaca.
     */
    public static function labelKolom(string $kolom): string
    {
        return match ($kolom) {
            'nama' => 'Nama Organisasi',
            'jenis' => 'Jenis Ormawa',
            'periode_kepengurusan' => 'Periode Kepengurusan',
            'nama_penanggung_jawab' => 'Penanggung Jawab',
            'nim_penanggung_jawab' => 'NIM Penanggung Jawab',
            'prodi_penanggung_jawab' => 'Program Studi',
            'nomor_sk' => 'Nomor SK',
            'tanggal_sk' => 'Tanggal SK',
            'status' => 'Status',
            'catatan' => 'Catatan',
            default => ucfirst(str_replace('_', ' ', $kolom)),
        };
    }

    /**
     * Organisasi mahasiswa terkait.
     */
    public function ormawa(): BelongsTo
    {
        return $this->belongsTo(Ormawa::class, 'ormawa_id');
    }

    /**
     * Pengajuan SK Ormawa terkait (jika ada).
     */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    /**
     * Pelaku perubahan data / dokumen.
     */
    public function pelaku(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelaku_id');
    }
}
