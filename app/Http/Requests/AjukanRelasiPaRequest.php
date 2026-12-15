<?php

namespace App\Http\Requests;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AjukanRelasiPaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->punyaPeran(PeranKode::Mahasiswa)
            && $this->user()?->apakahAktif();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'dosen_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('status_akun', StatusAkun::Aktif->value);
                }),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dosen_id.required' => 'Pilih Dosen Pembimbing Akademik yang dituju.',
            'dosen_id.exists' => 'Dosen yang dipilih tidak valid atau akun belum aktif.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $user = $this->user();
            if ($user && (int) $user->id === (int) $this->dosen_id) {
                $validator->errors()->add('dosen_id', 'Anda tidak dapat memilih diri Anda sendiri sebagai dosen pembimbing.');
            }

            if ($this->dosen_id) {
                $dosen = User::find($this->dosen_id);
                if ($dosen && (! $dosen->punyaPeran(PeranKode::Dosen) || ! $dosen->apakahAktif())) {
                    $validator->errors()->add('dosen_id', 'Pengguna yang dipilih harus memiliki peran Dosen.');
                }
            }
        });
    }
}
