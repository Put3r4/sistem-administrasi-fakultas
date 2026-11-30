<?php

namespace App\Services;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusPeminjamanInventaris;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Inventaris;
use App\Models\PeminjamanInventaris;
use App\Models\RiwayatPeminjaman;
use App\Models\User;
use App\Notifications\PeminjamanDikembalikan;
use App\Notifications\PeminjamanDiputuskanAdmin;
use App\Notifications\PeminjamanDiserahkan;
use App\Notifications\PeminjamanDisetujui;
use App\Notifications\PeminjamanDitolak;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanInventarisService
{
    public function __construct(
        protected PenerbitanService $penerbitanService
    ) {}

    /**
     * Alokasi nomor tiket peminjaman inventaris no-gap: PINJAM-B-YYYYMM-XXXX
     */
    public function alokasiNomorPeminjaman(): string
    {
        return app(PenomoranService::class)->alokasiNomorTiketPeminjaman('inventaris');
    }

    /**
     * Ajukan permohonan peminjaman barang inventaris beserta detail kuantitas.
     *
     * @param  array<int, array{inventaris_id: int, jumlah: int, kondisi_awal?: string}>  $items
     *
     * @throws ValidationException
     */
    public function ajukan(User $pemohon, array $data, array $items): PeminjamanInventaris
    {
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'Minimal satu barang inventaris harus dipilih untuk dipinjam.',
            ]);
        }

        $tglPinjam = Carbon::parse($data['tanggal_pinjam'])->toDateString();
        $tglKembali = Carbon::parse($data['rencana_kembali'])->toDateString();

        if (Carbon::parse($tglKembali)->lessThan(Carbon::parse($tglPinjam))) {
            throw ValidationException::withMessages([
                'rencana_kembali' => 'Tanggal rencana pengembalian tidak boleh mendahului tanggal pinjam.',
            ]);
        }

        $selisihHari = Carbon::parse($tglPinjam)->diffInDays(Carbon::parse($tglKembali));
        if ($selisihHari > 7) {
            throw ValidationException::withMessages([
                'rencana_kembali' => 'Rentang waktu peminjaman inventaris maksimal adalah 7 hari kalender (1 minggu).',
            ]);
        }

        // Validasi surat pengantar jika mengatasnamakan Ormawa
        if (! empty($data['nama_organisasi']) && empty($data['surat_pengantar_berkas_id'])) {
            throw ValidationException::withMessages([
                'surat_pengantar' => 'Permohonan atas nama Ormawa / Organisasi wajib melampirkan berkas surat pengantar kegiatan.',
            ]);
        }

        return DB::transaction(function () use ($pemohon, $data, $items, $tglPinjam, $tglKembali) {
            // Validasi ketersediaan stok
            foreach ($items as $item) {
                $inv = Inventaris::lockForUpdate()->findOrFail($item['inventaris_id']);
                $jumlah = max(1, (int) $item['jumlah']);

                if (! $inv->aktif) {
                    throw ValidationException::withMessages([
                        'items' => "Barang '{$inv->nama}' sedang dinonaktifkan.",
                    ]);
                }

                if ($inv->tersedia < $jumlah) {
                    throw ValidationException::withMessages([
                        'items' => "Stok barang '{$inv->nama}' tidak mencukupi (Tersedia: {$inv->tersedia}, Diminta: {$jumlah}).",
                    ]);
                }
            }

            $nomorPeminjaman = $this->alokasiNomorPeminjaman();

            $peminjaman = PeminjamanInventaris::create([
                'nomor_peminjaman' => $nomorPeminjaman,
                'user_id' => $pemohon->id,
                'tanggal_pinjam' => $tglPinjam,
                'rencana_kembali' => $tglKembali,
                'keperluan' => $data['keperluan'],
                'nama_organisasi' => $data['nama_organisasi'] ?? null,
                'surat_pengantar_berkas_id' => $data['surat_pengantar_berkas_id'] ?? null,
                'status' => StatusPeminjamanInventaris::Diajukan,
            ]);

            foreach ($items as $item) {
                DetailPeminjamanInventaris::create([
                    'peminjaman_id' => $peminjaman->id,
                    'inventaris_id' => $item['inventaris_id'],
                    'jumlah_pinjam' => max(1, (int) $item['jumlah']),
                    'kondisi_awal' => $item['kondisi_awal'] ?? 'Baik, siap pakai',
                ]);
            }

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $peminjaman->id,
                dari: null,
                ke: StatusPeminjamanInventaris::Diajukan->value,
                pelaku: $pemohon,
                catatan: 'Permohonan peminjaman inventaris diajukan.'
            );

            AuditLog::catat(
                'ajukan_peminjaman_inventaris',
                'peminjaman_inventaris',
                (string) $peminjaman->id,
                [
                    'nomor_peminjaman' => $nomorPeminjaman,
                    'total_item' => count($items),
                    'tanggal_pinjam' => $tglPinjam,
                    'rencana_kembali' => $tglKembali,
                ],
                $pemohon
            );

            return $peminjaman;
        });
    }

    /**
     * Setujui peminjaman dan alokasikan pengurangan stok tersedia secara atomik.
     *
     * @throws ValidationException
     */
    public function setujui(PeminjamanInventaris $peminjaman, User $petugas): PeminjamanInventaris
    {
        return DB::transaction(function () use ($peminjaman, $petugas) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            // Mencegah keputusan ganda (race condition)
            if ($locked->status !== StatusPeminjamanInventaris::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan peminjaman inventaris ini sudah diproses sebelumnya.',
                ]);
            }

            $locked->load('details.inventaris.ruangan.prodis');

            // Kunci semua inventaris yang terlibat dengan urutan id untuk menghindari deadlock
            $inventarisIds = $locked->details->pluck('inventaris_id')->unique()->sort()->values();
            $lockedInventaris = Inventaris::whereIn('id', $inventarisIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Periksa ulang ketersediaan stok aktual secara atomik sebelum melakukan pengurangan
            foreach ($locked->details as $detail) {
                $inv = $lockedInventaris->get($detail->inventaris_id);
                $stokTersedia = $inv?->tersedia ?? 0;
                $namaBarang = $inv?->nama ?? "Barang ID {$detail->inventaris_id}";

                if (! $inv || $stokTersedia < $detail->jumlah_pinjam) {
                    throw ValidationException::withMessages([
                        'stok' => "Stok barang '{$namaBarang}' tidak mencukupi saat hendak disetujui (Tersedia: {$stokTersedia}, Diminta: {$detail->jumlah_pinjam}).",
                    ]);
                }
            }

            // Kurangi stok tersedia secara atomik
            foreach ($locked->details as $detail) {
                $inv = $lockedInventaris->get($detail->inventaris_id);
                $inv->decrement('tersedia', $detail->jumlah_pinjam);
            }

            $statusAwal = $locked->status->value;

            // Terbitkan Lembar Disposisi PDF ber-QR secara atomik di dalam transaksi
            $dokumen = $this->penerbitanService->terbitkanDisposisiInventaris($locked, $petugas);

            $locked->update([
                'status' => StatusPeminjamanInventaris::Disetujui,
                'dokumen_id' => $dokumen->id,
                'disetujui_oleh' => $petugas->id,
                'disetujui_pada' => now(),
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $statusAwal,
                ke: StatusPeminjamanInventaris::Disetujui->value,
                pelaku: $petugas,
                catatan: 'Permohonan peminjaman inventaris disetujui dan stok dialokasikan.'
            );

            AuditLog::catat(
                'setujui_peminjaman_inventaris',
                'peminjaman_inventaris',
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
                $prodiIds = $locked->details->flatMap(function ($d) {
                    return $d->inventaris?->ruangan?->prodis->pluck('id') ?? collect();
                })->unique()->filter()->values()->toArray();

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
     * Tolak peminjaman inventaris dengan alasan definitif.
     *
     * @throws ValidationException
     */
    public function tolak(PeminjamanInventaris $peminjaman, User $petugas, string $alasan): PeminjamanInventaris
    {
        if (trim($alasan) === '') {
            throw ValidationException::withMessages([
                'alasan_penolakan' => 'Alasan penolakan peminjaman wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($peminjaman, $petugas, $alasan) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            // Mencegah keputusan ganda (race condition)
            if ($locked->status !== StatusPeminjamanInventaris::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan peminjaman inventaris ini sudah diproses sebelumnya.',
                ]);
            }

            $statusLama = $locked->status->value;

            $locked->update([
                'status' => StatusPeminjamanInventaris::Ditolak,
                'disetujui_oleh' => $petugas->id,
                'alasan_penolakan' => $alasan,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanInventaris::Ditolak->value,
                pelaku: $petugas,
                catatan: $alasan
            );

            AuditLog::catat(
                'tolak_peminjaman_inventaris',
                'peminjaman_inventaris',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'alasan' => $alasan,
                ],
                $petugas
            );

            // Notifikasi ke pemohon
            if ($locked->user) {
                $locked->user->notify(new PeminjamanDitolak($locked, $alasan));
            }

            // Jika diputuskan oleh Admin pada fasilitas laboratorium, teruskan ke Kepala Lab terkait
            if ($petugas->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
                $prodiIds = $locked->details->flatMap(function ($d) {
                    return $d->inventaris?->ruangan?->prodis->pluck('id') ?? collect();
                })->unique()->filter()->values()->toArray();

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
     * Batalkan peminjaman inventaris oleh pemohon sendiri (hanya selama status Diajukan).
     *
     * @throws ValidationException
     */
    public function batalkan(PeminjamanInventaris $peminjaman, User $pemohon, ?string $alasan = null): PeminjamanInventaris
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $alasan) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            if ($locked->status !== StatusPeminjamanInventaris::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman inventaris hanya dapat dibatalkan saat status masih Diajukan.',
                ]);
            }

            $statusLama = $locked->status->value;

            $locked->update([
                'status' => StatusPeminjamanInventaris::Dibatalkan,
                'alasan_penolakan' => $alasan ?? 'Dibatalkan oleh pemohon.',
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanInventaris::Dibatalkan->value,
                pelaku: $pemohon,
                catatan: $alasan ?? 'Dibatalkan oleh pemohon.'
            );

            AuditLog::catat(
                'batalkan_peminjaman_inventaris',
                'peminjaman_inventaris',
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
     * Catat serah terima fisik barang kepada peminjam.
     *
     * @param  array<int, string>  $kondisiAwalPerItem
     *
     * @throws ValidationException
     */
    public function serahTerima(
        PeminjamanInventaris $peminjaman,
        User $petugas,
        ?string $catatan = null,
        array $kondisiAwalPerItem = []
    ): PeminjamanInventaris {
        return DB::transaction(function () use ($peminjaman, $petugas, $catatan, $kondisiAwalPerItem) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            if ($locked->status !== StatusPeminjamanInventaris::Disetujui) {
                throw ValidationException::withMessages([
                    'status' => 'Serah terima hanya dapat dilakukan untuk peminjaman yang berstatus Disetujui.',
                ]);
            }

            $statusLama = $locked->status->value;

            $locked->update([
                'status' => StatusPeminjamanInventaris::Dipinjam,
                'petugas_serah_terima_id' => $petugas->id,
                'diserahkan_pada' => now(),
                'catatan_serah_terima' => $catatan ?? 'Barang telah diserahterimakan dalam kondisi lengkap.',
            ]);

            if (! empty($kondisiAwalPerItem)) {
                foreach ($locked->details as $detail) {
                    if (isset($kondisiAwalPerItem[$detail->id])) {
                        $detail->update([
                            'kondisi_awal' => $kondisiAwalPerItem[$detail->id],
                        ]);
                    }
                }
            }

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanInventaris::Dipinjam->value,
                pelaku: $petugas,
                catatan: $catatan ?? 'Barang telah diserahterimakan dalam kondisi lengkap.'
            );

            AuditLog::catat(
                'serah_terima_inventaris',
                'peminjaman_inventaris',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'petugas' => $petugas->nama,
                ],
                $petugas
            );

            // Notifikasi ke pemohon
            if ($locked->user) {
                $locked->user->notify(new PeminjamanDiserahkan($locked));
            }

            return $locked;
        });
    }

    /**
     * Konfirmasi pengembalian barang, catat kondisi akhir, dan pulihkan stok yang layak kembali.
     *
     * @param  array<int, array{detail_id: int, layak: int, rusak: int, hilang: int, catatan?: string}>  $laporanKembali
     *
     * @throws ValidationException
     */
    public function prosesPengembalian(
        PeminjamanInventaris $peminjaman,
        User $petugas,
        array $laporanKembali,
        ?string $catatanUmum = null
    ): PeminjamanInventaris {
        return DB::transaction(function () use ($peminjaman, $petugas, $laporanKembali, $catatanUmum) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            if (! in_array($locked->status, [StatusPeminjamanInventaris::Dipinjam, StatusPeminjamanInventaris::Terlambat], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengembalian hanya dapat diproses untuk peminjaman yang berstatus Dipinjam atau Terlambat.',
                ]);
            }

            $locked->load('details.inventaris');
            $adaCatatanKekurangan = false;
            $ringkasanCatatan = [];

            $laporanMap = collect($laporanKembali)->keyBy('detail_id');

            foreach ($locked->details as $detail) {
                $laporan = $laporanMap->get($detail->id);
                $layak = $laporan !== null ? (int) ($laporan['layak'] ?? 0) : $detail->jumlah_pinjam;
                $rusak = $laporan !== null ? (int) ($laporan['rusak'] ?? 0) : 0;
                $hilang = $laporan !== null ? (int) ($laporan['hilang'] ?? 0) : 0;

                // VALIDASI: jumlah layak, rusak, dan hilang harus sama dengan jumlah pinjam
                $totalLapor = $layak + $rusak + $hilang;
                if ($totalLapor !== $detail->jumlah_pinjam) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah barang layak ({$layak}), rusak ({$rusak}), dan hilang ({$hilang}) harus berjumlah sama dengan yang dipinjam ({$detail->jumlah_pinjam}) untuk barang {$detail->inventaris?->nama}.",
                    ]);
                }

                if ($rusak > 0 || $hilang > 0) {
                    $adaCatatanKekurangan = true;
                    $ringkasanCatatan[] = "{$detail->inventaris?->nama}: Rusak {$rusak}, Hilang {$hilang}";

                    // Catatan kondisi akhir wajib jika ada rusak atau hilang
                    $catatanKondisi = trim($laporan['catatan'] ?? $catatanUmum ?? '');
                    if ($catatanKondisi === '') {
                        throw ValidationException::withMessages([
                            'catatan' => "Catatan kondisi akhir wajib diisi karena terdapat barang rusak atau hilang pada {$detail->inventaris?->nama}.",
                        ]);
                    }
                }

                $kondisiAkhir = $laporan['catatan'] ?? ($rusak > 0 || $hilang > 0 ? "Rusak: {$rusak}, Hilang: {$hilang}" : 'Kembali baik & lengkap');

                $detail->update([
                    'jumlah_kembali_layak' => $layak,
                    'jumlah_rusak' => $rusak,
                    'jumlah_hilang' => $hilang,
                    'kondisi_akhir' => $kondisiAkhir,
                ]);
            }

            // Kunci semua inventaris yang terlibat dengan urutan id untuk menghindari deadlock saat pemulihan stok
            $inventarisIds = $locked->details->pluck('inventaris_id')->unique()->sort()->values();
            $lockedInventaris = Inventaris::whereIn('id', $inventarisIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($locked->details as $detail) {
                $laporan = $laporanMap->get($detail->id);
                $layak = $laporan !== null ? (int) ($laporan['layak'] ?? 0) : $detail->jumlah_pinjam;

                // Hanya barang yang layak yang dikembalikan ke stok tersedia
                if ($layak > 0) {
                    $inv = $lockedInventaris->get($detail->inventaris_id);
                    $inv?->increment('tersedia', $layak);
                }
            }

            $statusAkhir = $adaCatatanKekurangan
                ? StatusPeminjamanInventaris::SelesaiCatatan
                : StatusPeminjamanInventaris::Selesai;

            $statusLama = $locked->status->value;

            $ringkasanStr = implode('; ', $ringkasanCatatan);
            $catatanFinal = $catatanUmum ?: ($adaCatatanKekurangan ? "Selesai dengan catatan: {$ringkasanStr}" : 'Pengembalian selesai lengkap dan layak.');

            $locked->update([
                'status' => $statusAkhir,
                'tanggal_realisasi_kembali' => now(),
                'petugas_pengembalian_id' => $petugas->id,
                'catatan_pengembalian' => $catatanFinal,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: $statusAkhir->value,
                pelaku: $petugas,
                catatan: $catatanFinal
            );

            AuditLog::catat(
                'pengembalian_inventaris',
                'peminjaman_inventaris',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'status_akhir' => $statusAkhir->value,
                    'petugas' => $petugas->nama,
                ],
                $petugas
            );

            // Notifikasi ke pemohon
            if ($locked->user) {
                $locked->user->notify(new PeminjamanDikembalikan(
                    peminjaman: $locked,
                    adaCatatan: $adaCatatanKekurangan,
                    ringkasanCatatan: $adaCatatanKekurangan ? $ringkasanStr : null
                ));
            }

            return $locked;
        });
    }

    /**
     * Tandai peminjaman yang melewati tenggat tanggal rencana kembali sebagai 'Terlambat'.
     */
    public function periksaKeterlambatan(): int
    {
        $terlambatList = PeminjamanInventaris::where('status', StatusPeminjamanInventaris::Dipinjam->value)
            ->whereDate('rencana_kembali', '<', now()->toDateString())
            ->get();

        $count = 0;
        foreach ($terlambatList as $item) {
            $item->update([
                'status' => StatusPeminjamanInventaris::Terlambat,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $item->id,
                dari: StatusPeminjamanInventaris::Dipinjam->value,
                ke: StatusPeminjamanInventaris::Terlambat->value,
                pelaku: null,
                catatan: 'Otomatis ditandai terlambat oleh sistem scheduler.'
            );

            $count++;
        }

        return $count;
    }

    /**
     * Unggah selfie serah terima saat mulai mengambil barang inventaris.
     */
    public function unggahSelfieMulai(PeminjamanInventaris $peminjaman, User $pemohon, Berkas $selfieBerkas): PeminjamanInventaris
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $selfieBerkas) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            $locked->update([
                'selfie_mulai_berkas_id' => $selfieBerkas->id,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $locked->status instanceof StatusPeminjamanInventaris ? $locked->status->value : $locked->status,
                ke: $locked->status instanceof StatusPeminjamanInventaris ? $locked->status->value : $locked->status,
                pelaku: $pemohon,
                catatan: 'Foto selfie serah terima fasilitas inventaris telah diunggah.'
            );

            AuditLog::catat(
                'selfie_mulai_peminjaman_inventaris',
                'peminjaman_inventaris',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'selfie_berkas_id' => $selfieBerkas->id,
                ],
                $pemohon
            );

            return $locked;
        });
    }

    /**
     * Unggah selfie pengembalian saat mengembalikan barang inventaris.
     */
    public function unggahSelfieKembali(PeminjamanInventaris $peminjaman, User $pemohon, Berkas $selfieBerkas): PeminjamanInventaris
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $selfieBerkas) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            $locked->update([
                'selfie_selesai_berkas_id' => $selfieBerkas->id,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $locked->status instanceof StatusPeminjamanInventaris ? $locked->status->value : $locked->status,
                ke: $locked->status instanceof StatusPeminjamanInventaris ? $locked->status->value : $locked->status,
                pelaku: $pemohon,
                catatan: 'Foto selfie pengembalian fasilitas inventaris telah diunggah.'
            );

            AuditLog::catat(
                'selfie_selesai_peminjaman_inventaris',
                'peminjaman_inventaris',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'selfie_berkas_id' => $selfieBerkas->id,
                ],
                $pemohon
            );

            return $locked;
        });
    }
}
