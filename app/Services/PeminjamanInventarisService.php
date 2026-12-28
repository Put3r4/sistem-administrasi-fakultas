<?php

namespace App\Services;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\DetailPeminjamanInventaris;
use App\Models\Dokumen;
use App\Models\Inventaris;
use App\Models\KelengkapanInventaris;
use App\Models\KelengkapanPeminjamanInventaris;
use App\Models\Ormawa;
use App\Models\PeminjamanInventaris;
use App\Models\RiwayatPeminjaman;
use App\Models\User;
use App\Notifications\PeminjamanDibatalkan;
use App\Notifications\PeminjamanDikembalikan;
use App\Notifications\PeminjamanDiputuskanAdmin;
use App\Notifications\PeminjamanDiserahkan;
use App\Notifications\PeminjamanDisetujui;
use App\Notifications\PeminjamanDitolak;
use App\Notifications\PeminjamanPerluAksiVerifikator;
use App\Notifications\PeminjamanTerlambatPemohon;
use App\Notifications\PeminjamanTerlambatStaf;
use App\Support\LencanaMenu;
use App\Support\NotifikasiAdministrasi;
use App\Support\NotifikasiPeminjaman;
use App\Support\PenilaianBerkasPeminjaman;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeminjamanInventarisService
{
    public function __construct(
        protected PenerbitanService $penerbitanService
    ) {}

    /**
     * Alokasi nomor tiket peminjaman inventaris no-gap (reset per tahun kalender): PINJAM-B-YYYY-XXXX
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

            if (empty($data['selfie_mulai_berkas_id'])) {
                throw ValidationException::withMessages([
                    'foto_selfie' => 'Swafoto pemohon wajib dilampirkan saat mengajukan peminjaman.',
                ]);
            }

            $peminjaman = PeminjamanInventaris::create([
                'nomor_peminjaman' => $nomorPeminjaman,
                'user_id' => $pemohon->id,
                'tanggal_pinjam' => $tglPinjam,
                'rencana_kembali' => $tglKembali,
                'keperluan' => $data['keperluan'],
                'ormawa_id' => $data['ormawa_id'] ?? null,
                'nama_organisasi' => $data['nama_organisasi'] ?? null,
                'surat_pengantar_berkas_id' => $data['surat_pengantar_berkas_id'] ?? null,
                'selfie_mulai_berkas_id' => $data['selfie_mulai_berkas_id'],
                'status' => StatusPeminjamanInventaris::Diajukan,
            ]);

            $berkasService = app(BerkasService::class);
            if ($peminjaman->surat_pengantar_berkas_id) {
                $berkasService->perbaruiMetadataBerkas((int) $peminjaman->surat_pengantar_berkas_id, [
                    'peminjaman_jenis' => 'inventaris',
                    'peminjaman_id' => (int) $peminjaman->id,
                    'slot' => 'surat_pengantar',
                    BerkasService::META_PERNAH_DIAJUKAN => true,
                ]);
            }
            if ($peminjaman->selfie_mulai_berkas_id) {
                $berkasService->perbaruiMetadataBerkas((int) $peminjaman->selfie_mulai_berkas_id, [
                    'peminjaman_jenis' => 'inventaris',
                    'peminjaman_id' => (int) $peminjaman->id,
                    'slot' => 'selfie_mulai',
                    BerkasService::META_PERNAH_DIAJUKAN => true,
                ]);
            }

            foreach ($items as $item) {
                $detail = DetailPeminjamanInventaris::create([
                    'peminjaman_id' => $peminjaman->id,
                    'inventaris_id' => $item['inventaris_id'],
                    'jumlah_pinjam' => max(1, (int) $item['jumlah']),
                    'kondisi_awal' => $item['kondisi_awal'] ?? 'Baik, siap pakai',
                ]);

                $this->salinKelengkapanKeDetail($detail);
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

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($peminjaman));

            return $peminjaman;
        });
    }

    /**
     * Salin kelengkapan master barang menjadi snapshot pada detail peminjaman.
     * Jumlah kelengkapan tidak dikalikan jumlah pinjam dan tidak menyentuh stok.
     */
    protected function salinKelengkapanKeDetail(DetailPeminjamanInventaris $detail): void
    {
        $kelengkapan = KelengkapanInventaris::where('inventaris_id', $detail->inventaris_id)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        foreach ($kelengkapan as $baris) {
            KelengkapanPeminjamanInventaris::create([
                'detail_peminjaman_id' => $detail->id,
                'nama' => $baris->nama,
                'kode' => $baris->kode,
                'jumlah' => $baris->jumlah,
                'urutan' => $baris->urutan,
            ]);
        }
    }

    /**
     * Setujui peminjaman, catat pemeriksaan fisik keluar (barang & kelengkapan),
     * dan alokasikan pengurangan stok tersedia secara atomik.
     *
     * @param  array<int, string>  $kondisiAwalPerItem  Peta detail_id => kondisi awal keluar
     * @param  array<int, string>  $kondisiKelengkapanKeluar  Peta kelengkapan_id => baik|kurang_lengkap|rusak_ringan
     * @param  array<int, string>  $catatanKelengkapanKeluar  Peta kelengkapan_id => catatan opsional
     *
     * @throws ValidationException
     */
    public function setujui(
        PeminjamanInventaris $peminjaman,
        User $petugas,
        ?string $catatanKeluar = null,
        array $kondisiAwalPerItem = [],
        array $kondisiKelengkapanKeluar = [],
        array $catatanKelengkapanKeluar = []
    ): PeminjamanInventaris {
        return DB::transaction(function () use ($peminjaman, $petugas, $catatanKeluar, $kondisiAwalPerItem, $kondisiKelengkapanKeluar, $catatanKelengkapanKeluar) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            // Mencegah keputusan ganda (race condition)
            if ($locked->status !== StatusPeminjamanInventaris::Diajukan) {
                throw ValidationException::withMessages([
                    'status' => 'Permohonan peminjaman inventaris ini sudah diproses sebelumnya.',
                ]);
            }

            if (! $locked->selfie_mulai_berkas_id) {
                throw ValidationException::withMessages([
                    'selfie' => 'Swafoto pemohon wajib ada sebelum permohonan disetujui dan barang diserahkan.',
                ]);
            }

            $penilaianSesuai = PenilaianBerkasPeminjaman::tandaiSemuaSesuai($locked, $petugas);
            $locked->penilaian_berkas = $penilaianSesuai;

            $locked->load('details.inventaris.ruangan.prodis', 'details.kelengkapan');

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

            // Simpan hasil inspeksi fisik barang & kelengkapan sebelum barang keluar (berlaku untuk Mahasiswa & Dosen)
            $ringkasanInspeksiKeluar = [];
            foreach ($locked->details as $detail) {
                if (isset($kondisiAwalPerItem[$detail->id]) && trim((string) $kondisiAwalPerItem[$detail->id]) !== '') {
                    $detail->update([
                        'kondisi_awal' => trim((string) $kondisiAwalPerItem[$detail->id]),
                    ]);
                }

                foreach ($detail->kelengkapan as $baris) {
                    $kondisi = (string) ($kondisiKelengkapanKeluar[$baris->id] ?? KelengkapanPeminjamanInventaris::KONDISI_KELUAR_BAIK);
                    if (! in_array($kondisi, KelengkapanPeminjamanInventaris::daftarKondisiKeluar(), true)) {
                        throw ValidationException::withMessages([
                            'kelengkapan_keluar' => "Kondisi keluar kelengkapan '{$baris->nama}' tidak valid.",
                        ]);
                    }

                    $catatanItem = isset($catatanKelengkapanKeluar[$baris->id])
                        ? trim((string) $catatanKelengkapanKeluar[$baris->id])
                        : null;

                    $baris->update([
                        'kondisi_keluar' => $kondisi,
                        'catatan_keluar' => $catatanItem !== '' ? $catatanItem : null,
                    ]);

                    if ($kondisi !== KelengkapanPeminjamanInventaris::KONDISI_KELUAR_BAIK) {
                        $ringkasanInspeksiKeluar[] = "{$detail->inventaris?->nama} - {$baris->nama}: ".KelengkapanPeminjamanInventaris::labelKondisiKeluar($kondisi);
                    }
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

            $catatanSerahTerima = trim((string) ($catatanKeluar ?? ''));
            if ($catatanSerahTerima === '') {
                $catatanSerahTerima = $ringkasanInspeksiKeluar !== []
                    ? 'Disetujui dan diserahkan dengan catatan keluar: '.implode('; ', $ringkasanInspeksiKeluar)
                    : 'Disetujui dan diserahkan setelah verifikasi berkas, form, pemeriksaan kondisi keluar, dan swafoto.';
            }

            // Verifikasi 1: Setujui + serah terima digabung -> langsung Dipinjam
            $locked->update([
                'status' => StatusPeminjamanInventaris::Dipinjam,
                'dokumen_id' => $dokumen->id,
                'disetujui_oleh' => $petugas->id,
                'disetujui_pada' => now(),
                'petugas_serah_terima_id' => $petugas->id,
                'diserahkan_pada' => now(),
                'catatan_serah_terima' => $catatanSerahTerima,
                'penilaian_berkas' => $penilaianSesuai,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $statusAwal,
                ke: StatusPeminjamanInventaris::Dipinjam->value,
                pelaku: $petugas,
                catatan: $catatanSerahTerima
            );

            AuditLog::catat(
                'setujui_peminjaman_inventaris',
                'peminjaman_inventaris',
                (string) $locked->id,
                [
                    'nomor_peminjaman' => $locked->nomor_peminjaman,
                    'disetujui_oleh' => $petugas->nama,
                    'status_ke' => StatusPeminjamanInventaris::Dipinjam->value,
                    'catatan_serah_terima' => $catatanSerahTerima,
                ],
                $petugas
            );

            // Notifikasi ke pemohon
            if ($locked->user) {
                $locked->user->notify(new PeminjamanDisetujui($locked));
                $locked->user->notify(new PeminjamanDiserahkan($locked));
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

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($locked));

            return $locked;
        });
    }

    /**
     * Simpan penilaian satu slot berkas (Revisi / batalkan tanda).
     */
    public function nilaiBerkas(
        PeminjamanInventaris $peminjaman,
        User $petugas,
        string $kunci,
        string $status,
        ?string $catatan = null
    ): PeminjamanInventaris {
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
            'nilai_berkas_peminjaman_inventaris',
            'peminjaman_inventaris',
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
     * Kembalikan peminjaman ke pemohon untuk perbaikan (Perlu Revisi).
     */
    public function mintaRevisi(PeminjamanInventaris $peminjaman, User $petugas, ?string $alasan = null): PeminjamanInventaris
    {
        return DB::transaction(function () use ($peminjaman, $petugas, $alasan) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            if ($locked->status !== StatusPeminjamanInventaris::Diajukan) {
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
                'status' => StatusPeminjamanInventaris::PerluRevisi,
                'alasan_penolakan' => $catatan,
                'penilaian_berkas' => PenilaianBerkasPeminjaman::kunciBerkasSaatKembalikan($locked, $petugas),
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanInventaris::PerluRevisi->value,
                pelaku: $petugas,
                catatan: $catatan
            );

            AuditLog::catat(
                'minta_revisi_peminjaman_inventaris',
                'peminjaman_inventaris',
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
    public function kirimUlangSetelahRevisi(PeminjamanInventaris $peminjaman, User $pemohon, ?int $suratPengantarBerkasId = null): PeminjamanInventaris
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $suratPengantarBerkasId) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);
            $this->pastikanPemilik($locked, $pemohon);

            if ($locked->status !== StatusPeminjamanInventaris::PerluRevisi) {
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
                'status' => StatusPeminjamanInventaris::Diajukan,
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
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanInventaris::Diajukan->value,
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
     * Tolak peminjaman inventaris = kembalikan ke pemohon untuk perbaikan (bukan penolakan permanen).
     *
     * @throws ValidationException
     */
    public function tolak(PeminjamanInventaris $peminjaman, User $petugas, ?string $alasan = null): PeminjamanInventaris
    {
        return $this->mintaRevisi($peminjaman, $petugas, $alasan);
    }

    /**
     * Batalkan peminjaman inventaris oleh pemohon sendiri
     * (Diajukan, Perlu Revisi, atau Ditolak — selaras permohonan surat).
     *
     * @throws ValidationException
     */
    public function batalkan(PeminjamanInventaris $peminjaman, User $pemohon, ?string $alasan = null): PeminjamanInventaris
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $alasan) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            if (! $locked->status?->bisaDibatalkanPemohon()) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman inventaris hanya dapat dibatalkan saat status Diajukan, Perlu Revisi, atau Ditolak.',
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

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($locked));

            return $locked;
        });
    }

    /**
     * Batalkan peminjaman inventaris oleh petugas verifikasi (Admin Fakultas / Kepala Lab).
     * Status → Dibatalkan; stok yang menahan dipulihkan; dokumen Sah dicabut.
     *
     * @throws ValidationException
     */
    public function batalkanOlehPetugas(PeminjamanInventaris $peminjaman, User $petugas, string $alasan): PeminjamanInventaris
    {
        $alasan = trim($alasan);
        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasan_pembatalan' => 'Alasan pembatalan wajib diisi.',
            ]);
        }

        return DB::transaction(function () use ($peminjaman, $petugas, $alasan) {
            $locked = PeminjamanInventaris::with('details')->lockForUpdate()->findOrFail($peminjaman->id);

            if (! $locked->status?->bisaDibatalkanPetugas()) {
                throw ValidationException::withMessages([
                    'status' => 'Peminjaman inventaris hanya dapat dibatalkan petugas saat status Perlu Revisi, Disetujui, atau Dipinjam.',
                ]);
            }

            $statusLama = $locked->status->value;
            $dokumenId = $locked->dokumen_id;

            if (in_array($locked->status, [
                StatusPeminjamanInventaris::Disetujui,
                StatusPeminjamanInventaris::Dipinjam,
            ], true)) {
                $inventarisIds = $locked->details->pluck('inventaris_id')->unique()->sort()->values();
                $lockedInventaris = Inventaris::whereIn('id', $inventarisIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($locked->details as $detail) {
                    $inv = $lockedInventaris->get($detail->inventaris_id);
                    if ($inv) {
                        $inv->increment('tersedia', $detail->jumlah_pinjam);
                    }
                }
            }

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
                'status' => StatusPeminjamanInventaris::Dibatalkan,
                'alasan_penolakan' => $alasan,
                'dokumen_id' => null,
                'disetujui_oleh' => null,
                'disetujui_pada' => null,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanInventaris::Dibatalkan->value,
                pelaku: $petugas,
                catatan: "Dibatalkan oleh petugas: {$alasan}"
            );

            AuditLog::catat(
                'batalkan_peminjaman_inventaris_petugas',
                'peminjaman_inventaris',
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

            if (! $locked->selfie_mulai_berkas_id) {
                throw ValidationException::withMessages([
                    'selfie' => 'Serah terima belum dapat dicatat. Peminjam wajib mengunggah swafoto pengambilan barang terlebih dahulu.',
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

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($locked));

            return $locked;
        });
    }

    /**
     * Konfirmasi pengembalian barang, catat kondisi akhir, dan pulihkan stok yang layak kembali.
     *
     * @param  array<int, array{detail_id: int, layak: int, rusak: int, hilang: int, catatan?: string}>  $laporanKembali
     * @param  array<int, string>  $kondisiKelengkapan  Peta id kelengkapan snapshot => kembali|rusak|hilang (default kembali)
     *
     * @throws ValidationException
     */
    public function prosesPengembalian(
        PeminjamanInventaris $peminjaman,
        User $petugas,
        array $laporanKembali,
        ?string $catatanUmum = null,
        array $kondisiKelengkapan = []
    ): PeminjamanInventaris {
        return DB::transaction(function () use ($peminjaman, $petugas, $laporanKembali, $catatanUmum, $kondisiKelengkapan) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            if (! in_array($locked->status, [
                StatusPeminjamanInventaris::Dikembalikan,
                StatusPeminjamanInventaris::MenungguKonfirmasi,
            ], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengembalian hanya dapat disahkan setelah peminjam mengirim swafoto pengembalian (status Dikembalikan).',
                ]);
            }

            if (! $locked->selfie_selesai_berkas_id) {
                throw ValidationException::withMessages([
                    'selfie' => 'Swafoto pengembalian belum tersedia sebagai bukti.',
                ]);
            }

            $locked->load('details.inventaris', 'details.kelengkapan');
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

                $adaKelengkapanDetailBermasalah = $detail->kelengkapan->contains(
                    fn (KelengkapanPeminjamanInventaris $baris): bool => ($kondisiKelengkapan[$baris->id] ?? KelengkapanPeminjamanInventaris::KONDISI_KEMBALI) !== KelengkapanPeminjamanInventaris::KONDISI_KEMBALI
                );

                $catatanItem = trim((string) ($laporan['catatan'] ?? ''));
                $kondisiAkhir = $catatanItem !== ''
                    ? $catatanItem
                    : ($rusak > 0 || $hilang > 0
                        ? "Rusak: {$rusak}, Hilang: {$hilang}"
                        : ($adaKelengkapanDetailBermasalah
                            ? 'Unit utama layak (ada catatan kelengkapan)'
                            : 'Kembali baik & lengkap'));

                $detail->update([
                    'jumlah_kembali_layak' => $layak,
                    'jumlah_rusak' => $rusak,
                    'jumlah_hilang' => $hilang,
                    'kondisi_akhir' => $kondisiAkhir,
                ]);
            }

            // Catat kondisi kelengkapan (hanya catatan pada pinjaman; stok induk tidak berubah)
            foreach ($locked->details as $detail) {
                foreach ($detail->kelengkapan as $baris) {
                    $kondisi = $kondisiKelengkapan[$baris->id] ?? KelengkapanPeminjamanInventaris::KONDISI_KEMBALI;
                    if (! in_array($kondisi, KelengkapanPeminjamanInventaris::daftarKondisi(), true)) {
                        throw ValidationException::withMessages([
                            'kelengkapan' => "Kondisi kelengkapan '{$baris->nama}' tidak valid.",
                        ]);
                    }

                    if ($kondisi !== KelengkapanPeminjamanInventaris::KONDISI_KEMBALI) {
                        if (trim((string) $catatanUmum) === '') {
                            throw ValidationException::withMessages([
                                'catatan' => "Catatan pengembalian wajib diisi karena kelengkapan '{$baris->nama}' ditandai {$kondisi}.",
                            ]);
                        }

                        $adaCatatanKekurangan = true;
                        $ringkasanCatatan[] = "Kelengkapan {$detail->inventaris?->nama} - {$baris->nama}: ".ucfirst($kondisi);
                    }

                    $baris->update(['kondisi_kembali' => $kondisi]);
                }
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

            if ($locked->user) {
                $locked->user->notify(new PeminjamanDikembalikan(
                    peminjaman: $locked,
                    adaCatatan: $adaCatatanKekurangan,
                    ringkasanCatatan: $adaCatatanKekurangan ? $ringkasanStr : null
                ));
            }

            DB::afterCommit(fn () => $this->bersihkanLencanaTerkait($locked));

            return $locked;
        });
    }

    /**
     * Periksa dan tandai seluruh peminjaman inventaris berstatus Dipinjam yang melewati
     * batas rencana pengembalian (WITA) menjadi Terlambat secara atomik dan idempoten.
     */
    public function sinkronkanKeterlambatan(?Carbon $acuan = null): int
    {
        $hariIniWita = ($acuan ?? Carbon::now('Asia/Makassar'))
            ->copy()
            ->setTimezone('Asia/Makassar')
            ->toDateString();

        $peminjamanTerlambat = PeminjamanInventaris::with([
            'user',
            'details.inventaris.ruangan.prodis',
        ])
            ->where('status', StatusPeminjamanInventaris::Dipinjam)
            ->whereDate('rencana_kembali', '<', $hariIniWita)
            ->get();

        if ($peminjamanTerlambat->isEmpty()) {
            return 0;
        }

        $jumlahDiproses = 0;

        foreach ($peminjamanTerlambat as $item) {
            DB::transaction(function () use ($item, &$jumlahDiproses): void {
                /** @var PeminjamanInventaris|null $locked */
                $locked = PeminjamanInventaris::with([
                    'user',
                    'details.inventaris.ruangan.prodis',
                ])->lockForUpdate()->find($item->id);

                if (! $locked || $locked->status !== StatusPeminjamanInventaris::Dipinjam) {
                    return;
                }

                $statusAwal = $locked->status->value;

                $locked->update([
                    'status' => StatusPeminjamanInventaris::Terlambat,
                ]);

                RiwayatPeminjaman::catat(
                    jenis: 'inventaris',
                    peminjamanId: $locked->id,
                    dari: $statusAwal,
                    ke: StatusPeminjamanInventaris::Terlambat->value,
                    pelaku: null,
                    catatan: 'Otomasi sistem: masa peminjaman telah melewati batas waktu rencana pengembalian.'
                );

                AuditLog::catat(
                    'otomasi_keterlambatan_inventaris',
                    'peminjaman_inventaris',
                    (string) $locked->id,
                    [
                        'nomor_peminjaman' => $locked->nomor_peminjaman,
                        'rencana_kembali' => $locked->rencana_kembali ? $locked->rencana_kembali->format('Y-m-d') : null,
                    ],
                    null
                );

                if ($locked->user) {
                    $locked->user->notify(new PeminjamanTerlambatPemohon($locked));
                }

                $stafList = collect();
                $admins = NotifikasiAdministrasi::penerimaAktif();
                $stafList = $stafList->merge($admins);

                $prodiIds = $locked->details->flatMap(function ($d) {
                    return $d->inventaris?->ruangan?->prodis->pluck('id') ?? collect();
                })->unique()->filter()->values()->toArray();

                $kalabs = collect();
                if (! empty($prodiIds)) {
                    $kalabs = User::whereHas('jabatanAktif', fn ($q) => $q->where('jenis', JenisJabatan::KepalaLab->value)->whereIn('prodi_id', $prodiIds))
                        ->where('status_akun', StatusAkun::Aktif)
                        ->get();
                    $stafList = $stafList->merge($kalabs);
                }

                foreach ($stafList->unique('id') as $staf) {
                    $staf->notify(new PeminjamanTerlambatStaf($locked));
                }

                LencanaMenu::bersihkanStafAdministrasi($admins);
                if ($locked->user) {
                    LencanaMenu::bersihkanUntukUser($locked->user);
                }
                foreach ($kalabs as $kalab) {
                    LencanaMenu::bersihkanDosen((int) $kalab->id);
                }

                $jumlahDiproses++;
            });
        }

        return $jumlahDiproses;
    }

    /**
     * Alias kompatibilitas untuk pemeriksaan keterlambatan inventaris.
     */
    public function periksaKeterlambatan(): int
    {
        return $this->sinkronkanKeterlambatan();
    }

    /**
     * Bersihkan cache lencana sidebar untuk staf administrasi, pemohon, dan Kepala Lab terkait.
     */
    public function bersihkanLencanaTerkait(PeminjamanInventaris $peminjaman): void
    {
        LencanaMenu::bersihkanStafAdministrasi();

        $pemohon = $peminjaman->relationLoaded('user')
            ? $peminjaman->user
            : ($peminjaman->user_id ? User::find($peminjaman->user_id) : null);

        if ($pemohon instanceof User) {
            LencanaMenu::bersihkanUntukUser($pemohon);
        }

        $peminjaman->loadMissing('details.inventaris.ruangan.prodis');
        $prodiIds = $peminjaman->details
            ->flatMap(fn ($d) => $d->inventaris?->ruangan?->prodis?->pluck('id') ?? collect())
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
     * Unggah selfie serah terima saat mulai mengambil barang inventaris.
     */
    public function unggahSelfieMulai(PeminjamanInventaris $peminjaman, User $pemohon, Berkas $selfieBerkas): PeminjamanInventaris
    {
        return DB::transaction(function () use ($peminjaman, $pemohon, $selfieBerkas) {
            $locked = PeminjamanInventaris::lockForUpdate()->findOrFail($peminjaman->id);

            $this->pastikanPemilik($locked, $pemohon);

            if ($locked->status !== StatusPeminjamanInventaris::Disetujui) {
                throw ValidationException::withMessages([
                    'foto_selfie' => 'Swafoto pengambilan hanya dapat diunggah untuk peminjaman yang berstatus Disetujui.',
                ]);
            }

            if ($locked->selfie_mulai_berkas_id) {
                throw ValidationException::withMessages([
                    'foto_selfie' => 'Swafoto pengambilan sudah diunggah untuk peminjaman ini.',
                ]);
            }

            $locked->update([
                'selfie_mulai_berkas_id' => $selfieBerkas->id,
            ]);

            app(BerkasService::class)->perbaruiMetadataBerkas((int) $selfieBerkas->id, [
                'peminjaman_jenis' => 'inventaris',
                'peminjaman_id' => (int) $locked->id,
                'slot' => 'selfie_mulai',
                BerkasService::META_PERNAH_DIAJUKAN => true,
            ]);

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $locked->status instanceof StatusPeminjamanInventaris ? $locked->status->value : $locked->status,
                ke: $locked->status instanceof StatusPeminjamanInventaris ? $locked->status->value : $locked->status,
                pelaku: $pemohon,
                catatan: 'Swafoto pengambilan barang inventaris telah diunggah sebagai bukti serah terima.'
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

            DB::afterCommit(function () use ($locked) {
                NotifikasiPeminjaman::keVerifikator(
                    $locked->fresh() ?? $locked,
                    PeminjamanPerluAksiVerifikator::AKSI_SERAH_TERIMA
                );
            });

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

            $this->pastikanPemilik($locked, $pemohon);

            if (! in_array($locked->status, [StatusPeminjamanInventaris::Dipinjam, StatusPeminjamanInventaris::Terlambat], true)) {
                throw ValidationException::withMessages([
                    'foto_selfie' => 'Swafoto pengembalian hanya dapat diunggah saat barang berstatus Sedang Dipinjam atau Terlambat.',
                ]);
            }

            $statusLama = $locked->status->value;
            $selfieLamaId = $locked->selfie_selesai_berkas_id !== null
                ? (int) $locked->selfie_selesai_berkas_id
                : null;

            $locked->update([
                'selfie_selesai_berkas_id' => $selfieBerkas->id,
                'status' => StatusPeminjamanInventaris::Dikembalikan,
            ]);

            $this->sinkronkanDuaBerkasSlot(
                peminjamanId: (int) $locked->id,
                slot: 'selfie_selesai',
                berkasBaruId: (int) $selfieBerkas->id,
                berkasSebelumnyaId: $selfieLamaId !== null && $selfieLamaId !== (int) $selfieBerkas->id
                    ? $selfieLamaId
                    : null,
                berkasTambahanIds: array_values(array_filter([$selfieLamaId])),
            );

            RiwayatPeminjaman::catat(
                jenis: 'inventaris',
                peminjamanId: $locked->id,
                dari: $statusLama,
                ke: StatusPeminjamanInventaris::Dikembalikan->value,
                pelaku: $pemohon,
                catatan: 'Swafoto pengembalian diunggah. Status Dikembalikan — menunggu verifikasi petugas.'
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

            DB::afterCommit(function () use ($locked) {
                NotifikasiPeminjaman::keVerifikator(
                    $locked->fresh() ?? $locked,
                    PeminjamanPerluAksiVerifikator::AKSI_KONFIRMASI_KEMBALI
                );
                $this->bersihkanLencanaTerkait($locked);
            });

            return $locked;
        });
    }

    /**
     * Tandai metadata berkas slot peminjaman inventaris dan pangkas riwayat slot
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
    ): void {
        $berkasService = app(BerkasService::class);
        $metaSlot = [
            'peminjaman_jenis' => 'inventaris',
            'peminjaman_id' => $peminjamanId,
            'slot' => $slot,
            BerkasService::META_PERNAH_DIAJUKAN => true,
        ];

        $berkasSebelumnya = $berkasSebelumnyaId !== null
            ? $berkasService->perbaruiMetadataBerkas($berkasSebelumnyaId, $metaSlot, aktif: false)
            : null;

        $versiBaru = $berkasSebelumnya instanceof Berkas
            ? ((int) $berkasSebelumnya->versi) + 1
            : 1;

        $berkasService->perbaruiMetadataBerkas($berkasBaruId, $metaSlot, aktif: true, versi: $versiBaru);

        $idsTambahan = array_values(array_unique(array_filter(array_merge(
            $berkasTambahanIds,
            [$berkasBaruId, $berkasSebelumnyaId]
        ))));

        $kandidat = Berkas::query()
            ->where(function ($query) use ($peminjamanId, $slot, $idsTambahan): void {
                $query->where(function ($sub) use ($peminjamanId, $slot): void {
                    $sub->where('metadata->peminjaman_jenis', 'inventaris')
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

    /**
     * Swafoto hanya boleh diunggah oleh pemilik permohonan.
     *
     * @throws AuthorizationException
     */
    protected function pastikanPemilik(PeminjamanInventaris $peminjaman, User $pemohon): void
    {
        if ((int) $peminjaman->user_id !== (int) $pemohon->id) {
            throw new AuthorizationException('Hanya pemohon peminjaman yang dapat mengunggah swafoto.');
        }
    }
}
