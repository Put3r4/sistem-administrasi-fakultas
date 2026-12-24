<?php

namespace App\Enums;

use App\Http\Requests\RegisterDosenRequest;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\User;
use App\Support\IdentitasAkunUnik;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Daftar data identitas pengguna beserta aturan perubahannya.
 *
 * Kolom berjalur "permohonan" hanya dapat berubah setelah disetujui Admin Fakultas atau Super Admin.
 * Kolom berjalur "langsung" (nomor WhatsApp dan alamat domisili) dapat diperbarui sendiri oleh pemilik akun.
 */
enum KolomIdentitas: string
{
    case Nama = 'nama';
    case Email = 'email';
    case Nim = 'nim';
    case TempatLahir = 'tempat_lahir';
    case TanggalLahir = 'tanggal_lahir';
    case ProdiMahasiswa = 'prodi_mahasiswa';
    case Angkatan = 'angkatan';
    case Nidn = 'nidn';
    case ProdiDosen = 'prodi_dosen';
    case Gelar = 'gelar';
    case NipNidn = 'nip_nidn';
    case NoWa = 'no_wa';
    case Alamat = 'alamat';

    /**
     * Dapatkan label bahasa Indonesia untuk kolom identitas.
     */
    public function label(): string
    {
        return match ($this) {
            self::Nama => 'Nama Lengkap',
            self::Email => 'Alamat Email',
            self::Nim => 'Nomor Induk Mahasiswa (NIM)',
            self::TempatLahir => 'Tempat Lahir',
            self::TanggalLahir => 'Tanggal Lahir',
            self::ProdiMahasiswa => 'Program Studi',
            self::Angkatan => 'Tahun Angkatan',
            self::Nidn => 'NIDN',
            self::ProdiDosen => 'Program Studi Homebase',
            self::Gelar => 'Gelar Akademik',
            self::NipNidn => 'NIP / NIDN',
            self::NoWa => 'Nomor WhatsApp',
            self::Alamat => 'Alamat Domisili',
        };
    }

    /**
     * Label ringkas untuk chip pilihan pada antarmuka.
     */
    public function labelRingkas(): string
    {
        return match ($this) {
            self::Nim => 'NIM',
            self::Email => 'Email',
            self::TanggalLahir => 'Tanggal Lahir',
            self::ProdiMahasiswa, self::ProdiDosen => 'Program Studi',
            self::Nama => 'Nama',
            self::Angkatan => 'Angkatan',
            self::NoWa => 'No. WhatsApp',
            default => $this->label(),
        };
    }

    /**
     * Petunjuk pengisian yang tampil di bawah input.
     */
    public function petunjuk(): string
    {
        return match ($this) {
            self::Nama => 'Tulis sesuai dokumen resmi (KTP/KTM/SK).',
            self::Email => 'Alamat email aktif; dipakai juga untuk masuk ke sistem (akun dosen wajib email resmi kampus).',
            self::Nim => 'Angka saja. NIM dipakai untuk masuk ke sistem dan menyinkronkan tahun angkatan masuk.',
            self::TempatLahir => 'Kota atau kabupaten sesuai KTP, tanpa angka.',
            self::TanggalLahir => 'Sesuai KTP atau akta kelahiran.',
            self::ProdiMahasiswa, self::ProdiDosen => 'Pilih program studi yang berlaku.',
            self::Angkatan => 'Tahun masuk sebagai mahasiswa.',
            self::Nidn => 'Opsional. Angka saja, sesuai SK atau kartu NIDN.',
            self::Gelar => 'Contoh: M.Kom., Dr. Lampirkan ijazah atau SK sebagai bukti.',
            self::NipNidn => 'Angka saja, sesuai SK jabatan.',
            self::NoWa => 'Diawali 08, total 12–13 digit.',
            self::Alamat => 'Alamat tinggal saat ini.',
        };
    }

    /**
     * Jenis kontrol input pada formulir: teks, email, tanggal, telepon, area teks, prodi, atau angkatan.
     */
    public function tipeInput(): string
    {
        return match ($this) {
            self::Email => 'email',
            self::TanggalLahir => 'date',
            self::NoWa => 'tel',
            self::Alamat => 'textarea',
            self::ProdiMahasiswa, self::ProdiDosen => 'prodi',
            self::Angkatan => 'angkatan',
            default => 'text',
        };
    }

    /**
     * Apakah kolom ini dapat diperbarui langsung oleh pemilik akun (tanpa permohonan).
     */
    public function langsung(): bool
    {
        return in_array($this, [self::NoWa, self::Alamat], true);
    }

    /**
     * Apakah permohonan perubahan kolom ini wajib melampirkan bukti pendukung.
     */
    public function buktiWajib(): bool
    {
        return ! $this->langsung() && $this !== self::Email;
    }

    /**
     * Apakah perubahan kolom ini memengaruhi identitas pada pengajuan layanan yang sedang berjalan.
     */
    public function memengaruhiPengajuan(): bool
    {
        return ! in_array($this, [self::Email, self::NoWa, self::Alamat], true);
    }

