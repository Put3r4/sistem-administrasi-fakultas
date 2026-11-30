<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;

class ResetDuaLangkahRequest extends FormRequest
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
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password_super_admin.required' => 'Kata sandi Super Admin wajib diisi.',
            'alasan.required' => 'Alasan reset dua langkah wajib diisi.',
            'alasan.min' => 'Alasan reset dua langkah minimal 5 karakter.',
            'alasan.max' => 'Alasan reset dua langkah maksimal 500 karakter.',
        ];
    }

    /**
     * Verifikasi kata sandi Super Admin.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $user = $this->user();
            if ($user && ! Hash::check($this->input('password_super_admin'), $user->password)) {
                $validator->errors()->add('password_super_admin', 'Kata sandi Super Admin yang Anda masukkan salah.');
            }
        });
    }
}
