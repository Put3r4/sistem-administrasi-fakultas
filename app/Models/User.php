<?php

namespace App\Models;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\StatusRelasi;
use App\Enums\TahapYudisium;
use App\Notifications\ResetKataSandi;
use App\Services\RelasiAkademikService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Auth;
use Laravel\Fortify\TwoFactorAuthenticatable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected $fillable = [
        'nama',
        'email',
        'password',
        'status_akun',
        'alasan_penolakan',
        'berlaku_hingga',
        'diverifikasi_oleh',
        'diverifikasi_pada',
        'dianonimkan_pada',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'diverifikasi_pada' => 'datetime',
            'dianonimkan_pada' => 'datetime',
            'berlaku_hingga' => 'date',
            'password' => 'hashed',
        ];
    }

    /**
     * Mutator & Accessor untuk kompatibilitas properti 'name'.
     */
    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attributes) => $attributes['nama'] ?? $value,
            set: fn ($value) => ['nama' => $value],
        );
    }

    /**
     * Kirim notifikasi reset kata sandi berbahasa Indonesia.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetKataSandi($token));
    }

    /**
     * Relasi ke peran pengguna.
     */
    public function perans(): BelongsToMany
    {
        return $this->belongsToMany(Peran::class, 'peran_user', 'user_id', 'peran_id');
    }

    /**
     * Periksa apakah pengguna benar-benar memiliki peran tertentu di basis data.
     */
    public function punyaPeranDiDb(string|PeranKode|array $kode): bool
    {
        if (is_array($kode)) {
            foreach ($kode as $k) {
                if ($this->punyaPeranDiDb($k)) {
                    return true;
                }
            }

            return false;
        }

        $kodeStr = $kode instanceof PeranKode ? $kode->value : (string) $kode;
        $variasi = array_unique([$kodeStr, str_replace('-', '_', $kodeStr), str_replace('_', '-', $kodeStr)]);

        if ($this->relationLoaded('perans')) {
            return $this->perans->contains(fn (Peran $p) => in_array($p->kode, $variasi));
        }

        return $this->perans()->whereIn('kode', $variasi)->exists();
    }

    /**
     * Resolusi peran bawaan akun berdasarkan prioritas struktural fakultas.
     */
    public function peranBawaan(): ?string
    {
        $daftarKode = $this->perans()
            ->pluck('kode')
            ->map(fn ($kode) => str_replace('-', '_', strtolower((string) $kode)))
            ->all();

        $urutanPrioritas = [
            PeranKode::SuperAdmin->value,
            PeranKode::Dekan->value,
            PeranKode::WakilDekan->value,
            PeranKode::AdminFakultas->value,
            PeranKode::Dosen->value,
            PeranKode::Mahasiswa->value,
        ];

        foreach ($urutanPrioritas as $prioritas) {
            if (in_array($prioritas, $daftarKode, true)) {
                return $prioritas;
            }
        }

        return $daftarKode[0] ?? null;
    }

    /**
     * Periksa apakah pengguna memiliki peran tertentu.
     * Bila pengguna sedang login dan mengganti peran aktif via Switch Role, otorisasi mengikuti peran aktif di sesi (selama sah di basis data).
     */
    public function punyaPeran(string|PeranKode|array $kode): bool
    {
        if (
            Auth::check()
            && (int) Auth::id() === (int) $this->id
            && ! session('mode_pratinjau', false)
        ) {
            $peranAktif = session()->has('peran_aktif')
                ? str_replace('-', '_', strtolower((string) session('peran_aktif')))
                : null;

            if (! $peranAktif || ! $this->punyaPeranDiDb($peranAktif)) {
                $peranAktif = $this->peranBawaan();
                if ($peranAktif) {
                    session(['peran_aktif' => $peranAktif]);
                }
            }

            if ($peranAktif && $this->punyaPeranDiDb($peranAktif)) {
                $daftarCek = is_array($kode) ? $kode : [$kode];
                foreach ($daftarCek as $k) {
                    $kodeStr = str_replace('-', '_', strtolower($k instanceof PeranKode ? $k->value : (string) $k));
                    if ($kodeStr === $peranAktif) {
                        return true;
                    }
                }

                return false;
            }
        }

        return $this->punyaPeranDiDb($kode);
    }

    /**
     * Alias untuk punyaPeran().
     */
    public function memilikiPeran(string|PeranKode|array $kode): bool
    {
        return $this->punyaPeran($kode);
    }

    /**
     * Persetujuan massal hanya untuk akun yang seluruh perannya Mahasiswa atau Dosen.
     */
    public function bolehDisetujuiMassal(): bool
    {
        $this->loadMissing('perans');

        if ($this->perans->isEmpty()) {
            return false;
        }

        $diizinkan = [
            PeranKode::Mahasiswa->value,
            PeranKode::Dosen->value,
        ];

        return $this->perans->every(function (Peran $peran) use ($diizinkan): bool {
            $kode = str_replace('-', '_', strtolower((string) $peran->kode));

            return in_array($kode, $diizinkan, true);
        });
    }

    /**
     * Tetapkan peran pada pengguna.
     */
    public function tetapkanPeran(string|PeranKode $kode): void
    {
        $kodeStr = $kode instanceof PeranKode ? $kode->value : (string) $kode;
        $peran = Peran::where('kode', $kodeStr)->first();
        if ($peran && ! $this->punyaPeran($kodeStr)) {
            $this->perans()->attach($peran);
        }
    }

    /**
     * Relasi ke seluruh riwayat jabatan dosen.
     */
    public function jabatanDosen(): HasMany
    {
        return $this->hasMany(JabatanDosen::class, 'dosen_id');
    }

    /**
     * Relasi ke jabatan dosen yang sedang aktif (berakhir kosong atau belum kedaluwarsa).
     */
    public function jabatanAktif(): HasMany
    {
        return $this->hasMany(JabatanDosen::class, 'dosen_id')
            ->where(function (Builder $query) {
                $query->whereNull('berakhir')
                    ->orWhere('berakhir', '>=', now()->toDateString());
            });
    }

    /**
     * Periksa apakah pengguna memiliki jabatan aktif tertentu, opsional pada prodi tertentu.
     */
    public function punyaJabatan(string|JenisJabatan $jenis, int|Prodi|null $prodi = null): bool
    {
        $jenisStr = $jenis instanceof JenisJabatan ? $jenis->value : (string) $jenis;
        $prodiId = $prodi instanceof Prodi ? $prodi->id : $prodi;

        return $this->jabatanAktif()
            ->where('jenis', $jenisStr)
            ->when($prodiId !== null, fn (Builder $q) => $q->where('prodi_id', $prodiId))
            ->exists();
    }

    /**
     * Periksa apakah pengguna memiliki jabatan struktural dosen aktif.
     */
    public function dosenBerjabatan(): bool
    {
        return $this->jabatanAktif()->exists();
    }

    /**
     * Dapatkan daftar ID program studi tempat pengguna menjabat jenis jabatan tertentu.
     *
     * @return array<int, int>
     */
    public function cakupanProdiJabatanIds(string|JenisJabatan $jenis): array
    {
        $jenisStr = $jenis instanceof JenisJabatan ? $jenis->value : (string) $jenis;

        return $this->jabatanAktif()
            ->where('jenis', $jenisStr)
            ->pluck('prodi_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->toArray();
    }

    /**
     * Dapatkan daftar ID prodi di mana pengguna memiliki jabatan Kepala Lab aktif.
     *
     * @return array<int, int>
     */
    public function cakupanProdiKepalaLabIds(): array
    {
        return $this->cakupanProdiJabatanIds(JenisJabatan::KepalaLab);
    }

    /**
     * Ambil jabatan pimpinan program studi aktif (Kaprodi atau Sekprodi) beserta relasi prodi.
     */
    public function jabatanPimpinanProdiAktif(): ?JabatanDosen
    {
        return $this->jabatanAktif()
            ->with('prodi')
            ->whereIn('jenis', [JenisJabatan::Kaprodi->value, JenisJabatan::Sekprodi->value])
            ->first();
    }

    /**
     * Periksa apakah pengguna sedang menjabat sebagai Kaprodi atau Sekprodi aktif.
     */
    public function apakahPimpinanProdiAktif(): bool
    {
        return $this->jabatanAktif()
            ->whereIn('jenis', [JenisJabatan::Kaprodi->value, JenisJabatan::Sekprodi->value])
            ->exists();
    }

    /**
     * Periksa apakah pengguna adalah Sekprodi aktif dari program studi mahasiswa tertentu.
     */
    public function apakahSekprodiDari(User $mahasiswa): bool
    {
        $prodiId = $mahasiswa->profilMahasiswa?->prodi_id;
        if (! $prodiId) {
            return false;
        }

        return $this->punyaJabatan(JenisJabatan::Sekprodi, $prodiId);
    }

    /**
     * Periksa apakah dosen berperan aktif sebagai Pembimbing Akademik (PA) atau ditunjuk pada yudisium aktif.
     */
    public function apakahDosenPaAktif(): bool
    {
        if ((bool) ($this->profilDosen?->is_pembimbing_akademik)) {
            return true;
        }

        $punyaRelasiPa = $this->relasiSebagaiDosen()
            ->where('jenis', JenisRelasi::Pa->value)
            ->where('status', StatusRelasi::Dikonfirmasi->value)
            ->where(function (Builder $query) {
                $query->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
            })
            ->exists();

        if ($punyaRelasiPa) {
            return true;
        }

        return PendaftaranYudisium::where('dosen_pa_id', $this->id)
            ->where('tahap', '!=', TahapYudisium::Persiapan->value)
            ->whereHas('pengajuan', fn (Builder $q) => $q->where('status', '!=', StatusPengajuan::Dibatalkan->value))
            ->exists();
    }

    /**
     * Periksa apakah dosen memiliki bimbingan tugas akhir (Pembimbing 1 atau 2) yang aktif.
     */
    public function apakahPembimbingAktif(): bool
    {
        return $this->relasiSebagaiDosen()
            ->whereIn('jenis', [JenisRelasi::Pembimbing1->value, JenisRelasi::Pembimbing2->value])
            ->where('status', StatusRelasi::Dikonfirmasi->value)
            ->where(function (Builder $query) {
                $query->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
            })
            ->exists();
    }

    /**
     * Periksa apakah dosen memiliki setidaknya satu tugas jabatan atau penugasan bimbingan aktif.
     */
    public function apakahPunyaTugasJabatan(): bool
    {
        return $this->dosenBerjabatan()
            || $this->apakahDosenPaAktif()
            || $this->apakahPembimbingAktif();
    }

    /**
     * Periksa apakah pengguna adalah Kepala Lab aktif yang menaungi program studi terkait ruangan tertentu.
     */
    public function isKepalaLabUntukRuangan(Ruangan $ruangan): bool
    {
        $kalabProdiIds = $this->cakupanProdiKepalaLabIds();
        if (empty($kalabProdiIds)) {
            return false;
        }

        return $ruangan->prodis()->whereIn('prodi.id', $kalabProdiIds)->exists();
    }

    /**
     * Periksa apakah pengguna adalah Kepala Lab aktif yang menaungi SEMUA barang pada peminjaman inventaris.
     * Bila terdapat barang non-lab atau barang dari prodi lain, Kepala Lab tidak berwenang memutuskan (return false).
     */
    public function isKepalaLabUntukPeminjamanInventaris(PeminjamanInventaris $peminjaman): bool
    {
        $kalabProdiIds = $this->cakupanProdiKepalaLabIds();
        if (empty($kalabProdiIds)) {
            return false;
        }

        $peminjaman->loadMissing('details.inventaris.ruangan.prodis');

        if ($peminjaman->details->isEmpty()) {
            return false;
        }

        foreach ($peminjaman->details as $detail) {
            $ruangan = $detail->inventaris?->ruangan;
            if (! $ruangan) {
                return false;
            }

            $prodiIdsBarang = $ruangan->prodis->pluck('id')->all();
            if (empty($prodiIdsBarang)) {
                return false; // Ruangan non-lab / tidak dinaungi prodi manapun
            }

            $inScope = ! empty(array_intersect($prodiIdsBarang, $kalabProdiIds));
            if (! $inScope) {
                return false; // Ada barang di luar cakupan prodi Kalab ini
            }
        }

        return true;
    }

    /**
     * Periksa apakah pengguna memiliki jabatan Kepala Lab aktif dengan cakupan minimal satu ruangan.
     */
    public function apakahKepalaLabAktif(): bool
    {
        $kalabProdiIds = $this->cakupanProdiKepalaLabIds();
        if (empty($kalabProdiIds)) {
            return false;
        }

        return Ruangan::whereHas('prodis', fn ($q) => $q->whereIn('prodi.id', $kalabProdiIds))->exists();
    }

    /**
     * Relasi bimbingan / relasi akademik di mana user sebagai mahasiswa.
     */
    public function relasiSebagaiMahasiswa(): HasMany
    {
        return $this->hasMany(RelasiAkademik::class, 'mahasiswa_id');
    }

    /**
     * Relasi bimbingan / relasi akademik di mana user sebagai dosen.
     */
    public function relasiSebagaiDosen(): HasMany
    {
        return $this->hasMany(RelasiAkademik::class, 'dosen_id');
    }

    /**
     * Profil mahasiswa.
     */
    public function profilMahasiswa(): HasOne
    {
        return $this->hasOne(ProfilMahasiswa::class, 'user_id');
    }

    /**
     * Profil dosen.
     */
    public function profilDosen(): HasOne
    {
        return $this->hasOne(ProfilDosen::class, 'user_id');
    }

    /**
     * Profil pejabat / staf struktural.
     */
    public function profilPejabat(): HasOne
    {
        return $this->hasOne(ProfilPejabat::class, 'user_id');
    }

    /**
     * Profil pengguna sesuai peran utamanya.
     */
    public function profil(): mixed
    {
        if ($this->punyaPeran(PeranKode::Mahasiswa)) {
            return $this->profilMahasiswa;
        }

        if ($this->punyaPeran(PeranKode::Dosen)) {
            return $this->profilDosen;
        }

        if (
            $this->punyaPeran(PeranKode::AdminFakultas)
            || $this->punyaPeran(PeranKode::Dekan)
            || $this->punyaPeran(PeranKode::WakilDekan)
        ) {
            return $this->profilPejabat;
        }

        return null;
    }

    /**
     * Scope pengguna berstatus aktif, belum dianonimkan, dan masa berlaku belum kedaluwarsa.
     *
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeAktifUntukPilihan(Builder $query): Builder
    {
        return $query
            ->where('status_akun', StatusAkun::Aktif->value)
            ->whereNull('dianonimkan_pada')
            ->where(function (Builder $q): void {
                $q->whereNull('berlaku_hingga')
                    ->orWhere('berlaku_hingga', '>=', now()->toDateString());
            });
    }

    /**
     * Langganan Web Push (opt-in per perangkat) milik pengguna ini.
     */
    public function pushSubscriptions(): HasMany
    {
        return $this->hasMany(PushSubscription::class, 'user_id');
    }

    /**
     * Periksa apakah masa berlaku akun telah terlampaui.
     * Akun Super Admin tidak memiliki batas berlaku (null).
     */
    public function apakahKedaluwarsa(): bool
    {
        if ($this->berlaku_hingga === null) {
            return false;
        }

        return $this->berlaku_hingga->copy()->endOfDay()->isPast();
    }

    /**
     * Periksa apakah akun berstatus aktif dan belum kedaluwarsa.
     */
    public function apakahAktif(): bool
    {
        $status = is_string($this->status_akun) ? $this->status_akun : $this->status_akun?->value;

        if ($status !== StatusAkun::Aktif->value) {
            return false;
        }

        if ($this->apakahKedaluwarsa()) {
            return false;
        }

        return true;
    }

    /**
     * Alias untuk apakahAktif() guna menjaga kompatibilitas uji M1.
     */
    public function isAktif(): bool
    {
        return $this->apakahAktif();
    }

    /**
     * Periksa apakah akun memiliki hak akses aktif penuh ke sistem.
     */
    public function aksesAktif(): bool
    {
        return $this->apakahAktif() && $this->dianonimkan_pada === null;
    }

    /**
     * Pembaca: apakah dosen ini adalah Dosen PA aktif dari mahasiswa yang ditentukan.
     */
    public function apakahDosenPaDari(User $mahasiswa): bool
    {
        return app(RelasiAkademikService::class)->apakahDosenPaDari($this, $mahasiswa);
    }

    /**
     * Pembaca: apakah dosen ini adalah Pembimbing aktif dari mahasiswa yang ditentukan.
     */
    public function apakahPembimbingDari(User $mahasiswa, mixed $jenis = null): bool
    {
        return app(RelasiAkademikService::class)->apakahPembimbingDari($this, $mahasiswa, $jenis);
    }

    /**
     * Pembaca: apakah dosen ini adalah Kaprodi aktif dari prodi mahasiswa yang ditentukan.
     */
    public function apakahKaprodiDari(User $mahasiswa): bool
    {
        return app(RelasiAkademikService::class)->apakahKaprodiDari($this, $mahasiswa);
    }

    /**
     * Riwayat berkas profil (identitas resmi) milik pengguna ini.
     */
    public function berkasProfil(): HasMany
    {
        return $this->hasMany(BerkasProfil::class, 'user_id');
    }

    /**
     * Seluruh pengajuan layanan yang diajukan oleh pengguna ini.
     */
    public function pengajuans(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'user_id');
    }

    public function pengajuan(): HasMany
    {
        return $this->pengajuans();
    }

    /**
     * Seluruh pengajuan yang sedang diverifikasi oleh admin ini.
     */
    public function pengajuanDiproses(): HasMany
    {
        return $this->hasMany(Pengajuan::class, 'diproses_oleh');
    }

    /**
     * Seluruh dokumen resmi yang diterbitkan oleh admin ini.
     */
    public function dokumenDiterbitkan(): HasMany
    {
        return $this->hasMany(Dokumen::class, 'diterbitkan_oleh');
    }
}
