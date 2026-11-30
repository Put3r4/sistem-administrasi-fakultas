<?php

namespace App\Models;

use Database\Factories\PeriodeAkademikFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class PeriodeAkademik extends Model
{
    /** @use HasFactory<PeriodeAkademikFactory> */
    use HasFactory;

    protected $table = 'periode_akademik';

    protected $fillable = [
        'nama',
        'tahun_mulai',
        'tahun_selesai',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun_mulai' => 'integer',
            'tahun_selesai' => 'integer',
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Dapatkan periode akademik yang sedang aktif.
     */
    public static function aktif(): ?self
    {
        return static::where('is_active', true)->first();
    }

    /**
     * Jadwal buka/tutup tiap layanan pada periode ini.
     */
    public function jadwalLayanan(): HasMany
    {
        return $this->hasMany(JadwalLayanan::class, 'periode_id');
    }

    /**
     * Agenda kegiatan kalender akademik pada periode ini.
     */
    public function agenda(): HasMany
    {
        return $this->hasMany(AgendaKalender::class, 'periode_id')->orderBy('tanggal_mulai');
    }

    /**
     * Aktifkan periode akademik ini secara atomik (hanya satu periode aktif).
     */
    public function aktifkan(?User $pelaku = null): self
    {
        return DB::transaction(function () use ($pelaku) {
            $periodeLama = static::where('is_active', true)->where('id', '!=', $this->id)->get();

            static::where('id', '!=', $this->id)->update(['is_active' => false]);
            $this->update(['is_active' => true]);

            if ($pelaku) {
                AuditLog::catat(
                    'aktifkan_periode_akademik',
                    static::class,
                    (string) $this->id,
                    [
                        'periode_aktif_baru' => $this->nama,
                        'periode_lama_dinonaktifkan' => $periodeLama->pluck('nama')->all(),
                    ],
                    $pelaku
                );
            }

            return $this;
        });
    }

    /**
     * Pengajuan-pengajuan yang diajukan pada periode ini.
     */
    public function pengajuans(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'periode_id');
    }

    /**
     * Berkas profil yang terikat periode ini.
     */
    public function berkasProfil(): HasMany
    {
        return $this->hasMany(BerkasProfil::class, 'periode_id');
    }
}
