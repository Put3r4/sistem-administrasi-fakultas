<?php

namespace App\Http\Requests\SuperAdmin;

use Illuminate\Foundation\Http\FormRequest;

class PerpanjangAkunRequest extends FormRequest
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
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'alasan.required' => 'Alasan perpanjangan masa berlaku akun wajib diisi.',
            'alasan.min' => 'Alasan perpanjangan masa berlaku akun minimal 5 karakter.',
            'alasan.max' => 'Alasan perpanjangan masa berlaku akun maksimal 500 karakter.',
        ];
    }
}
