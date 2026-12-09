<?php

namespace App\Http\Requests\Tagihan;

use App\Enums\KategoriTagihan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SimpanTagihanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('kelola-tagihan') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'kategori' => ['required', Rule::in([KategoriTagihan::Praktikum->value, KategoriTagihan::Skripsi->value])],
            'judul' => ['required', 'string', 'max:180'],
            'periode_akademik_id' => ['required', 'integer', 'exists:periode_akademik,id'],
            'batas_bayar' => ['nullable', 'date'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'prodi_ids' => ['required', 'array', 'min:1'],
            'prodi_ids.*' => ['required', 'integer', 'exists:prodi,id'],
            'angkatan' => ['nullable', 'array'],
            'angkatan.*' => ['string', 'max:4'],
            'tambahan_user_ids' => ['nullable', 'array'],
            'tambahan_user_ids.*' => ['integer', 'exists:users,id'],
            'dikecualikan_user_ids' => ['nullable', 'array'],
            'dikecualikan_user_ids.*' => ['integer', 'exists:users,id'],
            'prodi' => ['required', 'array', 'min:1'],
            'prodi.*.prodi_id' => ['required', 'integer', 'exists:prodi,id'],
            'prodi.*.nama_bank' => ['required_if:kategori,praktikum', 'nullable', 'string', 'max:80'],
            'prodi.*.nomor_rekening' => ['required_if:kategori,praktikum', 'nullable', 'string', 'max:50'],
            'prodi.*.atas_nama_rekening' => ['required_if:kategori,praktikum', 'nullable', 'string', 'max:150'],
            'prodi.*.catatan_pembayaran' => ['nullable', 'string', 'max:500'],
            'prodi.*.items' => ['required', 'array', 'min:1'],
            'prodi.*.items.*.nama_item' => ['required', 'string', 'max:150'],
            'prodi.*.items.*.nominal' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Pastikan tidak ada penerima kosong (minimal pilih angkatan atau tambahan individual)
     * dan setiap prodi_ids memiliki konfigurasi itemnya.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $angkatan = array_filter((array) $this->input('angkatan', []), fn ($v): bool => filled($v));
            $tambahan = array_filter((array) $this->input('tambahan_user_ids', []), fn ($v): bool => filled($v));

            if ($angkatan === [] && $tambahan === []) {
                $validator->errors()->add('angkatan', 'Pilih minimal satu tahun angkatan atau tambahkan mahasiswa secara individual.');
            }

            $prodiIds = array_map('intval', (array) $this->input('prodi_ids', []));
            $konfigIds = [];
            foreach ((array) $this->input('prodi', []) as $entri) {
                if (is_array($entri) && isset($entri['prodi_id'])) {
                    $konfigIds[] = (int) $entri['prodi_id'];
                }
            }

            foreach ($prodiIds as $pid) {
                if ($pid > 0 && ! in_array($pid, $konfigIds, true)) {
                    $validator->errors()->add('prodi', 'Setiap program studi terpilih wajib memiliki konfigurasi rekening dan item tagihan.');
                    break;
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kategori.required' => 'Kategori tagihan wajib dipilih.',
            'judul.required' => 'Judul tagihan wajib diisi.',
            'judul.max' => 'Judul tagihan maksimal 180 karakter.',
            'periode_akademik_id.required' => 'Periode akademik wajib dipilih.',
            'batas_bayar.date' => 'Format batas akhir pembayaran tidak valid.',
            'keterangan.max' => 'Keterangan maksimal 1000 karakter.',
            'prodi_ids.required' => 'Minimal satu program studi wajib dipilih.',
            'prodi.required' => 'Konfigurasi rincian per prodi wajib diisi.',
            'prodi.*.nama_bank.required_if' => 'Nama bank penerima wajib diisi untuk setiap prodi pada tagihan Praktikum.',
            'prodi.*.nomor_rekening.required_if' => 'Nomor rekening wajib diisi untuk setiap prodi pada tagihan Praktikum.',
            'prodi.*.atas_nama_rekening.required_if' => 'Atas nama rekening wajib diisi untuk setiap prodi pada tagihan Praktikum.',
            'prodi.*.items.required' => 'Minimal satu item tagihan wajib ditambahkan untuk setiap prodi.',
            'prodi.*.items.*.nama_item.required' => 'Nama item tagihan wajib diisi.',
            'prodi.*.items.*.nominal.required' => 'Nominal item wajib diisi.',
            'prodi.*.items.*.nominal.integer' => 'Nominal item harus berupa angka bulat.',
            'prodi.*.items.*.nominal.min' => 'Nominal item minimal Rp 1.',
        ];
    }
}
