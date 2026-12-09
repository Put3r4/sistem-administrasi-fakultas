<?php

namespace App\Http\Requests\Tagihan;

use Illuminate\Foundation\Http\FormRequest;

class SimpanRekeningProdiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kelola-master-tagihan') ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'prodi_id' => ['required', 'integer', 'exists:prodi,id'],
            'nama_bank' => ['required', 'string', 'max:80'],
            'nomor_rekening' => ['required', 'string', 'max:50'],
            'atas_nama_rekening' => ['required', 'string', 'max:150'],
            'catatan_pembayaran' => ['nullable', 'string', 'max:500'],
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
            'prodi_id.exists' => 'Program studi tidak ditemukan.',
            'nama_bank.required' => 'Nama bank wajib diisi.',
            'nomor_rekening.required' => 'Nomor rekening wajib diisi.',
            'atas_nama_rekening.required' => 'Nama pemilik rekening wajib diisi.',
        ];
    }
}
