<?php

namespace App\Models;

use App\Enums\JenisPrestasi;
use App\Enums\StatusPrestasi;
use App\Enums\TingkatPrestasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrestasiMahasiswa extends Model
{
    use HasFactory;

    protected $table = 'prestasi_mahasiswa';

    protected $fillable = [
        'user_id',
        'prodi_id',
        'nama_kompetisi',
        'jenis_prestasi',
        'tingkat_prestasi',
        'capaian',
        'nama_kegiatan',
        'tanggal_kompetisi',
        'tempat',
        'nama_pembimbing',
        'dosen_pembimbing_id',
        'url_kegiatan',
        'nomor_wa',
        'status',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'berkas_sertifikat_id',
        'berkas_dokumentasi_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_kompetisi' => 'date',
            'diverifikasi_pada' => 'datetime',
            'jenis_prestasi' => JenisPrestasi::class,
            'tingkat_prestasi' => TingkatPrestasi::class,
            'status' => StatusPrestasi::class,
        ];
    }

    /**
     * Mahasiswa pemilik rekaman prestasi.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Program studi mahasiswa.
     */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class, 'prodi_id');
    }

    /**
     * Dosen pembimbing yang dipilih dari akun aktif.
     */
    public function dosenPembimbing(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_pembimbing_id');
    }

    /**
     * Staf admin atau super admin yang memverifikasi.
     */
    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    /**
     * Berkas sertifikat atau piagam kejuaraan wajib.
     */
    public function sertifikat(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_sertifikat_id');
    }

    /**
     * Berkas bukti dokumentasi opsional.
     */
    public function dokumentasi(): BelongsTo
    {
        return $this->belongsTo(Berkas::class, 'berkas_dokumentasi_id');
    }

    /**
     * Riwayat kronologis aksi verifikasi / pengajuan / perbaikan.
     */
    public function riwayat(): HasMany
    {
        return $this->hasMany(PrestasiRiwayat::class, 'prestasi_id')->orderBy('waktu', 'asc');
    }

    /**
     * Scope untuk prestasi yang masih menunggu verifikasi.
     */
    public function scopeMenunggu(Builder $query): Builder
    {
        return $query->where('status', StatusPrestasi::Menunggu);
    }

    /**
     * Scope untuk prestasi yang telah disetujui.
     */
    public function scopeDisetujui(Builder $query): Builder
    {
        return $query->where('status', StatusPrestasi::Disetujui);
    }

    /**
     * Scope untuk prestasi yang ditolak.
     */
    public function scopeDitolak(Builder $query): Builder
    {
        return $query->where('status', StatusPrestasi::Ditolak);
    }

    public function isMenunggu(): bool
    {
        return $this->status === StatusPrestasi::Menunggu;
    }

    public function isDisetujui(): bool
    {
        return $this->status === StatusPrestasi::Disetujui;
    }

    public function isDitolak(): bool
    {
        return $this->status === StatusPrestasi::Ditolak;
    }
}
