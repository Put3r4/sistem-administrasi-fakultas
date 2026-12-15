<?php

namespace App\Http\Requests;

use App\Enums\KolomIdentitas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AjukanPerubahanDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $perubahan = $this->input('perubahan');
        $kolomDipilih = $this->input('kolom');

        if (! is_array($perubahan) || ! is_array($kolomDipilih)) {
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
        $pengguna = $this->user();
        $tersedia = collect(KolomIdentitas::untukUser($pengguna, langsung: false))
            ->map(fn (KolomIdentitas $kolom) => $kolom->value)
            ->all();

        $aturan = [
            'kolom' => ['required', 'array', 'min:1'],
            'kolom.*' => ['string', Rule::in($tersedia)],
            'alasan' => ['required', 'string', 'min:10', 'max:500'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
            'password' => ['required', 'current_password'],
        ];

        $kolomDipilih = $this->input('kolom');
        if (is_array($kolomDipilih)) {
            foreach ($kolomDipilih as $kunci) {
                $kolom = is_string($kunci) ? KolomIdentitas::tryFrom($kunci) : null;
                if ($kolom && in_array($kolom->value, $tersedia, true)) {
                    $aturan["perubahan.{$kolom->value}"] = $kolom->aturan($pengguna);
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
            'kolom.*.in' => 'Salah satu data yang dipilih tidak dapat diajukan untuk akun Anda.',
            'alasan.required' => 'Alasan perubahan wajib diisi.',
            'alasan.min' => 'Alasan perubahan minimal 10 karakter agar dapat dipertimbangkan.',
            'alasan.max' => 'Alasan perubahan maksimal 500 karakter.',
            'bukti.mimes' => 'Bukti harus berformat JPG, JPEG, PNG, atau PDF.',
            'bukti.max' => 'Ukuran bukti maksimal 5 MB.',
            'bukti.file' => 'Berkas bukti tidak valid.',
            'password.required' => 'Kata sandi wajib diisi untuk mengonfirmasi permohonan.',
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
