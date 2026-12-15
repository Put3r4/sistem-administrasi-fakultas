<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SetujuiAkunMassalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('verifikasi-akun') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1', 'max:15'],
            'ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.required' => 'Pilih minimal satu akun Mahasiswa atau Dosen untuk disetujui.',
            'ids.array' => 'Daftar akun yang dipilih tidak valid.',
            'ids.min' => 'Pilih minimal satu akun Mahasiswa atau Dosen untuk disetujui.',
            'ids.max' => 'Persetujuan massal maksimal 15 akun sekaligus, sesuai satu halaman antrean.',
            'ids.*.integer' => 'Identitas akun yang dipilih tidak valid.',
            'ids.*.distinct' => 'Akun yang sama tidak boleh dipilih lebih dari sekali.',
            'ids.*.exists' => 'Sebagian akun yang dipilih tidak ditemukan.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['ids', 'ids.*'])) {
                    return;
                }

                $ids = collect($this->input('ids'))
                    ->map(fn (mixed $id): int => (int) $id)
                    ->all();

                $pengguna = User::with('perans')->whereIn('id', $ids)->get()->keyBy('id');

                foreach ($ids as $id) {
                    $akun = $pengguna->get($id);

                    if (
                        $akun === null
                        || $akun->status_akun !== StatusAkun::Menunggu->value
                        || ! $akun->bolehDisetujuiMassal()
                    ) {
                        $validator->errors()->add(
                            'ids',
                            'Persetujuan massal hanya untuk akun Mahasiswa dan Dosen yang masih menunggu verifikasi. Akun lain harus diverifikasi satu per satu.'
                        );

                        return;
                    }
                }
            },
        ];
    }
}
