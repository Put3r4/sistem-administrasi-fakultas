<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Models\Prodi;
use App\Services\LaporanEksporService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function __construct(
        protected LaporanEksporService $laporanEksporService
    ) {}

    /**
     * Tampilkan dasbor analitik dan laporan rekapitulasi data administrasi FRS UTS.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        if (! $user || ! $user->punyaPeran([PeranKode::SuperAdmin, PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan])) {
            abort(403, 'Akses ditolak. Anda tidak berwenang melihat laporan administrasi.');
        }

        $prodiFilter = $request->input('prodi', 'semua');
        $statusFilter = $request->input('status', 'semua');

        // Statistik Utama (hanya pengajuan resmi yang bukan Draf maupun Dibatalkan)
        $totalPengajuan = Pengajuan::bukanDrafAtauDibatalkan()->count();
        $totalSelesai = Pengajuan::where('status', StatusPengajuan::Selesai->value)->count();
        $totalDiproses = Pengajuan::whereIn('status', [
            StatusPengajuan::Diajukan->value,
            StatusPengajuan::DalamVerifikasi->value,
            StatusPengajuan::PerluRevisi->value,
            StatusPengajuan::Disetujui->value,
            StatusPengajuan::Diterbitkan->value,
        ])->count();
        $totalDitolak = Pengajuan::where('status', StatusPengajuan::Ditolak->value)->count();
        $totalDokumenSah = Dokumen::where('status', StatusDokumen::Sah->value)
            ->bukanSuratPersetujuanYudisium()
            ->count();

        // Rekapitulasi per Program Studi
        $daftarProdi = Prodi::orderBy('id')->get();
        $statistikProdi = [];
        foreach ($daftarProdi as $pr) {
            $count = Pengajuan::bukanDrafAtauDibatalkan()->where(function ($q) use ($pr) {
                $q->whereHas('user.profilMahasiswa', fn ($m) => $m->where('prodi_id', $pr->id))
                    ->orWhereHas('user.profilDosen', fn ($d) => $d->where('prodi_id', $pr->id));
            })->count();
            $statistikProdi[] = [
                'id' => $pr->id,
                'nama' => $pr->nama,
                'kode' => $pr->kode,
                'total' => $count,
            ];
        }

        // Rekapitulasi per Kelompok Layanan
        $kelompokLayanan = Layanan::selectRaw('kelompok, count(*) as jumlah_layanan')
            ->groupBy('kelompok')
            ->get();

        // Pengajuan Administrasi dengan Filter & Pagination
        $queryTerbaru = Pengajuan::with([
            'user.profilMahasiswa.prodi',
            'user.profilDosen.prodi',
            'layanan',
            'dokumen',
        ])->bukanDrafAtauDibatalkan();

        if ($prodiFilter !== 'semua') {
            $queryTerbaru->where(function ($q) use ($prodiFilter) {
                $q->whereHas('user.profilMahasiswa', fn ($m) => $m->where('prodi_id', $prodiFilter))
                    ->orWhereHas('user.profilDosen', fn ($d) => $d->where('prodi_id', $prodiFilter));
            });
        }

        if ($statusFilter !== 'semua') {
            match ($statusFilter) {
                'diajukan' => $queryTerbaru->where('status', StatusPengajuan::Diajukan->value),
                'diproses' => $queryTerbaru->whereIn('status', [
                    StatusPengajuan::DalamVerifikasi->value,
                    StatusPengajuan::PerluRevisi->value,
                    StatusPengajuan::Disetujui->value,
                    StatusPengajuan::Diterbitkan->value,
                ]),
                'selesai' => $queryTerbaru->where('status', StatusPengajuan::Selesai->value),
                'ditolak' => $queryTerbaru->where('status', StatusPengajuan::Ditolak->value),
                default => $queryTerbaru->where('status', $statusFilter),
            };
        }

        $pengajuanTerbaru = $queryTerbaru->latest()->paginate(10)->withQueryString();

        return view('dasbor.laporan.index', [
            'totalPengajuan' => $totalPengajuan,
            'totalSelesai' => $totalSelesai,
            'totalDiproses' => $totalDiproses,
            'totalDitolak' => $totalDitolak,
            'totalDokumenSah' => $totalDokumenSah,
            'daftarProdi' => $daftarProdi,
            'statistikProdi' => $statistikProdi,
            'kelompokLayanan' => $kelompokLayanan,
            'pengajuanTerbaru' => $pengajuanTerbaru,
            'prodiFilter' => $prodiFilter,
            'statusFilter' => $statusFilter,
        ]);
    }

    /**
     * Unduh berkas rekapitulasi pengajuan layanan dalam format spreadsheet XLSX.
     */
    public function ekspor(Request $request): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $prodi = $request->input('prodi');
        $status = $request->input('status');

        $binaryXlsx = $this->laporanEksporService->eksporPengajuanXlsx($user, $prodi, $status);
        $filename = 'rekap_administrasi_frs_uts_'.now('Asia/Makassar')->format('Ymd_His').'.xlsx';

        return response($binaryXlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
