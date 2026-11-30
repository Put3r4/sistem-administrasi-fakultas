<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class HapusAkunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kelola-akun') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'password_super_admin' => ['required', 'string'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
            'konfirmasi' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password_super_admin.required' => 'Kata sandi Super Admin wajib diisi.',
            'alasan.required' => 'Alasan penghapusan akun wajib diisi.',
            'alasan.min' => 'Alasan penghapusan akun minimal 5 karakter.',
            'alasan.max' => 'Alasan penghapusan akun maksimal 500 karakter.',
            'konfirmasi.required' => 'Teks konfirmasi wajib diketik persis KONFIRMASI.',
        ];
    }

    /**
     * Verifikasi kata sandi Super Admin dan teks konfirmasi persis.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $user = $this->user();
            if ($user && ! Hash::check($this->input('password_super_admin'), $user->password)) {
                $validator->errors()->add('password_super_admin', 'Kata sandi Super Admin yang Anda masukkan salah.');
            }

            if ($this->input('konfirmasi') !== 'KONFIRMASI') {
                $validator->errors()->add('konfirmasi', 'Teks konfirmasi harus diketik persis KONFIRMASI (huruf kapital semua).');
            }
        });
    }
}
