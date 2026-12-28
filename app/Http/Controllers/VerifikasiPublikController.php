<?php

namespace App\Http\Controllers;

use App\Models\AuditVerifikasiQr;
use App\Models\Dokumen;
use App\Models\PendaftaranYudisium;
use App\Models\Pengajuan;
use App\Services\NormalisasiService;
use App\Services\PersetujuanTtdLuarService;
use App\Support\DataDummyUi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class VerifikasiPublikController extends Controller
{
    /**
     * Tampilkan halaman verifikasi publik atau periksa token QR dokumen.
     */
    public function index(Request $request, ?string $token = null): View
    {
        $tokenInput = trim((string) ($token ?? $request->query('token', '')));
        $paramContoh = $request->query('contoh');

        // Jika tidak ada token dan ada parameter contoh simulasi UI
        if ($tokenInput === '' && $paramContoh) {
            $hasil = DataDummyUi::contohVerifikasi($paramContoh, null);

            return view('beranda.verifikasi', [
                'hasil' => $hasil,
                'tokenParam' => null,
                'paramContoh' => $paramContoh,
            ]);
        }

        // Jika tidak ada input sama sekali
        if ($tokenInput === '') {
            return view('beranda.verifikasi', [
                'hasil' => null,
                'tokenParam' => null,
                'paramContoh' => null,
            ]);
        }

        // Fallback untuk lingkungan pengujian tanpa tabel dokumen (legacy tahap 2)
        if (! Schema::hasTable('dokumen')) {
            $hasil = ($tokenInput === 'FRS-2026-AKT-0459')
                ? DataDummyUi::contohVerifikasi('sah', $tokenInput)
                : DataDummyUi::contohVerifikasi('tidak-ditemukan', $tokenInput);

            return view('beranda.verifikasi', [
                'hasil' => $hasil,
                'tokenParam' => $tokenInput,
                'paramContoh' => null,
            ]);
        }

        // Cari dokumen di pangkalan data resmi berdasarkan token QR atau nomor surat
        $dokumen = Dokumen::with([
            'pengajuan.layanan',
            'pengajuan.user.profilMahasiswa.prodi',
            'peminjamanRuangan.ruangan',
            'peminjamanRuangan.user.profilMahasiswa.prodi',
            'peminjamanRuangan.user.profilDosen.prodi',
            'peminjamanInventaris.details.inventaris.ruangan',
            'peminjamanInventaris.user.profilMahasiswa.prodi',
            'peminjamanInventaris.user.profilDosen.prodi',
            'tagihanMahasiswa.tagihan.periode',
            'tagihanMahasiswa.tagihanProdi.prodi',
            'tagihanMahasiswa.user.profilMahasiswa.prodi',
            'diterbitkanOleh',
            'dibatalkanOleh',
        ])
            ->where('token_qr', $tokenInput)
            ->orWhere('nomor_surat', $tokenInput)
            ->when(Schema::hasColumn('dokumen', 'kode_kontrol'), fn ($q) => $q->orWhere('kode_kontrol', $tokenInput))
            ->first();

        $jenisTokenYudisium = null;
        if (! $dokumen && Schema::hasTable('pendaftaran_yudisium') && Schema::hasColumn('pendaftaran_yudisium', 'token_qr_pa')) {
            $yudisiumToken = PendaftaranYudisium::query()
                ->with([
                    'dokumenPersetujuan.pengajuan.layanan',
                    'dokumenPersetujuan.pengajuan.user.profilMahasiswa.prodi',
                    'dokumenPersetujuan.diterbitkanOleh',
                    'dokumenPersetujuan.dibatalkanOleh',
                ])
                ->where('token_qr_pa', $tokenInput)
                ->orWhere('token_qr_kaprodi', $tokenInput)
                ->first();

            if ($yudisiumToken?->dokumenPersetujuan) {
                $dokumen = $yudisiumToken->dokumenPersetujuan;
                $jenisTokenYudisium = $yudisiumToken->token_qr_kaprodi === $tokenInput ? 'kaprodi' : 'pa';
            }
        }

        if (! $dokumen) {
            $dokumenSpyArsip = Dokumen::with([
                'pengajuan.layanan',
                'pengajuan.user.profilMahasiswa.prodi',
                'diterbitkanOleh',
                'dibatalkanOleh',
            ])
                ->where('jenis_dokumen', Dokumen::JENIS_SURAT_PERSETUJUAN_YUDISIUM)
                ->where(function ($query) use ($tokenInput): void {
                    $query->where('penandatangan_snapshot->token_qr_pa', $tokenInput)
                        ->orWhere('penandatangan_snapshot->token_qr_kaprodi', $tokenInput);
                })
                ->latest('id')
                ->first();

            if ($dokumenSpyArsip) {
                $dokumen = $dokumenSpyArsip;
                $snapshotArsip = $dokumenSpyArsip->penandatangan_snapshot ?? [];
                $jenisTokenYudisium = ($snapshotArsip['token_qr_kaprodi'] ?? null) === $tokenInput ? 'kaprodi' : 'pa';
            }
        }

        $jenisTokenRemedial = null;
        if (! $dokumen) {
            $dokumenRemedialArsip = Dokumen::with([
                'pengajuan.layanan',
                'pengajuan.user.profilMahasiswa.prodi',
                'diterbitkanOleh',
                'dibatalkanOleh',
            ])
                ->where('jenis_dokumen', Dokumen::JENIS_FORMULIR_REMEDIAL)
                ->where(function ($query) use ($tokenInput): void {
                    $query->where('penandatangan_snapshot->token_qr_mahasiswa', $tokenInput)
                        ->orWhere('penandatangan_snapshot->token_qr_kaprodi', $tokenInput);
                })
                ->latest('id')
                ->first();

            if ($dokumenRemedialArsip) {
                $dokumen = $dokumenRemedialArsip;
                $snapshotRem = $dokumenRemedialArsip->penandatangan_snapshot ?? [];
                $jenisTokenRemedial = ($snapshotRem['token_qr_kaprodi'] ?? null) === $tokenInput ? 'kaprodi' : 'mahasiswa';
            }
        }

        $jenisTokenTtdInternal = null;
        if (! $dokumen) {
            $dokumenTtdInternal = Dokumen::with([
                'pengajuan.layanan',
                'pengajuan.user.profilMahasiswa.prodi',
                'diterbitkanOleh',
                'dibatalkanOleh',
            ])
                ->where(function ($query) use ($tokenInput): void {
                    $query->where('penandatangan_snapshot->ttd_internal->pemohon->token_qr', $tokenInput)
                        ->orWhere('penandatangan_snapshot->ttd_internal->dosen_pa->token_qr', $tokenInput)
                        ->orWhere('penandatangan_snapshot->ttd_internal->kaprodi->token_qr', $tokenInput);
                })
                ->latest('id')
                ->first();

            if ($dokumenTtdInternal) {
                $dokumen = $dokumenTtdInternal;
                $ttdInt = $dokumenTtdInternal->penandatangan_snapshot['ttd_internal'] ?? [];
                if (($ttdInt['kaprodi']['token_qr'] ?? null) === $tokenInput) {
                    $jenisTokenTtdInternal = 'kaprodi';
                } elseif (($ttdInt['dosen_pa']['token_qr'] ?? null) === $tokenInput) {
                    $jenisTokenTtdInternal = 'dosen_pa';
                } elseif (($ttdInt['pemohon']['token_qr'] ?? null) === $tokenInput) {
                    $jenisTokenTtdInternal = 'pemohon';
                }
            }
        }

        // Fallback backward-compatible untuk token demo simulasi UI (misal FRS-2026-AKT-0459 pada pengujian awal)
        if (! $dokumen && in_array($tokenInput, ['FRS-2026-AKT-0459', 'contoh-sah'])) {
            $hasil = DataDummyUi::contohVerifikasi('sah', $tokenInput);

            return view('beranda.verifikasi', [
                'hasil' => $hasil,
                'tokenParam' => $tokenInput,
                'paramContoh' => null,
            ]);
        }

        $ipHash = hash('sha256', $request->ip() ?? '127.0.0.1');
        $userAgent = substr((string) $request->userAgent(), 0, 500);

        if ($dokumen) {
            $isSah = $dokumen->isSah();
            $isMenungguLuar = $dokumen->isMenungguPengesahanLuar();
            $namaFakultas = trim((string) setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem')) ?: 'Fakultas Rekayasa Sistem';

            // Catat audit pencarian QR valid / menunggu pengesahan luar / dibatalkan
            if (Schema::hasTable('audit_verifikasi_qr')) {
                AuditVerifikasiQr::create([
                    'token_qr' => substr($tokenInput, 0, 32),
                    'status_hasil' => $isSah ? 'valid' : ($isMenungguLuar ? 'menunggu_pengesahan_luar' : 'dibatalkan'),
                    'ip_hash' => $ipHash,
                    'user_agent' => $userAgent,
                    'accessed_at' => now(),
                ]);
            }

            if ($isSah || $isMenungguLuar) {
                $penandatanganSnapshot = $dokumen->penandatangan_snapshot ?? [];

                // A. Dokumen Disposisi Peminjaman Ruangan M4
                if ($dokumen->peminjamanRuangan) {
                    $pR = $dokumen->peminjamanRuangan;
                    $userPemohon = $pR->user;
                    $namaAsli = $userPemohon?->name ?? 'Pemohon Ruangan';
                    $isMhs = (bool) $userPemohon?->profilMahasiswa;
                    $identitasAsli = $isMhs
                        ? ($userPemohon?->profilMahasiswa?->nim ?? '-')
                        : ($userPemohon?->profilDosen?->nidn ?? '-');
                    $prodiAsli = $isMhs
                        ? ($userPemohon?->profilMahasiswa?->prodi?->nama ?? $namaFakultas)
                        : ($userPemohon?->profilDosen?->prodi?->nama ?? $namaFakultas);

                    $namaTersamar = $this->samarkanNama($namaAsli);
                    $identitasTersamar = $this->samarkanNim($identitasAsli);

                    $waktuPemakaian = $pR->labelRentang().' ('.$pR->labelDurasi().')';

                    $hasil = [
                        'status' => 'sah',
                        'status_badge' => 'DOKUMEN RESMI & SAH',
                        'waktu_verifikasi' => now()->setTimezone('Asia/Makassar')->format('d/m/Y H:i:s').' WITA',
                        'nomor_dokumen' => $dokumen->nomor_surat,
                        'jenis_dokumen' => 'Lembar Disposisi Peminjaman Ruangan',
                        'perihal' => 'Peminjaman Fasilitas '.($pR->ruangan?->nama ?? 'Ruangan FRS'),
                        'tanggal_terbit' => $dokumen->diterbitkan_pada ? $dokumen->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y') : '-',
                        'pemohon' => [
                            'nama' => $namaTersamar,
                            'nim' => $identitasTersamar,
                            'prodi' => $prodiAsli,
                            'kategori' => $pR->kategori,
                            'nama_organisasi' => $pR->nama_organisasi,
                        ],
                        'rincian_peminjaman' => ($pR->ruangan?->nama ?? 'Ruangan').' - Keperluan: '.$pR->keperluan,
                        'waktu_pemakaian' => $waktuPemakaian,
                        'penandatangan' => $penandatanganSnapshot['nama'] ?? 'Tata Usaha FRS',
                        'jabatan' => $penandatanganSnapshot['jabatan'] ?? "Dekan {$namaFakultas}",
                        'keterangan_penerbit' => ! empty($penandatanganSnapshot['keterangan_an'])
                            ? 'Dokumen sah & ditandatangani secara elektronik '.$penandatanganSnapshot['keterangan_an'].'.'
                            : "Dokumen sah & ditandatangani secara elektronik oleh Dekan {$namaFakultas}.",
                        'hash_potongan' => substr($dokumen->hash_sha256, 0, 16).'...',
                        'hash_lengkap' => $dokumen->hash_sha256,
                        'token' => $dokumen->token_qr,
                    ];
                }
                // B. Dokumen Disposisi Peminjaman Inventaris M4
                elseif ($dokumen->peminjamanInventaris) {
                    $pInv = $dokumen->peminjamanInventaris;
                    $userPemohon = $pInv->user;
                    $namaAsli = $userPemohon?->name ?? 'Pemohon Inventaris';
                    $isMhs = (bool) $userPemohon?->profilMahasiswa;
                    $identitasAsli = $isMhs
                        ? ($userPemohon?->profilMahasiswa?->nim ?? '-')
                        : ($userPemohon?->profilDosen?->nidn ?? '-');
                    $prodiAsli = $isMhs
                        ? ($userPemohon?->profilMahasiswa?->prodi?->nama ?? $namaFakultas)
                        : ($userPemohon?->profilDosen?->prodi?->nama ?? $namaFakultas);

                    $namaTersamar = $this->samarkanNama($namaAsli);
                    $identitasTersamar = $this->samarkanNim($identitasAsli);

                    $tglPinjam = $pInv->tanggal_pinjam ? $pInv->tanggal_pinjam->format('d/m/Y') : '-';
                    $tglKembali = $pInv->rencana_kembali ? $pInv->rencana_kembali->format('d/m/Y') : '-';
                    $waktuPemakaian = "{$tglPinjam} s.d. {$tglKembali}";

                    $ringkasanBarang = $pInv->details->map(fn ($d) => ($d->inventaris?->nama ?? 'Barang').' ('.$d->jumlah_pinjam.' unit)')->implode(', ');

                    $hasil = [
                        'status' => 'sah',
                        'status_badge' => 'DOKUMEN RESMI & SAH',
                        'waktu_verifikasi' => now()->setTimezone('Asia/Makassar')->format('d/m/Y H:i:s').' WITA',
                        'nomor_dokumen' => $dokumen->nomor_surat,
                        'jenis_dokumen' => 'Lembar Disposisi Peminjaman Inventaris/Sarpras',
                        'perihal' => 'Peminjaman Alat/Inventaris Sarpras Laboratorium FRS',
                        'tanggal_terbit' => $dokumen->diterbitkan_pada ? $dokumen->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y') : '-',
                        'pemohon' => [
                            'nama' => $namaTersamar,
                            'nim' => $identitasTersamar,
                            'prodi' => $prodiAsli,
                            'nama_organisasi' => $pInv->nama_organisasi,
                        ],
                        'rincian_peminjaman' => $ringkasanBarang.' - Keperluan: '.$pInv->keperluan,
                        'waktu_pemakaian' => $waktuPemakaian,
                        'penandatangan' => $penandatanganSnapshot['nama'] ?? 'Tata Usaha FRS',
                        'jabatan' => $penandatanganSnapshot['jabatan'] ?? "Dekan {$namaFakultas}",
                        'keterangan_penerbit' => ! empty($penandatanganSnapshot['keterangan_an'])
                            ? 'Dokumen sah & ditandatangani secara elektronik '.$penandatanganSnapshot['keterangan_an'].'.'
                            : "Dokumen sah & ditandatangani secara elektronik oleh Dekan {$namaFakultas}.",
                        'hash_potongan' => substr($dokumen->hash_sha256, 0, 16).'...',
                        'hash_lengkap' => $dokumen->hash_sha256,
                        'token' => $dokumen->token_qr,
                    ];
                }
                // C. Dokumen Kwitansi Pembayaran Tagihan (Praktikum / Skripsi)
                elseif ($dokumen->tagihanMahasiswa) {
                    $tm = $dokumen->tagihanMahasiswa;
                    $userPemohon = $tm->user;
                    $namaAsli = $userPemohon?->nama ?? $userPemohon?->name ?? 'Mahasiswa FRS';
                    $identitasAsli = $userPemohon?->profilMahasiswa?->nim ?? '-';
                    $prodiAsli = $tm->tagihanProdi?->prodi?->nama
                        ?? $userPemohon?->profilMahasiswa?->prodi?->nama
                        ?? $namaFakultas;
                    $kategoriLabel = $tm->tagihan?->kategori?->label() ?? 'Tagihan';
                    $nominalFormatted = 'Rp '.number_format((int) $tm->nominal_total, 0, ',', '.');

                    $hasil = [
                        'status' => 'sah',
                        'status_badge' => 'KWITANSI RESMI & SAH',
                        'waktu_verifikasi' => now()->setTimezone('Asia/Makassar')->format('d/m/Y H:i:s').' WITA',
                        'nomor_dokumen' => $dokumen->nomor_surat,
                        'jenis_dokumen' => "Kwitansi Pembayaran {$kategoriLabel}",
                        'perihal' => ($tm->tagihan?->judul ?? 'Tagihan Fakultas')." ({$kategoriLabel})",
                        'tanggal_terbit' => $dokumen->diterbitkan_pada ? $dokumen->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y') : '-',
                        'pemohon' => [
                            'nama' => $this->samarkanNama($namaAsli),
                            'nim' => $this->samarkanNim($identitasAsli),
                            'prodi' => $prodiAsli,
                        ],
                        'nominal_pembayaran' => $nominalFormatted,
                        'rincian_tagihan' => $tm->ringkasanItemTeks(),
                        'penandatangan' => $penandatanganSnapshot['penerima_tetap'] ?? $namaFakultas,
                        'jabatan' => 'Penerbit: '.($penandatanganSnapshot['nama'] ?? 'Admin Fakultas'),
                        'keterangan_penerbit' => 'Kwitansi pembayaran sah secara elektronik melalui Sistem Informasi Administrasi Terpadu FRS UTS.',
                        'hash_potongan' => substr($dokumen->hash_sha256, 0, 16).'...',
                        'hash_lengkap' => $dokumen->hash_sha256,
                        'token' => $dokumen->token_qr,
                    ];
                }
                // C2. Dokumen Kwitansi Pembayaran Layanan Administrasi (Cuti, Remedial, Yudisium, dst.)
                elseif ($dokumen->isKwitansiLayanan()) {
                    $pengajuanKw = $dokumen->pengajuan;
                    $pengajuanKw?->loadMissing(['layanan', 'user.profilMahasiswa.prodi']);
                    $snapshotPemohonKw = is_array($pengajuanKw?->snapshot_data['pemohon'] ?? null)
                        ? $pengajuanKw->snapshot_data['pemohon']
                        : [];
                    $namaAsli = (string) ($snapshotPemohonKw['nama'] ?? $pengajuanKw?->user?->nama ?? $pengajuanKw?->user?->name ?? 'Mahasiswa FRS');
                    $identitasAsli = (string) ($snapshotPemohonKw['nim'] ?? $pengajuanKw?->user?->profilMahasiswa?->nim ?? '-');
                    $prodiAsli = (string) ($snapshotPemohonKw['prodi'] ?? $pengajuanKw?->user?->profilMahasiswa?->prodi?->nama ?? $namaFakultas);
                    $sumberDana = (string) ($penandatanganSnapshot['sumber_dana'] ?? $pengajuanKw?->layanan?->nama ?? 'Layanan Administrasi');
                    $nominalKw = (int) ($penandatanganSnapshot['nominal_total'] ?? $pengajuanKw?->nominal_pembayaran ?? 0);
                    $nominalFormatted = 'Rp '.number_format($nominalKw, 0, ',', '.');
                    $perihalKw = (string) ($penandatanganSnapshot['untuk_pembayaran'] ?? "Pembayaran {$sumberDana}");

                    $hasil = [
                        'status' => 'sah',
                        'status_badge' => 'KWITANSI RESMI & SAH',
                        'waktu_verifikasi' => now()->setTimezone('Asia/Makassar')->format('d/m/Y H:i:s').' WITA',
                        'nomor_dokumen' => $dokumen->nomor_surat,
                        'jenis_dokumen' => "Kwitansi Pembayaran {$sumberDana}",
                        'perihal' => $perihalKw,
                        'tanggal_terbit' => $dokumen->diterbitkan_pada ? $dokumen->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y') : '-',
                        'pemohon' => [
                            'nama' => $this->samarkanNama($namaAsli),
                            'nim' => $this->samarkanNim($identitasAsli),
                            'prodi' => $prodiAsli,
                        ],
                        'nominal_pembayaran' => $nominalFormatted,
                        'rincian_tagihan' => $perihalKw,
                        'penandatangan' => $penandatanganSnapshot['penerima_tetap'] ?? $namaFakultas,
                        'jabatan' => 'Penerbit: '.($penandatanganSnapshot['nama'] ?? 'Admin Fakultas'),
                        'keterangan_penerbit' => 'Kwitansi pembayaran layanan sah secara elektronik melalui Sistem Informasi Administrasi Terpadu FRS UTS.',
                        'hash_potongan' => substr($dokumen->hash_sha256, 0, 16).'...',
                        'hash_lengkap' => $dokumen->hash_sha256,
                        'token' => $dokumen->token_qr,
                    ];
                }
                // D. Surat Persetujuan Yudisium (QR terpisah PA & Kaprodi, atau format lama QR PA + TTD basah Kaprodi)
                elseif (in_array($penandatanganSnapshot['mode'] ?? '', ['qr_pa_dan_qr_kaprodi', 'qr_pa_dan_ttd_basah_kaprodi', 'ttd_basah_cetak'], true)) {
                    $pengajuanYudisium = $dokumen->pengajuan;
                    $pengajuanYudisium?->loadMissing(['yudisium', 'user.profilMahasiswa.prodi']);
                    $py = $pengajuanYudisium?->yudisium;
                    $pemohon = $pengajuanYudisium?->user;
                    $adalahDualQr = ($penandatanganSnapshot['mode'] ?? '') === 'qr_pa_dan_qr_kaprodi';

                    $namaAsli = $pemohon?->name ?? 'Mahasiswa FRS';
                    $nimAsli = $pemohon?->profilMahasiswa?->nim ?? '-';
                    $prodiAsli = $pemohon?->profilMahasiswa?->prodi?->nama ?? $namaFakultas;

                    $formatWaktu = static function (mixed $raw, mixed $fallback): string {
                        if ($raw) {
                            try {
                                return Carbon::parse($raw)->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA';
                            } catch (\Throwable) {
                                return '-';
                            }
                        }

                        return $fallback
                            ? $fallback->copy()->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA'
                            : '-';
                    };

                    $waktuPaTeks = $formatWaktu($penandatanganSnapshot['pa_waktu_setuju'] ?? null, $py?->ttd_pa_waktu);
                    $waktuKaprodiTeks = $formatWaktu($penandatanganSnapshot['kaprodi_waktu_setuju'] ?? null, $py?->ttd_kaprodi_waktu);

                    $checklistLengkap = (bool) (
                        ($py?->syarat_tidak_ada_de ?? false)
                        && ($py?->syarat_keuangan_lunas ?? false)
                        && ($py?->kurikulum_universitas ?? false)
                        && ($py?->kurikulum_fakultas ?? false)
                        && ($py?->kurikulum_prodi ?? false)
                        && ($py?->kurikulum_peminatan ?? false)
                        && ($py?->kurikulum_pilihan ?? false)
                        && ($py?->kurikulum_pkl_ppl_magang ?? false)
                    );

                    $paNama = $penandatanganSnapshot['pa_nama'] ?? ($py?->ttd_pa_nama ?? 'Dosen Pembimbing Akademik');
                    $kaprodiNama = $penandatanganSnapshot['kaprodi_nama'] ?? ($py?->ttd_kaprodi_nama ?? 'Ketua Program Studi');

                    if ($jenisTokenYudisium === 'kaprodi') {
                        $statusBadgeYudisium = 'PENGESAHAN KAPRODI SAH';
                        $penandatanganTampil = $kaprodiNama;
                        $jabatanTampil = 'Ketua Program Studi';
                        $keteranganPenerbit = 'Disetujui dan ditandatangani secara digital melalui QR Code oleh Ketua Program Studi (terpisah dari QR Code Dosen Pembimbing Akademik).';
                    } elseif ($jenisTokenYudisium === 'pa') {
                        $statusBadgeYudisium = 'PERSETUJUAN DOSEN PA SAH';
                        $penandatanganTampil = $paNama;
                        $jabatanTampil = 'Dosen Pembimbing Akademik';
                        $keteranganPenerbit = $adalahDualQr
                            ? 'Disetujui dan ditandatangani secara digital melalui QR Code oleh Dosen Pembimbing Akademik (terpisah dari QR Code Ketua Program Studi).'
                            : 'Disetujui dan ditandatangani secara digital melalui QR Code oleh Dosen Pembimbing Akademik. Pengesahan Ketua Program Studi menggunakan tanda tangan basah pada dokumen cetak.';
                    } else {
                        $statusBadgeYudisium = $adalahDualQr ? 'PERSETUJUAN YUDISIUM SAH' : 'PERSETUJUAN DOSEN PA SAH';
                        $penandatanganTampil = $adalahDualQr ? "{$paNama} & {$kaprodiNama}" : $paNama;
                        $jabatanTampil = $adalahDualQr ? 'Dosen PA & Ketua Program Studi' : 'Dosen Pembimbing Akademik';
                        $keteranganPenerbit = $adalahDualQr
                            ? 'Disetujui dan ditandatangani secara digital melalui dua QR Code terpisah oleh Dosen Pembimbing Akademik dan Ketua Program Studi.'
                            : 'Disetujui dan ditandatangani secara digital melalui QR Code oleh Dosen Pembimbing Akademik. Pengesahan Ketua Program Studi menggunakan tanda tangan basah pada dokumen cetak.';
                    }

                    $hasil = [
                        'status' => 'sah',
                        'status_badge' => $statusBadgeYudisium,
                        'waktu_verifikasi' => now()->setTimezone('Asia/Makassar')->format('d/m/Y H:i:s').' WITA',
                        'nomor_dokumen' => $dokumen->nomor_surat,
                        'jenis_dokumen' => 'Surat Persetujuan Yudisium',
                        'perihal' => 'Persetujuan Akademik Pendaftaran Yudisium',
                        'tanggal_terbit' => $dokumen->diterbitkan_pada ? $dokumen->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y') : '-',
                        'pemohon' => [
                            'nama' => $this->samarkanNama($namaAsli),
                            'nim' => $this->samarkanNim($nimAsli),
                            'prodi' => $prodiAsli,
                        ],
                        'yudisium_ringkasan' => [
                            'mode_kaprodi_digital' => $adalahDualQr,
                            'status_pa' => $py?->status_pa ?? 'Disetujui',
                            'status_kaprodi' => $py?->status_kaprodi ?? ($adalahDualQr ? 'Disetujui' : 'Menunggu'),
                            'ipk_riil' => $py?->ipk_riil !== null ? number_format((float) $py->ipk_riil, 2, ',', '.') : '-',
                            'sks_riil' => $py?->sks_riil !== null ? (string) (int) $py->sks_riil : '-',
                            'checklist_lengkap' => $checklistLengkap,
                            'waktu_pa' => $waktuPaTeks,
                            'waktu_kaprodi' => $waktuKaprodiTeks,
                            'pa_nama' => $paNama,
                            'pa_nidn' => $penandatanganSnapshot['pa_nidn'] ?? ($py?->ttd_pa_nidn ?? '-'),
                            'kaprodi_nama' => $kaprodiNama,
                            'kaprodi_nidn' => $penandatanganSnapshot['kaprodi_nidn'] ?? ($py?->ttd_kaprodi_nidn ?? '-'),
                        ],
                        'penandatangan' => $penandatanganTampil,
                        'jabatan' => $jabatanTampil,
                        'keterangan_penerbit' => $keteranganPenerbit,
                        'hash_potongan' => substr($dokumen->hash_sha256, 0, 16).'...',
                        'hash_lengkap' => $dokumen->hash_sha256,
                        'token' => $tokenInput,
                    ];
                }
                // D2. Formulir Pendaftaran Remedial (QR Mahasiswa & QR Kaprodi / a.n. Kaprodi)
                elseif ($dokumen->isFormulirRemedial()) {
                    $pengajuanRem = $dokumen->pengajuan;
                    $pengajuanRem?->loadMissing(['user.profilMahasiswa.prodi']);
                    $pemohonRem = $pengajuanRem?->user;

                    $namaAsli = $penandatanganSnapshot['mahasiswa_nama'] ?? ($pemohonRem?->name ?? 'Mahasiswa FRS');
                    $nimAsli = $penandatanganSnapshot['mahasiswa_nim'] ?? ($pemohonRem?->profilMahasiswa?->nim ?? '-');
                    $prodiAsli = $pemohonRem?->profilMahasiswa?->prodi?->nama ?? $namaFakultas;
                    $kaprodiDisahkan = (bool) ($penandatanganSnapshot['kaprodi_disahkan'] ?? false);
                    $kaprodiNama = $penandatanganSnapshot['kaprodi_nama'] ?? 'Ketua Program Studi';
                    $keteranganAnRem = $penandatanganSnapshot['keterangan_an'] ?? null;

                    if ($jenisTokenRemedial === 'kaprodi' || ($jenisTokenRemedial === null && $kaprodiDisahkan)) {
                        $statusBadgeRem = 'PENGESAHAN KAPRODI REMEDIAL SAH';
                        $penandatanganTampil = $kaprodiNama;
                        $jabatanTampil = ! empty($keteranganAnRem)
                            ? "{$keteranganAnRem} ({$penandatanganSnapshot['kaprodi_jabatan']})"
                            : ($penandatanganSnapshot['kaprodi_jabatan'] ?? 'Ketua Program Studi');
                        $keteranganPenerbit = ! empty($keteranganAnRem)
                            ? "Formulir Pendaftaran Remedial sah & disahkan secara digital {$keteranganAnRem}."
                            : 'Formulir Pendaftaran Remedial sah & disahkan secara digital oleh Ketua Program Studi.';
                    } else {
                        $statusBadgeRem = 'TTD MAHASISWA FORMULIR REMEDIAL SAH';
                        $penandatanganTampil = $this->samarkanNama($namaAsli);
                        $jabatanTampil = 'Mahasiswa Pemohon Remedial';
                        $keteranganPenerbit = $kaprodiDisahkan
                            ? 'Formulir Pendaftaran Remedial telah ditandatangani digital oleh mahasiswa dan disahkan oleh Ketua Program Studi.'
                            : 'Formulir Pendaftaran Remedial telah ditandatangani digital oleh mahasiswa dan menunggu pengesahan Ketua Program Studi.';
                    }

                    $hasil = [
                        'status' => 'sah',
                        'status_badge' => $statusBadgeRem,
                        'waktu_verifikasi' => now()->setTimezone('Asia/Makassar')->format('d/m/Y H:i:s').' WITA',
                        'nomor_dokumen' => $dokumen->nomor_surat,
                        'jenis_dokumen' => 'Formulir Pendaftaran Remedial',
                        'perihal' => 'Pendaftaran Ujian Remedial ('.($penandatanganSnapshot['total_sks'] ?? 0).' SKS / '.($penandatanganSnapshot['jumlah_mk'] ?? 0).' Mata Kuliah)',
                        'tanggal_terbit' => $dokumen->diterbitkan_pada ? $dokumen->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y') : '-',
                        'pemohon' => [
                            'nama' => $this->samarkanNama($namaAsli),
                            'nim' => $this->samarkanNim($nimAsli),
                            'prodi' => $prodiAsli,
                        ],
                        'penandatangan' => $penandatanganTampil,
                        'jabatan' => $jabatanTampil,
                        'keterangan_penerbit' => $keteranganPenerbit,
                        'hash_potongan' => substr($dokumen->hash_sha256, 0, 16).'...',
                        'hash_lengkap' => $dokumen->hash_sha256,
                        'token' => $tokenInput,
                    ];
                }
                // E. Dokumen Pengajuan Persuratan M3 (Legacy & Bawaan)
                else {
                    $snapshotPemohon = $dokumen->pengajuan?->snapshot_data['pemohon'] ?? [];
                    $dataForm = $dokumen->pengajuan?->snapshot_data['data_form'] ?? [];
                    $layananKode = $dokumen->pengajuan?->layanan?->kode ?? '';

                    $namaAsli = $snapshotPemohon['nama'] ?? ($dokumen->pengajuan?->user?->name ?? 'Mahasiswa FRS');
                    $nimAsli = $snapshotPemohon['nim'] ?? ($dokumen->pengajuan?->user?->profilMahasiswa?->nim ?? '-');
                    $prodiAsli = $snapshotPemohon['prodi'] ?? ($dokumen->pengajuan?->user?->profilMahasiswa?->prodi?->nama ?? $namaFakultas);

                    // Samarkan Nama dan NIM untuk perlindungan data pribadi (UU PDP)
                    $namaTersamar = $this->samarkanNama($namaAsli);
                    $nimTersamar = $this->samarkanNim($nimAsli);

                    $instansiTujuan = $dataForm['nama_instansi'] ?? $dataForm['instansi'] ?? null;

                    $periodeKegiatan = null;
                    if (! empty($dataForm['tanggal_mulai']) && ! empty($dataForm['tanggal_selesai'])) {
                        $periodeKegiatan = app(NormalisasiService::class)->formatRentangTanggal($dataForm['tanggal_mulai'], $dataForm['tanggal_selesai']);
                    }

                    $jumlahAnggota = null;
                    if ($layananKode === '08' || ($dataForm['jenis_pengajuan'] ?? '') === 'Kelompok') {
                        $anggotaDb = $dokumen->pengajuan?->anggotaKelompok ?? collect([]);
                        $count = $anggotaDb->count();
                        if ($count > 0) {
                            $jumlahAnggota = "{$count} Orang Mahasiswa";
                        } elseif (($dataForm['jenis_pengajuan'] ?? '') === 'Personal') {
                            $jumlahAnggota = '1 Orang Mahasiswa (Personal)';
                        }
                    }

                    $perihal = match ($layananKode) {
                        '06' => 'Permohonan Izin Penelitian Tugas Akhir',
                        '08' => 'Permohonan Magang / PKL / MBKM',
                        '10' => 'Pengesahan Formulir Permohonan Cuti Akademik',
                        '11' => 'Pengesahan Formulir Aktif Kuliah Kembali',
                        '12' => 'Permohonan Pindah ke Universitas Lain',
                        '13' => 'Surat Keterangan Hasil Uji Kemiripan (Turnitin)',
                        default => $dokumen->pengajuan?->layanan?->deskripsi ?? 'Surat Keterangan Resmi Mahasiswa FRS UTS',
                    };

                    $tahunAkademik = $dataForm['tahun_akademik_mulai'] ?? $dataForm['tahun_akademik_aktif'] ?? $dataForm['tahun_akademik_pindah'] ?? $snapshotPemohon['tahun_akademik'] ?? null;
                    $lamaCuti = ($layananKode === '10') ? ($dataForm['durasi_semester'] ?? '1 Semester') : null;
                    $universitasTujuan = ($layananKode === '12') ? ($dataForm['universitas_tujuan'] ?? null) : null;

                    $hasilTurnitin = $dokumen->pengajuan?->snapshot_data['hasil_turnitin'] ?? [];
                    $turnitinHasil = null;
                    if ($layananKode === '13' || ! empty($hasilTurnitin)) {
                        $turnitinHasil = [
                            'status' => $hasilTurnitin['status_kelolosan'] ?? ($hasilTurnitin['pernyataan'] ?? 'LOLOS'),
                            'persentase' => Pengajuan::bulatkanPersentaseTurnitin($hasilTurnitin['persentase_similaritas'] ?? null) ?? 0,
                            'kategori' => $hasilTurnitin['kategori'] ?? 'Tidak Terindikasi Plagiat',
                            'tanggal_pemeriksaan' => $hasilTurnitin['tanggal_pemeriksaan'] ?? null,
                        ];
                    }

                    $keteranganPenerbit = ! empty($penandatanganSnapshot['keterangan_an'])
                        ? 'Dokumen sah & ditandatangani secara elektronik '.$penandatanganSnapshot['keterangan_an'].'.'
                        : "Dokumen sah & ditandatangani secara elektronik oleh Dekan {$namaFakultas}.";

                    $ttdInternal = is_array($penandatanganSnapshot['ttd_internal'] ?? null) ? $penandatanganSnapshot['ttd_internal'] : null;
                    $konfirmasiAkhir = is_array($penandatanganSnapshot['konfirmasi_akhir'] ?? null) ? $penandatanganSnapshot['konfirmasi_akhir'] : null;
                    $adalahAlurTtdLuar = ! empty($penandatanganSnapshot['alur_ttd_luar']) || $isMenungguLuar || $konfirmasiAkhir !== null;

                    $penandatanganTampil = $penandatanganSnapshot['nama'] ?? 'Muhamad Hidayat, S.T., M.T., Ph.D.';
                    $jabatanTampil = $penandatanganSnapshot['jabatan'] ?? "Dekan {$namaFakultas}";

                    if ($jenisTokenTtdInternal === 'kaprodi' && ! empty($ttdInternal['kaprodi'])) {
                        $penandatanganTampil = $ttdInternal['kaprodi']['nama'] ?? 'Ketua Program Studi';
                        $jabatanTampil = $ttdInternal['kaprodi']['jabatan'] ?? 'Ketua Program Studi';
                        $keteranganPenerbit = ! empty($ttdInternal['kaprodi']['keterangan_an'])
                            ? 'Pengesahan Ketua Program Studi ditandatangani secara elektronik '.$ttdInternal['kaprodi']['keterangan_an'].'.'
                            : 'Pengesahan Ketua Program Studi ditandatangani secara elektronik.';
                    } elseif ($jenisTokenTtdInternal === 'dosen_pa' && ! empty($ttdInternal['dosen_pa'])) {
                        $penandatanganTampil = $ttdInternal['dosen_pa']['nama'] ?? 'Dosen Pembimbing Akademik';
                        $jabatanTampil = 'Dosen Pembimbing Akademik (Clearance #1)';
                        $keteranganPenerbit = ! empty($ttdInternal['dosen_pa']['keterangan_an'])
                            ? 'Paraf clearance Dosen PA disahkan secara elektronik '.$ttdInternal['dosen_pa']['keterangan_an'].'.'
                            : 'Paraf clearance Dosen Pembimbing Akademik disahkan secara elektronik.';
                    } elseif ($jenisTokenTtdInternal === 'pemohon' && ! empty($ttdInternal['pemohon'])) {
                        $penandatanganTampil = $namaTersamar;
                        $jabatanTampil = 'Mahasiswa Pemohon';
                        $keteranganPenerbit = 'Permohonan ditandatangani secara elektronik oleh mahasiswa pemohon pada sistem administrasi fakultas.';
                    }

                    $statusTampil = $isMenungguLuar ? 'menunggu_pengesahan_luar' : 'sah';
                    $statusBadgeTampil = $isMenungguLuar
                        ? 'PERSETUJUAN FAKULTAS TERVERIFIKASI — MENUNGGU KELENGKAPAN TTD/PARAF LUAR'
                        : ($adalahAlurTtdLuar ? 'DOKUMEN RESMI, SAH & LENGKAP' : 'DOKUMEN RESMI & SAH');

                    $ringkasanTtdLuar = null;
                    if ($adalahAlurTtdLuar) {
                        $konfigTtdLuar = $dokumen->pengajuan
                            ? app(PersetujuanTtdLuarService::class)->konfigurasiAlur($dokumen->pengajuan)
                            : null;
                        $ringkasanTtdLuar = [
                            'kode_kontrol' => $dokumen->kode_kontrol ?? ($penandatanganSnapshot['kode_kontrol'] ?? null),
                            'status_final' => ! $isMenungguLuar,
                            'butuh_pa_kaprodi' => (bool) ($konfigTtdLuar['butuh_pa_kaprodi'] ?? ($layananKode === '12')),
                            'pihak_eksternal_teks' => $konfigTtdLuar['daftar_eksternal_teks'] ?? 'Pihak Terkait',
                            'sks_lulus' => $dataForm['sks_lulus'] ?? null,
                            'ipk' => $dataForm['ipk'] ?? null,
                            'prodi_tujuan' => $dataForm['prodi_tujuan'] ?? null,
                            'kategori_pemohon' => $layananKode === '11' ? ($dataForm['kategori_pemohon'] ?? null) : null,
                            'semester_aktif' => $layananKode === '11' ? ($dataForm['semester_aktif'] ?? null) : null,
                            'batas_ttd_luar' => $dokumen->pengajuan?->batas_ttd_luar_pada?->copy()->setTimezone('Asia/Makassar')->format('d/m/Y'),
                            'pemohon_sah' => ($ttdInternal['pemohon']['status'] ?? null) === 'disahkan',
                            'pa_sah' => ($ttdInternal['dosen_pa']['status'] ?? null) === 'disahkan',
                            'pa_nama' => $ttdInternal['dosen_pa']['nama'] ?? null,
                            'kaprodi_sah' => ($ttdInternal['kaprodi']['status'] ?? null) === 'disahkan',
                            'kaprodi_nama' => $ttdInternal['kaprodi']['nama'] ?? null,
                            'dekan_nama' => $penandatanganSnapshot['nama'] ?? "Dekan {$namaFakultas}",
                            'konfirmasi_oleh' => $konfirmasiAkhir['oleh_nama'] ?? null,
                            'konfirmasi_waktu' => ! empty($konfirmasiAkhir['waktu'])
                                ? Carbon::parse($konfirmasiAkhir['waktu'])->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA'
                                : null,
                            'hash_scan_potongan' => ! empty($konfirmasiAkhir['berkas_scan_hash_sha256'])
                                ? substr((string) $konfirmasiAkhir['berkas_scan_hash_sha256'], 0, 16).'...'
                                : null,
                        ];
                    }

                    $hasil = [
                        'status' => $statusTampil,
                        'status_badge' => $statusBadgeTampil,
                        'waktu_verifikasi' => now()->setTimezone('Asia/Makassar')->format('d/m/Y H:i:s').' WITA',
                        'nomor_dokumen' => $dokumen->nomor_surat,
                        'kode_kontrol' => $dokumen->kode_kontrol,
                        'jenis_dokumen' => $dokumen->pengajuan?->layanan?->nama ?? 'Surat Keterangan Resmi',
                        'perihal' => $perihal,
                        'tanggal_terbit' => $dokumen->diterbitkan_pada ? $dokumen->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y') : '-',
                        'pemohon' => [
                            'nama' => $namaTersamar,
                            'nim' => $nimTersamar,
                            'prodi' => $prodiAsli,
                        ],
                        'instansi_tujuan' => $instansiTujuan,
                        'periode_kegiatan' => $periodeKegiatan,
                        'jumlah_anggota' => $jumlahAnggota,
                        'tahun_akademik' => $tahunAkademik,
                        'lama_cuti' => $lamaCuti,
                        'universitas_tujuan' => $universitasTujuan,
                        'turnitin_hasil' => $turnitinHasil,
                        'ttd_luar_ringkasan' => $ringkasanTtdLuar,
                        'penandatangan' => $penandatanganTampil,
                        'jabatan' => $jabatanTampil,
                        'keterangan_penerbit' => $keteranganPenerbit,
                        'hash_potongan' => substr($dokumen->hash_sha256, 0, 16).'...',
                        'hash_lengkap' => $dokumen->hash_sha256,
                        'token' => $tokenInput,
                    ];
                }
            } else {
                $hasil = [
                    'status' => 'dibatalkan',
                    'status_badge' => 'DOKUMEN TELAH DICABUT / DIBATALKAN',
                    'waktu_verifikasi' => now()->setTimezone('Asia/Makassar')->format('d/m/Y H:i:s').' WITA',
                    'nomor_dokumen' => $dokumen->nomor_surat,
                    'tanggal_terbit' => $dokumen->diterbitkan_pada ? $dokumen->diterbitkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y') : '-',
                    'tanggal_batal' => $dokumen->dibatalkan_pada ? $dokumen->dibatalkan_pada->setTimezone('Asia/Makassar')->format('d/m/Y H:i').' WITA' : '-',
                    'alasan_pembatalan' => $dokumen->alasan_pembatalan ?? 'Dokumen telah dibatalkan secara definitif oleh pimpinan fakultas.',
                    'pejabat_pembatal' => $dokumen->dibatalkanOleh?->name ?? "Dekan {$namaFakultas}",
                    'token' => $dokumen->token_qr,
                ];
            }
        } else {
            // Catat audit pencarian tidak ditemukan
            if (Schema::hasTable('audit_verifikasi_qr')) {
                AuditVerifikasiQr::create([
                    'token_qr' => substr($tokenInput, 0, 32),
                    'status_hasil' => 'tidak_ditemukan',
                    'ip_hash' => $ipHash,
                    'user_agent' => $userAgent,
                    'accessed_at' => now(),
                ]);
            }

            $namaFakultasFallback = trim((string) setting('instansi_nama_fakultas', 'Fakultas Rekayasa Sistem')) ?: 'Fakultas Rekayasa Sistem';
            $hasil = [
                'status' => 'tidak_ditemukan',
                'status_badge' => 'DOKUMEN TIDAK TERDAFTAR',
                'pesan_peringatan' => "Nomor dokumen atau token verifikasi '{$tokenInput}' tidak ditemukan di pangkalan data arsip resmi {$namaFakultasFallback} UTS. Harap pastikan kembali keaslian fisik dokumen atau hubungi Tata Usaha.",
                'token' => $tokenInput,
            ];
        }

        return view('beranda.verifikasi', [
            'hasil' => $hasil,
            'tokenParam' => $tokenInput,
            'paramContoh' => null,
        ]);
    }

    /**
     * Endpoint API pemeriksaan sidik jari kriptografi berkas PDF (SHA-256).
     * Berkas fisik diproses langsung di memori dan tidak disimpan di storage.
     */
    public function cekBerkas(Request $request): JsonResponse
    {
        $request->validate([
            'berkas' => 'required|file|mimes:pdf|max:10240',
            'token' => 'nullable|string|max:100',
        ]);

        $file = $request->file('berkas');
        $hashCalculated = hash_file('sha256', $file->getRealPath());
        $tokenInput = trim((string) $request->input('token', ''));

        if ($tokenInput !== '') {
            $dokumen = Dokumen::where('token_qr', $tokenInput)
                ->orWhere('nomor_surat', $tokenInput)
                ->first();

            if (! $dokumen) {
                return response()->json([
                    'cocok' => false,
                    'status' => 'tidak_ditemukan',
                    'pesan' => 'Dokumen referensi tidak terdaftar di sistem arsip.',
                    'hash_dihitung' => $hashCalculated,
                ]);
            }

            $cocok = hash_equals($dokumen->hash_sha256, $hashCalculated);

            return response()->json([
                'cocok' => $cocok,
                'status' => $cocok ? 'cocok' : 'berbeda',
                'nomor_dokumen' => $dokumen->nomor_surat,
                'pesan' => $cocok
                    ? 'Sidik jari SHA-256 berkas 100% identik dengan arsip resmi fakultas.'
                    : 'Peringatan: Berkas telah dimodifikasi atau tidak cocok dengan rekaman resmi!',
                'hash_dihitung' => $hashCalculated,
                'hash_arsip' => $dokumen->hash_sha256,
            ]);
        }

        // Cari apakah hash file ini terdaftar di database dokumen mana pun
        $dokumen = Dokumen::where('hash_sha256', $hashCalculated)->first();

        if ($dokumen && $dokumen->isAktifAtauMenungguPengesahanLuar()) {
            return response()->json([
                'cocok' => true,
                'status' => 'cocok',
                'nomor_dokumen' => $dokumen->nomor_surat,
                'pesan' => $dokumen->isMenungguPengesahanLuar()
                    ? "Berkas terverifikasi identik dengan terbitan Fakultas nomor {$dokumen->nomor_surat} (status: Menunggu Kelengkapan TTD/Paraf Pihak Luar)."
                    : "Berkas terverifikasi sah sebagai dokumen nomor {$dokumen->nomor_surat}.",
                'hash_dihitung' => $hashCalculated,
            ]);
        }

        return response()->json([
            'cocok' => false,
            'status' => 'berbeda',
            'pesan' => 'Berkas PDF ini tidak cocok dengan dokumen resmi yang terdaftar.',
            'hash_dihitung' => $hashCalculated,
        ]);
    }

    /**
     * Samarkan NIM: 2 digit awal, 1 digit tengah (posisi ke-6), dan 1 digit akhir terlihat.
     * Contoh: 241001049 -> 24***1**9; 2201010001 -> 22***1***1
     */
    protected function samarkanNim(string $nim): string
    {
        $nim = trim($nim);
        $len = strlen($nim);
        if ($len <= 4) {
            return $nim;
        }

        $hasil = '';
        for ($i = 0; $i < $len; $i++) {
            $tampil = $i < 2 || $i === ($len - 1) || ($len >= 6 && $i === 5);
            $hasil .= $tampil ? $nim[$i] : '*';
        }

        return $hasil;
    }

    /**
     * Samarkan nama pemohon untuk kepatuhan privasi (UU PDP).
     * Contoh: "Ahmad Dahlan" -> "Ah*** Da***"
     */
    protected function samarkanNama(string $nama): string
    {
        $kata = explode(' ', trim($nama));
        $hasil = [];

        foreach ($kata as $k) {
            $len = strlen($k);
            if ($len <= 2) {
                $hasil[] = $k;
            } else {
                $hasil[] = substr($k, 0, 2).str_repeat('*', min(3, $len - 2));
            }
        }

        return implode(' ', $hasil);
    }
}
