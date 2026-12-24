<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\JabatanDosen;
use App\Models\PeriodeAkademik;
use App\Models\PersyaratanLayanan;
use App\Models\User;
use App\Services\PembayaranLayananService;
use App\Services\PengaturanService;
use App\Services\PenomoranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PengaturanSistemController extends Controller
{
    /**
     * Memastikan hanya Super Admin yang dapat mengakses pengaturan sistem.
     */
    protected function otorisasiSuperAdmin(): void
    {
        $user = auth()->user();
        if (! $user || ! $user->punyaPeran(PeranKode::SuperAdmin)) {
            abort(403, 'Akses khusus Super Admin.');
        }
    }

    /**
     * Tampilan utama halaman pengaturan sistem terpusat.
     */
    public function index(PengaturanService $service, PenomoranService $penomoran): View
    {
        $this->otorisasiSuperAdmin();

        $pengaturan = $service->all();

        // Pejabat Dekanat saat ini (Read-Only)
        $dekan = User::whereHas('perans', fn ($q) => $q->where('kode', 'dekan'))
            ->with('profilPejabat')
            ->first();

        $wakilDekan = User::whereHas('perans', fn ($q) => $q->whereIn('kode', ['wakil_dekan', 'wakil-dekan']))
            ->with('profilPejabat')
            ->first();

        $kaprodis = JabatanDosen::with(['dosen', 'prodi'])
            ->aktif()
            ->where('jenis', JenisJabatan::Kaprodi->value)
            ->get();

        $periodeAktif = PeriodeAkademik::aktif();
        $tahunPenomoran = (int) now('Asia/Makassar')->year;
        $ringkasanPenomoran = $penomoran->ringkasanPenghitungPerTahun($tahunPenomoran);

        return view('dasbor.super-admin.pengaturan.index', compact(
            'pengaturan',
            'dekan',
            'wakilDekan',
            'kaprodis',
            'service',
            'periodeAktif',
            'tahunPenomoran',
            'ringkasanPenomoran'
        ));
    }

    /**
     * Simpan pembaruan pengaturan sistem.
     */
    public function update(Request $request, PengaturanService $service, PembayaranLayananService $pembayaranService): RedirectResponse
    {
        $this->otorisasiSuperAdmin();

        $input = $request->all();
        if (array_key_exists('yudisium_biaya', $input) && trim((string) $input['yudisium_biaya']) !== '') {
            $input['yudisium_biaya'] = $pembayaranService->normalisasiInputNominal($input['yudisium_biaya']);
        }

        $validated = Validator::make($input, [
            'instansi_nama_fakultas' => ['required', 'string', 'max:255'],
            'instansi_nama_universitas' => ['required', 'string', 'max:255'],
            'kontak_whatsapp_tu' => ['nullable', 'string', 'regex:/^[0-9+ \-]+$/'],
            'kontak_email_tu' => ['nullable', 'email', 'max:255'],
            'kontak_alamat' => ['nullable', 'string', 'max:1000'],
            'kontak_peta_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'kontak_peta_lng' => ['nullable', 'numeric', 'between:-180,180'],
            'kontak_peta_tautan' => ['nullable', 'url', 'regex:/^(https:\/\/)?(maps\.app\.goo\.gl|www\.google\.com\/maps|google\.com\/maps)/i'],
            'footer_teks' => ['nullable', 'string', 'max:500'],
            'bantuan_jam_layanan' => ['nullable', 'string', 'max:500'],
            'rekening_fakultas_bank' => ['sometimes', 'nullable', 'string', 'max:80'],
            'rekening_fakultas_nomor' => ['sometimes', 'nullable', 'string', 'max:50'],
            'rekening_fakultas_atas_nama' => ['sometimes', 'nullable', 'string', 'max:150'],
            'yudisium_biaya' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:1000000000'],
            'yudisium_keterangan_pembayaran' => ['sometimes', 'nullable', 'string', 'max:500'],
        ], [
            'instansi_nama_fakultas.required' => 'Nama fakultas wajib diisi.',
            'instansi_nama_universitas.required' => 'Nama universitas wajib diisi.',
            'kontak_whatsapp_tu.regex' => 'Nomor WhatsApp hanya boleh memuat angka dan tanda plus (+).',
            'kontak_email_tu.email' => 'Format surel kontak tidak sah.',
            'kontak_peta_lat.numeric' => 'Titik lintang harus berupa angka desimal.',
            'kontak_peta_lat.between' => 'Titik lintang harus bernilai antara -90 hingga 90 derajat.',
            'kontak_peta_lng.numeric' => 'Titik bujur harus berupa angka desimal.',
            'kontak_peta_lng.between' => 'Titik bujur harus bernilai antara -180 hingga 180 derajat.',
            'kontak_peta_tautan.regex' => 'Tautan Google Maps harus mengarah ke domain resmi Google Maps (maps.app.goo.gl atau google.com/maps).',
            'yudisium_biaya.integer' => 'Biaya yudisium harus berupa angka bulat dalam Rupiah.',
            'yudisium_biaya.min' => 'Biaya yudisium minimal Rp 1.',
            'yudisium_biaya.max' => 'Biaya yudisium melebihi batas maksimal yang diizinkan.',
            'yudisium_keterangan_pembayaran.max' => 'Keterangan pembayaran yudisium maksimal 500 karakter.',
        ])->validate();

        $perubahan = [];
        $kunciDaftar = [
            'instansi_nama_fakultas',
            'instansi_nama_universitas',
            'kontak_whatsapp_tu',
            'kontak_email_tu',
            'kontak_alamat',
            'kontak_peta_lat',
            'kontak_peta_lng',
            'kontak_peta_tautan',
            'footer_teks',
            'bantuan_jam_layanan',
        ];

        foreach ($kunciDaftar as $kunci) {
            $nilaiBaru = $validated[$kunci] ?? null;
            $nilaiLama = $service->get($kunci);

            if ((string) $nilaiLama !== (string) $nilaiBaru) {
                $perubahan[$kunci] = [
                    'lama' => $nilaiLama,
                    'baru' => $nilaiBaru,
                ];
                $service->set($kunci, $nilaiBaru, auth()->id());
            }
        }

        foreach (['rekening_fakultas_bank', 'rekening_fakultas_nomor', 'rekening_fakultas_atas_nama'] as $kunciRek) {
            if (! $request->has($kunciRek)) {
                continue;
            }
            $nilaiBaru = trim((string) ($validated[$kunciRek] ?? ''));
            if ($nilaiBaru === '') {
                continue;
            }
            $nilaiLama = $service->get($kunciRek);
            if ((string) $nilaiLama !== $nilaiBaru) {
                $perubahan[$kunciRek] = [
                    'lama' => $nilaiLama,
                    'baru' => $nilaiBaru,
                ];
                $service->set($kunciRek, $nilaiBaru, auth()->id());
            }
        }

        $yudisiumBerubah = false;
        if ($request->has('yudisium_biaya') && isset($validated['yudisium_biaya']) && (int) $validated['yudisium_biaya'] > 0) {
            $nilaiBaru = (string) (int) $validated['yudisium_biaya'];
            $nilaiLama = (string) $service->get('yudisium_biaya');
            if ($nilaiLama !== $nilaiBaru) {
                $perubahan['yudisium_biaya'] = [
                    'lama' => $nilaiLama,
                    'baru' => $nilaiBaru,
                ];
                $service->set('yudisium_biaya', $nilaiBaru, auth()->id());
                $yudisiumBerubah = true;
            }
        }

        if ($request->has('yudisium_keterangan_pembayaran')) {
            $nilaiBaru = trim((string) ($validated['yudisium_keterangan_pembayaran'] ?? ''));
            if ($nilaiBaru !== '') {
                $nilaiLama = (string) $service->get('yudisium_keterangan_pembayaran');
                if ($nilaiLama !== $nilaiBaru) {
                    $perubahan['yudisium_keterangan_pembayaran'] = [
                        'lama' => $nilaiLama,
                        'baru' => $nilaiBaru,
                    ];
                    $service->set('yudisium_keterangan_pembayaran', $nilaiBaru, auth()->id());
                    $yudisiumBerubah = true;
                }
            }
        }

        if ($yudisiumBerubah) {
            $biayaFormat = number_format($service->biayaYudisium(), 0, ',', '.');
            PersyaratanLayanan::query()
                ->where('kode_slot', 'bukti_bayar_yudisium')
                ->update([
                    'nama_persyaratan' => "Bukti Struk Bayar Yudisium Rp {$biayaFormat}",
                    'deskripsi' => $service->keteranganBayarYudisium(),
                ]);
        }

        if (! empty($perubahan)) {
            AuditLog::catat(
                aksi: 'ubah_pengaturan_sistem',
                objekTipe: 'pengaturan_sistem',
                objekId: 'global',
                data: ['perubahan' => $perubahan]
            );
        }

        return redirect()->route('dasbor.super-admin.pengaturan-sistem')
            ->with('sukses', 'Pengaturan sistem berhasil diperbarui.');
    }
}
