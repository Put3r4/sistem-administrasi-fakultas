<?php

namespace App\Http\Controllers;

use App\Enums\JenisBerkas;
use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\TipeKolom;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\KolomLayanan;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Services\NormalisasiService;
use App\Services\PenerbitanService;
use App\Services\TransisiStatusService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AntreanVerifikasiController extends Controller
{
    public function __construct(
        protected TransisiStatusService $transisiStatusService,
        protected PenerbitanService $penerbitanService
    ) {}

    /**
     * Tampilkan daftar antrean verifikasi permohonan fakultas.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $user = Auth::user();
        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin, PeranKode::Dekan, PeranKode::WakilDekan])) {
            abort(403, 'Akses antrean verifikasi hanya untuk staf Tata Usaha dan Pimpinan Fakultas.');
        }

        $layananId = $request->query('layanan_id');
        $status = $request->query('status', 'antrean');
        $cari = $request->query('q');

        $query = Pengajuan::with(['user.profilMahasiswa.prodi', 'layanan', 'diprosesOleh'])
            ->bukanDrafAtauDibatalkan()
            ->latest();

        if ($layananId && $layananId !== 'semua') {
            $query->where('layanan_id', $layananId);
        }

        if ($status === 'antrean') {
            $query->where(function ($q) {
                $q->whereIn('status', [
                    StatusPengajuan::Diajukan,
                    StatusPengajuan::DalamVerifikasi,
                ])->orWhere(function ($sub) {
                    $sub->where('status', StatusPengajuan::Disetujui)
                        ->whereHas('layanan', fn ($lq) => $lq->where('kerangka_pdf', '!=', 'tanpa_dokumen'))
                        ->whereDoesntHave('dokumenSah');
                });
            });
        } elseif ($status === 'Ditolak') {
            $query->whereIn('status', [
                StatusPengajuan::Ditolak,
                StatusPengajuan::PerluRevisi,
            ]);
        } elseif ($status && $status !== 'semua') {
            $query->where('status', $status);
        }

        if ($cari) {
            $query->where(function ($q) use ($cari) {
                $q->where('nomor_tiket', 'like', "%{$cari}%")
                    ->orWhereHas('user', function ($uq) use ($cari) {
                        $uq->where('nama', 'like', "%{$cari}%")
                            ->orWhereHas('profilMahasiswa', fn ($pq) => $pq->where('nim', 'like', "%{$cari}%"));
                    })
                    ->orWhereHas('layanan', function ($lq) use ($cari) {
                        $lq->where('nama', 'like', "%{$cari}%");
                    });
            });
        }

        $daftarAntrean = $query->paginate(15)->withQueryString();

        $statistik = [
            'menunggu' => Pengajuan::where('status', StatusPengajuan::Diajukan)->count(),
            'sedang_proses' => Pengajuan::where('status', StatusPengajuan::DalamVerifikasi)->count(),
            'perlu_revisi' => Pengajuan::whereIn('status', [StatusPengajuan::Ditolak, StatusPengajuan::PerluRevisi])->count(),
            'diterbitkan' => Pengajuan::whereIn('status', [StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai])->count(),
        ];

        $daftarLayanan = Layanan::where('is_active', true)->orderBy('urutan')->get();

        return view('dasbor.admin-fakultas.antrean', [
            'daftarAntrean' => $daftarAntrean,
            'statistik' => $statistik,
            'daftarLayanan' => $daftarLayanan,
            'statusAktif' => $status,
            'layananDipilih' => $layananId ?? 'semua',
            'kataKunci' => $cari,
        ]);
    }

    /**
     * Pastikan pengajuan bukan berstatus Draf atau Dibatalkan sebelum diproses pada antrean verifikasi.
     */
    protected function pastikanBisaDiverifikasi(Pengajuan $pengajuan): void
    {
        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            abort(403, 'Pengajuan berstatus Draf atau Dibatalkan tidak tersedia pada antrean verifikasi.');
        }
    }

    /**
     * Tampilkan detail pemeriksaan permohonan antrean verifikasi.
     */
    public function show(Pengajuan $pengajuan): View
    {
        $user = Auth::user();
        $this->pastikanBisaDiverifikasi($pengajuan);
        Gate::authorize('view', $pengajuan);

        // Jika status masih Diajukan, otomatis kunci atau tandai Dalam Verifikasi
        if ($pengajuan->status === StatusPengajuan::Diajukan && $user->punyaPeran(PeranKode::AdminFakultas)) {
            $pengajuan = $this->transisiStatusService->mulaiVerifikasi($pengajuan, $user);
        }

        $pengajuan->load([
            'user.profilMahasiswa.prodi',
            'layanan.kolom' => fn ($q) => $q->orderBy('urutan'),
            'layanan.persyaratan' => fn ($q) => $q->orderBy('urutan'),
            'statusPersyaratan.persyaratan',
            'berkas.persyaratan',
            'anggotaKelompok',
            'linimasa.pelaku',
            'catatanInternal.user',
            'dokumen.dibatalkanOleh',
            'dokumenSah',
            'dokumenSahSemua.berkas',
            'diprosesOleh',
            'ditolakOleh',
        ]);

        $kolomIsianEditable = $this->kolomIsianBolehDieditAdmin($pengajuan);
        $layananBerYth = $this->layananBerYth($pengajuan->layanan?->kode);
        $bolehKoreksiIsian = $this->bolehKoreksiIsianFormulir($pengajuan, Auth::user());

        return view('dasbor.admin-fakultas.detail-antrean', [
            'pengajuan' => $pengajuan,
            'layanan' => $pengajuan->layanan,
            'statusPersyaratan' => $pengajuan->statusPersyaratan->keyBy('persyaratan_id'),
            'berkasAktif' => $pengajuan->berkas->where('aktif', true)->keyBy('persyaratan_id'),
            'rincianForm' => $pengajuan->rincianFormUntukTampilan([
                'nama',
                'nim',
                'prodi',
                'semester',
                'tahun_akademik',
                'anggota_kelompok',
                'kontak_simpan',
                'kontak_cetak',
                'whatsapp_simpan',
                'whatsapp_cetak',
            ]),
            'kolomIsianEditable' => $kolomIsianEditable,
            'layananBerYth' => $layananBerYth,
            'bisaEditIsianFormulir' => $bolehKoreksiIsian
                && ($kolomIsianEditable->isNotEmpty() || $layananBerYth),
        ]);
    }

    /**
     * Berikan penilaian per slot persyaratan berkas.
     */
    public function nilaiPersyaratan(Request $request, Pengajuan $pengajuan, PersyaratanLayanan $persyaratan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $statusStr = (string) $request->input('status');
        $statusEnum = match ($statusStr) {
            'Menunggu', 'batal' => StatusPersyaratan::Menunggu,
            'Ditolak', 'revisi' => StatusPersyaratan::Ditolak,
            default => throw ValidationException::withMessages([
                'status' => 'Status penilaian tidak valid. Gunakan Revisi Berkas atau batalkan tanda.',
            ]),
        };
        $catatan = $request->input('catatan_revisi');

        $this->transisiStatusService->nilaiPersyaratan($pengajuan, $persyaratan, $statusEnum, $catatan, Auth::user());

        $labelStatus = $statusEnum === StatusPersyaratan::Menunggu ? 'Belum Ditandai' : 'Perlu Revisi';

        return back()
            ->with('status_berkas', "Status persyaratan '{$persyaratan->nama_persyaratan}' berhasil diperbarui menjadi {$labelStatus}.")
            ->withFragment('seksi-penilaian-berkas');
    }

    /**
     * Ubah status pengajuan menjadi Perlu Revisi.
     */
    public function mintaRevisi(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $validated = $request->validate([
            'alasan_revisi' => 'required|string|min:3',
        ], [
            'alasan_revisi.required' => 'Alasan permintaan revisi wajib diisi.',
        ]);

        $this->transisiStatusService->mintaRevisi($pengajuan, $validated['alasan_revisi'], Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.index')
            ->with('status', "Pengajuan tiket {$pengajuan->nomor_tiket} telah dikembalikan ke pemohon untuk perbaikan (revisi).");
    }

    /**
     * Setujui pengajuan sekaligus terbitkan dokumen resmi (1 langkah atomik).
     */
    public function setujui(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $catatan = $request->input('catatan_persetujuan');
        $hasil = $this->transisiStatusService->setujuiDanTerbitkan(
            $pengajuan,
            Auth::user(),
            $this->penerbitanService,
            $catatan
        );

        $pesan = $hasil['dokumen'] !== null
            ? "Pengajuan tiket {$pengajuan->nomor_tiket} berhasil disetujui dan dokumen resmi langsung diterbitkan dengan nomor {$hasil['dokumen']->nomor_dokumen}."
            : "Pengajuan tiket {$pengajuan->nomor_tiket} berhasil disetujui.";

        return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
            ->with('status', $pesan);
    }

    /**
     * Kembalikan pengajuan ke pemohon untuk revisi (bukan tolak permanen).
     */
    public function tolak(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $validated = $request->validate([
            'alasan_penolakan' => 'nullable|string|min:3|max:1000',
        ]);

        $alasan = trim((string) ($validated['alasan_penolakan'] ?? ''));
        if ($alasan === '') {
            $pengajuan->loadMissing(['layanan.persyaratan', 'statusPersyaratan']);
            $baris = $pengajuan->layanan?->persyaratan
                ->filter(fn ($syarat) => ($pengajuan->statusPersyaratan->firstWhere('persyaratan_id', $syarat->id)?->status) === StatusPersyaratan::Ditolak)
                ->values()
                ->map(function ($syarat, $idx) use ($pengajuan) {
                    $item = $pengajuan->statusPersyaratan->firstWhere('persyaratan_id', $syarat->id);
                    $catatan = trim((string) ($item?->catatan_revisi ?? '')) ?: 'Perlu diperbaiki.';

                    return ($idx + 1).'. '.$syarat->nama_persyaratan.': '.$catatan;
                }) ?? collect();

            $alasan = $baris->isNotEmpty()
                ? "Mohon perbaiki berkas berikut:\n".$baris->implode("\n")
                : '';
        }

        if ($alasan === '') {
            throw ValidationException::withMessages([
                'alasan_penolakan' => 'Catatan revisi wajib diisi, atau tandai minimal satu berkas sebagai Revisi Berkas.',
            ]);
        }

        $this->transisiStatusService->mintaRevisi($pengajuan, $alasan, Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.index')
            ->with('status', "Pengajuan tiket {$pengajuan->nomor_tiket} dikembalikan ke pemohon untuk perbaikan (revisi).");
    }

    /**
     * Simpan catatan internal staf.
     */
    public function simpanCatatanInternal(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $catatan = $request->input('catatan');
        $this->transisiStatusService->tambahCatatanInternal($pengajuan, Auth::user(), $catatan);

        return back()
            ->with('status_catatan', 'Catatan internal berhasil ditambahkan.')
            ->withFragment('seksi-catatan-internal');
    }

    /**
     * Lepaskan kunci pemeriksaan pengajuan.
     */
    public function lepaskanKunci(Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $this->transisiStatusService->lepaskanKunci($pengajuan, Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.index')
            ->with('status', 'Kunci pemeriksaan pengajuan telah dilepaskan.');
    }

    /**
     * Tampilkan pratinjau PDF bertanda PRATINJAU sebelum penerbitan resmi.
     */
    public function pratinjau(Pengajuan $pengajuan): Response
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        if ($pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen') {
            abort(400, 'Layanan ini berjenis input-only (tanpa dokumen dinas).');
        }

        try {
            $binary = $this->penerbitanService->pratinjau($pengajuan, Auth::user())->output();
        } catch (\Throwable $e) {
            report($e);

            return response(
                'Pratinjau PDF gagal dibuat. Periksa isian pengajuan (terutama tanggal) lalu coba lagi.',
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']
            );
        }

        if (! str_starts_with($binary, '%PDF-')) {
            return response(
                'Pratinjau PDF gagal dibuat. Periksa isian pengajuan lalu coba lagi.',
                422,
                ['Content-Type' => 'text/plain; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff']
            );
        }

        $namaBerkas = str_replace(['"', "\r", "\n"], '', 'Pratinjau_'.($pengajuan->nomor_tiket ?? 'Draf').'.pdf');

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$namaBerkas.'"',
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Terbitkan dokumen resmi secara permanen.
     */
    public function terbitkan(Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        if ($pengajuan->layanan?->kerangka_pdf === 'tanpa_dokumen') {
            return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
                ->with('error', 'Layanan ini berjenis input-only dan tidak menghasilkan dokumen dinas fisik.');
        }

        $dokumen = $this->penerbitanService->terbitkan($pengajuan, Auth::user());

        return redirect()->route('dasbor.admin-fakultas.antrean.show', $pengajuan->id)
            ->with('status', "Dokumen resmi berhasil diterbitkan dengan nomor {$dokumen->nomor_dokumen}.");
    }

    /**
     * Koreksi semester pemohon pada pengajuan dengan jejak audit dan linimasa.
     */
    public function koreksiSemester(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengoreksi semester pengajuan.');
        }

        $validated = $request->validate([
            'semester' => 'required',
            'alasan_koreksi' => 'required|string|min:3',
        ], [
            'alasan_koreksi.required' => 'Alasan koreksi semester wajib dicatat untuk audit.',
        ]);

        $snapshot = $pengajuan->snapshot_data ?? [];
        $semesterLama = $snapshot['pemohon']['semester'] ?? '-';
        $semesterBaru = app(NormalisasiService::class)->formatSemester($validated['semester']);

        $snapshot['pemohon']['semester'] = $semesterBaru;
        if (isset($snapshot['data_form']['semester'])) {
            $snapshot['data_form']['semester'] = $semesterBaru;
        }

        $pengajuan->snapshot_data = $snapshot;
        $pengajuan->save();

        AuditLog::catat(
            'koreksi_semester',
            'pengajuan',
            (string) $pengajuan->id,
            [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'semester_lama' => $semesterLama,
                'semester_baru' => $semesterBaru,
                'alasan' => $validated['alasan_koreksi'],
            ],
            $user
        );

        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'status_dari' => $pengajuan->status->value,
            'status_ke' => $pengajuan->status->value,
            'pelaku_id' => $user->id,
            'peran_pelaku' => 'admin_fakultas',
            'aksi' => 'Koreksi Semester',
            'catatan' => "Semester pemohon dikoreksi dari {$semesterLama} menjadi {$semesterBaru}. Alasan: {$validated['alasan_koreksi']}",
            'created_at' => now(),
        ]);

        return back()->with('status', "Semester berhasil dikoreksi menjadi {$semesterBaru}.");
    }

    /**
     * Simpan pilihan penerima surat (Instansi Tujuan / Nama Pejabat) oleh admin saat verifikasi.
     */
    public function simpanPenerima(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki wewenang untuk mengubah penerima surat.');
        }

        $kodeLayanan = $pengajuan->layanan?->kode;
        if (! $this->layananBerYth($kodeLayanan)) {
            abort(400, 'Layanan ini tidak memiliki penerima surat ber-Yth.');
        }

        if (in_array($pengajuan->status, [StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai, StatusPengajuan::Ditolak], true)) {
            abort(403, 'Penerima surat tidak dapat diubah pada status pengajuan saat ini.');
        }

        $validator = Validator::make($request->all(), [
            'pencantuman_penerima' => ['required', 'in:instansi,nama_pejabat'],
            'nama_pimpinan_tujuan' => ['nullable', 'string', 'max:150'],
            'jabatan_pimpinan_tujuan' => ['nullable', 'string', 'max:150'],
            'jenis_tujuan_gedung' => ['nullable', 'string', 'max:255'],
            'instansi_tujuan_alamat' => ['nullable', 'string', 'max:500'],
            'penerima_gedung' => ['nullable', 'string', 'max:500'],
        ]);

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($request, $kodeLayanan, $pengajuan): void {
            if ($request->input('pencantuman_penerima') === 'nama_pejabat') {
                $namaPimpinan = trim((string) $request->input('nama_pimpinan_tujuan', ''));
                $jabatanPimpinan = trim((string) $request->input('jabatan_pimpinan_tujuan', ''));

                if ($namaPimpinan === '' && $jabatanPimpinan === '') {
                    $validator->errors()->add(
                        'nama_pimpinan_tujuan',
                        'Isi Nama Pimpinan Tujuan atau Jabatan Tujuan jika memilih Nama Pejabat.'
                    );
                }
            }

            if ($kodeLayanan !== '05_peminjaman_gedung') {
                return;
            }

            $modeGedung = trim((string) (
                $request->input('mode_layanan_gedung')
                ?? ($pengajuan->snapshot_data['data_form']['mode_layanan_gedung'] ?? '')
            ));
            if ($modeGedung === PenerbitanService::MODE_GEDUNG_IZIN_SAJA) {
                return;
            }

            $jenisTujuan = trim((string) $request->input('jenis_tujuan_gedung', ''));
            $opsiJenis = [
                PenerbitanService::PENERIMA_GEDUNG_DEFAULT,
                PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA,
            ];

            if ($jenisTujuan === '' || ! in_array($jenisTujuan, $opsiJenis, true)) {
                $validator->errors()->add('jenis_tujuan_gedung', 'Pilih tujuan surat gedung yang valid.');

                return;
            }

            if ($jenisTujuan === PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA
                && trim((string) $request->input('instansi_tujuan_alamat', '')) === '') {
                $validator->errors()->add(
                    'instansi_tujuan_alamat',
                    'Alamat / instansi tujuan wajib diisi jika memilih Lainnya.'
                );
            }
        });

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->withFragment('seksi-penerima-surat');
        }

        $validated = $validator->validated();
        $pencantuman = $validated['pencantuman_penerima'];
        $namaPimpinan = trim((string) ($validated['nama_pimpinan_tujuan'] ?? ''));
        $jabatanPimpinan = trim((string) ($validated['jabatan_pimpinan_tujuan'] ?? ''));

        $snapshot = $pengajuan->snapshot_data ?? [];
        $dataFormLama = $snapshot['data_form'] ?? [];
        $snapshot['data_form'] = array_merge($dataFormLama, [
            'pencantuman_penerima' => $pencantuman,
            'nama_pimpinan_tujuan' => $namaPimpinan !== '' ? $namaPimpinan : null,
            'jabatan_pimpinan_tujuan' => $jabatanPimpinan !== '' ? $jabatanPimpinan : null,
        ]);

        if ($kodeLayanan === '05_peminjaman_gedung') {
            $modeGedung = trim((string) ($snapshot['data_form']['mode_layanan_gedung'] ?? ''));
            if ($modeGedung !== PenerbitanService::MODE_GEDUNG_IZIN_SAJA) {
                $jenisTujuan = trim((string) ($validated['jenis_tujuan_gedung'] ?? ''));
                $alamatTujuan = trim((string) ($validated['instansi_tujuan_alamat'] ?? ''));

                $snapshot['data_form']['jenis_tujuan_gedung'] = $jenisTujuan;

                if ($jenisTujuan === PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA) {
                    $snapshot['data_form']['instansi_tujuan_alamat'] = $alamatTujuan;
                    $snapshot['data_form']['penerima_gedung'] = $alamatTujuan;
                } else {
                    $snapshot['data_form']['instansi_tujuan_alamat'] = null;
                    $snapshot['data_form']['penerima_gedung'] = PenerbitanService::PENERIMA_GEDUNG_DEFAULT;
                }
            }
        }

        $pengajuan->snapshot_data = $snapshot;
        $pengajuan->save();

        AuditLog::catat(
            'ubah_penerima_surat',
            'pengajuan',
            (string) $pengajuan->id,
            [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'pencantuman_penerima' => $pencantuman,
                'nama_pimpinan_tujuan' => $namaPimpinan !== '' ? $namaPimpinan : null,
                'jabatan_pimpinan_tujuan' => $jabatanPimpinan !== '' ? $jabatanPimpinan : null,
                'penerima_gedung' => $snapshot['data_form']['penerima_gedung'] ?? null,
            ],
            $user
        );

        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'status_dari' => $pengajuan->status->value,
            'status_ke' => $pengajuan->status->value,
            'pelaku_id' => $user->id,
            'peran_pelaku' => 'admin_fakultas',
            'aksi' => 'Ubah Penerima Surat',
            'catatan' => $pencantuman === 'nama_pejabat'
                ? "Penerima surat diubah menjadi Nama Pejabat ({$jabatanPimpinan}".($namaPimpinan !== '' ? " / {$namaPimpinan}" : '').').'
                : 'Penerima surat diatur sebagai Instansi Tujuan saja.',
            'created_at' => now(),
        ]);

        return back()
            ->with('status_penerima', 'Penerima surat berhasil disimpan. Pratinjau dokumen akan memakai penerima terbaru.')
            ->withFragment('seksi-penerima-surat');
    }

    /**
     * Koreksi isian formulir surat (snapshot data_form) oleh Admin Fakultas.
     */
    public function editIsianFormulir(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $this->bolehKoreksiIsianFormulir($pengajuan, $user)) {
            abort(403, 'Isian formulir tidak dapat dikoreksi pada layanan atau status pengajuan saat ini.');
        }

        $kolomEditable = $this->kolomIsianBolehDieditAdmin($pengajuan);
        $kodeLayanan = $pengajuan->layanan?->kode;
        $berYth = $this->layananBerYth($kodeLayanan);

        if ($kolomEditable->isEmpty() && ! $berYth) {
            abort(400, 'Tidak ada kolom isian yang dapat dikoreksi pada layanan ini.');
        }

        $rules = [];
        $attributes = [];
        $labelTambahan = [];

        if ($berYth) {
            $rules['pencantuman_penerima'] = ['required', 'in:instansi,nama_pejabat'];
            $rules['nama_pimpinan_tujuan'] = ['nullable', 'string', 'max:150'];
            $rules['jabatan_pimpinan_tujuan'] = ['nullable', 'string', 'max:150'];
            $attributes['pencantuman_penerima'] = 'Pencantuman Penerima';
            $attributes['nama_pimpinan_tujuan'] = 'Nama Pimpinan Tujuan';
            $attributes['jabatan_pimpinan_tujuan'] = 'Jabatan Tujuan';
            $labelTambahan = $attributes;
        }

        foreach ($kolomEditable as $kolom) {
            $aturan = $kolom->daftarAturanValidasi();
            if ($aturan === []) {
                $aturan = $kolom->wajib ? ['required', 'string'] : ['nullable', 'string'];
            }

            // Kolom bersyarat divalidasi wajib hanya saat kondisinya aktif.
            if (! empty($kolom->kondisi_kolom)) {
                $aturan = array_values(array_filter(
                    $aturan,
                    static fn (string $rule): bool => ! in_array($rule, ['required', 'required_if'], true)
                        && ! str_starts_with($rule, 'required')
                ));
                if ($aturan === []) {
                    $aturan = ['nullable', 'string'];
                } elseif (! in_array('nullable', $aturan, true)) {
                    array_unshift($aturan, 'nullable');
                }
            }

            $rules[$kolom->nama_kolom] = $aturan;
            $attributes[$kolom->nama_kolom] = $kolom->label;
            $labelTambahan[$kolom->nama_kolom] = $kolom->label;
        }

        $validator = Validator::make($request->all(), $rules, [], $attributes);

        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($kolomEditable, $request, $berYth, $kodeLayanan): void {
            $dataRequest = $request->all();

            foreach ($kolomEditable as $kolom) {
                if ($validator->errors()->has($kolom->nama_kolom)) {
                    continue;
                }

                if (! $kolom->apakahAktif($dataRequest)) {
                    continue;
                }

                if ($kolom->wajib && trim((string) $request->input($kolom->nama_kolom, '')) === '') {
                    $validator->errors()->add($kolom->nama_kolom, "{$kolom->label} wajib diisi.");

                    continue;
                }

                $pesan = $kolom->pesanGalatAturan($request->input($kolom->nama_kolom));
                if ($pesan !== null) {
                    $validator->errors()->add($kolom->nama_kolom, $pesan);
                }
            }

            if ($kodeLayanan === '05_peminjaman_gedung') {
                $modeGedung = trim((string) $request->input(
                    'mode_layanan_gedung',
                    PenerbitanService::MODE_GEDUNG_GABUNGAN
                ));
                if (
                    $modeGedung !== PenerbitanService::MODE_GEDUNG_IZIN_SAJA
                    && trim((string) $request->input('jenis_tujuan_gedung', '')) === PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA
                    && trim((string) $request->input('instansi_tujuan_alamat', '')) === ''
                    && ! $validator->errors()->has('instansi_tujuan_alamat')
                ) {
                    $validator->errors()->add(
                        'instansi_tujuan_alamat',
                        'Alamat / Instansi Tujuan wajib diisi jika memilih Lainnya.'
                    );
                }
            }

            if (! $berYth || $request->input('pencantuman_penerima') !== 'nama_pejabat') {
                return;
            }

            $namaPimpinan = trim((string) $request->input('nama_pimpinan_tujuan', ''));
            $jabatanPimpinan = trim((string) $request->input('jabatan_pimpinan_tujuan', ''));
            if ($namaPimpinan === '' && $jabatanPimpinan === '') {
                $validator->errors()->add(
                    'nama_pimpinan_tujuan',
                    'Isi Nama Pimpinan Tujuan atau Jabatan Tujuan jika memilih Nama Pejabat.'
                );
            }
        });

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('buka_edit_isian', true)
                ->withFragment('seksi-rincian-isian');
        }

        $validated = $validator->validated();

        $snapshot = $pengajuan->snapshot_data ?? [];
        $dataFormLama = is_array($snapshot['data_form'] ?? null) ? $snapshot['data_form'] : [];
        $perubahan = [];

        if ($berYth) {
            $pencantuman = $validated['pencantuman_penerima'];
            $namaPimpinan = trim((string) ($validated['nama_pimpinan_tujuan'] ?? ''));
            $jabatanPimpinan = trim((string) ($validated['jabatan_pimpinan_tujuan'] ?? ''));
            if ($pencantuman !== 'nama_pejabat') {
                $namaPimpinan = '';
                $jabatanPimpinan = '';
            }

            $nilaiTambahan = [
                'pencantuman_penerima' => $pencantuman,
                'nama_pimpinan_tujuan' => $namaPimpinan !== '' ? $namaPimpinan : null,
                'jabatan_pimpinan_tujuan' => $jabatanPimpinan !== '' ? $jabatanPimpinan : null,
            ];

            foreach ($nilaiTambahan as $kunci => $nilaiBaru) {
                $nilaiLama = $dataFormLama[$kunci] ?? null;
                $lamaNormal = is_string($nilaiLama) ? trim($nilaiLama) : $nilaiLama;
                $lamaNormal = $lamaNormal === '' ? null : $lamaNormal;

                if ((string) ($lamaNormal ?? '') === (string) ($nilaiBaru ?? '')) {
                    continue;
                }

                $perubahan[$kunci] = [
                    'label' => $labelTambahan[$kunci] ?? $kunci,
                    'sebelum' => $lamaNormal,
                    'sesudah' => $nilaiBaru,
                ];
                $dataFormLama[$kunci] = $nilaiBaru;
            }
        }

        foreach ($kolomEditable as $kolom) {
            $kunci = $kolom->nama_kolom;
            $nilaiBaru = $validated[$kunci] ?? null;
            if (is_string($nilaiBaru)) {
                $nilaiBaru = trim($nilaiBaru);
                if ($nilaiBaru === '') {
                    $nilaiBaru = null;
                }
            }

            // Data request setelah merge sementara dipakai untuk evaluasi kondisi kolom.
            $dataEvaluasi = array_merge($dataFormLama, $validated);
            if (! $kolom->apakahAktif($dataEvaluasi)) {
                $nilaiBaru = null;
            }

            $nilaiLama = $dataFormLama[$kunci] ?? null;
            $lamaNormal = is_string($nilaiLama) ? trim($nilaiLama) : $nilaiLama;
            $lamaNormal = $lamaNormal === '' ? null : $lamaNormal;

            if ((string) ($lamaNormal ?? '') === (string) ($nilaiBaru ?? '')) {
                continue;
            }

            $perubahan[$kunci] = [
                'label' => $kolom->label,
                'sebelum' => $lamaNormal,
                'sesudah' => $nilaiBaru,
            ];
            $dataFormLama[$kunci] = $nilaiBaru;
        }

        if ($kodeLayanan === '05_peminjaman_gedung') {
            $modeGedung = trim((string) ($dataFormLama['mode_layanan_gedung'] ?? ''));
            if ($modeGedung === '') {
                $dataFormLama['mode_layanan_gedung'] = PenerbitanService::MODE_GEDUNG_GABUNGAN;
                $modeGedung = PenerbitanService::MODE_GEDUNG_GABUNGAN;
            }

            if ($modeGedung === PenerbitanService::MODE_GEDUNG_IZIN_SAJA) {
                $dataFormLama['jenis_tujuan_gedung'] = null;
                $dataFormLama['instansi_tujuan_alamat'] = null;
                $dataFormLama['penerima_gedung'] = null;
                $dataFormLama['nama_gedung'] = null;
                $dataFormLama['ruangan_digunakan'] = null;
            } else {
                $dataFormLama['tempat_kegiatan'] = null;
                $jenisTujuan = trim((string) ($dataFormLama['jenis_tujuan_gedung'] ?? ''));
                $alamatTujuan = trim((string) ($dataFormLama['instansi_tujuan_alamat'] ?? ''));

                if ($jenisTujuan === PenerbitanService::JENIS_TUJUAN_GEDUNG_LAINNYA) {
                    $dataFormLama['penerima_gedung'] = $alamatTujuan !== '' ? $alamatTujuan : '-';
                } else {
                    $dataFormLama['jenis_tujuan_gedung'] = $jenisTujuan !== ''
                        ? $jenisTujuan
                        : PenerbitanService::PENERIMA_GEDUNG_DEFAULT;
                    $dataFormLama['instansi_tujuan_alamat'] = null;
                    $dataFormLama['penerima_gedung'] = PenerbitanService::PENERIMA_GEDUNG_DEFAULT;
                }
            }
        }

        if ($perubahan === []) {
            return back()
                ->withErrors(['isian_formulir' => 'Tidak ada perubahan isian yang disimpan. Ubah minimal satu kolom sebelum menyimpan.'])
                ->withInput()
                ->with('buka_edit_isian', true)
                ->withFragment('seksi-rincian-isian');
        }

        $snapshot['data_form'] = $dataFormLama;
        $pengajuan->snapshot_data = $snapshot;
        $pengajuan->save();

        AuditLog::catat(
            'koreksi_isian_formulir',
            'pengajuan',
            (string) $pengajuan->id,
            [
                'nomor_tiket' => $pengajuan->nomor_tiket,
                'layanan_kode' => $pengajuan->layanan?->kode,
                'perubahan' => $perubahan,
            ],
            $user
        );

        $daftarLabel = collect($perubahan)->pluck('label')->implode(', ');

        LinimasaPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'status_dari' => $pengajuan->status->value,
            'status_ke' => $pengajuan->status->value,
            'pelaku_id' => $user->id,
            'peran_pelaku' => 'admin_fakultas',
            'aksi' => 'Koreksi Isian Formulir',
            'catatan' => "Isian dikoreksi: {$daftarLabel}.",
            'created_at' => now(),
        ]);

        return back()
            ->with('status_isian', 'Isian formulir berhasil dikoreksi. Pratinjau dokumen akan memakai data terbaru.')
            ->withFragment('seksi-rincian-isian');
    }

    /**
     * Apakah admin berwenang mengoreksi isian formulir pada status pengajuan saat ini.
     */
    protected function bolehKoreksiIsianFormulir(Pengajuan $pengajuan, mixed $user): bool
    {
        if (! $user || ! method_exists($user, 'punyaPeran')) {
            return false;
        }

        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            return false;
        }

        return ! in_array($pengajuan->status, [
            StatusPengajuan::Diterbitkan,
            StatusPengajuan::Selesai,
            StatusPengajuan::Ditolak,
        ], true);
    }

    /**
     * Kolom teks/angka/tanggal/pilihan yang boleh dikoreksi (bukan dosen, identitas otomatis, atau kelompok).
     *
     * @return Collection<int, KolomLayanan>
     */
    protected function kolomIsianBolehDieditAdmin(Pengajuan $pengajuan): Collection
    {
        $pengajuan->loadMissing(['layanan.kolom' => fn ($q) => $q->orderBy('urutan')]);

        if ($pengajuan->layanan === null) {
            return collect();
        }

        $tipeBoleh = [
            TipeKolom::Teks,
            TipeKolom::AreaTeks,
            TipeKolom::Angka,
            TipeKolom::Tanggal,
            TipeKolom::Pilihan,
            TipeKolom::Persen,
        ];

        return $pengajuan->layanan->kolom
            ->filter(fn (KolomLayanan $kolom): bool => in_array($kolom->tipe_kolom, $tipeBoleh, true))
            ->values();
    }

    /**
     * @return list<string>
     */
    protected function daftarKodeLayananBerYth(): array
    {
        return [
            '05_data_penelitian',
            '05_kunjungan_industri',
            '06',
            '07',
            '08',
            '05_izin_penelitian_dosen',
            '05_izin_pengabdian_dosen',
            '05_peminjaman_gedung',
        ];
    }

    protected function layananBerYth(?string $kode): bool
    {
        return $kode !== null && in_array($kode, $this->daftarKodeLayananBerYth(), true);
    }

    /**
     * Catat atau koreksi hasil pemeriksaan Turnitin oleh Admin Fakultas.
     */
    public function catatHasilTurnitin(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $this->pastikanBisaDiverifikasi($pengajuan);

        $user = Auth::user();
        if (! $user->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas atau Pimpinan yang berwenang mencatat hasil Turnitin.');
        }

        $snapshot = $pengajuan->snapshot_data ?? [];
        $hasilAda = $snapshot['hasil_turnitin'] ?? null;

        $rules = [
            'persentase_similaritas' => 'required|numeric|min:0|max:100',
            'tanggal_pemeriksaan' => 'required',
            'laporan_turnitin' => 'nullable|file|mimes:pdf|max:10240',
            'catatan' => 'nullable|string',
        ];

        if ($hasilAda) {
            $rules['alasan_koreksi'] = 'required|string|min:3';
        }

        $validated = $request->validate($rules, [
            'persentase_similaritas.required' => 'Persentase kemiripan Turnitin wajib diisi.',
            'persentase_similaritas.numeric' => 'Persentase kemiripan harus berupa angka.',
            'persentase_similaritas.min' => 'Persentase kemiripan minimal 0%.',
            'persentase_similaritas.max' => 'Persentase kemiripan maksimal 100%.',
            'tanggal_pemeriksaan.required' => 'Tanggal pemeriksaan Turnitin wajib diisi.',
            'laporan_turnitin.mimes' => 'Laporan Turnitin harus berupa dokumen format PDF.',
            'laporan_turnitin.max' => 'Ukuran file laporan Turnitin maksimal 10 MB.',
            'alasan_koreksi.required' => 'Alasan koreksi persentase wajib dicatat untuk jejak audit.',
        ]);

        $persen = round((float) $validated['persentase_similaritas'], 1);
        $ambangBatas = (float) config('frs.turnitin.ambang_batas_lolos', 25.0);

        $isLolos = ($persen <= $ambangBatas);
        $statusKelolosan = $isLolos ? 'LOLOS' : 'TIDAK LOLOS';

        // Hitung Kategori & Anjuran (Keputusan D7: 0–25, 26–49, 50–74, 75–100)
        if ($persen <= 25.0) {
            $kategori = 'Tidak Terindikasi Plagiat';
            $anjuran = 'Naskah memenuhi syarat indeks kesamaan dan direkomendasikan untuk melanjutkan ke tahapan akademik berikutnya.';
        } elseif ($persen <= 49.0) {
            $kategori = 'Revisi Minor';
            $anjuran = 'Disarankan melakukan sitasi ulang dan parafrase pada bagian yang terindikasi memiliki kesamaan minor sebelum mengajukan pemeriksaan ulang.';
        } elseif ($persen <= 74.0) {
            $kategori = 'Revisi Mayor';
            $anjuran = 'Disarankan merekonstruksi paragraf dan pembahasan substansial bersama Dosen Pembimbing sebelum mengajukan pemeriksaan ulang.';
        } else {
            $kategori = 'Revisi Total';
            $anjuran = 'Naskah memiliki tingkat kemiripan sangat tinggi. Mahasiswa wajib melakukan penulisan ulang naskah tugas akhir secara komprehensif.';
        }

        $berkasId = null;
        if ($request->hasFile('laporan_turnitin')) {
            $file = $request->file('laporan_turnitin');
            $tahun = now()->year;
            $bulan = sprintf('%02d', now()->month);
            $namaFileAcak = 'TURNITIN_'.strtoupper(Str::random(12)).'.pdf';
            $relPath = "turnitin/{$tahun}/{$bulan}/{$namaFileAcak}";

            $binary = file_get_contents($file->getRealPath());
            Storage::disk('local')->put($relPath, $binary);
            $hash = hash('sha256', $binary);

            $persyaratanAdmin = $pengajuan->layanan?->persyaratan()
                ->where('kelas_berkas', KelasBerkas::Admin)
                ->first();

            $berkas = Berkas::create([
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $persyaratanAdmin?->id,
                'jenis' => JenisBerkas::Persyaratan->value,
                'nama_asli' => $file->getClientOriginalName(),
                'path_privat' => $relPath,
                'mime' => 'application/pdf',
                'ukuran' => strlen($binary),
                'hash_sha256' => $hash,
                'versi' => 1,
                'aktif' => true,
                'sensitif' => false,
                'diunggah_oleh' => $user->id,
            ]);

            $berkasId = $berkas->id;
        }

        $tanggalPemeriksaan = $validated['tanggal_pemeriksaan'];
        try {
            $tanggalFormatted = Carbon::parse($tanggalPemeriksaan)->format('d/m/Y');
        } catch (\Throwable $e) {
            $tanggalFormatted = $tanggalPemeriksaan;
        }

        $hasilBaru = [
            'persentase_similaritas' => $persen,
            'ambang_batas' => $ambangBatas,
            'status_kelolosan' => $statusKelolosan,
            'pernyataan' => $statusKelolosan,
            'kategori' => $kategori,
            'tanggal_pemeriksaan' => $tanggalFormatted,
            'keterangan_anjuran' => $anjuran,
            'catatan' => $validated['catatan'] ?? null,
            'laporan_berkas_id' => $berkasId ?? ($hasilAda['laporan_berkas_id'] ?? null),
            'dicatat_oleh' => $user->name,
            'dicatat_pada' => now()->toIso8601String(),
        ];

        $snapshot['hasil_turnitin'] = $hasilBaru;
        $snapshot['data_form']['hasil_turnitin'] = $hasilBaru;
        $pengajuan->snapshot_data = $snapshot;

        // Jika pengajuan dalam verifikasi dan berkas sudah disetujui, siap terbit
        if ($pengajuan->status === StatusPengajuan::DalamVerifikasi) {
            $pengajuan->status = StatusPengajuan::Disetujui;
        }
        $pengajuan->save();

        if ($hasilAda) {
            AuditLog::catat(
                'koreksi_hasil_turnitin',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'persentase_lama' => $hasilAda['persentase_similaritas'],
                    'persentase_baru' => $persen,
                    'alasan' => $validated['alasan_koreksi'],
                ],
                $user
            );

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => $pengajuan->status->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $user->id,
                'peran_pelaku' => 'admin_fakultas',
                'aksi' => 'Koreksi Hasil Turnitin',
                'catatan' => "Persentase Turnitin dikoreksi dari {$hasilAda['persentase_similaritas']}% menjadi {$persen}%. Alasan: {$validated['alasan_koreksi']}",
                'created_at' => now(),
            ]);
        } else {
            AuditLog::catat(
                'catat_hasil_turnitin',
                'pengajuan',
                (string) $pengajuan->id,
                [
                    'nomor_tiket' => $pengajuan->nomor_tiket,
                    'persentase' => $persen,
                    'status' => $statusKelolosan,
                    'kategori' => $kategori,
                ],
                $user
            );

            LinimasaPengajuan::create([
                'pengajuan_id' => $pengajuan->id,
                'status_dari' => StatusPengajuan::DalamVerifikasi->value,
                'status_ke' => $pengajuan->status->value,
                'pelaku_id' => $user->id,
                'peran_pelaku' => 'admin_fakultas',
                'aksi' => 'Catat Hasil Turnitin',
                'catatan' => "Hasil pemeriksaan Turnitin dicatat: {$persen}% ({$statusKelolosan} - {$kategori}).",
                'created_at' => now(),
            ]);
        }

        return back()
            ->with('status_turnitin', "Hasil Turnitin berhasil dicatat: {$persen}% ({$statusKelolosan} - {$kategori}).")
            ->withFragment('seksi-turnitin');
    }
}
