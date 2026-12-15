<?php

namespace App\Services;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanRuangan;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\PeminjamanRuangan;
use App\Models\RiwayatPeminjaman;
use App\Models\Ruangan;
use App\Models\User;
use App\Notifications\PeminjamanDiputuskanAdmin;
use App\Notifications\PeminjamanDisetujui;
use App\Notifications\PeminjamanDitolak;
use App\Notifications\PeminjamanPerluAksiVerifikator;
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
     * Alokasi nomor tiket peminjaman ruangan no-gap: PINJAM-R-YYYYMM-XXXX
     */
    public function alokasiNomorPeminjaman(): string
    {
        return app(PenomoranService::class)->alokasiNomorTiketPeminjaman('ruangan');
    }

    /**
     * Periksa apakah terjadi irisan jadwal (bentrok) pada ruangan dan tanggal tertentu.
     * Menggunakan rumus irisan interval: (Mulai_Baru < Selesai_Terdaftar) AND (Selesai_Baru > Mulai_Terdaftar).
     */
    public function cekBentrok(
        int $ruanganId,
        string $tanggal,
        string $jamMulai,
        string $jamSelesai,
        ?int $abaikanId = null
    ): bool {
        return PeminjamanRuangan::where('ruangan_id', $ruanganId)
            ->whereDate('tanggal_pinjam', $tanggal)
            ->whereIn('status', [
                StatusPeminjamanRuangan::Diajukan->value,
                StatusPeminjamanRuangan::Disetujui->value,
            ])
            ->when($abaikanId !== null, fn ($q) => $q->where('id', '!=', $abaikanId))
            ->where(function ($query) use ($jamMulai, $jamSelesai) {
                $query->where('jam_mulai', '<', $jamSelesai)
                    ->where('jam_selesai', '>', $jamMulai);
            })
            ->exists();
    }

    /**
     * Dapatkan daftar jadwal peminjaman yang aktif pada ruangan dan tanggal tertentu.
     *
     * @return Collection<int, PeminjamanRuangan>
     */
    public function jadwalTerisi(int $ruanganId, string $tanggal): Collection
    {
        return PeminjamanRuangan::with('user')
            ->where('ruangan_id', $ruanganId)
            ->whereDate('tanggal_pinjam', $tanggal)
            ->whereIn('status', [
                StatusPeminjamanRuangan::Diajukan->value,
                StatusPeminjamanRuangan::Disetujui->value,
            ])
            ->orderBy('jam_mulai')
            ->get();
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

        $blokTerisi = $terisi->map(function (PeminjamanRuangan $item) use ($isStaf, $viewer, $modePublik) {
            $isOwner = $viewer && $viewer->id === $item->user_id;
            $bisaLihatLengkap = $isStaf || $isOwner;

            if ($modePublik) {
                return [
                    'id' => $item->id,
                    'jam_mulai' => substr($item->jam_mulai, 0, 5),
                    'jam_selesai' => substr($item->jam_selesai, 0, 5),
                    'status' => 'Terisi',
                ];
            }

            return [
                'id' => $item->id,
                'jam_mulai' => substr($item->jam_mulai, 0, 5),
                'jam_selesai' => substr($item->jam_selesai, 0, 5),
                'status' => $item->status instanceof StatusPeminjamanRuangan ? $item->status->label() : ucfirst($item->status),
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

        $carbonBulan = Carbon::createFromFormat('Y-m', $tahunBulan)->startOfMonth();
        $daysInMonth = $carbonBulan->daysInMonth;

        $peminjamanBulan = PeminjamanRuangan::with('user')
            ->where('ruangan_id', $ruangan->id)
            ->whereYear('tanggal_pinjam', $carbonBulan->year)
            ->whereMonth('tanggal_pinjam', $carbonBulan->month)
            ->whereIn('status', [
                StatusPeminjamanRuangan::Diajukan->value,
                StatusPeminjamanRuangan::Disetujui->value,
            ])
            ->orderBy('tanggal_pinjam')
            ->orderBy('jam_mulai')
            ->get();

        $byDate = $peminjamanBulan->groupBy(fn ($item) => Carbon::parse($item->tanggal_pinjam)->toDateString());

        $hari = [];
        $jamBuka = config('frs.sarpras.jam_buka', '08:00');
        $jamTutup = config('frs.sarpras.jam_tutup', '17:00');
        $menitOperasional = Carbon::parse($jamBuka)->diffInMinutes(Carbon::parse($jamTutup)); // 540 menit (9 jam)

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $tglStr = sprintf('%04d-%02d-%02d', $carbonBulan->year, $carbonBulan->month, $d);
            $itemsHari = $byDate->get($tglStr, collect());

            $totalMenitTerisi = $itemsHari->sum(fn ($i) => (int) $i->durasi_menit);

            if ($itemsHari->isEmpty()) {
                $statusHari = 'kosong';
            } elseif ($totalMenitTerisi >= $menitOperasional) {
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

            if ($modePublik) {
                return [
                    'id' => $item->id,
                    'tanggal' => Carbon::parse($item->tanggal_pinjam)->toDateString(),
                    'jam_mulai' => substr($item->jam_mulai, 0, 5),
                    'jam_selesai' => substr($item->jam_selesai, 0, 5),
                    'status' => 'Terisi',
                ];
            }

            return [
                'id' => $item->id,
                'tanggal' => Carbon::parse($item->tanggal_pinjam)->toDateString(),
                'jam_mulai' => substr($item->jam_mulai, 0, 5),
                'jam_selesai' => substr($item->jam_selesai, 0, 5),
                'status' => $item->status instanceof StatusPeminjamanRuangan ? $item->status->label() : ucfirst($item->status),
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
     * Ajukan permohonan peminjaman ruangan dengan validasi durasi (maks 4 jam / 240 menit),
     * jam operasional, anti tanggal lampau, dan anti-bentrok secara atomik (dengan row lock).
     *
     * @throws ValidationException
     */
    public function ajukan(User $pemohon, array $data): PeminjamanRuangan
    {
        $jamBuka = config('frs.sarpras.jam_buka', '08:00');
        $jamTutup = config('frs.sarpras.jam_tutup', '17:00');
        $durasiMax = (int) config('frs.sarpras.durasi_maksimal_menit', 240);
        $durasiMin = (int) config('frs.sarpras.durasi_minimal_menit', 30);

        $tanggal = Carbon::parse($data['tanggal_pinjam'])->toDateString();

        // 1. Validasi tanggal masa lampau
        $tglObj = Carbon::parse($tanggal)->startOfDay();
        $today = now('Asia/Makassar')->startOfDay();
        if ($tglObj->lt($today)) {
            throw ValidationException::withMessages([
                'tanggal_pinjam' => 'Tanggal peminjaman ruangan tidak boleh di masa lampau.',
            ]);
        }

        // 2. Hitung durasi dan jam selesai
        $mulaiObj = Carbon::parse($data['jam_mulai']);
        $jamMulai = $mulaiObj->format('H:i:s');

        if (! empty($data['jam_selesai'])) {
            $selesaiObj = Carbon::parse($data['jam_selesai']);
            $jamSelesai = $selesaiObj->format('H:i:s');

            if ($selesaiObj->lessThanOrEqualTo($mulaiObj)) {
                throw ValidationException::withMessages([
                    'jam_selesai' => 'Jam selesai harus lebih akhir dari jam mulai.',
                ]);
            }

            $durasiMenit = $mulaiObj->diffInMinutes($selesaiObj);
        } else {
            $durasiMenit = min((int) ($data['durasi_menit'] ?? 120), $durasiMax);
            $selesaiObj = (clone $mulaiObj)->addMinutes($durasiMenit);
            $jamSelesai = $selesaiObj->format('H:i:s');
        }

        // 3. Batas durasi minimal dan maksimal
        if ($durasiMenit < $durasiMin) {
            throw ValidationException::withMessages([
                'durasi_menit' => "Durasi peminjaman ruangan minimal adalah {$durasiMin} menit.",
            ]);
        }

        if ($durasiMenit > $durasiMax) {
            throw ValidationException::withMessages([
                'durasi_menit' => "Batas maksimal durasi peminjaman ruangan adalah 4 jam ({$durasiMax} menit).",
            ]);
        }

        // 4. Validasi jam operasional (08.00 - 17.00 WITA)
        $jamBukaFormat = Carbon::parse($jamBuka)->format('H:i:s');
        $jamTutupFormat = Carbon::parse($jamTutup)->format('H:i:s');

        if ($jamMulai < $jamBukaFormat || $jamSelesai > $jamTutupFormat) {
            throw ValidationException::withMessages([
                'jam_mulai' => "Waktu peminjaman harus berada dalam jam operasional ({$jamBuka} - {$jamTutup} WITA).",
            ]);
        }

        // 5. Validasi surat pengantar jika mengatasnamakan Ormawa
        if (! empty($data['nama_organisasi']) && empty($data['surat_pengantar_berkas_id'])) {
            throw ValidationException::withMessages([
                'surat_pengantar' => 'Permohonan atas nama Ormawa / Organisasi wajib melampirkan berkas surat pengantar kegiatan.',
            ]);
        }

        // 6. Transaksi atomik dengan penguncian baris ruangan (lockForUpdate)
        return DB::transaction(function () use ($pemohon, $data, $tanggal, $jamMulai, $jamSelesai, $durasiMenit) {
            $ruangan = Ruangan::lockForUpdate()->findOrFail($data['ruangan_id']);

            if (! $ruangan->aktif) {
                throw ValidationException::withMessages([
                    'ruangan_id' => 'Ruangan yang dipilih sedang tidak aktif atau dalam pemeliharaan.',
                ]);
            }

            if ($this->cekBentrok($ruangan->id, $tanggal, $jamMulai, $jamSelesai)) {
                throw ValidationException::withMessages([
                    'jam_mulai' => "Ruangan {$ruangan->nama} sudah terpesan pada rentang waktu tersebut ({$jamMulai} - {$jamSelesai} WITA). Silakan pilih slot jam lain.",
                ]);
            }

            $nomorPeminjaman = $this->alokasiNomorPeminjaman();
            $asetTerlampir = $ruangan->fasilitas()
                ->where('jumlah', '>', 0)
                ->orderBy('nama')
                ->get(['nama', 'jumlah', 'kondisi', 'keterangan'])
                ->map(fn ($f) => [
                    'nama' => $f->nama,
                    'jumlah' => $f->jumlah,
                    'kondisi' => $f->kondisi,
                    'keterangan' => $f->keterangan,
                ])
                ->values()
                ->all();

            $peminjaman = PeminjamanRuangan::create([
                'nomor_peminjaman' => $nomorPeminjaman,
                'user_id' => $pemohon->id,
                'ruangan_id' => $ruangan->id,
                'tanggal_pinjam' => $tanggal,
                'jam_mulai' => $jamMulai,
                'jam_selesai' => $jamSelesai,
                'durasi_menit' => $durasiMenit,
                'keperluan' => $data['keperluan'],
                'nama_organisasi' => $data['nama_organisasi'] ?? null,
                'surat_pengantar_berkas_id' => $data['surat_pengantar_berkas_id'] ?? null,
                'jumlah_peserta' => $data['jumlah_peserta'] ?? null,
                'status' => StatusPeminjamanRuangan::Diajukan,
                'catatan_admin' => $data['catatan_admin'] ?? null,
                'aset_terlampir' => $asetTerlampir,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $peminjaman->id,
                dari: null,
                ke: StatusPeminjamanRuangan::Diajukan->value,
                pelaku: $pemohon,
                catatan: 'Permohonan peminjaman ruangan diajukan.'
            );

            AuditLog::catat(
                'ajukan_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $peminjaman->id,
                [
                    'nomor_peminjaman' => $nomorPeminjaman,
                    'ruangan' => $ruangan->nama,
                    'tanggal' => $tanggal,
                    'jam' => "{$jamMulai} - {$jamSelesai} WITA",
                ],
                $pemohon
            );

            return $peminjaman;
        });
    }

    /**
     * Setujui peminjaman ruangan oleh Admin Fakultas atau Kepala Lab dalam transaksi atomik.
     *
     * @throws ValidationException
     */
    public function setujui(PeminjamanRuangan $peminjaman, User $petugas, ?string $catatanAdmin = null): PeminjamanRuangan
    {
        return DB::transaction(function () use ($peminjaman, $petugas, $catatanAdmin) {
            /** @var PeminjamanRuangan $locked */
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            // Mencegah keputusan ganda (race condition)
            if ($locked->status !== StatusPeminjamanRuangan::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan peminjaman ini sudah diproses sebelumnya.',
                ]);
            }

            $penilaianSesuai = PenilaianBerkasPeminjaman::tandaiSemuaSesuai($locked, $petugas);
            $locked->penilaian_berkas = $penilaianSesuai;

            Ruangan::lockForUpdate()->findOrFail($locked->ruangan_id);

            // Validasi ulang bentrok sebelum menyetujui
            if ($this->cekBentrok(
                $locked->ruangan_id,
                $locked->tanggal_pinjam->toDateString(),
                $locked->jam_mulai,
                $locked->jam_selesai,
                $locked->id
            )) {
                throw ValidationException::withMessages([
                    'status' => 'Tidak dapat menyetujui: telah ada jadwal peminjaman lain yang disetujui pada waktu yang sama.',
                ]);
            }

            $statusLama = $locked->status instanceof StatusPeminjamanRuangan ? $locked->status->value : (string) $locked->status;

            // Terbitkan Lembar Disposisi PDF ber-QR secara atomik di dalam transaksi
            $dokumen = $this->penerbitanService->terbitkanDisposisiRuangan($locked, $petugas, $catatanAdmin);

            $locked->update([
                'status' => StatusPeminjamanRuangan::Disetujui,
                'dokumen_id' => $dokumen->id,
                'disetujui_oleh' => $petugas->id,
                'disetujui_pada' => now(),
                'catatan_admin' => $catatanAdmin ?? $locked->catatan_admin,
                'penilaian_berkas' => $penilaianSesuai,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::Disetujui->value,
                pelaku: $petugas,
                catatan: $catatanAdmin ?? 'Permohonan peminjaman ruangan disetujui.'
            );

            AuditLog::catat(
                'setujui_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'disetujui_oleh' => $petugas->nama,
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

        $penilaian = $status === 'batal'
            ? PenilaianBerkasPeminjaman::hapusPenilaianSlot($peminjaman->penilaian_berkas, $kunci)
            : PenilaianBerkasPeminjaman::gabungPenilaian(
                $peminjaman->penilaian_berkas,
                $kunci,
                $status,
                $catatan,
                $petugas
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
     * Kembalikan peminjaman ruangan ke pemohon untuk perbaikan berkas.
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

            $dataUpdate = [
                'status' => StatusPeminjamanRuangan::Diajukan,
                'alasan_penolakan' => null,
                'penilaian_berkas' => null,
            ];

            if ($suratPengantarBerkasId !== null) {
                $dataUpdate['surat_pengantar_berkas_id'] = $suratPengantarBerkasId;
            }

            $statusLama = $locked->status->value;
            $locked->update($dataUpdate);

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::Diajukan->value,
                pelaku: $pemohon,
                catatan: 'Pemohon mengirim ulang setelah perbaikan berkas.'
            );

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
     * Batalkan peminjaman ruangan oleh pemohon sendiri (hanya selama masih Diajukan).
     *
     * @throws ValidationException
     */
    public function batalkan(PeminjamanRuangan $peminjaman, User $pemohon, ?string $alasan = null): PeminjamanRuangan
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $alasan) {
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            if ($locked->status !== StatusPeminjamanRuangan::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman ruangan hanya dapat dibatalkan saat status masih Diajukan.',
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

            return $locked;
        });
    }

    /**
     * Mulai menggunakan ruangan dengan mengunggah foto selfie kamera real-time.
     * Transisi: Disetujui -> Digunakan.
     */
    public function mulaiGunakanRuangan(PeminjamanRuangan $peminjaman, User $pemohon, Berkas $selfieBerkas): PeminjamanRuangan
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $selfieBerkas) {
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            if ($locked->status !== StatusPeminjamanRuangan::Disetujui) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman ruangan harus berstatus Disetujui untuk mulai digunakan.',
                ]);
            }

            if ($locked->user_id !== $pemohon->id && ! $pemohon->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
                throw ValidationException::withMessages([
                    'pemohon' => 'Hanya pemohon yang bersangkutan yang dapat mengunggah selfie mulai penggunaan.',
                ]);
            }

            $statusLama = $locked->status->value;
            $locked->update([
                'status' => StatusPeminjamanRuangan::Digunakan,
                'selfie_mulai_berkas_id' => $selfieBerkas->id,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::Digunakan->value,
                pelaku: $pemohon,
                catatan: 'Foto selfie mulai penggunaan ruangan telah diunggah.'
            );

            AuditLog::catat(
                'selfie_mulai_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'selfie_berkas_id' => $selfieBerkas->id,
                ],
                $pemohon
            );

            DB::afterCommit(function () use ($locked) {
                NotifikasiPeminjaman::keVerifikator(
                    $locked->fresh() ?? $locked,
                    PeminjamanPerluAksiVerifikator::AKSI_MULAI_RUANGAN
                );
            });

            return $locked;
        });
    }

    /**
     * Selesai menggunakan ruangan dengan mengunggah foto selfie pengembalian/selesai.
     * Transisi: Digunakan -> MenungguVerifikasiSelesai.
     */
    public function selesaiGunakanRuangan(PeminjamanRuangan $peminjaman, User $pemohon, Berkas $selfieBerkas): PeminjamanRuangan
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $selfieBerkas) {
            $locked = PeminjamanRuangan::lockForUpdate()->findOrFail($peminjaman->id);

            if ($locked->status !== StatusPeminjamanRuangan::Digunakan) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman ruangan harus berstatus Digunakan untuk menyelesaikan pemakaian.',
                ]);
            }

            if ($locked->user_id !== $pemohon->id && ! $pemohon->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
                throw ValidationException::withMessages([
                    'pemohon' => 'Hanya pemohon yang bersangkutan yang dapat mengunggah selfie selesai penggunaan.',
                ]);
            }

            $statusLama = $locked->status->value;
            $locked->update([
                'status' => StatusPeminjamanRuangan::MenungguVerifikasiSelesai,
                'selfie_selesai_berkas_id' => $selfieBerkas->id,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'ruangan',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanRuangan::MenungguVerifikasiSelesai->value,
                pelaku: $pemohon,
                catatan: 'Foto selfie selesai penggunaan ruangan telah diunggah. Menunggu verifikasi fisik.'
            );

            AuditLog::catat(
                'selfie_selesai_peminjaman_ruangan',
                'peminjaman_ruangan',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'selfie_berkas_id' => $selfieBerkas->id,
                ],
                $pemohon
            );

            DB::afterCommit(function () use ($locked) {
                NotifikasiPeminjaman::keVerifikator(
                    $locked->fresh() ?? $locked,
                    PeminjamanPerluAksiVerifikator::AKSI_VERIFIKASI_SELESAI_RUANGAN
                );
            });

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

            if ($locked->status !== StatusPeminjamanRuangan::MenungguVerifikasiSelesai && $locked->status !== StatusPeminjamanRuangan::Digunakan) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman ruangan belum siap untuk diverifikasi selesai.',
                ]);
            }

            $statusLama = $locked->status->value;
            $locked->update([
                'status' => StatusPeminjamanRuangan::Selesai,
                'catatan_admin' => $catatan ?: $locked->catatan_admin,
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

            return $locked;
        });
    }
}
