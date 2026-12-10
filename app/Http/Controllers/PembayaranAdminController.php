<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Enums\StatusPersyaratan;
use App\Enums\StatusTagihanMahasiswa;
use App\Models\AuditLog;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\TagihanMahasiswa;
use App\Services\PengajuanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PembayaranAdminController extends Controller
{
    /**
     * Kode layanan yang difokuskan pada menu verifikasi pembayaran.
     *
     * @var list<string>
     */
    public const KODE_LAYANAN_FOKUS = ['17_18', '15_16'];

    /**
     * Tampilkan antrean dan rekapitulasi verifikasi bukti pembayaran layanan administrasi
     * serta antrean Tagihan Praktikum/Skripsi.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak. Anda tidak berwenang mengakses antrean pembayaran.');
        }

        $sumber = $request->input('sumber', 'layanan');
        if (! in_array($sumber, ['layanan', 'tagihan'], true)) {
            $sumber = 'layanan';
        }

        // Kueri pengajuan berbayar: fokus Remedial & Yudisium
        $query = Pengajuan::with([
            'user.profilMahasiswa.prodi',
            'layanan',
            'berkas.persyaratan',
            'statusPersyaratan.persyaratan',
        ])->bukanDrafAtauDibatalkan()->where(function ($q) {
            $q->whereHas('layanan', function ($l) {
                $l->whereIn('kode', self::KODE_LAYANAN_FOKUS)
                    ->orWhere('slug', 'remedial')
                    ->orWhere('slug', 'yudisium');
            })->orWhereHas('statusPersyaratan.persyaratan', function ($p) {
                $p->whereIn('kode_slot', ['remedial_bukti_bayar', 'bukti_bayar_yudisium'])
                    ->orWhere('kode_slot', 'like', '%bayar%');
            });
        });

        // Filter Pencarian
        if ($request->filled('q')) {
            $cari = $request->input('q');
            $query->where(function ($q) use ($cari) {
                $q->where('nomor_tiket', 'like', "%{$cari}%")
                    ->orWhereHas('user', function ($u) use ($cari) {
                        $u->where('nama', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%"));
                    });
            });
        }

        // Filter Status Pembayaran
        $statusFilter = $request->input('status', 'semua');
        if ($statusFilter === 'menunggu') {
            $query->whereHas('statusPersyaratan', function ($sp) {
                $sp->whereHas('persyaratan', fn ($p) => $p->where('kode_slot', 'like', '%bayar%'))
                    ->where('status', StatusPersyaratan::Menunggu->value);
            });
        } elseif ($statusFilter === 'lunas') {
            $query->whereHas('statusPersyaratan', function ($sp) {
                $sp->whereHas('persyaratan', fn ($p) => $p->where('kode_slot', 'like', '%bayar%'))
                    ->where('status', StatusPersyaratan::Sesuai->value);
            });
        } elseif ($statusFilter === 'ditolak') {
            $query->whereHas('statusPersyaratan', function ($sp) {
                $sp->whereHas('persyaratan', fn ($p) => $p->where('kode_slot', 'like', '%bayar%'))
                    ->where('status', StatusPersyaratan::Ditolak->value);
            });
        }

        $daftarPengajuan = $query->latest()->paginate(15)->withQueryString();

        // Statistik layanan (Remedial & Yudisium)
        $semuaPengajuanBayar = Pengajuan::bukanDrafAtauDibatalkan()->where(function ($q) {
            $q->whereHas('layanan', fn ($l) => $l->whereIn('kode', self::KODE_LAYANAN_FOKUS)
                ->orWhere('slug', 'remedial')
                ->orWhere('slug', 'yudisium'))
                ->orWhereHas('statusPersyaratan.persyaratan', fn ($p) => $p->where('kode_slot', 'like', '%bayar%'));
        })->with(['statusPersyaratan.persyaratan', 'layanan'])->get();

        $menungguCount = 0;
        $lunasCount = 0;
        $ditolakCount = 0;
        $nominalLunasTotal = 0;

        foreach ($semuaPengajuanBayar as $p) {
            $statusBayar = $this->ambilStatusBayar($p);
            $nominal = $this->nominalPembayaranPengajuan($p);

            if ($statusBayar === 'lunas') {
                $lunasCount++;
                $nominalLunasTotal += $nominal;
            } elseif ($statusBayar === 'ditolak') {
                $ditolakCount++;
            } else {
                $menungguCount++;
            }
        }

        // Statistik + antrean Tagihan Praktikum / Skripsi
        $tagihanMenungguCount = 0;
        $tagihanLunasCount = 0;
        $tagihanNominalLunas = 0;
        $antreanTagihan = collect();

        if (Schema::hasTable('tagihan_mahasiswa')) {
            $tagihanMenungguCount = TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::MenungguVerifikasi->value)
                ->count();
            $tagihanLunasCount = TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::Lunas->value)
                ->count();
            $tagihanNominalLunas = (int) TagihanMahasiswa::query()
                ->where('status', StatusTagihanMahasiswa::Lunas->value)
                ->sum('nominal_total');

            $antreanTagihan = TagihanMahasiswa::query()
                ->with(['tagihan.periode', 'tagihanProdi.prodi', 'user.profilMahasiswa'])
                ->whereIn('status', [
                    StatusTagihanMahasiswa::MenungguVerifikasi->value,
                    StatusTagihanMahasiswa::PerluRevisi->value,
                ])
                ->when($request->filled('q'), function ($q) use ($request) {
                    $cari = trim((string) $request->input('q'));
                    $q->whereHas('user', function ($u) use ($cari): void {
                        $u->where('nama', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn ($m) => $m->where('nim', 'like', "%{$cari}%"));
                    });
                })
                ->orderByRaw("CASE WHEN status = 'menunggu_verifikasi' THEN 0 ELSE 1 END")
                ->orderByDesc('diajukan_pada')
                ->limit(20)
                ->get();
        }

        return view('dasbor.admin-fakultas.pembayaran', [
            'daftarPengajuan' => $daftarPengajuan,
            'menungguCount' => $menungguCount + $tagihanMenungguCount,
            'lunasCount' => $lunasCount + $tagihanLunasCount,
            'ditolakCount' => $ditolakCount,
            'nominalLunasTotal' => $nominalLunasTotal + $tagihanNominalLunas,
            'menungguLayananCount' => $menungguCount,
            'menungguTagihanCount' => $tagihanMenungguCount,
            'antreanTagihan' => $antreanTagihan,
            'sumber' => $sumber,
            'statusFilter' => $statusFilter,
            'cari' => $request->input('q', ''),
        ]);
    }

    /**
     * Konfirmasi pembayaran telah lunas oleh Admin Fakultas.
     */
    public function verifikasi(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak.');
        }

        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            abort(403, 'Pengajuan berstatus Draf atau Dibatalkan tidak dapat diverifikasi pembayarannya.');
        }

        $statusBayar = $this->temukanStatusSyaratBayar($pengajuan);
        if ($statusBayar) {
            $statusBayar->update([
                'status' => StatusPersyaratan::Sesuai,
                'catatan_revisi' => null,
                'diverifikasi_oleh' => $user->id,
                'diverifikasi_pada' => now(),
            ]);
        }

        $nominal = $this->nominalPembayaranPengajuan($pengajuan);
        $nominalFormatted = number_format($nominal, 0, ',', '.');

        $peranPelaku = $user->perans->first()?->kode ?? 'admin_fakultas';

        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'pelaku_id' => $user->id,
            'peran_pelaku' => $peranPelaku,
            'aksi' => 'Verifikasi Pembayaran',
            'status_dari' => $pengajuan->status->value,
            'status_ke' => $pengajuan->status->value,
            'catatan' => "Pembayaran administrasi sebesar Rp {$nominalFormatted} telah diverifikasi lunas oleh {$user->nama}.",
            'created_at' => now(),
        ]);

        AuditLog::catat(
            'verifikasi_pembayaran_lunas',
            'pengajuan',
            (string) $pengajuan->id,
            [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'nominal' => $nominal,
                'keterangan' => "Memvalidasi lunas bukti pembayaran pengajuan {$pengajuan->nomor_tiket} sebesar Rp {$nominalFormatted}",
            ],
            $user
        );

        return back()->with('sukses', "Pembayaran untuk tiket {$pengajuan->nomor_tiket} berhasil diverifikasi lunas.");
    }

    /**
     * Tolak bukti pembayaran dan minta unggah ulang dengan alasan wajib.
     */
    public function tolak(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak.');
        }

        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            abort(403, 'Pengajuan berstatus Draf atau Dibatalkan tidak dapat ditolak pembayarannya.');
        }

        $request->validate([
            'alasan_penolakan' => 'required|string|min:5|max:500',
        ], [
            'alasan_penolakan.required' => 'Alasan penolakan bukti pembayaran wajib diisi.',
            'alasan_penolakan.min' => 'Alasan penolakan minimal 5 karakter.',
        ]);

        $alasan = $request->input('alasan_penolakan');
        $statusBayar = $this->temukanStatusSyaratBayar($pengajuan);
        if ($statusBayar) {
            $statusBayar->update([
                'status' => StatusPersyaratan::Ditolak,
                'catatan_revisi' => $alasan,
                'diverifikasi_oleh' => $user->id,
                'diverifikasi_pada' => now(),
            ]);
        }

        $peranPelaku = $user->perans->first()?->kode ?? 'admin_fakultas';

        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'pelaku_id' => $user->id,
            'peran_pelaku' => $peranPelaku,
            'aksi' => 'Tolak Pembayaran',
            'status_dari' => $pengajuan->status->value,
            'status_ke' => $pengajuan->status->value,
            'catatan' => "Bukti pembayaran ditolak: {$alasan}. Pemohon diminta mengunggah ulang bukti transfer valid.",
            'created_at' => now(),
        ]);

        AuditLog::catat(
            'tolak_bukti_pembayaran',
            'pengajuan',
            (string) $pengajuan->id,
            [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'alasan' => $alasan,
            ],
            $user
        );

        return back()->with('sukses', "Bukti pembayaran tiket {$pengajuan->nomor_tiket} ditolak dan pemohon diminta melakukan revisi.");
    }

    /**
     * Dapatkan model StatusPersyaratanPengajuan untuk slot pembayaran.
     */
    protected function temukanStatusSyaratBayar(Pengajuan $pengajuan): ?StatusPersyaratanPengajuan
    {
        return $pengajuan->statusPersyaratan()->whereHas('persyaratan', function ($p) {
            $p->where('kode_slot', 'like', '%bayar%');
        })->first();
    }

    /**
     * Tentukan status pembayaran: 'lunas', 'ditolak', atau 'menunggu'.
     */
    protected function ambilStatusBayar(Pengajuan $pengajuan): string
    {
        $status = $this->temukanStatusSyaratBayar($pengajuan);
        if (! $status) {
            return 'menunggu';
        }

        if ($status->status === StatusPersyaratan::Sesuai) {
            return 'lunas';
        }
        if ($status->status === StatusPersyaratan::Ditolak) {
            return 'ditolak';
        }

        return 'menunggu';
    }

    /**
     * Hitung nominal pembayaran layanan (Remedial dinamis / Yudisium tetap).
     */
    protected function nominalPembayaranPengajuan(Pengajuan $pengajuan): int
    {
        $kolom = $pengajuan->kolom_kustom ?? [];
        $snapshot = $pengajuan->snapshot_data['data_form'] ?? [];
        $nominal = (int) ($kolom['nominal_bayar'] ?? $snapshot['nominal_bayar'] ?? 0);

        if ($nominal === 0 && isset($kolom['total_sks'])) {
            $nominal = PengajuanService::hitungBiayaRemedial((int) $kolom['total_sks']);
        }

        if ($nominal === 0 && ($pengajuan->layanan?->kode === '15_16' || $pengajuan->layanan?->slug === 'yudisium')) {
            $nominal = 500000;
        }

        return $nominal;
    }
}
