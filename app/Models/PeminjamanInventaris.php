<?php

namespace App\Models;

use App\Enums\StatusPeminjamanInventaris;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeminjamanInventaris extends Model
{
    use HasFactory;

    protected $table = 'peminjaman_inventaris';

    protected $fillable = [
        'nomor_peminjaman',
        'user_id',
        'tanggal_pinjam',
        'rencana_kembali',
        'tanggal_realisasi_kembali',
        'keperluan',
        'ormawa_id',
        'nama_organisasi',
        'surat_pengantar_berkas_id',
        'status',
        'disetujui_oleh',
        'disetujui_pada',
        'petugas_serah_terima_id',
        'diserahkan_pada',
        'catatan_serah_terima',
        'petugas_pengembalian_id',
        'catatan_pengembalian',
        'alasan_penolakan',
        'penilaian_berkas',
        'dokumen_id',
        'selfie_mulai_berkas_id',
        'selfie_selesai_berkas_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'rencana_kembali' => 'date',
            'tanggal_realisasi_kembali' => 'datetime',
            'status' => StatusPeminjamanInventaris::class,
            'disetujui_pada' => 'datetime',
            'diserahkan_pada' => 'datetime',
            'penilaian_berkas' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function suratPengantar(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'surat_pengantar_berkas_id');
    }

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function petugasSerahTerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_serah_terima_id');
    }

    public function petugasPengembalian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_pengembalian_id');
    }

    public function dokumen(): BelongsTo
    {
        return $this->belongsTo(Dokumen::class, 'dokumen_id');
    }

    public function selfieMulai(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'selfie_mulai_berkas_id');
    }

    public function selfieSelesai(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'selfie_selesai_berkas_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPeminjamanInventaris::class, 'peminjaman_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatPeminjaman::class, 'peminjaman_id')
            ->where('jenis', 'inventaris')
            ->orderBy('created_at');
    }
}
