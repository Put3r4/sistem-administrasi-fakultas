<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\Pengajuan;
use App\Services\YudisiumService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class YudisiumMahasiswaController extends Controller
{
    public function __construct(protected YudisiumService $yudisiumService) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $layanan = Layanan::query()->where('kode', YudisiumService::KODE_LAYANAN_YUDISIUM)->first();

        $pengajuan = $layanan ? $user->pengajuan()->where('layanan_id', $layanan->id)->latest('created_at')->first() : null;
        $pengajuan?->loadMissing(['yudisium', 'layanan.persyaratan', 'penilaianPa.persyaratan']);
        $pengajuan?->yudisium?->loadMissing(['pengajuanTurnitin', 'dokumenPersetujuan']);

        $daftarTurnitin = $pengajuan?->yudisium
            ? $this->yudisiumService->daftarTurnitinPilihan($user, (string) ($pengajuan->yudisium->judul_skripsi_id ?? ''))
            : [];

        return view('dasbor.mahasiswa.yudisium', [
            'layanan' => $layanan,
            'pengajuan' => $pengajuan,
            'pendaftaran' => $pengajuan?->yudisium,
            'daftarTurnitin' => $daftarTurnitin,
        ]);
    }

    public function kirimKePa(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->yudisiumService->kirimKePa($pengajuan, $request->user());

        return back()->with('status', 'Berkas yudisium berhasil dikirim ke Dosen PA untuk diverifikasi.');
    }

    public function pilihTurnitin(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'pengajuan_turnitin_id' => ['required', 'string'],
        ]);

        $this->yudisiumService->pilihTurnitin($pengajuan, $request->user(), $validated['pengajuan_turnitin_id']);

        return back()->with('status', 'Bukti Turnitin dipilih dari pengajuan Turnitin Anda.');
    }
}
