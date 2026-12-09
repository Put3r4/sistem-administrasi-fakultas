<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrmawaDokumen extends Model
{
    use HasFactory;

    protected $table = 'ormawa_dokumen';

    protected $fillable = [
        'ormawa_id',
        'pengajuan_id',
        'berkas_id',
        'jenis_dokumen',
        'nama_dokumen',
        'periode_kepengurusan',
        'keterangan',
        'diunggah_oleh',
    ];

    /**
     * Peta jenis dokumen ormawa beserta label tampilannya.
     *
     * @return array<string, string>
     */
    public static function daftarJenisDokumen(): array
    {
        return [
            'ad_art' => 'AD/ART Ormawa',
            'struktur_organisasi' => 'Struktur Susunan Pengurus',
            'lpj_kegiatan' => 'Laporan Pertanggungjawaban (LPJ)',
            'notula_mubes' => 'Berita Acara / Notula Mubes',
            'sk_pengurus' => 'SK Pengurus Resmi',
            'lainnya' => 'Dokumen Lainnya',
        ];
    }

    /**
     * Dapatkan label bahasa Indonesia untuk jenis dokumen ini.
     */
    public function labelJenisDokumen(): string
    {
        $daftar = self::daftarJenisDokumen();

        return $daftar[$this->jenis_dokumen] ?? ucfirst(str_replace('_', ' ', (string) $this->jenis_dokumen));
    }

    /**
     * Organisasi mahasiswa pemilik dokumen.
     */
    public function ormawa(): BelongsTo
    {
        return $this->belongsTo(Ormawa::class, 'ormawa_id');
    }

    /**
     * Pengajuan asal dokumen (jika berasal dari tiket pengajuan SK Ormawa).
     */
    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    /**
     * Berkas fisik privat yang tersimpan.
     */
    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_id');
    }

    /**
     * Pengguna yang mengunggah atau menyerahkan dokumen.
     */
    public function diunggahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }
}
