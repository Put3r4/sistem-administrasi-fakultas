<?php

namespace App\Http\Requests\Tagihan;

use App\Enums\KategoriTagihan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KirimPembayaranTagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $tagihanMahasiswa = $this->route('tagihanMahasiswa');

        return $tagihanMahasiswa !== null
            && ($this->user()?->can('bayar', $tagihanMahasiswa) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $tagihanMahasiswa = $this->route('tagihanMahasiswa');
        $tagihanMahasiswa?->loadMissing('tagihan');
        $kategori = $tagihanMahasiswa?->tagihan?->kategori;
        $adalahSkripsi = $kategori === KategoriTagihan::Skripsi;
        $butuhKrs = $kategori !== KategoriTagihan::Cuti;

        return [
            'tanggal_transfer' => ['required', 'date', 'before_or_equal:today'],
            'berkas_krs' => [Rule::requiredIf($butuhKrs), 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'berkas_bukti_transfer' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'berkas_bukti_siakad' => [Rule::requiredIf($adalahSkripsi), 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tanggal_transfer.required' => 'Tanggal transfer wajib diisi.',
            'tanggal_transfer.before_or_equal' => 'Tanggal transfer tidak boleh melebihi hari ini.',
            'berkas_krs.required' => 'Berkas KRS wajib diunggah.',
            'berkas_krs.mimes' => 'Berkas KRS harus berformat PDF, JPG, atau PNG.',
            'berkas_krs.max' => 'Ukuran berkas KRS maksimal 2 MB.',
            'berkas_bukti_transfer.required' => 'Bukti transfer / nota bank wajib diunggah.',
            'berkas_bukti_transfer.mimes' => 'Bukti transfer harus berformat PDF, JPG, atau PNG.',
            'berkas_bukti_transfer.max' => 'Ukuran bukti transfer maksimal 2 MB.',
            'berkas_bukti_siakad.required' => 'Bukti Screenshot Pendaftaran Tugas Akhir di SIAKAD wajib diunggah untuk tagihan Skripsi.',
            'berkas_bukti_siakad.mimes' => 'Bukti SIAKAD harus berformat PDF, JPG, atau PNG.',
            'berkas_bukti_siakad.max' => 'Ukuran bukti SIAKAD maksimal 2 MB.',
        ];
    }
}
