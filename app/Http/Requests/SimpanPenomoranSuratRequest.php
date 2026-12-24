<?php

namespace App\Http\Requests;

use App\Enums\KategoriNomorSurat;
use App\Services\PenomoranService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class SimpanPenomoranSuratRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna berwenang mengatur nomor surat terakhir.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if (! $user) {
            return false;
        }

        return Gate::forUser($user)->allows('kelola-penomoran-surat');
    }

    /**
     * Selaraskan parameter tahun kalender dan alias lama tahun_akademik.
     */
    protected function prepareForValidation(): void
    {
        if (! $this->filled('tahun') && $this->filled('tahun_akademik')) {
            $this->merge([
                'tahun' => $this->input('tahun_akademik'),
            ]);
        }

        if (! $this->filled('tahun_akademik') && $this->filled('tahun')) {
            $this->merge([
                'tahun_akademik' => $this->input('tahun'),
            ]);
        }
    }

    /**
     * Aturan validasi pengaturan nomor urut surat terakhir.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'tahun' => ['required', 'integer', 'min:2020', 'max:2050'],
            'tahun_akademik' => ['nullable', 'integer', 'min:2020', 'max:2050'],
            'kategori_nomor' => ['required', 'string', Rule::enum(KategoriNomorSurat::class)],
            'nomor_terakhir' => [
                'required',
                'integer',
                'min:0',
                'max:'.PenomoranService::BATAS_MAKSIMAL_NOMOR_TERAKHIR,
            ],
            'alasan' => ['required', 'string', 'min:10', 'max:500'],
            'konfirmasi' => ['required', 'string', 'in:KONFIRMASI'],
            'periode_id' => ['nullable', 'integer', 'exists:periode_akademik,id'],
        ];
    }

    /**
     * Pesan galat validasi dalam bahasa Indonesia baku.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        $batasMaks = number_format(PenomoranService::BATAS_MAKSIMAL_NOMOR_TERAKHIR, 0, ',', '.');

        return [
            'tahun.required' => 'Tahun kalender penomoran wajib dipilih.',
            'tahun.integer' => 'Tahun kalender penomoran harus berupa angka tahun yang sah.',
            'tahun.min' => 'Tahun kalender penomoran minimal 2020.',
            'tahun.max' => 'Tahun kalender penomoran maksimal 2050.',
            'tahun_akademik.integer' => 'Tahun penomoran harus berupa angka tahun yang sah.',
            'tahun_akademik.min' => 'Tahun penomoran minimal 2020.',
            'tahun_akademik.max' => 'Tahun penomoran maksimal 2050.',
            'kategori_nomor.required' => 'Kategori deret surat wajib dipilih.',
            'kategori_nomor.enum' => 'Kategori deret surat yang dipilih tidak dikenal.',
            'nomor_terakhir.required' => 'Nomor urut terakhir wajib diisi.',
            'nomor_terakhir.integer' => 'Nomor urut terakhir harus berupa bilangan bulat.',
            'nomor_terakhir.min' => 'Nomor urut terakhir tidak boleh kurang dari 0.',
            'nomor_terakhir.max' => "Nomor urut terakhir tidak boleh melebihi {$batasMaks}.",
            'alasan.required' => 'Alasan penyesuaian wajib diisi.',
            'alasan.min' => 'Alasan penyesuaian minimal terdiri dari 10 karakter.',
            'alasan.max' => 'Alasan penyesuaian maksimal 500 karakter.',
            'konfirmasi.required' => 'Ketik KONFIRMASI untuk menyimpan perubahan nomor surat.',
            'konfirmasi.in' => 'Kata konfirmasi harus tepat KONFIRMASI.',
        ];
    }
}
