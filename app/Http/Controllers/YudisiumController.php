<?php

namespace App\Http\Controllers;

use App\Services\YudisiumEksporService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class YudisiumController extends Controller
{
    /**
     * Unduh master spreadsheet yudisium 8 kolom baku (Khusus Admin Fakultas, Dekan, Super Admin).
     */
    public function eksporMaster(Request $request, YudisiumEksporService $service): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        $service->otorisasi($user);
        $binary = $service->eksporExcelBinary($user);
        $filename = 'MASTER_SKL_YUDISIUM_'.now()->format('Ymd_His').'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Content-Length' => strlen($binary),
        ]);
    }
}
