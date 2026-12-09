<?php

namespace App\Http\Requests\Tagihan;

use App\Enums\KategoriTagihan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanMasterItemTagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kelola-master-tagihan') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'prodi_id' => ['required', 'integer', 'exists:prodi,id'],
            'kategori' => ['required', Rule::in([KategoriTagihan::Praktikum->value, KategoriTagihan::Skripsi->value])],
            'nama_item' => ['required', 'string', 'max:150'],
            'nominal_default' => ['required', 'integer', 'min:1000'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
            'aktif' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prodi_id.required' => 'Program studi wajib dipilih.',
            'kategori.required' => 'Kategori tagihan wajib dipilih.',
            'nama_item.required' => 'Nama item tagihan wajib diisi.',
            'nominal_default.required' => 'Nominal tarif default wajib diisi.',
            'nominal_default.integer' => 'Nominal tarif harus berupa bilangan bulat.',
            'nominal_default.min' => 'Nominal tarif minimal Rp 1.000.',
        ];
    }
}
