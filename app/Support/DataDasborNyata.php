<?php

namespace App\Support;

use App\Enums\JenisJabatan;
use App\Enums\JenisRelasi;
use App\Enums\StatusAkun;
use App\Enums\StatusDokumen;
use App\Enums\StatusPeminjamanInventaris;
use App\Enums\StatusPeminjamanRuangan;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusRelasi;
use App\Enums\TahapYudisium;
use App\Models\Dokumen;
use App\Models\JadwalLayanan;
use App\Models\KontenBeranda;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\PeminjamanInventaris;
use App\Models\PeminjamanRuangan;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Models\PeriodeAkademik;
use App\Models\Prodi;
use App\Models\RelasiAkademik;
use App\Models\Ruangan;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Isi dasbor peran dari basis data. Daftar kosong bila belum ada catatan.
 */
class DataDasborNyata
{
    /**
     * @return array{statistik: list<array<string, mixed>>, antrean_verifikasi: list<array<string, mixed>>, diagram_batang: list<array<string, mixed>>, aktivitas_terbaru: list<array<string, mixed>>, bulan_label: string}
     */
    public static function adminFakultas(): array
    {
        $menungguVerifikasi = Pengajuan::query()->antreanVerifikasi()->count();

        $dokumenDiterbitkan = Pengajuan::query()->whereIn('status', [
            StatusPengajuan::Diterbitkan,
            StatusPengajuan::Selesai,
        ])->count();

        $pembayaranMenunggu = Pengajuan::query()
            ->bukanDrafAtauDibatalkan()
            ->whereHas('statusPersyaratan', function ($sp) {
                $sp->where('status', StatusPersyaratan::Menunggu->value)
                    ->whereHas('persyaratan', fn ($p) => $p->where('kode_slot', 'like', '%bayar%'));
            })->count();

        $terlambat = PeminjamanInventaris::query()
            ->where('status', StatusPeminjamanInventaris::Terlambat->value)
            ->count();

        return [
            'statistik' => [
                [
                    'judul' => 'Menunggu Verifikasi',
                    'nilai' => $menungguVerifikasi,
                    'satuan' => 'Berkas Masuk',
                    'keterangan' => null,
                    'tren' => $menungguVerifikasi > 0 ? $menungguVerifikasi.' Perlu Diproses' : 'Antrean Kosong',
                    'trenPositif' => $menungguVerifikasi === 0,
                ],
                [
                    'judul' => 'Dokumen Diterbitkan',
                    'nilai' => $dokumenDiterbitkan,
                    'satuan' => 'Dokumen Resmi',
                    'keterangan' => null,
                    'tren' => $dokumenDiterbitkan > 0 ? $dokumenDiterbitkan.' Terbit' : 'Belum Ada',
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Pembayaran Menunggu',
                    'nilai' => $pembayaranMenunggu,
                    'satuan' => 'Bukti Transfer',
                    'keterangan' => null,
                    'tren' => $pembayaranMenunggu > 0 ? $pembayaranMenunggu.' Menunggu' : 'Tidak Ada',
                    'trenPositif' => $pembayaranMenunggu === 0,
                ],
                [
                    'judul' => 'Peminjaman Terlambat',
                    'nilai' => $terlambat,
                    'satuan' => 'Sarpras / Ruang',
                    'keterangan' => $terlambat > 0
                        ? "Terdapat {$terlambat} peminjaman fasilitas melewati jadwal."
                        : 'Tidak ada peminjaman terlambat saat ini.',
                    'tren' => $terlambat > 0 ? 'Tindakan Segera' : 'Terkendali',
                    'trenPositif' => $terlambat === 0,
                    'peringatan' => $terlambat > 0,
                ],
            ],
            'antrean_verifikasi' => self::antreanVerifikasi(),
            'diagram_batang' => self::diagramPengajuanBulanIni(),
            'aktivitas_terbaru' => self::aktivitasTerbaru(),
            'bulan_label' => now()->locale('id')->translatedFormat('F Y'),
        ];
    }

