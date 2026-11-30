<?php

namespace App\Http\Requests;

use App\Enums\PeranKode;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AkhiriRelasiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->punyaPeran(PeranKode::Dosen)
            || $this->user()?->punyaPeran(PeranKode::SuperAdmin);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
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
            'alasan.required' => 'Alasan pengakhiran relasi bimbingan wajib diisi.',
            'alasan.min' => 'Alasan pengakhiran relasi bimbingan minimal 5 karakter.',
        ];
    }
}
