<?php

namespace App\Services;

use App\Enums\JenisJabatan;
use App\Enums\PeranKode;
use App\Enums\StatusDokumen;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Models\AuditLog;
use App\Models\Berkas;
use App\Models\Dokumen;
use App\Models\Layanan;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Notifications\NotifikasiTtdLuar;
use App\Support\DaftarDosenPilihan;
use App\Support\LencanaMenu;
use App\Support\NotifikasiAdministrasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PersetujuanTtdLuarService
{
    public const KUNCI_SNAPSHOT = 'pengesahan_ttd_luar';

    public function __construct(
        protected RelasiAkademikService $relasiAkademikService,
        protected PengaturanService $pengaturanService,
        protected BerkasService $berkasService,
    ) {}

    /**
     * Ambil persyaratan pasca-persetujuan (tahap Kirim Persetujuan) yang aktif pada layanan pengajuan.
     */
    public function persyaratanPascaPersetujuanUtama(Pengajuan $pengajuan): ?PersyaratanLayanan
    {
        $pengajuan->loadMissing('layanan.persyaratan');

        return $pengajuan->layanan?->persyaratan
            ->first(static fn (PersyaratanLayanan $syarat): bool => $syarat->is_active !== false && $syarat->adalahPascaPersetujuan());
    }

    /**
     * Ambil berkas scan pasca-persetujuan aktif milik pengajuan ini.
     */
    public function berkasScanAktif(Pengajuan $pengajuan): ?Berkas
    {
        $syarat = $this->persyaratanPascaPersetujuanUtama($pengajuan);
        if (! $syarat) {
            return null;
        }

        if ($pengajuan->relationLoaded('berkas')) {
            return $pengajuan->berkas
                ->where('persyaratan_id', $syarat->id)
                ->where('aktif', true)
                ->sortByDesc('id')
                ->first();
        }

        return $pengajuan->berkas()
            ->where('persyaratan_id', $syarat->id)
            ->where('aktif', true)
            ->latest('id')
            ->first();
    }

    /**
     * Cari Ketua Program Studi (Kaprodi) aktif untuk program studi mahasiswa pemohon.
     */
    public function cariKaprodi(Pengajuan $pengajuan): ?User
    {
        $pengajuan->loadMissing('user.profilMahasiswa');
        $prodiId = $pengajuan->user?->profilMahasiswa?->prodi_id;
        if (! $prodiId) {
            return null;
        }

        return User::query()
            ->aktifUntukPilihan()
            ->whereHas('jabatanDosen', fn ($q) => $q->where('jenis', JenisJabatan::Kaprodi->value)
                ->where('prodi_id', $prodiId)
                ->aktif())
            ->with('profilDosen')
            ->first();
    }

    /**
     * Cari Dosen Pembimbing Akademik (PA) aktif dari relasi akademik mahasiswa.
     */
    public function cariDosenPa(Pengajuan $pengajuan): ?User
    {
        $pengajuan->loadMissing('user.profilMahasiswa');
        if (! $pengajuan->user) {
            return null;
        }

        return $this->relasiAkademikService->dosenPaAktifMahasiswa($pengajuan->user);
    }

    /**
     * Cek apakah pengajuan ini memerlukan pengesahan digital internal Dosen PA dan Kaprodi (Layanan 12).
     */
    public function butuhPengesahanPaDanKaprodi(Pengajuan $pengajuan): bool
    {
        $pengajuan->loadMissing('layanan');

        return $pengajuan->adalahLayananPindahUniversitas();
    }

    /**
     * Kembalikan konfigurasi teks, daftar pihak internal/eksternal, panduan, dan checklist per layanan
     * yang menggunakan alur 2-tahap TTD luar.
     *
     * @return array{
     *     kode: string,
     *     butuh_pa_kaprodi: bool,
     *     jumlah_internal: int,
     *     daftar_internal_teks: string,
     *     jumlah_eksternal: int,
     *     daftar_eksternal: list<string>,
     *     daftar_eksternal_teks: string,
     *     label_dokumen_cetak: string,
     *     label_status_menunggu_ttd: string,
     *     deskripsi_langkah_3: string,
     *     judul_info_langkah_2: string,
     *     deskripsi_info_langkah_2: string,
     *     deskripsi_konfirmasi_awal: string,
     *     ringkasan_tahap_3a: string,
     *     ringkasan_tahap_3b: string,
     *     deskripsi_panel_mahasiswa: string,
     *     deskripsi_panel_admin: string,
     *     panduan_langkah_1: string,
     *     panduan_langkah_2: string,
     *     checklist_identitas: string,
     *     checklist_paraf: string,
     *     placeholder_catatan_konfirmasi: string,
     *     placeholder_revisi_scan: string,
     *     judul_modal_terbit: string,
     *     deskripsi_modal_terbit: string
     * }
     */
    public function konfigurasiAlur(Pengajuan|Layanan $sumber): array
    {
        $layanan = $sumber instanceof Pengajuan ? $sumber->layanan : $sumber;
        $kode = (string) ($layanan?->kode ?? '');
        $slug = (string) ($layanan?->slug ?? '');

        if ($kode === '10' || $slug === 'cuti-akademik') {
            return [
                'kode' => '10',
                'butuh_pa_kaprodi' => false,
                'jumlah_internal' => 2,
                'daftar_internal_teks' => 'Pemohon dan Dekan',
                'jumlah_eksternal' => 1,
                'daftar_eksternal' => ['Orang Tua / Wali Mahasiswa'],
                'daftar_eksternal_teks' => 'Orang Tua / Wali Mahasiswa',
                'label_dokumen_cetak' => 'Formulir Cuti Akademik',
                'label_status_menunggu_ttd' => 'Menunggu TTD Orang Tua/Wali',
                'deskripsi_langkah_3' => 'TTD Dekan & Ortu',
                'judul_info_langkah_2' => 'Tahap Unggah Berkas Awal — Belum Perlu Scan Formulir TTD Orang Tua/Wali',
                'deskripsi_info_langkah_2' => 'Cukup unggah berkas syarat awal dan bukti pembayaran di bawah ini terlebih dahulu. Setelah diverifikasi dan disahkan secara digital oleh Pemohon dan Dekan, dokumen Formulir Cuti Akademik ber-TTD Dekan akan diterbitkan pada langkah Kirim Persetujuan untuk dicetak, ditandatangani Orang Tua / Wali, lalu dipindai dan diunggah kembali.',
                'deskripsi_konfirmasi_awal' => 'Periksa kembali isian Anda lalu kirim permohonan awal. QR tanda tangan Pemohon dibuat otomatis; setelah diverifikasi Fakultas dan disahkan Dekan, lembar cetak Formulir Cuti Akademik ber-TTD Dekan akan tersedia di halaman detail pengajuan untuk ditandatangani Orang Tua / Wali.',
                'ringkasan_tahap_3a' => 'Tahap 3A · Menunggu verifikasi awal berkas & pembayaran serta pengesahan digital Dekan.',
                'ringkasan_tahap_3b' => 'Tahap 3B · Formulir Cuti Akademik ber-TTD Dekan telah terbit. Unduh, lengkapi tanda tangan Orang Tua / Wali, lalu unggah hasil pindaiannya.',
                'deskripsi_panel_mahasiswa' => 'Pemohon dan Dekan disahkan secara digital (QR); Orang Tua / Wali menandatangani basah pada 1 lembar cetak ber-TTD Dekan lalu dipindai dan diunggah kembali.',
                'deskripsi_panel_admin' => 'Kelola pengesahan QR internal (Pemohon dan Dekan) serta verifikasi hasil pindaian Formulir Cuti Akademik bertanda tangan Orang Tua / Wali.',
                'panduan_langkah_1' => 'Unduh dan cetak 1 lembar Formulir Cuti Akademik yang sudah memuat QR digital Dekan FRS dan Pemohon.',
                'panduan_langkah_2' => 'Lengkapi tanda tangan basah dan nama terang Orang Tua / Wali Mahasiswa pada kolom Mengetahui.',
                'checklist_identitas' => 'Data identitas, SKS/IPK, durasi, serta semester dan tahun akademik cuti tidak dimodifikasi.',
                'checklist_paraf' => 'Tanda tangan basah dan nama terang Orang Tua / Wali Mahasiswa sudah lengkap.',
                'placeholder_catatan_konfirmasi' => 'Contoh: Tanda tangan Orang Tua/Wali terbaca jelas dan kode kontrol cocok.',
                'placeholder_revisi_scan' => 'Contoh: Kolom tanda tangan Orang Tua/Wali masih kosong atau hasil pindaian buram.',
                'judul_modal_terbit' => 'Terbitkan Formulir Cuti Ber-TTD Dekan',
                'deskripsi_modal_terbit' => 'Seluruh berkas awal akan ditandai Sesuai dan Formulir Cuti Akademik ber-TTD Dekan (beserta QR Pemohon) akan diterbitkan. Pemohon akan diminta mencetak, melengkapi tanda tangan Orang Tua / Wali, lalu mengunggah hasil pindaian dalam 30 hari. Status cuti mahasiswa baru aktif setelah konfirmasi akhir.',
            ];
        }

        if ($kode === '11' || $slug === 'aktif-kuliah-kembali') {
            return [
                'kode' => '11',
                'butuh_pa_kaprodi' => false,
                'jumlah_internal' => 2,
                'daftar_internal_teks' => 'Pemohon dan Dekan',
                'jumlah_eksternal' => 1,
                'daftar_eksternal' => ['Orang Tua / Wali Mahasiswa'],
                'daftar_eksternal_teks' => 'Orang Tua / Wali Mahasiswa',
                'label_dokumen_cetak' => 'Formulir Aktif Kuliah Kembali',
                'label_status_menunggu_ttd' => 'Menunggu TTD Orang Tua/Wali',
                'deskripsi_langkah_3' => 'TTD Dekan & Ortu',
                'judul_info_langkah_2' => 'Tahap Unggah Berkas Awal — Belum Perlu Scan Formulir TTD Orang Tua/Wali',
                'deskripsi_info_langkah_2' => 'Cukup unggah berkas syarat awal di bawah ini terlebih dahulu. Setelah diverifikasi dan disahkan secara digital oleh Pemohon dan Dekan, dokumen Formulir Aktif Kuliah Kembali ber-TTD Dekan akan diterbitkan pada langkah Kirim Persetujuan untuk dicetak, ditandatangani Orang Tua / Wali, lalu dipindai dan diunggah kembali.',
                'deskripsi_konfirmasi_awal' => 'Periksa kembali isian Anda lalu kirim permohonan awal. QR tanda tangan Pemohon dibuat otomatis; setelah diverifikasi Fakultas dan disahkan Dekan, lembar cetak Formulir Aktif Kuliah Kembali ber-TTD Dekan akan tersedia di halaman detail pengajuan untuk ditandatangani Orang Tua / Wali.',
                'ringkasan_tahap_3a' => 'Tahap 3A · Menunggu verifikasi awal berkas dan pengesahan digital Dekan.',
                'ringkasan_tahap_3b' => 'Tahap 3B · Formulir Aktif Kuliah Kembali ber-TTD Dekan telah terbit. Unduh, lengkapi tanda tangan Orang Tua / Wali, lalu unggah hasil pindaiannya.',
                'deskripsi_panel_mahasiswa' => 'Pemohon dan Dekan disahkan secara digital (QR); Orang Tua / Wali menandatangani basah pada 1 lembar cetak ber-TTD Dekan lalu dipindai dan diunggah kembali.',
                'deskripsi_panel_admin' => 'Kelola pengesahan QR internal (Pemohon dan Dekan) serta verifikasi hasil pindaian Formulir Aktif Kuliah Kembali bertanda tangan Orang Tua / Wali.',
                'panduan_langkah_1' => 'Unduh dan cetak 1 lembar Formulir Aktif Kuliah Kembali yang sudah memuat QR digital Dekan FRS dan Pemohon.',
                'panduan_langkah_2' => 'Lengkapi tanda tangan basah dan nama terang Orang Tua / Wali Mahasiswa pada kolom Mengetahui.',
                'checklist_identitas' => 'Data identitas, kategori pemohon, nomor surat cuti (bila ada), serta semester dan tahun aktif tidak dimodifikasi.',
                'checklist_paraf' => 'Tanda tangan basah dan nama terang Orang Tua / Wali Mahasiswa sudah lengkap.',
                'placeholder_catatan_konfirmasi' => 'Contoh: Tanda tangan Orang Tua/Wali lengkap dan kode kontrol sesuai.',
                'placeholder_revisi_scan' => 'Contoh: Kolom tanda tangan Orang Tua/Wali belum diisi atau bagian bawah terpotong.',
                'judul_modal_terbit' => 'Terbitkan Formulir Aktif Kembali Ber-TTD Dekan',
                'deskripsi_modal_terbit' => 'Seluruh berkas awal akan ditandai Sesuai dan Formulir Aktif Kuliah Kembali ber-TTD Dekan (beserta QR Pemohon) akan diterbitkan. Pemohon akan diminta mencetak, melengkapi tanda tangan Orang Tua / Wali, lalu mengunggah hasil pindaian dalam 30 hari. Penutupan status cuti tercatat setelah konfirmasi akhir.',
            ];
        }

        // Bawaan: Layanan 12 (Pindah Universitas) dan layanan clearance 4 pejabat lainnya
        return [
            'kode' => $kode !== '' ? $kode : '12',
            'butuh_pa_kaprodi' => true,
            'jumlah_internal' => 4,
            'daftar_internal_teks' => 'Pemohon, Dosen PA, Kaprodi, dan Dekan',
            'jumlah_eksternal' => 4,
            'daftar_eksternal' => ['Orang Tua / Wali', 'Kepala Perpustakaan', 'Direktur Keuangan (BAUK)', 'Direktur Akademik (BAA)'],
            'daftar_eksternal_teks' => 'Orang Tua / Wali, Kepala Perpustakaan, Direktur Keuangan (BAUK), dan Direktur Akademik (BAA)',
            'label_dokumen_cetak' => 'Formulir Pindah Universitas',
            'label_status_menunggu_ttd' => 'Menunggu TTD & Paraf Luar',
            'deskripsi_langkah_3' => 'TTD & Scan Paraf',
            'judul_info_langkah_2' => 'Tahap Unggah Berkas Awal — Belum Perlu Scan Formulir Berparaf',
            'deskripsi_info_langkah_2' => 'Cukup unggah berkas syarat awal di bawah ini terlebih dahulu. Setelah pengajuan diverifikasi dan disahkan secara digital (Pemohon, Dosen PA, Kaprodi, dan Dekan), dokumen ber-TTD Dekan akan diterbitkan pada langkah Kirim Persetujuan untuk dicetak, dimintakan TTD/paraf pihak eksternal, lalu dipindai dan diunggah kembali.',
            'deskripsi_konfirmasi_awal' => 'Periksa kembali isian Anda lalu kirim permohonan awal. QR tanda tangan Pemohon dibuat otomatis; setelah disahkan Dosen PA, Kaprodi, dan Dekan, lembar cetak ber-TTD Dekan akan tersedia di halaman detail pengajuan.',
            'ringkasan_tahap_3a' => 'Tahap 3A · Menunggu verifikasi awal Fakultas serta TTD digital Dosen PA, Kaprodi, dan Dekan.',
            'ringkasan_tahap_3b' => 'Tahap 3B · Dokumen ber-TTD Dekan telah terbit. Unduh, lengkapi TTD/paraf pihak eksternal, lalu unggah hasil pindaian.',
            'deskripsi_panel_mahasiswa' => '4 pihak internal disahkan secara digital (QR); pihak eksternal ditandatangani/diparaf basah pada 1 lembar cetak ber-TTD Dekan lalu dipindai dan diunggah kembali.',
            'deskripsi_panel_admin' => 'Kelola pengesahan QR pihak internal (Pemohon, Dosen PA, Kaprodi, Dekan) serta verifikasi hasil pindaian TTD/paraf eksternal.',
            'panduan_langkah_1' => 'Unduh dan cetak 1 lembar Formulir Pindah Universitas yang sudah memuat QR digital Dekan, Kaprodi, Dosen PA, dan Pemohon.',
            'panduan_langkah_2' => 'Lengkapi tanda tangan & paraf basah dari 4 pihak eksternal: Orang Tua / Wali, Kepala Perpustakaan, Direktur Keuangan (BAUK), dan Direktur Akademik (BAA).',
            'checklist_identitas' => 'Data identitas, SKS, IPK, dan perguruan tinggi/prodi tujuan tidak dimodifikasi.',
            'checklist_paraf' => 'Tanda tangan Orang Tua/Wali serta paraf Kepala Perpustakaan, Direktur Keuangan, dan Direktur Akademik sudah lengkap.',
            'placeholder_catatan_konfirmasi' => 'Contoh: Seluruh paraf 4 pihak eksternal telah diperiksa dan lengkap.',
            'placeholder_revisi_scan' => 'Contoh: Paraf Direktur Keuangan (BAUK) masih kosong dan halaman bawah sedikit terpotong.',
            'judul_modal_terbit' => 'Terbitkan Lembar Persetujuan Ber-TTD Dekan',
            'deskripsi_modal_terbit' => 'Seluruh berkas awal akan ditandai Sesuai dan Lembar Persetujuan ber-TTD Dekan (beserta QR Pemohon, Dosen PA, dan Kaprodi) akan diterbitkan. Pemohon akan diminta mencetak, melengkapi TTD/paraf pihak eksternal, lalu mengunggah hasil pindaian dalam 30 hari.',
        ];
    }

    /**
     * Periksa apakah aktor berwenang mengesahkan paraf digital Dosen PA (langsung atau a.n.).
     */
    public function bolehSahkanDosenPa(User $aktor, Pengajuan $pengajuan): bool
    {
        if (! $aktor->aksesAktif() || ! $this->butuhPengesahanPaDanKaprodi($pengajuan)) {
            return false;
        }

        if (! in_array($pengajuan->status, [StatusPengajuan::Diajukan, StatusPengajuan::DalamVerifikasi, StatusPengajuan::Disetujui], true)) {
            return false;
        }

        if ($aktor->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            return true;
        }

        $dataPa = $this->dataPengesahan($pengajuan)['dosen_pa'] ?? [];
        if (! empty($dataPa['dosen_id']) && (int) $dataPa['dosen_id'] === (int) $aktor->id) {
            return $aktor->punyaPeran(PeranKode::Dosen);
        }

        return $aktor->punyaPeran(PeranKode::Dosen)
            && $pengajuan->user !== null
            && $aktor->apakahDosenPaDari($pengajuan->user);
    }

    /**
     * Periksa apakah aktor berwenang mengesahkan TTD digital Ketua Program Studi (langsung atau a.n.).
     */
    public function bolehSahkanKaprodi(User $aktor, Pengajuan $pengajuan): bool
    {
        if (! $aktor->aksesAktif() || ! $this->butuhPengesahanPaDanKaprodi($pengajuan)) {
            return false;
        }

        if (! in_array($pengajuan->status, [StatusPengajuan::Diajukan, StatusPengajuan::DalamVerifikasi, StatusPengajuan::Disetujui], true)) {
            return false;
        }

        if ($aktor->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            return true;
        }

        $dataKaprodi = $this->dataPengesahan($pengajuan)['kaprodi'] ?? [];
        if (! empty($dataKaprodi['dosen_id']) && (int) $dataKaprodi['dosen_id'] === (int) $aktor->id) {
            return $aktor->punyaPeran(PeranKode::Dosen);
        }

        return $aktor->punyaPeran(PeranKode::Dosen)
            && $pengajuan->user !== null
            && $aktor->apakahKaprodiDari($pengajuan->user);
    }

    /**
     * Ambil blok snapshot pengesahan TTD luar terstruktur.
     *
     * @return array<string, mixed>
     */
    public function dataPengesahan(Pengajuan $pengajuan): array
    {
        $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
        $blok = $snapshot[self::KUNCI_SNAPSHOT] ?? null;

        return is_array($blok) ? $blok : [];
    }

    /**
     * Apakah seluruh pengesahan digital internal pra-Dekan (Dosen PA & Kaprodi) sudah lengkap?
     */
    public function pengesahanInternalLengkap(Pengajuan $pengajuan): bool
    {
        if (! $this->butuhPengesahanPaDanKaprodi($pengajuan)) {
            return true;
        }

        $data = $this->dataPengesahan($pengajuan);

        return (($data['dosen_pa']['status'] ?? null) === 'disahkan')
            && (($data['kaprodi']['status'] ?? null) === 'disahkan');
    }

    /**
     * Inisialisasi struktur TTD digital Pemohon (otomatis QR), Dosen PA, dan Kaprodi saat pengajuan diserahkan.
     */
    public function inisialisasiSaatDiajukan(Pengajuan $pengajuan, User $pemohon): Pengajuan
    {
        $pengajuan->loadMissing(['layanan', 'user.profilMahasiswa.prodi']);
        if (! $pengajuan->butuhAlurTtdLuar()) {
            return $pengajuan;
        }

        $snapshot = is_array($pengajuan->snapshot_data) ? $pengajuan->snapshot_data : [];
        $eksisting = is_array($snapshot[self::KUNCI_SNAPSHOT] ?? null) ? $snapshot[self::KUNCI_SNAPSHOT] : [];

        $namaPemohon = (string) ($snapshot['pemohon']['nama'] ?? $pemohon->name);
        $nimPemohon = (string) ($snapshot['pemohon']['nim'] ?? $pemohon->profilMahasiswa?->nim ?? '-');
        $prodiNama = (string) ($snapshot['pemohon']['prodi'] ?? $pemohon->profilMahasiswa?->prodi?->nama ?? '-');

        $tokenPemohon = (string) ($eksisting['pemohon']['token_qr'] ?? '');
        if ($tokenPemohon === '') {
            $tokenPemohon = Str::random(32);
        }

        $pengesahanBaru = [
            'pemohon' => [
                'status' => 'disahkan',
                'nama' => $namaPemohon,
                'nim' => $nimPemohon,
                'waktu' => $eksisting['pemohon']['waktu'] ?? now('Asia/Makassar')->toIso8601String(),
                'token_qr' => $tokenPemohon,
            ],
            'scan_persetujuan' => array_merge([
                'status' => 'belum_diunggah',
                'diunggah_pada' => null,
                'catatan_revisi_scan' => null,
                'dikonfirmasi_oleh_id' => null,
                'dikonfirmasi_oleh_nama' => null,
                'dikonfirmasi_pada' => null,
                'checklist' => [],
            ], is_array($eksisting['scan_persetujuan'] ?? null) ? $eksisting['scan_persetujuan'] : []),
        ];

        $dosenPa = null;
        $kaprodi = null;

        if ($this->butuhPengesahanPaDanKaprodi($pengajuan)) {
            $dosenPa = $this->cariDosenPa($pengajuan);
            $kaprodi = $this->cariKaprodi($pengajuan);

            $paEksisting = is_array($eksisting['dosen_pa'] ?? null) ? $eksisting['dosen_pa'] : [];
            $kaprodiEksisting = is_array($eksisting['kaprodi'] ?? null) ? $eksisting['kaprodi'] : [];

            $pengesahanBaru['dosen_pa'] = ($paEksisting['status'] ?? null) === 'disahkan'
                ? $paEksisting
                : [
                    'status' => 'menunggu',
                    'dosen_id' => $dosenPa?->id,
                    'nama' => $dosenPa ? DaftarDosenPilihan::namaUntukArsip($dosenPa) : null,
                    'nidn' => $dosenPa?->profilDosen?->nidn,
                    'waktu' => null,
                    'mode' => null,
                    'keterangan_an' => null,
                    'disahkan_oleh_id' => null,
                    'disahkan_oleh_nama' => null,
                    'catatan' => null,
                    'token_qr' => null,
                ];

            $pengesahanBaru['kaprodi'] = ($kaprodiEksisting['status'] ?? null) === 'disahkan'
                ? $kaprodiEksisting
                : [
                    'status' => 'menunggu',
                    'dosen_id' => $kaprodi?->id,
                    'nama' => $kaprodi ? DaftarDosenPilihan::namaUntukArsip($kaprodi) : null,
                    'nidn' => $kaprodi?->profilDosen?->nidn,
                    'jabatan' => "Ketua Program Studi {$prodiNama}",
                    'waktu' => null,
                    'mode' => null,
                    'keterangan_an' => null,
                    'disahkan_oleh_id' => null,
                    'disahkan_oleh_nama' => null,
                    'catatan' => null,
                    'token_qr' => null,
                ];
        }

        $snapshot[self::KUNCI_SNAPSHOT] = $pengesahanBaru;
        $pengajuan->snapshot_data = $snapshot;
        $pengajuan->save();

        // Kirim notifikasi paralel ke Dosen PA dan Kaprodi bila masih berstatus menunggu
        if ($dosenPa && ($pengesahanBaru['dosen_pa']['status'] ?? null) === 'menunggu') {
            $dosenPa->notify(new NotifikasiTtdLuar($pengajuan, 'menunggu_pengesahan_pa'));
        }

        if ($kaprodi && ($pengesahanBaru['kaprodi']['status'] ?? null) === 'menunggu') {
            $kaprodi->notify(new NotifikasiTtdLuar($pengajuan, 'menunggu_pengesahan_kaprodi'));
        }

        return $pengajuan;
    }

    /**
     * Sahkan paraf digital Dosen Pembimbing Akademik (langsung oleh PA atau a.n. oleh staf/pimpinan fakultas).
     */
    public function sahkanDosenPa(Pengajuan $pengajuan, User $aktor, ?string $catatan = null): Pengajuan
    {
        if (! $this->bolehSahkanDosenPa($aktor, $pengajuan)) {
            abort(403, 'Anda tidak berwenang mengesahkan paraf digital Dosen Pembimbing Akademik pada pengajuan ini.');
        }

        return DB::transaction(function () use ($pengajuan, $aktor, $catatan): Pengajuan {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with(['layanan', 'user.profilMahasiswa.prodi'])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $snapshot = is_array($locked->snapshot_data) ? $locked->snapshot_data : [];
            $blok = is_array($snapshot[self::KUNCI_SNAPSHOT] ?? null) ? $snapshot[self::KUNCI_SNAPSHOT] : [];
            $paLama = is_array($blok['dosen_pa'] ?? null) ? $blok['dosen_pa'] : [];

            $dosenPaResmi = $this->cariDosenPa($locked);
            $adalahLangsung = $aktor->punyaPeran(PeranKode::Dosen)
                && (
                    ($dosenPaResmi && (int) $dosenPaResmi->id === (int) $aktor->id)
                    || (! empty($paLama['dosen_id']) && (int) $paLama['dosen_id'] === (int) $aktor->id)
                    || ($locked->user !== null && $aktor->apakahDosenPaDari($locked->user))
                );

            $namaAktor = $this->namaPejabatAktor($aktor);
            $namaTampil = $adalahLangsung
                ? $namaAktor
                : ($dosenPaResmi ? DaftarDosenPilihan::namaUntukArsip($dosenPaResmi) : ($paLama['nama'] ?: $namaAktor));
            $nidnTampil = $adalahLangsung
                ? ($aktor->profilDosen?->nidn ?? '-')
                : ($dosenPaResmi?->profilDosen?->nidn ?? ($paLama['nidn'] ?? ($aktor->profilPejabat?->nip_nidn ?? '-')));
            $keteranganAn = $adalahLangsung
                ? null
                : 'a.n. Dosen Pembimbing Akademik oleh '.$this->labelJabatanAktor($aktor);

            $waktu = now('Asia/Makassar');
            $tokenQr = (string) ($paLama['token_qr'] ?? '');
            if ($tokenQr === '') {
                $tokenQr = Str::random(32);
            }

            $catatanBersih = trim((string) ($catatan ?? ''));

            $blok['dosen_pa'] = [
                'status' => 'disahkan',
                'dosen_id' => $dosenPaResmi?->id ?? ($adalahLangsung ? $aktor->id : ($paLama['dosen_id'] ?? null)),
                'nama' => $namaTampil,
                'nidn' => $nidnTampil ?: '-',
                'waktu' => $waktu->toIso8601String(),
                'mode' => $adalahLangsung ? 'langsung' : 'atas_nama',
                'keterangan_an' => $keteranganAn,
                'disahkan_oleh_id' => $aktor->id,
                'disahkan_oleh_nama' => $namaAktor,
                'catatan' => $catatanBersih !== '' ? $catatanBersih : null,
                'token_qr' => $tokenQr,
            ];

            $snapshot[self::KUNCI_SNAPSHOT] = $blok;
            $locked->snapshot_data = $snapshot;
            $locked->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $locked->status->value,
                'status_ke' => $locked->status->value,
                'pelaku_id' => $aktor->id,
                'peran_pelaku' => $adalahLangsung ? 'dosen' : $this->kodePeranPelaku($aktor),
                'aksi' => $adalahLangsung ? 'Paraf Digital Dosen PA Disahkan' : 'Paraf Digital a.n. Dosen PA Disahkan',
                'catatan' => $catatanBersih !== ''
                    ? $catatanBersih
                    : ($adalahLangsung
                        ? "Dosen Pembimbing Akademik ({$namaTampil}) mengesahkan clearance pindah universitas secara digital."
                        : "Disahkan secara digital {$keteranganAn} ({$namaAktor})."),
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'sahkan_pa_ttd_luar',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'mode' => $adalahLangsung ? 'langsung' : 'atas_nama',
                    'nama_pa' => $namaTampil,
                    'token_qr_pa' => $tokenQr,
                ],
                $aktor
            );

            $locked->user?->notify(new NotifikasiTtdLuar($locked, 'pengesahan_internal_pa', $catatanBersih));
            LencanaMenu::bersihkanStafAdministrasi();

            return $locked->fresh();
        });
    }

    /**
     * Sahkan TTD digital Ketua Program Studi (langsung oleh Kaprodi atau a.n. oleh staf/pimpinan fakultas).
     */
    public function sahkanKaprodi(Pengajuan $pengajuan, User $aktor, ?string $catatan = null): Pengajuan
    {
        if (! $this->bolehSahkanKaprodi($aktor, $pengajuan)) {
            abort(403, 'Anda tidak berwenang mengesahkan TTD digital Ketua Program Studi pada pengajuan ini.');
        }

        return DB::transaction(function () use ($pengajuan, $aktor, $catatan): Pengajuan {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with(['layanan', 'user.profilMahasiswa.prodi'])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $snapshot = is_array($locked->snapshot_data) ? $locked->snapshot_data : [];
            $blok = is_array($snapshot[self::KUNCI_SNAPSHOT] ?? null) ? $snapshot[self::KUNCI_SNAPSHOT] : [];
            $kaprodiLama = is_array($blok['kaprodi'] ?? null) ? $blok['kaprodi'] : [];
            $prodiNama = (string) ($snapshot['pemohon']['prodi'] ?? $locked->user?->profilMahasiswa?->prodi?->nama ?? '');

            $kaprodiResmi = $this->cariKaprodi($locked);
            $adalahLangsung = $aktor->punyaPeran(PeranKode::Dosen)
                && (
                    ($kaprodiResmi && (int) $kaprodiResmi->id === (int) $aktor->id)
                    || (! empty($kaprodiLama['dosen_id']) && (int) $kaprodiLama['dosen_id'] === (int) $aktor->id)
                    || ($locked->user !== null && $aktor->apakahKaprodiDari($locked->user))
                );

            $namaAktor = $this->namaPejabatAktor($aktor);
            $namaTampil = $adalahLangsung
                ? $namaAktor
                : ($kaprodiResmi ? DaftarDosenPilihan::namaUntukArsip($kaprodiResmi) : ($kaprodiLama['nama'] ?: $namaAktor));
            $nidnTampil = $adalahLangsung
                ? ($aktor->profilDosen?->nidn ?? '-')
                : ($kaprodiResmi?->profilDosen?->nidn ?? ($kaprodiLama['nidn'] ?? ($aktor->profilPejabat?->nip_nidn ?? '-')));
            $jabatanKaprodi = trim("Ketua Program Studi {$prodiNama}");
            $keteranganAn = $adalahLangsung
                ? null
                : "a.n. {$jabatanKaprodi} oleh ".$this->labelJabatanAktor($aktor);

            $waktu = now('Asia/Makassar');
            $tokenQr = (string) ($kaprodiLama['token_qr'] ?? '');
            if ($tokenQr === '') {
                $tokenQr = Str::random(32);
            }

            $catatanBersih = trim((string) ($catatan ?? ''));

            $blok['kaprodi'] = [
                'status' => 'disahkan',
                'dosen_id' => $kaprodiResmi?->id ?? ($adalahLangsung ? $aktor->id : ($kaprodiLama['dosen_id'] ?? null)),
                'nama' => $namaTampil,
                'nidn' => $nidnTampil ?: '-',
                'jabatan' => $jabatanKaprodi,
                'waktu' => $waktu->toIso8601String(),
                'mode' => $adalahLangsung ? 'langsung' : 'atas_nama',
                'keterangan_an' => $keteranganAn,
                'disahkan_oleh_id' => $aktor->id,
                'disahkan_oleh_nama' => $namaAktor,
                'catatan' => $catatanBersih !== '' ? $catatanBersih : null,
                'token_qr' => $tokenQr,
            ];

            $snapshot[self::KUNCI_SNAPSHOT] = $blok;
            $locked->snapshot_data = $snapshot;
            $locked->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $locked->status->value,
                'status_ke' => $locked->status->value,
                'pelaku_id' => $aktor->id,
                'peran_pelaku' => $adalahLangsung ? 'dosen' : $this->kodePeranPelaku($aktor),
                'aksi' => $adalahLangsung ? 'TTD Digital Kaprodi Disahkan' : 'TTD Digital a.n. Kaprodi Disahkan',
                'catatan' => $catatanBersih !== ''
                    ? $catatanBersih
                    : ($adalahLangsung
                        ? "{$jabatanKaprodi} ({$namaTampil}) mengesahkan permohonan pindah universitas secara digital."
                        : "Disahkan secara digital {$keteranganAn} ({$namaAktor})."),
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'sahkan_kaprodi_ttd_luar',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'mode' => $adalahLangsung ? 'langsung' : 'atas_nama',
                    'nama_kaprodi' => $namaTampil,
                    'token_qr_kaprodi' => $tokenQr,
                ],
                $aktor
            );

            $locked->user?->notify(new NotifikasiTtdLuar($locked, 'pengesahan_internal_kaprodi', $catatanBersih));
            LencanaMenu::bersihkanStafAdministrasi();

            return $locked->fresh();
        });
    }

    /**
     * Unggah & kirim scan persetujuan berparaf oleh pemohon pada Langkah 3 (Kirim Persetujuan).
     */
    public function kirimScanPersetujuan(Pengajuan $pengajuan, User $pemohon, ?UploadedFile $file = null): Pengajuan
    {
        if ((int) $pengajuan->user_id !== (int) $pemohon->id) {
            abort(403, 'Anda tidak berwenang mengirim berkas persetujuan pada pengajuan ini.');
        }

        $syaratScan = $this->persyaratanPascaPersetujuanUtama($pengajuan);
        if (! $syaratScan) {
            throw ValidationException::withMessages([
                'berkas' => 'Layanan ini tidak memiliki slot unggah berkas persetujuan pasca TTD Dekan.',
            ]);
        }

        return DB::transaction(function () use ($pengajuan, $pemohon, $syaratScan, $file): Pengajuan {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with(['layanan.persyaratan', 'dokumenTerbitAktif', 'user'])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== StatusPengajuan::MenungguTtdLuar) {
                throw ValidationException::withMessages([
                    'status' => 'Unggah scan persetujuan hanya dapat dilakukan ketika status pengajuan adalah Menunggu TTD Luar.',
                ]);
            }

            if ($file !== null) {
                $this->berkasService->simpanBerkasPengajuan(
                    file: $file,
                    persyaratan: $syaratScan,
                    pengajuan: $locked,
                    pengunggah: $pemohon
                );
            }

            $berkasAktif = $this->berkasScanAktif($locked->fresh('berkas'));
            if (! $berkasAktif) {
                throw ValidationException::withMessages([
                    'berkas' => "Unggah hasil pindaian '{$syaratScan->nama_persyaratan}' terlebih dahulu sebelum mengirim persetujuan.",
                ]);
            }

            $snapshot = is_array($locked->snapshot_data) ? $locked->snapshot_data : [];
            $blok = is_array($snapshot[self::KUNCI_SNAPSHOT] ?? null) ? $snapshot[self::KUNCI_SNAPSHOT] : [];
            $blok['scan_persetujuan'] = array_merge(
                is_array($blok['scan_persetujuan'] ?? null) ? $blok['scan_persetujuan'] : [],
                [
                    'status' => 'menunggu_konfirmasi',
                    'berkas_id' => $berkasAktif->id,
                    'berkas_hash_sha256' => $berkasAktif->hash_sha256,
                    'diunggah_pada' => now('Asia/Makassar')->toIso8601String(),
                    'catatan_revisi_scan' => null,
                ]
            );
            $snapshot[self::KUNCI_SNAPSHOT] = $blok;

            $statusAwal = $locked->status->value;
            $locked->snapshot_data = $snapshot;
            $locked->status = StatusPengajuan::MenungguKonfirmasiAkhir;
            $locked->langkah_saat_ini = 'konfirmasi_akhir';
            $locked->save();

            $this->berkasService->tandaiBerkasPengajuanDiajukan($locked);

            StatusPersyaratanPengajuan::updateOrCreate(
                [
                    'pengajuan_id' => $locked->id,
                    'persyaratan_id' => $syaratScan->id,
                ],
                [
                    'status' => StatusPersyaratan::Menunggu,
                    'catatan_revisi' => null,
                ]
            );

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::MenungguKonfirmasiAkhir->value,
                'pelaku_id' => $pemohon->id,
                'peran_pelaku' => $locked->peranPemohon($pemohon),
                'aksi' => 'Scan Persetujuan Berparaf Dikirim',
                'catatan' => "Pemohon mengunggah pindaian '{$berkasAktif->nama_asli}' (versi {$berkasAktif->versi}) untuk konfirmasi akhir Fakultas.",
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'kirim_scan_persetujuan_ttd_luar',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'berkas_id' => $berkasAktif->id,
                    'hash_sha256' => $berkasAktif->hash_sha256,
                ],
                $pemohon
            );

            NotifikasiAdministrasi::kirimKeStafAktif(new NotifikasiTtdLuar($locked, 'scan_diunggah_pemohon'));
            LencanaMenu::bersihkanStafAdministrasi();

            return $locked->fresh();
        });
    }

    /**
     * Minta mahasiswa mengunggah ulang scan berparaf tanpa membatalkan nomor surat atau TTD Dekan.
     */
    public function mintaUnggahUlangScan(Pengajuan $pengajuan, string $catatan, User $admin): Pengajuan
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak berwenang meminta unggah ulang scan persetujuan.');
        }

        $catatanBersih = trim($catatan);
        if ($catatanBersih === '') {
            throw ValidationException::withMessages([
                'catatan_revisi_scan' => 'Alasan permintaan unggah ulang scan wajib diisi secara jelas.',
            ]);
        }

        $syaratScan = $this->persyaratanPascaPersetujuanUtama($pengajuan);

        return DB::transaction(function () use ($pengajuan, $catatanBersih, $admin, $syaratScan): Pengajuan {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with(['user', 'layanan'])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== StatusPengajuan::MenungguKonfirmasiAkhir) {
                throw ValidationException::withMessages([
                    'status' => 'Permintaan unggah ulang scan hanya berlaku pada status Menunggu Konfirmasi Akhir.',
                ]);
            }

            $snapshot = is_array($locked->snapshot_data) ? $locked->snapshot_data : [];
            $blok = is_array($snapshot[self::KUNCI_SNAPSHOT] ?? null) ? $snapshot[self::KUNCI_SNAPSHOT] : [];
            $blok['scan_persetujuan'] = array_merge(
                is_array($blok['scan_persetujuan'] ?? null) ? $blok['scan_persetujuan'] : [],
                [
                    'status' => 'perlu_unggah_ulang',
                    'catatan_revisi_scan' => $catatanBersih,
                ]
            );
            $snapshot[self::KUNCI_SNAPSHOT] = $blok;

            $statusAwal = $locked->status->value;
            $locked->snapshot_data = $snapshot;
            $locked->status = StatusPengajuan::MenungguTtdLuar;
            $locked->langkah_saat_ini = 'kirim_persetujuan';

            // Beri kelonggaran minimal 7 hari ke depan jika sisa batas waktu sangat mepet
            $minimalBatas = now()->addDays(7);
            if ($locked->batas_ttd_luar_pada === null || $locked->batas_ttd_luar_pada->lt($minimalBatas)) {
                $locked->batas_ttd_luar_pada = $minimalBatas;
                $locked->pengingat_ttd_luar_terkirim_pada = null;
            }
            $locked->save();

            $this->berkasService->tandaiBerkasPengajuanDikembalikan($locked);

            if ($syaratScan) {
                StatusPersyaratanPengajuan::updateOrCreate(
                    [
                        'pengajuan_id' => $locked->id,
                        'persyaratan_id' => $syaratScan->id,
                    ],
                    [
                        'status' => StatusPersyaratan::Ditolak,
                        'catatan_revisi' => $catatanBersih,
                        'diverifikasi_oleh' => $admin->id,
                        'diverifikasi_pada' => now(),
                    ]
                );
            }

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::MenungguTtdLuar->value,
                'pelaku_id' => $admin->id,
                'peran_pelaku' => $this->kodePeranPelaku($admin),
                'aksi' => 'Minta Unggah Ulang Scan Persetujuan',
                'catatan' => $catatanBersih,
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'minta_unggah_ulang_scan_ttd_luar',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'catatan' => $catatanBersih,
                ],
                $admin
            );

            $locked->user?->notify(new NotifikasiTtdLuar($locked, 'scan_perlu_unggah_ulang', $catatanBersih));
            LencanaMenu::bersihkanStafAdministrasi();
            if ($locked->user) {
                LencanaMenu::bersihkanUntukUser($locked->user);
            }

            return $locked->fresh();
        });
    }

    /**
     * Konfirmasi akhir kelengkapan scan berparaf -> naikkan status Dokumen menjadi Sah (Final) & Pengajuan Selesai.
     *
     * @param  array<string, mixed>  $checklist
     */
    public function konfirmasiSelesai(Pengajuan $pengajuan, User $admin, array $checklist = [], ?string $catatan = null): Pengajuan
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak berwenang mengonfirmasi penyelesaian permohonan ini.');
        }

        $syaratScan = $this->persyaratanPascaPersetujuanUtama($pengajuan);

        return DB::transaction(function () use ($pengajuan, $admin, $checklist, $catatan, $syaratScan): Pengajuan {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with(['user', 'layanan.persyaratan', 'dokumenTerbitAktif', 'berkas'])
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== StatusPengajuan::MenungguKonfirmasiAkhir) {
                throw ValidationException::withMessages([
                    'status' => 'Konfirmasi akhir hanya dapat dilakukan pada pengajuan berstatus Menunggu Konfirmasi Akhir.',
                ]);
            }

            $berkasScan = $this->berkasScanAktif($locked);
            if (! $berkasScan) {
                throw ValidationException::withMessages([
                    'berkas' => 'Berkas hasil pindaian berparaf tidak ditemukan pada pengajuan ini.',
                ]);
            }

            $dokumen = $locked->dokumenTerbitAktif;
            if (! $dokumen instanceof Dokumen) {
                throw ValidationException::withMessages([
                    'dokumen' => 'Dokumen persetujuan ber-TTD Dekan untuk pengajuan ini tidak ditemukan.',
                ]);
            }

            $waktuKonfirmasi = now('Asia/Makassar');
            $namaAdmin = $this->namaPejabatAktor($admin);
            $catatanBersih = trim((string) ($catatan ?? ''));

            // Naikkan status Dokumen menjadi Sah (Final) dan simpan tautan hash scan berparaf
            $penandatanganSnapshot = is_array($dokumen->penandatangan_snapshot) ? $dokumen->penandatangan_snapshot : [];
            $penandatanganSnapshot['konfirmasi_akhir'] = [
                'waktu' => $waktuKonfirmasi->toIso8601String(),
                'oleh_id' => $admin->id,
                'oleh_nama' => $namaAdmin,
                'berkas_scan_id' => $berkasScan->id,
                'berkas_scan_hash_sha256' => $berkasScan->hash_sha256,
                'checklist' => $checklist,
                'catatan' => $catatanBersih !== '' ? $catatanBersih : null,
            ];

            $dokumen->status = StatusDokumen::Sah;
            $dokumen->penandatangan_snapshot = $penandatanganSnapshot;
            $dokumen->save();

            if ($syaratScan) {
                StatusPersyaratanPengajuan::updateOrCreate(
                    [
                        'pengajuan_id' => $locked->id,
                        'persyaratan_id' => $syaratScan->id,
                    ],
                    [
                        'status' => StatusPersyaratan::Sesuai,
                        'catatan_revisi' => null,
                        'diverifikasi_oleh' => $admin->id,
                        'diverifikasi_pada' => now(),
                    ]
                );
            }

            $snapshot = is_array($locked->snapshot_data) ? $locked->snapshot_data : [];
            $blok = is_array($snapshot[self::KUNCI_SNAPSHOT] ?? null) ? $snapshot[self::KUNCI_SNAPSHOT] : [];
            $blok['scan_persetujuan'] = array_merge(
                is_array($blok['scan_persetujuan'] ?? null) ? $blok['scan_persetujuan'] : [],
                [
                    'status' => 'terkonfirmasi',
                    'berkas_id' => $berkasScan->id,
                    'berkas_hash_sha256' => $berkasScan->hash_sha256,
                    'dikonfirmasi_oleh_id' => $admin->id,
                    'dikonfirmasi_oleh_nama' => $namaAdmin,
                    'dikonfirmasi_pada' => $waktuKonfirmasi->toIso8601String(),
                    'checklist' => $checklist,
                    'catatan_konfirmasi' => $catatanBersih !== '' ? $catatanBersih : null,
                    'catatan_revisi_scan' => null,
                ]
            );
            $snapshot[self::KUNCI_SNAPSHOT] = $blok;

            $statusAwal = $locked->status->value;
            $locked->snapshot_data = $snapshot;
            $locked->status = StatusPengajuan::Selesai;
            $locked->langkah_saat_ini = 'selesai';
            $locked->save();

            // Sinkronisasi registry cuti / aktif kembali dilakukan tepat saat konfirmasi akhir selesai
            // agar status mahasiswa tidak berubah sebelum TTD Orang Tua/Wali benar-benar lengkap.
            if (in_array($locked->layanan?->kode, ['10'], true) || $locked->layanan?->slug === 'cuti-akademik') {
                app(CutiMahasiswaService::class)->sinkronkanDariPengajuanCuti($locked, $admin);
            }

            if (in_array($locked->layanan?->kode, ['11'], true) || $locked->layanan?->slug === 'aktif-kuliah-kembali') {
                app(CutiMahasiswaService::class)->sinkronkanDariPengajuanAktifKembali($locked, $admin);
            }

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::Selesai->value,
                'pelaku_id' => $admin->id,
                'peran_pelaku' => $this->kodePeranPelaku($admin),
                'aksi' => 'Konfirmasi Akhir Selesai',
                'catatan' => $catatanBersih !== ''
                    ? $catatanBersih
                    : 'Scan formulir berparaf lengkap telah diverifikasi dan dikonfirmasi. Status QR dokumen resmi kini Sah & Lengkap.',
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'konfirmasi_selesai_ttd_luar',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'dokumen_id' => $dokumen->id,
                    'nomor_surat' => $dokumen->nomor_surat,
                    'berkas_scan_id' => $berkasScan->id,
                    'berkas_scan_hash_sha256' => $berkasScan->hash_sha256,
                ],
                $admin
            );

            $locked->user?->notify(new NotifikasiTtdLuar($locked, 'selesai_terkonfirmasi', $catatanBersih));
            LencanaMenu::bersihkanStafAdministrasi();
            if ($locked->user) {
                LencanaMenu::bersihkanUntukUser($locked->user);
            }

            return $locked->fresh();
        });
    }

    /**
     * Buat kode kontrol dokumen yang unik dan ringkas untuk cetak footer (contoh: PND-26-8F4A9C).
     */
    public function buatKodeKontrol(Pengajuan $pengajuan): string
    {
        $awalan = match ($pengajuan->layanan?->kode) {
            '12' => 'PND',
            '10' => 'CTI',
            '11' => 'AKT',
            default => 'FRS',
        };
        $tahun2Digit = now('Asia/Makassar')->format('y');

        for ($i = 0; $i < 10; $i++) {
            $acak = strtoupper(Str::random(6));
            $kandidat = "{$awalan}-{$tahun2Digit}-{$acak}";
            if (! Dokumen::query()->where('kode_kontrol', $kandidat)->exists()) {
                return $kandidat;
            }
        }

        return "{$awalan}-{$tahun2Digit}-".strtoupper(substr((string) Str::uuid(), 0, 8));
    }

    /**
     * Ambil nama pejabat beserta gelar untuk arsip dan tampilan.
     */
    private function namaPejabatAktor(User $aktor): string
    {
        $aktor->loadMissing(['profilDosen', 'profilPejabat']);
        if ($aktor->profilDosen) {
            return DaftarDosenPilihan::namaUntukArsip($aktor);
        }

        if (filled($aktor->profilPejabat?->nama_gelar)) {
            return (string) $aktor->profilPejabat->nama_gelar;
        }

        return (string) ($aktor->name ?: $aktor->nama ?: 'Pejabat Fakultas');
    }

    private function labelJabatanAktor(User $aktor): string
    {
        if ($aktor->punyaPeran(PeranKode::Dekan)) {
            return 'Dekan Fakultas';
        }
        if ($aktor->punyaPeran(PeranKode::WakilDekan)) {
            return 'Wakil Dekan';
        }
        if ($aktor->punyaPeran(PeranKode::AdminFakultas)) {
            return 'Admin Fakultas';
        }

        return 'Super Admin';
    }

    private function kodePeranPelaku(User $user): string
    {
        if ($user->punyaPeran(PeranKode::AdminFakultas)) {
            return PeranKode::AdminFakultas->value;
        }
        if ($user->punyaPeran(PeranKode::Dekan)) {
            return PeranKode::Dekan->value;
        }
        if ($user->punyaPeran(PeranKode::WakilDekan)) {
            return PeranKode::WakilDekan->value;
        }
        if ($user->punyaPeran(PeranKode::SuperAdmin)) {
            return PeranKode::SuperAdmin->value;
        }

        return $user->perans->first()?->kode ?? 'pejabat';
    }
}
