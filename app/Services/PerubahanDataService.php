<?php

namespace App\Services;

use App\Enums\JenisBerkas;
use App\Enums\KolomIdentitas;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPermohonanPerubahanData;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\ItemPermohonanPerubahanData;
use App\Models\Pengajuan;
use App\Models\PermohonanPerubahanData;
use App\Models\User;
use App\Notifications\PermohonanPerubahanDataDiajukan;
use App\Notifications\PermohonanPerubahanDataDiputuskan;
use App\Support\LencanaMenu;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pengaman perubahan data identitas pengguna.
 *
 * Identitas inti (nama, NIM/NIDN/NIP, tanggal lahir, prodi, email, dan lainnya) hanya berubah setelah
 * permohonan disetujui Admin Fakultas atau Super Admin. Super Admin juga dapat mengubah langsung
 * dengan alasan wajib; log perubahan langsung hanya ditampilkan kepada Super Admin.
 */
class PerubahanDataService
{
    public const AKSI_UBAH_LANGSUNG = 'ubah_identitas_langsung';

    /**
     * Tentukan apakah pengguna berhak memutuskan permohonan tertentu.
     *
     * Admin Fakultas atau Super Admin boleh memutuskan, kecuali permohonan miliknya sendiri.
     * Permohonan dari Admin Fakultas atau Super Admin hanya dapat diputuskan Super Admin lain.
     */
    public function bolehMemutuskan(User $pemutus, PermohonanPerubahanData $permohonan): bool
    {
        if (! $pemutus->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            return false;
        }

        if ((int) $pemutus->id === (int) $permohonan->user_id) {
            return false;
        }

        $pemohon = $permohonan->user;
        if ($pemohon && $pemohon->punyaPeranDiDb([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            return $pemutus->punyaPeran(PeranKode::SuperAdmin);
        }

        return true;
    }

    /**
     * Ajukan permohonan perubahan data identitas.
     *
     * @param  array<string, mixed>  $nilaiBaru  Pasangan kunci kolom dan nilai baru.
     *
     * @throws ValidationException
     */
    public function ajukan(User $pemohon, array $nilaiBaru, string $alasan, ?UploadedFile $bukti = null): PermohonanPerubahanData
    {
        $pemohon->loadMissing(['profilMahasiswa', 'profilDosen', 'profilPejabat']);

        $galat = [];
        /** @var array<string, array{0: KolomIdentitas, 1: ?string, 2: string}> $perubahan */
        $perubahan = [];

        foreach ($nilaiBaru as $kunci => $nilai) {
            $kolom = KolomIdentitas::tryFrom((string) $kunci);

            if ($kolom === null || $kolom->langsung() || ! $kolom->tersedia($pemohon)) {
                $galat['kolom'] = 'Salah satu data yang dipilih tidak dapat diajukan untuk akun Anda.';

                continue;
            }

            $baru = $kolom->bersihkan($nilai);
            $lama = $kolom->nilaiSaatIni($pemohon);

            if ($this->nilaiSama($kolom, $lama, $baru)) {
                $galat["perubahan.{$kolom->value}"] = "{$kolom->label()} baru sama dengan data Anda saat ini.";

                continue;
            }

            $perubahan[$kolom->value] = [$kolom, $lama, $baru];
        }

        if ($perubahan === [] && $galat === []) {
            $galat['kolom'] = 'Pilih minimal satu data yang ingin diubah.';
        }

        $kolomMenunggu = ItemPermohonanPerubahanData::query()
            ->whereIn('kolom', array_keys($perubahan))
            ->whereHas('permohonan', fn ($q) => $q->menunggu()->where('user_id', $pemohon->id))
            ->pluck('kolom')
            ->all();

        foreach ($kolomMenunggu as $kunci) {
            $label = KolomIdentitas::from($kunci)->label();
            $galat['kolom'] = "{$label} masih memiliki permohonan yang menunggu keputusan. Batalkan permohonan tersebut terlebih dahulu.";
        }

        $butuhBukti = collect($perubahan)->contains(fn (array $p) => $p[0]->buktiWajib());
        if ($butuhBukti && $bukti === null) {
            $galat['bukti'] = 'Bukti pendukung (KTP, KTM, SK, ijazah, atau dokumen resmi lain) wajib dilampirkan untuk data yang dipilih.';
        }

        if ($galat !== []) {
            throw ValidationException::withMessages($galat);
        }

        $permohonan = DB::transaction(function () use ($pemohon, $perubahan, $alasan, $bukti) {
            $berkas = $bukti ? $this->simpanBukti($bukti, $pemohon) : null;

            $permohonan = PermohonanPerubahanData::create([
                'user_id' => $pemohon->id,
                'status' => StatusPermohonanPerubahanData::Menunggu->value,
                'alasan' => $alasan,
                'berkas_bukti_id' => $berkas?->id,
            ]);

            foreach ($perubahan as [$kolom, $lama, $baru]) {
                $permohonan->items()->create([
                    'kolom' => $kolom->value,
                    'nilai_lama' => $lama,
                    'nilai_baru' => $baru,
                ]);
            }

            AuditLog::catat(
                'ajukan_perubahan_data',
                'PermohonanPerubahanData',
                (string) $permohonan->id,
                [
                    'kolom' => array_keys($perubahan),
                    'alasan' => $alasan,
                ],
                $pemohon
            );

            return $permohonan;
        });

        $pemutus = $this->daftarPemutusPotensial($pemohon);
        Notification::send($pemutus, new PermohonanPerubahanDataDiajukan($permohonan));
        LencanaMenu::bersihkanStafAdministrasi($pemutus);

        return $permohonan;
    }

    /**
     * Hitung pengajuan layanan pemohon yang masih berjalan jika permohonan menyentuh identitas pada dokumen.
     */
    public function jumlahPengajuanBerjalan(PermohonanPerubahanData $permohonan): int
    {
        $permohonan->loadMissing('items');

        $menyentuhIdentitas = $permohonan->items->contains(
            fn (ItemPermohonanPerubahanData $item) => $item->kolomIdentitas()?->memengaruhiPengajuan() ?? false
        );

        if (! $menyentuhIdentitas) {
            return 0;
        }

        return Pengajuan::query()
            ->where('user_id', $permohonan->user_id)
            ->whereIn('status', [
                StatusPengajuan::Diajukan->value,
                StatusPengajuan::DalamVerifikasi->value,
                StatusPengajuan::PerluRevisi->value,
                StatusPengajuan::Disetujui->value,
            ])
            ->count();
    }

    /**
     * Setujui permohonan dan terapkan seluruh perubahan dalam satu transaksi.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function setujui(PermohonanPerubahanData $permohonan, User $pemutus, ?string $catatan = null, bool $konfirmasiPeringatan = false): PermohonanPerubahanData
    {
        $hasil = DB::transaction(function () use ($permohonan, $pemutus, $catatan, $konfirmasiPeringatan) {
            $terkunci = PermohonanPerubahanData::query()->whereKey($permohonan->id)->lockForUpdate()->firstOrFail();
            $terkunci->load(['items', 'user.profilMahasiswa', 'user.profilDosen', 'user.profilPejabat']);

            if (! $this->bolehMemutuskan($pemutus, $terkunci)) {
                throw new AuthorizationException('Anda tidak berwenang memutuskan permohonan ini.');
            }

            if (! $terkunci->masihMenunggu()) {
                throw ValidationException::withMessages(['keputusan' => 'Permohonan ini sudah diputuskan atau dibatalkan.']);
            }

            $target = $terkunci->user;

            foreach ($terkunci->items as $item) {
                $kolom = $item->kolomIdentitas();

                if ($kolom === null || ! $kolom->tersedia($target)) {
                    throw ValidationException::withMessages([
                        'keputusan' => "{$item->labelKolom()} tidak lagi berlaku untuk akun pemohon.",
                    ]);
                }

                $validator = Validator::make(
                    ['perubahan' => [$kolom->value => $item->nilai_baru]],
                    ["perubahan.{$kolom->value}" => $kolom->aturan($target)],
                    KolomIdentitas::pesanValidasi()
                );

                if ($validator->fails()) {
                    throw ValidationException::withMessages([
                        'keputusan' => "{$kolom->label()}: ".$validator->errors()->first(),
                    ]);
                }
            }

            $jumlahBerjalan = $this->jumlahPengajuanBerjalan($terkunci);
            if ($jumlahBerjalan > 0 && ! $konfirmasiPeringatan) {
                throw ValidationException::withMessages([
                    'konfirmasi_peringatan' => 'Centang konfirmasi peringatan pengajuan berjalan sebelum menyetujui perubahan ini.',
                ]);
            }

            $rekam = [];
            $daftarItem = $terkunci->items->sortBy(
                fn (ItemPermohonanPerubahanData $item): int => $item->kolom === KolomIdentitas::Nim->value ? 0 : 1
            );
            $adaAngkatanEksplisit = $daftarItem->contains(
                fn (ItemPermohonanPerubahanData $item): bool => $item->kolom === KolomIdentitas::Angkatan->value
            );

            foreach ($daftarItem as $item) {
                $kolom = $item->kolomIdentitas();
                $angkatanLama = $kolom === KolomIdentitas::Nim ? $target->profilMahasiswa?->angkatan : null;
                $rekam[$kolom->value] = [
                    'lama' => $kolom->nilaiSaatIni($target),
                    'baru' => $item->nilai_baru,
                ];
                $kolom->terapkan($target, $item->nilai_baru);
                $target->refresh()->load(['profilMahasiswa', 'profilDosen', 'profilPejabat']);

                if ($kolom === KolomIdentitas::Nim && ! $adaAngkatanEksplisit) {
                    $angkatanBaru = $target->profilMahasiswa?->angkatan;
                    if ($angkatanBaru !== null && (string) $angkatanBaru !== (string) $angkatanLama) {
                        $rekam['angkatan_otomatis'] = [
                            'lama' => $angkatanLama !== null ? (string) $angkatanLama : null,
                            'baru' => (string) $angkatanBaru,
                        ];
                    }
                }
            }

            $terkunci->update([
                'status' => StatusPermohonanPerubahanData::Disetujui->value,
                'diputuskan_oleh' => $pemutus->id,
                'diputuskan_pada' => now(),
                'catatan_keputusan' => $catatan,
            ]);

            AuditLog::catat(
                'setujui_perubahan_data',
                'PermohonanPerubahanData',
                (string) $terkunci->id,
                [
                    'pemohon_id' => $target->id,
                    'perubahan' => $rekam,
                    'pengajuan_berjalan' => $jumlahBerjalan,
                    'catatan' => $catatan,
                ],
                $pemutus
            );

            return $terkunci;
        });

        $hasil->user->notify(new PermohonanPerubahanDataDiputuskan($hasil));

        return $hasil;
    }

    /**
     * Tolak permohonan dengan catatan alasan.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function tolak(PermohonanPerubahanData $permohonan, User $pemutus, string $catatan): PermohonanPerubahanData
    {
        $hasil = DB::transaction(function () use ($permohonan, $pemutus, $catatan) {
            $terkunci = PermohonanPerubahanData::query()->whereKey($permohonan->id)->lockForUpdate()->firstOrFail();
            $terkunci->load(['items', 'user']);

            if (! $this->bolehMemutuskan($pemutus, $terkunci)) {
                throw new AuthorizationException('Anda tidak berwenang memutuskan permohonan ini.');
            }

            if (! $terkunci->masihMenunggu()) {
                throw ValidationException::withMessages(['keputusan' => 'Permohonan ini sudah diputuskan atau dibatalkan.']);
            }

            $terkunci->update([
                'status' => StatusPermohonanPerubahanData::Ditolak->value,
                'diputuskan_oleh' => $pemutus->id,
                'diputuskan_pada' => now(),
                'catatan_keputusan' => $catatan,
            ]);

            AuditLog::catat(
                'tolak_perubahan_data',
                'PermohonanPerubahanData',
                (string) $terkunci->id,
                [
                    'pemohon_id' => $terkunci->user_id,
                    'kolom' => $terkunci->items->pluck('kolom')->all(),
                    'alasan' => $catatan,
                ],
                $pemutus
            );

            return $terkunci;
        });

        $hasil->user->notify(new PermohonanPerubahanDataDiputuskan($hasil));

        return $hasil;
    }

    /**
     * Batalkan permohonan oleh pemohon selama masih menunggu keputusan.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function batalkan(PermohonanPerubahanData $permohonan, User $pemohon): PermohonanPerubahanData
    {
        if ((int) $permohonan->user_id !== (int) $pemohon->id) {
            throw new AuthorizationException('Anda hanya dapat membatalkan permohonan milik sendiri.');
        }

        return DB::transaction(function () use ($permohonan, $pemohon) {
            $terkunci = PermohonanPerubahanData::query()->whereKey($permohonan->id)->lockForUpdate()->firstOrFail();

            if (! $terkunci->masihMenunggu()) {
                throw ValidationException::withMessages(['permohonan' => 'Permohonan ini sudah diputuskan atau dibatalkan.']);
            }

            $terkunci->update(['status' => StatusPermohonanPerubahanData::Dibatalkan->value]);

            AuditLog::catat(
                'batalkan_perubahan_data',
                'PermohonanPerubahanData',
                (string) $terkunci->id,
                [],
                $pemohon
            );

            return $terkunci;
        });
    }

    /**
     * Perbarui kolom berjalur langsung (nomor WhatsApp dan alamat) oleh pemilik akun sendiri.
     *
     * @param  array<string, mixed>  $nilaiBaru
     * @return array<string, array{lama: ?string, baru: string}>
     */
    public function perbaruiKontakMandiri(User $pengguna, array $nilaiBaru): array
    {
        $pengguna->loadMissing(['profilMahasiswa', 'profilDosen', 'profilPejabat']);

        $hasil = DB::transaction(function () use ($pengguna, $nilaiBaru) {
            $rekam = [];

            foreach ($nilaiBaru as $kunci => $nilai) {
                $kolom = KolomIdentitas::tryFrom((string) $kunci);
                if ($kolom === null || ! $kolom->langsung() || ! $kolom->tersedia($pengguna)) {
                    continue;
                }

                $baru = $kolom->bersihkan($nilai);
                $lama = $kolom->nilaiSaatIni($pengguna);
                if ($this->nilaiSama($kolom, $lama, $baru)) {
                    continue;
                }

                $kolom->terapkan($pengguna, $baru);
                $pengguna->refresh()->load(['profilMahasiswa', 'profilDosen', 'profilPejabat']);
                $rekam[$kolom->value] = ['lama' => $lama, 'baru' => $baru];
            }

            if ($rekam !== []) {
                AuditLog::catat('perbarui_profil', 'User', (string) $pengguna->id, ['perubahan' => $rekam], $pengguna);
            }

            return $rekam;
        });

        return $hasil;
    }

    /**
     * Ubah langsung identitas pengguna oleh Super Admin dengan alasan wajib.
     * Log hanya dicatat dengan aksi khusus yang disembunyikan dari selain Super Admin.
     *
     * @param  array<string, mixed>  $nilaiBaru
     * @return array<string, array{lama: ?string, baru: string}>
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function ubahLangsung(User $target, array $nilaiBaru, string $alasan, User $pelaku): array
    {
        if (! $pelaku->punyaPeran(PeranKode::SuperAdmin)) {
            throw new AuthorizationException('Hanya Super Admin yang dapat mengubah identitas secara langsung.');
        }

        $target->loadMissing(['profilMahasiswa', 'profilDosen', 'profilPejabat']);

        return DB::transaction(function () use ($target, $nilaiBaru, $alasan, $pelaku) {
            $rekam = [];
            $adaAngkatanEksplisit = array_key_exists(KolomIdentitas::Angkatan->value, $nilaiBaru);

            // Terapkan NIM terlebih dahulu agar angkatan eksplisit (bila ikut diisi) tidak tertimpa sinkronisasi otomatis.
            if (array_key_exists(KolomIdentitas::Nim->value, $nilaiBaru)) {
                $nilaiNim = $nilaiBaru[KolomIdentitas::Nim->value];
                unset($nilaiBaru[KolomIdentitas::Nim->value]);
                $nilaiBaru = [KolomIdentitas::Nim->value => $nilaiNim] + $nilaiBaru;
            }

            foreach ($nilaiBaru as $kunci => $nilai) {
                $kolom = KolomIdentitas::tryFrom((string) $kunci);
                if ($kolom === null || ! $kolom->tersedia($target)) {
                    throw ValidationException::withMessages(['kolom' => 'Salah satu data yang dipilih tidak berlaku untuk akun ini.']);
                }

                $baru = $kolom->bersihkan($nilai);
                $lama = $kolom->nilaiSaatIni($target);
                if ($this->nilaiSama($kolom, $lama, $baru)) {
                    continue;
                }

                $angkatanLama = $kolom === KolomIdentitas::Nim ? $target->profilMahasiswa?->angkatan : null;
                $kolom->terapkan($target, $baru);
                $target->refresh()->load(['profilMahasiswa', 'profilDosen', 'profilPejabat']);
                $rekam[$kolom->value] = ['lama' => $lama, 'baru' => $baru];

                if ($kolom === KolomIdentitas::Nim && ! $adaAngkatanEksplisit) {
                    $angkatanBaru = $target->profilMahasiswa?->angkatan;
                    if ($angkatanBaru !== null && (string) $angkatanBaru !== (string) $angkatanLama) {
                        $rekam['angkatan_otomatis'] = [
                            'lama' => $angkatanLama !== null ? (string) $angkatanLama : null,
                            'baru' => (string) $angkatanBaru,
                        ];
                    }
                }
            }

            if ($rekam === []) {
                throw ValidationException::withMessages(['kolom' => 'Tidak ada perubahan: nilai baru sama dengan data saat ini.']);
            }

            AuditLog::catat(
                self::AKSI_UBAH_LANGSUNG,
                'User',
                (string) $target->id,
                [
                    'nama_target' => $target->nama,
                    'perubahan' => $rekam,
                    'alasan' => $alasan,
                ],
                $pelaku
            );

            return $rekam;
        });
    }

    /**
     * Daftar pejabat aktif yang berpotensi memutuskan permohonan pemohon tertentu.
     *
     * @return Collection<int, User>
     */
    public function daftarPemutusPotensial(User $pemohon): Collection
    {
        $kodePeran = $pemohon->punyaPeranDiDb([PeranKode::SuperAdmin, PeranKode::AdminFakultas])
            ? [PeranKode::SuperAdmin->value]
            : [PeranKode::SuperAdmin->value, PeranKode::AdminFakultas->value];

        return User::query()
            ->whereKeyNot($pemohon->id)
            ->where('status_akun', StatusAkun::Aktif->value)
            ->whereHas('perans', fn ($q) => $q->whereIn('kode', $kodePeran))
            ->get();
    }

    private function nilaiSama(KolomIdentitas $kolom, ?string $lama, string $baru): bool
    {
        $lamaBersih = $lama === null ? '' : $kolom->bersihkan($lama);

        return $lamaBersih === $baru;
    }

    private function simpanBukti(UploadedFile $file, User $pemohon): Berkas
    {
        $ekstensi = $file->getClientOriginalExtension() ?: 'bin';
        $path = $file->storeAs('berkas/identitas', Str::random(40).'.'.$ekstensi, 'local');

        return Berkas::create([
            'pengajuan_id' => null,
            'persyaratan_id' => null,
            'jenis' => JenisBerkas::BuktiPerubahanData,
            'versi' => 1,
            'aktif' => true,
            'path_privat' => $path,
            'nama_asli' => $file->getClientOriginalName(),
            'mime' => $file->getClientMimeType() ?: 'application/octet-stream',
            'ukuran' => $file->getSize(),
            'hash_sha256' => hash_file('sha256', $file->getRealPath()),
            'sensitif' => true,
            'diunggah_oleh' => $pemohon->id,
        ]);
    }
}
