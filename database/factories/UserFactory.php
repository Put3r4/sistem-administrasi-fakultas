<?php

namespace Database\Factories;

use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\Peran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'status_akun' => StatusAkun::Aktif->value,
            'berlaku_hingga' => now()->addYears(4)->toDateString(),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * State untuk akun berstatus menunggu verifikasi.
     */
    public function menunggu(): static
    {
        return $this->state(fn () => [
            'status_akun' => StatusAkun::Menunggu->value,
            'diverifikasi_pada' => null,
            'diverifikasi_oleh' => null,
        ]);
    }

    /**
     * State untuk akun berstatus ditolak.
     */
    public function ditolak(string $alasan = 'Berkas tidak memenuhi syarat'): static
    {
        return $this->state(fn () => [
            'status_akun' => StatusAkun::Ditolak->value,
            'alasan_penolakan' => $alasan,
        ]);
    }

    /**
     * State untuk akun nonaktif.
     */
    public function nonaktif(): static
    {
        return $this->state(fn () => [
            'status_akun' => StatusAkun::Nonaktif->value,
        ]);
    }

    /**
     * State untuk akun kedaluwarsa.
     */
    public function kedaluwarsa(): static
    {
        return $this->state(fn () => [
            'berlaku_hingga' => now()->subDay()->toDateString(),
        ]);
    }

    /**
     * State untuk akun super admin tanpa batas masa berlaku.
     */
    public function superAdmin(): static
    {
        return $this->state(fn () => [
            'berlaku_hingga' => null,
            'status_akun' => StatusAkun::Aktif->value,
        ])->afterCreating(function (User $user) {
            $peran = Peran::firstOrCreate(
                ['kode' => PeranKode::SuperAdmin->value],
                ['nama' => PeranKode::SuperAdmin->label()]
            );
            $user->perans()->syncWithoutDetaching([$peran->id]);
        });
    }

    /**
     * State untuk akun mahasiswa.
     */
    public function mahasiswa(): static
    {
        return $this->denganPeran(PeranKode::Mahasiswa);
    }

    /**
     * State untuk akun dosen.
     */
    public function dosen(): static
    {
        return $this->denganPeran(PeranKode::Dosen);
    }

    /**
     * State untuk akun dekan.
     */
    public function dekan(): static
    {
        return $this->denganPeran(PeranKode::Dekan);
    }

    /**
     * State untuk akun wakil dekan.
     */
    public function wakilDekan(): static
    {
        return $this->denganPeran(PeranKode::WakilDekan);
    }

    /**
     * State untuk akun admin fakultas.
     */
    public function adminFakultas(): static
    {
        return $this->denganPeran(PeranKode::AdminFakultas);
    }

    /**
     * Kaitkan peran tertentu setelah pembuatan akun.
     */
    public function denganPeran(string|PeranKode $kode): static
    {
        $kodeStr = $kode instanceof PeranKode ? $kode->value : $kode;
        $label = $kode instanceof PeranKode ? $kode->label() : ucwords(str_replace('_', ' ', $kodeStr));

        return $this->afterCreating(function (User $user) use ($kodeStr, $label) {
            $peran = Peran::firstOrCreate(
                ['kode' => $kodeStr],
                ['nama' => $label]
            );
            $user->perans()->syncWithoutDetaching([$peran->id]);
        });
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
