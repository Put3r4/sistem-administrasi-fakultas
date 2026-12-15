<?php

namespace App\Http\Requests;

use App\Support\IdentitasAkunUnik;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class RegisterPejabatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $peran = $this->input('peran', 'admin_fakultas');
        $nama = $this->input('nama') ?? $this->input('admin_nama') ?? $this->input('pimpinan_nama');
        $nip = $this->input('nip_nidn') ?? $this->input('nip') ?? $this->input('admin_nip') ?? $this->input('pimpinan_nip');

        $jabatan = $this->input('jabatan_struktural') ?? $this->input('admin_jabatan') ?? $this->input('pimpinan_jabatan');
        if (! $jabatan) {
            if ($peran === 'dekan') {
                $jabatan = 'Dekan Fakultas Rekayasa Sistem';
            } elseif ($peran === 'wakil_dekan') {
                $jabatan = 'Wakil Dekan Fakultas Rekayasa Sistem';
            } else {
                $jabatan = 'Staf Administrasi Fakultas';
            }
        }

        $noWa = $this->input('no_wa') ?? $this->input('admin_whatsapp') ?? $this->input('pimpinan_whatsapp');

        $rawEmail = $this->input('email');

        $this->merge([
            'email' => is_string($rawEmail) ? mb_strtolower(trim($rawEmail)) : $rawEmail,
            'nama' => $nama,
            'nip_nidn' => $nip,
            'jabatan_struktural' => $jabatan,
            'no_wa' => $noWa,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'peran' => ['required', 'string', 'in:admin_fakultas,dekan,wakil_dekan'],
            'nama' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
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
            'nip_nidn' => [
                'required',
                'string',
                'regex:/^[0-9]+$/',
                'max:20',
                'unique:profil_pejabat,nip_nidn',
                IdentitasAkunUnik::aturanNomorInduk(),
            ],
            'jabatan_struktural' => ['required', 'string', 'max:100'],
            'no_wa' => ['required', 'string', 'regex:/^08[0-9]{10,11}$/', IdentitasAkunUnik::aturanNoWa()],
            'admin_sk' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'pimpinan_sk' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'sk_jabatan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'berkas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'peran.required' => 'Peran pengguna wajib dipilih.',
            'peran.in' => 'Peran yang dipilih tidak valid.',
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Alamat surel wajib diisi.',
            'email.email' => 'Format alamat surel tidak valid.',
            'email.unique' => 'Alamat surel sudah terdaftar dalam sistem.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'nip_nidn.required' => 'NIP atau NIDN wajib diisi.',
            'nip_nidn.regex' => 'Hanya boleh angka, maksimal 20 karakter',
            'nip_nidn.max' => 'Hanya boleh angka, maksimal 20 karakter',
            'nip_nidn.unique' => 'NIP atau NIDN sudah terdaftar.',
            'jabatan_struktural.required' => 'Jabatan struktural wajib diisi.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Nomor WhatsApp wajib diawali 08 dan berjumlah tepat 12–13 digit angka.',
            'admin_sk.mimes' => 'Berkas identitas / SK harus berformat JPG, JPEG, PNG, atau PDF.',
            'admin_sk.max' => 'Ukuran berkas SK maksimal 10 MB.',
            'pimpinan_sk.mimes' => 'Berkas SK harus berformat JPG, JPEG, PNG, atau PDF.',
            'pimpinan_sk.max' => 'Ukuran berkas SK maksimal 10 MB.',
            'sk_jabatan.mimes' => 'Berkas SK harus berformat JPG, JPEG, PNG, atau PDF.',
            'sk_jabatan.max' => 'Ukuran berkas SK maksimal 10 MB.',
            'berkas.mimes' => 'Berkas SK harus berformat JPG, JPEG, PNG, atau PDF.',
            'berkas.max' => 'Ukuran berkas SK maksimal 10 MB.',
        ];
    }
}
