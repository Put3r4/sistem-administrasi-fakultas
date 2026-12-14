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
     *
     * Kredensial hanya diambil dari .env lewat config frs.superadmin.*.
     */
    public function run(): void
    {
        $nama = trim((string) config('frs.superadmin.nama', ''));
        $email = trim((string) config('frs.superadmin.email', ''));
        $password = config('frs.superadmin.password');

        if ($nama === '' || $email === '') {
            throw new RuntimeException(
                'SUPERADMIN_NAMA dan SUPERADMIN_EMAIL wajib diisi di .env sebelum menjalankan seeder.'
            );
        }

        if (! is_string($password) || trim($password) === '') {
            throw new RuntimeException(
                'SUPERADMIN_PASSWORD wajib diisi di .env sebelum menjalankan seeder.'
            );
        }

        $password = trim($password);

        if (app()->environment('production') && strlen($password) < 14) {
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
