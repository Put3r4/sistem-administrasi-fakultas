<?php

namespace App\Http\Requests;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OverrideRelasiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->punyaPeran(PeranKode::SuperAdmin);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mahasiswa_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('status_akun', StatusAkun::Aktif->value);
                }),
            ],
            'dosen_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('status_akun', StatusAkun::Aktif->value);
                }),
            ],
            'jenis' => ['required', 'in:pa,pembimbing_1,pembimbing_2'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'mahasiswa_id.required' => 'Mahasiswa wajib dipilih.',
            'mahasiswa_id.exists' => 'Mahasiswa tidak valid atau akun belum aktif.',
            'dosen_id.required' => 'Dosen wajib dipilih.',
            'dosen_id.exists' => 'Dosen tidak valid atau akun belum aktif.',
            'jenis.required' => 'Jenis relasi wajib dipilih.',
            'jenis.in' => 'Jenis relasi tidak valid.',
            'alasan.required' => 'Alasan penetapan override wajib diisi.',
            'alasan.min' => 'Alasan penetapan override minimal 5 karakter.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->mahasiswa_id && $this->dosen_id && (int) $this->mahasiswa_id === (int) $this->dosen_id) {
                $validator->errors()->add('dosen_id', 'Dosen tidak boleh sama dengan mahasiswa.');
            }

            if ($this->mahasiswa_id) {
                $mhs = User::find($this->mahasiswa_id);
                if ($mhs && ! $mhs->punyaPeran(PeranKode::Mahasiswa)) {
                    $validator->errors()->add('mahasiswa_id', 'Pengguna harus memiliki peran Mahasiswa.');
                }
            }

            if ($this->dosen_id) {
                $dosen = User::find($this->dosen_id);
                if ($dosen && (! $dosen->punyaPeran(PeranKode::Dosen) || ! $dosen->apakahAktif())) {
                    $validator->errors()->add('dosen_id', 'Pengguna harus memiliki peran Dosen.');
                }
            }
        });
    }
}
