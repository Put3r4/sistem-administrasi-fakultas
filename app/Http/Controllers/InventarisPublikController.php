<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Models\Inventaris;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventarisPublikController extends Controller
{
    /**
     * Tampilkan detail inventaris dari token QR.
     * Hanya dapat diakses oleh Super Admin, Admin Fakultas, Dekan, dan Wakil Dekan.
     */
    public function tunjukkan(Request $request, string $token): View
    {
        $user = $request->user();

        if (! $user || ! $user->punyaPeran([
            PeranKode::SuperAdmin,
            PeranKode::AdminFakultas,
            PeranKode::Dekan,
            PeranKode::WakilDekan,
        ])) {
            abort(403, 'Akses ditolak. Kode QR inventaris hanya dapat diakses oleh Admin Fakultas, Dekan, Wakil Dekan, dan Super Admin.');
        }

        $inventaris = Inventaris::query()
            ->with(['kategori', 'ruangan', 'kelengkapan'])
            ->where('token_qr', $token)
            ->firstOrFail();

        return view('beranda.inventaris-publik', [
            'inventaris' => $inventaris,
        ]);
    }
}
