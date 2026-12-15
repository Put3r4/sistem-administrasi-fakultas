<?php

namespace App\Models;

use App\Enums\StatusPeminjamanRuangan;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeminjamanRuangan extends Model
{
    use HasFactory;

    protected $table = 'peminjaman_ruangan';

    protected $fillable = [
        'nomor_peminjaman',
        'user_id',
        'ruangan_id',
        'tanggal_pinjam',
        'jam_mulai',
        'jam_selesai',
        'durasi_menit',
        'keperluan',
        'nama_organisasi',
        'surat_pengantar_berkas_id',
        'jumlah_peserta',
        'status',
        'disetujui_oleh',
        'disetujui_pada',
        'alasan_penolakan',
        'penilaian_berkas',
        'catatan_admin',
        'aset_terlampir',
        'dokumen_id',
        'selfie_mulai_berkas_id',
        'selfie_selesai_berkas_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam' => 'date',
            'durasi_menit' => 'integer',
            'jumlah_peserta' => 'integer',
            'status' => StatusPeminjamanRuangan::class,
            'disetujui_pada' => 'datetime',
            'aset_terlampir' => 'array',
            'penilaian_berkas' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function suratPengantar(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'surat_pengantar_berkas_id');
    }

    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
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

    public function riwayat(): HasMany
    {
        return $this->hasMany(RiwayatPeminjaman::class, 'peminjaman_id')
            ->where('jenis', 'ruangan')
            ->orderBy('created_at');
    }
}
