<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PeminjamanGedung extends Model
{
    use HasFactory;

    protected $table = 'peminjaman_gedung';

    protected $fillable = [
        'pengajuan_id',
        'dokumen_pengantar_id',
        'dokumen_izin_id',
        'jenis_pemohon',
        'nama_ormawa',
        'nama_gedung',
        'ruangan_digunakan',
        'agenda_kegiatan',
        'tanggal_mulai',
        'waktu_mulai',
        'tanggal_selesai',
        'waktu_selesai',
        'pejabat_tujuan_nama',
        'pejabat_tujuan_jabatan',
        'instansi_tujuan_alamat',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function dokumenPengantar(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'dokumen_pengantar_id');
    }

    public function dokumenIzin(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'dokumen_izin_id');
    }
}
