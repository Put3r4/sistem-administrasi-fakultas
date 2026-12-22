<?php

namespace App\Http\Controllers;

use App\Enums\PeranKode;
use App\Models\AuditLog;
use App\Services\PerubahanDataService;
use App\Support\UrutanTabel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    /**
     * Tampilkan riwayat audit log trail aktivitas sistem.
     * Dapat diakses oleh Super Admin (lihat semua) dan Dekan (lihat saja).
     */
    public function index(Request $request): View
    {
        $query = AuditLog::with('user');

        // Log perubahan identitas langsung hanya terlihat oleh Super Admin
        $bolehLihatLogKhusus = (bool) $request->user()?->punyaPeran(PeranKode::SuperAdmin);
        if (! $bolehLihatLogKhusus) {
            $query->where('aksi', '!=', PerubahanDataService::AKSI_UBAH_LANGSUNG);
        }

        // Filter Aksi
        if ($request->filled('aksi')) {
            $query->where('aksi', $request->input('aksi'));
        }

        // Filter Pelaku (ID pengguna atau nama pelaku)
        if ($request->filled('pelaku')) {
            $pelaku = trim($request->input('pelaku'));
            $query->where(function ($q) use ($pelaku) {
                $q->where('nama_pelaku', 'like', "%{$pelaku}%")
                    ->orWhere('user_id', $pelaku);
            });
        }

        // Filter Rentang Tanggal Mulai (dd/mm/yyyy atau yyyy-mm-dd)
        if ($request->filled('tanggal_mulai')) {
            try {
                $rawMulai = trim($request->input('tanggal_mulai'));
                $mulai = str_contains($rawMulai, '/')
                    ? Carbon::createFromFormat('d/m/Y', $rawMulai)->startOfDay()
                    : Carbon::parse($rawMulai)->startOfDay();
                $query->where('created_at', '>=', $mulai);
            } catch (\Throwable) {
                // Abaikan jika format tidak valid
            }
        }

        // Filter Rentang Tanggal Selesai (dd/mm/yyyy atau yyyy-mm-dd)
        if ($request->filled('tanggal_selesai')) {
            try {
                $rawSelesai = trim($request->input('tanggal_selesai'));
                $selesai = str_contains($rawSelesai, '/')
                    ? Carbon::createFromFormat('d/m/Y', $rawSelesai)->endOfDay()
                    : Carbon::parse($rawSelesai)->endOfDay();
                $query->where('created_at', '<=', $selesai);
            } catch (\Throwable) {
                // Abaikan jika format tidak valid
            }
        }

        // Pencarian Bebas (Aksi, Objek, ID, IP)
        if ($request->filled('q')) {
            $cari = trim($request->input('q'));
            $cariAksi = preg_replace('/\s+/', '_', mb_strtolower($cari, 'UTF-8')) ?? '';
            $query->where(function ($sub) use ($cari, $cariAksi) {
                $sub->where('aksi', 'like', "%{$cari}%")
                    ->when($cariAksi !== '' && $cariAksi !== $cari, fn ($q) => $q->orWhere('aksi', 'like', "%{$cariAksi}%"))
                    ->orWhere('nama_pelaku', 'like', "%{$cari}%")
                    ->orWhere('objek_tipe', 'like', "%{$cari}%")
                    ->orWhere('objek_id', 'like', "%{$cari}%")
                    ->orWhere('data', 'like', "%{$cari}%");
            });
        }

        $perPageInput = (int) $request->input('per_page', 10);
        $perPage = in_array($perPageInput, [10, 20, 50, 100], true) ? $perPageInput : 10;

        UrutanTabel::terapkan($query, $request, [
            'waktu' => 'created_at',
            'aksi' => 'aksi',
            'pelaku' => 'nama_pelaku',
        ], 'waktu', 'desc');

        $logs = $query->paginate($perPage)->withQueryString();

        // Daftar aksi unik [kode => label] untuk dropdown filter, diurutkan menurut label tampilan
        $daftarAksi = AuditLog::select('aksi')
            ->when(! $bolehLihatLogKhusus, fn ($q) => $q->where('aksi', '!=', PerubahanDataService::AKSI_UBAH_LANGSUNG))
            ->distinct()
            ->pluck('aksi')
            ->mapWithKeys(fn (string $aksi): array => [$aksi => AuditLog::formatAksi($aksi)])
            ->sort(SORT_NATURAL | SORT_FLAG_CASE);

        return view('dasbor.audit-log.index', [
            'logs' => $logs,
            'daftarAksi' => $daftarAksi,
            'perPage' => $perPage,
        ]);
    }
}
