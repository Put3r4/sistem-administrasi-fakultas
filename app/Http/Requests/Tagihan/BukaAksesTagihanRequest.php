<?php

namespace App\Http\Requests\Tagihan;

use Illuminate\Foundation\Http\FormRequest;

class BukaAksesTagihanRequest extends FormRequest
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
            'penerima_ids' => ['required', 'array', 'min:1'],
            'penerima_ids.*' => ['required', 'string'],
            'batas_bayar_khusus' => ['nullable', 'date', 'after_or_equal:today'],
            'alasan' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'penerima_ids.required' => 'Pilih minimal satu mahasiswa untuk dibuka kembali akses bayarnya.',
            'penerima_ids.min' => 'Pilih minimal satu mahasiswa untuk dibuka kembali akses bayarnya.',
            'batas_bayar_khusus.after_or_equal' => 'Batas bayar khusus tidak boleh sebelum hari ini.',
            'alasan.required' => 'Alasan pembukaan akses wajib diisi.',
            'alasan.min' => 'Alasan pembukaan akses minimal 3 karakter.',
        ];
    }
}
