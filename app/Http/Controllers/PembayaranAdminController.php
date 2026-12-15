<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Enums\StatusPersyaratan;
use App\Models\AuditLog;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\StatusPersyaratanPengajuan;
use App\Services\PengajuanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PembayaranAdminController extends Controller
{
    /**
     * Tampilkan antrean dan rekapitulasi verifikasi bukti pembayaran layanan administrasi.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas])) {
            abort(403, 'Akses ditolak. Anda tidak berwenang mengakses antrean pembayaran.');
        }

        // Kueri pengajuan berbayar (khususnya remedial atau yang memiliki slot berkas bayar)
        $query = Pengajuan::with([
            'user.profilMahasiswa.prodi',
            'layanan',
            'berkas.persyaratan',
            'statusPersyaratan.persyaratan',
        ])->bukanDrafAtauDibatalkan()->where(function ($q) {
            $q->whereHas('layanan', function ($l) {
                $l->where('slug', 'remedial')->orWhere('kode', '17_18');
            })->orWhereHas('statusPersyaratan.persyaratan', function ($p) {
                $p->where('kode_slot', 'like', '%bayar%');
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

        // Hitung Statistik (hanya pengajuan resmi yang bukan Draf maupun Dibatalkan)
        $semuaPengajuanBayar = Pengajuan::bukanDrafAtauDibatalkan()->where(function ($q) {
            $q->whereHas('layanan', fn ($l) => $l->where('slug', 'remedial')->orWhere('kode', '17_18'))
                ->orWhereHas('statusPersyaratan.persyaratan', fn ($p) => $p->where('kode_slot', 'like', '%bayar%'));
        })->with(['statusPersyaratan.persyaratan'])->get();

        $menungguCount = 0;
        $lunasCount = 0;
        $ditolakCount = 0;
        $nominalLunasTotal = 0;

        foreach ($semuaPengajuanBayar as $p) {
            $statusBayar = $this->ambilStatusBayar($p);
            $nominal = (int) ($p->kolom_kustom['nominal_bayar'] ?? 0);
            if ($nominal === 0 && isset($p->kolom_kustom['total_sks'])) {
                $nominal = PengajuanService::hitungBiayaRemedial((int) $p->kolom_kustom['total_sks']);
            }

            if ($statusBayar === 'lunas') {
                $lunasCount++;
                $nominalLunasTotal += $nominal;
            } elseif ($statusBayar === 'ditolak') {
                $ditolakCount++;
            } else {
                $menungguCount++;
            }
        }

        return view('dasbor.admin-fakultas.pembayaran', [
            'daftarPengajuan' => $daftarPengajuan,
            'menungguCount' => $menungguCount,
            'lunasCount' => $lunasCount,
            'ditolakCount' => $ditolakCount,
            'nominalLunasTotal' => $nominalLunasTotal,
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

        $nominal = (int) ($pengajuan->kolom_kustom['nominal_bayar'] ?? 0);
        if ($nominal === 0 && isset($pengajuan->kolom_kustom['total_sks'])) {
            $nominal = PengajuanService::hitungBiayaRemedial((int) $pengajuan->kolom_kustom['total_sks']);
        }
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
}
