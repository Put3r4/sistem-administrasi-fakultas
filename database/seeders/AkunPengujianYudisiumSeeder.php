<?php

namespace Database\Seeders;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusRelasi;
use App\Models\JabatanDosen;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilMahasiswa;
use App\Models\RelasiAkademik;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Akun demo khusus uji manual alur Pendaftaran Yudisium (layanan 15_16).
 *
 * Prasyarat: PeranSeeder, ProdiSeeder, LayananKatalogSeeder (periode + layanan terbuka).
 * Tidak dijalankan dari DatabaseSeeder (hindari data demo di production).
 *
 * Jalankan:
 *   php artisan db:seed --class=AkunPengujianYudisiumSeeder
 * atau bersama akun pejabat lain:
 *   php artisan db:seed --class=AkunPengujianManualSeeder
 *   php artisan db:seed --class=AkunPengujianYudisiumSeeder
 */
class AkunPengujianYudisiumSeeder extends Seeder
{
    private const PASSWORD = 'password';

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('AkunPengujianYudisiumSeeder tidak boleh dijalankan pada lingkungan production.');
        }

        $daftarPeran = Peran::whereIn('kode', [
            PeranKode::Mahasiswa->value,
            PeranKode::Dosen->value,
            PeranKode::AdminFakultas->value,
        ])->get()->keyBy('kode');

        foreach ([PeranKode::Mahasiswa, PeranKode::Dosen, PeranKode::AdminFakultas] as $kode) {
            if (! $daftarPeran->has($kode->value)) {
                throw new RuntimeException("Peran \"{$kode->value}\" belum ada. Jalankan PeranSeeder lebih dulu.");
            }
        }

        $prodiIf = Prodi::where('kode', 'IF')->first();
        if (! $prodiIf) {
            throw new RuntimeException('Program studi IF belum ada. Jalankan ProdiSeeder lebih dulu.');
        }

        $peranMahasiswa = $daftarPeran->get(PeranKode::Mahasiswa->value);
        $peranDosen = $daftarPeran->get(PeranKode::Dosen->value);
        $peranAdmin = $daftarPeran->get(PeranKode::AdminFakultas->value);
        $superAdminId = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::SuperAdmin->value))->value('id');
        $now = now();

        $admin = $this->upsertAkunAktif(
            email: 'admin.fakultas@frs.test',
            nama: 'Admin Fakultas FRS (Demo Yudisium)',
            password: self::PASSWORD,
            peran: $peranAdmin,
            superAdminId: $superAdminId,
            now: $now
        );

        $dosenPa = $this->upsertDosen(
            email: 'dosen.pa.yudisium@frs.test',
            nama: 'Dr. Sari Wulandari, M.Kom.',
            nidn: '0901019001',
            noWa: '081234561001',
            prodi: $prodiIf,
            isPa: true,
            peran: $peranDosen,
            superAdminId: $superAdminId,
            now: $now
        );

        $pembimbing = $this->upsertDosen(
            email: 'dosen.pembimbing.yudisium@frs.test',
            nama: 'Ir. Andi Nugraha, M.T.',
            nidn: '0901029002',
            noWa: '081234561002',
            prodi: $prodiIf,
            isPa: false,
            peran: $peranDosen,
            superAdminId: $superAdminId,
            now: $now
        );

        $penguji1 = $this->upsertDosen(
            email: 'dosen.penguji1.yudisium@frs.test',
            nama: 'Fitriani Hasanah, M.Kom.',
            nidn: '0901039003',
            noWa: '081234561003',
            prodi: $prodiIf,
            isPa: false,
            peran: $peranDosen,
            superAdminId: $superAdminId,
            now: $now
        );

        $penguji2 = $this->upsertDosen(
            email: 'dosen.penguji2.yudisium@frs.test',
            nama: 'Rizki Maulana, M.T.',
            nidn: '0901049004',
            noWa: '081234561004',
            prodi: $prodiIf,
            isPa: false,
            peran: $peranDosen,
            superAdminId: $superAdminId,
            now: $now
        );

        $kaprodi = $this->upsertDosen(
            email: 'kaprodi.if@frs.test',
            nama: 'Arif Pratama, M.Kom.',
            nidn: '0815038701',
            noWa: '081234560301',
            prodi: $prodiIf,
            isPa: false,
            peran: $peranDosen,
            superAdminId: $superAdminId,
            now: $now
        );

        $this->tetapkanJabatanJikaKosong(
            dosen: $kaprodi,
            jenis: JenisJabatan::Kaprodi,
            prodi: $prodiIf,
            superAdminId: $superAdminId,
            now: $now
        );

        $mahasiswa = $this->upsertAkunAktif(
            email: 'mahasiswa.yudisium@frs.test',
            nama: 'Aulia Rahmadani',
            password: self::PASSWORD,
            peran: $peranMahasiswa,
            superAdminId: $superAdminId,
            now: $now
        );

        ProfilMahasiswa::updateOrCreate(
            ['user_id' => $mahasiswa->id],
            [
                'nim' => '2010550001',
                'prodi_id' => $prodiIf->id,
                'angkatan' => '2020',
                'tempat_lahir' => 'Sumbawa Besar',
                'tanggal_lahir' => '2002-04-15',
                'alamat' => 'Jl. Merdeka No. 12, Sumbawa Besar',
                'no_wa' => '081355570001',
                'dosen_pa_sementara_id' => $dosenPa->id,
            ]
        );

        $this->pastikanRelasi(
            mahasiswa: $mahasiswa,
            dosen: $dosenPa,
            jenis: JenisRelasi::Pa,
            now: $now
        );

        $this->pastikanRelasi(
            mahasiswa: $mahasiswa,
            dosen: $pembimbing,
            jenis: JenisRelasi::Pembimbing1,
            now: $now
        );

        if ($this->command) {
            $this->command->newLine();
            $this->command->info('Akun uji Pendaftaran Yudisium siap (password semua: '.self::PASSWORD.')');
            $this->command->table(
                ['Peran', 'Email', 'Catatan'],
                [
                    ['Mahasiswa', 'mahasiswa.yudisium@frs.test', 'NIM 2010550001 · Prodi IF · angkatan 2020'],
                    ['Dosen PA', 'dosen.pa.yudisium@frs.test', 'Relasi PA sudah dikonfirmasi'],
                    ['Pembimbing', 'dosen.pembimbing.yudisium@frs.test', 'Relasi pembimbing 1 dikonfirmasi'],
                    ['Penguji 1', 'dosen.penguji1.yudisium@frs.test', 'Pilih di formulir yudisium'],
                    ['Penguji 2', 'dosen.penguji2.yudisium@frs.test', 'Pilih di formulir yudisium'],
                    ['Kaprodi IF', 'kaprodi.if@frs.test', 'Persetujuan tahap Kaprodi'],
                    ['Admin Fakultas', 'admin.fakultas@frs.test', 'Verifikasi berkas, pembayaran & SKL'],
                ]
            );
            $this->command->comment('Alur manual testing:');
            $this->command->comment('1) Login mahasiswa.yudisium@frs.test → Pendaftaran Yudisium → isi data → Kirim ke Dosen PA.');
            $this->command->comment('2) Login dosen.pa.yudisium@frs.test → Tugas Jabatan → Verifikasi Yudisium → isi checklist Surat Persetujuan → Setujui.');
            $this->command->comment('3) Mahasiswa cetak Surat Persetujuan Yudisium (TTD basah PA & Kaprodi), unggah Daftar Persyaratan, Ajukan ke Fakultas.');
            $this->command->comment('4) Login admin.fakultas@frs.test → verifikasi berkas/pembayaran & penerbitan SKL.');
            $this->command->comment('Dosen saling eksklusif: PA ≠ pembimbing ≠ penguji 1 ≠ penguji 2.');
        }
    }

    protected function upsertDosen(
        string $email,
        string $nama,
        string $nidn,
        string $noWa,
        Prodi $prodi,
        bool $isPa,
        Peran $peran,
        ?int $superAdminId,
        Carbon $now
    ): User {
        $dosen = $this->upsertAkunAktif(
            email: $email,
            nama: $nama,
            password: self::PASSWORD,
            peran: $peran,
            superAdminId: $superAdminId,
            now: $now
        );

        ProfilDosen::updateOrCreate(
            ['user_id' => $dosen->id],
            [
                'nidn' => $nidn,
                'prodi_id' => $prodi->id,
                'gelar' => null,
                'no_wa' => $noWa,
                'is_pembimbing_akademik' => $isPa,
            ]
        );

        return $dosen;
    }

    protected function pastikanRelasi(User $mahasiswa, User $dosen, JenisRelasi $jenis, Carbon $now): void
    {
        $relasi = RelasiAkademik::query()
            ->where('mahasiswa_id', $mahasiswa->id)
            ->where('jenis', $jenis->value)
            ->where('status', StatusRelasi::Dikonfirmasi->value)
            ->where(function ($q) use ($now) {
                $q->whereNull('berakhir')
                    ->orWhere('berakhir', '>=', $now->toDateString());
            })
            ->first();

        if ($relasi) {
            if ((int) $relasi->dosen_id !== (int) $dosen->id) {
                $relasi->update([
                    'dosen_id' => $dosen->id,
                    'dikonfirmasi_pada' => $now,
                    'mulai' => $now->toDateString(),
                    'berakhir' => null,
                    'alasan_penolakan' => null,
                ]);
            }

            return;
        }

        RelasiAkademik::create([
            'mahasiswa_id' => $mahasiswa->id,
            'dosen_id' => $dosen->id,
            'jenis' => $jenis,
            'status' => StatusRelasi::Dikonfirmasi,
            'diajukan_oleh' => $mahasiswa->id,
            'dikonfirmasi_pada' => $now,
            'mulai' => $now->toDateString(),
            'berakhir' => null,
        ]);
    }

    protected function upsertAkunAktif(
        string $email,
        string $nama,
        string $password,
        Peran $peran,
        ?int $superAdminId,
        Carbon $now
    ): User {
        $user = User::where('email', $email)->first();

        if ($user) {
            $dataUpdate = [
                'nama' => $nama,
                'status_akun' => StatusAkun::Aktif->value,
                'alasan_penolakan' => null,
                'berlaku_hingga' => $now->copy()->addYears(4)->toDateString(),
            ];

            if (! $user->email_verified_at) {
                $dataUpdate['email_verified_at'] = $now;
            }

            if (! $user->diverifikasi_pada) {
                $dataUpdate['diverifikasi_pada'] = $now;
            }

            if (! $user->diverifikasi_oleh && $superAdminId) {
                $dataUpdate['diverifikasi_oleh'] = $superAdminId;
            }

            $user->update($dataUpdate);
        } else {
            $user = User::create([
                'nama' => $nama,
                'email' => $email,
                'password' => Hash::make($password),
                'status_akun' => StatusAkun::Aktif->value,
                'alasan_penolakan' => null,
                'berlaku_hingga' => $now->copy()->addYears(4)->toDateString(),
                'diverifikasi_oleh' => $superAdminId,
                'diverifikasi_pada' => $now,
                'email_verified_at' => $now,
            ]);
        }

        $user->perans()->syncWithoutDetaching([$peran->id]);

        return $user;
    }

    protected function tetapkanJabatanJikaKosong(
        User $dosen,
        JenisJabatan $jenis,
        Prodi $prodi,
        ?int $superAdminId,
        Carbon $now
    ): void {
        $sudahAda = JabatanDosen::aktif()
            ->where('prodi_id', $prodi->id)
            ->where('jenis', $jenis->value)
            ->exists();

        if ($sudahAda) {
            return;
        }

        JabatanDosen::create([
            'dosen_id' => $dosen->id,
            'jenis' => $jenis,
            'prodi_id' => $prodi->id,
            'nama_lab' => null,
            'mulai' => $now->toDateString(),
            'berakhir' => null,
            'ditetapkan_oleh' => $superAdminId,
        ]);
    }
}
