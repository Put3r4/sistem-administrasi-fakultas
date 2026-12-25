<?php

namespace App\Models;

use App\Enums\StatusOrmawa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ormawa extends Model
{
    use HasFactory;

    protected $table = 'ormawa';

    protected $fillable = [
        'nama',
        'jenis',
        'periode_kepengurusan',
        'penanggung_jawab_user_id',
        'nama_penanggung_jawab',
        'nim_penanggung_jawab',
        'prodi_penanggung_jawab',
        'nomor_sk',
        'tanggal_sk',
        'status',
        'catatan',
        'pengajuan_terakhir_id',
        'diperbarui_oleh',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusOrmawa::class,
            'tanggal_sk' => 'date',
        ];
    }

    /**
     * Daftar jenis organisasi mahasiswa yang didukung.
     *
     * @return list<string>
     */
    public static function daftarJenis(): array
    {
        return ['BEM', 'DPM', 'Himpunan', 'UKM', 'Ormawa', 'Lainnya'];
    }

    /**
     * Daftar baku 6 Organisasi Mahasiswa resmi lingkup Fakultas Rekayasa Sistem.
     * Entitas baku ini diseed awal tanpa nomor SK sehingga tidak tampil pada
     * dropdown peminjaman sampai SK kepengurusan resminya terverifikasi.
     *
     * @return list<array{nama: string, jenis: string}>
     */
    public static function daftarOrmawaBaku(): array
    {
        return [
            ['nama' => 'Badan Eksekutif Mahasiswa FRS', 'jenis' => 'BEM'],
            ['nama' => 'Dewan Perwakilan Mahasiswa FRS', 'jenis' => 'DPM'],
            ['nama' => 'Himpunan Mahasiswa Informatika (HMIT)', 'jenis' => 'Himpunan'],
            ['nama' => 'Himpunan Mahasiswa Teknik Industri (HMTI)', 'jenis' => 'Himpunan'],
            ['nama' => 'Himpunan Mahasiswa Teknik Elektro (Astro)', 'jenis' => 'Himpunan'],
            ['nama' => 'Himpunan Mahasiswa Teknik Mesin (HMM)', 'jenis' => 'Himpunan'],
        ];
    }

    /**
     * Daftar nama baku Ormawa untuk pilihan dropdown pendaftaran SK Ormawa.
     *
     * @return list<string>
     */
    public static function namaOrmawaBaku(): array
    {
        return array_values(array_map(
            static fn (array $item): string => $item['nama'],
            self::daftarOrmawaBaku()
        ));
    }

    /**
     * Ormawa aktif dengan SK terverifikasi yang boleh dipilih pada form atas nama Ormawa.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeTerverifikasiUntukPilihan($query)
    {
        return $query
            ->where('status', StatusOrmawa::Aktif)
            ->where(function ($sub) {
                $sub->whereNotNull('pengajuan_terakhir_id')
                    ->orWhere(function ($sk) {
                        $sk->whereNotNull('nomor_sk')->where('nomor_sk', '!=', '');
                    });
            })
            ->orderBy('nama');
    }

    /**
     * Opsi dropdown ormawa terverifikasi [id => nama].
     *
     * @return array<int, string>
     */
    public static function opsiTerverifikasi(): array
    {
        return static::query()
            ->terverifikasiUntukPilihan()
            ->pluck('nama', 'id')
            ->all();
    }

    /**
     * Deteksi jenis ormawa secara otomatis dari nama organisasi.
     */
    public static function deteksiJenisDariNama(string $nama): string
    {
        $teks = mb_strtolower(trim($nama));

        if (str_contains($teks, 'bem') || str_contains($teks, 'badan eksekutif')) {
            return 'BEM';
        }
        if (str_contains($teks, 'dpm') || str_contains($teks, 'dewan perwakilan')) {
            return 'DPM';
        }
        if (str_contains($teks, 'himpunan') || str_contains($teks, 'himatif') || str_contains($teks, 'hima')) {
            return 'Himpunan';
        }
        if (str_contains($teks, 'ukm') || str_contains($teks, 'unit kegiatan')) {
            return 'UKM';
        }

        return 'Ormawa';
    }

    /**
     * Akun mahasiswa penanggung jawab ormawa.
     */
    public function penanggungJawab(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penanggung_jawab_user_id');
    }

    /**
     * Pengajuan SK Ormawa terakhir yang tersinkronisasi.
     */
    public function pengajuanTerakhir(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_terakhir_id');
    }

    /**
     * Staf / pimpinan yang terakhir memperbarui data ormawa.
     */
    public function diperbaruiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperbarui_oleh');
    }

    /**
     * Daftar dokumen yang diberikan dan diarsipkan untuk ormawa ini.
     */
    public function dokumen(): HasMany
    {
        return $this->hasMany(OrmawaDokumen::class, 'ormawa_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Riwayat perubahan data dan dokumen ormawa.
     */
    public function riwayat(): HasMany
    {
        return $this->hasMany(OrmawaRiwayat::class, 'ormawa_id')->orderByDesc('waktu')->orderByDesc('id');
    }
}
