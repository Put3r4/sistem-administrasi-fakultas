<?php

namespace App\Http\Controllers;

use App\Enums\KategoriNomorSurat;
use App\Http\Requests\SimpanPenomoranSuratRequest;
use App\Models\AgendaKalender;
use App\Models\AuditLog;
use App\Models\JadwalLayanan;
use App\Models\Layanan;
use App\Models\PeriodeAkademik;
use App\Services\PenomoranService;
use App\Support\MenuHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PeriodeAkademikController extends Controller
{
    /**
     * Tampilkan antarmuka manajemen dan pemantauan Periode Akademik & Jadwal Layanan.
     */
    public function index(Request $request): View
    {
        Gate::authorize('lihat-periode-akademik');

        $semuaPeriode = PeriodeAkademik::orderBy('tahun_mulai', 'desc')
            ->orderBy('semester', 'desc')
            ->get();

        $periodeAktif = PeriodeAkademik::aktif();

        $periodeIdDipilih = $request->query('periode_id');
        $periodeDipilih = $periodeIdDipilih
            ? PeriodeAkademik::find($periodeIdDipilih)
            : ($periodeAktif ?? $semuaPeriode->first());

        $layananList = Layanan::orderBy('urutan')->get();

        $jadwalMap = $periodeDipilih
            ? $periodeDipilih->jadwalLayanan()->get()->keyBy('layanan_id')
            : collect();

        $agendaList = $periodeDipilih
            ? $periodeDipilih->agenda()->orderBy('tanggal_mulai')->get()
            : collect();

        $bisaUbah = Gate::allows('kelola-periode-akademik');
        $bisaLihatPenomoran = Gate::allows('lihat-penomoran-surat');
        $bisaKelolaPenomoran = Gate::allows('kelola-penomoran-surat');
        $penomoran = app(PenomoranService::class);
        $tahunDasar = (int) now('Asia/Makassar')->year;
        $daftarTahun = collect(range($tahunDasar - 1, $tahunDasar + 4))
            ->merge($semuaPeriode->pluck('tahun_mulai'))
            ->map(fn ($tahun): int => (int) $tahun)
            ->unique()
            ->sort()
            ->values();

        $tahunDipilih = (int) ($request->query('tahun') ?: ($periodeAktif?->tahun_mulai ?? $tahunDasar));
        if (! $daftarTahun->contains($tahunDipilih)) {
            $daftarTahun = $daftarTahun->push($tahunDipilih)->sort()->values();
        }

        $tahunPenomoranDipilih = (int) ($request->query('tahun_penomoran') ?: ($request->query('tahun') ?: $tahunDasar));
        if (! $daftarTahun->contains($tahunPenomoranDipilih)) {
            $daftarTahun = $daftarTahun->push($tahunPenomoranDipilih)->sort()->values();
        }

        $nomorBerikutnyaPerTahun = [];
        foreach ($daftarTahun as $tahun) {
            $barisTahun = [];
            foreach (KategoriNomorSurat::cases() as $kategori) {
                $barisTahun[$kategori->value] = $penomoran->formatNomorUrut(
                    $penomoran->nomorUrutBerikutnya((int) $tahun, $kategori)
                );
            }
            $nomorBerikutnyaPerTahun[$tahun] = $barisTahun;
        }

        $ringkasanPenomoran = $bisaLihatPenomoran
            ? $penomoran->ringkasanPenghitungPerTahun($tahunPenomoranDipilih)
            : [];
        $riwayatPenomoran = $bisaLihatPenomoran
            ? $penomoran->riwayatPenyesuaianNomor($tahunPenomoranDipilih)
            : collect();

        return view('dasbor.periode-akademik.index', [
            'semuaPeriode' => $semuaPeriode,
            'periodeAktif' => $periodeAktif,
            'periodeDipilih' => $periodeDipilih,
            'layananList' => $layananList,
            'jadwalMap' => $jadwalMap,
            'agendaList' => $agendaList,
            'bisaUbah' => $bisaUbah,
            'bisaLihatPenomoran' => $bisaLihatPenomoran,
            'bisaKelolaPenomoran' => $bisaKelolaPenomoran,
            'daftarTahun' => $daftarTahun,
            'tahunDipilih' => $tahunDipilih,
            'tahunPenomoranDipilih' => $tahunPenomoranDipilih,
            'tahunKalenderAktif' => $tahunDasar,
            'periodePadaTahun' => $semuaPeriode->where('tahun_mulai', $tahunDipilih)->values(),
            'nomorBerikutnyaPerTahun' => $nomorBerikutnyaPerTahun,
            'ringkasanPenomoran' => $ringkasanPenomoran,
            'riwayatPenomoran' => $riwayatPenomoran,
        ]);
    }

    /**
     * Simpan periode akademik baru.
     */
    public function storePeriode(Request $request): RedirectResponse
    {
        Gate::authorize('kelola-periode-akademik');

        $validated = $request->validate([
            'nama' => 'required|string|max:50|unique:periode_akademik,nama',
            'tahun_mulai' => 'required|integer|min:2020|max:2050',
            'tahun_selesai' => 'required|integer|gte:tahun_mulai|max:2050',
            'semester' => 'required|in:ganjil,genap',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'is_active' => 'nullable|boolean',
        ], [
            'nama.unique' => 'Nama periode akademik sudah terdaftar.',
            'tahun_selesai.gte' => 'Tahun selesai tidak boleh mendahului tahun mulai.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        if ((int) $validated['tahun_selesai'] !== (int) $validated['tahun_mulai'] + 1) {
            return back()->withErrors([
                'tahun_selesai' => 'Tahun selesai harus tepat satu tahun setelah tahun mulai.',
            ])->withInput();
        }

        $isActive = $request->boolean('is_active');
        $this->pastikanKonfirmasiPeriodeBerjalan($request, $isActive);
        $pelaku = Auth::user();

        $periode = DB::transaction(function () use ($validated, $isActive, $pelaku) {
            if ($isActive) {
                PeriodeAkademik::where('is_active', true)->update(['is_active' => false]);
            }

            $model = PeriodeAkademik::create([
                'nama' => $validated['nama'],
                'tahun_mulai' => $validated['tahun_mulai'],
                'tahun_selesai' => $validated['tahun_selesai'],
                'semester' => $validated['semester'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'is_active' => $isActive,
            ]);

            AuditLog::catat(
                'tambah_periode_akademik',
                PeriodeAkademik::class,
                (string) $model->id,
                [
                    'nama' => $model->nama,
                    'is_active' => $isActive,
                    'tanggal_mulai' => $model->tanggal_mulai?->format('Y-m-d'),
                    'tanggal_selesai' => $model->tanggal_selesai?->format('Y-m-d'),
                ],
                $pelaku
            );

            return $model;
        });

        return $this->redirectPeriode($periode, "Periode akademik '{$periode->nama}' berhasil ditambahkan.");
    }

    /**
     * Perbarui data periode akademik.
     */
    public function updatePeriode(Request $request, PeriodeAkademik $periode): RedirectResponse
    {
        Gate::authorize('kelola-periode-akademik');

        $validated = $request->validate([
            'nama' => "required|string|max:50|unique:periode_akademik,nama,{$periode->id}",
            'tahun_mulai' => 'required|integer|min:2020|max:2050',
            'tahun_selesai' => 'required|integer|gte:tahun_mulai|max:2050',
            'semester' => 'required|in:'.($periode->semester === 'pendek' ? 'ganjil,genap,pendek' : 'ganjil,genap'),
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'is_active' => 'nullable|boolean',
        ], [
            'nama.unique' => 'Nama periode akademik sudah digunakan oleh periode lain.',
            'tahun_selesai.gte' => 'Tahun selesai tidak boleh mendahului tahun mulai.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ]);

        if ((int) $validated['tahun_selesai'] !== (int) $validated['tahun_mulai'] + 1) {
            return back()->withErrors([
                'tahun_selesai' => 'Tahun selesai harus tepat satu tahun setelah tahun mulai.',
            ])->withInput();
        }

        $isActive = $request->boolean('is_active');
        $this->pastikanKonfirmasiPeriodeBerjalan($request, $isActive && ! $periode->is_active);
        $pelaku = Auth::user();

        DB::transaction(function () use ($periode, $validated, $isActive, $pelaku) {
            $dataLama = $periode->toArray();

            if ($isActive && ! $periode->is_active) {
                PeriodeAkademik::where('id', '!=', $periode->id)->where('is_active', true)->update(['is_active' => false]);
            }

            $periode->update([
                'nama' => $validated['nama'],
                'tahun_mulai' => $validated['tahun_mulai'],
                'tahun_selesai' => $validated['tahun_selesai'],
                'semester' => $validated['semester'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'is_active' => $isActive,
            ]);

            AuditLog::catat(
                'ubah_periode_akademik',
                PeriodeAkademik::class,
                (string) $periode->id,
                [
                    'sebelum' => $dataLama,
                    'sesudah' => $periode->fresh()->toArray(),
                ],
                $pelaku
            );
        });

        return $this->redirectPeriode($periode, "Periode akademik '{$periode->nama}' berhasil diperbarui.");
    }

    /**
     * Aktifkan periode akademik secara tunggal dan eksklusif.
     */
    public function aktifkanPeriode(Request $request, PeriodeAkademik $periode): RedirectResponse
    {
        Gate::authorize('kelola-periode-akademik');
        $this->pastikanKonfirmasiPeriodeBerjalan($request, true);

        $periode->aktifkan(Auth::user());

        return $this->redirectPeriode($periode, "Periode akademik '{$periode->nama}' kini aktif sebagai periode berjalan.");
    }

    /**
     * Simpan jadwal buka/tutup layanan pada periode tertentu.
     */
    public function simpanJadwal(Request $request, PeriodeAkademik $periode): RedirectResponse
    {
        Gate::authorize('kelola-periode-akademik');

        $validated = $request->validate([
            'layanan_id' => 'required|exists:layanan,id',
            'tanggal_buka' => 'required|date',
            'tanggal_tutup' => 'required|date|after_or_equal:tanggal_buka',
            'is_active' => 'nullable|boolean',
        ], [
            'tanggal_tutup.after_or_equal' => 'Waktu tutup jadwal tidak boleh mendahului waktu buka.',
        ]);

        $pelaku = Auth::user();
        $layanan = Layanan::findOrFail($validated['layanan_id']);
        $isActive = $request->has('is_active') ? $request->boolean('is_active') : true;

        DB::transaction(function () use ($periode, $layanan, $validated, $isActive, $pelaku) {
            $jadwal = JadwalLayanan::where('periode_id', $periode->id)
                ->where('layanan_id', $layanan->id)
                ->first();

            $sebelum = $jadwal ? $jadwal->toArray() : null;

            $jadwal = JadwalLayanan::updateOrCreate(
                [
                    'periode_id' => $periode->id,
                    'layanan_id' => $layanan->id,
                ],
                [
                    'tanggal_buka' => $validated['tanggal_buka'],
                    'tanggal_tutup' => $validated['tanggal_tutup'],
                    'is_active' => $isActive,
                ]
            );

            AuditLog::catat(
                'simpan_jadwal_layanan',
                JadwalLayanan::class,
                (string) $jadwal->id,
                [
                    'periode' => $periode->nama,
                    'layanan' => $layanan->nama,
                    'sebelum' => $sebelum,
                    'sesudah' => $jadwal->toArray(),
                ],
                $pelaku
            );
        });

        return $this->redirectPeriode($periode, "Jadwal operasional layanan '{$layanan->nama}' berhasil disimpan.", 'jadwal');
    }

    /**
     * Simpan agenda kalender akademik pada periode tertentu.
     */
    public function simpanAgenda(Request $request, PeriodeAkademik $periode): RedirectResponse
    {
        Gate::authorize('kelola-periode-akademik');

        $validated = $request->validate([
            'agenda_id' => 'nullable|exists:agenda_kalender,id',
            'judul' => 'required|string|max:200',
            'kategori' => 'required|string|max:50',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'deskripsi' => 'nullable|string|max:1000',
            'urutan' => 'nullable|integer',
        ], [
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai agenda tidak boleh mendahului tanggal mulai.',
        ]);

        $pelaku = Auth::user();

        DB::transaction(function () use ($periode, $validated, $pelaku) {
            $agendaId = $validated['agenda_id'] ?? null;
            $agenda = $agendaId ? AgendaKalender::find($agendaId) : null;
            $sebelum = $agenda ? $agenda->toArray() : null;

            if ($agenda) {
                $agenda->update([
                    'judul' => $validated['judul'],
                    'kategori' => $validated['kategori'],
                    'tanggal_mulai' => $validated['tanggal_mulai'],
                    'tanggal_selesai' => $validated['tanggal_selesai'],
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'urutan' => $validated['urutan'] ?? 1,
                ]);
            } else {
                $agenda = AgendaKalender::create([
                    'periode_id' => $periode->id,
                    'judul' => $validated['judul'],
                    'kategori' => $validated['kategori'],
                    'tanggal_mulai' => $validated['tanggal_mulai'],
                    'tanggal_selesai' => $validated['tanggal_selesai'],
                    'deskripsi' => $validated['deskripsi'] ?? null,
                    'urutan' => $validated['urutan'] ?? 1,
                ]);
            }

            AuditLog::catat(
                $agendaId ? 'ubah_agenda_kalender' : 'tambah_agenda_kalender',
                AgendaKalender::class,
                (string) $agenda->id,
                [
                    'periode' => $periode->nama,
                    'sebelum' => $sebelum,
                    'sesudah' => $agenda->toArray(),
                ],
                $pelaku
            );
        });

        return $this->redirectPeriode($periode, 'Agenda kalender akademik berhasil disimpan.', 'agenda');
    }

    /**
     * Hapus agenda kalender akademik.
     */
    public function hapusAgenda(AgendaKalender $agenda): RedirectResponse
    {
        Gate::authorize('kelola-periode-akademik');

        $periodeId = $agenda->periode_id;
        $judul = $agenda->judul;
        $pelaku = Auth::user();

        DB::transaction(function () use ($agenda, $judul, $pelaku) {
            AuditLog::catat(
                'hapus_agenda_kalender',
                AgendaKalender::class,
                (string) $agenda->id,
                [
                    'judul' => $judul,
                    'data_terhapus' => $agenda->toArray(),
                ],
                $pelaku
            );

            $agenda->delete();
        });

        $periode = PeriodeAkademik::find($periodeId);

        return $this->redirectPeriode(
            $periode ?? new PeriodeAkademik(['tahun_mulai' => (int) now()->year]),
            "Agenda '{$judul}' berhasil dihapus.",
            'agenda'
        );
    }

    /**
     * Simpan penyesuaian nomor urut surat terakhir untuk tahun kalender dan kategori tertentu.
     */
    public function simpanPenomoranSurat(SimpanPenomoranSuratRequest $request, PenomoranService $penomoran): RedirectResponse
    {
        Gate::authorize('kelola-penomoran-surat');

        $validated = $request->validated();
        $tahun = (int) $validated['tahun'];
        $kategori = KategoriNomorSurat::from((string) $validated['kategori_nomor']);
        $nomorTerakhir = (int) $validated['nomor_terakhir'];
        $alasan = trim((string) $validated['alasan']);

        $hasil = $penomoran->aturNomorTerakhir(
            kategori: $kategori,
            tahunAkademik: $tahun,
            nomorTerakhir: $nomorTerakhir,
            pelaku: Auth::user(),
            alasan: $alasan
        );

        $parameter = [
            'tahun' => $tahun,
            'tab' => 'penomoran',
        ];
        if (! empty($validated['periode_id'])) {
            $parameter['periode_id'] = (int) $validated['periode_id'];
        }

        $nomorBaruFmt = $penomoran->formatNomorUrut($hasil['nomor_baru']);
        $nomorBerikutnyaFmt = $penomoran->formatNomorUrut($hasil['nomor_berikutnya']);

        return redirect()
            ->route($this->rutePeriodeAktif(), $parameter)
            ->with(
                'status',
                "Nomor urut terakhir {$kategori->label()} Tahun {$tahun} berhasil ditetapkan ke {$nomorBaruFmt}. Surat berikutnya dimulai dari {$nomorBerikutnyaFmt}."
            );
    }

    /**
     * Tolak pengaktifan periode bila kata KONFIRMASI tidak diisi persis.
     */
    protected function pastikanKonfirmasiPeriodeBerjalan(Request $request, bool $wajib): void
    {
        if (! $wajib) {
            return;
        }

        $request->validate([
            'konfirmasi' => ['required', 'in:KONFIRMASI'],
        ], [
            'konfirmasi.required' => 'Ketik KONFIRMASI untuk menetapkan periode berjalan.',
            'konfirmasi.in' => 'Kata konfirmasi harus tepat KONFIRMASI.',
        ]);
    }

    /**
     * Dapatkan nama rute halaman periode sesuai peran yang sedang aktif.
     */
    protected function rutePeriodeAktif(): string
    {
        return match (MenuHelper::peranAktif()) {
            'super_admin' => 'dasbor.super-admin.periode-akademik',
            'admin_fakultas' => 'dasbor.admin-fakultas.periode-akademik',
            'wakil_dekan' => 'dasbor.wakil-dekan.periode-akademik',
            default => 'dasbor.dekan.periode-akademik',
        };
    }

    /**
     * Kembalikan pengguna ke halaman periode sesuai peran yang sedang aktif.
     */
    protected function redirectPeriode(PeriodeAkademik $periode, string $status, string $tab = 'periode'): RedirectResponse
    {
        return redirect()->route($this->rutePeriodeAktif(), [
            'periode_id' => $periode->id,
            'tahun' => $periode->tahun_mulai,
            'tab' => $tab,
        ])->with('status', $status);
    }
}
