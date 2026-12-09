<?php

namespace App\Http\Requests\Tagihan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TambahPenerimaTagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kelola-tagihan') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'angkatan' => ['nullable', 'array'],
            'angkatan.*' => ['string', 'max:4'],
            'tambahan_user_ids' => ['nullable', 'array'],
            'tambahan_user_ids.*' => ['integer', 'exists:users,id'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $angkatan = array_filter((array) $this->input('angkatan', []), fn ($v): bool => filled($v));
            $tambahan = array_filter((array) $this->input('tambahan_user_ids', []), fn ($v): bool => filled($v));

            if ($angkatan === [] && $tambahan === []) {
                $validator->errors()->add('angkatan', 'Pilih minimal satu tahun angkatan atau mahasiswa individual.');
            }
        });
    }
}