    /**
     * Apakah kolom ini berlaku untuk pengguna yang bersangkutan (berdasarkan profil yang dimiliki).
     */
    public function tersedia(User $user): bool
    {
        return match ($this) {
            self::Nama, self::Email => true,
            self::Nim, self::TempatLahir, self::TanggalLahir, self::ProdiMahasiswa, self::Angkatan, self::Alamat => $user->profilMahasiswa !== null,
            self::Nidn, self::ProdiDosen, self::Gelar => $user->profilDosen !== null,
            self::NipNidn => $user->profilPejabat !== null,
            self::NoWa => $user->profilMahasiswa !== null || $user->profilDosen !== null || $user->profilPejabat !== null,
        };
    }

    /**
     * Dapatkan daftar kolom yang berlaku untuk pengguna, opsional disaring menurut jalur perubahan.
     *
     * @return list<self>
     */
    public static function untukUser(User $user, ?bool $langsung = null): array
    {
        $hasil = [];

        foreach (self::cases() as $kolom) {
            if (! $kolom->tersedia($user)) {
                continue;
            }

            if ($langsung !== null && $kolom->langsung() !== $langsung) {
                continue;
            }

            $hasil[] = $kolom;
        }

        return $hasil;
    }

    /**
     * Nilai mentah kolom saat ini milik pengguna (tanggal berformat Y-m-d, prodi berupa ID).
     */
    public function nilaiSaatIni(User $user): ?string
    {
        $nilai = match ($this) {
            self::Nama => $user->nama,
            self::Email => $user->email,
            self::Nim => $user->profilMahasiswa?->nim,
            self::TempatLahir => $user->profilMahasiswa?->tempat_lahir,
            self::TanggalLahir => $user->profilMahasiswa?->tanggal_lahir?->format('Y-m-d'),
            self::ProdiMahasiswa => $user->profilMahasiswa?->prodi_id,
            self::Angkatan => $user->profilMahasiswa?->angkatan,
            self::Alamat => $user->profilMahasiswa?->alamat,
            self::Nidn => $user->profilDosen?->nidn,
            self::ProdiDosen => $user->profilDosen?->prodi_id,
            self::Gelar => $user->profilDosen?->gelar,
            self::NipNidn => $user->profilPejabat?->nip_nidn,
            self::NoWa => $user->profilMahasiswa?->no_wa ?? $user->profilDosen?->no_wa ?? $user->profilPejabat?->no_wa,
        };

        return $nilai === null ? null : (string) $nilai;
    }

    /**
     * Ubah nilai mentah menjadi teks yang ramah dibaca pengguna.
     */
    public function tampilkan(?string $nilai): string
    {
        if ($nilai === null || trim($nilai) === '') {
            return '-';
        }

        return match ($this) {
            self::ProdiMahasiswa, self::ProdiDosen => Prodi::find($nilai)?->nama ?? "Prodi #{$nilai}",
            self::TanggalLahir => $this->formatTanggal($nilai),
            default => $nilai,
        };
    }

    /**
     * Bersihkan nilai masukan sebelum divalidasi dan disimpan.
     */
    public function bersihkan(mixed $nilai): string
    {
        $teks = is_scalar($nilai) ? trim((string) $nilai) : '';

        return match ($this) {
            self::Email => mb_strtolower($teks),
            self::NoWa => preg_replace('/[^0-9]/', '', $teks) ?? '',
            default => $teks,
        };
    }