    /**
     * @return array{statistik: list<array<string, mixed>>, periode_layanan: list<array<string, mixed>>, dokumen_atas_nama_dekan: list<array<string, mixed>>, statistik_prodi: list<array<string, mixed>>}
     */
    public static function pimpinan(): array
    {
        $awalBulan = now()->startOfMonth();
        $akhirBulan = now()->endOfMonth();
        $periode = PeriodeAkademik::aktif();

        $menunggu = Pengajuan::query()->where('status', StatusPengajuan::DalamVerifikasi)->count();
        $terbitBulanIni = Dokumen::query()
            ->where('status', StatusDokumen::Sah->value)
            ->whereBetween('diterbitkan_pada', [$awalBulan, $akhirBulan])
            ->count();
        $pengajuanBulanIni = Pengajuan::query()
            ->bukanDrafAtauDibatalkan()
            ->whereBetween('created_at', [$awalBulan, $akhirBulan])
            ->count();

        return [
            'statistik' => [
                [
                    'judul' => 'Persetujuan Menunggu',
                    'nilai' => $menunggu,
                    'satuan' => 'Berkas Dekanat',
                    'keterangan' => null,
                    'tren' => $menunggu > 0 ? $menunggu.' Menunggu' : 'Tidak Ada',
                    'trenPositif' => $menunggu === 0,
                ],
                [
                    'judul' => 'Dokumen Terbit Bulan Ini',
                    'nilai' => $terbitBulanIni,
                    'satuan' => 'SK & Surat Resmi',
                    'keterangan' => null,
                    'tren' => null,
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Pengajuan Bulan Ini',
                    'nilai' => $pengajuanBulanIni,
                    'satuan' => 'Permohonan Masuk',
                    'keterangan' => null,
                    'tren' => null,
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Periode Akademik Aktif',
                    'nilai' => $periode?->nama ?? '—',
                    'satuan' => $periode ? 'TA '.$periode->tahun_mulai.'/'.$periode->tahun_selesai : 'Belum ditetapkan',
                    'keterangan' => null,
                    'tren' => $periode ? 'Berjalan' : 'Kosong',
                    'trenPositif' => (bool) $periode,
                ],
            ],
            'periode_layanan' => self::jadwalLayanan($periode),
            'dokumen_atas_nama_dekan' => self::dokumenTerbit(),
            'statistik_prodi' => self::statistikProdi(),
        ];
    }

