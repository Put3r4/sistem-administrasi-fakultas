<?php

namespace App\Http\Requests\SuperAdmin;

use App\Enums\KolomIdentitas;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UbahIdentitasLangsungRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('kelola-akun');
    }

    protected function prepareForValidation(): void
    {
        $perubahan = $this->input('perubahan');

        if (! is_array($perubahan)) {
            return;
        }

        $dibersihkan = [];
        foreach ($perubahan as $kunci => $nilai) {
            $kolom = KolomIdentitas::tryFrom((string) $kunci);
            $dibersihkan[$kunci] = $kolom ? $kolom->bersihkan($nilai) : $nilai;
        }

        $this->merge(['perubahan' => $dibersihkan]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $target */
        $target = $this->route('user');
        $tersedia = collect(KolomIdentitas::untukUser($target))
            ->map(fn (KolomIdentitas $kolom) => $kolom->value)
            ->all();

        $aturan = [
            'kolom' => ['required', 'array', 'min:1'],
            'kolom.*' => ['string', Rule::in($tersedia)],
            'alasan' => ['required', 'string', 'min:10', 'max:500'],
            'password' => ['required', 'current_password'],
        ];

        $kolomDipilih = $this->input('kolom');
        if (is_array($kolomDipilih)) {
            foreach ($kolomDipilih as $kunci) {
                $kolom = is_string($kunci) ? KolomIdentitas::tryFrom($kunci) : null;
                if ($kolom && in_array($kolom->value, $tersedia, true)) {
                    $aturan["perubahan.{$kolom->value}"] = $kolom->aturan($target);
                }
            }
        }

        return $aturan;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge(KolomIdentitas::pesanValidasi(), [
            'kolom.required' => 'Pilih minimal satu data yang ingin diubah.',
            'kolom.min' => 'Pilih minimal satu data yang ingin diubah.',
            'kolom.*.in' => 'Salah satu data yang dipilih tidak berlaku untuk akun ini.',
            'alasan.required' => 'Alasan perubahan wajib diisi.',
            'alasan.min' => 'Alasan perubahan minimal 10 karakter.',
            'password.required' => 'Kata sandi Anda wajib diisi untuk mengonfirmasi perubahan.',
            'password.current_password' => 'Kata sandi tidak cocok dengan data kami.',
        ]);
    }

    /**
     * Pasangan kolom dan nilai baru yang sudah tervalidasi.
     *
     * @return array<string, string>
     */
    public function nilaiBaru(): array
    {
        $hasil = [];
        $perubahan = (array) $this->validated('perubahan', []);

        foreach ((array) $this->validated('kolom', []) as $kunci) {
            $hasil[$kunci] = (string) ($perubahan[$kunci] ?? '');
        }

        return $hasil;
    }
}
