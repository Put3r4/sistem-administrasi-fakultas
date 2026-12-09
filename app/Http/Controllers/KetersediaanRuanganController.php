<?php

namespace App\Http\Controllers;

use App\Models\Ruangan;
use App\Services\PeminjamanRuanganService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class KetersediaanRuanganController extends Controller
{
    public function __construct(
        protected PeminjamanRuanganService $ruanganService
    ) {}

    /**
     * Endpoint API JSON Ketersediaan Jadwal Ruangan (Harian atau Bulanan).
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'ruangan_id' => ['required', 'integer'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'bulan' => ['nullable', 'date_format:Y-m'],
            'mode' => ['nullable', 'string', 'in:publik,internal'],
        ], [
            'ruangan_id.required' => 'Parameter ruangan_id wajib disertakan.',
            'ruangan_id.integer' => 'Parameter ruangan_id harus berupa angka integer.',
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'bulan.date_format' => 'Format bulan harus YYYY-MM.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Parameter permintaan tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $ruangan = Ruangan::where('id', $request->input('ruangan_id'))
            ->where('aktif', true)
            ->first();

        if (! $ruangan) {
            return response()->json([
                'sukses' => false,
                'pesan' => 'Ruangan tidak ditemukan atau sedang tidak aktif.',
            ], 404);
        }

        $viewer = $request->user();
        $isGuest = ! $viewer;
        $modePublik = $isGuest || $request->input('mode') === 'publik';

        // 1. Mode Bulanan
        if ($request->filled('bulan')) {
            $tahunBulan = $request->input('bulan');
            $data = $this->ruanganService->ketersediaanBulan($ruangan->id, $tahunBulan, $viewer, $modePublik);

            return response()->json([
                'sukses' => true,
                'mode' => 'bulan',
                'data' => $data,
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        // 2. Mode Harian (Default ke hari ini jika tanggal tidak diisi)
        $tanggal = $request->input('tanggal', now('Asia/Makassar')->toDateString());
        $data = $this->ruanganService->ketersediaanTanggal($ruangan->id, $tanggal, $viewer, $modePublik);

        return response()->json([
            'sukses' => true,
            'mode' => 'tanggal',
            'data' => $data,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }
}
