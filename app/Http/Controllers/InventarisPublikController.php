<?php

namespace App\Http\Controllers;

use App\Models\Inventaris;
use Illuminate\View\View;

class InventarisPublikController extends Controller
{
    /**
     * Tampilkan detail inventaris publik dari token QR (tanpa login).
     */
    public function tunjukkan(string $token): View
    {
        $inventaris = Inventaris::query()
            ->with(['kategori', 'ruangan', 'kelengkapan'])
            ->where('token_qr', $token)
            ->firstOrFail();

        return view('beranda.inventaris-publik', [
            'inventaris' => $inventaris,
        ]);
    }
}