    /**
     * @return array{
     *     statistik: list<array<string, mixed>>,
     *     chip_jabatan: list<array<string, mixed>>,
     *     tugas_jabatan: list<array<string, mixed>>,
     *     form06_menunggu: list<array<string, mixed>>,
     *     pengajuan_terbaru: list<array<string, mixed>>,
     *     pengumuman_terbaru: list<array<string, mixed>>,
     *     ringkasan_bimbingan: array{pa: int, pembimbing_1: int, pembimbing_2: int, total: int, menunggu_konfirmasi: int},
     *     dokumen_terbaru: list<array<string, mixed>>
     * }
     */
    public static function dosen(?User $user, string $tampilanAktif, bool $isPratinjau = false): array
    {
        $pengajuanSaya = $user
            ? Pengajuan::query()->where('user_id', $user->id)->count()
            : 0;
        $dokumenDosen = $user
            ? Dokumen::query()
                ->where('status', StatusDokumen::Sah->value)
                ->where(function ($q) use ($user) {
                    $q->whereHas('pengajuan', fn ($pq) => $pq->where('user_id', $user->id))
                        ->orWhereHas('peminjamanRuangan', fn ($rq) => $rq->where('user_id', $user->id))
                        ->orWhereHas('peminjamanInventaris', fn ($iq) => $iq->where('user_id', $user->id));
                })
                ->count()
            : 0;

        $semuaTugasRelasi = self::tugasRelasiDosen($user);
        $tugas = [];
        $form06Menunggu = self::form06MenungguDosen($user, $tampilanAktif);

        if ($isPratinjau) {
            $chipJabatan = [
                ['jabatan' => 'Kaprodi', 'kode' => 'Kaprodi', 'jumlah' => 0, 'warna' => 'bg-milano/10 text-milano border-milano/25'],
                ['jabatan' => 'Sekprodi', 'kode' => 'Sekprodi', 'jumlah' => 0, 'warna' => 'bg-carrara text-carbon-body border-slate-warm'],
                ['jabatan' => 'Dosen PA', 'kode' => 'Dosen PA', 'jumlah' => 0, 'warna' => 'bg-status-info-bg text-status-info border-status-info-border'],
                ['jabatan' => 'Pembimbing', 'kode' => 'Pembimbing', 'jumlah' => 0, 'warna' => 'bg-status-warning-bg text-status-warning border-status-warning-border'],
                ['jabatan' => 'Kepala Lab', 'kode' => 'Kepala Lab', 'jumlah' => 0, 'warna' => 'bg-carrara text-carbon-body border-slate-warm'],
            ];
        } else {
            $chipJabatan = self::chipJabatanNyataDosen($user, $semuaTugasRelasi);
        }

        $totalMenunggu = count($form06Menunggu);

        return [
            'statistik' => [
                [
                    'judul' => 'Pengajuan Saya',
                    'nilai' => $pengajuanSaya,
                    'satuan' => 'Permohonan',
                    'keterangan' => null,
                    'tren' => $pengajuanSaya > 0 ? $pengajuanSaya.' Tercatat' : 'Belum Ada',
                    'trenPositif' => true,
                ],
                [
                    'judul' => 'Tugas Jabatan',
                    'nilai' => $totalMenunggu,
                    'satuan' => 'Tugas Menunggu',
                    'keterangan' => null,
                    'tren' => $totalMenunggu > 0 ? $totalMenunggu.' Menunggu' : 'Tidak Ada',
                    'trenPositif' => $totalMenunggu === 0,
                ],
                [
                    'judul' => 'Dokumen Dosen',
                    'nilai' => $dokumenDosen,
                    'satuan' => 'Surat Tugas / SK',
                    'keterangan' => null,
                    'tren' => null,
                    'trenPositif' => true,
                ],
            ],
            'chip_jabatan' => $chipJabatan,
            'tugas_jabatan' => $tugas,
            'form06_menunggu' => $form06Menunggu,
            'pengajuan_terbaru' => self::pengajuanTerbaruDosen($user),
            'pengumuman_terbaru' => self::pengumumanTerbaruDosen(),
            'ringkasan_bimbingan' => self::ringkasanBimbinganDosen($user),
            'dokumen_terbaru' => self::dokumenTerbaruDosen($user),
        ];
    }

