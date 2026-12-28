<?php

namespace App\Services;

use App\Enums\JenisJabatan;
use App\Enums\JenisRuangan;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\DetailPeminjamanRuangan;
use App\Models\Dokumen;
use App\Models\Ormawa;
use App\Models\PeminjamanRuangan;
use App\Models\RiwayatPeminjaman;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDibatalkan;
use App\Notifications\PeminjamanDiputuskanAdmin;
use App\Notifications\PeminjamanDisetujui;
use App\Notifications\PeminjamanDitolak;
use App\Notifications\PeminjamanPerluAksiVerifikator;
use App\Support\LencanaMenu;
use App\Support\NotifikasiPeminjaman;
use App\Support\PenilaianBerkasPeminjaman;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PeminjamanRuanganService
{
    public function __construct(
        protected PenerbitanService $penerbitanService
    ) {}

    /**
     * Alokasi nomor tiket peminjaman ruangan no-gap (reset per tahun kalender): PINJAM-R-YYYY-XXXX
     */
    public function alokasiNomorPeminjaman(): string
    {
        return app(PenomoranService::class)->alokasiNomorTiketPeminjaman('ruangan');
    }

    /**
     * Periksa apakah terjadi irisan jadwal (bentrok) pada satu/lebih ruangan.
     * Irisan datetime: (Mulai_Baru < Selesai_Terdaftar) AND (Selesai_Baru > Mulai_Terdaftar).
     *
     * @param  int|array<int, int>  $ruanganIds
     */
    public function cekBentrok(
        int|array $ruanganIds,
        string $tanggalMulai,
        string $jamMulai,
        string $jamSelesai,
        ?int $abaikanId = null,
        ?string $tanggalSelesai = null
    ): bool {
        $ids = array_values(array_unique(array_map('intval', is_array($ruanganIds) ? $ruanganIds : [$ruanganIds])));
        if ($ids === []) {
            return false;
        }

        $tanggalSelesai = $tanggalSelesai ?: $tanggalMulai;
        $mulaiBaru = Carbon::parse($tanggalMulai.' '.substr($jamMulai, 0, 8), 'Asia/Makassar');
        $selesaiBaru = Carbon::parse($tanggalSelesai.' '.substr($jamSelesai, 0, 8), 'Asia/Makassar');

        $kandidat = PeminjamanRuangan::query()
            ->menempatiKalender()
            ->when($abaikanId !== null, fn ($q) => $q->where('id', '!=', $abaikanId))
            ->whereDate('tanggal_pinjam', '<=', $tanggalSelesai)
            ->whereRaw('COALESCE(tanggal_selesai, tanggal_pinjam) >= ?', [$tanggalMulai])
            ->where(function ($query) use ($ids) {
                $query->whereHas('details', fn ($d) => $d->whereIn('ruangan_id', $ids))
                    ->orWhereIn('ruangan_id', $ids);
            })
            ->get(['id', 'tanggal_pinjam', 'tanggal_selesai', 'jam_mulai', 'jam_selesai']);

        return $kandidat->contains(function (PeminjamanRuangan $item) use ($mulaiBaru, $selesaiBaru) {
            return $mulaiBaru->lt($item->waktuSelesai()) && $selesaiBaru->gt($item->waktuMulai());
        });
    }

    /**
     * ID yang dicakup kalender: untuk gedung termasuk semua ruang anak aktif.
     *
     * @return list<int>
     */
    public function idsCakupanKalender(Ruangan $ruangan): array
    {
        $ids = [(int) $ruangan->id];

        if ($ruangan->apakahGedung()) {
            $anakIds = $ruangan->anak()
                ->where('aktif', true)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $ids = array_values(array_unique(array_merge($ids, $anakIds)));
        }

        return $ids;
    }

    /**
     * Dapatkan daftar jadwal peminjaman yang aktif pada ruangan dan tanggal tertentu
     * (termasuk peminjaman lintas hari yang menyentuh tanggal tersebut).
     * Bila target adalah gedung, agregat jadwal seluruh ruang anak aktif.
     *
     * @return Collection<int, PeminjamanRuangan>
     */
    public function jadwalTerisi(int $ruanganId, string $tanggal): Collection
    {
        $ruangan = Ruangan::where('aktif', true)->findOrFail($ruanganId);
        $ids = $this->idsCakupanKalender($ruangan);

        $jamBuka = config('frs.sarpras.jam_buka', '05:00');
        $jamTutup = config('frs.sarpras.jam_tutup', '18:00');
        $awalHari = Carbon::parse($tanggal.' '.$jamBuka, 'Asia/Makassar');
        $akhirHari = Carbon::parse($tanggal.' '.$jamTutup, 'Asia/Makassar');

        return PeminjamanRuangan::with(['user', 'details.ruangan', 'ruangan'])
            ->menempatiKalender()
            ->whereDate('tanggal_pinjam', '<=', $tanggal)
            ->whereRaw('COALESCE(tanggal_selesai, tanggal_pinjam) >= ?', [$tanggal])
            ->where(function ($query) use ($ids) {
                $query->whereHas('details', fn ($d) => $d->whereIn('ruangan_id', $ids))
                    ->orWhereIn('ruangan_id', $ids);
            })
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_mulai')
            ->get()
            ->filter(fn (PeminjamanRuangan $item): bool => $awalHari->lt($item->waktuSelesai()) && $akhirHari->gt($item->waktuMulai()))
            ->values();
    }

    /**
     * Resolusi daftar ruang yang dipinjam dari payload form.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: list<Ruangan>, 1: string, 2: Ruangan|null}
     */
    public function resolusiRuanganDipilih(array $data): array
    {
        $mode = (string) ($data['mode_lingkup'] ?? 'sebagian');
        $gedungId = isset($data['gedung_id']) ? (int) $data['gedung_id'] : null;
        $ids = collect($data['ruangan_ids'] ?? [])
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values();

        // Kompatibilitas lama: satu ruangan_id
        if ($ids->isEmpty() && ! empty($data['ruangan_id'])) {
            $ids = collect([(int) $data['ruangan_id']]);
            $mode = 'sebagian';
        }

        if ($mode === 'penuh') {
            if (! $gedungId) {
                throw ValidationException::withMessages([
                    'gedung_id' => 'Gedung / lingkup wajib dipilih untuk mode seluruh lingkup.',
                ]);
            }
            $gedung = Ruangan::query()->findOrFail($gedungId);
            if ($gedung->jenis !== JenisRuangan::Gedung) {
                throw ValidationException::withMessages([
                    'gedung_id' => 'Pilihan induk harus berupa gedung / lingkup.',
                ]);
            }
            if (! $gedung->aktif) {
                throw ValidationException::withMessages([
                    'gedung_id' => 'Gedung yang dipilih sedang tidak aktif.',
                ]);
            }
            $ruangans = $gedung->ruangAnakAktif();
            if ($ruangans->isEmpty()) {
                throw ValidationException::withMessages([
                    'gedung_id' => "Gedung {$gedung->nama} belum memiliki ruang aktif di dalamnya.",
                ]);
            }

            return [$ruangans->all(), 'penuh', $gedung];
        }

        if ($ids->isEmpty()) {
            throw ValidationException::withMessages([
                'ruangan_ids' => 'Minimal satu ruangan harus dipilih.',
            ]);
        }

        $ruangans = Ruangan::query()
            ->whereIn('id', $ids->all())
            ->where('aktif', true)
            ->where('jenis', '!=', JenisRuangan::Gedung->value)
            ->orderBy('nama')
            ->get();

        if ($ruangans->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'ruangan_ids' => 'Satu atau lebih ruangan tidak valid / tidak aktif / merupakan gedung.',
            ]);
        }

        $parentIds = $ruangans->pluck('parent_id')->unique()->values();
        if ($gedungId) {
            $luar = $ruangans->first(fn (Ruangan $r) => (int) $r->parent_id !== $gedungId && $r->parent_id !== null);
            // ruang mandiri (parent null) boleh sendiri; multi harus satu induk yang sama
            if ($ruangans->count() > 1) {
                if ($parentIds->count() !== 1 || $parentIds->first() === null) {
                    throw ValidationException::withMessages([
                        'ruangan_ids' => 'Pilihan ruangan harus berasal dari satu gedung / lingkup yang sama.',
                    ]);
                }
            }
        } elseif ($ruangans->count() > 1) {
            if ($parentIds->count() !== 1 || $parentIds->first() === null) {
                throw ValidationException::withMessages([
                    'ruangan_ids' => 'Pilihan ruangan harus berasal dari satu gedung / lingkup yang sama.',
                ]);
            }
        }

        $gedung = null;
        if ($parentIds->count() === 1 && $parentIds->first() !== null) {
            $gedung = Ruangan::find($parentIds->first());
        }

        return [$ruangans->all(), 'sebagian', $gedung];
    }

    /**
     * Format nama pengguna menjadi inisial untuk perlindungan privasi publik (UU PDP).
     * Contoh: "Ahmad Dahlan" -> "A. D."
     */
    public function formatInisial(?string $nama): string
    {
        if (empty($nama)) {
            return '-';
        }

        $parts = preg_split('/\s+/', trim($nama));
        $inisial = [];
        foreach ($parts as $p) {
            if ($p !== '') {
                $inisial[] = mb_strtoupper(mb_substr($p, 0, 1)).'.';
            }
        }

        return implode(' ', $inisial);
    }

    /**
     * Periksa apakah pengguna memiliki kewenangan administratif untuk melihat identitas lengkap pemohon ruangan.
     */
    public function userBerwenangLihatDetail(Ruangan $ruangan, ?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan])) {
            return true;
        }

        if ($user->punyaPeran(PeranKode::Dosen)) {
            $prodiIds = $ruangan->prodis()->pluck('prodi.id')->toArray();
            if (! empty($prodiIds)) {
                return $user->jabatanAktif()
                    ->where('jenis', JenisJabatan::KepalaLab)
                    ->whereIn('prodi_id', $prodiIds)
                    ->exists();
            }
        }

        return false;
    }

    /**
     * Dapatkan data ketersediaan slot satu ruangan pada satu tanggal tertentu (JSON-friendly).
     */
    public function ketersediaanTanggal(int $ruanganId, string $tanggal, ?User $viewer = null, bool $modePublik = false): array
    {
        $ruangan = Ruangan::where('aktif', true)->findOrFail($ruanganId);
        $terisi = $this->jadwalTerisi($ruangan->id, $tanggal);

        $isStaf = $viewer && $this->userBerwenangLihatDetail($ruangan, $viewer);
        $jamBuka = config('frs.sarpras.jam_buka', '05:00');
        $jamTutup = config('frs.sarpras.jam_tutup', '18:00');
        $awalHari = Carbon::parse($tanggal.' '.$jamBuka, 'Asia/Makassar');
        $akhirHari = Carbon::parse($tanggal.' '.$jamTutup, 'Asia/Makassar');

        $blokTerisi = $terisi->map(function (PeminjamanRuangan $item) use ($isStaf, $viewer, $modePublik, $awalHari, $akhirHari) {
            $isOwner = $viewer && $viewer->id === $item->user_id;
            $bisaLihatLengkap = $isStaf || $isOwner;
            $mulaiEfektif = $item->waktuMulai()->max($awalHari)->format('H:i');
            $selesaiEfektif = $item->waktuSelesai()->min($akhirHari)->format('H:i');
            $labelRuangan = $item->labelRuangan();

            if ($modePublik) {
                return [
                    'id' => $item->id,
                    'ruangan' => $labelRuangan,
                    'tanggal_mulai' => $item->tanggal_pinjam?->toDateString(),
                    'tanggal_selesai' => $item->tanggalSelesaiEfektif()->toDateString(),
                    'jam_mulai' => substr((string) $item->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $item->jam_selesai, 0, 5),
                    'jam_mulai_hari' => $mulaiEfektif,
                    'jam_selesai_hari' => $selesaiEfektif,
                    'rentang' => $item->labelRentang(),
                    'status' => 'Terisi',
                ];
            }

            return [
                'id' => $item->id,
                'ruangan' => $labelRuangan,
                'tanggal_mulai' => $item->tanggal_pinjam?->toDateString(),
                'tanggal_selesai' => $item->tanggalSelesaiEfektif()->toDateString(),
                'jam_mulai' => substr((string) $item->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $item->jam_selesai, 0, 5),
                'jam_mulai_hari' => $mulaiEfektif,
                'jam_selesai_hari' => $selesaiEfektif,
                'rentang' => $item->labelRentang(),
                'durasi' => $item->labelDurasi(),
                'status' => $item->status instanceof StatusPeminjamanRuangan ? $item->status->label() : ucfirst((string) $item->status),
                'status_kode' => $item->status instanceof StatusPeminjamanRuangan ? $item->status->value : $item->status,
                'peminjam' => $bisaLihatLengkap ? ($item->user?->nama ?? '-') : $this->formatInisial($item->user?->nama ?? 'Mahasiswa'),
                'keperluan' => $bisaLihatLengkap ? $item->keperluan : Str::limit($item->keperluan, 40),
                'is_milik_sendiri' => $isOwner,
            ];
        })->values()->all();

        return [
            'ruangan' => [
                'id' => $ruangan->id,
                'nama' => $ruangan->nama,
                'jenis' => $ruangan->jenis?->value ?? (string) $ruangan->jenis,
            ],
            'tanggal' => $tanggal,
            'blok_terisi' => $blokTerisi,
        ];
    }

    /**
     * Dapatkan data ketersediaan satu ruangan selama satu bulan penuh (penanda kosong, sebagian, penuh).
     */
    public function ketersediaanBulan(int $ruanganId, string $tahunBulan, ?User $viewer = null, bool $modePublik = false): array
    {
        $ruangan = Ruangan::where('aktif', true)->findOrFail($ruanganId);
        $ids = $this->idsCakupanKalender($ruangan);

        $carbonBulan = Carbon::createFromFormat('Y-m', $tahunBulan)->startOfMonth();
        $akhirBulan = $carbonBulan->copy()->endOfMonth()->toDateString();
        $awalBulan = $carbonBulan->toDateString();
        $daysInMonth = $carbonBulan->daysInMonth;

        $peminjamanBulan = PeminjamanRuangan::with(['user', 'details.ruangan', 'ruangan'])
            ->menempatiKalender()
            ->where(function ($query) use ($ids) {
                $query->whereHas('details', fn ($d) => $d->whereIn('ruangan_id', $ids))
                    ->orWhereIn('ruangan_id', $ids);
            })
            ->whereDate('tanggal_pinjam', '<=', $akhirBulan)
            ->whereRaw('COALESCE(tanggal_selesai, tanggal_pinjam) >= ?', [$awalBulan])
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_mulai')
            ->get();

        $hari = [];
        $jamBuka = config('frs.sarpras.jam_buka', '05:00');
        $jamTutup = config('frs.sarpras.jam_tutup', '18:00');
        $menitOperasional = Carbon::parse($jamBuka)->diffInMinutes(Carbon::parse($jamTutup));

        $ruangTerhitungIds = $ruangan->apakahGedung()
            ? $ruangan->anak()->where('aktif', true)->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [];
        if ($ruangTerhitungIds === []) {
            $ruangTerhitungIds = [(int) $ruangan->id];
        }
        $kapasitasMenit = $menitOperasional * max(1, count($ruangTerhitungIds));

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $tglStr = sprintf('%04d-%02d-%02d', $carbonBulan->year, $carbonBulan->month, $d);
            $awalHari = Carbon::parse($tglStr.' '.$jamBuka, 'Asia/Makassar');
            $akhirHari = Carbon::parse($tglStr.' '.$jamTutup, 'Asia/Makassar');

            $itemsHari = $peminjamanBulan->filter(function (PeminjamanRuangan $item) use ($awalHari, $akhirHari) {
                return $awalHari->lt($item->waktuSelesai()) && $akhirHari->gt($item->waktuMulai());
            });

            $totalMenitTerisi = $itemsHari->sum(function (PeminjamanRuangan $item) use ($awalHari, $akhirHari, $ruangTerhitungIds) {
                $mulai = $item->waktuMulai()->max($awalHari);
                $selesai = $item->waktuSelesai()->min($akhirHari);
                $durasiItem = max(0, $mulai->diffInMinutes($selesai, false));

                $detailIds = $item->details->pluck('ruangan_id')->map(fn ($id) => (int) $id)->unique()->all();
                if ($detailIds === [] && $item->ruangan_id !== null) {
                    $detailIds = [(int) $item->ruangan_id];
                }
                $jumlahRuangTerpakai = max(1, count(array_intersect($detailIds, $ruangTerhitungIds)));

                return $durasiItem * $jumlahRuangTerpakai;
            });

            if ($itemsHari->isEmpty()) {
                $statusHari = 'kosong';
            } elseif ($totalMenitTerisi >= $kapasitasMenit) {
                $statusHari = 'penuh';
            } else {
                $statusHari = 'sebagian';
            }

            $hari[$tglStr] = [
                'tanggal' => $tglStr,
                'status' => $statusHari,
                'total_agenda' => $itemsHari->count(),
            ];
        }

        $isStaf = $viewer && $this->userBerwenangLihatDetail($ruangan, $viewer);

        $blokTerisi = $peminjamanBulan->map(function (PeminjamanRuangan $item) use ($isStaf, $viewer, $modePublik) {
            $isOwner = $viewer && $viewer->id === $item->user_id;
            $bisaLihatLengkap = $isStaf || $isOwner;
            $labelRuangan = $item->labelRuangan();

            if ($modePublik) {
                return [
                    'id' => $item->id,
                    'ruangan' => $labelRuangan,
                    'tanggal' => $item->tanggal_pinjam?->toDateString(),
                    'tanggal_selesai' => $item->tanggalSelesaiEfektif()->toDateString(),
                    'jam_mulai' => substr((string) $item->jam_mulai, 0, 5),
                    'jam_selesai' => substr((string) $item->jam_selesai, 0, 5),
                    'rentang' => $item->labelRentang(),
                    'status' => 'Terisi',
                ];
            }

            return [
                'id' => $item->id,
                'ruangan' => $labelRuangan,
                'tanggal' => $item->tanggal_pinjam?->toDateString(),
                'tanggal_selesai' => $item->tanggalSelesaiEfektif()->toDateString(),
                'jam_mulai' => substr((string) $item->jam_mulai, 0, 5),
                'jam_selesai' => substr((string) $item->jam_selesai, 0, 5),
                'rentang' => $item->labelRentang(),
                'durasi' => $item->labelDurasi(),
                'status' => $item->status instanceof StatusPeminjamanRuangan ? $item->status->label() : ucfirst((string) $item->status),
                'status_kode' => $item->status instanceof StatusPeminjamanRuangan ? $item->status->value : $item->status,
                'peminjam' => $bisaLihatLengkap ? ($item->user?->nama ?? '-') : $this->formatInisial($item->user?->nama ?? 'Mahasiswa'),
                'keperluan' => $bisaLihatLengkap ? $item->keperluan : Str::limit($item->keperluan, 40),
                'is_milik_sendiri' => $isOwner,
            ];
        })->values()->all();

        return [
            'ruangan' => [
                'id' => $ruangan->id,
                'nama' => $ruangan->nama,
                'jenis' => $ruangan->jenis?->value ?? (string) $ruangan->jenis,
            ],
            'tahun_bulan' => $tahunBulan,
            'hari' => $hari,
            'blok_terisi' => $blokTerisi,
        ];
    }

    /**
     * Ajukan permohonan peminjaman ruangan (sama hari atau lintas hari),
     * jam operasional, anti tanggal lampau, dan anti-bentrok secara atomik.
     *
     * @throws ValidationException
     */
    public function ajukan(User $pemohon, array $data): PeminjamanRuangan
    {
        $jamBuka = config('frs.sarpras.jam_buka', '05:00');
        $jamTutup = config('frs.sarpras.jam_tutup', '18:00');
        $durasiMin = (int) config('frs.sarpras.durasi_minimal_menit', 30);
        $durasiMaxConfig = config('frs.sarpras.durasi_maksimal_menit');
        $durasiMax = ($durasiMaxConfig !== null && (int) $durasiMaxConfig > 0) ? (int) $durasiMaxConfig : null;

        $tanggalMulai = Carbon::parse($data['tanggal_pinjam'] ?? $data['tanggal_mulai'])->toDateString();
        $tanggalSelesai = Carbon::parse($data['tanggal_selesai'] ?? $tanggalMulai)->toDateString();

        $today = now('Asia/Makassar')->startOfDay();
        if (Carbon::parse($tanggalMulai)->startOfDay()->lt($today)) {
            throw ValidationException::withMessages([
                'tanggal_pinjam' => 'Tanggal mulai peminjaman ruangan tidak boleh di masa lampau.',
            ]);
        }

        if (Carbon::parse($tanggalSelesai)->startOfDay()->lt(Carbon::parse($tanggalMulai)->startOfDay())) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            ]);
        }

        $jamMulai = Carbon::parse($data['jam_mulai'])->format('H:i:s');
        $jamSelesai = Carbon::parse($data['jam_selesai'] ?? $data['jam_mulai'])->format('H:i:s');

        $waktuMulai = Carbon::parse($tanggalMulai.' '.$jamMulai, 'Asia/Makassar');
        $waktuSelesai = Carbon::parse($tanggalSelesai.' '.$jamSelesai, 'Asia/Makassar');

        if ($waktuSelesai->lessThanOrEqualTo($waktuMulai)) {
            throw ValidationException::withMessages([
                'jam_selesai' => 'Waktu selesai harus lebih akhir dari waktu mulai.',
            ]);
        }

        $durasiMenit = (int) $waktuMulai->diffInMinutes($waktuSelesai);

        if ($durasiMenit < $durasiMin) {
            throw ValidationException::withMessages([
                'durasi_menit' => "Durasi peminjaman ruangan minimal adalah {$durasiMin} menit.",
            ]);
        }

        if ($durasiMax !== null && $durasiMenit > $durasiMax) {
            throw ValidationException::withMessages([
                'durasi_menit' => 'Durasi peminjaman Anda lebih dari ketentuan yang berlaku',
            ]);
        }

        $jamBukaFormat = Carbon::parse($jamBuka)->format('H:i:s');
        $jamTutupFormat = Carbon::parse($jamTutup)->format('H:i:s');

        $melewatiBatasJam = $jamMulai < $jamBukaFormat
            || $jamMulai > $jamTutupFormat
            || $jamSelesai < $jamBukaFormat
            || $jamSelesai > $jamTutupFormat;

        $bolehOverrideBatas = (bool) ($data['lewati_batas_jam'] ?? false)
            && $this->userBolehOverrideBatasJam($pemohon);

        if ($melewatiBatasJam && ! $bolehOverrideBatas) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Durasi peminjaman Anda lebih dari ketentuan yang berlaku',
                'jam_selesai' => 'Durasi peminjaman Anda lebih dari ketentuan yang berlaku',
            ]);
        }

        $catatanLewatiBatas = $melewatiBatasJam
            ? trim((string) ($data['catatan_lewati_batas'] ?? 'Di luar batas waktu yang disarankan (melewati pukul 18.00 WITA).'))
            : null;

        if (! empty($data['ormawa_id'])) {
            $ormawaSah = Ormawa::query()
                ->terverifikasiUntukPilihan()
                ->whereKey((int) $data['ormawa_id'])
                ->first();
            if (! $ormawaSah) {
                throw ValidationException::withMessages([
                    'ormawa_id' => 'Organisasi mahasiswa yang dipilih belum terverifikasi atau SK kepengurusannya belum sah.',
                ]);
            }
            $data['nama_organisasi'] = $ormawaSah->nama;
        }

        if (! empty($data['nama_organisasi']) && empty($data['surat_pengantar_berkas_id'])) {
            throw ValidationException::withMessages([
                'surat_pengantar' => 'Permohonan atas nama Ormawa / Organisasi wajib melampirkan berkas surat pengantar kegiatan.',
            ]);
        }

        return DB::transaction(function () use ($pemohon, $data, $tanggalMulai, $tanggalSelesai, $jamMulai, $jamSelesai, $durasiMenit, $melewatiBatasJam, $catatanLewatiBatas) {
            [$ruangans, $modeLingkup] = $this->resolusiRuanganDipilih($data);
            $ruanganIds = array_map(fn (Ruangan $r) => (int) $r->id, $ruangans);

            foreach ($ruanganIds as $rid) {
                Ruangan::lockForUpdate()->findOrFail($rid);
            }

            if ($this->cekBentrok($ruanganIds, $tanggalMulai, $jamMulai, $jamSelesai, null, $tanggalSelesai)) {
                $nama = collect($ruangans)->pluck('nama')->implode(', ');
                throw ValidationException::withMessages([
                    'jam_mulai' => "Satu atau lebih ruangan ({$nama}) sudah terpesan pada rentang waktu tersebut. Silakan pilih slot lain.",
                ]);
            }

            $nomorPeminjaman = $this->alokasiNomorPeminjaman();
            $asetTerlampir = [];
            foreach ($ruangans as $ruang) {
                $fasilitas = $ruang->fasilitas()
                    ->where('jumlah', '>', 0)
                    ->orderBy('nama')
                    ->get(['nama', 'jumlah', 'kondisi', 'keterangan']);
                foreach ($fasilitas as $f) {
                    $asetTerlampir[] = [
                        'ruangan' => $ruang->nama,
                        'ruangan_id' => $ruang->id,
                        'nama' => $f->nama,
                        'jumlah' => $f->jumlah,
                        'kondisi' => $f->kondisi,
                        'keterangan' => $f->keterangan,
                    ];
                }
            }

            $utama = $ruangans[0];

            $peminjaman = PeminjamanRuangan::create([
                'nomor_peminjaman' => $nomorPeminjaman,
                'user_id' => $pemohon->id,
                'ruangan_id' => $utama->id,
                'mode_lingkup' => $modeLingkup,
                'tanggal_pinjam' => $tanggalMulai,
                'tanggal_selesai' => $tanggalSelesai,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'durasi_menit' => $durasiMenit,
                'lewati_batas_jam' => $melewatiBatasJam,
                'catatan_lewati_batas' => $catatanLewatiBatas,
                'keperluan' => $data['keperluan'],
                'ormawa_id' => $data['ormawa_id'] ?? null,
                'nama_organisasi' => $data['nama_organisasi'] ?? null,
                'surat_pengantar_berkas_id' => $data['surat_pengantar_berkas_id'] ?? null,
                'jumlah_peserta' => $data['jumlah_peserta'] ?? null,
                'status' => StatusPeminjamanRuangan::Diajukan,
                'catatan_admin' => $data['catatan_admin'] ?? null,
                'aset_terlampir' => $asetTerlampir,
            ]);

            if ($peminjaman->surat_pengantar_berkas_id) {
                app(BerkasService::class)->perbaruiMetadataBerkas((int) $peminjaman->surat_pengantar_berkas_id, [
                    'peminjaman_jenis' => 'ruangan',
                    'peminjaman_id' => (int) $peminjaman->id,
                    'slot' => 'surat_pengantar',
                    BerkasService::META_PERNAH_DIAJUKAN => true,
                ]);
            }

            foreach ($ruanganIds as $rid) {
                DetailPeminjamanRuangan::create([
                    'peminjaman_ruangan_id' => $peminjaman->id,
                    'ruangan_id' => $rid,
                ]);
            }

            $labelRuang = collect($ruangans)->pluck('nama')->implode(', ');

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $peminjaman->id,
                dari: null,
                ke: StatusPeminjamanRuangan::Diajukan->value,
                pelaku: $pemohon,
                catatan: $melewatiBatasJam
                    ? 'Permohonan peminjaman ruangan diajukan dengan catatan: '.$catatanLewatiBatas
                    : 'Permohonan peminjaman ruangan diajukan.'
            );

            AuditLog::catat(
                'ajukan_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $peminjaman->id,
                [
                    'nomor_peminjaman' => $nomorPeminjaman,
                    'ruangan' => $labelRuang,
                    'mode_lingkup' => $modeLingkup,
                    'rentang' => $peminjaman->labelRentang(),
                    'durasi' => $peminjaman->labelDurasi(),
                    'lewati_batas_jam' => $melewatiBatasJam,
                ],
                $pemohon
            );

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($peminjaman));

            return $peminjaman->load(['details.ruangan', 'ruangan']);
        });
    }

    /**
     * Setujui peminjaman ruangan oleh Admin Fakultas atau Kepala Lab dalam transaksi atomik.
     * Validator dapat menyesuaikan jam selesai melewati pukul 18.00 WITA dengan konfirmasi peringatan khusus.
     *
     * @throws ValidationException
     */
    public function setujui(
        PeminjamanRuangan $peminjaman,
        User $petugas,
        ?string $catatanAdmin = null,
        ?string $jamSelesaiOverride = null,
        bool $lewatiBatasJam = false
    ): PeminjamanRuangan {
        return DB::transaction(function () use ($peminjaman, $petugas, $catatanAdmin, $jamSelesaiOverride, $lewatiBatasJam) {
            /** @var PeminjamanRuangan $locked */
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            // Mencegah keputusan ganda (race condition)
            if ($locked->status !== StatusPeminjamanRuangan::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan peminjaman ini sudah diproses sebelumnya.',
                ]);
            }

            $jamSelesaiBaru = $locked->jam_selesai;
            $durasiMenitBaru = (int) $locked->durasi_menit;
            $statusLewatiBatas = (bool) $locked->lewati_batas_jam;
            $catatanLewatiBatas = $locked->catatan_lewati_batas;

            if ($jamSelesaiOverride !== null && trim($jamSelesaiOverride) !== '') {
                $jamSelesaiFormat = Carbon::parse($jamSelesaiOverride)->format('H:i:s');
                $waktuMulai = $locked->waktuMulai();
                $waktuSelesaiBaru = Carbon::parse(
                    $locked->tanggalSelesaiEfektif()->toDateString().' '.$jamSelesaiFormat,
                    'Asia/Makassar'
                );

                if ($waktuSelesaiBaru->lessThanOrEqualTo($waktuMulai)) {
                    throw ValidationException::withMessages([
                        'jam_selesai_override' => 'Jam selesai penyesuaian harus lebih akhir dari waktu mulai.',
                    ]);
                }

                $jamTutup = config('frs.sarpras.jam_tutup', '18:00');
                $jamTutupFormat = Carbon::parse($jamTutup)->format('H:i:s');
                $melewatiBatas = $jamSelesaiFormat > $jamTutupFormat;

                if ($melewatiBatas && ! $lewatiBatasJam) {
                    throw ValidationException::withMessages([
                        'lewati_batas_jam' => 'Konfirmasi peringatan wajib dicentang untuk menyetujui jadwal di luar batas waktu yang disarankan (melewati pukul 18.00 WITA).',
                    ]);
                }

                $jamSelesaiBaru = $jamSelesaiFormat;
                $durasiMenitBaru = (int) $waktuMulai->diffInMinutes($waktuSelesaiBaru);

                if ($melewatiBatas) {
                    $statusLewatiBatas = true;
                    $catatanLewatiBatas = 'Di luar batas waktu yang disarankan (melewati pukul 18.00 WITA) — disetujui validator.';
                }
            }

            $penilaianSesuai = PenilaianBerkasPeminjaman::tandaiSemuaSesuai($locked, $petugas);
            $locked->penilaian_berkas = $penilaianSesuai;

            $locked->loadMissing('details');
            $idsBentrok = $locked->details->pluck('ruangan_id')->map(fn ($v) => (int) $v)->all();
            if ($idsBentrok === []) {
                $idsBentrok = [(int) $locked->ruangan_id];
            }
            foreach ($idsBentrok as $rid) {
                Ruangan::lockForUpdate()->findOrFail($rid);
            }

            // Validasi ulang bentrok sebelum menyetujui (semua ruang di detail)
            if ($this->cekBentrok(
                $idsBentrok,
                $locked->tanggal_pinjam->toDateString(),
                $locked->jam_mulai,
                $jamSelesaiBaru,
                $locked->id,
                $locked->tanggalSelesaiEfektif()->toDateString()
            )) {
                throw ValidationException::withMessages([
                    'status' => 'Tidak dapat menyetujui: telah ada jadwal peminjaman lain yang disetujui pada waktu yang sama.',
                ]);
            }

            $statusLama = $locked->status instanceof StatusPeminjamanRuangan ? $locked->status->value : (string) $locked->status;

            $locked->jam_selesai = $jamSelesaiBaru;
            $locked->durasi_menit = $durasiMenitBaru;
            $locked->lewati_batas_jam = $statusLewatiBatas;
            $locked->catatan_lewati_batas = $catatanLewatiBatas;

            // Terbitkan Lembar Disposisi PDF ber-QR secara atomik di dalam transaksi
            $dokumen = $this->penerbitanService->terbitkanDisposisiRuangan($locked, $petugas, $catatanAdmin);

            $locked->update([
                'status' => StatusPeminjamanRuangan::Disetujui,
                'jam_selesai' => $jamSelesaiBaru,
                'durasi_menit' => $durasiMenitBaru,
                'lewati_batas_jam' => $statusLewatiBatas,
                'catatan_lewati_batas' => $catatanLewatiBatas,
                'dokumen_id' => $dokumen->id,
                'disetujui_oleh' => $petugas->id,
                'disetujui_pada' => now(),
                'catatan_admin' => $catatanAdmin ?? $locked->catatan_admin,
                'penilaian_berkas' => $penilaianSesuai,
            ]);

            $catatanRiwayat = $catatanAdmin ?? 'Permohonan peminjaman ruangan disetujui.';
            if ($statusLewatiBatas && $catatanLewatiBatas) {
                $catatanRiwayat .= ' [Peringatan: '.$catatanLewatiBatas.']';
            }

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::Disetujui->value,
                pelaku: $petugas,
                catatan: $catatanRiwayat
            );

            AuditLog::catat(
                'setujui_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'disetujui_oleh' => $petugas->nama,
                    'jam_selesai' => substr((string) $jamSelesaiBaru, 0, 5),
                    'lewati_batas_jam' => $statusLewatiBatas,
                ],
                $petugas
            );

            // Notifikasi ke pemohon
            if ($locked->user) {
                $locked->user->notify(new PeminjamanDisetujui($locked));
            }

            // Jika diputuskan oleh Admin pada fasilitas laboratorium, teruskan ke Kepala Lab terkait
            if ($petugas->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
                $prodiIds = $locked->ruangan?->prodis()->pluck('prodi.id')->toArray() ?? [];
                if (! empty($prodiIds)) {
                    $kalabs = User::whereHas('jabatanAktif', fn ($q) => $q->where('jenis', JenisJabatan::KepalaLab->value)->whereIn('prodi_id', $prodiIds))->get();
                    foreach ($kalabs as $kalab) {
                        $kalab->notify(new PeminjamanDiputuskanAdmin($locked));
                    }
                }
            }

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($locked));

            return $locked;
        });
    }

    /**
     * Tolak peminjaman ruangan dengan alasan definitif.
     *
     * @throws ValidationException
     */
    /**
     * Simpan penilaian satu slot berkas (Revisi / batalkan tanda).
     */
    public function nilaiBerkas(
        PeminjamanRuangan $peminjaman,
        User $petugas,
        string $kunci,
        string $status,
        ?string $catatan = null
    ): PeminjamanRuangan {
        $status = strtolower($status);
        if (! in_array($status, [PenilaianBerkasPeminjaman::STATUS_REVISI, 'batal'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Status penilaian berkas tidak valid. Gunakan Revisi Berkas atau batalkan tanda.',
            ]);
        }

        if ($status === PenilaianBerkasPeminjaman::STATUS_REVISI && trim((string) $catatan) === '') {
            throw ValidationException::withMessages([
                'catatan_revisi' => 'Catatan revisi berkas wajib diisi.',
            ]);
        }

        $slotValid = collect(PenilaianBerkasPeminjaman::slotTersedia($peminjaman))->pluck('kunci')->all();
        if (! in_array($kunci, $slotValid, true)) {
            throw ValidationException::withMessages([
                'kunci' => 'Slot berkas tidak tersedia pada permohonan ini.',
            ]);
        }

        $berkasIdSlot = collect(PenilaianBerkasPeminjaman::slotTersedia($peminjaman))
            ->firstWhere('kunci', $kunci)['berkas_id'] ?? null;

        $penilaian = $status === 'batal'
            ? PenilaianBerkasPeminjaman::hapusPenilaianSlot($peminjaman->penilaian_berkas, $kunci)
            : PenilaianBerkasPeminjaman::gabungPenilaian(
                $peminjaman->penilaian_berkas,
                $kunci,
                $status,
                $catatan,
                $petugas,
                $berkasIdSlot ? (int) $berkasIdSlot : null
            );

        $peminjaman->update(['penilaian_berkas' => $penilaian]);

        AuditLog::catat(
            'nilai_berkas_peminjaman_ruangan',
            'peminjaman_ruangan',
            (string) $peminjaman->id,
            [
                'kunci' => $kunci,
                'status' => $status,
                'catatan' => $catatan,
            ],
            $petugas
        );

        return $peminjaman->fresh() ?? $peminjaman;
    }

    /**
     * Kembalikan peminjaman ruangan ke pemohon untuk perbaikan (revisi).
     */
    public function mintaRevisi(PeminjamanRuangan $peminjaman, User $petugas, ?string $alasan = null): PeminjamanRuangan
    {
        return DB::transaction(function () use ($peminjaman, $petugas, $alasan) {
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            if ($locked->status !== StatusPeminjamanRuangan::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan hanya dapat dikembalikan untuk revisi saat berstatus Diajukan.',
                ]);
            }

            PenilaianBerkasPeminjaman::pastikanSiapDikembalikanRevisi($locked);

            $catatan = trim((string) $alasan);
            if ($catatan === '') {
                $catatan = PenilaianBerkasPeminjaman::ringkasCatatanRevisi($locked->penilaian_berkas, $locked);
            }

            if ($catatan === '') {
                throw ValidationException::withMessages([
                    'alasan_penolakan' => 'Catatan revisi wajib diisi saat mengembalikan permohonan ke pemohon.',
                ]);
            }

            $statusLama = $locked->status->value;
            $locked->update([
                'status' => StatusPeminjamanRuangan::PerluRevisi,
                'alasan_penolakan' => $catatan,
                'penilaian_berkas' => PenilaianBerkasPeminjaman::kunciBerkasSaatKembalikan($locked, $petugas),
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::PerluRevisi->value,
                pelaku: $petugas,
                catatan: $catatan
            );

            AuditLog::catat(
                'minta_revisi_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $locked->id,
                ['nomor_peminjaman' => $locked->nomor_peminjaman, 'alasan' => $catatan],
                $petugas
            );

            if ($locked->user) {
                $locked->user->notify(new PeminjamanDitolak($locked, $catatan));
            }

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($locked));

            return $locked;
        });
    }

    /**
     * Pemohon mengirim ulang setelah memperbaiki berkas (Perlu Revisi -> Diajukan).
     */
    public function kirimUlangSetelahRevisi(PeminjamanRuangan $peminjaman, User $pemohon, ?int $suratPengantarBerkasId = null): PeminjamanRuangan
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $suratPengantarBerkasId) {
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            if ($locked->user_id !== $pemohon->id && ! $pemohon->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
                throw ValidationException::withMessages([
                    'pemohon' => 'Hanya pemohon yang bersangkutan yang dapat mengirim ulang revisi.',
                ]);
            }

            if ($locked->status !== StatusPeminjamanRuangan::PerluRevisi) {
                throw ValidationException::withMessages([
                    'status' => 'Pengiriman ulang hanya untuk permohonan berstatus Perlu Revisi.',
                ]);
            }

            $penilaianLama = is_array($locked->penilaian_berkas) ? $locked->penilaian_berkas : [];
            $suratPengantarLamaId = $locked->surat_pengantar_berkas_id !== null
                ? (int) $locked->surat_pengantar_berkas_id
                : null;
            $suratArsipLamaId = isset($penilaianLama['surat_pengantar']['berkas_id'])
                ? (int) $penilaianLama['surat_pengantar']['berkas_id']
                : null;

            $dataUpdate = [
                'status' => StatusPeminjamanRuangan::Diajukan,
                'alasan_penolakan' => null,
                'penilaian_berkas' => PenilaianBerkasPeminjaman::arsipkanSetelahKirimUlang(
                    $locked->penilaian_berkas,
                    $locked
                ),
            ];

            if ($suratPengantarBerkasId !== null) {
                $dataUpdate['surat_pengantar_berkas_id'] = $suratPengantarBerkasId;
            }

            $statusLama = $locked->status->value;
            $locked->update($dataUpdate);

            if ($suratPengantarBerkasId !== null) {
                $this->sinkronkanDuaBerkasSlot(
                    peminjamanId: (int) $locked->id,
                    slot: 'surat_pengantar',
                    berkasBaruId: (int) $suratPengantarBerkasId,
                    berkasSebelumnyaId: $suratPengantarLamaId !== null && $suratPengantarLamaId !== (int) $suratPengantarBerkasId
                        ? $suratPengantarLamaId
                        : null,
                    berkasTambahanIds: array_values(array_filter([$suratPengantarLamaId, $suratArsipLamaId])),
                );
            }

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::Diajukan->value,
                pelaku: $pemohon,
                catatan: 'Pemohon mengirim ulang setelah perbaikan berkas.'
            );

            DB::afterCommit(function () use ($locked) {
                NotifikasiPeminjaman::keVerifikator(
                    $locked->fresh() ?? $locked,
                    PeminjamanPerluAksiVerifikator::AKSI_REVISI_DIKIRIM_ULANG
                );
                $this->bersihkanLencanaTerkait($locked);
            });

            return $locked;
        });
    }

    /**
     * Tolak peminjaman ruangan = kembalikan ke pemohon untuk perbaikan (bukan penolakan permanen).
     */
    public function tolak(PeminjamanRuangan $peminjaman, User $petugas, ?string $alasan = null): PeminjamanRuangan
    {
        return $this->mintaRevisi($peminjaman, $petugas, $alasan);
    }

    /**
     * Batalkan peminjaman ruangan oleh pemohon sendiri
     * (Diajukan, Perlu Revisi, atau Ditolak — selaras permohonan surat).
     *
     * @throws ValidationException
     */
    public function batalkan(PeminjamanRuangan $peminjaman, User $pemohon, ?string $alasan = null): PeminjamanRuangan
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $alasan) {
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            if (! $locked->status?->bisaDibatalkanPemohon()) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman ruangan hanya dapat dibatalkan saat status Diajukan, Perlu Revisi, atau Ditolak.',
                ]);
            }

            $statusLama = $locked->status->value;

            $locked->update([
                'status' => StatusPeminjamanRuangan::Dibatalkan,
                'alasan_penolakan' => $alasan ?? 'Dibatalkan oleh pemohon.',
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::Dibatalkan->value,
                pelaku: $pemohon,
                catatan: $alasan ?? 'Dibatalkan oleh pemohon.'
            );

            AuditLog::catat(
                'batalkan_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'alasan' => $alasan ?? 'Dibatalkan oleh pemohon.',
                ],
                $pemohon
            );

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($locked));

            return $locked;
        });
    }

    /**
     * Batalkan peminjaman ruangan oleh petugas verifikasi (Admin Fakultas / Kepala Lab).
     * Status → Dibatalkan; dokumen disposisi Sah (jika ada) dicabut permanen.
     *
     * @throws ValidationException
     */
    public function batalkanOlehPetugas(PeminjamanRuangan $peminjaman, User $petugas, string $alasan): PeminjamanRuangan
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasan_pembatalan' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($peminjaman, $petugas, $alasan) {
            $locked = PeminjamanRuangan::with('dokumen')->lockForUpdate()->findOrFail($peminjaman->id);

            if (! $locked->status?->bisaDibatalkanPetugas()) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman ruangan hanya dapat dibatalkan petugas saat status Perlu Revisi atau Disetujui.',
                ]);
            }

            $statusLama = $locked->status->value;
            $dokumenId = $locked->dokumen_id;

            if ($dokumenId) {
                $dokumen = Dokumen::lockForUpdate()->find($dokumenId);
                if ($dokumen && $dokumen->status === StatusDokumen::Sah) {
                    $dokumen->status = StatusDokumen::Dibatalkan;
                    $dokumen->dibatalkan_oleh = $petugas->id;
                    $dokumen->dibatalkan_pada = now();
                    $dokumen->alasan_pembatalan = $alasan;
                    $dokumen->save();
                }
            }

            $locked->update([
                'status' => StatusPeminjamanRuangan::Dibatalkan,
                'alasan_penolakan' => $alasan,
                'dokumen_id' => null,
                'disetujui_oleh' => null,
                'disetujui_pada' => null,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::Dibatalkan->value,
                pelaku: $petugas,
                catatan: "Dibatalkan oleh petugas: {$alasan}"
            );

            AuditLog::catat(
                'batalkan_peminjaman_ruangan_petugas',
                'peminjaman_ruangan',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'alasan' => $alasan,
                    'dokumen_dicabut' => $dokumenId,
                ],
                $petugas
            );

            $locked->user?->notify(new PeminjamanDibatalkan($locked, $alasan, 'pemohon'));

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($locked));

            return $locked;
        });
    }

    /**
     * Selesai menggunakan ruangan dengan mengunggah foto selfie pengembalian/selesai,
     * atau mengganti foto selfie selesai selama belum diverifikasi selesai.
     * Transisi: Disetujui -> MenungguVerifikasiSelesai (atau tetap saat ganti foto).
     */
    public function selesaiGunakanRuangan(PeminjamanRuangan $peminjaman, User $pemohon, Berkas $selfieBerkas): PeminjamanRuangan
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $selfieBerkas) {
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            if (! in_array($locked->status, [
                StatusPeminjamanRuangan::Disetujui,
                StatusPeminjamanRuangan::Digunakan,
                StatusPeminjamanRuangan::MenungguVerifikasiSelesai,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman ruangan harus berstatus Dipinjam atau Menunggu Verifikasi Selesai untuk mengunggah swafoto selesai.',
                ]);
            }

            if ($locked->user_id !== $pemohon->id && ! $pemohon->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
                throw ValidationException::withMessages([
                    'pemohon' => 'Hanya pemohon yang bersangkutan yang dapat mengunggah selfie selesai penggunaan.',
                ]);
            }

            if (! $locked->bisaUnggahSelfieSelesai()) {
                throw ValidationException::withMessages([
                    'foto_selfie' => 'Swafoto selesai penggunaan baru dapat diunggah mulai '.$locked->waktuMulai()->format('d/m/Y H:i').' WITA.',
                ]);
            }

            $statusLama = $locked->status->value;
            $adalahPenggantian = $locked->status === StatusPeminjamanRuangan::MenungguVerifikasiSelesai;
            $berkasLamaId = $locked->selfie_selesai_berkas_id;

            $penilaian = $locked->penilaian_berkas;
            if (is_array($penilaian) && ($penilaian['selfie_selesai']['status'] ?? null) === PenilaianBerkasPeminjaman::STATUS_REVISI) {
                $penilaian = PenilaianBerkasPeminjaman::hapusPenilaianSlot($penilaian, 'selfie_selesai');
                $penilaian = $penilaian === [] ? null : $penilaian;
            }

            $locked->update([
                'status' => StatusPeminjamanRuangan::MenungguVerifikasiSelesai,
                'selfie_selesai_berkas_id' => $selfieBerkas->id,
                'penilaian_berkas' => $penilaian,
            ]);

            $kandidatSelfieSebelumnya = Berkas::query()
                ->where('metadata->peminjaman_jenis', 'ruangan')
                ->where('metadata->peminjaman_id', (int) $locked->id)
                ->where('metadata->slot', 'selfie_selesai')
                ->where('id', '!=', (int) $selfieBerkas->id)
                ->orderByDesc('versi')
                ->orderByDesc('id')
                ->get();

            $berkasDitolakSebelumnya = $kandidatSelfieSebelumnya->first(
                static fn (Berkas $item): bool => (bool) ($item->metadata[BerkasService::META_PERNAH_DIAJUKAN] ?? false) === true
            );

            $berkasSebelumnyaId = $berkasDitolakSebelumnya instanceof Berkas
                ? (int) $berkasDitolakSebelumnya->id
                : null;

            $this->sinkronkanDuaBerkasSlot(
                peminjamanId: (int) $locked->id,
                slot: 'selfie_selesai',
                berkasBaruId: (int) $selfieBerkas->id,
                berkasSebelumnyaId: $berkasSebelumnyaId,
                berkasTambahanIds: array_values(array_filter([$berkasLamaId !== null ? (int) $berkasLamaId : null])),
                tandaiBaruPernahDiajukan: false,
            );

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::MenungguVerifikasiSelesai->value,
                pelaku: $pemohon,
                catatan: $adalahPenggantian
                    ? 'Pemohon mengganti foto selfie selesai penggunaan ruangan. Menunggu verifikasi fisik.'
                    : 'Foto selfie selesai penggunaan ruangan telah diunggah. Menunggu verifikasi fisik.'
            );

            AuditLog::catat(
                $adalahPenggantian ? 'ganti_selfie_selesai_peminjaman_ruangan' : 'selfie_selesai_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $locked->id,
                array_filter([
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'selfie_berkas_id' => $selfieBerkas->id,
                    'selfie_berkas_lama_id' => $berkasLamaId,
                ], fn ($v) => $v !== null),
                $pemohon
            );

            DB::afterCommit(function () use ($locked) {
                NotifikasiPeminjaman::keVerifikator(
                    $locked->fresh() ?? $locked,
                    PeminjamanPerluAksiVerifikator::AKSI_VERIFIKASI_SELESAI_RUANGAN
                );
                $this->bersihkanLencanaTerkait($locked);
            });

            return $locked;
        });
    }

    /**
     * Batalkan foto selfie selesai penggunaan ruangan oleh pemohon agar bisa mengambil ulang foto.
     * Transisi: MenungguVerifikasiSelesai -> Disetujui.
     */
    public function batalkanSelfieSelesai(PeminjamanRuangan $peminjaman, User $pemohon): PeminjamanRuangan
    {
        return DB::transaction(function () use ($peminjaman, $pemohon) {
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            if ($locked->status !== StatusPeminjamanRuangan::MenungguVerifikasiSelesai) {
                throw ValidationException::withMessages([
                    'status' => 'Swafoto selesai hanya dapat dibatalkan saat status Menunggu Verifikasi Selesai.',
                ]);
            }

            if ($locked->user_id !== $pemohon->id && ! $pemohon->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
                throw ValidationException::withMessages([
                    'pemohon' => 'Hanya pemohon yang bersangkutan yang dapat membatalkan swafoto selesai penggunaan.',
                ]);
            }

            $statusLama = $locked->status->value;
            $berkasLamaId = $locked->selfie_selesai_berkas_id;

            $penilaian = is_array($locked->penilaian_berkas) ? $locked->penilaian_berkas : null;
            if ($penilaian !== null) {
                $penilaian = PenilaianBerkasPeminjaman::hapusPenilaianSlot($penilaian, 'selfie_selesai');
                $penilaian = $penilaian === [] ? null : $penilaian;
            }

            $locked->update([
                'status' => StatusPeminjamanRuangan::Disetujui,
                'selfie_selesai_berkas_id' => null,
                'penilaian_berkas' => $penilaian,
            ]);

            if ($berkasLamaId !== null) {
                $berkasDibatalkan = Berkas::query()->find($berkasLamaId);
                if ($berkasDibatalkan instanceof Berkas && (bool) ($berkasDibatalkan->metadata[BerkasService::META_PERNAH_DIAJUKAN] ?? false) !== true) {
                    app(BerkasService::class)->hapusBerkasInternal($berkasDibatalkan);
                }
            }

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::Disetujui->value,
                pelaku: $pemohon,
                catatan: 'Pemohon membatalkan swafoto selesai penggunaan untuk mengambil ulang foto.'
            );

            AuditLog::catat(
                'batal_selfie_selesai_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'selfie_berkas_lama_id' => $berkasLamaId,
                ],
                $pemohon
            );

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($locked));

            return $locked;
        });
    }

    /**
     * Tolak foto selfie selesai penggunaan ruangan oleh petugas agar pemohon mengunggah ulang.
     */
    public function tolakSwafoto(PeminjamanRuangan $peminjaman, User $petugas, string $tahap = 'selesai', string $catatan = ''): PeminjamanRuangan
    {
        if ($tahap !== 'selesai') {
            throw ValidationException::withMessages([
                'tahap' => 'Penolakan swafoto ruangan hanya berlaku untuk swafoto selesai penggunaan.',
            ]);
        }

        $catatan = trim($catatan);
        if ($catatan === '') {
            throw ValidationException::withMessages([
                'catatan_penolakan' => 'Catatan perbaikan foto wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($peminjaman, $petugas, $catatan) {
            $locked = PeminjamanRuangan::with('user')->lockForUpdate()->findOrFail($peminjaman->id);

            if ($locked->status !== StatusPeminjamanRuangan::MenungguVerifikasiSelesai || $locked->selfie_selesai_berkas_id === null) {
                throw ValidationException::withMessages([
                    'status' => 'Swafoto selesai hanya dapat ditolak saat status Menunggu Verifikasi Selesai dan swafoto selesai tersedia.',
                ]);
            }

            $statusLama = $locked->status->value;
            $berkasLamaId = $locked->selfie_selesai_berkas_id;
            $statusBaru = StatusPeminjamanRuangan::Disetujui;
            $penilaian = PenilaianBerkasPeminjaman::gabungPenilaian(
                $locked->penilaian_berkas,
                'selfie_selesai',
                PenilaianBerkasPeminjaman::STATUS_REVISI,
                $catatan,
                $petugas,
                null
            );

            $locked->update([
                'status' => $statusBaru,
                'selfie_selesai_berkas_id' => null,
                'penilaian_berkas' => $penilaian,
            ]);

            if ($berkasLamaId !== null) {
                app(BerkasService::class)->perbaruiMetadataBerkas((int) $berkasLamaId, [
                    'peminjaman_jenis' => 'ruangan',
                    'peminjaman_id' => (int) $locked->id,
                    'slot' => 'selfie_selesai',
                    BerkasService::META_PERNAH_DIAJUKAN => true,
                ], aktif: false);
            }

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: $statusBaru->value,
                pelaku: $petugas,
                catatan: "Swafoto selesai penggunaan ditolak petugas: {$catatan}"
            );

            AuditLog::catat(
                'tolak_swafoto_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'tahap' => 'selesai',
                    'catatan' => $catatan,
                    'berkas_lama_id' => $berkasLamaId,
                ],
                $petugas
            );

            if ($locked->user) {
                $locked->user->notify(new PeminjamanDitolak(
                    $locked,
                    $catatan,
                    'Swafoto Ruangan Perlu Diperbaiki',
                    "Swafoto selesai penggunaan untuk {$locked->nomor_peminjaman} ditolak petugas. Silakan unggah ulang foto sesuai catatan: {$catatan}"
                ));
            }

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($locked));

            return $locked;
        });
    }

    /**
     * Verifikasi fisik penyelesaian peminjaman ruangan oleh Admin atau Kepala Lab.
     * Transisi: MenungguVerifikasiSelesai -> Selesai.
     */
    public function verifikasiSelesai(PeminjamanRuangan $peminjaman, User $petugas, ?string $catatan = null): PeminjamanRuangan
    {
        return DB::transaction(function () use ($peminjaman, $petugas, $catatan) {
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            if (! in_array($locked->status, [
                StatusPeminjamanRuangan::MenungguVerifikasiSelesai,
                StatusPeminjamanRuangan::Disetujui,
                StatusPeminjamanRuangan::Digunakan,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman ruangan belum siap untuk diverifikasi selesai.',
                ]);
            }

            $statusLama = $locked->status->value;
            $penilaianSesuai = PenilaianBerkasPeminjaman::tandaiSemuaSesuai($locked, $petugas);

            $locked->update([
                'status' => StatusPeminjamanRuangan::Selesai,
                'catatan_admin' => $catatan ?: $locked->catatan_admin,
                'penilaian_berkas' => $penilaianSesuai,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::Selesai->value,
                pelaku: $petugas,
                catatan: 'Peminjaman ruangan diverifikasi selesai oleh petugas: '.($catatan ?: 'Fasilitas dalam kondisi baik.')
            );

            AuditLog::catat(
                'verifikasi_selesai_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'catatan' => $catatan,
                ],
                $petugas
            );

            DB::afterCommit(function () use ($locked): void {
                $this->tandaiNotifikasiVerifikatorDibaca($locked);
                $this->bersihkanLencanaTerkait($locked);
            });

            return $locked;
        });
    }

    /**
     * Periksa apakah pengguna berwenang menyetujui / mengajukan jadwal di luar batas jam 18.00 WITA.
     */
    public function userBolehOverrideBatasJam(User $user): bool
    {
        if ($user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas, PeranKode::Dekan])) {
            return true;
        }

        return $user->punyaPeran(PeranKode::Dosen) && $user->apakahKepalaLabAktif();
    }

    /**
     * Bersihkan cache lencana sidebar untuk staf administrasi, pemohon, dan Kepala Lab terkait.
     */
    public function bersihkanLencanaTerkait(PeminjamanRuangan $peminjaman): void
    {
        LencanaMenu::bersihkanStafAdministrasi();

        $pemohon = $peminjaman->relationLoaded('user')
            ? $peminjaman->user
            : ($peminjaman->user_id ? User::find($peminjaman->user_id) : null);

        if ($pemohon instanceof User) {
            LencanaMenu::bersihkanUntukUser($pemohon);
        }

        $peminjaman->loadMissing(['details.ruangan.prodis', 'ruangan.prodis']);
        $prodiIds = $peminjaman->details
            ->flatMap(fn ($d) => $d->ruangan?->prodis?->pluck('id') ?? collect())
            ->merge($peminjaman->ruangan?->prodis?->pluck('id') ?? collect())
            ->unique()
            ->filter()
            ->values()
            ->all();

        if ($prodiIds !== []) {
            $kalabIds = User::query()
                ->whereHas('jabatanAktif', fn ($q) => $q->where('jenis', JenisJabatan::KepalaLab->value)->whereIn('prodi_id', $prodiIds))
                ->pluck('id');

            foreach ($kalabIds as $kalabId) {
                LencanaMenu::bersihkanDosen((int) $kalabId);
            }
        }
    }

    /**
     * Tandai notifikasi aksi tertunda verifikator untuk peminjaman ruangan ini sebagai dibaca setelah selesai.
     */
    public function tandaiNotifikasiVerifikatorDibaca(PeminjamanRuangan $peminjaman): void
    {
        DB::table('notifications')
            ->whereNull('read_at')
            ->where('type', PeminjamanPerluAksiVerifikator::class)
            ->where('data->jenis', 'ruangan')
            ->where('data->peminjaman_id', (int) $peminjaman->id)
            ->update(['read_at' => now()]);
    }

    /**
     * Tandai metadata berkas slot peminjaman ruangan dan pangkas riwayat slot
     * agar maksimal menyisakan 2 berkas unik (berkas tepat sebelumnya + terbaru).
     *
     * @param  list<int>  $berkasTambahanIds
     */
    protected function sinkronkanDuaBerkasSlot(
        int $peminjamanId,
        string $slot,
        int $berkasBaruId,
        ?int $berkasSebelumnyaId = null,
        array $berkasTambahanIds = [],
        bool $tandaiBaruPernahDiajukan = true,
    ): void {
        $berkasService = app(BerkasService::class);
        $metaDasar = [
            'peminjaman_jenis' => 'ruangan',
            'peminjaman_id' => $peminjamanId,
            'slot' => $slot,
        ];

        $berkasSebelumnya = $berkasSebelumnyaId !== null
            ? $berkasService->perbaruiMetadataBerkas(
                $berkasSebelumnyaId,
                array_merge($metaDasar, [BerkasService::META_PERNAH_DIAJUKAN => true]),
                aktif: false
            )
            : null;

        $versiBaru = $berkasSebelumnya instanceof Berkas
            ? ((int) $berkasSebelumnya->versi) + 1
            : 1;

        $berkasService->perbaruiMetadataBerkas(
            $berkasBaruId,
            array_merge($metaDasar, [BerkasService::META_PERNAH_DIAJUKAN => $tandaiBaruPernahDiajukan]),
            aktif: true,
            versi: $versiBaru
        );

        $idsTambahan = array_values(array_unique(array_filter(array_merge(
            $berkasTambahanIds,
            [$berkasBaruId, $berkasSebelumnyaId]
        ))));

        $kandidat = Berkas::query()
            ->where(function ($query) use ($peminjamanId, $slot, $idsTambahan): void {
                $query->where(function ($sub) use ($peminjamanId, $slot): void {
                    $sub->where('metadata->peminjaman_jenis', 'ruangan')
                        ->where('metadata->peminjaman_id', $peminjamanId)
                        ->where('metadata->slot', $slot);
                });

                if ($idsTambahan !== []) {
                    $query->orWhereIn('id', $idsTambahan);
                }
            })
            ->get();

        $berkasService->pangkasKeMaksimalDuaBerkas(
            kandidat: $kandidat,
            berkasAktifId: $berkasBaruId,
            berkasSebelumnyaId: $berkasSebelumnyaId,
        );
    }
}
