<?php

namespace App\Http\Requests\Tagihan;

use Illuminate\Foundation\Http\FormRequest;

class PutuskanPembayaranTagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('verifikasi-tagihan') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'catatan.required' => 'Catatan alasan revisi wajib diisi.',
            'catatan.min' => 'Catatan alasan revisi minimal 5 karakter.',
        ];
    }
}
