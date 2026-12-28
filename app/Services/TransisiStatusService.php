<?php

namespace App\Services;

use App\Enums\KelasBerkas;
use App\Enums\PeranKode;
use App\Enums\StatusPengajuan;
use App\Enums\StatusPersyaratan;
use App\Enums\TahapYudisium;
use App\Models\AuditLog;
use App\Models\CatatanInternal;
use App\Models\Dokumen;
use App\Models\LinimasaPengajuan;
use App\Models\Pengajuan;
use App\Models\PersyaratanLayanan;
use App\Models\StatusPersyaratanPengajuan;
use App\Models\User;
use App\Notifications\BerkasDiunggahUlang;
use App\Notifications\NotifikasiTurnitinMahasiswa;
use App\Notifications\PengajuanDiproses;
use App\Notifications\PengajuanDisetujui;
use App\Notifications\PengajuanDitolak;
use App\Notifications\PerluRevisi;
use App\Support\LencanaMenu;
use App\Support\NotifikasiAdministrasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransisiStatusService
{
    /**
     * Kunci pengajuan untuk verifikasi aktif oleh Admin Fakultas.
     * Mencegah balapan (race condition) verifikasi oleh dua admin sekaligus.
     */
    public function mulaiVerifikasi(Pengajuan $pengajuan, User $admin): Pengajuan
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::SuperAdmin])) {
            abort(403, 'Hanya Admin Fakultas atau Super Admin yang berwenang memverifikasi pengajuan.');
        }

        return DB::transaction(function () use ($pengajuan, $admin) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [StatusPengajuan::Diajukan, StatusPengajuan::DalamVerifikasi], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$locked->status->value}' tidak dapat diverifikasi.",
                ]);
            }

            // Yudisium: admin hanya memverifikasi setelah Dosen PA dan Kaprodi menyetujui Surat Persetujuan Yudisium.
            $locked->loadMissing(['yudisium', 'layanan']);
            if ($locked->layanan?->kode === '15_16' && $locked->yudisium) {
                $tahapMentah = $locked->yudisium->tahap ?? TahapYudisium::Persiapan;
                $tahap = $tahapMentah instanceof TahapYudisium
                    ? $tahapMentah->value
                    : (string) $tahapMentah;
                if ($tahap !== TahapYudisium::Persiapan->value && $locked->yudisium->status_pa !== 'Disetujui') {
                    throw ValidationException::withMessages([
                        'tahap_yudisium' => 'Verifikasi admin belum dapat dimulai sebelum Dosen PA menyetujui Surat Persetujuan Yudisium.',
                    ]);
                }
                if ($tahap !== TahapYudisium::Persiapan->value && $locked->yudisium->status_kaprodi !== 'Disetujui') {
                    throw ValidationException::withMessages([
                        'tahap_yudisium' => 'Verifikasi admin belum dapat dimulai sebelum Ketua Program Studi menyetujui Surat Persetujuan Yudisium.',
                    ]);
                }
            }

            // Periksa penguncian oleh verifikator lain
            if ($locked->diproses_oleh && $locked->diproses_oleh !== $admin->id) {
                $batasKunci = now()->subHours(24);
                // Jika masih kurang dari 24 jam dan admin lain sedang memproses
                if ($locked->diproses_pada && $locked->diproses_pada->gt($batasKunci)) {
                    $namaVerifikator = $locked->diprosesOleh?->name ?? 'Admin lain';
                    throw ValidationException::withMessages([
                        'penguncian' => "Pengajuan ini sedang diverifikasi aktif oleh {$namaVerifikator}. Kunci verifikasi otomatis lepas setelah 24 jam tidak aktif.",
                    ]);
                }
            }

            $statusAwal = $locked->status;

            // Kunci ke admin saat ini
            $locked->diproses_oleh = $admin->id;
            $locked->diproses_pada = now();

            if ($locked->status === StatusPengajuan::Diajukan) {
                $locked->status = StatusPengajuan::DalamVerifikasi;
                $locked->save();

                LinimasaPengajuan::create([
                    'pengajuan_id' => $locked->id,
                    'status_dari' => $statusAwal->value,
                    'status_ke' => StatusPengajuan::DalamVerifikasi->value,
                    'pelaku_id' => $admin->id,
                    'peran_pelaku' => 'admin_fakultas',
                    'aksi' => 'Mulai Verifikasi',
                    'catatan' => 'Admin Fakultas mulai memeriksa kelengkapan berkas dan substantif permohonan.',
                    'created_at' => now(),
                ]);

                AuditLog::catat(
                    'mulai_verifikasi_pengajuan',
                    'pengajuan',
                    (string) $locked->id,
                    ['nomor_tiket' => $locked->nomor_tiket],
                    $admin
                );

                // Kirim notifikasi ke pemohon bahwa permohonan sedang diperiksa
                $locked->user?->notify(new PengajuanDiproses($locked));
                LencanaMenu::bersihkanStafAdministrasi();
            } else {
                $locked->save();
            }

            return $locked;
        });
    }

    /**
     * Lepaskan kunci verifikasi jika admin membatalkan pemeriksaan.
     */
    public function lepaskanKunci(Pengajuan $pengajuan, User $admin): Pengajuan
    {
        if ($pengajuan->diproses_oleh === $admin->id || $admin->punyaPeran(PeranKode::SuperAdmin)) {
            $pengajuan->diproses_oleh = null;
            $pengajuan->diproses_pada = null;
            $pengajuan->save();
        }

        return $pengajuan;
    }

    /**
     * Beri penilaian per butir: Revisi (Ditolak+catatan) atau batalkan tanda (Menunggu).
     * Penilaian Sesuai massal dilakukan otomatis saat Setujui.
     */
    public function nilaiPersyaratan(
        Pengajuan $pengajuan,
        PersyaratanLayanan $persyaratan,
        StatusPersyaratan $status,
        ?string $catatanRevisi,
        User $admin
    ): StatusPersyaratanPengajuan {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki wewenang untuk menilai persyaratan berkas.');
        }

        $pengajuan->loadMissing('layanan');
        $bolehNilai = in_array($pengajuan->status, [StatusPengajuan::Diajukan, StatusPengajuan::DalamVerifikasi], true)
            || $pengajuan->sedangDiprosesTurnitin();

        if (! $bolehNilai) {
            throw ValidationException::withMessages([
                'status' => "Persyaratan pengajuan dengan status '{$pengajuan->status->value}' tidak dapat dinilai.",
            ]);
        }

        if ($persyaratan->kelas_berkas === KelasBerkas::Admin) {
            throw ValidationException::withMessages([
                'persyaratan' => 'Dokumen unggahan admin bukan bagian dari berkas verifikasi pemohon.',
            ]);
        }

        if ($status === StatusPersyaratan::Sesuai) {
            throw ValidationException::withMessages([
                'status' => 'Penilaian Sesuai per berkas dihapus. Gunakan Setujui di akhir untuk menandai semua berkas Sesuai.',
            ]);
        }

        if ($status === StatusPersyaratan::Ditolak && empty(trim((string) $catatanRevisi))) {
            throw ValidationException::withMessages([
                'catatan_revisi' => "Catatan revisi wajib diisi untuk persyaratan '{$persyaratan->nama_persyaratan}'.",
            ]);
        }

        // Saat membatalkan tanda revisi pada Turnitin tahap Diproses (berkas sudah disetujui), kembalikan ke Sesuai.
        $statusSimpan = ($pengajuan->sedangDiprosesTurnitin() && $status === StatusPersyaratan::Menunggu)
            ? StatusPersyaratan::Sesuai
            : $status;

        $record = StatusPersyaratanPengajuan::updateOrCreate(
            [
                'pengajuan_id' => $pengajuan->id,
                'persyaratan_id' => $persyaratan->id,
            ],
            [
                'status' => $statusSimpan,
                'catatan_revisi' => $statusSimpan === StatusPersyaratan::Ditolak ? trim((string) $catatanRevisi) : null,
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_pada' => now(),
            ]
        );

        AuditLog::catat(
            'nilai_persyaratan',
            'persyaratan_layanan',
            (string) $persyaratan->id,
            [
                'pengajuan_id' => $pengajuan->id,
                'status' => $statusSimpan->value,
                'catatan_revisi' => $catatanRevisi,
            ],
            $admin
        );

        return $record;
    }

    /**
     * Minta perbaikan (Revisi) kepada pemohon.
     * Prasyarat: Alasan revisi terisi. Penandaan berkas sebagai Revisi Berkas bersifat opsional
     * agar verifikator tetap dapat mengembalikan pengajuan untuk revisi non-berkas (mis. isian formulir).
     */
    public function mintaRevisi(Pengajuan $pengajuan, string $alasanRevisi, User $admin): Pengajuan
    {
        if (! $admin->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak berwenang meminta revisi pengajuan.');
        }

        $alasanBersih = trim($alasanRevisi);
        if (empty($alasanBersih)) {
            throw ValidationException::withMessages([
                'alasan_revisi' => 'Alasan permintaan revisi wajib diisi secara jelas.',
            ]);
        }

        return DB::transaction(function () use ($pengajuan, $alasanBersih, $admin) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            $locked->loadMissing(['layanan.persyaratan', 'statusPersyaratan']);

            $bolehRevisi = in_array($locked->status, [StatusPengajuan::Diajukan, StatusPengajuan::DalamVerifikasi], true)
                || $locked->sedangDiprosesTurnitin();

            if (! $bolehRevisi) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$locked->status->value}' tidak dapat diminta revisi.",
                ]);
            }

            $statusAwal = $locked->status->value;
            $locked->status = StatusPengajuan::PerluRevisi;
            $locked->langkah_saat_ini = 'verifikasi_admin';
            $locked->alasan_penolakan = $alasanBersih;
            $locked->diproses_oleh = null;
            $locked->diproses_pada = null;
            $locked->disetujui_oleh = null;
            $locked->disetujui_pada = null;
            $locked->save();

            app(BerkasService::class)->tandaiBerkasPengajuanDikembalikan($locked);

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::PerluRevisi->value,
                'pelaku_id' => $admin->id,
                'peran_pelaku' => $this->kodePeranPelaku($admin),
                'aksi' => 'Permintaan Revisi',
                'catatan' => $alasanBersih,
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'minta_revisi_pengajuan',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'alasan_revisi' => $alasanBersih,
                ],
                $admin
            );

            // Kirim notifikasi lonceng ke pemohon
            $locked->user?->notify(new PerluRevisi($locked, $alasanBersih));
            LencanaMenu::bersihkanStafAdministrasi();
            if ($locked->user) {
                LencanaMenu::bersihkanUntukUser($locked->user);
            }

            return $locked;
        });
    }

    /**
     * Tandai pengajuan telah dikirim ulang perbaikannya oleh pemohon.
     */
    public function unggahRevisi(Pengajuan $pengajuan, User $pemohon): Pengajuan
    {
        return DB::transaction(function () use ($pengajuan, $pemohon) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if ((int) $locked->user_id !== (int) $pemohon->id) {
                abort(403, 'Anda tidak berwenang mengirim ulang revisi pengajuan ini.');
            }

            if (! in_array($locked->status, [StatusPengajuan::PerluRevisi, StatusPengajuan::Ditolak], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan tidak sedang dalam status Ditolak atau Perlu Revisi.',
                ]);
            }

            $statusAwal = $locked->status->value;

            // Kembalikan status persyaratan yang ditolak menjadi Menunggu
            $locked->statusPersyaratan()
                ->where('status', StatusPersyaratan::Ditolak)
                ->update(['status' => StatusPersyaratan::Menunggu]);

            $locked->status = StatusPengajuan::Diajukan;
            $locked->diproses_oleh = null;
            $locked->diproses_pada = null;
            $locked->ditolak_oleh = null;
            $locked->ditolak_pada = null;
            $locked->save();

            app(BerkasService::class)->tandaiBerkasPengajuanDiajukan($locked);

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::Diajukan->value,
                'pelaku_id' => $pemohon->id,
                'peran_pelaku' => $locked->peranPemohon($pemohon),
                'aksi' => 'Perbaikan Dikirim Ulang',
                'catatan' => 'Pemohon telah mengirim ulang perbaikan data/berkas dan siap diverifikasi kembali.',
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'unggah_ulang_revisi',
                'pengajuan',
                (string) $locked->id,
                ['nomor_tiket' => $locked->nomor_tiket],
                $pemohon
            );

            // Beritahu Admin Fakultas & Super Admin aktif bahwa berkas telah diperbarui
            NotifikasiAdministrasi::kirimKeStafAktif(new BerkasDiunggahUlang($locked));

            return $locked;
        });
    }

    /**
     * Setujui permohonan sekaligus terbitkan dokumen resmi secara atomik (1 langkah).
     *
     * @return array{pengajuan: Pengajuan, dokumen: Dokumen|null}
     */
    public function setujuiDanTerbitkan(
        Pengajuan $pengajuan,
        User $penyetuju,
        PenerbitanService $penerbitanService,
        ?string $catatan = null
    ): array {
        if (! $penyetuju->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyetujui pengajuan ini.');
        }

        return DB::transaction(function () use ($pengajuan, $penyetuju, $penerbitanService, $catatan) {
            $pengajuan->loadMissing('layanan');
            $layanan = $pengajuan->layanan;
            $adalahTurnitin = $pengajuan->adalahLayananTurnitin();

            // Layanan 13 (Turnitin) memakai alur 3 tahap:
            // Tahap 1 (Diajukan/Dalam Verifikasi) -> Setujui berkas saja -> Tahap 2 (Diproses / Disetujui).
            if ($adalahTurnitin && in_array($pengajuan->status, [StatusPengajuan::Diajukan, StatusPengajuan::DalamVerifikasi], true)) {
                $disetujui = $this->setujui($pengajuan, $penyetuju, $catatan, false);

                return [
                    'pengajuan' => $disetujui->fresh(),
                    'dokumen' => null,
                ];
            }

            if ($adalahTurnitin && (empty($pengajuan->snapshot_data['hasil_turnitin']) || $pengajuan->resolusiLaporanTurnitin()['aktif'] === null)) {
                throw ValidationException::withMessages([
                    'turnitin' => 'Input persentase kemiripan dan unggah laporan lengkap Turnitin (PDF) wajib dilengkapi pada panel Hasil Uji Kemiripan sebelum menerbitkan dokumen.',
                ]);
            }

            $harusTerbitkan = $layanan?->kerangka_pdf !== 'tanpa_dokumen';

            if ($pengajuan->status === StatusPengajuan::Disetujui && $harusTerbitkan) {
                if ($layanan?->kode === YudisiumService::KODE_LAYANAN_YUDISIUM || $layanan?->slug === 'yudisium') {
                    app(YudisiumService::class)->tandaiPersyaratanYudisiumSesuai($pengajuan, $penyetuju);
                }

                if ($pengajuan->butuhAlurTtdLuar()) {
                    $ttdLuarService = app(PersetujuanTtdLuarService::class);
                    if (! $ttdLuarService->pengesahanInternalLengkap($pengajuan)) {
                        throw ValidationException::withMessages([
                            'pengesahan_internal' => 'Pengesahan digital Dosen Pembimbing Akademik (PA) dan Ketua Program Studi wajib dilengkapi terlebih dahulu sebelum menerbitkan Lembar Persetujuan Dekan.',
                        ]);
                    }
                }

                $dokumen = $penerbitanService->terbitkan($pengajuan, $penyetuju);

                return [
                    'pengajuan' => $pengajuan->fresh(),
                    'dokumen' => $dokumen,
                ];
            }

            $disetujui = $this->setujui($pengajuan, $penyetuju, $catatan, ! $harusTerbitkan);
            $dokumen = null;

            if ($harusTerbitkan) {
                $dokumen = $penerbitanService->terbitkan($disetujui, $penyetuju);
            }

            return [
                'pengajuan' => $disetujui->fresh(),
                'dokumen' => $dokumen,
            ];
        });
    }

    /**
     * Setujui permohonan.
     * Otomatis menandai seluruh persyaratan layanan sebagai Sesuai.
     */
    public function setujui(Pengajuan $pengajuan, User $penyetuju, ?string $catatan = null, bool $kirimNotifikasi = true): Pengajuan
    {
        if (! $penyetuju->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak memiliki hak akses untuk menyetujui pengajuan ini.');
        }

        return DB::transaction(function () use ($pengajuan, $penyetuju, $catatan, $kirimNotifikasi) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::with(['user', 'layanan.persyaratan', 'statusPersyaratan'])->where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [StatusPengajuan::DalamVerifikasi, StatusPengajuan::Diajukan], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$locked->status->value}' tidak dapat disetujui.",
                ]);
            }

            if (($locked->layanan?->kode === '10' || $locked->layanan?->slug === 'cuti-akademik') && $locked->user !== null) {
                if (app(CutiMahasiswaService::class)->sedangCuti($locked->user, $locked->id)) {
                    throw ValidationException::withMessages([
                        'status' => 'Mahasiswa ini masih berstatus sedang cuti akademik yang berlangsung. Catat Aktif Akademik Kembali terlebih dahulu sebelum menyetujui cuti baru.',
                    ]);
                }

                $pengajuanService = app(PengajuanService::class);
                $kuotaCuti = $pengajuanService->ringkasanKuotaCuti($locked->user, $locked->layanan, $locked->id);
                if ($kuotaCuti['batas_maksimal'] !== null) {
                    $durasiDiminta = $pengajuanService->parseDurasiSemesterCuti($locked->snapshot_data['data_form']['durasi_semester'] ?? '1 Semester');
                    if (($kuotaCuti['total_terpakai'] + $durasiDiminta) > $kuotaCuti['batas_maksimal']) {
                        throw ValidationException::withMessages([
                            'durasi_semester' => "Akumulasi cuti akademik maksimal adalah {$kuotaCuti['batas_maksimal']} semester. Riwayat cuti mahasiswa telah mencapai {$kuotaCuti['total_terpakai']} semester.",
                        ]);
                    }
                }
            }

            if ($locked->butuhAlurTtdLuar()) {
                $ttdLuarService = app(PersetujuanTtdLuarService::class);
                if (! $ttdLuarService->pengesahanInternalLengkap($locked)) {
                    throw ValidationException::withMessages([
                        'pengesahan_internal' => 'Pengesahan digital Dosen Pembimbing Akademik (PA) dan Ketua Program Studi wajib dilengkapi terlebih dahulu sebelum menerbitkan Lembar Persetujuan Dekan.',
                    ]);
                }
            }

            foreach ($locked->layanan->persyaratan as $syarat) {
                if ($syarat->kelas_berkas === KelasBerkas::Admin || $syarat->adalahPascaPersetujuan()) {
                    continue;
                }

                StatusPersyaratanPengajuan::updateOrCreate(
                    [
                        'pengajuan_id' => $locked->id,
                        'persyaratan_id' => $syarat->id,
                    ],
                    [
                        'status' => StatusPersyaratan::Sesuai,
                        'catatan_revisi' => null,
                        'diverifikasi_oleh' => $penyetuju->id,
                        'diverifikasi_pada' => now(),
                    ]
                );
            }

            $adalahTurnitin = $locked->adalahLayananTurnitin();
            $statusAwal = $locked->status->value;
            $locked->status = StatusPengajuan::Disetujui;
            if ($adalahTurnitin) {
                $locked->langkah_saat_ini = 'uji_turnitin';
            }
            $locked->disetujui_oleh = $penyetuju->id;
            $locked->disetujui_pada = now();
            $locked->save();

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::Disetujui->value,
                'pelaku_id' => $penyetuju->id,
                'peran_pelaku' => $penyetuju->perans->first()?->kode ?? 'pejabat',
                'aksi' => $adalahTurnitin ? 'Berkas Disetujui — Proses Uji Turnitin' : 'Pengajuan Disetujui',
                'catatan' => $catatan ?: ($adalahTurnitin
                    ? 'Seluruh berkas persyaratan dinyatakan Sesuai. Pengajuan masuk tahap Diproses untuk uji plagiasi Turnitin.'
                    : 'Seluruh persyaratan ditandai Sesuai otomatis dan permohonan telah disetujui untuk diterbitkan.'),
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'setujui_pengajuan',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'catatan' => $catatan,
                ],
                $penyetuju
            );

            if ($locked->layanan?->kode === 'sk-ormawa' || $locked->layanan?->slug === 'sk-ormawa') {
                app(OrmawaService::class)->sinkronkanDariPengajuanDisetujui($locked, $penyetuju, $catatan);
            }

            if (! $locked->butuhAlurTtdLuar()) {
                if (in_array($locked->layanan?->kode, ['10'], true) || $locked->layanan?->slug === 'cuti-akademik') {
                    app(CutiMahasiswaService::class)->sinkronkanDariPengajuanCuti($locked, $penyetuju);
                }

                if (in_array($locked->layanan?->kode, ['11'], true) || $locked->layanan?->slug === 'aktif-kuliah-kembali') {
                    app(CutiMahasiswaService::class)->sinkronkanDariPengajuanAktifKembali($locked, $penyetuju);
                }
            }

            // Otomatis catat dana masuk & terbitkan kwitansi resmi untuk layanan berbayar (Cuti, Remedial, Yudisium)
            app(PembayaranLayananService::class)->sinkronkanVerifikasiOtomatisDariPengajuan($locked, $penyetuju);

            // Beritahu pemohon
            if ($adalahTurnitin) {
                $locked->user?->notify(new NotifikasiTurnitinMahasiswa($locked, 'diproses'));
            } elseif ($kirimNotifikasi) {
                $locked->user?->notify(new PengajuanDisetujui($locked));
            }
            LencanaMenu::bersihkanStafAdministrasi();
            if ($locked->user) {
                LencanaMenu::bersihkanUntukUser($locked->user);
            }

            return $locked;
        });
    }

    /**
     * Tolak pengajuan secara permanen dengan alasan substantif tertulis.
     */
    public function tolak(Pengajuan $pengajuan, string $alasanPenolakan, User $penolak): Pengajuan
    {
        if (! $penolak->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin])) {
            abort(403, 'Anda tidak berwenang menolak permohonan pengajuan.');
        }

        $alasanBersih = trim($alasanPenolakan);
        if (empty($alasanBersih)) {
            throw ValidationException::withMessages([
                'alasan_penolakan' => 'Alasan penolakan pengajuan wajib diisi secara terperinci.',
            ]);
        }

        return DB::transaction(function () use ($pengajuan, $alasanBersih, $penolak) {
            /** @var Pengajuan $locked */
            $locked = Pengajuan::where('id', $pengajuan->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->status, [StatusPengajuan::Draf, StatusPengajuan::Diterbitkan, StatusPengajuan::Selesai, StatusPengajuan::Ditolak, StatusPengajuan::Dibatalkan], true)) {
                throw ValidationException::withMessages([
                    'status' => "Pengajuan dengan status '{$locked->status->value}' tidak dapat ditolak.",
                ]);
            }

            $statusAwal = $locked->status->value;
            $locked->status = StatusPengajuan::Ditolak;
            $locked->ditolak_oleh = $penolak->id;
            $locked->ditolak_pada = now();
            $locked->alasan_penolakan = $alasanBersih;
            $locked->diproses_oleh = null;
            $locked->diproses_pada = null;
            $locked->save();

            app(BerkasService::class)->tandaiBerkasPengajuanDikembalikan($locked);

            LinimasaPengajuan::create([
                'pengajuan_id' => $locked->id,
                'status_dari' => $statusAwal,
                'status_ke' => StatusPengajuan::Ditolak->value,
                'pelaku_id' => $penolak->id,
                'peran_pelaku' => $penolak->perans->first()?->kode ?? 'pejabat',
                'aksi' => 'Pengajuan Ditolak',
                'catatan' => $alasanBersih,
                'created_at' => now(),
            ]);

            AuditLog::catat(
                'tolak_pengajuan',
                'pengajuan',
                (string) $locked->id,
                [
                    'nomor_tiket' => $locked->nomor_tiket,
                    'alasan_penolakan' => $alasanBersih,
                ],
                $penolak
            );

            // Beritahu pemohon
            $locked->user?->notify(new PengajuanDitolak($locked, $alasanBersih));
            LencanaMenu::bersihkanStafAdministrasi();
            if ($locked->user) {
                LencanaMenu::bersihkanUntukUser($locked->user);
            }

            return $locked;
        });
    }

    /**
     * Tambahkan catatan internal (hanya terlihat oleh internal fakultas).
     */
    public function tambahCatatanInternal(Pengajuan $pengajuan, User $penulis, string $isiCatatan): CatatanInternal
    {
        if (! $penulis->punyaPeran([PeranKode::AdminFakultas, PeranKode::Dekan, PeranKode::WakilDekan, PeranKode::SuperAdmin, PeranKode::Dosen])) {
            abort(403, 'Anda tidak berwenang menambahkan catatan internal.');
        }

        if ($pengajuan->adalahDrafAtauDibatalkan()) {
            throw ValidationException::withMessages([
                'status' => "Catatan internal tidak dapat ditambahkan pada pengajuan berstatus '{$pengajuan->status->value}'.",
            ]);
        }

        $isiBersih = trim($isiCatatan);
        if (empty($isiBersih)) {
            throw ValidationException::withMessages([
                'catatan' => 'Isi catatan internal tidak boleh kosong.',
            ]);
        }

        $catatan = CatatanInternal::create([
            'pengajuan_id' => $pengajuan->id,
            'user_id' => $penulis->id,
            'catatan' => $isiBersih,
        ]);

        AuditLog::catat(
            'tambah_catatan_internal',
            'pengajuan',
            (string) $pengajuan->id,
            ['catatan_id' => $catatan->id],
            $penulis
        );

        return $catatan;
    }

    /**
     * Tentukan kode peran pelaku aktual untuk pencatatan linimasa.
     */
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
