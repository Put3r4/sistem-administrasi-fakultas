<?php

namespace App\Http\Requests;

use App\Enums\PerihalKontak;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KirimPesanKontakRequest extends FormRequest
{
    /**
     * Tentukan apakah pengunjung berhak mengirim pesan kontak publik.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Bersihkan isian sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        $bersihkanSatuBaris = static function (mixed $nilai): string {
            return trim(preg_replace('/[\r\n]+/', ' ', (string) $nilai) ?? '');
        };

        $instansi = $bersihkanSatuBaris($this->input('instansi', ''));

        $this->merge([
            'nama' => $bersihkanSatuBaris($this->input('nama', '')),
            'instansi' => $instansi !== '' ? $instansi : null,
            'surel' => $bersihkanSatuBaris($this->input('surel', '')),
            'perihal' => trim((string) $this->input('perihal', '')),
            'pesan' => trim((string) $this->input('pesan', '')),
        ]);
    }

    /**
     * Aturan validasi formulir pesan kontak fakultas.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:120'],
            'instansi' => [
                'string',
                'max:150',
                Rule::when(
                    $this->input('perihal') === PerihalKontak::PengajuanKerjasama->value,
                    ['required'],
                    ['nullable'],
                ),
            ],
            'surel' => ['required', 'email', 'max:150'],
            'perihal' => ['required', 'string', Rule::enum(PerihalKontak::class)],
            'pesan' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }

    /**
     * Pesan galat validasi dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap atau PIC wajib diisi.',
            'nama.max' => 'Nama lengkap maksimal 120 karakter.',
            'instansi.required' => 'Asal instansi atau lembaga wajib diisi untuk pengajuan kerja sama.',
            'instansi.max' => 'Asal instansi atau lembaga maksimal 150 karakter.',
            'surel.required' => 'Alamat surel aktif wajib diisi.',
            'surel.email' => 'Format alamat surel tidak valid.',
            'surel.max' => 'Alamat surel maksimal 150 karakter.',
            'perihal.required' => 'Perihal atau keperluan pesan wajib dipilih.',
            'perihal.Illuminate\Validation\Rules\Enum' => 'Pilihan perihal pesan tidak valid.',
            'pesan.required' => 'Isi pesan atau rincian pengajuan wajib diisi.',
            'pesan.min' => 'Isi pesan minimal 10 karakter agar dapat ditindaklanjuti.',
            'pesan.max' => 'Isi pesan maksimal 3.000 karakter.',
        ];
    }
}
