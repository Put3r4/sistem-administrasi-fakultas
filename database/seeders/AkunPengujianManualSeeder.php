<?php

namespace Database\Seeders;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Models\JabatanDosen;
use App\Models\Peran;
use App\Models\Prodi;
use App\Models\ProfilDosen;
use App\Models\ProfilPejabat;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AkunPengujianManualSeeder extends Seeder
{
    /**
     * Tanamkan akun dosen dan pimpinan yang belum ada untuk menunjang manual testing layanan mahasiswa.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('AkunPengujianManualSeeder tidak boleh dijalankan pada lingkungan production.');
        }

        $daftarPeran = Peran::whereIn('kode', [
            PeranKode::Dekan->value,
            PeranKode::WakilDekan->value,
            PeranKode::Dosen->value,
        ])->get()->keyBy('kode');

        foreach ([PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::Dosen] as $kode) {
            if (! $daftarPeran->has($kode->value)) {
                throw new RuntimeException("Peran \"{$kode->value}\" belum ada. Jalankan PeranSeeder lebih dulu.");
            }
        }

        $kodeProdiWajib = ['IF', 'TE', 'TM', 'TI'];
        $daftarProdi = Prodi::whereIn('kode', $kodeProdiWajib)->get()->keyBy('kode');

        foreach ($kodeProdiWajib as $kodeProdi) {
            if (! $daftarProdi->has($kodeProdi)) {
                throw new RuntimeException("Program studi \"{$kodeProdi}\" belum ada. Jalankan ProdiSeeder lebih dulu.");
            }
        }

        $prodiIf = $daftarProdi->get('IF');
        $peranDosen = $daftarPeran->get(PeranKode::Dosen->value);
        $superAdminId = User::whereHas('perans', fn ($q) => $q->where('kode', PeranKode::SuperAdmin->value))->value('id');
        $password = 'password';
        $now = now();

        // Dekan wajib dibuat lebih dulu daripada Wakil Dekan karena PenerbitanService memilih pejabat LIKE '%Dekan%' pertama.
        $dekan = $this->upsertAkunAktif(
            email: 'dekan@frs.test',
            nama: 'Muhamad Hidayat, Ph.D',
            password: $password,
            peran: $daftarPeran->get(PeranKode::Dekan->value),
            superAdminId: $superAdminId,
            now: $now
        );

        ProfilPejabat::updateOrCreate(
            ['user_id' => $dekan->id],
            [
                'nip_nidn' => '0803097102',
                'jabatan_struktural' => 'Dekan Fakultas Rekayasa Sistem',
                'no_wa' => '081234560101',
            ]
        );

        $wadek = $this->upsertAkunAktif(
            email: 'wadek@frs.test',
            nama: 'Dr. Hendra Wijaya, M.T.',
            password: $password,
            peran: $daftarPeran->get(PeranKode::WakilDekan->value),
            superAdminId: $superAdminId,
            now: $now
        );

        ProfilPejabat::updateOrCreate(
            ['user_id' => $wadek->id],
            [
                'nip_nidn' => '0814058101',
                'jabatan_struktural' => 'Wakil Dekan Bidang Akademik & Kemahasiswaan',
                'no_wa' => '081234560102',
            ]
        );

        $dosenPa = $this->upsertAkunAktif(
            email: 'dosen.pa@frs.test',
            nama: 'Rina Kartika, M.Kom.',
            password: $password,
            peran: $peranDosen,
            superAdminId: $superAdminId,
            now: $now
        );

        ProfilDosen::updateOrCreate(
            ['user_id' => $dosenPa->id],
            [
                'nidn' => '0815088801',
                'prodi_id' => $prodiIf->id,
                'gelar' => null,
                'no_wa' => '081234560201',
                'is_pembimbing_akademik' => true,
            ]
        );

        $this->tetapkanJabatanJikaKosong(
            dosen: $dosenPa,
            jenis: JenisJabatan::Sekprodi,
            prodi: $prodiIf,
            namaLab: null,
            superAdminId: $superAdminId,
            now: $now
        );

        $kalabIf = $this->upsertAkunAktif(
            email: 'kalab.if@frs.test',
            nama: 'Budi Santoso, M.T.',
            password: $password,
            peran: $peranDosen,
            superAdminId: $superAdminId,
            now: $now
        );

        ProfilDosen::updateOrCreate(
            ['user_id' => $kalabIf->id],
            [
                'nidn' => '0821038902',
                'prodi_id' => $prodiIf->id,
                'gelar' => null,
                'no_wa' => '081234560202',
                'is_pembimbing_akademik' => false,
            ]
        );

        $this->tetapkanJabatanJikaKosong(
            dosen: $kalabIf,
            jenis: JenisJabatan::KepalaLab,
            prodi: $prodiIf,
            namaLab: 'Laboratorium Informatika',
            superAdminId: $superAdminId,
            now: $now
        );

        $daftarKaprodi = [
            'IF' => [
                'email' => 'kaprodi.if@frs.test',
                'nama' => 'Arif Pratama, M.Kom.',
                'nidn' => '0815038701',
                'no_wa' => '081234560301',
            ],
            'TE' => [
                'email' => 'kaprodi.te@frs.test',
                'nama' => 'Ir. Ahmad Fauzi, M.T.',
                'nidn' => '0816048501',
                'no_wa' => '081234560302',
            ],
            'TM' => [
                'email' => 'kaprodi.tm@frs.test',
                'nama' => 'Dr. Dedi Kurniawan, M.T.',
                'nidn' => '0817098401',
                'no_wa' => '081234560303',
            ],
            'TI' => [
                'email' => 'kaprodi.ti@frs.test',
                'nama' => 'Siti Rahmawati, M.T.',
                'nidn' => '0818118601',
                'no_wa' => '081234560304',
            ],
        ];

        foreach ($daftarKaprodi as $kodeProdi => $item) {
            $prodi = $daftarProdi->get($kodeProdi);
            $kaprodiAktif = JabatanDosen::with('dosen')
                ->aktif()
                ->where('prodi_id', $prodi->id)
                ->where('jenis', JenisJabatan::Kaprodi->value)
                ->first();

            // Lewati bila prodi sudah memiliki Kaprodi aktif dari akun lain agar tidak membuat akun yatim.
            if ($kaprodiAktif && $kaprodiAktif->dosen?->email !== $item['email']) {
                continue;
            }

            $kaprodi = $this->upsertAkunAktif(
                email: $item['email'],
                nama: $item['nama'],
                password: $password,
                peran: $peranDosen,
                superAdminId: $superAdminId,
                now: $now
            );

            ProfilDosen::updateOrCreate(
                ['user_id' => $kaprodi->id],
                [
                    'nidn' => $item['nidn'],
                    'prodi_id' => $prodi->id,
                    'gelar' => null,
                    'no_wa' => $item['no_wa'],
                    'is_pembimbing_akademik' => false,
                ]
            );

            $this->tetapkanJabatanJikaKosong(
                dosen: $kaprodi,
                jenis: JenisJabatan::Kaprodi,
                prodi: $prodi,
                namaLab: null,
                superAdminId: $superAdminId,
                now: $now
            );
        }
    }

    /**
     * Buat atau perbarui akun aktif beserta peran utamanya secara idempoten.
     */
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

    /**
     * Tetapkan jabatan dosen aktif pada program studi bila belum terisi.
     */
    protected function tetapkanJabatanJikaKosong(
        User $dosen,
        JenisJabatan $jenis,
        Prodi $prodi,
        ?string $namaLab,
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
            'nama_lab' => $namaLab,
            'mulai' => $now->toDateString(),
            'berakhir' => null,
            'ditetapkan_oleh' => $superAdminId,
        ]);
    }
}
