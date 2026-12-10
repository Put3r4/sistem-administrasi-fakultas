<?php

namespace Database\Seeders;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\Peran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AkunSuperAdminSeeder extends Seeder
{
    /**
     * Tanamkan tepat satu akun Super Admin awal FRS UTS secara bersih dan idempoten.
     */
    public function run(): void
    {
        $nama = (string) config('frs.superadmin.nama', 'Super Admin FRS');
        $email = (string) config('frs.superadmin.email', 'superadmin@frs.test');
        $password = config('frs.superadmin.password');

        if (empty($password)) {
            if (app()->environment('production')) {
                throw new RuntimeException('SUPERADMIN_PASSWORD wajib diisi pada lingkungan production.');
            }

            $password = app()->environment('testing') ? 'FrsDemo#2026' : 'password';

            if ($this->command) {
                $this->command->warn('Peringatan: Kata sandi Super Admin menggunakan nilai bawaan non-produksi. Segera ubah setelah login pertama.');
            }
        }

        if (app()->environment('production') && is_string($password) && strlen($password) < 14) {
            throw new RuntimeException('SUPERADMIN_PASSWORD pada production wajib minimal 14 karakter.');
        }

        $peranSuperAdmin = Peran::where('kode', PeranKode::SuperAdmin->value)->first();

        if (! $peranSuperAdmin) {
            throw new RuntimeException('Peran "super_admin" belum ada. Jalankan PeranSeeder lebih dulu.');
        }

        $now = now();
        $user = User::where('email', $email)->first();

        if ($user) {
            $dataUpdate = [
                'nama' => $nama,
                'status_akun' => StatusAkun::Aktif->value,
                'alasan_penolakan' => null,
                'berlaku_hingga' => null,
            ];

            if (! $user->email_verified_at) {
                $dataUpdate['email_verified_at'] = $now;
            }

            if (! $user->diverifikasi_pada) {
                $dataUpdate['diverifikasi_pada'] = $now;
            }

            $user->update($dataUpdate);
        } else {
            $user = User::create([
                'nama' => $nama,
                'email' => $email,
                'password' => Hash::make($password),
                'status_akun' => StatusAkun::Aktif->value,
                'alasan_penolakan' => null,
                'berlaku_hingga' => null,
                'diverifikasi_oleh' => null,
                'diverifikasi_pada' => $now,
                'email_verified_at' => $now,
            ]);
        }

        $user->perans()->syncWithoutDetaching([$peranSuperAdmin->id]);
    }
}
