<?php

namespace App\Http\Controllers;

use App\Enums\JenisJabatan;
use App\Enums\StatusAkun;
use App\Http\Requests\AkhiriJabatanDosenRequest;
use App\Http\Requests\GantiJabatanDosenRequest;
use App\Http\Requests\SimpanJabatanDosenRequest;
use App\Models\AuditLog;
use App\Models\JabatanDosen;
use App\Models\Prodi;
use App\Models\User;
use App\Notifications\JabatanDiakhiri;
use App\Notifications\JabatanDitetapkan;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class JabatanDosenController extends Controller
{
    /**
     * Tampilkan kelola dan pemantauan jabatan dosen struktural per program studi.
     */
    public function index(): View
    {
        Gate::authorize('lihat-jabatan-dosen');

        $prodis = Prodi::orderBy('id')->get();

        $jabatanAktif = JabatanDosen::with(['dosen.profilDosen', 'prodi', 'ditetapkanOleh'])
            ->aktif()
            ->get();

        $riwayatJabatan = JabatanDosen::with(['dosen.profilDosen', 'prodi', 'ditetapkanOleh', 'diakhiriOleh'])
            ->whereNotNull('berakhir')
            ->where('berakhir', '<', now()->toDateString())
            ->orderByDesc('berakhir')
            ->orderByDesc('diakhiri_pada')
            ->paginate(10, ['*'], 'page_riwayat')
            ->withQueryString();

        $daftarDosenAktif = User::whereHas('perans', fn ($q) => $q->where('kode', 'dosen'))
            ->where('status_akun', StatusAkun::Aktif->value)
            ->with(['profilDosen.prodi', 'jabatanAktif.prodi'])
            ->orderByRaw('CASE WHEN diverifikasi_pada IS NOT NULL THEN 0 ELSE 1 END')
            ->orderBy('nama')
            ->get();

        $bisaKelola = Gate::allows('kelola-jabatan-dosen');

        return view('dasbor.jabatan-dosen.index', [
            'prodis' => $prodis,
            'jabatanAktif' => $jabatanAktif,
            'riwayatJabatan' => $riwayatJabatan,
            'daftarDosenAktif' => $daftarDosenAktif,
            'bisaKelola' => $bisaKelola,
        ]);
    }

    /**
     * Tetapkan jabatan dosen baru atau ganti pejabat lama jika alasan disertakan.
     */
    public function store(SimpanJabatanDosenRequest $request): RedirectResponse
    {
        Gate::authorize('kelola-jabatan-dosen');

        $validated = $request->validated();
        $tanggalMulai = $this->parseTanggal($validated['mulai'] ?? null);

        // Cari apakah ada pemegang aktif saat ini
        $pejabatAktif = JabatanDosen::where('prodi_id', $validated['prodi_id'])
            ->where('jenis', $validated['jenis'])
            ->where(function ($q) {
                $q->whereNull('berakhir')->orWhere('berakhir', '>=', now()->toDateString());
            })
            ->first();

        if ($pejabatAktif) {
            // Jika sudah ada pejabat aktif dan tidak ada alasan pergantian
            if (empty($validated['alasan'])) {
                return back()
                    ->withInput()
                    ->withErrors(['alasan' => 'Posisi ini sudah memiliki pejabat aktif. Sertakan alasan pengakhiran pejabat lama untuk mengganti.']);
            }

            // Ganti pejabat dalam satu transaksi atomik
            return DB::transaction(function () use ($pejabatAktif, $validated, $tanggalMulai) {
                $pejabatLamaDosen = $pejabatAktif->dosen;
                $alasan = $validated['alasan'];

                // 1. Akhiri jabatan lama
                $tanggalBerakhir = Carbon::parse($tanggalMulai)->isPast()
                    ? Carbon::parse($tanggalMulai)->subDay()->toDateString()
                    : now()->subDay()->toDateString();

                $pejabatAktif->update([
                    'berakhir' => $tanggalBerakhir,
                    'diakhiri_pada' => now(),
                    'diakhiri_oleh' => auth()->id(),
                    'alasan_pengakhiran' => $alasan,
                ]);

                // Notifikasi ke dosen lama
                if ($pejabatLamaDosen) {
                    $pejabatLamaDosen->notify(new JabatanDiakhiri($pejabatAktif, $alasan));
                }

                // Audit log pengakhiran
                AuditLog::catat(
                    aksi: 'akhiri_jabatan_dosen',
                    objekTipe: JabatanDosen::class,
                    objekId: (string) $pejabatAktif->id,
                    data: [
                        'dosen_id' => $pejabatAktif->dosen_id,
                        'jenis' => $pejabatAktif->jenis instanceof JenisJabatan ? $pejabatAktif->jenis->value : $pejabatAktif->jenis,
                        'prodi_id' => $pejabatAktif->prodi_id,
                        'alasan' => $alasan,
                        'keterangan' => 'Diakhiri karena pergantian pejabat baru',
                    ]
                );

                // 2. Buat jabatan baru
                $jabatanBaru = JabatanDosen::create([
                    'dosen_id' => $validated['dosen_id'],
                    'jenis' => $validated['jenis'],
                    'prodi_id' => $validated['prodi_id'],
                    'nama_lab' => $validated['nama_lab'] ?? null,
                    'mulai' => $tanggalMulai,
                    'ditetapkan_oleh' => auth()->id(),
                ]);

                // Notifikasi ke dosen baru
                $dosenBaru = User::find($validated['dosen_id']);
                if ($dosenBaru) {
                    $dosenBaru->notify(new JabatanDitetapkan($jabatanBaru));
                }

                // Audit log pergantian
                AuditLog::catat(
                    aksi: 'ganti_jabatan_dosen',
                    objekTipe: JabatanDosen::class,
                    objekId: (string) $jabatanBaru->id,
                    data: [
                        'pejabat_lama_id' => $pejabatAktif->dosen_id,
                        'pejabat_baru_id' => $jabatanBaru->dosen_id,
                        'jenis' => $validated['jenis'],
                        'prodi_id' => $jabatanBaru->prodi_id,
                        'alasan' => $alasan,
                    ]
                );

                return back()->with('status', 'Pejabat struktural berhasil diganti dalam satu transaksi.');
            });
        }

        // Jika belum ada pejabat aktif, buat baru langsung
        return DB::transaction(function () use ($validated, $tanggalMulai) {
            $jabatan = JabatanDosen::create([
                'dosen_id' => $validated['dosen_id'],
                'jenis' => $validated['jenis'],
                'prodi_id' => $validated['prodi_id'],
                'nama_lab' => $validated['nama_lab'] ?? null,
                'mulai' => $tanggalMulai,
                'ditetapkan_oleh' => auth()->id(),
            ]);

            $dosen = User::find($validated['dosen_id']);
            if ($dosen) {
                $dosen->notify(new JabatanDitetapkan($jabatan));
            }

            AuditLog::catat(
                aksi: 'tetapkan_jabatan_dosen',
                objekTipe: JabatanDosen::class,
                objekId: (string) $jabatan->id,
                data: [
                    'dosen_id' => $jabatan->dosen_id,
                    'jenis' => $validated['jenis'],
                    'prodi_id' => $jabatan->prodi_id,
                ]
            );

            return back()->with('status', 'Jabatan dosen berhasil ditetapkan.');
        });
    }

    /**
     * Ganti pejabat struktural yang sedang aktif secara eksplisit (atomik).
     */
    public function ganti(GantiJabatanDosenRequest $request): RedirectResponse
    {
        Gate::authorize('kelola-jabatan-dosen');

        $validated = $request->validated();
        $tanggalMulai = $this->parseTanggal($validated['mulai'] ?? null);

        $jabatanLama = JabatanDosen::findOrFail($validated['jabatan_lama_id']);

        return DB::transaction(function () use ($jabatanLama, $validated, $tanggalMulai) {
            $pejabatLamaDosen = $jabatanLama->dosen;
            $alasan = $validated['alasan'];

            // 1. Akhiri jabatan lama
            $tanggalBerakhir = Carbon::parse($tanggalMulai)->isPast()
                ? Carbon::parse($tanggalMulai)->subDay()->toDateString()
                : now()->subDay()->toDateString();

            $jabatanLama->update([
                'berakhir' => $tanggalBerakhir,
                'diakhiri_pada' => now(),
                'diakhiri_oleh' => auth()->id(),
                'alasan_pengakhiran' => $alasan,
            ]);

            if ($pejabatLamaDosen) {
                $pejabatLamaDosen->notify(new JabatanDiakhiri($jabatanLama, $alasan));
            }

            AuditLog::catat(
                aksi: 'akhiri_jabatan_dosen',
                objekTipe: JabatanDosen::class,
                objekId: (string) $jabatanLama->id,
                data: [
                    'dosen_id' => $jabatanLama->dosen_id,
                    'jenis' => $jabatanLama->jenis instanceof JenisJabatan ? $jabatanLama->jenis->value : $jabatanLama->jenis,
                    'prodi_id' => $jabatanLama->prodi_id,
                    'alasan' => $alasan,
                    'keterangan' => 'Diakhiri karena pergantian pejabat baru',
                ]
            );

            // 2. Buat jabatan baru
            $jabatanBaru = JabatanDosen::create([
                'dosen_id' => $validated['dosen_baru_id'],
                'jenis' => $jabatanLama->jenis,
                'prodi_id' => $jabatanLama->prodi_id,
                'nama_lab' => $validated['nama_lab'] ?? $jabatanLama->nama_lab,
                'mulai' => $tanggalMulai,
                'ditetapkan_oleh' => auth()->id(),
            ]);

            $dosenBaru = User::find($validated['dosen_baru_id']);
            if ($dosenBaru) {
                $dosenBaru->notify(new JabatanDitetapkan($jabatanBaru));
            }

            AuditLog::catat(
                aksi: 'ganti_jabatan_dosen',
                objekTipe: JabatanDosen::class,
                objekId: (string) $jabatanBaru->id,
                data: [
                    'pejabat_lama_id' => $jabatanLama->dosen_id,
                    'pejabat_baru_id' => $jabatanBaru->dosen_id,
                    'jenis' => $jabatanBaru->jenis instanceof JenisJabatan ? $jabatanBaru->jenis->value : $jabatanBaru->jenis,
                    'prodi_id' => $jabatanBaru->prodi_id,
                    'alasan' => $alasan,
                ]
            );

            return back()->with('status', 'Pejabat struktural berhasil diganti dalam satu transaksi.');
        });
    }

    /**
     * Akhiri masa jabatan pejabat struktural aktif dengan alasan wajib.
     */
    public function akhiri(AkhiriJabatanDosenRequest $request, JabatanDosen $jabatan): RedirectResponse
    {
        Gate::authorize('kelola-jabatan-dosen');

        $validated = $request->validated();
        $alasan = $validated['alasan'];

        return DB::transaction(function () use ($jabatan, $alasan) {
            $pejabatDosen = $jabatan->dosen;

            $jabatan->update([
                'berakhir' => now()->subDay()->toDateString(),
                'diakhiri_pada' => now(),
                'diakhiri_oleh' => auth()->id(),
                'alasan_pengakhiran' => $alasan,
            ]);

            if ($pejabatDosen) {
                $pejabatDosen->notify(new JabatanDiakhiri($jabatan, $alasan));
            }

            AuditLog::catat(
                aksi: 'akhiri_jabatan_dosen',
                objekTipe: JabatanDosen::class,
                objekId: (string) $jabatan->id,
                data: [
                    'dosen_id' => $jabatan->dosen_id,
                    'jenis' => $jabatan->jenis instanceof JenisJabatan ? $jabatan->jenis->value : $jabatan->jenis,
                    'prodi_id' => $jabatan->prodi_id,
                    'alasan' => $alasan,
                ]
            );

            return back()->with('status', 'Jabatan dosen berhasil diakhiri.');
        });
    }

    /**
     * Parse tanggal dari format dd/mm/yyyy atau standar ISO menjadi Y-m-d.
     */
    protected function parseTanggal(?string $tanggal): string
    {
        if (empty($tanggal)) {
            return now()->toDateString();
        }

        try {
            if (str_contains($tanggal, '/')) {
                return Carbon::createFromFormat('d/m/Y', trim($tanggal))->format('Y-m-d');
            }

            return Carbon::parse($tanggal)->format('Y-m-d');
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }
}
