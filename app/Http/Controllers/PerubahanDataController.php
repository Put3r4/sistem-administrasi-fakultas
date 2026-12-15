<?php

namespace App\Http\Controllers;

use App\Http\Requests\AjukanPerubahanDataRequest;
use App\Models\PermohonanPerubahanData;
use App\Services\PerubahanDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PerubahanDataController extends Controller
{
    public function __construct(protected PerubahanDataService $perubahanDataService) {}

    /**
     * Kirim permohonan perubahan data identitas oleh pemilik akun.
     */
    public function store(AjukanPerubahanDataRequest $request): RedirectResponse
    {
        $this->perubahanDataService->ajukan(
            $request->user(),
            $request->nilaiBaru(),
            (string) $request->validated('alasan'),
            $request->file('bukti'),
        );

        return redirect()->to(route('profil').'#perubahan-data')->with(
            'status',
            'Permohonan perubahan data telah dikirim. Data Anda baru berubah setelah disetujui Admin Fakultas atau Super Admin.'
        );
    }

    /**
     * Batalkan permohonan milik sendiri selama masih menunggu keputusan.
     */
    public function batal(Request $request, PermohonanPerubahanData $permohonan): RedirectResponse
    {
        $this->perubahanDataService->batalkan($permohonan, $request->user());

        return redirect()->to(route('profil').'#perubahan-data')->with('status', 'Permohonan perubahan data dibatalkan.');
    }
}
