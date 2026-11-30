<?php

namespace App\Http\Requests;

use App\Models\Prodi;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class RegisterMahasiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawProdi = $this->input('prodi_id') ?? $this->input('mhs_prodi');
        $prodiId = null;

        if ($rawProdi !== null && $rawProdi !== '') {
            $prodi = Prodi::where('id', $rawProdi)
                ->orWhere('kode', $rawProdi)
                ->orWhere('nama', $rawProdi)
                ->first();
            $prodiId = $prodi?->id;
        }

        $rawTanggal = $this->input('tanggal_lahir') ?? $this->input('mhs_tanggal_lahir');
        $tanggalFormatted = is_string($rawTanggal) ? trim($rawTanggal) : $rawTanggal;

        if (is_string($tanggalFormatted) && $tanggalFormatted !== '') {
            if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $tanggalFormatted, $matches)) {
                $hari = (int) $matches[1];
                $bulan = (int) $matches[2];
                $tahun = (int) $matches[3];

                if (checkdate($bulan, $hari, $tahun)) {
                    $tanggalFormatted = sprintf('%04d-%02d-%02d', $tahun, $bulan, $hari);
                }
            }
        }

        $rawNama = $this->input('nama') ?? $this->input('mhs_nama');
        $namaBersih = is_string($rawNama) ? trim((string) preg_replace('/\s+/', ' ', $rawNama)) : $rawNama;

        $rawEmail = $this->input('email');
        $emailBersih = is_string($rawEmail) && trim($rawEmail) !== '' ? trim($rawEmail) : null;

        $rawDosenPa = $this->input('dosen_pa_id') ?? $this->input('mhs_dosen_pa');
        $dosenPaId = ($rawDosenPa !== null && $rawDosenPa !== '') ? $rawDosenPa : null;

        $rawTempatLahir = $this->input('tempat_lahir') ?? $this->input('mhs_tempat_lahir');
        $tempatLahirBersih = is_string($rawTempatLahir) ? trim((string) preg_replace('/\s+/', ' ', $rawTempatLahir)) : $rawTempatLahir;

        $rawAlamat = $this->input('alamat') ?? $this->input('mhs_alamat');
        $alamatBersih = is_string($rawAlamat) ? trim((string) preg_replace('/\s+/', ' ', $rawAlamat)) : $rawAlamat;

        $rawNoWa = $this->input('no_wa') ?? $this->input('mhs_whatsapp');
        $noWaBersih = is_string($rawNoWa) ? trim($rawNoWa) : $rawNoWa;

        $rawNim = $this->input('nim') ?? $this->input('mhs_nim');
        $nimBersih = is_string($rawNim) ? trim($rawNim) : $rawNim;

        $rawAngkatan = $this->input('angkatan') ?? $this->input('mhs_angkatan');
        $angkatanBersih = is_string($rawAngkatan) ? trim($rawAngkatan) : $rawAngkatan;

        $this->merge([
            'nama' => $namaBersih,
            'email' => $emailBersih,
            'nim' => $nimBersih,
            'prodi_id' => $prodiId,
            'angkatan' => $angkatanBersih,
            'tempat_lahir' => $tempatLahirBersih,
            'tanggal_lahir' => $tanggalFormatted,
            'alamat' => $alamatBersih,
            'no_wa' => $noWaBersih,
            'dosen_pa_id' => $dosenPaId,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $batasTermuda = now()->subYears(15)->toDateString();
        $batasTertua = now()->subYears(70)->toDateString();
        $tahunMaksimal = now()->year + 1;

        return [
            'nama' => ['required', 'string', 'min:3', 'max:150'],
            'email' => ['nullable', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $pass = (string) $value;
                    if (! preg_match('/[A-Z]/', $pass) || ! preg_match('/[a-z]/', $pass)) {
                        $fail('Kata sandi harus mengandung huruf besar dan huruf kecil.');
                    }
                    if (! preg_match('/[0-9]/', $pass)) {
                        $fail('Kata sandi harus mengandung minimal satu angka.');
                    }
                },
            ],
            'nim' => [
                'required',
                'string',
                'regex:/^[0-9]+$/',
                'max:20',
                'unique:profil_mahasiswa,nim',
            ],
            'prodi_id' => ['required', 'exists:prodi,id'],
            'angkatan' => ['required', 'digits:4', 'integer', 'min:2000', "max:{$tahunMaksimal}"],
            'tempat_lahir' => ['required', 'string', 'min:2', 'max:100', 'not_regex:/[0-9]/'],
            'tanggal_lahir' => ['required', 'date', "after_or_equal:{$batasTertua}", "before_or_equal:{$batasTermuda}"],
            'alamat' => ['required', 'string', 'min:5', 'max:500'],
            'no_wa' => ['required', 'string', 'regex:/^08[0-9]{10,11}$/'],
            'mhs_foto_ktm' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'foto_ktm' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'berkas' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:10240'],
            'dosen_pa_id' => ['nullable', 'exists:users,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.min' => 'Nama lengkap minimal 3 karakter.',
            'nama.max' => 'Nama lengkap maksimal 150 karakter.',
            'email.email' => 'Format alamat surel tidak valid.',
            'email.unique' => 'Alamat surel sudah terdaftar dalam sistem.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'nim.required' => 'Nomor Induk Mahasiswa (NIM) wajib diisi.',
            'nim.regex' => 'Hanya boleh angka, maksimal 20 karakter',
            'nim.max' => 'Hanya boleh angka, maksimal 20 karakter',
            'nim.unique' => 'Nomor Induk Mahasiswa (NIM) sudah terdaftar.',
            'prodi_id.required' => 'Program studi wajib dipilih.',
            'prodi_id.exists' => 'Program studi yang dipilih tidak valid.',
            'angkatan.required' => 'Tahun angkatan wajib dipilih.',
            'angkatan.digits' => 'Tahun angkatan harus 4 digit angka.',
            'angkatan.integer' => 'Tahun angkatan tidak valid.',
            'angkatan.min' => 'Tahun angkatan tidak valid.',
            'angkatan.max' => 'Tahun angkatan tidak valid.',
            'tempat_lahir.required' => 'Tempat lahir wajib diisi.',
            'tempat_lahir.min' => 'Tempat lahir minimal 2 karakter.',
            'tempat_lahir.not_regex' => 'Tempat lahir tidak boleh mengandung angka.',
            'tanggal_lahir.required' => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date' => 'Format tanggal lahir tidak valid (gunakan dd/mm/yyyy).',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak logis (usia mahasiswa minimal 15 tahun).',
            'tanggal_lahir.after_or_equal' => 'Tanggal lahir tidak logis (usia mahasiswa maksimal 70 tahun).',
            'alamat.required' => 'Alamat domisili wajib diisi.',
            'alamat.min' => 'Alamat tinggal minimal 5 karakter.',
            'alamat.max' => 'Alamat tinggal maksimal 500 karakter.',
            'no_wa.required' => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex' => 'Nomor WhatsApp wajib diawali 08 dan berjumlah tepat 12–13 digit angka.',
            'mhs_foto_ktm.mimes' => 'Berkas KTM harus berformat JPG, JPEG, PNG, atau PDF.',
            'mhs_foto_ktm.max' => 'Ukuran berkas KTM maksimal 10 MB.',
            'foto_ktm.mimes' => 'Berkas KTM harus berformat JPG, JPEG, PNG, atau PDF.',
            'foto_ktm.max' => 'Ukuran berkas KTM maksimal 10 MB.',
            'berkas.mimes' => 'Berkas KTM harus berformat JPG, JPEG, PNG, atau PDF.',
            'berkas.max' => 'Ukuran berkas KTM maksimal 10 MB.',
            'dosen_pa_id.exists' => 'Dosen PA yang dipilih tidak terdaftar dalam sistem.',
        ];
    }
}
