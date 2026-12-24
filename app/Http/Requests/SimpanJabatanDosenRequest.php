<?php

namespace App\Http\Requests;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\JabatanDosen;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanJabatanDosenRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->punyaPeran(PeranKode::SuperAdmin)
            || $this->user()?->punyaPeran(PeranKode::Dekan);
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
            'jenis' => ['required', 'in:kaprodi,sekprodi,kepala_lab'],
            'prodi_id' => ['required', 'exists:prodi,id'],
            'nama_lab' => ['nullable', 'string', 'max:150'],
            'mulai' => ['nullable', 'string'],
            'alasan' => ['nullable', 'string', 'max:500'],
            'ganti' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'dosen_id.required' => 'Pilih dosen yang akan ditetapkan.',
            'dosen_id.exists' => 'Dosen yang dipilih tidak ditemukan atau akunnya belum aktif.',
            'jenis.required' => 'Jenis jabatan wajib dipilih.',
            'jenis.in' => 'Jenis jabatan harus berupa Kaprodi, Sekprodi, atau Kepala Lab.',
            'prodi_id.required' => 'Program studi wajib dipilih.',
            'prodi_id.exists' => 'Program studi yang dipilih tidak valid.',
        ];
    }

    /**
     * Validasi tambahan setelah aturan dasar.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->dosen_id) {
                $dosen = User::find($this->dosen_id);
                if ($dosen && (! $dosen->punyaPeranDiDb(PeranKode::Dosen) || ! $dosen->aksesAktif())) {
                    $validator->errors()->add('dosen_id', 'Pengguna yang dipilih harus memiliki peran Dosen aktif dan belum kedaluwarsa.');
                }

                if ($dosen && in_array($this->jenis, [JenisJabatan::Kaprodi->value, JenisJabatan::Sekprodi->value], true)) {
                    $jabatanAktifPimpinan = JabatanDosen::with('prodi')
                        ->where('dosen_id', $dosen->id)
                        ->whereIn('jenis', [JenisJabatan::Kaprodi->value, JenisJabatan::Sekprodi->value])
                        ->aktif()
                        ->first();

                    if ($jabatanAktifPimpinan) {
                        $jenisBaru = JenisJabatan::from((string) $this->jenis)->label();
                        $jenisAktif = $jabatanAktifPimpinan->jenis instanceof JenisJabatan
                            ? $jabatanAktifPimpinan->jenis->label()
                            : JenisJabatan::from((string) $jabatanAktifPimpinan->jenis)->label();
                        $prodiAktif = $jabatanAktifPimpinan->prodi?->nama ?? 'Program Studi';

                        $validator->errors()->add(
                            'dosen_id',
                            "{$dosen->nama} sudah menjabat sebagai {$jenisAktif} ({$prodiAktif}) dan tidak dapat merangkap sebagai {$jenisBaru}. Jabatan Kaprodi dan Sekretaris Program Studi tidak dapat dipegang oleh 1 orang yang sama."
                        );
                    }
                }
            }
        });
    }
}
