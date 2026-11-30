<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgendaKalender extends Model
{
    use HasFactory;

    protected $table = 'agenda_kalender';

    protected $fillable = [
        'periode_id',
        'judul',
        'kategori',
        'tanggal_mulai',
        'tanggal_selesai',
        'deskripsi',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'urutan' => 'integer',
        ];
    }

    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeAkademik::class, 'periode_id');
    }

    /**
     * Cek apakah agenda ini sedang berlangsung hari ini.
     */
    public function apakahBerlangsung(): bool
    {
        $today = Carbon::today('Asia/Makassar');

        return $today->gte($this->tanggal_mulai) && $today->lte($this->tanggal_selesai);
    }

    /**
     * Cek apakah agenda ini akan datang di masa depan.
     */
    public function apakahAkanDatang(): bool
    {
        $today = Carbon::today('Asia/Makassar');

        return $today->lt($this->tanggal_mulai);
    }

    /**
     * Cek apakah agenda ini sudah selesai.
     */
    public function apakahSelesai(): bool
    {
        $today = Carbon::today('Asia/Makassar');

        return $today->gt($this->tanggal_selesai);
    }

    /**
     * Dapatkan status aktivitas agenda.
     */
    public function getStatusKegiatanAttribute(): string
    {
        if ($this->apakahBerlangsung()) {
            return 'berlangsung';
        }

        if ($this->apakahAkanDatang()) {
            return 'akan_datang';
        }

        return 'selesai';
    }

    /**
     * Label teks bahasa Indonesia untuk status kegiatan.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_kegiatan) {
            'berlangsung' => 'Sedang Berlangsung',
            'akan_datang' => 'Akan Datang',
            default => 'Selesai',
        };
    }
}