    /**
     * Susun chip jabatan nyata yang benar-benar diemban oleh dosen bersangkutan.
     *
     * @param  list<array<string, mixed>>  $semuaTugasRelasi
     * @return list<array<string, mixed>>
     */
    private static function chipJabatanNyataDosen(?User $user, array $semuaTugasRelasi): array
    {
        if (! $user) {
            return [];
        }

        $chips = [];
        $jabatanAktif = $user->jabatanAktif()->with('prodi')->get();

        foreach ($jabatanAktif as $jab) {
            $jenisEnum = $jab->jenis instanceof JenisJabatan ? $jab->jenis : JenisJabatan::tryFrom((string) $jab->jenis);
            $namaProdi = $jab->prodi?->nama ?? '';

            if ($jenisEnum === JenisJabatan::Kaprodi) {
                $kode = $namaProdi ? "Kaprodi {$namaProdi}" : 'Kaprodi';
                $jumlah = Pengajuan::bukanDrafAtauDibatalkan()
                    ->whereIn('status', [StatusPengajuan::Diajukan->value, StatusPengajuan::DalamVerifikasi->value, StatusPengajuan::PerluRevisi->value])
                    ->when($jab->prodi_id, fn ($q) => $q->whereHas('user.profilMahasiswa', fn ($mq) => $mq->where('prodi_id', $jab->prodi_id)))
                    ->count();

                if (MenuHelper::validasiTampilan($user, $kode)) {
                    $chips[] = [
                        'jabatan' => $kode,
                        'kode' => $kode,
                        'jumlah' => $jumlah,
                        'warna' => 'bg-[#BB080B]/10 text-[#BB080B] border-[#BB080B]/25',
                    ];
                }
            } elseif ($jenisEnum === JenisJabatan::Sekprodi) {
                $kode = $namaProdi ? "Sekprodi {$namaProdi}" : 'Sekprodi';
                $jumlah = Pengajuan::bukanDrafAtauDibatalkan()
                    ->whereIn('status', [StatusPengajuan::Diajukan->value, StatusPengajuan::DalamVerifikasi->value, StatusPengajuan::PerluRevisi->value])
                    ->when($jab->prodi_id, fn ($q) => $q->whereHas('user.profilMahasiswa', fn ($mq) => $mq->where('prodi_id', $jab->prodi_id)))
                    ->count();

                if (MenuHelper::validasiTampilan($user, $kode)) {
                    $chips[] = [
                        'jabatan' => $kode,
                        'kode' => $kode,
                        'jumlah' => $jumlah,
                        'warna' => 'bg-neutral-100 text-neutral-700 border-neutral-300',
                    ];
                }
            } elseif ($jenisEnum === JenisJabatan::KepalaLab) {
                $kode = $jab->nama_lab ? "Kepala Lab {$jab->nama_lab}" : ($namaProdi ? "Kepala Lab {$namaProdi}" : 'Kepala Lab');
                $ruanganLabIds = $jab->prodi_id
                    ? Ruangan::whereHas('prodis', fn ($q) => $q->where('prodi.id', $jab->prodi_id))->pluck('id')->all()
                    : [];

                $jumlahRuang = empty($ruanganLabIds) ? 0 : PeminjamanRuangan::whereIn('ruangan_id', $ruanganLabIds)
                    ->where('status', StatusPeminjamanRuangan::Diajukan->value)
                    ->count();
                $jumlahInv = empty($ruanganLabIds) ? 0 : PeminjamanInventaris::whereHas('details.inventaris', fn ($q) => $q->whereIn('ruangan_id', $ruanganLabIds))
                    ->where('status', StatusPeminjamanInventaris::Diajukan->value)
                    ->count();

                if (MenuHelper::validasiTampilan($user, $kode)) {
                    $chips[] = [
                        'jabatan' => $kode,
                        'kode' => $kode,
                        'jumlah' => $jumlahRuang + $jumlahInv,
                        'warna' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                    ];
                }
            }
        }

        if (MenuHelper::validasiTampilan($user, 'Dosen PA')) {
            $jumlahPaRelasi = collect($semuaTugasRelasi)->where('jabatan_kode', 'Dosen PA')->count();
            $jumlahYudisium = PendaftaranYudisium::where('dosen_pa_id', $user->id)
                ->where('status_pa', 'Menunggu')
                ->where('tahap', TahapYudisium::VerifikasiPa)
                ->whereHas('pengajuan', fn ($q) => $q->where('status', '!=', StatusPengajuan::Dibatalkan->value))
                ->count();

            $chips[] = [
                'jabatan' => 'Dosen PA',
                'kode' => 'Dosen PA',
                'jumlah' => $jumlahPaRelasi + $jumlahYudisium,
                'warna' => 'bg-[#1B4D89]/10 text-[#1B4D89] border-[#1B4D89]/25',
            ];
        }

        if (MenuHelper::validasiTampilan($user, 'Pembimbing')) {
            $jumlahPembimbing = collect($semuaTugasRelasi)->where('jabatan_kode', 'Pembimbing')->count();

            $chips[] = [
                'jabatan' => 'Pembimbing',
                'kode' => 'Pembimbing',
                'jumlah' => $jumlahPembimbing,
                'warna' => 'bg-[#945B00]/10 text-[#945B00] border-[#945B00]/25',
            ];
        }

        return collect($chips)->unique('kode')->values()->all();
    }

