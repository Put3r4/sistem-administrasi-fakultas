<?php

namespace App\Http\Controllers\MasterData;

use App\Enums\StatusOrmawa;
use App\Http\Controllers\Controller;
use App\Models\Inventaris;
use App\Models\KategoriInventaris;
use App\Models\MasterItemTagihan;
use App\Models\Ormawa;
use App\Models\OrmawaDokumen;
use App\Models\Prodi;
use App\Models\RekeningTagihanProdi;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MasterDataOverviewController extends Controller
{
    /**
     * Tampilkan halaman ikhtisar seluruh master data Fakultas Rekayasa Sistem.
     */
    public function index(Request $request): View
    {
        $totalProdi = Prodi::count();
        $totalRuangan = Ruangan::count();
        $totalRuanganAktif = Ruangan::where('aktif', true)->count();
        $totalKategori = KategoriInventaris::count();
        $totalInventaris = Inventaris::sum('total');
        $totalTersedia = Inventaris::sum('tersedia');
        $totalOrmawa = Ormawa::count();
        $totalOrmawaAktif = Ormawa::where('status', StatusOrmawa::Aktif->value)->count();
        $totalDokumenOrmawa = OrmawaDokumen::count();
        $totalRekeningProdi = RekeningTagihanProdi::count();
        $totalItemTagihan = MasterItemTagihan::count();

        return view('dasbor.master-data.index', [
            'totalProdi' => $totalProdi,
            'totalRuangan' => $totalRuangan,
            'totalRuanganAktif' => $totalRuanganAktif,
            'totalKategori' => $totalKategori,
            'totalInventaris' => $totalInventaris,
            'totalTersedia' => $totalTersedia,
            'totalOrmawa' => $totalOrmawa,
            'totalOrmawaAktif' => $totalOrmawaAktif,
            'totalDokumenOrmawa' => $totalDokumenOrmawa,
            'totalRekeningProdi' => $totalRekeningProdi,
            'totalItemTagihan' => $totalItemTagihan,
        ]);
    }
}