    /**
     * Aturan validasi untuk nilai baru kolom ini pada pengguna tujuan.
     *
     * @return array<int, mixed>
     */
    public function aturan(User $target): array
    {
        $batasTermuda = now()->subYears(15)->toDateString();
        $batasTertua = now()->subYears(70)->toDateString();
        $daftarAngkatan = ProfilMahasiswa::daftarAngkatanTersedia();

        $aturanEmail = ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target->id)];
        if ($target->profilDosen !== null || $target->punyaPeranDiDb(PeranKode::Dosen)) {
            $aturanEmail[] = function (string $attribute, mixed $value, Closure $fail): void {
                if (! RegisterDosenRequest::emailDomainKampus((string) $value)) {
                    $daftarDomain = implode(', ', array_map(
                        fn (string $d): string => '@'.$d,
                        (array) config('frs.domain_email_dosen', ['uts.ac.id'])
                    ));
                    $fail("Email dosen wajib menggunakan domain resmi kampus ({$daftarDomain}).");
                }
            };
        }

        return match ($this) {
            self::Nama => ['required', 'string', 'min:3', 'max:150'],
            self::Email => $aturanEmail,
            self::Nim => ['required', 'string', 'regex:/^[0-9]+$/', 'max:20', Rule::unique('profil_mahasiswa', 'nim')->ignore($target->id, 'user_id'), IdentitasAkunUnik::aturanNomorInduk($target->id)],
            self::TempatLahir => ['required', 'string', 'min:2', 'max:100', 'not_regex:/[0-9]/'],
            self::TanggalLahir => ['required', 'date_format:Y-m-d', "after_or_equal:{$batasTertua}", "before_or_equal:{$batasTermuda}"],
            self::ProdiMahasiswa, self::ProdiDosen => ['required', 'integer', 'exists:prodi,id'],
            self::Angkatan => ['required', 'digits:4', 'integer', 'min:'.min($daftarAngkatan), 'max:'.max($daftarAngkatan)],
            self::Nidn => ['nullable', 'string', 'regex:/^[0-9]+$/', 'max:20', Rule::unique('profil_dosen', 'nidn')->ignore($target->id, 'user_id'), IdentitasAkunUnik::aturanNomorInduk($target->id)],
            self::Gelar => ['required', 'string', 'max:50'],
            self::NipNidn => ['required', 'string', 'regex:/^[0-9]+$/', 'max:20', Rule::unique('profil_pejabat', 'nip_nidn')->ignore($target->id, 'user_id'), IdentitasAkunUnik::aturanNomorInduk($target->id)],
            self::NoWa => ['required', 'string', 'regex:/^08[0-9]{10,11}$/', IdentitasAkunUnik::aturanNoWa($target->id)],
            self::Alamat => ['required', 'string', 'min:5', 'max:500'],
        };
    }

    /**
     * Pesan galat kustom bahasa Indonesia untuk atribut perubahan.
     *
     * @return array<string, string>
     */
    public static function pesanValidasi(): array
    {
        $pesan = [];

        foreach (self::cases() as $kolom) {
            $kunci = "perubahan.{$kolom->value}";
            $label = $kolom->label();

            $pesan["{$kunci}.required"] = "{$label} baru wajib diisi.";
            $pesan["{$kunci}.unique"] = "{$label} sudah digunakan oleh akun lain.";
            $pesan["{$kunci}.min"] = "{$label} baru terlalu pendek.";
            $pesan["{$kunci}.max"] = "{$label} baru terlalu panjang.";
            $pesan["{$kunci}.regex"] = $kolom === self::NoWa
                ? 'Nomor WhatsApp wajib diawali 08 dan berjumlah tepat 12–13 digit angka.'
                : "Format {$label} baru tidak valid (hanya angka).";
            $pesan["{$kunci}.email"] = 'Format alamat email tidak valid.';
            $pesan["{$kunci}.not_regex"] = "{$label} tidak boleh mengandung angka.";
            $pesan["{$kunci}.date_format"] = 'Format tanggal lahir tidak valid.';
            $pesan["{$kunci}.before_or_equal"] = 'Tanggal lahir tidak logis (usia minimal 15 tahun).';
            $pesan["{$kunci}.after_or_equal"] = 'Tanggal lahir tidak logis (usia maksimal 70 tahun).';
            $pesan["{$kunci}.exists"] = 'Program studi yang dipilih tidak ditemukan.';
            $pesan["{$kunci}.digits"] = 'Tahun angkatan harus 4 digit.';
        }

        return $pesan;
    }

    /**
     * Terapkan nilai baru ke data pengguna. Dipanggil di dalam transaksi oleh layanan perubahan data.
     */
    public function terapkan(User $user, string $nilai): void
    {
        match ($this) {
            self::Nama => $user->update(['nama' => $nilai]),
            self::Email => $user->update(['email' => $nilai]),
            self::Nim => $this->terapkanNim($user, $nilai),
            self::TempatLahir => $user->profilMahasiswa?->update(['tempat_lahir' => $nilai]),
            self::TanggalLahir => $user->profilMahasiswa?->update(['tanggal_lahir' => $nilai]),
            self::ProdiMahasiswa => $user->profilMahasiswa?->update(['prodi_id' => (int) $nilai]),
            self::Angkatan => $user->profilMahasiswa?->update(['angkatan' => $nilai]),
            self::Alamat => $user->profilMahasiswa?->update(['alamat' => $nilai]),
            self::Nidn => $user->profilDosen?->update(['nidn' => trim($nilai) !== '' ? trim($nilai) : null]),
            self::ProdiDosen => $user->profilDosen?->update(['prodi_id' => (int) $nilai]),
            self::Gelar => $user->profilDosen?->update(['gelar' => $nilai]),
            self::NipNidn => $user->profilPejabat?->update(['nip_nidn' => $nilai]),
            self::NoWa => $this->terapkanNoWa($user, $nilai),
        };
    }

    private function terapkanNim(User $user, string $nilai): void
    {
        if (! $user->profilMahasiswa) {
            return;
        }

        $dataUpdate = ['nim' => $nilai];
        $angkatanDariNim = ProfilMahasiswa::angkatanDariNim($nilai);
        if ($angkatanDariNim !== null) {
            $dataUpdate['angkatan'] = (string) $angkatanDariNim;
        }

        $user->profilMahasiswa->update($dataUpdate);
    }

    private function terapkanNoWa(User $user, string $nilai): void
    {
        $user->profilMahasiswa?->update(['no_wa' => $nilai]);
        $user->profilDosen?->update(['no_wa' => $nilai]);
        $user->profilPejabat?->update(['no_wa' => $nilai]);
    }

    private function formatTanggal(string $nilai): string
    {
        try {
            return Carbon::parse($nilai)->format('d/m/Y');
        } catch (\Throwable) {
            return $nilai;
        }
    }
}