    /**
     * Daftar pendaftaran yudisium yang menunggu checklist Surat Persetujuan dari dosen PA ini.
     *
     * @return list<array<string, mixed>>
     */
    private static function form06MenungguDosen(?User $user, string $tampilanAktif): array
    {
        if (! $user) {
            return [];
        }

        if (! in_array($tampilanAktif, ['', 'Semua Jabatan', 'Dosen', 'Dosen PA'], true)) {
            return [];
        }

        return PendaftaranYudisium::query()
            ->with(['pengajuan.user.profilMahasiswa.prodi'])
            ->where('dosen_pa_id', $user->id)
            ->where('status_pa', 'Menunggu')
            ->where('tahap', TahapYudisium::VerifikasiPa)
            ->whereHas('pengajuan', fn ($q) => $q->where('status', '!=', StatusPengajuan::Dibatalkan->value))
            ->latest('id')
            ->take(10)
            ->get()
            ->map(function (PendaftaranYudisium $yudisium) {
                $pengajuan = $yudisium->pengajuan;
                $mhs = $pengajuan?->user;

                return [
                    'id' => $yudisium->id,
                    'pengajuan_id' => $pengajuan?->id,
                    'nomor_tiket' => $pengajuan?->nomor_tiket ?: 'Menunggu PA',
                    'mahasiswa' => $mhs?->nama ?? 'Mahasiswa',
                    'nim' => $mhs?->profilMahasiswa?->nim ?? '-',
                    'prodi' => $mhs?->profilMahasiswa?->prodi?->nama ?? '-',
                    'judul_skripsi' => $yudisium->judul_skripsi_id ?? '-',
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function antreanVerifikasi(): array
    {
        return Pengajuan::query()
            ->with(['layanan', 'user.profilMahasiswa', 'user.profilDosen'])
            ->antreanVerifikasi()
            ->latest()
            ->take(10)
            ->get()
            ->map(function (Pengajuan $pengajuan) {
                $statusLabel = 'Menunggu Verifikasi';
                $varian = 'info';
                $nim = $pengajuan->user?->profilMahasiswa?->nim;
                $nidn = $pengajuan->user?->profilDosen?->nidn;

                return [
                    'id' => $pengajuan->id,
                    'nomor_tiket' => $pengajuan->nomor_tiket ?? 'DRAF',
                    'pemohon' => $pengajuan->user?->nama ?? 'Pemohon',
                    'identitas' => $nim ? 'NIM '.$nim : ($nidn ? 'NIDN '.$nidn : '-'),
                    'layanan' => $pengajuan->layanan?->nama ?? 'Layanan',
                    'tanggal' => $pengajuan->created_at
                        ? $pengajuan->created_at->timezone('Asia/Makassar')->format('d/m/Y · H.i').' WITA'
                        : '-',
                    'status' => strtolower(str_replace(' ', '_', $pengajuan->status->value)),
                    'status_label' => $statusLabel,
                    'status_varian' => $varian,
                ];
            })
            ->all();
    }

    /**
     * @return list<array{layanan: string, jumlah: int, persentase: int}>
     */
    private static function diagramPengajuanBulanIni(): array
    {
        $baris = Pengajuan::query()
            ->bukanDrafAtauDibatalkan()
            ->selectRaw('layanan_id, COUNT(*) as jumlah')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->groupBy('layanan_id')
            ->orderByDesc('jumlah')
            ->take(7)
            ->get();

        $maksimum = max(1, (int) $baris->max('jumlah'));
        $namaLayanan = Layanan::query()
            ->whereIn('id', $baris->pluck('layanan_id'))
            ->pluck('nama', 'id');

        return $baris->map(function ($baris) use ($maksimum, $namaLayanan) {
            $jumlah = (int) $baris->jumlah;

            return [
                'layanan' => $namaLayanan[$baris->layanan_id] ?? 'Layanan',
                'jumlah' => $jumlah,
                'persentase' => (int) round($jumlah / $maksimum * 100),
            ];
        })->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function aktivitasTerbaru(): array
    {
        return LinimasaPengajuan::query()
            ->with('pelaku')
            ->whereHas('pengajuan', fn ($q) => $q->bukanDrafAtauDibatalkan())
            ->latest('created_at')
            ->take(4)
            ->get()
            ->map(function (LinimasaPengajuan $linimasa) {
                $status = $linimasa->status_ke instanceof \BackedEnum
                    ? strtolower($linimasa->status_ke->value)
                    : strtolower((string) $linimasa->status_ke);

                return [
                    'judul' => $linimasa->aksi ?: 'Perubahan status pengajuan',
                    'status' => $status !== '' ? $status : 'diajukan',
                    'waktu' => $linimasa->created_at
                        ? Carbon::parse($linimasa->created_at)->timezone('Asia/Makassar')->format('d/m/Y · H.i').' WITA'
                        : '-',
                    'aktor' => $linimasa->pelaku?->nama ?? 'Sistem',
                    'catatan' => $linimasa->catatan,
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function jadwalLayanan(?PeriodeAkademik $periode): array
    {
        if (! $periode) {
            return [];
        }

        return JadwalLayanan::query()
            ->with('layanan')
            ->where('periode_id', $periode->id)
            ->where('is_active', true)
            ->orderBy('tanggal_buka')
            ->get()
            ->map(function (JadwalLayanan $jadwal) {
                $sekarang = now();
                $status = 'tutup';
                if ($jadwal->tanggal_buka && $sekarang->lt($jadwal->tanggal_buka)) {
                    $status = 'akan_buka';
                } elseif ($jadwal->isTerbuka()) {
                    $status = 'buka';
                }

                return [
                    'id' => $jadwal->id,
                    'nama' => $jadwal->layanan?->nama ?? 'Layanan',
                    'tanggal_buka' => $jadwal->tanggal_buka?->timezone('Asia/Makassar')->format('d/m/Y') ?? '-',
                    'tanggal_tutup' => $jadwal->tanggal_tutup?->timezone('Asia/Makassar')->format('d/m/Y') ?? '-',
                    'status' => $status,
                    'keterangan' => $jadwal->layanan?->deskripsi ?? '',
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function dokumenTerbit(): array
    {
        return Dokumen::query()
            ->with(['diterbitkanOleh', 'pengajuan.layanan'])
            ->where('status', StatusDokumen::Sah->value)
            ->latest('diterbitkan_pada')
            ->take(5)
            ->get()
            ->map(function (Dokumen $dokumen) {
                return [
                    'id' => $dokumen->id,
                    'nomor_surat' => $dokumen->nomor_surat ?? '-',
                    'judul' => $dokumen->pengajuan?->layanan?->nama ?? 'Dokumen Resmi',
                    'penerbit_admin' => $dokumen->diterbitkanOleh?->nama ?? 'Sistem',
                    'waktu' => $dokumen->diterbitkan_pada
                        ? $dokumen->diterbitkan_pada->timezone('Asia/Makassar')->format('d/m/Y · H.i').' WITA'
                        : '-',
                    'token' => $dokumen->token_qr ?? '',
                    'status' => 'sah',
                ];
            })
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function statistikProdi(): array
    {
        return Prodi::query()
            ->withCount(['mahasiswa as total_mhs' => function ($q) {
                $q->whereHas('user', fn ($u) => $u->where('status_akun', StatusAkun::Aktif->value));
            }])
            ->orderBy('nama')
            ->get()
            ->map(function (Prodi $prodi) {
                return [
                    'nama' => $prodi->nama,
                    'jenjang' => 'S1',
                    'mahasiswa_aktif' => $prodi->total_mhs,
                    'pengajuan' => Pengajuan::query()
                        ->bukanDrafAtauDibatalkan()
                        ->whereHas('user.profilMahasiswa', fn ($pm) => $pm->where('prodi_id', $prodi->id))
                        ->count(),
                    'dokumen_terbit' => Dokumen::query()
                        ->where('status', StatusDokumen::Sah->value)
                        ->whereHas('pengajuan.user.profilMahasiswa', fn ($pm) => $pm->where('prodi_id', $prodi->id))
                        ->count(),
                ];
            })
            ->all();
    }

    /**
     * @param  list<array<string, mixed>>  $tugas
     * @return list<array<string, mixed>>
     */
    private static function saringTugas(array $tugas, string $tampilanAktif): array
    {
        if ($tampilanAktif === '' || $tampilanAktif === 'Semua Jabatan' || $tampilanAktif === 'Dosen') {
            return $tugas;
        }

        return array_values(array_filter($tugas, function (array $item) use ($tampilanAktif) {
            return str_contains(strtolower($item['jabatan_kode']), strtolower($tampilanAktif))
                || str_contains(strtolower($item['jabatan']), strtolower($tampilanAktif));
        }));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function tugasRelasiDosen(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $relasi = RelasiAkademik::query()
            ->with(['mahasiswa.profilMahasiswa.prodi'])
            ->where('dosen_id', $user->id)
            ->where('status', StatusRelasi::MenungguKonfirmasi->value)
            ->latest()
            ->get();

        $tugas = $relasi->map(function (RelasiAkademik $relasi) {
            $adalahPa = $relasi->jenis === JenisRelasi::Pa;
            $mahasiswa = $relasi->mahasiswa;

            return [
                'id' => $relasi->id,
                'jabatan' => $adalahPa ? 'Dosen PA' : 'Pembimbing',
                'jabatan_kode' => $adalahPa ? 'Dosen PA' : 'Pembimbing',
                'mahasiswa' => $mahasiswa?->nama ?? 'Mahasiswa',
                'nim' => $mahasiswa?->profilMahasiswa?->nim ?? '-',
                'prodi' => $mahasiswa?->profilMahasiswa?->prodi?->nama ?? '-',
                'layanan' => $relasi->jenis?->label() ?? 'Relasi Akademik',
                'tenggat' => $relasi->created_at
                    ? $relasi->created_at->timezone('Asia/Makassar')->format('d/m/Y · H.i').' WITA'
                    : '-',
                'prioritas' => 'normal',
                'catatan' => 'Menunggu konfirmasi relasi akademik.',
            ];
        })->all();

        return $tugas;
    }

    /**
     * Ambil maksimal 5 pengajuan terbaru milik dosen untuk ringkasan dasbor.
     *
     * @return list<array<string, mixed>>
     */
    private static function pengajuanTerbaruDosen(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return Pengajuan::query()
            ->with(['layanan', 'dokumenSahSemua.berkas'])
            ->where('user_id', $user->id)
            ->where('status', '!=', StatusPengajuan::Dibatalkan)
            ->latest()
            ->take(5)
            ->get()
            ->map(function (Pengajuan $pengajuan) {
                $statusEnum = $pengajuan->status instanceof StatusPengajuan
                    ? $pengajuan->status
                    : StatusPengajuan::tryFrom((string) $pengajuan->status);
                $statusVal = $statusEnum?->value ?? (string) $pengajuan->status;
                $dokumenList = $pengajuan->dokumenSahSemua
                    ->filter(fn (Dokumen $dok): bool => $dok->punyaBerkasFisik())
                    ->values()
                    ->map(fn (Dokumen $dok): array => [
                        'id' => $dok->id,
                        'label' => $dok->labelJenisDokumen(),
                        'nomor_surat' => $dok->nomor_surat ?? '-',
                    ])
                    ->all();
                $dokumenPertama = $dokumenList[0] ?? null;

                return [
                    'id' => $pengajuan->id,
                    'nomor_tiket' => $pengajuan->nomor_tiket ?? 'DRAF',
                    'layanan' => $pengajuan->layanan?->nama ?? 'Layanan FRS',
                    'slug' => $pengajuan->layanan?->slug ?? '',
                    'status' => $statusVal,
                    'status_kode' => strtolower(str_replace(' ', '_', $statusVal)),
                    'status_label' => $statusEnum?->label() ?? $statusVal,
                    'is_draf' => $statusVal === StatusPengajuan::Draf->value,
                    'dokumen_id' => $dokumenPertama['id'] ?? null,
                    'punya_berkas' => $dokumenPertama !== null,
                    'dokumen_list' => $dokumenList,
                    'tanggal' => $pengajuan->created_at
                        ? $pengajuan->created_at->timezone('Asia/Makassar')->format('d/m/Y · H.i').' WITA'
                        : '-',
                ];
            })
            ->all();
    }

    /**
     * Ambil maksimal 3 pengumuman aktif (WITA) yang ditargetkan ke peran Dosen.
     *
     * @return list<array<string, mixed>>
     */
    private static function pengumumanTerbaruDosen(): array
    {
        if (! Schema::hasTable('konten_beranda')) {
            return [];
        }

        return KontenBeranda::query()
            ->aktifWita()
            ->untukPeran(['dosen'])
            ->orderByDesc('disematkan')
            ->orderByDesc('diterbitkan_pada')
            ->orderByDesc('id')
            ->take(3)
            ->get()
            ->map(function (KontenBeranda $konten) {
                $waktu = $konten->diterbitkan_pada ?? $konten->created_at;

                return [
                    'id' => $konten->id,
                    'judul' => $konten->judul,
                    'ringkasan' => $konten->ringkasan ?? '',
                    'disematkan' => (bool) $konten->disematkan,
                    'tanggal' => $waktu
                        ? Carbon::parse($waktu)->timezone('Asia/Makassar')->format('d/m/Y · H.i').' WITA'
                        : '-',
                ];
            })
            ->all();
    }

    /**
     * Hitung ringkasan mahasiswa bimbingan aktif (PA, Pembimbing 1, Pembimbing 2) dan permintaan menunggu.
     *
     * @return array{pa: int, pembimbing_1: int, pembimbing_2: int, total: int, menunggu_konfirmasi: int}
     */
    private static function ringkasanBimbinganDosen(?User $user): array
    {
        if (! $user) {
            return ['pa' => 0, 'pembimbing_1' => 0, 'pembimbing_2' => 0, 'total' => 0, 'menunggu_konfirmasi' => 0];
        }

        $relasiAktif = RelasiAkademik::query()
            ->where('dosen_id', $user->id)
            ->where('status', StatusRelasi::Dikonfirmasi->value)
            ->where(function ($q) {
                $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
            })
            ->get(['jenis']);

        $pa = $relasiAktif->filter(fn ($r) => ($r->jenis instanceof JenisRelasi ? $r->jenis->value : $r->jenis) === JenisRelasi::Pa->value)->count();
        $p1 = $relasiAktif->filter(fn ($r) => ($r->jenis instanceof JenisRelasi ? $r->jenis->value : $r->jenis) === JenisRelasi::Pembimbing1->value)->count();
        $p2 = $relasiAktif->filter(fn ($r) => ($r->jenis instanceof JenisRelasi ? $r->jenis->value : $r->jenis) === JenisRelasi::Pembimbing2->value)->count();

        $menunggu = RelasiAkademik::query()
            ->where('dosen_id', $user->id)
            ->where('status', StatusRelasi::MenungguKonfirmasi->value)
            ->count();

        return [
            'pa' => $pa,
            'pembimbing_1' => $p1,
            'pembimbing_2' => $p2,
            'total' => $pa + $p1 + $p2,
            'menunggu_konfirmasi' => $menunggu,
        ];
    }

    /**
     * Ambil maksimal 3 dokumen resmi berstatus Sah terbaru milik dosen (Persuratan & Disposisi Sarpras).
     *
     * @return list<array<string, mixed>>
     */
    private static function dokumenTerbaruDosen(?User $user): array
    {
        if (! $user) {
            return [];
        }

        return Dokumen::query()
            ->with(['pengajuan.layanan', 'peminjamanRuangan.ruangan', 'peminjamanInventaris', 'berkas'])
            ->where('status', StatusDokumen::Sah->value)
            ->where(function ($q) use ($user) {
                $q->whereHas('pengajuan', fn ($pq) => $pq->where('user_id', $user->id))
                    ->orWhereHas('peminjamanRuangan', fn ($rq) => $rq->where('user_id', $user->id))
                    ->orWhereHas('peminjamanInventaris', fn ($iq) => $iq->where('user_id', $user->id));
            })
            ->latest('diterbitkan_pada')
            ->take(3)
            ->get()
            ->map(function (Dokumen $dokumen) {
                if ($dokumen->pengajuan) {
                    $kategori = 'Persuratan';
                    $judul = $dokumen->labelJenisDokumen();
                } elseif ($dokumen->peminjamanRuangan) {
                    $kategori = 'Disposisi Ruangan';
                    $judul = 'Disposisi: '.($dokumen->peminjamanRuangan->ruangan?->nama ?? 'Ruangan');
                } elseif ($dokumen->peminjamanInventaris) {
                    $kategori = 'Disposisi Inventaris';
                    $judul = 'Disposisi Inventaris ('.$dokumen->peminjamanInventaris->nomor_peminjaman.')';
                } else {
                    $kategori = 'Dokumen Resmi';
                    $judul = $dokumen->jenis_dokumen ?? 'Surat Resmi';
                }

                return [
                    'id' => $dokumen->id,
                    'nomor_surat' => $dokumen->nomor_surat ?? '-',
                    'judul' => $judul,
                    'kategori' => $kategori,
                    'tanggal' => $dokumen->diterbitkan_pada
                        ? $dokumen->diterbitkan_pada->timezone('Asia/Makassar')->format('d/m/Y')
                        : '-',
                    'token_qr' => $dokumen->token_qr ?? '',
                    'bisa_unduh' => (bool) ($dokumen->berkas || $dokumen->path_berkas),
                ];
            })
            ->all();
    }
}
