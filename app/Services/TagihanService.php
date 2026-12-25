<?php

namespace App\Services;

use App\Enums\JenisBerkas;
use App\Enums\KategoriTagihan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusTagihan;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\FiturProdi;
use App\Models\ItemTagihan;
use App\Models\Prodi;
use App\Models\ProfilMahasiswa;
use App\Models\RiwayatTagihanMahasiswa;
use App\Models\Tagihan;
use App\Models\TagihanMahasiswa;
use App\Models\TagihanProdi;
use App\Models\User;
use App\Notifications\AksesTagihanDibukaKembali;
use App\Notifications\PembayaranTagihanDikirim;
use App\Notifications\PembayaranTagihanPerluRevisi;
use App\Notifications\TagihanDiterbitkan;
use App\Support\NotifikasiAdministrasi;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TagihanService
{
    public function __construct(
        protected PengaturanService $pengaturanService,
        protected BerkasService $berkasService,
    ) {}

    /**
     * Daftar tahun angkatan yang tersedia dari mahasiswa aktif, dikelompokkan per program studi.
     *
     * @param  array<int, int|string>  $prodiIds
     * @return array<string, list<string>>
     */
    public function daftarAngkatanAktifPerProdi(array $prodiIds = []): array
    {
        $prodiIdsInt = $this->normalisasiIdInt($prodiIds);

        return ProfilMahasiswa::query()
            ->select('prodi_id', 'angkatan')
            ->whereNotNull('angkatan')
            ->where('angkatan', '!=', '')
            ->when($prodiIdsInt !== [], fn ($q) => $q->whereIn('prodi_id', $prodiIdsInt))
            ->whereHas('user', function ($q): void {
                $q->where('status_akun', StatusAkun::Aktif->value)
                    ->whereNull('dianonimkan_pada')
                    ->whereHas('perans', fn ($p) => $p->where('kode', PeranKode::Mahasiswa->value));
            })
            ->distinct()
            ->orderByDesc('angkatan')
            ->get()
            ->groupBy(fn (ProfilMahasiswa $profil): string => (string) $profil->prodi_id)
            ->map(function (Collection $items): array {
                return $items
                    ->pluck('angkatan')
                    ->map(fn ($angkatan): string => trim((string) $angkatan))
                    ->filter(fn (string $angkatan): bool => $angkatan !== '')
                    ->unique()
                    ->sortDesc()
                    ->values()
                    ->all();
            })
            ->all();
    }

    /**
     * Cari mahasiswa berstatus aktif pada program studi terpilih berdasarkan nama atau NIM.
     *
     * @param  array<int, int|string>  $prodiIds
     * @param  array<int, int|string>  $kecualikanIds
     * @return EloquentCollection<int, User>
     */
    public function cariMahasiswaAktif(
        array $prodiIds,
        string $kataKunci = '',
        array $kecualikanIds = [],
        int $limit = 20,
    ): EloquentCollection {
        $prodiIdsInt = $this->normalisasiIdInt($prodiIds);
        $kecualiInt = $this->normalisasiIdInt($kecualikanIds);

        if ($prodiIdsInt === []) {
            return new EloquentCollection;
        }

        $query = User::query()
            ->with(['profilMahasiswa.prodi'])
            ->where('status_akun', StatusAkun::Aktif->value)
            ->whereNull('dianonimkan_pada')
            ->whereHas('perans', fn ($q) => $q->where('kode', PeranKode::Mahasiswa->value))
            ->whereHas('profilMahasiswa', fn ($q) => $q->whereIn('prodi_id', $prodiIdsInt));

        if ($kecualiInt !== []) {
            $query->whereNotIn('id', $kecualiInt);
        }

        $cari = trim($kataKunci);
        if ($cari !== '') {
            $query->where(function ($q) use ($cari): void {
                $q->where('nama', 'like', "%{$cari}%")
                    ->orWhereHas('profilMahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%"));
            });
        }

        return $query->orderBy('nama')->limit(max(1, min(50, $limit)))->get();
    }

    /**
     * Susun pratinjau daftar penerima berdasarkan filter prodi, batch angkatan, tambahan individu, dan pengecualian.
     *
     * @param  array<int, int|string>  $prodiIds
     * @param  array<int, int|string>  $angkatanList
     * @param  array<int, int|string>  $tambahanIds
     * @param  array<int, int|string>  $kecualikanIds
     * @return array{
     *     total: int,
     *     per_prodi: array<int, array{prodi_id: int, nama: string, jumlah: int}>,
     *     mahasiswa: list<array{id: int, nama: string, nim: string, prodi_id: int, prodi_nama: string, angkatan: string, sumber: string}>,
     *     dikecualikan: list<array{id: int, nama: string, nim: string, prodi_id: int, prodi_nama: string, angkatan: string, sumber: string}>,
     *     dilewati: list<array{id: int, nama: string, alasan: string}>
     * }
     */
    public function pratinjauPenerima(
        array $prodiIds,
        array $angkatanList = [],
        array $tambahanIds = [],
        array $kecualikanIds = [],
    ): array {
        $prodiIdsInt = $this->normalisasiIdInt($prodiIds);
        $angkatanFilter = array_values(array_unique(array_filter(
            array_map(fn ($a): string => trim((string) $a), $angkatanList),
            fn (string $a): bool => $a !== ''
        )));
        $tambahanInt = $this->normalisasiIdInt($tambahanIds);
        $kecualiInt = $this->normalisasiIdInt($kecualikanIds);

        $daftarProdi = Prodi::query()
            ->whereIn('id', $prodiIdsInt)
            ->orderBy('nama')
            ->get()
            ->keyBy('id');

        $perProdi = [];
        foreach ($daftarProdi as $prodi) {
            $perProdi[$prodi->id] = [
                'prodi_id' => $prodi->id,
                'nama' => $prodi->nama,
                'jumlah' => 0,
            ];
        }

        /** @var array<int, array{id: int, nama: string, nim: string, prodi_id: int, prodi_nama: string, angkatan: string, sumber: string}> $terpilih */
        $terpilih = [];
        /** @var array<int, array{id: int, nama: string, nim: string, prodi_id: int, prodi_nama: string, angkatan: string, sumber: string}> $dikecualikan */
        $dikecualikan = [];
        $dilewati = [];

        if ($prodiIdsInt !== [] && $angkatanFilter !== []) {
            $batchUsers = User::query()
                ->with(['profilMahasiswa.prodi'])
                ->where('status_akun', StatusAkun::Aktif->value)
                ->whereNull('dianonimkan_pada')
                ->whereHas('perans', fn ($q) => $q->where('kode', PeranKode::Mahasiswa->value))
                ->whereHas('profilMahasiswa', function ($q) use ($prodiIdsInt, $angkatanFilter): void {
                    $q->whereIn('prodi_id', $prodiIdsInt)
                        ->whereIn('angkatan', $angkatanFilter);
                })
                ->orderBy('nama')
                ->get();

            foreach ($batchUsers as $user) {
                $profil = $user->profilMahasiswa;
                if (! $profil) {
                    continue;
                }

                $baris = [
                    'id' => $user->id,
                    'nama' => $user->nama,
                    'nim' => (string) $profil->nim,
                    'prodi_id' => (int) $profil->prodi_id,
                    'prodi_nama' => $profil->prodi?->nama ?? '-',
                    'angkatan' => (string) $profil->angkatan,
                    'sumber' => 'batch',
                ];

                if (in_array($user->id, $kecualiInt, true)) {
                    $dikecualikan[$user->id] = $baris;

                    continue;
                }

                $terpilih[$user->id] = $baris;
            }
        }

        if ($tambahanInt !== []) {
            $tambahanUsers = User::query()
                ->with(['profilMahasiswa.prodi', 'perans'])
                ->whereIn('id', $tambahanInt)
                ->get();

            foreach ($tambahanUsers as $user) {
                if (in_array($user->id, $kecualiInt, true)) {
                    $profilKecuali = $user->profilMahasiswa;
                    $dikecualikan[$user->id] = [
                        'id' => $user->id,
                        'nama' => $user->nama,
                        'nim' => (string) ($profilKecuali?->nim ?? '-'),
                        'prodi_id' => (int) ($profilKecuali?->prodi_id ?? 0),
                        'prodi_nama' => $profilKecuali?->prodi?->nama ?? '-',
                        'angkatan' => (string) ($profilKecuali?->angkatan ?? '-'),
                        'sumber' => 'individual',
                    ];

                    continue;
                }

                $profil = $user->profilMahasiswa;
                $isMhsAktif = $user->status_akun === StatusAkun::Aktif->value
                    && $user->dianonimkan_pada === null
                    && $user->perans->contains(fn ($p): bool => $p->kode === PeranKode::Mahasiswa->value);

                if (! $isMhsAktif || ! $profil) {
                    $dilewati[] = [
                        'id' => $user->id,
                        'nama' => $user->nama,
                        'alasan' => 'Akun bukan mahasiswa berstatus Aktif.',
                    ];

                    continue;
                }

                if (! in_array((int) $profil->prodi_id, $prodiIdsInt, true)) {
                    $dilewati[] = [
                        'id' => $user->id,
                        'nama' => $user->nama,
                        'alasan' => 'Program studi mahasiswa belum dikonfigurasi pada tagihan ini.',
                    ];

                    continue;
                }

                if (! isset($terpilih[$user->id])) {
                    $terpilih[$user->id] = [
                        'id' => $user->id,
                        'nama' => $user->nama,
                        'nim' => (string) $profil->nim,
                        'prodi_id' => (int) $profil->prodi_id,
                        'prodi_nama' => $profil->prodi?->nama ?? '-',
                        'angkatan' => (string) $profil->angkatan,
                        'sumber' => 'individual',
                    ];
                }
            }
        }

        $sisaKecualiIds = array_values(array_diff($kecualiInt, array_keys($dikecualikan)));
        if ($sisaKecualiIds !== []) {
            $sisaUsers = User::query()
                ->with(['profilMahasiswa.prodi'])
                ->whereIn('id', $sisaKecualiIds)
                ->orderBy('nama')
                ->get();

            foreach ($sisaUsers as $user) {
                $profil = $user->profilMahasiswa;
                $dikecualikan[$user->id] = [
                    'id' => $user->id,
                    'nama' => $user->nama,
                    'nim' => (string) ($profil?->nim ?? '-'),
                    'prodi_id' => (int) ($profil?->prodi_id ?? 0),
                    'prodi_nama' => $profil?->prodi?->nama ?? '-',
                    'angkatan' => (string) ($profil?->angkatan ?? '-'),
                    'sumber' => 'batch',
                ];
            }
        }

        $mahasiswaList = array_values($terpilih);
        usort($mahasiswaList, fn (array $a, array $b): int => strcmp($a['nama'], $b['nama']));

        $dikecualikanList = array_values($dikecualikan);
        usort($dikecualikanList, fn (array $a, array $b): int => strcmp($a['nama'], $b['nama']));

        foreach ($mahasiswaList as $item) {
            if (isset($perProdi[$item['prodi_id']])) {
                $perProdi[$item['prodi_id']]['jumlah']++;
            }
        }

        return [
            'total' => count($mahasiswaList),
            'per_prodi' => $perProdi,
            'mahasiswa' => $mahasiswaList,
            'dikecualikan' => $dikecualikanList,
            'dilewati' => $dilewati,
        ];
    }

    /**
     * Buat tagihan baru beserta snapshot rekening per prodi, item tagihan, penerima mahasiswa, dan notifikasi.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function buatTagihan(array $data, User $admin): Tagihan
    {
        $kategori = $data['kategori'] instanceof KategoriTagihan
            ? $data['kategori']
            : KategoriTagihan::from((string) $data['kategori']);

        $prodiInputList = $this->normalisasiKonfigurasiProdi($data['prodi'] ?? [], $kategori);
        if ($prodiInputList === []) {
            throw ValidationException::withMessages([
                'prodi' => 'Minimal satu program studi beserta item tagihan wajib dikonfigurasi.',
            ]);
        }

        $prodiIds = array_keys($prodiInputList);

        if ($kategori === KategoriTagihan::Praktikum) {
            $prodiNonaktif = Prodi::query()
                ->whereIn('id', $prodiIds)
                ->get()
                ->filter(fn (Prodi $prodi): bool => ! FiturProdi::aktifUntukProdi($prodi->id, FiturProdi::FITUR_PEMBAYARAN_PRAKTIKUM))
                ->pluck('nama')
                ->all();

            if ($prodiNonaktif !== []) {
                throw ValidationException::withMessages([
                    'prodi' => 'Fitur Pembayaran Praktikum sedang dinonaktifkan untuk program studi: '.implode(', ', $prodiNonaktif).'.',
                ]);
            }
        }

        $pratinjau = $this->pratinjauPenerima(
            prodiIds: $prodiIds,
            angkatanList: (array) ($data['angkatan'] ?? []),
            tambahanIds: (array) ($data['tambahan_user_ids'] ?? []),
            kecualikanIds: (array) ($data['dikecualikan_user_ids'] ?? []),
        );

        if ($pratinjau['total'] === 0) {
            throw ValidationException::withMessages([
                'penerima' => 'Tidak ada mahasiswa aktif yang terpilih sebagai penerima tagihan.',
            ]);
        }

        $tagihan = DB::transaction(function () use ($data, $kategori, $prodiInputList, $pratinjau, $admin): Tagihan {
            $tagihan = Tagihan::create([
                'kategori' => $kategori,
                'judul' => trim((string) $data['judul']),
                'periode_akademik_id' => (int) $data['periode_akademik_id'],
                'keterangan' => filled($data['keterangan'] ?? null) ? trim((string) $data['keterangan']) : null,
                'batas_bayar' => filled($data['batas_bayar'] ?? null) ? (string) $data['batas_bayar'] : null,
                'status' => StatusTagihan::Aktif,
                'dibuat_oleh' => $admin->id,
            ]);

            /** @var array<int, array{tagihan_prodi: TagihanProdi, snapshot: list<array{nama_item: string, nominal: int}>, total: int}> $petaProdi */
            $petaProdi = [];
            $rekeningFakultas = $this->pengaturanService->rekeningFakultas();

            foreach ($prodiInputList as $prodiId => $konfig) {
                $namaBank = $kategori === KategoriTagihan::Skripsi
                    ? $rekeningFakultas['nama_bank']
                    : trim((string) ($konfig['nama_bank'] ?? ''));
                $nomorRekening = $kategori === KategoriTagihan::Skripsi
                    ? $rekeningFakultas['nomor_rekening']
                    : trim((string) ($konfig['nomor_rekening'] ?? ''));
                $atasNama = $kategori === KategoriTagihan::Skripsi
                    ? $rekeningFakultas['atas_nama_rekening']
                    : trim((string) ($konfig['atas_nama_rekening'] ?? ''));

                if ($namaBank === '' || $nomorRekening === '' || $atasNama === '') {
                    throw ValidationException::withMessages([
                        'prodi' => 'Rekening penerima wajib diisi lengkap untuk setiap program studi.',
                    ]);
                }

                $tagihanProdi = TagihanProdi::create([
                    'tagihan_id' => $tagihan->id,
                    'prodi_id' => $prodiId,
                    'nama_bank' => $namaBank,
                    'nomor_rekening' => $nomorRekening,
                    'atas_nama_rekening' => $atasNama,
                    'catatan_pembayaran' => filled($konfig['catatan_pembayaran'] ?? null)
                        ? trim((string) $konfig['catatan_pembayaran'])
                        : null,
                ]);

                $snapshot = [];
                $totalNominal = 0;
                $urutan = 0;
                foreach ($konfig['items'] as $item) {
                    $urutan++;
                    $namaItem = trim((string) ($item['nama_item'] ?? ''));
                    $nominal = (int) ($item['nominal'] ?? 0);
                    if ($namaItem === '' || $nominal <= 0) {
                        continue;
                    }

                    ItemTagihan::create([
                        'tagihan_prodi_id' => $tagihanProdi->id,
                        'nama_item' => $namaItem,
                        'nominal' => $nominal,
                        'urutan' => $urutan,
                    ]);

                    $snapshot[] = [
                        'nama_item' => $namaItem,
                        'nominal' => $nominal,
                    ];
                    $totalNominal += $nominal;
                }

                if ($snapshot === []) {
                    throw ValidationException::withMessages([
                        'prodi' => 'Setiap program studi terpilih harus memiliki minimal satu item tagihan dengan nominal lebih dari 0.',
                    ]);
                }

                $petaProdi[$prodiId] = [
                    'tagihan_prodi' => $tagihanProdi,
                    'snapshot' => $snapshot,
                    'total' => $totalNominal,
                ];
            }

            /** @var list<array{user_id: int, tm: TagihanMahasiswa}> $penerimaNotif */
            $penerimaNotif = [];

            foreach ($pratinjau['mahasiswa'] as $mhs) {
                $prodiId = (int) $mhs['prodi_id'];
                if (! isset($petaProdi[$prodiId])) {
                    continue;
                }

                $infoProdi = $petaProdi[$prodiId];
                $tm = TagihanMahasiswa::create([
                    'tagihan_id' => $tagihan->id,
                    'tagihan_prodi_id' => $infoProdi['tagihan_prodi']->id,
                    'user_id' => (int) $mhs['id'],
                    'rincian_snapshot' => $infoProdi['snapshot'],
                    'nominal_total' => $infoProdi['total'],
                    'status' => StatusTagihanMahasiswa::BelumLunas,
                ]);

                RiwayatTagihanMahasiswa::create([
                    'tagihan_mahasiswa_id' => $tm->id,
                    'status_dari' => null,
                    'status_ke' => StatusTagihanMahasiswa::BelumLunas->value,
                    'catatan' => 'Tagihan diterbitkan.',
                    'dilakukan_oleh' => $admin->id,
                    'created_at' => now(),
                ]);

                $penerimaNotif[] = ['user_id' => (int) $mhs['id'], 'tm' => $tm];
            }

            AuditLog::catat(
                aksi: 'buat_tagihan',
                objekTipe: 'tagihan',
                objekId: (string) $tagihan->id,
                data: [
                    'uuid' => $tagihan->uuid,
                    'kategori' => $kategori->value,
                    'judul' => $tagihan->judul,
                    'jumlah_prodi' => count($petaProdi),
                    'jumlah_penerima' => count($penerimaNotif),
                ],
                pelaku: $admin
            );

            DB::afterCommit(function () use ($penerimaNotif): void {
                $users = User::whereIn('id', array_column($penerimaNotif, 'user_id'))->get()->keyBy('id');
                foreach ($penerimaNotif as $entri) {
                    $user = $users->get($entri['user_id']);
                    if ($user) {
                        $user->notify(new TagihanDiterbitkan($entri['tm']));
                    }
                }
            });

            return $tagihan;
        });

        return $tagihan->load(['periode', 'tagihanProdi.prodi', 'tagihanProdi.items']);
    }

    /**
     * Tambahkan penerima susulan ke tagihan aktif tanpa menduplikasi mahasiswa yang sudah terdaftar.
     *
     * @param  array<int, int|string>  $angkatanList
     * @param  array<int, int|string>  $tambahanIds
     */
    public function tambahPenerima(Tagihan $tagihan, array $angkatanList, array $tambahanIds, User $admin): int
    {
        if ($tagihan->status !== StatusTagihan::Aktif) {
            throw ValidationException::withMessages([
                'tagihan' => 'Penerima tidak dapat ditambahkan karena tagihan sudah ditutup.',
            ]);
        }

        $tagihan->loadMissing('tagihanProdi.items');
        $petaProdi = $tagihan->tagihanProdi->keyBy('prodi_id');
        $prodiIds = $petaProdi->keys()->map(fn ($id): int => (int) $id)->all();

        $sudahAdaIds = TagihanMahasiswa::where('tagihan_id', $tagihan->id)
            ->pluck('user_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $pratinjau = $this->pratinjauPenerima(
            prodiIds: $prodiIds,
            angkatanList: $angkatanList,
            tambahanIds: $tambahanIds,
            kecualikanIds: $sudahAdaIds,
        );

        if ($pratinjau['total'] === 0) {
            return 0;
        }

        return DB::transaction(function () use ($tagihan, $petaProdi, $pratinjau, $admin): int {
            /** @var list<array{user_id: int, tm: TagihanMahasiswa}> $penerimaNotif */
            $penerimaNotif = [];

            foreach ($pratinjau['mahasiswa'] as $mhs) {
                $prodiId = (int) $mhs['prodi_id'];
                /** @var TagihanProdi|null $tagihanProdi */
                $tagihanProdi = $petaProdi->get($prodiId);
                if (! $tagihanProdi) {
                    continue;
                }

                $snapshot = $tagihanProdi->items
                    ->map(fn (ItemTagihan $item): array => [
                        'nama_item' => $item->nama_item,
                        'nominal' => (int) $item->nominal,
                    ])
                    ->values()
                    ->all();
                $totalNominal = (int) collect($snapshot)->sum('nominal');

                $tm = TagihanMahasiswa::create([
                    'tagihan_id' => $tagihan->id,
                    'tagihan_prodi_id' => $tagihanProdi->id,
                    'user_id' => (int) $mhs['id'],
                    'rincian_snapshot' => $snapshot,
                    'nominal_total' => $totalNominal,
                    'status' => StatusTagihanMahasiswa::BelumLunas,
                ]);

                RiwayatTagihanMahasiswa::create([
                    'tagihan_mahasiswa_id' => $tm->id,
                    'status_dari' => null,
                    'status_ke' => StatusTagihanMahasiswa::BelumLunas->value,
                    'catatan' => 'Ditambahkan sebagai penerima tagihan susulan.',
                    'dilakukan_oleh' => $admin->id,
                    'created_at' => now(),
                ]);

                $penerimaNotif[] = ['user_id' => (int) $mhs['id'], 'tm' => $tm];
            }

            if ($penerimaNotif !== []) {
                AuditLog::catat(
                    aksi: 'tambah_penerima_tagihan',
                    objekTipe: 'tagihan',
                    objekId: (string) $tagihan->id,
                    data: ['jumlah_ditambahkan' => count($penerimaNotif)],
                    pelaku: $admin
                );

                DB::afterCommit(function () use ($penerimaNotif): void {
                    $users = User::whereIn('id', array_column($penerimaNotif, 'user_id'))->get()->keyBy('id');
                    foreach ($penerimaNotif as $entri) {
                        $user = $users->get($entri['user_id']);
                        if ($user) {
                            $user->notify(new TagihanDiterbitkan($entri['tm']));
                        }
                    }
                });
            }

            return count($penerimaNotif);
        });
    }

    /**
     * Perbarui informasi tagihan induk dan (khusus Praktikum) rekening prodi tanpa mengubah snapshot nominal mahasiswa.
     *
     * @param  array<string, mixed>  $data
     */
    public function perbaruiTagihan(Tagihan $tagihan, array $data, User $admin): Tagihan
    {
        return DB::transaction(function () use ($tagihan, $data, $admin): Tagihan {
            $tagihan->update([
                'judul' => trim((string) ($data['judul'] ?? $tagihan->judul)),
                'batas_bayar' => array_key_exists('batas_bayar', $data)
                    ? (filled($data['batas_bayar']) ? (string) $data['batas_bayar'] : null)
                    : $tagihan->batas_bayar,
                'keterangan' => array_key_exists('keterangan', $data)
                    ? (filled($data['keterangan']) ? trim((string) $data['keterangan']) : null)
                    : $tagihan->keterangan,
            ]);

            if ($tagihan->kategori === KategoriTagihan::Praktikum && is_array($data['rekening_prodi'] ?? null)) {
                foreach ($data['rekening_prodi'] as $tagihanProdiId => $rek) {
                    $tp = TagihanProdi::where('tagihan_id', $tagihan->id)->find((int) $tagihanProdiId);
                    if (! $tp || ! is_array($rek)) {
                        continue;
                    }
                    $tp->update([
                        'nama_bank' => trim((string) ($rek['nama_bank'] ?? $tp->nama_bank)),
                        'nomor_rekening' => trim((string) ($rek['nomor_rekening'] ?? $tp->nomor_rekening)),
                        'atas_nama_rekening' => trim((string) ($rek['atas_nama_rekening'] ?? $tp->atas_nama_rekening)),
                        'catatan_pembayaran' => filled($rek['catatan_pembayaran'] ?? null)
                            ? trim((string) $rek['catatan_pembayaran'])
                            : null,
                    ]);
                }
            }

            AuditLog::catat(
                aksi: 'ubah_tagihan',
                objekTipe: 'tagihan',
                objekId: (string) $tagihan->id,
                data: ['judul' => $tagihan->judul, 'batas_bayar' => $tagihan->batas_bayar?->toDateString()],
                pelaku: $admin
            );

            return $tagihan->fresh(['periode', 'tagihanProdi.prodi', 'tagihanProdi.items']);
        });
    }

    /**
     * Sesuaikan item tagihan khusus untuk satu mahasiswa yang belum lunas/diverifikasi.
     *
     * @param  array<int, array{nama_item: string, nominal: int|string}>  $items
     *
     * @throws ValidationException
     */
    public function sesuaikanItemMahasiswa(TagihanMahasiswa $tm, array $items, User $admin): TagihanMahasiswa
    {
        if (! in_array($tm->status, [
            StatusTagihanMahasiswa::BelumLunas,
            StatusTagihanMahasiswa::PerluRevisi,
            StatusTagihanMahasiswa::TidakBayar,
        ], true)) {
            throw ValidationException::withMessages([
                'items' => 'Rincian item hanya dapat diubah jika status belum menunggu verifikasi atau lunas.',
            ]);
        }

        $snapshotBaru = [];
        $totalBaru = 0;
        foreach ($items as $item) {
            $nama = trim((string) ($item['nama_item'] ?? ''));
            $nominal = (int) ($item['nominal'] ?? 0);
            if ($nama !== '' && $nominal > 0) {
                $snapshotBaru[] = ['nama_item' => $nama, 'nominal' => $nominal];
                $totalBaru += $nominal;
            }
        }

        if ($snapshotBaru === []) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu item dengan nominal lebih dari 0 wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($tm, $snapshotBaru, $totalBaru, $admin): TagihanMahasiswa {
            $locked = TagihanMahasiswa::lockForUpdate()->findOrFail($tm->id);
            $totalLama = (int) $locked->nominal_total;

            $locked->update([
                'rincian_snapshot' => $snapshotBaru,
                'nominal_total' => $totalBaru,
            ]);

            RiwayatTagihanMahasiswa::create([
                'tagihan_mahasiswa_id' => $locked->id,
                'status_dari' => $locked->status->value,
                'status_ke' => $locked->status->value,
                'catatan' => 'Penyesuaian rincian tagihan oleh admin dari Rp '.number_format($totalLama, 0, ',', '.').' menjadi Rp '.number_format($totalBaru, 0, ',', '.').'.',
                'dilakukan_oleh' => $admin->id,
                'created_at' => now(),
            ]);

            AuditLog::catat(
                aksi: 'sesuaikan_item_tagihan_mahasiswa',
                objekTipe: 'tagihan_mahasiswa',
                objekId: (string) $locked->id,
                data: ['total_lama' => $totalLama, 'total_baru' => $totalBaru],
                pelaku: $admin
            );

            return $locked->fresh();
        });
    }

    /**
     * Batalkan tagihan untuk satu mahasiswa tertentu (selama belum lunas).
     *
     * @throws ValidationException
     */
    public function batalkanTagihanMahasiswa(TagihanMahasiswa $tm, string $alasan, User $admin): TagihanMahasiswa
    {
        if ($tm->status === StatusTagihanMahasiswa::Lunas) {
            throw ValidationException::withMessages([
                'alasan' => 'Tagihan yang sudah Lunas tidak dapat dibatalkan.',
            ]);
        }

        if ($tm->status === StatusTagihanMahasiswa::Dibatalkan) {
            throw ValidationException::withMessages([
                'alasan' => 'Tagihan mahasiswa ini sudah dibatalkan.',
            ]);
        }

        return DB::transaction(function () use ($tm, $alasan, $admin): TagihanMahasiswa {
            $locked = TagihanMahasiswa::lockForUpdate()->findOrFail($tm->id);
            $statusLama = $locked->status->value;

            $locked->update([
                'status' => StatusTagihanMahasiswa::Dibatalkan,
                'catatan_verifikasi' => trim($alasan),
            ]);

            RiwayatTagihanMahasiswa::create([
                'tagihan_mahasiswa_id' => $locked->id,
                'status_dari' => $statusLama,
                'status_ke' => StatusTagihanMahasiswa::Dibatalkan->value,
                'catatan' => trim($alasan),
                'dilakukan_oleh' => $admin->id,
                'created_at' => now(),
            ]);

            AuditLog::catat(
                aksi: 'batalkan_tagihan_mahasiswa',
                objekTipe: 'tagihan_mahasiswa',
                objekId: (string) $locked->id,
                data: ['status_lama' => $statusLama, 'alasan' => trim($alasan)],
                pelaku: $admin
            );

            return $locked->fresh();
        });
    }

    /**
     * Tutup tagihan induk secara manual.
     */
    public function tutupTagihan(Tagihan $tagihan, User $admin): Tagihan
    {
        return DB::transaction(function () use ($tagihan, $admin): Tagihan {
            $tagihan->update([
                'status' => StatusTagihan::Ditutup,
                'ditutup_oleh' => $admin->id,
                'ditutup_pada' => now(),
            ]);

            AuditLog::catat(
                aksi: 'tutup_tagihan',
                objekTipe: 'tagihan',
                objekId: (string) $tagihan->id,
                data: ['judul' => $tagihan->judul],
                pelaku: $admin
            );

            return $tagihan->fresh();
        });
    }

    /**
     * Tutup otomatis seluruh tagihan mahasiswa BelumLunas / PerluRevisi yang melewati batas bayar efektif.
     * Status MenungguVerifikasi tidak ikut ditutup.
     */
    public function tutupTagihanKedaluwarsa(?CarbonInterface $acuan = null, ?Tagihan $hanyaTagihan = null, ?User $hanyaMahasiswa = null): int
    {
        $query = TagihanMahasiswa::query()
            ->with('tagihan')
            ->whereIn('status', [
                StatusTagihanMahasiswa::BelumLunas->value,
                StatusTagihanMahasiswa::PerluRevisi->value,
            ]);

        if ($hanyaTagihan) {
            $query->where('tagihan_id', $hanyaTagihan->id);
        }

        if ($hanyaMahasiswa) {
            $query->where('user_id', $hanyaMahasiswa->id);
        }

        $kandidatIds = $query->get()
            ->filter(fn (TagihanMahasiswa $tm): bool => $tm->sudahMelewatiBatasBayar($acuan))
            ->pluck('id')
            ->all();

        if ($kandidatIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($kandidatIds, $acuan): int {
            $ditutup = 0;

            $lockedRows = TagihanMahasiswa::query()
                ->with('tagihan')
                ->whereIn('id', $kandidatIds)
                ->lockForUpdate()
                ->get();

            foreach ($lockedRows as $locked) {
                if (! $locked->status->apakahBisaDibayar() || ! $locked->sudahMelewatiBatasBayar($acuan)) {
                    continue;
                }

                $statusLama = $locked->status->value;
                $locked->update([
                    'status' => StatusTagihanMahasiswa::TidakBayar,
                ]);

                RiwayatTagihanMahasiswa::create([
                    'tagihan_mahasiswa_id' => $locked->id,
                    'status_dari' => $statusLama,
                    'status_ke' => StatusTagihanMahasiswa::TidakBayar->value,
                    'catatan' => 'Ditutup otomatis karena melewati batas pembayaran.',
                    'dilakukan_oleh' => null,
                    'created_at' => now(),
                ]);

                $ditutup++;
            }

            if ($ditutup > 0) {
                AuditLog::catat(
                    aksi: 'tutup_otomatis_tagihan_kedaluwarsa',
                    objekTipe: 'tagihan_mahasiswa',
                    objekId: null,
                    data: ['jumlah_ditutup' => $ditutup],
                );
            }

            return $ditutup;
        });
    }

    /**
     * Sinkronisasi kedaluwarsa secara real-time untuk satu record tagihan mahasiswa.
     */
    public function sinkronkanKedaluwarsaSatu(TagihanMahasiswa $tm, ?CarbonInterface $acuan = null): TagihanMahasiswa
    {
        $tm->loadMissing('tagihan');
        if (! $tm->status->apakahBisaDibayar() || ! $tm->sudahMelewatiBatasBayar($acuan)) {
            return $tm;
        }

        return DB::transaction(function () use ($tm, $acuan): TagihanMahasiswa {
            $locked = TagihanMahasiswa::with('tagihan')->lockForUpdate()->findOrFail($tm->id);
            if (! $locked->status->apakahBisaDibayar() || ! $locked->sudahMelewatiBatasBayar($acuan)) {
                return $locked;
            }

            $statusLama = $locked->status->value;
            $locked->update([
                'status' => StatusTagihanMahasiswa::TidakBayar,
            ]);

            RiwayatTagihanMahasiswa::create([
                'tagihan_mahasiswa_id' => $locked->id,
                'status_dari' => $statusLama,
                'status_ke' => StatusTagihanMahasiswa::TidakBayar->value,
                'catatan' => 'Ditutup otomatis karena melewati batas pembayaran.',
                'dilakukan_oleh' => null,
                'created_at' => now(),
            ]);

            return $locked->fresh(['tagihan', 'tagihanProdi.prodi']);
        });
    }

    /**
     * Buka kembali akses bayar untuk satu atau beberapa mahasiswa berstatus Tidak Bayar.
     *
     * @param  array<int, int|string>  $uuidsAtauIds
     *
     * @throws ValidationException
     */
    public function bukaAksesBayar(
        array $uuidsAtauIds,
        ?string $batasBayarKhusus,
        string $alasan,
        User $admin,
        ?Tagihan $tagihan = null,
    ): int {
        $nilai = array_values(array_unique(array_filter(
            array_map(fn ($v): string => trim((string) $v), $uuidsAtauIds),
            fn (string $v): bool => $v !== ''
        )));

        if ($nilai === []) {
            throw ValidationException::withMessages([
                'penerima_ids' => 'Pilih minimal satu mahasiswa untuk dibuka kembali akses pembayarannya.',
            ]);
        }

        $batasBaru = filled($batasBayarKhusus) ? trim((string) $batasBayarKhusus) : null;
        if ($batasBaru !== null && $batasBaru < now('Asia/Makassar')->toDateString()) {
            throw ValidationException::withMessages([
                'batas_bayar_khusus' => 'Batas bayar khusus tidak boleh sebelum tanggal hari ini.',
            ]);
        }

        return DB::transaction(function () use ($nilai, $batasBaru, $alasan, $admin, $tagihan): int {
            $idNumerik = array_values(array_filter(array_map(fn (string $v): int => ctype_digit($v) ? (int) $v : 0, $nilai)));

            $query = TagihanMahasiswa::query()
                ->with(['tagihan', 'user'])
                ->where('status', StatusTagihanMahasiswa::TidakBayar->value)
                ->where(function ($q) use ($nilai, $idNumerik): void {
                    $q->whereIn('uuid', $nilai);
                    if ($idNumerik !== []) {
                        $q->orWhereIn('id', $idNumerik);
                    }
                });

            if ($tagihan) {
                $query->where('tagihan_id', $tagihan->id);
            }

            $rows = $query->lockForUpdate()->get();
            if ($rows->isEmpty()) {
                throw ValidationException::withMessages([
                    'penerima_ids' => 'Tidak ada mahasiswa berstatus Tidak Bayar yang cocok untuk dibuka kembali.',
                ]);
            }

            /** @var list<array{user: User, tm: TagihanMahasiswa}> $notifList */
            $notifList = [];
            $alasanBersih = trim($alasan);

            foreach ($rows as $tm) {
                $tm->update([
                    'status' => StatusTagihanMahasiswa::BelumLunas,
                    'batas_bayar_khusus' => $batasBaru,
                    'dibuka_kembali_oleh' => $admin->id,
                    'dibuka_kembali_pada' => now(),
                    'alasan_buka_kembali' => $alasanBersih,
                ]);

                RiwayatTagihanMahasiswa::create([
                    'tagihan_mahasiswa_id' => $tm->id,
                    'status_dari' => StatusTagihanMahasiswa::TidakBayar->value,
                    'status_ke' => StatusTagihanMahasiswa::BelumLunas->value,
                    'catatan' => 'Akses pembayaran dibuka kembali oleh admin'
                        .($batasBaru ? " hingga {$batasBaru}" : '')
                        .". Alasan: {$alasanBersih}",
                    'dilakukan_oleh' => $admin->id,
                    'created_at' => now(),
                ]);

                AuditLog::catat(
                    aksi: 'buka_akses_bayar_tagihan',
                    objekTipe: 'tagihan_mahasiswa',
                    objekId: (string) $tm->id,
                    data: [
                        'batas_bayar_khusus' => $batasBaru,
                        'alasan' => $alasanBersih,
                    ],
                    pelaku: $admin
                );

                if ($tm->user) {
                    $notifList[] = ['user' => $tm->user, 'tm' => $tm->fresh(['tagihan'])];
                }
            }

            DB::afterCommit(function () use ($notifList, $batasBaru, $alasanBersih): void {
                foreach ($notifList as $item) {
                    $item['user']->notify(new AksesTagihanDibukaKembali($item['tm'], $batasBaru, $alasanBersih));
                }
            });

            return count($notifList);
        });
    }

    /**
     * Kirim atau unggah ulang bukti pembayaran mahasiswa (KRS + Bukti Transfer, plus Bukti SIAKAD untuk Skripsi).
     *
     * @throws ValidationException
     */
    public function kirimPembayaran(
        TagihanMahasiswa $tm,
        ?UploadedFile $fileKrs,
        UploadedFile $fileBukti,
        string $tanggalTransfer,
        User $mahasiswa,
        ?UploadedFile $fileSiakad = null,
    ): TagihanMahasiswa {
        $tm = $this->sinkronkanKedaluwarsaSatu($tm);

        if ($tm->tagihan?->status !== StatusTagihan::Aktif) {
            throw ValidationException::withMessages([
                'tagihan' => 'Tagihan ini sudah ditutup dan tidak lagi menerima unggahan pembayaran.',
            ]);
        }

        if ($tm->status === StatusTagihanMahasiswa::TidakBayar) {
            throw ValidationException::withMessages([
                'tagihan' => 'Batas pembayaran telah lewat. Status tagihan Anda ditutup (Tidak Bayar). Hubungi Admin Fakultas untuk pembukaan akses.',
            ]);
        }

        if (! $tm->status->apakahBisaDibayar()) {
            throw ValidationException::withMessages([
                'tagihan' => 'Bukti pembayaran tidak dapat dikirim pada status tagihan saat ini.',
            ]);
        }

        $adalahCuti = $tm->tagihan?->kategori === KategoriTagihan::Cuti;
        if (! $adalahCuti && $fileKrs === null) {
            throw ValidationException::withMessages([
                'berkas_krs' => 'Berkas KRS wajib diunggah.',
            ]);
        }

        if ($tm->tagihan?->kategori === KategoriTagihan::Skripsi && $fileSiakad === null) {
            throw ValidationException::withMessages([
                'berkas_bukti_siakad' => 'Bukti Screenshot Pendaftaran Tugas Akhir di SIAKAD wajib diunggah untuk tagihan Skripsi.',
            ]);
        }

        $adalahRevisi = $tm->status === StatusTagihanMahasiswa::PerluRevisi;

        return DB::transaction(function () use ($tm, $fileKrs, $fileBukti, $fileSiakad, $tanggalTransfer, $mahasiswa, $adalahRevisi): TagihanMahasiswa {
            $locked = TagihanMahasiswa::with(['tagihan', 'user'])->lockForUpdate()->findOrFail($tm->id);
            $statusLama = $locked->status->value;

            $krsSebelumnyaId = $locked->berkas_krs_id !== null ? (int) $locked->berkas_krs_id : null;
            $buktiSebelumnyaId = $locked->berkas_bukti_transfer_id !== null ? (int) $locked->berkas_bukti_transfer_id : null;
            $siakadSebelumnyaId = $locked->berkas_bukti_siakad_id !== null ? (int) $locked->berkas_bukti_siakad_id : null;

            $ambilKandidatSlot = static function (int $tagihanMahasiswaId, string $slot, ?int $sebelumnyaId) {
                return Berkas::query()
                    ->where(function ($query) use ($tagihanMahasiswaId, $slot, $sebelumnyaId): void {
                        $query->where(function ($sub) use ($tagihanMahasiswaId, $slot): void {
                            $sub->where('metadata->tagihan_mahasiswa_id', $tagihanMahasiswaId)
                                ->where('metadata->slot', $slot);
                        });
                        if ($sebelumnyaId !== null) {
                            $query->orWhere('id', $sebelumnyaId);
                        }
                    })
                    ->orderByDesc('versi')
                    ->orderByDesc('id')
                    ->get();
            };

            $kandidatKrs = $ambilKandidatSlot((int) $locked->id, 'krs', $krsSebelumnyaId);
            $kandidatBukti = $ambilKandidatSlot((int) $locked->id, 'bukti_transfer', $buktiSebelumnyaId);
            $kandidatSiakad = $fileSiakad !== null
                ? $ambilKandidatSlot((int) $locked->id, 'bukti_siakad', $siakadSebelumnyaId)
                : collect();

            $versiKrs = ($krsSebelumnyaId !== null
                ? (int) ($kandidatKrs->firstWhere('id', $krsSebelumnyaId)?->versi ?? 1)
                : 0) + 1;
            $versiBukti = ($buktiSebelumnyaId !== null
                ? (int) ($kandidatBukti->firstWhere('id', $buktiSebelumnyaId)?->versi ?? 1)
                : 0) + 1;
            $versiSiakad = ($siakadSebelumnyaId !== null
                ? (int) ($kandidatSiakad->firstWhere('id', $siakadSebelumnyaId)?->versi ?? 1)
                : 0) + 1;

            $berkasKrs = null;
            if ($fileKrs !== null) {
                $berkasKrs = $this->berkasService->simpanBerkasTagihan(
                    file: $fileKrs,
                    jenis: JenisBerkas::Krs,
                    slot: 'krs',
                    pengunggah: $mahasiswa,
                    metadata: [
                        'tagihan_mahasiswa_id' => (int) $locked->id,
                        'slot' => 'krs',
                        BerkasService::META_PERNAH_DIAJUKAN => true,
                    ],
                    versi: $versiKrs,
                );
            }

            $berkasBukti = $this->berkasService->simpanBerkasTagihan(
                file: $fileBukti,
                jenis: JenisBerkas::BuktiPembayaranTagihan,
                slot: 'bukti_transfer',
                pengunggah: $mahasiswa,
                metadata: [
                    'tagihan_mahasiswa_id' => (int) $locked->id,
                    'slot' => 'bukti_transfer',
                    BerkasService::META_PERNAH_DIAJUKAN => true,
                ],
                versi: $versiBukti,
            );

            $berkasSiakad = null;
            if ($fileSiakad !== null) {
                $berkasSiakad = $this->berkasService->simpanBerkasTagihan(
                    file: $fileSiakad,
                    jenis: JenisBerkas::BuktiPembayaranTagihan,
                    slot: 'bukti_siakad',
                    pengunggah: $mahasiswa,
                    metadata: [
                        'tagihan_mahasiswa_id' => (int) $locked->id,
                        'slot' => 'bukti_siakad',
                        BerkasService::META_PERNAH_DIAJUKAN => true,
                    ],
                    versi: $versiSiakad,
                );
            }

            $locked->update([
                'berkas_krs_id' => $berkasKrs?->id,
                'berkas_bukti_transfer_id' => $berkasBukti->id,
                'berkas_bukti_siakad_id' => $berkasSiakad?->id,
                'tanggal_transfer' => $tanggalTransfer,
                'diajukan_pada' => now(),
                'status' => StatusTagihanMahasiswa::MenungguVerifikasi,
                'catatan_verifikasi' => null,
            ]);

            if ($berkasKrs !== null) {
                if ($krsSebelumnyaId !== null) {
                    $this->berkasService->perbaruiMetadataBerkas($krsSebelumnyaId, [
                        'tagihan_mahasiswa_id' => (int) $locked->id,
                        'slot' => 'krs',
                        BerkasService::META_PERNAH_DIAJUKAN => true,
                    ], aktif: false);
                }
                $this->berkasService->pangkasKeMaksimalDuaBerkas(
                    kandidat: $kandidatKrs,
                    berkasAktifId: (int) $berkasKrs->id,
                    berkasSebelumnyaId: $krsSebelumnyaId,
                );
            }

            if ($buktiSebelumnyaId !== null) {
                $this->berkasService->perbaruiMetadataBerkas($buktiSebelumnyaId, [
                    'tagihan_mahasiswa_id' => (int) $locked->id,
                    'slot' => 'bukti_transfer',
                    BerkasService::META_PERNAH_DIAJUKAN => true,
                ], aktif: false);
            }
            $this->berkasService->pangkasKeMaksimalDuaBerkas(
                kandidat: $kandidatBukti,
                berkasAktifId: (int) $berkasBukti->id,
                berkasSebelumnyaId: $buktiSebelumnyaId,
            );

            if ($berkasSiakad !== null) {
                if ($siakadSebelumnyaId !== null) {
                    $this->berkasService->perbaruiMetadataBerkas($siakadSebelumnyaId, [
                        'tagihan_mahasiswa_id' => (int) $locked->id,
                        'slot' => 'bukti_siakad',
                        BerkasService::META_PERNAH_DIAJUKAN => true,
                    ], aktif: false);
                }
                $this->berkasService->pangkasKeMaksimalDuaBerkas(
                    kandidat: $kandidatSiakad,
                    berkasAktifId: (int) $berkasSiakad->id,
                    berkasSebelumnyaId: $siakadSebelumnyaId,
                );
            }

            $adalahSkripsi = $locked->tagihan?->kategori === KategoriTagihan::Skripsi;
            $adalahCutiKategori = $locked->tagihan?->kategori === KategoriTagihan::Cuti;
            RiwayatTagihanMahasiswa::create([
                'tagihan_mahasiswa_id' => $locked->id,
                'status_dari' => $statusLama,
                'status_ke' => StatusTagihanMahasiswa::MenungguVerifikasi->value,
                'catatan' => $adalahRevisi
                    ? ($adalahCutiKategori
                        ? 'Mahasiswa mengunggah ulang bukti transfer biaya cuti setelah revisi.'
                        : ($adalahSkripsi
                            ? 'Mahasiswa mengunggah ulang KRS, bukti transfer, dan bukti pendaftaran SIAKAD setelah revisi.'
                            : 'Mahasiswa mengunggah ulang KRS dan bukti transfer setelah revisi.'))
                    : ($adalahCutiKategori
                        ? 'Mahasiswa mengirim bukti transfer pembayaran biaya cuti.'
                        : ($adalahSkripsi
                            ? 'Mahasiswa mengirim KRS, bukti transfer, dan bukti pendaftaran SIAKAD.'
                            : 'Mahasiswa mengirim KRS dan bukti transfer pembayaran.')),
                'dilakukan_oleh' => $mahasiswa->id,
                'created_at' => now(),
            ]);

            AuditLog::catat(
                aksi: $adalahRevisi ? 'kirim_ulang_pembayaran_tagihan' : 'kirim_pembayaran_tagihan',
                objekTipe: 'tagihan_mahasiswa',
                objekId: (string) $locked->id,
                data: [
                    'tanggal_transfer' => $tanggalTransfer,
                    'berkas_krs_id' => $berkasKrs?->id,
                    'berkas_bukti_transfer_id' => $berkasBukti->id,
                    'berkas_bukti_siakad_id' => $berkasSiakad?->id,
                ],
                pelaku: $mahasiswa
            );

            $fresh = $locked->fresh(['tagihan', 'user', 'berkasKrs', 'berkasBuktiTransfer', 'berkasBuktiSiakad']);

            DB::afterCommit(function () use ($fresh, $adalahRevisi): void {
                NotifikasiAdministrasi::kirimKeStafAktif(
                    new PembayaranTagihanDikirim($fresh, $adalahRevisi)
                );
            });

            return $fresh;
        });
    }

    /**
     * Kembalikan pembayaran ke mahasiswa untuk revisi berkas.
     *
     * @throws ValidationException
     */
    public function kembalikanRevisi(TagihanMahasiswa $tm, string $catatan, User $admin): TagihanMahasiswa
    {
        return DB::transaction(function () use ($tm, $catatan, $admin): TagihanMahasiswa {
            $locked = TagihanMahasiswa::with(['tagihan', 'user'])->lockForUpdate()->findOrFail($tm->id);
            if ($locked->status !== StatusTagihanMahasiswa::MenungguVerifikasi) {
                throw ValidationException::withMessages([
                    'catatan' => 'Pembayaran hanya dapat dikembalikan untuk revisi jika berstatus Menunggu Verifikasi.',
                ]);
            }

            $catatanBersih = trim($catatan);
            $locked->update([
                'status' => StatusTagihanMahasiswa::PerluRevisi,
                'catatan_verifikasi' => $catatanBersih,
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now(),
            ]);

            RiwayatTagihanMahasiswa::create([
                'tagihan_mahasiswa_id' => $locked->id,
                'status_dari' => StatusTagihanMahasiswa::MenungguVerifikasi->value,
                'status_ke' => StatusTagihanMahasiswa::PerluRevisi->value,
                'catatan' => $catatanBersih,
                'dilakukan_oleh' => $admin->id,
                'created_at' => now(),
            ]);

            AuditLog::catat(
                aksi: 'revisi_pembayaran_tagihan',
                objekTipe: 'tagihan_mahasiswa',
                objekId: (string) $locked->id,
                data: ['catatan' => $catatanBersih],
                pelaku: $admin
            );

            $fresh = $locked->fresh(['tagihan', 'user']);

            DB::afterCommit(function () use ($fresh, $catatanBersih): void {
                if ($fresh->user) {
                    $fresh->user->notify(new PembayaranTagihanPerluRevisi($fresh, $catatanBersih));
                }
            });

            return $fresh;
        });
    }

    /**
     * Hitung statistik ringkasan, progres per prodi, dan rekap per tagihan berdasarkan filter.
     *
     * @param  array<string, mixed>  $filter
     * @return array{
     *     lunas_count: int,
     *     belum_lunas_count: int,
     *     tidak_bayar_count: int,
     *     antrean_count: int,
     *     total_penerima: int,
     *     persentase_lunas: float,
     *     dana_masuk: int,
     *     dana_belum_dibayar: int,
     *     dana_belum_dibayar_aktif: int,
     *     dana_tidak_bayar: int,
     *     progres_prodi: list<array{prodi_id: int, nama_prodi: string, total: int, lunas: int, belum_lunas: int, tidak_bayar: int, dana_masuk: int, dana_belum_dibayar: int, persentase: float}>,
     *     rekap_tagihan: Collection<int, array<string, mixed>>
     * }
     */
    public function hitungStatistik(array $filter = []): array
    {
        $query = TagihanMahasiswa::query()
            ->with(['tagihan.periode', 'tagihanProdi.prodi', 'user.profilMahasiswa'])
            ->where('status', '!=', StatusTagihanMahasiswa::Dibatalkan->value);

        if (filled($filter['kategori'] ?? null) && ($filter['kategori'] ?? 'semua') !== 'semua') {
            $kategori = (string) $filter['kategori'];
            $query->whereHas('tagihan', fn ($q) => $q->where('kategori', $kategori));
        }

        if (filled($filter['periode_id'] ?? null) && ($filter['periode_id'] ?? 'semua') !== 'semua') {
            $periodeId = (int) $filter['periode_id'];
            $query->whereHas('tagihan', fn ($q) => $q->where('periode_akademik_id', $periodeId));
        }

        if (filled($filter['tagihan_id'] ?? null)) {
            $query->where('tagihan_id', (int) $filter['tagihan_id']);
        }

        if (filled($filter['prodi_id'] ?? null) && ($filter['prodi_id'] ?? 'semua') !== 'semua') {
            $prodiId = (int) $filter['prodi_id'];
            $query->whereHas('tagihanProdi', fn ($q) => $q->where('prodi_id', $prodiId));
        }

        if (filled($filter['angkatan'] ?? null) && ($filter['angkatan'] ?? 'semua') !== 'semua') {
            $angkatan = (string) $filter['angkatan'];
            $query->whereHas('user.profilMahasiswa', fn ($q) => $q->where('angkatan', $angkatan));
        }

        $baris = $query->get();

        $lunasCount = 0;
        $belumLunasCount = 0;
        $tidakBayarCount = 0;
        $antreanCount = 0;
        $danaMasuk = 0;
        $danaBelumAktif = 0;
        $danaTidakBayar = 0;

        $prodiMap = [];
        $tagihanMap = [];

        foreach ($baris as $item) {
            $nominal = (int) $item->nominal_total;
            $status = $item->status;

            $prodi = $item->tagihanProdi?->prodi;
            $prodiId = $prodi?->id ?? 0;
            $namaProdi = $prodi?->nama ?? 'Lainnya';

            if (! isset($prodiMap[$prodiId])) {
                $prodiMap[$prodiId] = [
                    'prodi_id' => $prodiId,
                    'nama_prodi' => $namaProdi,
                    'total' => 0,
                    'lunas' => 0,
                    'belum_lunas' => 0,
                    'tidak_bayar' => 0,
                    'dana_masuk' => 0,
                    'dana_belum_dibayar' => 0,
                    'persentase' => 0.0,
                ];
            }

            $tagihan = $item->tagihan;
            $tagihanId = $tagihan?->id ?? 0;
            if ($tagihanId > 0 && ! isset($tagihanMap[$tagihanId])) {
                $tagihanMap[$tagihanId] = [
                    'tagihan' => $tagihan,
                    'total' => 0,
                    'lunas' => 0,
                    'belum_lunas' => 0,
                    'tidak_bayar' => 0,
                    'antrean' => 0,
                    'dana_masuk' => 0,
                    'dana_belum_dibayar' => 0,
                ];
            }

            $prodiMap[$prodiId]['total']++;
            if ($tagihanId > 0) {
                $tagihanMap[$tagihanId]['total']++;
            }

            if ($status === StatusTagihanMahasiswa::Lunas) {
                $lunasCount++;
                $danaMasuk += $nominal;
                $prodiMap[$prodiId]['lunas']++;
                $prodiMap[$prodiId]['dana_masuk'] += $nominal;
                if ($tagihanId > 0) {
                    $tagihanMap[$tagihanId]['lunas']++;
                    $tagihanMap[$tagihanId]['dana_masuk'] += $nominal;
                }
            } elseif ($status === StatusTagihanMahasiswa::TidakBayar) {
                $tidakBayarCount++;
                $danaTidakBayar += $nominal;
                $prodiMap[$prodiId]['tidak_bayar']++;
                $prodiMap[$prodiId]['dana_belum_dibayar'] += $nominal;
                if ($tagihanId > 0) {
                    $tagihanMap[$tagihanId]['tidak_bayar']++;
                    $tagihanMap[$tagihanId]['dana_belum_dibayar'] += $nominal;
                }
            } elseif ($status->apakahTergolongBelumLunas()) {
                $belumLunasCount++;
                $danaBelumAktif += $nominal;
                $prodiMap[$prodiId]['belum_lunas']++;
                $prodiMap[$prodiId]['dana_belum_dibayar'] += $nominal;
                if ($tagihanId > 0) {
                    $tagihanMap[$tagihanId]['belum_lunas']++;
                    $tagihanMap[$tagihanId]['dana_belum_dibayar'] += $nominal;
                }
                if ($status === StatusTagihanMahasiswa::MenungguVerifikasi) {
                    $antreanCount++;
                    if ($tagihanId > 0) {
                        $tagihanMap[$tagihanId]['antrean']++;
                    }
                }
            }
        }

        foreach ($prodiMap as $pid => $row) {
            $prodiMap[$pid]['persentase'] = $row['total'] > 0
                ? round(($row['lunas'] / $row['total']) * 100, 1)
                : 0.0;
        }
        usort($prodiMap, fn (array $a, array $b): int => strcmp($a['nama_prodi'], $b['nama_prodi']));

        $totalPenerima = $lunasCount + $belumLunasCount + $tidakBayarCount;

        return [
            'lunas_count' => $lunasCount,
            'belum_lunas_count' => $belumLunasCount,
            'tidak_bayar_count' => $tidakBayarCount,
            'antrean_count' => $antreanCount,
            'total_penerima' => $totalPenerima,
            'persentase_lunas' => $totalPenerima > 0 ? round(($lunasCount / $totalPenerima) * 100, 1) : 0.0,
            'dana_masuk' => $danaMasuk,
            'dana_belum_dibayar' => $danaBelumAktif + $danaTidakBayar,
            'dana_belum_dibayar_aktif' => $danaBelumAktif,
            'dana_tidak_bayar' => $danaTidakBayar,
            'progres_prodi' => array_values($prodiMap),
            'rekap_tagihan' => collect(array_values($tagihanMap))
                ->sortByDesc(fn (array $row): int => $row['tagihan']?->id ?? 0)
                ->values(),
        ];
    }

    /**
     * Normalisasi daftar ID menjadi integer unik positif.
     *
     * @param  array<int|string, mixed>  $ids
     * @return list<int>
     */
    protected function normalisasiIdInt(array $ids): array
    {
        return array_values(array_unique(array_filter(
            array_map(fn ($id): int => (int) $id, $ids),
            fn (int $id): bool => $id > 0
        )));
    }

    /**
     * Normalisasi peta konfigurasi prodi + item dari input form atau API/factory.
     *
     * @param  array<int|string, mixed>  $prodiRaw
     * @return array<int, array<string, mixed>>
     */
    protected function normalisasiKonfigurasiProdi(array $prodiRaw, KategoriTagihan $kategori): array
    {
        $hasil = [];

        foreach ($prodiRaw as $kunci => $entri) {
            if (! is_array($entri)) {
                continue;
            }

            $prodiId = (int) ($entri['prodi_id'] ?? (is_numeric($kunci) ? $kunci : 0));
            if ($prodiId <= 0) {
                continue;
            }

            $items = is_array($entri['items'] ?? null) ? $entri['items'] : [];
            if ($items === [] && $kategori === KategoriTagihan::Skripsi && isset($entri['nominal'])) {
                $items = [
                    ['nama_item' => 'Pembayaran Skripsi', 'nominal' => (int) $entri['nominal']],
                ];
            }

            $hasil[$prodiId] = [
                'prodi_id' => $prodiId,
                'nama_bank' => $entri['nama_bank'] ?? null,
                'nomor_rekening' => $entri['nomor_rekening'] ?? null,
                'atas_nama_rekening' => $entri['atas_nama_rekening'] ?? null,
                'catatan_pembayaran' => $entri['catatan_pembayaran'] ?? null,
                'items' => $items,
            ];
        }

        return $hasil;
    }
}
