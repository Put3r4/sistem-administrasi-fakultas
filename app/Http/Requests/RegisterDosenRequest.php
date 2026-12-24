<?php

namespace App\Http\Requests;

use App\Models\Prodi;
use App\Support\IdentitasAkunUnik;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class RegisterDosenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawProdi = $this->input('prodi_id') ?? $this->input('dosen_prodi');
        $prodiId = null;

        if ($rawProdi) {
            $prodi = Prodi::where('id', $rawProdi)
                ->orWhere('kode', $rawProdi)
                ->orWhere('nama', $rawProdi)
                ->first();
            $prodiId = $prodi?->id;
        }

        $rawEmail = $this->input('email');
        $rawNidn = $this->input('nidn') ?? $this->input('dosen_nidn');
        $nidnBersih = is_scalar($rawNidn) ? trim((string) $rawNidn) : '';

        $this->merge([
            'email' => is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : $rawEmail,
            'nama' => $this->input('nama') ?? $this->input('dosen_nama'),
            'nidn' => $nidnBersih !== '' ? $nidnBersih : null,
            'prodi_id' => $prodiId,
            'gelar' => $this->input('gelar') ?? $this->input('dosen_gelar'),
            'no_wa' => $this->input('no_wa') ?? $this->input('dosen_whatsapp'),
        ]);
    }

    /**
     * Periksa apakah alamat email termasuk domain resmi kampus yang diizinkan untuk dosen.
     */
    public static function emailDomainKampus(string $email): bool
    {
        $emailBersih = mb_strtolower(trim($email));
        $bagian = explode('@', $emailBersih);
        if (count($bagian) !== 2) {
            return false;
        }

        $domain = $bagian[1];
        $diizinkan = (array) config('frs.domain_email_dosen', ['uts.ac.id']);

        foreach ($diizinkan as $allowed) {
            $allowedBersih = mb_strtolower(trim((string) $allowed));
            if ($allowedBersih !== '' && ($domain === $allowedBersih || str_ends_with($domain, '.'.$allowedBersih))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'min:3', 'max:150'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! self::emailDomainKampus((string) $value)) {
                        $daftarDomain = implode(', ', array_map(
                            fn (string $d): string => '@'.$d,
                            (array) config('frs.domain_email_dosen', ['uts.ac.id'])
                        ));
                        $fail("Pendaftaran akun dosen wajib menggunakan email resmi kampus ({$daftarDomain}).");
                    }
                },
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $pass = (string) $value;
                    if (! preg_match('/[A-Z]/', $pass) || ! preg_match('/[a-z]/', $pass)) {
                        $fail('Kata sandi harus mengandung huruf besar dan huruf kecil.');
                    }
                    if (! preg_match('/[0-9]/', $pass)) {
                        $fail('Kata sandi harus mengandung minimal satu angka.');
                    }
                },
            ],
            'nidn' => [
                'nullable',
                'string',
                'regex:/^[0-9]+$/',
                'max:20',
                'unique:profil_dosen,nidn',
                IdentitasAkunUnik::aturanNomorInduk(),
            ],
            'prodi_id' => ['required', 'exists:prodi,id'],
            'gelar' => ['nullable', 'string', 'max:50'],
            'no_wa' => ['required', 'string', 'regex:/^08[0-9]{10,11}$/', IdentitasAkunUnik::aturanNoWa()],
            'dosen_identitas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'identitas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'berkas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap beserta gelar wajib diisi.',
            'nama.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Alamat surel wajib diisi.',
            'email.email' => 'Format alamat surel tidak valid.',
            'email.unique' => 'Alamat surel sudah terdaftar dalam sistem.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'nidn.required' => 'Nomor Induk Dosen Nasional (NIDN) wajib diisi.',
            'nidn.regex' => 'Hanya boleh angka, maksimal 20 karakter',
            'nidn.max' => 'Hanya boleh angka, maksimal 20 karakter',
            'nidn.unique' => 'Nomor Induk Dosen Nasional (NIDN) sudah terdaftar.',
            'prodi_id.required' => 'Program studi wajib dipilih.',
            'prodi_id.exists' => 'Program studi yang dipilih tidak valid.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Nomor WhatsApp wajib diawali 08 dan berjumlah tepat 12–13 digit angka.',
            'dosen_identitas.mimes' => 'Berkas identitas harus berformat JPG, JPEG, PNG, atau PDF.',
            'dosen_identitas.max' => 'Ukuran berkas identitas maksimal 2 MB.',
            'identitas.mimes' => 'Berkas identitas harus berformat JPG, JPEG, PNG, atau PDF.',
            'identitas.max' => 'Ukuran berkas identitas maksimal 2 MB.',
            'berkas.mimes' => 'Berkas identitas harus berformat JPG, JPEG, PNG, atau PDF.',
            'berkas.max' => 'Ukuran berkas identitas maksimal 2 MB.',
        ];
    }
}
