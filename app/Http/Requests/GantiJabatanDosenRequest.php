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

class GantiJabatanDosenRequest extends FormRequest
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
            'jabatan_lama_id' => ['required', 'exists:jabatan_dosen,id'],
            'dosen_baru_id' => [
                'required',
                Rule::exists('users', 'id')->where(function ($query) {
                    $query->where('status_akun', StatusAkun::Aktif->value);
                }),
            ],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
            'mulai' => ['nullable', 'string'],
            'nama_lab' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'jabatan_lama_id.required' => 'Jabatan lama wajib dipilih.',
            'dosen_baru_id.required' => 'Pilih dosen pengganti.',
            'dosen_baru_id.exists' => 'Dosen pengganti tidak valid atau akun belum aktif.',
            'alasan.required' => 'Alasan pergantian pejabat wajib diisi.',
            'alasan.min' => 'Alasan pergantian pejabat minimal 5 karakter.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->dosen_baru_id) {
                $dosen = User::find($this->dosen_baru_id);
                if ($dosen && (! $dosen->punyaPeranDiDb(PeranKode::Dosen) || ! $dosen->aksesAktif())) {
                    $validator->errors()->add('dosen_baru_id', 'Dosen pengganti harus memiliki peran Dosen aktif dan belum kedaluwarsa.');
                }

                $jabatanLama = $this->jabatan_lama_id ? JabatanDosen::with('prodi')->find($this->jabatan_lama_id) : null;
                if ($dosen && $jabatanLama) {
                    if ((int) $dosen->id === (int) $jabatanLama->dosen_id) {
                        $validator->errors()->add('dosen_baru_id', 'Dosen pengganti harus berbeda dari pejabat saat ini.');
                    }

                    $jenisTarget = $jabatanLama->jenis instanceof JenisJabatan
                        ? $jabatanLama->jenis->value
                        : (string) $jabatanLama->jenis;

                    if (in_array($jenisTarget, [JenisJabatan::Kaprodi->value, JenisJabatan::Sekprodi->value], true)) {
                        $jabatanAktifPimpinan = JabatanDosen::with('prodi')
                            ->where('dosen_id', $dosen->id)
                            ->whereIn('jenis', [JenisJabatan::Kaprodi->value, JenisJabatan::Sekprodi->value])
                            ->where('id', '!=', $jabatanLama->id)
                            ->aktif()
                            ->first();

                        if ($jabatanAktifPimpinan) {
                            $jenisBaru = JenisJabatan::from($jenisTarget)->label();
                            $jenisAktif = $jabatanAktifPimpinan->jenis instanceof JenisJabatan
                                ? $jabatanAktifPimpinan->jenis->label()
                                : JenisJabatan::from((string) $jabatanAktifPimpinan->jenis)->label();
                            $prodiAktif = $jabatanAktifPimpinan->prodi?->nama ?? 'Program Studi';

                            $validator->errors()->add(
                                'dosen_baru_id',
                                "{$dosen->nama} sudah menjabat sebagai {$jenisAktif} ({$prodiAktif}) dan tidak dapat merangkap sebagai {$jenisBaru}. Jabatan Kaprodi dan Sekretaris Program Studi tidak dapat dipegang oleh 1 orang yang sama."
                            );
                        }
                    }
                }
            }
        });
    }
}
