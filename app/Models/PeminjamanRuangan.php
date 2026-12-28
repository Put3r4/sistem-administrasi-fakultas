<?php

namespace App\Models;

use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanRuangan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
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
        'mode_lingkup',
        'tanggal_pinjam',
        'tanggal_selesai',
        'jam_mulai',
        'jam_selesai',
        'durasi_menit',
        'lewati_batas_jam',
        'catatan_lewati_batas',
        'keperluan',
        'ormawa_id',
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
            'tanggal_selesai' => 'date',
            'durasi_menit' => 'integer',
            'lewati_batas_jam' => 'boolean',
            'jumlah_peserta' => 'integer',
            'status' => StatusPeminjamanRuangan::class,
            'disetujui_pada' => 'datetime',
            'aset_terlampir' => 'array',
            'penilaian_berkas' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (PeminjamanRuangan $model): void {
            if ($model->tanggal_selesai === null && $model->tanggal_pinjam !== null) {
                $model->tanggal_selesai = $model->tanggal_pinjam;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPeminjamanRuangan::class, 'peminjaman_ruangan_id');
    }

    /**
     * Nama ruang yang dipinjam (multi), dipisah koma.
     */
    public function labelRuangan(): string
    {
        $this->loadMissing('details.ruangan', 'ruangan');

        $nama = $this->details
            ->map(fn (DetailPeminjamanRuangan $d) => $d->ruangan?->nama)
            ->filter()
            ->values();

        if ($nama->isNotEmpty()) {
            return $nama->implode(', ');
        }

        return $this->ruangan?->nama ?? '-';
    }

    public function tanggalSelesaiEfektif(): Carbon
    {
        return ($this->tanggal_selesai ?? $this->tanggal_pinjam)->copy()->startOfDay();
    }

    public function waktuMulai(?string $tz = 'Asia/Makassar'): Carbon
    {
        $tanggal = $this->tanggal_pinjam?->format('Y-m-d') ?? now($tz)->toDateString();

        return Carbon::parse($tanggal.' '.substr((string) $this->jam_mulai, 0, 8), $tz);
    }

    public function waktuSelesai(?string $tz = 'Asia/Makassar'): Carbon
    {
        $tanggal = $this->tanggalSelesaiEfektif()->format('Y-m-d');

        return Carbon::parse($tanggal.' '.substr((string) $this->jam_selesai, 0, 8), $tz);
    }

    /**
     * Apakah swafoto selesai penggunaan sebelumnya ditolak petugas dan perlu diunggah ulang.
     */
    public function adaRevisiSelfieSelesai(): bool
    {
        $penilaian = is_array($this->penilaian_berkas) ? $this->penilaian_berkas : [];

        return ($penilaian['selfie_selesai']['status'] ?? null) === 'revisi';
    }

    /**
     * Catatan penolakan swafoto selesai dari petugas bila sedang perlu foto ulang.
     */
    public function catatanRevisiSelfieSelesai(): ?string
    {
        if (! $this->adaRevisiSelfieSelesai()) {
            return null;
        }

        $penilaian = is_array($this->penilaian_berkas) ? $this->penilaian_berkas : [];
        $catatan = $penilaian['selfie_selesai']['catatan'] ?? null;

        return is_string($catatan) && trim($catatan) !== '' ? trim($catatan) : null;
    }

    /**
     * Fase waktu penggunaan ruangan saat status aktif (Dipinjam / Sedang Digunakan):
     * - 'terjadwal'          : sebelum jam mulai pemakaian
     * - 'sedang_digunakan'   : sedang berada di rentang jam mulai s.d. jam selesai
     * - 'perlu_foto_selesai' : melewati jam selesai atau swafoto selesai perlu diulang
     * - null                 : di luar tahap peminjaman aktif
     */
    public function fasePenggunaan(?Carbon $sekarang = null): ?string
    {
        if (! in_array($this->status, [
            StatusPeminjamanRuangan::Disetujui,
            StatusPeminjamanRuangan::Digunakan,
        ], true)) {
            return null;
        }

        if ($this->adaRevisiSelfieSelesai()) {
            return 'perlu_foto_selesai';
        }

        if (! $this->tanggal_pinjam || ! $this->jam_mulai || ! $this->jam_selesai) {
            return 'terjadwal';
        }

        $waktuSaatIni = ($sekarang ?? now('Asia/Makassar'))->copy()->timezone('Asia/Makassar');

        if ($waktuSaatIni->gt($this->waktuSelesai('Asia/Makassar'))) {
            return 'perlu_foto_selesai';
        }

        if ($waktuSaatIni->gte($this->waktuMulai('Asia/Makassar'))) {
            return 'sedang_digunakan';
        }

        return 'terjadwal';
    }

    /**
     * Apakah pemohon sudah boleh mengunggah (atau mengganti) swafoto selesai penggunaan.
     * Terbuka mulai jam mulai pemakaian (WITA), saat perlu foto ulang, atau saat mengganti foto sebelum diverifikasi.
     */
    public function bisaUnggahSelfieSelesai(?Carbon $sekarang = null): bool
    {
        if ($this->status === StatusPeminjamanRuangan::MenungguVerifikasiSelesai) {
            return true;
        }

        if (! in_array($this->status, [
            StatusPeminjamanRuangan::Disetujui,
            StatusPeminjamanRuangan::Digunakan,
        ], true)) {
            return false;
        }

        if ($this->adaRevisiSelfieSelesai()) {
            return true;
        }

        if (! $this->tanggal_pinjam || ! $this->jam_mulai) {
            return false;
        }

        $waktuSaatIni = ($sekarang ?? now('Asia/Makassar'))->copy()->timezone('Asia/Makassar');

        return $waktuSaatIni->gte($this->waktuMulai('Asia/Makassar'));
    }

    /**
     * Nomor langkah stepper 5 tahap (1–5) yang memperhitungkan fase waktu penggunaan.
     * 1: Diajukan | 2: Dipinjam | 3: Foto Selesai | 4: Verifikasi | 5: Selesai.
     */
    public function langkahStepper(?Carbon $sekarang = null): ?int
    {
        $status = $this->status instanceof StatusPeminjamanRuangan
            ? $this->status
            : StatusPeminjamanRuangan::tryFrom((string) $this->status);

        if ($status === null) {
            return null;
        }

        if (in_array($status, [
            StatusPeminjamanRuangan::Disetujui,
            StatusPeminjamanRuangan::Digunakan,
        ], true) && $this->fasePenggunaan($sekarang) === 'perlu_foto_selesai') {
            return 3;
        }

        return $status->langkahStepper();
    }

    /**
     * Label rentang waktu untuk tampilan (sama hari atau lintas hari).
     */
    public function labelRentang(): string
    {
        if (! $this->tanggal_pinjam || ! $this->jam_mulai || ! $this->jam_selesai) {
            return '-';
        }

        $mulai = $this->waktuMulai();
        $selesai = $this->waktuSelesai();
        $jamMulai = $mulai->format('H:i');
        $jamSelesai = $selesai->format('H:i');

        if ($mulai->isSameDay($selesai)) {
            return $mulai->format('d/m/Y').", {$jamMulai} - {$jamSelesai} WITA";
        }

        return $mulai->format('d/m/Y')." {$jamMulai} – ".$selesai->format('d/m/Y')." {$jamSelesai} WITA";
    }

    /**
     * Ringkasan durasi manusiawi dari durasi_menit.
     */
    public function labelDurasi(): string
    {
        $menit = (int) ($this->durasi_menit ?? 0);
        if ($menit <= 0) {
            return '-';
        }

        return self::formatLabelDurasi($menit);
    }

    public static function formatLabelDurasi(int $menit): string
    {
        if ($menit <= 0) {
            return '-';
        }

        $hari = intdiv($menit, 1440);
        $sisa = $menit % 1440;
        $jam = intdiv($sisa, 60);
        $mnt = $sisa % 60;

        $bagian = [];
        if ($hari > 0) {
            $bagian[] = $hari.' hari';
        }
        if ($jam > 0) {
            $bagian[] = $jam.' jam';
        }
        if ($mnt > 0 && $hari === 0) {
            $bagian[] = $mnt.' menit';
        } elseif ($mnt > 0 && $hari > 0 && $jam === 0) {
            $bagian[] = $mnt.' menit';
        }

        return $bagian === [] ? '0 menit' : implode(' ', $bagian);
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

    /**
     * Saring hanya reservasi yang telah disetujui/aktif dan dokumen disposisinya tidak dibatalkan.
     *
     * @param  Builder<PeminjamanRuangan>  $query
     * @return Builder<PeminjamanRuangan>
     */
    public function scopeMenempatiKalender(Builder $query): Builder
    {
        return $query
            ->whereIn('status', StatusPeminjamanRuangan::statusMenempatiKalender())
            ->whereDoesntHave('dokumen', fn (Builder $dokumen): Builder => $dokumen->where('status', '!=', StatusDokumen::Sah->value));
    }
}
